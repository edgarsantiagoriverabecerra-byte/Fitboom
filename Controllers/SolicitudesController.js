const API_BASE = new URL("../Models/Solicitud.php", import.meta.url).href; // Resuelve la URL absoluta del endpoint PHP Solicitud relativa a este módulo

export class SolicitudesController { // Define y exporta la clase controladora para solicitudes, notificaciones y planes
  constructor(apiUrl = API_BASE) { // Inicializa la instancia permitiendo sobrescribir la URL base del backend
    this.apiUrl = apiUrl; // Guarda la URL de la API en la instancia
  } // Cierra el constructor

  async crearSolicitud({ nombre, correo, telefono, programa, mensaje = "" }) { // Declara el método asíncrono para registrar una nueva solicitud de programa
    try { // Inicia el bloque para ejecutar la petición y controlar errores de red
      const response = await fetch(`${this.apiUrl}?action=crear`, { // Envía la solicitud POST al endpoint de creación de solicitudes
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Indica que el cuerpo enviado está en formato JSON
        credentials: "include", // Incluye las cookies de sesión en la solicitud
        body: JSON.stringify({ // Serializa los campos saneados de la solicitud a JSON
          nombre: (nombre ?? "").trim(), // Normaliza el nombre eliminando espacios extremos
          correo: (correo ?? "").trim(), // Normaliza el correo eliminando espacios extremos
          telefono: (telefono ?? "").trim(), // Normaliza el teléfono eliminando espacios extremos
          programa: (programa ?? "").trim(), // Normaliza el programa eliminando espacios extremos
          mensaje: (mensaje ?? "").trim(), // Normaliza el mensaje opcional eliminando espacios extremos
        }), // Cierra el objeto de datos y la llamada a JSON.stringify
      }); // Cierra la configuración y la llamada a fetch
      const data = await response.json(); // Convierte la respuesta JSON del servidor en objeto
      if (!response.ok || !data.ok) { // Verifica si ocurrió un error HTTP o lógico en el backend
        return { // Retorna el resultado de fallo
          ok: false, // Indica que no se pudo registrar la solicitud
          message: data.message || "No se pudo enviar tu solicitud.", // Usa el mensaje del servidor o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la comprobación de fallo
      return data; // Retorna la respuesta completa del servidor en caso de éxito
    } catch { // Captura errores de red o fallos de parseo JSON
      return { // Retorna el objeto de error de conexión
        ok: false, // Indica que el envío falló
        message: "Error de conexión al enviar tu solicitud.", // Informa del problema de conexión
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método crearSolicitud

  async listarSolicitudes({ estado = "", programa = "", categoria = "" } = {}) { // Declara el método asíncrono para listar solicitudes aplicando filtros opcionales
    try { // Inicia el bloque para construir los parámetros y consultar el listado
      const params = new URLSearchParams({ action: "listar" }); // Inicializa los parámetros de consulta con la acción listar
      if (estado && estado !== "Todas") params.set("estado", estado); // Agrega el filtro de estado si tiene un valor específico distinto de Todas
      if (programa && programa !== "Todos") params.set("programa", programa); // Agrega el filtro de programa si es distinto de Todos
      if (categoria && categoria !== "Todas") params.set("categoria", categoria); // Agrega el filtro de categoría si es distinto de Todas

      const response = await fetch(`${this.apiUrl}?${params.toString()}`, { // Realiza la petición GET con la cadena de consulta generada
        method: "GET", // Usa el método HTTP GET
        credentials: "include", // Incluye las cookies de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Analiza la respuesta JSON devuelta por el backend
      if (!response.ok || !data.ok) { // Comprueba si la respuesta indica un error HTTP o de negocio
        return { // Retorna el resultado de error con listado vacío
          ok: false, // Indica que la consulta falló
          status: response.status, // Incluye el código de estado HTTP recibido
          solicitudes: [], // Devuelve un arreglo vacío de solicitudes
          message: data.message || "No se pudieron cargar las solicitudes.", // Usa el mensaje del servidor o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la verificación de fallo
      return { // Retorna el listado de solicitudes y el rol asociado
        ok: true, // Indica que la consulta fue exitosa
        rol: data.rol, // Expone el rol del usuario autenticado que consultó
        solicitudes: Array.isArray(data.solicitudes) ? data.solicitudes : [], // Garantiza que solicitudes sea siempre un arreglo
      }; // Cierra el objeto de éxito
    } catch { // Captura fallos de red o excepciones inesperadas
      return { // Retorna la respuesta de error de conexión
        ok: false, // Señala que la consulta falló
        solicitudes: [], // Devuelve arreglo vacío como respaldo
        message: "Error de conexión al consultar solicitudes.", // Informa el problema de red
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método listarSolicitudes

  async obtenerNotificaciones() { // Declara el método asíncrono para obtener las notificaciones del usuario autenticado
    try { // Inicia el bloque para consultar las notificaciones
      const response = await fetch(`${this.apiUrl}?action=notificaciones`, { // Ejecuta la petición GET al endpoint de notificaciones
        method: "GET", // Especifica el método HTTP GET
        credentials: "include", // Envía cookies y credenciales de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Convierte la respuesta JSON a un objeto JavaScript
      if (!response.ok || !data.ok) { // Verifica si el servidor devolvió un error
        return { // Retorna el resultado de error con contadores en cero
          ok: false, // Indica que la consulta falló
          status: response.status, // Expone el código HTTP retornado
          noLeidas: 0, // Establece en cero el conteo de no leídas
          notificaciones: [], // Devuelve un arreglo vacío de notificaciones
          message: data.message || "Error al consultar notificaciones.", // Incluye el mensaje de error
        }; // Cierra el objeto de error
      } // Cierra la validación de error
      return { // Retorna las notificaciones obtenidas correctamente
        ok: true, // Indica que la operación fue exitosa
        rol: data.rol, // Incluye el rol del usuario devuelto por el servidor
        noLeidas: Number(data.noLeidas || 0), // Convierte a número el total de notificaciones no leídas
        notificaciones: Array.isArray(data.notificaciones) ? data.notificaciones : [], // Asegura que notificaciones sea un arreglo
      }; // Cierra el objeto de éxito
    } catch { // Captura errores de red o de lectura JSON
      return { // Retorna la respuesta de fallo de conexión
        ok: false, // Indica que falló la carga
        noLeidas: 0, // Devuelve cero no leídas por defecto
        notificaciones: [], // Devuelve lista vacía de notificaciones
        message: "Error de conexión al cargar notificaciones.", // Informa el error de conexión
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método obtenerNotificaciones

  async marcarNotificacionLeida({ idNotificacion = null, todas = false } = {}) { // Declara el método para marcar una notificación específica o todas como leídas
    try { // Inicia el bloque para enviar la actualización al servidor
      const response = await fetch(`${this.apiUrl}?action=marcarLeida`, { // Envía la petición POST al endpoint marcarLeida
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define el tipo de contenido JSON
        credentials: "include", // Incluye cookies de sesión
        body: JSON.stringify({ idNotificacion, todas }), // Serializa el ID de notificación y el indicador todas a JSON
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Analiza la respuesta JSON del servidor
      return { ok: response.ok && Boolean(data.ok), message: data.message || "" }; // Retorna el estado booleano y el mensaje recibido
    } catch { // Captura errores de conexión o excepciones
      return { ok: false, message: "Error al marcar notificación." }; // Retorna fallo con mensaje de error
    } // Cierra el bloque try/catch
  } // Cierra el método marcarNotificacionLeida

  async gestionarSolicitud({ // Declara el método asíncrono para actualizar el estado, asignación o notas de una solicitud
    idSolicitud, // Recibe el identificador de la solicitud a gestionar
    estado, // Recibe el nuevo estado de la solicitud
    asignadoA, // Recibe opcionalmente el nombre o rol al que se asigna
    idProfesionalAsignado, // Recibe opcionalmente el ID del profesional asignado
    notasGestion, // Recibe opcionalmente las observaciones de gestión
  }) { // Cierra la desestructuración de parámetros
    try { // Inicia el bloque para construir el cuerpo y enviar la actualización
      const payload = { idSolicitud, estado }; // Crea el objeto base con los campos obligatorios
      if (asignadoA !== undefined) payload.asignadoA = asignadoA; // Agrega asignadoA al payload solo si fue proporcionado
      if (idProfesionalAsignado !== undefined) payload.idProfesionalAsignado = idProfesionalAsignado; // Agrega idProfesionalAsignado si está definido
      if (notasGestion !== undefined) payload.notasGestion = notasGestion; // Agrega notasGestion si fue especificado

      const response = await fetch(`${this.apiUrl}?action=gestionar`, { // Envía la solicitud POST al endpoint gestionar
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Indica que el cuerpo es JSON
        credentials: "include", // Incluye las cookies de sesión
        body: JSON.stringify(payload), // Serializa el objeto payload a cadena JSON
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Convierte la respuesta JSON a objeto
      if (!response.ok || !data.ok) { // Comprueba si la gestión falló HTTP o lógicamente
        return { // Retorna el resultado de fallo
          ok: false, // Indica que la solicitud no se actualizó
          message: data.message || "No se pudo actualizar la solicitud.", // Usa el mensaje del backend o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la comprobación de fallo
      return data; // Retorna la respuesta completa del servidor al completarse con éxito
    } catch { // Captura fallos de red o excepciones inesperadas
      return { // Retorna la respuesta de error de conexión
        ok: false, // Indica que falló la gestión
        message: "Error de conexión al gestionar la solicitud.", // Informa del problema de red
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método gestionarSolicitud

  async recetarPlanNutricional(planData = {}) { // Declara el método asíncrono para enviar y guardar un plan nutricional
    try { // Inicia el bloque para enviar la petición al backend
      const response = await fetch(`${this.apiUrl}?action=recetarPlan`, { // Envía la solicitud POST al endpoint recetarPlan
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define el encabezado de contenido JSON
        credentials: "include", // Incluye credenciales de sesión
        body: JSON.stringify(planData), // Serializa los datos del plan nutricional a JSON
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Analiza la respuesta JSON devuelta por el servidor
      if (!response.ok || !data.ok) { // Comprueba si ocurrió un error HTTP o de validación
        return { // Retorna el resultado de error
          ok: false, // Indica que el plan no se guardó
          message: data.message || "No se pudo recetar el plan nutricional.", // Devuelve el mensaje del servidor o uno genérico
        }; // Cierra el objeto de error
      } // Cierra la validación de error
      return data; // Retorna la respuesta completa del servidor en caso de éxito
    } catch { // Captura errores de conexión o excepciones
      return { // Retorna el objeto de fallo de red
        ok: false, // Señala que la operación falló
        message: "Error de conexión al guardar el plan nutricional.", // Informa del error de conexión
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método recetarPlanNutricional

  async recetarPlanEntrenamiento(planData = {}) { // Declara el método asíncrono para registrar un plan de entrenamiento
    try { // Inicia el bloque para realizar la petición POST
      const response = await fetch(`${this.apiUrl}?action=recetarPlanEntrenamiento`, { // Envía la solicitud al endpoint recetarPlanEntrenamiento
        method: "POST", // Usa el método HTTP POST
        headers: { "Content-Type": "application/json" }, // Especifica el tipo de contenido JSON
        credentials: "include", // Incluye cookies de sesión
        body: JSON.stringify(planData), // Serializa los datos del plan de entrenamiento a JSON
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Convierte la respuesta JSON a objeto
      if (!response.ok || !data.ok) { // Comprueba si ocurrió un fallo HTTP o lógico
        return { // Retorna el resultado de error
          ok: false, // Indica que no se guardó el plan
          message: data.message || "No se pudo recetar el plan de entrenamiento.", // Usa el mensaje del servidor o uno por defecto
        }; // Cierra el objeto de error
      } // Cierra la comprobación de fallo
      return data; // Retorna la respuesta completa del servidor en caso de éxito
    } catch { // Captura errores de red o excepciones inesperadas
      return { // Retorna el resultado de fallo de conexión
        ok: false, // Señala que la operación falló
        message: "Error de conexión al guardar el plan de entrenamiento.", // Informa el problema de red
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método recetarPlanEntrenamiento

  async listarPlanesEntrenamiento() { // Declara el método asíncrono para obtener la lista de planes de entrenamiento
    try { // Inicia el bloque para consultar los planes
      const response = await fetch(`${this.apiUrl}?action=planesEntrenamiento`, { // Envía la petición GET al endpoint de planes de entrenamiento
        method: "GET", // Usa el método HTTP GET
        credentials: "include", // Incluye las cookies de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Analiza la respuesta JSON recibida
      return { // Retorna la estructura estandarizada con los planes obtenidos
        ok: response.ok && Boolean(data.ok), // Combina el éxito HTTP con el indicador lógico del backend
        planes: Array.isArray(data.planes) ? data.planes : [], // Garantiza que planes sea un arreglo
        message: data.message || "", // Incluye el mensaje del servidor o cadena vacía
      }; // Cierra el objeto retornado
    } catch { // Captura errores de red o parseo
      return { ok: false, planes: [], message: "Error al cargar planes de entrenamiento." }; // Retorna fallo con arreglo vacío
    } // Cierra el bloque try/catch
  } // Cierra el método listarPlanesEntrenamiento

  async listarPlanesNutricion() { // Declara el método asíncrono para obtener el listado de planes nutricionales
    try { // Inicia el bloque para ejecutar la consulta
      const response = await fetch(`${this.apiUrl}?action=planesNutricion`, { // Realiza la petición GET al endpoint planesNutricion
        method: "GET", // Especifica el método HTTP GET
        credentials: "include", // Incluye credenciales de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Convierte el cuerpo JSON de la respuesta en objeto
      return { // Retorna el resultado normalizado de planes de nutrición
        ok: response.ok && Boolean(data.ok), // Verifica el éxito HTTP y lógico
        planes: Array.isArray(data.planes) ? data.planes : [], // Asegura devolver siempre un arreglo en planes
        message: data.message || "", // Incluye el mensaje opcional del backend
      }; // Cierra el objeto retornado
    } catch { // Captura fallos de red o excepciones
      return { ok: false, planes: [], message: "Error al cargar planes nutricionales." }; // Retorna error con lista vacía
    } // Cierra el bloque try/catch
  } // Cierra el método listarPlanesNutricion

  async listarUsuariosParaRecetar() { // Declara el método asíncrono para obtener los usuarios disponibles para asignar planes
    try { // Inicia el bloque para consultar el endpoint de usuarios
      const response = await fetch(`${this.apiUrl}?action=usuariosParaRecetar`, { // Envía la petición GET al endpoint usuariosParaRecetar
        method: "GET", // Usa el método HTTP GET
        credentials: "include", // Envía cookies de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Parsea la respuesta JSON del servidor
      return { // Retorna el resultado con el listado de usuarios
        ok: response.ok && Boolean(data.ok), // Valida el éxito HTTP y lógico
        usuarios: Array.isArray(data.usuarios) ? data.usuarios : [], // Garantiza que usuarios sea siempre un arreglo
      }; // Cierra el objeto retornado
    } catch { // Captura cualquier error de conexión o de parseo
      return { ok: false, usuarios: [] }; // Retorna fallo con arreglo vacío de usuarios
    } // Cierra el bloque try/catch
  } // Cierra el método listarUsuariosParaRecetar

  async obtenerMiPlanNutricional() { // Declara el método asíncrono para consultar los planes y notificaciones del cliente actual
    try { // Inicia el bloque para realizar la petición GET
      const response = await fetch(`${this.apiUrl}?action=miPlanNutricional`, { // Consulta el endpoint miPlanNutricional del usuario autenticado
        method: "GET", // Usa el método HTTP GET
        credentials: "include", // Incluye cookies de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Analiza la respuesta JSON devuelta por el backend
      if (!response.ok || !data.ok) { // Verifica si la petición falló o el servidor respondió con error
        return { ok: false, plan: null, planEntrenamiento: null, notificaciones: [], noLeidas: 0 }; // Retorna una estructura vacía segura ante fallo
      } // Cierra la validación de error
      return data; // Retorna directamente los datos del plan y notificaciones recibidos
    } catch { // Captura errores de red o excepciones inesperadas
      return { ok: false, plan: null, planEntrenamiento: null, notificaciones: [], noLeidas: 0 }; // Retorna estructura vacía de respaldo
    } // Cierra el bloque try/catch
  } // Cierra el método obtenerMiPlanNutricional

  async listarEntrenadores() { // Declara el método asíncrono para obtener el listado de entrenadores disponibles
    try { // Inicia el bloque para consultar entrenadores
      const response = await fetch(`${this.apiUrl}?action=entrenadores`, { // Realiza la petición GET al endpoint entrenadores
        method: "GET", // Especifica el método HTTP GET
        credentials: "include", // Incluye las cookies de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Convierte la respuesta JSON a objeto
      if (!response.ok || !data.ok) { // Comprueba si la solicitud falló
        return { ok: false, entrenadores: [] }; // Retorna error con listado vacío
      } // Cierra la verificación de fallo
      return { ok: true, entrenadores: data.entrenadores || [] }; // Retorna los entrenadores recibidos o arreglo vacío
    } catch { // Captura fallos de red o parseo
      return { ok: false, entrenadores: [] }; // Retorna error con arreglo vacío
    } // Cierra el bloque try/catch
  } // Cierra el método listarEntrenadores

  async obtenerResumenAdmin() { // Declara el método asíncrono para obtener las métricas y resumen del panel administrativo
    try { // Inicia el bloque para consultar el resumen administrativo
      const response = await fetch(`${this.apiUrl}?action=resumenAdmin`, { // Envía la petición GET al endpoint resumenAdmin
        method: "GET", // Usa el método HTTP GET
        credentials: "include", // Incluye credenciales de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Parsea la respuesta JSON del servidor
      if (!response.ok || !data.ok) { // Verifica si hubo error HTTP o lógico
        return { ok: false, resumen: null, message: data.message || "" }; // Retorna error con resumen nulo y mensaje opcional
      } // Cierra la validación de fallo
      return data; // Retorna el resumen completo enviado por el servidor
    } catch { // Captura errores de conexión o excepciones
      return { ok: false, resumen: null }; // Retorna error con resumen en null
    } // Cierra el bloque try/catch
  } // Cierra el método obtenerResumenAdmin

  async listarUsuariosAdmin() { // Declara el método asíncrono para obtener el listado de usuarios en el panel de administración
    try { // Inicia el bloque para realizar la consulta
      const response = await fetch(`${this.apiUrl}?action=usuariosAdmin`, { // Envía la petición GET al endpoint usuariosAdmin
        method: "GET", // Especifica el método HTTP GET
        credentials: "include", // Incluye cookies de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Convierte la respuesta JSON a un objeto
      return { // Retorna el resultado estandarizado de usuarios
        ok: response.ok && Boolean(data.ok), // Verifica el éxito HTTP y lógico
        usuarios: Array.isArray(data.usuarios) ? data.usuarios : [], // Asegura devolver un arreglo en la propiedad usuarios
      }; // Cierra el objeto retornado
    } catch { // Captura errores de red o excepciones
      return { ok: false, usuarios: [] }; // Retorna error con arreglo vacío
    } // Cierra el bloque try/catch
  } // Cierra el método listarUsuariosAdmin

  async obtenerControlProfesionales() { // Declara el método asíncrono para consultar el control y estado de profesionales
    try { // Inicia el bloque para ejecutar la consulta
      const response = await fetch(`${this.apiUrl}?action=profesionalesControl`, { // Realiza la petición GET al endpoint profesionalesControl
        method: "GET", // Usa el método HTTP GET
        credentials: "include", // Incluye las cookies de sesión
      }); // Cierra las opciones y la llamada a fetch
      const data = await response.json(); // Convierte la respuesta JSON en un objeto JavaScript
      return { // Retorna el resultado normalizado con los profesionales
        ok: response.ok && Boolean(data.ok), // Evalúa si la respuesta HTTP y el indicador lógico son exitosos
        profesionales: Array.isArray(data.profesionales) ? data.profesionales : [], // Garantiza que profesionales sea un arreglo
      }; // Cierra el objeto retornado
    } catch { // Captura errores de red o de lectura JSON
      return { ok: false, profesionales: [] }; // Retorna fallo con arreglo vacío
    } // Cierra el bloque try/catch
  } // Cierra el método obtenerControlProfesionales
} // Cierra la definición de la clase SolicitudesController

export const solicitudesController = new SolicitudesController(); // Crea y exporta una instancia predeterminada de SolicitudesController
