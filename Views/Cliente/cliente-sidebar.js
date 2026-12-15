
export function inicializarNavegacionCliente(cerrarSesion) { 
    const sidebar = document.getElementById("clientSidebar"); 
    const backdrop = document.getElementById("sidebarBackdrop"); 
    const toggle = document.getElementById("btnToggleSidebar"); 

    
    function cerrarMenu() { 
        sidebar?.classList.remove("open"); 
        backdrop?.classList.remove("show"); 
        if (toggle) { 
            toggle.setAttribute("aria-expanded", "false"); 
            toggle.setAttribute("aria-label", "Abrir menú"); 
        } 
    } 

    
    toggle?.addEventListener("click", () => { 
        if (!sidebar) return; 
        const abierto = sidebar.classList.toggle("open"); 
        backdrop?.classList.toggle("show", abierto); 
        toggle.setAttribute("aria-expanded", String(abierto)); 
        toggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú"); 
    }); 

    backdrop?.addEventListener("click", cerrarMenu); 
    sidebar?.querySelectorAll(".client-nav-link").forEach((link) => { 
        link.addEventListener("click", cerrarMenu); 
    }); 
    document.addEventListener("keydown", (event) => { 
        if (event.key === "Escape") cerrarMenu(); 
    }); 

    
    document.getElementById("btnSalirCliente")?.addEventListener("click", async (event) => { 
        event.preventDefault(); 
        await cerrarSesion(); 
        window.location.href = "../Home/Index.html"; 
    }); 
} 
