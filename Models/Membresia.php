<?php // Inicia el bloque PHP para el modelo y endpoint HTTP de membresías

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión a la base de datos una sola vez

class Membresia // Declara la clase modelo encargada de gestionar los planes de membresía en la base de datos
{ // Abre el cuerpo de la clase Membresia
    private PDO $conexion; // Almacena la instancia PDO de conexión activa a MySQL

    public function __construct() // Constructor que inicializa la conexión con la base de datos
    { // Abre el bloque del constructor
        $conexionDB = new conexion(); // Crea una instancia de la clase conexion
        $this->conexion = $conexionDB->conectar(); // Establece y guarda la conexión PDO activa
    } // Cierra el constructor

    public function asegurarPlanesBase(): void // Inserta los 3 planes predeterminados si la tabla membresias está vacía
    { // Abre asegurarPlanesBase
        $cantidad = (int)$this->conexion->query('SELECT COUNT(*) FROM membresias')->fetchColumn(); // Cuenta los registros existentes en membresias
        if ($cantidad > 0) { // Verifica si ya existen planes registrados
            return; // Sale sin insertar duplicados
        } // Cierra validación de cantidad

        $planesBase = [ // Define los planes iniciales por defecto del gimnasio
            ['Básico', 'Acceso al gimnasio y seguimiento estándar', 1, 80000.00], // Plan Básico mensual
            ['Pro', 'Entrenamiento personal y plan nutricional', 3, 230000.00], // Plan Pro trimestral
            ['Élite', 'Acceso VIP y sesiones personales', 12, 900000.00], // Plan Élite anual
        ]; // Cierra lista de planes base

        // Prepara la inserción SQL de cada plan base en estado Activo
        $stmt = $this->conexion->prepare("
            INSERT INTO membresias (Nombre, Descripcion, Duracion, Precio, Estado)
            VALUES (:nombre, :descripcion, :duracion, :precio, 'Activo')
        "); // Cierra preparación de INSERT
        foreach ($planesBase as [$nombre, $descripcion, $duracion, $precio]) { // Recorre cada plan predeterminado
            $stmt->execute([ // Ejecuta la inserción del plan actual
                ':nombre' => $nombre, // Enlaza el nombre del plan
                ':descripcion' => $descripcion, // Enlaza la descripción del plan
                ':duracion' => $duracion, // Enlaza la duración en meses
                ':precio' => $precio, // Enlaza el precio del plan
            ]); // Cierra ejecución del INSERT
        } // Cierra recorrido de planes base
    } // Cierra asegurarPlanesBase

    public function obtenerMembresias(): array // Consulta todos los planes junto con la cantidad de usuarios inscritos
    { // Abre obtenerMembresias
        $this->asegurarPlanesBase(); // Garantiza que existan planes iniciales si la tabla está vacía
        // Consulta cada membresía y cuenta los clientes distintos con inscripción activa en ese plan
        $sql = "
            SELECT
                m.idMembresia,
                m.Nombre,
                m.Descripcion,
                m.Duracion,
                m.Precio,
                m.Estado,
                COUNT(DISTINCT CASE WHEN i.Estado = 'Activo' THEN i.idCliente END) AS usuariosInscritos
            FROM membresias m
            LEFT JOIN inscripciones i ON i.idMembresia = m.idMembresia
            GROUP BY m.idMembresia, m.Nombre, m.Descripcion, m.Duracion, m.Precio, m.Estado
            ORDER BY m.idMembresia ASC
        "; // Cierra consulta SQL con conteo de inscritos
        $consulta = $this->conexion->prepare($sql); // Prepara la consulta SQL mediante PDO
        $consulta->execute(); // Ejecuta la consulta preparada en la base de datos
        $filas = $consulta->fetchAll(); // Obtiene todas las filas resultantes
        foreach ($filas as &$fila) { // Recorre cada registro para normalizar tipos numéricos
            $fila['idMembresia'] = (int)$fila['idMembresia']; // Convierte el ID a entero
            $fila['Duracion'] = (int)$fila['Duracion']; // Convierte la duración a entero
            $fila['Precio'] = (float)$fila['Precio']; // Convierte el precio a número flotante
            $fila['usuariosInscritos'] = (int)($fila['usuariosInscritos'] ?? 0); // Convierte el conteo de inscritos a entero
        } // Cierra normalización de filas
        unset($fila); // Libera la referencia del ciclo foreach
        return $filas; // Retorna el arreglo de membresías con usuarios inscritos
    } // Cierra obtenerMembresias

    public function obtenerPorId(int $id): ?array // Busca una membresía específica por su ID incluyendo usuarios inscritos
    { // Abre obtenerPorId
        // Consulta la membresía por su llave primaria junto con el total de inscritos activos
        $sql = "
            SELECT
                m.idMembresia,
                m.Nombre,
                m.Descripcion,
                m.Duracion,
                m.Precio,
                m.Estado,
                COUNT(DISTINCT CASE WHEN i.Estado = 'Activo' THEN i.idCliente END) AS usuariosInscritos
            FROM membresias m
            LEFT JOIN inscripciones i ON i.idMembresia = m.idMembresia
            WHERE m.idMembresia = :id
            GROUP BY m.idMembresia, m.Nombre, m.Descripcion, m.Duracion, m.Precio, m.Estado
            LIMIT 1
        "; // Cierra consulta SQL por ID
        $stmt = $this->conexion->prepare($sql); // Prepara la sentencia SQL
        $stmt->execute([':id' => $id]); // Ejecuta pasando el ID solicitado
        $fila = $stmt->fetch(); // Recupera la fila encontrada
        if (!$fila) { // Si no existe el plan con ese ID
            return null; // Retorna null
        } // Cierra verificación de existencia
        $fila['idMembresia'] = (int)$fila['idMembresia']; // Convierte ID a entero
        $fila['Duracion'] = (int)$fila['Duracion']; // Convierte duración a entero
        $fila['Precio'] = (float)$fila['Precio']; // Convierte precio a flotante
        $fila['usuariosInscritos'] = (int)($fila['usuariosInscritos'] ?? 0); // Convierte conteo de inscritos a entero
        return $fila; // Retorna la membresía encontrada
    } // Cierra obtenerPorId

    public function existeNombreDuplicado(string $nombre, ?int $excluirId = null): bool // Comprueba si ya existe otro plan con el mismo nombre (sin distinguir mayúsculas ni espacios)
    { // Abre existeNombreDuplicado
        $nombreNormalizado = mb_strtolower(trim($nombre), 'UTF-8'); // Normaliza el nombre a minúsculas sin espacios externos
        if ($excluirId !== null && $excluirId > 0) { // Cuando se edita un plan, excluye su propio ID de la búsqueda
            $stmt = $this->conexion->prepare(
                'SELECT COUNT(*) FROM membresias WHERE LOWER(TRIM(Nombre)) = :nombre AND idMembresia <> :excluirId'
            ); // Prepara conteo de duplicados excluyendo el registro actual
            $stmt->execute([':nombre' => $nombreNormalizado, ':excluirId' => $excluirId]); // Ejecuta la verificación
        } else { // Cuando se crea un plan nuevo, busca en toda la tabla
            $stmt = $this->conexion->prepare(
                'SELECT COUNT(*) FROM membresias WHERE LOWER(TRIM(Nombre)) = :nombre'
            ); // Prepara conteo de duplicados global
            $stmt->execute([':nombre' => $nombreNormalizado]); // Ejecuta la verificación
        } // Cierra condicional de exclusión
        return (int)$stmt->fetchColumn() > 0; // Retorna true si ya existe un plan con ese nombre
    } // Cierra existeNombreDuplicado

    public function crearMembresia(string $nombre, float $precio, string $descripcion, int $duracion = 1, string $estado = 'Activo'): array // Registra un nuevo plan validando datos y unicidad de nombre
    { // Abre crearMembresia
        $nombre = trim($nombre); // Limpia espacios externos del nombre
        $descripcion = trim($descripcion); // Limpia espacios externos de la descripción
        $estadoValido = ($estado === 'No Activo') ? 'No Activo' : 'Activo'; // Restringe el estado a los valores permitidos por el ENUM
        $duracionValida = $duracion > 0 ? $duracion : 1; // Asegura una duración mínima de 1 mes

        if ($nombre === '') { // Valida que el nombre no esté vacío
            throw new InvalidArgumentException('El nombre del plan es obligatorio.'); // Lanza error de validación
        } // Cierra validación de nombre
        if (mb_strlen($nombre, 'UTF-8') > 50) { // Valida el límite de 50 caracteres de la columna Nombre
            throw new InvalidArgumentException('El nombre del plan no puede superar los 50 caracteres.'); // Lanza error de longitud
        } // Cierra validación de longitud de nombre
        if ($precio < 0) { // Valida que el precio no sea negativo
            throw new InvalidArgumentException('El precio del plan debe ser un valor válido mayor o igual a 0.'); // Lanza error de precio
        } // Cierra validación de precio
        if ($descripcion === '') { // Valida que la descripción no esté vacía
            throw new InvalidArgumentException('La descripción del plan es obligatoria.'); // Lanza error de descripción
        } // Cierra validación de descripción
        if (mb_strlen($descripcion, 'UTF-8') > 250) { // Valida el límite de 250 caracteres de la columna Descripcion
            throw new InvalidArgumentException('La descripción no puede superar los 250 caracteres.'); // Lanza error de longitud
        } // Cierra validación de longitud de descripción
        if ($this->existeNombreDuplicado($nombre)) { // Impide crear dos planes con el mismo nombre
            throw new DomainException("Ya existe un plan de membresía con el nombre \"{$nombre}\". Elige un nombre diferente."); // Lanza error de conflicto por nombre duplicado
        } // Cierra validación de duplicado

        // Prepara la inserción SQL del nuevo plan de membresía
        $stmt = $this->conexion->prepare("
            INSERT INTO membresias (Nombre, Descripcion, Duracion, Precio, Estado)
            VALUES (:nombre, :descripcion, :duracion, :precio, :estado)
        "); // Cierra preparación del INSERT
        $stmt->execute([ // Ejecuta la inserción con los datos validados
            ':nombre' => $nombre, // Enlaza el nombre del plan
            ':descripcion' => $descripcion, // Enlaza la descripción
            ':duracion' => $duracionValida, // Enlaza la duración en meses
            ':precio' => $precio, // Enlaza el precio
            ':estado' => $estadoValido, // Enlaza el estado inicial
        ]); // Cierra ejecución del INSERT

        $nuevoId = (int)$this->conexion->lastInsertId(); // Obtiene el ID autogenerado del nuevo plan
        return $this->obtenerPorId($nuevoId) ?? [ // Devuelve el registro recién creado
            'idMembresia' => $nuevoId, // ID generado
            'Nombre' => $nombre, // Nombre del plan
            'Descripcion' => $descripcion, // Descripción del plan
            'Duracion' => $duracionValida, // Duración
            'Precio' => $precio, // Precio
            'Estado' => $estadoValido, // Estado
            'usuariosInscritos' => 0, // Usuarios inscritos iniciales en 0
        ]; // Cierra retorno del nuevo plan
    } // Cierra crearMembresia

    public function actualizarMembresia(int $id, string $nombre, float $precio, string $descripcion, ?int $duracion = null, ?string $estado = null): array // Actualiza un plan existente validando nombre único
    { // Abre actualizarMembresia
        $actual = $this->obtenerPorId($id); // Verifica que el plan a editar exista en la base de datos
        if (!$actual) { // Si no existe el plan indicado
            throw new RuntimeException('El plan de membresía especificado no existe.'); // Lanza error 404 lógico
        } // Cierra validación de existencia

        $nombre = trim($nombre); // Limpia espacios del nuevo nombre
        $descripcion = trim($descripcion); // Limpia espacios de la nueva descripción
        $duracionFinal = ($duracion !== null && $duracion > 0) ? $duracion : (int)$actual['Duracion']; // Conserva la duración actual si no se envió una nueva
        $estadoFinal = ($estado === 'Activo' || $estado === 'No Activo') ? $estado : (string)$actual['Estado']; // Conserva el estado actual si no se envió un estado válido

        if ($nombre === '') { // Valida que el nombre no esté vacío
            throw new InvalidArgumentException('El nombre del plan es obligatorio.'); // Lanza error de validación
        } // Cierra validación de nombre
        if (mb_strlen($nombre, 'UTF-8') > 50) { // Valida longitud máxima del nombre
            throw new InvalidArgumentException('El nombre del plan no puede superar los 50 caracteres.'); // Lanza error de longitud
        } // Cierra validación de longitud de nombre
        if ($precio < 0) { // Valida que el precio no sea negativo
            throw new InvalidArgumentException('El precio del plan debe ser un valor válido mayor o igual a 0.'); // Lanza error de precio
        } // Cierra validación de precio
        if ($descripcion === '') { // Valida que la descripción no esté vacía
            throw new InvalidArgumentException('La descripción del plan es obligatoria.'); // Lanza error de descripción
        } // Cierra validación de descripción
        if (mb_strlen($descripcion, 'UTF-8') > 250) { // Valida longitud máxima de la descripción
            throw new InvalidArgumentException('La descripción no puede superar los 250 caracteres.'); // Lanza error de longitud
        } // Cierra validación de longitud de descripción
        if ($this->existeNombreDuplicado($nombre, $id)) { // Impide renombrar un plan con un nombre ya ocupado por otro plan
            throw new DomainException("Ya existe otro plan de membresía llamado \"{$nombre}\". Usa un nombre distinto."); // Lanza error de nombre duplicado
        } // Cierra validación de duplicado

        // Prepara la sentencia SQL UPDATE para guardar los cambios del plan
        $stmt = $this->conexion->prepare("
            UPDATE membresias
            SET Nombre = :nombre,
                Descripcion = :descripcion,
                Duracion = :duracion,
                Precio = :precio,
                Estado = :estado
            WHERE idMembresia = :id
        "); // Cierra preparación del UPDATE
        $stmt->execute([ // Ejecuta la actualización en MySQL
            ':nombre' => $nombre, // Nuevo nombre del plan
            ':descripcion' => $descripcion, // Nueva descripción del plan
            ':duracion' => $duracionFinal, // Duración vigente
            ':precio' => $precio, // Nuevo precio
            ':estado' => $estadoFinal, // Estado vigente
            ':id' => $id, // ID del plan a actualizar
        ]); // Cierra ejecución del UPDATE

        return $this->obtenerPorId($id) ?? $actual; // Retorna el plan actualizado con su conteo de usuarios
    } // Cierra actualizarMembresia

    public function cambiarEstado(int $id, string $estado): array // Cambia únicamente el estado (Activo / No Activo) de un plan
    { // Abre cambiarEstado
        $actual = $this->obtenerPorId($id); // Busca el plan en la base de datos
        if (!$actual) { // Verifica si el plan existe
            throw new RuntimeException('El plan de membresía especificado no existe.'); // Lanza error si no se encuentra
        } // Cierra validación de existencia
        if ($estado !== 'Activo' && $estado !== 'No Activo') { // Valida que el estado pertenezca al ENUM de la tabla
            throw new InvalidArgumentException('El estado debe ser Activo o No Activo.'); // Lanza error de estado inválido
        } // Cierra validación de estado
        $stmt = $this->conexion->prepare('UPDATE membresias SET Estado = :estado WHERE idMembresia = :id'); // Prepara actualización del estado
        $stmt->execute([':estado' => $estado, ':id' => $id]); // Ejecuta el cambio de estado
        return $this->obtenerPorId($id) ?? $actual; // Devuelve el plan actualizado
    } // Cierra cambiarEstado
} // Cierra la clase Membresia

// Endpoint HTTP JSON cuando se invoca directamente desde MembreciasController.js
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Membresia.php' && isset($_GET['action'])) { // Verifica invocación directa con parámetro action
    ini_set('display_errors', '0'); // Oculta errores en pantalla para mantener respuestas JSON limpias
    error_reporting(E_ALL); // Activa el registro interno de errores
    session_start(); // Inicia o reanuda la sesión PHP del usuario autenticado
    header('Content-Type: application/json; charset=utf-8'); // Establece el tipo de respuesta JSON UTF-8

    $responder = static function (int $status, array $data): void { // Función auxiliar para responder JSON con código HTTP y salir
        http_response_code($status); // Asigna el código de estado HTTP
        echo json_encode($data, JSON_UNESCAPED_UNICODE); // Serializa la respuesta a JSON legible
        exit; // Finaliza la ejecución del script
    }; // Cierra $responder

    try { // Bloque principal para capturar excepciones de validación o BD
        $modelo = new Membresia(); // Instancia el modelo de membresías
        $action = (string)($_GET['action'] ?? ''); // Lee la acción solicitada por GET
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')); // Obtiene y normaliza el método HTTP
        $rolSesion = (string)($_SESSION['usuario_rol'] ?? ''); // Obtiene el rol del usuario en sesión

        $raw = file_get_contents('php://input'); // Lee el cuerpo crudo de la petición HTTP
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) // Verifica si el cuerpo es JSON válido
            ? json_decode($raw, true) // Decodifica JSON como arreglo asociativo
            : $_POST; // Respaldo con $_POST si no llegó JSON

        if ($action === 'listar' && $method === 'GET') { // Ruta GET para listar todos los planes con conteo de usuarios inscritos
            $planes = $modelo->obtenerMembresias(); // Consulta los planes en la base de datos
            $responder(200, [ // Devuelve respuesta HTTP 200 con el listado de membresías
                'ok' => true, // Indica operación exitosa
                'data' => $planes, // Arreglo bajo clave data
                'membresias' => $planes, // Arreglo bajo clave membresias para compatibilidad
            ]); // Cierra respuesta de listar
        } // Cierra ruta listar

        if ($action === 'details' && $method === 'GET') { // Ruta GET para consultar un plan específico por ID
            $id = (int)($_GET['id'] ?? 0); // Lee el ID de la membresía
            if ($id <= 0) { // Valida que el ID sea positivo
                $responder(400, ['ok' => false, 'message' => 'ID de membresía inválido.']); // Devuelve error 400
            } // Cierra validación de ID
            $plan = $modelo->obtenerPorId($id); // Busca el plan en la base de datos
            if (!$plan) { // Si el plan no existe
                $responder(404, ['ok' => false, 'message' => 'Membresía no encontrada.']); // Devuelve error 404
            } // Cierra verificación de existencia
            $responder(200, ['ok' => true, 'data' => $plan]); // Devuelve los datos del plan
        } // Cierra ruta details

        if ($action === 'create' && $method === 'POST') { // Ruta POST para que el Administrador cree un nuevo plan de membresía
            if (mb_strtolower(trim($rolSesion), 'UTF-8') !== 'administrador') { // Verifica que el usuario sea Administrador
                $responder(403, ['ok' => false, 'message' => 'Solo el Administrador puede crear planes de membresía.']); // Responde 403 si no tiene permisos
            } // Cierra verificación de rol Administrador
            $nombre = (string)($body['nombre'] ?? $body['Nombre'] ?? ''); // Extrae el nombre del plan
            $precioRaw = $body['precio'] ?? $body['Precio'] ?? null; // Extrae el precio enviado
            if ($precioRaw === null || $precioRaw === '' || !is_numeric($precioRaw)) { // Valida que el precio sea numérico
                $responder(400, ['ok' => false, 'message' => 'Ingresa un precio numérico válido para el plan.']); // Responde 400 si el precio no es válido
            } // Cierra validación de precio numérico
            $descripcion = (string)($body['descripcion'] ?? $body['Descripcion'] ?? ''); // Extrae la descripción del plan
            $duracion = isset($body['duracion']) ? (int)$body['duracion'] : (isset($body['Duracion']) ? (int)$body['Duracion'] : 1); // Extrae la duración o usa 1 mes por defecto
            $estado = (string)($body['estado'] ?? $body['Estado'] ?? 'Activo'); // Extrae el estado o usa Activo por defecto

            $creado = $modelo->crearMembresia($nombre, (float)$precioRaw, $descripcion, $duracion, $estado); // Crea el plan en la base de datos
            $responder(201, [ // Responde 201 Created con el nuevo plan registrado
                'ok' => true, // Indica éxito
                'data' => $creado, // Datos completos del plan recién creado
                'message' => "Plan \"{$creado['Nombre']}\" creado correctamente.", // Mensaje de confirmación
            ]); // Cierra respuesta de creación
        } // Cierra ruta create

        if ($action === 'edit' && $method === 'POST') { // Ruta POST para que el Administrador edite un plan existente
            if (mb_strtolower(trim($rolSesion), 'UTF-8') !== 'administrador') { // Verifica privilegios de Administrador
                $responder(403, ['ok' => false, 'message' => 'Solo el Administrador puede editar planes de membresía.']); // Responde 403 si no es Admin
            } // Cierra verificación de rol
            $id = (int)($_GET['id'] ?? $body['idMembresia'] ?? $body['id'] ?? 0); // Resuelve el ID del plan desde GET o cuerpo JSON
            if ($id <= 0) { // Valida que el ID sea válido
                $responder(400, ['ok' => false, 'message' => 'ID de plan inválido para editar.']); // Responde 400 si falta ID
            } // Cierra validación de ID
            $nombre = (string)($body['nombre'] ?? $body['Nombre'] ?? ''); // Extrae el nombre editado
            $precioRaw = $body['precio'] ?? $body['Precio'] ?? null; // Extrae el precio editado
            if ($precioRaw === null || $precioRaw === '' || !is_numeric($precioRaw)) { // Valida que el precio sea numérico
                $responder(400, ['ok' => false, 'message' => 'Ingresa un precio numérico válido para el plan.']); // Responde 400 por precio inválido
            } // Cierra validación de precio
            $descripcion = (string)($body['descripcion'] ?? $body['Descripcion'] ?? ''); // Extrae la descripción editada
            $duracion = isset($body['duracion']) ? (int)$body['duracion'] : (isset($body['Duracion']) ? (int)$body['Duracion'] : null); // Extrae duración si se envió
            $estado = isset($body['estado']) ? (string)$body['estado'] : (isset($body['Estado']) ? (string)$body['Estado'] : null); // Extrae estado si se envió

            $actualizado = $modelo->actualizarMembresia($id, $nombre, (float)$precioRaw, $descripcion, $duracion, $estado); // Guarda los cambios en la base de datos
            $responder(200, [ // Responde 200 OK con los datos actualizados
                'ok' => true, // Indica éxito
                'data' => $actualizado, // Registro actualizado del plan
                'message' => "Plan \"{$actualizado['Nombre']}\" actualizado correctamente.", // Mensaje de confirmación
            ]); // Cierra respuesta de edición
        } // Cierra ruta edit

        if ($action === 'cambiarEstado' && $method === 'POST') { // Ruta POST para activar o desactivar un plan rápidamente
            if (mb_strtolower(trim($rolSesion), 'UTF-8') !== 'administrador') { // Verifica que el rol sea Administrador
                $responder(403, ['ok' => false, 'message' => 'Solo el Administrador puede cambiar el estado de un plan.']); // Responde 403 si no es Admin
            } // Cierra verificación de rol
            $id = (int)($_GET['id'] ?? $body['idMembresia'] ?? $body['id'] ?? 0); // Obtiene el ID del plan
            $estado = (string)($body['estado'] ?? $body['Estado'] ?? ''); // Obtiene el nuevo estado solicitado
            if ($id <= 0) { // Valida ID positivo
                $responder(400, ['ok' => false, 'message' => 'ID de plan inválido.']); // Responde 400
            } // Cierra validación de ID
            $actualizado = $modelo->cambiarEstado($id, $estado); // Actualiza el estado en la base de datos
            $responder(200, [ // Responde 200 OK con el plan actualizado
                'ok' => true, // Indica éxito
                'data' => $actualizado, // Datos actualizados del plan
                'message' => "Estado del plan \"{$actualizado['Nombre']}\" actualizado a {$actualizado['Estado']}.", // Mensaje informativo
            ]); // Cierra respuesta de cambio de estado
        } // Cierra ruta cambiarEstado

        $responder(400, ['ok' => false, 'message' => 'Acción de membresía no reconocida.']); // Responde 400 si ninguna acción coincidió
    } catch (DomainException $e) { // Captura conflictos de negocio como nombre de plan duplicado
        $responder(409, ['ok' => false, 'duplicate' => true, 'message' => $e->getMessage()]); // Responde 409 Conflict con mensaje de advertencia claro
    } catch (InvalidArgumentException $e) { // Captura errores de validación de campos
        $responder(400, ['ok' => false, 'message' => $e->getMessage()]); // Responde 400 Bad Request
    } catch (RuntimeException $e) { // Captura errores de registro no encontrado
        $responder(404, ['ok' => false, 'message' => $e->getMessage()]); // Responde 404 Not Found
    } catch (Throwable $e) { // Captura cualquier error inesperado de servidor o base de datos
        $responder(500, ['ok' => false, 'message' => 'Error al gestionar membresías: ' . $e->getMessage()]); // Responde 500 Internal Server Error
    } // Cierra bloque try/catch principal
} // Cierra bloque del endpoint HTTP de Membresia.php
