const API_BASE = new URL("../Models/Membresia.php", import.meta.url).href; // Construye la URL absoluta del endpoint PHP Models/Membresia.php relativa a este módulo
const PLAN_POR_DEFECTO = "PRO"; // Define el nombre del plan predeterminado cuando no se encuentra uno asignado

export class MembreciasController { // Define y exporta la clase controladora para las operaciones de membresías
  constructor(apiUrl = API_BASE) { // Inicializa el controlador permitiendo indicar una URL base personalizada
    this.apiUrl = apiUrl; // Guarda la URL de la API en la propiedad de la instancia
  } // Cierra el constructor de la clase

  // Obtiene idUsuario desde argumento o desde sesión
  obtenerIdUsuarioSesion(idUsuario = null) { // Declara el método auxiliar para resolver el ID del usuario actual
    if (idUsuario !== null && idUsuario !== undefined && idUsuario !== "") { // Verifica si se recibió un ID explícito válido como parámetro
      return Number(idUsuario); // Convierte y retorna el ID recibido en formato numérico
    } // Cierra la validación del argumento recibido

    const idGuardado = sessionStorage.getItem("UsuarioId"); // Consulta el ID del usuario almacenado en sessionStorage
    return idGuardado ? Number(idGuardado) : null; // Retorna el ID como número si existe o null si no hay sesión
  } // Cierra el método obtenerIdUsuarioSesion

  // ==========================================
  // LISTAR MEMBRESÍAS / PLANES DISPONIBLES
 
  async listar() { // Declara el método asíncrono para obtener el catálogo de membresías disponibles
    try { // Inicia el bloque para manejar la petición y posibles fallos de red
      const response = await fetch(`${this.apiUrl}?action=listar`, { // Realiza la petición GET al endpoint que lista las membresías
        method: "GET", // Indica el método HTTP GET
        credentials: "include", // Envía cookies y sesión al servidor
      }); // Cierra las opciones y la llamada a fetch

      const data = await response.json(); // Analiza el cuerpo JSON de la respuesta del servidor
      if (!response.ok || !data.ok) { // Comprueba si ocurrió un error HTTP o el backend respondió con fallo
        return { // Retorna el resultado de error al listar
          ok: false, // Indica que la consulta no fue exitosa
          membresias: [], // Devuelve un arreglo vacío de membresías
          message: data.message || "No se pudieron cargar las membresías.", // Usa el mensaje del servidor o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la comprobación de fallo

      return { // Retorna el resultado exitoso con las membresías encontradas
        ok: true, // Indica que el listado se obtuvo correctamente
        membresias: data.data ?? data.membresias ?? [], // Toma el arreglo desde data.data, data.membresias o usa vacío
      }; // Cierra el objeto de éxito
    } catch { // Captura errores de red o excepciones durante la consulta
      return { // Retorna la respuesta de error de conexión
        ok: false, // Indica fallo en la operación
        membresias: [], // Entrega un listado vacío como respaldo
        message: "Error de conexión al consultar las membresías.", // Informa el error de conexión
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método listar

  // INDEX: Vista principal de membresías
  async index() { // Declara el método asíncrono que prepara los datos para la vista principal de membresías
    const idUsuario = this.obtenerIdUsuarioSesion(); // Obtiene el ID del usuario actualmente autenticado
    if (!idUsuario) { // Comprueba si no existe una sesión de usuario activa
      return { // Retorna el resultado de acceso no autorizado
        autorizado: false, // Indica que no tiene permiso para acceder
        redirectUrl: "/Views/Home/Index.html", // Especifica la ruta de redirección al inicio
      }; // Cierra el objeto de rechazo
    } // Cierra la verificación de sesión

    const listado = await this.listar(); // Consulta el listado de membresías disponibles

    return { // Retorna los datos necesarios para renderizar la vista de membresías
      autorizado: true, // Indica que el acceso está permitido
      redirectUrl: "/Views/Membresias/Index.html", // Define la ruta de la vista de membresías
      planActual: sessionStorage.getItem("UsuarioPlan") || PLAN_POR_DEFECTO, // Recupera el plan guardado en sesión o el plan por defecto
      membresias: listado.membresias, // Incluye el arreglo de membresías consultado
    }; // Cierra el objeto retornado
  } // Cierra el método index

  // PLAN ACTUAL DEL USUARIO
  async planActual(idUsuario = null) { // Declara el método asíncrono para consultar el plan vigente de un usuario
    const idFinal = this.obtenerIdUsuarioSesion(idUsuario); // Resuelve el ID del usuario desde parámetro o sesión
    if (!idFinal) { // Verifica si no se obtuvo un identificador de usuario válido
      return { // Retorna respuesta de usuario no autenticado
        ok: false, // Indica que la consulta no se realizó
        plan: sessionStorage.getItem("UsuarioPlan") || PLAN_POR_DEFECTO, // Devuelve el plan en caché o el predeterminado
        message: "Usuario no autenticado.", // Informa que falta autenticación
      }; // Cierra el objeto de error
    } // Cierra la validación de usuario

    try { // Inicia el bloque para consultar el plan actual al backend
      const response = await fetch( // Ejecuta la solicitud HTTP para obtener el plan actual
        `${this.apiUrl}?action=planActual&idUsuario=${encodeURIComponent(idFinal)}`, // Construye la URL con la acción y el ID codificado
        { // Abre la configuración de fetch
          method: "GET", // Especifica el método HTTP GET
          credentials: "include", // Incluye credenciales y cookies de sesión
        } // Cierra la configuración de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta JSON del servidor en un objeto
      if (!response.ok || !data.ok) { // Comprueba si la petición falló HTTP o lógicamente
        return { // Retorna el resultado de error manteniendo el plan local
          ok: false, // Indica que no se pudo consultar el plan
          plan: sessionStorage.getItem("UsuarioPlan") || PLAN_POR_DEFECTO, // Usa el plan guardado localmente o el valor por defecto
          message: data.message || "No se pudo obtener el plan actual.", // Proporciona el mensaje del servidor o uno genérico
        }; // Cierra el objeto de error
      } // Cierra la comprobación de error

      const planNombre = data.plan || PLAN_POR_DEFECTO; // Determina el nombre del plan recibido o el predeterminado
      sessionStorage.setItem("UsuarioPlan", planNombre); // Sincroniza el plan vigente del usuario en sessionStorage

      return { // Retorna la información del plan actual obtenido
        ok: true, // Indica que la consulta fue exitosa
        plan: planNombre, // Expone el nombre del plan activo
        membresia: data.membresia ?? null, // Incluye el objeto de membresía completo o null
      }; // Cierra el objeto retornado
    } catch { // Captura errores de red o excepciones al leer JSON
      return { // Retorna la respuesta de fallo de conexión
        ok: false, // Señala que la consulta falló
        plan: sessionStorage.getItem("UsuarioPlan") || PLAN_POR_DEFECTO, // Mantiene el plan local como respaldo
        message: "Error de conexión al consultar el plan actual.", // Informa el problema de red
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método planActual

  // SUSCRIBIRSE / ACTIVAR MEMBRESÍA
  async suscribirse(idMembresia, idUsuario = null) { // Declara el método asíncrono para activar o suscribir a un usuario a una membresía
    const idFinal = this.obtenerIdUsuarioSesion(idUsuario); // Obtiene el ID del usuario desde el argumento o sessionStorage
    if (!idFinal) { // Verifica si no existe un usuario autenticado
      return { // Retorna respuesta solicitando inicio de sesión
        ok: false, // Indica que no se activó la membresía
        redirectUrl: "/Views/Home/Index.html", // Sugiere redirigir al inicio para autenticarse
        message: "Debes iniciar sesión para activar una membresía.", // Mensaje informativo para el usuario
      }; // Cierra el objeto retornado
    } // Cierra la validación de sesión

    try { // Inicia el bloque para enviar la solicitud de suscripción
      const response = await fetch(`${this.apiUrl}?action=suscribirse`, { // Envía la petición POST al endpoint de suscripción
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define el encabezado de cuerpo JSON
        credentials: "include", // Incluye cookies de sesión
        body: JSON.stringify({ // Serializa los datos de suscripción a formato JSON
          idUsuario: idFinal, // Envía el ID del usuario a suscribir
          idMembresia, // Envía el ID de la membresía seleccionada
        }), // Cierra el objeto y JSON.stringify
      }); // Cierra las opciones y la llamada a fetch

      const data = await response.json(); // Analiza la respuesta JSON recibida del servidor
      if (!response.ok || !data.ok) { // Comprueba si la suscripción falló
        return { // Retorna el resultado de fallo
          ok: false, // Indica que la activación no se completó
          message: data.message || "No se pudo activar la membresía.", // Muestra el mensaje del servidor o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la comprobación de fallo

      if (data.plan) { // Verifica si el servidor devolvió el nombre del nuevo plan
        sessionStorage.setItem("UsuarioPlan", data.plan); // Actualiza el plan del usuario en sessionStorage
      } // Cierra la actualización de sessionStorage

      return { // Retorna el resultado exitoso de la suscripción
        ok: true, // Indica que la membresía quedó activa
        plan: data.plan || null, // Devuelve el nombre del plan activado o null
        data: data.data ?? null, // Incluye los datos adicionales devueltos por el servidor
        message: data.message || "Membresía activada correctamente.", // Incluye el mensaje de confirmación
      }; // Cierra el objeto de éxito
    } catch { // Captura errores de red o excepciones inesperadas
      return { // Retorna la respuesta de error de conexión
        ok: false, // Indica fallo en la operación
        message: "Error de conexión al activar la membresía.", // Informa el fallo de conexión
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método suscribirse

  // DETAILS, CREATE, EDIT Y DELETE
  async details(id) { // Declara el método asíncrono para consultar el detalle de una membresía específica
    try { // Inicia el bloque para realizar la petición y controlar errores
      const response = await fetch( // Ejecuta la solicitud HTTP para obtener el detalle por ID
        `${this.apiUrl}?action=details&id=${encodeURIComponent(id)}`, // Construye la URL con la acción details y el ID codificado
        { // Abre las opciones de fetch
          method: "GET", // Especifica el método HTTP GET
          credentials: "include", // Incluye las cookies de sesión en la solicitud
        } // Cierra las opciones de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte el cuerpo JSON de la respuesta a objeto
      return { // Retorna el resultado estandarizado del detalle
        ok: response.ok && Boolean(data.ok), // Evalúa si tanto la respuesta HTTP como el indicador del backend son exitosos
        data: data.data ?? null, // Incluye el registro de membresía o null
        message: data.message || "", // Incluye el mensaje del servidor o cadena vacía
      }; // Cierra el objeto retornado
    } catch { // Captura errores de red o de parseo JSON
      return { // Retorna la respuesta de error al consultar detalle
        ok: false, // Indica fallo en la consulta
        data: null, // Devuelve null al no obtener datos
        message: "Error al consultar el detalle de la membresía.", // Proporciona el mensaje de error
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método details

  async create(payload = {}) { // Declara el método asíncrono para crear una nueva membresía con los datos enviados
    try { // Inicia el bloque para enviar la petición de creación
      const response = await fetch(`${this.apiUrl}?action=create`, { // Envía la solicitud POST al endpoint de creación
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define el tipo de contenido JSON
        credentials: "include", // Envía cookies de sesión
        body: JSON.stringify(payload), // Serializa el payload recibido a JSON
      }); // Cierra las opciones y la llamada a fetch

      const data = await response.json(); // Analiza la respuesta JSON del backend
      if (!response.ok || !data.ok) { // Verifica si ocurrió un error HTTP o lógico
        return { // Retorna el resultado de fallo
          ok: false, // Indica que la membresía no se creó
          duplicate: Boolean(data.duplicate || response.status === 409), // Señala si el fallo fue por nombre de plan duplicado
          message: data.message || "No se pudo crear la membresía.", // Usa el mensaje del servidor o uno predeterminado
        }; // Cierra el objeto de error
      } // Cierra la comprobación de fallo

      return { // Retorna el resultado exitoso de creación
        ok: true, // Indica que se creó correctamente
        data: data.data ?? null, // Devuelve la membresía creada o null
        message: data.message || "Membresía creada correctamente.", // Incluye el mensaje de confirmación
      }; // Cierra el objeto de éxito
    } catch { // Captura fallos de red o excepciones inesperadas
      return { // Retorna la respuesta de error de conexión
        ok: false, // Indica que falló la operación
        message: "Error de conexión al crear la membresía.", // Informa el problema de red
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método create

  async edit(id, payload = {}) { // Declara el método asíncrono para editar una membresía existente por su ID
    try { // Inicia el bloque para ejecutar la solicitud de actualización
      const response = await fetch( // Envía la petición HTTP de edición
        `${this.apiUrl}?action=edit&id=${encodeURIComponent(id)}`, // Construye la URL con la acción edit y el ID codificado
        { // Abre las opciones de fetch
          method: "POST", // Especifica el método HTTP POST
          headers: { "Content-Type": "application/json" }, // Indica que el cuerpo enviado es JSON
          credentials: "include", // Incluye las credenciales de sesión
          body: JSON.stringify(payload), // Serializa los datos modificados a JSON
        } // Cierra las opciones de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta JSON del servidor en objeto
      if (!response.ok || !data.ok) { // Comprueba si la actualización falló
        return { // Retorna el resultado de error
          ok: false, // Señala que no se pudo actualizar
          duplicate: Boolean(data.duplicate || response.status === 409), // Señala si el fallo fue por nombre duplicado
          message: data.message || "No se pudo actualizar la membresía.", // Devuelve el mensaje del servidor o uno genérico
        }; // Cierra el objeto de error
      } // Cierra la validación de error

      return { // Retorna el resultado exitoso de actualización
        ok: true, // Indica que la membresía fue actualizada
        data: data.data ?? null, // Incluye los datos actualizados o null
        message: data.message || "Membresía actualizada correctamente.", // Incluye el mensaje de confirmación
      }; // Cierra el objeto de éxito
    } catch { // Captura errores de conexión o excepciones
      return { // Retorna el objeto de error de red
        ok: false, // Indica que la operación falló
        message: "Error de conexión al actualizar la membresía.", // Informa el error de conexión
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método edit

  async cambiarEstado(id, estado) { // Declara el método asíncrono para alternar el estado Activo / No Activo de una membresía
    try { // Inicia el bloque para ejecutar la petición de cambio de estado
      const response = await fetch( // Envía la solicitud POST al endpoint cambiarEstado
        `${this.apiUrl}?action=cambiarEstado&id=${encodeURIComponent(id)}`, // Construye la URL con la acción y el ID
        { // Abre las opciones de fetch
          method: "POST", // Usa método HTTP POST
          headers: { "Content-Type": "application/json" }, // Define el encabezado JSON
          credentials: "include", // Incluye las cookies de sesión del administrador
          body: JSON.stringify({ idMembresia: id, estado }), // Envía el ID y el nuevo estado
        } // Cierra las opciones de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Decodifica la respuesta JSON del servidor
      if (!response.ok || !data.ok) { // Verifica si hubo fallo HTTP o lógico
        return { // Retorna objeto de error
          ok: false, // Indica fallo
          message: data.message || "No se pudo cambiar el estado de la membresía.", // Mensaje del servidor o respaldo
        }; // Cierra objeto de error
      } // Cierra verificación de fallo

      return { // Retorna el resultado exitoso con la membresía actualizada
        ok: true, // Indica éxito
        data: data.data ?? null, // Registro actualizado de la membresía
        message: data.message || "Estado actualizado correctamente.", // Mensaje de confirmación
      }; // Cierra objeto de éxito
    } catch { // Captura fallos de red
      return { // Retorna error de conexión
        ok: false, // Indica fallo
        message: "Error de conexión al cambiar el estado de la membresía.", // Mensaje de error de red
      }; // Cierra objeto de error
    } // Cierra try/catch
  } // Cierra el método cambiarEstado

  async delete(id) { // Declara el método asíncrono para eliminar una membresía dado su ID
    try { // Inicia el bloque para ejecutar la petición de eliminación
      const response = await fetch( // Envía la solicitud HTTP al endpoint de eliminación
        `${this.apiUrl}?action=delete&id=${encodeURIComponent(id)}`, // Construye la URL con la acción delete y el ID codificado
        { // Abre el objeto de configuración de fetch
          method: "POST", // Usa el método HTTP POST
          headers: { "Content-Type": "application/json" }, // Define el encabezado de contenido JSON
          credentials: "include", // Incluye las cookies de sesión
        } // Cierra la configuración de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta JSON del servidor en objeto
      if (!response.ok || !data.ok) { // Verifica si ocurrió un error HTTP o el backend indicó fallo
        return { // Retorna el resultado de error
          ok: false, // Indica que no se pudo eliminar la membresía
          message: data.message || "No se pudo eliminar la membresía.", // Usa el mensaje del servidor o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la verificación de fallo

      return { // Retorna el resultado exitoso de eliminación
        ok: true, // Indica que la membresía se eliminó correctamente
        message: data.message || "Membresía eliminada correctamente.", // Incluye el mensaje de confirmación
      }; // Cierra el objeto de éxito
    } catch { // Captura fallos de red o excepciones inesperadas
      return { // Retorna la respuesta de error de conexión
        ok: false, // Indica que la operación falló
        message: "Error de conexión al eliminar la membresía.", // Informa del problema de red
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método delete
} // Cierra la definición de la clase MembreciasController

export const membreciasController = new MembreciasController(); // Crea y exporta la instancia compartida de MembreciasController