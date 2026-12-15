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

try { // Abre bloque principal de enrutamiento de acciones
    switch ($action) { // Selecciona la acción solicitada por el cliente
        case 'listarPublicos': // Devuelve el listado público de entrenadores y especialistas activos para el carrusel del Home
            $colsUsuarios = $db->query("SHOW COLUMNS FROM usuarios")->fetchAll(PDO::FETCH_COLUMN); // Obtiene las columnas disponibles en la tabla usuarios
            $tieneApellido = in_array('Apellido', $colsUsuarios, true); // Verifica si existe columna Apellido
            $tieneFoto = in_array('fotoRuta', $colsUsuarios, true); // Verifica si existe columna fotoRuta
            $tieneEspecialidad = in_array('Especialidad', $colsUsuarios, true); // Verifica si existe columna Especialidad
            $tieneEstado = in_array('Estado', $colsUsuarios, true); // Verifica si existe columna Estado
            $tieneActivo = in_array('Activo', $colsUsuarios, true); // Verifica si existe columna Activo

            $selApellido = $tieneApellido ? "COALESCE(u.Apellido, '')" : "''"; // Construye selección segura de apellido
            $selFoto = $tieneFoto ? "COALESCE(u.fotoRuta, '')" : "''"; // Construye selección segura de fotografía
            $selEsp = $tieneEspecialidad ? "COALESCE(u.Especialidad, '')" : "''"; // Construye selección segura de especialidad
            $filtroActivo = $tieneEstado // Filtra únicamente cuentas activas si existe columna de estado
                ? "AND LOWER(COALESCE(u.Estado, 'Activo')) = 'activo'"
                : ($tieneActivo ? "AND COALESCE(u.Activo, 1) = 1" : "");

            $sqlPublicos = "
                SELECT
                    u.idUsuario,
                    TRIM(CONCAT(COALESCE(u.Nombre, ''), ' ', {$selApellido})) AS nombreCompleto,
                    COALESCE(u.Rol, 'Entrenador') AS rol,
                    {$selEsp} AS especialidad,
                    {$selFoto} AS fotoRuta
                FROM usuarios u
                WHERE LOWER(COALESCE(u.Rol, '')) IN ('entrenador', 'nutricionista')
                  {$filtroActivo}
                ORDER BY CASE WHEN LOWER(u.Rol) = 'entrenador' THEN 0 ELSE 1 END, u.idUsuario ASC
            "; // Consulta únicamente campos públicos seguros (sin correos ni teléfonos)

            $filasPub = $db->query($sqlPublicos)->fetchAll(PDO::FETCH_ASSOC); // Ejecuta la consulta de equipo activo
            $fotosRespaldo = [ // Fotografías optimizadas de respaldo cuando un entrenador aún no sube foto propia
                'Entrenador' => [
                    'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?q=80&w=600&auto=format&fit=crop',
                    'https://images.unsplash.com/photo-1594381898411-846e7d193883?q=80&w=600&auto=format&fit=crop',
                    'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?q=80&w=600&auto=format&fit=crop',
                ],
                'Nutricionista' => [
                    'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?q=80&w=600&auto=format&fit=crop',
                    'https://images.unsplash.com/photo-1594824476967-48c8b964273f?q=80&w=600&auto=format&fit=crop',
                ],
            ]; // Fin arreglo de fotografías de respaldo

            $equipoPublico = []; // Arreglo de salida con los perfiles públicos formateados
            foreach ($filasPub as $idx => $fila) { // Recorre cada integrante encontrado en la BD
                $nombre = trim((string)($fila['nombreCompleto'] ?? '')); // Limpia el nombre completo
                if ($nombre === '') continue; // Omite registros sin nombre
                $esNutri = mb_strtolower((string)$fila['rol'], 'UTF-8') === 'nutricionista'; // Identifica si es nutricionista
                $grupoFotos = $esNutri ? $fotosRespaldo['Nutricionista'] : $fotosRespaldo['Entrenador']; // Selecciona conjunto de respaldo
                $foto = trim((string)($fila['fotoRuta'] ?? '')); // Toma la foto personalizada si existe
                if ($foto === '') { // Asigna foto optimizada de respaldo si no tiene foto cargada
                    $foto = $grupoFotos[$idx % count($grupoFotos)]; // Rota entre fotos optimizadas
                } // Fin respaldo de foto
                $espBd = trim((string)($fila['especialidad'] ?? '')); // Lee la especialidad guardada en BD si existe
                $equipoPublico[] = [ // Agrega perfil público seguro al listado
                    'id' => (int)$fila['idUsuario'], // ID público del integrante
                    'nombre' => $nombre, // Nombre completo del profesional
                    'badge' => $esNutri ? 'Nutrición Clínica • FITBOOM' : 'Coach Certificado • FITBOOM', // Etiqueta de certificación
                    'especialidad' => $espBd !== '' // Usa la especialidad real de BD o un texto descriptivo por defecto
                        ? $espBd
                        : ($esNutri
                            ? 'Nutricionista Deportivo • Planes Personalizados'
                            : 'Entrenador Personal • Fuerza & Acondicionamiento'),
                    'foto' => $foto, // Ruta o URL optimizada de fotografía
                ]; // Fin ítem público
            } // Fin recorrido de profesionales

            echo json_encode([ // Responde JSON con el equipo público activo
                'ok' => true,
                'entrenadores' => $equipoPublico,
            ], JSON_UNESCAPED_UNICODE); // Fin respuesta JSON
            break; // Fin caso listarPublicos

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