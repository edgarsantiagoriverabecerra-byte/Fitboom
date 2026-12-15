<?php 

require_once __DIR__ . '/../Config/Conexion.php'; 

class Usuario 
{ 
    private $conexion; 

    public int $idUsuario = 0; 
    public string $nombre = ""; 
    public string $apellido = ""; 
    public string $correo = ""; 
    public string $contraseña = ""; 
    public string $rol = ""; 
    public ?string $fotoRuta = null; 
    public ?string $restriccionesAlimenticias = null; 
    public bool $activo = true; 

    public function __construct( 
        int $idUsuario = 0, 
        string $nombre = "", 
        string $apellido = "", 
        string $correo = "", 
        string $contraseña = "", 
        string $rol = "", 
        ?string $fotoRuta = null, 
        ?string $restriccionesAlimenticias = null, 
        bool $activo = true 
    ) { 
        $conexionDB = new conexion(); 
        $this->conexion = $conexionDB->conectar(); 

        $this->idUsuario = $idUsuario; 
        $this->nombre = $nombre; 
        $this->apellido = $apellido; 
        $this->correo = $correo; 
        $this->contraseña = $contraseña; 
        $this->rol = $rol; 
        $this->fotoRuta = $fotoRuta; 
        $this->restriccionesAlimenticias = $restriccionesAlimenticias; 
        $this->activo = $activo; 
    } 

    public function getConexion(): PDO 
    { 
        return $this->conexion; 
    } 

    public function obtenerColumnas(string $tabla = 'usuarios'): array 
    { 
        $stmt = $this->conexion->prepare('SHOW TABLES LIKE :tabla'); 
        $stmt->execute([':tabla' => $tabla]); 
        if (!$stmt->fetchColumn()) { 
            return []; 
        } 
        return $this->conexion->query("DESCRIBE `{$tabla}`")->fetchAll(PDO::FETCH_COLUMN); 
    } 

    public function resolverColumna(array $columnas, array $candidatos): ?string 
    { 
        $mapaMinusculas = []; 
        foreach ($columnas as $col) { 
            $mapaMinusculas[mb_strtolower($col, 'UTF-8')] = $col; 
        } 

        foreach ($candidatos as $candidato) { 
            $clave = mb_strtolower($candidato, 'UTF-8'); 
            if (isset($mapaMinusculas[$clave])) { 
                return $mapaMinusculas[$clave]; 
            } 
        } 
        return null; 
    } 

    public function obtenerUsuarios(): array 
    { 
        $sql = "SELECT * FROM usuarios"; 
        $consulta = $this->conexion->prepare($sql); 
        $consulta->execute(); 
        return $consulta->fetchAll(); 
    } 

    public function obtenerPorCorreo(string $correo): ?array 
    { 
        $cols = $this->obtenerColumnas('usuarios'); 
        $colCorreo = $this->resolverColumna($cols, ['correo', 'email']) ?? 'correo'; 

        $sql = "SELECT * FROM usuarios WHERE `{$colCorreo}` = :correo LIMIT 1"; 
        $consulta = $this->conexion->prepare($sql); 
        $consulta->execute([':correo' => $correo]); 
        $resultado = $consulta->fetch(); 
        return $resultado ?: null; 
    } 

    public function obtenerPorId(int $id): ?array 
    { 
        $cols = $this->obtenerColumnas('usuarios'); 
        $colId = $this->resolverColumna($cols, ['idUsuario', 'id_usuario', 'id']) ?? 'idUsuario'; 

        $sql = "SELECT * FROM usuarios WHERE `{$colId}` = :id LIMIT 1"; 
        $consulta = $this->conexion->prepare($sql); 
        $consulta->execute([':id' => $id]); 
        $resultado = $consulta->fetch(); 
        return $resultado ?: null; 
    } 
} 


if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Usuario.php' && isset($_GET['action'])) { 
    if ($_GET['action'] === 'fotoDefault') { 
        $rutaFoto = __DIR__ . '/../images/perfiles/foto predeterminada.jpg'; 
        if (is_file($rutaFoto)) { 
            header('Content-Type: image/jpeg'); 
            header('Cache-Control: public, max-age=86400'); 
            readfile($rutaFoto); 
            exit; 
        } 
        http_response_code(404); 
        exit; 
    } 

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
        $modelo = new Usuario(); 
        $db = $modelo->getConexion(); 
        $cols = $modelo->obtenerColumnas('usuarios'); 

        
        $asegurarCol = static function (PDO $pdo, array &$columnas, string $nombreCol, string $definicion): void {
            foreach ($columnas as $c) {
                if (mb_strtolower($c, 'UTF-8') === mb_strtolower($nombreCol, 'UTF-8')) {
                    return;
                }
            }
            try {
                $pdo->exec("ALTER TABLE usuarios ADD COLUMN `{$nombreCol}` {$definicion}");
                $columnas[] = $nombreCol;
            } catch (Throwable $ignored) {
            }
        };
        $asegurarCol($db, $cols, 'fotoRuta', 'VARCHAR(255) NULL');
        $asegurarCol($db, $cols, 'documento', 'VARCHAR(30) NULL');
        $asegurarCol($db, $cols, 'fechaNacimiento', 'DATE NULL');
        $asegurarCol($db, $cols, 'genero', 'VARCHAR(30) NULL');
        $asegurarCol($db, $cols, 'ciudad', 'VARCHAR(80) NULL');
        $asegurarCol($db, $cols, 'direccion', 'VARCHAR(150) NULL');
        $asegurarCol($db, $cols, 'telefono', 'VARCHAR(30) NULL');
        $asegurarCol($db, $cols, 'restriccionesAlimenticias', 'TEXT NULL');
        $asegurarCol($db, $cols, 'restriccionesFisicas', 'TEXT NULL');
        if (!$modelo->resolverColumna($cols, ['estado', 'activo'])) {
            $asegurarCol($db, $cols, 'Estado', "ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'");
        }

        $colId = $modelo->resolverColumna($cols, ['idUsuario', 'id_usuario', 'id']) ?? ($cols[0] ?? 'idUsuario');
        $colNombre = $modelo->resolverColumna($cols, ['nombre', 'nombres', 'nombreCompleto', 'nombre_completo', 'nombreUsuario', 'usuario']);
        $colApellido = $modelo->resolverColumna($cols, ['apellido', 'apellidos']);
        $colCorreo = $modelo->resolverColumna($cols, ['correo', 'correoElectronico', 'correo_electronico', 'email', 'mail']);
        $colPassword = $modelo->resolverColumna($cols, ['contraseña', 'contrasena', 'contrasenia', 'password', 'passwordHash', 'password_hash', 'clave', 'pass']);
        $colRol = $modelo->resolverColumna($cols, ['rol', 'tipoUsuario', 'tipo_usuario', 'perfil', 'idRol']);
        $colFoto = $modelo->resolverColumna($cols, ['fotoRuta', 'foto_ruta', 'foto', 'fotoUrl', 'imagen']);
        $colDocumento = $modelo->resolverColumna($cols, ['documento', 'cedula', 'numeroDocumento']);
        $colFechaNac = $modelo->resolverColumna($cols, ['fechaNacimiento', 'fecha_nacimiento']);
        $colGenero = $modelo->resolverColumna($cols, ['genero', 'sexo']);
        $colCiudad = $modelo->resolverColumna($cols, ['ciudad', 'ciudadResidencia']);
        $colDireccion = $modelo->resolverColumna($cols, ['direccion', 'domicilio']);
        $colRestricciones = $modelo->resolverColumna($cols, ['restriccionesAlimenticias', 'restricciones_alimenticias', 'restricciones']);
        $colRestriccionesFisicas = $modelo->resolverColumna($cols, ['restriccionesFisicas', 'restricciones_fisicas', 'condicionMedica']);
        $colTelefono = $modelo->resolverColumna($cols, ['telefono', 'celular', 'tel']);
        $colEstado = $modelo->resolverColumna($cols, ['estado', 'activo']);
        $estadoActivo = mb_strtolower((string)$colEstado, 'UTF-8') === 'estado' ? 'Activo' : 1;
        $estadoInactivo = mb_strtolower((string)$colEstado, 'UTF-8') === 'estado' ? 'Inactivo' : 0;

        $raw = file_get_contents('php://input'); 
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) 
            ? json_decode($raw, true) 
            : $_POST; 

        $action = $_GET['action'] ?? ''; 
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; 

        $accionesAdminUsuario = [
            'adminCrearUsuario',
            'adminEditarUsuario',
            'adminEliminarUsuario',
            'adminCambiarEstadoUsuario',
        ];
        if (in_array($action, $accionesAdminUsuario, true)) {
            if ($method !== 'POST') {
                $responder(405, ['ok' => false, 'message' => 'Método no permitido.']);
            }
            if (strtolower(trim((string)($_SESSION['usuario_rol'] ?? ''))) !== 'administrador') {
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']);
            }
            if (!$colId || !$colNombre || !$colCorreo || !$colPassword || !$colRol) {
                $responder(500, ['ok' => false, 'message' => 'No se encontraron las columnas necesarias para gestionar usuarios.']);
            }

            if ($action === 'adminCrearUsuario' || $action === 'adminEditarUsuario') {
                $idUsuario = (int)($body['idUsuario'] ?? 0);
                $nombre = trim((string)($body['nombre'] ?? ''));
                $apellido = trim((string)($body['apellido'] ?? ''));
                $correo = trim((string)($body['correo'] ?? ''));
                $rol = trim((string)($body['rol'] ?? ''));
                $password = (string)($body['password'] ?? '');
                $esEdicion = $action === 'adminEditarUsuario';

                $idInvalido = $esEdicion && $idUsuario <= 0;
                if ($idInvalido || $nombre === '' || $correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $responder(400, ['ok' => false, 'message' => 'Nombre, correo válido e ID de usuario son obligatorios.']);
                }
                if (!in_array($rol, ['Administrador', 'Entrenador', 'Nutricionista', 'Cliente'], true)) {
                    $responder(400, ['ok' => false, 'message' => 'El rol seleccionado no es válido.']);
                }
                $passwordInvalida = strlen($password) < 6 && (!$esEdicion || $password !== '');
                if ($passwordInvalida) {
                    $responder(400, ['ok' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
                }

                $sqlCorreo = "SELECT `{$colId}` FROM usuarios WHERE `{$colCorreo}` = :correo";
                $paramsCorreo = [':correo' => $correo];
                if ($esEdicion) {
                    $sqlCorreo .= " AND `{$colId}` <> :id";
                    $paramsCorreo[':id'] = $idUsuario;
                    $stmtExiste = $db->prepare("SELECT `{$colId}`, `{$colRol}` FROM usuarios WHERE `{$colId}` = :id LIMIT 1");
                    $stmtExiste->execute([':id' => $idUsuario]);
                    $usuarioActual = $stmtExiste->fetch();
                    if (!$usuarioActual) {
                        $responder(404, ['ok' => false, 'message' => 'El usuario que intentas editar no existe.']);
                    }
                    if ($idUsuario === (int)($_SESSION['usuario_id'] ?? 0) && $rol !== 'Administrador') {
                        $responder(409, ['ok' => false, 'message' => 'No puedes cambiar tu propia cuenta a otro rol.']);
                    }
                }
                $stmtCorreo = $db->prepare($sqlCorreo);
                $stmtCorreo->execute($paramsCorreo);
                if ($stmtCorreo->fetchColumn()) {
                    $responder(409, ['ok' => false, 'message' => 'Ya existe una cuenta registrada con ese correo.']);
                }

                $campos = [
                    $colNombre => $colApellido ? $nombre : trim($nombre . ' ' . $apellido),
                    $colCorreo => $correo,
                    $colRol => $rol,
                ];
                if ($colApellido) {
                    $campos[$colApellido] = $apellido;
                }
                if ($colTelefono) {
                    $campos[$colTelefono] = trim((string)($body['telefono'] ?? ''));
                }
                if ($colDocumento) {
                    $campos[$colDocumento] = trim((string)($body['documento'] ?? ''));
                }
                if ($colFechaNac) {
                    $campos[$colFechaNac] = trim((string)($body['fechaNacimiento'] ?? '')) ?: null;
                }
                if ($colGenero) {
                    $campos[$colGenero] = trim((string)($body['genero'] ?? ''));
                }
                if ($colCiudad) {
                    $campos[$colCiudad] = trim((string)($body['ciudad'] ?? ''));
                }
                if ($colDireccion) {
                    $campos[$colDireccion] = trim((string)($body['direccion'] ?? ''));
                }
                if ($colRestricciones) {
                    $campos[$colRestricciones] = trim((string)($body['restriccionesAlimenticias'] ?? ''));
                }
                if ($colRestriccionesFisicas) {
                    $campos[$colRestriccionesFisicas] = trim((string)($body['restriccionesFisicas'] ?? ''));
                }
                if (!$esEdicion && $colEstado) {
                    $campos[$colEstado] = $estadoActivo;
                }
                if ($password !== '') {
                    $campos[$colPassword] = password_hash($password, PASSWORD_DEFAULT);
                }

                $db->beginTransaction();
                if ($esEdicion) {
                    $asignaciones = [];
                    $parametros = [':id' => $idUsuario];
                    foreach ($campos as $columna => $valor) {
                        $parametro = ':campo' . count($asignaciones);
                        $asignaciones[] = "`{$columna}` = {$parametro}";
                        $parametros[$parametro] = $valor;
                    }
                    $db->prepare("UPDATE usuarios SET " . implode(', ', $asignaciones) . " WHERE `{$colId}` = :id")->execute($parametros);
                } else {
                    $nombresColumnas = [];
                    $marcadores = [];
                    $parametros = [];
                    foreach ($campos as $columna => $valor) {
                        $parametro = ':campo' . count($nombresColumnas);
                        $nombresColumnas[] = "`{$columna}`";
                        $marcadores[] = $parametro;
                        $parametros[$parametro] = $valor;
                    }
                    $db->prepare(
                        "INSERT INTO usuarios (" . implode(', ', $nombresColumnas) . ") VALUES (" . implode(', ', $marcadores) . ")"
                    )->execute($parametros);
                    $idUsuario = (int)$db->lastInsertId();
                }

                $db->commit();
                $responder(200, [
                    'ok' => true,
                    'idUsuario' => $idUsuario,
                    'message' => $esEdicion ? 'Usuario actualizado correctamente.' : 'Usuario creado correctamente.',
                ]);
            }

            $idUsuario = (int)($body['idUsuario'] ?? 0);
            if ($idUsuario <= 0) {
                $responder(400, ['ok' => false, 'message' => 'ID de usuario inválido.']);
            }
            if ($idUsuario === (int)($_SESSION['usuario_id'] ?? 0)) {
                $responder(409, ['ok' => false, 'message' => 'No puedes desactivar tu propia cuenta.']);
            }
            if (!$colEstado) {
                $responder(500, ['ok' => false, 'message' => 'No se encontró la columna de estado del usuario.']);
            }
            $stmtUsuarioEstado = $db->prepare("SELECT `{$colRol}` FROM usuarios WHERE `{$colId}` = :id LIMIT 1");
            $stmtUsuarioEstado->execute([':id' => $idUsuario]);
            $rolUsuarioEstado = $stmtUsuarioEstado->fetchColumn();
            if ($rolUsuarioEstado === false) {
                $responder(404, ['ok' => false, 'message' => 'El usuario no existe.']);
            }

            $activo = false;
            if ($action === 'adminCambiarEstadoUsuario') {
                if (!array_key_exists('activo', $body)) {
                    $responder(400, ['ok' => false, 'message' => 'Debes indicar el estado del usuario.']);
                }
                $activo = filter_var($body['activo'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($activo === null) {
                    $responder(400, ['ok' => false, 'message' => 'El estado seleccionado no es válido.']);
                }
            }
            if (strtolower((string)$rolUsuarioEstado) === 'administrador' && !$activo) {
                $stmtAdmins = $db->prepare("SELECT COUNT(*) FROM usuarios WHERE `{$colRol}` = 'Administrador' AND `{$colEstado}` = :estadoActivo AND `{$colId}` <> :id");
                $stmtAdmins->execute([':estadoActivo' => $estadoActivo, ':id' => $idUsuario]);
                if ((int)$stmtAdmins->fetchColumn() === 0) {
                    $responder(409, ['ok' => false, 'message' => 'No puedes desactivar al último administrador activo.']);
                }
            }
            $estadoGuardado = $activo ? $estadoActivo : $estadoInactivo;
            $db->beginTransaction();
            $db->prepare("UPDATE usuarios SET `{$colEstado}` = :estado WHERE `{$colId}` = :id")
                ->execute([':estado' => $estadoGuardado, ':id' => $idUsuario]);
            $stmtEstadoGuardado = $db->prepare("SELECT `{$colEstado}` FROM usuarios WHERE `{$colId}` = :id LIMIT 1");
            $stmtEstadoGuardado->execute([':id' => $idUsuario]);
            if ((string)$stmtEstadoGuardado->fetchColumn() !== (string)$estadoGuardado) {
                $db->rollBack();
                $responder(500, ['ok' => false, 'message' => 'No se pudo guardar el estado del usuario en la base de datos.']);
            }
            $db->commit();
            $responder(200, [
                'ok' => true,
                'estado' => $estadoGuardado,
                'message' => $activo ? 'Usuario activado correctamente.' : 'Usuario desactivado; su historial se conserva.',
            ]);
        }

        if ($action === 'registro' && $method === 'POST') {
            $nombreInput = trim((string)($body['nombre'] ?? ''));
            $apellidoInput = trim((string)($body['apellido'] ?? ''));
            $nombreCompleto = trim($nombreInput . ' ' . $apellidoInput);
            $correo = trim((string)($body['correo'] ?? $body['email'] ?? ''));
            $password = (string)($body['password'] ?? $body['contrasena'] ?? '');
            $passwordConfirm = (string)($body['password_confirmation'] ?? $body['confirmarContrasena'] ?? $password);
            $telefono = trim((string)($body['telefono'] ?? ''));
            $documento = trim((string)($body['documento'] ?? ''));
            $fechaNacimiento = trim((string)($body['fechaNacimiento'] ?? ''));
            $genero = trim((string)($body['genero'] ?? ''));
            $ciudad = trim((string)($body['ciudad'] ?? ''));
            $direccion = trim((string)($body['direccion'] ?? ''));
            $objetivo = trim((string)($body['objetivo'] ?? ''));
            $plan = trim((string)($body['plan'] ?? ''));
            $programa = trim((string)($body['programa'] ?? ''));
            $mensaje = trim((string)($body['mensaje'] ?? ''));
            $origen = trim((string)($body['origen'] ?? 'registro'));

            if ($nombreCompleto === '' || $correo === '' || $password === '') { 
                $responder(400, ['ok' => false, 'message' => 'Nombre, correo y contraseña son obligatorios.']); 
            } 
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { 
                $responder(400, ['ok' => false, 'message' => 'El correo electrónico no es válido.']); 
            } 
            if (strlen($password) < 6) { 
                $responder(400, ['ok' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']); 
            } 
            if ($password !== $passwordConfirm) { 
                $responder(400, ['ok' => false, 'message' => 'Las contraseñas no coinciden.']); 
            } 
            if (!$colCorreo || !$colPassword) { 
                $responder(500, [ 
                    'ok' => false, 
                    'message' => 'Columnas encontradas en usuarios: [' . implode(', ', $cols) . ']. No se detectó columna de correo o contraseña.', 
                ]); 
            } 

            $usuarioExistente = $modelo->obtenerPorCorreo($correo); 
            if ($usuarioExistente) { 
                $hashExistente = (string)($usuarioExistente[$colPassword] ?? ''); 
                $passValidaExistente = password_verify($password, $hashExistente) || hash_equals($hashExistente, $password); 
                if ($origen === 'contacto' && $programa !== '' && $passValidaExistente) { 
                    require_once __DIR__ . '/Solicitud.php'; 
                    $solModel = new Solicitud(); 
                    $textoNota = trim(($objetivo !== '' ? "Objetivo: {$objetivo}. " : '') . ($plan !== '' ? "Plan: {$plan}. " : '') . $mensaje); 
                    $resSol = $solModel->crearSolicitud([ 
                        'nombre' => $nombreCompleto, 
                        'correo' => $correo, 
                        'telefono' => $telefono !== '' ? $telefono : 'Sin teléfono', 
                        'programa' => $programa, 
                        'mensaje' => $textoNota, 
                    ]); 
                    $destTexto = implode(' y ', $resSol['destinatarios']); 
                    $responder(200, [ 
                        'ok' => true, 
                        'yaRegistrado' => true, 
                        'idSolicitud' => $resSol['idSolicitud'], 
                        'destinatarios' => $resSol['destinatarios'], 
                        'message' => "Tu cuenta ya estaba registrada. Se envió tu nueva solicitud para \"{$programa}\" y se notificó a {$destTexto}.", 
                    ]); 
                } 
                $responder(409, ['ok' => false, 'message' => 'Ya existe una cuenta registrada con ese correo.']); 
            } 

            if ($apellidoInput !== '') { 
                $nombre = $nombreInput; 
                $apellido = $apellidoInput; 
            } else { 
                $partes = preg_split('/\s+/', $nombreCompleto, 2); 
                $nombre = $partes[0] ?? $nombreCompleto; 
                $apellido = $partes[1] ?? ''; 
            } 

            
            $colPassInfo = $db->query("SHOW COLUMNS FROM usuarios LIKE " . $db->quote($colPassword))->fetch(); 
            $tipoColPass = (string)($colPassInfo['Type'] ?? ''); 
            $maxLenPass = 255; 
            if (preg_match('/\((\d+)\)/', $tipoColPass, $m)) { 
                $maxLenPass = (int)$m[1]; 
            } 
            if ($maxLenPass > 0 && $maxLenPass < 60) { 
                try { 
                    $db->exec("ALTER TABLE usuarios MODIFY COLUMN `{$colPassword}` VARCHAR(255) NOT NULL"); 
                    $maxLenPass = 255; 
                } catch (Throwable $ignored) { 
                    
                } 
            } 

            $valorPassword = ($maxLenPass >= 60) 
                ? password_hash($password, PASSWORD_DEFAULT) 
                : mb_substr($password, 0, $maxLenPass, 'UTF-8'); 

            $campos = [];
            $valores = [];
            if ($colNombre) {
                $campos[] = "`{$colNombre}`";
                $valores[':nombre'] = $colApellido ? $nombre : $nombreCompleto;
            }
            if ($colApellido) {
                $campos[] = "`{$colApellido}`";
                $valores[':apellido'] = $apellido;
            }
            $campos[] = "`{$colCorreo}`";
            $valores[':correo'] = $correo;
            $campos[] = "`{$colPassword}`";
            $valores[':password'] = $valorPassword;
            if ($colRol) {
                $campos[] = "`{$colRol}`";
                $valores[':rol'] = 'Cliente';
            }
            if ($colTelefono && $telefono !== '') {
                $campos[] = "`{$colTelefono}`";
                $valores[':telefono'] = $telefono;
            }
            if ($colDocumento && $documento !== '') {
                $campos[] = "`{$colDocumento}`";
                $valores[':documento'] = $documento;
            }
            if ($colFechaNac && $fechaNacimiento !== '') {
                $campos[] = "`{$colFechaNac}`";
                $valores[':fechaNacimiento'] = $fechaNacimiento;
            }
            if ($colGenero && $genero !== '') {
                $campos[] = "`{$colGenero}`";
                $valores[':genero'] = $genero;
            }
            if ($colCiudad && $ciudad !== '') {
                $campos[] = "`{$colCiudad}`";
                $valores[':ciudad'] = $ciudad;
            }
            if ($colDireccion && $direccion !== '') {
                $campos[] = "`{$colDireccion}`";
                $valores[':direccion'] = $direccion;
            }
            if ($colEstado) {
                $campos[] = "`{$colEstado}`";
                $valores[':estado'] = $estadoActivo;
            }

            $db->beginTransaction();
            $sql = "INSERT INTO usuarios (" . implode(', ', $campos) . ") VALUES (" . implode(', ', array_keys($valores)) . ")"; 
            $db->prepare($sql)->execute($valores); 
            $nuevoId = (int)$db->lastInsertId(); 

            $db->commit(); 

            $_SESSION['usuario_id'] = $nuevoId; 
            $_SESSION['usuario_nombre'] = $nombreCompleto; 
            $_SESSION['usuario_rol'] = 'Cliente'; 

            
            $resSolicitud = null; 
            $msgNotif = ''; 
            if ($programa !== '') { 
                try { 
                    require_once __DIR__ . '/Solicitud.php'; 
                    $solModel = new Solicitud(); 
                    $partesNota = []; 
                    if ($objetivo !== '') $partesNota[] = "Objetivo: {$objetivo}"; 
                    if ($plan !== '') $partesNota[] = "Membresía: {$plan}"; 
                    if ($mensaje !== '') $partesNota[] = $mensaje; 
                    $resSolicitud = $solModel->crearSolicitud([ 
                        'nombre' => $nombreCompleto, 
                        'correo' => $correo, 
                        'telefono' => $telefono !== '' ? $telefono : 'Sin teléfono', 
                        'programa' => $programa, 
                        'mensaje' => implode(' · ', $partesNota), 
                    ]); 
                    $destTexto = implode(' y ', $resSolicitud['destinatarios']); 
                    $msgNotif = " Además, tu solicitud para \"{$programa}\" fue notificada a {$destTexto}."; 
                } catch (Throwable $ignored) { 
                    
                } 
            } 

            $responder(201, [ 
                'ok' => true, 
                'message' => "¡Registro exitoso! Bienvenido a FITBOOM, {$nombreCompleto}.{$msgNotif}", 
                'idSolicitud' => $resSolicitud['idSolicitud'] ?? null, 
                'destinatarios' => $resSolicitud['destinatarios'] ?? [], 
                'usuario' => [ 
                    'id' => $nuevoId, 
                    'nombre' => $nombreCompleto, 
                    'correo' => $correo, 
                    'rol' => 'Cliente', 
                    'plan' => $plan, 
                    'programa' => $programa, 
                ], 
                'redirectUrl' => '/Views/Cliente/Index.html', 
            ]); 
        } 

        if ($action === 'login' && $method === 'POST') {
            $correo = trim((string)($body['correo'] ?? $body['email'] ?? ''));
            $contrasena = (string)($body['contrasena'] ?? $body['password'] ?? '');
            if ($correo === '' || $contrasena === '') {
                $responder(400, ['ok' => false, 'message' => 'Por favor ingresa correo y contraseña.']);
            }
            $usuario = $modelo->obtenerPorCorreo($correo);
            $hashGuardado = (string)($usuario[$colPassword] ?? '');
            if (!$usuario || (!password_verify($contrasena, $hashGuardado) && !hash_equals($hashGuardado, $contrasena))) {
                $responder(401, ['ok' => false, 'message' => 'Usuario o contraseña incorrectos.']);
            }
            $activoUsuario = strtolower(trim((string)($usuario[$colEstado] ?? '1')));
            if (!in_array($activoUsuario, ['1', 'true', 'activo', 'active'], true)) {
                $responder(403, ['ok' => false, 'message' => 'Esta cuenta está desactivada. Contacta al administrador.']);
            }

            $idUsuario = (int)$usuario[$colId]; 
            $nombreUsuario = trim(($usuario[$colNombre] ?? '') . ' ' . ($colApellido ? ($usuario[$colApellido] ?? '') : '')); 
            $rolUsuario = $colRol ? ($usuario[$colRol] ?? 'Cliente') : 'Cliente'; 
            $fotoUsuario = $colFoto ? ($usuario[$colFoto] ?? null) : null; 

            $_SESSION['usuario_id'] = $idUsuario; 
            $_SESSION['usuario_nombre'] = $nombreUsuario ?: 'Usuario'; 
            $_SESSION['usuario_rol'] = $rolUsuario; 

            $responder(200, [ 
                'ok' => true, 
                'message' => 'Inicio de sesión exitoso.', 
                'usuario' => [ 
                    'id' => $idUsuario, 
                    'nombre' => $nombreUsuario ?: 'Usuario', 
                    'correo' => $usuario[$colCorreo], 
                    'rol' => $rolUsuario, 
                    'fotoRuta' => $fotoUsuario, 
                ], 
            ]); 
        } 

        if ($action === 'perfil') {
            $idUsuario = $_SESSION['usuario_id'] ?? null;
            if (!$idUsuario) {
                $responder(401, ['ok' => false, 'message' => 'Sesión no iniciada.']);
            }
            if ($method === 'GET') {
                $usuario = $modelo->obtenerPorId((int)$idUsuario);
                if (!$usuario) {
                    $responder(404, ['ok' => false, 'message' => 'Usuario no encontrado.']);
                }
                $activoUsuario = strtolower(trim((string)($usuario[$colEstado] ?? '1')));
                if (!in_array($activoUsuario, ['1', 'true', 'activo', 'active'], true)) {
                    $_SESSION = [];
                    session_destroy();
                    $responder(401, ['ok' => false, 'message' => 'Esta cuenta está desactivada.']);
                }
                $nombresVal = $colNombre ? trim((string)($usuario[$colNombre] ?? '')) : '';
                $apellidosVal = $colApellido ? trim((string)($usuario[$colApellido] ?? '')) : '';
                $nombreCompletoPerfil = trim($nombresVal . ' ' . $apellidosVal);
                $correoVal = $colCorreo ? (string)($usuario[$colCorreo] ?? '') : '';
                $rolPerfil = $colRol ? ($usuario[$colRol] ?? 'Cliente') : 'Cliente';
                $esCliente = mb_strtolower(trim((string)$rolPerfil), 'UTF-8') === 'cliente';

                $docVal = $colDocumento ? (string)($usuario[$colDocumento] ?? '') : ''; 
                $fechaNacVal = $colFechaNac ? (string)($usuario[$colFechaNac] ?? '') : ''; 
                $generoVal = $colGenero ? (string)($usuario[$colGenero] ?? '') : ''; 
                $ciudadVal = $colCiudad ? (string)($usuario[$colCiudad] ?? '') : ''; 
                $direccionVal = $colDireccion ? (string)($usuario[$colDireccion] ?? '') : ''; 
                $telefonoVal = $colTelefono ? (string)($usuario[$colTelefono] ?? '') : ''; 

                $responder(200, [ 
                    'ok' => true, 
                    'perfil' => [ 
                        'id' => (int)$usuario[$colId], 
                        'nombre' => $nombreCompletoPerfil ?: 'Usuario', 
                        'nombres' => $nombresVal, 
                        'apellidos' => $apellidosVal, 
                        'correo' => $correoVal, 
                        'rol' => $rolPerfil, 
                        'documento' => $docVal, 
                        'fechaNacimiento' => $fechaNacVal, 
                        'genero' => $generoVal, 
                        'ciudad' => $ciudadVal, 
                        'direccion' => $direccionVal, 
                        'telefono' => $telefonoVal, 
                        'fotoRuta' => $colFoto ? ($usuario[$colFoto] ?? null) : null, 
                        'restriccionesAlimenticias' => ($esCliente && $colRestricciones) ? ($usuario[$colRestricciones] ?? '') : '', 
                        'restriccionesFisicas' => ($esCliente && $colRestriccionesFisicas) ? ($usuario[$colRestriccionesFisicas] ?? '') : '', 
                    ], 
                ]); 
            } 
            if ($method === 'POST') { 
                $usuarioActual = $modelo->obtenerPorId((int)$idUsuario); 
                $rolActual = $colRol ? ($usuarioActual[$colRol] ?? 'Cliente') : 'Cliente'; 
                $esCliente = mb_strtolower(trim((string)$rolActual), 'UTF-8') === 'cliente'; 

                $nombresPost = trim((string)($_POST['nombres'] ?? '')); 
                $apellidosPost = trim((string)($_POST['apellidos'] ?? '')); 
                $nombreCompleto = trim((string)($_POST['nombre'] ?? '')); 
                if ($nombresPost !== '' || $apellidosPost !== '') { 
                    $nombreCompleto = trim($nombresPost . ' ' . $apellidosPost); 
                } 

                $sets = []; 
                $params = [':id' => $idUsuario]; 
                if ($colNombre && $nombreCompleto !== '') { 
                    if ($colApellido) { 
                        if ($nombresPost !== '' || $apellidosPost !== '') { 
                            $sets[] = "`{$colNombre}` = :nombre"; 
                            $params[':nombre'] = $nombresPost !== '' ? $nombresPost : $nombreCompleto; 
                            $sets[] = "`{$colApellido}` = :apellido"; 
                            $params[':apellido'] = $apellidosPost; 
                        } else { 
                            $partes = preg_split('/\s+/', $nombreCompleto, 2); 
                            $sets[] = "`{$colNombre}` = :nombre"; 
                            $params[':nombre'] = $partes[0] ?? $nombreCompleto; 
                            $sets[] = "`{$colApellido}` = :apellido"; 
                            $params[':apellido'] = $partes[1] ?? ''; 
                        } 
                    } else { 
                        $sets[] = "`{$colNombre}` = :nombre"; 
                        $params[':nombre'] = $nombreCompleto; 
                    } 
                    $_SESSION['usuario_nombre'] = $nombreCompleto; 
                } 

                if ($colDocumento && array_key_exists('documento', $_POST)) { 
                    $sets[] = "`{$colDocumento}` = :documento"; 
                    $params[':documento'] = trim((string)$_POST['documento']) !== '' ? trim((string)$_POST['documento']) : null; 
                } 
                if ($colFechaNac && array_key_exists('fechaNacimiento', $_POST)) { 
                    $fn = trim((string)$_POST['fechaNacimiento']); 
                    $sets[] = "`{$colFechaNac}` = :fechaNacimiento"; 
                    $params[':fechaNacimiento'] = $fn !== '' ? $fn : null; 
                } 
                if ($colGenero && array_key_exists('genero', $_POST)) { 
                    $gn = trim((string)$_POST['genero']); 
                    $sets[] = "`{$colGenero}` = :genero"; 
                    $params[':genero'] = $gn !== '' ? $gn : null; 
                } 
                if ($colCiudad && array_key_exists('ciudad', $_POST)) { 
                    $cd = trim((string)$_POST['ciudad']); 
                    $sets[] = "`{$colCiudad}` = :ciudad"; 
                    $params[':ciudad'] = $cd !== '' ? $cd : null; 
                } 
                if ($colDireccion && array_key_exists('direccion', $_POST)) { 
                    $dr = trim((string)$_POST['direccion']); 
                    $sets[] = "`{$colDireccion}` = :direccion"; 
                    $params[':direccion'] = $dr !== '' ? $dr : null; 
                } 
                if ($colTelefono && array_key_exists('telefono', $_POST)) { 
                    $tl = trim((string)$_POST['telefono']); 
                    $sets[] = "`{$colTelefono}` = :telefono"; 
                    $params[':telefono'] = $tl !== '' ? $tl : null; 
                } 
                if ($colCorreo && array_key_exists('correo', $_POST)) { 
                    $cr = trim((string)$_POST['correo']); 
                    if ($cr !== '' && filter_var($cr, FILTER_VALIDATE_EMAIL)) { 
                        $sets[] = "`{$colCorreo}` = :correo"; 
                        $params[':correo'] = $cr; 
                    } 
                } 

                if ($esCliente && $colRestricciones && array_key_exists('restriccionesAlimenticias', $_POST)) { 
                    $sets[] = "`{$colRestricciones}` = :restricciones"; 
                    $params[':restricciones'] = trim((string)$_POST['restriccionesAlimenticias']); 
                } 
                if ($esCliente && $colRestriccionesFisicas && array_key_exists('restriccionesFisicas', $_POST)) { 
                    $sets[] = "`{$colRestriccionesFisicas}` = :restriccionesFisicas"; 
                    $params[':restriccionesFisicas'] = trim((string)$_POST['restriccionesFisicas']); 
                } 

                $fotoRuta = $colFoto ? ($usuarioActual[$colFoto] ?? null) : null; 
                $quitarFoto = !empty($_POST['quitarFoto']) && $_POST['quitarFoto'] === '1'; 

                if ($quitarFoto && $colFoto) { 
                    $sets[] = "`{$colFoto}` = NULL"; 
                    $fotoRuta = null; 
                } elseif (!empty($_FILES['fotoArchivo']['tmp_name'])) { 
                    $dirDestino = __DIR__ . '/../images/perfiles/'; 
                    if (!is_dir($dirDestino)) { 
                        mkdir($dirDestino, 0775, true); 
                    } 
                    $ext = pathinfo($_FILES['fotoArchivo']['name'], PATHINFO_EXTENSION) ?: 'jpg'; 
                    $nombreArchivo = 'perfil_' . $idUsuario . '_' . time() . '.' . $ext; 
                    if (move_uploaded_file($_FILES['fotoArchivo']['tmp_name'], $dirDestino . $nombreArchivo)) { 
                        $fotoRuta = '../../images/perfiles/' . $nombreArchivo; 
                        if ($colFoto) { 
                            $sets[] = "`{$colFoto}` = :foto"; 
                            $params[':foto'] = $fotoRuta; 
                        } 
                    } 
                } 

                if (!empty($sets)) { 
                    $db->prepare("UPDATE usuarios SET " . implode(', ', $sets) . " WHERE `{$colId}` = :id")->execute($params); 
                } 
                $responder(200, [ 
                    'ok' => true, 
                    'fotoRuta' => $fotoRuta, 
                    'message' => 'Datos personales actualizados correctamente.', 
                ]); 
            } 
        } 

        if ($action === 'cambiarContrasena' && $method === 'POST') { 
            $idUsuario = $_SESSION['usuario_id'] ?? null; 
            if (!$idUsuario) { 
                $responder(401, ['ok' => false, 'message' => 'Sesión no iniciada.']); 
            } 
            $actual = (string)($body['contrasenaActual'] ?? ''); 
            $nueva = (string)($body['nuevaContrasena'] ?? ''); 
            $usuario = $modelo->obtenerPorId((int)$idUsuario); 
            $hashGuardado = (string)($usuario[$colPassword] ?? ''); 
            if (!$usuario || (!password_verify($actual, $hashGuardado) && !hash_equals($hashGuardado, $actual))) { 
                $responder(400, ['ok' => false, 'message' => 'La contraseña actual no es correcta.']); 
            } 
            $db->prepare("UPDATE usuarios SET `{$colPassword}` = :pass WHERE `{$colId}` = :id") 
                ->execute([':pass' => password_hash($nueva, PASSWORD_DEFAULT), ':id' => $idUsuario]); 
            $responder(200, ['ok' => true, 'message' => 'Contraseña actualizada correctamente.']); 
        } 

        if ($action === 'logout') { 
            $_SESSION = []; 
            if (ini_get('session.use_cookies')) { 
                $cookie = session_get_cookie_params(); 
                setcookie( 
                    session_name(), 
                    '', 
                    time() - 42000, 
                    $cookie['path'], 
                    $cookie['domain'], 
                    $cookie['secure'], 
                    $cookie['httponly'] 
                ); 
            } 
            session_destroy(); 
            $responder(200, ['ok' => true, 'message' => 'Sesión cerrada.']); 
        } 

        
        if (($action === 'crearUsuarioAdmin' || $action === 'editarUsuarioAdmin' || $action === 'eliminarUsuarioAdmin') && $method === 'POST') { 
            $idAdminSesion = (int)($_SESSION['usuario_id'] ?? 0); 
            $rolAdminSesion = mb_strtolower(trim((string)($_SESSION['usuario_rol'] ?? '')), 'UTF-8'); 
            if ($idAdminSesion <= 0 || $rolAdminSesion !== 'administrador') { 
                $responder(403, ['ok' => false, 'message' => 'Acceso restringido: solo el Administrador puede gestionar usuarios.']); 
            } 

            $rolesPermitidos = ['Administrador', 'Cliente', 'Entrenador', 'Nutricionista']; 

            if ($action === 'crearUsuarioAdmin') { 
                $nombre = trim((string)($body['nombre'] ?? '')); 
                $apellido = trim((string)($body['apellido'] ?? '')); 
                $correo = trim((string)($body['correo'] ?? '')); 
                $rol = trim((string)($body['rol'] ?? 'Cliente')); 
                $password = (string)($body['password'] ?? ''); 
                $telefono = trim((string)($body['telefono'] ?? '')); 
                $documento = trim((string)($body['documento'] ?? '')); 
                $fechaNac = trim((string)($body['fechaNacimiento'] ?? '')); 
                $genero = trim((string)($body['genero'] ?? '')); 
                $ciudad = trim((string)($body['ciudad'] ?? '')); 
                $direccion = trim((string)($body['direccion'] ?? '')); 
                $especialidad = trim((string)($body['especialidad'] ?? '')); 
                $restAlim = trim((string)($body['restriccionesAlimenticias'] ?? '')); 
                $restFis = trim((string)($body['restriccionesFisicas'] ?? '')); 

                if ($nombre === '' || $apellido === '' || $correo === '' || $password === '') { 
                    $responder(400, ['ok' => false, 'message' => 'Nombre, apellido, correo y contraseña son obligatorios.']); 
                } 
                if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { 
                    $responder(400, ['ok' => false, 'message' => 'El correo electrónico no tiene un formato válido.']); 
                } 
                if (strlen($password) < 6) { 
                    $responder(400, ['ok' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']); 
                } 
                if (!in_array($rol, $rolesPermitidos, true)) { 
                    $responder(400, ['ok' => false, 'message' => 'El rol seleccionado no es válido.']); 
                } 
                if ($modelo->obtenerPorCorreo($correo)) { 
                    $responder(409, ['ok' => false, 'message' => "Ya existe un usuario registrado con el correo \"{$correo}\"."]); 
                } 

                $db->beginTransaction(); 
                $camposIns = ["`{$colNombre}`", "`{$colApellido}`", "`{$colCorreo}`", "`{$colPassword}`", "`{$colRol}`"]; 
                $valsIns = [ 
                    ':nombre' => $nombre, 
                    ':apellido' => $apellido, 
                    ':correo' => $correo, 
                    ':password' => password_hash($password, PASSWORD_DEFAULT), 
                    ':rol' => $rol, 
                ]; 

                if ($colTelefono && $telefono !== '') { $camposIns[] = "`{$colTelefono}`"; $valsIns[':telefono'] = $telefono; } 
                if ($colDocumento && $documento !== '') { $camposIns[] = "`{$colDocumento}`"; $valsIns[':documento'] = $documento; } 
                if ($colFechaNac && $fechaNac !== '') { $camposIns[] = "`{$colFechaNac}`"; $valsIns[':fechaNac'] = $fechaNac; } 
                if ($colGenero && $genero !== '') { $camposIns[] = "`{$colGenero}`"; $valsIns[':genero'] = $genero; } 
                if ($colCiudad && $ciudad !== '') { $camposIns[] = "`{$colCiudad}`"; $valsIns[':ciudad'] = $ciudad; } 
                if ($colDireccion && $direccion !== '') { $camposIns[] = "`{$colDireccion}`"; $valsIns[':direccion'] = $direccion; } 
                if ($colRestricciones && $rol === 'Cliente' && $restAlim !== '') { $camposIns[] = "`{$colRestricciones}`"; $valsIns[':restAlim'] = $restAlim; } 
                if ($colRestriccionesFisicas && $rol === 'Cliente' && $restFis !== '') { $camposIns[] = "`{$colRestriccionesFisicas}`"; $valsIns[':restFis'] = $restFis; } 

                $sqlIns = 'INSERT INTO usuarios (' . implode(', ', $camposIns) . ') VALUES (' . implode(', ', array_keys($valsIns)) . ')'; 
                $db->prepare($sqlIns)->execute($valsIns); 
                $nuevoId = (int)$db->lastInsertId(); 

                $db->commit(); 
                $responder(201, [ 
                    'ok' => true, 
                    'idUsuario' => $nuevoId, 
                    'message' => "Usuario \"{$nombre} {$apellido}\" ({$rol}) creado correctamente.", 
                ]); 
            } 

            if ($action === 'editarUsuarioAdmin') { 
                $idEdit = (int)($body['idUsuario'] ?? $_GET['id'] ?? 0); 
                if ($idEdit <= 0) { 
                    $responder(400, ['ok' => false, 'message' => 'ID de usuario inválido.']); 
                } 
                $actual = $modelo->obtenerPorId($idEdit); 
                if (!$actual) { 
                    $responder(404, ['ok' => false, 'message' => 'El usuario que intentas editar no existe.']); 
                } 

                $nombre = trim((string)($body['nombre'] ?? $actual[$colNombre] ?? '')); 
                $apellido = trim((string)($body['apellido'] ?? $actual[$colApellido] ?? '')); 
                $correo = trim((string)($body['correo'] ?? $actual[$colCorreo] ?? '')); 
                $rol = trim((string)($body['rol'] ?? $actual[$colRol] ?? 'Cliente')); 
                $password = (string)($body['password'] ?? ''); 
                $telefono = trim((string)($body['telefono'] ?? '')); 
                $documento = trim((string)($body['documento'] ?? '')); 
                $fechaNac = trim((string)($body['fechaNacimiento'] ?? '')); 
                $genero = trim((string)($body['genero'] ?? '')); 
                $ciudad = trim((string)($body['ciudad'] ?? '')); 
                $direccion = trim((string)($body['direccion'] ?? '')); 
                $restAlim = trim((string)($body['restriccionesAlimenticias'] ?? '')); 
                $restFis = trim((string)($body['restriccionesFisicas'] ?? '')); 

                if ($nombre === '' || $apellido === '' || $correo === '') { 
                    $responder(400, ['ok' => false, 'message' => 'Nombre, apellido y correo son obligatorios.']); 
                } 
                if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { 
                    $responder(400, ['ok' => false, 'message' => 'El correo electrónico no es válido.']); 
                } 
                if (!in_array($rol, $rolesPermitidos, true)) { 
                    $responder(400, ['ok' => false, 'message' => 'El rol seleccionado no es válido.']); 
                } 
                if ($password !== '' && strlen($password) < 6) { 
                    $responder(400, ['ok' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.']); 
                } 

                $otroCorreo = $modelo->obtenerPorCorreo($correo); 
                if ($otroCorreo && (int)($otroCorreo[$colId] ?? 0) !== $idEdit) { 
                    $responder(409, ['ok' => false, 'message' => "El correo \"{$correo}\" ya está siendo usado por otro usuario."]); 
                } 

                $correoAnterior = (string)($actual[$colCorreo] ?? ''); 
                $db->beginTransaction(); 

                $sets = ["`{$colNombre}` = :nombre", "`{$colApellido}` = :apellido", "`{$colCorreo}` = :correo", "`{$colRol}` = :rol"]; 
                $params = [':nombre' => $nombre, ':apellido' => $apellido, ':correo' => $correo, ':rol' => $rol, ':id' => $idEdit]; 
                if ($password !== '') { 
                    $sets[] = "`{$colPassword}` = :password"; 
                    $params[':password'] = password_hash($password, PASSWORD_DEFAULT); 
                } 
                if ($colTelefono) { $sets[] = "`{$colTelefono}` = :telefono"; $params[':telefono'] = $telefono !== '' ? $telefono : null; } 
                if ($colDocumento) { $sets[] = "`{$colDocumento}` = :documento"; $params[':documento'] = $documento !== '' ? $documento : null; } 
                if ($colFechaNac) { $sets[] = "`{$colFechaNac}` = :fechaNac"; $params[':fechaNac'] = $fechaNac !== '' ? $fechaNac : null; } 
                if ($colGenero) { $sets[] = "`{$colGenero}` = :genero"; $params[':genero'] = $genero !== '' ? $genero : null; } 
                if ($colCiudad) { $sets[] = "`{$colCiudad}` = :ciudad"; $params[':ciudad'] = $ciudad !== '' ? $ciudad : null; } 
                if ($colDireccion) { $sets[] = "`{$colDireccion}` = :direccion"; $params[':direccion'] = $direccion !== '' ? $direccion : null; } 
                if ($colRestricciones) { $sets[] = "`{$colRestricciones}` = :restAlim"; $params[':restAlim'] = $rol === 'Cliente' ? $restAlim : null; } 
                if ($colRestriccionesFisicas) { $sets[] = "`{$colRestriccionesFisicas}` = :restFis"; $params[':restFis'] = $rol === 'Cliente' ? $restFis : null; } 

                $db->prepare('UPDATE usuarios SET ' . implode(', ', $sets) . " WHERE `{$colId}` = :id")->execute($params); 

                $db->commit(); 
                $responder(200, [ 
                    'ok' => true, 
                    'message' => "Usuario \"{$nombre} {$apellido}\" actualizado correctamente.", 
                ]); 
            } 

            if ($action === 'eliminarUsuarioAdmin') { 
                $idDel = (int)($body['idUsuario'] ?? $_GET['id'] ?? 0); 
                if ($idDel <= 0) { 
                    $responder(400, ['ok' => false, 'message' => 'ID de usuario inválido para eliminar.']); 
                } 
                if ($idDel === $idAdminSesion) { 
                    $responder(400, ['ok' => false, 'message' => 'No puedes eliminar tu propia cuenta de Administrador mientras tienes la sesión iniciada.']); 
                } 

                $actual = $modelo->obtenerPorId($idDel); 
                if (!$actual) { 
                    $responder(404, ['ok' => false, 'message' => 'El usuario que intentas eliminar no existe.']); 
                } 

                $nombreDel = trim((string)($actual[$colNombre] ?? '') . ' ' . (string)($actual[$colApellido] ?? '')); 
                $db->beginTransaction();

                
                foreach ([ 
                    ['encuestas_entrenamiento', 'DELETE FROM encuestas_entrenamiento WHERE idUsuario = :id', [':id' => $idDel]], 
                    ['notificaciones', 'DELETE FROM notificaciones WHERE idUsuarioDestino = :id', [':id' => $idDel]], 
                ] as [, $sqlAux, $pAux]) { 
                    try { 
                        $db->prepare($sqlAux)->execute($pAux); 
                    } catch (Throwable $ignored) { 
                    } 
                } 

                
                $db->prepare("DELETE FROM usuarios WHERE `{$colId}` = :id")->execute([':id' => $idDel]); 
                $db->commit(); 

                $responder(200, [ 
                    'ok' => true, 
                    'message' => "Usuario \"{$nombreDel}\" eliminado correctamente.", 
                ]); 
            } 
        } 

        $responder(400, ['ok' => false, 'message' => 'Acción no reconocida.']); 
    } catch (Throwable $e) { 
        if (isset($db) && $db instanceof PDO && $db->inTransaction()) { 
            $db->rollBack(); 
        } 
        $responder(500, ['ok' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]); 
    } 
} 
