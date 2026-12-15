const META_SEMANAL = 3; 

function obtenerFechaLocal(fecha = new Date()) { 
    const anio = fecha.getFullYear(); 
    const mes = String(fecha.getMonth() + 1).padStart(2, "0"); 
    const dia = String(fecha.getDate()).padStart(2, "0"); 
    return `${anio}-${mes}-${dia}`; 
} 

function obtenerInicioSemana(fecha = new Date()) { 
    const inicio = new Date(fecha.getFullYear(), fecha.getMonth(), fecha.getDate()); 
    const diasDesdeLunes = (inicio.getDay() + 6) % 7; 
    inicio.setDate(inicio.getDate() - diasDesdeLunes); 
    return obtenerFechaLocal(inicio); 
} 

function obtenerClaveProgreso() { 
    const usuarioId = sessionStorage.getItem("UsuarioId") || "default"; 
    return `fitboom_entrenamiento_semanal_v1_${usuarioId}`; 
} 

function obtenerProgreso(clave) { 
    const semanaActual = obtenerInicioSemana(); 
    const guardado = localStorage.getItem(clave); 
    if (!guardado) { 
        return { semana: semanaActual, fechasCompletadas: [] }; 
    } 

    const progreso = JSON.parse(guardado); 
    if ( 
        !progreso || 
        typeof progreso.semana !== "string" || 
        !Array.isArray(progreso.fechasCompletadas) || 
        !progreso.fechasCompletadas.every((fecha) => /^\d{4}-\d{2}-\d{2}$/.test(fecha)) 
    ) { 
        throw new Error("El progreso guardado tiene un formato no válido."); 
    } 

    if (progreso.semana !== semanaActual) { 
        return { semana: semanaActual, fechasCompletadas: [] }; 
    } 

    return { 
        semana: semanaActual, 
        fechasCompletadas: [...new Set(progreso.fechasCompletadas)], 
    }; 
} 

export function inicializarProgresoEntrenamiento({ 
    valorId, 
    estadoId, 
    botonId = null, 
}) { 
    const valor = document.getElementById(valorId); 
    const estado = document.getElementById(estadoId); 
    const boton = botonId ? document.getElementById(botonId) : null; 
    let clave; 
    let progreso; 

    function mostrarError(error) { 
        valor.textContent = "No disponible"; 
        estado.textContent = `No se pudo sincronizar el progreso: ${error.message || error}`; 
        estado.classList.add("text-danger"); 
        if (boton) boton.disabled = true; 
    } 

    function guardarProgreso() { 
        localStorage.setItem(clave, JSON.stringify(progreso)); 
    } 

    function renderizar() { 
        const sesiones = progreso.fechasCompletadas.length; 
        const porcentaje = Math.min(100, Math.round((sesiones / META_SEMANAL) * 100)); 
        const hoyCompletado = progreso.fechasCompletadas.includes(obtenerFechaLocal()); 
        valor.textContent = `${sesiones}/${META_SEMANAL} sesiones (${porcentaje}%)`; 
        estado.classList.remove("text-danger"); 
        estado.textContent = hoyCompletado 
            ? "Entrenamiento de hoy registrado." 
            : "Meta semanal: 3 sesiones. Registra tu entrenamiento desde Rutinas."; 
        if (boton) { 
            boton.textContent = hoyCompletado 
                ? "Deshacer registro de hoy" 
                : "Registrar entrenamiento de hoy"; 
            boton.setAttribute("aria-pressed", String(hoyCompletado)); 
            boton.disabled = false; 
        } 
    } 

    try { 
        clave = obtenerClaveProgreso(); 
        progreso = obtenerProgreso(clave); 
        renderizar(); 
    } catch (error) { 
        mostrarError(error); 
        return; 
    } 

    boton?.addEventListener("click", () => { 
        try { 
            progreso = obtenerProgreso(clave); 
            const hoy = obtenerFechaLocal(); 
            const indiceHoy = progreso.fechasCompletadas.indexOf(hoy); 
            if (indiceHoy === -1) { 
                progreso.fechasCompletadas.push(hoy); 
            } else { 
                progreso.fechasCompletadas.splice(indiceHoy, 1); 
            } 
            guardarProgreso(); 
            renderizar(); 
        } catch (error) { 
            mostrarError(error); 
        } 
    }); 

    window.addEventListener("storage", (evento) => { 
        if (evento.key !== clave) return; 
        try { 
            progreso = obtenerProgreso(clave); 
            renderizar(); 
        } catch (error) { 
            mostrarError(error); 
        } 
    }); 
} 
