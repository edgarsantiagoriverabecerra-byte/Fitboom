<?php

require_once __DIR__ . '/../Config/Conexion.php';

class Solicitud
{
    private PDO $conexion;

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
                asignadoA VARCHAR(120) NULL,
                idProfesionalAsignado INT UNSIGNED NULL,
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
            CREATE TABLE IF NOT EXISTS planes_nutricionales_recetados (
                idPlanRecetado INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idSolicitud INT UNSIGNED NULL,
                idUsuarioCliente INT UNSIGNED NULL,
                correoCliente VARCHAR(120) NOT NULL,
                nombreCliente VARCHAR(120) NOT NULL,
                idNutricionistaUsuario INT UNSIGNED NULL,
                nombreNutricionista VARCHAR(120) NOT NULL,
                planBase VARCHAR(120) NULL,
                nombrePlan VARCHAR(120) NOT NULL,
                objetivo VARCHAR(250) NOT NULL,
                restriccionesAlimenticias TEXT NULL,
                planModificado TINYINT(1) NOT NULL DEFAULT 0,
                necesidades TEXT NULL,
                caloriasDiarias INT NOT NULL DEFAULT 2000,
                proteinasG INT NOT NULL DEFAULT 140,
                carbohidratosG INT NOT NULL DEFAULT 220,
                grasasG INT NOT NULL DEFAULT 65,
                desayuno TEXT NULL,
                almuerzo TEXT NULL,
                merienda TEXT NULL,
                cena TEXT NULL,
                hidratacionVasos INT NOT NULL DEFAULT 8,
                recomendaciones TEXT NULL,
                fechaInicio DATE NULL,
                fechaFin DATE NULL,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_solicitud_plan (idSolicitud),
                INDEX idx_correo_cliente (correoCliente),
                INDEX idx_usuario_cliente (idUsuarioCliente)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS planes_entrenamiento_recetados (
                idPlanEntrenoRecetado INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idSolicitud INT UNSIGNED NULL,
                idUsuarioCliente INT UNSIGNED NULL,
                correoCliente VARCHAR(120) NOT NULL,
                nombreCliente VARCHAR(120) NOT NULL,
                idEntrenadorUsuario INT UNSIGNED NULL,
                nombreEntrenador VARCHAR(120) NOT NULL,
                planBase VARCHAR(120) NOT NULL,
                programa VARCHAR(100) NOT NULL,
                nivel VARCHAR(50) NOT NULL DEFAULT 'Intermedio',
                objetivo VARCHAR(250) NOT NULL,
                restriccionesFisicas TEXT NULL,
                planModificado TINYINT(1) NOT NULL DEFAULT 0,
                duracionSemanas INT NOT NULL DEFAULT 4,
                diasSemana INT NOT NULL DEFAULT 4,
                duracionSesionMin INT NOT NULL DEFAULT 60,
                rutinaDetalle TEXT NOT NULL,
                adaptacionesMedicas TEXT NULL,
                recomendaciones TEXT NULL,
                fechaInicio DATE NULL,
                fechaFin DATE NULL,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_sol_entreno (idSolicitud),
                INDEX idx_correo_entreno (correoCliente),
                INDEX idx_usuario_entreno (idUsuarioCliente),
                INDEX idx_entrenador (idEntrenadorUsuario)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Migraciones suaves sobre tablas ya existentes
        $this->asegurarColumna('planes_nutricionales_recetados', 'planBase', 'VARCHAR(120) NULL AFTER nombreNutricionista');
        $this->asegurarColumna('planes_nutricionales_recetados', 'restriccionesAlimenticias', 'TEXT NULL AFTER objetivo');
        $this->asegurarColumna('planes_nutricionales_recetados', 'planModificado', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER restriccionesAlimenticias');
        try {
            $this->conexion->exec("ALTER TABLE planes_nutricionales_recetados MODIFY COLUMN idSolicitud INT UNSIGNED NULL");
        } catch (Throwable $ignored) {
        }
        $this->asegurarColumna('usuarios', 'restriccionesAlimenticias', 'TEXT NULL');
        $this->asegurarColumna('usuarios', 'restriccionesFisicas', 'TEXT NULL');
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
            // Admin puede visualizar TODAS las solicitudes y filtrar por Entrenamiento o Nutricion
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

        $sql = "
            SELECT
                s.*,
                u.restriccionesAlimenticias AS usuarioRestriccionesAlimenticias,
                u.restriccionesFisicas AS usuarioRestriccionesFisicas,
                p.idPlanRecetado,
                p.planBase AS planNutriBase,
                p.nombrePlan,
                p.objetivo AS planObjetivo,
                p.restriccionesAlimenticias AS planRestriccionesAlimenticias,
                p.planModificado AS planNutriModificado,
                p.necesidades AS planNecesidades,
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
                p.nombreNutricionista,
                pe.idPlanEntrenoRecetado,
                pe.planBase AS planEntrenoBase,
                pe.nivel AS planEntrenoNivel,
                pe.objetivo AS planEntrenoObjetivo,
                pe.restriccionesFisicas AS planEntrenoRestricciones,
                pe.planModificado AS planEntrenoModificado,
                pe.duracionSemanas,
                pe.diasSemana,
                pe.duracionSesionMin,
                pe.rutinaDetalle,
                pe.adaptacionesMedicas,
                pe.recomendaciones AS planEntrenoRecomendaciones,
                pe.nombreEntrenador
            FROM solicitudes_contacto s
            LEFT JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
            LEFT JOIN planes_nutricionales_recetados p ON p.idSolicitud = s.idSolicitud
            LEFT JOIN planes_entrenamiento_recetados pe ON pe.idSolicitud = s.idSolicitud
        ";
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY FIELD(s.estado, 'Pendiente', 'Aceptada', 'Completada', 'Rechazada'), s.fechaCreacion DESC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll();

        // Deduplicar por idSolicitud manteniendo compatibilidad con ONLY_FULL_GROUP_BY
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
        } else {
            $stmt = $this->conexion->prepare("
                SELECT * FROM notificaciones
                WHERE rolDestino = :rol
                ORDER BY fechaCreacion DESC
                LIMIT {$limite}
            ");
            $stmt->execute([':rol' => $rolNorm]);
            $lista = $stmt->fetchAll();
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

        $asignadoA = array_key_exists('asignadoA', $datos)
            ? trim((string)$datos['asignadoA'])
            : ($solicitud['asignadoA'] ?? '');
        $idProfesionalAsignado = array_key_exists('idProfesionalAsignado', $datos) && $datos['idProfesionalAsignado'] !== ''
            ? (int)$datos['idProfesionalAsignado']
            : ($solicitud['idProfesionalAsignado'] ? (int)$solicitud['idProfesionalAsignado'] : null);
        $notasGestion = array_key_exists('notasGestion', $datos)
            ? trim((string)$datos['notasGestion'])
            : ($solicitud['notasGestion'] ?? '');

        if ($estadoNuevo === 'Aceptada' && $asignadoA === '') {
            $asignadoA = $nombreActor;
            $idProfesionalAsignado = $idActor;
        }

        $this->conexion->prepare("
            UPDATE solicitudes_contacto
            SET estado = :estado,
                asignadoA = :asignadoA,
                idProfesionalAsignado = :idProf,
                notasGestion = :notas
            WHERE idSolicitud = :id
        ")->execute([
            ':estado' => $estadoNuevo,
            ':asignadoA' => $asignadoA !== '' ? $asignadoA : null,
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
            $quien = $asignadoA !== '' ? " (asignado a {$asignadoA})" : '';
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
                        asignadoA = :nutri,
                        idProfesionalAsignado = :idNutri,
                        notasGestion = :notas
                    WHERE idSolicitud = :id
                ")->execute([
                    ':idCli' => $idUsuarioCliente,
                    ':nutri' => $nombreNutricionista,
                    ':idNutri' => $idNutricionistaUsuario,
                    ':notas' => "Plan nutricional recetado: {$nombrePlan}" . ($planModificado ? " (Adaptado: {$restriccionesTexto})" : ''),
                    ':id' => (int)$solicitud['idSolicitud'],
                ]);
            }

            $idPlanExistente = null;
            if (!empty($datos['idPlanRecetado'])) {
                $idPlanExistente = (int)$datos['idPlanRecetado'];
            } elseif ($solicitud) {
                $chk = $this->conexion->prepare("SELECT idPlanRecetado FROM planes_nutricionales_recetados WHERE idSolicitud = :id LIMIT 1");
                $chk->execute([':id' => (int)$solicitud['idSolicitud']]);
                $idPlanExistente = $chk->fetchColumn() ? (int)$chk->fetchColumn() : null;
                if (!$idPlanExistente) {
                    $chk2 = $this->conexion->prepare("SELECT idPlanRecetado FROM planes_nutricionales_recetados WHERE idSolicitud = :id LIMIT 1");
                    $chk2->execute([':id' => (int)$solicitud['idSolicitud']]);
                    $val = $chk2->fetchColumn();
                    $idPlanExistente = $val ? (int)$val : null;
                }
            }

            if ($idPlanExistente) {
                $this->conexion->prepare("
                    UPDATE planes_nutricionales_recetados
                    SET idUsuarioCliente = :idUsuarioCliente,
                        correoCliente = :correoCliente,
                        nombreCliente = :nombreCliente,
                        idNutricionistaUsuario = :idNutricionistaUsuario,
                        nombreNutricionista = :nombreNutricionista,
                        planBase = :planBase,
                        nombrePlan = :nombrePlan,
                        objetivo = :objetivo,
                        restriccionesAlimenticias = :restricciones,
                        planModificado = :planModificado,
                        necesidades = :necesidades,
                        caloriasDiarias = :caloriasDiarias,
                        proteinasG = :proteinasG,
                        carbohidratosG = :carbohidratosG,
                        grasasG = :grasasG,
                        desayuno = :desayuno,
                        almuerzo = :almuerzo,
                        merienda = :merienda,
                        cena = :cena,
                        hidratacionVasos = :hidratacionVasos,
                        recomendaciones = :recomendaciones,
                        fechaInicio = :fechaInicio,
                        fechaFin = :fechaFin
                    WHERE idPlanRecetado = :idPlan
                ")->execute([
                    ':idUsuarioCliente' => $idUsuarioCliente,
                    ':correoCliente' => $correoCliente,
                    ':nombreCliente' => $nombreCliente,
                    ':idNutricionistaUsuario' => $idNutricionistaUsuario,
                    ':nombreNutricionista' => $nombreNutricionista,
                    ':planBase' => $planBase !== '' ? $planBase : $nombrePlan,
                    ':nombrePlan' => $nombrePlan,
                    ':objetivo' => $objetivo,
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null,
                    ':planModificado' => $planModificado,
                    ':necesidades' => $necesidades !== '' ? $necesidades : null,
                    ':caloriasDiarias' => $calorias,
                    ':proteinasG' => $proteinas,
                    ':carbohidratosG' => $carbohidratos,
                    ':grasasG' => $grasas,
                    ':desayuno' => $desayuno !== '' ? $desayuno : null,
                    ':almuerzo' => $almuerzo !== '' ? $almuerzo : null,
                    ':merienda' => $merienda !== '' ? $merienda : null,
                    ':cena' => $cena !== '' ? $cena : null,
                    ':hidratacionVasos' => $hidratacion,
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null,
                    ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : null,
                    ':fechaFin' => $fechaFin !== '' ? $fechaFin : null,
                    ':idPlan' => $idPlanExistente,
                ]);
                $idFinal = $idPlanExistente;
            } else {
                $this->conexion->prepare("
                    INSERT INTO planes_nutricionales_recetados (
                        idSolicitud, idUsuarioCliente, correoCliente, nombreCliente,
                        idNutricionistaUsuario, nombreNutricionista, planBase, nombrePlan, objetivo,
                        restriccionesAlimenticias, planModificado, necesidades,
                        caloriasDiarias, proteinasG, carbohidratosG, grasasG,
                        desayuno, almuerzo, merienda, cena, hidratacionVasos,
                        recomendaciones, fechaInicio, fechaFin
                    ) VALUES (
                        :idSolicitud, :idUsuarioCliente, :correoCliente, :nombreCliente,
                        :idNutricionistaUsuario, :nombreNutricionista, :planBase, :nombrePlan, :objetivo,
                        :restricciones, :planModificado, :necesidades,
                        :caloriasDiarias, :proteinasG, :carbohidratosG, :grasasG,
                        :desayuno, :almuerzo, :merienda, :cena, :hidratacionVasos,
                        :recomendaciones, :fechaInicio, :fechaFin
                    )
                ")->execute([
                    ':idSolicitud' => $solicitud ? (int)$solicitud['idSolicitud'] : null,
                    ':idUsuarioCliente' => $idUsuarioCliente,
                    ':correoCliente' => $correoCliente,
                    ':nombreCliente' => $nombreCliente,
                    ':idNutricionistaUsuario' => $idNutricionistaUsuario,
                    ':nombreNutricionista' => $nombreNutricionista,
                    ':planBase' => $planBase !== '' ? $planBase : $nombrePlan,
                    ':nombrePlan' => $nombrePlan,
                    ':objetivo' => $objetivo,
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null,
                    ':planModificado' => $planModificado,
                    ':necesidades' => $necesidades !== '' ? $necesidades : null,
                    ':caloriasDiarias' => $calorias,
                    ':proteinasG' => $proteinas,
                    ':carbohidratosG' => $carbohidratos,
                    ':grasasG' => $grasas,
                    ':desayuno' => $desayuno !== '' ? $desayuno : null,
                    ':almuerzo' => $almuerzo !== '' ? $almuerzo : null,
                    ':merienda' => $merienda !== '' ? $merienda : null,
                    ':cena' => $cena !== '' ? $cena : null,
                    ':hidratacionVasos' => $hidratacion,
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null,
                    ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : null,
                    ':fechaFin' => $fechaFin !== '' ? $fechaFin : null,
                ]);
                $idFinal = (int)$this->conexion->lastInsertId();
            }

            $this->sincronizarPlanAlimenticioLegacy(
                $idUsuarioCliente,
                $idNutricionistaUsuario,
                $nombrePlan,
                $objetivo,
                $fechaInicio,
                $fechaFin,
                $recomendaciones
            );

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

            $stmtPlan = $this->conexion->prepare("SELECT * FROM planes_nutricionales_recetados WHERE idPlanRecetado = :id LIMIT 1");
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
                        asignadoA = :entrenador,
                        idProfesionalAsignado = :idEnt,
                        notasGestion = :notas
                    WHERE idSolicitud = :id
                ")->execute([
                    ':idCli' => $idUsuarioCliente,
                    ':entrenador' => $nombreEntrenador,
                    ':idEnt' => $idEntrenadorUsuario,
                    ':notas' => "Plan de entrenamiento recetado: {$planBase}" . ($planModificado ? " (Adaptado: {$restriccionesTexto})" : ''),
                    ':id' => (int)$solicitud['idSolicitud'],
                ]);
            }

            $idExistente = !empty($datos['idPlanEntrenoRecetado']) ? (int)$datos['idPlanEntrenoRecetado'] : null;
            if (!$idExistente && $solicitud) {
                $chk = $this->conexion->prepare("SELECT idPlanEntrenoRecetado FROM planes_entrenamiento_recetados WHERE idSolicitud = :id LIMIT 1");
                $chk->execute([':id' => (int)$solicitud['idSolicitud']]);
                $val = $chk->fetchColumn();
                $idExistente = $val ? (int)$val : null;
            }

            if ($idExistente) {
                $this->conexion->prepare("
                    UPDATE planes_entrenamiento_recetados
                    SET idUsuarioCliente = :idCli,
                        correoCliente = :correo,
                        nombreCliente = :nombre,
                        idEntrenadorUsuario = :idEnt,
                        nombreEntrenador = :nomEnt,
                        planBase = :planBase,
                        programa = :programa,
                        nivel = :nivel,
                        objetivo = :objetivo,
                        restriccionesFisicas = :restricciones,
                        planModificado = :planModificado,
                        duracionSemanas = :semanas,
                        diasSemana = :dias,
                        duracionSesionMin = :mins,
                        rutinaDetalle = :rutina,
                        adaptacionesMedicas = :adaptaciones,
                        recomendaciones = :recomendaciones,
                        fechaInicio = :fInicio,
                        fechaFin = :fFin
                    WHERE idPlanEntrenoRecetado = :idPlan
                ")->execute([
                    ':idCli' => $idUsuarioCliente,
                    ':correo' => $correoCliente,
                    ':nombre' => $nombreCliente,
                    ':idEnt' => $idEntrenadorUsuario,
                    ':nomEnt' => $nombreEntrenador,
                    ':planBase' => $planBase,
                    ':programa' => $programa,
                    ':nivel' => $nivel,
                    ':objetivo' => $objetivo,
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null,
                    ':planModificado' => $planModificado,
                    ':semanas' => $duracionSemanas,
                    ':dias' => $diasSemana,
                    ':mins' => $duracionSesionMin,
                    ':rutina' => $rutinaDetalle,
                    ':adaptaciones' => $adaptacionesMedicas !== '' ? $adaptacionesMedicas : null,
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null,
                    ':fInicio' => $fechaInicio !== '' ? $fechaInicio : null,
                    ':fFin' => $fechaFin !== '' ? $fechaFin : null,
                    ':idPlan' => $idExistente,
                ]);
                $idFinal = $idExistente;
            } else {
                $this->conexion->prepare("
                    INSERT INTO planes_entrenamiento_recetados (
                        idSolicitud, idUsuarioCliente, correoCliente, nombreCliente,
                        idEntrenadorUsuario, nombreEntrenador, planBase, programa, nivel,
                        objetivo, restriccionesFisicas, planModificado,
                        duracionSemanas, diasSemana, duracionSesionMin,
                        rutinaDetalle, adaptacionesMedicas, recomendaciones, fechaInicio, fechaFin
                    ) VALUES (
                        :idSol, :idCli, :correo, :nombre,
                        :idEnt, :nomEnt, :planBase, :programa, :nivel,
                        :objetivo, :restricciones, :planModificado,
                        :semanas, :dias, :mins,
                        :rutina, :adaptaciones, :recomendaciones, :fInicio, :fFin
                    )
                ")->execute([
                    ':idSol' => $solicitud ? (int)$solicitud['idSolicitud'] : null,
                    ':idCli' => $idUsuarioCliente,
                    ':correo' => $correoCliente,
                    ':nombre' => $nombreCliente,
                    ':idEnt' => $idEntrenadorUsuario,
                    ':nomEnt' => $nombreEntrenador,
                    ':planBase' => $planBase,
                    ':programa' => $programa,
                    ':nivel' => $nivel,
                    ':objetivo' => $objetivo,
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null,
                    ':planModificado' => $planModificado,
                    ':semanas' => $duracionSemanas,
                    ':dias' => $diasSemana,
                    ':mins' => $duracionSesionMin,
                    ':rutina' => $rutinaDetalle,
                    ':adaptaciones' => $adaptacionesMedicas !== '' ? $adaptacionesMedicas : null,
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null,
                    ':fInicio' => $fechaInicio !== '' ? $fechaInicio : null,
                    ':fFin' => $fechaFin !== '' ? $fechaFin : null,
                ]);
                $idFinal = (int)$this->conexion->lastInsertId();
            }

            // Sincronizar con tabla plan_entrenamiento si existe en clientes
            $this->sincronizarPlanEntrenamientoLegacy(
                $idUsuarioCliente,
                $planBase,
                $objetivo,
                $nivel,
                $duracionSemanas,
                $fechaInicio,
                $fechaFin
            );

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

            $stmtPlan = $this->conexion->prepare("SELECT * FROM planes_entrenamiento_recetados WHERE idPlanEntrenoRecetado = :id LIMIT 1");
            $stmtPlan->execute([':id' => $idFinal]);
            return $stmtPlan->fetch() ?: [];
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    private function sincronizarPlanEntrenamientoLegacy(
        ?int $idUsuarioCliente,
        string $nombrePlan,
        string $objetivo,
        string $nivel,
        int $duracionSemanas,
        string $fechaInicio,
        string $fechaFin
    ): void {
        if (!$idUsuarioCliente) {
            return;
        }
        try {
            $stmtCli = $this->conexion->prepare("SELECT idCliente FROM clientes WHERE idUsuario = :id LIMIT 1");
            $stmtCli->execute([':id' => $idUsuarioCliente]);
            $idCliente = $stmtCli->fetchColumn();
            if (!$idCliente) {
                return;
            }
            $this->conexion->prepare("
                INSERT INTO plan_entrenamiento
                    (idCliente, NombrePlan, Objetivo, Nivel, DuracionSemanas, FechaInicio, FechaFin, Estado)
                VALUES
                    (:idCliente, :nombrePlan, :objetivo, :nivel, :duracion, :fInicio, :fFin, 'Activo')
            ")->execute([
                ':idCliente' => (int)$idCliente,
                ':nombrePlan' => mb_substr($nombrePlan, 0, 50, 'UTF-8'),
                ':objetivo' => mb_substr($objetivo, 0, 250, 'UTF-8'),
                ':nivel' => mb_substr($nivel, 0, 50, 'UTF-8'),
                ':duracion' => $duracionSemanas,
                ':fInicio' => $fechaInicio !== '' ? $fechaInicio : date('Y-m-d'),
                ':fFin' => $fechaFin !== '' ? $fechaFin : date('Y-m-d', strtotime("+{$duracionSemanas} weeks")),
            ]);
        } catch (Throwable $ignored) {
        }
    }

    private function sincronizarPlanAlimenticioLegacy(
        ?int $idUsuarioCliente,
        int $idNutricionistaUsuario,
        string $nombrePlan,
        string $objetivo,
        string $fechaInicio,
        string $fechaFin,
        string $recomendaciones
    ): void {
        if (!$idUsuarioCliente) {
            return;
        }
        try {
            $stmtCli = $this->conexion->prepare("SELECT idCliente FROM clientes WHERE idUsuario = :id LIMIT 1");
            $stmtCli->execute([':id' => $idUsuarioCliente]);
            $idCliente = $stmtCli->fetchColumn();
            if (!$idCliente) {
                return;
            }

            $stmtUser = $this->conexion->prepare("SELECT Nombre, Apellido, Correo FROM usuarios WHERE idUsuario = :id LIMIT 1");
            $stmtUser->execute([':id' => $idNutricionistaUsuario]);
            $uNutri = $stmtUser->fetch();
            $idNutricionista = null;

            if ($uNutri) {
                $stmtNut = $this->conexion->prepare("SELECT idNutricionista FROM nutricionistas WHERE LOWER(Correo) = LOWER(:correo) LIMIT 1");
                $stmtNut->execute([':correo' => $uNutri['Correo']]);
                $idNutricionista = $stmtNut->fetchColumn() ?: null;

                if (!$idNutricionista) {
                    $insNut = $this->conexion->prepare("
                        INSERT INTO nutricionistas (Nombre, Apellido, Especialidad, Correo)
                        VALUES (:nombre, :apellido, 'Nutrición Deportiva', :correo)
                    ");
                    $insNut->execute([
                        ':nombre' => mb_substr((string)$uNutri['Nombre'], 0, 50, 'UTF-8'),
                        ':apellido' => mb_substr((string)($uNutri['Apellido'] ?? ''), 0, 50, 'UTF-8'),
                        ':correo' => mb_substr((string)$uNutri['Correo'], 0, 50, 'UTF-8'),
                    ]);
                    $idNutricionista = (int)$this->conexion->lastInsertId();
                }
            }

            $this->conexion->prepare("
                INSERT INTO planes_alimenticios
                    (idCliente, NombrePlan, Objetivo, FechaInicio, FechaFin, Observaciones, idNutricionista)
                VALUES
                    (:idCliente, :nombrePlan, :objetivo, :fechaInicio, :fechaFin, :observaciones, :idNutricionista)
            ")->execute([
                ':idCliente' => (int)$idCliente,
                ':nombrePlan' => mb_substr($nombrePlan, 0, 50, 'UTF-8'),
                ':objetivo' => mb_substr($objetivo, 0, 250, 'UTF-8'),
                ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : date('Y-m-d'),
                ':fechaFin' => $fechaFin !== '' ? $fechaFin : date('Y-m-d', strtotime('+30 days')),
                ':observaciones' => mb_substr($recomendaciones !== '' ? $recomendaciones : 'Plan recetado en FITBOOM', 0, 50, 'UTF-8'),
                ':idNutricionista' => $idNutricionista ? (int)$idNutricionista : null,
            ]);
        } catch (Throwable $ignored) {
        }
    }

    public function clienteTieneAccesoPlanesPersonalizados(?int $idUsuario): bool
    {
        if (!$idUsuario) {
            return false;
        }

        $stmt = $this->conexion->prepare("
            SELECT 1
            FROM clientes c
            INNER JOIN inscripciones i ON i.idCliente = c.idCliente
            INNER JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE c.idUsuario = :idUsuario
              AND i.Estado = 'Activo'
              AND i.fechaFin >= CURRENT_DATE
              AND LOWER(m.Nombre) IN ('pro', 'elite', 'élite')
            LIMIT 1
        ");
        $stmt->execute([':idUsuario' => $idUsuario]);
        return (bool)$stmt->fetchColumn();
    }

    public function obtenerPlanCliente(?int $idUsuario, ?string $correo): ?array
    {
        $stmt = $this->conexion->prepare("
            SELECT * FROM planes_nutricionales_recetados
            WHERE (:idUsuario IS NOT NULL AND idUsuarioCliente = :idUsuario2)
               OR (:correo IS NOT NULL AND LOWER(correoCliente) = LOWER(:correo2))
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
            SELECT * FROM planes_entrenamiento_recetados
            WHERE (:idUsuario IS NOT NULL AND idUsuarioCliente = :idUsuario2)
               OR (:correo IS NOT NULL AND LOWER(correoCliente) = LOWER(:correo2))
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
            $stmt = $this->conexion->prepare("SELECT * FROM planes_entrenamiento_recetados WHERE idEntrenadorUsuario = :id ORDER BY fechaActualizacion DESC");
            $stmt->execute([':id' => $idEntrenador]);
            return $stmt->fetchAll();
        }
        return $this->conexion->query("SELECT * FROM planes_entrenamiento_recetados ORDER BY fechaActualizacion DESC")->fetchAll();
    }

    public function listarPlanesNutricion(?int $idNutricionista = null): array
    {
        if ($idNutricionista) {
            $stmt = $this->conexion->prepare("SELECT * FROM planes_nutricionales_recetados WHERE idNutricionistaUsuario = :id ORDER BY fechaActualizacion DESC");
            $stmt->execute([':id' => $idNutricionista]);
            return $stmt->fetchAll();
        }
        return $this->conexion->query("SELECT * FROM planes_nutricionales_recetados ORDER BY fechaActualizacion DESC")->fetchAll();
    }

    public function listarUsuariosParaRecetar(string $categoria): array
    {
        $cat = $categoria === 'Nutricion' ? 'Nutricion' : 'Entrenamiento';
        $lista = [];
        $vistos = [];

        // 1. Usuarios que han realizado solicitud en esa categoría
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
            LEFT JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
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

        // 2. Clientes registrados (por si el profesional desea recetar directamente a un cliente registrado)
        $stmtCli = $this->conexion->query("
            SELECT
                u.idUsuario,
                TRIM(CONCAT(COALESCE(u.Nombre,''), ' ', COALESCE(u.Apellido,''))) AS nombre,
                u.Correo AS correo,
                COALESCE(c.Telefono, '') AS telefono,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas
            FROM usuarios u
            LEFT JOIN clientes c ON c.idUsuario = u.idUsuario
            WHERE u.Rol = 'Cliente'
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
        return $this->conexion->query("
            SELECT idUsuario, Nombre, Apellido, Correo, Rol
            FROM usuarios
            WHERE Rol = 'Entrenador'
            ORDER BY Nombre ASC
        ")->fetchAll();
    }

    public function listarUsuariosAdmin(): array
    {
        return $this->conexion->query("
            SELECT
                u.idUsuario,
                u.Nombre,
                u.Apellido,
                u.Correo,
                u.Rol,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas,
                c.Documento,
                c.Telefono,
                c.fechaNacimiento,
                c.Genero,
                c.Direccion
            FROM usuarios u
            LEFT JOIN clientes c ON c.idUsuario = u.idUsuario
            ORDER BY FIELD(u.Rol, 'Administrador', 'Entrenador', 'Nutricionista', 'Cliente'), u.idUsuario DESC
        ")->fetchAll();
    }

    public function obtenerControlProfesionales(): array
    {
        $profs = $this->conexion->query("
            SELECT
                u.idUsuario,
                u.Nombre,
                u.Apellido,
                u.Correo,
                u.Rol
            FROM usuarios u
            WHERE u.Rol IN ('Entrenador', 'Nutricionista')
            ORDER BY FIELD(u.Rol, 'Entrenador', 'Nutricionista'), u.Nombre ASC
        ")->fetchAll();

        $planesEntreno = $this->conexion->query("SELECT * FROM planes_entrenamiento_recetados ORDER BY fechaCreacion DESC")->fetchAll();
        $planesNutri = $this->conexion->query("SELECT * FROM planes_nutricionales_recetados ORDER BY fechaCreacion DESC")->fetchAll();
        $solsPorProf = $this->conexion->query("
            SELECT idProfesionalAsignado, COUNT(*) AS total
            FROM solicitudes_contacto
            WHERE idProfesionalAsignado IS NOT NULL
            GROUP BY idProfesionalAsignado
        ")->fetchAll(PDO::FETCH_KEY_PAIR);

        $resultado = [];
        foreach ($profs as $p) {
            $id = (int)$p['idUsuario'];
            $nombreCompleto = trim(($p['Nombre'] ?? '') . ' ' . ($p['Apellido'] ?? ''));
            $planes = [];

            if ($p['Rol'] === 'Entrenador') {
                foreach ($planesEntreno as $pe) {
                    if ((int)($pe['idEntrenadorUsuario'] ?? 0) === $id) {
                        $planes[] = [
                            'idPlan' => (int)$pe['idPlanEntrenoRecetado'],
                            'tipo' => 'Entrenamiento',
                            'nombrePlan' => $pe['planBase'],
                            'programa' => $pe['programa'],
                            'usuario' => $pe['nombreCliente'],
                            'correoUsuario' => $pe['correoCliente'],
                            'objetivo' => $pe['objetivo'],
                            'restricciones' => $pe['restriccionesFisicas'] ?? '',
                            'modificado' => (bool)$pe['planModificado'],
                            'detalleExtra' => "{$pe['diasSemana']} días/sem · {$pe['duracionSesionMin']} min · {$pe['duracionSemanas']} sem",
                            'fecha' => $pe['fechaActualizacion'] ?? $pe['fechaCreacion'],
                        ];
                    }
                }
            } else {
                foreach ($planesNutri as $pn) {
                    if ((int)($pn['idNutricionistaUsuario'] ?? 0) === $id) {
                        $planes[] = [
                            'idPlan' => (int)$pn['idPlanRecetado'],
                            'tipo' => 'Nutrición',
                            'nombrePlan' => $pn['nombrePlan'],
                            'programa' => 'Nutrición & Estilo de Vida',
                            'usuario' => $pn['nombreCliente'],
                            'correoUsuario' => $pn['correoCliente'],
                            'objetivo' => $pn['objetivo'],
                            'restricciones' => $pn['restriccionesAlimenticias'] ?? ($pn['necesidades'] ?? ''),
                            'modificado' => (bool)$pn['planModificado'],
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
        $totalUsuarios = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
        $totalClientes = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE Rol = 'Cliente'")->fetchColumn();
        $totalProfesionales = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE Rol IN ('Entrenador', 'Nutricionista')")->fetchColumn();
        $totalPendientes = (int)$this->conexion->query("SELECT COUNT(*) FROM solicitudes_contacto WHERE estado = 'Pendiente'")->fetchColumn();
        $totalEntrenamiento = (int)$this->conexion->query("SELECT COUNT(*) FROM solicitudes_contacto WHERE categoria = 'Entrenamiento'")->fetchColumn();
        $totalNutricion = (int)$this->conexion->query("SELECT COUNT(*) FROM solicitudes_contacto WHERE categoria = 'Nutricion'")->fetchColumn();
        $planesEntrenoCount = (int)$this->conexion->query("SELECT COUNT(*) FROM planes_entrenamiento_recetados")->fetchColumn();
        $planesNutriCount = (int)$this->conexion->query("SELECT COUNT(*) FROM planes_nutricionales_recetados")->fetchColumn();

        $staff = $this->conexion->query("
            SELECT idUsuario, Nombre, Apellido, Correo, Rol
            FROM usuarios
            WHERE Rol IN ('Administrador', 'Entrenador', 'Nutricionista')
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

// Endpoint HTTP JSON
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

        // 1. Crear solicitud pública desde Home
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

        // Rutas autenticadas
        $idSesion = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
        $rolSesion = isset($_SESSION['usuario_rol']) ? Solicitud::normalizarRol($_SESSION['usuario_rol']) : null;
        $nombreSesion = (string)($_SESSION['usuario_nombre'] ?? 'Usuario');

        if (!$idSesion || !$rolSesion) {
            $responder(401, ['ok' => false, 'message' => 'Debes iniciar sesión para acceder a este panel.']);
        }

        $stmtCorreo = $modelo->getConexion()->prepare("SELECT Correo FROM usuarios WHERE idUsuario = :id LIMIT 1");
        $stmtCorreo->execute([':id' => $idSesion]);
        $correoSesion = (string)($stmtCorreo->fetchColumn() ?: '');

        // 2. Listar solicitudes según rol (Admin soporta filtro categoria = Entrenamiento|Nutricion|Todas)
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

        // 3. Notificaciones
        if ($action === 'notificaciones' && $method === 'GET') {
            $data = $modelo->obtenerNotificaciones($rolSesion, $idSesion, $correoSesion);
            $responder(200, [
                'ok' => true,
                'rol' => $rolSesion,
                'noLeidas' => $data['noLeidas'],
                'notificaciones' => $data['notificaciones'],
            ]);
        }

        // 4. Marcar notificaciones como leídas
        if ($action === 'marcarLeida' && $method === 'POST') {
            $idNotif = isset($body['idNotificacion']) ? (int)$body['idNotificacion'] : null;
            $todas = !empty($body['todas']);
            $modelo->marcarNotificacionLeida($rolSesion, $idNotif, $todas, $idSesion, $correoSesion);
            $responder(200, ['ok' => true, 'message' => 'Notificación actualizada.']);
        }

        // 5. Gestionar solicitud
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

        // 6. Recetar plan nutricional (Solo Nutricionista)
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

        // 7. Recetar plan de entrenamiento (Solo Entrenador)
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

        // 8. Listar planes de entrenamiento recetados
        if ($action === 'planesEntrenamiento' && $method === 'GET') {
            if (!in_array($rolSesion, ['Entrenador', 'Administrador'], true)) {
                $responder(403, ['ok' => false, 'message' => 'Sin permiso para ver planes de entrenamiento.']);
            }
            $planes = $rolSesion === 'Entrenador'
                ? $modelo->listarPlanesEntrenamiento($idSesion)
                : $modelo->listarPlanesEntrenamiento();
            $responder(200, ['ok' => true, 'planes' => $planes]);
        }

        // 9. Listar planes nutricionales recetados
        if ($action === 'planesNutricion' && $method === 'GET') {
            if (!in_array($rolSesion, ['Nutricionista', 'Administrador'], true)) {
                $responder(403, ['ok' => false, 'message' => 'Sin permiso para ver planes nutricionales.']);
            }
            $planes = $modelo->listarPlanesNutricion();
            $responder(200, ['ok' => true, 'planes' => $planes]);
        }

        // 10. Usuarios disponibles para recetar (Entrenador / Nutricionista)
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

        // 11. Plan nutricional + Plan de entrenamiento del Cliente autenticado
        if ($action === 'miPlanNutricional' && $method === 'GET') {
            if ($rolSesion !== 'Cliente') {
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para clientes.']);
            }
            $puedeVerPlanesPersonalizados = $modelo->clienteTieneAccesoPlanesPersonalizados($idSesion);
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
                'plan' => $plan,
                'planEntrenamiento' => $planEntrenamiento,
                'notificaciones' => $notifs['notificaciones'],
                'noLeidas' => $notifs['noLeidas'],
            ]);
        }

        // 12. Entrenadores disponibles
        if ($action === 'entrenadores' && $method === 'GET') {
            $responder(200, [
                'ok' => true,
                'entrenadores' => $modelo->listarEntrenadores(),
            ]);
        }

        // 13. Resumen Admin
        if ($action === 'resumenAdmin' && $method === 'GET') {
            if ($rolSesion !== 'Administrador') {
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']);
            }
            $responder(200, [
                'ok' => true,
                'resumen' => $modelo->obtenerResumenAdmin(),
            ]);
        }

        // 14. Lista de usuarios con datos básicos (Admin)
        if ($action === 'usuariosAdmin' && $method === 'GET') {
            if ($rolSesion !== 'Administrador') {
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']);
            }
            $responder(200, [
                'ok' => true,
                'usuarios' => $modelo->listarUsuariosAdmin(),
            ]);
        }

        // 15. Control de profesionales y sus planes/trabajos recetados (Admin)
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
