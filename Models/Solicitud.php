<?php 

require_once __DIR__ . '/../Config/Conexion.php'; 

class Solicitud
{
    private PDO $conexion;
    private ?string $columnaEstadoUsuario = null;

    public function __construct() 
    { 
        $conexionDB = new conexion(); 
        $this->conexion = $conexionDB->conectar(); 
        $this->asegurarTablas(); 
    } 

    public function getConexion(): PDO 
    { 
        return $this->conexion; 
    } 

    private function asegurarColumna(string $tabla, string $columna, string $definicion): void 
    { 
        try { 
            $cols = $this->conexion->query("DESCRIBE `{$tabla}`")->fetchAll(PDO::FETCH_COLUMN); 
            foreach ($cols as $c) { 
                if (mb_strtolower($c, 'UTF-8') === mb_strtolower($columna, 'UTF-8')) { 
                    return; 
                } 
            } 
            $this->conexion->exec("ALTER TABLE `{$tabla}` ADD COLUMN `{$columna}` {$definicion}"); 
        } catch (Throwable $ignored) { 
        } 
    } 

    private function asegurarColumnaEstadoUsuario(): void
    {
        $columnas = $this->conexion->query("DESCRIBE `usuarios`")->fetchAll(PDO::FETCH_COLUMN);
        $mapaColumnas = [];
        foreach ($columnas as $columna) {
            $mapaColumnas[mb_strtolower($columna, 'UTF-8')] = $columna;
        }

        $this->columnaEstadoUsuario = $mapaColumnas['estado'] ?? $mapaColumnas['activo'] ?? null;
        if ($this->columnaEstadoUsuario === null) {
            $this->asegurarColumna('usuarios', 'Estado', "ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'");
            $columnas = $this->conexion->query("DESCRIBE `usuarios`")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($columnas as $columna) {
                if (mb_strtolower($columna, 'UTF-8') === 'estado') {
                    $this->columnaEstadoUsuario = $columna;
                    break;
                }
            }
        }

        if ($this->columnaEstadoUsuario === null) {
            throw new RuntimeException('No se encontró la columna Estado de los usuarios.');
        }
    }

    private function condicionUsuarioActivo(string $alias = ''): string
    {
        if ($this->columnaEstadoUsuario === null) {
            $this->asegurarColumnaEstadoUsuario();
        }
        $prefijo = $alias !== '' ? "`{$alias}`." : '';
        return "LOWER(CAST({$prefijo}`{$this->columnaEstadoUsuario}` AS CHAR)) IN ('1', 'true', 'activo', 'active')";
    }

    public function asegurarTablas(): void
    {
        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS solicitudes_contacto (
                idSolicitud INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                correo VARCHAR(120) NOT NULL,
                telefono VARCHAR(30) NOT NULL,
                programa VARCHAR(100) NOT NULL,
                categoria ENUM('Entrenamiento','Nutricion') NOT NULL,
                mensaje TEXT NULL,
                estado ENUM('Pendiente','Aceptada','Rechazada','Completada') NOT NULL DEFAULT 'Pendiente',
                idUsuarioCliente INT UNSIGNED NULL,
                idUsuarioProfesional INT UNSIGNED NULL,
                notasGestion TEXT NULL,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_categoria_estado (categoria, estado),
                INDEX idx_correo (correo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "); 

        
        $this->conexion->exec("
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
                INDEX idx_rol_leida (rolDestino, leida, fechaCreacion),
                INDEX idx_usuario_destino (idUsuarioDestino),
                INDEX idx_correo_destino (correoDestino)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "); 

        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS planes (
                idPlan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tipo ENUM('Entrenamiento','Nutricion') NOT NULL,
                idSolicitud INT UNSIGNED NULL,
                idUsuarioCliente INT UNSIGNED NULL,
                idUsuarioProfesional INT UNSIGNED NULL,
                nombre VARCHAR(120) NOT NULL,
                objetivo VARCHAR(250) NOT NULL,
                nivel VARCHAR(50) NULL,
                duracionSemanas INT UNSIGNED NULL,
                diasSemana INT UNSIGNED NULL,
                duracionSesionMin INT UNSIGNED NULL,
                detalle TEXT NULL,
                restricciones TEXT NULL,
                recomendaciones TEXT NULL,
                caloriasDiarias INT UNSIGNED NULL,
                proteinasG INT UNSIGNED NULL,
                carbohidratosG INT UNSIGNED NULL,
                grasasG INT UNSIGNED NULL,
                desayuno TEXT NULL,
                almuerzo TEXT NULL,
                merienda TEXT NULL,
                cena TEXT NULL,
                hidratacionVasos INT UNSIGNED NULL,
                fechaInicio DATE NULL,
                fechaFin DATE NULL,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_planes_tipo (tipo),
                INDEX idx_planes_solicitud (idSolicitud)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $this->asegurarColumna('usuarios', 'restriccionesAlimenticias', 'TEXT NULL');
        $this->asegurarColumna('usuarios', 'restriccionesFisicas', 'TEXT NULL');
        $this->asegurarColumnaEstadoUsuario();
        $this->asegurarColumna('usuarios', 'Documento', 'VARCHAR(30) NULL');
        $this->asegurarColumna('usuarios', 'Telefono', 'VARCHAR(30) NULL');
        $this->asegurarColumna('usuarios', 'fechaNacimiento', 'DATE NULL');
        $this->asegurarColumna('usuarios', 'Genero', 'VARCHAR(30) NULL');
        $this->asegurarColumna('usuarios', 'Ciudad', 'VARCHAR(80) NULL');
        $this->asegurarColumna('usuarios', 'Direccion', 'VARCHAR(150) NULL');
    }

    public static function determinarCategoria(string $programa): string 
    { 
        $normalizado = mb_strtolower(trim($programa), 'UTF-8'); 
        if (str_contains($normalizado, 'nutrici') || str_contains($normalizado, 'estilo de vida')) { 
            return 'Nutricion'; 
        } 
        return 'Entrenamiento'; 
    } 

    public static function normalizarRol(?string $rol): string 
    { 
        $r = mb_strtolower(trim((string)$rol), 'UTF-8'); 
        if (str_contains($r, 'admin') || $r === '1') { 
            return 'Administrador'; 
        } 
        if (str_contains($r, 'entrenador') || str_contains($r, 'trainer')) { 
            return 'Entrenador'; 
        } 
        if (str_contains($r, 'nutricion')) { 
            return 'Nutricionista'; 
        } 
        return 'Cliente'; 
    } 

    public function buscarIdUsuarioPorCorreo(string $correo): ?int 
    { 
        $stmt = $this->conexion->prepare("SELECT idUsuario FROM usuarios WHERE LOWER(Correo) = LOWER(:correo) LIMIT 1"); 
        $stmt->execute([':correo' => trim($correo)]); 
        $id = $stmt->fetchColumn(); 
        return $id ? (int)$id : null; 
    } 

    public function crearSolicitud(array $datos): array 
    { 
        $nombre = trim((string)($datos['nombre'] ?? '')); 
        $correo = trim((string)($datos['correo'] ?? '')); 
        $telefono = trim((string)($datos['telefono'] ?? '')); 
        $programa = trim((string)($datos['programa'] ?? '')); 
        $mensaje = trim((string)($datos['mensaje'] ?? '')); 

        if ($nombre === '' || $correo === '' || $telefono === '' || $programa === '') { 
            throw new InvalidArgumentException('Todos los campos obligatorios deben estar completos.'); 
        } 
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { 
            throw new InvalidArgumentException('El correo electrónico ingresado no es válido.'); 
        } 

        $categoria = self::determinarCategoria($programa); 
        $idUsuarioCliente = $this->buscarIdUsuarioPorCorreo($correo); 

        $this->conexion->beginTransaction(); 
        try { 
            
            $stmt = $this->conexion->prepare("
                INSERT INTO solicitudes_contacto
                    (nombre, correo, telefono, programa, categoria, mensaje, estado, idUsuarioCliente)
                VALUES
                    (:nombre, :correo, :telefono, :programa, :categoria, :mensaje, 'Pendiente', :idUsuarioCliente)
            "); 
            $stmt->execute([ 
                ':nombre' => $nombre, 
                ':correo' => $correo, 
                ':telefono' => $telefono, 
                ':programa' => $programa, 
                ':categoria' => $categoria, 
                ':mensaje' => $mensaje !== '' ? $mensaje : null, 
                ':idUsuarioCliente' => $idUsuarioCliente, 
            ]); 

            $idSolicitud = (int)$this->conexion->lastInsertId(); 
            $detalleNecesidad = $mensaje !== '' ? " Necesidades/Notas: {$mensaje}" : ''; 
            $destinatarios = []; 

            if ($categoria === 'Entrenamiento') { 
                $this->crearNotificacion( 
                    $idSolicitud, 
                    'Administrador', 
                    null, 
                    null, 
                    "Nueva solicitud de {$programa}", 
                    "{$nombre} ({$correo} · {$telefono}) ha solicitado el programa \"{$programa}\".{$detalleNecesidad}" 
                ); 
                $this->crearNotificacion( 
                    $idSolicitud, 
                    'Entrenador', 
                    null, 
                    null, 
                    "Nueva solicitud de entrenamiento: {$programa}", 
                    "{$nombre} ({$correo} · {$telefono}) está interesado en \"{$programa}\".{$detalleNecesidad}" 
                ); 
                $destinatarios = ['Administrador', 'Entrenadores']; 
            } else { 
                $this->crearNotificacion( 
                    $idSolicitud, 
                    'Nutricionista', 
                    null, 
                    null, 
                    "Nueva solicitud: Nutrición & Estilo de Vida", 
                    "{$nombre} ({$correo} · {$telefono}) solicita valoración y plan nutricional personalizado.{$detalleNecesidad}" 
                ); 
                $destinatarios = ['Nutricionista']; 
            } 

            $this->conexion->commit(); 

            return [ 
                'idSolicitud' => $idSolicitud, 
                'categoria' => $categoria, 
                'programa' => $programa, 
                'destinatarios' => $destinatarios, 
            ]; 
        } catch (Throwable $e) { 
            if ($this->conexion->inTransaction()) { 
                $this->conexion->rollBack(); 
            } 
            throw $e; 
        } 
    } 

    public function crearNotificacion( 
        ?int $idSolicitud, 
        string $rolDestino, 
        ?int $idUsuarioDestino, 
        ?string $correoDestino, 
        string $titulo, 
        string $mensaje 
    ): int { 
        
        $stmt = $this->conexion->prepare("
            INSERT INTO notificaciones
                (idSolicitud, rolDestino, idUsuarioDestino, correoDestino, titulo, mensaje, leida)
            VALUES
                (:idSolicitud, :rolDestino, :idUsuarioDestino, :correoDestino, :titulo, :mensaje, 0)
        "); 
        $stmt->execute([ 
            ':idSolicitud' => $idSolicitud, 
            ':rolDestino' => $rolDestino, 
            ':idUsuarioDestino' => $idUsuarioDestino, 
            ':correoDestino' => $correoDestino, 
            ':titulo' => $titulo, 
            ':mensaje' => $mensaje, 
        ]); 
        return (int)$this->conexion->lastInsertId(); 
    } 

    public function listarSolicitudes(string $rol, ?string $estado = null, ?string $programa = null, ?string $categoria = null): array 
    { 
        $rolNorm = self::normalizarRol($rol); 
        $where = []; 
        $params = []; 

        if ($rolNorm === 'Nutricionista') { 
            $where[] = "s.categoria = 'Nutricion'"; 
        } elseif ($rolNorm === 'Entrenador') { 
            $where[] = "s.categoria = 'Entrenamiento'"; 
        } elseif ($rolNorm === 'Administrador') { 
            
            if ($categoria !== null && $categoria !== '' && $categoria !== 'Todas') { 
                $where[] = "s.categoria = :categoria"; 
                $params[':categoria'] = $categoria; 
            } 
        } 

        if ($estado !== null && $estado !== '' && $estado !== 'Todas') { 
            $where[] = "s.estado = :estado"; 
            $params[':estado'] = $estado; 
        } 
        if ($programa !== null && $programa !== '' && $programa !== 'Todos') { 
            $where[] = "s.programa = :programa"; 
            $params[':programa'] = $programa; 
        } 

        $estadoActivoUsuario = $this->condicionUsuarioActivo('u');
        $sql = "
            SELECT
                s.*,
                u.restriccionesAlimenticias AS usuarioRestriccionesAlimenticias,
                u.restriccionesFisicas AS usuarioRestriccionesFisicas,
                p.idPlan AS idPlanRecetado,
                p.nombre AS planNutriBase,
                p.nombre AS nombrePlan,
                p.objetivo AS planObjetivo,
                p.restricciones AS planRestriccionesAlimenticias,
                0 AS planNutriModificado,
                NULL AS planNecesidades,
                p.caloriasDiarias,
                p.proteinasG,
                p.carbohidratosG,
                p.grasasG,
                p.desayuno,
                p.almuerzo,
                p.merienda,
                p.cena,
                p.hidratacionVasos,
                p.recomendaciones,
                p.fechaInicio AS planFechaInicio,
                p.fechaFin AS planFechaFin,
                profesional.Nombre AS nombreNutricionista,
                pe.idPlan AS idPlanEntrenoRecetado,
                pe.nombre AS planEntrenoBase,
                pe.nivel AS planEntrenoNivel,
                pe.objetivo AS planEntrenoObjetivo,
                pe.restricciones AS planEntrenoRestricciones,
                CASE WHEN pe.restricciones IS NULL OR pe.restricciones = '' THEN 0 ELSE 1 END AS planEntrenoModificado,
                pe.duracionSemanas,
                pe.diasSemana,
                pe.duracionSesionMin,
                pe.detalle AS rutinaDetalle,
                pe.detalle AS adaptacionesMedicas,
                pe.recomendaciones AS planEntrenoRecomendaciones,
                profesionalEntrenador.Nombre AS nombreEntrenador
            FROM solicitudes_contacto s
            INNER JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
                AND LOWER(TRIM(COALESCE(u.Rol, ''))) = 'cliente'
                AND {$estadoActivoUsuario}
            LEFT JOIN planes p ON p.idSolicitud = s.idSolicitud AND p.tipo = 'Nutricion'
            LEFT JOIN planes pe ON pe.idSolicitud = s.idSolicitud AND pe.tipo = 'Entrenamiento'
            LEFT JOIN usuarios profesional ON profesional.idUsuario = p.idUsuarioProfesional
            LEFT JOIN usuarios profesionalEntrenador ON profesionalEntrenador.idUsuario = pe.idUsuarioProfesional
        "; 
        if (!empty($where)) { 
            $sql .= " WHERE " . implode(' AND ', $where); 
        } 
        $sql .= " ORDER BY FIELD(s.estado, 'Pendiente', 'Aceptada', 'Completada', 'Rechazada'), s.fechaCreacion DESC"; 

        $stmt = $this->conexion->prepare($sql); 
        $stmt->execute($params); 
        $filas = $stmt->fetchAll(); 

        
        $unicas = []; 
        foreach ($filas as $f) { 
            $idSol = (int)$f['idSolicitud']; 
            if (!isset($unicas[$idSol])) { 
                $unicas[$idSol] = $f; 
            } 
        } 
        return array_values($unicas); 
    } 

    public function obtenerNotificaciones(string $rol, ?int $idUsuario = null, ?string $correo = null, int $limite = 30): array 
    { 
        $rolNorm = self::normalizarRol($rol); 
        $limite = max(1, min(100, $limite)); 

        if ($rolNorm === 'Cliente') { 
            
            $stmt = $this->conexion->prepare("
                SELECT * FROM notificaciones
                WHERE rolDestino = 'Cliente'
                  AND (
                      (:idUsuario IS NOT NULL AND idUsuarioDestino = :idUsuario2)
                      OR (:correo IS NOT NULL AND LOWER(correoDestino) = LOWER(:correo2))
                  )
                ORDER BY fechaCreacion DESC
                LIMIT {$limite}
            "); 
            $stmt->execute([ 
                ':idUsuario' => $idUsuario, 
                ':idUsuario2' => $idUsuario, 
                ':correo' => $correo, 
                ':correo2' => $correo, 
            ]); 
            $lista = $stmt->fetchAll(); 
        } else { // Notificaciones para Administrador, Entrenador y Nutricionista: únicamente originadas por usuarios con rol Cliente
            $estadoActivoNotif = $this->condicionUsuarioActivo('u'); // Verifica que la cuenta del cliente esté activa
            $stmt = $this->conexion->prepare("
                SELECT DISTINCT n.*
                FROM notificaciones n
                LEFT JOIN solicitudes_contacto s ON s.idSolicitud = n.idSolicitud
                LEFT JOIN usuarios u ON (
                    u.idUsuario = s.idUsuarioCliente
                    OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci
                )
                WHERE n.rolDestino = :rol
                  AND (
                      (
                          n.idSolicitud IS NOT NULL
                          AND u.idUsuario IS NOT NULL
                          AND LOWER(TRIM(COALESCE(u.Rol, ''))) = 'cliente'
                          AND {$estadoActivoNotif}
                      )
                      OR (
                          n.idSolicitud IS NULL
                          AND (
                              n.correoDestino IS NULL
                              OR EXISTS (
                                  SELECT 1 FROM usuarios uc
                                  WHERE LOWER(uc.Correo) COLLATE utf8mb4_unicode_ci = LOWER(n.correoDestino) COLLATE utf8mb4_unicode_ci
                                    AND LOWER(TRIM(COALESCE(uc.Rol, ''))) = 'cliente'
                              )
                          )
                      )
                  )
                ORDER BY n.fechaCreacion DESC
                LIMIT {$limite}
            "); // Filtra para mostrar solo notificaciones generadas por clientes
            $stmt->execute([':rol' => $rolNorm]); // Ejecuta la consulta para el rol autenticado
            $lista = $stmt->fetchAll(); // Obtiene únicamente notificaciones de clientes
        } 

        $noLeidas = 0; 
        foreach ($lista as $n) { 
            if ((int)$n['leida'] === 0) { 
                $noLeidas++; 
            } 
        } 

        return [ 
            'notificaciones' => $lista, 
            'noLeidas' => $noLeidas, 
        ]; 
    } 

    public function marcarNotificacionLeida(string $rol, ?int $idNotificacion = null, bool $todas = false, ?int $idUsuario = null, ?string $correo = null): void 
    { 
        $rolNorm = self::normalizarRol($rol); 
        if ($todas) { 
            if ($rolNorm === 'Cliente') { 
                
                $stmt = $this->conexion->prepare("
                    UPDATE notificaciones
                    SET leida = 1
                    WHERE rolDestino = 'Cliente'
                      AND (
                          (:idUsuario IS NOT NULL AND idUsuarioDestino = :idUsuario2)
                          OR (:correo IS NOT NULL AND LOWER(correoDestino) = LOWER(:correo2))
                      )
                "); 
                $stmt->execute([ 
                    ':idUsuario' => $idUsuario, 
                    ':idUsuario2' => $idUsuario, 
                    ':correo' => $correo, 
                    ':correo2' => $correo, 
                ]); 
            } else { 
                $stmt = $this->conexion->prepare("UPDATE notificaciones SET leida = 1 WHERE rolDestino = :rol"); 
                $stmt->execute([':rol' => $rolNorm]); 
            } 
            return; 
        } 

        if ($idNotificacion) { 
            $stmt = $this->conexion->prepare("UPDATE notificaciones SET leida = 1 WHERE idNotificacion = :id AND rolDestino = :rol"); 
            $stmt->execute([':id' => $idNotificacion, ':rol' => $rolNorm]); 
        } 
    } 

    public function gestionarSolicitud(int $idSolicitud, string $rolActor, int $idActor, string $nombreActor, array $datos): array 
    { 
        $stmt = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); 
        $stmt->execute([':id' => $idSolicitud]); 
        $solicitud = $stmt->fetch(); 
        if (!$solicitud) { 
            throw new RuntimeException('Solicitud no encontrada.'); 
        } 

        $estadoNuevo = trim((string)($datos['estado'] ?? $solicitud['estado'])); 
        $estadosValidos = ['Pendiente', 'Aceptada', 'Rechazada', 'Completada']; 
        if (!in_array($estadoNuevo, $estadosValidos, true)) { 
            throw new InvalidArgumentException('Estado no válido.'); 
        } 

        $idProfesionalAsignado = array_key_exists('idProfesionalAsignado', $datos) && $datos['idProfesionalAsignado'] !== ''
            ? (int)$datos['idProfesionalAsignado']
            : ($solicitud['idUsuarioProfesional'] ? (int)$solicitud['idUsuarioProfesional'] : null);
        $notasGestion = array_key_exists('notasGestion', $datos) 
            ? trim((string)$datos['notasGestion']) 
            : ($solicitud['notasGestion'] ?? ''); 

        if ($estadoNuevo === 'Aceptada' && $idProfesionalAsignado === null) {
            $idProfesionalAsignado = $idActor; 
        } 

        
        $this->conexion->prepare("
            UPDATE solicitudes_contacto
            SET estado = :estado,
                idUsuarioProfesional = :idProf,
                notasGestion = :notas
            WHERE idSolicitud = :id
        ")->execute([ 
            ':estado' => $estadoNuevo, 
            ':idProf' => $idProfesionalAsignado, 
            ':notas' => $notasGestion !== '' ? $notasGestion : null, 
            ':id' => $idSolicitud, 
        ]); 

        $rolNorm = self::normalizarRol($rolActor); 
        
        $this->conexion->prepare("
            UPDATE notificaciones SET leida = 1
            WHERE idSolicitud = :idSolicitud AND rolDestino = :rol
        ")->execute([':idSolicitud' => $idSolicitud, ':rol' => $rolNorm]); 

        if ($rolNorm === 'Administrador' && $solicitud['categoria'] === 'Entrenamiento' && $estadoNuevo === 'Aceptada') { 
            $quien = $idProfesionalAsignado ? " (asignado al profesional)" : '';
            $this->crearNotificacion( 
                $idSolicitud, 
                'Entrenador', 
                $idProfesionalAsignado, 
                null, 
                "Solicitud aprobada por Administración: {$solicitud['programa']}", 
                "La solicitud de {$solicitud['nombre']} para \"{$solicitud['programa']}\" fue aprobada por {$nombreActor}{$quien}." 
            ); 
        } 

        if (in_array($estadoNuevo, ['Aceptada', 'Rechazada', 'Completada'], true)) { 
            $idUsuarioCli = $solicitud['idUsuarioCliente'] 
                ? (int)$solicitud['idUsuarioCliente'] 
                : $this->buscarIdUsuarioPorCorreo($solicitud['correo']); 

            $tituloCli = $estadoNuevo === 'Aceptada' 
                ? "¡Tu solicitud de {$solicitud['programa']} fue aceptada!" 
                : ($estadoNuevo === 'Completada' 
                    ? "Solicitud de {$solicitud['programa']} completada" 
                    : "Actualización en tu solicitud de {$solicitud['programa']}"); 

            $msgCli = $estadoNuevo === 'Aceptada' 
                ? "{$nombreActor} ({$rolNorm}) aceptó tu solicitud para \"{$solicitud['programa']}\"." 
                : "{$nombreActor} ({$rolNorm}) actualizó tu solicitud de \"{$solicitud['programa']}\" a estado: {$estadoNuevo}."; 

            if ($notasGestion !== '') { 
                $msgCli .= " Notas: {$notasGestion}"; 
            } 

            $this->crearNotificacion( 
                $idSolicitud, 
                'Cliente', 
                $idUsuarioCli, 
                $solicitud['correo'], 
                $tituloCli, 
                $msgCli 
            ); 
        } 

        $stmtReload = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); 
        $stmtReload->execute([':id' => $idSolicitud]); 
        return $stmtReload->fetch() ?: $solicitud; 
    } 

    public function recetarPlanNutricional(?int $idSolicitud, int $idNutricionistaUsuario, string $nombreNutricionista, array $datos): array 
    { 
        $solicitud = null; 
        if ($idSolicitud && $idSolicitud > 0) { 
            $stmt = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); 
            $stmt->execute([':id' => $idSolicitud]); 
            $solicitud = $stmt->fetch() ?: null; 
        } 

        $correoCliente = trim((string)($datos['correoCliente'] ?? ($solicitud['correo'] ?? ''))); 
        $nombreCliente = trim((string)($datos['nombreCliente'] ?? ($solicitud['nombre'] ?? ''))); 
        if ($correoCliente === '' || $nombreCliente === '') { 
            throw new InvalidArgumentException('Debes seleccionar un usuario válido para recetar el plan nutricional.'); 
        } 

        $planBase = trim((string)($datos['planBase'] ?? '')); 
        $nombrePlan = trim((string)($datos['nombrePlan'] ?? '')); 
        $objetivo = trim((string)($datos['objetivo'] ?? '')); 
        $restriccionesArr = $datos['restriccionesAlimenticias'] ?? ''; 
        $restriccionesTexto = is_array($restriccionesArr) 
            ? implode(', ', array_filter(array_map('trim', $restriccionesArr))) 
            : trim((string)$restriccionesArr); 
        $planModificado = !empty($datos['planModificado']) || $restriccionesTexto !== '' ? 1 : 0; 

        $necesidades = trim((string)($datos['necesidades'] ?? ($solicitud['mensaje'] ?? ''))); 
        $calorias = max(800, min(8000, (int)($datos['caloriasDiarias'] ?? 2000))); 
        $proteinas = max(20, min(500, (int)($datos['proteinasG'] ?? 140))); 
        $carbohidratos = max(10, min(900, (int)($datos['carbohidratosG'] ?? 220))); 
        $grasas = max(15, min(300, (int)($datos['grasasG'] ?? 65))); 
        $hidratacion = max(4, min(20, (int)($datos['hidratacionVasos'] ?? 8))); 
        $desayuno = trim((string)($datos['desayuno'] ?? '')); 
        $almuerzo = trim((string)($datos['almuerzo'] ?? '')); 
        $merienda = trim((string)($datos['merienda'] ?? '')); 
        $cena = trim((string)($datos['cena'] ?? '')); 
        $recomendaciones = trim((string)($datos['recomendaciones'] ?? '')); 
        $fechaInicio = trim((string)($datos['fechaInicio'] ?? date('Y-m-d'))); 
        $fechaFin = trim((string)($datos['fechaFin'] ?? date('Y-m-d', strtotime('+30 days')))); 

        if ($nombrePlan === '' || $objetivo === '') { 
            throw new InvalidArgumentException('El nombre del plan y el objetivo nutricional son obligatorios.'); 
        } 

        $idUsuarioCliente = !empty($datos['idUsuarioCliente']) 
            ? (int)$datos['idUsuarioCliente'] 
            : (($solicitud && !empty($solicitud['idUsuarioCliente'])) 
                ? (int)$solicitud['idUsuarioCliente'] 
                : $this->buscarIdUsuarioPorCorreo($correoCliente)); 

        $this->conexion->beginTransaction(); 
        try { 
            if ($solicitud) { 
                
                $this->conexion->prepare("
                    UPDATE solicitudes_contacto
                    SET estado = 'Aceptada',
                        idUsuarioCliente = COALESCE(idUsuarioCliente, :idCli),
                        idUsuarioProfesional = :idNutri,
                        notasGestion = :notas
                    WHERE idSolicitud = :id
                ")->execute([ 
                    ':idCli' => $idUsuarioCliente, 
 
                    ':idNutri' => $idNutricionistaUsuario, 
                    ':notas' => "Plan nutricional recetado: {$nombrePlan}" . ($planModificado ? " (Adaptado: {$restriccionesTexto})" : ''), 
                    ':id' => (int)$solicitud['idSolicitud'], 
                ]); 
            } 

            $stmtExistente = $this->conexion->prepare("SELECT idPlan FROM planes WHERE tipo = 'Nutricion' AND idSolicitud <=> :idSolicitud LIMIT 1");
            $stmtExistente->execute([':idSolicitud' => $solicitud ? (int)$solicitud['idSolicitud'] : null]);
            $idPlanExistente = $stmtExistente->fetchColumn();
            $parametros = [
                ':tipo' => 'Nutricion',
                ':idSolicitud' => $solicitud ? (int)$solicitud['idSolicitud'] : null,
                ':idUsuarioCliente' => $idUsuarioCliente,
                ':idUsuarioProfesional' => $idNutricionistaUsuario,
                ':nombre' => $nombrePlan,
                ':objetivo' => $objetivo,
                ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null,
                ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null,
                ':calorias' => $calorias,
                ':proteinas' => $proteinas,
                ':carbohidratos' => $carbohidratos,
                ':grasas' => $grasas,
                ':desayuno' => $desayuno !== '' ? $desayuno : null,
                ':almuerzo' => $almuerzo !== '' ? $almuerzo : null,
                ':merienda' => $merienda !== '' ? $merienda : null,
                ':cena' => $cena !== '' ? $cena : null,
                ':hidratacion' => $hidratacion,
                ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : null,
                ':fechaFin' => $fechaFin !== '' ? $fechaFin : null,
            ];
            if ($idPlanExistente) {
                $this->conexion->prepare("
                    UPDATE planes SET idUsuarioCliente=:idUsuarioCliente, idUsuarioProfesional=:idUsuarioProfesional,
                        nombre=:nombre, objetivo=:objetivo, restricciones=:restricciones, recomendaciones=:recomendaciones,
                        caloriasDiarias=:calorias, proteinasG=:proteinas, carbohidratosG=:carbohidratos, grasasG=:grasas,
                        desayuno=:desayuno, almuerzo=:almuerzo, merienda=:merienda, cena=:cena,
                        hidratacionVasos=:hidratacion, fechaInicio=:fechaInicio, fechaFin=:fechaFin
                    WHERE idPlan=:idPlan
                ")->execute($parametros + [':idPlan' => (int)$idPlanExistente]);
                $idFinal = (int)$idPlanExistente;
            } else {
                $this->conexion->prepare("
                    INSERT INTO planes (tipo,idSolicitud,idUsuarioCliente,idUsuarioProfesional,nombre,objetivo,restricciones,recomendaciones,
                        caloriasDiarias,proteinasG,carbohidratosG,grasasG,desayuno,almuerzo,merienda,cena,hidratacionVasos,fechaInicio,fechaFin)
                    VALUES (:tipo,:idSolicitud,:idUsuarioCliente,:idUsuarioProfesional,:nombre,:objetivo,:restricciones,:recomendaciones,
                        :calorias,:proteinas,:carbohidratos,:grasas,:desayuno,:almuerzo,:merienda,:cena,:hidratacion,:fechaInicio,:fechaFin)
                ")->execute($parametros);
                $idFinal = (int)$this->conexion->lastInsertId();
            }

            if ($solicitud) { 
                
                $this->conexion->prepare("
                    UPDATE notificaciones SET leida = 1
                    WHERE idSolicitud = :idSolicitud AND rolDestino = 'Nutricionista'
                ")->execute([':idSolicitud' => (int)$solicitud['idSolicitud']]); 
            } 

            $extraMod = $planModificado && $restriccionesTexto !== '' 
                ? " Adaptado a restricciones: {$restriccionesTexto}." 
                : ''; 

            $this->crearNotificacion( 
                $solicitud ? (int)$solicitud['idSolicitud'] : null, 
                'Cliente', 
                $idUsuarioCliente, 
                $correoCliente, 
                "¡Tu plan nutricional \"{$nombrePlan}\" está listo!", 
                "Tu nutricionista {$nombreNutricionista} ha recetado tu plan ({$calorias} kcal/día · {$proteinas}g prot · {$carbohidratos}g carb · {$grasas}g grasas).{$extraMod}" 
            ); 

            $this->conexion->commit(); 

            $stmtPlan = $this->conexion->prepare("SELECT * FROM planes WHERE idPlan = :id AND tipo = 'Nutricion' LIMIT 1");
            $stmtPlan->execute([':id' => $idFinal]); 
            return $stmtPlan->fetch() ?: []; 
        } catch (Throwable $e) { 
            if ($this->conexion->inTransaction()) { 
                $this->conexion->rollBack(); 
            } 
            throw $e; 
        } 
    } 

    public function recetarPlanEntrenamiento(?int $idSolicitud, int $idEntrenadorUsuario, string $nombreEntrenador, array $datos): array 
    { 
        $solicitud = null; 
        if ($idSolicitud && $idSolicitud > 0) { 
            $stmt = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); 
            $stmt->execute([':id' => $idSolicitud]); 
            $solicitud = $stmt->fetch() ?: null; 
        } 

        $correoCliente = trim((string)($datos['correoCliente'] ?? ($solicitud['correo'] ?? ''))); 
        $nombreCliente = trim((string)($datos['nombreCliente'] ?? ($solicitud['nombre'] ?? ''))); 
        if ($correoCliente === '' || $nombreCliente === '') { 
            throw new InvalidArgumentException('Debes seleccionar un usuario válido para recetar el plan de entrenamiento.'); 
        } 

        $planBase = trim((string)($datos['planBase'] ?? '')); 
        $programa = trim((string)($datos['programa'] ?? ($solicitud['programa'] ?? 'Entrenamiento Personal 1 a 1'))); 
        $nivel = trim((string)($datos['nivel'] ?? 'Intermedio')); 
        $objetivo = trim((string)($datos['objetivo'] ?? '')); 
        $restriccionesArr = $datos['restriccionesFisicas'] ?? ''; 
        $restriccionesTexto = is_array($restriccionesArr) 
            ? implode(', ', array_filter(array_map('trim', $restriccionesArr))) 
            : trim((string)$restriccionesArr); 
        $planModificado = !empty($datos['planModificado']) || $restriccionesTexto !== '' ? 1 : 0; 

        $duracionSemanas = max(1, min(52, (int)($datos['duracionSemanas'] ?? 4))); 
        $diasSemana = max(1, min(7, (int)($datos['diasSemana'] ?? 4))); 
        $duracionSesionMin = max(15, min(180, (int)($datos['duracionSesionMin'] ?? 60))); 
        $rutinaDetalle = trim((string)($datos['rutinaDetalle'] ?? '')); 
        $adaptacionesMedicas = trim((string)($datos['adaptacionesMedicas'] ?? '')); 
        $recomendaciones = trim((string)($datos['recomendaciones'] ?? '')); 
        $fechaInicio = trim((string)($datos['fechaInicio'] ?? date('Y-m-d'))); 
        $fechaFin = trim((string)($datos['fechaFin'] ?? date('Y-m-d', strtotime("+{$duracionSemanas} weeks")))); 

        if ($planBase === '' || $objetivo === '' || $rutinaDetalle === '') { 
            throw new InvalidArgumentException('El plan base, objetivo y detalle de la rutina son obligatorios.'); 
        } 

        $idUsuarioCliente = !empty($datos['idUsuarioCliente']) 
            ? (int)$datos['idUsuarioCliente'] 
            : (($solicitud && !empty($solicitud['idUsuarioCliente'])) 
                ? (int)$solicitud['idUsuarioCliente'] 
                : $this->buscarIdUsuarioPorCorreo($correoCliente)); 

        $this->conexion->beginTransaction(); 
        try { 
            if ($solicitud) { 
                
                $this->conexion->prepare("
                    UPDATE solicitudes_contacto
                    SET estado = 'Aceptada',
                        idUsuarioCliente = COALESCE(idUsuarioCliente, :idCli),
                        idUsuarioProfesional = :idEnt,
                        notasGestion = :notas
                    WHERE idSolicitud = :id
                ")->execute([ 
                    ':idCli' => $idUsuarioCliente, 
 
                    ':idEnt' => $idEntrenadorUsuario, 
                    ':notas' => "Plan de entrenamiento recetado: {$planBase}" . ($planModificado ? " (Adaptado: {$restriccionesTexto})" : ''), 
                    ':id' => (int)$solicitud['idSolicitud'], 
                ]); 
            } 

            $chk = $this->conexion->prepare("SELECT idPlan FROM planes WHERE tipo='Entrenamiento' AND idSolicitud <=> :id LIMIT 1");
            $chk->execute([':id' => $solicitud ? (int)$solicitud['idSolicitud'] : null]);
            $idExistente = $chk->fetchColumn();
            $parametros = [
                ':tipo' => 'Entrenamiento',
                ':idSolicitud' => $solicitud ? (int)$solicitud['idSolicitud'] : null,
                ':idUsuarioCliente' => $idUsuarioCliente,
                ':idUsuarioProfesional' => $idEntrenadorUsuario,
                ':nombre' => $planBase,
                ':objetivo' => $objetivo,
                ':nivel' => $nivel,
                ':semanas' => $duracionSemanas,
                ':dias' => $diasSemana,
                ':mins' => $duracionSesionMin,
                ':detalle' => $rutinaDetalle,
                ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null,
                ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null,
                ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : null,
                ':fechaFin' => $fechaFin !== '' ? $fechaFin : null,
            ];
            if ($idExistente) {
                $this->conexion->prepare("
                    UPDATE planes SET idUsuarioCliente=:idUsuarioCliente, idUsuarioProfesional=:idUsuarioProfesional,
                        nombre=:nombre, objetivo=:objetivo, nivel=:nivel, duracionSemanas=:semanas,
                        diasSemana=:dias, duracionSesionMin=:mins, detalle=:detalle,
                        restricciones=:restricciones, recomendaciones=:recomendaciones,
                        fechaInicio=:fechaInicio, fechaFin=:fechaFin
                    WHERE idPlan=:idPlan
                ")->execute($parametros + [':idPlan' => (int)$idExistente]);
                $idFinal = (int)$idExistente;
            } else {
                $this->conexion->prepare("
                    INSERT INTO planes (tipo,idSolicitud,idUsuarioCliente,idUsuarioProfesional,nombre,objetivo,nivel,duracionSemanas,diasSemana,duracionSesionMin,detalle,restricciones,recomendaciones,fechaInicio,fechaFin)
                    VALUES (:tipo,:idSolicitud,:idUsuarioCliente,:idUsuarioProfesional,:nombre,:objetivo,:nivel,:semanas,:dias,:mins,:detalle,:restricciones,:recomendaciones,:fechaInicio,:fechaFin)
                ")->execute($parametros);
                $idFinal = (int)$this->conexion->lastInsertId();
            }

            if ($solicitud) { 
                
                $this->conexion->prepare("
                    UPDATE notificaciones SET leida = 1
                    WHERE idSolicitud = :idSolicitud AND rolDestino = 'Entrenador'
                ")->execute([':idSolicitud' => (int)$solicitud['idSolicitud']]); 
            } 

            $extraMed = $planModificado && $restriccionesTexto !== '' 
                ? " Adaptado por condición física/médica: {$restriccionesTexto}." 
                : ''; 

            $this->crearNotificacion( 
                $solicitud ? (int)$solicitud['idSolicitud'] : null, 
                'Cliente', 
                $idUsuarioCliente, 
                $correoCliente, 
                "¡Tu plan de entrenamiento \"{$planBase}\" está listo!", 
                "Tu entrenador {$nombreEntrenador} te recetó \"{$planBase}\" ({$diasSemana} días/sem · {$duracionSesionMin} min · {$duracionSemanas} semanas).{$extraMed}" 
            ); 

            $this->conexion->commit(); 

            $stmtPlan = $this->conexion->prepare("SELECT * FROM planes WHERE idPlan = :id AND tipo = 'Entrenamiento' LIMIT 1");
            $stmtPlan->execute([':id' => $idFinal]); 
            return $stmtPlan->fetch() ?: []; 
        } catch (Throwable $e) { 
            if ($this->conexion->inTransaction()) { 
                $this->conexion->rollBack(); 
            } 
            throw $e; 
        } 
    } 

    public function clienteTieneAccesoPlanesPersonalizados(?int $idUsuario): bool 
    { 
        if (!$idUsuario) { 
            return false; 
        } 

        
        $stmt = $this->conexion->prepare("
            SELECT 1
            FROM inscripciones i
            INNER JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE i.idUsuario = :idUsuario
              AND i.Estado = 'Activo'
              AND i.fechaFin >= CURRENT_DATE
              AND LOWER(m.Nombre) IN ('pro', 'elite', 'élite')
            LIMIT 1
        "); 
        $stmt->execute([':idUsuario' => $idUsuario]); 
        return (bool)$stmt->fetchColumn(); 
    } 

    public function clienteDebeRenovarMembresia(?int $idUsuario): bool
    {
        if (!$idUsuario) {
            return false;
        }

        $stmt = $this->conexion->prepare("
            SELECT 1
            FROM inscripciones i
            WHERE i.idUsuario = :idUsuario
              AND i.fechaFin < CURRENT_DATE
              AND NOT EXISTS (
                  SELECT 1
                  FROM inscripciones activas
                  WHERE activas.idUsuario = :idUsuario
                    AND activas.Estado = 'Activo'
                    AND activas.fechaFin >= CURRENT_DATE
              )
            LIMIT 1
        ");
        $stmt->execute([':idUsuario' => $idUsuario]);
        return (bool)$stmt->fetchColumn();
    }

    public function obtenerPlanCliente(?int $idUsuario, ?string $correo): ?array
    {
        $stmt = $this->conexion->prepare("
            SELECT p.* FROM planes p
            LEFT JOIN usuarios u ON u.idUsuario = p.idUsuarioCliente
            WHERE p.tipo = 'Nutricion'
              AND ((:idUsuario IS NOT NULL AND p.idUsuarioCliente = :idUsuario2)
               OR (:correo IS NOT NULL AND LOWER(u.Correo) = LOWER(:correo2)))
            ORDER BY fechaActualizacion DESC, fechaCreacion DESC
            LIMIT 1
        "); 
        $stmt->execute([ 
            ':idUsuario' => $idUsuario, 
            ':idUsuario2' => $idUsuario, 
            ':correo' => $correo, 
            ':correo2' => $correo, 
        ]); 
        $plan = $stmt->fetch(); 
        return $plan ?: null; 
    } 

    public function obtenerPlanEntrenamientoCliente(?int $idUsuario, ?string $correo): ?array 
    { 
        
        $stmt = $this->conexion->prepare("
            SELECT p.* FROM planes p
            LEFT JOIN usuarios u ON u.idUsuario = p.idUsuarioCliente
            WHERE p.tipo = 'Entrenamiento'
              AND ((:idUsuario IS NOT NULL AND p.idUsuarioCliente = :idUsuario2)
               OR (:correo IS NOT NULL AND LOWER(u.Correo) = LOWER(:correo2)))
            ORDER BY fechaActualizacion DESC, fechaCreacion DESC
            LIMIT 1
        "); 
        $stmt->execute([ 
            ':idUsuario' => $idUsuario, 
            ':idUsuario2' => $idUsuario, 
            ':correo' => $correo, 
            ':correo2' => $correo, 
        ]); 
        $plan = $stmt->fetch(); 
        return $plan ?: null; 
    } 

    public function listarPlanesEntrenamiento(?int $idEntrenador = null): array 
    { 
        if ($idEntrenador) { 
            $stmt = $this->conexion->prepare("SELECT * FROM planes WHERE tipo = 'Entrenamiento' AND idUsuarioProfesional = :id ORDER BY fechaActualizacion DESC"); 
            $stmt->execute([':id' => $idEntrenador]); 
            return $stmt->fetchAll(); 
        } 
        return $this->conexion->query("SELECT * FROM planes WHERE tipo = 'Entrenamiento' ORDER BY fechaActualizacion DESC")->fetchAll(); 
    } 

    public function listarPlanesNutricion(?int $idNutricionista = null): array 
    { 
        if ($idNutricionista) { 
            $stmt = $this->conexion->prepare("SELECT * FROM planes WHERE tipo = 'Nutricion' AND idUsuarioProfesional = :id ORDER BY fechaActualizacion DESC"); 
            $stmt->execute([':id' => $idNutricionista]); 
            return $stmt->fetchAll(); 
        } 
        return $this->conexion->query("SELECT * FROM planes WHERE tipo = 'Nutricion' ORDER BY fechaActualizacion DESC")->fetchAll(); 
    } 

    public function listarUsuariosParaRecetar(string $categoria): array 
    { 
        $cat = $categoria === 'Nutricion' ? 'Nutricion' : 'Entrenamiento'; 
        $lista = []; 
        $vistos = []; 

        
        
        $estadoActivoUsuario = $this->condicionUsuarioActivo('u'); // Condición para validar que el cliente esté activo
        $stmtSol = $this->conexion->prepare("
            SELECT
                s.idSolicitud,
                s.idUsuarioCliente,
                s.nombre,
                s.correo,
                s.telefono,
                s.programa,
                s.mensaje,
                s.estado,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas
            FROM solicitudes_contacto s
            INNER JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
                AND LOWER(TRIM(COALESCE(u.Rol, ''))) = 'cliente'
                AND {$estadoActivoUsuario}
            WHERE s.categoria = :cat AND s.estado <> 'Rechazada'
            ORDER BY s.fechaCreacion DESC
        "); 
        $stmtSol->execute([':cat' => $cat]); 
        foreach ($stmtSol->fetchAll() as $row) { 
            $clave = 'sol_' . $row['idSolicitud']; 
            $lista[] = [ 
                'clave' => $clave, 
                'origen' => 'solicitud', 
                'idSolicitud' => (int)$row['idSolicitud'], 
                'idUsuario' => $row['idUsuarioCliente'] ? (int)$row['idUsuarioCliente'] : null, 
                'nombre' => $row['nombre'], 
                'correo' => $row['correo'], 
                'telefono' => $row['telefono'], 
                'programa' => $row['programa'], 
                'mensaje' => $row['mensaje'] ?? '', 
                'estadoSolicitud' => $row['estado'], 
                'restriccionesAlimenticias' => $row['restriccionesAlimenticias'] ?? '', 
                'restriccionesFisicas' => $row['restriccionesFisicas'] ?? '', 
            ]; 
            $vistos[mb_strtolower(trim($row['correo']), 'UTF-8')] = true; 
        } 

        
        $stmtCli = $this->conexion->query("
            SELECT
                u.idUsuario,
                TRIM(CONCAT(COALESCE(u.Nombre,''), ' ', COALESCE(u.Apellido,''))) AS nombre,
                u.Correo AS correo,
                COALESCE(u.telefono, '') AS telefono,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas
            FROM usuarios u
            WHERE u.Rol = 'Cliente' AND {$estadoActivoUsuario}
            ORDER BY u.Nombre ASC
        "); 
        foreach ($stmtCli->fetchAll() as $c) { 
            $correoKey = mb_strtolower(trim((string)$c['correo']), 'UTF-8'); 
            if ($correoKey === '' || isset($vistos[$correoKey])) { 
                continue; 
            } 
            $lista[] = [ 
                'clave' => 'cli_' . $c['idUsuario'], 
                'origen' => 'cliente', 
                'idSolicitud' => null, 
                'idUsuario' => (int)$c['idUsuario'], 
                'nombre' => $c['nombre'], 
                'correo' => $c['correo'], 
                'telefono' => $c['telefono'], 
                'programa' => $cat === 'Nutricion' ? 'Nutrición & Estilo de Vida' : 'Entrenamiento Personal 1 a 1', 
                'mensaje' => '', 
                'estadoSolicitud' => 'Cliente Registrado', 
                'restriccionesAlimenticias' => $c['restriccionesAlimenticias'] ?? '', 
                'restriccionesFisicas' => $c['restriccionesFisicas'] ?? '', 
            ]; 
        } 

        return $lista; 
    } 

    public function listarEntrenadores(): array
    {
        $estadoActivoUsuario = $this->condicionUsuarioActivo();
        return $this->conexion->query("
            SELECT idUsuario, Nombre, Apellido, Correo, Rol
            FROM usuarios
            WHERE Rol = 'Entrenador' AND {$estadoActivoUsuario}
            ORDER BY Nombre ASC
        ")->fetchAll(); 
    } 

    public function listarUsuariosAdmin(): array
    {
        $columnaEstadoUsuario = $this->columnaEstadoUsuario ?? 'Estado';
        return $this->conexion->query("
            SELECT
                u.idUsuario,
                u.Nombre,
                u.Apellido,
                u.Correo,
                u.Rol,
                u.`{$columnaEstadoUsuario}` AS Activo,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas,
                u.documento AS Documento,
                u.telefono AS Telefono,
                u.fechaNacimiento AS fechaNacimiento,
                u.genero AS Genero,
                u.Ciudad,
                u.direccion AS Direccion
            FROM usuarios u
            ORDER BY FIELD(u.Rol, 'Administrador', 'Entrenador', 'Nutricionista', 'Cliente'), u.idUsuario DESC
        ")->fetchAll(); 
    } 

    public function obtenerControlProfesionales(): array
    {
        $estadoActivoUsuario = $this->condicionUsuarioActivo('u');
        $profs = $this->conexion->query("
            SELECT
                u.idUsuario,
                u.Nombre,
                u.Apellido,
                u.Correo,
                u.Rol
            FROM usuarios u
            WHERE u.Rol IN ('Entrenador', 'Nutricionista') AND {$estadoActivoUsuario}
            ORDER BY FIELD(u.Rol, 'Entrenador', 'Nutricionista'), u.Nombre ASC
        ")->fetchAll(); 

        $planesEntreno = $this->conexion->query("SELECT * FROM planes WHERE tipo='Entrenamiento' ORDER BY fechaCreacion DESC")->fetchAll();
        $planesNutri = $this->conexion->query("SELECT * FROM planes WHERE tipo='Nutricion' ORDER BY fechaCreacion DESC")->fetchAll();
        
        $estadoActivoProfSol = $this->condicionUsuarioActivo('u'); // Condición para contar solo solicitudes de clientes activos
        $solsPorProf = $this->conexion->query("
            SELECT s.idUsuarioProfesional, COUNT(DISTINCT s.idSolicitud) AS total
            FROM solicitudes_contacto s
            INNER JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
                AND LOWER(TRIM(COALESCE(u.Rol, ''))) = 'cliente'
                AND {$estadoActivoProfSol}
            WHERE s.idUsuarioProfesional IS NOT NULL
            GROUP BY s.idUsuarioProfesional
        ")->fetchAll(PDO::FETCH_KEY_PAIR); 

        $resultado = []; 
        foreach ($profs as $p) { 
            $id = (int)$p['idUsuario']; 
            $nombreCompleto = trim(($p['Nombre'] ?? '') . ' ' . ($p['Apellido'] ?? '')); 
            $planes = []; 

            if ($p['Rol'] === 'Entrenador') { 
                foreach ($planesEntreno as $pe) { 
                    if ((int)($pe['idUsuarioProfesional'] ?? 0) === $id) {
                        $planes[] = [ 
                            'idPlan' => (int)$pe['idPlan'],
                            'tipo' => 'Entrenamiento', 
                            'nombrePlan' => $pe['nombre'],
                            'programa' => 'Entrenamiento Personal',
                            'usuario' => 'Cliente',
                            'correoUsuario' => '',
                            'objetivo' => $pe['objetivo'], 
                            'restricciones' => $pe['restricciones'] ?? '',
                            'modificado' => !empty($pe['restricciones']),
                            'detalleExtra' => "{$pe['diasSemana']} días/sem · {$pe['duracionSesionMin']} min · {$pe['duracionSemanas']} sem", 
                            'fecha' => $pe['fechaActualizacion'] ?? $pe['fechaCreacion'], 
                        ]; 
                    } 
                } 
            } else { 
                foreach ($planesNutri as $pn) { 
                    if ((int)($pn['idUsuarioProfesional'] ?? 0) === $id) {
                        $planes[] = [ 
                            'idPlan' => (int)$pn['idPlan'],
                            'tipo' => 'Nutrición', 
                            'nombrePlan' => $pn['nombre'],
                            'programa' => 'Nutrición & Estilo de Vida', 
                            'usuario' => 'Cliente',
                            'correoUsuario' => '',
                            'objetivo' => $pn['objetivo'], 
                            'restricciones' => $pn['restricciones'] ?? '',
                            'modificado' => !empty($pn['restricciones']),
                            'detalleExtra' => "{$pn['caloriasDiarias']} kcal · {$pn['proteinasG']}g P / {$pn['carbohidratosG']}g C / {$pn['grasasG']}g G", 
                            'fecha' => $pn['fechaActualizacion'] ?? $pn['fechaCreacion'], 
                        ]; 
                    } 
                } 
            } 

            $resultado[] = [ 
                'idUsuario' => $id, 
                'nombre' => $nombreCompleto, 
                'correo' => $p['Correo'], 
                'rol' => $p['Rol'], 
                'solicitudesAsignadas' => (int)($solsPorProf[$id] ?? 0), 
                'totalPlanesRecetados' => count($planes), 
                'planes' => $planes, 
            ]; 
        } 

        return $resultado; 
    } 

    public function obtenerResumenAdmin(): array
    {
        $estadoActivoUsuario = $this->condicionUsuarioActivo();
        $estadoActivoJoin = $this->condicionUsuarioActivo('u'); // Condición de usuario activo con alias u para métricas de solicitudes de clientes
        $joinSoloClientes = "
            INNER JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
                AND LOWER(TRIM(COALESCE(u.Rol, ''))) = 'cliente'
                AND {$estadoActivoJoin}
        "; // Asegura que todos los conteos incluyan únicamente solicitudes de clientes
        $totalUsuarios = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE {$estadoActivoUsuario}")->fetchColumn();
        $totalClientes = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE Rol = 'Cliente' AND {$estadoActivoUsuario}")->fetchColumn();
        $totalProfesionales = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE Rol IN ('Entrenador', 'Nutricionista') AND {$estadoActivoUsuario}")->fetchColumn();
        $totalPendientes = (int)$this->conexion->query("SELECT COUNT(DISTINCT s.idSolicitud) FROM solicitudes_contacto s {$joinSoloClientes} WHERE s.estado = 'Pendiente'")->fetchColumn();
        $totalEntrenamiento = (int)$this->conexion->query("SELECT COUNT(DISTINCT s.idSolicitud) FROM solicitudes_contacto s {$joinSoloClientes} WHERE s.categoria = 'Entrenamiento'")->fetchColumn();
        $totalNutricion = (int)$this->conexion->query("SELECT COUNT(DISTINCT s.idSolicitud) FROM solicitudes_contacto s {$joinSoloClientes} WHERE s.categoria = 'Nutricion'")->fetchColumn();
        $planesEntrenoCount = (int)$this->conexion->query("SELECT COUNT(*) FROM planes WHERE tipo='Entrenamiento'")->fetchColumn();
        $planesNutriCount = (int)$this->conexion->query("SELECT COUNT(*) FROM planes WHERE tipo='Nutricion'")->fetchColumn();

        
        $staff = $this->conexion->query("
            SELECT idUsuario, Nombre, Apellido, Correo, Rol
            FROM usuarios
            WHERE Rol IN ('Administrador', 'Entrenador', 'Nutricionista') AND {$estadoActivoUsuario}
            ORDER BY FIELD(Rol, 'Administrador', 'Entrenador', 'Nutricionista'), Nombre ASC
        ")->fetchAll(); 

        return [ 
            'totalUsuarios' => $totalUsuarios, 
            'totalClientes' => $totalClientes, 
            'totalProfesionales' => $totalProfesionales, 
            'solicitudesPendientes' => $totalPendientes, 
            'solicitudesEntrenamiento' => $totalEntrenamiento, 
            'solicitudesNutricion' => $totalNutricion, 
            'planesEntrenamientoCount' => $planesEntrenoCount, 
            'planesNutricionCount' => $planesNutriCount, 
            'totalPlanesRecetados' => $planesEntrenoCount + $planesNutriCount, 
            'staff' => $staff, 
        ]; 
    } 
} 


if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Solicitud.php' && isset($_GET['action'])) { 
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
        $modelo = new Solicitud(); 
        $action = $_GET['action'] ?? ''; 
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; 

        $raw = file_get_contents('php://input'); 
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) 
            ? json_decode($raw, true) 
            : $_POST; 

        
        if ($action === 'crear' && $method === 'POST') { 
            $res = $modelo->crearSolicitud($body); 
            $destTexto = implode(' y ', $res['destinatarios']); 
            $responder(201, [ 
                'ok' => true, 
                'idSolicitud' => $res['idSolicitud'], 
                'categoria' => $res['categoria'], 
                'destinatarios' => $res['destinatarios'], 
                'message' => "¡Solicitud enviada con éxito! Se ha notificado a {$destTexto} sobre tu interés en \"{$res['programa']}\".", 
            ]); 
        } 

        if ($action === 'calificarChat' && $method === 'POST') {
            $puntuacion = (int)($body['puntuacion'] ?? 0);
            $comentario = trim((string)($body['comentario'] ?? ''));
            $temas = trim((string)($body['temasConsultados'] ?? ''));
            $transferido = !empty($body['transferidoHumano']) ? 1 : 0;

            if ($puntuacion < 1 || $puntuacion > 5) {
                $responder(400, ['ok' => false, 'message' => 'Selecciona una calificación entre 1 y 5 estrellas.']);
            }

            $idUsuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
            $stmtCal = $modelo->getConexion()->prepare("
                INSERT INTO calificaciones_chat (idUsuario, puntuacion, comentario, temasConsultados, transferidoHumano)
                VALUES (:idUsuario, :puntuacion, :comentario, :temas, :transferido)
            ");
            $stmtCal->execute([
                ':idUsuario' => $idUsuario > 0 ? $idUsuario : null,
                ':puntuacion' => $puntuacion,
                ':comentario' => $comentario !== '' ? mb_substr($comentario, 0, 1000, 'UTF-8') : null,
                ':temas' => $temas !== '' ? mb_substr($temas, 0, 255, 'UTF-8') : null,
                ':transferido' => $transferido,
            ]);

            $responder(201, [
                'ok' => true,
                'idCalificacion' => (int)$modelo->getConexion()->lastInsertId(),
                'message' => '¡Gracias por calificar nuestra atención!',
            ]);
        }

        
        $idSesion = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null; 
        $rolSesion = isset($_SESSION['usuario_rol']) ? Solicitud::normalizarRol($_SESSION['usuario_rol']) : null; 
        $nombreSesion = (string)($_SESSION['usuario_nombre'] ?? 'Usuario'); 

        if (!$idSesion || !$rolSesion) { 
            $responder(401, ['ok' => false, 'message' => 'Debes iniciar sesión para acceder a este panel.']); 
        } 

        $stmtCorreo = $modelo->getConexion()->prepare("SELECT Correo FROM usuarios WHERE idUsuario = :id LIMIT 1"); 
        $stmtCorreo->execute([':id' => $idSesion]); 
        $correoSesion = (string)($stmtCorreo->fetchColumn() ?: ''); 

        
        if ($action === 'listar' && $method === 'GET') { 
            $estado = $_GET['estado'] ?? null; 
            $programa = $_GET['programa'] ?? null; 
            $categoria = $_GET['categoria'] ?? null; 
            $solicitudes = $modelo->listarSolicitudes($rolSesion, $estado, $programa, $categoria); 
            $responder(200, [ 
                'ok' => true, 
                'rol' => $rolSesion, 
                'solicitudes' => $solicitudes, 
            ]); 
        } 

        
        if ($action === 'notificaciones' && $method === 'GET') { 
            $data = $modelo->obtenerNotificaciones($rolSesion, $idSesion, $correoSesion); 
            $responder(200, [ 
                'ok' => true, 
                'rol' => $rolSesion, 
                'noLeidas' => $data['noLeidas'], 
                'notificaciones' => $data['notificaciones'], 
            ]); 
        } 

        
        if ($action === 'marcarLeida' && $method === 'POST') { 
            $idNotif = isset($body['idNotificacion']) ? (int)$body['idNotificacion'] : null; 
            $todas = !empty($body['todas']); 
            $modelo->marcarNotificacionLeida($rolSesion, $idNotif, $todas, $idSesion, $correoSesion); 
            $responder(200, ['ok' => true, 'message' => 'Notificación actualizada.']); 
        } 

        
        if ($action === 'gestionar' && $method === 'POST') { 
            if (!in_array($rolSesion, ['Administrador', 'Entrenador', 'Nutricionista'], true)) { 
                $responder(403, ['ok' => false, 'message' => 'No tienes permisos para gestionar solicitudes.']); 
            } 
            $idSolicitud = (int)($body['idSolicitud'] ?? 0); 
            if ($idSolicitud <= 0) { 
                $responder(400, ['ok' => false, 'message' => 'ID de solicitud inválido.']); 
            } 
            $actualizada = $modelo->gestionarSolicitud($idSolicitud, $rolSesion, $idSesion, $nombreSesion, $body); 
            $responder(200, [ 
                'ok' => true, 
                'solicitud' => $actualizada, 
                'message' => 'Solicitud actualizada correctamente.', 
            ]); 
        } 

        
        if ($action === 'recetarPlan' && $method === 'POST') { 
            if ($rolSesion !== 'Nutricionista') { 
                $responder(403, ['ok' => false, 'message' => 'Solo un Nutricionista puede recetar planes nutricionales.']); 
            } 
            $idSolicitud = !empty($body['idSolicitud']) ? (int)$body['idSolicitud'] : null; 
            $plan = $modelo->recetarPlanNutricional($idSolicitud, $idSesion, $nombreSesion, $body); 
            $responder(200, [ 
                'ok' => true, 
                'plan' => $plan, 
                'message' => 'Plan nutricional recetado y enviado al usuario correctamente.', 
            ]); 
        } 

        
        if ($action === 'recetarPlanEntrenamiento' && $method === 'POST') { 
            if ($rolSesion !== 'Entrenador') { 
                $responder(403, ['ok' => false, 'message' => 'Solo un Entrenador puede recetar planes de entrenamiento.']); 
            } 
            $idSolicitud = !empty($body['idSolicitud']) ? (int)$body['idSolicitud'] : null; 
            $plan = $modelo->recetarPlanEntrenamiento($idSolicitud, $idSesion, $nombreSesion, $body); 
            $responder(200, [ 
                'ok' => true, 
                'plan' => $plan, 
                'message' => 'Plan de entrenamiento recetado y enviado al usuario correctamente.', 
            ]); 
        } 

        
        if ($action === 'planesEntrenamiento' && $method === 'GET') { 
            if (!in_array($rolSesion, ['Entrenador', 'Administrador'], true)) { 
                $responder(403, ['ok' => false, 'message' => 'Sin permiso para ver planes de entrenamiento.']); 
            } 
            $planes = $rolSesion === 'Entrenador' 
                ? $modelo->listarPlanesEntrenamiento($idSesion) 
                : $modelo->listarPlanesEntrenamiento(); 
            $responder(200, ['ok' => true, 'planes' => $planes]); 
        } 

        
        if ($action === 'planesNutricion' && $method === 'GET') { 
            if (!in_array($rolSesion, ['Nutricionista', 'Administrador'], true)) { 
                $responder(403, ['ok' => false, 'message' => 'Sin permiso para ver planes nutricionales.']); 
            } 
            $planes = $modelo->listarPlanesNutricion(); 
            $responder(200, ['ok' => true, 'planes' => $planes]); 
        } 

        
        if ($action === 'usuariosParaRecetar' && $method === 'GET') { 
            if (!in_array($rolSesion, ['Entrenador', 'Nutricionista'], true)) { 
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para profesionales.']); 
            } 
            $cat = $rolSesion === 'Nutricionista' ? 'Nutricion' : 'Entrenamiento'; 
            $responder(200, [ 
                'ok' => true, 
                'usuarios' => $modelo->listarUsuariosParaRecetar($cat), 
            ]); 
        } 

        
        if ($action === 'miPlanNutricional' && $method === 'GET') {
            if ($rolSesion !== 'Cliente') {
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para clientes.']);
            }
            $puedeVerPlanesPersonalizados = $modelo->clienteTieneAccesoPlanesPersonalizados($idSesion);
            $debeRenovarMembresia = $modelo->clienteDebeRenovarMembresia($idSesion);
            $plan = $puedeVerPlanesPersonalizados
                ? $modelo->obtenerPlanCliente($idSesion, $correoSesion)
                : null;
            $planEntrenamiento = $puedeVerPlanesPersonalizados
                ? $modelo->obtenerPlanEntrenamientoCliente($idSesion, $correoSesion)
                : null;
            $notifs = $modelo->obtenerNotificaciones('Cliente', $idSesion, $correoSesion, 10);
            $responder(200, [
                'ok' => true,
                'puedeVerPlanesPersonalizados' => $puedeVerPlanesPersonalizados,
                'debeRenovarMembresia' => $debeRenovarMembresia,
                'plan' => $plan,
                'planEntrenamiento' => $planEntrenamiento,
                'notificaciones' => $notifs['notificaciones'],
                'noLeidas' => $notifs['noLeidas'],
            ]);
        }

        
        if ($action === 'entrenadores' && $method === 'GET') { 
            $responder(200, [ 
                'ok' => true, 
                'entrenadores' => $modelo->listarEntrenadores(), 
            ]); 
        } 

        
        if ($action === 'resumenAdmin' && $method === 'GET') { 
            if ($rolSesion !== 'Administrador') { 
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']); 
            } 
            $responder(200, [ 
                'ok' => true, 
                'resumen' => $modelo->obtenerResumenAdmin(), 
            ]); 
        } 

        
        if ($action === 'usuariosAdmin' && $method === 'GET') { 
            if ($rolSesion !== 'Administrador') { 
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']); 
            } 
            $responder(200, [ 
                'ok' => true, 
                'usuarios' => $modelo->listarUsuariosAdmin(), 
            ]); 
        } 

        
        if ($action === 'profesionalesControl' && $method === 'GET') { 
            if ($rolSesion !== 'Administrador') { 
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']); 
            } 
            $responder(200, [ 
                'ok' => true, 
                'profesionales' => $modelo->obtenerControlProfesionales(), 
            ]); 
        } 

        $responder(400, ['ok' => false, 'message' => 'Acción no reconocida.']); 
    } catch (InvalidArgumentException $e) { 
        $responder(400, ['ok' => false, 'message' => $e->getMessage()]); 
    } catch (RuntimeException $e) { 
        $responder(404, ['ok' => false, 'message' => $e->getMessage()]); 
    } catch (Throwable $e) { 
        $responder(500, ['ok' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]); 
    } 
} 
