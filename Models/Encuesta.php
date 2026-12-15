<?php 

require_once __DIR__ . '/../Config/Conexion.php'; 

class Encuesta // Modelo encargado de encuestas de evaluación física/médica y control de límite de envíos
{ 
    private PDO $db; 

    public const MAX_ENVIOS = 2; // Límite máximo de respuestas definitivas permitidas por cliente 

    public function __construct() 
    { 
        $this->db = (new conexion())->conectar(); 
        $this->asegurarEsquema(); 
    } 

    private function asegurarEsquema(): void 
    { 
        
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS encuestas_entrenamiento (
                idEncuesta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idUsuario INT UNSIGNED NOT NULL,
                estado ENUM('Borrador','Enviada') NOT NULL DEFAULT 'Borrador',
                objetivoPrincipal VARCHAR(100) NULL,
                nivelExperiencia VARCHAR(50) NULL,
                diasDisponibles TINYINT UNSIGNED NULL,
                duracionSesionMin SMALLINT UNSIGNED NULL,
                lugarEntrenamiento VARCHAR(80) NULL,
                pesoKg DECIMAL(5,2) NULL,
                estaturaCm SMALLINT UNSIGNED NULL,
                sinCondiciones TINYINT(1) NOT NULL DEFAULT 0,
                condicionesMedicas TEXT NULL,
                detalleMedico TEXT NULL,
                restriccionesAlimenticias TEXT NULL,
                alertaRiesgo TINYINT(1) NOT NULL DEFAULT 0,
                nivelRiesgo ENUM('Bajo','Moderado','Alto') NOT NULL DEFAULT 'Bajo',
                vinculadaPerfil TINYINT(1) NOT NULL DEFAULT 0,
                enviosRealizados TINYINT UNSIGNED NOT NULL DEFAULT 0,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                fechaEnvio DATETIME NULL,
                UNIQUE KEY uq_encuesta_usuario (idUsuario),
                INDEX idx_encuesta_estado (estado)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Asegura la columna enviosRealizados en instalaciones previas de encuestas_entrenamiento
        $colsEnc = $this->db->query("SHOW COLUMNS FROM encuestas_entrenamiento")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('enviosRealizados', $colsEnc, true)) {
            $this->db->exec("ALTER TABLE encuestas_entrenamiento ADD COLUMN enviosRealizados TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER vinculadaPerfil");
            $this->db->exec("UPDATE encuestas_entrenamiento SET enviosRealizados = 1 WHERE estado = 'Enviada' AND enviosRealizados = 0");
        } 

        
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS notificaciones (
                idNotificacion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idSolicitud INT UNSIGNED NULL,
                rolDestino ENUM('Administrador','Entrenador','Nutricionista','Cliente') NOT NULL,
                idUsuarioDestino INT UNSIGNED NULL,
                correoDestino VARCHAR(120) NULL,
                titulo VARCHAR(160) NOT NULL,
                mensaje TEXT NOT NULL,
                leida TINYINT(1) NOT NULL DEFAULT 0,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rol_leida (rolDestino, leida),
                INDEX idx_usuario_dest (idUsuarioDestino),
                INDEX idx_correo_dest (correoDestino)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        "); 
    } 

    public function obtenerDatosPerfil(int $idUsuario): ?array 
    { 
        
        $stmt = $this->db->prepare("
            SELECT u.idUsuario, u.Nombre, u.Apellido, u.Correo, u.Rol
            FROM usuarios u
            WHERE u.idUsuario = :id
            LIMIT 1
        "); 
        $stmt->execute([':id' => $idUsuario]); 
        $fila = $stmt->fetch(); 
        if (!$fila) { 
            return null; 
        } 
        $nombreCompleto = trim((string)($fila['Nombre'] ?? '') . ' ' . (string)($fila['Apellido'] ?? '')); 
        return [ 
            'idUsuario' => (int)$fila['idUsuario'], 
            'nombre' => $nombreCompleto !== '' ? $nombreCompleto : 'Cliente', 
            'correo' => (string)($fila['Correo'] ?? ''), 
            'rol' => (string)($fila['Rol'] ?? 'Cliente'), 
        ]; 
    } 

    public function evaluarRiesgoMedico(array $condiciones, string $detalleMedico = ''): array 
    { 
        $listaLimpia = []; 
        foreach ($condiciones as $cond) { 
            $txt = trim((string)$cond); 
            if ($txt === '' || mb_strtolower($txt, 'UTF-8') === 'ninguna') { 
                continue; 
            } 
            if (!in_array($txt, $listaLimpia, true)) { 
                $listaLimpia[] = $txt; 
            } 
        } 

        $textoAnalisis = mb_strtolower(implode(' ', $listaLimpia) . ' ' . $detalleMedico, 'UTF-8'); 

        $palabrasAltoRiesgo = [ 
            'cardiac', 'cardíac', 'corazon', 'corazón', 'hipertensi', 'presion alta', 'presión alta',
            'dolor en el pecho', 'mareo', 'desmayo', 'embaraz', 'postparto', 'hernia', 'columna',
            'cirugia', 'cirugía', 'infarto', 'arritmia',
        ]; 

        $palabrasModeradoRiesgo = [ 
            'asma', 'respirator', 'diabet', 'lesion', 'lesión', 'rodilla', 'hombro', 'espalda',
            'tobillo', 'fractura', 'esguince', 'articular', 'tendinitis', 'lumbalgia', 'escoliosis',
        ]; 

        $alto = false; 
        $moderado = false; 

        foreach ($palabrasAltoRiesgo as $kw) { 
            if (mb_strpos($textoAnalisis, $kw, 0, 'UTF-8') !== false) { 
                $alto = true; 
                break; 
            } 
        } 

        if (!$alto) { 
            foreach ($palabrasModeradoRiesgo as $kw) { 
                if (mb_strpos($textoAnalisis, $kw, 0, 'UTF-8') !== false) { 
                    $moderado = true; 
                    break; 
                } 
            } 
        } 

        if (!$alto && !$moderado && count($listaLimpia) > 0) { 
            $moderado = true; 
        } 

        $detectada = $alto || $moderado; 
        $nivel = $alto ? 'Alto' : ($moderado ? 'Moderado' : 'Bajo'); 

        $requiereNutri = ( 
            mb_strpos($textoAnalisis, 'diabet', 0, 'UTF-8') !== false ||
            mb_strpos($textoAnalisis, 'hipertensi', 0, 'UTF-8') !== false ||
            mb_strpos($textoAnalisis, 'embaraz', 0, 'UTF-8') !== false
        ); 

        $mensaje = ''; 
        if ($nivel === 'Alto') { 
            $mensaje = 'Se detectaron condiciones médicas de riesgo ALTO. Se generó una alerta prioritaria para el Administrador y los Entrenadores; se recomienda contar con autorización médica antes de iniciar cargas intensas.';
        } elseif ($nivel === 'Moderado') { 
            $mensaje = 'Se detectaron condiciones médicas o lesiones de riesgo MODERADO. Se notificó al equipo para adaptar los ejercicios de forma segura y sin impacto perjudicial.';
        } 

        return [ 
            'detectada' => $detectada, 
            'nivel' => $nivel, 
            'condiciones' => $listaLimpia, 
            'requiereNutricionista' => $requiereNutri, 
            'mensaje' => $mensaje, 
        ]; 
    } 

    private function formatearEncuesta(?array $fila, array $perfil): ?array 
    { 
        if (!$fila) { 
            return null; 
        } 
        $condiciones = json_decode((string)($fila['condicionesMedicas'] ?? '[]'), true); 
        if (!is_array($condiciones)) { 
            $condiciones = []; 
        } 
        $riesgo = $this->evaluarRiesgoMedico($condiciones, (string)($fila['detalleMedico'] ?? '')); 

        $envios = (int)($fila['enviosRealizados'] ?? ((string)$fila['estado'] === 'Enviada' ? 1 : 0)); // Cuenta envíos definitivos realizados
        $restantes = max(0, self::MAX_ENVIOS - $envios); // Calcula cuántos envíos definitivos quedan disponibles

        return [ 
            'idEncuesta' => (int)$fila['idEncuesta'], 
            'idUsuario' => (int)$fila['idUsuario'], 
            'idCliente' => $perfil['idUsuario'], 
            'estado' => (string)$fila['estado'], 
            'objetivoPrincipal' => (string)($fila['objetivoPrincipal'] ?? ''), 
            'nivelExperiencia' => (string)($fila['nivelExperiencia'] ?? ''), 
            'diasDisponibles' => $fila['diasDisponibles'] !== null ? (int)$fila['diasDisponibles'] : '', 
            'duracionSesionMin' => $fila['duracionSesionMin'] !== null ? (int)$fila['duracionSesionMin'] : '', 
            'lugarEntrenamiento' => (string)($fila['lugarEntrenamiento'] ?? ''), 
            'pesoKg' => $fila['pesoKg'] !== null ? (float)$fila['pesoKg'] : '', 
            'estaturaCm' => $fila['estaturaCm'] !== null ? (int)$fila['estaturaCm'] : '', 
            'sinCondiciones' => (int)($fila['sinCondiciones'] ?? 0) === 1, 
            'condicionesMedicas' => $condiciones, 
            'detalleMedico' => (string)($fila['detalleMedico'] ?? ''), 
            'restriccionesAlimenticias' => (string)($fila['restriccionesAlimenticias'] ?? ''), 
            'alertaRiesgo' => (int)($fila['alertaRiesgo'] ?? 0) === 1, 
            'nivelRiesgo' => (string)($fila['nivelRiesgo'] ?? 'Bajo'), 
            'vinculadaPerfil' => (int)($fila['vinculadaPerfil'] ?? 0) === 1, 
            'enviosRealizados' => $envios, // Número de respuestas definitivas enviadas (0, 1 o 2)
            'maxEnvios' => self::MAX_ENVIOS, // Tope máximo permitido (2)
            'enviosRestantes' => $restantes, // Respuestas disponibles restantes
            'limiteAlcanzado' => $envios >= self::MAX_ENVIOS, // Bandera de bloqueo cuando ya alcanzó 2 envíos
            'fechaActualizacion' => $fila['fechaActualizacion'] ?? null, 
            'fechaEnvio' => $fila['fechaEnvio'] ?? null, 
            'alertaMedica' => $riesgo, 
            'vinculacionPerfil' => [ 
                'idUsuario' => $perfil['idUsuario'], 
                'idCliente' => $perfil['idUsuario'], 
                'nombreCliente' => $perfil['nombre'], 
                'correoCliente' => $perfil['correo'], 
            ], 
        ]; 
    } 

    public function obtenerPorUsuario(int $idUsuario): array 
    { 
        $perfil = $this->obtenerDatosPerfil($idUsuario); 
        if (!$perfil) { 
            throw new RuntimeException('No se encontró el perfil del cliente.'); 
        } 

        $stmt = $this->db->prepare('SELECT * FROM encuestas_entrenamiento WHERE idUsuario = :id LIMIT 1'); 
        $stmt->execute([':id' => $idUsuario]); 
        $fila = $stmt->fetch() ?: null; 

        return [ 
            'perfil' => $perfil, 
            'encuesta' => $this->formatearEncuesta($fila, $perfil), 
        ]; 
    } 

    private function normalizarEntrada(array $data): array 
    { 
        $condicionesRaw = $data['condicionesMedicas'] ?? []; 
        if (!is_array($condicionesRaw)) { 
            $condicionesRaw = []; 
        } 

        $diasRaw = $data['diasDisponibles'] ?? ''; 
        $durRaw = $data['duracionSesionMin'] ?? ''; 
        $pesoRaw = $data['pesoKg'] ?? ''; 
        $estRaw = $data['estaturaCm'] ?? ''; 

        return [ 
            'objetivoPrincipal' => trim((string)($data['objetivoPrincipal'] ?? '')), 
            'nivelExperiencia' => trim((string)($data['nivelExperiencia'] ?? '')), 
            'diasDisponibles' => ($diasRaw !== '' && is_numeric($diasRaw)) ? (int)$diasRaw : null, 
            'duracionSesionMin' => ($durRaw !== '' && is_numeric($durRaw)) ? (int)$durRaw : null, 
            'lugarEntrenamiento' => trim((string)($data['lugarEntrenamiento'] ?? '')), 
            'pesoKg' => ($pesoRaw !== '' && is_numeric($pesoRaw)) ? round((float)$pesoRaw, 2) : null, 
            'estaturaCm' => ($estRaw !== '' && is_numeric($estRaw)) ? (int)$estRaw : null, 
            'sinCondiciones' => !empty($data['sinCondiciones']) ? 1 : 0, 
            'condicionesMedicas' => array_values(array_unique(array_filter(array_map(static fn($v) => trim((string)$v), $condicionesRaw)))), 
            'detalleMedico' => trim((string)($data['detalleMedico'] ?? '')), 
            'restriccionesAlimenticias' => trim((string)($data['restriccionesAlimenticias'] ?? '')), 
        ]; 
    } 

    public function guardarBorrador(int $idUsuario, array $data): array 
    { 
        $perfil = $this->obtenerDatosPerfil($idUsuario); 
        if (!$perfil) { 
            throw new RuntimeException('No se encontró el perfil del cliente.'); 
        } 

        // Impide modificar o guardar borradores cuando ya se alcanzó el límite máximo de 2 respuestas enviadas
        $stmtChk = $this->db->prepare('SELECT enviosRealizados FROM encuestas_entrenamiento WHERE idUsuario = :id LIMIT 1');
        $stmtChk->execute([':id' => $perfil['idUsuario']]);
        $enviosPrevios = (int)($stmtChk->fetchColumn() ?: 0);
        if ($enviosPrevios >= self::MAX_ENVIOS) {
            throw new DomainException('Ya alcanzaste el límite máximo de 2 respuestas enviadas para esta encuesta. No es posible guardar nuevos borradores.');
        }

        $campos = $this->normalizarEntrada($data); 
        $riesgo = $this->evaluarRiesgoMedico($campos['condicionesMedicas'], $campos['detalleMedico']); 
        $condJson = json_encode($campos['condicionesMedicas'], JSON_UNESCAPED_UNICODE); 

        
        $sql = "
            INSERT INTO encuestas_entrenamiento (
                idUsuario, estado, objetivoPrincipal, nivelExperiencia,
                diasDisponibles, duracionSesionMin, lugarEntrenamiento, pesoKg, estaturaCm,
                sinCondiciones, condicionesMedicas, detalleMedico, restriccionesAlimenticias,
                alertaRiesgo, nivelRiesgo, vinculadaPerfil
            ) VALUES (
                :idUsuario, 'Borrador', :objetivo, :nivel,
                :dias, :duracion, :lugar, :peso, :estatura,
                :sinCond, :condiciones, :detalle, :restAlim,
                :alerta, :nivelRiesgo, 0
            )
            ON DUPLICATE KEY UPDATE
                estado = 'Borrador',
                objetivoPrincipal = VALUES(objetivoPrincipal),
                nivelExperiencia = VALUES(nivelExperiencia),
                diasDisponibles = VALUES(diasDisponibles),
                duracionSesionMin = VALUES(duracionSesionMin),
                lugarEntrenamiento = VALUES(lugarEntrenamiento),
                pesoKg = VALUES(pesoKg),
                estaturaCm = VALUES(estaturaCm),
                sinCondiciones = VALUES(sinCondiciones),
                condicionesMedicas = VALUES(condicionesMedicas),
                detalleMedico = VALUES(detalleMedico),
                restriccionesAlimenticias = VALUES(restriccionesAlimenticias),
                alertaRiesgo = VALUES(alertaRiesgo),
                nivelRiesgo = VALUES(nivelRiesgo),
                fechaActualizacion = CURRENT_TIMESTAMP
        "; 
        $stmt = $this->db->prepare($sql); 
        $stmt->execute([ 
            ':idUsuario' => $perfil['idUsuario'], 
            ':objetivo' => $campos['objetivoPrincipal'] !== '' ? $campos['objetivoPrincipal'] : null, 
            ':nivel' => $campos['nivelExperiencia'] !== '' ? $campos['nivelExperiencia'] : null, 
            ':dias' => $campos['diasDisponibles'], 
            ':duracion' => $campos['duracionSesionMin'], 
            ':lugar' => $campos['lugarEntrenamiento'] !== '' ? $campos['lugarEntrenamiento'] : null, 
            ':peso' => $campos['pesoKg'], 
            ':estatura' => $campos['estaturaCm'], 
            ':sinCond' => $campos['sinCondiciones'], 
            ':condiciones' => $condJson, 
            ':detalle' => $campos['detalleMedico'] !== '' ? $campos['detalleMedico'] : null, 
            ':restAlim' => $campos['restriccionesAlimenticias'] !== '' ? $campos['restriccionesAlimenticias'] : null, 
            ':alerta' => $riesgo['detectada'] ? 1 : 0, 
            ':nivelRiesgo' => $riesgo['nivel'], 
        ]); 

        $actual = $this->obtenerPorUsuario($idUsuario); 
        return [ 
            'encuesta' => $actual['encuesta'], 
            'alertaMedica' => $riesgo, 
            'message' => 'Borrador guardado correctamente. Puedes continuar y enviarlo de forma definitiva cuando estés listo.', 
        ]; 
    } 

    private function insertarNotificacion(string $rolDestino, ?int $idUsuarioDestino, ?string $correoDestino, string $titulo, string $mensaje): void 
    { 
        
        $stmt = $this->db->prepare("
            INSERT INTO notificaciones (idSolicitud, rolDestino, idUsuarioDestino, correoDestino, titulo, mensaje, leida)
            VALUES (NULL, :rol, :idUsuario, :correo, :titulo, :mensaje, 0)
        "); 
        $stmt->execute([ 
            ':rol' => $rolDestino, 
            ':idUsuario' => $idUsuarioDestino, 
            ':correo' => $correoDestino, 
            ':titulo' => mb_substr($titulo, 0, 160, 'UTF-8'), 
            ':mensaje' => $mensaje, 
        ]); 
    } 

    public function enviarEncuestaDefinitiva(int $idUsuario, array $data): array 
    { 
        $perfil = $this->obtenerDatosPerfil($idUsuario); 
        if (!$perfil) { 
            throw new RuntimeException('No se encontró el perfil del cliente.'); 
        }

        $campos = $this->normalizarEntrada($data); 
        $faltantes = []; 

        if ($campos['objetivoPrincipal'] === '') { 
            $faltantes[] = 'Objetivo principal'; 
        } 
        if ($campos['nivelExperiencia'] === '') { 
            $faltantes[] = 'Nivel de experiencia'; 
        } 
        if ($campos['diasDisponibles'] === null || $campos['diasDisponibles'] < 1 || $campos['diasDisponibles'] > 7) { 
            $faltantes[] = 'Días disponibles por semana (1 a 7)'; 
        } 
        if ($campos['duracionSesionMin'] === null || $campos['duracionSesionMin'] < 15 || $campos['duracionSesionMin'] > 180) { 
            $faltantes[] = 'Duración de cada sesión'; 
        } 
        if ($campos['lugarEntrenamiento'] === '') { 
            $faltantes[] = 'Lugar de entrenamiento'; 
        } 
        if ($campos['pesoKg'] === null || $campos['pesoKg'] < 25 || $campos['pesoKg'] > 300) { 
            $faltantes[] = 'Peso actual en kg (25 a 300)'; 
        } 
        if ($campos['estaturaCm'] === null || $campos['estaturaCm'] < 100 || $campos['estaturaCm'] > 250) { 
            $faltantes[] = 'Estatura en cm (100 a 250)'; 
        } 
        if ($campos['sinCondiciones'] === 0 && count($campos['condicionesMedicas']) === 0) { 
            $faltantes[] = 'Declaración de salud (marca tus condiciones médicas o selecciona "Ninguna")'; 
        } 

        if (count($faltantes) > 0) { 
            throw new InvalidArgumentException('Completa todos los campos obligatorios antes de enviar: ' . implode(', ', $faltantes) . '.'); 
        } 

        $riesgo = $this->evaluarRiesgoMedico($campos['condicionesMedicas'], $campos['detalleMedico']); 
        $condJson = json_encode($campos['condicionesMedicas'], JSON_UNESCAPED_UNICODE); 

        $this->db->beginTransaction(); 
        try { 
            // Bloquea la fila del cliente y verifica que no haya superado el límite de 2 respuestas enviadas
            $stmtCount = $this->db->prepare('SELECT enviosRealizados FROM encuestas_entrenamiento WHERE idUsuario = :id LIMIT 1 FOR UPDATE');
            $stmtCount->execute([':id' => $perfil['idUsuario']]);
            $enviosActuales = (int)($stmtCount->fetchColumn() ?: 0);
            if ($enviosActuales >= self::MAX_ENVIOS) {
                $this->db->rollBack();
                throw new DomainException('Has alcanzado el límite máximo de 2 respuestas enviadas para esta encuesta. No se permiten más envíos.');
            }
            
            $sql = "
                INSERT INTO encuestas_entrenamiento (
                    idUsuario, estado, objetivoPrincipal, nivelExperiencia,
                    diasDisponibles, duracionSesionMin, lugarEntrenamiento, pesoKg, estaturaCm,
                    sinCondiciones, condicionesMedicas, detalleMedico, restriccionesAlimenticias,
                    alertaRiesgo, nivelRiesgo, vinculadaPerfil, enviosRealizados, fechaEnvio
                ) VALUES (
                    :idUsuario, 'Enviada', :objetivo, :nivel,
                    :dias, :duracion, :lugar, :peso, :estatura,
                    :sinCond, :condiciones, :detalle, :restAlim,
                    :alerta, :nivelRiesgo, 1, 1, CURRENT_TIMESTAMP
                )
                ON DUPLICATE KEY UPDATE
                    estado = 'Enviada',
                    objetivoPrincipal = VALUES(objetivoPrincipal),
                    nivelExperiencia = VALUES(nivelExperiencia),
                    diasDisponibles = VALUES(diasDisponibles),
                    duracionSesionMin = VALUES(duracionSesionMin),
                    lugarEntrenamiento = VALUES(lugarEntrenamiento),
                    pesoKg = VALUES(pesoKg),
                    estaturaCm = VALUES(estaturaCm),
                    sinCondiciones = VALUES(sinCondiciones),
                    condicionesMedicas = VALUES(condicionesMedicas),
                    detalleMedico = VALUES(detalleMedico),
                    restriccionesAlimenticias = VALUES(restriccionesAlimenticias),
                    alertaRiesgo = VALUES(alertaRiesgo),
                    nivelRiesgo = VALUES(nivelRiesgo),
                    vinculadaPerfil = 1,
                    enviosRealizados = enviosRealizados + 1,
                    fechaEnvio = CURRENT_TIMESTAMP,
                    fechaActualizacion = CURRENT_TIMESTAMP
            "; 
            $this->db->prepare($sql)->execute([ 
                ':idUsuario' => $perfil['idUsuario'], 
                ':objetivo' => $campos['objetivoPrincipal'], 
                ':nivel' => $campos['nivelExperiencia'], 
                ':dias' => $campos['diasDisponibles'], 
                ':duracion' => $campos['duracionSesionMin'], 
                ':lugar' => $campos['lugarEntrenamiento'], 
                ':peso' => $campos['pesoKg'], 
                ':estatura' => $campos['estaturaCm'], 
                ':sinCond' => $campos['sinCondiciones'], 
                ':condiciones' => $condJson, 
                ':detalle' => $campos['detalleMedico'] !== '' ? $campos['detalleMedico'] : null, 
                ':restAlim' => $campos['restriccionesAlimenticias'] !== '' ? $campos['restriccionesAlimenticias'] : null, 
                ':alerta' => $riesgo['detectada'] ? 1 : 0, 
                ':nivelRiesgo' => $riesgo['nivel'], 
            ]); 

            
            $resumenFisico = $riesgo['detectada'] 
                ? trim('[' . strtoupper($riesgo['nivel']) . '] ' . implode(', ', $riesgo['condiciones']) . ($campos['detalleMedico'] !== '' ? ' — ' . $campos['detalleMedico'] : ''))
                : ($campos['detalleMedico'] !== '' ? $campos['detalleMedico'] : 'Sin restricciones físicas reportadas en encuesta'); 

            $setsUsuario = ['restriccionesFisicas = :restFisicas']; 
            $paramsUsuario = [':restFisicas' => $resumenFisico, ':idUsuario' => $perfil['idUsuario']]; 
            if ($campos['restriccionesAlimenticias'] !== '') { 
                $setsUsuario[] = 'restriccionesAlimenticias = :restAlim'; 
                $paramsUsuario[':restAlim'] = $campos['restriccionesAlimenticias']; 
            } 
            $this->db->prepare('UPDATE usuarios SET ' . implode(', ', $setsUsuario) . ' WHERE idUsuario = :idUsuario') 
                ->execute($paramsUsuario); 

            $notificacionesGeneradas = []; 
            $resumenEncuesta = "Objetivo: {$campos['objetivoPrincipal']} | Nivel: {$campos['nivelExperiencia']} | {$campos['diasDisponibles']} días/sem ({$campos['duracionSesionMin']} min) | Lugar: {$campos['lugarEntrenamiento']}."; 

            if ($riesgo['detectada']) { 
                $listaCond = count($riesgo['condiciones']) > 0 ? implode(', ', $riesgo['condiciones']) : 'Reportada en detalle médico'; 
                $detalleExtra = $campos['detalleMedico'] !== '' ? " Detalle: {$campos['detalleMedico']}." : ''; 
                $tituloAlerta = "Alerta médica ({$riesgo['nivel']}): {$perfil['nombre']}"; 
                $mensajeAlerta = "El cliente {$perfil['nombre']} ({$perfil['correo']}) reportó condiciones médicas/riesgo en su encuesta: {$listaCond}.{$detalleExtra} {$resumenEncuesta} Se requiere adaptación segura del plan."; 

                $this->insertarNotificacion('Administrador', null, null, $tituloAlerta, $mensajeAlerta); 
                $notificacionesGeneradas[] = 'Administrador'; 
                $this->insertarNotificacion('Entrenador', null, null, $tituloAlerta, $mensajeAlerta); 
                $notificacionesGeneradas[] = 'Entrenador'; 

                if ($riesgo['requiereNutricionista'] || $campos['restriccionesAlimenticias'] !== '') { 
                    $this->insertarNotificacion('Nutricionista', null, null, $tituloAlerta, $mensajeAlerta); 
                    $notificacionesGeneradas[] = 'Nutricionista'; 
                } 

                
                $this->insertarNotificacion(
                    'Cliente',
                    $perfil['idUsuario'],
                    $perfil['correo'],
                    "Aviso preventivo: condición médica detectada ({$riesgo['nivel']})",
                    "Tus respuestas fueron vinculadas a tu perfil y se alertó a " . implode(', ', $notificacionesGeneradas) . " sobre: {$listaCond}. Tu entrenador adaptará el plan a tu condición."
                ); 
            } else { 
                $tituloNormal = "Encuesta completada: {$perfil['nombre']}"; 
                $mensajeNormal = "{$perfil['nombre']} ({$perfil['correo']}) completó su encuesta sin condiciones médicas de riesgo. {$resumenEncuesta}"; 
                $this->insertarNotificacion('Entrenador', null, null, $tituloNormal, $mensajeNormal); 
                $this->insertarNotificacion('Administrador', null, null, $tituloNormal, $mensajeNormal); 
                $notificacionesGeneradas = ['Administrador', 'Entrenador']; 
            } 

            $this->db->commit(); 
        } catch (Throwable $e) { 
            if ($this->db->inTransaction()) { 
                $this->db->rollBack(); 
            } 
            throw $e; 
        } 

        $actual = $this->obtenerPorUsuario($idUsuario); 
        $enviosFinales = (int)($actual['encuesta']['enviosRealizados'] ?? 1);
        $restantesFinales = (int)($actual['encuesta']['enviosRestantes'] ?? 0);
        $avisoCupo = $restantesFinales > 0
            ? " (Envío {$enviosFinales}/" . self::MAX_ENVIOS . "; te queda {$restantesFinales} envío disponible)."
            : " (Envío {$enviosFinales}/" . self::MAX_ENVIOS . "; has alcanzado el límite máximo de respuestas).";
        return [ 
            'encuesta' => $actual['encuesta'], 
            'vinculadaPerfil' => true, 
            'enviosRealizados' => $enviosFinales,
            'maxEnvios' => self::MAX_ENVIOS,
            'enviosRestantes' => $restantesFinales,
            'limiteAlcanzado' => $enviosFinales >= self::MAX_ENVIOS,
            'alertaMedica' => array_merge($riesgo, ['notificacionesEnviadas' => $notificacionesGeneradas]), 
            'message' => $riesgo['detectada'] 
                ? "Encuesta enviada y vinculada a tu perfil ({$perfil['nombre']}). Se generó una alerta médica ({$riesgo['nivel']}) y se notificó a " . implode(', ', $notificacionesGeneradas) . ".{$avisoCupo}"
                : "Encuesta enviada y vinculada correctamente a tu perfil ({$perfil['nombre']}). Tu equipo ya puede diseñar tu plan personalizado.{$avisoCupo}",
        ]; 
    } 
} 


if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Encuesta.php' && isset($_GET['action'])) { 
    ini_set('display_errors', '0'); 
    error_reporting(E_ALL); 
    session_start(); 
    header('Content-Type: application/json; charset=utf-8'); 

    $responder = static function (int $status, array $data): void { 
        http_response_code($status); 
        echo json_encode($data, JSON_UNESCAPED_UNICODE); 
        exit; 
    }; 

    try { 
        $idUsuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : 0; 
        $rol = (string)($_SESSION['usuario_rol'] ?? ''); 
        if ($idUsuario <= 0) { 
            $responder(401, ['ok' => false, 'message' => 'Inicia sesión como cliente para acceder a tu encuesta.']); 
        } 
        if (mb_strtolower(trim($rol), 'UTF-8') !== 'cliente') { 
            $responder(403, ['ok' => false, 'message' => 'Esta encuesta es exclusiva para cuentas de Cliente.']); 
        } 

        $modelo = new Encuesta(); 
        $action = (string)($_GET['action'] ?? ''); 
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')); 

        $raw = file_get_contents('php://input'); 
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) 
            ? json_decode($raw, true) 
            : $_POST; 

        if ($action === 'obtener' && $method === 'GET') { 
            $res = $modelo->obtenerPorUsuario($idUsuario); 
            $responder(200, [ 
                'ok' => true, 
                'perfil' => $res['perfil'], 
                'encuesta' => $res['encuesta'], 
            ]); 
        } 

        if ($action === 'guardarBorrador' && $method === 'POST') { 
            $res = $modelo->guardarBorrador($idUsuario, $body); 
            $responder(200, array_merge(['ok' => true], $res)); 
        } 

        if ($action === 'enviar' && $method === 'POST') { 
            $res = $modelo->enviarEncuestaDefinitiva($idUsuario, $body); 
            $responder(200, array_merge(['ok' => true], $res)); 
        } 

        $responder(400, ['ok' => false, 'message' => 'Acción de encuesta no reconocida.']); 
    } catch (InvalidArgumentException $e) { 
        $responder(400, ['ok' => false, 'message' => $e->getMessage()]); 
    } catch (DomainException $e) { 
        $responder(409, ['ok' => false, 'limiteAlcanzado' => true, 'message' => $e->getMessage()]); 
    } catch (RuntimeException $e) { 
        $responder(404, ['ok' => false, 'message' => $e->getMessage()]); 
    } catch (Throwable $e) { 
        $responder(500, ['ok' => false, 'message' => 'Error al procesar la encuesta: ' . $e->getMessage()]); 
    } 
} 
