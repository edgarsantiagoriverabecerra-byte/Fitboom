const META_SEMANAL = 3; // Cantidad objetivo de sesiones de entrenamiento por semana

function obtenerFechaLocal(fecha = new Date()) { // Convierte una fecha a formato local YYYY-MM-DD
    const anio = fecha.getFullYear(); // Obtiene el año con cuatro dígitos
    const mes = String(fecha.getMonth() + 1).padStart(2, "0"); // Obtiene el mes (1-12) con cero a la izquierda
    const dia = String(fecha.getDate()).padStart(2, "0"); // Obtiene el día del mes con cero a la izquierda
    return `${anio}-${mes}-${dia}`; // Devuelve la fecha formateada en ISO local
} // Fin de obtenerFechaLocal

function obtenerInicioSemana(fecha = new Date()) { // Calcula la fecha del lunes correspondiente a la semana actual
    const inicio = new Date(fecha.getFullYear(), fecha.getMonth(), fecha.getDate()); // Crea copia sin componente de hora
    const diasDesdeLunes = (inicio.getDay() + 6) % 7; // Convierte el día de la semana (lunes = 0, domingo = 6)
    inicio.setDate(inicio.getDate() - diasDesdeLunes); // Retrocede hasta el lunes de la misma semana
    return obtenerFechaLocal(inicio); // Retorna la fecha del lunes en formato YYYY-MM-DD
} // Fin de obtenerInicioSemana

function obtenerClaveProgreso() { // Genera la clave única de almacenamiento local para el usuario activo
    const usuarioId = sessionStorage.getItem("UsuarioId") || "default"; // Lee el ID de usuario de sesión o usa respaldo
    return `fitboom_entrenamiento_semanal_v1_${usuarioId}`; // Construye la clave versionada para localStorage
} // Fin de obtenerClaveProgreso

function obtenerProgreso(clave) { // Lee, valida y normaliza el progreso semanal desde localStorage
    const semanaActual = obtenerInicioSemana(); // Obtiene la fecha de inicio de la semana vigente
    const guardado = localStorage.getItem(clave); // Recupera la cadena JSON guardada en el navegador
    if (!guardado) { // Si todavía no existe registro guardado
        return { semana: semanaActual, fechasCompletadas: [] }; // Devuelve un progreso vacío para la semana actual
    } // Fin comprobación de dato existente

    const progreso = JSON.parse(guardado); // Parsea el contenido JSON almacenado
    if ( // Valida la estructura e integridad de los datos recuperados
        !progreso || // Verifica que el objeto exista
        typeof progreso.semana !== "string" || // Comprueba que la semana sea una cadena de texto
        !Array.isArray(progreso.fechasCompletadas) || // Comprueba que las fechas completadas sean un arreglo
        !progreso.fechasCompletadas.every((fecha) => /^\d{4}-\d{2}-\d{2}$/.test(fecha)) // Valida formato YYYY-MM-DD en cada fecha
    ) { // Fin de condición de validación
        throw new Error("El progreso guardado tiene un formato no válido."); // Lanza error si el formato está corrupto
    } // Fin validación de estructura

    if (progreso.semana !== semanaActual) { // Si el progreso pertenece a una semana anterior
        return { semana: semanaActual, fechasCompletadas: [] }; // Reinicia el contador para la nueva semana
    } // Fin reinicio semanal

    return { // Retorna el progreso válido sin fechas duplicadas
        semana: semanaActual, // Asigna la semana actual
        fechasCompletadas: [...new Set(progreso.fechasCompletadas)], // Elimina posibles fechas repetidas
    }; // Fin objeto de progreso
} // Fin de obtenerProgreso

export function inicializarProgresoEntrenamiento({ // Inicializa la visualización y registro del progreso semanal en el DOM
    valorId, // ID del elemento que muestra el conteo y porcentaje
    estadoId, // ID del elemento que muestra el mensaje de estado
    botonId = null, // ID opcional del botón para registrar o deshacer hoy
}) { // Apertura de inicializarProgresoEntrenamiento
    const valor = document.getElementById(valorId); // Referencia al elemento del marcador de progreso
    const estado = document.getElementById(estadoId); // Referencia al elemento de texto de estado
    const boton = botonId ? document.getElementById(botonId) : null; // Referencia opcional al botón de acción
    let clave; // Clave de localStorage asociada al usuario
    let progreso; // Estado actual del progreso semanal en memoria

    function mostrarError(error) { // Muestra un estado de error en la interfaz si falla la sincronización
        valor.textContent = "No disponible"; // Reemplaza el marcador por aviso de indisponibilidad
        estado.textContent = `No se pudo sincronizar el progreso: ${error.message || error}`; // Informa el detalle del error
        estado.classList.add("text-danger"); // Aplica estilo visual de alerta en rojo
        if (boton) boton.disabled = true; // Deshabilita el botón de registro si está presente
    } // Fin de mostrarError

    function guardarProgreso() { // Persiste el estado actual del progreso en localStorage
        localStorage.setItem(clave, JSON.stringify(progreso)); // Serializa y guarda el objeto de progreso
    } // Fin de guardarProgreso

    function renderizar() { // Actualiza el DOM con el progreso actual y el estado del botón
        const sesiones = progreso.fechasCompletadas.length; // Cuenta las sesiones completadas en la semana
        const porcentaje = Math.min(100, Math.round((sesiones / META_SEMANAL) * 100)); // Calcula porcentaje topeado al 100%
        const hoyCompletado = progreso.fechasCompletadas.includes(obtenerFechaLocal()); // Verifica si ya se registró el día de hoy
        valor.textContent = `${sesiones}/${META_SEMANAL} sesiones (${porcentaje}%)`; // Muestra el resumen numérico y porcentual
        estado.classList.remove("text-danger"); // Limpia la clase de error en caso de recuperación
        estado.textContent = hoyCompletado // Define el mensaje de estado según si entrenó hoy
            ? "Entrenamiento de hoy registrado." // Mensaje cuando la sesión de hoy ya está registrada
            : "Meta semanal: 3 sesiones. Registra tu entrenamiento desde Rutinas."; // Mensaje cuando falta registrar hoy
        if (boton) { // Actualiza el botón interactivo solo si existe en la vista
            boton.textContent = hoyCompletado // Alterna el texto del botón según el estado de hoy
                ? "Deshacer registro de hoy" // Etiqueta para revertir el registro de hoy
                : "Registrar entrenamiento de hoy"; // Etiqueta para registrar la sesión de hoy
            boton.setAttribute("aria-pressed", String(hoyCompletado)); // Actualiza atributo de accesibilidad ARIA
            boton.disabled = false; // Habilita el botón para interacción
        } // Fin actualización del botón
    } // Fin de renderizar

    try { // Carga inicial protegida frente a errores de almacenamiento
        clave = obtenerClaveProgreso(); // Resuelve la clave única del usuario
        progreso = obtenerProgreso(clave); // Recupera el progreso almacenado
        renderizar(); // Pinta el estado inicial en la interfaz
    } catch (error) { // Captura fallos de JSON o acceso a localStorage
        mostrarError(error); // Muestra el error en la interfaz
        return; // Detiene la inicialización para evitar listeners rotos
    } // Fin bloque try/catch inicial

    boton?.addEventListener("click", () => { // Escucha clics en el botón para alternar el entrenamiento de hoy
        try { // Protege lectura y escritura en localStorage
            progreso = obtenerProgreso(clave); // Recarga el estado más reciente antes de modificarlo
            const hoy = obtenerFechaLocal(); // Obtiene la fecha local actual
            const indiceHoy = progreso.fechasCompletadas.indexOf(hoy); // Busca si hoy ya figura en las sesiones
            if (indiceHoy === -1) { // Si hoy aún no está registrado
                progreso.fechasCompletadas.push(hoy); // Agrega la fecha de hoy al arreglo
            } else { // Si hoy ya estaba registrado
                progreso.fechasCompletadas.splice(indiceHoy, 1); // Elimina la fecha de hoy para deshacer el registro
            } // Fin alternancia de registro diario
            guardarProgreso(); // Guarda los cambios en localStorage
            renderizar(); // Refresca la interfaz con el nuevo conteo
        } catch (error) { // Captura cualquier error durante la actualización
            mostrarError(error); // Muestra el mensaje de error en pantalla
        } // Fin bloque try/catch del clic
    }); // Fin listener de clic en botón

    window.addEventListener("storage", (evento) => { // Sincroniza cambios realizados desde otras pestañas del navegador
        if (evento.key !== clave) return; // Ignora eventos de otras claves de almacenamiento
        try { // Protege la lectura del nuevo estado sincronizado
            progreso = obtenerProgreso(clave); // Vuelve a leer el progreso actualizado
            renderizar(); // Actualiza los indicadores en pantalla
        } catch (error) { // Captura errores de formato al sincronizar
            mostrarError(error); // Muestra alerta de sincronización en pantalla
        } // Fin bloque try/catch de storage
    }); // Fin listener de storage
} // Fin de inicializarProgresoEntrenamiento
