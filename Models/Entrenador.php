<?php 
header('Content-Type: application/json; charset=utf-8'); 
session_start(); 

require_once __DIR__ . '/../Config/Conexion.php'; 

try { 
    $db = (new conexion())->conectar(); 
} catch (Throwable $e) { 
    echo json_encode([ 
        'ok' => false, 
        'message' => 'Error al conectar con la base de datos: ' . $e->getMessage() 
    ]); 
    exit; 
} 

$action = $_GET['action'] ?? $_POST['action'] ?? ''; 

function obtenerIdEntrenador(PDO $db): ?int { 
    if (!empty($_SESSION['idUsuario'])) { 
        $stmt = $db->prepare("SELECT idUsuario FROM usuarios WHERE idUsuario = :idUsuario AND Rol = 'Entrenador' LIMIT 1");
        $stmt->execute([':idUsuario' => (int) $_SESSION['idUsuario']]); 
        $row = $stmt->fetch(); 
        if ($row) { 
            $_SESSION['idEntrenador'] = (int) $row['idUsuario'];
            return (int) $row['idUsuario'];
        } 
    } 

    $stmtFallback = $db->query("SELECT idUsuario FROM usuarios WHERE Rol = 'Entrenador' ORDER BY idUsuario ASC LIMIT 1");
    $rowFallback = $stmtFallback ? $stmtFallback->fetch() : false; 
    if ($rowFallback) { 
        return (int) $rowFallback['idUsuario'];
    } 

    return null; 
} 

try { 
    switch ($action) { 
        case 'listarClientes': 
            
            $sql = "
                SELECT
                    u.idUsuario,
                    u.documento AS Documento,
                    u.telefono AS Telefono,
                    COALESCE(NULLIF(TRIM(u.Nombre), ''), CONCAT('Cliente #', u.idUsuario)) AS nombreCliente,
                    r.idRutina,
                    COALESCE(r.Nombre, 'Sin asignar') AS rutinaActual,
                    COALESCE(NULLIF(TRIM(r.Objetivo), ''), 'General') AS objetivo,
                    r.FechaInicio,
                    r.FechaFin
                FROM usuarios u
                LEFT JOIN rutinas r ON r.idRutina = (
                    SELECT r2.idRutina
                    FROM rutinas r2
                    WHERE r2.idUsuarioCliente = u.idUsuario
                    ORDER BY r2.idRutina DESC
                    LIMIT 1
                )
                WHERE u.Rol = 'Cliente'
                ORDER BY u.idUsuario DESC
            "; 

            $stmt = $db->query($sql); 
            $filas = $stmt->fetchAll(); 

            $clientes = []; 
            foreach ($filas as $fila) { 
                $tieneRutina = ($fila['rutinaActual'] !== 'Sin asignar'); 
                $clientes[] = [ 
                    'id' => (int) $fila['idUsuario'], 
                    'nombre' => $fila['nombreCliente'], 
                    'objetivo' => $fila['objetivo'], 
                    'rutina' => $fila['rutinaActual'], 
                    'progreso' => $tieneRutina ? 80 : 0, 
                    'sesionHoy' => $tieneRutina, 
                    'fechaInicio' => $fila['FechaInicio'], 
                    'fechaFin' => $fila['FechaFin'] 
                ]; 
            } 

            echo json_encode([ 
                'ok' => true, 
                'clientes' => $clientes 
            ]); 
            break; 

        case 'asignarRutina': 
            $input = json_decode(file_get_contents('php://input'), true); 
            $datos = is_array($input) ? $input : $_POST; 

            $idCliente = isset($datos['clienteId']) ? (int) $datos['clienteId'] : 0; 
            $titulo = trim((string) ($datos['titulo'] ?? '')); 
            $dias = isset($datos['dias']) ? (int) $datos['dias'] : 4; 
            $enfoque = trim((string) ($datos['enfoque'] ?? 'General')); 
            $notas = trim((string) ($datos['notas'] ?? '')); 

            if ($idCliente <= 0 || $titulo === '') { 
                echo json_encode([ 
                    'ok' => false, 
                    'message' => 'Debes seleccionar un cliente e ingresar el nombre de la rutina.' 
                ]); 
                exit; 
            } 

            $idEntrenador = obtenerIdEntrenador($db); 
            if (!$idEntrenador) { 
                echo json_encode([ 
                    'ok' => false, 
                    'message' => 'No se encontró un entrenador válido en la tabla entrenadores.' 
                ]); 
                exit; 
            } 

            $nombreRutina = $titulo . ($dias > 0 ? " ({$dias}d)" : ''); 
            $objetivoFinal = $enfoque !== '' ? $enfoque : 'General'; 
            if ($notas !== '') { 
                $objetivoFinal .= " - {$notas}"; 
            } 

            $fechaInicio = date('Y-m-d'); 
            $semanas = max(1, (int) ceil(($dias > 0 ? $dias : 4) / 2)) * 2; 
            $fechaFin = date('Y-m-d', strtotime("+{$semanas} weeks")); 

            
            $stmt = $db->prepare("
                INSERT INTO rutinas (idUsuarioCliente, idUsuarioProfesional, Nombre, Objetivo, FechaInicio, FechaFin)
                VALUES (:idUsuarioCliente, :idUsuarioProfesional, :nombre, :objetivo, :fechaInicio, :fechaFin)
            "); 

            $ok = $stmt->execute([ 
                ':idUsuarioCliente' => $idCliente, 
                ':idUsuarioProfesional' => $idEntrenador, 
                ':nombre' => $nombreRutina, 
                ':objetivo' => $objetivoFinal, 
                ':fechaInicio' => $fechaInicio, 
                ':fechaFin' => $fechaFin 
            ]); 

            if ($ok) { 
                echo json_encode([ 
                    'ok' => true, 
                    'idRutina' => (int) $db->lastInsertId(), 
                    'message' => 'Rutina guardada en la base de datos correctamente.' 
                ]); 
            } else { 
                echo json_encode([ 
                    'ok' => false, 
                    'message' => 'No se pudo guardar la rutina.' 
                ]); 
            } 
            break; 

        default: 
            echo json_encode([ 
                'ok' => false, 
                'message' => 'Acción no válida.' 
            ]); 
            break; 
    } 
} catch (Throwable $e) { 
    echo json_encode([ 
        'ok' => false, 
        'message' => 'Error en el servidor: ' . $e->getMessage() 
    ]); 
} 