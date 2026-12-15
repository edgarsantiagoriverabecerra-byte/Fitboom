

const API_ALIMENTOS = "../../Models/Alimento.php"; 

export class AlimentosController { 
    async _request(action, options = {}) { 
        try { 
            const res = await fetch(`${API_ALIMENTOS}?action=${encodeURIComponent(action)}`, { 
                credentials: "same-origin", 
                headers: { 
                    "Content-Type": "application/json", 
                    ...(options.headers || {}), 
                }, 
                ...options, 
            }); 

            const data = await res.json().catch(() => ({})); 
            if (!res.ok) { 
                return { ok: false, status: res.status, message: data.message || "Error al procesar el registro nutricional." }; 
            } 
            return { ok: true, ...data }; 
        } catch { 
            return { ok: false, message: "No se pudo conectar con el servidor de registros nutricionales." }; 
        } 
    } 

    async listar() { 
        const res = await this._request("listar", { method: "GET" }); 
        return { 
            ok: Boolean(res.ok), 
            registros: Array.isArray(res.data) ? res.data : [], 
            usuarios: Array.isArray(res.usuarios) ? res.usuarios : [], 
            message: res.message || "", 
        }; 
    } 

    async crear(datos) { 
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
    } 

    async editar(idRegistro, datos) { 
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
    } 

    async eliminar(idRegistro) { 
        return this._request("eliminar", { 
            method: "POST", 
            body: JSON.stringify({ idRegistro: Number(idRegistro) || 0 }), 
        }); 
    } 

    async listarMisComidasHoy() { // Consulta las comidas registradas hoy y los totales de macros del cliente autenticado
        const res = await this._request("misRegistrosHoy", { method: "GET" });
        return {
            ok: Boolean(res.ok),
            registrosHoy: Array.isArray(res.registrosHoy) ? res.registrosHoy : [],
            totalesHoy: res.totalesHoy || { calorias: 0, proteinas: 0, carbohidratos: 0, grasas: 0 },
            message: res.message || "",
        };
    }

    async registrarComidaCliente(datos) { // Envía una comida del formulario "Añadir comida" para almacenarla en MySQL
        return this._request("crearCliente", {
            method: "POST",
            body: JSON.stringify({
                alimento: String(datos.alimento || "").trim(),
                cantidadGramos: Number(datos.cantidadGramos) || 0,
                categoriaAlimento: String(datos.categoriaAlimento || "Comida balanceada").trim(),
                tipoComida: String(datos.tipoComida || "Desayuno").trim(),
                calorias: datos.calorias !== undefined && datos.calorias !== "" ? Number(datos.calorias) : 0,
                ...(datos.proteinas !== undefined ? { proteinas: Number(datos.proteinas) } : {}),
                ...(datos.carbohidratos !== undefined ? { carbohidratos: Number(datos.carbohidratos) } : {}),
                ...(datos.grasas !== undefined ? { grasas: Number(datos.grasas) } : {}),
            }),
        });
    }

    async eliminarComidaCliente(idRegistro) { // Elimina una comida registrada hoy por el cliente autenticado
        return this._request("eliminarCliente", {
            method: "POST",
            body: JSON.stringify({ idRegistro: Number(idRegistro) || 0 }),
        });
    }
} 

export const alimentosController = new AlimentosController();
