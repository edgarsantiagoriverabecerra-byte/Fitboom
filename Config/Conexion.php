<?php // Inicia el bloque de código PHP para la clase de conexión a la base de datos

class conexion{ // Declara la clase encargada de gestionar la conexión PDO con MySQL
    private $host = "localhost"; // Define el servidor donde se aloja la base de datos MySQL
    private $baseDatos = "fitboom"; // Define el nombre de la base de datos del proyecto Fitboom
    private $user = "root"; // Define el usuario de acceso a la base de datos
    private $password = ""; // Define la contraseña del usuario de la base de datos
    public function conectar() // Declara el método público que crea y devuelve la conexión PDO
    { // Abre el bloque del método conectar
        $dsn = "mysql:host={$this->host};dbname={$this->baseDatos};charset=utf8mb4"; // Construye la cadena DSN con host, base de datos y codificación UTF-8

        return new PDO($dsn,$this->user, $this->password,[ // Crea y retorna una nueva instancia de PDO con las credenciales y opciones
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Configura PDO para lanzar excepciones ante errores SQL
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Configura el modo de obtención por defecto como arreglo asociativo
        ] ); // Cierra el arreglo de opciones y la llamada al constructor PDO
    } // Cierra el método conectar
} // Cierra la clase conexion
?>