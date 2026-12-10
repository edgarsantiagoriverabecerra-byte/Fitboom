// Controlador frontend para administrar los registros nutricionales y alimentos ingresados por los usuarios

const API_ALIMENTOS = "../../Models/Alimento.php"; // Ruta relativa al endpoint PHP de registros nutricionales

export class AlimentosController { // Clase encargada de consumir el CRUD de registros nutricionales
    async _request(action, options = {}) { // Método auxiliar para peticiones fetch con sesión y manejo uniforme de JSON
        try { // Protege contra errores de red o JSON inválido
            const res = await fetch(`${API_ALIMENTOS}?action=${encodeURIComponent(action)}`, { // Ejecuta petición al endpoint PHP
                credentials: "same-origin", // Envía cookies de sesión del administrador
                headers: {
                    "Content-Type": "application/json", // Tipo de contenido JSON
                    ...(options.headers || {}), // Cabeceras adicionales si existen
                },
                ...options, // Incluye método HTTP y cuerpo
            }); // Fin de fetch

            const data = await res.json().catch(() => ({})); // Parsea respuesta JSON con respaldo seguro
            if (!res.ok) { // Si el servidor respondió con estado de error HTTP
                return { ok: false, status: res.status, message: data.message || "Error al procesar el registro nutricional." };
            }
            return { ok: true, ...data }; // Retorna datos exitosos
        } catch { // Captura fallos de conexión con el servidor
            return { ok: false, message: "No se pudo conectar con el servidor de registros nutricionales." };
        }
    } // Fin de _request

    async listar() { // Obtiene todos los registros nutricionales y los usuarios disponibles
        const res = await this._request("listar", { method: "GET" }); // Consulta GET al servidor
        return {
            ok: Boolean(res.ok),
            registros: Array.isArray(res.data) ? res.data : [], // Lista de registros nutricionales
            usuarios: Array.isArray(res.usuarios) ? res.usuarios : [], // Lista de usuarios para el selector
            message: res.message || "",
        };
    } // Fin de listar

    async crear(datos) { // Crea un nuevo registro nutricional asociado a un usuario
        return this._request("crear", {
            method: "POST",
            body: JSON.stringify({
                idUsuario: Number(datos.idUsuario) || 0,
                alimento: String(datos.alimento || "").trim(),
                porcion: String(datos.porcion || "1 porción").trim(),
                calorias: Number(datos.calorias),
                proteinas: Number(datos.proteinas),
                carbohidratos: Number(datos.carbohidratos),
                grasas: Number(datos.grasas),
                categoria: String(datos.categoria || "Desayuno").trim(),
            }),
        });
    } // Fin de crear

    async editar(idRegistro, datos) { // Modifica valores nutricionales, usuario o categoría de un registro existente
        return this._request("editar", {
            method: "POST",
            body: JSON.stringify({
                idRegistro: Number(idRegistro) || 0,
                idUsuario: Number(datos.idUsuario) || 0,
                alimento: String(datos.alimento || "").trim(),
                porcion: String(datos.porcion || "1 porción").trim(),
                calorias: Number(datos.calorias),
                proteinas: Number(datos.proteinas),
                carbohidratos: Number(datos.carbohidratos),
                grasas: Number(datos.grasas),
                categoria: String(datos.categoria || "Desayuno").trim(),
            }),
        });
    } // Fin de editar

    async eliminar(idRegistro) { // Elimina permanentemente un registro nutricional por su ID
        return this._request("eliminar", {
            method: "POST",
            body: JSON.stringify({ idRegistro: Number(idRegistro) || 0 }),
        });
    } // Fin de eliminar
} // Fin de clase AlimentosController

export const alimentosController = new AlimentosController(); // Instancia lista para importar en vistas administrativas
