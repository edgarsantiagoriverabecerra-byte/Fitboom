<?php

require_once __DIR__ . '/../Config/Conexion.php';

class Pago
{
    private $conexion;

    public function __construct()
    {
        $conexionDB = new conexion();
        $this->conexion = $conexionDB->conectar();
    }

    public function obtenerPagos(): array
    {
        $sql = "SELECT idPago, idCliente, idInscripcion, fechaPago, Valor, MetodoPago, Concepto
                FROM pagos
                ORDER BY idPago DESC";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute();
        return $consulta->fetchAll();
    }

    public function registrarPago(
        int $idCliente,
        ?int $idInscripcion,
        string $fechaPago,
        float $valor,
        string $metodoPago,
        string $concepto
    ): int {
        $sql = "INSERT INTO pagos (idCliente, idInscripcion, fechaPago, Valor, MetodoPago, Concepto)
                VALUES (:idCliente, :idInscripcion, :fechaPago, :valor, :metodoPago, :concepto)";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':idCliente' => $idCliente,
            ':idInscripcion' => $idInscripcion,
            ':fechaPago' => $fechaPago,
            ':valor' => $valor,
            ':metodoPago' => $metodoPago,
            ':concepto' => $concepto,
        ]);
        return (int)$this->conexion->lastInsertId();
    }

    public function anularPago(int $idPago): bool
    {
        $sql = "DELETE FROM pagos WHERE idPago = :idPago";
        $consulta = $this->conexion->prepare($sql);
        return $consulta->execute([':idPago' => $idPago]);
    }
}
