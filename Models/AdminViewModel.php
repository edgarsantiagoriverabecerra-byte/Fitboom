<?php 

require_once __DIR__ . '/../Config/Conexion.php'; 

class Profesional 
{ 
    public int $id = 0; 
    public string $nombre = ""; 
    public string $especialidad = ""; 
    public ?string $fotoUrl = null; 
    public bool $activo = true; 

    public function __construct( 
        int $id = 0, 
        string $nombre = "", 
        string $especialidad = "", 
        ?string $fotoUrl = null, 
        bool $activo = true 
    ) { 
        $this->id = $id; 
        $this->nombre = $nombre; 
        $this->especialidad = $especialidad; 
        $this->fotoUrl = $fotoUrl; 
        $this->activo = $activo; 
    } 
} 

class AdminDashboardViewModel 
{ 
    private $conexion; 
    public array $staffProfesional; 

    public function __construct(array $staffProfesional = []) 
    { 
        $conexionDB = new conexion(); 
        $this->conexion = $conexionDB->conectar(); 
        $this->staffProfesional = $staffProfesional; 
    } 

    public function obtenerEntrenadores(): array 
    { 
        $sql = "SELECT idUsuario, Nombre, Apellido, documento AS Documento, telefono AS Telefono, Especialidad, Correo FROM usuarios WHERE Rol = 'Entrenador'"; 
        $consulta = $this->conexion->prepare($sql); 
        $consulta->execute(); 
        return $consulta->fetchAll(); 
    } 

    public function obtenerNutricionistas(): array 
    { 
        $sql = "SELECT idUsuario, Nombre, Apellido, documento AS Documento, telefono AS Telefono, Especialidad, Correo FROM usuarios WHERE Rol = 'Nutricionista'"; 
        $consulta = $this->conexion->prepare($sql); 
        $consulta->execute(); 
        return $consulta->fetchAll(); 
    } 

    public function obtenerStaffProfesional(): array 
    { 
        return array_merge($this->obtenerEntrenadores(), $this->obtenerNutricionistas()); 
    } 
} 