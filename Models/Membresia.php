<?php // Inicia el bloque PHP para el modelo de membresías

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión a la base de datos una sola vez

class Membresia // Declara la clase modelo encargada de consultar las membresías en la base de datos
{ // Abre el cuerpo de la clase Membresia
    private $conexion; // Almacena la instancia PDO de conexión a la base de datos

    public function __construct() // Constructor que inicializa la conexión con la base de datos
    { // Abre el bloque del constructor
        $conexionDB = new conexion(); // Crea una instancia de la clase conexion
        $this->conexion = $conexionDB->conectar(); // Establece y guarda la conexión PDO activa
    } // Cierra el constructor

    public function obtenerMembresias(): array // Consulta y retorna todos los registros de la tabla membresias
    { // Abre el bloque del método obtenerMembresias
        $sql = "SELECT * FROM membresias"; // Define la consulta SQL para obtener todas las membresías
        $consulta = $this->conexion->prepare($sql); // Prepara la consulta SQL mediante PDO
        $consulta->execute(); // Ejecuta la consulta preparada en la base de datos
        return $consulta->fetchAll(); // Devuelve todas las filas obtenidas como arreglo asociativo
    } // Cierra el método obtenerMembresias
} // Cierra la clase Membresia
