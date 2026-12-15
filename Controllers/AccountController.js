const API_BASE = new URL("../Models/Usuario.php", import.meta.url).href; 
const FOTO_POR_DEFECTO = new URL("../Models/Usuario.php?action=fotoDefault", import.meta.url).href; 

export class AccountController { 
  constructor(apiUrl = API_BASE) { 
    this.apiUrl = apiUrl; 
  } 

  
  extraerCredenciales(payload = {}) { 
    const correoFinal = ( 
      payload.correo ?? 
      payload.email ?? 
      payload.Email ?? 
      "" 
    ).trim(); 

    const contrasenaFinal = ( 
      payload.contrasena ?? 
      payload.password ?? 
      payload.Password ?? 
      "" 
    ); 

    return { correoFinal, contrasenaFinal }; 
  } 

  
  resolverRutaPorRol(rol = "") { 
    const rolNormalizado = String(rol ?? "").toLowerCase().trim(); 

    if (rolNormalizado.includes("admin") || rolNormalizado === "1") { 
      return new URL("../Views/Admin/Index.html", import.meta.url).href; 
    } 
    if (rolNormalizado.includes("entrenador")) { 
      return new URL("../Views/Entrenador/Index.html", import.meta.url).href; 
    } 
    if (rolNormalizado.includes("nutricion")) { 
      return new URL("../Views/Nutricionista/Index.html", import.meta.url).href; 
    } 
    if (rolNormalizado.includes("cliente") || rolNormalizado.includes("usuario") || rolNormalizado === "2" || rolNormalizado === "") { 
      return new URL("../Views/Cliente/Index.html", import.meta.url).href; 
    } 

    return new URL("../Views/Cliente/Index.html", import.meta.url).href; 
  } 

  
  async registrar(payload = {}) { 
    const nombre = (payload.nombre ?? "").trim(); 
    const apellido = (payload.apellido ?? "").trim(); 
    const correo = (payload.correo ?? payload.email ?? "").trim(); 
    const password = payload.password ?? payload.contrasena ?? ""; 
    const password_confirmation = 
      payload.password_confirmation ?? payload.confirmarContrasena ?? password; 
    const telefono = (payload.telefono ?? "").trim(); 
    const documento = (payload.documento ?? "").trim(); 
    const fechaNacimiento = (payload.fechaNacimiento ?? "").trim(); 
    const genero = (payload.genero ?? "").trim(); 
    const ciudad = (payload.ciudad ?? "").trim(); 
    const direccion = (payload.direccion ?? "").trim(); 
    const objetivo = (payload.objetivo ?? "").trim(); 
    const plan = (payload.plan ?? "").trim(); 
    const programa = (payload.programa ?? "").trim(); 
    const mensaje = (payload.mensaje ?? "").trim(); 
    const origen = (payload.origen ?? "registro").trim(); 

    if (!nombre || !correo || !password) { 
      return { 
        ok: false, 
        message: "Por favor completa nombre, correo y contraseña.", 
      }; 
    } 

    if (password !== password_confirmation) { 
      return { 
        ok: false, 
        message: "Las contraseñas no coinciden.", 
      }; 
    } 

    try { 
      const response = await fetch(`${this.apiUrl}?action=registro`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify({ 
          nombre, 
          apellido, 
          correo, 
          password, 
          password_confirmation, 
          telefono, 
          documento, 
          fechaNacimiento, 
          genero, 
          ciudad, 
          direccion, 
          objetivo, 
          plan, 
          programa, 
          mensaje, 
          origen, 
        }), 
      }); 

      const data = await response.json(); 

      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo completar el registro.", 
        }; 
      } 

      if (data.usuario) { 
        sessionStorage.setItem("UsuarioId", String(data.usuario.id ?? "")); 
        sessionStorage.setItem("UsuarioNombre", data.usuario.nombre || nombre); 
        sessionStorage.setItem("UsuarioRol", data.usuario.rol || "Cliente"); 
      } 
      if (plan) { 
        sessionStorage.setItem("UsuarioPlan", plan); 
      } 

      return { 
        ok: true, 
        usuario: data.usuario ?? null, 
        redirectUrl: data.redirectUrl || "/Views/Cliente/Index.html", 
        message: data.message || "Registro exitoso.", 
      }; 
    } catch (error) { 
      return { 
        ok: false, 
        message: "Error de conexión al intentar registrar el usuario.", 
      }; 
    } 
  } 

  
  async login(payload = {}) { 
    const { correoFinal, contrasenaFinal } = this.extraerCredenciales(payload); 

    if (!correoFinal || !contrasenaFinal) { 
      return { 
        ok: false, 
        redirectUrl: "/Views/Home/Index.html", 
        message: "Por favor ingresa tanto el correo como la contraseña.", 
      }; 
    } 

    try { 
      const response = await fetch(`${this.apiUrl}?action=login`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify({ 
          correo: correoFinal, 
          contrasena: contrasenaFinal, 
        }), 
      }); 

      const data = await response.json(); 

      if (!response.ok || !data.ok || !data.usuario) { 
        return { 
          ok: false, 
          redirectUrl: "/Views/Home/Index.html", 
          message: 
            data.message || 
            "Usuario o contraseña incorrectos. Vuelve a intentarlo o restablece tu contraseña.", 
        }; 
      } 

      const usuario = { 
        id: data.usuario.id, 
        nombre: data.usuario.nombre || "Usuario", 
        rol: data.usuario.rol || "Cliente", 
        foto: data.usuario.fotoRuta || FOTO_POR_DEFECTO, 
      }; 

      const destino = this.resolverRutaPorRol(usuario.rol); 
      if (!destino) { 
        return { 
          ok: false, 
          redirectUrl: "/Views/Home/Index.html", 
          message: "El usuario no tiene un rol válido asignado.", 
        }; 
      } 

      sessionStorage.setItem("UsuarioId", String(usuario.id)); 
      sessionStorage.setItem("UsuarioNombre", usuario.nombre); 
      sessionStorage.setItem("UsuarioRol", usuario.rol); 
      sessionStorage.setItem("UsuarioFoto", usuario.foto); 

      return { 
        ok: true, 
        usuario, 
        redirectUrl: destino, 
        message: "Inicio de sesión exitoso.", 
      }; 
    } catch (error) { 
      return { 
        ok: false, 
        redirectUrl: "/Views/Home/Index.html", 
        message: "Error de conexión al intentar iniciar sesión.", 
      }; 
    } 
  } 

  
  async obtenerPerfil() { 
    try { 
      const response = await fetch(`${this.apiUrl}?action=perfil`, { 
        method: "GET", 
        credentials: "include", 
      }); 

      const data = await response.json(); 

      if (!response.ok || !data.ok || !data.perfil) { 
        return { 
          ok: false, 
          redirectUrl: "/Views/Home/Index.html", 
          message: data.message || "Sesión no iniciada.", 
        }; 
      } 

      const perfil = { 
        id: data.perfil.id, 
        nombre: data.perfil.nombre || "Usuario", 
        nombres: data.perfil.nombres || "", 
        apellidos: data.perfil.apellidos || "", 
        correo: data.perfil.correo || "", 
        rol: data.perfil.rol || "Cliente", 
        documento: data.perfil.documento || "", 
        fechaNacimiento: data.perfil.fechaNacimiento || "", 
        genero: data.perfil.genero || "", 
        ciudad: data.perfil.ciudad || "", 
        direccion: data.perfil.direccion || "", 
        telefono: data.perfil.telefono || "", 
        fotoRuta: data.perfil.fotoRuta || FOTO_POR_DEFECTO, 
        tieneFotoPersonalizada: Boolean(data.perfil.fotoRuta), 
        restriccionesAlimenticias: data.perfil.restriccionesAlimenticias || "", 
        restriccionesFisicas: data.perfil.restriccionesFisicas || "", 
      }; 

      return { ok: true, perfil }; 
    } catch (error) { 
      return { 
        ok: false, 
        redirectUrl: "/Views/Home/Index.html", 
        message: "No se pudo obtener el perfil del usuario.", 
      }; 
    } 
  } 

  
  async actualizarPerfil({ 
    nombre, 
    nombres, 
    apellidos, 
    documento, 
    fechaNacimiento, 
    genero, 
    ciudad, 
    direccion, 
    telefono, 
    correo, 
    restriccionesAlimenticias, 
    restriccionesFisicas, 
    fotoArchivo, 
    quitarFoto = false, 
  }) { 
    const formData = new FormData(); 
    if (nombre !== undefined) formData.append("nombre", (nombre ?? "").trim()); 
    if (nombres !== undefined) formData.append("nombres", (nombres ?? "").trim()); 
    if (apellidos !== undefined) formData.append("apellidos", (apellidos ?? "").trim()); 
    if (documento !== undefined) formData.append("documento", (documento ?? "").trim()); 
    if (fechaNacimiento !== undefined) formData.append("fechaNacimiento", (fechaNacimiento ?? "").trim()); 
    if (genero !== undefined) formData.append("genero", (genero ?? "").trim()); 
    if (ciudad !== undefined) formData.append("ciudad", (ciudad ?? "").trim()); 
    if (direccion !== undefined) formData.append("direccion", (direccion ?? "").trim()); 
    if (telefono !== undefined) formData.append("telefono", (telefono ?? "").trim()); 
    if (correo !== undefined) formData.append("correo", (correo ?? "").trim()); 
    if (restriccionesAlimenticias !== undefined) { 
      formData.append("restriccionesAlimenticias", restriccionesAlimenticias ?? ""); 
    } 
    if (restriccionesFisicas !== undefined) { 
      formData.append("restriccionesFisicas", restriccionesFisicas ?? ""); 
    } 
    if (quitarFoto) { 
      formData.append("quitarFoto", "1"); 
    } 

    if (fotoArchivo && fotoArchivo.size > 0) { 
      formData.append("fotoArchivo", fotoArchivo); 
    } 

    try { 
      const response = await fetch(`${this.apiUrl}?action=perfil`, { 
        method: "POST", 
        credentials: "include", 
        body: formData, 
      }); 

      const data = await response.json(); 

      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "No se pudo actualizar el perfil.", 
        }; 
      } 

      const nombreActualizado = 
        `${(nombres ?? "").trim()} ${(apellidos ?? "").trim()}`.trim() || 
        nombre?.trim() || 
        "Usuario"; 
      sessionStorage.setItem("UsuarioNombre", nombreActualizado); 

      if (quitarFoto) { 
        sessionStorage.setItem("UsuarioFoto", FOTO_POR_DEFECTO); 
      } else if (data.fotoRuta) { 
        sessionStorage.setItem("UsuarioFoto", data.fotoRuta); 
      } 

      return { 
        ok: true, 
        fotoRuta: data.fotoRuta || FOTO_POR_DEFECTO, 
        message: data.message || "Datos personales actualizados correctamente.", 
      }; 
    } catch (error) { 
      return { 
        ok: false, 
        message: "Error de red al guardar los cambios del perfil.", 
      }; 
    } 
  } 

  
  async cambiarContrasena({ 
    contrasenaActual, 
    nuevaContrasena, 
    confirmarContrasena, 
  }) { 
    if (nuevaContrasena !== confirmarContrasena) { 
      return { 
        ok: false, 
        message: "La nueva contraseña y su confirmación no coinciden.", 
      }; 
    } 

    try { 
      const response = await fetch(`${this.apiUrl}?action=cambiarContrasena`, { 
        method: "POST", 
        headers: { "Content-Type": "application/json" }, 
        credentials: "include", 
        body: JSON.stringify({ 
          contrasenaActual, 
          nuevaContrasena, 
          confirmarContrasena, 
        }), 
      }); 

      const data = await response.json(); 

      if (!response.ok || !data.ok) { 
        return { 
          ok: false, 
          message: data.message || "La contraseña actual no es correcta.", 
        }; 
      } 

      return { 
        ok: true, 
        message: data.message || "Contraseña actualizada correctamente.", 
      }; 
    } catch (error) { 
      return { 
        ok: false, 
        message: "Error al intentar cambiar la contraseña.", 
      }; 
    } 
  } 

  
  async solicitarRestablecimiento(correo) { // Solicita el envío del correo de autenticación con código de recuperación de 6 dígitos
    const correoLimpio = String(correo ?? "").trim();
    if (!correoLimpio) {
      return { ok: false, message: "Ingresa tu correo electrónico registrado." };
    }
    try {
      const response = await fetch(`${this.apiUrl}?action=solicitarReset`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({ correo: correoLimpio }),
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || !data.ok) {
        return {
          ok: false,
          message: data.message || "No se pudo enviar el código de recuperación.",
        };
      }
      return { ok: true, ...data };
    } catch {
      return {
        ok: false,
        message: "Error de conexión al solicitar el código de recuperación.",
      };
    }
  }

  async confirmarRestablecimiento({ correo, codigo, nuevaContrasena, confirmarContrasena }) { // Valida código de 6 dígitos y guarda la nueva contraseña
    const correoLimpio = String(correo ?? "").trim();
    const codigoLimpio = String(codigo ?? "").trim();
    if (!correoLimpio || !codigoLimpio || !nuevaContrasena) {
      return { ok: false, message: "Completa el correo, el código de recuperación y la nueva contraseña." };
    }
    if (nuevaContrasena.length < 6) {
      return { ok: false, message: "La nueva contraseña debe tener al menos 6 caracteres." };
    }
    if (nuevaContrasena !== confirmarContrasena) {
      return { ok: false, message: "La nueva contraseña y su confirmación no coinciden." };
    }
    try {
      const response = await fetch(`${this.apiUrl}?action=confirmarReset`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          correo: correoLimpio,
          codigo: codigoLimpio,
          nuevaContrasena,
          confirmarContrasena,
        }),
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || !data.ok) {
        return {
          ok: false,
          message: data.message || "No se pudo restablecer la contraseña.",
        };
      }
      return { ok: true, ...data };
    } catch {
      return {
        ok: false,
        message: "Error de conexión al confirmar el restablecimiento de contraseña.",
      };
    }
  }

  async logout() { 
    try { 
      await fetch(`${this.apiUrl}?action=logout`, { 
        method: "POST", 
        credentials: "include", 
      }); 
    } finally { 
      sessionStorage.clear(); 
    } 

    return { 
      ok: true, 
      redirectUrl: "/Views/Home/Index.html", 
    }; 
  } 
} 

export const accountController = new AccountController(); 