<?php // Inicia el script PHP del modelo Encuesta y su endpoint HTTP JSON para clientes

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión PDO a MySQL

class Encuesta // Gestiona borradores, envío definitivo, vinculación al perfil y alertas médicas de encuestas de entrenamiento
{ // Abre la clase Encuesta
    private PDO $db; // Almacena la conexión PDO activa con MySQL

    public function __construct() // Constructor que inicializa la conexión y garantiza la tabla de encuestas
    { // Abre el constructor
        $this->db = (new conexion())->conectar(); // Conecta a la base de datos fitboom
        $this->asegurarEsquema(); // Crea las tablas requeridas si aún no existen
    } // Cierra el constructor

    private function asegurarEsquema(): void // Crea la tabla encuestas_entrenamiento y notificaciones si no existen
    { // Abre asegurarEsquema
        // Crea la tabla principal donde cada cliente guarda su borrador o encuesta definitiva vinculada a su perfil
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS encuestas_entrenamiento (
                idEncuesta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idUsuario INT UNSIGNED NOT NULL,
                idCliente INT UNSIGNED NULL,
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
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                fechaEnvio DATETIME NULL,
                UNIQUE KEY uq_encuesta_usuario (idUsuario),
                INDEX idx_encuesta_cliente (idCliente),
                INDEX idx_encuesta_estado (estado)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        "); // Cierra creación de encuestas_entrenamiento

        // Asegura que exista la tabla notificaciones para emitir alertas ante condiciones médicas o de riesgo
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
        "); // Cierra creación de notificaciones
    } // Cierra asegurarEsquema

    public function obtenerDatosPerfil(int $idUsuario): ?array // Obtiene los datos del usuario y su idCliente asociado
    { // Abre obtenerDatosPerfil
        // Consulta la fila del usuario y busca su registro relacionado en clientes
        $stmt = $this->db->prepare("
            SELECT u.idUsuario, u.Nombre, u.Apellido, u.Correo, u.Rol, c.idCliente
            FROM usuarios u
            LEFT JOIN clientes c ON c.idUsuario = u.idUsuario
            WHERE u.idUsuario = :id
            LIMIT 1
        "); // Cierra consulta de perfil
        $stmt->execute([':id' => $idUsuario]); // Ejecuta con el ID del usuario autenticado
        $fila = $stmt->fetch(); // Obtiene el registro encontrado
        if (!$fila) { // Si no se halló el usuario
            return null; // Retorna null
        } // Cierra verificación de existencia
        $nombreCompleto = trim((string)($fila['Nombre'] ?? '') . ' ' . (string)($fila['Apellido'] ?? '')); // Compone el nombre completo
        return [ // Devuelve el resumen del perfil del cliente
            'idUsuario' => (int)$fila['idUsuario'], // ID en tabla usuarios
            'idCliente' => isset($fila['idCliente']) && $fila['idCliente'] !== null ? (int)$fila['idCliente'] : null, // ID en tabla clientes si existe
            'nombre' => $nombreCompleto !== '' ? $nombreCompleto : 'Cliente', // Nombre visible del cliente
            'correo' => (string)($fila['Correo'] ?? ''), // Correo electrónico del cliente
            'rol' => (string)($fila['Rol'] ?? 'Cliente'), // Rol del usuario
        ]; // Cierra retorno del perfil
    } // Cierra obtenerDatosPerfil

    public function evaluarRiesgoMedico(array $condiciones, string $detalleMedico = ''): array // Analiza condiciones marcadas y texto libre para detectar riesgo médico
    { // Abre evaluarRiesgoMedico
        $listaLimpia = []; // Almacena las condiciones médicas reales (excluyendo "Ninguna")
        foreach ($condiciones as $cond) { // Recorre cada condición enviada desde el formulario
            $txt = trim((string)$cond); // Limpia espacios externos
            if ($txt === '' || mb_strtolower($txt, 'UTF-8') === 'ninguna') { // Omite entradas vacías o "Ninguna"
                continue; // Pasa al siguiente elemento
            } // Cierra filtro de entradas sin riesgo
            if (!in_array($txt, $listaLimpia, true)) { // Evita duplicados en la lista
                $listaLimpia[] = $txt; // Agrega la condición detectada
            } // Cierra control de duplicados
        } // Cierra recorrido de condiciones

        $textoAnalisis = mb_strtolower(implode(' ', $listaLimpia) . ' ' . $detalleMedico, 'UTF-8'); // Combina condiciones y notas en minúsculas para análisis de palabras clave

        $palabrasAltoRiesgo = [ // Palabras clave que indican riesgo médico alto (requieren precaución prioritaria)
            'cardiac', 'cardíac', 'corazon', 'corazón', 'hipertensi', 'presion alta', 'presión alta',
            'dolor en el pecho', 'mareo', 'desmayo', 'embaraz', 'postparto', 'hernia', 'columna',
            'cirugia', 'cirugía', 'infarto', 'arritmia',
        ]; // Cierra lista de alto riesgo

        $palabrasModeradoRiesgo = [ // Palabras clave que indican riesgo moderado (requieren adaptación técnica/nutricional)
            'asma', 'respirator', 'diabet', 'lesion', 'lesión', 'rodilla', 'hombro', 'espalda',
            'tobillo', 'fractura', 'esguince', 'articular', 'tendinitis', 'lumbalgia', 'escoliosis',
        ]; // Cierra lista de riesgo moderado

        $alto = false; // Bandera de riesgo alto
        $moderado = false; // Bandera de riesgo moderado

        foreach ($palabrasAltoRiesgo as $kw) { // Evalúa coincidencias de riesgo alto
            if (mb_strpos($textoAnalisis, $kw, 0, 'UTF-8') !== false) { // Si encontró una palabra clave de riesgo alto
                $alto = true; // Marca nivel alto
                break; // No necesita seguir buscando en alto riesgo
            } // Cierra verificación de palabra clave alta
        } // Cierra ciclo de alto riesgo

        if (!$alto) { // Si no fue alto, evalúa si corresponde a riesgo moderado
            foreach ($palabrasModeradoRiesgo as $kw) { // Recorre palabras de riesgo moderado
                if (mb_strpos($textoAnalisis, $kw, 0, 'UTF-8') !== false) { // Si encontró coincidencia
                    $moderado = true; // Marca nivel moderado
                    break; // Finaliza búsqueda
                } // Cierra verificación moderada
            } // Cierra ciclo moderado
        } // Cierra evaluación moderada

        if (!$alto && !$moderado && count($listaLimpia) > 0) { // Si el cliente marcó alguna condición médica no listada arriba
            $moderado = true; // Se clasifica al menos como riesgo moderado
        } // Cierra respaldo por condición marcada

        $detectada = $alto || $moderado; // Indica si existe cualquier condición médica o de riesgo
        $nivel = $alto ? 'Alto' : ($moderado ? 'Moderado' : 'Bajo'); // Determina la clasificación final

        $requiereNutri = ( // Determina si la condición también debe alertar al Nutricionista
            mb_strpos($textoAnalisis, 'diabet', 0, 'UTF-8') !== false ||
            mb_strpos($textoAnalisis, 'hipertensi', 0, 'UTF-8') !== false ||
            mb_strpos($textoAnalisis, 'embaraz', 0, 'UTF-8') !== false
        ); // Cierra validación para nutricionista

        $mensaje = ''; // Construye un mensaje preventivo claro para el cliente
        if ($nivel === 'Alto') { // Mensaje para riesgo alto
            $mensaje = 'Se detectaron condiciones médicas de riesgo ALTO. Se generó una alerta prioritaria para el Administrador y los Entrenadores; se recomienda contar con autorización médica antes de iniciar cargas intensas.';
        } elseif ($nivel === 'Moderado') { // Mensaje para riesgo moderado
            $mensaje = 'Se detectaron condiciones médicas o lesiones de riesgo MODERADO. Se notificó al equipo para adaptar los ejercicios de forma segura y sin impacto perjudicial.';
        } // Cierra construcción del mensaje preventivo

        return [ // Devuelve el diagnóstico completo de riesgo
            'detectada' => $detectada, // true si hay condición médica o riesgo
            'nivel' => $nivel, // Bajo, Moderado o Alto
            'condiciones' => $listaLimpia, // Lista limpia de condiciones marcadas
            'requiereNutricionista' => $requiereNutri, // Si también requiere aviso al Nutricionista
            'mensaje' => $mensaje, // Mensaje preventivo legible
        ]; // Cierra retorno de evaluación médica
    } // Cierra evaluarRiesgoMedico

    private function formatearEncuesta(?array $fila, array $perfil): ?array // Normaliza la fila SQL de encuesta para devolverla en JSON
    { // Abre formatearEncuesta
        if (!$fila) { // Si el cliente aún no tiene borrador ni encuesta enviada
            return null; // Retorna null
        } // Cierra verificación de fila vacía
        $condiciones = json_decode((string)($fila['condicionesMedicas'] ?? '[]'), true); // Decodifica las condiciones médicas guardadas en JSON
        if (!is_array($condiciones)) { // Respaldo si no era JSON válido
            $condiciones = []; // Usa arreglo vacío
        } // Cierra validación de condiciones
        $riesgo = $this->evaluarRiesgoMedico($condiciones, (string)($fila['detalleMedico'] ?? '')); // Recalcula la evaluación médica

        return [ // Construye el objeto limpio de encuesta para el frontend
            'idEncuesta' => (int)$fila['idEncuesta'], // ID de la encuesta
            'idUsuario' => (int)$fila['idUsuario'], // ID del usuario vinculado
            'idCliente' => isset($fila['idCliente']) && $fila['idCliente'] !== null ? (int)$fila['idCliente'] : $perfil['idCliente'], // ID del cliente vinculado
            'estado' => (string)$fila['estado'], // Borrador o Enviada
            'objetivoPrincipal' => (string)($fila['objetivoPrincipal'] ?? ''), // Objetivo elegido
            'nivelExperiencia' => (string)($fila['nivelExperiencia'] ?? ''), // Nivel físico
            'diasDisponibles' => $fila['diasDisponibles'] !== null ? (int)$fila['diasDisponibles'] : '', // Días por semana
            'duracionSesionMin' => $fila['duracionSesionMin'] !== null ? (int)$fila['duracionSesionMin'] : '', // Duración por sesión
            'lugarEntrenamiento' => (string)($fila['lugarEntrenamiento'] ?? ''), // Lugar donde entrena
            'pesoKg' => $fila['pesoKg'] !== null ? (float)$fila['pesoKg'] : '', // Peso corporal
            'estaturaCm' => $fila['estaturaCm'] !== null ? (int)$fila['estaturaCm'] : '', // Estatura en centímetros
            'sinCondiciones' => (int)($fila['sinCondiciones'] ?? 0) === 1, // Bandera de "Ninguna condición médica"
            'condicionesMedicas' => $condiciones, // Lista de condiciones marcadas
            'detalleMedico' => (string)($fila['detalleMedico'] ?? ''), // Notas médicas o lesiones
            'restriccionesAlimenticias' => (string)($fila['restriccionesAlimenticias'] ?? ''), // Alergias o intolerancias
            'alertaRiesgo' => (int)($fila['alertaRiesgo'] ?? 0) === 1, // Bandera de riesgo detectado
            'nivelRiesgo' => (string)($fila['nivelRiesgo'] ?? 'Bajo'), // Nivel de riesgo
            'vinculadaPerfil' => (int)($fila['vinculadaPerfil'] ?? 0) === 1, // Confirma si está vinculada al perfil
            'fechaActualizacion' => $fila['fechaActualizacion'] ?? null, // Última fecha de guardado
            'fechaEnvio' => $fila['fechaEnvio'] ?? null, // Fecha de envío definitivo
            'alertaMedica' => $riesgo, // Detalle de alerta médica para mostrar en interfaz
            'vinculacionPerfil' => [ // Datos visibles que confirman la vinculación con el perfil del cliente
                'idUsuario' => $perfil['idUsuario'], // ID del perfil
                'idCliente' => $perfil['idCliente'], // ID de cliente
                'nombreCliente' => $perfil['nombre'], // Nombre completo del cliente
                'correoCliente' => $perfil['correo'], // Correo del cliente
            ], // Cierra resumen de vinculación
        ]; // Cierra objeto formateado
    } // Cierra formatearEncuesta

    public function obtenerPorUsuario(int $idUsuario): array // Consulta la encuesta o borrador guardado para un usuario autenticado
    { // Abre obtenerPorUsuario
        $perfil = $this->obtenerDatosPerfil($idUsuario); // Obtiene el perfil del cliente
        if (!$perfil) { // Si no existe el usuario en la tabla usuarios
            throw new RuntimeException('No se encontró el perfil del cliente.'); // Lanza error 404
        } // Cierra validación de perfil

        $stmt = $this->db->prepare('SELECT * FROM encuestas_entrenamiento WHERE idUsuario = :id LIMIT 1'); // Consulta la encuesta del usuario
        $stmt->execute([':id' => $idUsuario]); // Ejecuta pasando el ID
        $fila = $stmt->fetch() ?: null; // Obtiene la fila o null si aún no existe

        return [ // Devuelve perfil y encuesta actual (o null)
            'perfil' => $perfil, // Datos del perfil del cliente
            'encuesta' => $this->formatearEncuesta($fila, $perfil), // Encuesta normalizada o null
        ]; // Cierra retorno
    } // Cierra obtenerPorUsuario

    private function normalizarEntrada(array $data): array // Extrae y limpia todos los campos enviados por el formulario de encuesta
    { // Abre normalizarEntrada
        $condicionesRaw = $data['condicionesMedicas'] ?? []; // Lee las condiciones médicas seleccionadas
        if (!is_array($condicionesRaw)) { // Garantiza que siempre sea un arreglo
            $condicionesRaw = []; // Usa arreglo vacío si vino en otro formato
        } // Cierra normalización de arreglo

        $diasRaw = $data['diasDisponibles'] ?? ''; // Lee días disponibles
        $durRaw = $data['duracionSesionMin'] ?? ''; // Lee duración por sesión
        $pesoRaw = $data['pesoKg'] ?? ''; // Lee peso en kg
        $estRaw = $data['estaturaCm'] ?? ''; // Lee estatura en cm

        return [ // Retorna estructura limpia lista para guardar borrador o validar envío
            'objetivoPrincipal' => trim((string)($data['objetivoPrincipal'] ?? '')), // Objetivo principal
            'nivelExperiencia' => trim((string)($data['nivelExperiencia'] ?? '')), // Nivel de experiencia
            'diasDisponibles' => ($diasRaw !== '' && is_numeric($diasRaw)) ? (int)$diasRaw : null, // Días por semana o null
            'duracionSesionMin' => ($durRaw !== '' && is_numeric($durRaw)) ? (int)$durRaw : null, // Minutos por sesión o null
            'lugarEntrenamiento' => trim((string)($data['lugarEntrenamiento'] ?? '')), // Lugar de entrenamiento
            'pesoKg' => ($pesoRaw !== '' && is_numeric($pesoRaw)) ? round((float)$pesoRaw, 2) : null, // Peso en kg o null
            'estaturaCm' => ($estRaw !== '' && is_numeric($estRaw)) ? (int)$estRaw : null, // Estatura en cm o null
            'sinCondiciones' => !empty($data['sinCondiciones']) ? 1 : 0, // Marcador de "Sin condiciones médicas"
            'condicionesMedicas' => array_values(array_unique(array_filter(array_map(static fn($v) => trim((string)$v), $condicionesRaw)))), // Lista deduplicada de condiciones
            'detalleMedico' => trim((string)($data['detalleMedico'] ?? '')), // Detalle médico opcional
            'restriccionesAlimenticias' => trim((string)($data['restriccionesAlimenticias'] ?? '')), // Restricciones alimenticias opcionales
        ]; // Cierra arreglo normalizado
    } // Cierra normalizarEntrada

    public function guardarBorrador(int $idUsuario, array $data): array // Guarda el avance parcial de la encuesta como borrador en MySQL
    { // Abre guardarBorrador
        $perfil = $this->obtenerDatosPerfil($idUsuario); // Obtiene los datos del perfil del cliente
        if (!$perfil) { // Verifica existencia del cliente
            throw new RuntimeException('No se encontró el perfil del cliente.'); // Error 404 si no existe
        } // Cierra validación de perfil

        $campos = $this->normalizarEntrada($data); // Limpia los datos enviados
        $riesgo = $this->evaluarRiesgoMedico($campos['condicionesMedicas'], $campos['detalleMedico']); // Evalúa riesgo preliminar
        $condJson = json_encode($campos['condicionesMedicas'], JSON_UNESCAPED_UNICODE); // Serializa condiciones en JSON

        // Inserta un nuevo borrador o actualiza el existente manteniendo estado 'Borrador'
        $sql = "
            INSERT INTO encuestas_entrenamiento (
                idUsuario, idCliente, estado, objetivoPrincipal, nivelExperiencia,
                diasDisponibles, duracionSesionMin, lugarEntrenamiento, pesoKg, estaturaCm,
                sinCondiciones, condicionesMedicas, detalleMedico, restriccionesAlimenticias,
                alertaRiesgo, nivelRiesgo, vinculadaPerfil
            ) VALUES (
                :idUsuario, :idCliente, 'Borrador', :objetivo, :nivel,
                :dias, :duracion, :lugar, :peso, :estatura,
                :sinCond, :condiciones, :detalle, :restAlim,
                :alerta, :nivelRiesgo, 0
            )
            ON DUPLICATE KEY UPDATE
                idCliente = VALUES(idCliente),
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
        "; // Cierra UPSERT de borrador
        $stmt = $this->db->prepare($sql); // Prepara la consulta UPSERT
        $stmt->execute([ // Ejecuta el guardado del borrador
            ':idUsuario' => $perfil['idUsuario'], // ID usuario
            ':idCliente' => $perfil['idCliente'], // ID cliente
            ':objetivo' => $campos['objetivoPrincipal'] !== '' ? $campos['objetivoPrincipal'] : null, // Objetivo parcial o null
            ':nivel' => $campos['nivelExperiencia'] !== '' ? $campos['nivelExperiencia'] : null, // Nivel parcial o null
            ':dias' => $campos['diasDisponibles'], // Días o null
            ':duracion' => $campos['duracionSesionMin'], // Duración o null
            ':lugar' => $campos['lugarEntrenamiento'] !== '' ? $campos['lugarEntrenamiento'] : null, // Lugar o null
            ':peso' => $campos['pesoKg'], // Peso o null
            ':estatura' => $campos['estaturaCm'], // Estatura o null
            ':sinCond' => $campos['sinCondiciones'], // Sin condiciones
            ':condiciones' => $condJson, // Condiciones JSON
            ':detalle' => $campos['detalleMedico'] !== '' ? $campos['detalleMedico'] : null, // Detalle médico
            ':restAlim' => $campos['restriccionesAlimenticias'] !== '' ? $campos['restriccionesAlimenticias'] : null, // Restricciones alimenticias
            ':alerta' => $riesgo['detectada'] ? 1 : 0, // Bandera de riesgo preliminar
            ':nivelRiesgo' => $riesgo['nivel'], // Nivel de riesgo
        ]); // Cierra ejecución del borrador

        $actual = $this->obtenerPorUsuario($idUsuario); // Recupera la fila actualizada
        return [ // Devuelve el borrador guardado y su evaluación preliminar
            'encuesta' => $actual['encuesta'], // Objeto encuesta en estado Borrador
            'alertaMedica' => $riesgo, // Advertencia preliminar si marcó condiciones médicas
            'message' => 'Borrador guardado correctamente. Puedes continuar y enviarlo de forma definitiva cuando estés listo.', // Confirmación al cliente
        ]; // Cierra retorno de guardarBorrador
    } // Cierra guardarBorrador

    private function insertarNotificacion(string $rolDestino, ?int $idUsuarioDestino, ?string $correoDestino, string $titulo, string $mensaje): void // Registra una notificación en la tabla notificaciones
    { // Abre insertarNotificacion
        // Inserta la notificación dirigida al rol o usuario específico
        $stmt = $this->db->prepare("
            INSERT INTO notificaciones (idSolicitud, rolDestino, idUsuarioDestino, correoDestino, titulo, mensaje, leida)
            VALUES (NULL, :rol, :idUsuario, :correo, :titulo, :mensaje, 0)
        "); // Cierra preparación del INSERT
        $stmt->execute([ // Ejecuta el guardado de la notificación
            ':rol' => $rolDestino, // Rol destinatario
            ':idUsuario' => $idUsuarioDestino, // Usuario específico o null para todo el rol
            ':correo' => $correoDestino, // Correo destino si aplica
            ':titulo' => mb_substr($titulo, 0, 160, 'UTF-8'), // Título limitado a 160 caracteres
            ':mensaje' => $mensaje, // Cuerpo completo del mensaje
        ]); // Cierra ejecución del INSERT
    } // Cierra insertarNotificacion

    public function enviarEncuestaDefinitiva(int $idUsuario, array $data): array // Valida campos obligatorios, vincula al perfil y genera alertas médicas si hay riesgo
    { // Abre enviarEncuestaDefinitiva
        $perfil = $this->obtenerDatosPerfil($idUsuario); // Obtiene el perfil del cliente
        if (!$perfil) { // Valida existencia del perfil
            throw new RuntimeException('No se encontró el perfil del cliente.'); // Error 404
        } // Cierra validación de perfil

        $campos = $this->normalizarEntrada($data); // Limpia los datos recibidos
        $faltantes = []; // Almacena nombres legibles de campos obligatorios faltantes o inválidos

        if ($campos['objetivoPrincipal'] === '') { // Valida objetivo obligatorio
            $faltantes[] = 'Objetivo principal'; // Agrega a faltantes
        } // Cierra validación objetivo
        if ($campos['nivelExperiencia'] === '') { // Valida nivel obligatorio
            $faltantes[] = 'Nivel de experiencia'; // Agrega a faltantes
        } // Cierra validación nivel
        if ($campos['diasDisponibles'] === null || $campos['diasDisponibles'] < 1 || $campos['diasDisponibles'] > 7) { // Valida días entre 1 y 7
            $faltantes[] = 'Días disponibles por semana (1 a 7)'; // Agrega a faltantes
        } // Cierra validación días
        if ($campos['duracionSesionMin'] === null || $campos['duracionSesionMin'] < 15 || $campos['duracionSesionMin'] > 180) { // Valida duración válida
            $faltantes[] = 'Duración de cada sesión'; // Agrega a faltantes
        } // Cierra validación duración
        if ($campos['lugarEntrenamiento'] === '') { // Valida lugar obligatorio
            $faltantes[] = 'Lugar de entrenamiento'; // Agrega a faltantes
        } // Cierra validación lugar
        if ($campos['pesoKg'] === null || $campos['pesoKg'] < 25 || $campos['pesoKg'] > 300) { // Valida peso realista
            $faltantes[] = 'Peso actual en kg (25 a 300)'; // Agrega a faltantes
        } // Cierra validación peso
        if ($campos['estaturaCm'] === null || $campos['estaturaCm'] < 100 || $campos['estaturaCm'] > 250) { // Valida estatura realista
            $faltantes[] = 'Estatura en cm (100 a 250)'; // Agrega a faltantes
        } // Cierra validación estatura
        if ($campos['sinCondiciones'] === 0 && count($campos['condicionesMedicas']) === 0) { // Exige declarar condiciones médicas o confirmar "Ninguna"
            $faltantes[] = 'Declaración de salud (marca tus condiciones médicas o selecciona "Ninguna")'; // Agrega a faltantes
        } // Cierra validación de declaración médica

        if (count($faltantes) > 0) { // Si falta algún campo obligatorio, detiene el envío
            throw new InvalidArgumentException('Completa todos los campos obligatorios antes de enviar: ' . implode(', ', $faltantes) . '.'); // Lanza error 400 detallado
        } // Cierra validación de campos obligatorios

        $riesgo = $this->evaluarRiesgoMedico($campos['condicionesMedicas'], $campos['detalleMedico']); // Evalúa condiciones médicas y riesgo
        $condJson = json_encode($campos['condicionesMedicas'], JSON_UNESCAPED_UNICODE); // Serializa condiciones en JSON

        $this->db->beginTransaction(); // Inicia transacción para garantizar persistencia atómica de encuesta, perfil y notificaciones
        try { // Abre bloque transaccional
            // Inserta o actualiza la encuesta como Enviada y vinculada al perfil del cliente
            $sql = "
                INSERT INTO encuestas_entrenamiento (
                    idUsuario, idCliente, estado, objetivoPrincipal, nivelExperiencia,
                    diasDisponibles, duracionSesionMin, lugarEntrenamiento, pesoKg, estaturaCm,
                    sinCondiciones, condicionesMedicas, detalleMedico, restriccionesAlimenticias,
                    alertaRiesgo, nivelRiesgo, vinculadaPerfil, fechaEnvio
                ) VALUES (
                    :idUsuario, :idCliente, 'Enviada', :objetivo, :nivel,
                    :dias, :duracion, :lugar, :peso, :estatura,
                    :sinCond, :condiciones, :detalle, :restAlim,
                    :alerta, :nivelRiesgo, 1, CURRENT_TIMESTAMP
                )
                ON DUPLICATE KEY UPDATE
                    idCliente = VALUES(idCliente),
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
                    fechaEnvio = CURRENT_TIMESTAMP,
                    fechaActualizacion = CURRENT_TIMESTAMP
            "; // Cierra UPSERT definitivo
            $this->db->prepare($sql)->execute([ // Ejecuta el guardado definitivo
                ':idUsuario' => $perfil['idUsuario'], // ID del usuario
                ':idCliente' => $perfil['idCliente'], // ID del cliente
                ':objetivo' => $campos['objetivoPrincipal'], // Objetivo validado
                ':nivel' => $campos['nivelExperiencia'], // Nivel validado
                ':dias' => $campos['diasDisponibles'], // Días validados
                ':duracion' => $campos['duracionSesionMin'], // Duración validada
                ':lugar' => $campos['lugarEntrenamiento'], // Lugar validado
                ':peso' => $campos['pesoKg'], // Peso validado
                ':estatura' => $campos['estaturaCm'], // Estatura validada
                ':sinCond' => $campos['sinCondiciones'], // Sin condiciones
                ':condiciones' => $condJson, // Condiciones JSON
                ':detalle' => $campos['detalleMedico'] !== '' ? $campos['detalleMedico'] : null, // Detalle médico
                ':restAlim' => $campos['restriccionesAlimenticias'] !== '' ? $campos['restriccionesAlimenticias'] : null, // Restricciones alimenticias
                ':alerta' => $riesgo['detectada'] ? 1 : 0, // Alerta de riesgo
                ':nivelRiesgo' => $riesgo['nivel'], // Nivel de riesgo
            ]); // Cierra ejecución del UPSERT

            // Vincula automáticamente las condiciones físicas y alimenticias al perfil del cliente en la tabla usuarios
            $resumenFisico = $riesgo['detectada'] // Compone el texto clínico para usuarios.restriccionesFisicas
                ? trim('[' . strtoupper($riesgo['nivel']) . '] ' . implode(', ', $riesgo['condiciones']) . ($campos['detalleMedico'] !== '' ? ' — ' . $campos['detalleMedico'] : ''))
                : ($campos['detalleMedico'] !== '' ? $campos['detalleMedico'] : 'Sin restricciones físicas reportadas en encuesta'); // Texto si no reportó riesgo

            $setsUsuario = ['restriccionesFisicas = :restFisicas']; // Prepara actualización del perfil
            $paramsUsuario = [':restFisicas' => $resumenFisico, ':idUsuario' => $perfil['idUsuario']]; // Enlaza restricciones físicas
            if ($campos['restriccionesAlimenticias'] !== '') { // Si informó restricciones alimenticias, también las vincula al perfil
                $setsUsuario[] = 'restriccionesAlimenticias = :restAlim'; // Añade columna alimenticia al UPDATE
                $paramsUsuario[':restAlim'] = $campos['restriccionesAlimenticias']; // Enlaza valor alimenticio
            } // Cierra sincronización alimenticia
            $this->db->prepare('UPDATE usuarios SET ' . implode(', ', $setsUsuario) . ' WHERE idUsuario = :idUsuario') // Actualiza la tabla usuarios
                ->execute($paramsUsuario); // Ejecuta la vinculación en el perfil

            $notificacionesGeneradas = []; // Registra a qué roles se emitieron notificaciones
            $resumenEncuesta = "Objetivo: {$campos['objetivoPrincipal']} | Nivel: {$campos['nivelExperiencia']} | {$campos['diasDisponibles']} días/sem ({$campos['duracionSesionMin']} min) | Lugar: {$campos['lugarEntrenamiento']}."; // Resumen legible del perfil de entrenamiento

            if ($riesgo['detectada']) { // Si se detectaron condiciones médicas o de riesgo, genera alertas prioritarias
                $listaCond = count($riesgo['condiciones']) > 0 ? implode(', ', $riesgo['condiciones']) : 'Reportada en detalle médico'; // Detalle de condiciones
                $detalleExtra = $campos['detalleMedico'] !== '' ? " Detalle: {$campos['detalleMedico']}." : ''; // Notas adicionales
                $tituloAlerta = "Alerta médica ({$riesgo['nivel']}): {$perfil['nombre']}"; // Título claro de alerta
                $mensajeAlerta = "El cliente {$perfil['nombre']} ({$perfil['correo']}) reportó condiciones médicas/riesgo en su encuesta: {$listaCond}.{$detalleExtra} {$resumenEncuesta} Se requiere adaptación segura del plan."; // Mensaje completo de alerta

                $this->insertarNotificacion('Administrador', null, null, $tituloAlerta, $mensajeAlerta); // Notifica al Administrador
                $notificacionesGeneradas[] = 'Administrador'; // Registra destinatario
                $this->insertarNotificacion('Entrenador', null, null, $tituloAlerta, $mensajeAlerta); // Notifica a los Entrenadores
                $notificacionesGeneradas[] = 'Entrenador'; // Registra destinatario

                if ($riesgo['requiereNutricionista'] || $campos['restriccionesAlimenticias'] !== '') { // Notifica al Nutricionista si hay implicación metabólica o alimenticia
                    $this->insertarNotificacion('Nutricionista', null, null, $tituloAlerta, $mensajeAlerta); // Envía alerta al Nutricionista
                    $notificacionesGeneradas[] = 'Nutricionista'; // Registra destinatario
                } // Cierra alerta a nutricionista

                // Emite también una notificación preventiva visible en la bandeja del propio cliente
                $this->insertarNotificacion(
                    'Cliente',
                    $perfil['idUsuario'],
                    $perfil['correo'],
                    "Aviso preventivo: condición médica detectada ({$riesgo['nivel']})",
                    "Tus respuestas fueron vinculadas a tu perfil y se alertó a " . implode(', ', $notificacionesGeneradas) . " sobre: {$listaCond}. Tu entrenador adaptará el plan a tu condición."
                ); // Cierra notificación al cliente
            } else { // Si no hubo riesgo médico, notifica al equipo que la encuesta está lista para diseñar el plan
                $tituloNormal = "Encuesta completada: {$perfil['nombre']}"; // Título estándar
                $mensajeNormal = "{$perfil['nombre']} ({$perfil['correo']}) completó su encuesta sin condiciones médicas de riesgo. {$resumenEncuesta}"; // Detalle estándar
                $this->insertarNotificacion('Entrenador', null, null, $tituloNormal, $mensajeNormal); // Notifica a los Entrenadores
                $this->insertarNotificacion('Administrador', null, null, $tituloNormal, $mensajeNormal); // Notifica al Administrador
                $notificacionesGeneradas = ['Administrador', 'Entrenador']; // Registra destinatarios
            } // Cierra generación de alertas/notificaciones

            $this->db->commit(); // Confirma todas las operaciones en MySQL
        } catch (Throwable $e) { // Si ocurre algún error durante la transacción
            if ($this->db->inTransaction()) { // Revierte si sigue activa
                $this->db->rollBack(); // Deshace cambios parciales
            } // Cierra rollback
            throw $e; // Relanza la excepción
        } // Cierra try/catch transaccional

        $actual = $this->obtenerPorUsuario($idUsuario); // Recupera la encuesta definitiva vinculada
        return [ // Retorna la respuesta completa confirmando vinculación y alertas
            'encuesta' => $actual['encuesta'], // Encuesta definitiva guardada
            'vinculadaPerfil' => true, // Confirmación explícita de vinculación al perfil
            'alertaMedica' => array_merge($riesgo, ['notificacionesEnviadas' => $notificacionesGeneradas]), // Detalle de alerta médica y roles notificados
            'message' => $riesgo['detectada'] // Mensaje principal según haya riesgo o no
                ? "Encuesta enviada y vinculada a tu perfil ({$perfil['nombre']}). Se generó una alerta médica ({$riesgo['nivel']}) y se notificó a " . implode(', ', $notificacionesGeneradas) . '.'
                : "Encuesta enviada y vinculada correctamente a tu perfil ({$perfil['nombre']}). Tu equipo ya puede diseñar tu plan personalizado.",
        ]; // Cierra retorno de enviarEncuestaDefinitiva
    } // Cierra enviarEncuestaDefinitiva
} // Cierra la clase Encuesta

// Endpoint HTTP JSON cuando se invoca directamente desde EncuestaController.js
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Encuesta.php' && isset($_GET['action'])) { // Verifica invocación directa con acción
    ini_set('display_errors', '0'); // Evita salidas HTML que rompan JSON
    error_reporting(E_ALL); // Activa reporte interno
    session_start(); // Inicia o reanuda sesión PHP
    header('Content-Type: application/json; charset=utf-8'); // Define respuesta JSON UTF-8

    $responder = static function (int $status, array $data): void { // Emite respuesta JSON y termina ejecución
        http_response_code($status); // Asigna código HTTP
        echo json_encode($data, JSON_UNESCAPED_UNICODE); // Serializa a JSON
        exit; // Finaliza ejecución
    }; // Cierra $responder

    try { // Bloque principal del endpoint
        $idUsuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : 0; // Lee ID de sesión
        $rol = (string)($_SESSION['usuario_rol'] ?? ''); // Lee rol de sesión
        if ($idUsuario <= 0) { // Valida que exista sesión iniciada
            $responder(401, ['ok' => false, 'message' => 'Inicia sesión como cliente para acceder a tu encuesta.']); // Error 401
        } // Cierra verificación de sesión
        if (mb_strtolower(trim($rol), 'UTF-8') !== 'cliente') { // Restringe este endpoint al rol Cliente
            $responder(403, ['ok' => false, 'message' => 'Esta encuesta es exclusiva para cuentas de Cliente.']); // Error 403
        } // Cierra verificación de rol

        $modelo = new Encuesta(); // Instancia el modelo Encuesta
        $action = (string)($_GET['action'] ?? ''); // Lee acción por GET
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')); // Lee método HTTP

        $raw = file_get_contents('php://input'); // Lee cuerpo crudo
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) // Verifica JSON válido
            ? json_decode($raw, true) // Decodifica JSON
            : $_POST; // Respaldo $_POST

        if ($action === 'obtener' && $method === 'GET') { // Consulta el borrador o encuesta enviada del cliente actual
            $res = $modelo->obtenerPorUsuario($idUsuario); // Consulta en MySQL
            $responder(200, [ // Responde 200 OK
                'ok' => true, // Éxito
                'perfil' => $res['perfil'], // Datos del perfil del cliente
                'encuesta' => $res['encuesta'], // Encuesta/borrador o null
            ]); // Cierra respuesta obtener
        } // Cierra ruta obtener

        if ($action === 'guardarBorrador' && $method === 'POST') { // Guarda borrador parcial sin exigir todos los campos obligatorios
            $res = $modelo->guardarBorrador($idUsuario, $body); // Guarda en encuestas_entrenamiento
            $responder(200, array_merge(['ok' => true], $res)); // Responde 200 OK con el borrador
        } // Cierra ruta guardarBorrador

        if ($action === 'enviar' && $method === 'POST') { // Valida obligatorios, vincula al perfil y emite alertas médicas
            $res = $modelo->enviarEncuestaDefinitiva($idUsuario, $body); // Procesa el envío definitivo
            $responder(200, array_merge(['ok' => true], $res)); // Responde 200 OK
        } // Cierra ruta enviar

        $responder(400, ['ok' => false, 'message' => 'Acción de encuesta no reconocida.']); // Error 400
    } catch (InvalidArgumentException $e) { // Captura errores de campos obligatorios faltantes
        $responder(400, ['ok' => false, 'message' => $e->getMessage()]); // Responde 400 Bad Request
    } catch (RuntimeException $e) { // Captura perfil no encontrado
        $responder(404, ['ok' => false, 'message' => $e->getMessage()]); // Responde 404 Not Found
    } catch (Throwable $e) { // Captura cualquier error inesperado
        $responder(500, ['ok' => false, 'message' => 'Error al procesar la encuesta: ' . $e->getMessage()]); // Responde 500
    } // Cierra try/catch principal
} // Cierra bloque endpoint HTTP
