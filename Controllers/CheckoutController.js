const API_BASE = new URL("../Models/CheckoutSimulado.php", import.meta.url).href; // Define la URL base del endpoint PHP de checkout simulado

export class CheckoutController { // Exporta la clase controladora para gestionar el flujo de pagos simulados
  constructor(apiUrl = API_BASE) { // Inicializa la instancia permitiendo sobrescribir la URL base de la API
    this.apiUrl = apiUrl; // Guarda la URL base de la API en la propiedad de la instancia
  } // Cierra el constructor

  async solicitar(action, options = {}) { // Método genérico asíncrono para enviar peticiones HTTP según la acción solicitada
    try { // Inicia el bloque de manejo de errores de red o respuesta
      const response = await fetch(`${this.apiUrl}?action=${encodeURIComponent(action)}`, { // Realiza la petición fetch agregando la acción codificada como parámetro query
        credentials: "include", // Incluye cookies de sesión en la solicitud HTTP
        ...options, // Mezcla las opciones adicionales de fetch recibidas (método, headers, body, etc.)
      }); // Cierra la llamada a fetch
      const data = await response.json(); // Parsea el cuerpo de la respuesta HTTP a un objeto JSON
      if (!response.ok || !data.ok) { // Verifica si la respuesta HTTP falló o el backend devolvió estado no exitoso
        return { // Retorna un objeto indicando el fallo de la operación
          ok: false, // Marca la operación como fallida
          message: data.message || "No se pudo completar la operación.", // Devuelve el mensaje del servidor o un mensaje de error genérico
        }; // Cierra el objeto de retorno de error
      } // Cierra la validación de respuesta no exitosa
      return data; // Retorna los datos devueltos por el servidor cuando la petición fue exitosa
    } catch (error) { // Captura excepciones de red o errores al parsear JSON
      console.error("Error en el checkout simulado:", error); // Registra el detalle del error en la consola del navegador
      return { ok: false, message: "No se pudo conectar con el servicio de pagos de prueba." }; // Retorna un mensaje amigable de fallo de conexión
    } // Cierra el bloque try/catch
  } // Cierra el método solicitar

  listarMembresias() { // Obtiene el catálogo de planes de membresía disponibles
    return this.solicitar("planes"); // Llama al endpoint con la acción "planes"
  } // Cierra el método listarMembresias

  listarRutinas() { // Obtiene el listado de rutinas disponibles desde el servicio de checkout
    return this.solicitar("rutinas"); // Llama al endpoint con la acción "rutinas"
  } // Cierra el método listarRutinas

  obtenerHistorial() { // Obtiene el historial de pagos realizados por el usuario en sesión
    return this.solicitar("historial"); // Llama al endpoint con la acción "historial"
  } // Cierra el método obtenerHistorial

  realizarPago(idMembresia, metodoPago) { // Procesa la compra simulada de una membresía con el método de pago seleccionado
    return this.solicitar("comprar", { // Envía la solicitud a la acción "comprar"
      method: "POST", // Usa el método HTTP POST para enviar los datos de compra
      headers: { "Content-Type": "application/json" }, // Indica que el cuerpo de la petición está en formato JSON
      body: JSON.stringify({ idMembresia, metodoPago }), // Serializa el ID de la membresía y el método de pago como JSON
    }); // Cierra la llamada a solicitar
  } // Cierra el método realizarPago
} // Cierra la clase CheckoutController

export const checkoutController = new CheckoutController(); // Exporta una instancia única lista para usar del controlador de checkout
