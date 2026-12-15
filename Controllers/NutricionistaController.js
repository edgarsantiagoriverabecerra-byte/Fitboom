import { solicitudesController } from "./SolicitudesController.js"; 

export class NutricionistaController { 
  async obtenerSolicitudes(filtros = {}) { 
    return solicitudesController.listarSolicitudes(filtros); 
  } 

  async obtenerNotificaciones() { 
    return solicitudesController.obtenerNotificaciones(); 
  } 

  async marcarNotificacionLeida(opciones = {}) { 
    return solicitudesController.marcarNotificacionLeida(opciones); 
  } 

  async aceptarUsuario(idSolicitud, notasGestion = "Solicitud aceptada para valoración y plan nutricional.") { 
    return solicitudesController.gestionarSolicitud({ 
      idSolicitud, 
      estado: "Aceptada", 
      notasGestion, 
    }); 
  } 

  async rechazarSolicitud(idSolicitud, notasGestion = "") { 
    return solicitudesController.gestionarSolicitud({ 
      idSolicitud, 
      estado: "Rechazada", 
      notasGestion, 
    }); 
  } 

  async listarUsuariosParaRecetar() { 
    return solicitudesController.listarUsuariosParaRecetar(); 
  } 

  async recetarPlan(planData = {}) { 
    return solicitudesController.recetarPlanNutricional(planData); 
  } 

  async listarPlanesNutricion() { 
    return solicitudesController.listarPlanesNutricion(); 
  } 
} 

export const nutricionistaController = new NutricionistaController(); 
