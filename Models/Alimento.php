<?php 

require_once __DIR__ . '/../Config/Conexion.php'; 

class Alimento 
{ 
    private PDO $conexion; 

    public const CATEGORIAS_VALIDAS = ['Desayuno', 'Almuerzo', 'Cena', 'Snack']; 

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

        return [ 
            'ok' => true, 
            'idUsuario' => $idUsuario, 
            'alimento' => $alimento, 
            'porcion' => $porcion, 
            'calorias' => round($calorias, 2), 
            'proteinas' => round($proteinas, 2), 
            'carbohidratos' => round($carbohidratos, 2), 
            'grasas' => round($grasas, 2), 
            'categoria' => $categoria, 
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
                (idUsuario, alimento, porcion, calorias, proteinas, carbohidratos, grasas, categoria)
            VALUES
                (:idUsuario, :alimento, :porcion, :calorias, :proteinas, :carbohidratos, :grasas, :categoria)
        "); 
        $stmt->execute([ 
            ':idUsuario' => $val['idUsuario'], 
            ':alimento' => $val['alimento'], 
            ':porcion' => $val['porcion'], 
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

    public function editar(int $idRegistro, array $datos): array 
    { 
        if ($idRegistro <= 0 || !$this->obtenerPorId($idRegistro)) { 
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
                calorias = :calorias,
                proteinas = :proteinas,
                carbohidratos = :carbohidratos,
                grasas = :grasas,
                categoria = :categoria
            WHERE idRegistro = :idRegistro
        "); 
        $stmt->execute([ 
            ':idUsuario' => $val['idUsuario'], 
            ':alimento' => $val['alimento'], 
            ':porcion' => $val['porcion'], 
            ':calorias' => $val['calorias'], 
            ':proteinas' => $val['proteinas'], 
            ':carbohidratos' => $val['carbohidratos'], 
            ':grasas' => $val['grasas'], 
            ':categoria' => $val['categoria'], 
            ':idRegistro' => $idRegistro, 
        ]); 

        return [ 
            'ok' => true, 
            'code' => 200, 
            'message' => 'Registro nutricional actualizado correctamente.', 
            'data' => $this->obtenerPorId($idRegistro), 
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

        return [ 
            'ok' => true, 
            'code' => 200, 
            'message' => 'Registro nutricional eliminado correctamente.', 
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
        exigirAdminAlimento(); 
        $modelo = new Alimento(); 

        switch ($action) { 
            case 'listar': 
                responderAlimento([ 
                    'ok' => true, 
                    'data' => $modelo->listar(), 
                    'usuarios' => $modelo->listarUsuariosDisponibles(), 
                ]); 
                break; 

            case 'crear': 
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { 
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); 
                } 
                $res = $modelo->crear($input); 
                responderAlimento($res, (int)($res['code'] ?? 200)); 
                break; 

            case 'editar': 
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { 
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); 
                } 
                $idRegistro = (int)($input['idRegistro'] ?? 0); 
                $res = $modelo->editar($idRegistro, $input); 
                responderAlimento($res, (int)($res['code'] ?? 200)); 
                break; 

            case 'eliminar': 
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
