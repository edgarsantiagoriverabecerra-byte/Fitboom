import { solicitudesController } from "./SolicitudesController.js"; // Importa el controlador compartido de solicitudes y notificaciones

const API_BASE = new URL("./AdminController.php", import.meta.url).href; // Resuelve la URL absoluta hacia el endpoint PHP del administrador
const USUARIO_API = new URL("../Models/Usuario.php", import.meta.url).href; // Resuelve la URL absoluta del endpoint PHP de usuarios para operaciones CRUD del administrador

export class AdminController { // Exporta la clase controladora para las operaciones del panel administrativo
  constructor(apiUrl = API_BASE) { // Constructor que permite inyectar una URL base alternativa
    this.apiUrl = apiUrl; // Guarda la URL base de la API en la instancia
  } // Cierra el constructor

  // INDEX: Resumen general del panel Admin
  async index() { // Obtiene el resumen general de usuarios, membresías y personal para el panel Admin
    try { // Inicia el bloque try para capturar errores de red o respuesta
      const response = await fetch(`${this.apiUrl}?action=index`, { // Envía solicitud GET a la acción index
        method: "GET", // Especifica método HTTP GET
        credentials: "include", // Incluye las cookies de sesión en la solicitud
      }); // Cierra la llamada a fetch

      const data = await response.json(); // Parsea la respuesta del servidor a formato JSON
      if (!response.ok || !data.ok) { // Comprueba si el servidor devolvió un error HTTP o lógico
        throw new Error(data.message || "Error al cargar el panel de administración."); // Lanza una excepción con el mensaje de error
      } // Cierra la validación de error

      const usuarios = Array.isArray(data.usuarios) ? data.usuarios : []; // Asegura que la lista de usuarios sea un arreglo válido
      const membresias = Array.isArray(data.membresias) ? data.membresias : []; // Asegura que la lista de membresías sea un arreglo válido

      const adminUser = // Identifica al usuario administrador principal
        data.adminUser || // Usa el objeto adminUser enviado por el backend si existe
        usuarios.find((u) => { // Si no viene, busca en el arreglo de usuarios uno con rol administrador
          const rol = (u.rol || "").toLowerCase(); // Normaliza el rol del usuario a minúsculas
          return rol === "admin" || rol === "administrador" || rol.includes("admin"); // Comprueba si el rol corresponde a un administrador
        }) || // Cierra la búsqueda en el arreglo
        usuarios[0] || // Como respaldo toma el primer usuario de la lista
        null; // Si no hay usuarios, asigna null

      const staffList = // Construye el listado de profesionales/personal
        data.staffList || // Usa el staffList enviado por el backend si viene definido
        usuarios.filter((u) => { // Si no, filtra del arreglo de usuarios los roles de staff
          const rol = (u.rol || "").toLowerCase(); // Normaliza el rol a minúsculas
          return ( // Evalúa si pertenece a alguna categoría de personal
            rol.includes("entrenador") || // Verifica rol entrenador
            rol.includes("trainer") || // Verifica rol trainer
            rol.includes("nutricionista") || // Verifica rol nutricionista
            rol.includes("staff") // Verifica rol staff
          ); // Cierra la condición de filtrado
        }); // Cierra el filter de staffList

      return { // Retorna el resumen estructurado para renderizar el dashboard
        ok: true, // Indica que la carga fue exitosa
        nombreAdmin: adminUser?.nombre || "Admin Central", // Nombre del administrador o valor por defecto
        totalUsuarios: data.totalUsuarios ?? usuarios.length, // Total de usuarios reportado o longitud del arreglo
        membresiasList: membresias, // Lista de membresías disponibles
        staffList, // Lista de profesionales y entrenadores
        todosLosUsuarios: usuarios, // Lista completa de usuarios registrados
      }; // Cierra el objeto de retorno
    } catch (error) { // Captura cualquier excepción producida durante la consulta
      return { // Retorna respuesta de error controlada
        ok: false, // Marca la operación como fallida
        message: error.message || "No se pudo obtener la información del panel Admin.", // Mensaje de error descriptivo
      }; // Cierra el objeto de error
    } // Cierra el bloque try/catch
  } // Cierra el método index

  // ==========================================
  // USUARIOS, MEMBRESÍAS Y PROFESIONALES

  async usuarios() { // Obtiene el listado completo de usuarios desde el backend
    try { // Inicia el bloque de manejo de errores
      const response = await fetch(`${this.apiUrl}?action=usuarios`, { // Realiza petición GET a la acción usuarios
        method: "GET", // Usa método HTTP GET
        credentials: "include", // Incluye las cookies de sesión
      }); // Cierra la llamada a fetch
      const data = await response.json(); // Convierte la respuesta a JSON

      if (!response.ok || !data.ok) { // Comprueba si hubo error en la respuesta
        throw new Error(data.message || "Error al obtener usuarios."); // Lanza error con el mensaje recibido
      } // Cierra la validación

      return { ok: true, usuarios: data.data ?? data.usuarios ?? [] }; // Retorna éxito junto con el arreglo de usuarios
    } catch (error) { // Captura errores de red o del servidor
      return { ok: false, usuarios: [], message: error.message }; // Retorna arreglo vacío y el mensaje de error
    } // Cierra el bloque try/catch
  } // Cierra el método usuarios

  async membresias() { // Obtiene el listado de membresías desde el backend
    try { // Inicia el bloque try/catch
      const response = await fetch(`${this.apiUrl}?action=membresias`, { // Ejecuta petición GET a la acción membresias
        method: "GET", // Método HTTP GET
        credentials: "include", // Incluye cookies de sesión
      }); // Cierra fetch
      const data = await response.json(); // Parsea la respuesta JSON

      if (!response.ok || !data.ok) { // Valida si la respuesta falló
        throw new Error(data.message || "Error al obtener membresías."); // Lanza una excepción con el motivo
      } // Cierra la validación

      return { ok: true, membresias: data.data ?? data.membresias ?? [] }; // Retorna éxito con las membresías encontradas
    } catch (error) { // Captura excepciones ocurridas
      return { ok: false, membresias: [], message: error.message }; // Retorna lista vacía y el mensaje del error
    } // Cierra el bloque try/catch
  } // Cierra el método membresias

  async profesionales() { // Obtiene y filtra el listado de profesionales registrados
    try { // Inicia el bloque de manejo de errores
      const response = await fetch(`${this.apiUrl}?action=profesionales`, { // Realiza petición GET a la acción profesionales
        method: "GET", // Método HTTP GET
        credentials: "include", // Envía cookies de sesión
      }); // Cierra fetch
      const data = await response.json(); // Parsea el cuerpo JSON de la respuesta

      if (!response.ok || !data.ok) { // Comprueba si la solicitud falló
        throw new Error(data.message || "Error al obtener profesionales."); // Lanza error descriptivo
      } // Cierra validación

      const lista = data.data ?? data.profesionales ?? []; // Extrae la lista cruda de profesionales o usa arreglo vacío
      const filtrados = lista.filter((u) => { // Filtra los registros para conservar únicamente roles profesionales
        const rol = (u.rol || "").toLowerCase(); // Normaliza el rol a minúsculas
        return ( // Evalúa coincidencias de rol profesional
          rol.includes("entrenador") || // Incluye entrenadores
          rol.includes("trainer") || // Incluye trainers
          rol.includes("nutricionista") || // Incluye nutricionistas
          rol.includes("profesional") // Incluye rol profesional genérico
        ); // Cierra condición de retorno
      }); // Cierra el filtrado

      return { ok: true, profesionales: filtrados }; // Retorna la lista filtrada de profesionales
    } catch (error) { // Captura errores de red o servidor
      return { ok: false, profesionales: [], message: error.message }; // Retorna fallo con arreglo vacío
    } // Cierra el bloque try/catch
  } // Cierra el método profesionales

  // VISTAS: ALIMENTOS, RUTINAS Y CONFIGURACIÓN
  alimentos() { // Devuelve la ruta de redirección hacia la vista de gestión de alimentos
    return { redirectUrl: "/Views/Admin/Alimentos.html" }; // Objeto con la URL de la vista Alimentos
  } // Cierra el método alimentos

  rutinas() { // Devuelve la ruta de redirección hacia la vista de gestión de rutinas
    return { redirectUrl: "/Views/Admin/Rutinas.html" }; // Objeto con la URL de la vista Rutinas
  } // Cierra el método rutinas

  configuracion() { // Devuelve la ruta de redirección hacia la vista de configuración del sistema
    return { redirectUrl: "/Views/Admin/Configuracion.html" }; // Objeto con la URL de la vista Configuración
  } // Cierra el método configuracion

  // PERFIL ADMIN: GET Y POST
  async obtenerPerfil() { // Consulta el perfil del administrador actual usando su correo en sesión
    const emailSesion = sessionStorage.getItem("UsuarioEmail") || "SantiagoR@gmail.com"; // Obtiene el correo guardado en sesión o usa el correo por defecto

    try { // Inicia bloque de manejo de errores
      const response = await fetch( // Ejecuta petición GET para consultar el perfil
        `${this.apiUrl}?action=perfil&correo=${encodeURIComponent(emailSesion)}`, // URL con la acción perfil y el correo codificado
        { // Opciones de la solicitud fetch
          method: "GET", // Método HTTP GET
          credentials: "include", // Incluye las cookies de sesión
        } // Cierra opciones de fetch
      ); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta a JSON

      if (!response.ok || !data.ok || !data.usuario) { // Verifica si no se encontró o falló la consulta del perfil
        return { // Retorna error con ruta de retorno al panel principal
          ok: false, // Marca operación fallida
          redirectUrl: "/Views/Admin/Index.html", // URL de redirección de respaldo
          message: data.message || "No se encontró el perfil del administrador.", // Mensaje descriptivo
        }; // Cierra objeto de error
      } // Cierra validación de respuesta

      return { ok: true, usuario: data.usuario }; // Retorna el perfil encontrado del administrador
    } catch (error) { // Captura fallos de red o parseo
      return { // Retorna objeto de error de conexión
        ok: false, // Marca fallo
        redirectUrl: "/Views/Admin/Index.html", // URL de retorno al índice Admin
        message: "Error al cargar el perfil del administrador.", // Mensaje amigable de error
      }; // Cierra objeto de error
    } // Cierra bloque try/catch
  } // Cierra el método obtenerPerfil

  async actualizarPerfil(model = {}, fotoUrl = "") { // Envía la actualización de datos, rol y foto del perfil administrador
    const payload = { // Normaliza los campos del modelo aceptando nombres en camelCase o PascalCase
      idUsuario: model.idUsuario ?? model.IdUsuario, // Identificador del usuario a actualizar
      nombre: (model.nombre ?? model.Nombre ?? "").trim(), // Nombre recortado sin espacios extremos
      apellido: (model.apellido ?? model.Apellido ?? "").trim(), // Apellido recortado sin espacios extremos
      correo: (model.correo ?? model.Correo ?? "").trim(), // Correo electrónico recortado
      rol: (model.rol ?? model.Rol ?? "").trim(), // Rol asignado al usuario
      fotoUrl: (fotoUrl ?? model.fotoUrl ?? model.FotoUrl ?? "").trim(), // Ruta de foto priorizando el parámetro explícito
    }; // Cierra el objeto payload

    try { // Inicia bloque try para realizar la petición POST
      const response = await fetch(`${this.apiUrl}?action=perfil`, { // Envía petición POST a la acción perfil
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define el cuerpo como JSON
        credentials: "include", // Incluye cookies de sesión
        body: JSON.stringify(payload), // Serializa el objeto payload a cadena JSON
      }); // Cierra llamada a fetch

      const data = await response.json(); // Parsea la respuesta del servidor a JSON

      if (!response.ok || !data.ok) { // Comprueba si la actualización falló
        return { // Retorna fallo con el mensaje correspondiente
          ok: false, // Estado fallido
          message: data.message || "No se pudo actualizar el perfil.", // Mensaje del backend o predeterminado
        }; // Cierra objeto de error
      } // Cierra validación de error

      const actualizado = data.usuario || payload; // Toma el usuario devuelto por el servidor o el payload enviado

      if (actualizado.nombre) { // Si existe nombre actualizado
        sessionStorage.setItem("UsuarioNombre", actualizado.nombre); // Actualiza el nombre en sessionStorage
      } // Cierra actualización de nombre
      if (actualizado.correo) { // Si existe correo actualizado
        sessionStorage.setItem("UsuarioEmail", actualizado.correo); // Actualiza el correo en sessionStorage
      } // Cierra actualización de correo
      if (payload.fotoUrl) { // Si se proporcionó una nueva URL de foto
        sessionStorage.setItem("UsuarioFoto", payload.fotoUrl); // Actualiza la ruta de foto en sessionStorage
      } // Cierra actualización de foto

      const ahora = new Date(); // Obtiene la fecha y hora actual del sistema
      const hora = ahora.toTimeString().slice(0, 5); // Extrae la hora en formato HH:mm
      const ultimaNotificacion = `Cambio realizado: Perfil de ${actualizado.nombre || "Usuario"} actualizado a las ${hora}`; // Construye el texto de notificación local

      sessionStorage.setItem("UltimaNotificacion", ultimaNotificacion); // Guarda el mensaje de última notificación en sesión
      sessionStorage.setItem("TieneNotificacion", "true"); // Activa la bandera indicando que hay una notificación pendiente

      return { // Retorna respuesta exitosa con el perfil actualizado y notificación
        ok: true, // Estado exitoso
        usuario: actualizado, // Datos actualizados del usuario
        ultimaNotificacion, // Texto de la notificación generada
        message: "Perfil, rol y foto actualizados correctamente.", // Mensaje de confirmación
      }; // Cierra el objeto de retorno
    } catch (error) { // Captura errores de conexión o parseo
      return { // Retorna respuesta de error de red
        ok: false, // Estado fallido
        message: "Error de conexión al guardar el perfil.", // Mensaje de fallo de conexión
      }; // Cierra objeto de error
    } // Cierra bloque try/catch
  } // Cierra el método actualizarPerfil

  // GESTIÓN DE SOLICITUDES Y NOTIFICACIONES
  async obtenerSolicitudes(filtros = {}) { // Delega la consulta de solicitudes al controlador de solicitudes
    return solicitudesController.listarSolicitudes(filtros); // Retorna la lista de solicitudes filtradas
  } // Cierra el método obtenerSolicitudes

  async obtenerNotificaciones() { // Delega la obtención de notificaciones del administrador
    return solicitudesController.obtenerNotificaciones(); // Retorna las notificaciones vigentes
  } // Cierra el método obtenerNotificaciones

  async marcarNotificacionLeida(opciones = {}) { // Delega el marcado de notificaciones como leídas
    return solicitudesController.marcarNotificacionLeida(opciones); // Envía la solicitud de lectura
  } // Cierra el método marcarNotificacionLeida

  async gestionarSolicitud(datos = {}) { // Delega la aprobación, rechazo o asignación de una solicitud
    return solicitudesController.gestionarSolicitud(datos); // Ejecuta la gestión de solicitud
  } // Cierra el método gestionarSolicitud

  async listarEntrenadores() { // Delega el listado de entrenadores disponibles para asignación
    return solicitudesController.listarEntrenadores(); // Retorna la lista de entrenadores
  } // Cierra el método listarEntrenadores

  async obtenerResumen() { // Delega la obtención de métricas de resumen administrativo
    return solicitudesController.obtenerResumenAdmin(); // Retorna los indicadores de resumen
  } // Cierra el método obtenerResumen

  async listarUsuariosAdmin() { // Delega la consulta detallada de usuarios para administración
    return solicitudesController.listarUsuariosAdmin(); // Retorna el listado administrativo de usuarios
  } // Cierra el método listarUsuariosAdmin

  async crearUsuarioAdmin(payload = {}) { // Crea un nuevo usuario desde el panel de Administración en Models/Usuario.php
    try { // Inicia bloque de petición POST
      const response = await fetch(`${USUARIO_API}?action=crearUsuarioAdmin`, { // Envía POST a crearUsuarioAdmin
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Encabezado JSON
        credentials: "include", // Incluye sesión del administrador
        body: JSON.stringify(payload), // Serializa los datos del usuario
      }); // Cierra fetch
      const data = await response.json(); // Decodifica JSON de respuesta
      return { // Retorna resultado normalizado
        ok: Boolean(response.ok && data.ok), // Éxito o fallo
        idUsuario: data.idUsuario ?? null, // ID del usuario creado
        message: data.message || (response.ok ? "Usuario creado correctamente." : "No se pudo crear el usuario."), // Mensaje al administrador
      }; // Cierra retorno
    } catch { // Captura fallos de red
      return { ok: false, message: "Error de conexión al crear el usuario." }; // Error de red
    } // Cierra try/catch
  } // Cierra crearUsuarioAdmin

  async editarUsuarioAdmin(idUsuario, payload = {}) { // Actualiza un usuario existente desde el panel de Administración
    try { // Inicia bloque de petición POST
      const response = await fetch(`${USUARIO_API}?action=editarUsuarioAdmin&id=${encodeURIComponent(idUsuario)}`, { // Envía POST a editarUsuarioAdmin
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Encabezado JSON
        credentials: "include", // Incluye sesión del administrador
        body: JSON.stringify({ ...payload, idUsuario }), // Serializa campos actualizados e ID
      }); // Cierra fetch
      const data = await response.json(); // Decodifica JSON
      return { // Retorna resultado normalizado
        ok: Boolean(response.ok && data.ok), // Éxito o fallo
        message: data.message || (response.ok ? "Usuario actualizado correctamente." : "No se pudo actualizar el usuario."), // Mensaje
      }; // Cierra retorno
    } catch { // Captura fallos de red
      return { ok: false, message: "Error de conexión al actualizar el usuario." }; // Error de red
    } // Cierra try/catch
  } // Cierra editarUsuarioAdmin

  async eliminarUsuarioAdmin(idUsuario) { // Elimina un usuario y sus registros dependientes desde Administración
    try { // Inicia bloque de petición POST
      const response = await fetch(`${USUARIO_API}?action=eliminarUsuarioAdmin&id=${encodeURIComponent(idUsuario)}`, { // Envía POST a eliminarUsuarioAdmin
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Encabezado JSON
        credentials: "include", // Incluye sesión del administrador
        body: JSON.stringify({ idUsuario }), // Envía ID a eliminar
      }); // Cierra fetch
      const data = await response.json(); // Decodifica JSON
      return { // Retorna resultado normalizado
        ok: Boolean(response.ok && data.ok), // Éxito o fallo
        message: data.message || (response.ok ? "Usuario eliminado correctamente." : "No se pudo eliminar el usuario."), // Mensaje
      }; // Cierra retorno
    } catch { // Captura fallos de red
      return { ok: false, message: "Error de conexión al eliminar el usuario." }; // Error de red
    } // Cierra try/catch
  } // Cierra eliminarUsuarioAdmin

  async obtenerControlProfesionales() { // Delega la consulta de control y rendimiento de profesionales
    return solicitudesController.obtenerControlProfesionales(); // Retorna la información de control profesional
  } // Cierra el método obtenerControlProfesionales
} // Cierra la clase AdminController

export const adminController = new AdminController(); // Exporta una instancia compartida del controlador de administrador