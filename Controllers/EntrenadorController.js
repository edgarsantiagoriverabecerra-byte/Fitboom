import { SolicitudesController } from "./SolicitudesController.js"; // Importa la clase base para gestionar solicitudes

export class EntrenadorController extends SolicitudesController { // Define el controlador del entrenador heredando de SolicitudesController
  async obtenerSolicitudes(filtros = {}) { // Lista las solicitudes de la categoría Entrenamiento aplicando filtros opcionales
    return this.listarSolicitudes({ // Invoca el método heredado para listar solicitudes
      estado: filtros.estado || "", // Filtra por estado si se proporciona o envía cadena vacía
      programa: filtros.programa || "", // Filtra por programa si se proporciona o envía cadena vacía
      categoria: "Entrenamiento", // Restringe la consulta únicamente a la categoría Entrenamiento
    }); // Cierra la llamada a listarSolicitudes
  } // Cierra el método obtenerSolicitudes

  async aceptarSolicitud(idSolicitud, notasGestion = "Solicitud aceptada por el entrenador.") { // Aprueba una solicitud específica con notas opcionales
    return this.gestionarSolicitud({ // Invoca el método heredado para actualizar el estado de la solicitud
      idSolicitud, // Identificador de la solicitud a aceptar
      estado: "Aceptada", // Nuevo estado asignado a la solicitud
      notasGestion, // Observaciones registradas por el entrenador
    }); // Cierra la llamada a gestionarSolicitud
  } // Cierra el método aceptarSolicitud

  async rechazarSolicitud(idSolicitud, notasGestion = "Solicitud rechazada por el entrenador.") { // Rechaza una solicitud específica con notas opcionales
    return this.gestionarSolicitud({ // Invoca el método heredado para actualizar el estado de la solicitud
      idSolicitud, // Identificador de la solicitud a rechazar
      estado: "Rechazada", // Nuevo estado asignado a la solicitud
      notasGestion, // Motivo o notas del rechazo
    }); // Cierra la llamada a gestionarSolicitud
  } // Cierra el método rechazarSolicitud
} // Cierra la clase EntrenadorController

export const entrenadorController = new EntrenadorController(); // Exporta una instancia lista para usar del controlador de entrenador

// Compatibilidad con la vista antigua Entrenador.html.
document.addEventListener("DOMContentLoaded", () => { // Espera a que el DOM termine de cargarse para inicializar la vista legacy
  const tablaBody = document.getElementById("tablaClientesEntrenador"); // Referencia al cuerpo de la tabla de clientes
  const buscador = document.getElementById("buscarCliente"); // Referencia al campo de búsqueda de clientes
  const selectCliente = document.getElementById("selectClienteRutina"); // Referencia al selector de cliente para asignar rutinas
  const formRutina = document.getElementById("formAsignarRutina"); // Referencia al formulario de asignación de rutinas
  const feedback = document.getElementById("rutinaFeedback"); // Referencia al contenedor de mensajes de retroalimentación
  const btnSalir = document.getElementById("btnSalirEntrenador"); // Referencia al botón de cierre de sesión del entrenador
  const saludoEl = document.getElementById("entrenadorSaludo"); // Referencia al elemento donde se muestra el saludo
  const avatarEl = document.getElementById("entrenadorAvatar"); // Referencia a la imagen de avatar del entrenador
  let clientes = []; // Arreglo en memoria para almacenar la lista de clientes cargados

  try { // Intenta leer los datos del usuario desde el almacenamiento del navegador
    const usuario = // Obtiene y parsea el objeto de usuario guardado
      JSON.parse(sessionStorage.getItem("usuario") || "null") || // Busca primero en sessionStorage
      JSON.parse(localStorage.getItem("usuario") || "null"); // Si no está, busca en localStorage
    if (usuario) { // Comprueba si se encontró información de usuario
      const nombre = usuario.nombre || usuario.nombreCompleto || usuario.correo || "Entrenador"; // Determina el nombre a mostrar con respaldos
      if (saludoEl) saludoEl.textContent = `Hola, ${nombre}`; // Actualiza el saludo en pantalla si el elemento existe
      if (avatarEl && usuario.foto) avatarEl.src = usuario.foto; // Asigna la foto del avatar si existe elemento y URL de foto
    } // Cierra la validación de usuario existente
  } catch (error) { // Captura errores al parsear los datos almacenados
    console.warn("No se pudo leer el usuario almacenado:", error); // Muestra una advertencia en consola sin interrumpir la ejecución
  } // Cierra el bloque try/catch

  function mostrarMensaje(texto, esError = false) { // Muestra un mensaje visual de éxito o error en la interfaz
    if (!feedback) return; // Sale si no existe el contenedor de mensajes en el DOM
    feedback.textContent = texto; // Inserta el texto del mensaje en el elemento
    feedback.style.color = esError ? "#ff6b6b" : "var(--accent-green)"; // Aplica color rojo para errores o verde para éxito
    feedback.classList.remove("d-none"); // Hace visible el contenedor removiendo la clase oculta
  } // Cierra la función mostrarMensaje

  function actualizarKPIs(lista) { // Recalcula y muestra los indicadores clave de rendimiento del entrenador
    const total = document.getElementById("kpiTotalClientes"); // Obtiene el elemento del KPI total de clientes
    const activas = document.getElementById("kpiRutinasActivas"); // Obtiene el elemento del KPI de rutinas activas
    const sesiones = document.getElementById("kpiSesionesHoy"); // Obtiene el elemento del KPI de sesiones de hoy
    const adherencia = document.getElementById("adherenciaPorcentaje"); // Obtiene el elemento del porcentaje de adherencia promedio
    if (total) total.textContent = lista.length; // Muestra la cantidad total de clientes
    if (activas) { // Si existe el elemento de rutinas activas
      activas.textContent = lista.filter((cliente) => // Cuenta los clientes que tienen una rutina válida asignada
        cliente.rutina && cliente.rutina.trim() !== "" && cliente.rutina !== "Sin asignar" // Verifica que la rutina no esté vacía ni sin asignar
      ).length; // Obtiene el total filtrado
    } // Cierra el cálculo de rutinas activas
    if (sesiones) sesiones.textContent = lista.filter((cliente) => Boolean(cliente.sesionHoy)).length; // Cuenta los clientes con sesión programada hoy
    if (adherencia) { // Si existe el elemento de adherencia
      const promedio = lista.length // Calcula el promedio de progreso si hay al menos un cliente
        ? Math.round(lista.reduce((suma, cliente) => suma + (Number(cliente.progreso) || 0), 0) / lista.length) // Suma progresos y redondea el promedio
        : 0; // Usa 0 si la lista está vacía
      adherencia.textContent = `${promedio}%`; // Muestra el porcentaje de adherencia formateado
    } // Cierra el cálculo de adherencia
  } // Cierra la función actualizarKPIs

  function llenarSelect(lista) { // Llena el selector desplegable con los clientes disponibles
    if (!selectCliente) return; // Sale si el elemento select no existe
    const actual = selectCliente.value; // Guarda el valor seleccionado actualmente para restaurarlo luego
    selectCliente.innerHTML = `<option value="">Selecciona un cliente</option>`; // Reinicia el select con la opción por defecto
    lista.forEach((cliente) => { // Recorre cada cliente de la lista
      const option = document.createElement("option"); // Crea un nuevo elemento option
      option.value = cliente.id; // Asigna el ID del cliente como valor de la opción
      option.textContent = `${cliente.nombre} (${cliente.objetivo})`; // Muestra el nombre y objetivo del cliente como texto
      selectCliente.appendChild(option); // Agrega la opción al select
    }); // Cierra el bucle forEach
    if (actual) selectCliente.value = actual; // Restaura la selección previa si existía
  } // Cierra la función llenarSelect

  function renderizarTabla(lista) { // Dibuja las filas de clientes dentro de la tabla HTML
    if (!tablaBody) return; // Sale si no existe el cuerpo de la tabla
    if (!lista.length) { // Si no hay clientes para mostrar
      // Inserta una fila vacía indicando que no hay clientes registrados o coincidentes con el filtro
      tablaBody.innerHTML = `
        <tr>
          <td colspan="5" class="text-center" style="color: var(--text-muted);">
            No hay clientes registrados o que coincidan con el filtro.
          </td>
        </tr>`; // Finaliza la asignación de la fila de estado vacío
      return; // Detiene la ejecución de la función
    } // Cierra la validación de lista vacía
    // Genera dinámicamente las filas HTML de la tabla con nombre, objetivo, rutina, progreso y botón de asignar
    tablaBody.innerHTML = lista.map((cliente) => `
      <tr>
        <td class="fw-semibold">${cliente.nombre}</td>
        <td><span class="badge-fitboom">${cliente.objetivo}</span></td>
        <td>${cliente.rutina || "Sin asignar"}</td>
        <td>${cliente.progreso ?? 0}%</td>
        <td class="text-end">
          <button type="button" class="btn-accion-sm" data-id-cliente="${cliente.id}">
            <i class="fa-solid fa-dumbbell me-1"></i> Asignar
          </button>
        </td>
      </tr>`).join(""); // Une todas las filas generadas y las inserta en el tbody
  } // Cierra la función renderizarTabla

  async function cargarClientes() { // Consulta al backend la lista de clientes del entrenador
    if (!tablaBody) return; // No hace la petición si no existe la tabla en la página actual
    try { // Inicia el bloque try para manejar errores de red
      const respuesta = await fetch(new URL("../Models/Entrenador.php?action=listarClientes", import.meta.url), { // Solicita el listado de clientes al modelo PHP
        credentials: "include", // Envía cookies de sesión en la solicitud
      }); // Cierra la llamada a fetch
      const data = await respuesta.json(); // Convierte la respuesta HTTP a objeto JSON
      if (!respuesta.ok || !data.ok) { // Verifica si la petición devolvió error
        mostrarMensaje(data.message || "Error al cargar clientes.", true); // Muestra el mensaje de error al usuario
        return; // Finaliza la carga ante el error
      } // Cierra la validación de respuesta
      clientes = Array.isArray(data.clientes) ? data.clientes : []; // Guarda el arreglo de clientes asegurando que sea un array válido
      llenarSelect(clientes); // Actualiza el selector de clientes con los datos obtenidos
      renderizarTabla(clientes); // Renderiza la tabla con todos los clientes
      actualizarKPIs(clientes); // Actualiza los indicadores numéricos de la vista
    } catch (error) { // Captura errores de conexión o parseo
      console.error("Error de red al listar clientes:", error); // Registra el error en consola
      mostrarMensaje("No se pudo conectar con Models/Entrenador.php.", true); // Informa el fallo de conexión en la interfaz
    } // Cierra el bloque try/catch
  } // Cierra la función cargarClientes

  tablaBody?.addEventListener("click", (event) => { // Escucha clics delegados en la tabla para seleccionar un cliente rápidamente
    const boton = event.target.closest("button[data-id-cliente]"); // Busca si el clic ocurrió en un botón de asignar rutina
    if (!boton || !selectCliente) return; // Sale si no se hizo clic en el botón o falta el selector
    selectCliente.value = boton.getAttribute("data-id-cliente"); // Selecciona en el formulario al cliente correspondiente al botón
    document.getElementById("tituloRutina")?.focus(); // Enfoca el campo del título de rutina para facilitar la edición
  }); // Cierra el listener de clics en la tabla

  document.querySelectorAll(".rec-card[data-titulo]").forEach((card) => { // Recorre las tarjetas de rutinas recomendadas
    card.addEventListener("click", () => { // Agrega un evento clic para autocompletar el formulario con la plantilla
      const titulo = document.getElementById("tituloRutina"); // Obtiene el input de título de rutina
      const dias = document.getElementById("diasSemana"); // Obtiene el input de días por semana
      const enfoque = document.getElementById("enfoqueRutina"); // Obtiene el selector de enfoque de rutina
      if (titulo) titulo.value = card.dataset.titulo || ""; // Rellena el título desde el atributo data-titulo
      if (dias) dias.value = card.dataset.dias || ""; // Rellena los días desde el atributo data-dias
      if (enfoque && card.dataset.enfoque) enfoque.value = card.dataset.enfoque; // Selecciona el enfoque si está definido en data-enfoque
    }); // Cierra el listener de clic en la tarjeta
  }); // Cierra el recorrido de tarjetas recomendadas

  buscador?.addEventListener("input", (event) => { // Filtra la tabla en tiempo real cuando el usuario escribe en el buscador
    const termino = event.target.value.trim().toLowerCase(); // Normaliza el término de búsqueda a minúsculas sin espacios externos
    renderizarTabla(clientes.filter((cliente) => // Renderiza solo los clientes que coincidan con el término
      String(cliente.nombre || "").toLowerCase().includes(termino) || // Comprueba coincidencia en el nombre
      String(cliente.objetivo || "").toLowerCase().includes(termino) || // Comprueba coincidencia en el objetivo
      String(cliente.rutina || "").toLowerCase().includes(termino) // Comprueba coincidencia en la rutina asignada
    )); // Cierra el filtrado y renderizado
  }); // Cierra el listener del buscador

  formRutina?.addEventListener("submit", async (event) => { // Maneja el envío del formulario para asignar una rutina a un cliente
    event.preventDefault(); // Evita la recarga de la página al enviar el formulario
    const clienteId = Number(selectCliente?.value); // Obtiene el ID numérico del cliente seleccionado
    const titulo = document.getElementById("tituloRutina")?.value.trim(); // Lee y recorta el título de la rutina
    const dias = Number(document.getElementById("diasSemana")?.value); // Convierte la cantidad de días por semana a número
    const enfoque = document.getElementById("enfoqueRutina")?.value; // Obtiene el enfoque de entrenamiento elegido
    const notas = document.getElementById("notasRutina")?.value.trim(); // Lee y recorta las notas adicionales
    if (!clienteId || !titulo || !dias) { // Valida que los campos obligatorios estén completos
      mostrarMensaje("Selecciona un cliente y completa la rutina.", true); // Muestra advertencia de campos incompletos
      return; // Detiene el envío si faltan datos
    } // Cierra la validación de campos
    try { // Inicia el bloque try para enviar la asignación al servidor
      const respuesta = await fetch(new URL("../Models/Entrenador.php?action=asignarRutina", import.meta.url), { // Envía la solicitud POST para asignar la rutina
        method: "POST", // Usa método HTTP POST
        headers: { "Content-Type": "application/json" }, // Indica que el cuerpo es JSON
        credentials: "include", // Incluye las cookies de sesión
        body: JSON.stringify({ clienteId, titulo, dias, enfoque, notas }), // Serializa los datos de la rutina a JSON
      }); // Cierra la llamada a fetch
      const data = await respuesta.json(); // Convierte la respuesta HTTP a objeto JSON
      if (!respuesta.ok || !data.ok) { // Verifica si el servidor rechazó la operación
        mostrarMensaje(data.message || "No se pudo asignar la rutina.", true); // Muestra el mensaje de error recibido
        return; // Finaliza el flujo sin limpiar el formulario
      } // Cierra la validación de respuesta
      mostrarMensaje(data.message || `Rutina "${titulo}" asignada correctamente.`); // Muestra mensaje de confirmación de éxito
      formRutina.reset(); // Limpia todos los campos del formulario
      await cargarClientes(); // Recarga la tabla y KPIs con los datos actualizados
    } catch (error) { // Captura errores de red al guardar
      console.error("Error al asignar rutina:", error); // Registra el error técnico en consola
      mostrarMensaje("Error de conexión al guardar la rutina.", true); // Muestra aviso de fallo de conexión
    } // Cierra el bloque try/catch
  }); // Cierra el listener de envío del formulario

  btnSalir?.addEventListener("click", () => { // Limpia los datos locales al hacer clic en salir
    localStorage.removeItem("usuario"); // Elimina el registro de usuario de localStorage
    sessionStorage.clear(); // Limpia toda la información de sessionStorage
  }); // Cierra el listener del botón salir

  cargarClientes(); // Dispara la carga inicial de clientes al iniciar la vista
}); // Cierra el listener DOMContentLoaded
