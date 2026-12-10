<?php // Inicia el bloque PHP para el modelo de vista del inicio de sesión


class LoginViewModel // Declara la clase que modela y valida los datos del formulario de login
{ // Abre el cuerpo de la clase LoginViewModel
    public string $email = ""; // Almacena el correo electrónico ingresado por el usuario
    public string $password = ""; // Almacena la contraseña ingresada por el usuario
    public bool $rememberMe = false; // Indica si el usuario marcó la opción de recordar sesión

    public function __construct( // Constructor que inicializa las credenciales y la preferencia de sesión
        string $email = "", // Parámetro opcional para el correo electrónico
        string $password = "", // Parámetro opcional para la contraseña
        bool $rememberMe = false // Parámetro opcional para recordar la sesión
    ) { // Abre el bloque del constructor
        $this->email = $email; // Asigna el correo electrónico recibido a la propiedad de instancia
        $this->password = $password; // Asigna la contraseña recibida a la propiedad de instancia
        $this->rememberMe = $rememberMe; // Asigna el valor de recordar sesión a la propiedad de instancia
    } // Cierra el constructor

    /**
     * Ejemplo básico de validación manual en PHP puro 
     * (si no estás usando un framework que lo haga automáticamente).
     */
    public function validar(): array // Valida los campos de inicio de sesión y devuelve un arreglo de errores
    { // Abre el bloque del método validar
        $errores = []; // Inicializa el arreglo asociativo donde se acumularán los mensajes de error

        // Validación de Correo Obligatorio y Formato
        if (empty(trim($this->email))) { // Verifica si el correo está vacío tras eliminar espacios
            $errores['email'] = "El correo es obligatorio."; // Registra el error de correo faltante
        } elseif (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) { // Comprueba si el correo no cumple el formato estándar
            $errores['email'] = "Ingresa un correo electrónico válido."; // Registra el error de formato inválido
        } // Cierra la validación del campo correo

        // Validación de Contraseña Obligatoria
        if (empty($this->password)) { // Verifica si la contraseña está vacía
            $errores['password'] = "La contraseña es obligatoria."; // Registra el error de contraseña faltante
        } // Cierra la validación del campo contraseña

        return $errores; // Retorna el arreglo con los errores encontrados (vacío si todo es válido)
    } // Cierra el método validar
} // Cierra la clase LoginViewModel