<?php // Inicia el bloque de código PHP para el modelo Solicitud y su endpoint JSON

require_once __DIR__ . '/../Config/Conexion.php'; // Importa la clase de conexión PDO a la base de datos una sola vez

class Solicitud
{
    private PDO $conexion;
    private ?string $columnaEstadoUsuario = null;

    public function __construct() // Constructor que inicializa la conexión y verifica la estructura de tablas
    { // Abre el cuerpo del constructor
        $conexionDB = new conexion(); // Crea una instancia del gestor de conexión a base de datos
        $this->conexion = $conexionDB->conectar(); // Establece y guarda la conexión PDO en la propiedad de clase
        $this->asegurarTablas(); // Verifica y crea las tablas y columnas requeridas si no existen
    } // Cierra el constructor

    public function getConexion(): PDO // Método público que expone la instancia PDO activa
    { // Abre el cuerpo de getConexion
        return $this->conexion; // Retorna la conexión PDO para uso externo
    } // Cierra getConexion

    private function asegurarColumna(string $tabla, string $columna, string $definicion): void // Verifica si existe una columna en una tabla y la agrega si falta
    { // Abre el cuerpo de asegurarColumna
        try { // Inicia bloque protegido contra errores de estructura o permisos SQL
            $cols = $this->conexion->query("DESCRIBE `{$tabla}`")->fetchAll(PDO::FETCH_COLUMN); // Obtiene la lista de nombres de columnas actuales de la tabla
            foreach ($cols as $c) { // Recorre cada columna existente en la tabla
                if (mb_strtolower($c, 'UTF-8') === mb_strtolower($columna, 'UTF-8')) { // Compara el nombre de columna sin distinguir mayúsculas ni minúsculas
                    return; // Finaliza sin hacer cambios si la columna ya existe
                } // Cierra la condición de existencia de columna
            } // Cierra el ciclo de revisión de columnas
            $this->conexion->exec("ALTER TABLE `{$tabla}` ADD COLUMN `{$columna}` {$definicion}"); // Agrega la columna faltante con la definición SQL indicada
        } catch (Throwable $ignored) { // Captura y silencia errores si la tabla no existe o ya fue alterada
        } // Cierra el bloque catch
    } // Cierra asegurarColumna

    private function asegurarColumnaEstadoUsuario(): void
    {
        $columnas = $this->conexion->query("DESCRIBE `usuarios`")->fetchAll(PDO::FETCH_COLUMN);
        $mapaColumnas = [];
        foreach ($columnas as $columna) {
            $mapaColumnas[mb_strtolower($columna, 'UTF-8')] = $columna;
        }

        $this->columnaEstadoUsuario = $mapaColumnas['estado'] ?? $mapaColumnas['activo'] ?? null;
        if ($this->columnaEstadoUsuario === null) {
            $this->asegurarColumna('usuarios', 'Estado', "ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'");
            $columnas = $this->conexion->query("DESCRIBE `usuarios`")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($columnas as $columna) {
                if (mb_strtolower($columna, 'UTF-8') === 'estado') {
                    $this->columnaEstadoUsuario = $columna;
                    break;
                }
            }
        }

        if ($this->columnaEstadoUsuario === null) {
            throw new RuntimeException('No se encontró la columna Estado de los usuarios.');
        }
    }

    private function condicionUsuarioActivo(string $alias = ''): string
    {
        if ($this->columnaEstadoUsuario === null) {
            $this->asegurarColumnaEstadoUsuario();
        }
        $prefijo = $alias !== '' ? "`{$alias}`." : '';
        return "LOWER(CAST({$prefijo}`{$this->columnaEstadoUsuario}` AS CHAR)) IN ('1', 'true', 'activo', 'active')";
    }

    public function asegurarTablas(): void
    {
        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS solicitudes_contacto (
                idSolicitud INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                correo VARCHAR(120) NOT NULL,
                telefono VARCHAR(30) NOT NULL,
                programa VARCHAR(100) NOT NULL,
                categoria ENUM('Entrenamiento','Nutricion') NOT NULL,
                mensaje TEXT NULL,
                estado ENUM('Pendiente','Aceptada','Rechazada','Completada') NOT NULL DEFAULT 'Pendiente',
                idUsuarioCliente INT UNSIGNED NULL,
                asignadoA VARCHAR(120) NULL,
                idProfesionalAsignado INT UNSIGNED NULL,
                notasGestion TEXT NULL,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_categoria_estado (categoria, estado),
                INDEX idx_correo (correo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "); // Fin de la creación de la tabla solicitudes_contacto

        // Ejecuta DDL para crear la tabla notificaciones con índices por rol, usuario y correo de destino
        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS notificaciones (
                idNotificacion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idSolicitud INT UNSIGNED NULL,
                rolDestino ENUM('Administrador','Entrenador','Nutricionista','Cliente') NOT NULL,
                idUsuarioDestino INT UNSIGNED NULL,
                correoDestino VARCHAR(120) NULL,
                titulo VARCHAR(160) NOT NULL,
                mensaje TEXT NOT NULL,
                leida TINYINT(1) NOT NULL DEFAULT 0,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rol_leida (rolDestino, leida, fechaCreacion),
                INDEX idx_usuario_destino (idUsuarioDestino),
                INDEX idx_correo_destino (correoDestino)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "); // Fin de la creación de la tabla notificaciones

        // Ejecuta DDL para crear la tabla planes_nutricionales_recetados con macros, comidas y restricciones
        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS planes_nutricionales_recetados (
                idPlanRecetado INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idSolicitud INT UNSIGNED NULL,
                idUsuarioCliente INT UNSIGNED NULL,
                correoCliente VARCHAR(120) NOT NULL,
                nombreCliente VARCHAR(120) NOT NULL,
                idNutricionistaUsuario INT UNSIGNED NULL,
                nombreNutricionista VARCHAR(120) NOT NULL,
                planBase VARCHAR(120) NULL,
                nombrePlan VARCHAR(120) NOT NULL,
                objetivo VARCHAR(250) NOT NULL,
                restriccionesAlimenticias TEXT NULL,
                planModificado TINYINT(1) NOT NULL DEFAULT 0,
                necesidades TEXT NULL,
                caloriasDiarias INT NOT NULL DEFAULT 2000,
                proteinasG INT NOT NULL DEFAULT 140,
                carbohidratosG INT NOT NULL DEFAULT 220,
                grasasG INT NOT NULL DEFAULT 65,
                desayuno TEXT NULL,
                almuerzo TEXT NULL,
                merienda TEXT NULL,
                cena TEXT NULL,
                hidratacionVasos INT NOT NULL DEFAULT 8,
                recomendaciones TEXT NULL,
                fechaInicio DATE NULL,
                fechaFin DATE NULL,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_solicitud_plan (idSolicitud),
                INDEX idx_correo_cliente (correoCliente),
                INDEX idx_usuario_cliente (idUsuarioCliente)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "); // Fin de la creación de la tabla planes_nutricionales_recetados

        // Ejecuta DDL para crear la tabla planes_entrenamiento_recetados con rutinas y adaptaciones médicas
        $this->conexion->exec("
            CREATE TABLE IF NOT EXISTS planes_entrenamiento_recetados (
                idPlanEntrenoRecetado INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                idSolicitud INT UNSIGNED NULL,
                idUsuarioCliente INT UNSIGNED NULL,
                correoCliente VARCHAR(120) NOT NULL,
                nombreCliente VARCHAR(120) NOT NULL,
                idEntrenadorUsuario INT UNSIGNED NULL,
                nombreEntrenador VARCHAR(120) NOT NULL,
                planBase VARCHAR(120) NOT NULL,
                programa VARCHAR(100) NOT NULL,
                nivel VARCHAR(50) NOT NULL DEFAULT 'Intermedio',
                objetivo VARCHAR(250) NOT NULL,
                restriccionesFisicas TEXT NULL,
                planModificado TINYINT(1) NOT NULL DEFAULT 0,
                duracionSemanas INT NOT NULL DEFAULT 4,
                diasSemana INT NOT NULL DEFAULT 4,
                duracionSesionMin INT NOT NULL DEFAULT 60,
                rutinaDetalle TEXT NOT NULL,
                adaptacionesMedicas TEXT NULL,
                recomendaciones TEXT NULL,
                fechaInicio DATE NULL,
                fechaFin DATE NULL,
                fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_sol_entreno (idSolicitud),
                INDEX idx_correo_entreno (correoCliente),
                INDEX idx_usuario_entreno (idUsuarioCliente),
                INDEX idx_entrenador (idEntrenadorUsuario)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "); // Fin de la creación de la tabla planes_entrenamiento_recetados

        // Migraciones suaves sobre tablas ya existentes
        $this->asegurarColumna('planes_nutricionales_recetados', 'planBase', 'VARCHAR(120) NULL AFTER nombreNutricionista');
        $this->asegurarColumna('planes_nutricionales_recetados', 'restriccionesAlimenticias', 'TEXT NULL AFTER objetivo');
        $this->asegurarColumna('planes_nutricionales_recetados', 'planModificado', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER restriccionesAlimenticias');
        try {
            $this->conexion->exec("ALTER TABLE planes_nutricionales_recetados MODIFY COLUMN idSolicitud INT UNSIGNED NULL");
        } catch (Throwable $ignored) {
        }
        $this->asegurarColumna('usuarios', 'restriccionesAlimenticias', 'TEXT NULL');
        $this->asegurarColumna('usuarios', 'restriccionesFisicas', 'TEXT NULL');
        $this->asegurarColumnaEstadoUsuario();
        $this->asegurarColumna('usuarios', 'Documento', 'VARCHAR(30) NULL');
        $this->asegurarColumna('usuarios', 'Telefono', 'VARCHAR(30) NULL');
        $this->asegurarColumna('usuarios', 'fechaNacimiento', 'DATE NULL');
        $this->asegurarColumna('usuarios', 'Genero', 'VARCHAR(30) NULL');
        $this->asegurarColumna('usuarios', 'Ciudad', 'VARCHAR(80) NULL');
        $this->asegurarColumna('usuarios', 'Direccion', 'VARCHAR(150) NULL');
    }

    public static function determinarCategoria(string $programa): string // Determina la categoría del programa solicitado (Nutricion o Entrenamiento)
    { // Abre el cuerpo de determinarCategoria
        $normalizado = mb_strtolower(trim($programa), 'UTF-8'); // Convierte a minúsculas y elimina espacios del nombre del programa
        if (str_contains($normalizado, 'nutrici') || str_contains($normalizado, 'estilo de vida')) { // Comprueba si el nombre hace referencia a nutrición o estilo de vida
            return 'Nutricion'; // Devuelve la categoría Nutricion si coincide
        } // Cierra la condición de categoría nutricional
        return 'Entrenamiento'; // Devuelve Entrenamiento por defecto para los demás programas
    } // Cierra determinarCategoria

    public static function normalizarRol(?string $rol): string // Estandariza cualquier variante de rol a los cuatro roles oficiales del sistema
    { // Abre el cuerpo de normalizarRol
        $r = mb_strtolower(trim((string)$rol), 'UTF-8'); // Normaliza el rol a minúsculas sin espacios laterales
        if (str_contains($r, 'admin') || $r === '1') { // Verifica si corresponde al rol de Administrador o su código 1
            return 'Administrador'; // Retorna el nombre oficial Administrador
        } // Cierra la condición de Administrador
        if (str_contains($r, 'entrenador') || str_contains($r, 'trainer')) { // Verifica si corresponde a Entrenador o Trainer
            return 'Entrenador'; // Retorna el nombre oficial Entrenador
        } // Cierra la condición de Entrenador
        if (str_contains($r, 'nutricion')) { // Verifica si el texto contiene nutricion
            return 'Nutricionista'; // Retorna el nombre oficial Nutricionista
        } // Cierra la condición de Nutricionista
        return 'Cliente'; // Retorna Cliente como rol por defecto
    } // Cierra normalizarRol

    public function buscarIdUsuarioPorCorreo(string $correo): ?int // Busca el identificador de un usuario registrado usando su correo electrónico
    { // Abre el cuerpo de buscarIdUsuarioPorCorreo
        $stmt = $this->conexion->prepare("SELECT idUsuario FROM usuarios WHERE LOWER(Correo) = LOWER(:correo) LIMIT 1"); // Prepara consulta insensible a mayúsculas por correo
        $stmt->execute([':correo' => trim($correo)]); // Ejecuta la consulta con el correo saneado
        $id = $stmt->fetchColumn(); // Obtiene la primera columna del primer registro encontrado
        return $id ? (int)$id : null; // Retorna el ID como entero si existe o null si no se encontró
    } // Cierra buscarIdUsuarioPorCorreo

    public function crearSolicitud(array $datos): array // Registra una nueva solicitud de contacto y genera notificaciones según categoría
    { // Abre el cuerpo de crearSolicitud
        $nombre = trim((string)($datos['nombre'] ?? '')); // Extrae y limpia el nombre del solicitante
        $correo = trim((string)($datos['correo'] ?? '')); // Extrae y limpia el correo electrónico del solicitante
        $telefono = trim((string)($datos['telefono'] ?? '')); // Extrae y limpia el teléfono de contacto
        $programa = trim((string)($datos['programa'] ?? '')); // Extrae y limpia el programa de interés
        $mensaje = trim((string)($datos['mensaje'] ?? '')); // Extrae y limpia el mensaje o notas opcionales

        if ($nombre === '' || $correo === '' || $telefono === '' || $programa === '') { // Valida que los campos obligatorios no estén vacíos
            throw new InvalidArgumentException('Todos los campos obligatorios deben estar completos.'); // Lanza excepción de argumento inválido si falta algún dato requerido
        } // Cierra validación de campos obligatorios
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // Valida el formato sintáctico del correo electrónico
            throw new InvalidArgumentException('El correo electrónico ingresado no es válido.'); // Lanza excepción si el correo no tiene formato válido
        } // Cierra validación de correo

        $categoria = self::determinarCategoria($programa); // Clasifica la solicitud en Entrenamiento o Nutricion según el programa
        $idUsuarioCliente = $this->buscarIdUsuarioPorCorreo($correo); // Intenta vincular la solicitud con un usuario ya registrado por su correo

        $this->conexion->beginTransaction(); // Inicia una transacción para garantizar consistencia entre solicitud y notificaciones
        try { // Inicia bloque transaccional
            // Prepara la inserción de la nueva solicitud con estado inicial Pendiente
            $stmt = $this->conexion->prepare("
                INSERT INTO solicitudes_contacto
                    (nombre, correo, telefono, programa, categoria, mensaje, estado, idUsuarioCliente)
                VALUES
                    (:nombre, :correo, :telefono, :programa, :categoria, :mensaje, 'Pendiente', :idUsuarioCliente)
            "); // Fin de la consulta preparada INSERT
            $stmt->execute([ // Ejecuta la inserción enlazando los parámetros nombrados
                ':nombre' => $nombre, // Asigna el nombre del solicitante
                ':correo' => $correo, // Asigna el correo del solicitante
                ':telefono' => $telefono, // Asigna el teléfono del solicitante
                ':programa' => $programa, // Asigna el programa seleccionado
                ':categoria' => $categoria, // Asigna la categoría determinada
                ':mensaje' => $mensaje !== '' ? $mensaje : null, // Guarda el mensaje o null si viene vacío
                ':idUsuarioCliente' => $idUsuarioCliente, // Vincula el ID de usuario si existe
            ]); // Finaliza la ejecución de la inserción

            $idSolicitud = (int)$this->conexion->lastInsertId(); // Recupera el ID autoincremental de la solicitud recién creada
            $detalleNecesidad = $mensaje !== '' ? " Necesidades/Notas: {$mensaje}" : ''; // Construye un sufijo con el mensaje del usuario si proporcionó notas
            $destinatarios = []; // Inicializa el listado de roles destinatarios notificados

            if ($categoria === 'Entrenamiento') { // Evalúa si la solicitud pertenece al área de entrenamiento
                $this->crearNotificacion( // Crea notificación dirigida al rol Administrador
                    $idSolicitud, // Asocia la notificación al ID de la solicitud
                    'Administrador', // Define el rol destinatario Administrador
                    null, // Sin usuario específico (visible para todos los administradores)
                    null, // Sin correo específico
                    "Nueva solicitud de {$programa}", // Define el título de la notificación
                    "{$nombre} ({$correo} · {$telefono}) ha solicitado el programa \"{$programa}\".{$detalleNecesidad}" // Define el cuerpo descriptivo de la notificación
                ); // Finaliza la creación de notificación para Administrador
                $this->crearNotificacion( // Crea notificación dirigida al rol Entrenador
                    $idSolicitud, // Asocia la notificación al ID de la solicitud
                    'Entrenador', // Define el rol destinatario Entrenador
                    null, // Sin usuario específico (visible para los entrenadores)
                    null, // Sin correo específico
                    "Nueva solicitud de entrenamiento: {$programa}", // Define el título de la notificación
                    "{$nombre} ({$correo} · {$telefono}) está interesado en \"{$programa}\".{$detalleNecesidad}" // Define el cuerpo descriptivo de la notificación
                ); // Finaliza la creación de notificación para Entrenador
                $destinatarios = ['Administrador', 'Entrenadores']; // Registra los destinatarios notificados para la respuesta
            } else { // Caso contrario: la solicitud corresponde al área de Nutricion
                $this->crearNotificacion( // Crea notificación dirigida al rol Nutricionista
                    $idSolicitud, // Asocia la notificación al ID de la solicitud
                    'Nutricionista', // Define el rol destinatario Nutricionista
                    null, // Sin usuario específico (visible para los nutricionistas)
                    null, // Sin correo específico
                    "Nueva solicitud: Nutrición & Estilo de Vida", // Define el título de la notificación nutricional
                    "{$nombre} ({$correo} · {$telefono}) solicita valoración y plan nutricional personalizado.{$detalleNecesidad}" // Define el mensaje con datos y necesidades del solicitante
                ); // Finaliza la creación de notificación para Nutricionista
                $destinatarios = ['Nutricionista']; // Registra al Nutricionista como destinatario notificado
            } // Cierra la bifurcación por categoría

            $this->conexion->commit(); // Confirma permanentemente los cambios de la transacción

            return [ // Retorna un resumen estructurado de la solicitud creada
                'idSolicitud' => $idSolicitud, // ID generado para la solicitud
                'categoria' => $categoria, // Categoría asignada
                'programa' => $programa, // Programa solicitado
                'destinatarios' => $destinatarios, // Roles notificados
            ]; // Cierra el arreglo de retorno
        } catch (Throwable $e) { // Captura cualquier error ocurrido durante la transacción
            if ($this->conexion->inTransaction()) { // Verifica si sigue activa una transacción abierta
                $this->conexion->rollBack(); // Revierte todos los cambios realizados en la transacción
            } // Cierra la verificación de transacción
            throw $e; // Relanza la excepción para ser manejada por el llamador
        } // Cierra el bloque catch
    } // Cierra crearSolicitud

    public function crearNotificacion( // Inserta una nueva notificación en la tabla notificaciones
        ?int $idSolicitud, // ID de la solicitud relacionada o null si es independiente
        string $rolDestino, // Rol destinatario de la notificación
        ?int $idUsuarioDestino, // ID del usuario destino específico o null si es grupal por rol
        ?string $correoDestino, // Correo del destinatario o null
        string $titulo, // Título breve de la notificación
        string $mensaje // Contenido detallado de la notificación
    ): int { // Retorna el ID generado de la notificación
        // Prepara la consulta de inserción de notificación con estado inicial no leída (0)
        $stmt = $this->conexion->prepare("
            INSERT INTO notificaciones
                (idSolicitud, rolDestino, idUsuarioDestino, correoDestino, titulo, mensaje, leida)
            VALUES
                (:idSolicitud, :rolDestino, :idUsuarioDestino, :correoDestino, :titulo, :mensaje, 0)
        "); // Fin de la preparación de INSERT en notificaciones
        $stmt->execute([ // Ejecuta la inserción con los parámetros recibidos
            ':idSolicitud' => $idSolicitud, // Enlaza el ID de solicitud
            ':rolDestino' => $rolDestino, // Enlaza el rol destinatario
            ':idUsuarioDestino' => $idUsuarioDestino, // Enlaza el ID de usuario destino
            ':correoDestino' => $correoDestino, // Enlaza el correo de destino
            ':titulo' => $titulo, // Enlaza el título
            ':mensaje' => $mensaje, // Enlaza el mensaje
        ]); // Finaliza la ejecución de la consulta
        return (int)$this->conexion->lastInsertId(); // Devuelve el ID autoincremental de la notificación creada
    } // Cierra crearNotificacion

    public function listarSolicitudes(string $rol, ?string $estado = null, ?string $programa = null, ?string $categoria = null): array // Lista las solicitudes filtradas según rol, estado, programa y categoría
    { // Abre el cuerpo de listarSolicitudes
        $rolNorm = self::normalizarRol($rol); // Estandariza el nombre del rol del solicitante
        $where = []; // Inicializa el arreglo de condiciones SQL WHERE
        $params = []; // Inicializa el arreglo de parámetros para la consulta preparada

        if ($rolNorm === 'Nutricionista') { // Filtra solo solicitudes nutricionales para el Nutricionista
            $where[] = "s.categoria = 'Nutricion'"; // Agrega filtro fijo por categoría Nutricion
        } elseif ($rolNorm === 'Entrenador') { // Filtra solo solicitudes de entrenamiento para el Entrenador
            $where[] = "s.categoria = 'Entrenamiento'"; // Agrega filtro fijo por categoría Entrenamiento
        } elseif ($rolNorm === 'Administrador') { // Permite al Administrador filtrar opcionalmente por categoría
            // Admin puede visualizar TODAS las solicitudes y filtrar por Entrenamiento o Nutricion
            if ($categoria !== null && $categoria !== '' && $categoria !== 'Todas') { // Aplica el filtro si se indicó una categoría específica
                $where[] = "s.categoria = :categoria"; // Añade condición parametrizada de categoría
                $params[':categoria'] = $categoria; // Enlaza el valor de categoría recibido
            } // Cierra filtro opcional de categoría
        } // Cierra la selección de filtros por rol

        if ($estado !== null && $estado !== '' && $estado !== 'Todas') { // Verifica si se solicitó filtrar por estado
            $where[] = "s.estado = :estado"; // Añade condición parametrizada por estado de solicitud
            $params[':estado'] = $estado; // Enlaza el valor del estado a filtrar
        } // Cierra filtro por estado
        if ($programa !== null && $programa !== '' && $programa !== 'Todos') { // Verifica si se solicitó filtrar por nombre de programa
            $where[] = "s.programa = :programa"; // Añade condición parametrizada por programa
            $params[':programa'] = $programa; // Enlaza el nombre del programa a filtrar
        } // Cierra filtro por programa

        $estadoActivoUsuario = $this->condicionUsuarioActivo('u');
        $sql = "
            SELECT
                s.*,
                u.restriccionesAlimenticias AS usuarioRestriccionesAlimenticias,
                u.restriccionesFisicas AS usuarioRestriccionesFisicas,
                p.idPlanRecetado,
                p.planBase AS planNutriBase,
                p.nombrePlan,
                p.objetivo AS planObjetivo,
                p.restriccionesAlimenticias AS planRestriccionesAlimenticias,
                p.planModificado AS planNutriModificado,
                p.necesidades AS planNecesidades,
                p.caloriasDiarias,
                p.proteinasG,
                p.carbohidratosG,
                p.grasasG,
                p.desayuno,
                p.almuerzo,
                p.merienda,
                p.cena,
                p.hidratacionVasos,
                p.recomendaciones,
                p.fechaInicio AS planFechaInicio,
                p.fechaFin AS planFechaFin,
                p.nombreNutricionista,
                pe.idPlanEntrenoRecetado,
                pe.planBase AS planEntrenoBase,
                pe.nivel AS planEntrenoNivel,
                pe.objetivo AS planEntrenoObjetivo,
                pe.restriccionesFisicas AS planEntrenoRestricciones,
                pe.planModificado AS planEntrenoModificado,
                pe.duracionSemanas,
                pe.diasSemana,
                pe.duracionSesionMin,
                pe.rutinaDetalle,
                pe.adaptacionesMedicas,
                pe.recomendaciones AS planEntrenoRecomendaciones,
                pe.nombreEntrenador
            FROM solicitudes_contacto s
            LEFT JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
                AND {$estadoActivoUsuario}
            LEFT JOIN planes_nutricionales_recetados p ON p.idSolicitud = s.idSolicitud
            LEFT JOIN planes_entrenamiento_recetados pe ON pe.idSolicitud = s.idSolicitud
        "; // Fin de la consulta base de listado de solicitudes
        if (!empty($where)) { // Comprueba si existen cláusulas de filtrado acumuladas
            $sql .= " WHERE " . implode(' AND ', $where); // Concatena las condiciones WHERE separadas por AND
        } // Cierra la concatenación de WHERE
        $sql .= " ORDER BY FIELD(s.estado, 'Pendiente', 'Aceptada', 'Completada', 'Rechazada'), s.fechaCreacion DESC"; // Ordena priorizando solicitudes pendientes y más recientes

        $stmt = $this->conexion->prepare($sql); // Prepara la consulta dinámica en PDO
        $stmt->execute($params); // Ejecuta la consulta con los parámetros enlazados
        $filas = $stmt->fetchAll(); // Obtiene todas las filas resultantes de los JOIN

        // Deduplicar por idSolicitud manteniendo compatibilidad con ONLY_FULL_GROUP_BY
        $unicas = []; // Inicializa un mapa asociativo para evitar duplicados por JOIN múltiple
        foreach ($filas as $f) { // Recorre cada fila obtenida de la consulta
            $idSol = (int)$f['idSolicitud']; // Extrae el ID de la solicitud actual como entero
            if (!isset($unicas[$idSol])) { // Verifica si la solicitud aún no ha sido agregada
                $unicas[$idSol] = $f; // Almacena la primera ocurrencia de la solicitud
            } // Cierra la verificación de unicidad
        } // Cierra el ciclo de deduplicación
        return array_values($unicas); // Retorna el arreglo reindexado con solicitudes únicas
    } // Cierra listarSolicitudes

    public function obtenerNotificaciones(string $rol, ?int $idUsuario = null, ?string $correo = null, int $limite = 30): array // Obtiene las notificaciones recientes y el conteo de no leídas para un rol o cliente
    { // Abre el cuerpo de obtenerNotificaciones
        $rolNorm = self::normalizarRol($rol); // Normaliza el rol recibido
        $limite = max(1, min(100, $limite)); // Limita el número de resultados entre 1 y 100 por seguridad

        if ($rolNorm === 'Cliente') { // Si es Cliente, filtra únicamente sus notificaciones personales por ID o correo
            // Prepara consulta de notificaciones específicas del cliente ordenadas de más reciente a más antigua
            $stmt = $this->conexion->prepare("
                SELECT * FROM notificaciones
                WHERE rolDestino = 'Cliente'
                  AND (
                      (:idUsuario IS NOT NULL AND idUsuarioDestino = :idUsuario2)
                      OR (:correo IS NOT NULL AND LOWER(correoDestino) = LOWER(:correo2))
                  )
                ORDER BY fechaCreacion DESC
                LIMIT {$limite}
            "); // Fin de consulta preparada de notificaciones de Cliente
            $stmt->execute([ // Ejecuta la consulta enlazando ID de usuario y correo del cliente
                ':idUsuario' => $idUsuario, // Evalúa si el ID no es nulo
                ':idUsuario2' => $idUsuario, // Compara contra idUsuarioDestino
                ':correo' => $correo, // Evalúa si el correo no es nulo
                ':correo2' => $correo, // Compara contra correoDestino sin distinguir mayúsculas
            ]); // Finaliza la ejecución de la consulta
            $lista = $stmt->fetchAll(); // Obtiene la lista de notificaciones del cliente
        } else { // Si es staff (Administrador, Entrenador o Nutricionista), consulta por rolDestino
            // Prepara consulta de notificaciones dirigidas al rol profesional o administrativo
            $stmt = $this->conexion->prepare("
                SELECT * FROM notificaciones
                WHERE rolDestino = :rol
                ORDER BY fechaCreacion DESC
                LIMIT {$limite}
            "); // Fin de consulta preparada de notificaciones por rol
            $stmt->execute([':rol' => $rolNorm]); // Ejecuta la consulta con el rol normalizado
            $lista = $stmt->fetchAll(); // Recupera las notificaciones correspondientes al rol
        } // Cierra bifurcación entre Cliente y demás roles

        $noLeidas = 0; // Inicializa el contador de notificaciones sin leer
        foreach ($lista as $n) { // Recorre las notificaciones recuperadas
            if ((int)$n['leida'] === 0) { // Comprueba si la notificación actual está marcada como no leída
                $noLeidas++; // Incrementa el contador de no leídas
            } // Cierra la condición de estado no leído
        } // Cierra el ciclo de conteo

        return [ // Devuelve tanto el listado de notificaciones como el total sin leer
            'notificaciones' => $lista, // Arreglo de registros de notificaciones
            'noLeidas' => $noLeidas, // Número de notificaciones pendientes de lectura
        ]; // Cierra el arreglo de retorno
    } // Cierra obtenerNotificaciones

    public function marcarNotificacionLeida(string $rol, ?int $idNotificacion = null, bool $todas = false, ?int $idUsuario = null, ?string $correo = null): void // Marca una o todas las notificaciones como leídas según rol y destinatario
    { // Abre el cuerpo de marcarNotificacionLeida
        $rolNorm = self::normalizarRol($rol); // Normaliza el rol del usuario autenticado
        if ($todas) { // Verifica si se solicitó marcar todas las notificaciones como leídas
            if ($rolNorm === 'Cliente') { // Si es Cliente, actualiza únicamente sus propias notificaciones
                // Prepara la actualización masiva de notificaciones leídas para el cliente por ID o correo
                $stmt = $this->conexion->prepare("
                    UPDATE notificaciones
                    SET leida = 1
                    WHERE rolDestino = 'Cliente'
                      AND (
                          (:idUsuario IS NOT NULL AND idUsuarioDestino = :idUsuario2)
                          OR (:correo IS NOT NULL AND LOWER(correoDestino) = LOWER(:correo2))
                      )
                "); // Fin de consulta UPDATE para cliente
                $stmt->execute([ // Ejecuta la actualización con los identificadores del cliente
                    ':idUsuario' => $idUsuario, // Comprueba presencia de ID de usuario
                    ':idUsuario2' => $idUsuario, // Coincide con idUsuarioDestino
                    ':correo' => $correo, // Comprueba presencia de correo
                    ':correo2' => $correo, // Coincide con correoDestino en minúsculas
                ]); // Finaliza la ejecución de UPDATE
            } else { // Para roles administrativos o profesionales, marca todas las del rol
                $stmt = $this->conexion->prepare("UPDATE notificaciones SET leida = 1 WHERE rolDestino = :rol"); // Prepara UPDATE masivo por rolDestino
                $stmt->execute([':rol' => $rolNorm]); // Ejecuta el UPDATE para el rol normalizado
            } // Cierra bifurcación entre Cliente y staff
            return; // Finaliza tras marcar todas las notificaciones
        } // Cierra el bloque de marcado masivo

        if ($idNotificacion) { // Si se indicó un ID puntual de notificación, actualiza solo ese registro
            $stmt = $this->conexion->prepare("UPDATE notificaciones SET leida = 1 WHERE idNotificacion = :id AND rolDestino = :rol"); // Prepara UPDATE individual verificando coincidencia de rol
            $stmt->execute([':id' => $idNotificacion, ':rol' => $rolNorm]); // Ejecuta la actualización de la notificación indicada
        } // Cierra validación de ID de notificación
    } // Cierra marcarNotificacionLeida

    public function gestionarSolicitud(int $idSolicitud, string $rolActor, int $idActor, string $nombreActor, array $datos): array // Actualiza estado, asignación y notas de una solicitud y notifica a los involucrados
    { // Abre el cuerpo de gestionarSolicitud
        $stmt = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); // Prepara la búsqueda de la solicitud objetivo
        $stmt->execute([':id' => $idSolicitud]); // Ejecuta la búsqueda por ID
        $solicitud = $stmt->fetch(); // Obtiene el registro actual de la solicitud
        if (!$solicitud) { // Verifica si la solicitud existe en base de datos
            throw new RuntimeException('Solicitud no encontrada.'); // Lanza excepción si no se encontró la solicitud
        } // Cierra validación de existencia

        $estadoNuevo = trim((string)($datos['estado'] ?? $solicitud['estado'])); // Determina el nuevo estado o conserva el actual
        $estadosValidos = ['Pendiente', 'Aceptada', 'Rechazada', 'Completada']; // Define la lista blanca de estados permitidos
        if (!in_array($estadoNuevo, $estadosValidos, true)) { // Comprueba estrictamente que el estado sea válido
            throw new InvalidArgumentException('Estado no válido.'); // Lanza excepción si el estado no pertenece a la lista permitida
        } // Cierra validación de estado

        $asignadoA = array_key_exists('asignadoA', $datos) // Comprueba si se envió explícitamente el nombre del profesional asignado
            ? trim((string)$datos['asignadoA']) // Limpia el valor recibido para asignadoA
            : ($solicitud['asignadoA'] ?? ''); // Mantiene el valor previo si no se envió en la petición
        $idProfesionalAsignado = array_key_exists('idProfesionalAsignado', $datos) && $datos['idProfesionalAsignado'] !== '' // Comprueba si se proporcionó un ID de profesional asignado
            ? (int)$datos['idProfesionalAsignado'] // Convierte a entero el ID recibido
            : ($solicitud['idProfesionalAsignado'] ? (int)$solicitud['idProfesionalAsignado'] : null); // Conserva el ID previo o null si no había asignación
        $notasGestion = array_key_exists('notasGestion', $datos) // Verifica si se enviaron notas de gestión
            ? trim((string)$datos['notasGestion']) // Limpia las nuevas notas de gestión
            : ($solicitud['notasGestion'] ?? ''); // Conserva las notas previas si no se modificaron

        if ($estadoNuevo === 'Aceptada' && $asignadoA === '') { // Si se acepta sin especificar responsable, asigna automáticamente al actor actual
            $asignadoA = $nombreActor; // Asigna el nombre del usuario que gestiona la solicitud
            $idProfesionalAsignado = $idActor; // Asigna el ID del usuario que gestiona la solicitud
        } // Cierra la autoasignación al aceptar

        // Prepara y ejecuta la actualización de estado, profesional asignado y notas en solicitudes_contacto
        $this->conexion->prepare("
            UPDATE solicitudes_contacto
            SET estado = :estado,
                asignadoA = :asignadoA,
                idProfesionalAsignado = :idProf,
                notasGestion = :notas
            WHERE idSolicitud = :id
        ")->execute([ // Ejecuta el UPDATE con los valores actualizados
            ':estado' => $estadoNuevo, // Enlaza el nuevo estado
            ':asignadoA' => $asignadoA !== '' ? $asignadoA : null, // Enlaza el nombre del asignado o null
            ':idProf' => $idProfesionalAsignado, // Enlaza el ID del profesional asignado
            ':notas' => $notasGestion !== '' ? $notasGestion : null, // Enlaza las notas de gestión o null
            ':id' => $idSolicitud, // Enlaza el ID de la solicitud a actualizar
        ]); // Finaliza la actualización de la solicitud

        $rolNorm = self::normalizarRol($rolActor); // Normaliza el rol de quien ejecutó la gestión
        // Marca como leídas las notificaciones de esta solicitud correspondientes al rol del actor
        $this->conexion->prepare("
            UPDATE notificaciones SET leida = 1
            WHERE idSolicitud = :idSolicitud AND rolDestino = :rol
        ")->execute([':idSolicitud' => $idSolicitud, ':rol' => $rolNorm]); // Ejecuta el marcado de lectura

        if ($rolNorm === 'Administrador' && $solicitud['categoria'] === 'Entrenamiento' && $estadoNuevo === 'Aceptada') { // Si un Administrador aprueba una solicitud de Entrenamiento, avisa al Entrenador
            $quien = $asignadoA !== '' ? " (asignado a {$asignadoA})" : ''; // Prepara texto adicional indicando a quién se asignó
            $this->crearNotificacion( // Genera notificación para el rol Entrenador
                $idSolicitud, // Vincula la solicitud aprobada
                'Entrenador', // Define el rol destinatario Entrenador
                $idProfesionalAsignado, // Dirige al ID del entrenador asignado si existe
                null, // Sin correo directo
                "Solicitud aprobada por Administración: {$solicitud['programa']}", // Título de la notificación de aprobación
                "La solicitud de {$solicitud['nombre']} para \"{$solicitud['programa']}\" fue aprobada por {$nombreActor}{$quien}." // Detalle de quién aprobó y a quién se asignó
            ); // Finaliza creación de notificación al entrenador
        } // Cierra notificación especial de aprobación administrativa

        if (in_array($estadoNuevo, ['Aceptada', 'Rechazada', 'Completada'], true)) { // Notifica al cliente cuando la solicitud pasa a un estado definitivo o de avance
            $idUsuarioCli = $solicitud['idUsuarioCliente'] // Obtiene el ID de usuario del cliente si ya estaba vinculado
                ? (int)$solicitud['idUsuarioCliente'] // Convierte el ID almacenado a entero
                : $this->buscarIdUsuarioPorCorreo($solicitud['correo']); // Busca el ID por correo si aún no estaba vinculado

            $tituloCli = $estadoNuevo === 'Aceptada' // Selecciona el título de notificación según el nuevo estado
                ? "¡Tu solicitud de {$solicitud['programa']} fue aceptada!" // Título cuando fue aceptada
                : ($estadoNuevo === 'Completada' // Comprueba si el estado es Completada
                    ? "Solicitud de {$solicitud['programa']} completada" // Título cuando fue completada
                    : "Actualización en tu solicitud de {$solicitud['programa']}"); // Título genérico para rechazo u otro cambio

            $msgCli = $estadoNuevo === 'Aceptada' // Construye el cuerpo del mensaje para el cliente
                ? "{$nombreActor} ({$rolNorm}) aceptó tu solicitud para \"{$solicitud['programa']}\"." // Mensaje cuando la solicitud es aceptada
                : "{$nombreActor} ({$rolNorm}) actualizó tu solicitud de \"{$solicitud['programa']}\" a estado: {$estadoNuevo}."; // Mensaje informativo del nuevo estado

            if ($notasGestion !== '') { // Anexa las notas de gestión al mensaje si el profesional escribió alguna
                $msgCli .= " Notas: {$notasGestion}"; // Agrega el texto de notas al mensaje del cliente
            } // Cierra adición de notas

            $this->crearNotificacion( // Crea la notificación destinada al Cliente
                $idSolicitud, // Asocia la notificación a la solicitud
                'Cliente', // Rol destinatario Cliente
                $idUsuarioCli, // ID del usuario cliente si está registrado
                $solicitud['correo'], // Correo del solicitante para coincidencia directa
                $tituloCli, // Título calculado para el cliente
                $msgCli // Mensaje completo con actor, estado y notas
            ); // Finaliza la creación de notificación al cliente
        } // Cierra bloque de notificación al cliente

        $stmtReload = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); // Prepara consulta para recargar el estado actualizado de la solicitud
        $stmtReload->execute([':id' => $idSolicitud]); // Ejecuta la consulta de recarga
        return $stmtReload->fetch() ?: $solicitud; // Retorna el registro actualizado o el previo como respaldo
    } // Cierra gestionarSolicitud

    public function recetarPlanNutricional(?int $idSolicitud, int $idNutricionistaUsuario, string $nombreNutricionista, array $datos): array // Crea o actualiza un plan nutricional recetado, sincroniza tablas legacy y notifica al cliente
    { // Abre el cuerpo de recetarPlanNutricional
        $solicitud = null; // Inicializa la solicitud vinculada como nula por si es receta directa
        if ($idSolicitud && $idSolicitud > 0) { // Comprueba si se recibió un ID válido de solicitud
            $stmt = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); // Prepara la consulta para recuperar la solicitud asociada
            $stmt->execute([':id' => $idSolicitud]); // Ejecuta la búsqueda por idSolicitud
            $solicitud = $stmt->fetch() ?: null; // Guarda el registro encontrado o null si no existe
        } // Cierra la carga opcional de solicitud

        $correoCliente = trim((string)($datos['correoCliente'] ?? ($solicitud['correo'] ?? ''))); // Obtiene el correo del cliente desde el formulario o la solicitud
        $nombreCliente = trim((string)($datos['nombreCliente'] ?? ($solicitud['nombre'] ?? ''))); // Obtiene el nombre del cliente desde el formulario o la solicitud
        if ($correoCliente === '' || $nombreCliente === '') { // Valida que existan tanto correo como nombre del destinatario
            throw new InvalidArgumentException('Debes seleccionar un usuario válido para recetar el plan nutricional.'); // Lanza excepción si falta identificar al cliente
        } // Cierra validación del cliente

        $planBase = trim((string)($datos['planBase'] ?? '')); // Extrae el nombre del plan base de referencia
        $nombrePlan = trim((string)($datos['nombrePlan'] ?? '')); // Extrae el nombre asignado al plan nutricional
        $objetivo = trim((string)($datos['objetivo'] ?? '')); // Extrae el objetivo nutricional principal
        $restriccionesArr = $datos['restriccionesAlimenticias'] ?? ''; // Obtiene las restricciones alimenticias como arreglo o cadena
        $restriccionesTexto = is_array($restriccionesArr) // Convierte las restricciones a un texto separado por comas si vienen como arreglo
            ? implode(', ', array_filter(array_map('trim', $restriccionesArr))) // Limpia y concatena cada restricción no vacía
            : trim((string)$restriccionesArr); // Limpia directamente la cadena de restricciones
        $planModificado = !empty($datos['planModificado']) || $restriccionesTexto !== '' ? 1 : 0; // Marca el plan como adaptado si se indicó o si existen restricciones

        $necesidades = trim((string)($datos['necesidades'] ?? ($solicitud['mensaje'] ?? ''))); // Recupera las necesidades del cliente o el mensaje original de su solicitud
        $calorias = max(800, min(8000, (int)($datos['caloriasDiarias'] ?? 2000))); // Normaliza las calorías diarias dentro del rango seguro 800-8000 kcal
        $proteinas = max(20, min(500, (int)($datos['proteinasG'] ?? 140))); // Normaliza los gramos de proteína entre 20 y 500 g
        $carbohidratos = max(10, min(900, (int)($datos['carbohidratosG'] ?? 220))); // Normaliza los gramos de carbohidratos entre 10 y 900 g
        $grasas = max(15, min(300, (int)($datos['grasasG'] ?? 65))); // Normaliza los gramos de grasas entre 15 y 300 g
        $hidratacion = max(4, min(20, (int)($datos['hidratacionVasos'] ?? 8))); // Normaliza la meta de hidratación entre 4 y 20 vasos diarios
        $desayuno = trim((string)($datos['desayuno'] ?? '')); // Extrae el detalle del desayuno
        $almuerzo = trim((string)($datos['almuerzo'] ?? '')); // Extrae el detalle del almuerzo
        $merienda = trim((string)($datos['merienda'] ?? '')); // Extrae el detalle de la merienda
        $cena = trim((string)($datos['cena'] ?? '')); // Extrae el detalle de la cena
        $recomendaciones = trim((string)($datos['recomendaciones'] ?? '')); // Extrae las recomendaciones nutricionales generales
        $fechaInicio = trim((string)($datos['fechaInicio'] ?? date('Y-m-d'))); // Define la fecha de inicio o usa la fecha actual por defecto
        $fechaFin = trim((string)($datos['fechaFin'] ?? date('Y-m-d', strtotime('+30 days')))); // Define la fecha de finalización o suma 30 días por defecto

        if ($nombrePlan === '' || $objetivo === '') { // Valida que el nombre del plan y el objetivo no estén vacíos
            throw new InvalidArgumentException('El nombre del plan y el objetivo nutricional son obligatorios.'); // Lanza excepción si faltan campos esenciales del plan
        } // Cierra validación de campos obligatorios del plan

        $idUsuarioCliente = !empty($datos['idUsuarioCliente']) // Determina el ID de usuario del cliente priorizando el dato explícito
            ? (int)$datos['idUsuarioCliente'] // Convierte a entero el ID enviado en los datos
            : (($solicitud && !empty($solicitud['idUsuarioCliente'])) // En su defecto, revisa si la solicitud ya tiene usuario vinculado
                ? (int)$solicitud['idUsuarioCliente'] // Usa el ID almacenado en la solicitud
                : $this->buscarIdUsuarioPorCorreo($correoCliente)); // Como último recurso, busca el usuario en BD por correo

        $this->conexion->beginTransaction(); // Inicia transacción para actualizar solicitud, guardar plan y emitir notificaciones atómicamente
        try { // Abre bloque protegido de la transacción
            if ($solicitud) { // Si existe solicitud vinculada, la marca como Aceptada y asignada al nutricionista
                // Prepara y ejecuta la actualización de la solicitud con los datos del nutricionista y nota del plan
                $this->conexion->prepare("
                    UPDATE solicitudes_contacto
                    SET estado = 'Aceptada',
                        idUsuarioCliente = COALESCE(idUsuarioCliente, :idCli),
                        asignadoA = :nutri,
                        idProfesionalAsignado = :idNutri,
                        notasGestion = :notas
                    WHERE idSolicitud = :id
                ")->execute([ // Enlaza los valores de gestión de la solicitud
                    ':idCli' => $idUsuarioCliente, // Vincula el ID de cliente si no estaba guardado
                    ':nutri' => $nombreNutricionista, // Asigna el nombre del nutricionista responsable
                    ':idNutri' => $idNutricionistaUsuario, // Asigna el ID del nutricionista responsable
                    ':notas' => "Plan nutricional recetado: {$nombrePlan}" . ($planModificado ? " (Adaptado: {$restriccionesTexto})" : ''), // Registra en notas el nombre del plan y si fue adaptado
                    ':id' => (int)$solicitud['idSolicitud'], // Identifica la solicitud a actualizar
                ]); // Finaliza la actualización de solicitudes_contacto
            } // Cierra actualización condicional de solicitud

            $idPlanExistente = null; // Inicializa el identificador de un plan existente para decidir entre UPDATE o INSERT
            if (!empty($datos['idPlanRecetado'])) { // Verifica si se recibió un ID explícito de plan para editar
                $idPlanExistente = (int)$datos['idPlanRecetado']; // Usa el ID de plan proporcionado
            } elseif ($solicitud) { // Si hay solicitud asociada, comprueba si ya tiene un plan nutricional previo
                $chk = $this->conexion->prepare("SELECT idPlanRecetado FROM planes_nutricionales_recetados WHERE idSolicitud = :id LIMIT 1"); // Prepara búsqueda de plan existente por idSolicitud
                $chk->execute([':id' => (int)$solicitud['idSolicitud']]); // Ejecuta la consulta de verificación
                $idPlanExistente = $chk->fetchColumn() ? (int)$chk->fetchColumn() : null; // Verifica si hubo resultado en la consulta
                if (!$idPlanExistente) { // Revalida obteniendo la columna en una variable temporal para recuperar el ID exacto
                    $chk2 = $this->conexion->prepare("SELECT idPlanRecetado FROM planes_nutricionales_recetados WHERE idSolicitud = :id LIMIT 1"); // Prepara segunda consulta de verificación por idSolicitud
                    $chk2->execute([':id' => (int)$solicitud['idSolicitud']]); // Ejecuta la segunda consulta
                    $val = $chk2->fetchColumn(); // Almacena el valor de la columna idPlanRecetado
                    $idPlanExistente = $val ? (int)$val : null; // Convierte a entero si existe o mantiene null
                } // Cierra la segunda comprobación
            } // Cierra la determinación de plan existente

            if ($idPlanExistente) { // Si ya existe un plan, actualiza todos sus campos
                // Prepara y ejecuta la actualización completa del plan nutricional existente
                $this->conexion->prepare("
                    UPDATE planes_nutricionales_recetados
                    SET idUsuarioCliente = :idUsuarioCliente,
                        correoCliente = :correoCliente,
                        nombreCliente = :nombreCliente,
                        idNutricionistaUsuario = :idNutricionistaUsuario,
                        nombreNutricionista = :nombreNutricionista,
                        planBase = :planBase,
                        nombrePlan = :nombrePlan,
                        objetivo = :objetivo,
                        restriccionesAlimenticias = :restricciones,
                        planModificado = :planModificado,
                        necesidades = :necesidades,
                        caloriasDiarias = :caloriasDiarias,
                        proteinasG = :proteinasG,
                        carbohidratosG = :carbohidratosG,
                        grasasG = :grasasG,
                        desayuno = :desayuno,
                        almuerzo = :almuerzo,
                        merienda = :merienda,
                        cena = :cena,
                        hidratacionVasos = :hidratacionVasos,
                        recomendaciones = :recomendaciones,
                        fechaInicio = :fechaInicio,
                        fechaFin = :fechaFin
                    WHERE idPlanRecetado = :idPlan
                ")->execute([ // Enlaza todos los parámetros del plan actualizado
                    ':idUsuarioCliente' => $idUsuarioCliente, // ID del usuario cliente
                    ':correoCliente' => $correoCliente, // Correo del cliente
                    ':nombreCliente' => $nombreCliente, // Nombre del cliente
                    ':idNutricionistaUsuario' => $idNutricionistaUsuario, // ID del nutricionista
                    ':nombreNutricionista' => $nombreNutricionista, // Nombre del nutricionista
                    ':planBase' => $planBase !== '' ? $planBase : $nombrePlan, // Plan base o el nombre del plan si está vacío
                    ':nombrePlan' => $nombrePlan, // Nombre del plan recetado
                    ':objetivo' => $objetivo, // Objetivo nutricional
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null, // Restricciones alimenticias o null
                    ':planModificado' => $planModificado, // Bandera de plan modificado (1 o 0)
                    ':necesidades' => $necesidades !== '' ? $necesidades : null, // Necesidades particulares o null
                    ':caloriasDiarias' => $calorias, // Calorías diarias objetivo
                    ':proteinasG' => $proteinas, // Gramos diarios de proteína
                    ':carbohidratosG' => $carbohidratos, // Gramos diarios de carbohidratos
                    ':grasasG' => $grasas, // Gramos diarios de grasa
                    ':desayuno' => $desayuno !== '' ? $desayuno : null, // Menú de desayuno o null
                    ':almuerzo' => $almuerzo !== '' ? $almuerzo : null, // Menú de almuerzo o null
                    ':merienda' => $merienda !== '' ? $merienda : null, // Menú de merienda o null
                    ':cena' => $cena !== '' ? $cena : null, // Menú de cena o null
                    ':hidratacionVasos' => $hidratacion, // Vasos de agua recomendados
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null, // Recomendaciones adicionales o null
                    ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : null, // Fecha de inicio del plan o null
                    ':fechaFin' => $fechaFin !== '' ? $fechaFin : null, // Fecha de fin del plan o null
                    ':idPlan' => $idPlanExistente, // ID del plan existente a actualizar
                ]); // Finaliza la ejecución del UPDATE
                $idFinal = $idPlanExistente; // Conserva el ID del plan actualizado para retornarlo al final
            } else { // Si no existe un plan previo, inserta un nuevo registro
                // Prepara y ejecuta la inserción de un nuevo plan nutricional recetado
                $this->conexion->prepare("
                    INSERT INTO planes_nutricionales_recetados (
                        idSolicitud, idUsuarioCliente, correoCliente, nombreCliente,
                        idNutricionistaUsuario, nombreNutricionista, planBase, nombrePlan, objetivo,
                        restriccionesAlimenticias, planModificado, necesidades,
                        caloriasDiarias, proteinasG, carbohidratosG, grasasG,
                        desayuno, almuerzo, merienda, cena, hidratacionVasos,
                        recomendaciones, fechaInicio, fechaFin
                    ) VALUES (
                        :idSolicitud, :idUsuarioCliente, :correoCliente, :nombreCliente,
                        :idNutricionistaUsuario, :nombreNutricionista, :planBase, :nombrePlan, :objetivo,
                        :restricciones, :planModificado, :necesidades,
                        :caloriasDiarias, :proteinasG, :carbohidratosG, :grasasG,
                        :desayuno, :almuerzo, :merienda, :cena, :hidratacionVasos,
                        :recomendaciones, :fechaInicio, :fechaFin
                    )
                ")->execute([ // Enlaza los valores del nuevo plan nutricional
                    ':idSolicitud' => $solicitud ? (int)$solicitud['idSolicitud'] : null, // ID de la solicitud asociada o null
                    ':idUsuarioCliente' => $idUsuarioCliente, // ID del usuario cliente
                    ':correoCliente' => $correoCliente, // Correo del cliente
                    ':nombreCliente' => $nombreCliente, // Nombre del cliente
                    ':idNutricionistaUsuario' => $idNutricionistaUsuario, // ID del nutricionista
                    ':nombreNutricionista' => $nombreNutricionista, // Nombre del nutricionista
                    ':planBase' => $planBase !== '' ? $planBase : $nombrePlan, // Nombre del plan base o del plan
                    ':nombrePlan' => $nombrePlan, // Nombre del plan nutricional
                    ':objetivo' => $objetivo, // Objetivo nutricional
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null, // Restricciones alimenticias o null
                    ':planModificado' => $planModificado, // Indicador de adaptación del plan
                    ':necesidades' => $necesidades !== '' ? $necesidades : null, // Notas de necesidades o null
                    ':caloriasDiarias' => $calorias, // Calorías diarias
                    ':proteinasG' => $proteinas, // Proteínas diarias en gramos
                    ':carbohidratosG' => $carbohidratos, // Carbohidratos diarios en gramos
                    ':grasasG' => $grasas, // Grasas diarias en gramos
                    ':desayuno' => $desayuno !== '' ? $desayuno : null, // Detalle de desayuno o null
                    ':almuerzo' => $almuerzo !== '' ? $almuerzo : null, // Detalle de almuerzo o null
                    ':merienda' => $merienda !== '' ? $merienda : null, // Detalle de merienda o null
                    ':cena' => $cena !== '' ? $cena : null, // Detalle de cena o null
                    ':hidratacionVasos' => $hidratacion, // Vasos de hidratación diaria
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null, // Recomendaciones adicionales o null
                    ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : null, // Fecha de inicio o null
                    ':fechaFin' => $fechaFin !== '' ? $fechaFin : null, // Fecha de finalización o null
                ]); // Finaliza la inserción del nuevo plan
                $idFinal = (int)$this->conexion->lastInsertId(); // Obtiene el ID autoincremental recién insertado
            } // Cierra bifurcación entre actualización e inserción

            $this->sincronizarPlanAlimenticioLegacy( // Replica el plan en la tabla heredada planes_alimenticios si aplica
                $idUsuarioCliente, // ID de usuario del cliente
                $idNutricionistaUsuario, // ID de usuario del nutricionista
                $nombrePlan, // Nombre del plan nutricional
                $objetivo, // Objetivo del plan
                $fechaInicio, // Fecha de inicio
                $fechaFin, // Fecha de fin
                $recomendaciones // Observaciones o recomendaciones
            ); // Finaliza la sincronización legacy

            if ($solicitud) { // Si proviene de una solicitud, marca como leídas las notificaciones del Nutricionista
                // Actualiza el estado de lectura de notificaciones nutricionales de esa solicitud
                $this->conexion->prepare("
                    UPDATE notificaciones SET leida = 1
                    WHERE idSolicitud = :idSolicitud AND rolDestino = 'Nutricionista'
                ")->execute([':idSolicitud' => (int)$solicitud['idSolicitud']]); // Ejecuta el marcado de notificaciones leídas
            } // Cierra marcado condicional de notificaciones

            $extraMod = $planModificado && $restriccionesTexto !== '' // Construye sufijo informativo si el plan se adaptó a restricciones
                ? " Adaptado a restricciones: {$restriccionesTexto}." // Texto que menciona las restricciones consideradas
                : ''; // Cadena vacía si no hubo restricciones específicas

            $this->crearNotificacion( // Notifica al cliente que su plan nutricional ya está disponible
                $solicitud ? (int)$solicitud['idSolicitud'] : null, // Asocia el ID de solicitud si corresponde
                'Cliente', // Destinatario de rol Cliente
                $idUsuarioCliente, // ID del usuario cliente
                $correoCliente, // Correo del cliente
                "¡Tu plan nutricional \"{$nombrePlan}\" está listo!", // Título de la notificación nutricional
                "Tu nutricionista {$nombreNutricionista} ha recetado tu plan ({$calorias} kcal/día · {$proteinas}g prot · {$carbohidratos}g carb · {$grasas}g grasas).{$extraMod}" // Resumen de macros y adaptaciones del plan
            ); // Finaliza creación de notificación al cliente

            $this->conexion->commit(); // Confirma toda la transacción en base de datos

            $stmtPlan = $this->conexion->prepare("SELECT * FROM planes_nutricionales_recetados WHERE idPlanRecetado = :id LIMIT 1"); // Prepara consulta para recuperar el registro guardado
            $stmtPlan->execute([':id' => $idFinal]); // Ejecuta la consulta por el ID final del plan
            return $stmtPlan->fetch() ?: []; // Devuelve los datos completos del plan guardado o arreglo vacío
        } catch (Throwable $e) { // Captura cualquier excepción durante el proceso transaccional
            if ($this->conexion->inTransaction()) { // Comprueba si la transacción sigue activa
                $this->conexion->rollBack(); // Revierte todos los cambios realizados en la transacción
            } // Cierra la verificación de transacción
            throw $e; // Relanza el error para ser gestionado en el endpoint o llamador
        } // Cierra el bloque catch
    } // Cierra recetarPlanNutricional

    public function recetarPlanEntrenamiento(?int $idSolicitud, int $idEntrenadorUsuario, string $nombreEntrenador, array $datos): array // Crea o actualiza un plan de entrenamiento recetado, sincroniza tablas legacy y notifica al cliente
    { // Abre el cuerpo de recetarPlanEntrenamiento
        $solicitud = null; // Inicializa la solicitud vinculada como nula para permitir receta directa
        if ($idSolicitud && $idSolicitud > 0) { // Comprueba si se proporcionó un ID de solicitud válido
            $stmt = $this->conexion->prepare("SELECT * FROM solicitudes_contacto WHERE idSolicitud = :id LIMIT 1"); // Prepara la consulta de la solicitud relacionada
            $stmt->execute([':id' => $idSolicitud]); // Ejecuta la búsqueda por ID de solicitud
            $solicitud = $stmt->fetch() ?: null; // Almacena el registro hallado o null si no existe
        } // Cierra carga condicional de solicitud

        $correoCliente = trim((string)($datos['correoCliente'] ?? ($solicitud['correo'] ?? ''))); // Toma el correo del cliente desde el payload o la solicitud
        $nombreCliente = trim((string)($datos['nombreCliente'] ?? ($solicitud['nombre'] ?? ''))); // Toma el nombre del cliente desde el payload o la solicitud
        if ($correoCliente === '' || $nombreCliente === '') { // Verifica que el destinatario tenga nombre y correo
            throw new InvalidArgumentException('Debes seleccionar un usuario válido para recetar el plan de entrenamiento.'); // Lanza excepción si faltan datos del cliente
        } // Cierra validación de usuario cliente

        $planBase = trim((string)($datos['planBase'] ?? '')); // Extrae el nombre del plan base de entrenamiento
        $programa = trim((string)($datos['programa'] ?? ($solicitud['programa'] ?? 'Entrenamiento Personal 1 a 1'))); // Obtiene el programa o usa el valor por defecto
        $nivel = trim((string)($datos['nivel'] ?? 'Intermedio')); // Obtiene el nivel del plan o usa Intermedio por defecto
        $objetivo = trim((string)($datos['objetivo'] ?? '')); // Extrae el objetivo del entrenamiento
        $restriccionesArr = $datos['restriccionesFisicas'] ?? ''; // Obtiene las restricciones físicas como arreglo o texto
        $restriccionesTexto = is_array($restriccionesArr) // Normaliza las restricciones físicas a una cadena separada por comas
            ? implode(', ', array_filter(array_map('trim', $restriccionesArr))) // Limpia y une elementos no vacíos del arreglo
            : trim((string)$restriccionesArr); // Limpia directamente la cadena recibida
        $planModificado = !empty($datos['planModificado']) || $restriccionesTexto !== '' ? 1 : 0; // Indica si el plan fue modificado o adaptado por condiciones físicas

        $duracionSemanas = max(1, min(52, (int)($datos['duracionSemanas'] ?? 4))); // Acota la duración del plan entre 1 y 52 semanas
        $diasSemana = max(1, min(7, (int)($datos['diasSemana'] ?? 4))); // Acota la frecuencia semanal entre 1 y 7 días
        $duracionSesionMin = max(15, min(180, (int)($datos['duracionSesionMin'] ?? 60))); // Acota la duración de cada sesión entre 15 y 180 minutos
        $rutinaDetalle = trim((string)($datos['rutinaDetalle'] ?? '')); // Extrae el detalle completo de la rutina
        $adaptacionesMedicas = trim((string)($datos['adaptacionesMedicas'] ?? '')); // Extrae las adaptaciones médicas o biomecánicas opcionales
        $recomendaciones = trim((string)($datos['recomendaciones'] ?? '')); // Extrae las recomendaciones generales del entrenador
        $fechaInicio = trim((string)($datos['fechaInicio'] ?? date('Y-m-d'))); // Obtiene la fecha de inicio o asigna hoy por defecto
        $fechaFin = trim((string)($datos['fechaFin'] ?? date('Y-m-d', strtotime("+{$duracionSemanas} weeks")))); // Obtiene la fecha fin o la calcula sumando las semanas de duración

        if ($planBase === '' || $objetivo === '' || $rutinaDetalle === '') { // Valida que existan plan base, objetivo y rutina detallada
            throw new InvalidArgumentException('El plan base, objetivo y detalle de la rutina son obligatorios.'); // Lanza excepción si falta algún campo obligatorio
        } // Cierra validación de campos obligatorios del plan

        $idUsuarioCliente = !empty($datos['idUsuarioCliente']) // Resuelve el ID de usuario del cliente priorizando el parámetro explícito
            ? (int)$datos['idUsuarioCliente'] // Convierte el ID recibido a entero
            : (($solicitud && !empty($solicitud['idUsuarioCliente'])) // En caso contrario, revisa si la solicitud ya lo tiene asociado
                ? (int)$solicitud['idUsuarioCliente'] // Usa el ID guardado en la solicitud
                : $this->buscarIdUsuarioPorCorreo($correoCliente)); // Si no, busca al usuario por su correo electrónico

        $this->conexion->beginTransaction(); // Inicia una transacción para mantener consistencia en todas las escrituras
        try { // Inicia bloque transaccional protegido
            if ($solicitud) { // Si el plan atiende una solicitud existente, actualiza su estado y asignación
                // Prepara y ejecuta la actualización de la solicitud con los datos del entrenador y nota de receta
                $this->conexion->prepare("
                    UPDATE solicitudes_contacto
                    SET estado = 'Aceptada',
                        idUsuarioCliente = COALESCE(idUsuarioCliente, :idCli),
                        asignadoA = :entrenador,
                        idProfesionalAsignado = :idEnt,
                        notasGestion = :notas
                    WHERE idSolicitud = :id
                ")->execute([ // Enlaza los parámetros de actualización de la solicitud
                    ':idCli' => $idUsuarioCliente, // Vincula el ID de usuario cliente si estaba vacío
                    ':entrenador' => $nombreEntrenador, // Registra el nombre del entrenador asignado
                    ':idEnt' => $idEntrenadorUsuario, // Registra el ID del entrenador asignado
                    ':notas' => "Plan de entrenamiento recetado: {$planBase}" . ($planModificado ? " (Adaptado: {$restriccionesTexto})" : ''), // Deja constancia del plan y sus adaptaciones
                    ':id' => (int)$solicitud['idSolicitud'], // Identifica la solicitud objetivo
                ]); // Finaliza el UPDATE de solicitudes_contacto
            } // Cierra actualización condicional de la solicitud

            $idExistente = !empty($datos['idPlanEntrenoRecetado']) ? (int)$datos['idPlanEntrenoRecetado'] : null; // Verifica si se envió un ID de plan existente para actualizar
            if (!$idExistente && $solicitud) { // Si no llegó ID explícito pero hay solicitud, busca si ya existe un plan asociado
                $chk = $this->conexion->prepare("SELECT idPlanEntrenoRecetado FROM planes_entrenamiento_recetados WHERE idSolicitud = :id LIMIT 1"); // Prepara consulta de existencia por idSolicitud
                $chk->execute([':id' => (int)$solicitud['idSolicitud']]); // Ejecuta la búsqueda por solicitud
                $val = $chk->fetchColumn(); // Obtiene el ID del plan si existe
                $idExistente = $val ? (int)$val : null; // Convierte a entero o mantiene null
            } // Cierra búsqueda de plan existente

            if ($idExistente) { // Si existe un plan previo, actualiza su contenido completo
                // Prepara y ejecuta el UPDATE del plan de entrenamiento recetado
                $this->conexion->prepare("
                    UPDATE planes_entrenamiento_recetados
                    SET idUsuarioCliente = :idCli,
                        correoCliente = :correo,
                        nombreCliente = :nombre,
                        idEntrenadorUsuario = :idEnt,
                        nombreEntrenador = :nomEnt,
                        planBase = :planBase,
                        programa = :programa,
                        nivel = :nivel,
                        objetivo = :objetivo,
                        restriccionesFisicas = :restricciones,
                        planModificado = :planModificado,
                        duracionSemanas = :semanas,
                        diasSemana = :dias,
                        duracionSesionMin = :mins,
                        rutinaDetalle = :rutina,
                        adaptacionesMedicas = :adaptaciones,
                        recomendaciones = :recomendaciones,
                        fechaInicio = :fInicio,
                        fechaFin = :fFin
                    WHERE idPlanEntrenoRecetado = :idPlan
                ")->execute([ // Enlaza los parámetros para la actualización del plan
                    ':idCli' => $idUsuarioCliente, // ID del usuario cliente
                    ':correo' => $correoCliente, // Correo del cliente
                    ':nombre' => $nombreCliente, // Nombre del cliente
                    ':idEnt' => $idEntrenadorUsuario, // ID del entrenador
                    ':nomEnt' => $nombreEntrenador, // Nombre del entrenador
                    ':planBase' => $planBase, // Nombre del plan base
                    ':programa' => $programa, // Nombre del programa
                    ':nivel' => $nivel, // Nivel de dificultad
                    ':objetivo' => $objetivo, // Objetivo principal
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null, // Restricciones físicas o null
                    ':planModificado' => $planModificado, // Indicador de adaptación (1 o 0)
                    ':semanas' => $duracionSemanas, // Duración en semanas
                    ':dias' => $diasSemana, // Días por semana
                    ':mins' => $duracionSesionMin, // Minutos por sesión
                    ':rutina' => $rutinaDetalle, // Detalle de ejercicios y bloques
                    ':adaptaciones' => $adaptacionesMedicas !== '' ? $adaptacionesMedicas : null, // Adaptaciones médicas o null
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null, // Recomendaciones adicionales o null
                    ':fInicio' => $fechaInicio !== '' ? $fechaInicio : null, // Fecha de inicio o null
                    ':fFin' => $fechaFin !== '' ? $fechaFin : null, // Fecha de fin o null
                    ':idPlan' => $idExistente, // ID del plan existente a actualizar
                ]); // Finaliza la actualización del plan de entrenamiento
                $idFinal = $idExistente; // Conserva el ID del registro actualizado
            } else { // Si no existe plan previo, inserta un nuevo registro de entrenamiento recetado
                // Prepara y ejecuta el INSERT en planes_entrenamiento_recetados
                $this->conexion->prepare("
                    INSERT INTO planes_entrenamiento_recetados (
                        idSolicitud, idUsuarioCliente, correoCliente, nombreCliente,
                        idEntrenadorUsuario, nombreEntrenador, planBase, programa, nivel,
                        objetivo, restriccionesFisicas, planModificado,
                        duracionSemanas, diasSemana, duracionSesionMin,
                        rutinaDetalle, adaptacionesMedicas, recomendaciones, fechaInicio, fechaFin
                    ) VALUES (
                        :idSol, :idCli, :correo, :nombre,
                        :idEnt, :nomEnt, :planBase, :programa, :nivel,
                        :objetivo, :restricciones, :planModificado,
                        :semanas, :dias, :mins,
                        :rutina, :adaptaciones, :recomendaciones, :fInicio, :fFin
                    )
                ")->execute([ // Enlaza todos los campos del nuevo plan de entrenamiento
                    ':idSol' => $solicitud ? (int)$solicitud['idSolicitud'] : null, // ID de solicitud vinculada o null
                    ':idCli' => $idUsuarioCliente, // ID del usuario cliente
                    ':correo' => $correoCliente, // Correo del cliente
                    ':nombre' => $nombreCliente, // Nombre del cliente
                    ':idEnt' => $idEntrenadorUsuario, // ID del entrenador
                    ':nomEnt' => $nombreEntrenador, // Nombre del entrenador
                    ':planBase' => $planBase, // Nombre del plan base
                    ':programa' => $programa, // Programa de entrenamiento
                    ':nivel' => $nivel, // Nivel del plan
                    ':objetivo' => $objetivo, // Objetivo físico
                    ':restricciones' => $restriccionesTexto !== '' ? $restriccionesTexto : null, // Restricciones físicas o null
                    ':planModificado' => $planModificado, // Bandera de plan modificado
                    ':semanas' => $duracionSemanas, // Duración total en semanas
                    ':dias' => $diasSemana, // Días de entrenamiento por semana
                    ':mins' => $duracionSesionMin, // Duración en minutos por sesión
                    ':rutina' => $rutinaDetalle, // Texto detallado de la rutina
                    ':adaptaciones' => $adaptacionesMedicas !== '' ? $adaptacionesMedicas : null, // Adaptaciones médicas o null
                    ':recomendaciones' => $recomendaciones !== '' ? $recomendaciones : null, // Recomendaciones del entrenador o null
                    ':fInicio' => $fechaInicio !== '' ? $fechaInicio : null, // Fecha de inicio o null
                    ':fFin' => $fechaFin !== '' ? $fechaFin : null, // Fecha de fin o null
                ]); // Finaliza la inserción del nuevo plan de entrenamiento
                $idFinal = (int)$this->conexion->lastInsertId(); // Recupera el ID autoincremental generado
            } // Cierra bifurcación UPDATE / INSERT

            // Sincronizar con tabla plan_entrenamiento si existe en clientes
            $this->sincronizarPlanEntrenamientoLegacy( // Replica el plan en la tabla heredada plan_entrenamiento si el usuario es cliente
                $idUsuarioCliente, // ID de usuario del cliente
                $planBase, // Nombre del plan
                $objetivo, // Objetivo del plan
                $nivel, // Nivel de dificultad
                $duracionSemanas, // Duración en semanas
                $fechaInicio, // Fecha de inicio
                $fechaFin // Fecha de finalización
            ); // Finaliza la sincronización legacy

            if ($solicitud) { // Si se atendió una solicitud, marca como leídas las notificaciones del Entrenador
                // Marca como leídas las notificaciones de entrenamiento asociadas a la solicitud
                $this->conexion->prepare("
                    UPDATE notificaciones SET leida = 1
                    WHERE idSolicitud = :idSolicitud AND rolDestino = 'Entrenador'
                ")->execute([':idSolicitud' => (int)$solicitud['idSolicitud']]); // Ejecuta el marcado de lectura
            } // Cierra marcado de notificaciones del entrenador

            $extraMed = $planModificado && $restriccionesTexto !== '' // Construye el detalle de adaptación médica si existen restricciones
                ? " Adaptado por condición física/médica: {$restriccionesTexto}." // Texto que detalla la adaptación física/médica
                : ''; // Cadena vacía si no aplica adaptación específica

            $this->crearNotificacion( // Crea la notificación para avisar al cliente que su rutina está lista
                $solicitud ? (int)$solicitud['idSolicitud'] : null, // ID de solicitud asociada o null
                'Cliente', // Rol destinatario Cliente
                $idUsuarioCliente, // ID del usuario cliente
                $correoCliente, // Correo del cliente
                "¡Tu plan de entrenamiento \"{$planBase}\" está listo!", // Título de la notificación
                "Tu entrenador {$nombreEntrenador} te recetó \"{$planBase}\" ({$diasSemana} días/sem · {$duracionSesionMin} min · {$duracionSemanas} semanas).{$extraMed}" // Cuerpo resumiendo frecuencia, duración y adaptaciones
            ); // Finaliza la notificación al cliente

            $this->conexion->commit(); // Confirma permanentemente los cambios de la transacción

            $stmtPlan = $this->conexion->prepare("SELECT * FROM planes_entrenamiento_recetados WHERE idPlanEntrenoRecetado = :id LIMIT 1"); // Prepara la consulta para devolver el plan recién guardado
            $stmtPlan->execute([':id' => $idFinal]); // Ejecuta la búsqueda por el ID final
            return $stmtPlan->fetch() ?: []; // Devuelve el plan completo o un arreglo vacío
        } catch (Throwable $e) { // Captura cualquier fallo durante la transacción
            if ($this->conexion->inTransaction()) { // Comprueba si la transacción sigue abierta
                $this->conexion->rollBack(); // Deshace todos los cambios de la transacción fallida
            } // Cierra validación de transacción activa
            throw $e; // Relanza la excepción al llamador
        } // Cierra el bloque catch
    } // Cierra recetarPlanEntrenamiento

    private function sincronizarPlanEntrenamientoLegacy( // Inserta una copia del plan de entrenamiento en la tabla heredada plan_entrenamiento
        ?int $idUsuarioCliente, // ID del usuario cliente
        string $nombrePlan, // Nombre del plan de entrenamiento
        string $objetivo, // Objetivo del plan
        string $nivel, // Nivel del plan
        int $duracionSemanas, // Duración en semanas
        string $fechaInicio, // Fecha de inicio del plan
        string $fechaFin // Fecha de finalización del plan
    ): void { // No retorna valor; falla en silencio si la estructura heredada no aplica
        if (!$idUsuarioCliente) { // Aborta si no hay un usuario registrado vinculado
            return; // Sale sin insertar en la tabla heredada
        } // Cierra verificación de usuario
        try { // Protege la sincronización legacy para no interrumpir el flujo principal
            $stmtCli = $this->conexion->prepare("SELECT idCliente FROM clientes WHERE idUsuario = :id LIMIT 1"); // Busca el registro correspondiente en la tabla clientes
            $stmtCli->execute([':id' => $idUsuarioCliente]); // Ejecuta la búsqueda por idUsuario
            $idCliente = $stmtCli->fetchColumn(); // Extrae el idCliente asociado
            if (!$idCliente) { // Si el usuario no tiene registro en clientes, finaliza
                return; // Sale sin realizar inserción
            } // Cierra verificación de idCliente
            // Inserta el plan activo en la tabla legacy plan_entrenamiento respetando longitudes máximas
            $this->conexion->prepare("
                INSERT INTO plan_entrenamiento
                    (idCliente, NombrePlan, Objetivo, Nivel, DuracionSemanas, FechaInicio, FechaFin, Estado)
                VALUES
                    (:idCliente, :nombrePlan, :objetivo, :nivel, :duracion, :fInicio, :fFin, 'Activo')
            ")->execute([ // Ejecuta el INSERT con los datos ajustados a la tabla heredada
                ':idCliente' => (int)$idCliente, // Enlaza el ID de cliente
                ':nombrePlan' => mb_substr($nombrePlan, 0, 50, 'UTF-8'), // Trunca el nombre del plan a 50 caracteres
                ':objetivo' => mb_substr($objetivo, 0, 250, 'UTF-8'), // Trunca el objetivo a 250 caracteres
                ':nivel' => mb_substr($nivel, 0, 50, 'UTF-8'), // Trunca el nivel a 50 caracteres
                ':duracion' => $duracionSemanas, // Enlaza la duración en semanas
                ':fInicio' => $fechaInicio !== '' ? $fechaInicio : date('Y-m-d'), // Usa la fecha de inicio o la fecha actual
                ':fFin' => $fechaFin !== '' ? $fechaFin : date('Y-m-d', strtotime("+{$duracionSemanas} weeks")), // Usa la fecha fin o la calcula por semanas
            ]); // Finaliza la inserción en plan_entrenamiento
        } catch (Throwable $ignored) { // Silencia cualquier error de compatibilidad con la tabla heredada
        } // Cierra el bloque catch
    } // Cierra sincronizarPlanEntrenamientoLegacy

    private function sincronizarPlanAlimenticioLegacy( // Inserta una copia del plan nutricional en la tabla heredada planes_alimenticios
        ?int $idUsuarioCliente, // ID del usuario cliente
        int $idNutricionistaUsuario, // ID del usuario nutricionista
        string $nombrePlan, // Nombre del plan nutricional
        string $objetivo, // Objetivo nutricional
        string $fechaInicio, // Fecha de inicio
        string $fechaFin, // Fecha de finalización
        string $recomendaciones // Recomendaciones u observaciones
    ): void { // No retorna valor; silencia errores si las tablas heredadas no coinciden
        if (!$idUsuarioCliente) { // Verifica que exista un usuario cliente registrado
            return; // Finaliza si no hay usuario vinculado
        } // Cierra verificación de idUsuarioCliente
        try { // Inicia bloque protegido contra errores de esquema heredado
            $stmtCli = $this->conexion->prepare("SELECT idCliente FROM clientes WHERE idUsuario = :id LIMIT 1"); // Consulta el idCliente correspondiente al usuario
            $stmtCli->execute([':id' => $idUsuarioCliente]); // Ejecuta la consulta por idUsuario
            $idCliente = $stmtCli->fetchColumn(); // Obtiene el idCliente
            if (!$idCliente) { // Aborta si el usuario no existe en la tabla clientes
                return; // Finaliza sin insertar
            } // Cierra validación de idCliente

            $stmtUser = $this->conexion->prepare("SELECT Nombre, Apellido, Correo FROM usuarios WHERE idUsuario = :id LIMIT 1"); // Obtiene los datos del usuario nutricionista
            $stmtUser->execute([':id' => $idNutricionistaUsuario]); // Ejecuta la búsqueda del nutricionista en usuarios
            $uNutri = $stmtUser->fetch(); // Almacena los datos del nutricionista
            $idNutricionista = null; // Inicializa el ID en la tabla heredada nutricionistas

            if ($uNutri) { // Si se encontraron datos del nutricionista, busca o crea su ficha en la tabla nutricionistas
                $stmtNut = $this->conexion->prepare("SELECT idNutricionista FROM nutricionistas WHERE LOWER(Correo) = LOWER(:correo) LIMIT 1"); // Busca el nutricionista por correo
                $stmtNut->execute([':correo' => $uNutri['Correo']]); // Ejecuta la búsqueda por correo
                $idNutricionista = $stmtNut->fetchColumn() ?: null; // Guarda el idNutricionista si ya existe

                if (!$idNutricionista) { // Si no existe aún en la tabla heredada nutricionistas, lo crea automáticamente
                    // Inserta el perfil del nutricionista con especialidad por defecto Nutrición Deportiva
                    $insNut = $this->conexion->prepare("
                        INSERT INTO nutricionistas (Nombre, Apellido, Especialidad, Correo)
                        VALUES (:nombre, :apellido, 'Nutrición Deportiva', :correo)
                    "); // Fin de preparación de INSERT en nutricionistas
                    $insNut->execute([ // Ejecuta el alta del nutricionista recortando longitudes a 50 caracteres
                        ':nombre' => mb_substr((string)$uNutri['Nombre'], 0, 50, 'UTF-8'), // Enlaza el nombre del nutricionista
                        ':apellido' => mb_substr((string)($uNutri['Apellido'] ?? ''), 0, 50, 'UTF-8'), // Enlaza el apellido del nutricionista
                        ':correo' => mb_substr((string)$uNutri['Correo'], 0, 50, 'UTF-8'), // Enlaza el correo del nutricionista
                    ]); // Finaliza la inserción del nutricionista
                    $idNutricionista = (int)$this->conexion->lastInsertId(); // Obtiene el nuevo idNutricionista generado
                } // Cierra creación automática del nutricionista
            } // Cierra resolución de idNutricionista

            // Inserta el plan en la tabla heredada planes_alimenticios
            $this->conexion->prepare("
                INSERT INTO planes_alimenticios
                    (idCliente, NombrePlan, Objetivo, FechaInicio, FechaFin, Observaciones, idNutricionista)
                VALUES
                    (:idCliente, :nombrePlan, :objetivo, :fechaInicio, :fechaFin, :observaciones, :idNutricionista)
            ")->execute([ // Enlaza los campos respetando restricciones de longitud de columnas legacy
                ':idCliente' => (int)$idCliente, // Enlaza el ID de cliente
                ':nombrePlan' => mb_substr($nombrePlan, 0, 50, 'UTF-8'), // Trunca el nombre del plan a 50 caracteres
                ':objetivo' => mb_substr($objetivo, 0, 250, 'UTF-8'), // Trunca el objetivo a 250 caracteres
                ':fechaInicio' => $fechaInicio !== '' ? $fechaInicio : date('Y-m-d'), // Fecha de inicio o fecha actual
                ':fechaFin' => $fechaFin !== '' ? $fechaFin : date('Y-m-d', strtotime('+30 days')), // Fecha fin o +30 días por defecto
                ':observaciones' => mb_substr($recomendaciones !== '' ? $recomendaciones : 'Plan recetado en FITBOOM', 0, 50, 'UTF-8'), // Recorta las observaciones a 50 caracteres con texto respaldo
                ':idNutricionista' => $idNutricionista ? (int)$idNutricionista : null, // Asocia el ID del nutricionista o null
            ]); // Finaliza la inserción en planes_alimenticios
        } catch (Throwable $ignored) { // Silencia errores de sincronización legacy para no afectar la operación principal
        } // Cierra el bloque catch
    } // Cierra sincronizarPlanAlimenticioLegacy

    public function clienteTieneAccesoPlanesPersonalizados(?int $idUsuario): bool // Verifica si un cliente cuenta con membresía activa Pro o Élite para ver planes personalizados
    { // Abre el cuerpo de clienteTieneAccesoPlanesPersonalizados
        if (!$idUsuario) { // Retorna falso de inmediato si no se recibe ID de usuario
            return false; // Sin usuario identificado no hay acceso
        } // Cierra validación de ID de usuario

        // Consulta si el cliente posee una inscripción activa vigente en una membresía Pro o Élite
        $stmt = $this->conexion->prepare("
            SELECT 1
            FROM clientes c
            INNER JOIN inscripciones i ON i.idCliente = c.idCliente
            INNER JOIN membresias m ON m.idMembresia = i.idMembresia
            WHERE c.idUsuario = :idUsuario
              AND i.Estado = 'Activo'
              AND i.fechaFin >= CURRENT_DATE
              AND LOWER(m.Nombre) IN ('pro', 'elite', 'élite')
            LIMIT 1
        "); // Fin de consulta preparada de acceso a planes personalizados
        $stmt->execute([':idUsuario' => $idUsuario]); // Ejecuta la consulta enlazando el ID de usuario
        return (bool)$stmt->fetchColumn(); // Devuelve true si existe al menos una inscripción vigente elegible
    } // Cierra clienteTieneAccesoPlanesPersonalizados

    public function clienteDebeRenovarMembresia(?int $idUsuario): bool
    {
        if (!$idUsuario) {
            return false;
        }

        $stmt = $this->conexion->prepare("
            SELECT 1
            FROM clientes c
            WHERE c.idUsuario = :idUsuario
              AND EXISTS (
                  SELECT 1
                  FROM inscripciones vencidas
                  WHERE vencidas.idCliente = c.idCliente
                    AND vencidas.fechaFin < CURRENT_DATE
              )
              AND NOT EXISTS (
                  SELECT 1
                  FROM inscripciones activas
                  WHERE activas.idCliente = c.idCliente
                    AND activas.Estado = 'Activo'
                    AND activas.fechaFin >= CURRENT_DATE
              )
            LIMIT 1
        ");
        $stmt->execute([':idUsuario' => $idUsuario]);
        return (bool)$stmt->fetchColumn();
    }

    public function obtenerPlanCliente(?int $idUsuario, ?string $correo): ?array
    {
        $stmt = $this->conexion->prepare("
            SELECT * FROM planes_nutricionales_recetados
            WHERE (:idUsuario IS NOT NULL AND idUsuarioCliente = :idUsuario2)
               OR (:correo IS NOT NULL AND LOWER(correoCliente) = LOWER(:correo2))
            ORDER BY fechaActualizacion DESC, fechaCreacion DESC
            LIMIT 1
        "); // Fin de consulta preparada de plan nutricional del cliente
        $stmt->execute([ // Ejecuta la búsqueda con los identificadores del cliente
            ':idUsuario' => $idUsuario, // Comprueba si se proporcionó ID de usuario
            ':idUsuario2' => $idUsuario, // Compara contra idUsuarioCliente
            ':correo' => $correo, // Comprueba si se proporcionó correo
            ':correo2' => $correo, // Compara contra correoCliente en minúsculas
        ]); // Finaliza la ejecución de la consulta
        $plan = $stmt->fetch(); // Extrae el registro encontrado
        return $plan ?: null; // Retorna el plan como arreglo asociativo o null si no tiene plan
    } // Cierra obtenerPlanCliente

    public function obtenerPlanEntrenamientoCliente(?int $idUsuario, ?string $correo): ?array // Obtiene el plan de entrenamiento recetado más reciente del cliente por ID o correo
    { // Abre el cuerpo de obtenerPlanEntrenamientoCliente
        // Prepara la consulta del último plan de entrenamiento asignado al cliente
        $stmt = $this->conexion->prepare("
            SELECT * FROM planes_entrenamiento_recetados
            WHERE (:idUsuario IS NOT NULL AND idUsuarioCliente = :idUsuario2)
               OR (:correo IS NOT NULL AND LOWER(correoCliente) = LOWER(:correo2))
            ORDER BY fechaActualizacion DESC, fechaCreacion DESC
            LIMIT 1
        "); // Fin de consulta preparada de plan de entrenamiento del cliente
        $stmt->execute([ // Ejecuta la consulta enlazando ID y correo del cliente
            ':idUsuario' => $idUsuario, // Comprueba si el ID de usuario no es nulo
            ':idUsuario2' => $idUsuario, // Coincide con idUsuarioCliente
            ':correo' => $correo, // Comprueba si el correo no es nulo
            ':correo2' => $correo, // Coincide con correoCliente sin distinguir mayúsculas
        ]); // Finaliza la ejecución de la consulta
        $plan = $stmt->fetch(); // Recupera el registro encontrado
        return $plan ?: null; // Devuelve el plan de entrenamiento o null si no existe
    } // Cierra obtenerPlanEntrenamientoCliente

    public function listarPlanesEntrenamiento(?int $idEntrenador = null): array // Lista todos los planes de entrenamiento recetados o solo los de un entrenador específico
    { // Abre el cuerpo de listarPlanesEntrenamiento
        if ($idEntrenador) { // Si se indica un entrenador, filtra los planes creados por ese usuario
            $stmt = $this->conexion->prepare("SELECT * FROM planes_entrenamiento_recetados WHERE idEntrenadorUsuario = :id ORDER BY fechaActualizacion DESC"); // Prepara consulta filtrada por entrenador
            $stmt->execute([':id' => $idEntrenador]); // Ejecuta la consulta con el ID del entrenador
            return $stmt->fetchAll(); // Devuelve los planes de entrenamiento de ese entrenador
        } // Cierra filtro por entrenador
        return $this->conexion->query("SELECT * FROM planes_entrenamiento_recetados ORDER BY fechaActualizacion DESC")->fetchAll(); // Retorna todos los planes de entrenamiento ordenados por actualización
    } // Cierra listarPlanesEntrenamiento

    public function listarPlanesNutricion(?int $idNutricionista = null): array // Lista todos los planes nutricionales recetados o solo los de un nutricionista específico
    { // Abre el cuerpo de listarPlanesNutricion
        if ($idNutricionista) { // Si se indica un nutricionista, filtra únicamente sus planes
            $stmt = $this->conexion->prepare("SELECT * FROM planes_nutricionales_recetados WHERE idNutricionistaUsuario = :id ORDER BY fechaActualizacion DESC"); // Prepara consulta filtrada por nutricionista
            $stmt->execute([':id' => $idNutricionista]); // Ejecuta la consulta con el ID del nutricionista
            return $stmt->fetchAll(); // Devuelve los planes del nutricionista indicado
        } // Cierra filtro por nutricionista
        return $this->conexion->query("SELECT * FROM planes_nutricionales_recetados ORDER BY fechaActualizacion DESC")->fetchAll(); // Retorna todos los planes nutricionales ordenados por última actualización
    } // Cierra listarPlanesNutricion

    public function listarUsuariosParaRecetar(string $categoria): array // Construye la lista unificada de solicitantes y clientes registrados elegibles para recibir un plan
    { // Abre el cuerpo de listarUsuariosParaRecetar
        $cat = $categoria === 'Nutricion' ? 'Nutricion' : 'Entrenamiento'; // Normaliza la categoría permitida a Nutricion o Entrenamiento
        $lista = []; // Inicializa el arreglo de destinatarios disponibles
        $vistos = []; // Mapa de correos ya incluidos para evitar duplicar clientes que ya tienen solicitud

        // 1. Usuarios que han realizado solicitud en esa categoría
        // Consulta solicitudes no rechazadas de la categoría junto con las restricciones del usuario si está registrado
        $stmtSol = $this->conexion->prepare("
            SELECT
                s.idSolicitud,
                s.idUsuarioCliente,
                s.nombre,
                s.correo,
                s.telefono,
                s.programa,
                s.mensaje,
                s.estado,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas
            FROM solicitudes_contacto s
            LEFT JOIN usuarios u ON (u.idUsuario = s.idUsuarioCliente OR LOWER(u.Correo) COLLATE utf8mb4_unicode_ci = LOWER(s.correo) COLLATE utf8mb4_unicode_ci)
            WHERE s.categoria = :cat AND s.estado <> 'Rechazada'
            ORDER BY s.fechaCreacion DESC
        "); // Fin de consulta preparada de solicitantes por categoría
        $stmtSol->execute([':cat' => $cat]); // Ejecuta la consulta con la categoría normalizada
        foreach ($stmtSol->fetchAll() as $row) { // Recorre cada solicitud elegible
            $clave = 'sol_' . $row['idSolicitud']; // Genera una clave única identificando origen solicitud
            $lista[] = [ // Agrega el elemento normalizado a la lista final
                'clave' => $clave, // Identificador único para selects del frontend
                'origen' => 'solicitud', // Marca que el destinatario proviene de una solicitud
                'idSolicitud' => (int)$row['idSolicitud'], // ID numérico de la solicitud
                'idUsuario' => $row['idUsuarioCliente'] ? (int)$row['idUsuarioCliente'] : null, // ID del usuario si está registrado
                'nombre' => $row['nombre'], // Nombre del solicitante
                'correo' => $row['correo'], // Correo del solicitante
                'telefono' => $row['telefono'], // Teléfono del solicitante
                'programa' => $row['programa'], // Programa solicitado
                'mensaje' => $row['mensaje'] ?? '', // Notas enviadas en la solicitud
                'estadoSolicitud' => $row['estado'], // Estado actual de la solicitud
                'restriccionesAlimenticias' => $row['restriccionesAlimenticias'] ?? '', // Restricciones alimenticias del usuario
                'restriccionesFisicas' => $row['restriccionesFisicas'] ?? '', // Restricciones físicas del usuario
            ]; // Cierra el registro del solicitante
            $vistos[mb_strtolower(trim($row['correo']), 'UTF-8')] = true; // Marca el correo como ya incluido en la lista
        } // Cierra el recorrido de solicitudes

        // 2. Clientes registrados (por si el profesional desea recetar directamente a un cliente registrado)
        $estadoActivoUsuario = $this->condicionUsuarioActivo('u');
        $stmtCli = $this->conexion->query("
            SELECT
                u.idUsuario,
                TRIM(CONCAT(COALESCE(u.Nombre,''), ' ', COALESCE(u.Apellido,''))) AS nombre,
                u.Correo AS correo,
                COALESCE(c.Telefono, '') AS telefono,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas
            FROM usuarios u
            LEFT JOIN clientes c ON c.idUsuario = u.idUsuario
            WHERE u.Rol = 'Cliente' AND {$estadoActivoUsuario}
            ORDER BY u.Nombre ASC
        "); // Fin de consulta de clientes registrados
        foreach ($stmtCli->fetchAll() as $c) { // Recorre cada cliente registrado en el sistema
            $correoKey = mb_strtolower(trim((string)$c['correo']), 'UTF-8'); // Normaliza el correo para compararlo contra los ya vistos
            if ($correoKey === '' || isset($vistos[$correoKey])) { // Omite clientes sin correo o que ya aparecieron vía solicitud
                continue; // Pasa al siguiente cliente
            } // Cierra verificación de duplicados
            $lista[] = [ // Añade al cliente registrado como opción directa de receta
                'clave' => 'cli_' . $c['idUsuario'], // Clave única identificando origen cliente registrado
                'origen' => 'cliente', // Indica que el origen es la tabla de usuarios clientes
                'idSolicitud' => null, // Sin solicitud previa asociada
                'idUsuario' => (int)$c['idUsuario'], // ID del usuario cliente
                'nombre' => $c['nombre'], // Nombre completo concatenado
                'correo' => $c['correo'], // Correo del cliente
                'telefono' => $c['telefono'], // Teléfono desde la tabla clientes
                'programa' => $cat === 'Nutricion' ? 'Nutrición & Estilo de Vida' : 'Entrenamiento Personal 1 a 1', // Programa sugerido según categoría
                'mensaje' => '', // Sin mensaje de solicitud previo
                'estadoSolicitud' => 'Cliente Registrado', // Etiqueta descriptiva para la interfaz
                'restriccionesAlimenticias' => $c['restriccionesAlimenticias'] ?? '', // Restricciones alimenticias del perfil
                'restriccionesFisicas' => $c['restriccionesFisicas'] ?? '', // Restricciones físicas del perfil
            ]; // Cierra el registro del cliente
        } // Cierra el recorrido de clientes registrados

        return $lista; // Retorna el listado combinado de solicitantes y clientes
    } // Cierra listarUsuariosParaRecetar

    public function listarEntrenadores(): array
    {
        $estadoActivoUsuario = $this->condicionUsuarioActivo();
        return $this->conexion->query("
            SELECT idUsuario, Nombre, Apellido, Correo, Rol
            FROM usuarios
            WHERE Rol = 'Entrenador' AND {$estadoActivoUsuario}
            ORDER BY Nombre ASC
        ")->fetchAll(); // Devuelve todos los entrenadores encontrados
    } // Cierra listarEntrenadores

    public function listarUsuariosAdmin(): array
    {
        $columnaEstadoUsuario = $this->columnaEstadoUsuario ?? 'Estado';
        return $this->conexion->query("
            SELECT
                u.idUsuario,
                u.Nombre,
                u.Apellido,
                u.Correo,
                u.Rol,
                u.`{$columnaEstadoUsuario}` AS Activo,
                u.restriccionesAlimenticias,
                u.restriccionesFisicas,
                COALESCE(c.Documento, u.Documento) AS Documento,
                COALESCE(c.Telefono, u.Telefono) AS Telefono,
                COALESCE(c.fechaNacimiento, u.fechaNacimiento) AS fechaNacimiento,
                COALESCE(c.Genero, u.Genero) AS Genero,
                u.Ciudad,
                COALESCE(c.Direccion, u.Direccion) AS Direccion
            FROM usuarios u
            LEFT JOIN clientes c ON c.idUsuario = u.idUsuario AND u.Rol = 'Cliente'
            ORDER BY FIELD(u.Rol, 'Administrador', 'Entrenador', 'Nutricionista', 'Cliente'), u.idUsuario DESC
        ")->fetchAll(); // Retorna el arreglo completo de usuarios para el panel Admin
    } // Cierra listarUsuariosAdmin

    public function obtenerControlProfesionales(): array
    {
        $estadoActivoUsuario = $this->condicionUsuarioActivo('u');
        $profs = $this->conexion->query("
            SELECT
                u.idUsuario,
                u.Nombre,
                u.Apellido,
                u.Correo,
                u.Rol
            FROM usuarios u
            WHERE u.Rol IN ('Entrenador', 'Nutricionista') AND {$estadoActivoUsuario}
            ORDER BY FIELD(u.Rol, 'Entrenador', 'Nutricionista'), u.Nombre ASC
        ")->fetchAll(); // Obtiene todos los registros de profesionales

        $planesEntreno = $this->conexion->query("SELECT * FROM planes_entrenamiento_recetados ORDER BY fechaCreacion DESC")->fetchAll(); // Carga todos los planes de entrenamiento recetados
        $planesNutri = $this->conexion->query("SELECT * FROM planes_nutricionales_recetados ORDER BY fechaCreacion DESC")->fetchAll(); // Carga todos los planes nutricionales recetados
        // Cuenta cuántas solicitudes tiene asignadas cada profesional usando un mapa idProfesional => total
        $solsPorProf = $this->conexion->query("
            SELECT idProfesionalAsignado, COUNT(*) AS total
            FROM solicitudes_contacto
            WHERE idProfesionalAsignado IS NOT NULL
            GROUP BY idProfesionalAsignado
        ")->fetchAll(PDO::FETCH_KEY_PAIR); // Obtiene pares clave-valor (ID profesional => total asignadas)

        $resultado = []; // Inicializa el arreglo de salida consolidado por profesional
        foreach ($profs as $p) { // Recorre cada profesional registrado
            $id = (int)$p['idUsuario']; // Obtiene el ID entero del profesional
            $nombreCompleto = trim(($p['Nombre'] ?? '') . ' ' . ($p['Apellido'] ?? '')); // Compone el nombre completo del profesional
            $planes = []; // Inicializa el arreglo de planes recetados por este profesional

            if ($p['Rol'] === 'Entrenador') { // Si es Entrenador, agrupa sus planes de entrenamiento recetados
                foreach ($planesEntreno as $pe) { // Recorre todos los planes de entrenamiento
                    if ((int)($pe['idEntrenadorUsuario'] ?? 0) === $id) { // Comprueba si el plan pertenece a este entrenador
                        $planes[] = [ // Añade el resumen estructurado del plan de entrenamiento
                            'idPlan' => (int)$pe['idPlanEntrenoRecetado'], // ID del plan de entrenamiento
                            'tipo' => 'Entrenamiento', // Tipo de plan para la vista
                            'nombrePlan' => $pe['planBase'], // Nombre del plan base recetado
                            'programa' => $pe['programa'], // Programa asociado
                            'usuario' => $pe['nombreCliente'], // Nombre del cliente destinatario
                            'correoUsuario' => $pe['correoCliente'], // Correo del cliente destinatario
                            'objetivo' => $pe['objetivo'], // Objetivo del entrenamiento
                            'restricciones' => $pe['restriccionesFisicas'] ?? '', // Restricciones físicas consideradas
                            'modificado' => (bool)$pe['planModificado'], // Indicador booleano de adaptación
                            'detalleExtra' => "{$pe['diasSemana']} días/sem · {$pe['duracionSesionMin']} min · {$pe['duracionSemanas']} sem", // Resumen de volumen y frecuencia
                            'fecha' => $pe['fechaActualizacion'] ?? $pe['fechaCreacion'], // Fecha más reciente del plan
                        ]; // Cierra el elemento de plan de entrenamiento
                    } // Cierra comparación de entrenador propietario
                } // Cierra recorrido de planes de entrenamiento
            } else { // Caso contrario (Nutricionista), agrupa sus planes nutricionales recetados
                foreach ($planesNutri as $pn) { // Recorre todos los planes nutricionales
                    if ((int)($pn['idNutricionistaUsuario'] ?? 0) === $id) { // Comprueba si el plan fue recetado por este nutricionista
                        $planes[] = [ // Añade el resumen estructurado del plan nutricional
                            'idPlan' => (int)$pn['idPlanRecetado'], // ID del plan nutricional
                            'tipo' => 'Nutrición', // Tipo de plan para la vista
                            'nombrePlan' => $pn['nombrePlan'], // Nombre del plan nutricional
                            'programa' => 'Nutrición & Estilo de Vida', // Programa nutricional asociado
                            'usuario' => $pn['nombreCliente'], // Nombre del cliente destinatario
                            'correoUsuario' => $pn['correoCliente'], // Correo del cliente destinatario
                            'objetivo' => $pn['objetivo'], // Objetivo nutricional
                            'restricciones' => $pn['restriccionesAlimenticias'] ?? ($pn['necesidades'] ?? ''), // Restricciones o necesidades registradas
                            'modificado' => (bool)$pn['planModificado'], // Indicador booleano de plan adaptado
                            'detalleExtra' => "{$pn['caloriasDiarias']} kcal · {$pn['proteinasG']}g P / {$pn['carbohidratosG']}g C / {$pn['grasasG']}g G", // Resumen de calorías y macronutrientes
                            'fecha' => $pn['fechaActualizacion'] ?? $pn['fechaCreacion'], // Fecha más reciente del plan
                        ]; // Cierra el elemento de plan nutricional
                    } // Cierra comparación de nutricionista propietario
                } // Cierra recorrido de planes nutricionales
            } // Cierra bifurcación por rol del profesional

            $resultado[] = [ // Agrega la ficha consolidada del profesional al resultado final
                'idUsuario' => $id, // ID del profesional
                'nombre' => $nombreCompleto, // Nombre completo del profesional
                'correo' => $p['Correo'], // Correo de contacto
                'rol' => $p['Rol'], // Rol del profesional
                'solicitudesAsignadas' => (int)($solsPorProf[$id] ?? 0), // Total de solicitudes asignadas
                'totalPlanesRecetados' => count($planes), // Cantidad de planes recetados por este profesional
                'planes' => $planes, // Detalle de cada plan recetado
            ]; // Cierra la ficha del profesional
        } // Cierra el ciclo de profesionales

        return $resultado; // Retorna el reporte completo de control profesional
    } // Cierra obtenerControlProfesionales

    public function obtenerResumenAdmin(): array
    {
        $estadoActivoUsuario = $this->condicionUsuarioActivo();
        $totalUsuarios = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE {$estadoActivoUsuario}")->fetchColumn();
        $totalClientes = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE Rol = 'Cliente' AND {$estadoActivoUsuario}")->fetchColumn();
        $totalProfesionales = (int)$this->conexion->query("SELECT COUNT(*) FROM usuarios WHERE Rol IN ('Entrenador', 'Nutricionista') AND {$estadoActivoUsuario}")->fetchColumn();
        $totalPendientes = (int)$this->conexion->query("SELECT COUNT(*) FROM solicitudes_contacto WHERE estado = 'Pendiente'")->fetchColumn();
        $totalEntrenamiento = (int)$this->conexion->query("SELECT COUNT(*) FROM solicitudes_contacto WHERE categoria = 'Entrenamiento'")->fetchColumn();
        $totalNutricion = (int)$this->conexion->query("SELECT COUNT(*) FROM solicitudes_contacto WHERE categoria = 'Nutricion'")->fetchColumn();
        $planesEntrenoCount = (int)$this->conexion->query("SELECT COUNT(*) FROM planes_entrenamiento_recetados")->fetchColumn();
        $planesNutriCount = (int)$this->conexion->query("SELECT COUNT(*) FROM planes_nutricionales_recetados")->fetchColumn();

        // Consulta los miembros del equipo interno (Administradores, Entrenadores y Nutricionistas)
        $staff = $this->conexion->query("
            SELECT idUsuario, Nombre, Apellido, Correo, Rol
            FROM usuarios
            WHERE Rol IN ('Administrador', 'Entrenador', 'Nutricionista') AND {$estadoActivoUsuario}
            ORDER BY FIELD(Rol, 'Administrador', 'Entrenador', 'Nutricionista'), Nombre ASC
        ")->fetchAll(); // Recupera la lista ordenada del personal

        return [ // Devuelve el resumen consolidado de métricas y personal
            'totalUsuarios' => $totalUsuarios, // Total general de usuarios
            'totalClientes' => $totalClientes, // Total de clientes
            'totalProfesionales' => $totalProfesionales, // Total de profesionales
            'solicitudesPendientes' => $totalPendientes, // Total de solicitudes pendientes
            'solicitudesEntrenamiento' => $totalEntrenamiento, // Total de solicitudes de entrenamiento
            'solicitudesNutricion' => $totalNutricion, // Total de solicitudes de nutrición
            'planesEntrenamientoCount' => $planesEntrenoCount, // Total de planes de entrenamiento recetados
            'planesNutricionCount' => $planesNutriCount, // Total de planes nutricionales recetados
            'totalPlanesRecetados' => $planesEntrenoCount + $planesNutriCount, // Suma total de planes recetados
            'staff' => $staff, // Listado del personal administrativo y profesional
        ]; // Cierra el arreglo de retorno
    } // Cierra obtenerResumenAdmin
} // Cierra la clase Solicitud

// Endpoint HTTP JSON
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Solicitud.php' && isset($_GET['action'])) { // Ejecuta el router HTTP solo si Solicitud.php fue invocado directamente con ?action=
    ini_set('display_errors', '0'); // Desactiva la impresión de errores PHP en pantalla para no corromper el JSON
    error_reporting(E_ALL); // Mantiene el reporte interno de todos los niveles de error
    session_start(); // Inicia o reanuda la sesión PHP para leer las credenciales autenticadas
    header('Content-Type: application/json; charset=utf-8'); // Establece la cabecera de respuesta HTTP como JSON UTF-8

    $responder = static function (int $status, array $data): void { // Función auxiliar anónima que emite código HTTP, JSON y detiene la ejecución
        http_response_code($status); // Asigna el código de estado HTTP correspondiente
        echo json_encode($data, JSON_UNESCAPED_UNICODE); // Serializa la respuesta a JSON preservando acentos y caracteres UTF-8
        exit; // Finaliza inmediatamente la ejecución del script
    }; // Cierra la definición de la función auxiliar $responder

    try { // Envuelve el enrutador completo para capturar y formatear cualquier excepción en JSON
        $modelo = new Solicitud(); // Instancia el modelo Solicitud (conecta PDO y asegura tablas)
        $action = $_GET['action'] ?? ''; // Obtiene el nombre de la acción solicitada por query string
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; // Identifica el verbo HTTP de la petición (GET, POST, etc.)

        $raw = file_get_contents('php://input'); // Lee el cuerpo crudo de la petición HTTP (útil para JSON)
        $body = ($raw !== false && trim($raw) !== '' && is_array(json_decode($raw, true))) // Comprueba si el cuerpo entrante es un objeto JSON válido
            ? json_decode($raw, true) // Decodifica el JSON como arreglo asociativo
            : $_POST; // En caso contrario usa los datos enviados por formulario POST

        // 1. Crear solicitud pública desde Home
        if ($action === 'crear' && $method === 'POST') { // Ruta pública POST para registrar una nueva solicitud de contacto
            $res = $modelo->crearSolicitud($body); // Crea la solicitud y envía las notificaciones correspondientes
            $destTexto = implode(' y ', $res['destinatarios']); // Formatea el listado de roles notificados para el mensaje al usuario
            $responder(201, [ // Responde con estado 201 Created y los detalles de la solicitud registrada
                'ok' => true, // Indica operación exitosa
                'idSolicitud' => $res['idSolicitud'], // ID de la solicitud recién creada
                'categoria' => $res['categoria'], // Categoría asignada automáticamente
                'destinatarios' => $res['destinatarios'], // Lista de roles destinatarios notificados
                'message' => "¡Solicitud enviada con éxito! Se ha notificado a {$destTexto} sobre tu interés en \"{$res['programa']}\".", // Mensaje amigable de confirmación
            ]); // Finaliza la respuesta 201
        } // Cierra la ruta crear

        // Rutas autenticadas
        $idSesion = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null; // Lee el ID de usuario de la sesión activa si existe
        $rolSesion = isset($_SESSION['usuario_rol']) ? Solicitud::normalizarRol($_SESSION['usuario_rol']) : null; // Lee y normaliza el rol del usuario en sesión
        $nombreSesion = (string)($_SESSION['usuario_nombre'] ?? 'Usuario'); // Lee el nombre del usuario en sesión o usa un valor por defecto

        if (!$idSesion || !$rolSesion) { // Exige sesión válida con ID y rol para las rutas protegidas
            $responder(401, ['ok' => false, 'message' => 'Debes iniciar sesión para acceder a este panel.']); // Responde 401 Unauthorized si no está autenticado
        } // Cierra la verificación de autenticación

        $stmtCorreo = $modelo->getConexion()->prepare("SELECT Correo FROM usuarios WHERE idUsuario = :id LIMIT 1"); // Prepara consulta para obtener el correo del usuario autenticado
        $stmtCorreo->execute([':id' => $idSesion]); // Ejecuta la consulta con el ID en sesión
        $correoSesion = (string)($stmtCorreo->fetchColumn() ?: ''); // Almacena el correo del usuario o cadena vacía

        // 2. Listar solicitudes según rol (Admin soporta filtro categoria = Entrenamiento|Nutricion|Todas)
        if ($action === 'listar' && $method === 'GET') { // Ruta GET para consultar solicitudes visibles según el rol autenticado
            $estado = $_GET['estado'] ?? null; // Lee el filtro opcional por estado
            $programa = $_GET['programa'] ?? null; // Lee el filtro opcional por programa
            $categoria = $_GET['categoria'] ?? null; // Lee el filtro opcional por categoría (para Admin)
            $solicitudes = $modelo->listarSolicitudes($rolSesion, $estado, $programa, $categoria); // Obtiene las solicitudes filtradas desde el modelo
            $responder(200, [ // Responde 200 OK con el rol normalizado y la lista de solicitudes
                'ok' => true, // Indica éxito
                'rol' => $rolSesion, // Rol del usuario autenticado
                'solicitudes' => $solicitudes, // Listado de solicitudes encontradas
            ]); // Finaliza la respuesta de listar
        } // Cierra la ruta listar

        // 3. Notificaciones
        if ($action === 'notificaciones' && $method === 'GET') { // Ruta GET para obtener notificaciones del usuario o rol autenticado
            $data = $modelo->obtenerNotificaciones($rolSesion, $idSesion, $correoSesion); // Recupera notificaciones y conteo de no leídas
            $responder(200, [ // Responde 200 OK con los datos de notificaciones
                'ok' => true, // Indica éxito
                'rol' => $rolSesion, // Rol autenticado
                'noLeidas' => $data['noLeidas'], // Total de notificaciones pendientes de lectura
                'notificaciones' => $data['notificaciones'], // Arreglo de notificaciones recientes
            ]); // Finaliza la respuesta de notificaciones
        } // Cierra la ruta notificaciones

        // 4. Marcar notificaciones como leídas
        if ($action === 'marcarLeida' && $method === 'POST') { // Ruta POST para marcar una o todas las notificaciones como leídas
            $idNotif = isset($body['idNotificacion']) ? (int)$body['idNotificacion'] : null; // Extrae el ID puntual de notificación si se envió
            $todas = !empty($body['todas']); // Determina si se pidió marcar todas como leídas
            $modelo->marcarNotificacionLeida($rolSesion, $idNotif, $todas, $idSesion, $correoSesion); // Ejecuta la actualización en base de datos
            $responder(200, ['ok' => true, 'message' => 'Notificación actualizada.']); // Confirma la actualización con 200 OK
        } // Cierra la ruta marcarLeida

        // 5. Gestionar solicitud
        if ($action === 'gestionar' && $method === 'POST') { // Ruta POST para cambiar estado, asignación y notas de una solicitud
            if (!in_array($rolSesion, ['Administrador', 'Entrenador', 'Nutricionista'], true)) { // Verifica que el usuario pertenezca al staff autorizado
                $responder(403, ['ok' => false, 'message' => 'No tienes permisos para gestionar solicitudes.']); // Responde 403 Forbidden si no tiene permisos
            } // Cierra validación de rol autorizado
            $idSolicitud = (int)($body['idSolicitud'] ?? 0); // Extrae el ID de solicitud a gestionar
            if ($idSolicitud <= 0) { // Valida que el ID de solicitud sea positivo
                $responder(400, ['ok' => false, 'message' => 'ID de solicitud inválido.']); // Responde 400 Bad Request si el ID es inválido
            } // Cierra validación de ID
            $actualizada = $modelo->gestionarSolicitud($idSolicitud, $rolSesion, $idSesion, $nombreSesion, $body); // Aplica la gestión y devuelve la solicitud actualizada
            $responder(200, [ // Responde 200 OK con el registro actualizado
                'ok' => true, // Indica éxito
                'solicitud' => $actualizada, // Solicitud después de aplicar los cambios
                'message' => 'Solicitud actualizada correctamente.', // Mensaje de confirmación
            ]); // Finaliza la respuesta de gestionar
        } // Cierra la ruta gestionar

        // 6. Recetar plan nutricional (Solo Nutricionista)
        if ($action === 'recetarPlan' && $method === 'POST') { // Ruta POST para que un Nutricionista recete o actualice un plan nutricional
            if ($rolSesion !== 'Nutricionista') { // Restringe la acción exclusivamente al rol Nutricionista
                $responder(403, ['ok' => false, 'message' => 'Solo un Nutricionista puede recetar planes nutricionales.']); // Responde 403 si otro rol intenta recetar
            } // Cierra validación de rol Nutricionista
            $idSolicitud = !empty($body['idSolicitud']) ? (int)$body['idSolicitud'] : null; // Lee el ID de solicitud opcional o null si es receta directa
            $plan = $modelo->recetarPlanNutricional($idSolicitud, $idSesion, $nombreSesion, $body); // Guarda el plan nutricional y notifica al cliente
            $responder(200, [ // Responde 200 OK con el plan nutricional recetado
                'ok' => true, // Indica éxito
                'plan' => $plan, // Datos completos del plan guardado
                'message' => 'Plan nutricional recetado y enviado al usuario correctamente.', // Mensaje de confirmación
            ]); // Finaliza la respuesta de recetarPlan
        } // Cierra la ruta recetarPlan

        // 7. Recetar plan de entrenamiento (Solo Entrenador)
        if ($action === 'recetarPlanEntrenamiento' && $method === 'POST') { // Ruta POST para que un Entrenador recete o actualice un plan de entrenamiento
            if ($rolSesion !== 'Entrenador') { // Restringe la acción exclusivamente al rol Entrenador
                $responder(403, ['ok' => false, 'message' => 'Solo un Entrenador puede recetar planes de entrenamiento.']); // Responde 403 si el rol no es Entrenador
            } // Cierra validación de rol Entrenador
            $idSolicitud = !empty($body['idSolicitud']) ? (int)$body['idSolicitud'] : null; // Lee el ID de solicitud opcional o null si es receta directa
            $plan = $modelo->recetarPlanEntrenamiento($idSolicitud, $idSesion, $nombreSesion, $body); // Guarda el plan de entrenamiento y notifica al cliente
            $responder(200, [ // Responde 200 OK con el plan de entrenamiento recetado
                'ok' => true, // Indica éxito
                'plan' => $plan, // Datos completos del plan guardado
                'message' => 'Plan de entrenamiento recetado y enviado al usuario correctamente.', // Mensaje de confirmación
            ]); // Finaliza la respuesta de recetarPlanEntrenamiento
        } // Cierra la ruta recetarPlanEntrenamiento

        // 8. Listar planes de entrenamiento recetados
        if ($action === 'planesEntrenamiento' && $method === 'GET') { // Ruta GET para listar planes de entrenamiento recetados
            if (!in_array($rolSesion, ['Entrenador', 'Administrador'], true)) { // Permite acceso solo a Entrenadores y Administradores
                $responder(403, ['ok' => false, 'message' => 'Sin permiso para ver planes de entrenamiento.']); // Responde 403 si el rol no está autorizado
            } // Cierra validación de permisos
            $planes = $rolSesion === 'Entrenador' // Filtra solo sus planes si es Entrenador, o lista todos si es Administrador
                ? $modelo->listarPlanesEntrenamiento($idSesion) // Planes creados por el entrenador autenticado
                : $modelo->listarPlanesEntrenamiento(); // Todos los planes para el administrador
            $responder(200, ['ok' => true, 'planes' => $planes]); // Devuelve el listado en formato JSON
        } // Cierra la ruta planesEntrenamiento

        // 9. Listar planes nutricionales recetados
        if ($action === 'planesNutricion' && $method === 'GET') { // Ruta GET para listar planes nutricionales recetados
            if (!in_array($rolSesion, ['Nutricionista', 'Administrador'], true)) { // Permite acceso solo a Nutricionistas y Administradores
                $responder(403, ['ok' => false, 'message' => 'Sin permiso para ver planes nutricionales.']); // Responde 403 si el rol no está autorizado
            } // Cierra validación de permisos
            $planes = $modelo->listarPlanesNutricion(); // Obtiene todos los planes nutricionales recetados
            $responder(200, ['ok' => true, 'planes' => $planes]); // Devuelve el listado de planes nutricionales
        } // Cierra la ruta planesNutricion

        // 10. Usuarios disponibles para recetar (Entrenador / Nutricionista)
        if ($action === 'usuariosParaRecetar' && $method === 'GET') { // Ruta GET para listar destinatarios disponibles para recetar planes
            if (!in_array($rolSesion, ['Entrenador', 'Nutricionista'], true)) { // Restringe el acceso a profesionales (Entrenador y Nutricionista)
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para profesionales.']); // Responde 403 si no es profesional
            } // Cierra validación de rol profesional
            $cat = $rolSesion === 'Nutricionista' ? 'Nutricion' : 'Entrenamiento'; // Selecciona la categoría correspondiente al rol del profesional
            $responder(200, [ // Devuelve la lista unificada de solicitantes y clientes registrados
                'ok' => true, // Indica éxito
                'usuarios' => $modelo->listarUsuariosParaRecetar($cat), // Usuarios elegibles para recibir un plan
            ]); // Finaliza la respuesta de usuariosParaRecetar
        } // Cierra la ruta usuariosParaRecetar

        // 11. Plan nutricional + Plan de entrenamiento del Cliente autenticado
        if ($action === 'miPlanNutricional' && $method === 'GET') {
            if ($rolSesion !== 'Cliente') {
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para clientes.']);
            }
            $puedeVerPlanesPersonalizados = $modelo->clienteTieneAccesoPlanesPersonalizados($idSesion);
            $debeRenovarMembresia = $modelo->clienteDebeRenovarMembresia($idSesion);
            $plan = $puedeVerPlanesPersonalizados
                ? $modelo->obtenerPlanCliente($idSesion, $correoSesion)
                : null;
            $planEntrenamiento = $puedeVerPlanesPersonalizados
                ? $modelo->obtenerPlanEntrenamientoCliente($idSesion, $correoSesion)
                : null;
            $notifs = $modelo->obtenerNotificaciones('Cliente', $idSesion, $correoSesion, 10);
            $responder(200, [
                'ok' => true,
                'puedeVerPlanesPersonalizados' => $puedeVerPlanesPersonalizados,
                'debeRenovarMembresia' => $debeRenovarMembresia,
                'plan' => $plan,
                'planEntrenamiento' => $planEntrenamiento,
                'notificaciones' => $notifs['notificaciones'],
                'noLeidas' => $notifs['noLeidas'],
            ]);
        }

        // 12. Entrenadores disponibles
        if ($action === 'entrenadores' && $method === 'GET') { // Ruta GET para obtener la lista de entrenadores disponibles
            $responder(200, [ // Responde 200 OK con los entrenadores registrados
                'ok' => true, // Indica éxito
                'entrenadores' => $modelo->listarEntrenadores(), // Arreglo de entrenadores ordenados alfabéticamente
            ]); // Finaliza la respuesta de entrenadores
        } // Cierra la ruta entrenadores

        // 13. Resumen Admin
        if ($action === 'resumenAdmin' && $method === 'GET') { // Ruta GET que entrega estadísticas globales y staff al Administrador
            if ($rolSesion !== 'Administrador') { // Verifica que el usuario sea Administrador
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']); // Responde 403 si no es Administrador
            } // Cierra validación de rol Administrador
            $responder(200, [ // Responde 200 OK con los indicadores del tablero administrativo
                'ok' => true, // Indica éxito
                'resumen' => $modelo->obtenerResumenAdmin(), // Métricas agregadas y listado de personal
            ]); // Finaliza la respuesta de resumenAdmin
        } // Cierra la ruta resumenAdmin

        // 14. Lista de usuarios con datos básicos (Admin)
        if ($action === 'usuariosAdmin' && $method === 'GET') { // Ruta GET que entrega el padrón de usuarios al Administrador
            if ($rolSesion !== 'Administrador') { // Verifica que el rol autenticado sea Administrador
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']); // Responde 403 si no tiene privilegios de administrador
            } // Cierra validación de rol Administrador
            $responder(200, [ // Responde 200 OK con el listado completo de usuarios
                'ok' => true, // Indica éxito
                'usuarios' => $modelo->listarUsuariosAdmin(), // Usuarios con datos de cliente y restricciones
            ]); // Finaliza la respuesta de usuariosAdmin
        } // Cierra la ruta usuariosAdmin

        // 15. Control de profesionales y sus planes/trabajos recetados (Admin)
        if ($action === 'profesionalesControl' && $method === 'GET') { // Ruta GET que entrega el reporte de actividad de profesionales al Administrador
            if ($rolSesion !== 'Administrador') { // Verifica que el usuario sea Administrador
                $responder(403, ['ok' => false, 'message' => 'Acceso reservado para administradores.']); // Responde 403 si no es Administrador
            } // Cierra validación de rol Administrador
            $responder(200, [ // Responde 200 OK con el detalle de cada profesional y sus planes recetados
                'ok' => true, // Indica éxito
                'profesionales' => $modelo->obtenerControlProfesionales(), // Reporte consolidado de profesionales
            ]); // Finaliza la respuesta de profesionalesControl
        } // Cierra la ruta profesionalesControl

        // 16. Guardar calificación de atención del chatbot FitBot
        if ($action === 'calificarChat' && $method === 'POST') { // Ruta POST pública para registrar la calificación al finalizar el chat de FitBot
            $puntuacion = (int)($body['puntuacion'] ?? 0); // Lee la calificación numérica de 1 a 5 estrellas
            $comentario = trim((string)($body['comentario'] ?? '')); // Lee y limpia el comentario opcional del usuario
            $temas = trim((string)($body['temasConsultados'] ?? '')); // Lee los temas consultados durante la conversación
            $transferido = !empty($body['transferidoHumano']) ? 1 : 0; // Indica si el usuario solicitó transferencia a un agente humano

            if ($puntuacion < 1 || $puntuacion > 5) { // Valida que la calificación esté en el rango 1 a 5
                $responder(400, ['ok' => false, 'message' => 'Selecciona una calificación entre 1 y 5 estrellas.']); // Devuelve error 400 si está fuera de rango
            } // Cierra validación de rango

            $dbChat = (new conexion())->conectar(); // Obtiene conexión PDO para registrar la calificación
            // Crea la tabla calificaciones_chat automáticamente si todavía no existe en MySQL
            $dbChat->exec("
                CREATE TABLE IF NOT EXISTS calificaciones_chat (
                    idCalificacion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    idUsuario INT UNSIGNED NULL,
                    puntuacion TINYINT UNSIGNED NOT NULL,
                    comentario TEXT NULL,
                    temasConsultados VARCHAR(255) NULL,
                    transferidoHumano TINYINT(1) NOT NULL DEFAULT 0,
                    fechaCreacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            "); // Cierra creación automática de calificaciones_chat

            // Inserta la calificación registrada por el usuario al finalizar FitBot
            $stmtCal = $dbChat->prepare("
                INSERT INTO calificaciones_chat (idUsuario, puntuacion, comentario, temasConsultados, transferidoHumano)
                VALUES (:idUsuario, :puntuacion, :comentario, :temas, :transferido)
            "); // Cierra preparación del INSERT
            $stmtCal->execute([ // Ejecuta el guardado de la calificación
                ':idUsuario' => $idSesion > 0 ? $idSesion : null, // Asocia al usuario en sesión si está autenticado o NULL si es visitante
                ':puntuacion' => $puntuacion, // Calificación de 1 a 5 estrellas
                ':comentario' => $comentario !== '' ? $comentario : null, // Comentario opcional
                ':temas' => $temas !== '' ? mb_substr($temas, 0, 255, 'UTF-8') : null, // Resumen de temas consultados
                ':transferido' => $transferido, // Bandera de transferencia a agente humano
            ]); // Cierra ejecución del INSERT

            $responder(201, [ // Responde 201 Created confirmando el registro de la calificación
                'ok' => true, // Indica éxito
                'idCalificacion' => (int)$dbChat->lastInsertId(), // ID de la calificación guardada
                'message' => '¡Gracias por calificar nuestra atención!', // Mensaje de agradecimiento
            ]); // Finaliza la respuesta de calificarChat
        } // Cierra la ruta calificarChat

        $responder(400, ['ok' => false, 'message' => 'Acción no reconocida.']); // Responde 400 Bad Request si ninguna ruta coincidió con action/method
    } catch (InvalidArgumentException $e) { // Captura errores de validación de entrada del cliente
        $responder(400, ['ok' => false, 'message' => $e->getMessage()]); // Responde 400 Bad Request con el mensaje de validación
    } catch (RuntimeException $e) { // Captura errores de recursos no encontrados en ejecución
        $responder(404, ['ok' => false, 'message' => $e->getMessage()]); // Responde 404 Not Found con el detalle del recurso ausente
    } catch (Throwable $e) { // Captura cualquier otro error inesperado del servidor o base de datos
        $responder(500, ['ok' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]); // Responde 500 Internal Server Error con la descripción del fallo
    } // Cierra el bloque try/catch principal del endpoint
} // Cierra la condición de ejecución directa como endpoint HTTP JSON
