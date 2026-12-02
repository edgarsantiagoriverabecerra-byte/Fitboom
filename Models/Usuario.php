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

// Endpoint HTTP cuando se llama directamente desde AccountController.js / UsuarioController.js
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

        $colId = $modelo->resolverColumna($cols, ['idUsuario', 'id_usuario', 'id']) ?? ($cols[0] ?? 'idUsuario');
        $colNombre = $modelo->resolverColumna($cols, ['nombre', 'nombres', 'nombreCompleto', 'nombre_completo', 'nombreUsuario', 'usuario']);
        $colApellido = $modelo->resolverColumna($cols, ['apellido', 'apellidos']);
        $colCorreo = $modelo->resolverColumna($cols, ['correo', 'correoElectronico', 'correo_electronico', 'email', 'mail']);
        $colPassword = $modelo->resolverColumna($cols, ['contraseña', 'contrasena', 'contrasenia', 'password', 'passwordHash', 'password_hash', 'clave', 'pass']);
        $colRol = $modelo->resolverColumna($cols, ['rol', 'tipoUsuario', 'tipo_usuario', 'perfil', 'idRol']);
        $colFoto = $modelo->resolverColumna($cols, ['fotoRuta', 'foto_ruta', 'foto', 'fotoUrl', 'imagen']);
        $colRestricciones = $modelo->resolverColumna($cols, ['restriccionesAlimenticias', 'restricciones_alimenticias', 'restricciones']);
        $colTelefono = $modelo->resolverColumna($cols, ['telefono', 'celular', 'tel']);
        $colActivo = $modelo->resolverColumna($cols, ['activo', 'estado']);

        $raw = file_get_contents('php://input');
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true)))
            ? json_decode($raw, true)
            : $_POST;

        $action = $_GET['action'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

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
            $direccion = trim((string)($body['direccion'] ?? ''));
            $objetivo = trim((string)($body['objetivo'] ?? ''));
            $plan = trim((string)($body['plan'] ?? ''));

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

            if ($modelo->obtenerPorCorreo($correo)) {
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

            // Asegurar que la columna de contraseña soporte el hash de 60+ caracteres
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
                    // Si no se pudo alterar la tabla, se respeta el límite actual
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
            if ($colActivo) {
                $campos[] = "`{$colActivo}`";
                $valores[':activo'] = 1;
            }

            $db->beginTransaction();
            $sql = "INSERT INTO usuarios (" . implode(', ', $campos) . ") VALUES (" . implode(', ', array_keys($valores)) . ")";
            $db->prepare($sql)->execute($valores);
            $nuevoId = (int)$db->lastInsertId();

            $colsClientes = $modelo->obtenerColumnas('clientes');
            if (!empty($colsClientes)) {
                $cCampos = [];
                $cValores = [];
                $cColUsuario = $modelo->resolverColumna($colsClientes, ['idUsuario', 'id_usuario', 'usuario_id']);
                $cColNombre = $modelo->resolverColumna($colsClientes, ['nombre', 'nombreCompleto']);
                $cColCorreo = $modelo->resolverColumna($colsClientes, ['correo', 'email']);
                $cColTelefono = $modelo->resolverColumna($colsClientes, ['telefono', 'celular']);
                $cColDocumento = $modelo->resolverColumna($colsClientes, ['documento', 'cedula', 'numeroDocumento']);
                $cColFechaNac = $modelo->resolverColumna($colsClientes, ['fechaNacimiento', 'fecha_nacimiento']);
                $cColGenero = $modelo->resolverColumna($colsClientes, ['genero', 'sexo']);
                $cColDireccion = $modelo->resolverColumna($colsClientes, ['direccion', 'domicilio']);
                $cColObjetivo = $modelo->resolverColumna($colsClientes, ['objetivo', 'objetivoPrincipal']);

                if ($cColUsuario) {
                    $cCampos[] = "`{$cColUsuario}`";
                    $cValores[':idUsuario'] = $nuevoId;
                }
                if ($cColNombre) {
                    $cCampos[] = "`{$cColNombre}`";
                    $cValores[':nombre'] = $nombreCompleto;
                }
                if ($cColCorreo) {
                    $cCampos[] = "`{$cColCorreo}`";
                    $cValores[':correo'] = $correo;
                }
                if ($cColTelefono && $telefono !== '') {
                    $cCampos[] = "`{$cColTelefono}`";
                    $cValores[':telefono'] = $telefono;
                }
                if ($cColDocumento && $documento !== '') {
                    $cCampos[] = "`{$cColDocumento}`";
                    $cValores[':documento'] = $documento;
                }
                if ($cColFechaNac && $fechaNacimiento !== '') {
                    $cCampos[] = "`{$cColFechaNac}`";
                    $cValores[':fechaNacimiento'] = $fechaNacimiento;
                }
                if ($cColGenero && $genero !== '') {
                    $cCampos[] = "`{$cColGenero}`";
                    $cValores[':genero'] = $genero;
                }
                if ($cColDireccion && $direccion !== '') {
                    $cCampos[] = "`{$cColDireccion}`";
                    $cValores[':direccion'] = $direccion;
                }
                if ($cColObjetivo && $objetivo !== '') {
                    $cCampos[] = "`{$cColObjetivo}`";
                    $cValores[':objetivo'] = $objetivo;
                }
                if (!empty($cCampos)) {
                    $sqlCli = "INSERT INTO clientes (" . implode(', ', $cCampos) . ") VALUES (" . implode(', ', array_keys($cValores)) . ")";
                    $db->prepare($sqlCli)->execute($cValores);
                }
            }
            $db->commit();

            $_SESSION['usuario_id'] = $nuevoId;
            $_SESSION['usuario_nombre'] = $nombreCompleto;
            $_SESSION['usuario_rol'] = 'Cliente';

            $responder(201, [
                'ok' => true,
                'message' => "¡Registro exitoso! Bienvenido a FITBOOM, {$nombreCompleto}.",
                'usuario' => [
                    'id' => $nuevoId,
                    'nombre' => $nombreCompleto,
                    'correo' => $correo,
                    'rol' => 'Cliente',
                    'plan' => $plan,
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
                $nombreCompletoPerfil = trim(
                    ($colNombre ? ($usuario[$colNombre] ?? '') : '') . ' ' .
                    ($colApellido ? ($usuario[$colApellido] ?? '') : '')
                );
                $responder(200, [
                    'ok' => true,
                    'perfil' => [
                        'id' => (int)$usuario[$colId],
                        'nombre' => $nombreCompletoPerfil ?: 'Cliente',
                        'correo' => $colCorreo ? ($usuario[$colCorreo] ?? '') : '',
                        'rol' => $colRol ? ($usuario[$colRol] ?? 'Cliente') : 'Cliente',
                        'fotoRuta' => $colFoto ? ($usuario[$colFoto] ?? null) : null,
                        'restriccionesAlimenticias' => $colRestricciones ? ($usuario[$colRestricciones] ?? '') : '',
                    ],
                ]);
            }
            if ($method === 'POST') {
                $nombreCompleto = trim((string)($_POST['nombre'] ?? ''));
                $restricciones = trim((string)($_POST['restriccionesAlimenticias'] ?? ''));
                $sets = [];
                $params = [':id' => $idUsuario];
                if ($colNombre && $nombreCompleto !== '') {
                    if ($colApellido) {
                        $partes = preg_split('/\s+/', $nombreCompleto, 2);
                        $sets[] = "`{$colNombre}` = :nombre";
                        $params[':nombre'] = $partes[0] ?? $nombreCompleto;
                        $sets[] = "`{$colApellido}` = :apellido";
                        $params[':apellido'] = $partes[1] ?? '';
                    } else {
                        $sets[] = "`{$colNombre}` = :nombre";
                        $params[':nombre'] = $nombreCompleto;
                    }
                    $_SESSION['usuario_nombre'] = $nombreCompleto;
                }
                if ($colRestricciones) {
                    $sets[] = "`{$colRestricciones}` = :restricciones";
                    $params[':restricciones'] = $restricciones;
                }

                $fotoRuta = null;
                if (!empty($_FILES['fotoArchivo']['tmp_name'])) {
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
                    'message' => 'Perfil actualizado correctamente.',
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
            session_destroy();
            $responder(200, ['ok' => true, 'message' => 'Sesión cerrada.']);
        }

        $responder(400, ['ok' => false, 'message' => 'Acción no reconocida.']);
    } catch (Throwable $e) {
        if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
            $db->rollBack();
        }
        $responder(500, ['ok' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
    }
}
