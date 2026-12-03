import { solicitudesController } from "./SolicitudesController.js";

export class EntrenadorController {
  async obtenerSolicitudes(filtros = {}) {
    return solicitudesController.listarSolicitudes(filtros);
  }

  async obtenerNotificaciones() {
    return solicitudesController.obtenerNotificaciones();
  }

  async marcarNotificacionLeida(opciones = {}) {
    return solicitudesController.marcarNotificacionLeida(opciones);
  }

  async aceptarSolicitud(idSolicitud, notasGestion = "") {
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

  async completarSolicitud(idSolicitud, notasGestion = "") {
    return solicitudesController.gestionarSolicitud({
      idSolicitud,
      estado: "Completada",
      notasGestion,
    });
  }

  async actualizarNotas(idSolicitud, estado, notasGestion) {
    return solicitudesController.gestionarSolicitud({
      idSolicitud,
      estado,
      notasGestion,
    });
  }

  async listarUsuariosParaRecetar() {
    return solicitudesController.listarUsuariosParaRecetar();
  }

  async recetarPlanEntrenamiento(planData = {}) {
    return solicitudesController.recetarPlanEntrenamiento(planData);
  }

  async listarPlanesEntrenamiento() {
    return solicitudesController.listarPlanesEntrenamiento();
  }
}

export const entrenadorController = new EntrenadorController();
