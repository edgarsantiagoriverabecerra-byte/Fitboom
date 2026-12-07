<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

require_once __DIR__ . '/../Config/Conexion.php';

function responderCheckout(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function insertarPlanesPredeterminados(PDO $db): void
{
    $planes = [
        ['Básico', 'Acceso al gimnasio y seguimiento estándar', 1, '80000.00'],
        ['Pro', 'Entrenamiento personal y plan nutricional', 3, '230000.00'],
        ['Élite', 'Acceso VIP y sesiones personales', 12, '900000.00'],
    ];
    $db->beginTransaction();
    try {
        $cantidad = (int)$db->query('SELECT COUNT(*) FROM membresias')->fetchColumn();
        if ($cantidad > 0) {
            $db->commit();
            return;
        }

        $stmt = $db->prepare("
            INSERT INTO membresias (Nombre, Descripcion, Duracion, Precio, Estado)
            VALUES (:nombre, :descripcion, :duracion, :precio, 'Activo')
        ");
        foreach ($planes as [$nombre, $descripcion, $duracion, $precio]) {
            $stmt->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':duracion' => $duracion,
                ':precio' => $precio,
            ]);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function nivelCheckout(string $nombreMembresia): int
{
    $nombre = mb_strtolower(trim($nombreMembresia), 'UTF-8');
    $nombre = strtr($nombre, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    if (strpos($nombre, 'elite') !== false) {
        return 3;
    }
    if (strpos($nombre, 'pro') !== false) {
        return 2;
    }
    if (strpos($nombre, 'basico') !== false) {
        return 1;
    }
    return 0;
}

try {
    $db = (new conexion())->conectar();
} catch (Throwable $e) {
    error_log('Checkout simulado: error de conexión: ' . $e->getMessage());
    responderCheckout(500, ['ok' => false, 'message' => 'No se pudo conectar con la base de datos.']);
}

$idUsuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : 0;
$rol = (string)($_SESSION['usuario_rol'] ?? '');
if ($idUsuario <= 0 || $rol !== 'Cliente') {
    responderCheckout(401, ['ok' => false, 'message' => 'Inicia sesión con una cuenta de cliente para continuar.']);
}

try {
    $stmtCliente = $db->prepare('SELECT idCliente FROM clientes WHERE idUsuario = :idUsuario LIMIT 1');
    $stmtCliente->execute([':idUsuario' => $idUsuario]);
    $idCliente = (int)($stmtCliente->fetchColumn() ?: 0);
} catch (Throwable $e) {
    error_log('Checkout simulado: error al consultar cliente: ' . $e->getMessage());
    responderCheckout(500, ['ok' => false, 'message' => 'No se pudo consultar el perfil del cliente.']);
}
if ($idCliente <= 0) {
    responderCheckout(403, ['ok' => false, 'message' => 'La cuenta no tiene un perfil de cliente asociado.']);
}

$action = (string)($_GET['action'] ?? '');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($action === 'planes' && $method === 'GET') {
        insertarPlanesPredeterminados($db);
        $planes = $db->query("
            SELECT idMembresia, Nombre, Descripcion, Duracion, Precio
            FROM membresias
            WHERE Estado = 'Activo'
            ORDER BY Precio ASC, idMembresia ASC
        ")->fetchAll();

        $stmtActiva = $db->prepare("
            SELECT i.fechaInicio, i.fechaFin, m.Nombre AS membresia
            FROM inscripciones i
            INNER JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE i.idCliente = :idCliente
              AND i.Estado = 'Activo'
              AND i.fechaFin >= CURRENT_DATE
            ORDER BY i.fechaFin DESC
            LIMIT 1
        ");
        $stmtActiva->execute([':idCliente' => $idCliente]);

        responderCheckout(200, [
            'ok' => true,
            'membresias' => $planes,
            'activa' => $stmtActiva->fetch() ?: null,
        ]);
    }

    if ($action === 'rutinas' && $method === 'GET') {
        $stmtActiva = $db->prepare("
            SELECT m.Nombre
            FROM inscripciones i
            INNER JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE i.idCliente = :idCliente
              AND i.Estado = 'Activo'
              AND i.fechaFin >= CURRENT_DATE
            ORDER BY i.fechaFin DESC
            LIMIT 1
        ");
        $stmtActiva->execute([':idCliente' => $idCliente]);
        $membresia = (string)($stmtActiva->fetchColumn() ?: '');
        $nivelActual = nivelCheckout($membresia);
        if ($nivelActual === 0) {
            responderCheckout(403, [
                'ok' => false,
                'message' => 'Necesitas una membresía activa para consultar rutinas.',
            ]);
        }

        $catalogo = [
            [
                'nivel' => 'basico',
                'titulo' => 'Full Body Iniciación',
                'descripcion' => 'Rutina fundamental para adaptar los músculos, aprender la postura correcta y activar todo el cuerpo.',
                'imagen' => 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&q=80&w=600',
                'duracion' => '45 min',
                'dias' => '3 días',
            ],
            [
                'nivel' => 'basico',
                'titulo' => 'Cardio Base & Resistencia',
                'descripcion' => 'Mejora tu capacidad aeróbica y quema grasa de forma controlada con intervalos de bajo impacto.',
                'imagen' => 'https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&q=80&w=600',
                'duracion' => '30 min',
                'dias' => '3 días',
            ],
            [
                'nivel' => 'pro',
                'titulo' => 'Hipertrofia Funcional',
                'descripcion' => 'Enfocada en ganar masa muscular mientras mantienes la movilidad y agilidad necesaria para el día a día.',
                'imagen' => 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&q=80&w=600',
                'duracion' => '60-75 min',
                'dias' => '4 días',
            ],
            [
                'nivel' => 'pro',
                'titulo' => 'Power-Building',
                'descripcion' => 'Combinación de fuerza máxima (powerlifting) con estética (bodybuilding), el equilibrio perfecto de potencia.',
                'imagen' => 'https://images.unsplash.com/photo-1517838277536-f5f99be501cd?auto=format&fit=crop&q=80&w=600',
                'duracion' => '90 min',
                'dias' => '5 días',
            ],
            [
                'nivel' => 'pro',
                'titulo' => 'Quema Metabólica HIIT',
                'descripcion' => 'Circuitos de alta intensidad diseñados para maximizar el consumo de oxígeno post-ejercicio (EPOC).',
                'imagen' => 'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?auto=format&fit=crop&q=80&w=600',
                'duracion' => '45 min',
                'dias' => '3 días',
            ],
            [
                'nivel' => 'elite',
                'titulo' => 'Fuerza Extrema & Peak',
                'descripcion' => 'Programación avanzada con porcentajes de 1RM, ondas de carga y técnicas de alta intensidad para atletas experimentados.',
                'imagen' => 'https://images.unsplash.com/photo-1526506118085-60ce8714f8c5?auto=format&fit=crop&q=80&w=600',
                'duracion' => '100 min',
                'dias' => '6 días',
            ],
            [
                'nivel' => 'elite',
                'titulo' => 'Acondicionamiento Olímpico',
                'descripcion' => 'Trabajo especializado en levantamientos olímpicos (Arrancada y Envión) y optimización de la potencia explosiva.',
                'imagen' => 'https://images.unsplash.com/photo-1550259979-ed79b48d2a30?auto=format&fit=crop&q=80&w=600',
                'duracion' => '75 min',
                'dias' => '5 días',
            ],
        ];
        $rangoNivel = ['basico' => 1, 'pro' => 2, 'elite' => 3];
        $nivelesPermitidos = array_keys(array_filter(
            $rangoNivel,
            static fn(int $rango): bool => $rango <= $nivelActual
        ));
        $rutinas = array_values(array_filter(
            $catalogo,
            static fn(array $rutina): bool => in_array($rutina['nivel'], $nivelesPermitidos, true)
        ));

        responderCheckout(200, [
            'ok' => true,
            'membresia' => $membresia,
            'nivelActual' => $nivelActual,
            'nivelesPermitidos' => $nivelesPermitidos,
            'rutinas' => $rutinas,
        ]);
    }

    if ($action === 'historial' && $method === 'GET') {
        $stmt = $db->prepare("
            SELECT p.idPago, p.fechaPago, p.Valor, p.MetodoPago, p.Concepto,
                   m.Nombre AS membresia
            FROM pagos p
            LEFT JOIN inscripciones i ON i.idIncripcion = p.idInscripcion
            LEFT JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE p.idCliente = :idCliente
            ORDER BY p.idPago DESC
            LIMIT 10
        ");
        $stmt->execute([':idCliente' => $idCliente]);
        responderCheckout(200, ['ok' => true, 'pagos' => $stmt->fetchAll()]);
    }

    if ($action === 'comprar' && $method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $idMembresia = is_array($body) ? (int)($body['idMembresia'] ?? 0) : 0;
        $metodo = is_array($body) ? (string)($body['metodoPago'] ?? '') : '';
        $metodosPermitidos = ['Targeta de Credito', 'Nequi'];

        if ($idMembresia <= 0 || !in_array($metodo, $metodosPermitidos, true)) {
            responderCheckout(400, ['ok' => false, 'message' => 'Selecciona una membresía y un método de pago válido.']);
        }

        insertarPlanesPredeterminados($db);
        $db->beginTransaction();

        $stmtActiva = $db->prepare("
            SELECT fechaFin
            FROM inscripciones
            WHERE idCliente = :idCliente
              AND Estado = 'Activo'
              AND fechaFin >= CURRENT_DATE
            ORDER BY fechaFin DESC
            LIMIT 1
            FOR UPDATE
        ");
        $stmtActiva->execute([':idCliente' => $idCliente]);
        $inscripcionActiva = $stmtActiva->fetch();
        if ($inscripcionActiva) {
            $db->rollBack();
            responderCheckout(409, [
                'ok' => false,
                'message' => 'Ya tienes una membresía activa hasta ' . $inscripcionActiva['fechaFin'] . '.',
            ]);
        }

        $stmtPlan = $db->prepare("
            SELECT idMembresia, Nombre, Duracion, Precio
            FROM membresias
            WHERE idMembresia = :idMembresia AND Estado = 'Activo'
            LIMIT 1
        ");
        $stmtPlan->execute([':idMembresia' => $idMembresia]);
        $plan = $stmtPlan->fetch();
        if (!$plan || (int)$plan['Duracion'] <= 0 || (float)$plan['Precio'] <= 0) {
            $db->rollBack();
            responderCheckout(404, ['ok' => false, 'message' => 'La membresía seleccionada no está disponible.']);
        }

        $fechaInicio = new DateTimeImmutable('today');
        $fechaFin = $fechaInicio->modify('+' . (int)$plan['Duracion'] . ' months');
        $stmtInscripcion = $db->prepare("
            INSERT INTO inscripciones (idCliente, idMembresia, fechaInicio, fechaFin, Estado)
            VALUES (:idCliente, :idMembresia, :fechaInicio, :fechaFin, 'Activo')
        ");
        $stmtInscripcion->execute([
            ':idCliente' => $idCliente,
            ':idMembresia' => (int)$plan['idMembresia'],
            ':fechaInicio' => $fechaInicio->format('Y-m-d'),
            ':fechaFin' => $fechaFin->format('Y-m-d'),
        ]);
        $idInscripcion = (int)$db->lastInsertId();

        $stmtPago = $db->prepare("
            INSERT INTO pagos (idCliente, idInscripcion, fechaPago, Valor, MetodoPago, Concepto)
            VALUES (:idCliente, :idInscripcion, CURRENT_DATE, :valor, :metodo, :concepto)
        ");
        $stmtPago->execute([
            ':idCliente' => $idCliente,
            ':idInscripcion' => $idInscripcion,
            ':valor' => $plan['Precio'],
            ':metodo' => $metodo,
            ':concepto' => 'Pago de prueba - Membresía ' . $plan['Nombre'],
        ]);
        $idPago = (int)$db->lastInsertId();
        $db->commit();

        responderCheckout(201, [
            'ok' => true,
            'pago' => [
                'id' => $idPago,
                'membresia' => $plan['Nombre'],
                'valor' => $plan['Precio'],
                'fechaFin' => $fechaFin->format('Y-m-d'),
            ],
            'message' => 'Compra aprobada en el entorno de pruebas. No se realizó ningún cobro real.',
        ]);
    }

    responderCheckout(404, ['ok' => false, 'message' => 'Acción de pago no válida.']);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Checkout simulado: ' . $e->getMessage());
    responderCheckout(500, ['ok' => false, 'message' => 'No se pudo completar la operación de pago de prueba.']);
}
