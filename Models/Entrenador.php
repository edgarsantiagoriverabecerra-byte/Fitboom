<?php // Inicia el bloque PHP para el endpoint de operaciones del entrenador
header('Content-Type: application/json; charset=utf-8'); // Establece la cabecera de respuesta HTTP en formato JSON con UTF-8
session_start(); // Inicia o reanuda la sesión PHP para leer datos del entrenador autenticado

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión a la base de datos una sola vez

try { // Inicia el bloque de manejo de excepciones para la conexión
    $db = (new conexion())->conectar(); // Crea una instancia de conexión y abre el enlace PDO
} catch (Throwable $e) { // Captura cualquier error o excepción producida al conectar
    echo json_encode([ // Envía una respuesta JSON indicando el fallo de conexión
        'ok' => false, // Indica que la operación falló
        'message' => 'Error al conectar con la base de datos: ' . $e->getMessage() // Adjunta el mensaje técnico del error
    ]); // Cierra el arreglo y la llamada a json_encode
    exit; // Detiene inmediatamente la ejecución del script
} // Cierra el bloque try/catch de conexión

$action = $_GET['action'] ?? $_POST['action'] ?? ''; // Obtiene la acción solicitada desde GET, o desde POST, o cadena vacía por defecto

function obtenerIdEntrenador(PDO $db): ?int { // Declara la función auxiliar que resuelve el ID del entrenador actual o disponible
    if (!empty($_SESSION['idEntrenador'])) { // Verifica si el ID del entrenador ya está guardado en sesión
        return (int) $_SESSION['idEntrenador']; // Devuelve el ID del entrenador almacenado convertido a entero
    } // Cierra la comprobación de idEntrenador en sesión

    if (!empty($_SESSION['idUsuario'])) { // Comprueba si existe un ID de usuario autenticado en la sesión
        $stmt = $db->prepare('SELECT idEntrenador FROM entrenadores WHERE idUsuario = :idUsuario LIMIT 1'); // Prepara consulta para buscar al entrenador por su idUsuario
        $stmt->execute([':idUsuario' => (int) $_SESSION['idUsuario']]); // Ejecuta la consulta pasando el idUsuario de sesión como entero
        $row = $stmt->fetch(); // Obtiene el primer registro coincidente
        if ($row) { // Comprueba si se encontró un entrenador asociado al usuario
            $_SESSION['idEntrenador'] = (int) $row['idEntrenador']; // Guarda el idEntrenador en la sesión para futuras peticiones
            return (int) $row['idEntrenador']; // Retorna el identificador del entrenador encontrado
        } // Cierra la validación de fila encontrada
    } // Cierra la comprobación de idUsuario en sesión

    $stmtFallback = $db->query('SELECT idEntrenador FROM entrenadores ORDER BY idEntrenador ASC LIMIT 1'); // Consulta de respaldo que busca el primer entrenador registrado en la tabla
    $rowFallback = $stmtFallback ? $stmtFallback->fetch() : false; // Obtiene el registro si la consulta fue exitosa, o false si falló
    if ($rowFallback) { // Verifica si existe al menos un entrenador de respaldo
        return (int) $rowFallback['idEntrenador']; // Retorna el ID del primer entrenador encontrado
    } // Cierra la comprobación del respaldo

    return null; // Retorna null si no existe ningún entrenador registrado
} // Cierra la función obtenerIdEntrenador

try { // Inicia el bloque try principal para procesar las acciones del entrenador
    switch ($action) { // Evalúa la acción solicitada para despachar la lógica correspondiente
        case 'listarClientes': // Caso para consultar la lista de clientes y su última rutina asignada
            // Define la consulta SQL multilínea que une clientes con usuarios y su rutina más reciente
            $sql = "
                SELECT
                    c.idCliente,
                    c.idUsuario,
                    c.Documento,
                    c.Telefono,
                    COALESCE(NULLIF(TRIM(u.Nombre), ''), CONCAT('Cliente #', c.idCliente)) AS nombreCliente,
                    r.idRutina,
                    COALESCE(r.Nombre, 'Sin asignar') AS rutinaActual,
                    COALESCE(NULLIF(TRIM(r.Objetivo), ''), 'General') AS objetivo,
                    r.FechaInicio,
                    r.FechaFin
                FROM clientes c
                LEFT JOIN usuarios u ON u.idUsuario = c.idUsuario
                LEFT JOIN rutinas r ON r.idRutina = (
                    SELECT r2.idRutina
                    FROM rutinas r2
                    WHERE r2.idCliente = c.idCliente
                    ORDER BY r2.idRutina DESC
                    LIMIT 1
                )
                ORDER BY c.idCliente DESC
            "; // Finaliza la cadena SQL para listar clientes con su última rutina

            $stmt = $db->query($sql); // Ejecuta directamente la consulta SQL sobre la base de datos
            $filas = $stmt->fetchAll(); // Recupera todas las filas resultantes como arreglo asociativo

            $clientes = []; // Inicializa el arreglo donde se formatearán los datos de los clientes
            foreach ($filas as $fila) { // Recorre cada fila obtenida desde la base de datos
                $tieneRutina = ($fila['rutinaActual'] !== 'Sin asignar'); // Determina si el cliente ya cuenta con una rutina asignada
                $clientes[] = [ // Agrega el objeto formateado del cliente al arreglo de salida
                    'id' => (int) $fila['idCliente'], // Identificador entero del cliente
                    'nombre' => $fila['nombreCliente'], // Nombre del cliente o etiqueta generada por defecto
                    'objetivo' => $fila['objetivo'], // Objetivo de la rutina actual o 'General'
                    'rutina' => $fila['rutinaActual'], // Nombre de la rutina actual o 'Sin asignar'
                    'progreso' => $tieneRutina ? 80 : 0, // Porcentaje de progreso estimado según si tiene rutina
                    'sesionHoy' => $tieneRutina, // Bandera booleana que indica si tiene sesión activa hoy
                    'fechaInicio' => $fila['FechaInicio'], // Fecha de inicio de la rutina asignada
                    'fechaFin' => $fila['FechaFin'] // Fecha de finalización de la rutina asignada
                ]; // Cierra el arreglo asociativo del cliente actual
            } // Cierra el ciclo foreach de clientes

            echo json_encode([ // Imprime la respuesta JSON exitosa con el listado de clientes
                'ok' => true, // Indica que la consulta se completó correctamente
                'clientes' => $clientes // Incluye el arreglo de clientes formateados
            ]); // Cierra el arreglo y la llamada a json_encode
            break; // Finaliza la ejecución del caso listarClientes

        case 'asignarRutina': // Caso para registrar y asignar una nueva rutina a un cliente
            $input = json_decode(file_get_contents('php://input'), true); // Lee y decodifica el cuerpo JSON de la petición
            $datos = is_array($input) ? $input : $_POST; // Usa el JSON decodificado si es arreglo válido o recurre a $_POST

            $idCliente = isset($datos['clienteId']) ? (int) $datos['clienteId'] : 0; // Obtiene y convierte a entero el ID del cliente
            $titulo = trim((string) ($datos['titulo'] ?? '')); // Obtiene y limpia espacios del título de la rutina
            $dias = isset($datos['dias']) ? (int) $datos['dias'] : 4; // Obtiene la cantidad de días por semana (4 por defecto)
            $enfoque = trim((string) ($datos['enfoque'] ?? 'General')); // Obtiene y limpia el enfoque u objetivo principal
            $notas = trim((string) ($datos['notas'] ?? '')); // Obtiene y limpia las notas adicionales de la rutina

            if ($idCliente <= 0 || $titulo === '') { // Valida que se haya seleccionado un cliente válido y un título no vacío
                echo json_encode([ // Devuelve una respuesta JSON de error de validación
                    'ok' => false, // Indica que la operación no se completó
                    'message' => 'Debes seleccionar un cliente e ingresar el nombre de la rutina.' // Mensaje explicativo para el usuario
                ]); // Cierra la llamada a json_encode
                exit; // Detiene la ejecución tras fallar la validación
            } // Cierra la validación de campos obligatorios

            $idEntrenador = obtenerIdEntrenador($db); // Resuelve el ID del entrenador que asigna la rutina
            if (!$idEntrenador) { // Verifica si no se pudo obtener ningún entrenador válido
                echo json_encode([ // Envía una respuesta JSON informando la falta de entrenador
                    'ok' => false, // Indica fallo en la operación
                    'message' => 'No se encontró un entrenador válido en la tabla entrenadores.' // Mensaje de error detallado
                ]); // Cierra json_encode
                exit; // Finaliza la ejecución del script
            } // Cierra la validación del entrenador

            $nombreRutina = $titulo . ($dias > 0 ? " ({$dias}d)" : ''); // Construye el nombre final de la rutina añadiendo los días si son positivos
            $objetivoFinal = $enfoque !== '' ? $enfoque : 'General'; // Define el objetivo usando el enfoque o 'General' si viene vacío
            if ($notas !== '') { // Comprueba si se proporcionaron notas adicionales
                $objetivoFinal .= " - {$notas}"; // Concatena las notas al final del objetivo
            } // Cierra la adición de notas

            $fechaInicio = date('Y-m-d'); // Establece la fecha actual como fecha de inicio de la rutina
            $semanas = max(1, (int) ceil(($dias > 0 ? $dias : 4) / 2)) * 2; // Calcula la duración en semanas (múltiplo par mínimo de 2)
            $fechaFin = date('Y-m-d', strtotime("+{$semanas} weeks")); // Calcula la fecha de finalización sumando las semanas calculadas

            // Prepara la sentencia SQL multilínea para insertar la nueva rutina en la base de datos
            $stmt = $db->prepare("
                INSERT INTO rutinas (idCliente, idEntrenador, Nombre, Objetivo, FechaInicio, FechaFin)
                VALUES (:idCliente, :idEntrenador, :nombre, :objetivo, :fechaInicio, :fechaFin)
            "); // Finaliza la preparación de la consulta INSERT

            $ok = $stmt->execute([ // Ejecuta la inserción vinculando todos los parámetros de la rutina
                ':idCliente' => $idCliente, // ID del cliente beneficiario
                ':idEntrenador' => $idEntrenador, // ID del entrenador que asigna
                ':nombre' => $nombreRutina, // Nombre formateado de la rutina
                ':objetivo' => $objetivoFinal, // Objetivo y notas combinadas
                ':fechaInicio' => $fechaInicio, // Fecha de inicio calculada
                ':fechaFin' => $fechaFin // Fecha de finalización calculada
            ]); // Cierra el arreglo de parámetros y la ejecución

            if ($ok) { // Comprueba si la inserción en la base de datos fue exitosa
                echo json_encode([ // Envía la respuesta JSON de éxito con el ID generado
                    'ok' => true, // Indica que la rutina se guardó correctamente
                    'idRutina' => (int) $db->lastInsertId(), // Retorna el ID autogenerado de la nueva rutina
                    'message' => 'Rutina guardada en la base de datos correctamente.' // Mensaje de confirmación
                ]); // Cierra json_encode
            } else { // En caso de que execute() haya retornado false
                echo json_encode([ // Envía una respuesta JSON indicando el fallo al guardar
                    'ok' => false, // Indica fallo en el guardado
                    'message' => 'No se pudo guardar la rutina.' // Mensaje de error genérico
                ]); // Cierra json_encode
            } // Cierra el bloque if/else del resultado de inserción
            break; // Finaliza la ejecución del caso asignarRutina

        default: // Caso por defecto cuando la acción recibida no coincide con ninguna soportada
            echo json_encode([ // Devuelve un JSON indicando acción inválida
                'ok' => false, // Indica que la solicitud no es válida
                'message' => 'Acción no válida.' // Mensaje informativo
            ]); // Cierra json_encode
            break; // Finaliza el caso por defecto
    } // Cierra la estructura switch
} catch (Throwable $e) { // Captura cualquier error inesperado ocurrido durante el procesamiento
    echo json_encode([ // Devuelve una respuesta JSON con el detalle de la excepción
        'ok' => false, // Indica fallo del servidor
        'message' => 'Error en el servidor: ' . $e->getMessage() // Concatena el mensaje de la excepción capturada
    ]); // Cierra json_encode
} // Cierra el bloque try/catch principal