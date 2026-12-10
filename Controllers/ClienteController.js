const API_BASE = new URL("./ClienteController.php", import.meta.url).href; // Construye la URL absoluta hacia el controlador PHP del cliente
const FOTO_POR_DEFECTO = new URL("../Models/Usuario.php?action=fotoDefault", import.meta.url).href; // Define la ruta de la foto de perfil por defecto
const PLAN_POR_DEFECTO = "PRO"; // Establece el nombre del plan por defecto en caso de que el usuario no tenga uno asignado

export class ClienteController { // Exporta la clase encargada de gestionar las vistas y operaciones del cliente
  constructor(apiUrl = API_BASE) { // Constructor que acepta una URL de API opcional
    this.apiUrl = apiUrl; // Asigna la URL base de la API a la instancia
  } // Cierra el constructor

  // Obtiene idUsuario desde argumento o desde sesión
  obtenerIdUsuarioSesion(idUsuario = null) { // Resuelve el ID numérico del usuario ya sea por parámetro o desde sessionStorage
    if (idUsuario !== null && idUsuario !== undefined && idUsuario !== "") { // Comprueba si se proporcionó un ID válido como argumento
      return Number(idUsuario); // Convierte y retorna el ID recibido como número
    } // Cierra la verificación del parámetro

    const idGuardado = sessionStorage.getItem("UsuarioId"); // Lee el identificador del usuario almacenado en sessionStorage
    return idGuardado ? Number(idGuardado) : null; // Retorna el ID como número si existe o null si no hay sesión guardada
  } // Cierra el método obtenerIdUsuarioSesion

  // CARGAR DATOS DEL USUARIO EN SESIÓN
  async cargarDatosUsuarioSesion(idUsuario = null) { // Obtiene del backend los datos actualizados del usuario autenticado
    const idFinal = this.obtenerIdUsuarioSesion(idUsuario); // Resuelve el ID final del usuario a consultar
    if (!idFinal) { // Verifica si no existe un usuario identificado
      return { ok: false, message: "Usuario no autenticado." }; // Retorna error de autenticación
    } // Cierra la validación de usuario autenticado

    try { // Inicia el bloque try para manejar errores de red
      const response = await fetch( // Realiza una petición HTTP GET al servidor
        `${this.apiUrl}?action=datosSesion&idUsuario=${encodeURIComponent(idFinal)}`, // URL con la acción datosSesion y el idUsuario codificado
        { // Abre el objeto de configuración de fetch
          method: "GET", // Define el método HTTP GET
          credentials: "include", // Envía cookies de sesión junto con la petición
        } // Cierra el objeto de configuración de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta del servidor a JSON
      if (!response.ok || !data.ok || !data.usuario) { // Comprueba si hubo error HTTP o si el servidor no devolvió datos de usuario
        return { // Retorna un objeto indicando el fallo
          ok: false, // Indica resultado negativo
          message: data.message || "No se pudieron cargar los datos del cliente.", // Usa el mensaje del backend o uno predeterminado
        }; // Cierra el objeto de error
      } // Cierra la validación de respuesta

      const usuario = { // Construye el objeto normalizado del cliente en sesión
        id: idFinal, // Asigna el ID del usuario autenticado
        nombre: data.usuario.nombre ?? sessionStorage.getItem("UsuarioNombre") ?? "Cliente", // Obtiene el nombre desde el servidor, sessionStorage o usa "Cliente"
        rol: data.usuario.rol ?? sessionStorage.getItem("UsuarioRol") ?? "Cliente", // Obtiene el rol desde el servidor, sessionStorage o usa "Cliente"
        fotoRuta: data.usuario.fotoRuta || FOTO_POR_DEFECTO, // Usa la ruta de foto del usuario o la foto por defecto
        plan: // Determina el plan del cliente priorizando sesión, backend y valor por defecto
          sessionStorage.getItem("UsuarioPlan") || // Intenta obtener el plan guardado en sessionStorage
          data.usuario.plan || // Si no existe en sesión, usa el plan que viene del backend
          PLAN_POR_DEFECTO, // Como último recurso usa el plan por defecto
      }; // Cierra el objeto usuario

      sessionStorage.setItem("UsuarioId", String(usuario.id)); // Persiste el ID del usuario en sessionStorage
      sessionStorage.setItem("UsuarioNombre", usuario.nombre); // Persiste el nombre del usuario en sessionStorage
      sessionStorage.setItem("UsuarioRol", usuario.rol); // Persiste el rol del usuario en sessionStorage
      sessionStorage.setItem("UsuarioFoto", usuario.fotoRuta); // Persiste la ruta de la foto en sessionStorage
      sessionStorage.setItem("UsuarioPlan", usuario.plan); // Persiste el plan activo en sessionStorage

      return { ok: true, usuario }; // Retorna éxito junto con los datos normalizados del usuario
    } catch (error) { // Captura errores de conexión o parseo
      return { // Retorna respuesta de fallo de red
        ok: false, // Marca la operación como fallida
        message: "Error de conexión al cargar los datos del cliente.", // Mensaje descriptivo del error de conexión
      }; // Cierra el objeto de retorno de error
    } // Cierra el bloque try/catch
  } // Cierra el método cargarDatosUsuarioSesion

  // INDEX: Vista principal / Nutrición cliente
  async index() { // Valida la sesión y carga los datos para la vista principal del cliente
    const idUsuario = this.obtenerIdUsuarioSesion(); // Obtiene el ID del usuario en sesión
    if (!idUsuario) { // Si no hay usuario autenticado
      return { // Retorna estado no autorizado con redirección al inicio
        autorizado: false, // Indica que el acceso no está autorizado
        redirectUrl: "/Views/Home/Index.html", // Ruta de redirección al inicio público
      }; // Cierra el objeto de retorno
    } // Cierra la validación de sesión

    const sesion = await this.cargarDatosUsuarioSesion(idUsuario); // Carga los datos actualizados del cliente desde el servidor

    return { // Retorna la información de autorización y rutas de la vista principal
      autorizado: true, // Indica que el usuario tiene acceso permitido
      viewPath: "~/Views/Cliente/Index.cshtml", // Ruta de referencia lógica de la vista
      redirectUrl: "/Views/Cliente/Index.html", // Ruta HTML de la vista principal del cliente
      usuario: sesion.usuario || null, // Incluye el objeto de usuario cargado o null si falló
    }; // Cierra el objeto de retorno
  } // Cierra el método index

  // RUTINAS: Vista de rutinas de entrenamiento
  async rutinas() { // Valida la sesión y carga los datos para la vista de rutinas del cliente
    const idUsuario = this.obtenerIdUsuarioSesion(); // Obtiene el ID del usuario en sesión
    if (!idUsuario) { // Comprueba si el usuario no está autenticado
      return { // Retorna acceso denegado con redirección al inicio
        autorizado: false, // Marca acceso no autorizado
        redirectUrl: "/Views/Home/Index.html", // URL de redirección a la página principal
      }; // Cierra el objeto de retorno
    } // Cierra la validación de sesión

    const sesion = await this.cargarDatosUsuarioSesion(idUsuario); // Obtiene los datos del usuario autenticado

    return { // Retorna la respuesta autorizada para la vista de rutinas
      autorizado: true, // Indica acceso autorizado
      viewPath: "~/Views/Cliente/Rutinas.cshtml", // Ruta lógica de referencia de la vista de rutinas
      redirectUrl: "/Views/Cliente/Rutinas.html", // URL HTML de la vista de rutinas del cliente
      usuario: sesion.usuario || null, // Datos del usuario o null si no se obtuvieron
    }; // Cierra el objeto de retorno
  } // Cierra el método rutinas

  // DETAILS, CREATE, EDIT Y DELETE
  async details(id) { // Consulta el detalle de un registro específico por su ID
    try { // Inicia bloque de manejo de errores
      const response = await fetch( // Ejecuta la petición GET de detalle
        `${this.apiUrl}?action=details&id=${encodeURIComponent(id)}`, // URL con la acción details y el ID codificado
        { // Opciones de la solicitud fetch
          method: "GET", // Método HTTP GET
          credentials: "include", // Incluye las cookies de sesión
        } // Cierra las opciones de fetch
      ); // Cierra la llamada a fetch
      const data = await response.json(); // Parsea la respuesta JSON
      return { // Retorna el resultado formateado
        ok: response.ok && Boolean(data.ok), // Verdadero solo si el estado HTTP y la bandera ok son válidos
        data: data.data ?? null, // Datos del registro o null si no existen
        message: data.message || "", // Mensaje devuelto por el servidor o cadena vacía
      }; // Cierra el objeto de retorno
    } catch { // Captura cualquier error de red o parseo
      return { ok: false, data: null, message: "Error al consultar el detalle." }; // Retorna objeto de error genérico
    } // Cierra el bloque try/catch
  } // Cierra el método details

  async create(payload = {}) { // Envía una petición POST para crear un nuevo registro
    try { // Inicia el bloque try para capturar errores de red
      const response = await fetch(`${this.apiUrl}?action=create`, { // Ejecuta fetch hacia la acción create
        method: "POST", // Usa método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define el tipo de contenido como JSON
        credentials: "include", // Incluye credenciales de sesión
        body: JSON.stringify(payload), // Serializa los datos recibidos a JSON
      }); // Cierra la llamada a fetch
      const data = await response.json(); // Convierte la respuesta del servidor a objeto JSON

      if (!response.ok || !data.ok) { // Evalúa si la creación falló
        return { // Retorna objeto indicando error
          ok: false, // Estado fallido
          message: data.message || "No se pudo crear el registro.", // Mensaje del servidor o texto por defecto
        }; // Cierra objeto de error
      } // Cierra la validación de error

      return { // Retorna respuesta exitosa de creación
        ok: true, // Estado exitoso
        redirectUrl: "/Views/Cliente/Index.html", // Ruta sugerida tras crear el registro
        data: data.data ?? null, // Datos creados devueltos por el servidor
        message: data.message || "Registro creado correctamente.", // Mensaje de confirmación
      }; // Cierra el objeto de retorno
    } catch { // Captura fallos de conexión
      return { // Retorna respuesta de fallo de red
        ok: false, // Estado fallido
        message: "Error de conexión al crear el registro.", // Mensaje de error de red
      }; // Cierra objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método create

  async edit(id, payload = {}) { // Envía una petición POST para actualizar un registro existente por ID
    try { // Inicia bloque de control de excepciones
      const response = await fetch( // Ejecuta petición fetch hacia la acción edit
        `${this.apiUrl}?action=edit&id=${encodeURIComponent(id)}`, // URL con la acción edit y el ID codificado
        { // Opciones de la petición
          method: "POST", // Método HTTP POST
          headers: { "Content-Type": "application/json" }, // Encabezado indicando cuerpo JSON
          credentials: "include", // Envía cookies de sesión
          body: JSON.stringify(payload), // Serializa los datos a actualizar en formato JSON
        } // Cierra las opciones de fetch
      ); // Cierra la llamada a fetch
      const data = await response.json(); // Parsea la respuesta JSON del servidor

      if (!response.ok || !data.ok) { // Verifica si la actualización falló
        return { // Retorna objeto de error
          ok: false, // Estado fallido
          message: data.message || "No se pudo actualizar el registro.", // Mensaje del servidor o predeterminado
        }; // Cierra objeto de error
      } // Cierra la validación de error

      return { // Retorna resultado exitoso de edición
        ok: true, // Estado exitoso
        redirectUrl: "/Views/Cliente/Index.html", // Ruta de retorno sugerida
        data: data.data ?? null, // Datos actualizados o null
        message: data.message || "Registro actualizado correctamente.", // Mensaje de confirmación
      }; // Cierra el objeto de retorno
    } catch { // Captura errores de red o JSON
      return { // Retorna objeto de error de conexión
        ok: false, // Estado fallido
        message: "Error de conexión al actualizar el registro.", // Mensaje de error de red
      }; // Cierra objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método edit

  async delete(id) { // Envía una petición POST para eliminar un registro por su ID
    try { // Inicia el bloque de manejo de errores
      const response = await fetch( // Ejecuta la petición fetch hacia la acción delete
        `${this.apiUrl}?action=delete&id=${encodeURIComponent(id)}`, // URL con la acción delete y el ID codificado
        { // Opciones de la solicitud HTTP
          method: "POST", // Usa método HTTP POST
          headers: { "Content-Type": "application/json" }, // Define el tipo de contenido JSON
          credentials: "include", // Incluye las cookies de sesión
        } // Cierra las opciones de fetch
      ); // Cierra la llamada a fetch
      const data = await response.json(); // Convierte la respuesta a JSON

      if (!response.ok || !data.ok) { // Comprueba si ocurrió un error al eliminar
        return { // Retorna fallo de eliminación
          ok: false, // Estado fallido
          message: data.message || "No se pudo eliminar el registro.", // Mensaje del backend o texto predeterminado
        }; // Cierra objeto de error
      } // Cierra la validación de error

      return { // Retorna confirmación de eliminación exitosa
        ok: true, // Estado exitoso
        redirectUrl: "/Views/Cliente/Index.html", // Ruta sugerida tras eliminar
        message: data.message || "Registro eliminado correctamente.", // Mensaje de éxito
      }; // Cierra el objeto de retorno
    } catch { // Captura excepciones de red
      return { // Retorna respuesta de error de conexión
        ok: false, // Estado fallido
        message: "Error de conexión al eliminar el registro.", // Mensaje descriptivo del fallo
      }; // Cierra objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método delete
} // Cierra la clase ClienteController

export const clienteController = new ClienteController(); // Exporta una instancia compartida del controlador de cliente