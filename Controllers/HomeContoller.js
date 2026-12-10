const API_BASE = new URL("./HomeController.php", import.meta.url).href; // Construye la URL absoluta del endpoint PHP HomeController relativa a este módulo

export class HomeController { // Define y exporta la clase controladora para las acciones de inicio
  constructor(apiUrl = API_BASE) { // Inicializa la instancia permitiendo sobrescribir la URL base de la API
    this.apiUrl = apiUrl; // Guarda la URL de la API en la propiedad de la instancia
  } // Cierra el constructor de la clase

  // Verifica si hay sesión activa (usando sessionStorage o consultando al backend)
  async estaAutenticado() { // Declara el método asíncrono que comprueba si el usuario tiene sesión activa
    const idEnSesion = sessionStorage.getItem("UsuarioId"); // Obtiene el ID del usuario almacenado en sessionStorage
    if (idEnSesion) { // Comprueba si existe un ID guardado localmente
      return true; // Retorna verdadero de inmediato si el usuario ya está en sesión local
    } // Cierra la verificación del almacenamiento de sesión

    try { // Inicia el bloque para manejar posibles errores de red o respuesta
      const response = await fetch(`${this.apiUrl}?action=estadoSesion`, { // Realiza una petición al backend para verificar el estado de la sesión
        method: "GET", // Define el método HTTP GET para la consulta
        credentials: "include", // Incluye cookies y credenciales de sesión en la solicitud
      }); // Cierra las opciones y la llamada a fetch

      if (!response.ok) return false; // Si la respuesta HTTP no es exitosa, indica que no está autenticado
      const data = await response.json(); // Convierte el cuerpo de la respuesta JSON en un objeto JavaScript
      return Boolean(data.autenticado); // Devuelve el valor booleano del indicador autenticado recibido
    } catch { // Captura cualquier error de conexión o de parseo JSON
      return false; // Retorna falso ante cualquier fallo al verificar la sesión
    } // Cierra el bloque try/catch
  } // Cierra el método estaAutenticado

  // INDEX: Redirige si ya está autenticado
  async index() { // Declara el método asíncrono para resolver la ruta de inicio según autenticación
    const autenticado = await this.estaAutenticado(); // Consulta si el usuario se encuentra autenticado

    if (autenticado) { // Verifica si el usuario tiene sesión activa
      return { // Retorna el objeto de resultado para usuario autenticado
        autenticado: true, // Indica que el usuario está autenticado
        redirectUrl: "/Views/Usuario/Index.html", // Especifica la ruta de redirección al panel del usuario
      }; // Cierra el objeto retornado
    } // Cierra la condición de usuario autenticado

    return { // Retorna el objeto de resultado para usuario no autenticado
      autenticado: false, // Indica que el usuario no tiene sesión activa
      redirectUrl: "/Views/Home/Index.html", // Especifica la ruta de redirección a la vista principal pública
    }; // Cierra el objeto retornado
  } // Cierra el método index

  // PRIVACY: Ruta protegida ([Authorize])
  async privacy() { // Declara el método asíncrono para controlar el acceso a la vista de privacidad
    const autenticado = await this.estaAutenticado(); // Verifica si existe una sesión válida del usuario

    if (!autenticado) { // Comprueba si el usuario no está autenticado
      return { // Retorna el objeto de acceso denegado
        autorizado: false, // Indica que no tiene autorización para ver la vista
        redirectUrl: "/Views/Home/Index.html", // Define la ruta a la que debe redirigirse
        message: "Debes iniciar sesión para acceder a Privacidad.", // Incluye el mensaje informativo de restricción
      }; // Cierra el objeto retornado
    } // Cierra la validación de falta de autenticación

    return { // Retorna el objeto de acceso permitido
      autorizado: true, // Indica que el usuario está autorizado
      redirectUrl: "/Views/Home/Privacy.html", // Especifica la ruta de la vista de privacidad
    }; // Cierra el objeto retornado
  } // Cierra el método privacy

  // ERROR: Obtiene datos de ErrorViewModel
  async obtenerError(requestId = null) { // Declara el método asíncrono que obtiene la información de error con un ID opcional
    const traceId = // Inicia la asignación del identificador de seguimiento del error
      requestId || // Usa el requestId recibido si fue proporcionado
      (typeof crypto !== "undefined" && crypto.randomUUID // Comprueba si la API crypto con randomUUID está disponible
        ? crypto.randomUUID() // Genera un UUID único como identificador de rastreo
        : String(Date.now())); // Usa la marca de tiempo actual como respaldo si no existe randomUUID

    try { // Inicia el bloque para consultar el detalle de error al servidor
      const response = await fetch( // Realiza la petición HTTP al endpoint de errores
        `${this.apiUrl}?action=error&requestId=${encodeURIComponent(traceId)}`, // Construye la URL con la acción error y el traceId codificado
        { // Abre el objeto de configuración de fetch
          method: "GET", // Especifica el método HTTP GET
          credentials: "include", // Incluye las cookies de sesión en la solicitud
        } // Cierra el objeto de configuración de fetch
      ); // Cierra la llamada a fetch

      if (response.ok) { // Comprueba si el servidor respondió satisfactoriamente
        const data = await response.json(); // Analiza el JSON retornado por el backend
        return { // Retorna el modelo de error con datos del servidor
          requestId: data.requestId || traceId, // Usa el requestId del servidor o el traceId generado
          showRequestId: Boolean(data.requestId || traceId), // Indica si se debe mostrar el identificador de la solicitud
          message: data.message || "Ha ocurrido un error inesperado.", // Usa el mensaje del servidor o uno genérico por defecto
        }; // Cierra el objeto de error retornado
      } // Cierra la comprobación de respuesta exitosa
    } catch { // Captura errores de red o fallos al leer la respuesta
      // Si falla la petición, devolvemos el modelo de error local
    } // Cierra el bloque try/catch

    return { // Retorna el modelo de error local como respaldo
      requestId: traceId, // Asigna el identificador de rastreo local
      showRequestId: Boolean(traceId), // Determina si hay un identificador válido para mostrar
      message: "Ha ocurrido un error inesperado.", // Define el mensaje de error genérico
    }; // Cierra el objeto de error local
  } // Cierra el método obtenerError
} // Cierra la definición de la clase HomeController

export const homeController = new HomeController(); // Crea y exporta una instancia lista para usar de HomeController