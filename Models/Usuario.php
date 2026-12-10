<?php // Inicia el script PHP del modelo Usuario y su endpoint HTTP

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión a la base de datos

class Usuario // Define la clase modelo Usuario para gestionar usuarios en la BD
{ // Abre el cuerpo de la clase Usuario
    private $conexion; // Almacena la instancia PDO de conexión a la base de datos

    public int $idUsuario = 0; // Identificador único del usuario
    public string $nombre = ""; // Nombre del usuario
    public string $apellido = ""; // Apellido del usuario
    public string $correo = ""; // Correo electrónico del usuario
    public string $contraseña = ""; // Contraseña o hash de contraseña del usuario
    public string $rol = ""; // Rol asignado al usuario dentro del sistema
    public ?string $fotoRuta = null; // Ruta opcional de la foto de perfil del usuario
    public ?string $restriccionesAlimenticias = null; // Restricciones alimenticias opcionales del usuario
    public bool $activo = true; // Indica si la cuenta del usuario está activa

    public function __construct( // Constructor de la clase Usuario con valores por defecto
        int $idUsuario = 0, // Parámetro opcional para el ID del usuario
        string $nombre = "", // Parámetro opcional para el nombre
        string $apellido = "", // Parámetro opcional para el apellido
        string $correo = "", // Parámetro opcional para el correo electrónico
        string $contraseña = "", // Parámetro opcional para la contraseña
        string $rol = "", // Parámetro opcional para el rol
        ?string $fotoRuta = null, // Parámetro opcional para la ruta de la foto
        ?string $restriccionesAlimenticias = null, // Parámetro opcional para restricciones alimenticias
        bool $activo = true // Parámetro opcional para el estado activo
    ) { // Abre el bloque del constructor
        $conexionDB = new conexion(); // Crea una nueva instancia del gestor de conexión
        $this->conexion = $conexionDB->conectar(); // Establece y guarda la conexión PDO

        $this->idUsuario = $idUsuario; // Asigna el ID del usuario a la propiedad
        $this->nombre = $nombre; // Asigna el nombre a la propiedad
        $this->apellido = $apellido; // Asigna el apellido a la propiedad
        $this->correo = $correo; // Asigna el correo electrónico a la propiedad
        $this->contraseña = $contraseña; // Asigna la contraseña a la propiedad
        $this->rol = $rol; // Asigna el rol a la propiedad
        $this->fotoRuta = $fotoRuta; // Asigna la ruta de la foto a la propiedad
        $this->restriccionesAlimenticias = $restriccionesAlimenticias; // Asigna las restricciones alimenticias
        $this->activo = $activo; // Asigna el estado de actividad del usuario
    } // Cierra el constructor

    public function getConexion(): PDO // Devuelve la instancia PDO activa
    { // Abre el método getConexion
        return $this->conexion; // Retorna la conexión a la base de datos
    } // Cierra el método getConexion

    public function obtenerColumnas(string $tabla = 'usuarios'): array // Obtiene la lista de columnas de una tabla dada
    { // Abre el método obtenerColumnas
        $stmt = $this->conexion->prepare('SHOW TABLES LIKE :tabla'); // Prepara la consulta para verificar si la tabla existe
        $stmt->execute([':tabla' => $tabla]); // Ejecuta la consulta pasando el nombre de la tabla
        if (!$stmt->fetchColumn()) { // Comprueba si la tabla no existe en la base de datos
            return []; // Retorna un arreglo vacío si la tabla no existe
        } // Cierra la validación de existencia de tabla
        return $this->conexion->query("DESCRIBE `{$tabla}`")->fetchAll(PDO::FETCH_COLUMN); // Devuelve los nombres de todas las columnas de la tabla
    } // Cierra el método obtenerColumnas

    public function resolverColumna(array $columnas, array $candidatos): ?string // Busca el nombre real de una columna entre varios nombres candidatos
    { // Abre el método resolverColumna
        $mapaMinusculas = []; // Inicializa un mapa asociativo de columnas en minúsculas
        foreach ($columnas as $col) { // Recorre cada columna existente en la tabla
            $mapaMinusculas[mb_strtolower($col, 'UTF-8')] = $col; // Asocia el nombre en minúsculas con el nombre original
        } // Cierra el ciclo de construcción del mapa

        foreach ($candidatos as $candidato) { // Recorre los posibles nombres candidatos en orden de prioridad
            $clave = mb_strtolower($candidato, 'UTF-8'); // Convierte el nombre candidato a minúsculas UTF-8
            if (isset($mapaMinusculas[$clave])) { // Verifica si el candidato coincide con alguna columna existente
                return $mapaMinusculas[$clave]; // Retorna el nombre exacto de la columna encontrada
            } // Cierra la verificación de coincidencia
        } // Cierra el recorrido de candidatos
        return null; // Retorna null si ningún candidato coincidió
    } // Cierra el método resolverColumna

    public function obtenerUsuarios(): array // Obtiene todos los registros de la tabla usuarios
    { // Abre el método obtenerUsuarios
        $sql = "SELECT * FROM usuarios"; // Define la consulta SQL para seleccionar todos los usuarios
        $consulta = $this->conexion->prepare($sql); // Prepara la sentencia SQL
        $consulta->execute(); // Ejecuta la consulta preparada
        return $consulta->fetchAll(); // Retorna todos los usuarios encontrados
    } // Cierra el método obtenerUsuarios

    public function obtenerPorCorreo(string $correo): ?array // Busca un usuario por su correo electrónico
    { // Abre el método obtenerPorCorreo
        $cols = $this->obtenerColumnas('usuarios'); // Obtiene las columnas disponibles en la tabla usuarios
        $colCorreo = $this->resolverColumna($cols, ['correo', 'email']) ?? 'correo'; // Resuelve el nombre de la columna de correo

        $sql = "SELECT * FROM usuarios WHERE `{$colCorreo}` = :correo LIMIT 1"; // Define la consulta SQL para buscar por correo
        $consulta = $this->conexion->prepare($sql); // Prepara la consulta SQL
        $consulta->execute([':correo' => $correo]); // Ejecuta la consulta con el correo recibido
        $resultado = $consulta->fetch(); // Obtiene el primer registro coincidente
        return $resultado ?: null; // Retorna el usuario encontrado o null si no existe
    } // Cierra el método obtenerPorCorreo

    public function obtenerPorId(int $id): ?array // Busca un usuario por su identificador único
    { // Abre el método obtenerPorId
        $cols = $this->obtenerColumnas('usuarios'); // Obtiene las columnas disponibles en la tabla usuarios
        $colId = $this->resolverColumna($cols, ['idUsuario', 'id_usuario', 'id']) ?? 'idUsuario'; // Resuelve el nombre de la columna de ID

        $sql = "SELECT * FROM usuarios WHERE `{$colId}` = :id LIMIT 1"; // Define la consulta SQL para buscar por ID
        $consulta = $this->conexion->prepare($sql); // Prepara la consulta SQL
        $consulta->execute([':id' => $id]); // Ejecuta la consulta con el ID recibido
        $resultado = $consulta->fetch(); // Obtiene el registro encontrado
        return $resultado ?: null; // Retorna el usuario o null si no se halló
    } // Cierra el método obtenerPorId
} // Cierra la clase Usuario

// Endpoint HTTP cuando se llama directamente desde AccountController.js / UsuarioController.js
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Usuario.php' && isset($_GET['action'])) { // Verifica si el archivo fue invocado directamente con el parámetro action
    if ($_GET['action'] === 'fotoDefault') { // Comprueba si la acción solicitada es obtener la foto de perfil predeterminada
        $rutaFoto = __DIR__ . '/../images/perfiles/foto predeterminada.jpg'; // Construye la ruta física de la imagen predeterminada
        if (is_file($rutaFoto)) { // Verifica si el archivo de imagen existe en el disco
            header('Content-Type: image/jpeg'); // Establece la cabecera HTTP de tipo imagen JPEG
            header('Cache-Control: public, max-age=86400'); // Configura caché pública por 24 horas
            readfile($rutaFoto); // Envía el contenido binario de la imagen al navegador
            exit; // Finaliza la ejecución del script
        } // Cierra la verificación de archivo existente
        http_response_code(404); // Responde con código HTTP 404 si la imagen no existe
        exit; // Finaliza la ejecución del script
    } // Cierra el bloque de la acción fotoDefault

    ini_set('display_errors', '0'); // Oculta los errores en pantalla para no corromper las respuestas JSON
    error_reporting(E_ALL); // Activa el reporte interno de todos los niveles de error
    session_start(); // Inicia o reanuda la sesión PHP del usuario
    header('Content-Type: application/json; charset=utf-8'); // Establece que la respuesta será JSON en UTF-8

    $responder = static function (int $status, array $data): void { // Define una función auxiliar para emitir respuestas JSON y terminar
        http_response_code($status); // Establece el código de estado HTTP indicado
        echo json_encode($data, JSON_UNESCAPED_UNICODE); // Serializa y envía el arreglo en formato JSON sin escapar Unicode
        exit; // Detiene la ejecución después de responder
    }; // Cierra la definición de la función auxiliar $responder

    try { // Inicia bloque try para capturar excepciones de base de datos o ejecución
        $modelo = new Usuario(); // Instancia el modelo Usuario
        $db = $modelo->getConexion(); // Obtiene la conexión PDO activa
        $cols = $modelo->obtenerColumnas('usuarios'); // Obtiene la lista actual de columnas de la tabla usuarios

        // Asegurar columnas de perfil opcionales en usuarios
        $asegurarCol = static function (PDO $pdo, array &$columnas, string $nombreCol, string $definicion): void { // Función auxiliar que crea una columna si aún no existe
            foreach ($columnas as $c) { // Recorre las columnas actuales de la tabla
                if (mb_strtolower($c, 'UTF-8') === mb_strtolower($nombreCol, 'UTF-8')) { // Compara sin distinguir mayúsculas ni minúsculas
                    return; // Sale si la columna ya existe
                } // Cierra la comparación de existencia
            } // Cierra el ciclo de búsqueda
            try { // Intenta agregar la columna a la tabla
                $pdo->exec("ALTER TABLE usuarios ADD COLUMN `{$nombreCol}` {$definicion}"); // Ejecuta el ALTER TABLE para añadir la nueva columna
                $columnas[] = $nombreCol; // Registra la columna agregada en el arreglo de columnas
            } catch (Throwable $ignored) { // Ignora cualquier error si no es posible alterar la tabla
            } // Cierra el bloque catch silencioso
        }; // Cierra la función auxiliar $asegurarCol
        $asegurarCol($db, $cols, 'fotoRuta', 'VARCHAR(255) NULL'); // Asegura la columna fotoRuta
        $asegurarCol($db, $cols, 'documento', 'VARCHAR(30) NULL'); // Asegura la columna documento
        $asegurarCol($db, $cols, 'fechaNacimiento', 'DATE NULL'); // Asegura la columna fechaNacimiento
        $asegurarCol($db, $cols, 'genero', 'VARCHAR(30) NULL'); // Asegura la columna genero
        $asegurarCol($db, $cols, 'ciudad', 'VARCHAR(80) NULL'); // Asegura la columna ciudad
        $asegurarCol($db, $cols, 'direccion', 'VARCHAR(150) NULL'); // Asegura la columna direccion
        $asegurarCol($db, $cols, 'telefono', 'VARCHAR(30) NULL'); // Asegura la columna telefono
        $asegurarCol($db, $cols, 'restriccionesAlimenticias', 'TEXT NULL'); // Asegura la columna restriccionesAlimenticias
        $asegurarCol($db, $cols, 'restriccionesFisicas', 'TEXT NULL'); // Asegura la columna restriccionesFisicas

        $colId = $modelo->resolverColumna($cols, ['idUsuario', 'id_usuario', 'id']) ?? ($cols[0] ?? 'idUsuario'); // Resuelve la columna de identificador principal
        $colNombre = $modelo->resolverColumna($cols, ['nombre', 'nombres', 'nombreCompleto', 'nombre_completo', 'nombreUsuario', 'usuario']); // Resuelve la columna de nombre
        $colApellido = $modelo->resolverColumna($cols, ['apellido', 'apellidos']); // Resuelve la columna de apellido
        $colCorreo = $modelo->resolverColumna($cols, ['correo', 'correoElectronico', 'correo_electronico', 'email', 'mail']); // Resuelve la columna de correo electrónico
        $colPassword = $modelo->resolverColumna($cols, ['contraseña', 'contrasena', 'contrasenia', 'password', 'passwordHash', 'password_hash', 'clave', 'pass']); // Resuelve la columna de contraseña
        $colRol = $modelo->resolverColumna($cols, ['rol', 'tipoUsuario', 'tipo_usuario', 'perfil', 'idRol']); // Resuelve la columna de rol
        $colFoto = $modelo->resolverColumna($cols, ['fotoRuta', 'foto_ruta', 'foto', 'fotoUrl', 'imagen']); // Resuelve la columna de foto de perfil
        $colDocumento = $modelo->resolverColumna($cols, ['documento', 'cedula', 'numeroDocumento']); // Resuelve la columna de documento de identidad
        $colFechaNac = $modelo->resolverColumna($cols, ['fechaNacimiento', 'fecha_nacimiento']); // Resuelve la columna de fecha de nacimiento
        $colGenero = $modelo->resolverColumna($cols, ['genero', 'sexo']); // Resuelve la columna de género
        $colCiudad = $modelo->resolverColumna($cols, ['ciudad', 'ciudadResidencia']); // Resuelve la columna de ciudad
        $colDireccion = $modelo->resolverColumna($cols, ['direccion', 'domicilio']); // Resuelve la columna de dirección
        $colRestricciones = $modelo->resolverColumna($cols, ['restriccionesAlimenticias', 'restricciones_alimenticias', 'restricciones']); // Resuelve la columna de restricciones alimenticias
        $colRestriccionesFisicas = $modelo->resolverColumna($cols, ['restriccionesFisicas', 'restricciones_fisicas', 'condicionMedica']); // Resuelve la columna de restricciones físicas
        $colTelefono = $modelo->resolverColumna($cols, ['telefono', 'celular', 'tel']); // Resuelve la columna de teléfono
        $colActivo = $modelo->resolverColumna($cols, ['activo', 'estado']); // Resuelve la columna de estado activo

        $raw = file_get_contents('php://input'); // Lee el cuerpo crudo de la petición HTTP
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) // Verifica si el cuerpo contiene un JSON válido en forma de arreglo
            ? json_decode($raw, true) // Decodifica el cuerpo JSON como arreglo asociativo
            : $_POST; // En caso contrario utiliza los datos recibidos en $_POST

        $action = $_GET['action'] ?? ''; // Obtiene la acción solicitada por parámetro GET
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; // Obtiene el método HTTP de la petición actual

        if ($action === 'registro' && $method === 'POST') { // Procesa el registro de un nuevo usuario vía POST
            $nombreInput = trim((string)($body['nombre'] ?? '')); // Obtiene y limpia el nombre enviado
            $apellidoInput = trim((string)($body['apellido'] ?? '')); // Obtiene y limpia el apellido enviado
            $nombreCompleto = trim($nombreInput . ' ' . $apellidoInput); // Construye el nombre completo concatenando nombre y apellido
            $correo = trim((string)($body['correo'] ?? $body['email'] ?? '')); // Obtiene y limpia el correo electrónico
            $password = (string)($body['password'] ?? $body['contrasena'] ?? ''); // Obtiene la contraseña ingresada
            $passwordConfirm = (string)($body['password_confirmation'] ?? $body['confirmarContrasena'] ?? $password); // Obtiene la confirmación de contraseña
            $telefono = trim((string)($body['telefono'] ?? '')); // Obtiene y limpia el número de teléfono
            $documento = trim((string)($body['documento'] ?? '')); // Obtiene y limpia el documento de identidad
            $fechaNacimiento = trim((string)($body['fechaNacimiento'] ?? '')); // Obtiene y limpia la fecha de nacimiento
            $genero = trim((string)($body['genero'] ?? '')); // Obtiene y limpia el género
            $ciudad = trim((string)($body['ciudad'] ?? '')); // Obtiene y limpia la ciudad
            $direccion = trim((string)($body['direccion'] ?? '')); // Obtiene y limpia la dirección
            $objetivo = trim((string)($body['objetivo'] ?? '')); // Obtiene y limpia el objetivo físico
            $plan = trim((string)($body['plan'] ?? '')); // Obtiene y limpia el plan o membresía elegida
            $programa = trim((string)($body['programa'] ?? '')); // Obtiene y limpia el programa de interés
            $mensaje = trim((string)($body['mensaje'] ?? '')); // Obtiene y limpia el mensaje adicional
            $origen = trim((string)($body['origen'] ?? 'registro')); // Identifica el origen del formulario de registro

            if ($nombreCompleto === '' || $correo === '' || $password === '') { // Valida que los campos obligatorios no estén vacíos
                $responder(400, ['ok' => false, 'message' => 'Nombre, correo y contraseña son obligatorios.']); // Devuelve error 400 por campos faltantes
            } // Cierra la validación de campos obligatorios
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // Valida el formato del correo electrónico
                $responder(400, ['ok' => false, 'message' => 'El correo electrónico no es válido.']); // Devuelve error 400 si el correo es inválido
            } // Cierra la validación de formato de correo
            if (strlen($password) < 6) { // Verifica la longitud mínima de la contraseña
                $responder(400, ['ok' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']); // Devuelve error 400 por contraseña corta
            } // Cierra la validación de longitud de contraseña
            if ($password !== $passwordConfirm) { // Comprueba que la contraseña y su confirmación coincidan
                $responder(400, ['ok' => false, 'message' => 'Las contraseñas no coinciden.']); // Devuelve error 400 si no coinciden
            } // Cierra la validación de coincidencia de contraseñas
            if (!$colCorreo || !$colPassword) { // Verifica que existan las columnas de correo y contraseña en la tabla
                $responder(500, [ // Devuelve error 500 si faltan columnas esenciales
                    'ok' => false, // Indica fallo en la operación
                    'message' => 'Columnas encontradas en usuarios: [' . implode(', ', $cols) . ']. No se detectó columna de correo o contraseña.', // Detalla las columnas detectadas
                ]); // Cierra el arreglo de respuesta 500
            } // Cierra la validación de columnas críticas

            $usuarioExistente = $modelo->obtenerPorCorreo($correo); // Busca si ya existe una cuenta con ese correo
            if ($usuarioExistente) { // Evalúa si el correo ya está registrado
                $hashExistente = (string)($usuarioExistente[$colPassword] ?? ''); // Obtiene la contraseña almacenada del usuario existente
                $passValidaExistente = password_verify($password, $hashExistente) || hash_equals($hashExistente, $password); // Verifica la contraseña como hash o texto plano
                if ($origen === 'contacto' && $programa !== '' && $passValidaExistente) { // Permite crear una nueva solicitud si proviene de contacto y la clave coincide
                    require_once __DIR__ . '/Solicitud.php'; // Carga el modelo Solicitud
                    $solModel = new Solicitud(); // Instancia el modelo Solicitud
                    $textoNota = trim(($objetivo !== '' ? "Objetivo: {$objetivo}. " : '') . ($plan !== '' ? "Plan: {$plan}. " : '') . $mensaje); // Compone la nota descriptiva de la solicitud
                    $resSol = $solModel->crearSolicitud([ // Crea la nueva solicitud de programa
                        'nombre' => $nombreCompleto, // Asigna el nombre del solicitante
                        'correo' => $correo, // Asigna el correo del solicitante
                        'telefono' => $telefono !== '' ? $telefono : 'Sin teléfono', // Asigna el teléfono o un texto por defecto
                        'programa' => $programa, // Asigna el programa elegido
                        'mensaje' => $textoNota, // Asigna el detalle compilado
                    ]); // Cierra el arreglo de datos de la solicitud
                    $destTexto = implode(' y ', $resSol['destinatarios']); // Formatea la lista de destinatarios notificados
                    $responder(200, [ // Responde con éxito indicando que el usuario ya estaba registrado
                        'ok' => true, // Marca la operación como exitosa
                        'yaRegistrado' => true, // Indica que la cuenta ya existía previamente
                        'idSolicitud' => $resSol['idSolicitud'], // Devuelve el ID de la solicitud creada
                        'destinatarios' => $resSol['destinatarios'], // Devuelve los destinatarios notificados
                        'message' => "Tu cuenta ya estaba registrada. Se envió tu nueva solicitud para \"{$programa}\" y se notificó a {$destTexto}.", // Mensaje informativo para el usuario
                    ]); // Cierra la respuesta HTTP 200
                } // Cierra el caso especial de usuario existente desde contacto
                $responder(409, ['ok' => false, 'message' => 'Ya existe una cuenta registrada con ese correo.']); // Devuelve error 409 de conflicto por correo duplicado
            } // Cierra el manejo de correo ya registrado

            if ($apellidoInput !== '') { // Comprueba si el apellido fue enviado de forma separada
                $nombre = $nombreInput; // Conserva el nombre ingresado
                $apellido = $apellidoInput; // Conserva el apellido ingresado
            } else { // Si no llegó apellido separado, divide el nombre completo
                $partes = preg_split('/\s+/', $nombreCompleto, 2); // Divide el nombre completo en máximo dos partes por espacios
                $nombre = $partes[0] ?? $nombreCompleto; // Toma la primera palabra como nombre
                $apellido = $partes[1] ?? ''; // Toma el resto como apellido
            } // Cierra la separación de nombre y apellido

            // Asegurar que la columna de contraseña soporte el hash de 60+ caracteres
            $colPassInfo = $db->query("SHOW COLUMNS FROM usuarios LIKE " . $db->quote($colPassword))->fetch(); // Consulta los metadatos de la columna contraseña
            $tipoColPass = (string)($colPassInfo['Type'] ?? ''); // Extrae la definición del tipo de dato de la columna
            $maxLenPass = 255; // Asume inicialmente una longitud máxima de 255 caracteres
            if (preg_match('/\((\d+)\)/', $tipoColPass, $m)) { // Extrae la longitud numérica si está definida en el tipo SQL
                $maxLenPass = (int)$m[1]; // Convierte la longitud detectada a entero
            } // Cierra la extracción de longitud
            if ($maxLenPass > 0 && $maxLenPass < 60) { // Verifica si la columna es demasiado corta para un hash bcrypt
                try { // Intenta ampliar el tamaño de la columna
                    $db->exec("ALTER TABLE usuarios MODIFY COLUMN `{$colPassword}` VARCHAR(255) NOT NULL"); // Modifica la columna a VARCHAR(255)
                    $maxLenPass = 255; // Actualiza la longitud máxima disponible
                } catch (Throwable $ignored) { // Captura errores si no hay permisos para alterar la tabla
                    // Si no se pudo alterar la tabla, se respeta el límite actual
                } // Cierra el bloque catch
            } // Cierra la ampliación de la columna de contraseña

            $valorPassword = ($maxLenPass >= 60) // Decide si almacenar la contraseña hasheada o recortada según capacidad
                ? password_hash($password, PASSWORD_DEFAULT) // Genera un hash seguro con el algoritmo por defecto de PHP
                : mb_substr($password, 0, $maxLenPass, 'UTF-8'); // Recorta la contraseña al máximo soportado si la columna no pudo ampliarse

            $campos = []; // Inicializa el arreglo de nombres de columnas para el INSERT
            $valores = []; // Inicializa el arreglo de parámetros enlazados para el INSERT
            if ($colNombre) { // Si existe columna de nombre en la tabla
                $campos[] = "`{$colNombre}`"; // Agrega la columna de nombre al INSERT
                $valores[':nombre'] = $colApellido ? $nombre : $nombreCompleto; // Usa solo nombre o nombre completo según exista columna apellido
            } // Cierra la asignación de nombre
            if ($colApellido) { // Si existe columna de apellido en la tabla
                $campos[] = "`{$colApellido}`"; // Agrega la columna de apellido al INSERT
                $valores[':apellido'] = $apellido; // Asigna el valor del apellido
            } // Cierra la asignación de apellido
            $campos[] = "`{$colCorreo}`"; // Agrega la columna de correo al INSERT
            $valores[':correo'] = $correo; // Asigna el correo electrónico
            $campos[] = "`{$colPassword}`"; // Agrega la columna de contraseña al INSERT
            $valores[':password'] = $valorPassword; // Asigna la contraseña procesada
            if ($colRol) { // Si existe columna de rol en la tabla
                $campos[] = "`{$colRol}`"; // Agrega la columna de rol al INSERT
                $valores[':rol'] = 'Cliente'; // Asigna el rol por defecto Cliente
            } // Cierra la asignación de rol
            if ($colTelefono && $telefono !== '') { // Si existe columna de teléfono y se proporcionó valor
                $campos[] = "`{$colTelefono}`"; // Agrega la columna de teléfono al INSERT
                $valores[':telefono'] = $telefono; // Asigna el valor del teléfono
            } // Cierra la asignación de teléfono
            if ($colDocumento && $documento !== '') { // Si existe columna de documento y se proporcionó valor
                $campos[] = "`{$colDocumento}`"; // Agrega la columna de documento al INSERT
                $valores[':documento'] = $documento; // Asigna el número de documento
            } // Cierra la asignación de documento
            if ($colFechaNac && $fechaNacimiento !== '') { // Si existe columna de fecha de nacimiento y se proporcionó valor
                $campos[] = "`{$colFechaNac}`"; // Agrega la columna de fecha de nacimiento al INSERT
                $valores[':fechaNacimiento'] = $fechaNacimiento; // Asigna la fecha de nacimiento
            } // Cierra la asignación de fecha de nacimiento
            if ($colGenero && $genero !== '') { // Si existe columna de género y se proporcionó valor
                $campos[] = "`{$colGenero}`"; // Agrega la columna de género al INSERT
                $valores[':genero'] = $genero; // Asigna el género
            } // Cierra la asignación de género
            if ($colCiudad && $ciudad !== '') { // Si existe columna de ciudad y se proporcionó valor
                $campos[] = "`{$colCiudad}`"; // Agrega la columna de ciudad al INSERT
                $valores[':ciudad'] = $ciudad; // Asigna la ciudad
            } // Cierra la asignación de ciudad
            if ($colDireccion && $direccion !== '') { // Si existe columna de dirección y se proporcionó valor
                $campos[] = "`{$colDireccion}`"; // Agrega la columna de dirección al INSERT
                $valores[':direccion'] = $direccion; // Asigna la dirección
            } // Cierra la asignación de dirección
            if ($colActivo) { // Si existe columna de estado activo en la tabla
                $campos[] = "`{$colActivo}`"; // Agrega la columna de activo al INSERT
                $valores[':activo'] = 1; // Activa el usuario con valor 1
            } // Cierra la asignación de estado activo

            // Asegurar que clientes.Telefono y clientes.Direccion soporten valores completos
            try { // Intenta ampliar las columnas Telefono y Direccion en la tabla clientes
                $db->exec("ALTER TABLE clientes MODIFY COLUMN Telefono VARCHAR(30) NULL"); // Amplía la columna Telefono en clientes
                $db->exec("ALTER TABLE clientes MODIFY COLUMN Direccion VARCHAR(150) NULL"); // Amplía la columna Direccion en clientes
            } catch (Throwable $ignored) { // Ignora errores si la tabla o columnas difieren
            } // Cierra el bloque catch silencioso

            $db->beginTransaction(); // Inicia una transacción para insertar usuario y cliente de forma atómica
            $sql = "INSERT INTO usuarios (" . implode(', ', $campos) . ") VALUES (" . implode(', ', array_keys($valores)) . ")"; // Construye la sentencia SQL INSERT para usuarios
            $db->prepare($sql)->execute($valores); // Prepara y ejecuta la inserción en usuarios
            $nuevoId = (int)$db->lastInsertId(); // Obtiene el ID autoincremental recién generado

            $colsClientes = $modelo->obtenerColumnas('clientes'); // Obtiene las columnas de la tabla clientes si existe
            if (!empty($colsClientes)) { // Comprueba si la tabla clientes está disponible
                $cCampos = []; // Inicializa el arreglo de columnas para insertar en clientes
                $cValores = []; // Inicializa el arreglo de parámetros para clientes
                $cColUsuario = $modelo->resolverColumna($colsClientes, ['idUsuario', 'id_usuario', 'usuario_id']); // Resuelve la columna FK de usuario en clientes
                $cColNombre = $modelo->resolverColumna($colsClientes, ['nombre', 'nombreCompleto']); // Resuelve la columna de nombre en clientes
                $cColCorreo = $modelo->resolverColumna($colsClientes, ['correo', 'email']); // Resuelve la columna de correo en clientes
                $cColTelefono = $modelo->resolverColumna($colsClientes, ['telefono', 'celular']); // Resuelve la columna de teléfono en clientes
                $cColDocumento = $modelo->resolverColumna($colsClientes, ['documento', 'cedula', 'numeroDocumento']); // Resuelve la columna de documento en clientes
                $cColFechaNac = $modelo->resolverColumna($colsClientes, ['fechaNacimiento', 'fecha_nacimiento']); // Resuelve la columna de fecha de nacimiento en clientes
                $cColGenero = $modelo->resolverColumna($colsClientes, ['genero', 'sexo']); // Resuelve la columna de género en clientes
                $cColCiudad = $modelo->resolverColumna($colsClientes, ['ciudad', 'ciudadResidencia']); // Resuelve la columna de ciudad en clientes
                $cColDireccion = $modelo->resolverColumna($colsClientes, ['direccion', 'domicilio']); // Resuelve la columna de dirección en clientes
                $cColObjetivo = $modelo->resolverColumna($colsClientes, ['objetivo', 'objetivoPrincipal']); // Resuelve la columna de objetivo en clientes

                if ($cColUsuario) { // Si existe columna de relación con usuario
                    $cCampos[] = "`{$cColUsuario}`"; // Agrega la columna de ID de usuario
                    $cValores[':idUsuario'] = $nuevoId; // Vincula el ID del nuevo usuario
                } // Cierra la asignación de ID de usuario en clientes
                if ($cColNombre) { // Si existe columna de nombre en clientes
                    $cCampos[] = "`{$cColNombre}`"; // Agrega la columna de nombre
                    $cValores[':nombre'] = $nombreCompleto; // Asigna el nombre completo
                } // Cierra la asignación de nombre en clientes
                if ($cColCorreo) { // Si existe columna de correo en clientes
                    $cCampos[] = "`{$cColCorreo}`"; // Agrega la columna de correo
                    $cValores[':correo'] = $correo; // Asigna el correo electrónico
                } // Cierra la asignación de correo en clientes
                if ($cColTelefono && $telefono !== '') { // Si existe columna de teléfono y hay valor
                    $cCampos[] = "`{$cColTelefono}`"; // Agrega la columna de teléfono
                    $cValores[':telefono'] = $telefono; // Asigna el teléfono
                } // Cierra la asignación de teléfono en clientes
                if ($cColDocumento && $documento !== '') { // Si existe columna de documento y hay valor
                    $cCampos[] = "`{$cColDocumento}`"; // Agrega la columna de documento
                    $cValores[':documento'] = $documento; // Asigna el documento
                } // Cierra la asignación de documento en clientes
                if ($cColFechaNac && $fechaNacimiento !== '') { // Si existe columna de fecha de nacimiento y hay valor
                    $cCampos[] = "`{$cColFechaNac}`"; // Agrega la columna de fecha de nacimiento
                    $cValores[':fechaNacimiento'] = $fechaNacimiento; // Asigna la fecha de nacimiento
                } // Cierra la asignación de fecha de nacimiento en clientes
                if ($cColGenero && $genero !== '') { // Si existe columna de género y hay valor
                    $cCampos[] = "`{$cColGenero}`"; // Agrega la columna de género
                    $cValores[':genero'] = $genero; // Asigna el género
                } // Cierra la asignación de género en clientes
                if ($cColCiudad && $ciudad !== '') { // Si existe columna de ciudad y hay valor
                    $cCampos[] = "`{$cColCiudad}`"; // Agrega la columna de ciudad
                    $cValores[':ciudad'] = $ciudad; // Asigna la ciudad
                } // Cierra la asignación de ciudad en clientes
                if ($cColDireccion && $direccion !== '') { // Si existe columna de dirección y hay valor
                    $cCampos[] = "`{$cColDireccion}`"; // Agrega la columna de dirección
                    $cValores[':direccion'] = $direccion; // Asigna la dirección
                } // Cierra la asignación de dirección en clientes
                if ($cColObjetivo && $objetivo !== '') { // Si existe columna de objetivo y hay valor
                    $cCampos[] = "`{$cColObjetivo}`"; // Agrega la columna de objetivo
                    $cValores[':objetivo'] = $objetivo; // Asigna el objetivo
                } // Cierra la asignación de objetivo en clientes
                if (!empty($cCampos)) { // Verifica que haya al menos un campo para insertar en clientes
                    $sqlCli = "INSERT INTO clientes (" . implode(', ', $cCampos) . ") VALUES (" . implode(', ', array_keys($cValores)) . ")"; // Construye la consulta INSERT para clientes
                    $db->prepare($sqlCli)->execute($cValores); // Ejecuta la inserción del registro en clientes
                } // Cierra la inserción condicional en clientes
            } // Cierra el bloque de la tabla clientes
            $db->commit(); // Confirma definitivamente la transacción en la base de datos

            $_SESSION['usuario_id'] = $nuevoId; // Guarda el ID del usuario recién registrado en la sesión
            $_SESSION['usuario_nombre'] = $nombreCompleto; // Guarda el nombre completo en la sesión
            $_SESSION['usuario_rol'] = 'Cliente'; // Guarda el rol Cliente en la sesión

            // Si seleccionó un programa de interés, crear automáticamente la solicitud y notificaciones
            $resSolicitud = null; // Inicializa la variable de respuesta de la solicitud
            $msgNotif = ''; // Inicializa el texto adicional de notificación
            if ($programa !== '') { // Comprueba si el usuario eligió un programa al registrarse
                try { // Inicia bloque protegido para crear la solicitud sin afectar el registro
                    require_once __DIR__ . '/Solicitud.php'; // Carga el modelo Solicitud
                    $solModel = new Solicitud(); // Instancia el modelo Solicitud
                    $partesNota = []; // Inicializa un arreglo para armar los detalles de la solicitud
                    if ($objetivo !== '') $partesNota[] = "Objetivo: {$objetivo}"; // Añade el objetivo si fue ingresado
                    if ($plan !== '') $partesNota[] = "Membresía: {$plan}"; // Añade la membresía si fue seleccionada
                    if ($mensaje !== '') $partesNota[] = $mensaje; // Añade el mensaje personalizado si existe
                    $resSolicitud = $solModel->crearSolicitud([ // Crea la solicitud asociada al nuevo usuario
                        'nombre' => $nombreCompleto, // Nombre del nuevo cliente
                        'correo' => $correo, // Correo del nuevo cliente
                        'telefono' => $telefono !== '' ? $telefono : 'Sin teléfono', // Teléfono o valor por defecto
                        'programa' => $programa, // Programa seleccionado
                        'mensaje' => implode(' · ', $partesNota), // Une las partes de la nota con separador visual
                    ]); // Cierra el arreglo enviado a crearSolicitud
                    $destTexto = implode(' y ', $resSolicitud['destinatarios']); // Une los destinatarios notificados en una cadena
                    $msgNotif = " Además, tu solicitud para \"{$programa}\" fue notificada a {$destTexto}."; // Construye el mensaje de confirmación de notificación
                } catch (Throwable $ignored) { // Captura errores en la notificación sin revertir el registro
                    // El registro del usuario ya se completó con éxito
                } // Cierra el bloque catch
            } // Cierra la creación automática de solicitud

            $responder(201, [ // Emite respuesta HTTP 201 de recurso creado
                'ok' => true, // Indica que el registro fue exitoso
                'message' => "¡Registro exitoso! Bienvenido a FITBOOM, {$nombreCompleto}.{$msgNotif}", // Mensaje de bienvenida y estado de solicitud
                'idSolicitud' => $resSolicitud['idSolicitud'] ?? null, // ID de la solicitud creada o null
                'destinatarios' => $resSolicitud['destinatarios'] ?? [], // Lista de destinatarios notificados o arreglo vacío
                'usuario' => [ // Objeto con los datos principales del usuario creado
                    'id' => $nuevoId, // ID del nuevo usuario
                    'nombre' => $nombreCompleto, // Nombre completo del usuario
                    'correo' => $correo, // Correo electrónico registrado
                    'rol' => 'Cliente', // Rol asignado al usuario
                    'plan' => $plan, // Plan seleccionado
                    'programa' => $programa, // Programa de interés seleccionado
                ], // Cierra el subarreglo usuario
                'redirectUrl' => '/Views/Cliente/Index.html', // Ruta de redirección al panel del cliente
            ]); // Cierra la respuesta HTTP 201
        } // Cierra la acción registro

        if ($action === 'login' && $method === 'POST') { // Procesa el inicio de sesión de un usuario vía POST
            $correo = trim((string)($body['correo'] ?? $body['email'] ?? '')); // Obtiene y limpia el correo enviado
            $contrasena = (string)($body['contrasena'] ?? $body['password'] ?? ''); // Obtiene la contraseña enviada
            if ($correo === '' || $contrasena === '') { // Valida que ambos campos hayan sido proporcionados
                $responder(400, ['ok' => false, 'message' => 'Por favor ingresa correo y contraseña.']); // Responde con error 400 si faltan credenciales
            } // Cierra la validación de campos vacíos
            $usuario = $modelo->obtenerPorCorreo($correo); // Busca al usuario por su correo en la base de datos
            $hashGuardado = (string)($usuario[$colPassword] ?? ''); // Recupera la contraseña almacenada en el registro
            if (!$usuario || (!password_verify($contrasena, $hashGuardado) && !hash_equals($hashGuardado, $contrasena))) { // Comprueba existencia del usuario y validez de contraseña (hash o texto plano)
                $responder(401, ['ok' => false, 'message' => 'Usuario o contraseña incorrectos.']); // Responde con error 401 si las credenciales son inválidas
            } // Cierra la validación de credenciales

            $idUsuario = (int)$usuario[$colId]; // Extrae y convierte a entero el ID del usuario autenticado
            $nombreUsuario = trim(($usuario[$colNombre] ?? '') . ' ' . ($colApellido ? ($usuario[$colApellido] ?? '') : '')); // Compone el nombre completo del usuario
            $rolUsuario = $colRol ? ($usuario[$colRol] ?? 'Cliente') : 'Cliente'; // Obtiene el rol del usuario o Cliente por defecto
            $fotoUsuario = $colFoto ? ($usuario[$colFoto] ?? null) : null; // Obtiene la ruta de foto de perfil si existe

            $_SESSION['usuario_id'] = $idUsuario; // Almacena el ID del usuario en la sesión PHP
            $_SESSION['usuario_nombre'] = $nombreUsuario ?: 'Usuario'; // Almacena el nombre del usuario en la sesión
            $_SESSION['usuario_rol'] = $rolUsuario; // Almacena el rol del usuario en la sesión

            $responder(200, [ // Devuelve respuesta HTTP 200 de autenticación exitosa
                'ok' => true, // Indica que el login fue exitoso
                'message' => 'Inicio de sesión exitoso.', // Mensaje de confirmación
                'usuario' => [ // Datos públicos del usuario autenticado
                    'id' => $idUsuario, // ID del usuario
                    'nombre' => $nombreUsuario ?: 'Usuario', // Nombre del usuario o respaldo genérico
                    'correo' => $usuario[$colCorreo], // Correo electrónico del usuario
                    'rol' => $rolUsuario, // Rol del usuario
                    'fotoRuta' => $fotoUsuario, // Ruta de la foto de perfil
                ], // Cierra el arreglo de datos del usuario
            ]); // Cierra la respuesta HTTP 200
        } // Cierra la acción login

        if ($action === 'perfil') { // Gestiona la consulta (GET) y actualización (POST) del perfil del usuario
            $idUsuario = $_SESSION['usuario_id'] ?? null; // Obtiene el ID del usuario desde la sesión activa
            if (!$idUsuario) { // Verifica si no hay sesión iniciada
                $responder(401, ['ok' => false, 'message' => 'Sesión no iniciada.']); // Responde con error 401 de no autorizado
            } // Cierra la verificación de sesión
            if ($method === 'GET') { // Maneja la obtención de datos del perfil
                $usuario = $modelo->obtenerPorId((int)$idUsuario); // Consulta el usuario en la base de datos por su ID
                if (!$usuario) { // Verifica si el usuario ya no existe
                    $responder(404, ['ok' => false, 'message' => 'Usuario no encontrado.']); // Responde con error 404
                } // Cierra la verificación de usuario encontrado
                $nombresVal = $colNombre ? trim((string)($usuario[$colNombre] ?? '')) : ''; // Extrae y limpia el valor de nombres
                $apellidosVal = $colApellido ? trim((string)($usuario[$colApellido] ?? '')) : ''; // Extrae y limpia el valor de apellidos
                $nombreCompletoPerfil = trim($nombresVal . ' ' . $apellidosVal); // Construye el nombre completo para el perfil
                $correoVal = $colCorreo ? (string)($usuario[$colCorreo] ?? '') : ''; // Extrae el correo del usuario
                $rolPerfil = $colRol ? ($usuario[$colRol] ?? 'Cliente') : 'Cliente'; // Extrae el rol del usuario
                $esCliente = mb_strtolower(trim((string)$rolPerfil), 'UTF-8') === 'cliente'; // Determina si el usuario tiene rol de cliente

                $docVal = $colDocumento ? (string)($usuario[$colDocumento] ?? '') : ''; // Extrae el documento desde la tabla usuarios
                $fechaNacVal = $colFechaNac ? (string)($usuario[$colFechaNac] ?? '') : ''; // Extrae la fecha de nacimiento desde usuarios
                $generoVal = $colGenero ? (string)($usuario[$colGenero] ?? '') : ''; // Extrae el género desde usuarios
                $ciudadVal = $colCiudad ? (string)($usuario[$colCiudad] ?? '') : ''; // Extrae la ciudad desde usuarios
                $direccionVal = $colDireccion ? (string)($usuario[$colDireccion] ?? '') : ''; // Extrae la dirección desde usuarios
                $telefonoVal = $colTelefono ? (string)($usuario[$colTelefono] ?? '') : ''; // Extrae el teléfono desde usuarios

                // Respaldo desde tablas clientes / entrenadores / nutricionistas si faltan campos
                try { // Intenta completar datos faltantes desde las tablas específicas por rol
                    if ($esCliente) { // Si el usuario es cliente, consulta la tabla clientes
                        $stC = $db->prepare("SELECT Documento, Telefono, fechaNacimiento, Genero, Direccion FROM clientes WHERE idUsuario = :id LIMIT 1"); // Prepara consulta a la tabla clientes
                        $stC->execute([':id' => (int)$idUsuario]); // Ejecuta la consulta con el ID del usuario
                        if ($rc = $stC->fetch()) { // Si se encontró registro en clientes
                            if ($docVal === '') $docVal = (string)($rc['Documento'] ?? ''); // Rellena documento si estaba vacío
                            if ($telefonoVal === '') $telefonoVal = (string)($rc['Telefono'] ?? ''); // Rellena teléfono si estaba vacío
                            if ($fechaNacVal === '') $fechaNacVal = (string)($rc['fechaNacimiento'] ?? ''); // Rellena fecha de nacimiento si estaba vacía
                            if ($generoVal === '') $generoVal = (string)($rc['Genero'] ?? ''); // Rellena género si estaba vacío
                            if ($direccionVal === '') $direccionVal = (string)($rc['Direccion'] ?? ''); // Rellena dirección si estaba vacía
                        } // Cierra la lectura del registro de cliente
                    } elseif (stripos((string)$rolPerfil, 'entrenador') !== false && $correoVal !== '') { // Si el rol corresponde a entrenador y hay correo
                        $stE = $db->prepare("SELECT Documento, Telefono FROM entrenadores WHERE LOWER(Correo) = LOWER(:c) LIMIT 1"); // Prepara consulta a la tabla entrenadores
                        $stE->execute([':c' => $correoVal]); // Ejecuta buscando por correo sin distinguir mayúsculas
                        if ($re = $stE->fetch()) { // Si existe registro en entrenadores
                            if ($docVal === '') $docVal = (string)($re['Documento'] ?? ''); // Rellena documento si estaba vacío
                            if ($telefonoVal === '') $telefonoVal = (string)($re['Telefono'] ?? ''); // Rellena teléfono si estaba vacío
                        } // Cierra la lectura del registro de entrenador
                    } elseif (stripos((string)$rolPerfil, 'nutricion') !== false && $correoVal !== '') { // Si el rol corresponde a nutricionista y hay correo
                        $stN = $db->prepare("SELECT Documento, Telefono FROM nutricionistas WHERE LOWER(Correo) = LOWER(:c) LIMIT 1"); // Prepara consulta a la tabla nutricionistas
                        $stN->execute([':c' => $correoVal]); // Ejecuta buscando por correo sin distinguir mayúsculas
                        if ($rn = $stN->fetch()) { // Si existe registro en nutricionistas
                            if ($docVal === '') $docVal = (string)($rn['Documento'] ?? ''); // Rellena documento si estaba vacío
                            if ($telefonoVal === '') $telefonoVal = (string)($rn['Telefono'] ?? ''); // Rellena teléfono si estaba vacío
                        } // Cierra la lectura del registro de nutricionista
                    } // Cierra las consultas de respaldo por rol
                } catch (Throwable $ignored) { // Ignora errores si alguna tabla auxiliar no existe o tiene esquema distinto
                } // Cierra el bloque catch silencioso

                $responder(200, [ // Responde HTTP 200 con toda la información del perfil
                    'ok' => true, // Indica que la consulta del perfil fue exitosa
                    'perfil' => [ // Arreglo asociativo con los datos del perfil
                        'id' => (int)$usuario[$colId], // ID del usuario
                        'nombre' => $nombreCompletoPerfil ?: 'Usuario', // Nombre completo o respaldo genérico
                        'nombres' => $nombresVal, // Nombres del usuario
                        'apellidos' => $apellidosVal, // Apellidos del usuario
                        'correo' => $correoVal, // Correo electrónico
                        'rol' => $rolPerfil, // Rol asignado
                        'documento' => $docVal, // Número de documento
                        'fechaNacimiento' => $fechaNacVal, // Fecha de nacimiento
                        'genero' => $generoVal, // Género
                        'ciudad' => $ciudadVal, // Ciudad de residencia
                        'direccion' => $direccionVal, // Dirección de domicilio
                        'telefono' => $telefonoVal, // Número de teléfono
                        'fotoRuta' => $colFoto ? ($usuario[$colFoto] ?? null) : null, // Ruta de la foto de perfil
                        'restriccionesAlimenticias' => ($esCliente && $colRestricciones) ? ($usuario[$colRestricciones] ?? '') : '', // Restricciones alimenticias solo para clientes
                        'restriccionesFisicas' => ($esCliente && $colRestriccionesFisicas) ? ($usuario[$colRestriccionesFisicas] ?? '') : '', // Restricciones físicas solo para clientes
                    ], // Cierra el subarreglo perfil
                ]); // Cierra la respuesta HTTP 200
            } // Cierra el método GET de perfil
            if ($method === 'POST') { // Maneja la actualización de los datos personales del perfil
                $usuarioActual = $modelo->obtenerPorId((int)$idUsuario); // Obtiene los datos actuales del usuario en la BD
                $rolActual = $colRol ? ($usuarioActual[$colRol] ?? 'Cliente') : 'Cliente'; // Obtiene el rol actual del usuario
                $esCliente = mb_strtolower(trim((string)$rolActual), 'UTF-8') === 'cliente'; // Verifica si el usuario actual es cliente

                $nombresPost = trim((string)($_POST['nombres'] ?? '')); // Lee y limpia el campo nombres enviado por POST
                $apellidosPost = trim((string)($_POST['apellidos'] ?? '')); // Lee y limpia el campo apellidos enviado por POST
                $nombreCompleto = trim((string)($_POST['nombre'] ?? '')); // Lee y limpia el campo nombre completo enviado por POST
                if ($nombresPost !== '' || $apellidosPost !== '') { // Si se enviaron nombres o apellidos por separado
                    $nombreCompleto = trim($nombresPost . ' ' . $apellidosPost); // Reconstruye el nombre completo uniendo ambos
                } // Cierra la composición del nombre completo

                $sets = []; // Inicializa el arreglo de asignaciones SQL SET para el UPDATE
                $params = [':id' => $idUsuario]; // Inicializa los parámetros de la consulta con el ID del usuario
                if ($colNombre && $nombreCompleto !== '') { // Si existe columna nombre y se proporcionó un nombre válido
                    if ($colApellido) { // Verifica si la tabla guarda nombre y apellido en columnas separadas
                        if ($nombresPost !== '' || $apellidosPost !== '') { // Si llegaron nombres o apellidos separados
                            $sets[] = "`{$colNombre}` = :nombre"; // Añade asignación SQL para el nombre
                            $params[':nombre'] = $nombresPost !== '' ? $nombresPost : $nombreCompleto; // Enlaza el valor de nombre
                            $sets[] = "`{$colApellido}` = :apellido"; // Añade asignación SQL para el apellido
                            $params[':apellido'] = $apellidosPost; // Enlaza el valor de apellido
                        } else { // Si solo llegó el nombre completo en un campo
                            $partes = preg_split('/\s+/', $nombreCompleto, 2); // Divide el nombre completo en máximo dos partes
                            $sets[] = "`{$colNombre}` = :nombre"; // Añade asignación SQL para el nombre
                            $params[':nombre'] = $partes[0] ?? $nombreCompleto; // Asigna la primera palabra como nombre
                            $sets[] = "`{$colApellido}` = :apellido"; // Añade asignación SQL para el apellido
                            $params[':apellido'] = $partes[1] ?? ''; // Asigna el resto como apellido
                        } // Cierra la rama de separación de nombre y apellido
                    } else { // Si la tabla solo tiene una columna para el nombre completo
                        $sets[] = "`{$colNombre}` = :nombre"; // Añade asignación SQL para el nombre completo
                        $params[':nombre'] = $nombreCompleto; // Enlaza el nombre completo
                    } // Cierra la comprobación de columna apellido
                    $_SESSION['usuario_nombre'] = $nombreCompleto; // Actualiza el nombre guardado en la sesión activa
                } // Cierra la actualización del nombre

                if ($colDocumento && array_key_exists('documento', $_POST)) { // Si existe columna documento y llegó en el formulario
                    $sets[] = "`{$colDocumento}` = :documento"; // Añade asignación SQL para documento
                    $params[':documento'] = trim((string)$_POST['documento']) !== '' ? trim((string)$_POST['documento']) : null; // Enlaza el documento o null si quedó vacío
                } // Cierra la actualización de documento
                if ($colFechaNac && array_key_exists('fechaNacimiento', $_POST)) { // Si existe columna fecha de nacimiento y llegó en POST
                    $fn = trim((string)$_POST['fechaNacimiento']); // Limpia la fecha recibida
                    $sets[] = "`{$colFechaNac}` = :fechaNacimiento"; // Añade asignación SQL para fecha de nacimiento
                    $params[':fechaNacimiento'] = $fn !== '' ? $fn : null; // Enlaza la fecha o null si está vacía
                } // Cierra la actualización de fecha de nacimiento
                if ($colGenero && array_key_exists('genero', $_POST)) { // Si existe columna género y llegó en POST
                    $gn = trim((string)$_POST['genero']); // Limpia el valor del género
                    $sets[] = "`{$colGenero}` = :genero"; // Añade asignación SQL para género
                    $params[':genero'] = $gn !== '' ? $gn : null; // Enlaza el género o null si está vacío
                } // Cierra la actualización de género
                if ($colCiudad && array_key_exists('ciudad', $_POST)) { // Si existe columna ciudad y llegó en POST
                    $cd = trim((string)$_POST['ciudad']); // Limpia el valor de la ciudad
                    $sets[] = "`{$colCiudad}` = :ciudad"; // Añade asignación SQL para ciudad
                    $params[':ciudad'] = $cd !== '' ? $cd : null; // Enlaza la ciudad o null si está vacía
                } // Cierra la actualización de ciudad
                if ($colDireccion && array_key_exists('direccion', $_POST)) { // Si existe columna dirección y llegó en POST
                    $dr = trim((string)$_POST['direccion']); // Limpia el valor de la dirección
                    $sets[] = "`{$colDireccion}` = :direccion"; // Añade asignación SQL para dirección
                    $params[':direccion'] = $dr !== '' ? $dr : null; // Enlaza la dirección o null si está vacía
                } // Cierra la actualización de dirección
                if ($colTelefono && array_key_exists('telefono', $_POST)) { // Si existe columna teléfono y llegó en POST
                    $tl = trim((string)$_POST['telefono']); // Limpia el valor del teléfono
                    $sets[] = "`{$colTelefono}` = :telefono"; // Añade asignación SQL para teléfono
                    $params[':telefono'] = $tl !== '' ? $tl : null; // Enlaza el teléfono o null si está vacío
                } // Cierra la actualización de teléfono
                if ($colCorreo && array_key_exists('correo', $_POST)) { // Si existe columna correo y llegó en POST
                    $cr = trim((string)$_POST['correo']); // Limpia el correo recibido
                    if ($cr !== '' && filter_var($cr, FILTER_VALIDATE_EMAIL)) { // Valida que el correo no esté vacío y tenga formato válido
                        $sets[] = "`{$colCorreo}` = :correo"; // Añade asignación SQL para correo
                        $params[':correo'] = $cr; // Enlaza el nuevo correo
                    } // Cierra la validación de correo válido
                } // Cierra la actualización de correo

                if ($esCliente && $colRestricciones && array_key_exists('restriccionesAlimenticias', $_POST)) { // Permite actualizar restricciones alimenticias solo a clientes
                    $sets[] = "`{$colRestricciones}` = :restricciones"; // Añade asignación SQL para restricciones alimenticias
                    $params[':restricciones'] = trim((string)$_POST['restriccionesAlimenticias']); // Enlaza el texto limpio de restricciones alimenticias
                } // Cierra la actualización de restricciones alimenticias
                if ($esCliente && $colRestriccionesFisicas && array_key_exists('restriccionesFisicas', $_POST)) { // Permite actualizar restricciones físicas solo a clientes
                    $sets[] = "`{$colRestriccionesFisicas}` = :restriccionesFisicas"; // Añade asignación SQL para restricciones físicas
                    $params[':restriccionesFisicas'] = trim((string)$_POST['restriccionesFisicas']); // Enlaza el texto limpio de restricciones físicas
                } // Cierra la actualización de restricciones físicas

                $fotoRuta = $colFoto ? ($usuarioActual[$colFoto] ?? null) : null; // Conserva la ruta actual de la foto de perfil
                $quitarFoto = !empty($_POST['quitarFoto']) && $_POST['quitarFoto'] === '1'; // Verifica si el usuario solicitó eliminar su foto de perfil

                if ($quitarFoto && $colFoto) { // Si solicitó quitar foto y existe la columna
                    $sets[] = "`{$colFoto}` = NULL"; // Establece la columna de foto a NULL en la base de datos
                    $fotoRuta = null; // Limpia la variable de ruta de foto para la respuesta
                } elseif (!empty($_FILES['fotoArchivo']['tmp_name'])) { // Si se subió un nuevo archivo de imagen de perfil
                    $dirDestino = __DIR__ . '/../images/perfiles/'; // Define el directorio destino donde se guardarán las fotos
                    if (!is_dir($dirDestino)) { // Comprueba si el directorio destino aún no existe
                        mkdir($dirDestino, 0775, true); // Crea el directorio recursivamente con permisos 0775
                    } // Cierra la creación del directorio
                    $ext = pathinfo($_FILES['fotoArchivo']['name'], PATHINFO_EXTENSION) ?: 'jpg'; // Obtiene la extensión del archivo o usa jpg por defecto
                    $nombreArchivo = 'perfil_' . $idUsuario . '_' . time() . '.' . $ext; // Genera un nombre único para la imagen con ID y marca de tiempo
                    if (move_uploaded_file($_FILES['fotoArchivo']['tmp_name'], $dirDestino . $nombreArchivo)) { // Mueve el archivo temporal al directorio definitivo
                        $fotoRuta = '../../images/perfiles/' . $nombreArchivo; // Guarda la ruta relativa accesible desde las vistas
                        if ($colFoto) { // Si existe la columna de foto en la tabla usuarios
                            $sets[] = "`{$colFoto}` = :foto"; // Añade asignación SQL para la ruta de la foto
                            $params[':foto'] = $fotoRuta; // Enlaza la nueva ruta de la foto
                        } // Cierra la asignación de la nueva foto
                    } // Cierra la validación de movimiento exitoso del archivo
                } // Cierra la gestión de carga o eliminación de foto

                if (!empty($sets)) { // Si hay al menos un campo modificado para guardar
                    $db->prepare("UPDATE usuarios SET " . implode(', ', $sets) . " WHERE `{$colId}` = :id")->execute($params); // Ejecuta la actualización en la tabla usuarios
                } // Cierra la ejecución condicional del UPDATE
                $responder(200, [ // Responde HTTP 200 confirmando la actualización del perfil
                    'ok' => true, // Indica éxito en la operación
                    'fotoRuta' => $fotoRuta, // Devuelve la ruta vigente de la foto de perfil
                    'message' => 'Datos personales actualizados correctamente.', // Mensaje de confirmación al usuario
                ]); // Cierra la respuesta HTTP 200
            } // Cierra el método POST de perfil
        } // Cierra la acción perfil

        if ($action === 'cambiarContrasena' && $method === 'POST') { // Procesa el cambio de contraseña del usuario autenticado
            $idUsuario = $_SESSION['usuario_id'] ?? null; // Obtiene el ID del usuario desde la sesión
            if (!$idUsuario) { // Verifica si la sesión está activa
                $responder(401, ['ok' => false, 'message' => 'Sesión no iniciada.']); // Responde con error 401 si no hay sesión
            } // Cierra la verificación de sesión
            $actual = (string)($body['contrasenaActual'] ?? ''); // Lee la contraseña actual proporcionada
            $nueva = (string)($body['nuevaContrasena'] ?? ''); // Lee la nueva contraseña deseada
            $usuario = $modelo->obtenerPorId((int)$idUsuario); // Obtiene el registro del usuario en la base de datos
            $hashGuardado = (string)($usuario[$colPassword] ?? ''); // Extrae la contraseña almacenada actualmente
            if (!$usuario || (!password_verify($actual, $hashGuardado) && !hash_equals($hashGuardado, $actual))) { // Verifica que el usuario exista y la contraseña actual sea correcta
                $responder(400, ['ok' => false, 'message' => 'La contraseña actual no es correcta.']); // Responde con error 400 si la contraseña actual no coincide
            } // Cierra la verificación de contraseña actual
            $db->prepare("UPDATE usuarios SET `{$colPassword}` = :pass WHERE `{$colId}` = :id") // Prepara la actualización de la nueva contraseña
                ->execute([':pass' => password_hash($nueva, PASSWORD_DEFAULT), ':id' => $idUsuario]); // Ejecuta el UPDATE guardando la nueva contraseña hasheada
            $responder(200, ['ok' => true, 'message' => 'Contraseña actualizada correctamente.']); // Responde HTTP 200 confirmando el cambio
        } // Cierra la acción cambiarContrasena

        if ($action === 'solicitarRestablecimiento' && $method === 'POST') { // Genera un código temporal de 6 dígitos para restablecer la contraseña olvidada
            $correo = trim((string)($body['correo'] ?? $body['email'] ?? '')); // Extrae y limpia el correo electrónico ingresado
            if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) { // Valida que el correo tenga formato válido
                $responder(400, ['ok' => false, 'message' => 'Ingresa un correo electrónico válido.']); // Responde error 400 si el correo es inválido
            } // Cierra validación de correo

            $usuario = $modelo->obtenerPorCorreo($correo); // Busca la cuenta asociada al correo en la tabla usuarios
            if (!$usuario) { // Si no existe ninguna cuenta registrada con ese correo
                $responder(404, ['ok' => false, 'message' => 'No encontramos ninguna cuenta registrada con ese correo electrónico.']); // Responde error 404
            } // Cierra validación de existencia del usuario

            // Crea la tabla password_resets automáticamente si aún no existe en la base de datos
            $db->exec("
                CREATE TABLE IF NOT EXISTS password_resets (
                    idReset INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    idUsuario INT UNSIGNED NOT NULL,
                    correo VARCHAR(120) NOT NULL,
                    codigo VARCHAR(10) NOT NULL,
                    expiraEn DATETIME NOT NULL,
                    usado TINYINT(1) NOT NULL DEFAULT 0,
                    fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_reset_correo (correo),
                    INDEX idx_reset_codigo (codigo)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            "); // Cierra creación automática de password_resets

            $idUsuarioReset = (int)($usuario[$colId] ?? 0); // Obtiene el ID del usuario encontrado
            $db->prepare('UPDATE password_resets SET usado = 1 WHERE correo = :correo AND usado = 0') // Invalida códigos anteriores pendientes del mismo correo
                ->execute([':correo' => $correo]); // Ejecuta la invalidación previa

            $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); // Genera un código numérico aleatorio de 6 dígitos
            $expiraEn = date('Y-m-d H:i:s', time() + 900); // Define expiración de 15 minutos (900 segundos)

            // Inserta el nuevo código de restablecimiento en la tabla password_resets
            $db->prepare("
                INSERT INTO password_resets (idUsuario, correo, codigo, expiraEn, usado)
                VALUES (:idUsuario, :correo, :codigo, :expiraEn, 0)
            ")->execute([ // Ejecuta el INSERT con los datos del token
                ':idUsuario' => $idUsuarioReset, // ID del usuario solicitante
                ':correo' => $correo, // Correo electrónico verificado
                ':codigo' => $codigo, // Código temporal de 6 dígitos
                ':expiraEn' => $expiraEn, // Fecha y hora límite de validez
            ]); // Cierra inserción del código

            $responder(200, [ // Responde HTTP 200 entregando el código para validación en entorno local
                'ok' => true, // Indica que el código se generó correctamente
                'correo' => $correo, // Devuelve el correo normalizado
                'codigoVerificacion' => $codigo, // Expone el código en entorno local sin SMTP para que el restablecimiento sea 100% funcional
                'expiraMinutos' => 15, // Informa la vigencia en minutos
                'message' => 'Código de verificación generado. Ingrésalo junto con tu nueva contraseña.', // Mensaje guía al usuario
            ]); // Cierra respuesta HTTP 200
        } // Cierra la acción solicitarRestablecimiento

        if ($action === 'restablecerContrasena' && $method === 'POST') { // Verifica el código temporal y actualiza la contraseña en la base de datos
            $correo = trim((string)($body['correo'] ?? $body['email'] ?? '')); // Lee y limpia el correo electrónico
            $codigo = trim((string)($body['codigo'] ?? '')); // Lee y limpia el código de 6 dígitos
            $nueva = (string)($body['nuevaContrasena'] ?? $body['password'] ?? ''); // Lee la nueva contraseña
            $confirmar = (string)($body['confirmarContrasena'] ?? $body['password_confirmation'] ?? ''); // Lee la confirmación de la nueva contraseña

            if ($correo === '' || $codigo === '' || $nueva === '') { // Valida que todos los campos obligatorios estén completos
                $responder(400, ['ok' => false, 'message' => 'Completa el correo, el código de verificación y tu nueva contraseña.']); // Devuelve error 400
            } // Cierra validación de campos obligatorios
            if (strlen($nueva) < 6) { // Verifica longitud mínima de 6 caracteres
                $responder(400, ['ok' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.']); // Devuelve error 400
            } // Cierra validación de longitud
            if ($nueva !== $confirmar) { // Comprueba que la nueva contraseña y su confirmación coincidan
                $responder(400, ['ok' => false, 'message' => 'La nueva contraseña y su confirmación no coinciden.']); // Devuelve error 400
            } // Cierra validación de coincidencia

            // Busca un código válido, sin usar y vigente para ese correo
            $stmtReset = $db->prepare("
                SELECT idReset, idUsuario, expiraEn
                FROM password_resets
                WHERE LOWER(TRIM(correo)) = LOWER(TRIM(:correo))
                  AND codigo = :codigo
                  AND usado = 0
                ORDER BY idReset DESC
                LIMIT 1
            "); // Cierra preparación de búsqueda del código
            $stmtReset->execute([':correo' => $correo, ':codigo' => $codigo]); // Ejecuta la consulta del código
            $registroReset = $stmtReset->fetch(); // Obtiene el registro coincidente

            if (!$registroReset) { // Si el código no existe o ya fue utilizado
                $responder(400, ['ok' => false, 'message' => 'El código de verificación es incorrecto o ya fue utilizado.']); // Responde error 400
            } // Cierra verificación de código existente
            if (strtotime((string)$registroReset['expiraEn']) < time()) { // Comprueba si el código ya expiró
                $db->prepare('UPDATE password_resets SET usado = 1 WHERE idReset = :id')->execute([':id' => (int)$registroReset['idReset']]); // Marca el código vencido como usado
                $responder(400, ['ok' => false, 'message' => 'El código de verificación expiró. Solicita uno nuevo.']); // Responde error 400
            } // Cierra verificación de vigencia

            $usuario = $modelo->obtenerPorCorreo($correo); // Obtiene el usuario en la tabla usuarios
            if (!$usuario || !$colPassword) { // Verifica que el usuario y la columna de contraseña existan
                $responder(404, ['ok' => false, 'message' => 'No se pudo localizar la cuenta del usuario.']); // Responde error 404
            } // Cierra validación de cuenta

            $colPassInfo = $db->query("SHOW COLUMNS FROM usuarios LIKE " . $db->quote($colPassword))->fetch(); // Verifica el tipo de la columna contraseña
            $tipoColPass = (string)($colPassInfo['Type'] ?? ''); // Lee la definición SQL del tipo
            if (preg_match('/\((\d+)\)/', $tipoColPass, $m) && (int)$m[1] < 60) { // Si la columna es muy corta para bcrypt
                try { // Intenta ampliarla a VARCHAR(255)
                    $db->exec("ALTER TABLE usuarios MODIFY COLUMN `{$colPassword}` VARCHAR(255) NOT NULL"); // Amplía la columna de contraseña
                } catch (Throwable $ignored) { // Continúa si no se pudo alterar
                } // Cierra catch silencioso
            } // Cierra verificación de tamaño de columna

            $db->beginTransaction(); // Inicia transacción para actualizar contraseña e invalidar el código atómicamente
            $db->prepare("UPDATE usuarios SET `{$colPassword}` = :pass WHERE `{$colId}` = :id") // Prepara el UPDATE de contraseña
                ->execute([ // Ejecuta la actualización de contraseña
                    ':pass' => password_hash($nueva, PASSWORD_DEFAULT), // Guarda la nueva contraseña hasheada con bcrypt
                    ':id' => (int)$usuario[$colId], // ID del usuario actualizado
                ]); // Cierra ejecución del UPDATE
            $db->prepare('UPDATE password_resets SET usado = 1 WHERE idReset = :idReset') // Marca el código como consumido
                ->execute([':idReset' => (int)$registroReset['idReset']]); // Ejecuta el marcado de código usado
            $db->commit(); // Confirma ambos cambios en la base de datos

            $responder(200, [ // Responde HTTP 200 confirmando el restablecimiento exitoso
                'ok' => true, // Indica éxito
                'message' => 'Contraseña restablecida correctamente. Ya puedes iniciar sesión con tu nueva clave.', // Mensaje de éxito al usuario
            ]); // Cierra respuesta HTTP 200
        } // Cierra la acción restablecerContrasena

        if ($action === 'logout') { // Procesa el cierre de sesión del usuario
            $_SESSION = []; // Vacía todas las variables de la sesión actual
            if (ini_get('session.use_cookies')) { // Verifica si PHP usa cookies para almacenar el ID de sesión
                $cookie = session_get_cookie_params(); // Obtiene los parámetros actuales de la cookie de sesión
                setcookie( // Expira la cookie de sesión en el navegador del cliente
                    session_name(), // Nombre de la cookie de sesión
                    '', // Valor vacío para invalidarla
                    time() - 42000, // Fecha de expiración en el pasado
                    $cookie['path'], // Ruta configurada de la cookie
                    $cookie['domain'], // Dominio configurado de la cookie
                    $cookie['secure'], // Bandera HTTPS de la cookie
                    $cookie['httponly'] // Bandera HttpOnly de la cookie
                ); // Cierra la llamada a setcookie
            } // Cierra la invalidación de la cookie de sesión
            session_destroy(); // Destruye los datos de la sesión en el servidor
            $responder(200, ['ok' => true, 'message' => 'Sesión cerrada.']); // Responde HTTP 200 confirmando el cierre de sesión
        } // Cierra la acción logout

        // ==================== CRUD ADMINISTRATIVO DE USUARIOS ====================
        if (($action === 'crearUsuarioAdmin' || $action === 'editarUsuarioAdmin' || $action === 'eliminarUsuarioAdmin') && $method === 'POST') { // Valida sesión y rol Administrador para el CRUD
            $idAdminSesion = (int)($_SESSION['usuario_id'] ?? 0); // ID del administrador autenticado
            $rolAdminSesion = mb_strtolower(trim((string)($_SESSION['usuario_rol'] ?? '')), 'UTF-8'); // Rol actual normalizado
            if ($idAdminSesion <= 0 || $rolAdminSesion !== 'administrador') { // Bloquea si no es Administrador
                $responder(403, ['ok' => false, 'message' => 'Acceso restringido: solo el Administrador puede gestionar usuarios.']); // Error 403
            } // Cierra validación de rol Administrador

            $rolesPermitidos = ['Administrador', 'Cliente', 'Entrenador', 'Nutricionista']; // Catálogo oficial de roles permitidos

            if ($action === 'crearUsuarioAdmin') { // CREATE: crea un nuevo usuario desde el panel de Administración
                $nombre = trim((string)($body['nombre'] ?? '')); // Nombre obligatorio
                $apellido = trim((string)($body['apellido'] ?? '')); // Apellido obligatorio
                $correo = trim((string)($body['correo'] ?? '')); // Correo obligatorio
                $rol = trim((string)($body['rol'] ?? 'Cliente')); // Rol seleccionado
                $password = (string)($body['password'] ?? ''); // Contraseña obligatoria al crear
                $telefono = trim((string)($body['telefono'] ?? '')); // Teléfono opcional
                $documento = trim((string)($body['documento'] ?? '')); // Documento opcional
                $fechaNac = trim((string)($body['fechaNacimiento'] ?? '')); // Fecha de nacimiento opcional
                $genero = trim((string)($body['genero'] ?? '')); // Género opcional
                $ciudad = trim((string)($body['ciudad'] ?? '')); // Ciudad opcional
                $direccion = trim((string)($body['direccion'] ?? '')); // Dirección opcional
                $especialidad = trim((string)($body['especialidad'] ?? '')); // Especialidad si es Entrenador o Nutricionista
                $restAlim = trim((string)($body['restriccionesAlimenticias'] ?? '')); // Restricciones alimenticias si es Cliente
                $restFis = trim((string)($body['restriccionesFisicas'] ?? '')); // Restricciones físicas si es Cliente

                if ($nombre === '' || $apellido === '' || $correo === '' || $password === '') { // Valida campos obligatorios
                    $responder(400, ['ok' => false, 'message' => 'Nombre, apellido, correo y contraseña son obligatorios.']); // Error 400
                } // Cierra validación obligatorios
                if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // Valida formato de correo
                    $responder(400, ['ok' => false, 'message' => 'El correo electrónico no tiene un formato válido.']); // Error 400
                } // Cierra validación de correo
                if (strlen($password) < 6) { // Valida longitud mínima de contraseña
                    $responder(400, ['ok' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']); // Error 400
                } // Cierra validación de contraseña
                if (!in_array($rol, $rolesPermitidos, true)) { // Valida que el rol sea oficial
                    $responder(400, ['ok' => false, 'message' => 'El rol seleccionado no es válido.']); // Error 400
                } // Cierra validación de rol
                if ($modelo->obtenerPorCorreo($correo)) { // Impide correos duplicados
                    $responder(409, ['ok' => false, 'message' => "Ya existe un usuario registrado con el correo \"{$correo}\"."]); // Error 409 conflicto
                } // Cierra validación de duplicado

                $db->beginTransaction(); // Inicia transacción para insertar en usuarios y su tabla de rol
                $camposIns = ["`{$colNombre}`", "`{$colApellido}`", "`{$colCorreo}`", "`{$colPassword}`", "`{$colRol}`"]; // Columnas base
                $valsIns = [ // Parámetros base
                    ':nombre' => $nombre, // Nombre
                    ':apellido' => $apellido, // Apellido
                    ':correo' => $correo, // Correo
                    ':password' => password_hash($password, PASSWORD_DEFAULT), // Contraseña hasheada
                    ':rol' => $rol, // Rol
                ]; // Cierra parámetros base

                if ($colTelefono && $telefono !== '') { $camposIns[] = "`{$colTelefono}`"; $valsIns[':telefono'] = $telefono; } // Teléfono
                if ($colDocumento && $documento !== '') { $camposIns[] = "`{$colDocumento}`"; $valsIns[':documento'] = $documento; } // Documento
                if ($colFechaNac && $fechaNac !== '') { $camposIns[] = "`{$colFechaNac}`"; $valsIns[':fechaNac'] = $fechaNac; } // Fecha de nacimiento
                if ($colGenero && $genero !== '') { $camposIns[] = "`{$colGenero}`"; $valsIns[':genero'] = $genero; } // Género
                if ($colCiudad && $ciudad !== '') { $camposIns[] = "`{$colCiudad}`"; $valsIns[':ciudad'] = $ciudad; } // Ciudad
                if ($colDireccion && $direccion !== '') { $camposIns[] = "`{$colDireccion}`"; $valsIns[':direccion'] = $direccion; } // Dirección
                if ($colRestricciones && $rol === 'Cliente' && $restAlim !== '') { $camposIns[] = "`{$colRestricciones}`"; $valsIns[':restAlim'] = $restAlim; } // Restricciones alimenticias
                if ($colRestriccionesFisicas && $rol === 'Cliente' && $restFis !== '') { $camposIns[] = "`{$colRestriccionesFisicas}`"; $valsIns[':restFis'] = $restFis; } // Restricciones físicas

                $sqlIns = 'INSERT INTO usuarios (' . implode(', ', $camposIns) . ') VALUES (' . implode(', ', array_keys($valsIns)) . ')'; // Construye INSERT dinámico
                $db->prepare($sqlIns)->execute($valsIns); // Ejecuta inserción en usuarios
                $nuevoId = (int)$db->lastInsertId(); // Obtiene el ID del usuario creado

                if ($rol === 'Cliente') { // Crea perfil asociado en la tabla clientes
                    $generoVal = in_array($genero, ['Masculino', 'Femenino', 'Otro'], true) ? $genero : 'Otro'; // Normaliza ENUM de género
                    $fechaVal = $fechaNac !== '' ? $fechaNac : '2000-01-01'; // Fecha segura para columna NOT NULL
                    // Inserta el registro correspondiente en la tabla clientes
                    $db->prepare("
                        INSERT INTO clientes (idUsuario, Documento, Telefono, fechaNacimiento, Genero, Direccion)
                        VALUES (:idUsuario, :doc, :tel, :fn, :gen, :dir)
                    ")->execute([ // Ejecuta inserción en clientes
                        ':idUsuario' => $nuevoId, // FK a usuarios
                        ':doc' => mb_substr($documento !== '' ? $documento : ('DOC-' . $nuevoId), 0, 20, 'UTF-8'), // Documento truncado a 20 chars
                        ':tel' => mb_substr($telefono !== '' ? $telefono : 'Sin teléfono', 0, 30, 'UTF-8'), // Teléfono
                        ':fn' => $fechaVal, // Fecha de nacimiento
                        ':gen' => $generoVal, // Género ENUM
                        ':dir' => mb_substr($direccion !== '' ? $direccion : 'Sin dirección', 0, 150, 'UTF-8'), // Dirección
                    ]); // Cierra inserción en clientes
                } elseif ($rol === 'Entrenador' || $rol === 'Nutricionista') { // Crea ficha en entrenadores o nutricionistas
                    $tablaProf = $rol === 'Entrenador' ? 'entrenadores' : 'nutricionistas'; // Determina la tabla profesional
                    $espDef = $rol === 'Entrenador' ? 'Fuerza y Acondicionamiento' : 'Nutrición Deportiva'; // Especialidad predeterminada
                    // Inserta la ficha profesional asociada al correo del usuario
                    $db->prepare("
                        INSERT INTO `{$tablaProf}` (Nombre, Apellido, Documento, Telefono, Especialidad, Correo)
                        VALUES (:nom, :ape, :doc, :tel, :esp, :cor)
                    ")->execute([ // Ejecuta inserción profesional
                        ':nom' => mb_substr($nombre, 0, 50, 'UTF-8'), // Nombre
                        ':ape' => mb_substr($apellido, 0, 50, 'UTF-8'), // Apellido
                        ':doc' => mb_substr($documento !== '' ? $documento : ('PRO-' . $nuevoId), 0, 20, 'UTF-8'), // Documento
                        ':tel' => mb_substr($telefono !== '' ? $telefono : 'Sin teléfono', 0, 20, 'UTF-8'), // Teléfono
                        ':esp' => mb_substr($especialidad !== '' ? $especialidad : $espDef, 0, 50, 'UTF-8'), // Especialidad
                        ':cor' => mb_substr($correo, 0, 50, 'UTF-8'), // Correo
                    ]); // Cierra inserción profesional
                } // Cierra inserción en tabla secundaria

                $db->commit(); // Confirma la transacción completa
                $responder(201, [ // Responde 201 Created
                    'ok' => true, // Éxito
                    'idUsuario' => $nuevoId, // ID creado
                    'message' => "Usuario \"{$nombre} {$apellido}\" ({$rol}) creado correctamente.", // Confirmación
                ]); // Cierra respuesta de creación
            } // Cierra acción crearUsuarioAdmin

            if ($action === 'editarUsuarioAdmin') { // UPDATE: actualiza un usuario existente desde Administración
                $idEdit = (int)($body['idUsuario'] ?? $_GET['id'] ?? 0); // ID del usuario a editar
                if ($idEdit <= 0) { // Valida ID positivo
                    $responder(400, ['ok' => false, 'message' => 'ID de usuario inválido.']); // Error 400
                } // Cierra validación de ID
                $actual = $modelo->obtenerPorId($idEdit); // Busca el registro actual en usuarios
                if (!$actual) { // Verifica existencia
                    $responder(404, ['ok' => false, 'message' => 'El usuario que intentas editar no existe.']); // Error 404
                } // Cierra validación de existencia

                $nombre = trim((string)($body['nombre'] ?? $actual[$colNombre] ?? '')); // Nuevo nombre
                $apellido = trim((string)($body['apellido'] ?? $actual[$colApellido] ?? '')); // Nuevo apellido
                $correo = trim((string)($body['correo'] ?? $actual[$colCorreo] ?? '')); // Nuevo correo
                $rol = trim((string)($body['rol'] ?? $actual[$colRol] ?? 'Cliente')); // Nuevo rol
                $password = (string)($body['password'] ?? ''); // Nueva contraseña opcional
                $telefono = trim((string)($body['telefono'] ?? '')); // Nuevo teléfono
                $documento = trim((string)($body['documento'] ?? '')); // Nuevo documento
                $fechaNac = trim((string)($body['fechaNacimiento'] ?? '')); // Nueva fecha nacimiento
                $genero = trim((string)($body['genero'] ?? '')); // Nuevo género
                $ciudad = trim((string)($body['ciudad'] ?? '')); // Nueva ciudad
                $direccion = trim((string)($body['direccion'] ?? '')); // Nueva dirección
                $restAlim = trim((string)($body['restriccionesAlimenticias'] ?? '')); // Nuevas restricciones alimenticias
                $restFis = trim((string)($body['restriccionesFisicas'] ?? '')); // Nuevas restricciones físicas

                if ($nombre === '' || $apellido === '' || $correo === '') { // Valida campos obligatorios
                    $responder(400, ['ok' => false, 'message' => 'Nombre, apellido y correo son obligatorios.']); // Error 400
                } // Cierra validación obligatorios
                if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // Valida correo válido
                    $responder(400, ['ok' => false, 'message' => 'El correo electrónico no es válido.']); // Error 400
                } // Cierra validación de correo
                if (!in_array($rol, $rolesPermitidos, true)) { // Valida rol
                    $responder(400, ['ok' => false, 'message' => 'El rol seleccionado no es válido.']); // Error 400
                } // Cierra validación de rol
                if ($password !== '' && strlen($password) < 6) { // Si indicó nueva contraseña, exige mínimo 6 caracteres
                    $responder(400, ['ok' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.']); // Error 400
                } // Cierra validación de nueva contraseña

                $otroCorreo = $modelo->obtenerPorCorreo($correo); // Comprueba que el correo no pertenezca a otro usuario
                if ($otroCorreo && (int)($otroCorreo[$colId] ?? 0) !== $idEdit) { // Detecta colisión de correo
                    $responder(409, ['ok' => false, 'message' => "El correo \"{$correo}\" ya está siendo usado por otro usuario."]); // Error 409
                } // Cierra validación de correo duplicado

                $correoAnterior = (string)($actual[$colCorreo] ?? ''); // Guarda correo previo para sincronizar tablas profesionales
                $db->beginTransaction(); // Inicia transacción de actualización

                $sets = ["`{$colNombre}` = :nombre", "`{$colApellido}` = :apellido", "`{$colCorreo}` = :correo", "`{$colRol}` = :rol"]; // Asignaciones base
                $params = [':nombre' => $nombre, ':apellido' => $apellido, ':correo' => $correo, ':rol' => $rol, ':id' => $idEdit]; // Parámetros base
                if ($password !== '') { // Actualiza la contraseña solo si el admin escribió una nueva
                    $sets[] = "`{$colPassword}` = :password"; // Columna contraseña
                    $params[':password'] = password_hash($password, PASSWORD_DEFAULT); // Nuevo hash seguro
                } // Cierra actualización opcional de contraseña
                if ($colTelefono) { $sets[] = "`{$colTelefono}` = :telefono"; $params[':telefono'] = $telefono !== '' ? $telefono : null; } // Teléfono
                if ($colDocumento) { $sets[] = "`{$colDocumento}` = :documento"; $params[':documento'] = $documento !== '' ? $documento : null; } // Documento
                if ($colFechaNac) { $sets[] = "`{$colFechaNac}` = :fechaNac"; $params[':fechaNac'] = $fechaNac !== '' ? $fechaNac : null; } // Fecha nacimiento
                if ($colGenero) { $sets[] = "`{$colGenero}` = :genero"; $params[':genero'] = $genero !== '' ? $genero : null; } // Género
                if ($colCiudad) { $sets[] = "`{$colCiudad}` = :ciudad"; $params[':ciudad'] = $ciudad !== '' ? $ciudad : null; } // Ciudad
                if ($colDireccion) { $sets[] = "`{$colDireccion}` = :direccion"; $params[':direccion'] = $direccion !== '' ? $direccion : null; } // Dirección
                if ($colRestricciones) { $sets[] = "`{$colRestricciones}` = :restAlim"; $params[':restAlim'] = $rol === 'Cliente' ? $restAlim : null; } // Restricciones alimenticias
                if ($colRestriccionesFisicas) { $sets[] = "`{$colRestriccionesFisicas}` = :restFis"; $params[':restFis'] = $rol === 'Cliente' ? $restFis : null; } // Restricciones físicas

                $db->prepare('UPDATE usuarios SET ' . implode(', ', $sets) . " WHERE `{$colId}` = :id")->execute($params); // Actualiza tabla usuarios

                // Sincroniza la tabla clientes si el rol es Cliente
                if ($rol === 'Cliente') { // Verifica si tiene registro en clientes
                    $stmtCli = $db->prepare('SELECT idCliente FROM clientes WHERE idUsuario = :id LIMIT 1'); // Busca cliente existente
                    $stmtCli->execute([':id' => $idEdit]); // Ejecuta búsqueda
                    $idCli = $stmtCli->fetchColumn(); // Obtiene idCliente o false
                    $generoVal = in_array($genero, ['Masculino', 'Femenino', 'Otro'], true) ? $genero : 'Otro'; // Género válido ENUM
                    if ($idCli) { // Actualiza fila existente en clientes
                        $db->prepare('UPDATE clientes SET Documento = :doc, Telefono = :tel, fechaNacimiento = COALESCE(:fn, fechaNacimiento), Genero = :gen, Direccion = :dir WHERE idCliente = :idCli')
                            ->execute([ // Ejecuta UPDATE en clientes
                                ':doc' => mb_substr($documento !== '' ? $documento : ('DOC-' . $idEdit), 0, 20, 'UTF-8'), // Documento
                                ':tel' => mb_substr($telefono !== '' ? $telefono : 'Sin teléfono', 0, 30, 'UTF-8'), // Teléfono
                                ':fn' => $fechaNac !== '' ? $fechaNac : null, // Fecha nacimiento
                                ':gen' => $generoVal, // Género
                                ':dir' => mb_substr($direccion !== '' ? $direccion : 'Sin dirección', 0, 150, 'UTF-8'), // Dirección
                                ':idCli' => (int)$idCli, // ID cliente
                            ]); // Cierra UPDATE clientes
                    } else { // Crea fila en clientes si cambió de rol a Cliente
                        $db->prepare('INSERT INTO clientes (idUsuario, Documento, Telefono, fechaNacimiento, Genero, Direccion) VALUES (:id, :doc, :tel, :fn, :gen, :dir)')
                            ->execute([ // Ejecuta INSERT clientes
                                ':id' => $idEdit, // ID usuario
                                ':doc' => mb_substr($documento !== '' ? $documento : ('DOC-' . $idEdit), 0, 20, 'UTF-8'), // Documento
                                ':tel' => mb_substr($telefono !== '' ? $telefono : 'Sin teléfono', 0, 30, 'UTF-8'), // Teléfono
                                ':fn' => $fechaNac !== '' ? $fechaNac : '2000-01-01', // Fecha
                                ':gen' => $generoVal, // Género
                                ':dir' => mb_substr($direccion !== '' ? $direccion : 'Sin dirección', 0, 150, 'UTF-8'), // Dirección
                            ]); // Cierra INSERT clientes
                    } // Cierra condición existe cliente
                } elseif ($rol === 'Entrenador' || $rol === 'Nutricionista') { // Sincroniza entrenadores o nutricionistas
                    $tablaProf = $rol === 'Entrenador' ? 'entrenadores' : 'nutricionistas'; // Tabla profesional objetivo
                    $colPkProf = $rol === 'Entrenador' ? 'idEntrenador' : 'idNutricionista'; // Llave primaria correspondiente
                    $stmtP = $db->prepare("SELECT `{$colPkProf}` FROM `{$tablaProf}` WHERE LOWER(TRIM(Correo)) = LOWER(TRIM(:cOld)) OR LOWER(TRIM(Correo)) = LOWER(TRIM(:cNew)) LIMIT 1"); // Busca ficha profesional
                    $stmtP->execute([':cOld' => $correoAnterior, ':cNew' => $correo]); // Ejecuta búsqueda
                    $idProf = $stmtP->fetchColumn(); // Obtiene ID profesional o false
                    if ($idProf) { // Actualiza ficha profesional existente
                        $db->prepare("UPDATE `{$tablaProf}` SET Nombre = :nom, Apellido = :ape, Documento = :doc, Telefono = :tel, Correo = :cor WHERE `{$colPkProf}` = :idP")
                            ->execute([ // Ejecuta UPDATE profesional
                                ':nom' => mb_substr($nombre, 0, 50, 'UTF-8'), // Nombre
                                ':ape' => mb_substr($apellido, 0, 50, 'UTF-8'), // Apellido
                                ':doc' => mb_substr($documento !== '' ? $documento : ('PRO-' . $idEdit), 0, 20, 'UTF-8'), // Documento
                                ':tel' => mb_substr($telefono !== '' ? $telefono : 'Sin teléfono', 0, 20, 'UTF-8'), // Teléfono
                                ':cor' => mb_substr($correo, 0, 50, 'UTF-8'), // Correo
                                ':idP' => (int)$idProf, // ID profesional
                            ]); // Cierra UPDATE profesional
                    } else { // Inserta ficha profesional si el usuario cambió a este rol
                        $espDef = $rol === 'Entrenador' ? 'Fuerza y Acondicionamiento' : 'Nutrición Deportiva'; // Especialidad base
                        $db->prepare("INSERT INTO `{$tablaProf}` (Nombre, Apellido, Documento, Telefono, Especialidad, Correo) VALUES (:nom, :ape, :doc, :tel, :esp, :cor)")
                            ->execute([ // Ejecuta INSERT profesional
                                ':nom' => mb_substr($nombre, 0, 50, 'UTF-8'), // Nombre
                                ':ape' => mb_substr($apellido, 0, 50, 'UTF-8'), // Apellido
                                ':doc' => mb_substr($documento !== '' ? $documento : ('PRO-' . $idEdit), 0, 20, 'UTF-8'), // Documento
                                ':tel' => mb_substr($telefono !== '' ? $telefono : 'Sin teléfono', 0, 20, 'UTF-8'), // Teléfono
                                ':esp' => $espDef, // Especialidad
                                ':cor' => mb_substr($correo, 0, 50, 'UTF-8'), // Correo
                            ]); // Cierra INSERT profesional
                    } // Cierra condición ficha profesional
                } // Cierra sincronización secundaria

                $db->commit(); // Confirma los cambios en MySQL
                $responder(200, [ // Responde 200 OK
                    'ok' => true, // Éxito
                    'message' => "Usuario \"{$nombre} {$apellido}\" actualizado correctamente.", // Confirmación
                ]); // Cierra respuesta de edición
            } // Cierra acción editarUsuarioAdmin

            if ($action === 'eliminarUsuarioAdmin') { // DELETE: elimina un usuario y sus registros dependientes de forma segura
                $idDel = (int)($body['idUsuario'] ?? $_GET['id'] ?? 0); // ID del usuario a eliminar
                if ($idDel <= 0) { // Valida ID positivo
                    $responder(400, ['ok' => false, 'message' => 'ID de usuario inválido para eliminar.']); // Error 400
                } // Cierra validación de ID
                if ($idDel === $idAdminSesion) { // Impide que el administrador elimine su propia cuenta activa
                    $responder(400, ['ok' => false, 'message' => 'No puedes eliminar tu propia cuenta de Administrador mientras tienes la sesión iniciada.']); // Protección de cuenta propia
                } // Cierra protección de cuenta propia

                $actual = $modelo->obtenerPorId($idDel); // Verifica que el usuario exista
                if (!$actual) { // Si no existe
                    $responder(404, ['ok' => false, 'message' => 'El usuario que intentas eliminar no existe.']); // Error 404
                } // Cierra verificación de existencia

                $nombreDel = trim((string)($actual[$colNombre] ?? '') . ' ' . (string)($actual[$colApellido] ?? '')); // Nombre legible para confirmación
                $correoDel = (string)($actual[$colCorreo] ?? ''); // Correo para limpiar fichas profesionales

                $db->beginTransaction(); // Inicia transacción de borrado en cascada ordenado

                // 1. Limpia tablas relacionadas con el cliente (si el usuario tiene registro en clientes)
                $stmtCli = $db->prepare('SELECT idCliente FROM clientes WHERE idUsuario = :id'); // Obtiene todos los idCliente asociados
                $stmtCli->execute([':id' => $idDel]); // Ejecuta búsqueda
                $idsClientes = $stmtCli->fetchAll(PDO::FETCH_COLUMN); // Lista de idCliente
                foreach ($idsClientes as $idCliRaw) { // Elimina dependencias de cada idCliente respetando llaves foráneas
                    $idCli = (int)$idCliRaw; // Convierte a entero
                    $db->prepare('DELETE FROM pagos WHERE idCliente = :idCli')->execute([':idCli' => $idCli]); // Borra pagos del cliente
                    $db->prepare('DELETE FROM inscripciones WHERE idCliente = :idCli')->execute([':idCli' => $idCli]); // Borra inscripciones del cliente
                    $db->prepare('DELETE FROM plan_entrenamiento WHERE idCliente = :idCli')->execute([':idCli' => $idCli]); // Borra planes de entrenamiento
                    $db->prepare('DELETE FROM rutinas_ejercicios WHERE idRutina IN (SELECT idRutina FROM rutinas WHERE idCliente = :idCli)')->execute([':idCli' => $idCli]); // Borra ejercicios de rutinas
                    $db->prepare('DELETE FROM rutinas WHERE idCliente = :idCli')->execute([':idCli' => $idCli]); // Borra rutinas
                    try { // Limpia tabla plan_alimentos (con posible espacio inicial en esquema actual)
                        $db->prepare('DELETE FROM ` plan_alimentos` WHERE idPlan IN (SELECT idPlan FROM planes_alimenticios WHERE idCliente = :idCli)')->execute([':idCli' => $idCli]); // Borra alimentos de planes
                    } catch (Throwable $ignored) { // Ignora si no existe la tabla con espacio
                    } // Cierra catch
                    $db->prepare('DELETE FROM planes_alimenticios WHERE idCliente = :idCli')->execute([':idCli' => $idCli]); // Borra planes alimenticios
                    $db->prepare('DELETE FROM clientes WHERE idCliente = :idCli')->execute([':idCli' => $idCli]); // Borra el registro en clientes
                } // Cierra limpieza de clientes

                // 2. Limpia registros auxiliares opcionales (encuestas, tokens de reset, notificaciones y fichas de staff)
                foreach ([ // Tablas auxiliares que pueden referenciar al usuario por ID o correo
                    ['encuestas_entrenamiento', 'DELETE FROM encuestas_entrenamiento WHERE idUsuario = :id', [':id' => $idDel]], // Encuestas
                    ['password_resets', 'DELETE FROM password_resets WHERE idUsuario = :id', [':id' => $idDel]], // Resets
                    ['notificaciones', 'DELETE FROM notificaciones WHERE idUsuarioDestino = :id', [':id' => $idDel]], // Notificaciones directas
                ] as [, $sqlAux, $pAux]) { // Recorre cada limpieza auxiliar
                    try { // Ejecuta de forma tolerante si alguna tabla aún no fue creada
                        $db->prepare($sqlAux)->execute($pAux); // Ejecuta DELETE auxiliar
                    } catch (Throwable $ignored) { // Continúa si la tabla no existe aún
                    } // Cierra catch
                } // Cierra limpieza auxiliar

                if ($correoDel !== '') { // Elimina ficha en entrenadores o nutricionistas si existía por correo
                    try { // Limpia rutinas del entrenador antes de borrar ficha de entrenadores
                        $stmtEnt = $db->prepare('SELECT idEntrenador FROM entrenadores WHERE LOWER(TRIM(Correo)) = LOWER(TRIM(:c))'); // Busca entrenador por correo
                        $stmtEnt->execute([':c' => $correoDel]); // Ejecuta búsqueda
                        foreach ($stmtEnt->fetchAll(PDO::FETCH_COLUMN) as $idEntRaw) { // Recorre coincidencias
                            $idEnt = (int)$idEntRaw; // Convierte a entero
                            $db->prepare('DELETE FROM rutinas_ejercicios WHERE idRutina IN (SELECT idRutina FROM rutinas WHERE idEntrenador = :idEnt)')->execute([':idEnt' => $idEnt]); // Borra ejercicios de sus rutinas
                            $db->prepare('DELETE FROM rutinas WHERE idEntrenador = :idEnt')->execute([':idEnt' => $idEnt]); // Borra sus rutinas
                            $db->prepare('DELETE FROM entrenadores WHERE idEntrenador = :idEnt')->execute([':idEnt' => $idEnt]); // Borra ficha de entrenador
                        } // Cierra limpieza entrenador
                    } catch (Throwable $ignored) { // Continúa si no había dependencias
                    } // Cierra catch entrenador

                    try { // Limpia planes alimenticios del nutricionista antes de borrar ficha de nutricionistas
                        $stmtNut = $db->prepare('SELECT idNutricionista FROM nutricionistas WHERE LOWER(TRIM(Correo)) = LOWER(TRIM(:c))'); // Busca nutricionista por correo
                        $stmtNut->execute([':c' => $correoDel]); // Ejecuta búsqueda
                        foreach ($stmtNut->fetchAll(PDO::FETCH_COLUMN) as $idNutRaw) { // Recorre coincidencias
                            $idNut = (int)$idNutRaw; // Convierte a entero
                            try { // Limpia tabla plan_alimentos asociada
                                $db->prepare('DELETE FROM ` plan_alimentos` WHERE idPlan IN (SELECT idPlan FROM planes_alimenticios WHERE idNutricionista = :idNut)')->execute([':idNut' => $idNut]); // Borra detalles de plan
                            } catch (Throwable $ignored2) { // Ignora si no existe
                            } // Cierra catch interno
                            $db->prepare('DELETE FROM planes_alimenticios WHERE idNutricionista = :idNut')->execute([':idNut' => $idNut]); // Borra planes del nutricionista
                            $db->prepare('DELETE FROM nutricionistas WHERE idNutricionista = :idNut')->execute([':idNut' => $idNut]); // Borra ficha de nutricionista
                        } // Cierra limpieza nutricionista
                    } catch (Throwable $ignored) { // Continúa si no había dependencias
                    } // Cierra catch nutricionista
                } // Cierra limpieza de fichas staff

                // 3. Finalmente elimina la fila principal en la tabla usuarios
                $db->prepare("DELETE FROM usuarios WHERE `{$colId}` = :id")->execute([':id' => $idDel]); // Ejecuta borrado en usuarios
                $db->commit(); // Confirma toda la transacción de eliminación

                $responder(200, [ // Responde 200 OK
                    'ok' => true, // Éxito
                    'message' => "Usuario \"{$nombreDel}\" eliminado correctamente.", // Confirmación
                ]); // Cierra respuesta de eliminación
            } // Cierra acción eliminarUsuarioAdmin
        } // Cierra bloque CRUD administrativo de usuarios

        $responder(400, ['ok' => false, 'message' => 'Acción no reconocida.']); // Responde error 400 si ninguna acción coincidió
    } catch (Throwable $e) { // Captura cualquier excepción o error no controlado en el endpoint
        if (isset($db) && $db instanceof PDO && $db->inTransaction()) { // Comprueba si quedó una transacción PDO abierta
            $db->rollBack(); // Revierte la transacción abierta para mantener integridad de datos
        } // Cierra la reversión condicional de transacción
        $responder(500, ['ok' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]); // Responde error 500 con el detalle del fallo
    } // Cierra el bloque catch principal
} // Cierra el bloque del endpoint HTTP de Usuario.php
