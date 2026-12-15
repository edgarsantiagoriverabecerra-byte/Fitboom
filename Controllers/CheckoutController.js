const API_BASE = new URL("../Models/CheckoutSimulado.php", import.meta.url).href; 

export class CheckoutController { 
  constructor(apiUrl = API_BASE) { 
    this.apiUrl = apiUrl; 
  } 

  async solicitar(action, options = {}) { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=${encodeURIComponent(action)}`, { 
        credentials: "include", 
        ...options, 
      }); 
      const data = await response.json(); 
      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo completar la operación.", 
        }; 
      } 
      return data; 
    } catch (error) { 
      console.error("Error en el checkout simulado:", error); 
      return { ok: false, message: "No se pudo conectar con el servicio de pagos de prueba." }; 
    } 
  } 

  listarMembresias() { 
    return this.solicitar("planes"); 
  } 

  listarRutinas() { 
    return this.solicitar("rutinas"); 
  } 

  obtenerHistorial() { 
    return this.solicitar("historial"); 
  } 

  realizarPago(idMembresia, metodoPago) { 
    return this.solicitar("comprar", { 
      method: "POST", 
      headers: { "Content-Type": "application/json" }, 
      body: JSON.stringify({ idMembresia, metodoPago }), 
    }); 
  } 
} 

export const checkoutController = new CheckoutController(); 
