<?php // Inicia el bloque PHP para el endpoint de pagos simulados y consultas de membresía del cliente
header('Content-Type: application/json; charset=utf-8'); // Define la cabecera HTTP para devolver respuestas en JSON UTF-8
session_start(); // Inicia o reanuda la sesión PHP para verificar al cliente autenticado

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión a la base de datos una sola vez

function responderCheckout(int $status, array $data): void // Declara función auxiliar para enviar respuesta JSON con código HTTP y terminar
{ // Abre el cuerpo de responderCheckout
    http_response_code($status); // Establece el código de estado HTTP indicado
    echo json_encode($data, JSON_UNESCAPED_UNICODE); // Serializa el arreglo a JSON conservando caracteres Unicode legibles
    exit; // Finaliza la ejecución del script inmediatamente
} // Cierra la función responderCheckout

function insertarPlanesPredeterminados(PDO $db): void // Declara función que inserta planes base si la tabla membresias está vacía
{ // Abre el cuerpo de insertarPlanesPredeterminados
    $planes = [ // Define el catálogo inicial de membresías predeterminadas
        ['Básico', 'Acceso al gimnasio y seguimiento estándar', 1, '80000.00'], // Plan Básico: nombre, descripción, 1 mes y precio
        ['Pro', 'Entrenamiento personal y plan nutricional', 3, '230000.00'], // Plan Pro: nombre, descripción, 3 meses y precio
        ['Élite', 'Acceso VIP y sesiones personales', 12, '900000.00'], // Plan Élite: nombre, descripción, 12 meses y precio
    ]; // Cierra la lista de planes predeterminados
    $db->beginTransaction(); // Inicia una transacción para asegurar inserción atómica
    try { // Abre el bloque protegido de la transacción
        $cantidad = (int)$db->query('SELECT COUNT(*) FROM membresias')->fetchColumn(); // Cuenta cuántas membresías existen actualmente
        if ($cantidad > 0) { // Verifica si ya existen registros en la tabla membresias
            $db->commit(); // Confirma la transacción sin realizar cambios
            return; // Sale de la función sin insertar duplicados
        } // Cierra la comprobación de existencia de planes

        // Prepara la sentencia SQL multilínea para insertar cada plan predeterminado como activo
        $stmt = $db->prepare("
            INSERT INTO membresias (Nombre, Descripcion, Duracion, Precio, Estado)
            VALUES (:nombre, :descripcion, :duracion, :precio, 'Activo')
        "); // Cierra la preparación de la consulta INSERT
        foreach ($planes as [$nombre, $descripcion, $duracion, $precio]) { // Desestructura y recorre cada plan predeterminado
            $stmt->execute([ // Ejecuta la inserción del plan actual
                ':nombre' => $nombre, // Asocia el nombre del plan
                ':descripcion' => $descripcion, // Asocia la descripción del plan
                ':duracion' => $duracion, // Asocia la duración en meses
                ':precio' => $precio, // Asocia el precio del plan
            ]); // Cierra el arreglo de parámetros y la ejecución
        } // Cierra el recorrido de planes
        $db->commit(); // Confirma todas las inserciones en la base de datos
    } catch (Throwable $e) { // Captura cualquier error ocurrido durante la transacción
        if ($db->inTransaction()) { // Comprueba si la transacción sigue abierta
            $db->rollBack(); // Revierte los cambios realizados para mantener consistencia
        } // Cierra la comprobación de transacción activa
        throw $e; // Relanza la excepción para que la maneje el bloque superior
    } // Cierra el bloque try/catch de la transacción
} // Cierra la función insertarPlanesPredeterminados

function nivelCheckout(string $nombreMembresia): int // Convierte el nombre de la membresía a un nivel numérico jerárquico
{ // Abre el cuerpo de nivelCheckout
    $nombre = mb_strtolower(trim($nombreMembresia), 'UTF-8'); // Convierte el nombre a minúsculas UTF-8 y elimina espacios externos
    $nombre = strtr($nombre, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']); // Reemplaza vocales acentuadas por vocales simples
    if (strpos($nombre, 'elite') !== false) { // Comprueba si el nombre contiene la palabra 'elite'
        return 3; // Devuelve nivel 3 correspondiente al plan Élite
    } // Cierra validación de nivel Élite
    if (strpos($nombre, 'pro') !== false) { // Comprueba si el nombre contiene la palabra 'pro'
        return 2; // Devuelve nivel 2 correspondiente al plan Pro
    } // Cierra validación de nivel Pro
    if (strpos($nombre, 'basico') !== false) { // Comprueba si el nombre contiene la palabra 'basico'
        return 1; // Devuelve nivel 1 correspondiente al plan Básico
    } // Cierra validación de nivel Básico
    return 0; // Devuelve 0 cuando no corresponde a ningún nivel reconocido
} // Cierra la función nivelCheckout

try { // Abre el bloque try para establecer la conexión con la base de datos
    $db = (new conexion())->conectar(); // Instancia la clase conexion y obtiene el objeto PDO
} catch (Throwable $e) { // Captura cualquier error de conexión
    error_log('Checkout simulado: error de conexión: ' . $e->getMessage()); // Registra el error en el log del servidor
    responderCheckout(500, ['ok' => false, 'message' => 'No se pudo conectar con la base de datos.']); // Responde con error 500 y finaliza
} // Cierra el bloque try/catch de conexión

$idUsuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : 0; // Obtiene el ID del usuario desde la sesión o 0 si no existe
$rol = (string)($_SESSION['usuario_rol'] ?? ''); // Obtiene el rol del usuario en sesión o cadena vacía
if ($idUsuario <= 0 || $rol !== 'Cliente') { // Verifica que el usuario esté autenticado y tenga rol de Cliente
    responderCheckout(401, ['ok' => false, 'message' => 'Inicia sesión con una cuenta de cliente para continuar.']); // Responde 401 no autorizado
} // Cierra la validación de autenticación y rol

try { // Abre el bloque try para consultar el idCliente asociado al usuario
    $stmtCliente = $db->prepare('SELECT idCliente FROM clientes WHERE idUsuario = :idUsuario LIMIT 1'); // Prepara consulta para obtener el idCliente
    $stmtCliente->execute([':idUsuario' => $idUsuario]); // Ejecuta la consulta con el ID del usuario autenticado
    $idCliente = (int)($stmtCliente->fetchColumn() ?: 0); // Extrae el idCliente como entero o asigna 0 si no existe
} catch (Throwable $e) { // Captura cualquier error de consulta sobre la tabla clientes
    error_log('Checkout simulado: error al consultar cliente: ' . $e->getMessage()); // Registra el error en el log del servidor
    responderCheckout(500, ['ok' => false, 'message' => 'No se pudo consultar el perfil del cliente.']); // Devuelve error 500
} // Cierra el bloque try/catch de búsqueda de cliente
if ($idCliente <= 0) { // Verifica si la cuenta de usuario carece de registro en la tabla clientes
    responderCheckout(403, ['ok' => false, 'message' => 'La cuenta no tiene un perfil de cliente asociado.']); // Devuelve error 403 prohibido
} // Cierra la validación del perfil de cliente

$action = (string)($_GET['action'] ?? ''); // Obtiene la acción solicitada desde el parámetro query string 'action'
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')); // Normaliza a mayúsculas el método HTTP de la solicitud

try { // Abre el bloque try principal para manejar todas las acciones del checkout
    if ($action === 'planes' && $method === 'GET') { // Ruta GET para consultar planes disponibles y membresía activa del cliente
        insertarPlanesPredeterminados($db); // Asegura que existan planes cargados en la tabla membresias
        // Ejecuta la consulta SQL multilínea que obtiene todas las membresías activas ordenadas por precio e ID
        $planes = $db->query("
            SELECT idMembresia, Nombre, Descripcion, Duracion, Precio
            FROM membresias
            WHERE Estado = 'Activo'
            ORDER BY Precio ASC, idMembresia ASC
        ")->fetchAll(); // Recupera el listado completo de planes activos

        // Prepara la consulta SQL multilínea para verificar si el cliente tiene una inscripción activa y vigente
        $stmtActiva = $db->prepare("
            SELECT i.fechaInicio, i.fechaFin, m.Nombre AS membresia
            FROM inscripciones i
            INNER JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE i.idCliente = :idCliente
              AND i.Estado = 'Activo'
              AND i.fechaFin >= CURRENT_DATE
            ORDER BY i.fechaFin DESC
            LIMIT 1
        "); // Cierra la preparación de la consulta de inscripción activa
        $stmtActiva->execute([':idCliente' => $idCliente]); // Ejecuta la consulta pasando el ID del cliente

        responderCheckout(200, [ // Envía respuesta HTTP 200 con los planes y la membresía activa
            'ok' => true, // Indica que la solicitud fue exitosa
            'membresias' => $planes, // Adjunta el listado de membresías disponibles
            'activa' => $stmtActiva->fetch() ?: null, // Adjunta la inscripción activa o null si no tiene
        ]); // Cierra el arreglo y la llamada a responderCheckout
    } // Cierra el manejador de la acción 'planes'

    if ($action === 'rutinas' && $method === 'GET') { // Ruta GET para obtener rutinas habilitadas según el nivel de membresía
        // Prepara la consulta SQL multilínea que obtiene el nombre de la membresía activa y vigente del cliente
        $stmtActiva = $db->prepare("
            SELECT m.Nombre
            FROM inscripciones i
            INNER JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE i.idCliente = :idCliente
              AND i.Estado = 'Activo'
              AND i.fechaFin >= CURRENT_DATE
            ORDER BY i.fechaFin DESC
            LIMIT 1
        "); // Cierra la preparación de consulta de membresía activa
        $stmtActiva->execute([':idCliente' => $idCliente]); // Ejecuta la consulta para el cliente actual
        $membresia = (string)($stmtActiva->fetchColumn() ?: ''); // Obtiene el nombre de la membresía activa o cadena vacía
        $nivelActual = nivelCheckout($membresia); // Calcula el nivel numérico correspondiente a la membresía
        if ($nivelActual === 0) { // Verifica si el cliente no cuenta con membresía activa válida
            responderCheckout(403, [ // Responde 403 prohibido exigiendo una membresía activa
                'ok' => false, // Indica que el acceso fue denegado
                'message' => 'Necesitas una membresía activa para consultar rutinas.', // Mensaje explicativo
            ]); // Cierra responderCheckout
        } // Cierra la verificación de nivel activo

        $catalogo = [ // Define el catálogo completo de rutinas clasificadas por nivel
            [ // Inicia la primera rutina de nivel básico
                'nivel' => 'basico', // Nivel requerido: básico
                'titulo' => 'Full Body Iniciación', // Título visible de la rutina
                'descripcion' => 'Rutina fundamental para adaptar los músculos, aprender la postura correcta y activar todo el cuerpo.', // Descripción de la rutina
                'imagen' => 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&q=80&w=600', // URL de la imagen ilustrativa
                'duracion' => '45 min', // Duración estimada por sesión
                'dias' => '3 días', // Frecuencia semanal recomendada
            ], // Cierra la definición de Full Body Iniciación
            [ // Inicia la segunda rutina de nivel básico
                'nivel' => 'basico', // Nivel requerido: básico
                'titulo' => 'Cardio Base & Resistencia', // Título visible de la rutina
                'descripcion' => 'Mejora tu capacidad aeróbica y quema grasa de forma controlada con intervalos de bajo impacto.', // Descripción de la rutina
                'imagen' => 'https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&q=80&w=600', // URL de la imagen ilustrativa
                'duracion' => '30 min', // Duración estimada por sesión
                'dias' => '3 días', // Frecuencia semanal recomendada
            ], // Cierra la definición de Cardio Base & Resistencia
            [ // Inicia la primera rutina de nivel pro
                'nivel' => 'pro', // Nivel requerido: pro
                'titulo' => 'Hipertrofia Funcional', // Título visible de la rutina
                'descripcion' => 'Enfocada en ganar masa muscular mientras mantienes la movilidad y agilidad necesaria para el día a día.', // Descripción de la rutina
                'imagen' => 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&q=80&w=600', // URL de la imagen ilustrativa
                'duracion' => '60-75 min', // Duración estimada por sesión
                'dias' => '4 días', // Frecuencia semanal recomendada
            ], // Cierra la definición de Hipertrofia Funcional
            [ // Inicia la segunda rutina de nivel pro
                'nivel' => 'pro', // Nivel requerido: pro
                'titulo' => 'Power-Building', // Título visible de la rutina
                'descripcion' => 'Combinación de fuerza máxima (powerlifting) con estética (bodybuilding), el equilibrio perfecto de potencia.', // Descripción de la rutina
                'imagen' => 'https://images.unsplash.com/photo-1517838277536-f5f99be501cd?auto=format&fit=crop&q=80&w=600', // URL de la imagen ilustrativa
                'duracion' => '90 min', // Duración estimada por sesión
                'dias' => '5 días', // Frecuencia semanal recomendada
            ], // Cierra la definición de Power-Building
            [ // Inicia la tercera rutina de nivel pro
                'nivel' => 'pro', // Nivel requerido: pro
                'titulo' => 'Quema Metabólica HIIT', // Título visible de la rutina
                'descripcion' => 'Circuitos de alta intensidad diseñados para maximizar el consumo de oxígeno post-ejercicio (EPOC).', // Descripción de la rutina
                'imagen' => 'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?auto=format&fit=crop&q=80&w=600', // URL de la imagen ilustrativa
                'duracion' => '45 min', // Duración estimada por sesión
                'dias' => '3 días', // Frecuencia semanal recomendada
            ], // Cierra la definición de Quema Metabólica HIIT
            [ // Inicia la primera rutina de nivel elite
                'nivel' => 'elite', // Nivel requerido: elite
                'titulo' => 'Fuerza Extrema & Peak', // Título visible de la rutina
                'descripcion' => 'Programación avanzada con porcentajes de 1RM, ondas de carga y técnicas de alta intensidad para atletas experimentados.', // Descripción de la rutina
                'imagen' => 'https://images.unsplash.com/photo-1526506118085-60ce8714f8c5?auto=format&fit=crop&q=80&w=600', // URL de la imagen ilustrativa
                'duracion' => '100 min', // Duración estimada por sesión
                'dias' => '6 días', // Frecuencia semanal recomendada
            ], // Cierra la definición de Fuerza Extrema & Peak
            [ // Inicia la segunda rutina de nivel elite
                'nivel' => 'elite', // Nivel requerido: elite
                'titulo' => 'Acondicionamiento Olímpico', // Título visible de la rutina
                'descripcion' => 'Trabajo especializado en levantamientos olímpicos (Arrancada y Envión) y optimización de la potencia explosiva.', // Descripción de la rutina
                'imagen' => 'https://images.unsplash.com/photo-1550259979-ed79b48d2a30?auto=format&fit=crop&q=80&w=600', // URL de la imagen ilustrativa
                'duracion' => '75 min', // Duración estimada por sesión
                'dias' => '5 días', // Frecuencia semanal recomendada
            ], // Cierra la definición de Acondicionamiento Olímpico
        ]; // Cierra el catálogo de rutinas
        $rangoNivel = ['basico' => 1, 'pro' => 2, 'elite' => 3]; // Mapea cada clave de nivel con su rango jerárquico numérico
        $nivelesPermitidos = array_keys(array_filter( // Obtiene los nombres de niveles cuyo rango sea menor o igual al del cliente
            $rangoNivel, // Arreglo de niveles a filtrar
            static fn(int $rango): bool => $rango <= $nivelActual // Predicado que conserva los niveles habilitados
        )); // Cierra array_filter y array_keys
        $rutinas = array_values(array_filter( // Filtra el catálogo dejando solo las rutinas permitidas y reindexa el arreglo
            $catalogo, // Catálogo completo de rutinas
            static fn(array $rutina): bool => in_array($rutina['nivel'], $nivelesPermitidos, true) // Verifica si el nivel de la rutina está autorizado
        )); // Cierra array_filter y array_values

        responderCheckout(200, [ // Devuelve HTTP 200 con la información de nivel y las rutinas autorizadas
            'ok' => true, // Indica operación exitosa
            'membresia' => $membresia, // Nombre de la membresía activa del cliente
            'nivelActual' => $nivelActual, // Nivel numérico calculado
            'nivelesPermitidos' => $nivelesPermitidos, // Lista de niveles desbloqueados
            'rutinas' => $rutinas, // Lista filtrada de rutinas disponibles
        ]); // Cierra responderCheckout
    } // Cierra el manejador de la acción 'rutinas'

    if ($action === 'historial' && $method === 'GET') { // Ruta GET para consultar los últimos 10 pagos del cliente
        // Prepara la consulta SQL multilínea que trae los pagos recientes del cliente junto con el nombre de su membresía
        $stmt = $db->prepare("
            SELECT p.idPago, p.fechaPago, p.Valor, p.MetodoPago, p.Concepto,
                   m.Nombre AS membresia
            FROM pagos p
            LEFT JOIN inscripciones i ON i.idInscripcion = p.idInscripcion
            LEFT JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE p.idCliente = :idCliente
            ORDER BY p.idPago DESC
            LIMIT 10
        "); // Cierra la preparación de la consulta de historial
        $stmt->execute([':idCliente' => $idCliente]); // Ejecuta la consulta filtrando por el cliente actual
        responderCheckout(200, ['ok' => true, 'pagos' => $stmt->fetchAll()]); // Devuelve los pagos encontrados en formato JSON
    } // Cierra el manejador de la acción 'historial'

    if ($action === 'comprar' && $method === 'POST') { // Ruta POST para registrar una compra simulada de membresía
        $body = json_decode(file_get_contents('php://input'), true); // Lee y decodifica el cuerpo JSON de la petición
        $idMembresia = is_array($body) ? (int)($body['idMembresia'] ?? 0) : 0; // Extrae el ID de la membresía elegida
        $metodo = is_array($body) ? (string)($body['metodoPago'] ?? '') : ''; // Extrae el método de pago seleccionado
        $metodosPermitidos = ['Targeta de Credito', 'Nequi']; // Lista blanca de métodos de pago aceptados

        if ($idMembresia <= 0 || !in_array($metodo, $metodosPermitidos, true)) { // Valida que la membresía y el método de pago sean válidos
            responderCheckout(400, ['ok' => false, 'message' => 'Selecciona una membresía y un método de pago válido.']); // Responde error 400 solicitud inválida
        } // Cierra la validación de parámetros de compra

        insertarPlanesPredeterminados($db); // Asegura que los planes base existan en la tabla membresias
        $db->beginTransaction(); // Inicia la transacción para crear la inscripción y el pago de forma atómica

        // Prepara la consulta SQL multilínea con bloqueo FOR UPDATE para verificar si ya existe una membresía activa
        $stmtActiva = $db->prepare("
            SELECT fechaFin
            FROM inscripciones
            WHERE idCliente = :idCliente
              AND Estado = 'Activo'
              AND fechaFin >= CURRENT_DATE
            ORDER BY fechaFin DESC
            LIMIT 1
            FOR UPDATE
        "); // Cierra la preparación de la verificación de membresía activa
        $stmtActiva->execute([':idCliente' => $idCliente]); // Ejecuta la verificación para el cliente actual
        $inscripcionActiva = $stmtActiva->fetch(); // Obtiene la inscripción activa si existe
        if ($inscripcionActiva) { // Comprueba si el cliente ya tiene una suscripción vigente
            $db->rollBack(); // Revierte y cierra la transacción abierta
            responderCheckout(409, [ // Devuelve error 409 conflicto evitando compras duplicadas
                'ok' => false, // Indica que la compra no procede
                'message' => 'Ya tienes una membresía activa hasta ' . $inscripcionActiva['fechaFin'] . '.', // Informa la fecha de vencimiento vigente
            ]); // Cierra responderCheckout
        } // Cierra la validación de membresía activa existente

        // Prepara la consulta SQL multilínea para obtener los detalles del plan solicitado si está activo
        $stmtPlan = $db->prepare("
            SELECT idMembresia, Nombre, Duracion, Precio
            FROM membresias
            WHERE idMembresia = :idMembresia AND Estado = 'Activo'
            LIMIT 1
        "); // Cierra la preparación de la consulta del plan
        $stmtPlan->execute([':idMembresia' => $idMembresia]); // Ejecuta la búsqueda por ID de membresía
        $plan = $stmtPlan->fetch(); // Recupera los datos del plan seleccionado
        if (!$plan || (int)$plan['Duracion'] <= 0 || (float)$plan['Precio'] <= 0) { // Valida que el plan exista y tenga duración y precio válidos
            $db->rollBack(); // Revierte la transacción al no encontrar un plan válido
            responderCheckout(404, ['ok' => false, 'message' => 'La membresía seleccionada no está disponible.']); // Responde error 404
        } // Cierra la validación del plan seleccionado

        $fechaInicio = new DateTimeImmutable('today'); // Crea un objeto inmutable con la fecha actual como inicio
        $fechaFin = $fechaInicio->modify('+' . (int)$plan['Duracion'] . ' months'); // Calcula la fecha fin sumando los meses de duración del plan
        // Prepara la sentencia SQL multilínea para insertar la nueva inscripción activa del cliente
        $stmtInscripcion = $db->prepare("
            INSERT INTO inscripciones (idCliente, idMembresia, fechaInicio, fechaFin, Estado)
            VALUES (:idCliente, :idMembresia, :fechaInicio, :fechaFin, 'Activo')
        "); // Cierra la preparación de inserción de inscripción
        $stmtInscripcion->execute([ // Ejecuta el registro de la nueva inscripción
            ':idCliente' => $idCliente, // ID del cliente que compra
            ':idMembresia' => (int)$plan['idMembresia'], // ID de la membresía adquirida
            ':fechaInicio' => $fechaInicio->format('Y-m-d'), // Fecha de inicio en formato YYYY-MM-DD
            ':fechaFin' => $fechaFin->format('Y-m-d'), // Fecha de vencimiento en formato YYYY-MM-DD
        ]); // Cierra el arreglo de parámetros y la ejecución
        $idInscripcion = (int)$db->lastInsertId(); // Obtiene el ID autogenerado de la inscripción creada

        // Prepara la sentencia SQL multilínea para registrar el pago simulado asociado a la inscripción
        $stmtPago = $db->prepare("
            INSERT INTO pagos (idCliente, idInscripcion, fechaPago, Valor, MetodoPago, Concepto)
            VALUES (:idCliente, :idInscripcion, CURRENT_DATE, :valor, :metodo, :concepto)
        "); // Cierra la preparación de inserción del pago
        $stmtPago->execute([ // Ejecuta la inserción del comprobante de pago
            ':idCliente' => $idCliente, // ID del cliente pagador
            ':idInscripcion' => $idInscripcion, // ID de la inscripción recién creada
            ':valor' => $plan['Precio'], // Monto correspondiente al precio del plan
            ':metodo' => $metodo, // Método de pago elegido por el usuario
            ':concepto' => 'Pago de prueba - Membresía ' . $plan['Nombre'], // Descripción del pago simulado
        ]); // Cierra el arreglo de parámetros y la ejecución
        $idPago = (int)$db->lastInsertId(); // Obtiene el ID autogenerado del pago registrado
        $db->commit(); // Confirma de forma permanente la inscripción y el pago

        responderCheckout(201, [ // Responde HTTP 201 creado con el resumen de la compra simulada
            'ok' => true, // Indica que la compra se completó
            'pago' => [ // Objeto con los detalles del pago generado
                'id' => $idPago, // Identificador del pago
                'membresia' => $plan['Nombre'], // Nombre de la membresía adquirida
                'valor' => $plan['Precio'], // Valor registrado en el pago
                'fechaFin' => $fechaFin->format('Y-m-d'), // Fecha hasta la cual está vigente la membresía
            ], // Cierra el objeto pago
            'message' => 'Compra aprobada en el entorno de pruebas. No se realizó ningún cobro real.', // Mensaje informativo para el cliente
        ]); // Cierra responderCheckout
    } // Cierra el manejador de la acción 'comprar'

    responderCheckout(404, ['ok' => false, 'message' => 'Acción de pago no válida.']); // Responde 404 si ninguna acción/método coincidió
} catch (Throwable $e) { // Captura cualquier excepción no controlada en las operaciones de checkout
    if ($db->inTransaction()) { // Verifica si quedó alguna transacción abierta
        $db->rollBack(); // Revierte los cambios pendientes para evitar datos inconsistentes
    } // Cierra la verificación de transacción activa
    error_log('Checkout simulado: ' . $e->getMessage()); // Registra el mensaje técnico en el log de errores de PHP
    responderCheckout(500, ['ok' => false, 'message' => 'No se pudo completar la operación de pago de prueba.']); // Responde error 500 genérico al cliente
} // Cierra el bloque try/catch principal
