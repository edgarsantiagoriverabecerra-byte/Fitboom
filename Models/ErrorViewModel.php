<?php // Inicia el bloque PHP para el modelo de vista de errores


class ErrorViewModel // Declara el modelo encargado de transportar el identificador de solicitud en vistas de error
{ // Abre el cuerpo de la clase ErrorViewModel
    public ?string $requestId = null; // Almacena opcionalmente el ID de la petición que generó el error

    public function __construct(?string $requestId = null) // Constructor que recibe opcionalmente el ID de la petición
    { // Abre el bloque del constructor
        $this->requestId = $requestId; // Asigna el identificador de petición recibido a la propiedad de instancia
    } // Cierra el constructor

    /**
     * Equivalente a la propiedad calculada ShowRequestId => !string.IsNullOrEmpty(RequestId)
     */
    public function showRequestId(): bool // Determina si debe mostrarse el identificador de petición en la vista
    { // Abre el bloque del método showRequestId
        return !empty($this->requestId); // Retorna true si existe un requestId no vacío y false en caso contrario
    } // Cierra el método showRequestId
} // Cierra la clase ErrorViewModel