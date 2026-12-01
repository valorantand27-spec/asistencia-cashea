<?php
/**
 * adh.php - Calculadora de ADH (Imagen 5) y Plantilla WhatsApp (Imagen 6)
 * Con autodetección automática desde la asistencia del día y selector desplegable de turnos
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
?>

<!-- Encabezado de la Sección -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="inline-block bg-cyan-500 text-slate-950 px-3 py-1 font-black text-xs uppercase rounded-md tracking-wider mb-1">
            Métricas de Adherencia Operativa
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Calculadora de ADH & Generador WhatsApp</h1>
        <p class="text-sm text-slate-500">Autodetección automática con la asistencia del día en tiempo real y plantilla prediseñada para envío inmediato por WhatsApp.</p>
    </div>

    <a href="asistencia.php" class="inline-flex items-center px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold rounded-lg shadow-sm transition">
        <i class="fa-solid fa-arrow-left mr-2"></i> Volver a la Matriz
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-10">

    <!-- Lado Izquierdo: Calculadora de ADH (Imagen 5) -->
    <div class="lg:col-span-6 space-y-6">
        
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Barra superior turquesa idéntica a la Imagen 5 -->
            <div class="bg-cyan-400 py-3.5 px-6 font-black text-slate-950 flex items-center justify-between shadow-sm">
                <span class="text-base tracking-wide flex items-center">
                    <i class="fa-solid fa-calculator mr-2 text-slate-900"></i>
                    Calculadora de ADH
                </span>
                <span id="badgeSincronizacion" class="text-xs bg-cyan-950 text-cyan-200 px-2.5 py-0.5 rounded-full font-bold flex items-center">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block mr-1.5 animate-pulse"></span>
                    Autodetectado en vivo
                </span>
            </div>

            <div class="p-6">
                <!-- Parámetros del Reporte (Fecha y Turno con Select) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-4 mb-4 border-b border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Fecha del Reporte *</label>
                        <input type="date" id="adhFecha" value="<?= date('Y-m-d') ?>" onchange="ejecutarAutodeteccion()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-cyan-500 focus:outline-none font-semibold cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Turno (Horario) *</label>
                        <select id="adhTurno" onchange="ejecutarAutodeteccion()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-cyan-500 focus:outline-none font-semibold bg-white cursor-pointer">
                            <option value="08:00am - 05:00pm">08:00am - 05:00pm</option>
                            <option value="09:00am - 06:00pm" selected>09:00am - 06:00pm</option>
                            <option value="01:00pm - 10:00pm">01:00pm - 10:00pm</option>
                        </select>
                    </div>
                </div>

                <!-- Tabla de Campos Idénticos a la Imagen 5 -->
                <table class="w-full border-collapse border border-slate-300 text-xs mb-4">
                    <tbody class="divide-y divide-slate-300">
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-bold text-slate-800 border-r border-slate-300 w-2/3">
                                Analistas Requeridos (posiciones)
                            </td>
                            <td class="py-2 px-3 text-right">
                                <input type="number" id="adhRequeridos" value="36" min="0" oninput="calcularADH()" class="w-24 text-right font-black text-slate-900 text-sm px-2 py-1 border border-slate-200 rounded focus:border-cyan-500 focus:outline-none">
                            </td>
                        </tr>

                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-bold text-slate-800 border-r border-slate-300 flex items-center justify-between">
                                <span>Analistas Convocados con reductores (personas)</span>
                                <span class="text-[10px] text-slate-400 font-normal">Autodetectado</span>
                            </td>
                            <td class="py-2 px-3 text-right">
                                <input type="number" id="adhConvocados" value="38" min="0" oninput="calcularADH()" class="w-24 text-right font-black text-slate-900 text-sm px-2 py-1 border border-slate-200 rounded focus:border-cyan-500 focus:outline-none">
                            </td>
                        </tr>

                        <tr class="hover:bg-slate-50 bg-cyan-50/40">
                            <td class="py-2.5 px-4 font-bold text-slate-800 border-r border-slate-300 flex items-center justify-between">
                                <span>Ejecutivos en sala (Asistencias AP + T)</span>
                                <button type="button" onclick="ejecutarAutodeteccion(true)" class="text-[10px] text-cyan-700 bg-cyan-100 hover:bg-cyan-200 px-2 py-0.5 rounded font-bold transition" title="Volver a sincronizar con las asistencias AP y T de la matriz">
                                    <i class="fa-solid fa-arrows-rotate mr-1"></i> Re-Sincronizar
                                </button>
                            </td>
                            <td class="py-2 px-3 text-right">
                                <input type="number" id="adhEnSala" value="29" min="0" oninput="calcularADH()" class="w-24 text-right font-black text-cyan-900 text-sm px-2 py-1 border border-cyan-300 bg-cyan-50 rounded focus:border-cyan-500 focus:outline-none">
                            </td>
                        </tr>

                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-bold text-slate-800 border-r border-slate-300">
                                Jornada Especial Diurna 9:00am a 1:00pm
                            </td>
                            <td class="py-2 px-3 text-right">
                                <input type="number" id="adhJornadaEspecial" value="25" min="0" oninput="calcularADH()" class="w-24 text-right font-black text-slate-900 text-sm px-2 py-1 border border-slate-200 rounded focus:border-cyan-500 focus:outline-none">
                            </td>
                        </tr>

                        <!-- Fila de % de ADH (Calculado por el sistema) -->
                        <tr class="bg-cyan-100/70 border-t-2 border-cyan-400">
                            <td class="py-3 px-4 font-black text-cyan-950 text-sm border-r border-cyan-300">
                                % de ADH (Calculado por el Sistema)
                            </td>
                            <td class="py-3 px-3 text-right">
                                <span id="adhPorcentajeVisual" class="text-xl font-black text-cyan-900">150%</span>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Observaciones Especiales del Turno:</label>
                    <textarea id="adhObservaciones" rows="3" oninput="actualizarPlantillaWhatsApp()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-cyan-500 focus:outline-none font-sans" placeholder="- Inplant en modalidad remota...&#10;- Asistencia completa">- Inplant en modalidad remota (Genesis Mendez)
- Asistencia completa</textarea>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <span class="text-[11px] text-slate-400">
                        Fórmula: ((Ejecutivos en Sala + Jornada Especial) / Requeridos) * 100
                    </span>
                    <button onclick="guardarCalculoEnBD()" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-lg shadow-sm transition">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i> Guardar Registro
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- Lado Derecho: Generador y Previsualización de Plantilla WhatsApp (Imagen 6) -->
    <div class="lg:col-span-6 space-y-6">

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col h-full">
            <!-- Barra superior WhatsApp -->
            <div class="bg-emerald-600 py-3.5 px-6 font-black text-white flex items-center justify-between shadow-sm">
                <span class="text-base tracking-wide flex items-center">
                    <i class="fa-brands fa-whatsapp mr-2 text-2xl"></i>
                    Plantilla WhatsApp Prediseñada
                </span>
                <span class="text-xs bg-emerald-800 text-emerald-100 px-2.5 py-0.5 rounded-full font-bold">Auto-Actualizable</span>
            </div>

            <div class="p-6 flex-1 flex flex-col justify-between">
                
                <!-- Opciones de Saludo -->
                <div class="mb-4 flex items-center space-x-3 text-xs">
                    <span class="font-bold text-slate-700">Saludo:</span>
                    <label class="inline-flex items-center space-x-1 cursor-pointer">
                        <input type="radio" name="saludo" value="*Buenos dias*" checked onchange="actualizarPlantillaWhatsApp()" class="text-emerald-600">
                        <span class="text-slate-800">Buenos días</span>
                    </label>
                    <label class="inline-flex items-center space-x-1 cursor-pointer">
                        <input type="radio" name="saludo" value="*Buenas tardes*" onchange="actualizarPlantillaWhatsApp()" class="text-emerald-600">
                        <span class="text-slate-800">Buenas tardes</span>
                    </label>
                    <label class="inline-flex items-center space-x-1 cursor-pointer">
                        <input type="radio" name="saludo" value="*Buenas noches*" onchange="actualizarPlantillaWhatsApp()" class="text-emerald-600">
                        <span class="text-slate-800">Buenas noches</span>
                    </label>
                </div>

                <!-- Caja de Vista Previa Estilo Burbuja de WhatsApp -->
                <div class="bg-[#efeae2] p-4 rounded-xl border border-slate-300 shadow-inner mb-6 relative overflow-hidden">
                    <div class="max-w-md bg-white rounded-xl p-4 shadow-sm text-xs font-mono text-slate-900 border-l-4 border-emerald-500 whitespace-pre-wrap leading-relaxed select-all" id="whatsappPreview">
                        <!-- Se llena dinámicamente -->
                    </div>
                </div>

                <!-- Botones de Acción Inmediata -->
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <button onclick="copiarAlPortapapeles()" class="w-full sm:flex-1 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm rounded-xl shadow-md transition flex items-center justify-center space-x-2">
                        <i class="fa-regular fa-copy text-base"></i>
                        <span id="btnCopiarTexto">Copiar Reporte WhatsApp</span>
                    </button>

                    <button onclick="abrirWhatsAppWeb()" class="w-full sm:w-auto px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow transition flex items-center justify-center space-x-1.5" title="Enviar directamente">
                        <i class="fa-brands fa-whatsapp text-emerald-400 text-base"></i>
                        <span>Abrir en WhatsApp</span>
                    </button>
                </div>

            </div>
        </div>

    </div>

</div>

<script>
    let porcentajeCalculado = 150;

    /**
     * Autodetección automática al cargar la página o cambiar fecha/turno
     */
    async function ejecutarAutodeteccion(mostrarAviso = false) {
        const fecha = document.getElementById('adhFecha').value;
        const turno = document.getElementById('adhTurno').value;

        // Ajuste automático del saludo según el bloque seleccionado:
        // 8 a 5 o 9 a 6 -> Buenos dias
        // 1 a 10 -> Buenas tardes
        if (turno.includes('01:00pm') || turno.includes('1:00pm')) {
            const radTardes = document.querySelector('input[name="saludo"][value="*Buenas tardes*"]');
            if (radTardes) radTardes.checked = true;
        } else {
            const radDias = document.querySelector('input[name="saludo"][value="*Buenos dias*"]');
            if (radDias) radDias.checked = true;
        }

        try {
            const resp = await fetch(`api/adh.php?action=calcular_desde_asistencia&fecha=${fecha}&turno=${encodeURIComponent(turno)}`);
            const data = await resp.json();

            if (data.status === 'success') {
                if (data.convocados_estimados > 0) {
                    document.getElementById('adhConvocados').value = data.convocados_estimados;
                }
                document.getElementById('adhEnSala').value = data.en_sala_detectados;
                
                calcularADH();

                if (mostrarAviso) {
                    const detalleApT = (data.ap_detectados !== undefined && data.t_detectados !== undefined)
                        ? ` (${data.ap_detectados} AP + ${data.t_detectados} T)`
                        : ' (AP + T)';
                    showSuccessToast(`Sincronizado: ${data.en_sala_detectados} ejecutivos en sala${detalleApT}.`);
                }
            }
        } catch (e) {
            console.error('Error en autodetección:', e);
        }
    }

    function calcularADH() {
        const req = parseFloat(document.getElementById('adhRequeridos').value) || 0;
        const conv = parseFloat(document.getElementById('adhConvocados').value) || 0;
        const enSala = parseFloat(document.getElementById('adhEnSala').value) || 0;
        const esp = parseFloat(document.getElementById('adhJornadaEspecial').value) || 0;

        let pct = 0;
        if (req > 0) {
            pct = Math.round(((enSala + esp) / req) * 100);
        } else if (conv > 0) {
            pct = Math.round((enSala / conv) * 100);
        }

        porcentajeCalculado = pct;
        document.getElementById('adhPorcentajeVisual').textContent = `${pct}%`;

        actualizarPlantillaWhatsApp();
    }

    function actualizarPlantillaWhatsApp() {
        const saludo = document.querySelector('input[name="saludo"]:checked').value;
        const fechaRaw = document.getElementById('adhFecha').value;
        const turno = document.getElementById('adhTurno').value;
        const req = document.getElementById('adhRequeridos').value || 0;
        const conv = document.getElementById('adhConvocados').value || 0;
        const enSala = document.getElementById('adhEnSala').value || 0;
        const esp = document.getElementById('adhJornadaEspecial').value || 0;
        const obs = document.getElementById('adhObservaciones').value.trim();

        // Formato DD/MM/YYYY
        let fechaFormateada = fechaRaw;
        const partes = fechaRaw.split('-');
        if (partes.length === 3) {
            fechaFormateada = `${partes[2]}/${partes[1]}/${partes[0]}`;
        }

        // Construir Mensaje Exacto al de la Imagen 6
        let mensaje = `${saludo}\n`;
        mensaje += `*Reporte Cashea Pagos (${fechaFormateada})*\n`;
        mensaje += `*Turno: ${turno}*\n\n`;

        mensaje += `*Observaciones*\n`;
        mensaje += `* Analistas Requeridos: ${req}\n`;
        mensaje += `* Analistas Convocados con reductores: ${conv}\n`;
        mensaje += `* Analistas Asistentes en sala: ${enSala}\n`;
        mensaje += `* Jornada Especial diurna 9:00am a 1:00pm: ${esp}\n`;
        mensaje += `* Asistencia: ${porcentajeCalculado}%\n\n`;

        if (obs) {
            mensaje += `*Observaciones:*\n${obs}\n\n`;
        }

        mensaje += `*¡Feliz dia para todos!* ✨`;

        document.getElementById('whatsappPreview').textContent = mensaje;
    }

    function copiarAlPortapapeles() {
        const texto = document.getElementById('whatsappPreview').textContent;
        navigator.clipboard.writeText(texto).then(() => {
            const btn = document.getElementById('btnCopiarTexto');
            const original = btn.textContent;
            btn.textContent = '¡Copiado con Éxito!';
            showSuccessToast('¡Texto copiado al portapapeles listo para pegar en WhatsApp!');
            setTimeout(() => {
                btn.textContent = original;
            }, 2500);
        }).catch(err => {
            showErrorToast('No se pudo copiar automáticamente.');
        });
    }

    function abrirWhatsAppWeb() {
        const texto = encodeURIComponent(document.getElementById('whatsappPreview').textContent);
        window.open(`https://api.whatsapp.com/send?text=${texto}`, '_blank');
    }

    async function guardarCalculoEnBD() {
        const formData = new FormData();
        formData.append('fecha', document.getElementById('adhFecha').value);
        formData.append('turno', document.getElementById('adhTurno').value);
        formData.append('requeridos', document.getElementById('adhRequeridos').value);
        formData.append('convocados', document.getElementById('adhConvocados').value);
        formData.append('en_sala', document.getElementById('adhEnSala').value);
        formData.append('jornada_especial', document.getElementById('adhJornadaEspecial').value);
        formData.append('observaciones', document.getElementById('adhObservaciones').value);

        try {
            const resp = await fetch('api/adh.php?action=save', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();
            if (res.status === 'success') {
                showSuccessToast('Cálculo ADH registrado y guardado correctamente.');
            } else {
                showErrorToast(res.message);
            }
        } catch (e) {
            showErrorToast('Error al guardar cálculo.');
        }
    }

    // Al cargar la página: ejecutar la autodetección automática inmediatamente
    document.addEventListener('DOMContentLoaded', () => {
        ejecutarAutodeteccion(false);
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
