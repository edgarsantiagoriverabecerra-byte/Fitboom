<?php 

require_once __DIR__ . '/../Config/Conexion.php'; 

class Membresia 
{ 
    private PDO $conexion; 

    public function __construct() 
    { 
        $conexionDB = new conexion(); 
        $this->conexion = $conexionDB->conectar(); 
    } 

    public function asegurarPlanesBase(): void 
    { 
        $cantidad = (int)$this->conexion->query('SELECT COUNT(*) FROM membresias')->fetchColumn(); 
        if ($cantidad > 0) { 
            return; 
        } 

        $planesBase = [ 
            ['Básico', 'Acceso al gimnasio y seguimiento estándar', 1, 80000.00], 
            ['Pro', 'Entrenamiento personal y plan nutricional', 3, 230000.00], 
            ['Élite', 'Acceso VIP y sesiones personales', 12, 900000.00], 
        ]; 

        
        $stmt = $this->conexion->prepare("
            INSERT INTO membresias (Nombre, Descripcion, Duracion, Precio, Estado)
            VALUES (:nombre, :descripcion, :duracion, :precio, 'Activo')
        "); 
        foreach ($planesBase as [$nombre, $descripcion, $duracion, $precio]) { 
            $stmt->execute([ 
                ':nombre' => $nombre, 
                ':descripcion' => $descripcion, 
                ':duracion' => $duracion, 
                ':precio' => $precio, 
            ]); 
        } 
    } 

    public function obtenerMembresias(): array 
    { 
        $this->asegurarPlanesBase(); 
        
        $sql = "
            SELECT
                m.idMembresia,
                m.Nombre,
                m.Descripcion,
                m.Duracion,
                m.Precio,
                m.Estado,
                COUNT(DISTINCT CASE WHEN i.Estado = 'Activo' THEN i.idUsuario END) AS usuariosInscritos
            FROM membresias m
            LEFT JOIN inscripciones i ON i.idMembresia = m.idMembresia
            GROUP BY m.idMembresia, m.Nombre, m.Descripcion, m.Duracion, m.Precio, m.Estado
            ORDER BY m.idMembresia ASC
        "; 
        $consulta = $this->conexion->prepare($sql); 
        $consulta->execute(); 
        $filas = $consulta->fetchAll(); 
        foreach ($filas as &$fila) { 
            $fila['idMembresia'] = (int)$fila['idMembresia']; 
            $fila['Duracion'] = (int)$fila['Duracion']; 
            $fila['Precio'] = (float)$fila['Precio']; 
            $fila['usuariosInscritos'] = (int)($fila['usuariosInscritos'] ?? 0); 
        } 
        unset($fila); 
        return $filas; 
    } 

    public function obtenerPorId(int $id): ?array 
    { 
        
        $sql = "
            SELECT
                m.idMembresia,
                m.Nombre,
                m.Descripcion,
                m.Duracion,
                m.Precio,
                m.Estado,
                COUNT(DISTINCT CASE WHEN i.Estado = 'Activo' THEN i.idUsuario END) AS usuariosInscritos
            FROM membresias m
            LEFT JOIN inscripciones i ON i.idMembresia = m.idMembresia
            WHERE m.idMembresia = :id
            GROUP BY m.idMembresia, m.Nombre, m.Descripcion, m.Duracion, m.Precio, m.Estado
            LIMIT 1
        "; 
        $stmt = $this->conexion->prepare($sql); 
        $stmt->execute([':id' => $id]); 
        $fila = $stmt->fetch(); 
        if (!$fila) { 
            return null; 
        } 
        $fila['idMembresia'] = (int)$fila['idMembresia']; 
        $fila['Duracion'] = (int)$fila['Duracion']; 
        $fila['Precio'] = (float)$fila['Precio']; 
        $fila['usuariosInscritos'] = (int)($fila['usuariosInscritos'] ?? 0); 
        return $fila; 
    } 

    public function existeNombreDuplicado(string $nombre, ?int $excluirId = null): bool 
    { 
        $nombreNormalizado = mb_strtolower(trim($nombre), 'UTF-8'); 
        if ($excluirId !== null && $excluirId > 0) { 
            $stmt = $this->conexion->prepare(
                'SELECT COUNT(*) FROM membresias WHERE LOWER(TRIM(Nombre)) = :nombre AND idMembresia <> :excluirId'
            ); 
            $stmt->execute([':nombre' => $nombreNormalizado, ':excluirId' => $excluirId]); 
        } else { 
            $stmt = $this->conexion->prepare(
                'SELECT COUNT(*) FROM membresias WHERE LOWER(TRIM(Nombre)) = :nombre'
            ); 
            $stmt->execute([':nombre' => $nombreNormalizado]); 
        } 
        return (int)$stmt->fetchColumn() > 0; 
    } 

    public function crearMembresia(string $nombre, float $precio, string $descripcion, int $duracion = 1, string $estado = 'Activo'): array 
    { 
        $nombre = trim($nombre); 
        $descripcion = trim($descripcion); 
        $estadoValido = ($estado === 'No Activo') ? 'No Activo' : 'Activo'; 
        $duracionValida = $duracion > 0 ? $duracion : 1; 

        if ($nombre === '') { 
            throw new InvalidArgumentException('El nombre del plan es obligatorio.'); 
        } 
        if (mb_strlen($nombre, 'UTF-8') > 50) { 
            throw new InvalidArgumentException('El nombre del plan no puede superar los 50 caracteres.'); 
        } 
        if ($precio < 0) { 
            throw new InvalidArgumentException('El precio del plan debe ser un valor válido mayor o igual a 0.'); 
        } 
        if ($descripcion === '') { 
            throw new InvalidArgumentException('La descripción del plan es obligatoria.'); 
        } 
        if (mb_strlen($descripcion, 'UTF-8') > 250) { 
            throw new InvalidArgumentException('La descripción no puede superar los 250 caracteres.'); 
        } 
        if ($this->existeNombreDuplicado($nombre)) { 
            throw new DomainException("Ya existe un plan de membresía con el nombre \"{$nombre}\". Elige un nombre diferente."); 
        } 

        
        $stmt = $this->conexion->prepare("
            INSERT INTO membresias (Nombre, Descripcion, Duracion, Precio, Estado)
            VALUES (:nombre, :descripcion, :duracion, :precio, :estado)
        "); 
        $stmt->execute([ 
            ':nombre' => $nombre, 
            ':descripcion' => $descripcion, 
            ':duracion' => $duracionValida, 
            ':precio' => $precio, 
            ':estado' => $estadoValido, 
        ]); 

        $nuevoId = (int)$this->conexion->lastInsertId(); 
        return $this->obtenerPorId($nuevoId) ?? [ 
            'idMembresia' => $nuevoId, 
            'Nombre' => $nombre, 
            'Descripcion' => $descripcion, 
            'Duracion' => $duracionValida, 
            'Precio' => $precio, 
            'Estado' => $estadoValido, 
            'usuariosInscritos' => 0, 
        ]; 
    } 

    public function actualizarMembresia(int $id, string $nombre, float $precio, string $descripcion, ?int $duracion = null, ?string $estado = null): array 
    { 
        $actual = $this->obtenerPorId($id); 
        if (!$actual) { 
            throw new RuntimeException('El plan de membresía especificado no existe.'); 
        } 

        $nombre = trim($nombre); 
        $descripcion = trim($descripcion); 
        $duracionFinal = ($duracion !== null && $duracion > 0) ? $duracion : (int)$actual['Duracion']; 
        $estadoFinal = ($estado === 'Activo' || $estado === 'No Activo') ? $estado : (string)$actual['Estado']; 

        if ($nombre === '') { 
            throw new InvalidArgumentException('El nombre del plan es obligatorio.'); 
        } 
        if (mb_strlen($nombre, 'UTF-8') > 50) { 
            throw new InvalidArgumentException('El nombre del plan no puede superar los 50 caracteres.'); 
        } 
        if ($precio < 0) { 
            throw new InvalidArgumentException('El precio del plan debe ser un valor válido mayor o igual a 0.'); 
        } 
        if ($descripcion === '') { 
            throw new InvalidArgumentException('La descripción del plan es obligatoria.'); 
        } 
        if (mb_strlen($descripcion, 'UTF-8') > 250) { 
            throw new InvalidArgumentException('La descripción no puede superar los 250 caracteres.'); 
        } 
        if ($this->existeNombreDuplicado($nombre, $id)) { 
            throw new DomainException("Ya existe otro plan de membresía llamado \"{$nombre}\". Usa un nombre distinto."); 
        } 

        
        $stmt = $this->conexion->prepare("
            UPDATE membresias
            SET Nombre = :nombre,
                Descripcion = :descripcion,
                Duracion = :duracion,
                Precio = :precio,
                Estado = :estado
            WHERE idMembresia = :id
        "); 
        $stmt->execute([ 
            ':nombre' => $nombre, 
            ':descripcion' => $descripcion, 
            ':duracion' => $duracionFinal, 
            ':precio' => $precio, 
            ':estado' => $estadoFinal, 
            ':id' => $id, 
        ]); 

        return $this->obtenerPorId($id) ?? $actual; 
    } 

    public function cambiarEstado(int $id, string $estado): array 
    { 
        $actual = $this->obtenerPorId($id); 
        if (!$actual) { 
            throw new RuntimeException('El plan de membresía especificado no existe.'); 
        } 
        if ($estado !== 'Activo' && $estado !== 'No Activo') { 
            throw new InvalidArgumentException('El estado debe ser Activo o No Activo.'); 
        } 
        $stmt = $this->conexion->prepare('UPDATE membresias SET Estado = :estado WHERE idMembresia = :id'); 
        $stmt->execute([':estado' => $estado, ':id' => $id]); 
        return $this->obtenerPorId($id) ?? $actual; 
    } 
} 


if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Membresia.php' && isset($_GET['action'])) { 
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
        $modelo = new Membresia(); 
        $action = (string)($_GET['action'] ?? ''); 
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')); 
        $rolSesion = (string)($_SESSION['usuario_rol'] ?? ''); 

        $raw = file_get_contents('php://input'); 
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) 
            ? json_decode($raw, true) 
            : $_POST; 

        if ($action === 'listar' && $method === 'GET') { 
            $planes = $modelo->obtenerMembresias(); 
            $responder(200, [ 
                'ok' => true, 
                'data' => $planes, 
                'membresias' => $planes, 
            ]); 
        } 

        if ($action === 'details' && $method === 'GET') { 
            $id = (int)($_GET['id'] ?? 0); 
            if ($id <= 0) { 
                $responder(400, ['ok' => false, 'message' => 'ID de membresía inválido.']); 
            } 
            $plan = $modelo->obtenerPorId($id); 
            if (!$plan) { 
                $responder(404, ['ok' => false, 'message' => 'Membresía no encontrada.']); 
            } 
            $responder(200, ['ok' => true, 'data' => $plan]); 
        } 

        if ($action === 'create' && $method === 'POST') { 
            if (mb_strtolower(trim($rolSesion), 'UTF-8') !== 'administrador') { 
                $responder(403, ['ok' => false, 'message' => 'Solo el Administrador puede crear planes de membresía.']); 
            } 
            $nombre = (string)($body['nombre'] ?? $body['Nombre'] ?? ''); 
            $precioRaw = $body['precio'] ?? $body['Precio'] ?? null; 
            if ($precioRaw === null || $precioRaw === '' || !is_numeric($precioRaw)) { 
                $responder(400, ['ok' => false, 'message' => 'Ingresa un precio numérico válido para el plan.']); 
            } 
            $descripcion = (string)($body['descripcion'] ?? $body['Descripcion'] ?? ''); 
            $duracion = isset($body['duracion']) ? (int)$body['duracion'] : (isset($body['Duracion']) ? (int)$body['Duracion'] : 1); 
            $estado = (string)($body['estado'] ?? $body['Estado'] ?? 'Activo'); 

            $creado = $modelo->crearMembresia($nombre, (float)$precioRaw, $descripcion, $duracion, $estado); 
            $responder(201, [ 
                'ok' => true, 
                'data' => $creado, 
                'message' => "Plan \"{$creado['Nombre']}\" creado correctamente.", 
            ]); 
        } 

        if ($action === 'edit' && $method === 'POST') { 
            if (mb_strtolower(trim($rolSesion), 'UTF-8') !== 'administrador') { 
                $responder(403, ['ok' => false, 'message' => 'Solo el Administrador puede editar planes de membresía.']); 
            } 
            $id = (int)($_GET['id'] ?? $body['idMembresia'] ?? $body['id'] ?? 0); 
            if ($id <= 0) { 
                $responder(400, ['ok' => false, 'message' => 'ID de plan inválido para editar.']); 
            } 
            $nombre = (string)($body['nombre'] ?? $body['Nombre'] ?? ''); 
            $precioRaw = $body['precio'] ?? $body['Precio'] ?? null; 
            if ($precioRaw === null || $precioRaw === '' || !is_numeric($precioRaw)) { 
                $responder(400, ['ok' => false, 'message' => 'Ingresa un precio numérico válido para el plan.']); 
            } 
            $descripcion = (string)($body['descripcion'] ?? $body['Descripcion'] ?? ''); 
            $duracion = isset($body['duracion']) ? (int)$body['duracion'] : (isset($body['Duracion']) ? (int)$body['Duracion'] : null); 
            $estado = isset($body['estado']) ? (string)$body['estado'] : (isset($body['Estado']) ? (string)$body['Estado'] : null); 

            $actualizado = $modelo->actualizarMembresia($id, $nombre, (float)$precioRaw, $descripcion, $duracion, $estado); 
            $responder(200, [ 
                'ok' => true, 
                'data' => $actualizado, 
                'message' => "Plan \"{$actualizado['Nombre']}\" actualizado correctamente.", 
            ]); 
        } 

        if ($action === 'cambiarEstado' && $method === 'POST') { 
            if (mb_strtolower(trim($rolSesion), 'UTF-8') !== 'administrador') { 
                $responder(403, ['ok' => false, 'message' => 'Solo el Administrador puede cambiar el estado de un plan.']); 
            } 
            $id = (int)($_GET['id'] ?? $body['idMembresia'] ?? $body['id'] ?? 0); 
            $estado = (string)($body['estado'] ?? $body['Estado'] ?? ''); 
            if ($id <= 0) { 
                $responder(400, ['ok' => false, 'message' => 'ID de plan inválido.']); 
            } 
            $actualizado = $modelo->cambiarEstado($id, $estado); 
            $responder(200, [ 
                'ok' => true, 
                'data' => $actualizado, 
                'message' => "Estado del plan \"{$actualizado['Nombre']}\" actualizado a {$actualizado['Estado']}.", 
            ]); 
        } 

        $responder(400, ['ok' => false, 'message' => 'Acción de membresía no reconocida.']); 
    } catch (DomainException $e) { 
        $responder(409, ['ok' => false, 'duplicate' => true, 'message' => $e->getMessage()]); 
    } catch (InvalidArgumentException $e) { 
        $responder(400, ['ok' => false, 'message' => $e->getMessage()]); 
    } catch (RuntimeException $e) { 
        $responder(404, ['ok' => false, 'message' => $e->getMessage()]); 
    } catch (Throwable $e) { 
        $responder(500, ['ok' => false, 'message' => 'Error al gestionar membresías: ' . $e->getMessage()]); 
    } 
} 
