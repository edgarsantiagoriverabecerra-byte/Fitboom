<?php // Inicia el modelo y endpoint HTTP para la moderación de registros nutricionales y alimentos de usuarios

require_once __DIR__ . '/../Config/Conexion.php'; // Carga la clase de conexión PDO a la base de datos

class Alimento // Modelo encargado de gestionar los registros nutricionales de usuarios en MySQL
{ // Apertura de la clase Alimento
    private PDO $conexion; // Instancia PDO de conexión activa

    public const CATEGORIAS_VALIDAS = ['Desayuno', 'Almuerzo', 'Cena', 'Snack']; // Categorías permitidas de comida

    public function __construct() // Constructor que inicializa la conexión y garantiza la tabla en MySQL
    { // Apertura del constructor
        $this->conexion = (new conexion())->conectar(); // Conecta con la base de datos fitboom
        $this->asegurarTabla(); // Crea la tabla registros_nutricionales si aún no existe
    } // Cierre del constructor

    public function asegurarTabla(): void // Crea la tabla registros_nutricionales e inserta datos base si está vacía
    { // Apertura de asegurarTabla
        // Crea la tabla dedicada para moderar los alimentos registrados por los usuarios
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
        "); // Fin de CREATE TABLE IF NOT EXISTS

        $total = (int)$this->conexion->query('SELECT COUNT(*) FROM registros_nutricionales')->fetchColumn(); // Cuenta los registros existentes
        if ($total > 0) { // Si ya hay registros guardados
            return; // No inserta datos iniciales duplicados
        } // Fin verificación de registros existentes

        // Obtiene hasta 3 usuarios reales (priorizando Clientes) para asociar los registros semilla iniciales
        $usuarios = $this->conexion->query("
            SELECT idUsuario
            FROM usuarios
            ORDER BY CASE WHEN LOWER(COALESCE(Rol, '')) LIKE '%cliente%' THEN 0 ELSE 1 END, idUsuario ASC
            LIMIT 3
        ")->fetchAll(PDO::FETCH_COLUMN); // Recupera los IDs de usuarios existentes

        if (empty($usuarios)) { // Si aún no hay usuarios registrados en la base de datos
            return; // Omite la siembra inicial
        } // Fin validación de usuarios

        $u1 = (int)$usuarios[0]; // Primer usuario disponible
        $u2 = (int)($usuarios[1] ?? $usuarios[0]); // Segundo usuario disponible o respaldo
        $u3 = (int)($usuarios[2] ?? $usuarios[0]); // Tercer usuario disponible o respaldo

        $semillas = [ // Registros nutricionales iniciales de ejemplo vinculados a usuarios reales
            [$u1, 'Avena con plátano y chía', '180 g', 312, 12.5, 58, 4.2, 'Desayuno'], // Semilla 1: desayuno del usuario 1
            [$u1, 'Pechuga de pollo a la plancha', '220 g', 284, 46, 0, 6.2, 'Almuerzo'], // Semilla 2: almuerzo del usuario 1
            [$u2, 'Salmón a la plancha con vegetales', '200 g', 340, 34, 8, 18.5, 'Cena'], // Semilla 3: cena del usuario 2
            [$u3, 'Yogur griego con frutos rojos', '150 g', 165, 14, 18, 3.5, 'Snack'], // Semilla 4: snack del usuario 3
        ]; // Fin listado semilla

        $stmt = $this->conexion->prepare("
            INSERT INTO registros_nutricionales
                (idUsuario, alimento, porcion, calorias, proteinas, carbohidratos, grasas, categoria)
            VALUES
                (:idUsuario, :alimento, :porcion, :calorias, :proteinas, :carbohidratos, :grasas, :categoria)
        "); // Prepara inserción de registros iniciales

        foreach ($semillas as [$idUsuario, $alimento, $porcion, $cal, $prot, $carbs, $grasas, $cat]) { // Recorre cada registro semilla
            $stmt->execute([ // Ejecuta la inserción
                ':idUsuario' => $idUsuario, // Enlaza el ID del usuario
                ':alimento' => $alimento, // Enlaza el nombre del alimento
                ':porcion' => $porcion, // Enlaza la porción
                ':calorias' => $cal, // Enlaza las calorías
                ':proteinas' => $prot, // Enlaza las proteínas
                ':carbohidratos' => $carbs, // Enlaza los carbohidratos
                ':grasas' => $grasas, // Enlaza las grasas
                ':categoria' => $cat, // Enlaza la categoría de comida
            ]); // Fin execute
        } // Fin recorrido de semillas
    } // Cierre de asegurarTabla

    private function formatearFila(array $fila): array // Normaliza tipos numéricos y calcula iniciales del usuario
    { // Apertura de formatearFila
        $nombreCompleto = trim((string)($fila['usuarioNombre'] ?? '')); // Nombre completo del usuario asociado
        if ($nombreCompleto === '') { // Respaldo si el usuario ya no existe
            $nombreCompleto = 'Usuario #' . (int)($fila['idUsuario'] ?? 0); // Etiqueta por ID
        } // Fin respaldo de nombre
        $partes = preg_split('/\s+/', $nombreCompleto) ?: []; // Divide palabras del nombre
        $iniciales = strtoupper( // Construye iniciales de 1 o 2 letras para el avatar
            mb_substr($partes[0] ?? 'U', 0, 1) . mb_substr($partes[1] ?? '', 0, 1) // Toma la primera letra de las dos primeras palabras
        ); // Fin cálculo de iniciales

        return [ // Devuelve el objeto estructurado listo para JSON
            'idRegistro' => (int)$fila['idRegistro'], // Identificador numérico del registro
            'idUsuario' => (int)$fila['idUsuario'], // Identificador numérico del usuario
            'usuarioNombre' => $nombreCompleto, // Nombre completo del usuario
            'usuarioCorreo' => (string)($fila['usuarioCorreo'] ?? ''), // Correo electrónico del usuario
            'usuarioRol' => (string)($fila['usuarioRol'] ?? 'Cliente'), // Rol del usuario asociado
            'usuarioIniciales' => $iniciales !== '' ? $iniciales : 'US', // Iniciales para el avatar con respaldo
            'alimento' => (string)$fila['alimento'], // Nombre del alimento registrado
            'porcion' => (string)($fila['porcion'] ?? '1 porción'), // Descripción de la porción
            'calorias' => round((float)$fila['calorias'], 2), // Calorías redondeadas a 2 decimales
            'proteinas' => round((float)$fila['proteinas'], 2), // Proteínas redondeadas a 2 decimales
            'carbohidratos' => round((float)$fila['carbohidratos'], 2), // Carbohidratos redondeados a 2 decimales
            'grasas' => round((float)$fila['grasas'], 2), // Grasas redondeadas a 2 decimales
            'categoria' => (string)$fila['categoria'], // Categoría de la comida
            'fechaRegistro' => (string)($fila['fechaRegistro'] ?? ''), // Fecha y hora de creación
            'fechaActualizacion' => (string)($fila['fechaActualizacion'] ?? ''), // Fecha y hora de última modificación
        ]; // Fin de retorno estructurado
    } // Cierre de formatearFila

    public function listar(): array // Lista todos los registros nutricionales con los datos del usuario asociado
    { // Apertura de listar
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
        "; // Consulta con JOIN a usuarios
        $filas = $this->conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC); // Ejecuta y obtiene todos los registros
        return array_map(fn($f) => $this->formatearFila($f), $filas); // Formatea cada registro
    } // Cierre de listar

    public function obtenerPorId(int $idRegistro): ?array // Obtiene un registro nutricional puntual por su ID
    { // Apertura de obtenerPorId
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
        "); // Prepara consulta por llave primaria
        $stmt->execute([':id' => $idRegistro]); // Ejecuta con el ID solicitado
        $fila = $stmt->fetch(PDO::FETCH_ASSOC); // Obtiene la fila resultante
        return $fila ? $this->formatearFila($fila) : null; // Retorna registro formateado o null
    } // Cierre de obtenerPorId

    public function listarUsuariosDisponibles(): array // Devuelve los usuarios registrados para asociar nuevos alimentos
    { // Apertura de listarUsuariosDisponibles
        $sql = "
            SELECT
                idUsuario,
                TRIM(CONCAT(COALESCE(Nombre, ''), ' ', COALESCE(Apellido, ''))) AS nombreCompleto,
                COALESCE(Correo, '') AS correo,
                COALESCE(Rol, 'Cliente') AS rol
            FROM usuarios
            ORDER BY CASE WHEN LOWER(COALESCE(Rol, '')) LIKE '%cliente%' THEN 0 ELSE 1 END, Nombre ASC, Apellido ASC
        "; // Prioriza clientes y ordena alfabéticamente
        $filas = $this->conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC); // Ejecuta la consulta
        foreach ($filas as &$f) { // Normaliza tipos
            $f['idUsuario'] = (int)$f['idUsuario']; // Convierte ID a entero
        } // Fin recorrido
        unset($f); // Libera referencia
        return $filas; // Retorna la lista de usuarios
    } // Cierre de listarUsuariosDisponibles

    private function validarDatos(array $datos): array // Valida y sanea los campos nutricionales antes de crear o editar
    { // Apertura de validarDatos
        $idUsuario = (int)($datos['idUsuario'] ?? 0); // ID del usuario asociado
        $alimento = trim((string)($datos['alimento'] ?? '')); // Nombre del alimento o plato
        $porcion = trim((string)($datos['porcion'] ?? '1 porción')); // Porción o gramaje
        if ($porcion === '') { // Respaldo si viene vacía
            $porcion = '1 porción'; // Valor por defecto
        } // Fin respaldo porción

        $calorias = isset($datos['calorias']) && is_numeric($datos['calorias']) ? (float)$datos['calorias'] : -1; // Calorías en kcal
        $proteinas = isset($datos['proteinas']) && is_numeric($datos['proteinas']) ? (float)$datos['proteinas'] : -1; // Proteínas en g
        $carbohidratos = isset($datos['carbohidratos']) && is_numeric($datos['carbohidratos']) ? (float)$datos['carbohidratos'] : -1; // Carbohidratos en g
        $grasas = isset($datos['grasas']) && is_numeric($datos['grasas']) ? (float)$datos['grasas'] : -1; // Grasas en g
        $categoria = trim((string)($datos['categoria'] ?? '')); // Categoría de comida

        if ($idUsuario <= 0) { // Exige seleccionar un usuario válido
            return ['ok' => false, 'code' => 422, 'message' => 'Debes seleccionar el usuario asociado al registro nutricional.']; // Retorna error de validación 422
        } // Fin validación de ID de usuario
        $checkUser = $this->conexion->prepare('SELECT idUsuario FROM usuarios WHERE idUsuario = :id LIMIT 1'); // Verifica que el usuario exista en BD
        $checkUser->execute([':id' => $idUsuario]); // Ejecuta la búsqueda del usuario por ID
        if (!$checkUser->fetch()) { // Comprueba si no se encontró el usuario
            return ['ok' => false, 'code' => 404, 'message' => 'El usuario seleccionado no existe en el sistema.']; // Retorna error 404 de usuario inexistente
        } // Fin comprobación de existencia del usuario
        if ($alimento === '' || mb_strlen($alimento) > 120) { // Valida longitud del nombre
            return ['ok' => false, 'code' => 422, 'message' => 'El nombre del alimento o plato es obligatorio (máximo 120 caracteres).']; // Retorna error por nombre inválido
        } // Fin validación de nombre del alimento
        if (mb_strlen($porcion) > 40) { // Valida longitud de la porción
            return ['ok' => false, 'code' => 422, 'message' => 'La porción no debe superar los 40 caracteres.']; // Retorna error por porción demasiado larga
        } // Fin validación de longitud de porción
        if ($calorias < 0 || $proteinas < 0 || $carbohidratos < 0 || $grasas < 0) { // Impide valores nutricionales negativos
            return ['ok' => false, 'code' => 422, 'message' => 'Calorías, proteínas, carbohidratos y grasas deben ser valores numéricos mayores o iguales a 0.']; // Retorna error por valores negativos o inválidos
        } // Fin validación de macronutrientes y calorías
        if (!in_array($categoria, self::CATEGORIAS_VALIDAS, true)) { // Valida que la categoría pertenezca al catálogo permitido
            return ['ok' => false, 'code' => 422, 'message' => 'Selecciona una categoría válida (Desayuno, Almuerzo, Cena o Snack).']; // Retorna error por categoría no permitida
        } // Fin validación de categoría

        return [ // Retorna los valores validados y listos para SQL
            'ok' => true, // Marca la validación como exitosa
            'idUsuario' => $idUsuario, // ID del usuario validado
            'alimento' => $alimento, // Nombre del alimento saneado
            'porcion' => $porcion, // Porción saneada
            'calorias' => round($calorias, 2), // Calorías redondeadas a 2 decimales
            'proteinas' => round($proteinas, 2), // Proteínas redondeadas a 2 decimales
            'carbohidratos' => round($carbohidratos, 2), // Carbohidratos redondeados a 2 decimales
            'grasas' => round($grasas, 2), // Grasas redondeadas a 2 decimales
            'categoria' => $categoria, // Categoría válida seleccionada
        ]; // Fin retorno validado
    } // Cierre de validarDatos

    public function crear(array $datos): array // Inserta un nuevo registro nutricional asociado a un usuario
    { // Apertura de crear
        $val = $this->validarDatos($datos); // Valida todos los campos
        if (!$val['ok']) { // Si falla alguna regla
            return $val; // Retorna el error con código HTTP
        } // Fin validación

        $stmt = $this->conexion->prepare("
            INSERT INTO registros_nutricionales
                (idUsuario, alimento, porcion, calorias, proteinas, carbohidratos, grasas, categoria)
            VALUES
                (:idUsuario, :alimento, :porcion, :calorias, :proteinas, :carbohidratos, :grasas, :categoria)
        "); // Prepara sentencia INSERT
        $stmt->execute([ // Ejecuta con parámetros seguros
            ':idUsuario' => $val['idUsuario'], // Asigna el ID del usuario
            ':alimento' => $val['alimento'], // Asigna el nombre del alimento
            ':porcion' => $val['porcion'], // Asigna la porción
            ':calorias' => $val['calorias'], // Asigna las calorías
            ':proteinas' => $val['proteinas'], // Asigna las proteínas
            ':carbohidratos' => $val['carbohidratos'], // Asigna los carbohidratos
            ':grasas' => $val['grasas'], // Asigna las grasas
            ':categoria' => $val['categoria'], // Asigna la categoría
        ]); // Fin INSERT

        $nuevoId = (int)$this->conexion->lastInsertId(); // Obtiene el ID recién creado
        return [ // Devuelve confirmación y el registro recién insertado
            'ok' => true, // Indica operación exitosa
            'code' => 201, // Código HTTP 201 Created
            'message' => 'Registro nutricional añadido correctamente.', // Mensaje de confirmación
            'data' => $this->obtenerPorId($nuevoId), // Devuelve el registro recién consultado
        ]; // Fin retorno crear
    } // Cierre de crear

    public function editar(int $idRegistro, array $datos): array // Actualiza un registro nutricional existente
    { // Apertura de editar
        if ($idRegistro <= 0 || !$this->obtenerPorId($idRegistro)) { // Comprueba existencia del registro
            return ['ok' => false, 'code' => 404, 'message' => 'El registro nutricional indicado no existe.']; // Retorna error 404 si no existe
        } // Fin verificación de existencia
        $val = $this->validarDatos($datos); // Valida los nuevos datos
        if (!$val['ok']) { // Comprueba si la validación falló
            return $val; // Retorna el error de validación
        } // Fin validación de datos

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
        "); // Prepara sentencia UPDATE
        $stmt->execute([ // Ejecuta actualización
            ':idUsuario' => $val['idUsuario'], // Actualiza el ID del usuario
            ':alimento' => $val['alimento'], // Actualiza el nombre del alimento
            ':porcion' => $val['porcion'], // Actualiza la porción
            ':calorias' => $val['calorias'], // Actualiza las calorías
            ':proteinas' => $val['proteinas'], // Actualiza las proteínas
            ':carbohidratos' => $val['carbohidratos'], // Actualiza los carbohidratos
            ':grasas' => $val['grasas'], // Actualiza las grasas
            ':categoria' => $val['categoria'], // Actualiza la categoría
            ':idRegistro' => $idRegistro, // Filtra por el ID del registro a editar
        ]); // Fin UPDATE

        return [ // Devuelve confirmación y el registro actualizado
            'ok' => true, // Indica actualización exitosa
            'code' => 200, // Código HTTP 200 OK
            'message' => 'Registro nutricional actualizado correctamente.', // Mensaje de confirmación
            'data' => $this->obtenerPorId($idRegistro), // Devuelve el registro actualizado
        ]; // Fin retorno editar
    } // Cierre de editar

    public function eliminar(int $idRegistro): array // Elimina un registro nutricional por su ID
    { // Apertura de eliminar
        $existente = $this->obtenerPorId($idRegistro); // Verifica si existe antes de borrar
        if ($idRegistro <= 0 || !$existente) { // Comprueba si el ID es inválido o inexistente
            return ['ok' => false, 'code' => 404, 'message' => 'El registro nutricional no existe o ya fue eliminado.']; // Retorna error 404
        } // Fin validación de registro a eliminar

        $stmt = $this->conexion->prepare('DELETE FROM registros_nutricionales WHERE idRegistro = :id'); // Prepara sentencia DELETE
        $stmt->execute([':id' => $idRegistro]); // Ejecuta el borrado

        return [ // Retorna confirmación del borrado
            'ok' => true, // Indica eliminación exitosa
            'code' => 200, // Código HTTP 200 OK
            'message' => 'Registro nutricional eliminado correctamente.', // Mensaje de confirmación
            'idRegistro' => $idRegistro, // Devuelve el ID eliminado
        ]; // Fin retorno eliminar
    } // Cierre de eliminar
} // Cierre de la clase Alimento

// Enrutador HTTP cuando Models/Alimento.php se invoca directamente desde el navegador/fetch
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) { // Verifica ejecución directa como endpoint
    if (session_status() === PHP_SESSION_NONE) { // Inicia sesión si no está activa
        session_start(); // Habilita $_SESSION
    } // Fin inicio de sesión

    header('Content-Type: application/json; charset=utf-8'); // Responde siempre en JSON UTF-8

    function responderAlimento(array $payload, int $status = 200): void // Helper para emitir JSON y finalizar
    { // Apertura de responderAlimento
        http_response_code($status); // Establece el código de estado HTTP
        echo json_encode($payload, JSON_UNESCAPED_UNICODE); // Serializa y envía la respuesta en JSON UTF-8
        exit; // Finaliza la ejecución del script
    } // Cierre de responderAlimento

    function exigirAdminAlimento(): void // Protege todas las operaciones para uso exclusivo del Administrador
    { // Apertura de exigirAdminAlimento
        $rol = strtolower((string)($_SESSION['usuario_rol'] ?? '')); // Lee el rol de la sesión
        if (empty($_SESSION['usuario_id']) || !str_contains($rol, 'admin')) { // Bloquea si no es administrador autenticado
            responderAlimento(['ok' => false, 'message' => 'Acceso restringido al rol Administrador.'], 403); // Responde con error 403 Prohibido
        } // Fin comprobación de rol administrador
    } // Cierre de exigirAdminAlimento

    $action = $_GET['action'] ?? 'listar'; // Acción solicitada por query string
    $input = json_decode(file_get_contents('php://input') ?: '[]', true); // Lee cuerpo JSON
    if (!is_array($input)) { // Garantiza un arreglo válido
        $input = []; // Inicializa arreglo vacío si el cuerpo no es JSON válido
    } // Fin saneamiento de entrada JSON

    try { // Bloque protegido para errores SQL o de runtime
        exigirAdminAlimento(); // Valida sesión de administrador
        $modelo = new Alimento(); // Instancia el modelo

        switch ($action) { // Enruta cada acción CRUD
            case 'listar': // Lista todos los registros nutricionales y los usuarios disponibles
                responderAlimento([ // Envía la respuesta con registros y usuarios
                    'ok' => true, // Indica consulta exitosa
                    'data' => $modelo->listar(), // Obtiene todos los registros nutricionales
                    'usuarios' => $modelo->listarUsuariosDisponibles(), // Obtiene la lista de usuarios disponibles
                ]); // Fin respuesta listar
                break; // Finaliza caso listar

            case 'crear': // Registra un nuevo alimento asociado a un usuario
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { // Exige método HTTP POST
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); // Responde con 405 Method Not Allowed
                } // Fin validación de método HTTP
                $res = $modelo->crear($input); // Crea el registro nutricional en BD
                responderAlimento($res, (int)($res['code'] ?? 200)); // Envía resultado con su código HTTP
                break; // Finaliza caso crear

            case 'editar': // Modifica los valores nutricionales, usuario o categoría de un registro existente
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { // Exige método HTTP POST
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); // Responde con 405 Method Not Allowed
                } // Fin validación de método HTTP
                $idRegistro = (int)($input['idRegistro'] ?? 0); // Extrae el ID del registro a editar
                $res = $modelo->editar($idRegistro, $input); // Ejecuta la actualización en el modelo
                responderAlimento($res, (int)($res['code'] ?? 200)); // Envía resultado con su código HTTP
                break; // Finaliza caso editar

            case 'eliminar': // Elimina un registro nutricional tras confirmación del administrador
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { // Exige método HTTP POST
                    responderAlimento(['ok' => false, 'message' => 'Método no permitido.'], 405); // Responde con 405 Method Not Allowed
                } // Fin validación de método HTTP
                $idRegistro = (int)($input['idRegistro'] ?? 0); // Extrae el ID del registro a eliminar
                $res = $modelo->eliminar($idRegistro); // Ejecuta la eliminación en el modelo
                responderAlimento($res, (int)($res['code'] ?? 200)); // Envía resultado con su código HTTP
                break; // Finaliza caso eliminar

            default: // Acción desconocida
                responderAlimento(['ok' => false, 'message' => 'Acción no válida en Alimento.php.'], 400); // Responde con error 400 Bad Request
        } // Fin switch de acciones
    } catch (Throwable $e) { // Captura cualquier excepción inesperada
        responderAlimento(['ok' => false, 'message' => 'Error interno en registros nutricionales: ' . $e->getMessage()], 500); // Responde con error 500
    } // Fin bloque try/catch
} // Fin enrutador HTTP directo
