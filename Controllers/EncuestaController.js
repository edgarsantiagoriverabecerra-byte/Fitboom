const API_BASE = new URL("../Models/Encuesta.php", import.meta.url).href; // Construye la URL absoluta del endpoint PHP Models/Encuesta.php

export class EncuestaController { // Controlador frontend para gestionar borradores y envío definitivo de la encuesta del cliente
  constructor(apiUrl = API_BASE) { // Inicializa el controlador con la URL base de la API
    this.apiUrl = apiUrl; // Guarda la ruta del endpoint en la instancia
  } // Cierra el constructor

  async obtenerMiEncuesta() { // Consulta al servidor el borrador guardado o la encuesta definitiva vinculada al perfil
    try { // Inicia bloque de control de red
      const response = await fetch(`${this.apiUrl}?action=obtener`, { // Realiza petición GET a obtener
        method: "GET", // Método HTTP GET
        credentials: "include", // Incluye cookies de sesión PHP
      }); // Cierra llamada fetch
      const data = await response.json(); // Decodifica la respuesta JSON
      if (!response.ok || !data.ok) { // Verifica si hubo error HTTP o lógico
        return { // Retorna fallo controlado
          ok: false, // Operación fallida
          perfil: null, // Sin perfil
          encuesta: null, // Sin encuesta
          message: data.message || "No se pudo cargar tu encuesta.", // Mensaje del servidor o respaldo
        }; // Cierra objeto de error
      } // Cierra verificación de error
      return { // Retorna éxito con perfil y encuesta actual
        ok: true, // Consulta exitosa
        perfil: data.perfil ?? null, // Datos del perfil del cliente
        encuesta: data.encuesta ?? null, // Borrador o encuesta enviada (o null)
      }; // Cierra retorno exitoso
    } catch { // Captura fallos de red
      return { // Retorna error de conexión
        ok: false, // Operación fallida
        perfil: null, // Sin perfil
        encuesta: null, // Sin encuesta
        message: "Error de conexión al consultar tu encuesta.", // Mensaje descriptivo
      }; // Cierra objeto de error
    } // Cierra try/catch
  } // Cierra obtenerMiEncuesta

  async guardarBorrador(payload = {}) { // Envía el avance parcial de la encuesta para guardarlo como borrador en MySQL
    try { // Inicia bloque de petición POST
      const response = await fetch(`${this.apiUrl}?action=guardarBorrador`, { // Petición POST a guardarBorrador
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Encabezado JSON
        credentials: "include", // Envía cookies de sesión
        body: JSON.stringify(payload), // Serializa las respuestas actuales
      }); // Cierra llamada fetch
      const data = await response.json(); // Decodifica JSON de respuesta
      if (!response.ok || !data.ok) { // Comprueba si falló el guardado
        return { // Retorna fallo
          ok: false, // Guardado fallido
          message: data.message || "No se pudo guardar el borrador de la encuesta.", // Mensaje de error
        }; // Cierra objeto de error
      } // Cierra comprobación de fallo
      return { // Retorna el borrador guardado y su evaluación preliminar
        ok: true, // Borrador guardado
        encuesta: data.encuesta ?? null, // Registro del borrador
        alertaMedica: data.alertaMedica ?? null, // Evaluación médica preliminar
        message: data.message || "Borrador guardado correctamente.", // Mensaje de confirmación
      }; // Cierra retorno exitoso
    } catch { // Captura errores de red
      return { // Retorna error de conexión
        ok: false, // Operación fallida
        message: "Error de conexión al guardar el borrador.", // Mensaje de red
      }; // Cierra objeto de error
    } // Cierra try/catch
  } // Cierra guardarBorrador

  async enviarEncuesta(payload = {}) { // Envía la encuesta definitiva, valida obligatorios, vincula al perfil y dispara alertas médicas
    try { // Inicia bloque de petición POST
      const response = await fetch(`${this.apiUrl}?action=enviar`, { // Petición POST a enviar
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Encabezado JSON
        credentials: "include", // Envía cookies de sesión
        body: JSON.stringify(payload), // Serializa las respuestas completas
      }); // Cierra llamada fetch
      const data = await response.json(); // Decodifica JSON de respuesta
      if (!response.ok || !data.ok) { // Verifica si faltan campos obligatorios u ocurrió un error
        return { // Retorna el detalle del error
          ok: false, // Envío rechazado
          message: data.message || "No se pudo enviar la encuesta.", // Mensaje devuelto por el backend
        }; // Cierra objeto de error
      } // Cierra verificación de fallo
      return { // Retorna confirmación de vinculación al perfil y alertas médicas generadas
        ok: true, // Envío definitivo exitoso
        encuesta: data.encuesta ?? null, // Encuesta vinculada al perfil
        vinculadaPerfil: Boolean(data.vinculadaPerfil), // Confirmación explícita de vinculación
        alertaMedica: data.alertaMedica ?? null, // Información de riesgo médico y notificaciones enviadas
        message: data.message || "Encuesta enviada y vinculada a tu perfil.", // Mensaje de confirmación
      }; // Cierra retorno exitoso
    } catch { // Captura fallos de red
      return { // Retorna error de conexión
        ok: false, // Operación fallida
        message: "Error de conexión al enviar la encuesta.", // Mensaje de red
      }; // Cierra objeto de error
    } // Cierra try/catch
  } // Cierra enviarEncuesta
} // Cierra la clase EncuestaController

export const encuestaController = new EncuestaController(); // Exporta la instancia compartida de EncuestaController
