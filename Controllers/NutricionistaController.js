import { solicitudesController } from "./SolicitudesController.js"; // Importa la instancia compartida de SolicitudesController para delegar peticiones

export class NutricionistaController { // Define y exporta la clase controladora para las acciones del nutricionista
  async obtenerSolicitudes(filtros = {}) { // Declara el método asíncrono para consultar solicitudes aplicando filtros opcionales
    return solicitudesController.listarSolicitudes(filtros); // Delega el listado de solicitudes al controlador de solicitudes
  } // Cierra el método obtenerSolicitudes

  async obtenerNotificaciones() { // Declara el método asíncrono para obtener las notificaciones del nutricionista
    return solicitudesController.obtenerNotificaciones(); // Delega la consulta de notificaciones al controlador de solicitudes
  } // Cierra el método obtenerNotificaciones

  async marcarNotificacionLeida(opciones = {}) { // Declara el método asíncrono para marcar una o todas las notificaciones como leídas
    return solicitudesController.marcarNotificacionLeida(opciones); // Envía las opciones al controlador de solicitudes para actualizar el estado de lectura
  } // Cierra el método marcarNotificacionLeida

  async aceptarUsuario(idSolicitud, notasGestion = "Solicitud aceptada para valoración y plan nutricional.") { // Declara el método para aceptar una solicitud con una nota por defecto
    return solicitudesController.gestionarSolicitud({ // Llama a gestionarSolicitud enviando el objeto con los datos de aceptación
      idSolicitud, // Incluye el identificador de la solicitud a aceptar
      estado: "Aceptada", // Establece el nuevo estado de la solicitud como Aceptada
      notasGestion, // Adjunta las notas de gestión correspondientes
    }); // Cierra el objeto de parámetros y la llamada al método
  } // Cierra el método aceptarUsuario

  async rechazarSolicitud(idSolicitud, notasGestion = "") { // Declara el método para rechazar una solicitud con notas opcionales
    return solicitudesController.gestionarSolicitud({ // Llama a gestionarSolicitud enviando el objeto con los datos de rechazo
      idSolicitud, // Incluye el identificador de la solicitud a rechazar
      estado: "Rechazada", // Establece el nuevo estado de la solicitud como Rechazada
      notasGestion, // Adjunta las notas o motivo del rechazo
    }); // Cierra el objeto de parámetros y la llamada al método
  } // Cierra el método rechazarSolicitud

  async listarUsuariosParaRecetar() { // Declara el método asíncrono para obtener los usuarios aptos para recibir un plan nutricional
    return solicitudesController.listarUsuariosParaRecetar(); // Delega la consulta de usuarios al controlador de solicitudes
  } // Cierra el método listarUsuariosParaRecetar

  async recetarPlan(planData = {}) { // Declara el método asíncrono para registrar un plan nutricional recetado
    return solicitudesController.recetarPlanNutricional(planData); // Delega el guardado del plan nutricional al controlador de solicitudes
  } // Cierra el método recetarPlan

  async listarPlanesNutricion() { // Declara el método asíncrono para listar los planes nutricionales existentes
    return solicitudesController.listarPlanesNutricion(); // Delega la consulta de planes de nutrición al controlador de solicitudes
  } // Cierra el método listarPlanesNutricion
} // Cierra la definición de la clase NutricionistaController

export const nutricionistaController = new NutricionistaController(); // Crea y exporta una instancia predeterminada de NutricionistaController
