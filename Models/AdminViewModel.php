<?php // Inicia el bloque PHP que define los modelos de vista del panel de administración

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión a la base de datos una sola vez

class Profesional // Declara la clase modelo que representa a un miembro del staff profesional
{ // Abre el cuerpo de la clase Profesional
    public int $id = 0; // Identificador único del profesional
    public string $nombre = ""; // Nombre completo del profesional
    public string $especialidad = ""; // Especialidad del profesional (Ej: NUTRICIONISTA, MASTER COACH, FISIOTERAPEUTA)
    public ?string $fotoUrl = null; // URL o ruta opcional de la fotografía del profesional
    public bool $activo = true; // Indicador booleano que señala si el profesional está activo

    public function __construct( // Declara el constructor para inicializar las propiedades del profesional
        int $id = 0, // Parámetro opcional para el identificador del profesional
        string $nombre = "", // Parámetro opcional para el nombre del profesional
        string $especialidad = "", // Parámetro opcional para la especialidad del profesional
        ?string $fotoUrl = null, // Parámetro opcional para la URL de la foto
        bool $activo = true // Parámetro opcional para el estado activo del profesional
    ) { // Abre el bloque del constructor
        $this->id = $id; // Asigna el identificador recibido a la propiedad de instancia
        $this->nombre = $nombre; // Asigna el nombre recibido a la propiedad de instancia
        $this->especialidad = $especialidad; // Asigna la especialidad recibida a la propiedad de instancia
        $this->fotoUrl = $fotoUrl; // Asigna la URL de la foto recibida a la propiedad de instancia
        $this->activo = $activo; // Asigna el estado activo recibido a la propiedad de instancia
    } // Cierra el constructor de Profesional
} // Cierra la clase Profesional

class AdminDashboardViewModel // Declara el modelo de vista para gestionar datos del dashboard administrativo
{ // Abre el cuerpo de la clase AdminDashboardViewModel
    private $conexion; // Almacena la instancia activa de conexión PDO a la base de datos
    public array $staffProfesional; // Almacena el listado de profesionales del staff

    public function __construct(array $staffProfesional = []) // Constructor que inicializa la conexión y el arreglo de staff
    { // Abre el bloque del constructor
        $conexionDB = new conexion(); // Crea una instancia de la clase de conexión
        $this->conexion = $conexionDB->conectar(); // Establece y guarda la conexión PDO activa
        $this->staffProfesional = $staffProfesional; // Asigna la lista inicial de staff profesional
    } // Cierra el constructor de AdminDashboardViewModel

    public function obtenerEntrenadores(): array // Método que consulta todos los registros de la tabla entrenadores
    { // Abre el bloque del método obtenerEntrenadores
        $sql = "SELECT idUsuario, Nombre, Apellido, documento AS Documento, telefono AS Telefono, Especialidad, Correo FROM usuarios WHERE Rol = 'Entrenador'"; // Define la consulta SQL para seleccionar todos los entrenadores
        $consulta = $this->conexion->prepare($sql); // Prepara la sentencia SQL en PDO
        $consulta->execute(); // Ejecuta la consulta preparada contra la base de datos
        return $consulta->fetchAll(); // Devuelve todos los entrenadores obtenidos como arreglo
    } // Cierra el método obtenerEntrenadores

    public function obtenerNutricionistas(): array // Método que consulta todos los registros de la tabla nutricionistas
    { // Abre el bloque del método obtenerNutricionistas
        $sql = "SELECT idUsuario, Nombre, Apellido, documento AS Documento, telefono AS Telefono, Especialidad, Correo FROM usuarios WHERE Rol = 'Nutricionista'"; // Define la consulta SQL para seleccionar todos los nutricionistas
        $consulta = $this->conexion->prepare($sql); // Prepara la sentencia SQL en PDO
        $consulta->execute(); // Ejecuta la consulta preparada contra la base de datos
        return $consulta->fetchAll(); // Devuelve todos los nutricionistas obtenidos como arreglo
    } // Cierra el método obtenerNutricionistas

    public function obtenerStaffProfesional(): array // Método que combina entrenadores y nutricionistas en un solo listado
    { // Abre el bloque del método obtenerStaffProfesional
        return array_merge($this->obtenerEntrenadores(), $this->obtenerNutricionistas()); // Fusiona y retorna ambos arreglos de profesionales
    } // Cierra el método obtenerStaffProfesional
} // Cierra la clase AdminDashboardViewModel