const API_BASE = new URL("../Models/Usuario.php", import.meta.url).href; // Define la URL base del modelo PHP de usuarios
const FOTO_POR_DEFECTO = new URL("../Models/Usuario.php?action=fotoDefault", import.meta.url).href; // Define la URL de la imagen de perfil predeterminada

export class AccountController { // Exporta la clase controladora para registro, autenticación y gestión de cuenta
  constructor(apiUrl = API_BASE) { // Inicializa el controlador con la URL base de la API
    this.apiUrl = apiUrl; // Almacena la URL de la API en la instancia
  } // Cierra el constructor

  // Normaliza correo y contraseña sin importar el nombre del input en el formulario
  extraerCredenciales(payload = {}) { // Extrae correo y contraseña aceptando distintas variantes de nombres de campos
    const correoFinal = ( // Obtiene el correo desde la primera propiedad definida
      payload.correo ?? // Intenta leer la propiedad "correo"
      payload.email ?? // Si no existe, intenta leer "email"
      payload.Email ?? // Si no existe, intenta leer "Email"
      "" // Usa cadena vacía si ninguna propiedad fue enviada
    ).trim(); // Elimina espacios en blanco al inicio y al final del correo

    const contrasenaFinal = ( // Obtiene la contraseña desde la primera propiedad definida
      payload.contrasena ?? // Intenta leer la propiedad "contrasena"
      payload.password ?? // Si no existe, intenta leer "password"
      payload.Password ?? // Si no existe, intenta leer "Password"
      "" // Usa cadena vacía por defecto
    ); // Cierra la asignación de contraseña

    return { correoFinal, contrasenaFinal }; // Retorna las credenciales normalizadas
  } // Cierra el método extraerCredenciales

  // Determina la ruta de destino según el rol del usuario
  resolverRutaPorRol(rol = "") { // Devuelve la URL de la vista inicial correspondiente al rol del usuario
    const rolNormalizado = String(rol ?? "").toLowerCase().trim(); // Convierte el rol a texto en minúsculas sin espacios externos

    if (rolNormalizado.includes("admin") || rolNormalizado === "1") { // Comprueba si el usuario es administrador
      return new URL("../Views/Admin/Index.html", import.meta.url).href; // Retorna la ruta del panel de administrador
    } // Cierra verificación de rol admin
    if (rolNormalizado.includes("entrenador")) { // Comprueba si el usuario es entrenador
      return new URL("../Views/Entrenador/Index.html", import.meta.url).href; // Retorna la ruta del panel de entrenador
    } // Cierra verificación de rol entrenador
    if (rolNormalizado.includes("nutricion")) { // Comprueba si el usuario es nutricionista
      return new URL("../Views/Nutricionista/Index.html", import.meta.url).href; // Retorna la ruta del panel de nutricionista
    } // Cierra verificación de rol nutricionista
    if (rolNormalizado.includes("cliente") || rolNormalizado.includes("usuario") || rolNormalizado === "2" || rolNormalizado === "") { // Comprueba si corresponde a cliente o rol por defecto
      return new URL("../Views/Cliente/Index.html", import.meta.url).href; // Retorna la ruta del panel de cliente
    } // Cierra verificación de rol cliente

    return new URL("../Views/Cliente/Index.html", import.meta.url).href; // Como respaldo redirige siempre al panel de cliente
  } // Cierra el método resolverRutaPorRol

  // REGISTRO
  async registrar(payload = {}) { // Valida los datos del formulario y registra un nuevo usuario en el backend
    const nombre = (payload.nombre ?? "").trim(); // Extrae y limpia el nombre
    const apellido = (payload.apellido ?? "").trim(); // Extrae y limpia el apellido
    const correo = (payload.correo ?? payload.email ?? "").trim(); // Extrae y limpia el correo electrónico
    const password = payload.password ?? payload.contrasena ?? ""; // Obtiene la contraseña sin recortar caracteres válidos
    const password_confirmation = // Obtiene la confirmación de contraseña
      payload.password_confirmation ?? payload.confirmarContrasena ?? password; // Usa la confirmación explícita o la misma contraseña si no aplica
    const telefono = (payload.telefono ?? "").trim(); // Extrae y limpia el teléfono
    const documento = (payload.documento ?? "").trim(); // Extrae y limpia el documento de identidad
    const fechaNacimiento = (payload.fechaNacimiento ?? "").trim(); // Extrae y limpia la fecha de nacimiento
    const genero = (payload.genero ?? "").trim(); // Extrae y limpia el género
    const ciudad = (payload.ciudad ?? "").trim(); // Extrae y limpia la ciudad
    const direccion = (payload.direccion ?? "").trim(); // Extrae y limpia la dirección
    const objetivo = (payload.objetivo ?? "").trim(); // Extrae y limpia el objetivo fitness
    const plan = (payload.plan ?? "").trim(); // Extrae y limpia el plan seleccionado
    const programa = (payload.programa ?? "").trim(); // Extrae y limpia el programa elegido
    const mensaje = (payload.mensaje ?? "").trim(); // Extrae y limpia el mensaje opcional
    const origen = (payload.origen ?? "registro").trim(); // Define el origen del registro con valor por defecto "registro"

    if (!nombre || !correo || !password) { // Valida que los campos mínimos obligatorios estén presentes
      return { // Retorna error de validación
        ok: false, // Indica que el registro no procede
        message: "Por favor completa nombre, correo y contraseña.", // Mensaje de campos requeridos
      }; // Cierra objeto de retorno
    } // Cierra validación de campos obligatorios

    if (password !== password_confirmation) { // Comprueba que ambas contraseñas coincidan exactamente
      return { // Retorna error de coincidencia
        ok: false, // Indica fallo de validación
        message: "Las contraseñas no coinciden.", // Mensaje explicativo al usuario
      }; // Cierra objeto de retorno
    } // Cierra validación de confirmación de contraseña

    try { // Inicia bloque try para enviar la solicitud de registro
      const response = await fetch(`${this.apiUrl}?action=registro`, { // Ejecuta petición POST a la acción registro
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Indica formato JSON en el cuerpo
        credentials: "include", // Incluye cookies de sesión
        body: JSON.stringify({ // Serializa todos los campos del nuevo usuario a JSON
          nombre, // Nombre del usuario
          apellido, // Apellido del usuario
          correo, // Correo electrónico
          password, // Contraseña elegida
          password_confirmation, // Confirmación de la contraseña
          telefono, // Teléfono de contacto
          documento, // Número de documento
          fechaNacimiento, // Fecha de nacimiento
          genero, // Género seleccionado
          ciudad, // Ciudad de residencia
          direccion, // Dirección de residencia
          objetivo, // Objetivo personal
          plan, // Plan seleccionado
          programa, // Programa solicitado
          mensaje, // Comentario o mensaje adicional
          origen, // Origen del formulario
        }), // Cierra JSON.stringify
      }); // Cierra la llamada a fetch

      const data = await response.json(); // Parsea la respuesta del backend a JSON

      if (!response.ok || !data.ok) { // Evalúa si el servidor rechazó el registro
        return { // Retorna objeto indicando el error
          ok: false, // Registro fallido
          message: data.message || "No se pudo completar el registro.", // Mensaje devuelto por el servidor o predeterminado
        }; // Cierra objeto de error
      } // Cierra validación de respuesta

      if (data.usuario) { // Si el backend devolvió los datos del usuario creado
        sessionStorage.setItem("UsuarioId", String(data.usuario.id ?? "")); // Guarda el ID de usuario en sesión
        sessionStorage.setItem("UsuarioNombre", data.usuario.nombre || nombre); // Guarda el nombre en sesión
        sessionStorage.setItem("UsuarioRol", data.usuario.rol || "Cliente"); // Guarda el rol en sesión
      } // Cierra guardado de datos de usuario
      if (plan) { // Si se especificó un plan durante el registro
        sessionStorage.setItem("UsuarioPlan", plan); // Guarda el plan seleccionado en sessionStorage
      } // Cierra guardado de plan

      return { // Retorna el resultado exitoso del registro
        ok: true, // Registro completado
        usuario: data.usuario ?? null, // Objeto de usuario registrado o null
        redirectUrl: data.redirectUrl || "/Views/Cliente/Index.html", // Ruta de redirección post-registro
        message: data.message || "Registro exitoso.", // Mensaje de confirmación
      }; // Cierra el objeto de retorno
    } catch (error) { // Captura errores de red o parseo JSON
      return { // Retorna respuesta de error de conexión
        ok: false, // Operación fallida
        message: "Error de conexión al intentar registrar el usuario.", // Mensaje de error de conexión
      }; // Cierra objeto de error
    } // Cierra bloque try/catch
  } // Cierra el método registrar

  // LOGIN
  async login(payload = {}) { // Autentica al usuario con correo y contraseña y configura su sesión local
    const { correoFinal, contrasenaFinal } = this.extraerCredenciales(payload); // Normaliza los campos de correo y contraseña

    if (!correoFinal || !contrasenaFinal) { // Verifica que ambos campos hayan sido diligenciados
      return { // Retorna error por credenciales vacías
        ok: false, // Inicio de sesión fallido
        redirectUrl: "/Views/Home/Index.html", // Ruta de retorno al inicio
        message: "Por favor ingresa tanto el correo como la contraseña.", // Mensaje solicitando completar ambos datos
      }; // Cierra objeto de error
    } // Cierra validación de credenciales vacías

    try { // Inicia bloque try para autenticar contra el servidor
      const response = await fetch(`${this.apiUrl}?action=login`, { // Envía petición POST a la acción login
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define encabezado JSON
        credentials: "include", // Envía y recibe cookies de sesión
        body: JSON.stringify({ // Serializa las credenciales normalizadas
          correo: correoFinal, // Correo electrónico ingresado
          contrasena: contrasenaFinal, // Contraseña ingresada
        }), // Cierra JSON.stringify
      }); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta HTTP a objeto JSON

      if (!response.ok || !data.ok || !data.usuario) { // Verifica si la autenticación falló
        return { // Retorna respuesta de credenciales inválidas
          ok: false, // Login fallido
          redirectUrl: "/Views/Home/Index.html", // Ruta de retorno al Home
          message: // Selecciona el mensaje de error a mostrar
            data.message || // Usa el mensaje del servidor si existe
            "Usuario o contraseña incorrectos. No registrado en FITBOOM.", // Mensaje por defecto si el servidor no envió uno
        }; // Cierra objeto de error
      } // Cierra validación de login

      const usuario = { // Construye el objeto de usuario autenticado con respaldos seguros
        id: data.usuario.id, // ID del usuario autenticado
        nombre: data.usuario.nombre || "Usuario", // Nombre o etiqueta genérica
        rol: data.usuario.rol || "Cliente", // Rol o "Cliente" por defecto
        foto: data.usuario.fotoRuta || FOTO_POR_DEFECTO, // Foto del usuario o imagen por defecto
      }; // Cierra objeto usuario

      const destino = this.resolverRutaPorRol(usuario.rol); // Determina la vista correspondiente al rol del usuario
      if (!destino) { // Valida que exista una ruta de destino válida
        return { // Retorna error de rol inválido
          ok: false, // Login no autorizado
          redirectUrl: "/Views/Home/Index.html", // Ruta de retorno al inicio
          message: "El usuario no tiene un rol válido asignado.", // Mensaje de rol inválido
        }; // Cierra objeto de error
      } // Cierra validación de destino

      sessionStorage.setItem("UsuarioId", String(usuario.id)); // Guarda el ID del usuario en sessionStorage
      sessionStorage.setItem("UsuarioNombre", usuario.nombre); // Guarda el nombre del usuario en sessionStorage
      sessionStorage.setItem("UsuarioRol", usuario.rol); // Guarda el rol del usuario en sessionStorage
      sessionStorage.setItem("UsuarioFoto", usuario.foto); // Guarda la foto del usuario en sessionStorage

      return { // Retorna respuesta exitosa de autenticación
        ok: true, // Login exitoso
        usuario, // Objeto con los datos básicos del usuario
        redirectUrl: destino, // URL del panel correspondiente a su rol
        message: "Inicio de sesión exitoso.", // Mensaje de bienvenida
      }; // Cierra objeto de retorno
    } catch (error) { // Captura fallos de red o servidor inaccesible
      return { // Retorna error de conexión
        ok: false, // Login fallido
        redirectUrl: "/Views/Home/Index.html", // Ruta de retorno
        message: "Error de conexión al intentar iniciar sesión.", // Mensaje de error de red
      }; // Cierra objeto de error
    } // Cierra bloque try/catch
  } // Cierra el método login

  // VER PERFIL (GET)
  async obtenerPerfil() { // Solicita al backend los datos completos del perfil del usuario autenticado
    try { // Inicia bloque de manejo de errores
      const response = await fetch(`${this.apiUrl}?action=perfil`, { // Realiza petición GET a la acción perfil
        method: "GET", // Método HTTP GET
        credentials: "include", // Envía cookies de sesión
      }); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta del servidor a JSON

      if (!response.ok || !data.ok || !data.perfil) { // Verifica si la sesión no es válida o no se obtuvo el perfil
        return { // Retorna error con redirección al inicio
          ok: false, // Consulta fallida
          redirectUrl: "/Views/Home/Index.html", // Ruta de redirección cuando no hay sesión
          message: data.message || "Sesión no iniciada.", // Mensaje explicativo
        }; // Cierra objeto de error
      } // Cierra validación de perfil

      const perfil = { // Normaliza todos los campos del perfil recibido con valores por defecto
        id: data.perfil.id, // ID único del usuario
        nombre: data.perfil.nombre || "Usuario", // Nombre completo o respaldo
        nombres: data.perfil.nombres || "", // Nombres del usuario
        apellidos: data.perfil.apellidos || "", // Apellidos del usuario
        correo: data.perfil.correo || "", // Correo electrónico
        rol: data.perfil.rol || "Cliente", // Rol del usuario
        documento: data.perfil.documento || "", // Documento de identidad
        fechaNacimiento: data.perfil.fechaNacimiento || "", // Fecha de nacimiento
        genero: data.perfil.genero || "", // Género
        ciudad: data.perfil.ciudad || "", // Ciudad de residencia
        direccion: data.perfil.direccion || "", // Dirección física
        telefono: data.perfil.telefono || "", // Teléfono o celular
        fotoRuta: data.perfil.fotoRuta || FOTO_POR_DEFECTO, // URL de foto de perfil o imagen por defecto
        tieneFotoPersonalizada: Boolean(data.perfil.fotoRuta), // Bandera que indica si tiene foto propia cargada
        restriccionesAlimenticias: data.perfil.restriccionesAlimenticias || "", // Restricciones alimenticias registradas
        restriccionesFisicas: data.perfil.restriccionesFisicas || "", // Restricciones físicas registradas
      }; // Cierra el objeto perfil

      return { ok: true, perfil }; // Retorna éxito junto con el objeto perfil normalizado
    } catch (error) { // Captura errores de red o parseo
      return { // Retorna fallo de consulta
        ok: false, // Operación fallida
        redirectUrl: "/Views/Home/Index.html", // Ruta de redirección de respaldo
        message: "No se pudo obtener el perfil del usuario.", // Mensaje de error
      }; // Cierra objeto de error
    } // Cierra bloque try/catch
  } // Cierra el método obtenerPerfil

  // EDITAR PERFIL + SUBIR / QUITAR FOTO (POST)
  async actualizarPerfil({ // Actualiza los datos personales y/o la foto de perfil mediante FormData
    nombre, // Nombre completo opcional
    nombres, // Nombres del usuario
    apellidos, // Apellidos del usuario
    documento, // Número de documento
    fechaNacimiento, // Fecha de nacimiento
    genero, // Género
    ciudad, // Ciudad de residencia
    direccion, // Dirección
    telefono, // Teléfono
    correo, // Correo electrónico
    restriccionesAlimenticias, // Restricciones alimenticias
    restriccionesFisicas, // Restricciones físicas
    fotoArchivo, // Objeto File con la nueva foto de perfil
    quitarFoto = false, // Bandera para eliminar la foto actual y volver a la predeterminada
  }) { // Abre el cuerpo del método actualizarPerfil
    const formData = new FormData(); // Crea un contenedor FormData para soportar campos de texto y archivos
    if (nombre !== undefined) formData.append("nombre", (nombre ?? "").trim()); // Adjunta nombre si fue provisto
    if (nombres !== undefined) formData.append("nombres", (nombres ?? "").trim()); // Adjunta nombres si fue provisto
    if (apellidos !== undefined) formData.append("apellidos", (apellidos ?? "").trim()); // Adjunta apellidos si fue provisto
    if (documento !== undefined) formData.append("documento", (documento ?? "").trim()); // Adjunta documento si fue provisto
    if (fechaNacimiento !== undefined) formData.append("fechaNacimiento", (fechaNacimiento ?? "").trim()); // Adjunta fechaNacimiento si fue provista
    if (genero !== undefined) formData.append("genero", (genero ?? "").trim()); // Adjunta género si fue provisto
    if (ciudad !== undefined) formData.append("ciudad", (ciudad ?? "").trim()); // Adjunta ciudad si fue provista
    if (direccion !== undefined) formData.append("direccion", (direccion ?? "").trim()); // Adjunta dirección si fue provista
    if (telefono !== undefined) formData.append("telefono", (telefono ?? "").trim()); // Adjunta teléfono si fue provisto
    if (correo !== undefined) formData.append("correo", (correo ?? "").trim()); // Adjunta correo si fue provisto
    if (restriccionesAlimenticias !== undefined) { // Verifica si se enviaron restricciones alimenticias
      formData.append("restriccionesAlimenticias", restriccionesAlimenticias ?? ""); // Adjunta restricciones alimenticias al FormData
    } // Cierra condición de restricciones alimenticias
    if (restriccionesFisicas !== undefined) { // Verifica si se enviaron restricciones físicas
      formData.append("restriccionesFisicas", restriccionesFisicas ?? ""); // Adjunta restricciones físicas al FormData
    } // Cierra condición de restricciones físicas
    if (quitarFoto) { // Si el usuario solicitó quitar su foto actual
      formData.append("quitarFoto", "1"); // Envía bandera "1" para indicar borrado de foto en el backend
    } // Cierra condición quitarFoto

    if (fotoArchivo && fotoArchivo.size > 0) { // Si se seleccionó un archivo de imagen no vacío
      formData.append("fotoArchivo", fotoArchivo); // Adjunta el archivo binario de la foto al FormData
    } // Cierra condición fotoArchivo

    try { // Inicia bloque try para enviar el formulario multipart
      const response = await fetch(`${this.apiUrl}?action=perfil`, { // Realiza petición POST a la acción perfil
        method: "POST", // Método HTTP POST
        credentials: "include", // Incluye cookies de sesión
        body: formData, // Envía el FormData directamente para que el navegador establezca el boundary multipart
      }); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta del servidor a JSON

      if (!response.ok || !data.ok) { // Evalúa si el servidor devolvió un error
        return { // Retorna respuesta de fallo
          ok: false, // Actualización fallida
          message: data.message || "No se pudo actualizar el perfil.", // Mensaje de error del servidor o por defecto
        }; // Cierra objeto de error
      } // Cierra validación de error

      const nombreActualizado = // Calcula el nombre completo actualizado para guardarlo en sesión
        `${(nombres ?? "").trim()} ${(apellidos ?? "").trim()}`.trim() || // Combina nombres y apellidos si están presentes
        nombre?.trim() || // Si no, usa el campo nombre
        "Usuario"; // Respaldo genérico
      sessionStorage.setItem("UsuarioNombre", nombreActualizado); // Sincroniza el nombre en sessionStorage

      if (quitarFoto) { // Si se eliminó la foto de perfil
        sessionStorage.setItem("UsuarioFoto", FOTO_POR_DEFECTO); // Restaura la foto por defecto en sessionStorage
      } else if (data.fotoRuta) { // Si el servidor retornó una nueva ruta de foto
        sessionStorage.setItem("UsuarioFoto", data.fotoRuta); // Actualiza la ruta de foto en sessionStorage
      } // Cierra actualización de foto en sesión

      return { // Retorna confirmación exitosa con la ruta de foto vigente
        ok: true, // Actualización exitosa
        fotoRuta: data.fotoRuta || FOTO_POR_DEFECTO, // Ruta de la foto actualizada o por defecto
        message: data.message || "Datos personales actualizados correctamente.", // Mensaje de éxito
      }; // Cierra objeto de retorno
    } catch (error) { // Captura errores de red
      return { // Retorna error de conexión
        ok: false, // Operación fallida
        message: "Error de red al guardar los cambios del perfil.", // Mensaje de error de red
      }; // Cierra objeto de error
    } // Cierra bloque try/catch
  } // Cierra el método actualizarPerfil

  // CAMBIAR CONTRASEÑA (POST)
  async cambiarContrasena({ // Valida y envía la solicitud de cambio de contraseña del usuario autenticado
    contrasenaActual, // Contraseña actual para verificación
    nuevaContrasena, // Nueva contraseña deseada
    confirmarContrasena, // Confirmación de la nueva contraseña
  }) { // Abre el cuerpo del método cambiarContrasena
    if (nuevaContrasena !== confirmarContrasena) { // Valida que la nueva contraseña y su confirmación coincidan
      return { // Retorna error de validación local
        ok: false, // Cambio rechazado
        message: "La nueva contraseña y su confirmación no coinciden.", // Mensaje descriptivo
      }; // Cierra objeto de error
    } // Cierra validación de coincidencia

    try { // Inicia bloque try para enviar la solicitud al servidor
      const response = await fetch(`${this.apiUrl}?action=cambiarContrasena`, { // Envía petición POST a cambiarContrasena
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Define encabezado JSON
        credentials: "include", // Incluye las cookies de sesión
        body: JSON.stringify({ // Serializa las contraseñas en el cuerpo de la petición
          contrasenaActual, // Contraseña vigente del usuario
          nuevaContrasena, // Nueva contraseña propuesta
          confirmarContrasena, // Confirmación de la nueva contraseña
        }), // Cierra JSON.stringify
      }); // Cierra la llamada a fetch

      const data = await response.json(); // Convierte la respuesta HTTP a objeto JSON

      if (!response.ok || !data.ok) { // Comprueba si el servidor rechazó el cambio de contraseña
        return { // Retorna error del backend
          ok: false, // Operación fallida
          message: data.message || "La contraseña actual no es correcta.", // Mensaje del servidor o texto predeterminado
        }; // Cierra objeto de error
      } // Cierra validación de respuesta

      return { // Retorna confirmación de cambio exitoso
        ok: true, // Cambio realizado con éxito
        message: data.message || "Contraseña actualizada correctamente.", // Mensaje de confirmación
      }; // Cierra objeto de retorno
    } catch (error) { // Captura errores de red o parseo
      return { // Retorna error de conexión
        ok: false, // Operación fallida
        message: "Error al intentar cambiar la contraseña.", // Mensaje de error genérico
      }; // Cierra objeto de error
    } // Cierra bloque try/catch
  } // Cierra el método cambiarContrasena

  // SOLICITAR RESTABLECIMIENTO DE CONTRASEÑA (POST)
  async solicitarRestablecimiento({ correo } = {}) { // Solicita al backend un código temporal de 6 dígitos para restablecer la contraseña
    const correoFinal = String(correo ?? "").trim(); // Limpia espacios externos del correo
    if (!correoFinal) { // Valida que el correo no esté vacío
      return { // Retorna error de validación local
        ok: false, // Solicitud rechazada
        message: "Por favor ingresa tu correo electrónico registrado.", // Mensaje al usuario
      }; // Cierra objeto de error
    } // Cierra validación de correo vacío

    try { // Inicia petición al backend
      const response = await fetch(`${this.apiUrl}?action=solicitarRestablecimiento`, { // Envía POST a la acción solicitarRestablecimiento
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Encabezado JSON
        credentials: "include", // Incluye cookies de sesión
        body: JSON.stringify({ correo: correoFinal }), // Envía el correo en JSON
      }); // Cierra llamada fetch

      const data = await response.json(); // Decodifica la respuesta JSON del servidor
      if (!response.ok || !data.ok) { // Comprueba si ocurrió error en el backend
        return { // Retorna objeto de fallo
          ok: false, // Operación fallida
          message: data.message || "No se pudo generar el código de restablecimiento.", // Mensaje del servidor o respaldo
        }; // Cierra objeto de error
      } // Cierra validación de respuesta

      return { // Retorna éxito junto con el código generado para el entorno local
        ok: true, // Código generado correctamente
        correo: data.correo || correoFinal, // Correo verificado
        codigoVerificacion: data.codigoVerificacion || "", // Código de 6 dígitos para verificación
        expiraMinutos: data.expiraMinutos || 15, // Minutos de vigencia del código
        message: data.message || "Código de verificación generado.", // Mensaje informativo
      }; // Cierra objeto de retorno
    } catch (error) { // Captura errores de conexión
      return { // Retorna error de red
        ok: false, // Operación fallida
        message: "Error de conexión al solicitar el restablecimiento de contraseña.", // Mensaje de fallo de red
      }; // Cierra objeto de error
    } // Cierra try/catch
  } // Cierra solicitarRestablecimiento

  // CONFIRMAR RESTABLECIMIENTO DE CONTRASEÑA (POST)
  async restablecerContrasena({ correo, codigo, nuevaContrasena, confirmarContrasena } = {}) { // Valida el código y actualiza la contraseña en la base de datos
    const correoFinal = String(correo ?? "").trim(); // Limpia el correo
    const codigoFinal = String(codigo ?? "").trim(); // Limpia el código de verificación
    if (!correoFinal || !codigoFinal || !nuevaContrasena) { // Valida campos obligatorios
      return { // Retorna error de validación
        ok: false, // Operación rechazada
        message: "Completa el correo, el código de verificación y tu nueva contraseña.", // Mensaje explicativo
      }; // Cierra objeto de error
    } // Cierra validación de campos obligatorios
    if (String(nuevaContrasena).length < 6) { // Verifica longitud mínima de 6 caracteres
      return { // Retorna error por longitud insuficiente
        ok: false, // Operación rechazada
        message: "La nueva contraseña debe tener al menos 6 caracteres.", // Mensaje al usuario
      }; // Cierra objeto de error
    } // Cierra validación de longitud
    if (nuevaContrasena !== confirmarContrasena) { // Comprueba coincidencia con la confirmación
      return { // Retorna error por falta de coincidencia
        ok: false, // Operación rechazada
        message: "La nueva contraseña y su confirmación no coinciden.", // Mensaje al usuario
      }; // Cierra objeto de error
    } // Cierra validación de coincidencia

    try { // Envía la confirmación de restablecimiento al backend
      const response = await fetch(`${this.apiUrl}?action=restablecerContrasena`, { // Petición POST a restablecerContrasena
        method: "POST", // Método HTTP POST
        headers: { "Content-Type": "application/json" }, // Encabezado JSON
        credentials: "include", // Incluye cookies
        body: JSON.stringify({ // Serializa datos del restablecimiento
          correo: correoFinal, // Correo de la cuenta
          codigo: codigoFinal, // Código de 6 dígitos
          nuevaContrasena, // Nueva contraseña
          confirmarContrasena, // Confirmación de nueva contraseña
        }), // Cierra JSON.stringify
      }); // Cierra llamada fetch

      const data = await response.json(); // Convierte la respuesta a JSON
      if (!response.ok || !data.ok) { // Evalúa si el servidor rechazó el código o los datos
        return { // Retorna el mensaje de error del backend
          ok: false, // Restablecimiento fallido
          message: data.message || "No se pudo restablecer la contraseña.", // Mensaje devuelto por el servidor
        }; // Cierra objeto de error
      } // Cierra verificación de error

      return { // Retorna confirmación exitosa
        ok: true, // Contraseña restablecida con éxito
        message: data.message || "Contraseña restablecida correctamente.", // Mensaje de confirmación
      }; // Cierra objeto de retorno
    } catch (error) { // Captura fallos de red
      return { // Retorna error de conexión
        ok: false, // Operación fallida
        message: "Error de conexión al restablecer la contraseña.", // Mensaje de fallo de red
      }; // Cierra objeto de error
    } // Cierra try/catch
  } // Cierra restablecerContrasena

  // CERRAR SESIÓN
  async logout() { // Cierra la sesión tanto en el servidor como en sessionStorage del navegador
    try { // Inicia bloque try para notificar el cierre al backend
      await fetch(`${this.apiUrl}?action=logout`, { // Envía petición POST a la acción logout
        method: "POST", // Método HTTP POST
        credentials: "include", // Envía cookies de sesión para invalidarlas en el servidor
      }); // Cierra la llamada a fetch
    } finally { // Se ejecuta siempre aunque la petición de red falle
      sessionStorage.clear(); // Elimina todos los datos de sesión almacenados localmente
    } // Cierra bloque try/finally

    return { // Retorna el resultado exitoso del cierre de sesión
      ok: true, // Cierre completado
      redirectUrl: "/Views/Home/Index.html", // Ruta de redirección al inicio público
    }; // Cierra objeto de retorno
  } // Cierra el método logout
} // Cierra la clase AccountController

export const accountController = new AccountController(); // Exporta una instancia lista para usar del controlador de cuentas