const API_BASE = new URL("../Models/Usuario.php", import.meta.url).href; // Construye la URL absoluta del endpoint PHP Usuario relativa a este archivo

export class UsurioController { // Define y exporta la clase controladora encargada de las operaciones de usuario
  constructor(apiUrl = API_BASE) { // Inicializa la clase recibiendo la URL base de la API con valor por defecto
    this.apiUrl = apiUrl; // Almacena la URL del backend en la instancia actual
  } // Cierra el constructor de la clase

  // Valida que returnUrl sea una ruta local segura (evita open redirect)
  esUrlLocal(returnUrl = "") { // Declara el método que comprueba si una URL de retorno es interna y segura
    if (typeof returnUrl !== "string") return false; // Rechaza el valor si no es una cadena de texto
    const trimmed = returnUrl.trim(); // Elimina espacios en blanco al inicio y al final de la URL
    return trimmed.startsWith("/") && !trimmed.startsWith("//"); // Verifica que comience con una sola barra y no con doble barra externa
  } // Cierra el método esUrlLocal

  // INDEX: Vista principal del usuario
  index() { // Declara el método que retorna la ruta principal del módulo de usuario
    return { // Devuelve el objeto de resultado con la redirección
      ok: true, // Indica que la operación fue exitosa
      redirectUrl: "/Views/Usuario/Index.html", // Define la ruta de la vista principal del usuario
    }; // Cierra el objeto retornado
  } // Cierra el método index

  // LOGIN (POST)
  async login(model = {}, returnUrl = null) { // Declara el método asíncrono para autenticar un usuario con credenciales y URL opcional
    const email = (model.email ?? model.Email ?? "").trim(); // Extrae el correo aceptando minúscula o mayúscula inicial y quita espacios
    const password = model.password ?? model.Password ?? ""; // Extrae la contraseña aceptando ambas variantes de nombre de propiedad
    const rememberMe = Boolean(model.rememberMe ?? model.RememberMe ?? false); // Convierte la opción de recordar sesión a booleano

    const errors = []; // Inicializa el arreglo donde se acumularán los errores de validación
    if (!email) { // Comprueba si el correo electrónico está vacío
      errors.push("El correo electrónico es obligatorio."); // Agrega el mensaje de error por correo faltante
    } // Cierra la validación del correo
    if (!password) { // Comprueba si la contraseña está vacía
      errors.push("La contraseña es obligatoria."); // Agrega el mensaje de error por contraseña faltante
    } // Cierra la validación de la contraseña

    if (errors.length > 0) { // Verifica si se detectaron errores de validación previos al envío
      return { // Retorna la respuesta de error sin llamar al servidor
        ok: false, // Indica que el inicio de sesión falló
        errors, // Incluye el listado de errores encontrados
        message: "Intento de inicio de sesión no válido.", // Define el mensaje general de fallo
      }; // Cierra el objeto de error
    } // Cierra el bloque de validación de errores

    try { // Inicia el bloque para ejecutar la solicitud de autenticación al servidor
      const response = await fetch(`${this.apiUrl}?action=login`, { // Envía la petición POST al endpoint de inicio de sesión
        method: "POST", // Especifica el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Indica que el cuerpo enviado está en formato JSON
        credentials: "include", // Incluye las cookies para mantener la sesión PHP
        body: JSON.stringify({ // Serializa a JSON el objeto de credenciales y opciones
          email, // Envía el correo electrónico del usuario
          password, // Envía la contraseña ingresada
          rememberMe, // Envía si se debe recordar la sesión
          returnUrl, // Envía la URL de retorno solicitada si existe
        }), // Cierra el objeto y la llamada a JSON.stringify
      }); // Cierra la configuración y la llamada a fetch

      const data = await response.json(); // Convierte la respuesta JSON del servidor en un objeto JavaScript

      if (!response.ok || !data.ok) { // Comprueba si falló la respuesta HTTP o el backend rechazó el login
        return { // Retorna el resultado de autenticación fallida
          ok: false, // Indica que no se pudo iniciar sesión
          errors: [data.message || "Intento de inicio de sesión no válido."], // Envuelve el mensaje en un arreglo de errores
          message: data.message || "Intento de inicio de sesión no válido.", // Expone el mensaje de error devuelto o uno genérico
        }; // Cierra el objeto de error retornado
      } // Cierra la comprobación de fallo del backend

      if (data.usuario?.id !== undefined) { // Verifica si el servidor devolvió un ID de usuario válido
        sessionStorage.setItem("UsuarioId", String(data.usuario.id)); // Guarda el ID del usuario en sessionStorage como texto
      } // Cierra la validación del ID de usuario
      if (email) { // Comprueba si existe un correo electrónico válido
        sessionStorage.setItem("UsuarioEmail", email); // Guarda el correo del usuario en sessionStorage
      } // Cierra la validación del correo
      if (rememberMe) { // Verifica si el usuario marcó la opción de recordar correo
        localStorage.setItem("UsuarioRecordadoEmail", email); // Almacena el correo de forma persistente en localStorage
      } else { // En caso de que no desee recordar el correo
        localStorage.removeItem("UsuarioRecordadoEmail"); // Elimina cualquier correo recordado previamente de localStorage
      } // Cierra el condicional de recordar usuario

      const redirectUrl = this.esUrlLocal(returnUrl) // Evalúa si la URL de retorno recibida es local y segura
        ? returnUrl.trim() // Si es segura, usa esa URL sin espacios sobrantes
        : data.redirectUrl || "/Views/Usuario/Index.html"; // Si no, usa la URL del backend o la vista principal por defecto

      return { // Retorna el resultado exitoso del inicio de sesión
        ok: true, // Indica que la autenticación fue correcta
        redirectUrl, // Incluye la URL a la cual redirigir al usuario
        usuario: data.usuario ?? null, // Incluye los datos del usuario autenticado o null
        message: data.message || "Inicio de sesión exitoso.", // Incluye el mensaje de confirmación
      }; // Cierra el objeto de respuesta exitosa
    } catch { // Captura errores de red o fallos inesperados durante el login
      return { // Retorna la respuesta de error de conexión
        ok: false, // Indica que el intento falló
        errors: ["Intento de inicio de sesión no válido."], // Proporciona el arreglo con el mensaje de error estándar
        message: "Error de conexión al intentar iniciar sesión.", // Informa que ocurrió un problema de red
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método login

  // NUTRICIÓN (GET)
  nutricion() { // Declara el método que entrega las rutas asociadas a la vista de nutrición
    return { // Retorna el objeto con la información de la vista de nutrición
      ok: true, // Indica que la resolución fue exitosa
      viewPath: "~/Views/Cliente/NutricionU.cshtml", // Mantiene la referencia a la ruta de vista cshtml original
      redirectUrl: "/Views/Cliente/NutricionU.html", // Especifica la ruta HTML a la cual navegar
    }; // Cierra el objeto retornado
  } // Cierra el método nutricion
} // Cierra la definición de la clase UsurioController

export const usurioController = new UsurioController(); // Instancia y exporta el controlador de usuario por defecto