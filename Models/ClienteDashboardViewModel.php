<?php // Inicia el bloque PHP que define los modelos del panel del cliente


class ClienteDashboardViewModel // Declara el modelo de vista con los indicadores diarios del cliente
{ // Abre el cuerpo de la clase ClienteDashboardViewModel
    public string $nombre = ""; // Almacena el nombre del cliente
    public string $fotoUrl = ""; // Almacena la URL de la foto de perfil del cliente
    public int $progresoPorcentaje = 0; // Almacena el porcentaje de progreso general del cliente

    // Macros
    public int $caloriasActuales = 0; // Almacena las calorías consumidas hasta el momento
    public int $caloriasTotales = 0; // Almacena la meta diaria total de calorías
    public int $proteinaActual = 0; // Almacena los gramos de proteína consumidos
    public int $proteinaMeta = 0; // Almacena la meta diaria de gramos de proteína
    public int $carboActual = 0; // Almacena los gramos de carbohidratos consumidos
    public int $carboMeta = 0; // Almacena la meta diaria de gramos de carbohidratos
    public int $grasaActual = 0; // Almacena los gramos de grasa consumidos
    public int $grasaMeta = 0; // Almacena la meta diaria de gramos de grasa

    // Hidratación
    public int $vasosAgua = 0; // Almacena la cantidad de vasos de agua consumidos hoy
    public int $vasosMeta = 8; // Almacena la meta diaria de vasos de agua (8 por defecto)

 
    public array $alimentosHoy; // Almacena la lista de alimentos registrados en el día actual

    public function __construct( // Constructor que inicializa todas las métricas nutricionales y de progreso del cliente
        string $nombre = "", // Parámetro opcional para el nombre del cliente
        string $fotoUrl = "", // Parámetro opcional para la URL de la foto
        int $progresoPorcentaje = 0, // Parámetro opcional para el porcentaje de progreso
        int $caloriasActuales = 0, // Parámetro opcional para las calorías consumidas
        int $caloriasTotales = 0, // Parámetro opcional para la meta de calorías
        int $proteinaActual = 0, // Parámetro opcional para las proteínas consumidas
        int $proteinaMeta = 0, // Parámetro opcional para la meta de proteínas
        int $carboActual = 0, // Parámetro opcional para los carbohidratos consumidos
        int $carboMeta = 0, // Parámetro opcional para la meta de carbohidratos
        int $grasaActual = 0, // Parámetro opcional para las grasas consumidas
        int $grasaMeta = 0, // Parámetro opcional para la meta de grasas
        int $vasosAgua = 0, // Parámetro opcional para los vasos de agua consumidos
        int $vasosMeta = 8, // Parámetro opcional para la meta de vasos de agua
        array $alimentosHoy = [] // Parámetro opcional con el listado de alimentos consumidos hoy
    ) { // Abre el bloque del constructor
        $this->nombre = $nombre; // Asigna el nombre del cliente a la propiedad de instancia
        $this->fotoUrl = $fotoUrl; // Asigna la URL de la foto a la propiedad de instancia
        $this->progresoPorcentaje = $progresoPorcentaje; // Asigna el porcentaje de progreso
        $this->caloriasActuales = $caloriasActuales; // Asigna las calorías actuales consumidas
        $this->caloriasTotales = $caloriasTotales; // Asigna la meta de calorías totales
        $this->proteinaActual = $proteinaActual; // Asigna la proteína consumida actualmente
        $this->proteinaMeta = $proteinaMeta; // Asigna la meta diaria de proteína
        $this->carboActual = $carboActual; // Asigna los carbohidratos consumidos actualmente
        $this->carboMeta = $carboMeta; // Asigna la meta diaria de carbohidratos
        $this->grasaActual = $grasaActual; // Asigna las grasas consumidas actualmente
        $this->grasaMeta = $grasaMeta; // Asigna la meta diaria de grasas
        $this->vasosAgua = $vasosAgua; // Asigna los vasos de agua consumidos
        $this->vasosMeta = $vasosMeta; // Asigna la meta diaria de vasos de agua
        $this->alimentosHoy = $alimentosHoy; // Asigna el arreglo de alimentos del día
    } // Cierra el constructor de ClienteDashboardViewModel
} // Cierra la clase ClienteDashboardViewModel

class ConsumoAlimentoDto // Declara el objeto de transferencia de datos para un alimento consumido
{ // Abre el cuerpo de la clase ConsumoAlimentoDto
    public string $nombre = ""; // Almacena el nombre del alimento
    public string $tipoComida = ""; // Almacena el momento de consumo (Desayuno, Almuerzo, Cena, Snack)
    public int $cantidadGramos = 0; // Almacena la cantidad consumida en gramos
    public int $calorias = 0; // Almacena el aporte calórico del alimento
    public string $icono = ""; // Almacena el nombre o clase del ícono representativo del alimento

    public function __construct( // Constructor que inicializa los datos de un registro de consumo
        string $nombre = "", // Parámetro opcional para el nombre del alimento
        string $tipoComida = "", // Parámetro opcional para el tipo de comida
        int $cantidadGramos = 0, // Parámetro opcional para la cantidad en gramos
        int $calorias = 0, // Parámetro opcional para las calorías aportadas
        string $icono = "" // Parámetro opcional para el ícono visual
    ) { // Abre el bloque del constructor
        $this->nombre = $nombre; // Asigna el nombre del alimento
        $this->tipoComida = $tipoComida; // Asigna el tipo de comida
        $this->cantidadGramos = $cantidadGramos; // Asigna la cantidad en gramos
        $this->calorias = $calorias; // Asigna el valor de calorías
        $this->icono = $icono; // Asigna el ícono asociado
    } // Cierra el constructor de ConsumoAlimentoDto
} // Cierra la clase ConsumoAlimentoDto