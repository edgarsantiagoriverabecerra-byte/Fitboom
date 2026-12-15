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
              <input type="file" id="dpInputFoto" accept="image