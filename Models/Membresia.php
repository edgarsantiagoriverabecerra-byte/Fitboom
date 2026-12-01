<?php

require_once __DIR__ . '/../Config/Conexion.php';

class Membresia
{
    private $conexion;

    public function __construct()
    {
        $conexionDB = new conexion();
        $this->conexion = $conexionDB->conectar();
    }

    public function obtenerMembresias(): array
    {
        $sql = "SELECT * FROM membresias";
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute();
        return $consulta->fetchAll();
    }
}
