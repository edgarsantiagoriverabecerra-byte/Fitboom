import { SolicitudesController } from "./SolicitudesController.js";

export class EntrenadorController extends SolicitudesController {
  async obtenerSolicitudes(filtros = {}) {
    return this.listarSolicitudes({
      estado: filtros.estado || "",
      programa: filtros.programa || "",
      categoria: "Entrenamiento",
    });
  }

  async aceptarSolicitud(idSolicitud, notasGestion = "Solicitud aceptada por el entrenador.") {
    return this.gestionarSolicitud({
      idSolicitud,
      estado: "Aceptada",
      notasGestion,
    });
  }

  async rechazarSolicitud(idSolicitud, notasGestion = "Solicitud rechazada por el entrenador.") {
    return this.gestionarSolicitud({
      idSolicitud,
      estado: "Rechazada",
      notasGestion,
    });
  }
}

export const entrenadorController = new EntrenadorController();

// Compatibilidad con la vista antigua Entrenador.html.
document.addEventListener("DOMContentLoaded", () => {
  const tablaBody = document.getElementById("tablaClientesEntrenador");
  const buscador = document.getElementById("buscarCliente");
  const selectCliente = document.getElementById("selectClienteRutina");
  const formRutina = document.getElementById("formAsignarRutina");
  const feedback = document.getElementById("rutinaFeedback");
  const btnSalir = document.getElementById("btnSalirEntrenador");
  const saludoEl = document.getElementById("entrenadorSaludo");
  const avatarEl = document.getElementById("entrenadorAvatar");
  let clientes = [];

  try {
    const usuario =
      JSON.parse(sessionStorage.getItem("usuario") || "null") ||
      JSON.parse(localStorage.getItem("usuario") || "null");
    if (usuario) {
      const nombre = usuario.nombre || usuario.nombreCompleto || usuario.correo || "Entrenador";
      if (saludoEl) saludoEl.textContent = `Hola, ${nombre}`;
      if (avatarEl && usuario.foto) avatarEl.src = usuario.foto;
    }
  } catch (error) {
    console.warn("No se pudo leer el usuario almacenado:", error);
  }

  function mostrarMensaje(texto, esError = false) {
    if (!feedback) return;
    feedback.textContent = texto;
    feedback.style.color = esError ? "#ff6b6b" : "var(--accent-green)";
    feedback.classList.remove("d-none");
  }

  function actualizarKPIs(lista) {
    const total = document.getElementById("kpiTotalClientes");
    const activas = document.getElementById("kpiRutinasActivas");
    const sesiones = document.getElementById("kpiSesionesHoy");
    const adherencia = document.getElementById("adherenciaPorcentaje");
    if (total) total.textContent = lista.length;
    if (activas) {
      activas.textContent = lista.filter((cliente) =>
        cliente.rutina && cliente.rutina.trim() !== "" && cliente.rutina !== "Sin asignar"
      ).length;
    }
    if (sesiones) sesiones.textContent = lista.filter((cliente) => Boolean(cliente.sesionHoy)).length;
    if (adherencia) {
      const promedio = lista.length
        ? Math.round(lista.reduce((suma, cliente) => suma + (Number(cliente.progreso) || 0), 0) / lista.length)
        : 0;
      adherencia.textContent = `${promedio}%`;
    }
  }

  function llenarSelect(lista) {
    if (!selectCliente) return;
    const actual = selectCliente.value;
    selectCliente.innerHTML = `<option value="">Selecciona un cliente</option>`;
    lista.forEach((cliente) => {
      const option = document.createElement("option");
      option.value = cliente.id;
      option.textContent = `${cliente.nombre} (${cliente.objetivo})`;
      selectCliente.appendChild(option);
    });
    if (actual) selectCliente.value = actual;
  }

  function renderizarTabla(lista) {
    if (!tablaBody) return;
    if (!lista.length) {
      tablaBody.innerHTML = `
        <tr>
          <td colspan="5" class="text-center" style="color: var(--text-muted);">
            No hay clientes registrados o que coincidan con el filtro.
          </td>
        </tr>`;
      return;
    }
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
      </tr>`).join("");
  }

  async function cargarClientes() {
    if (!tablaBody) return;
    try {
      const respuesta = await fetch(new URL("../Models/Entrenador.php?action=listarClientes", import.meta.url), {
        credentials: "include",
      });
      const data = await respuesta.json();
      if (!respuesta.ok || !data.ok) {
        mostrarMensaje(data.message || "Error al cargar clientes.", true);
        return;
      }
      clientes = Array.isArray(data.clientes) ? data.clientes : [];
      llenarSelect(clientes);
      renderizarTabla(clientes);
      actualizarKPIs(clientes);
    } catch (error) {
      console.error("Error de red al listar clientes:", error);
      mostrarMensaje("No se pudo conectar con Models/Entrenador.php.", true);
    }
  }

  tablaBody?.addEventListener("click", (event) => {
    const boton = event.target.closest("button[data-id-cliente]");
    if (!boton || !selectCliente) return;
    selectCliente.value = boton.getAttribute("data-id-cliente");
    document.getElementById("tituloRutina")?.focus();
  });

  document.querySelectorAll(".rec-card[data-titulo]").forEach((card) => {
    card.addEventListener("click", () => {
      const titulo = document.getElementById("tituloRutina");
      const dias = document.getElementById("diasSemana");
      const enfoque = document.getElementById("enfoqueRutina");
      if (titulo) titulo.value = card.dataset.titulo || "";
      if (dias) dias.value = card.dataset.dias || "";
      if (enfoque && card.dataset.enfoque) enfoque.value = card.dataset.enfoque;
    });
  });

  buscador?.addEventListener("input", (event) => {
    const termino = event.target.value.trim().toLowerCase();
    renderizarTabla(clientes.filter((cliente) =>
      String(cliente.nombre || "").toLowerCase().includes(termino) ||
      String(cliente.objetivo || "").toLowerCase().includes(termino) ||
      String(cliente.rutina || "").toLowerCase().includes(termino)
    ));
  });

  formRutina?.addEventListener("submit", async (event) => {
    event.preventDefault();
    const clienteId = Number(selectCliente?.value);
    const titulo = document.getElementById("tituloRutina")?.value.trim();
    const dias = Number(document.getElementById("diasSemana")?.value);
    const enfoque = document.getElementById("enfoqueRutina")?.value;
    const notas = document.getElementById("notasRutina")?.value.trim();
    if (!clienteId || !titulo || !dias) {
      mostrarMensaje("Selecciona un cliente y completa la rutina.", true);
      return;
    }
    try {
      const respuesta = await fetch(new URL("../Models/Entrenador.php?action=asignarRutina", import.meta.url), {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({ clienteId, titulo, dias, enfoque, notas }),
      });
      const data = await respuesta.json();
      if (!respuesta.ok || !data.ok) {
        mostrarMensaje(data.message || "No se pudo asignar la rutina.", true);
        return;
      }
      mostrarMensaje(data.message || `Rutina "${titulo}" asignada correctamente.`);
      formRutina.reset();
      await cargarClientes();
    } catch (error) {
      console.error("Error al asignar rutina:", error);
      mostrarMensaje("Error de conexión al guardar la rutina.", true);
    }
  });

  btnSalir?.addEventListener("click", () => {
    localStorage.removeItem("usuario");
    sessionStorage.clear();
  });

  cargarClientes();
});
