// Inicializa la navegación lateral del cliente, el cierre en móvil y el cierre de sesión
export function inicializarNavegacionCliente(cerrarSesion) { // Exporta la función de configuración del menú lateral
    const sidebar = document.getElementById("clientSidebar"); // Obtiene la barra lateral principal
    const backdrop = document.getElementById("sidebarBackdrop"); // Obtiene el fondo oscuro para móvil
    const toggle = document.getElementById("btnToggleSidebar"); // Obtiene el botón móvil para abrir/cerrar el menú

    // Cierra la barra lateral en pantallas móviles y actualiza atributos ARIA
    function cerrarMenu() { // Función auxiliar para contraer la barra lateral
        sidebar?.classList.remove("open"); // Oculta el panel lateral
        backdrop?.classList.remove("show"); // Oculta el fondo semitransparente
        if (toggle) { // Actualiza accesibilidad si existe el botón móvil
            toggle.setAttribute("aria-expanded", "false"); // Indica menú contraído
            toggle.setAttribute("aria-label", "Abrir menú"); // Restaura etiqueta accesible
        } // Fin verificación del botón móvil
    } // Fin de cerrarMenu

    // Alterna la apertura del menú lateral al pulsar el botón móvil
    toggle?.addEventListener("click", () => { // Asigna listener de clic al botón hamburguesa
        if (!sidebar) return; // Evita error si no existe sidebar
        const abierto = sidebar.classList.toggle("open"); // Cambia estado visual del sidebar
        backdrop?.classList.toggle("show", abierto); // Muestra u oculta el telón de fondo
        toggle.setAttribute("aria-expanded", String(abierto)); // Actualiza estado expandido
        toggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú"); // Actualiza etiqueta accesible
    }); // Fin listener del botón toggle

    backdrop?.addEventListener("click", cerrarMenu); // Cierra el menú al hacer clic fuera
    sidebar?.querySelectorAll(".client-nav-link").forEach((link) => { // Recorre todos los enlaces del menú
        link.addEventListener("click", cerrarMenu); // Cierra el menú móvil tras elegir una tarea
    }); // Fin recorrido de enlaces
    document.addEventListener("keydown", (event) => { // Escucha teclado globalmente
        if (event.key === "Escape") cerrarMenu(); // Cierra el menú móvil al presionar Escape
    }); // Fin listener de teclado

    // Maneja el cierre de sesión seguro al hacer clic en Salir
    document.getElementById("btnSalirCliente")?.addEventListener("click", async (event) => { // Escucha clic en el botón de salir
        event.preventDefault(); // Evita navegación inmediata antes de cerrar sesión
        await cerrarSesion(); // Llama al cierre de sesión del controlador
        window.location.href = "../Home/Index.html"; // Redirige a la portada principal
    }); // Fin listener de cierre de sesión
} // Fin de inicializarNavegacionCliente
