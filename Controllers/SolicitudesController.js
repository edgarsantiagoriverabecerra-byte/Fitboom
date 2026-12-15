const API_BASE = new URL("../Models/Solicitud.php", import.meta.url).href; 

export class SolicitudesController { 
  constructor(apiUrl = API_BASE) { 
    this.apiUrl = apiUrl; 
  } 

  async crearSolicitud({ nombre, correo, telefono, programa, mensaje = "" }) { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=crear`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify({ 
          nombre: (nombre ?? "").trim(), 
          correo: (correo ?? "").trim(), 
          telefono: (telefono ?? "").trim(), 
          programa: (programa ?? "").trim(), 
          mensaje: (mensaje ?? "").trim(), 
        }), 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo enviar tu solicitud.", 
        }; 
      } 
      return data; 
    } catch { 
      return { 
        ok: false, 
        message: "Error de conexión al enviar tu solicitud.", 
      }; 
    } 
  } 

  async listarSolicitudes({ estado = "", programa = "", categoria = "" } = {}) { 
    try { 
      const params = new URLSearchParams({ action: "listar" }); 
      if (estado && estado !== "Todas") params.set("estado", estado); 
      if (programa && programa !== "Todos") params.set("programa", programa); 
      if (categoria && categoria !== "Todas") params.set("categoria", categoria); 

      const response = await fetch(`${this.apiUrl}?${params.toString()}`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          status: response.status, 
          solicitudes: [], 
          message: data.message || "No se pudieron cargar las solicitudes.", 
        }; 
      } 
      return { 
        ok: true, 
        rol: data.rol, 
        solicitudes: Array.isArray(data.solicitudes) ? data.solicitudes : [], 
      }; 
    } catch { 
      return { 
        ok: false, 
        solicitudes: [], 
        message: "Error de conexión al consultar solicitudes.", 
      }; 
    } 
  } 

  async obtenerNotificaciones() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=notificaciones`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          status: response.status, 
          noLeidas: 0, 
          notificaciones: [], 
          message: data.message || "Error al consultar notificaciones.", 
        }; 
      } 
      return { 
        ok: true, 
        rol: data.rol, 
        noLeidas: Number(data.noLeidas || 0), 
        notificaciones: Array.isArray(data.notificaciones) ? data.notificaciones : [], 
      }; 
    } catch { 
      return { 
        ok: false, 
        noLeidas: 0, 
        notificaciones: [], 
        message: "Error de conexión al cargar notificaciones.", 
      }; 
    } 
  } 

  async marcarNotificacionLeida({ idNotificacion = null, todas = false } = {}) { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=marcarLeida`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify({ idNotificacion, todas }), 
      }); 
      const data = await response.json(); 
      return { ok: response.ok && Boolean(data.ok), message: data.message || "" }; 
    } catch { 
      return { ok: false, message: "Error al marcar notificación." }; 
    } 
  } 

  async gestionarSolicitud({ 
    idSolicitud, 
    estado, 
    asignadoA, 
    idProfesionalAsignado, 
    notasGestion, 
  }) { 
    try { 
      const payload = { idSolicitud, estado }; 
      if (asignadoA !== undefined) payload.asignadoA = asignadoA; 
      if (idProfesionalAsignado !== undefined) payload.idProfesionalAsignado = idProfesionalAsignado; 
      if (notasGestion !== undefined) payload.notasGestion = notasGestion; 

      const response = await fetch(`${this.apiUrl}?action=gestionar`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify(payload), 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo actualizar la solicitud.", 
        }; 
      } 
      return data; 
    } catch { 
      return { 
        ok: false, 
        message: "Error de conexión al gestionar la solicitud.", 
      }; 
    } 
  } 

  async recetarPlanNutricional(planData = {}) { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=recetarPlan`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify(planData), 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo recetar el plan nutricional.", 
        }; 
      } 
      return data; 
    } catch { 
      return { 
        ok: false, 
        message: "Error de conexión al guardar el plan nutricional.", 
      }; 
    } 
  } 

  async recetarPlanEntrenamiento(planData = {}) { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=recetarPlanEntrenamiento`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify(planData), 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo recetar el plan de entrenamiento.", 
        }; 
      } 
      return data; 
    } catch { 
      return { 
        ok: false, 
        message: "Error de conexión al guardar el plan de entrenamiento.", 
      }; 
    } 
  } 

  async listarPlanesEntrenamiento() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=planesEntrenamiento`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      return { 
        ok: response.ok && Boolean(data.ok), 
        planes: Array.isArray(data.planes) ? data.planes : [], 
        message: data.message || "", 
      }; 
    } catch { 
      return { ok: false, planes: [], message: "Error al cargar planes de entrenamiento." }; 
    } 
  } 

  async listarPlanesNutricion() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=planesNutricion`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      return { 
        ok: response.ok && Boolean(data.ok), 
        planes: Array.isArray(data.planes) ? data.planes : [], 
        message: data.message || "", 
      }; 
    } catch { 
      return { ok: false, planes: [], message: "Error al cargar planes nutricionales." }; 
    } 
  } 

  async listarUsuariosParaRecetar() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=usuariosParaRecetar`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      return { 
        ok: response.ok && Boolean(data.ok), 
        usuarios: Array.isArray(data.usuarios) ? data.usuarios : [], 
      }; 
    } catch { 
      return { ok: false, usuarios: [] }; 
    } 
  } 

  async obtenerMiPlanNutricional() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=miPlanNutricional`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { ok: false, plan: null, planEntrenamiento: null, notificaciones: [], noLeidas: 0 }; 
      } 
      return data; 
    } catch { 
      return { ok: false, plan: null, planEntrenamiento: null, notificaciones: [], noLeidas: 0 }; 
    } 
  } 

  async listarEntrenadores() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=entrenadores`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { ok: false, entrenadores: [] }; 
      } 
      return { ok: true, entrenadores: data.entrenadores || [] }; 
    } catch { 
      return { ok: false, entrenadores: [] }; 
    } 
  } 

  async obtenerResumenAdmin() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=resumenAdmin`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { ok: false, resumen: null, message: data.message || "" }; 
      } 
      return data; 
    } catch { 
      return { ok: false, resumen: null }; 
    } 
  } 

  async listarUsuariosAdmin() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=usuariosAdmin`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      return { 
        ok: response.ok && Boolean(data.ok), 
        usuarios: Array.isArray(data.usuarios) ? data.usuarios : [], 
      }; 
    } catch { 
      return { ok: false, usuarios: [] }; 
    } 
  } 

  async obtenerControlProfesionales() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=profesionalesControl`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      return { 
        ok: response.ok && Boolean(data.ok), 
        profesionales: Array.isArray(data.profesionales) ? data.profesionales : [], 
      }; 
    } catch { 
      return { ok: false, profesionales: [] }; 
    } 
  } 
} 

export const solicitudesController = new SolicitudesController(); 
