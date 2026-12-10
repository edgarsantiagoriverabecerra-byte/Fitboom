// Controlador frontend para administrar los registros nutricionales y alimentos ingresados por los usuarios

const API_ALIMENTOS = "../../Models/Alimento.php"; // Ruta relativa al endpoint PHP de registros nutricionales

export class AlimentosController { // Clase encargada de consumir el CRUD de registros nutricionales
    async _request(action, options = {}) { // Método auxiliar para peticiones fetch con sesión y manejo uniforme de JSON
        try { // Protege contra errores de red o JSON inválido
            const res = await fetch(`${API_ALIMENTOS}?action=${encodeURIComponent(action)}`, { // Ejecuta petición al endpoint PHP
                credentials: "same-origin", // Envía cookies de sesión del administrador
                headers: { // Cabeceras HTTP de la petición
                    "Content-Type": "application/json", // Tipo de contenido JSON
                    ...(options.headers || {}), // Cabeceras adicionales si existen
                }, // Fin de cabeceras
                ...options, // Incluye método HTTP y cuerpo
            }); // Fin de fetch

            const data = await res.json().catch(() => ({})); // Parsea respuesta JSON con respaldo seguro
            if (!res.ok) { // Si el servidor respondió con estado de error HTTP
                return { ok: false, status: res.status, message: data.message || "Error al procesar el registro nutricional." }; // Retorna objeto de error normalizado
            } // Fin validación de estado HTTP
            return { ok: true, ...data }; // Retorna datos exitosos
        } catch { // Captura fallos de conexión con el servidor
            return { ok: false, message: "No se pudo conectar con el servidor de registros nutricionales." }; // Retorna mensaje de error de red
        } // Fin bloque try/catch
    } // Fin de _request

    async listar() { // Obtiene todos los registros nutricionales y los usuarios disponibles
        const res = await this._request("listar", { method: "GET" }); // Consulta GET al servidor
        return { // Retorna respuesta normalizada para la vista
            ok: Boolean(res.ok), // Convierte el indicador de éxito a booleano
            registros: Array.isArray(res.data) ? res.data : [], // Lista de registros nutricionales
            usuarios: Array.isArray(res.usuarios) ? res.usuarios : [], // Lista de usuarios para el selector
            message: res.message || "", // Mensaje informativo o de error
        }; // Fin objeto de retorno
    } // Fin de listar

    async crear(datos) { // Crea un nuevo registro nutricional asociado a un usuario
        return this._request("crear", { // Envía solicitud de creación
            method: "POST", // Usa método HTTP POST
            body: JSON.stringify({ // Serializa los datos nutricionales a JSON
                idUsuario: Number(datos.idUsuario) || 0, // ID numérico del usuario asociado
                alimento: String(datos.alimento || "").trim(), // Nombre del alimento sin espacios extra
                porcion: String(datos.porcion || "1 porción").trim(), // Porción con valor por defecto
                calorias: Number(datos.calorias), // Calorías en formato numérico
                proteinas: Number(datos.proteinas), // Proteínas en gramos
                carbohidratos: Number(datos.carbohidratos), // Carbohidratos en gramos
                grasas: Number(datos.grasas), // Grasas en gramos
                categoria: String(datos.categoria || "Desayuno").trim(), // Categoría de comida saneada
            }), // Fin de serialización JSON
        }); // Fin de llamada a _request
    } // Fin de crear

    async editar(idRegistro, datos) { // Modifica valores nutricionales, usuario o categoría de un registro existente
        return this._request("editar", { // Envía solicitud de actualización
            method: "POST", // Usa método HTTP POST
            body: JSON.stringify({ // Serializa el registro modificado a JSON
                idRegistro: Number(idRegistro) || 0, // ID numérico del registro a editar
                idUsuario: Number(datos.idUsuario) || 0, // ID numérico del usuario asociado
                alimento: String(datos.alimento || "").trim(), // Nombre del alimento saneado
                porcion: String(datos.porcion || "1 porción").trim(), // Porción con respaldo por defecto
                calorias: Number(datos.calorias), // Calorías actualizadas
                proteinas: Number(datos.proteinas), // Proteínas actualizadas
                carbohidratos: Number(datos.carbohidratos), // Carbohidratos actualizados
                grasas: Number(datos.grasas), // Grasas actualizadas
                categoria: String(datos.categoria || "Desayuno").trim(), // Categoría actualizada
            }), // Fin de serialización JSON
        }); // Fin de llamada a _request
    } // Fin de editar

    async eliminar(idRegistro) { // Elimina permanentemente un registro nutricional por su ID
        return this._request("eliminar", { // Envía solicitud de borrado
            method: "POST", // Usa método HTTP POST
            body: JSON.stringify({ idRegistro: Number(idRegistro) || 0 }), // Serializa el ID del registro a eliminar
        }); // Fin de llamada a _request
    } // Fin de eliminar
} // Fin de clase AlimentosController

export const alimentosController = new AlimentosController(); // Instancia lista para importar en vistas administrativas
