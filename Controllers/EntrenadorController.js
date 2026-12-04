document.addEventListener("DOMContentLoaded", () => {
  const API_URL = "../../Models/Entrenador.php";

  const selectCliente = document.getElementById("selectClienteRutina");
  const formRutina = document.getElementById("formAsignarRutina");
  const feedback = document.getElementById("rutinaFeedback");
  const tablaBody = document.getElementById("tablaClientesEntrenador");
  const buscador = document.getElementById("buscarCliente");
  const btnSalir = document.getElementById("btnSalirEntrenador");
  const saludoEl = document.getElementById("entrenadorSaludo");
  const avatarEl = document.getElementById("entrenadorAvatar");

  let clientes = [];

  try {
    const usuarioGuardado =
      JSON.parse(sessionStorage.getItem("usuario") || "null") ||
      JSON.parse(localStorage.getItem("usuario") || "null");

    if (usuarioGuardado) {
      const nombre =
        usuarioGuardado.nombre ||
        usuarioGuardado.nombreCompleto ||
        usuarioGuardado.correo ||
        "Entrenador";
      if (saludoEl) saludoEl.textContent = `Hola, ${nombre}`;
      if (avatarEl && usuarioGuardado.foto) {
        avatarEl.src = usuarioGuardado.foto;
      }
    }
  } catch (err) {
    console.warn("No se pudo leer el usuario almacenado:", err);
  }

  function mostrarMensaje(texto, esError = false) {
    if (!feedback) return;
    feedback.textContent = texto;
    feedback.style.color = esError ? "#ff6b6b" : "var(--accent-green)";
    feedback.classList.remove("d-none");
  }

  function actualizarKPIs(lista) {
    const totalClientes = document.getElementById("kpiTotalClientes");
    const rutinasActivas = document.getElementById("kpiRutinasActivas");
    const sesionesHoy = document.getElementById("kpiSesionesHoy");
    const adherenciaEl = document.getElementById("adherenciaPorcentaje");

    if (totalClientes) totalClientes.textContent = lista.length;

    if (rutinasActivas) {
      rutinasActivas.textContent = lista.filter(
        (c) => c.rutina && c.rutina.trim() !== "" && c.rutina !== "Sin asignar"
      ).length;
    }

    if (sesionesHoy) {
      sesionesHoy.textContent = lista.filter((c) => Boolean(c.sesionHoy)).length;
    }

    if (adherenciaEl) {
      if (lista.length > 0) {
        const suma = lista.reduce((acc, c) => acc + (Number(c.progreso) || 0), 0);
        adherenciaEl.textContent = `${Math.round(suma / lista.length)}%`;
      } else {
        adherenciaEl.textContent = "0%";
      }
    }
  }

  function llenarSelectClientes(lista) {
    if (!selectCliente) return;
    const valorActual = selectCliente.value;
    selectCliente.innerHTML = `<option value="">Selecciona un cliente</option>`;

    lista.forEach((cliente) => {
      const option = document.createElement("option");
      option.value = cliente.id;
      option.textContent = `${cliente.nombre} (${cliente.objetivo})`;
      selectCliente.appendChild(option);
    });

    if (valorActual) {
      selectCliente.value = valorActual;
    }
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

    tablaBody.innerHTML = lista
      .map(
        (cliente) => `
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
      </tr>`
      )
      .join("");
  }

  async function cargarClientes() {
    try {
      const resp = await fetch(`${API_URL}?action=listarClientes`);
      const data = await resp.json();

      if (!data.ok) {
        mostrarMensaje(data.message || "Error al cargar clientes.", true);
        return;
      }

      clientes = Array.isArray(data.clientes) ? data.clientes : [];
      llenarSelectClientes(clientes);
      renderizarTabla(clientes);
      actualizarKPIs(clientes);
    } catch (err) {
      console.error("Error de red al listar clientes:", err);
      mostrarMensaje("No se pudo conectar con Models/Entrenador.php.", true);
    }
  }

  tablaBody?.addEventListener("click", (e) => {
    const boton = e.target.closest("button[data-id-cliente]");
    if (!boton || !selectCliente) return;

    selectCliente.value = boton.getAttribute("data-id-cliente");
    document.getElementById("tituloRutina")?.focus();
  });

  document.querySelectorAll(".rec-card[data-titulo]").forEach((card) => {
    card.addEventListener("click", () => {
      const tituloInput = document.getElementById("tituloRutina");
      const diasInput = document.getElementById("diasSemana");
      const enfoqueSelect = document.getElementById("enfoqueRutina");

      if (tituloInput) tituloInput.value = card.dataset.titulo || "";
      if (diasInput) diasInput.value = card.dataset.dias || "";
      if (enfoqueSelect && card.dataset.enfoque) {
        enfoqueSelect.value = card.dataset.enfoque;
      }
    });
  });

  buscador?.addEventListener("input", (e) => {
    const termino = e.target.value.trim().toLowerCase();
    const filtrados = clientes.filter(
      (c) =>
        String(c.nombre || "").toLowerCase().includes(termino) ||
        String(c.objetivo || "").toLowerCase().includes(termino) ||
        String(c.rutina || "").toLowerCase().includes(termino)
    );
    renderizarTabla(filtrados);
  });

  formRutina?.addEventListener("submit", async (e) => {
    e.preventDefault();

    const clienteId = Number(selectCliente?.value);
    const titulo = document.getElementById("tituloRutina")?.value.trim();
    const dias = Number(document.getElementById("diasSemana")?.value);
    const enfoque = document.getElementById("enfoqueRutina")?.value;
    const notas = document.getElementById("notasRutina")?.value.trim();

    if (!clienteId || !titulo || !dias) return;

    try {
      const resp = await fetch(`${API_URL}?action=asignarRutina`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ clienteId, titulo, dias, enfoque, notas })
      });
      const data = await resp.json();

      if (!data.ok) {
        mostrarMensaje(data.message || "No se pudo asignar la rutina.", true);
        return;
      }

      mostrarMensaje(data.message || `Rutina "${titulo}" asignada correctamente.`);
      formRutina.reset();
      await cargarClientes();
    } catch (err) {
      console.error("Error al asignar rutina:", err);
      mostrarMensaje("Error de conexión al guardar la rutina.", true);
    }
  });

  btnSalir?.addEventListener("click", () => {
    localStorage.removeItem("usuario");
    sessionStorage.clear();
  });

  cargarClientes();
});