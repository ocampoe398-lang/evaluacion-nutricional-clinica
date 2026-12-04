const API = '../modelo/index.php';

let chartDoughnut = null;
let chartBarras = null;
let chartPreguntas = null;
let opcionesTemp = [];
let editandoPreguntaId = null;
let accionEliminar = null;
let formularioAdminActual = '';
let formularioDashboardActual = '';
let formulariosCache = [];

document.addEventListener('DOMContentLoaded', async () => {
    const autenticado = await verificarSesion();
    if (!autenticado) {
        window.location.href = '../vista/login.html';
        return;
    }

    initTabs();
    initEventos();
    await cargarDashboard();
    await cargarFormularios();
    await cargarFormulariosAdmin();
    await cargarFormulariosDashboard();
    await cargarPreguntasFiltro();
    await cargarPreguntasAdmin();
});

async function verificarSesion() {
    try {
        const res = await fetch(`${API}?route=admin_check`);
        const data = await res.json();
        return data.autenticado;
    } catch {
        return false;
    }
}

function initTabs() {
    document.querySelectorAll('.nav-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            document.querySelectorAll('.tab-content').forEach(tc => tc.classList.remove('active'));
            const target = document.getElementById('tab-' + tab.dataset.tab);
            if (target) target.classList.add('active');
        });
    });
}

function initEventos() {
    document.getElementById('btnLogout').addEventListener('click', cerrarSesion);
    document.getElementById('btnFiltrar').addEventListener('click', aplicarFiltros);
    document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiarFiltros);
    document.getElementById('btnNuevoFormulario').addEventListener('click', () => abrirModalFormulario());
    document.getElementById('btnGuardarFormulario').addEventListener('click', guardarFormulario);
    document.getElementById('btnNuevaPregunta').addEventListener('click', () => abrirModalPregunta());
    document.getElementById('btnGuardarPregunta').addEventListener('click', guardarPregunta);
    document.getElementById('btnAgregarOpcion').addEventListener('click', agregarOpcionModal);
    document.getElementById('btnConfirmarEliminar').addEventListener('click', confirmarEliminar);
    document.getElementById('filtroFormularioPreguntas').addEventListener('change', (e) => {
        formularioAdminActual = e.target.value;
        cargarPreguntasAdmin();
    });
    document.getElementById('filtroFormularioDashboard').addEventListener('change', (e) => {
        formularioDashboardActual = e.target.value;
        cargarDashboard();
        cargarPreguntasFiltro();
    });
}

async function cerrarSesion() {
    try {
        await fetch(`${API}?route=logout`);
    } catch {}
    window.location.href = '../vista/login.html';
}

// ========== FORMULARIOS ==========

async function cargarFormularios() {
    try {
        const res = await fetch(`${API}?route=formularios_admin`);
        const formularios = await res.json();
        formulariosCache = formularios;
        renderizarFormularios(formularios);
    } catch {
        mostrarToast('Error al cargar formularios', 'error');
    }
}

async function cargarFormulariosAdmin() {
    try {
        const res = await fetch(`${API}?route=formularios_admin`);
        const formularios = await res.json();
        const select = document.getElementById('filtroFormularioPreguntas');
        select.innerHTML = '<option value="">Todos los formularios</option>';
        formularios.forEach(f => {
            const opt = document.createElement('option');
            opt.value = f.id_formulario;
            opt.textContent = f.titulo;
            select.appendChild(opt);
        });
    } catch {}
}

async function cargarFormulariosDashboard() {
    try {
        const res = await fetch(`${API}?route=formularios_admin`);
        const formularios = await res.json();
        const select = document.getElementById('filtroFormularioDashboard');
        select.innerHTML = '<option value="">Todos los formularios</option>';
        formularios.forEach(f => {
            const opt = document.createElement('option');
            opt.value = f.id_formulario;
            opt.textContent = f.titulo;
            select.appendChild(opt);
        });
    } catch {}
}

async function cargarPreguntasFiltro() {
    try {
        const qs = `route=preguntas_admin${formularioDashboardActual ? '&id_formulario=' + formularioDashboardActual : ''}`;
        const res = await fetch(`${API}?${qs}`);
        const preguntas = await res.json();
        const select = document.getElementById('filtroPregunta');
        const preguntaActual = select.value;
        select.innerHTML = '<option value="">Todas las preguntas</option>';
        preguntas.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id_pregunta;
            opt.textContent = p.enunciado;
            select.appendChild(opt);
        });
        if (preguntas.some(p => String(p.id_pregunta) === String(preguntaActual))) {
            select.value = preguntaActual;
        }
    } catch {}
}

function renderizarFormularios(formularios) {
    const container = document.getElementById('formulariosList');
    container.innerHTML = '';

    if (!formularios.length) {
        container.innerHTML = '<p class="text-center" style="color:#95A5A6;padding:40px;">No hay formularios registrados. Cree el primero.</p>';
        return;
    }

    formularios.forEach(f => {
        const card = document.createElement('div');
        card.className = 'formulario-admin-card';
        card.dataset.id = f.id_formulario;

        const estadoBadge = f.activo
            ? '<span class="estado-badge activo">Activo</span>'
            : '<span class="estado-badge inactivo">Inactivo</span>';

        card.innerHTML = `
            <div class="pregunta-admin-header">
                <div>
                    <div class="preg-enunciado">${escapeHtml(f.titulo)}</div>
                    <div style="display:flex;gap:8px;align-items:center;margin-top:4px;">
                        ${estadoBadge}
                        <span style="color:#95A5A6;font-size:0.8rem;">${f.total_preguntas} pregunta(s)</span>
                    </div>
                    ${f.descripcion ? `<p style="color:#7F8C8D;font-size:0.85rem;margin-top:6px;">${escapeHtml(f.descripcion)}</p>` : ''}
                </div>
                <div class="pregunta-admin-actions">
                    <button class="btn btn-sm btn-outline" onclick="editarFormulario(${f.id_formulario})">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Editar
                    </button>
                    <button class="btn btn-sm ${f.activo ? 'btn-outline' : 'btn-success'}" onclick="toggleFormulario(${f.id_formulario}, ${f.activo ? 0 : 1})">
                        ${f.activo ? 'Desactivar' : 'Activar'}
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="confirmarEliminarFormulario(${f.id_formulario})">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
                        Eliminar
                    </button>
                </div>
            </div>
        `;

        container.appendChild(card);
    });
}

function abrirModalFormulario(formularioData = null) {
    const editId = document.getElementById('editFormularioId');
    const titulo = document.getElementById('formularioTitulo');
    const desc = document.getElementById('formularioDescripcion');
    const title = document.getElementById('modalFormularioTitle');

    if (formularioData) {
        editId.value = formularioData.id_formulario;
        titulo.value = formularioData.titulo;
        desc.value = formularioData.descripcion || '';
        title.textContent = 'Editar Formulario';
    } else {
        editId.value = '';
        titulo.value = '';
        desc.value = '';
        title.textContent = 'Nuevo Formulario';
    }

    document.getElementById('modalFormulario').style.display = 'flex';
}

async function guardarFormulario() {
    const titulo = document.getElementById('formularioTitulo').value.trim();
    const descripcion = document.getElementById('formularioDescripcion').value.trim();
    const editId = document.getElementById('editFormularioId').value;

    if (!titulo) {
        mostrarToast('El titulo es obligatorio', 'error');
        return;
    }

    const btn = document.getElementById('btnGuardarFormulario');
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    try {
        let res;
        if (editId) {
            res = await fetch(`${API}?route=formulario_editar&id=${editId}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ _method: 'PUT', titulo, descripcion })
            });
        } else {
            res = await fetch(`${API}?route=formularios_admin`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ titulo, descripcion })
            });
        }
        const data = await res.json();
        if (!data.success) throw new Error(data.error);

        cerrarModal('modalFormulario');
        mostrarToast(editId ? 'Formulario actualizado' : 'Formulario creado', 'success');
        await cargarFormularios();
    } catch (err) {
        mostrarToast(err.message || 'Error al guardar el formulario', 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Guardar';
    }
}

async function editarFormulario(id) {
    try {
        const res = await fetch(`${API}?route=formulario_ver&id=${id}`);
        const formulario = await res.json();
        abrirModalFormulario(formulario);
    } catch {
        mostrarToast('Error al cargar el formulario', 'error');
    }
}

function confirmarEliminarFormulario(id) {
    const f = formulariosCache.find(x => x.id_formulario == id);
    const titulo = f ? f.titulo : 'formulario';
    accionEliminar = { tipo: 'formulario', id };
    document.getElementById('confirmarMensaje').textContent = `Esta seguro de eliminar el formulario "${titulo}"? Sus preguntas y respuestas asociadas tambien se eliminaran.`;
    document.getElementById('modalConfirmar').style.display = 'flex';
}

async function toggleFormulario(id, nuevoEstado) {
    try {
        const res = await fetch(`${API}?route=formulario_toggle&id=${id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ _method: 'PUT', activo: nuevoEstado })
        });
        const data = await res.json();
        if (!data.success) throw new Error();
        mostrarToast(nuevoEstado ? 'Formulario activado' : 'Formulario desactivado', 'success');
        await cargarFormularios();
    } catch {
        mostrarToast('Error al cambiar estado', 'error');
    }
}

async function cargarDashboard() {
    try {
        const qs = `route=estadisticas${formularioDashboardActual ? '&id_formulario=' + formularioDashboardActual : ''}`;
        const res = await fetch(`${API}?${qs}`);
        const data = await res.json();

        document.getElementById('totalEvaluaciones').textContent = data.total || 0;
        document.getElementById('totalSinRiesgo').textContent = data.riesgos?.sin_riesgo || 0;
        document.getElementById('totalRiesgoLeve').textContent = data.riesgos?.riesgo_leve || 0;
        document.getElementById('totalRiesgoModerado').textContent = data.riesgos?.riesgo_moderado || 0;
        document.getElementById('totalRiesgoSevero').textContent = data.riesgos?.riesgo_severo || 0;

        renderizarGraficos(data);
    } catch (err) {
        mostrarToast('Error al cargar estadisticas', 'error');
    }
}

function renderizarGraficos(data) {
    const riesgoCtx = document.getElementById('chartDoughnut').getContext('2d');
    const carrerasCtx = document.getElementById('chartBarras').getContext('2d');

    const labels = ['Sin Riesgo', 'Riesgo Leve', 'Riesgo Moderado', 'Riesgo Severo'];
    const valores = [
        data.riesgos?.sin_riesgo || 0,
        data.riesgos?.riesgo_leve || 0,
        data.riesgos?.riesgo_moderado || 0,
        data.riesgos?.riesgo_severo || 0
    ];
    const colores = ['#27AE60', '#F1C40F', '#E67E22', '#E74C3C'];

    if (chartDoughnut) chartDoughnut.destroy();
    chartDoughnut = new Chart(riesgoCtx, {
        type: 'doughnut',
        data: { labels, datasets: [{ data: valores, backgroundColor: colores, borderWidth: 3, borderColor: '#fff' }] },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { position: 'bottom', labels: { padding: 16, font: { family: 'Raleway', size: 12 }, usePointStyle: true, pointStyle: 'circle' } } },
            cutout: '65%'
        }
    });

    const carreras = data.carreras || {};
    const carrerasLabels = Object.keys(carreras);
    const carrerasValues = Object.values(carreras);
    const coloresCarreras = ['#1B6CA8', '#2ECC71', '#E67E22', '#9B59B6', '#95A5A6'];

    if (chartBarras) chartBarras.destroy();
    chartBarras = new Chart(carrerasCtx, {
        type: 'bar',
        data: { labels: carrerasLabels, datasets: [{ label: 'Evaluaciones', data: carrerasValues, backgroundColor: coloresCarreras.slice(0, carrerasLabels.length), borderRadius: 6, barThickness: 40 }] },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1, font: { family: 'Raleway' } }, grid: { color: '#F0F2F5' } }, x: { ticks: { font: { family: 'Raleway', size: 11 } }, grid: { display: false } } }
        }
    });

    renderizarGraficoPreguntas(data);
    renderizarDetalleRespuestas(data);
}

function renderizarGraficoPreguntas(data) {
    const filaPreguntas = data.preguntas || [];
    const ctxPreguntas = document.getElementById('chartPreguntas').getContext('2d');

    if (!filaPreguntas.length) {
        if (chartPreguntas) {
            chartPreguntas.destroy();
            chartPreguntas = null;
        }
        ctxPreguntas.clearRect(0, 0, ctxPreguntas.canvas.width, ctxPreguntas.canvas.height);
        return;
    }

    const labels = filaPreguntas.map(x => x.label || '');
    const valores = filaPreguntas.map(x => parseFloat(x.valor) || 0);
    const conPregunta = !!document.getElementById('filtroPregunta').value;

    const title = document.getElementById('chartPreguntasTitle');
    if (title) {
        title.textContent = conPregunta
            ? 'Distribucion de respuestas por opcion'
            : 'Puntaje promedio por pregunta';
    }

    const esEntero = valores.every(v => Number.isInteger(v));
    const color = conPregunta ? '#1B6CA8' : '#2ECC71';

    if (chartPreguntas) chartPreguntas.destroy();

    chartPreguntas = new Chart(ctxPreguntas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: conPregunta ? 'Respuestas' : 'Promedio de puntos',
                data: valores,
                backgroundColor: color,
                borderRadius: 6,
                maxBarThickness: 60
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: esEntero ? 1 : 0.5, font: { family: 'Raleway' } },
                    grid: { color: '#F0F2F5' }
                },
                x: {
                    ticks: {
                        font: { family: 'Raleway', size: 10 },
                        maxRotation: 0,
                        autoSkip: false,
                        callback: (val, i) => truncarEtiqueta(labels[i], 22)
                    },
                    grid: { display: false }
                }
            }
        }
    });
}

function truncarEtiqueta(texto, max) {
    if (!texto) return '';
    return texto.length > max ? texto.slice(0, max - 1) + '...' : texto;
}

function renderizarDetalleRespuestas(data) {
    const contenedor = document.getElementById('detalleRespuestas');
    const detalle = data.detalle_respuestas || { preguntas: [], sesiones: [] };
    const preguntas = detalle.preguntas || [];
    const sesiones = detalle.sesiones || [];

    if (!sesiones.length) {
        contenedor.innerHTML = '<p class="text-center" style="color:#95A5A6;padding:24px;">No hay evaluaciones para los filtros seleccionados.</p>';
        return;
    }

    const riesgoColores = {
        sin_riesgo: '#27AE60',
        riesgo_leve: '#F1C40F',
        riesgo_moderado: '#E67E22',
        riesgo_severo: '#E74C3C'
    };

    let html = '<div class="detalle-table-wrap"><table class="detalle-table"><thead><tr>';
    html += '<th>#</th><th>Fecha</th><th>Edad</th><th>Carrera</th>';
    preguntas.forEach(p => {
        const texto = p.enunciado || '';
        const corto = texto.length > 26 ? texto.slice(0, 25) + '...' : texto;
        html += `<th title="${escapeHtml(texto)}">${escapeHtml(corto)}</th>`;
    });
    html += '<th>Puntos</th><th>Riesgo</th>';
    html += '</tr></thead><tbody>';

    sesiones.forEach((s, i) => {
        const color = riesgoColores[s.clasificacion_clave] || '#7F8C8D';
        html += '<tr>';
        html += `<td>${i + 1}</td>`;
        html += `<td>${escapeHtml(s.fecha_creacion || '')}</td>`;
        html += `<td>${s.edad ?? '-'}</td>`;
        html += `<td>${escapeHtml(s.carrera || '-')}</td>`;

        preguntas.forEach(p => {
            const r = s.respuestas[p.id_pregunta];
            if (r) {
                const opcion = r.opcion ? String(r.opcion) : 'Sin opcion';
                html += `<td><div class="detalle-opcion"><span class="detalle-opcion-texto">${escapeHtml(opcion)}</span><span class="detalle-puntos">${r.puntos} pts</span></div></td>`;
            } else {
                html += '<td><span class="detalle-vacio">—</span></td>';
            }
        });

        html += `<td class="detalle-puntaje">${s.puntaje_total}</td>`;
        html += `<td><span class="estado-badge" style="background:${color}22;color:${color};border:1px solid ${color}66;">${escapeHtml(s.clasificacion || '-')}</span></td>`;
        html += '</tr>';
    });

    html += '</tbody></table></div>';
    contenedor.innerHTML = html;
}

function obtenerFiltros() {
    return {
        edad_min: document.getElementById('filtroEdadMin').value,
        edad_max: document.getElementById('filtroEdadMax').value,
        carrera: document.getElementById('filtroCarrera').value,
        fecha_desde: document.getElementById('filtroFechaDesde').value,
        fecha_hasta: document.getElementById('filtroFechaHasta').value,
        id_pregunta: document.getElementById('filtroPregunta').value
    };
}

async function aplicarFiltros() {
    const filtros = obtenerFiltros();
    const params = new URLSearchParams();
    Object.entries(filtros).forEach(([k, v]) => { if (v) params.append(k, v); });

    try {
        const res = await fetch(`${API}?route=estadisticas&${params.toString()}`);
        const data = await res.json();
        renderizarGraficos(data);
        mostrarToast('Filtros aplicados', 'success');
    } catch {
        mostrarToast('Error al aplicar filtros', 'error');
    }
}

function limpiarFiltros() {
    document.querySelectorAll('.filter-input').forEach(el => el.value = '');
    cargarDashboard();
    mostrarToast('Filtros limpiados', 'info');
}

async function cargarPreguntasAdmin() {
    try {
        const qs = `route=preguntas_admin${formularioAdminActual ? '&id_formulario=' + formularioAdminActual : ''}`;
        const res = await fetch(`${API}?${qs}`);
        const preguntas = await res.json();
        renderizarPreguntasAdmin(preguntas);
    } catch {
        mostrarToast('Error al cargar preguntas', 'error');
    }
}

function renderizarPreguntasAdmin(preguntas) {
    const container = document.getElementById('preguntasList');
    container.innerHTML = '';

    if (!preguntas.length) {
        container.innerHTML = '<p class="text-center" style="color:#95A5A6;padding:40px;">No hay preguntas registradas. Cree la primera pregunta.</p>';
        return;
    }

    preguntas.forEach(p => {
        const card = document.createElement('div');
        card.className = 'pregunta-admin-card';
        card.dataset.id = p.id_pregunta;

        card.innerHTML = `
            <div class="pregunta-admin-header">
                <div>
                    <div class="preg-enunciado">${escapeHtml(p.enunciado)}</div>
                </div>
                <div class="pregunta-admin-actions">
                    <button class="btn btn-sm btn-outline" onclick="editarPregunta(${p.id_pregunta})">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Editar
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="confirmarEliminarPregunta(${p.id_pregunta})">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>
                        Eliminar
                    </button>
                </div>
            </div>
            <div class="opciones-list" id="opciones-pregunta-${p.id_pregunta}">
                <span style="color:#95A5A6;font-size:0.85rem;">Cargando opciones...</span>
            </div>
        `;

        container.appendChild(card);
        cargarOpcionesPregunta(p.id_pregunta);
    });
}

async function cargarOpcionesPregunta(idPregunta) {
    try {
        const res = await fetch(`${API}?route=opciones_por_preg&id=${idPregunta}`);
        const opciones = await res.json();
        const container = document.getElementById(`opciones-pregunta-${idPregunta}`);

        if (!opciones.length) {
            container.innerHTML = '<span style="color:#95A5A6;font-size:0.85rem;">Sin opciones</span>';
            return;
        }

        container.innerHTML = opciones.map(o => `
            <div class="opcion-item">
                <span>${o.texto_opcion} <span class="opcion-puntos">(${o.puntos} pts)</span></span>
            </div>
        `).join('');
    } catch {}
}

function abrirModalPregunta(preguntaData = null) {
    if (!preguntaData && !formularioAdminActual) {
        mostrarToast('Seleccione un formulario antes de crear una pregunta', 'error');
        return;
    }

    editandoPreguntaId = preguntaData ? preguntaData.id_pregunta : null;
    opcionesTemp = [];

    document.getElementById('modalPreguntaTitle').textContent = preguntaData ? 'Editar Pregunta' : 'Nueva Pregunta';
    document.getElementById('editPreguntaId').value = preguntaData ? preguntaData.id_pregunta : '';
    document.getElementById('preguntaEnunciado').value = preguntaData ? preguntaData.enunciado : '';

    document.getElementById('opcionesContainer').innerHTML = '';

    if (preguntaData) {
        fetch(`${API}?route=opciones_por_preg&id=${preguntaData.id_pregunta}`)
            .then(r => r.json())
            .then(opciones => {
                opcionesTemp = opciones.map(o => ({
                    id: o.id_opcion,
                    texto: o.texto_opcion,
                    puntos: o.puntos,
                    existente: true
                }));
                renderizarOpcionesModal();
            });
    }

    document.getElementById('modalPregunta').style.display = 'flex';
}

function renderizarOpcionesModal() {
    const container = document.getElementById('opcionesContainer');
    container.innerHTML = '';

    opcionesTemp.forEach((o, idx) => {
        const div = document.createElement('div');
        div.className = 'opcion-modal-item';
        div.innerHTML = `
            <input type="text" class="form-input opcion-texto" value="${o.texto}" placeholder="Texto de la opcion" data-index="${idx}">
            <input type="number" class="form-input puntos-input" value="${o.puntos}" placeholder="Pts" min="0" max="10" data-index="${idx}">
            <button class="btn btn-sm btn-danger" onclick="eliminarOpcionTemp(${idx})">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        `;
        container.appendChild(div);
    });
}

function agregarOpcionModal() {
    syncOpcionesFromDOM();
    opcionesTemp.push({ texto: '', puntos: 0, existente: false });
    renderizarOpcionesModal();
}

function eliminarOpcionTemp(idx) {
    syncOpcionesFromDOM();
    opcionesTemp.splice(idx, 1);
    renderizarOpcionesModal();
}

function syncOpcionesFromDOM() {
    document.querySelectorAll('#opcionesContainer .opcion-modal-item').forEach(item => {
        const idx = parseInt(item.querySelector('.opcion-texto').dataset.index);
        if (opcionesTemp[idx]) {
            opcionesTemp[idx].texto = item.querySelector('.opcion-texto').value;
            opcionesTemp[idx].puntos = parseInt(item.querySelector('.puntos-input').value) || 0;
        }
    });
}

async function guardarPregunta() {
    const enunciado = document.getElementById('preguntaEnunciado').value.trim();

    if (!enunciado) {
        mostrarToast('El enunciado es obligatorio', 'error');
        return;
    }

    const opcionesDelModal = [];
    document.querySelectorAll('#opcionesContainer .opcion-modal-item').forEach(item => {
        const texto = item.querySelector('.opcion-texto').value.trim();
        const puntos = parseInt(item.querySelector('.puntos-input').value) || 0;
        if (texto) {
            opcionesDelModal.push({ texto, puntos });
        }
    });

    if (opcionesDelModal.length === 0) {
        mostrarToast('Debe agregar al menos una opcion de respuesta', 'error');
        return;
    }

    const btnGuardar = document.getElementById('btnGuardarPregunta');
    btnGuardar.disabled = true;
    btnGuardar.textContent = 'Guardando...';

    try {
        let idPregunta;
        if (editandoPreguntaId) {
            const res = await fetch(`${API}?route=pregunta_editar&id=${editandoPreguntaId}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ _method: 'PUT', enunciado })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.error);
            idPregunta = editandoPreguntaId;

            const oldRes = await fetch(`${API}?route=opciones_por_preg&id=${idPregunta}`);
            const oldOpciones = await oldRes.json();
            for (const old of oldOpciones) {
                await fetch(`${API}?route=opcion_eliminar&id=${old.id_opcion}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ _method: 'DELETE' })
                });
            }
        } else {
            const res = await fetch(`${API}?route=preguntas_admin`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ enunciado, id_formulario: formularioAdminActual || null })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.error);
            idPregunta = data.id_pregunta;
        }

        for (const o of opcionesDelModal) {
            await fetch(`${API}?route=opciones_admin`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id_pregunta: idPregunta, texto_opcion: o.texto, puntos: o.puntos })
            });
        }

        cerrarModal('modalPregunta');
        opcionesTemp = [];
        editandoPreguntaId = null;
        mostrarToast('Pregunta guardada exitosamente', 'success');
        await cargarPreguntasAdmin();
    } catch (err) {
        mostrarToast('Error al guardar la pregunta', 'error');
    } finally {
        btnGuardar.disabled = false;
        btnGuardar.textContent = 'Guardar';
    }
}

async function editarPregunta(id) {
    try {
        const res = await fetch(`${API}?route=pregunta_ver&id=${id}`);
        const pregunta = await res.json();
        abrirModalPregunta(pregunta);
    } catch {
        mostrarToast('Error al cargar la pregunta', 'error');
    }
}

function confirmarEliminarPregunta(id) {
    accionEliminar = { tipo: 'pregunta', id };
    document.getElementById('confirmarMensaje').textContent = 'Esta seguro de eliminar esta pregunta? Tambien se eliminaran todas sus opciones y respuestas asociadas.';
    document.getElementById('modalConfirmar').style.display = 'flex';
}

async function confirmarEliminar() {
    if (!accionEliminar) return;

    try {
        if (accionEliminar.tipo === 'pregunta') {
            const res = await fetch(`${API}?route=pregunta_eliminar&id=${accionEliminar.id}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ _method: 'DELETE' })
            });
            const data = await res.json();
            if (!data.success) throw new Error();
            mostrarToast('Pregunta eliminada', 'success');
            await cargarPreguntasAdmin();
        } else if (accionEliminar.tipo === 'opcion') {
            const res = await fetch(`${API}?route=opcion_eliminar&id=${accionEliminar.id}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ _method: 'DELETE' })
            });
            const data = await res.json();
            if (!data.success) throw new Error();
            mostrarToast('Opcion eliminada', 'success');
        } else if (accionEliminar.tipo === 'formulario') {
            const res = await fetch(`${API}?route=formulario_eliminar&id=${accionEliminar.id}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ _method: 'DELETE' })
            });
            const data = await res.json();
            if (!data.success) {
                mostrarToast(data.error || 'Error al eliminar', 'error');
                cerrarModal('modalConfirmar');
                accionEliminar = null;
                return;
            }
            mostrarToast('Formulario eliminado', 'success');
            await cargarFormularios();
        }
    } catch {
        mostrarToast('Error al eliminar', 'error');
    }

    cerrarModal('modalConfirmar');
    accionEliminar = null;
}

function cerrarModal(id) {
    document.getElementById(id).style.display = 'none';
}

document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
    }
});

function mostrarToast(mensaje, tipo = 'info') {
    const toast = document.getElementById('toast');
    toast.textContent = mensaje;
    toast.className = `toast ${tipo}`;
    toast.classList.add('show');

    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}
