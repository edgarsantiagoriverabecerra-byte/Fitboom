const API_BASE = new URL("./ProgramasPagosController.php", import.meta.url).href; // Resuelve la URL absoluta del endpoint PHP ProgramasPagosController

export class ProgramasPagosController { // Define y exporta la clase controladora para gestionar programas, membresías y pagos
  constructor(apiUrl = API_BASE) { // Inicializa la instancia permitiendo configurar la URL base de la API
    this.apiUrl = apiUrl; // Asigna la URL del endpoint a la propiedad de la instancia
  } // Cierra el constructor

  // Obtiene idUsuario desde sesión
  obtenerIdUsuarioSesion() { // Declara el método auxiliar para recuperar el ID de usuario desde sessionStorage
    const idGuardado = sessionStorage.getItem("UsuarioId"); // Lee el identificador del usuario guardado en la sesión del navegador
    return idGuardado ? Number(idGuardado) : null; // Convierte el ID a número si existe o devuelve null
  } // Cierra el método obtenerIdUsuarioSesion

  // INDEX: Verifica sesión para vista principal
  index() { // Declara el método que valida la sesión antes de acceder a la vista de programas y pagos
    const idUsuario = this.obtenerIdUsuarioSesion(); // Obtiene el ID del usuario actualmente autenticado

    if (!idUsuario) { // Comprueba si no existe un usuario en sesión
      return { // Retorna la respuesta indicando falta de autorización
        autorizado: false, // Señala que el acceso no está autorizado
        redirectUrl: "/Views/Home/Index.html", // Indica la ruta de redirección al inicio público
      }; // Cierra el objeto retornado
    } // Cierra la validación de ausencia de sesión

    return { // Retorna la respuesta de acceso permitido
      autorizado: true, // Señala que el usuario tiene permiso para ver la vista
      idUsuario, // Incluye el identificador del usuario en sesión
      redirectUrl: "/Views/ProgramasPagos/Index.html", // Especifica la ruta de la vista de programas y pagos
    }; // Cierra el objeto retornado
  } // Cierra el método index

  // GUARDAR MEMBRESÍA (POST)
  async guardarMembresia({ // Declara el método asíncrono para crear o actualizar una membresía desestructurando sus campos
    id = 0, // Define el ID de la membresía con valor 0 por defecto para nuevas creaciones
    nombre = "", // Define el nombre de la membresía con cadena vacía por defecto
    duracion = "", // Define la duración de la membresía con cadena vacía por defecto
    precio = 0, // Define el precio de la membresía con 0 por defecto
    beneficios = "", // Define los beneficios de la membresía con cadena vacía por defecto
  } = {}) { // Asigna un objeto vacío por defecto si no se pasan argumentos
    const idUsuario = this.obtenerIdUsuarioSesion(); // Recupera el ID del usuario en sesión
    if (!idUsuario) { // Verifica si el usuario no ha iniciado sesión
      return { // Retorna error por falta de sesión activa
        ok: false, // Indica que la operación no se realizó
        redirectUrl: "/Views/Home/Index.html", // Sugiere redirigir a la pantalla principal
        message: "Sesión no iniciada.", // Incluye el mensaje explicativo
      }; // Cierra el objeto retornado
    } // Cierra la verificación de sesión

    const payload = { // Construye y normaliza el objeto de datos que se enviará al backend
      id: Number(id) || 0, // Convierte el ID a número o asigna 0 si no es numérico
      nombre: String(nombre).trim(), // Convierte el nombre a texto y elimina espacios extremos
      duracion: String(duracion).trim(), // Convierte la duración a texto y elimina espacios extremos
      precio: Number(precio) || 0, // Convierte el precio a número o asigna 0 por defecto
      beneficios: String(beneficios).trim(), // Convierte los beneficios a texto y elimina espacios extremos
    }; // Cierra la definición del objeto payload

    try { // Inicia el bloque para enviar la petición al servidor y manejar errores
      const response = await fetch(`${this.apiUrl}?action=guardarMembresia`, { // Envía la solicitud HTTP al endpoint de guardado de membresías
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define el encabezado de contenido en formato JSON
        credentials: "include", // Envía cookies de sesión junto con la petición
        body: JSON.stringify(payload), // Serializa el objeto payload a una cadena JSON
      }); // Cierra las opciones y la llamada a fetch

      const data = await response.json(); // Convierte la respuesta JSON del servidor en objeto

      if (!response.ok || !data.ok) { // Comprueba si la petición falló a nivel HTTP o lógico en el backend
        return { // Retorna el resultado de fallo
          ok: false, // Indica que no se guardó la membresía
          redirectUrl: "/Views/ProgramasPagos/Index.html", // Mantiene la ruta de la vista de programas y pagos
          message: data.message || "No se pudo guardar la membresía.", // Usa el mensaje del servidor o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la verificación de respuesta fallida

      return { // Retorna el resultado exitoso del guardado
        ok: true, // Indica que la operación fue exitosa
        redirectUrl: "/Views/ProgramasPagos/Index.html", // Especifica la ruta de retorno tras guardar
        data: data.data ?? payload, // Devuelve los datos retornados por el servidor o el payload enviado
        message: data.message || "Membresía guardada correctamente.", // Incluye el mensaje de confirmación
      }; // Cierra el objeto de éxito
    } catch { // Captura errores de red o excepciones inesperadas
      return { // Retorna el objeto de error de conexión
        ok: false, // Indica que la operación falló
        redirectUrl: "/Views/ProgramasPagos/Index.html", // Indica la ruta de la vista actual
        message: "Error de conexión al guardar la membresía.", // Informa del problema de conexión
      }; // Cierra el objeto retornado
    } // Cierra el bloque try/catch
  } // Cierra el método guardarMembresia

  // ELIMINAR MEMBRESÍA
  async eliminarMembresia(id) { // Declara el método asíncrono para eliminar una membresía por su ID
    const idUsuario = this.obtenerIdUsuarioSesion(); // Obtiene el ID del usuario autenticado
    if (!idUsuario) { // Comprueba si no hay sesión iniciada
      return { // Retorna error por ausencia de sesión
        ok: false, // Indica que la eliminación no se ejecutó
        redirectUrl: "/Views/Home/Index.html", // Indica la ruta de redirección al inicio
        message: "Sesión no iniciada.", // Incluye el mensaje de sesión no iniciada
      }; // Cierra el objeto retornado
    } // Cierra la validación de sesión

    try { // Inicia el bloque para realizar la solicitud de eliminación
      const response = await fetch( // Ejecuta la petición HTTP para eliminar la membresía
        `${this.apiUrl}?action=eliminarMembresia&id=${encodeURIComponent(id)}`, // Construye la URL con la acción y el ID codificado
        { // Abre el objeto de opciones de fetch
          method: "POST", // Usa el método HTTP POST
          headers: { "Content-Type": "application/json" }, // Indica que el cuerpo es JSON
          credentials: "include", // Incluye las credenciales de sesión
          body: JSON.stringify({ id: Number(id) }), // Envía el ID convertido a número en el cuerpo JSON
        } // Cierra el objeto de opciones
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Analiza la respuesta JSON devuelta por el servidor

      if (!response.ok || !data.ok) { // Verifica si el servidor reportó error HTTP o fallo de negocio
        return { // Retorna el objeto de error
          ok: false, // Señala que no se eliminó la membresía
          redirectUrl: "/Views/ProgramasPagos/Index.html", // Indica la ruta de retorno
          message: data.message || "No se pudo eliminar la membresía.", // Usa el mensaje del servidor o uno genérico
        }; // Cierra el objeto de error
      } // Cierra la comprobación de fallo

      return { // Retorna el resultado exitoso de la eliminación
        ok: true, // Indica que la membresía fue eliminada
        redirectUrl: "/Views/ProgramasPagos/Index.html", // Especifica la vista a recargar o redirigir
        message: data.message || "Membresía eliminada correctamente.", // Incluye el mensaje de éxito
      }; // Cierra el objeto de éxito
    } catch { // Captura fallos de red o de lectura de respuesta
      return { // Retorna el error de conexión
        ok: false, // Señala que la operación falló
        redirectUrl: "/Views/ProgramasPagos/Index.html", // Mantiene la ruta de la vista
        message: "Error de conexión al eliminar la membresía.", // Informa del fallo de red
      }; // Cierra el objeto retornado
    } // Cierra el bloque try/catch
  } // Cierra el método eliminarMembresia

  // ==========================================
  // ANULAR PAGO
  // ==========================================
  async anularPago(id) { // Declara el método asíncrono para anular un pago dado su ID
    const idUsuario = this.obtenerIdUsuarioSesion(); // Obtiene el ID del usuario desde sessionStorage
    if (!idUsuario) { // Comprueba si el usuario no está autenticado
      return { // Retorna error por falta de sesión
        ok: false, // Indica que no se anuló el pago
        redirectUrl: "/Views/Home/Index.html", // Redirige a la vista de inicio
        message: "Sesión no iniciada.", // Incluye el mensaje de error de sesión
      }; // Cierra el objeto retornado
    } // Cierra la verificación de sesión

    try { // Inicia el bloque para enviar la solicitud de anulación de pago
      const response = await fetch( // Realiza la petición HTTP para anular el pago
        `${this.apiUrl}?action=anularPago&id=${encodeURIComponent(id)}`, // Arma la URL con la acción anularPago y el ID codificado
        { // Abre el objeto de configuración de fetch
          method: "POST", // Usa el método HTTP POST
          headers: { "Content-Type": "application/json" }, // Define el tipo de contenido JSON
          credentials: "include", // Envía las cookies de sesión
          body: JSON.stringify({ id: Number(id) }), // Envía el ID del pago en formato JSON
        } // Cierra las opciones de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta JSON del servidor en un objeto

      if (!response.ok || !data.ok) { // Comprueba si ocurrió un error HTTP o de lógica en el backend
        return { // Retorna el resultado fallido
          ok: false, // Indica que el pago no pudo anularse
          redirectUrl: "/Views/ProgramasPagos/Index.html", // Indica la ruta de la vista de programas y pagos
          message: data.message || "No se pudo anular el pago.", // Muestra el mensaje del backend o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la validación de error

      return { // Retorna el resultado exitoso de la anulación
        ok: true, // Indica que el pago se anuló correctamente
        redirectUrl: "/Views/ProgramasPagos/Index.html", // Define la ruta de retorno
        message: data.message || "Pago anulado correctamente.", // Incluye el mensaje de confirmación
      }; // Cierra el objeto de éxito
    } catch { // Captura errores de red o excepciones durante la solicitud
      return { // Retorna el error de conexión
        ok: false, // Indica fallo en la operación
        redirectUrl: "/Views/ProgramasPagos/Index.html", // Mantiene la vista de programas y pagos
        message: "Error de conexión al anular el pago.", // Informa del problema de conexión
      }; // Cierra el objeto retornado
    } // Cierra el bloque try/catch
  } // Cierra el método anularPago
} // Cierra la definición de la clase ProgramasPagosController

export const programasPagosController = new ProgramasPagosController(); // Crea y exporta una instancia lista para usar de ProgramasPagosController