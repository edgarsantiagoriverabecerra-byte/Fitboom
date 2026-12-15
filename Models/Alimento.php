<?php 

require_once __DIR__ . '/../Config/Conexion.php'; 

class Alimento 
{ 
    private PDO $conexion; 

    public const CATEGORIAS_VALIDAS = ['Desayuno', 'Almuerzo', 'Cena', 'Snack']; 
    public const CATEGORIAS_ALIMENTO_VALIDAS = [
        'Proteína',
        'Carbohidrato',
        'Grasa saludable',
        'Frutas y Verduras',
        'Lácteo / Bebida',
        'Comida balanceada',
        'Snack / Suplemento',
    ]; // Categorías nutricionales permitidas para el formulario del cliente

    public function __construct() 
    { 
        $this->conexion = (new conexion())->conectar(); 
        $this->asegurarTabla(); 
    } 

    public function asegurarTabla(): void 
    { 
        
        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS registros_nutricionales (
                idRegistro INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idUsuario INT NOT NULL,
                alimento VARCHAR(120) NOT NULL,
                porcion VARCHAR(40) NOT NULL DEFAULT '1 porción',
                categoriaAlimento VARCHAR(60) NOT NULL DEFAULT 'Comida balanceada',
                calorias DECIMAL(8,2) NOT NULL DEFAULT 0,
                proteinas DECIMAL(8,2) NOT NULL DEFAULT 0,
                carbohidratos DECIMAL(8,2) NOT NULL DEFAULT 0,
                grasas DECIMAL(8,2) NOT NULL DEFAULT 0,
                categoria ENUM('Desayuno', 'Almuerzo', 'Cena', 'Snack') NOT NULL DEFAULT 'Desayuno',
                fechaRegistro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_reg_nut_usuario (idUsuario)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        "); 

        // Migración segura si la tabla ya existía sin la columna categoriaAlimento
        $colCatAlim = $this->conexion->query("SHOW COLUMNS FROM registros_nutricionales LIKE 'categoriaAlimento'")->fetch(PDO::FETCH_ASSOC);
        if (!$colCatAlim) {
            $this->conexion->exec("ALTER TABLE registros_nutricionales ADD COLUMN categoriaAlimento VARCHAR(60) NOT NULL DEFAULT 'Comida balanceada' AFTER porcion");
        }

        // Asegura la tabla notificaciones para avisar al cliente cuando el Administrador modera sus alimentos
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

        $total = (int)$this->conexion->query('SELECT COUNT(*) FROM registros_nutricionales')->fetchColumn(); 
        if ($total > 0) { 
            return; 
        } 

        
        $usuarios = $this->conexion->query("
            SELECT idUsuario
            FROM usuarios
            ORDER BY CASE WHEN LOWER(COALESCE(Rol, '')) LIKE '%cliente%' THEN 0 ELSE 1 END, idUsuario ASC
            LIMIT 3
        ")->fetchAll(PDO::FETCH_COLUMN); 

        if (empty($usuarios)) { 
            return; 
        } 

        $u1 = (int)$usuarios[0]; 
        $u2 = (int)($usuarios[1] ?? $usuarios[0]); 
        $u3 = (int)($usuarios[2] ?? $usuarios[0]); 

        $semillas = [ 
            [$u1, 'Avena con plátano y chía', '180 g', 312, 12.5, 58, 4.2, 'Desayuno'], 
            [$u1, 'Pechuga de pollo a la plancha', '220 g', 284, 46, 0, 6.2, 'Almuerzo'], 
            [$u2, 'Salmón a la plancha con vegetales', '200 g', 340, 34, 8, 18.5, 'Cena'], 
            [$u3, 'Yogur griego con frutos rojos', '150 g', 165, 14, 18, 3.5, 'Snack'], 
        ]; 

        $stmt = $this->conexion->prepare("
            INSERT INTO registros_nutricionales
                (idUsuario, alimento, porcion, calorias, proteinas, carbohidratos, grasas, categoria)
            VALUES
                (:idUsuario, :alimento, :porcion, :calorias, :proteinas, :carbohidratos, :grasas, :categoria)
        "); 

        foreach ($semillas as [$idUsuario, $alimento, $porcion, $cal, $prot, $carbs, $grasas, $cat]) { 
            $stmt->execute([ 
                ':idUsuario' => $idUsuario, 
                ':alimento' => $alimento, 
                ':porcion' => $porcion, 
                ':calorias' => $cal, 
                ':proteinas' => $prot, 
                ':carbohidratos' => $carbs, 
                ':grasas' => $grasas, 
                ':categoria' => $cat, 
            ]); 
        } 
    } 

    private function formatearFila(array $fila): array 
    { 
        $nombreCompleto = trim((string)($fila['usuarioNombre'] ?? '')); 
        if ($nombreCompleto === '') { 
            $nombreCompleto = 'Usuario #' . (int)($fila['idUsuario'] ?? 0); 
        } 
        $partes = preg_split('/\s+/', $nombreCompleto) ?: []; 
        $iniciales = strtoupper( 
            mb_substr($partes[0] ?? 'U', 0, 1) . mb_substr($partes[1] ?? '', 0, 1) 
        ); 

        return [ 
            'idRegistro' => (int)$fila['idRegistro'], 
            'idUsuario' => (int)$fila['idUsuario'], 
            'usuarioNombre' => $nombreCompleto, 
            'usuarioCorreo' => (string)($fila['usuarioCorreo'] ?? ''), 
            'usuarioRol' => (string)($fila['usuarioRol'] ?? 'Cliente'), 
            'usuarioIniciales' => $iniciales !== '' ? $iniciales : 'US', 
            'alimento' => (string)$fila['alimento'], 
            'porcion' => (string)($fila['porcion'] ?? '1 porción'), 
            'categoriaAlimento' => (string)($fila['categoriaAlimento'] ?? 'Comida balanceada'), 
            'calorias' => round((float)$fila['calorias'], 2), 
            'proteinas' => round((float)$fila['proteinas'], 2), 
            'carbohidratos' => round((float)$fila['carbohidratos'], 2), 
            'grasas' => round((float)$fila['grasas'], 2), 
            'categoria' => (string)$fila['categoria'], 
            'fechaRegistro' => (string)($fila['fechaRegistro'] ?? ''), 
            'fechaActualizacion' => (string)($fila['fechaActualizacion'] ?? ''), 
        ]; 
    } 

    public function listar(): array 
    { 
        $sql = "
            SELECT
                r.idRegistro,
                r.idUsuario,
                r.alimento,
                r.porcion,
                r.categoriaAlimento,
                r.calorias,
                r.proteinas,
                r.carbohidratos,
                r.grasas,
                r.categoria,
                r.fechaRegistro,
                r.fechaActualizacion,
                TRIM(CONCAT(COALESCE(u.Nombre, ''), ' ', COALESCE(u.Apellido, ''))) AS usuarioNombre,
                COALESCE(u.Correo, '') AS usuarioCorreo,
                COALESCE(u.Rol, 'Cliente') AS usuarioRol
            FROM registros_nutricionales r
            LEFT JOIN usuarios u ON u.idUsuario = r.idUsuario
            ORDER BY r.idRegistro DESC
        "; 
        $filas = $this->conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC); 
        return array_map(fn($f) => $this->formatearFila($f), $filas); 
    } 

    public function obtenerPorId(int $idRegistro): ?array 
    { 
        $stmt = $this->conexion->prepare("
            SELECT
                r.idRegistro,
                r.idUsuario,
                r.alimento,
                r.porcion,
                r.categoriaAlimento,
                r.calorias,
                r.proteinas,
                r.carbohidratos,
                r.grasas,
                r.categoria,
                r.fechaRegistro,
                r.fechaActualizacion,
                TRIM(CONCAT(COALESCE(u.Nombre, ''), ' ', COALESCE(u.Apellido, ''))) AS usuarioNombre,
                COALESCE(u.Correo, '') AS usuarioCorreo,
                COALESCE(u.Rol, 'Cliente') AS usuarioRol
            FROM registros_nutricionales r
            LEFT JOIN usuarios u ON u.idUsuario = r.idUsuario
            WHERE r.idRegistro = :id
            LIMIT 1
        "); 
        $stmt->execute([':id' => $idRegistro]); 
        $fila = $stmt->fetch(PDO::FETCH_ASSOC); 
        return $fila ? $this->formatearFila($fila) : null; 
    } 

    public function listarUsuariosDisponibles(): array 
    { 
        $sql = "
            SELECT
                idUsuario,
                TRIM(CONCAT(COALESCE(Nombre, ''), ' ', COALESCE(Apellido, ''))) AS nombreCompleto,
                COALESCE(Correo, '') AS correo,
                COALESCE(Rol, 'Cliente') AS rol
            FROM usuarios
            ORDER BY CASE WHEN LOWER(COALESCE(Rol, '')) LIKE '%cliente%' THEN 0 ELSE 1 END, Nombre ASC, Apellido ASC
        "; 
        $filas = $this->conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC); 
        foreach ($filas as &$f) { 
            $f['idUsuario'] = (int)$f['idUsuario']; 
        } 
        unset($f); 
        return $filas; 
    } 

    private function validarDatos(array $datos): array 
    { 
        $idUsuario = (int)($datos['idUsuario'] ?? 0); 
        $alimento = trim((string)($datos['alimento'] ?? '')); 
        $porcion = trim((string)($datos['porcion'] ?? '1 porción')); 
        if ($porcion === '') { 
            $porcion = '1 porción'; 
        } 

        $calorias = isset($datos['calorias']) && is_numeric($datos['calorias']) ? (float)$datos['calorias'] : -1; 
        $proteinas = isset($datos['proteinas']) && is_numeric($datos['proteinas']) ? (float)$datos['proteinas'] : -1; 
        $carbohidratos = isset($datos['carbohidratos']) && is_numeric($datos['carbohidratos']) ? (float)$datos['carbohidratos'] : -1; 
        $grasas = isset($datos['grasas']) && is_numeric($datos['grasas']) ? (float)$datos['grasas'] : -1; 
        $categoria = trim((string)($datos['categoria'] ?? '')); 

        if ($idUsuario <= 0) { 
            return ['ok' => false, 'code' => 422, 'message' => 'Debes seleccionar el usuario asociado al registro nutricional.']; 
        } 
        $checkUser = $this->conexion->prepare('SELECT idUsuario FROM usuarios WHERE idUsuario = :id LIMIT 1'); 
        $checkUser->execute([':id' => $idUsuario]); 
        if (!$checkUser->fetch()) { 
            return ['ok' => false, 'code' => 404, 'message' => 'El usuario seleccionado no existe en el sistema.']; 
        } 
        if ($alimento === '' || mb_strlen($alimento) > 120) { 
            return ['ok' => false, 'code' => 422, 'message' => 'El nombre del alimento o plato es obligatorio (máximo 120 caracteres).']; 
        } 
        if (mb_strlen($porcion) > 40) { 
            return ['ok' => false, 'code' => 422, 'message' => 'La porción no debe superar los 40 caracteres.']; 
        } 
        if ($calorias < 0 || $proteinas < 0 || $carbohidratos < 0 || $grasas < 0) { 
            return ['ok' => false, 'code' => 422, 'message' => 'Calorías, proteínas, carbohidratos y grasas deben ser valores numéricos mayores o iguales a 0.']; 
        } 
        if (!in_array($categoria, self::CATEGORIAS_VALIDAS, true)) { 
            return ['ok' => false, 'code' => 422, 'message' => 'Selecciona una categoría válida (Desayuno, Almuerzo, Cena o Snack).']; 
        } 

        $categoriaAlimento = trim((string)($datos['categoriaAlimento'] ?? 'Comida balanceada'));
        if ($categoriaAlimento === '' || mb_strlen($categoriaAlimento) > 60) {
            $categoriaAlimento = 'Comida balanceada';
        }

        return [ 
            'ok' => true, 
            'idUsuario' => $idUsuario, 
            'alimento' => $alimento, 
            'porcion' => $porcion, 
            'categoriaAlimento' => $categoriaAlimento, 
            'calorias' => round($calorias, 2), 
            'proteinas' => round($proteinas, 2), 
            'carbohidratos' => round($carbohidratos, 2), 
            'grasas' => round($grasas, 2), 
            'categoria' => $categoria, 
        ]; 
    } 

    private function estimarMacrosPorCategoria(string $categoriaAlimento, float $gramos, float $caloriasInput): array // Calcula calorías y macros estimados según la categoría del alimento
    {
        $perfiles = [
            'Proteína' => ['kcal100' => 165, 'p' => 0.60, 'c' => 0.10, 'g' => 0.30],
            'Carbohidrato' => ['kcal100' => 140, 'p' => 0.12, 'c' => 0.78, 'g' => 0.10],
            'Grasa saludable' => ['kcal100' => 240, 'p' => 0.10, 'c' => 0.15, 'g' => 0.75],
            'Frutas y Verduras' => ['kcal100' => 55, 'p' => 0.10, 'c' => 0.82, 'g' => 0.08],
            'Lácteo / Bebida' => ['kcal100' => 85, 'p' => 0.35, 'c' => 0.40, 'g' => 0.25],
            'Snack / Suplemento' => ['kcal100' => 210, 'p' => 0.35, 'c' => 0.40, 'g' => 0.25],
            'Comida balanceada' => ['kcal100' => 160, 'p' => 0.28, 'c' => 0.44, 'g' => 0.28],
        ];
        $perfil = $perfiles[$categoriaAlimento] ?? $perfiles['Comida balanceada'];
        $calorias = $caloriasInput > 0 ? $caloriasInput : round(($gramos / 100) * $perfil['kcal100']);
        $calorias = max(1, round($calorias, 2));

        return [
            'calorias' => $calorias,
            'proteinas' => round(($calorias * $perfil['p']) / 4, 1),
            'carbohidratos' => round(($calorias * $perfil['c']) / 4, 1),
            'grasas' => round(($calorias * $perfil['g']) / 9, 1),
        ];
    }

    public function listarPorUsuarioHoy(int $idUsuario): array // Lista las comidas registradas hoy por el cliente autenticado y calcula los totales diarios
    {
        $stmt = $this->conexion->prepare("
            SELECT
                r.idRegistro,
                r.idUsuario,
                r.alimento,
                r.porcion,
                r.categoriaAlimento,
                r.calorias,
                r.proteinas,
                r.carbohidratos,
                r.grasas,
                r.categoria,
                r.fechaRegistro,
                r.fechaActualizacion,
                TRIM(CONCAT(COALESCE(u.Nombre, ''), ' ', COALESCE(u.Apellido, ''))) AS usuarioNombre,
                COALESCE(u.Correo, '') AS usuarioCorreo,
                COALESCE(u.Rol, 'Cliente') AS usuarioRol
            FROM registros_nutricionales r
            LEFT JOIN usuarios u ON u.idUsuario = r.idUsuario
            WHERE r.idUsuario = :idUsuario
              AND DATE(r.fechaRegistro) = CURDATE()
            ORDER BY r.idRegistro DESC
        ");
        $stmt->execute([':idUsuario' => $idUsuario]);
        $filas = array_map(fn($f) => $this->formatearFila($f), $stmt->fetchAll(PDO::FETCH_ASSOC));

        $totales = ['calorias' => 0.0, 'proteinas' => 0.0, 'carbohidratos' => 0.0, 'grasas' => 0.0];
        foreach ($filas as $f) {
            $totales['calorias'] += (float)$f['calorias'];
            $totales['proteinas'] += (float)$f['proteinas'];
            $totales['carbohidratos'] += (float)$f['carbohidratos'];
            $totales['grasas'] += (float)$f['grasas'];
        }
        foreach ($totales as $k => $v) {
            $totales[$k] = round($v, 1);
        }

        return ['registros' => $filas, 'totales' => $totales];
    }

    public function crearCliente(int $idUsuario, array $datos): array // Registra una comida del cliente en MySQL calculando macros según la categoría si no se envían
    {
        $alimento = trim((string)($datos['alimento'] ?? ''));
        $gramos = isset($datos['cantidadGramos']) && is_numeric($datos['cantidadGramos']) ? (float)$datos['cantidadGramos'] : 0;
        $categoriaAlimento = trim((string)($datos['categoriaAlimento'] ?? 'Comida balanceada'));
        $tipoComida = trim((string)($datos['tipoComida'] ?? $datos['categoria'] ?? 'Desayuno'));
        $caloriasInput = isset($datos['calorias']) && is_numeric($datos['calorias']) ? (float)$datos['calorias'] : 0;

        if ($alimento === '' || mb_strlen($alimento) > 120) {
            return ['ok' => false, 'code' => 422, 'message' => 'Ingresa el nombre del alimento (máximo 120 caracteres).'];
        }
        if ($gramos <= 0 || $gramos > 5000) {
            return ['ok' => false, 'code' => 422, 'message' => 'Ingresa una cantidad en gramos válida (entre 1 g y 5,000 g).'];
        }
        if (!in_array($categoriaAlimento, self::CATEGORIAS_ALIMENTO_VALIDAS, true)) {
            $categoriaAlimento = 'Comida balanceada';
        }
        if (!in_array($tipoComida, self::CATEGORIAS_VALIDAS, true)) {
            return ['ok' => false, 'code' => 422, 'message' => 'Selecciona un tipo de comida válido (Desayuno, Almuerzo, Cena o Snack).'];
        }

        $estimado = $this->estimarMacrosPorCategoria($categoriaAlimento, $gramos, $caloriasInput);
        $proteinas = isset($datos['proteinas']) && is_numeric($datos['proteinas']) && (float)$datos['proteinas'] >= 0
            ? round((float)$datos['proteinas'], 1)
            : $estimado['proteinas'];
        $carbohidratos = isset($datos['carbohidratos']) && is_numeric($datos['carbohidratos']) && (float)$datos['carbohidratos'] >= 0
            ? round((float)$datos['carbohidratos'], 1)
            : $estimado['carbohidratos'];
        $grasas = isset($datos['grasas']) && is_numeric($datos['grasas']) && (float)$datos['grasas'] >= 0
            ? round((float)$datos['grasas'], 1)
            : $estimado['grasas'];

        $res = $this->crear([
            'idUsuario' => $idUsuario,
            'alimento' => $alimento,
            'porcion' => rtrim(rtrim(number_format($gramos, 1, '.', ''), '0'), '.') . ' g',
            'categoriaAlimento' => $categoriaAlimento,
            'calorias' => $estimado['calorias'],
            'proteinas' => $proteinas,
            'carbohidratos' => $carbohidratos,
            'grasas' => $grasas,
            'categoria' => $tipoComida,
        ]);

        if (!$res['ok']) {
            return $res;
        }

        $resumenHoy = $this->listarPorUsuarioHoy($idUsuario);
        return [
            'ok' => true,
            'code' => 201,
            'message' => 'Alimento registrado y guardado correctamente.',
            'data' => $res['data'],
            'registrosHoy' => $resumenHoy['registros'],
            'totalesHoy' => $resumenHoy['totales'],
        ];
    }

    public function eliminarCliente(int $idUsuario, int $idRegistro): array // Elimina un registro nutricional perteneciente únicamente al cliente autenticado
    {
        if ($idRegistro <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Identificador de registro no válido.'];
        }
        $stmt = $this->conexion->prepare('DELETE FROM registros_nutricionales WHERE idRegistro = :idRegistro AND idUsuario = :idUsuario');
        $stmt->execute([':idRegistro' => $idRegistro, ':idUsuario' => $idUsuario]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'code' => 404, 'message' => 'No se encontró el alimento en tus registros.'];
        }

        $resumenHoy = $this->listarPorUsuarioHoy($idUsuario);
        return [
            'ok' => true,
            'code' => 200,
            'message' => 'Alimento eliminado de tu registro diario.',
            'registrosHoy' => $resumenHoy['registros'],
            'totalesHoy' => $resumenHoy['totales'],
        ];
    }

    public function crear(array $datos): array 
    { 
        $val = $this->validarDatos($datos); 
        if (!$val['ok']) { 
            return $val; 
        } 

        $stmt = $this->conexion->prepare("
            INSERT INTO registros_nutricionales
                (idUsuario, alimento, porcion, categoriaAlimento, calorias, proteinas, carbohidratos, grasas, categoria)
            VALUES
                (:idUsuario, :alimento, :porcion, :categoriaAlimento, :calorias, :proteinas, :carbohidratos, :grasas, :categoria)
        "); 
        $stmt->execute([ 
            ':idUsuario' => $val['idUsuario'], 
            ':alimento' => $val['alimento'], 
            ':porcion' => $val['porcion'], 
            ':categoriaAlimento' => $val['categoriaAlimento'], 
            ':calorias' => $val['calorias'], 
            ':proteinas' => $val['proteinas'], 
            ':carbohidratos' => $val['carbohidratos'], 
            ':grasas' => $val['grasas'], 
            ':categoria' => $val['categoria'], 
        ]); 

        $nuevoId = (int)$this->conexion->lastInsertId(); 
        return [ 
            'ok' => true, 
            'code' => 201, 
            'message' => 'Registro nutricional añadido correctamente.', 
            'data' => $this->obtenerPorId($nuevoId), 
        ]; 
    } 

    private function notificarModeracionCliente(int $idUsuario, string $correo, string $titulo, string $mensaje): bool // Inserta un aviso en el panel de notificaciones del cliente
    {
        if ($idUsuario <= 0) {
            return false;
        }
        try {
            $stmt = $this->conexion->prepare("
                INSERT INTO notificaciones
                    (idSolicitud, rolDestino, idUsuarioDestino, correoDestino, titulo, mensaje, leida)
                VALUES
                    (NULL, 'Cliente', :idUsuario, :correo, :titulo, :mensaje, 0)
            ");
            $stmt->execute([
                ':idUsuario' => $idUsuario,
                ':correo' => $correo !== '' ? $correo : null,
                ':titulo' => mb_substr($titulo, 0, 160),
                ':mensaje' => $mensaje,
            ]);
            return true;
        } catch (Throwable $ignored) {
            return false;
        }
    }

    public function editar(int $idRegistro, array $datos): array 
    { 
        $anterior = $idRegistro > 0 ? $this->obtenerPorId($idRegistro) : null; 
        if (!$anterior) { 
            return ['ok' => false, 'code' => 404, 'message' => 'El registro nutricional indicado no existe.']; 
        } 
        $val = $this->validarDatos($datos); 
        if (!$val['ok']) { 
            return $val; 
        } 

        $stmt = $this->conexion->prepare("
            UPDATE registros_nutricionales
            SET idUsuario = :idUsuario,
                alimento = :alimento,
                porcion = :porcion,
                categoriaAlimento = :categoriaAlimento,
                calorias = :calorias,
                proteinas = :proteinas,
                carbohidratos = :carbohidratos,
                grasas = :grasas,
                categoria = :categoria,
                fechaActualizacion = CURRENT_TIMESTAMP
            WHERE idRegistro = :idRegistro
        "); 
        $stmt->execute([ 
            ':idUsuario' => $val['idUsuario'], 
            ':alimento' => $val['alimento'], 
            ':porcion' => $val['porcion'], 
            ':categoriaAlimento' => $val['categoriaAlimento'], 
            ':calorias' => $val['calorias'], 
            ':proteinas' => $val['proteinas'], 
            ':carbohidratos' => $val['carbohidratos'], 
            ':grasas' => $val['grasas'], 
            ':categoria' => $val['categoria'], 
            ':idRegistro' => $idRegistro, 
        ]); 

        $actualizado = $this->obtenerPorId($idRegistro);
        $notifEnviada = false;
        if ($actualizado) {
            $notifEnviada = $this->notificarModeracionCliente(
                (int)$actualizado['idUsuario'],
                (string)($actualizado['usuarioCorreo'] ?? ''),
                'Registro nutricional actualizado por moderación',
                "El Administrador actualizó tu registro \"{$actualizado['alimento']}\" ({$actualizado['porcion']} · {$actualizado['categoria']}): {$actualizado['calorias']} kcal, {$actualizado['proteinas']} g proteínas, {$actualizado['carbohidratos']} g carbs y {$actualizado['grasas']} g grasas."
            );
        }

        return [ 
            'ok' => true, 
            'code' => 200, 
            'message' => $notifEnviada
                ? 'Registro nutricional actualizado correctamente. Se envió un aviso al panel de notificaciones del cliente.'
                : 'Registro nutricional actualizado correctamente.', 
            'notificacionEnviada' => $notifEnviada, 
            'data' => $actualizado, 
        ]; 
    } 

    public function eliminar(int $idRegistro): array 
    { 
        $existente = $this->obtenerPorId($idRegistro); 
        if ($idRegistro <= 0 || !$existente) { 
            return ['ok' => false, 'code' => 404, 'message' => 'El registro nutricional no existe o ya fue eliminado.']; 
        } 

        $stmt = $this->conexion->prepare('DELETE FROM registros_nutricionales WHERE idRegistro = :id'); 
        $stmt->execute([':id' => $idRegistro]); 

        $notifEnviada = $this->notificarModeracionCliente(
            (int)$existente['idUsuario'],
            (string)($existente['usuarioCorreo'] ?? ''),
            'Registro nutricional eliminado por moderación',
            "El Administrador eliminó tu registro \"{$existente['alimento']}\" ({$existente['porcion']} · {$existente['categoria']}, {$existente['calorias']} kcal) para mantener la precisión de los datos nutricionales."
        );

        return [ 
            'ok' => true, 
            'code' => 200, 
            'message' => $notifEnviada
                ? 'Registro nutricional eliminado correctamente. Se envió un aviso al panel de notificaciones del cliente.'
                : 'Registro nutricional eliminado correctamente.', 
            'notificacionEnviada' => $notifEnviada, 
            'idRegistro' => $idRegistro, 
        ]; 
    } 
} 


if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) { 
    if (session_status() === PHP_SESSION_NONE) { 
        session_start(); 
    } 

    header('Content-Type: application/json; charset=utf-8'); 

    function responderAlimento(array $payload, int $status = 200): void 
    { 
        http_response_code($status); 
        echo json_encode($payload, JSON_UNESCAPED_UNICODE); 
        exit; 
    } 

    function exigirUsuarioAutenticadoAlimento(): int // Exige sesión activa para operaciones nutricionales propias del cliente
    {
        $idUsuario = (int)($_SESSION['usuario_id'] ?? 0);
        if ($idUsuario <= 0) {
            responderAlimento(['ok' => false, 'message' => 'Debes iniciar sesión para registrar o consultar tus comidas.'], 401);
        }
        return $idUsuario;
    }

    function exigirAdminAlimento(): void 
    { 
        $rol = strtolower((string)($_SESSION['usuario_rol'] ?? '')); 
        if (empty($_SESSION['usuario_id']) || !str_contains($rol, 'admin')) { 
            responderAlimento(['ok' => false, 'message' => 'Acceso restringido al rol Administrador.'], 403); 
        } 
    } 

    $action = $_GET['action'] ?? 'listar'; 
    $input = json_decode(file_get_contents('php://input') ?: '[]', true); 
    if (!is_array($input)) { 
        $input = []; 
    } 

    try { 
        $modelo = new Alimento(); 

        switch ($action) { 
            case 'misRegistrosHoy': { // Devuelve las comidas del día actual y totales de macros del usuario autenticado
                $idUsuario = exigirUsuarioAutenticadoAlimento();
                $resumen = $modelo->listarPorUsuarioHoy($idUsuario);
                responderAlimento([
                    'ok' => true,
                    'registrosHoy' => $resumen['registros'],
                    'totalesHoy' => $resumen['totales'],
                ]);
                break;
            }

            case 'crearCliente': { // Registra una nueva comida para el cliente en sesión
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405);
                }
                $idUsuario = exigirUsuarioAutenticadoAlimento();
                $res = $modelo->crearCliente($idUsuario, $input);
                responderAlimento($res, (int)($res['code'] ?? 200));
                break;
            }

            case 'eliminarCliente': { // Elimina una comida registrada por el cliente en sesión
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405);
                }
                $idUsuario = exigirUsuarioAutenticadoAlimento();
                $idRegistro = (int)($input['idRegistro'] ?? 0);
                $res = $modelo->eliminarCliente($idUsuario, $idRegistro);
                responderAlimento($res, (int)($res['code'] ?? 200));
                break;
            }

            case 'listar': 
                exigirAdminAlimento(); 
                responderAlimento([ 
                    'ok' => true, 
                    'data' => $modelo->listar(), 
                    'usuarios' => $modelo->listarUsuariosDisponibles(), 
                ]); 
                break; 

            case 'crear': 
                exigirAdminAlimento(); 
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { 
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); 
                } 
                $res = $modelo->crear($input); 
                responderAlimento($res, (int)($res['code'] ?? 200)); 
                break; 

            case 'editar': 
                exigirAdminAlimento(); 
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { 
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); 
                } 
                $idRegistro = (int)($input['idRegistro'] ?? 0); 
                $res = $modelo->editar($idRegistro, $input); 
                responderAlimento($res, (int)($res['code'] ?? 200)); 
                break; 

            case 'eliminar': 
                exigirAdminAlimento(); 
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { 
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); 
                } 
                $idRegistro = (int)($input['idRegistro'] ?? 0); 
                $res = $modelo->eliminar($idRegistro); 
                responderAlimento($res, (int)($res['code'] ?? 200)); 
                break; 

            default: 
                responderAlimento(['ok' => false, 'message' => 'Acción no válida en Alimento.php.'], 400); 
        } 
    } catch (Throwable $e) { 
        responderAlimento(['ok' => false, 'message' => 'Error interno en registros nutricionales: ' . $e->getMessage()], 500); 
    } 
} 
