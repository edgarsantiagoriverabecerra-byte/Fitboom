<?php // Inicia el bloque PHP para el modelo de vista del perfil de usuario

namespace TuProyecto\Models; // Define el espacio de nombres donde reside esta clase modelo

class PerfilViewModel // Declara el modelo que agrupa los datos del perfil de un usuario
{ // Abre el cuerpo de la clase PerfilViewModel
    public int $id = 0; // Identificador único del usuario
    public string $nombre = ""; // Nombre completo del usuario
    public string $correo = ""; // Dirección de correo electrónico del usuario
    public string $rol = ""; // Rol asignado al usuario dentro de la plataforma
    public ?string $fotoRuta = null; // Ruta opcional donde está almacenada la foto de perfil
    public ?string $restriccionesAlimenticias = null; // Texto opcional con las restricciones alimenticias del usuario
    
    public ?array $fotoArchivo = null; // Arreglo opcional con los metadatos del archivo de foto subido ($_FILES)

    public function __construct( // Constructor que inicializa todas las propiedades del perfil
        int $id = 0, // Parámetro opcional para el identificador del usuario
        string $nombre = "", // Parámetro opcional para el nombre
        string $correo = "", // Parámetro opcional para el correo electrónico
        string $rol = "", // Parámetro opcional para el rol del usuario
        ?string $fotoRuta = null, // Parámetro opcional para la ruta de la foto guardada
        ?string $restriccionesAlimenticias = null, // Parámetro opcional para las restricciones alimenticias
        ?array $fotoArchivo = null // Parámetro opcional para el arreglo del archivo cargado
    ) { // Abre el bloque del constructor
        $this->id = $id; // Asigna el identificador recibido
        $this->nombre = $nombre; // Asigna el nombre recibido
        $this->correo = $correo; // Asigna el correo recibido
        $this->rol = $rol; // Asigna el rol recibido
        $this->fotoRuta = $fotoRuta; // Asigna la ruta de la fotografía
        $this->restriccionesAlimenticias = $restriccionesAlimenticias; // Asigna las restricciones alimenticias
        $this->fotoArchivo = $fotoArchivo; // Asigna los datos del archivo de foto subido
    } // Cierra el constructor de PerfilViewModel
} // Cierra la clase PerfilViewModel