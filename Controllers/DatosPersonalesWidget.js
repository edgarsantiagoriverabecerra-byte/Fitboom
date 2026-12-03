import { accountController } from "./AccountController.js?v=6";

const FOTO_DEFAULT = new URL("../Models/Usuario.php?action=fotoDefault", import.meta.url).href;

const CIUDADES_COLOMBIA = [
  "Bogotá",
  "Medellín",
  "Cali",
  "Barranquilla",
  "Bucaramanga",
  "Cartagena",
  "Cúcuta",
  "Pereira",
  "Manizales",
  "Santa Marta",
  "Ibagué",
  "Villavicencio",
  "Armenia",
  "Neiva",
  "Pasto",
  "Montería",
  "Valledupar",
  "Popayán",
  "Otra",
];

function esc(str = "") {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function inyectarEstilosFicha() {
  if (document.getElementById("fitboom-ficha-styles")) return;
  const style = document.createElement("style");
  style.id = "fitboom-ficha-styles";
  style.textContent = `
    .ficha-card {
      background-color: #18181b;
      border: 1px solid #3f3f46;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
    }
    .ficha-header {
      background: linear-gradient(90deg, #1a240c 0%, #141910 60%, #18181b 100%);
      border-bottom: 2px solid #ADFF2F;
      padding: 1rem 1.75rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .ficha-header-title {
      font-size: 1.15rem;
      font-weight: 700;
      color: #ffffff;
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }
    .ficha-role-pill {
      background-color: rgba(173, 255, 47, 0.14);
      border: 1px solid rgba(173, 255, 47, 0.45);
      color: #ADFF2F;
      font-size: 0.8rem;
      font-weight: 700;
      padding: 0.35rem 1rem;
      border-radius: 999px;
    }
    .ficha-body {
      padding: 1.75rem;
    }
    .ficha-profile-row {
      display: flex;
      align-items: center;
      gap: 1.5rem;
      flex-wrap: wrap;
      padding-bottom: 1.5rem;
      border-bottom: 1px solid #27272a;
      margin-bottom: 1.5rem;
    }
    .ficha-avatar {
      width: 98px;
      height: 98px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #ADFF2F;
      box-shadow: 0 0 18px rgba(173, 255, 47, 0.22);
      flex-shrink: 0;
      background-color: #111114;
    }
    .ficha-identity {
      flex: 1 1 280px;
      min-width: 0;
    }
    .ficha-fullname {
      font-size: 1.55rem;
      font-weight: 800;
      color: #ffffff;
      margin: 0 0 4px 0;
      line-height: 1.2;
    }
    .ficha-doc-sub {
      font-size: 0.9rem;
      color: #a1a1aa;
      margin-bottom: 14px;
    }
    .ficha-doc-sub strong {
      color: #ffffff;
      font-weight: 700;
    }
    .ficha-photo-actions {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      align-items: center;
    }
    .btn-ficha-upload {
      background-color: #ADFF2F;
      color: #09090b;
      border: none;
      border-radius: 10px;
      padding: 0.62rem 1.35rem;
      font-weight: 700;
      font-size: 0.9rem;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      transition: background-color 0.18s ease, transform 0.1s ease;
    }
    .btn-ficha-upload:hover {
      background-color: #9be626;
      color: #09090b;
    }
    .btn-ficha-remove {
      background-color: #111114;
      color: #d4d4d8;
      border: 1px solid #3f3f46;
      border-radius: 10px;
      padding: 0.62rem 1.35rem;
      font-weight: 600;
      font-size: 0.9rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      flex: 1 1 220px;
      max-width: 420px;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .btn-ficha-remove:hover {
      border-color: #ef4444;
      color: #f87171;
      background-color: rgba(239, 68, 68, 0.08);
    }
    .ficha-label {
      font-size: 0.74rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      color: #a1a1aa;
      margin-bottom: 6px;
      display: block;
    }
    .ficha-input, .ficha-select {
      background-color: #111114 !important;
      color: #ffffff !important;
      border: 1px solid #3f3f46 !important;
      border-radius: 10px !important;
      padding: 0.68rem 0.95rem !important;
      font-size: 0.94rem !important;
    }
    .ficha-input:focus, .ficha-select:focus {
      border-color: #ADFF2F !important;
      box-shadow: 0 0 0 2px rgba(173, 255, 47, 0.18) !important;
    }
    .ficha-input::placeholder {
      color: #71717a;
    }
  `;
  document.head.appendChild(style);
}

/**
 * Monta la tarjeta de "Datos Personales" (estilo Ficha Personal) dentro del contenedor indicado.
 * @param {string|HTMLElement} containerTarget
 * @param {object} perfilInicial
 */
export function montarDatosPersonales(containerTarget, perfilInicial = {}) {
  inyectarEstilosFicha();

  const container =
    typeof containerTarget === "string"
      ? document.getElementById(containerTarget)
      : containerTarget;
  if (!container) return;

  const rolTexto = perfilInicial.rol || "Profesional";
  const tituloFicha = `Ficha del ${rolTexto}`;
  const nombresIni =
    perfilInicial.nombres ||
    String(perfilInicial.nombre || "").split(/\s+/)[0] ||
    "";
  const apellidosIni =
    perfilInicial.apellidos ||
    String(perfilInicial.nombre || "").split(/\s+/).slice(1).join(" ") ||
    "";
  const nombreCompletoIni = `${nombresIni} ${apellidosIni}`.trim() || "Usuario";
  const fotoIni = perfilInicial.fotoRuta || FOTO_DEFAULT;

  const opcionesCiudades = CIUDADES_COLOMBIA.map(
    (c) => `<option value="${esc(c)}">${esc(c)}</option>`
  ).join("");

  container.innerHTML = `
    <div class="ficha-card">
      <div class="ficha-header">
        <h5 class="ficha-header-title">
          <i class="bi bi-person-vcard-fill text-neon"></i>
          <span id="dpTituloFicha">${esc(tituloFicha)}</span>
        </h5>
        <span class="ficha-role-pill" id="dpRolBadge">${esc(rolTexto)}</span>
      </div>

      <div class="ficha-body">
        <div id="dpFeedback" class="alert d-none py-2 small mb-3"></div>

        <!-- Cabecera con Avatar, Nombre, Documento y Botones de Foto -->
        <div class="ficha-profile-row">
          <img id="dpAvatarImg"
               src="${esc(fotoIni)}"
               onerror="this.onerror=null;this.src='${FOTO_DEFAULT}';"
               alt="Foto de perfil"
               class="ficha-avatar" />

          <div class="ficha-identity">
            <h4 class="ficha-fullname" id="dpNombreDisplay">${esc(nombreCompletoIni)}</h4>
            <div class="ficha-doc-sub">
              Documento de Identidad: <strong id="dpDocumentoDisplay">${esc(perfilInicial.documento || "Sin registrar")}</strong>
            </div>

            <div class="ficha-photo-actions">
              <input type="file" id="dpInputFoto" accept="image/*" class="d-none" />
              <button type="button" id="dpBtnSubirFoto" class="btn-ficha-upload">
                <i class="bi bi-camera"></i>
                <span>Subir foto de perfil</span>
              </button>
              <button type="button" id="dpBtnQuitarFoto" class="btn-ficha-remove">
                <i class="bi bi-trash3"></i>
                <span>Quitar foto</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Formulario 2 columnas -->
        <form id="dpFormDatos">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="dpNombres" class="ficha-label">Nombres</label>
              <input type="text" id="dpNombres" class="form-control ficha-input" value="${esc(nombresIni)}" required placeholder="Tus nombres" />
            </div>
            <div class="col-md-6">
              <label for="dpApellidos" class="ficha-label">Apellidos</label>
              <input type="text" id="dpApellidos" class="form-control ficha-input" value="${esc(apellidosIni)}" placeholder="Tus apellidos" />
            </div>

            <div class="col-md-6">
              <label for="dpFechaNac" class="ficha-label">Fecha de nacimiento</label>
              <input type="date" id="dpFechaNac" class="form-control ficha-input" value="${esc(perfilInicial.fechaNacimiento || "")}" />
            </div>
            <div class="col-md-6">
              <label for="dpGenero" class="ficha-label">Género</label>
              <select id="dpGenero" class="form-select ficha-select">
                <option value="">Selecciona...</option>
                <option value="Femenino">Femenino</option>
                <option value="Masculino">Masculino</option>
                <option value="Otro">Otro</option>
              </select>
            </div>

            <div class="col-md-6">
              <label for="dpCiudad" class="ficha-label">Ciudad de residencia</label>
              <select id="dpCiudad" class="form-select ficha-select">
                <option value="">Selecciona una ciudad...</option>
                ${opcionesCiudades}
              </select>
            </div>
            <div class="col-md-6">
              <label for="dpDireccion" class="ficha-label">Dirección de residencia</label>
              <input type="text" id="dpDireccion" class="form-control ficha-input" value="${esc(perfilInicial.direccion || "")}" placeholder="Ej. Av. Las Américas # 42-27" />
            </div>

            <div class="col-md-6">
              <label for="dpTelefono" class="ficha-label">Teléfono / Celular</label>
              <input type="tel" id="dpTelefono" class="form-control ficha-input" value="${esc(perfilInicial.telefono || "")}" placeholder="Ej. 300 000 0000" />
            </div>
            <div class="col-md-6">
              <label for="dpCorreo" class="ficha-label">Correo electrónico</label>
              <input type="email" id="dpCorreo" class="form-control ficha-input" value="${esc(perfilInicial.correo || "")}" required />
            </div>

            <div class="col-md-6">
              <label for="dpDocumento" class="ficha-label">Documento de identidad</label>
              <input type="text" id="dpDocumento" class="form-control ficha-input" value="${esc(perfilInicial.documento || "")}" placeholder="Número de documento" />
            </div>
          </div>

          <div class="d-flex justify-content-end mt-4 pt-3 border-top border-secondary border-opacity-25">
            <button type="submit" id="dpBtnGuardar" class="btn-ficha-upload px-4">
              <i class="bi bi-check2-circle"></i>
              <span>Guardar Cambios</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  `;

  // Setear selects iniciales
  const selGenero = container.querySelector("#dpGenero");
  if (selGenero && perfilInicial.genero) {
    selGenero.value = perfilInicial.genero;
  }

  const selCiudad = container.querySelector("#dpCiudad");
  if (selCiudad && perfilInicial.ciudad) {
    if (!Array.from(selCiudad.options).some((o) => o.value === perfilInicial.ciudad)) {
      const opt = document.createElement("option");
      opt.value = perfilInicial.ciudad;
      opt.textContent = perfilInicial.ciudad;
      selCiudad.appendChild(opt);
    }
    selCiudad.value = perfilInicial.ciudad;
  }

  const avatarImg = container.querySelector("#dpAvatarImg");
  const inputFoto = container.querySelector("#dpInputFoto");
  const btnSubir = container.querySelector("#dpBtnSubirFoto");
  const btnQuitar = container.querySelector("#dpBtnQuitarFoto");
  const formDatos = container.querySelector("#dpFormDatos");
  const feedbackBox = container.querySelector("#dpFeedback");
  const nombreDisplay = container.querySelector("#dpNombreDisplay");
  const docDisplay = container.querySelector("#dpDocumentoDisplay");

  function mostrarMsg(ok, texto) {
    feedbackBox.className = `alert ${ok ? "alert-success" : "alert-danger"} py-2 small mb-3`;
    feedbackBox.textContent = texto;
    feedbackBox.classList.remove("d-none");
    setTimeout(() => feedbackBox.classList.add("d-none"), 4500);
  }

  // Live preview nombre y documento al escribir
  const inpNom = container.querySelector("#dpNombres");
  const inpApe = container.querySelector("#dpApellidos");
  const inpDoc = container.querySelector("#dpDocumento");

  const actualizarCabeceraLive = () => {
    const full = `${inpNom.value.trim()} ${inpApe.value.trim()}`.trim();
    nombreDisplay.textContent = full || "Usuario";
    docDisplay.textContent = inpDoc.value.trim() || "Sin registrar";
  };
  inpNom?.addEventListener("input", actualizarCabeceraLive);
  inpApe?.addEventListener("input", actualizarCabeceraLive);
  inpDoc?.addEventListener("input", actualizarCabeceraLive);

  // Botón "Subir foto de perfil"
  btnSubir?.addEventListener("click", () => inputFoto?.click());

  inputFoto?.addEventListener("change", async () => {
    const archivo = inputFoto.files?.[0];
    if (!archivo) return;

    // Vista previa instantánea
    const reader = new FileReader();
    reader.onload = (ev) => {
      avatarImg.src = ev.target.result;
    };
    reader.readAsDataURL(archivo);

    // Subir inmediatamente al servidor
    const res = await accountController.actualizarPerfil({
      nombres: inpNom.value.trim(),
      apellidos: inpApe.value.trim(),
      fotoArchivo: archivo,
    });
    if (res.ok) {
      if (res.fotoRuta) avatarImg.src = res.fotoRuta;
      mostrarMsg(true, "Foto de perfil actualizada correctamente.");
    } else {
      mostrarMsg(false, res.message || "No se pudo subir la foto de perfil.");
    }
  });

  // Botón "Quitar foto"
  btnQuitar?.addEventListener("click", async () => {
    const res = await accountController.actualizarPerfil({
      nombres: inpNom.value.trim(),
      apellidos: inpApe.value.trim(),
      quitarFoto: true,
    });
    if (res.ok) {
      avatarImg.src = FOTO_DEFAULT;
      inputFoto.value = "";
      mostrarMsg(true, "Foto de perfil eliminada.");
    } else {
      mostrarMsg(false, res.message || "No se pudo quitar la foto.");
    }
  });

  // Guardar todos los datos personales
  formDatos?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const btnGuardar = container.querySelector("#dpBtnGuardar");
    btnGuardar.disabled = true;

    const res = await accountController.actualizarPerfil({
      nombres: inpNom.value.trim(),
      apellidos: inpApe.value.trim(),
      documento: inpDoc.value.trim(),
      fechaNacimiento: container.querySelector("#dpFechaNac").value,
      genero: selGenero.value,
      ciudad: selCiudad.value,
      direccion: container.querySelector("#dpDireccion").value.trim(),
      telefono: container.querySelector("#dpTelefono").value.trim(),
      correo: container.querySelector("#dpCorreo").value.trim(),
    });

    btnGuardar.disabled = false;
    actualizarCabeceraLive();
    mostrarMsg(res.ok, res.message || (res.ok ? "Datos personales guardados." : "Error al guardar."));
  });
}
