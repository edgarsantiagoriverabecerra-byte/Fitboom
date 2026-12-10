import { accountController } from "./AccountController.js?v=6"; // Importa la instancia del controlador de cuentas para guardar cambios de perfil

const FOTO_DEFAULT = new URL("../Models/Usuario.php?action=fotoDefault", import.meta.url).href; // Define la ruta de la foto de perfil predeterminada

const CIUDADES_COLOMBIA = [ // Lista predefinida de ciudades disponibles para el selector de residencia
  "Bogotá", // Opción de ciudad Bogotá
  "Medellín", // Opción de ciudad Medellín
  "Cali", // Opción de ciudad Cali
  "Barranquilla", // Opción de ciudad Barranquilla
  "Bucaramanga", // Opción de ciudad Bucaramanga
  "Cartagena", // Opción de ciudad Cartagena
  "Cúcuta", // Opción de ciudad Cúcuta
  "Pereira", // Opción de ciudad Pereira
  "Manizales", // Opción de ciudad Manizales
  "Santa Marta", // Opción de ciudad Santa Marta
  "Ibagué", // Opción de ciudad Ibagué
  "Villavicencio", // Opción de ciudad Villavicencio
  "Armenia", // Opción de ciudad Armenia
  "Neiva", // Opción de ciudad Neiva
  "Pasto", // Opción de ciudad Pasto
  "Montería", // Opción de ciudad Montería
  "Valledupar", // Opción de ciudad Valledupar
  "Popayán", // Opción de ciudad Popayán
  "Otra", // Opción genérica para cualquier otra ciudad
]; // Cierra el arreglo de ciudades

function esc(str = "") { // Escapa caracteres HTML especiales para prevenir inyección XSS en plantillas
  return String(str ?? "") // Convierte el valor recibido a cadena segura
    .replace(/&/g, "&amp;") // Reemplaza el símbolo ampersand por su entidad HTML
    .replace(/</g, "&lt;") // Reemplaza el signo menor que por su entidad HTML
    .replace(/>/g, "&gt;") // Reemplaza el signo mayor que por su entidad HTML
    .replace(/"/g, "&quot;"); // Reemplaza comillas dobles por su entidad HTML
} // Cierra la función esc

function inyectarEstilosFicha() { // Inyecta dinámicamente en el head los estilos CSS del componente Ficha Personal
  if (document.getElementById("fitboom-ficha-styles")) return; // Evita duplicar la etiqueta style si ya fue inyectada
  const style = document.createElement("style"); // Crea una nueva etiqueta <style>
  style.id = "fitboom-ficha-styles"; // Asigna un ID único para identificar los estilos de la ficha
  // Define las reglas CSS del diseño de la tarjeta, cabecera, avatar, botones e inputs de la ficha personal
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
  `; // Finaliza la cadena de estilos CSS de la ficha personal
  document.head.appendChild(style); // Inserta la etiqueta <style> en el <head> del documento
} // Cierra la función inyectarEstilosFicha

/**
 * Monta la tarjeta de "Datos Personales" (estilo Ficha Personal) dentro del contenedor indicado.
 * @param {string|HTMLElement} containerTarget
 * @param {object} perfilInicial
 */
export function montarDatosPersonales(containerTarget, perfilInicial = {}) { // Exporta la función que renderiza e inicializa el widget de datos personales
  inyectarEstilosFicha(); // Garantiza que los estilos CSS de la ficha estén cargados en el documento

  const container = // Resuelve el elemento contenedor en el DOM
    typeof containerTarget === "string" // Comprueba si se pasó un ID en texto
      ? document.getElementById(containerTarget) // Busca el elemento por ID
      : containerTarget; // O usa directamente la referencia HTMLElement recibida
  if (!container) return; // Finaliza si el contenedor no existe en el DOM

  const rolTexto = perfilInicial.rol || "Profesional"; // Obtiene el rol a mostrar o usa "Profesional" por defecto
  const tituloFicha = `Ficha del ${rolTexto}`; // Construye el título principal de la tarjeta según el rol
  const nombresIni = // Determina los nombres iniciales del usuario
    perfilInicial.nombres || // Usa el campo nombres si viene separado
    String(perfilInicial.nombre || "").split(/\s+/)[0] || // Si no, extrae la primera palabra del nombre completo
    ""; // O cadena vacía si no hay nombre
  const apellidosIni = // Determina los apellidos iniciales del usuario
    perfilInicial.apellidos || // Usa el campo apellidos si viene separado
    String(perfilInicial.nombre || "").split(/\s+/).slice(1).join(" ") || // Si no, toma el resto de palabras del nombre completo
    ""; // O cadena vacía
  const nombreCompletoIni = `${nombresIni} ${apellidosIni}`.trim() || "Usuario"; // Compone el nombre completo visible en la cabecera
  const fotoIni = perfilInicial.fotoRuta || FOTO_DEFAULT; // Define la URL inicial de la foto de perfil

  const opcionesCiudades = CIUDADES_COLOMBIA.map( // Genera el HTML de las opciones <option> para el select de ciudades
    (c) => `<option value="${esc(c)}">${esc(c)}</option>` // Escapa y formatea cada ciudad como una etiqueta option
  ).join(""); // Une todas las opciones en una sola cadena HTML

  // Renderiza la estructura HTML completa de la ficha personal (cabecera, avatar, controles de foto y formulario de datos)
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
  `; // Finaliza el renderizado HTML dentro del contenedor

  // Setear selects iniciales
  const selGenero = container.querySelector("#dpGenero"); // Obtiene el selector de género del formulario
  if (selGenero && perfilInicial.genero) { // Si existe el selector y el perfil tiene género guardado
    selGenero.value = perfilInicial.genero; // Preselecciona el valor de género del usuario
  } // Cierra inicialización de género

  const selCiudad = container.querySelector("#dpCiudad"); // Obtiene el selector de ciudad de residencia
  if (selCiudad && perfilInicial.ciudad) { // Si existe el selector y el perfil trae una ciudad registrada
    if (!Array.from(selCiudad.options).some((o) => o.value === perfilInicial.ciudad)) { // Verifica si la ciudad del usuario no está en la lista predefinida
      const opt = document.createElement("option"); // Crea dinámicamente una opción adicional
      opt.value = perfilInicial.ciudad; // Asigna el valor de la ciudad personalizada
      opt.textContent = perfilInicial.ciudad; // Asigna el texto visible de la opción
      selCiudad.appendChild(opt); // Agrega la opción personalizada al selector
    } // Cierra la inserción de ciudad personalizada
    selCiudad.value = perfilInicial.ciudad; // Selecciona la ciudad correspondiente al usuario
  } // Cierra inicialización de ciudad

  const avatarImg = container.querySelector("#dpAvatarImg"); // Referencia a la imagen del avatar
  const inputFoto = container.querySelector("#dpInputFoto"); // Referencia al input file oculto para subir foto
  const btnSubir = container.querySelector("#dpBtnSubirFoto"); // Referencia al botón de subir foto
  const btnQuitar = container.querySelector("#dpBtnQuitarFoto"); // Referencia al botón de quitar foto
  const formDatos = container.querySelector("#dpFormDatos"); // Referencia al formulario de datos personales
  const feedbackBox = container.querySelector("#dpFeedback"); // Referencia al cuadro de alertas de estado
  const nombreDisplay = container.querySelector("#dpNombreDisplay"); // Referencia al encabezado del nombre completo
  const docDisplay = container.querySelector("#dpDocumentoDisplay"); // Referencia al texto del documento en cabecera

  function mostrarMsg(ok, texto) { // Muestra un mensaje temporal de éxito o error en la tarjeta
    feedbackBox.className = `alert ${ok ? "alert-success" : "alert-danger"} py-2 small mb-3`; // Aplica clase Bootstrap verde o roja según resultado
    feedbackBox.textContent = texto; // Inserta el texto del mensaje
    feedbackBox.classList.remove("d-none"); // Hace visible el contenedor de alerta
    setTimeout(() => feedbackBox.classList.add("d-none"), 4500); // Oculta automáticamente la alerta tras 4.5 segundos
  } // Cierra la función mostrarMsg

  // Live preview nombre y documento al escribir
  const inpNom = container.querySelector("#dpNombres"); // Referencia al campo de nombres
  const inpApe = container.querySelector("#dpApellidos"); // Referencia al campo de apellidos
  const inpDoc = container.querySelector("#dpDocumento"); // Referencia al campo de documento

  const actualizarCabeceraLive = () => { // Sincroniza en tiempo real el nombre y documento visibles en la cabecera
    const full = `${inpNom.value.trim()} ${inpApe.value.trim()}`.trim(); // Une los valores actuales de nombres y apellidos
    nombreDisplay.textContent = full || "Usuario"; // Actualiza el nombre mostrado o usa "Usuario" si está vacío
    docDisplay.textContent = inpDoc.value.trim() || "Sin registrar"; // Actualiza el documento mostrado o muestra "Sin registrar"
  }; // Cierra la función actualizarCabeceraLive
  inpNom?.addEventListener("input", actualizarCabeceraLive); // Escucha cambios en el campo de nombres
  inpApe?.addEventListener("input", actualizarCabeceraLive); // Escucha cambios en el campo de apellidos
  inpDoc?.addEventListener("input", actualizarCabeceraLive); // Escucha cambios en el campo de documento

  // Botón "Subir foto de perfil"
  btnSubir?.addEventListener("click", () => inputFoto?.click()); // Abre el selector de archivos del sistema al pulsar el botón

  inputFoto?.addEventListener("change", async () => { // Maneja la selección de una nueva foto de perfil
    const archivo = inputFoto.files?.[0]; // Obtiene el primer archivo seleccionado por el usuario
    if (!archivo) return; // Sale si el usuario canceló la selección

    // Vista previa instantánea
    const reader = new FileReader(); // Crea un lector de archivos local para previsualizar la imagen
    reader.onload = (ev) => { // Define qué hacer cuando el archivo termine de leerse
      avatarImg.src = ev.target.result; // Muestra la imagen seleccionada inmediatamente en el avatar
    }; // Cierra el manejador onload
    reader.readAsDataURL(archivo); // Lee el archivo como Data URL en base64

    // Subir inmediatamente al servidor
    const res = await accountController.actualizarPerfil({ // Envía la nueva foto junto con los nombres actuales al backend
      nombres: inpNom.value.trim(), // Envía el valor actual de nombres
      apellidos: inpApe.value.trim(), // Envía el valor actual de apellidos
      fotoArchivo: archivo, // Adjunta el archivo de imagen seleccionado
    }); // Cierra la llamada a actualizarPerfil
    if (res.ok) { // Si la subida fue exitosa
      if (res.fotoRuta) avatarImg.src = res.fotoRuta; // Actualiza la imagen con la ruta definitiva devuelta por el servidor
      mostrarMsg(true, "Foto de perfil actualizada correctamente."); // Muestra confirmación de éxito
    } else { // Si ocurrió un error al subir
      mostrarMsg(false, res.message || "No se pudo subir la foto de perfil."); // Muestra el mensaje de error
    } // Cierra validación de subida
  }); // Cierra el listener change del inputFoto

  // Botón "Quitar foto"
  btnQuitar?.addEventListener("click", async () => { // Maneja la eliminación de la foto de perfil actual
    const res = await accountController.actualizarPerfil({ // Solicita al backend quitar la foto del usuario
      nombres: inpNom.value.trim(), // Mantiene los nombres actuales
      apellidos: inpApe.value.trim(), // Mantiene los apellidos actuales
      quitarFoto: true, // Indica al backend que debe eliminar la foto personalizada
    }); // Cierra la llamada a actualizarPerfil
    if (res.ok) { // Si se eliminó correctamente
      avatarImg.src = FOTO_DEFAULT; // Restaura visualmente el avatar a la imagen por defecto
      inputFoto.value = ""; // Limpia el valor del input de archivo
      mostrarMsg(true, "Foto de perfil eliminada."); // Informa al usuario que la foto fue eliminada
    } else { // Si hubo un problema al eliminar
      mostrarMsg(false, res.message || "No se pudo quitar la foto."); // Muestra mensaje de error
    } // Cierra validación de borrado
  }); // Cierra el listener click de btnQuitar

  // Guardar todos los datos personales
  formDatos?.addEventListener("submit", async (e) => { // Maneja el envío del formulario para guardar todos los datos personales
    e.preventDefault(); // Evita la recarga de la página al enviar el formulario
    const btnGuardar = container.querySelector("#dpBtnGuardar"); // Obtiene referencia al botón de guardar cambios
    btnGuardar.disabled = true; // Deshabilita el botón mientras se procesa la petición para evitar envíos duplicados

    const res = await accountController.actualizarPerfil({ // Envía todos los campos del formulario al controlador de cuentas
      nombres: inpNom.value.trim(), // Nombres ingresados
      apellidos: inpApe.value.trim(), // Apellidos ingresados
      documento: inpDoc.value.trim(), // Documento de identidad ingresado
      fechaNacimiento: container.querySelector("#dpFechaNac").value, // Fecha de nacimiento seleccionada
      genero: selGenero.value, // Género seleccionado
      ciudad: selCiudad.value, // Ciudad de residencia seleccionada
      direccion: container.querySelector("#dpDireccion").value.trim(), // Dirección recortada
      telefono: container.querySelector("#dpTelefono").value.trim(), // Teléfono recortado
      correo: container.querySelector("#dpCorreo").value.trim(), // Correo electrónico recortado
    }); // Cierra la llamada a actualizarPerfil

    btnGuardar.disabled = false; // Vuelve a habilitar el botón una vez recibida la respuesta
    actualizarCabeceraLive(); // Asegura que la cabecera refleje exactamente los datos guardados
    mostrarMsg(res.ok, res.message || (res.ok ? "Datos personales guardados." : "Error al guardar.")); // Muestra la alerta con el resultado final
  }); // Cierra el listener submit del formulario
} // Cierra la función montarDatosPersonales
