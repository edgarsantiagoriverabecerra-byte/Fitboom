<?php // Inicia el bloque PHP para el modelo de gestión de pagos

require_once __DIR__ . '/../Config/Conexion.php'; // Incluye la clase de conexión a la base de datos una sola vez

class Pago // Declara la clase modelo encargada de las operaciones CRUD sobre la tabla pagos
{ // Abre el cuerpo de la clase Pago
    private $conexion; // Almacena la instancia PDO de conexión a la base de datos

    public function __construct() // Constructor que establece la conexión al instanciar el modelo
    { // Abre el bloque del constructor
        $conexionDB = new conexion(); // Crea una instancia de la clase conexion
        $this->conexion = $conexionDB->conectar(); // Abre y guarda la conexión PDO
    } // Cierra el constructor

    public function obtenerPagos(): array // Obtiene el listado completo de pagos ordenados del más reciente al más antiguo
    { // Abre el bloque del método obtenerPagos
        // Define la consulta SQL multilínea para listar todos los pagos ordenados descendentemente por ID
        $sql = "SELECT idPago, idCliente, idInscripcion, fechaPago, Valor, MetodoPago, Concepto
                FROM pagos
                ORDER BY idPago DESC"; // Finaliza la cadena SQL de selección de pagos
        $consulta = $this->conexion->prepare($sql); // Prepara la consulta SQL en PDO
        $consulta->execute(); // Ejecuta la consulta en la base de datos
        return $consulta->fetchAll(); // Retorna todos los pagos encontrados como arreglo
    } // Cierra el método obtenerPagos

    public function registrarPago( // Declara el método para insertar un nuevo pago y devolver su ID generado
        int $idCliente, // Identificador del cliente que realiza el pago
        ?int $idInscripcion, // Identificador opcional de la inscripción asociada al pago
        string $fechaPago, // Fecha en que se efectúa el pago
        float $valor, // Monto monetario del pago
        string $metodoPago, // Método utilizado para realizar el pago
        string $concepto // Descripción o concepto del pago
    ): int { // Indica que el método devuelve un entero (el ID del pago) y abre el bloque
        // Define la consulta SQL multilínea para insertar un nuevo registro en la tabla pagos
        $sql = "INSERT INTO pagos (idCliente, idInscripcion, fechaPago, Valor, MetodoPago, Concepto)
                VALUES (:idCliente, :idInscripcion, :fechaPago, :valor, :metodoPago, :concepto)"; // Finaliza la cadena SQL de inserción
        $consulta = $this->conexion->prepare($sql); // Prepara la sentencia INSERT con parámetros nombrados
        $consulta->execute([ // Ejecuta la inserción vinculando cada parámetro con su valor
            ':idCliente' => $idCliente, // Asocia el ID del cliente
            ':idInscripcion' => $idInscripcion, // Asocia el ID de la inscripción (o null)
            ':fechaPago' => $fechaPago, // Asocia la fecha del pago
            ':valor' => $valor, // Asocia el valor pagado
            ':metodoPago' => $metodoPago, // Asocia el método de pago
            ':concepto' => $concepto, // Asocia el concepto del pago
        ]); // Cierra el arreglo de parámetros y la ejecución
        return (int)$this->conexion->lastInsertId(); // Convierte a entero y retorna el último ID insertado
    } // Cierra el método registrarPago

    public function anularPago(int $idPago): bool // Elimina un pago específico según su identificador
    { // Abre el bloque del método anularPago
        $sql = "DELETE FROM pagos WHERE idPago = :idPago"; // Define la consulta SQL para eliminar el pago indicado
        $consulta = $this->conexion->prepare($sql); // Prepara la sentencia DELETE en PDO
        return $consulta->execute([':idPago' => $idPago]); // Ejecuta la eliminación con el ID y retorna true o false
    } // Cierra el método anularPago
} // Cierra la clase Pago
