const API_BASE = new URL("../Models/Encuesta.php", import.meta.url).href; 

export class EncuestaController { 
  constructor(apiUrl = API_BASE) { 
    this.apiUrl = apiUrl; 
  } 

  async obtenerMiEncuesta() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=obtener`, { 
        method: "GET", 
        credentials: "include", 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          perfil: null, 
          encuesta: null, 
          message: data.message || "No se pudo cargar tu encuesta.", 
        }; 
      } 
      return { 
        ok: true, 
        perfil: data.perfil ?? null, 
        encuesta: data.encuesta ?? null, 
      }; 
    } catch { 
      return { 
        ok: false, 
        perfil: null, 
        encuesta: null, 
        message: "Error de conexión al consultar tu encuesta.", 
      }; 
    } 
  } 

  async guardarBorrador(payload = {}) { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=guardarBorrador`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify(payload), 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo guardar el borrador de la encuesta.", 
        }; 
      } 
      return { 
        ok: true, 
        encuesta: data.encuesta ?? null, 
        alertaMedica: data.alertaMedica ?? null, 
        message: data.message || "Borrador guardado correctamente.", 
      }; 
    } catch { 
      return { 
        ok: false, 
        message: "Error de conexión al guardar el borrador.", 
      }; 
    } 
  } 

  async enviarEncuesta(payload = {}) { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=enviar`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify(payload), 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo enviar la encuesta.", 
        }; 
      } 
      return { 
        ok: true, 
        encuesta: data.encuesta ?? null, 
        vinculadaPerfil: Boolean(data.vinculadaPerfil), 
        alertaMedica: data.alertaMedica ?? null, 
        message: data.message || "Encuesta enviada y vinculada a tu perfil.", 
      }; 
    } catch { 
      return { 
        ok: false, 
        message: "Error de conexión al enviar la encuesta.", 
      }; 
    } 
  } 
} 

export const encuestaController = new EncuestaController(); 
