const API = 'modelo/index.php';

let preguntas = [];
let pasoActual = 0;
let formularioActual = null;
const respuestas = {};

document.addEventListener('DOMContentLoaded', async () => {
    await cargarFormularios();
    setupEventos();
});

async function cargarFormularios() {
    try {
        const res = await fetch(`${API}?route=formularios`);
        if (!res.ok) return;

        const formularios = await res.json();
        const select = document.getElementById('formularioSelect');

        if (!Array.isArray(formularios) || !formularios.length) {
            select.innerHTML = '<option value="">No hay formularios disponibles</option>';
            return;
        }

        formularios.forEach(f => {
            const opt = document.createElement('option');
            opt.value = f.id_formulario;
            opt.textContent = f.titulo;
            if (f.descripcion) opt.title = f.descripcion;
            select.appendChild(opt);
        });
    } catch (err) {
        console.error('Error al cargar formularios:', err);
    }
}

async function cargarPreguntas(idFormulario) {
    try {
        const res = await fetch(`${API}?route=preguntas&id_formulario=${idFormulario}`);

        if (!res.ok) {
            console.error('Error HTTP al cargar preguntas:', res.status);
            return;
        }

        preguntas = await res.json();

        if (!Array.isArray(preguntas)) {
            console.error('Respuesta inesperada, se esperaba un array:', preguntas);
            return;
        }

        generarPasosPreguntas();
        generarProgressBar();
        mostrarPaso(0);
    } catch (err) {
        console.error('Error al cargar preguntas:', err);
    }
}

function generarPasosPreguntas() {
    const contenedor = document.getElementById('pasosPreguntas');
    contenedor.innerHTML = '';

    const section = document.createElement('section');
    section.className = 'form-step';
    section.id = 'paso2';

    let html = `
        <div class="step-header">
            <span class="step-number">2</span>
            <h2>Preguntas de Evaluacion</h2>
        </div>
        <p class="step-desc">Responda las siguientes preguntas sobre sus habitos alimenticios.</p>
    `;

    preguntas.forEach(p => {
        html += `
            <div class="pregunta-card" data-pregunta-id="${p.id_pregunta}">
                <div class="pregunta-texto">${p.enunciado}</div>
                <div class="opciones-grid">
        `;

        p.opciones.forEach(o => {
            html += `
                    <button type="button" class="opcion-btn" data-id-opcion="${o.id_opcion}" data-id-pregunta="${p.id_pregunta}" data-puntos="${o.puntos}">
                        <span class="opcion-radio"></span>
                        <span>${o.texto_opcion}</span>
                    </button>
            `;
        });

        html += `</div></div>`;
    });

    section.innerHTML = html;
    contenedor.appendChild(section);
}

function generarProgressBar() {
    const container = document.getElementById('progressSteps');
    container.innerHTML = '';

    const paso1 = document.createElement('div');
    paso1.className = 'prog-step';
    paso1.dataset.paso = '1';
    paso1.innerHTML = `<span class="prog-num">1</span><span>Datos Personales</span>`;
    container.appendChild(paso1);

    const paso2 = document.createElement('div');
    paso2.className = 'prog-step';
    paso2.dataset.paso = '2';
    paso2.innerHTML = `<span class="prog-num">2</span><span>Preguntas</span>`;
    container.appendChild(paso2);
}

function mostrarPaso(idx) {
    const pasos = document.querySelectorAll('.form-step');
    pasos.forEach((p, i) => {
        p.classList.toggle('active', i === idx);
    });

    const progSteps = document.querySelectorAll('.prog-step');
    progSteps.forEach((p, i) => {
        p.classList.remove('active', 'completed');
        if (i < idx) p.classList.add('completed');
        if (i === idx) p.classList.add('active');
    });

    pasoActual = idx;

    const navButtons = document.getElementById('navButtons');
    const btnAnterior = document.getElementById('btnAnterior');
    const btnSiguiente = document.getElementById('btnSiguiente');
    const btnEnviar = document.getElementById('btnEnviar');

    if (idx === 0) {
        navButtons.style.display = 'none';
        return;
    }

    navButtons.style.display = 'flex';
    btnAnterior.style.display = idx > 1 ? 'inline-flex' : 'none';

    if (idx < 1) {
        btnSiguiente.style.display = 'inline-flex';
        btnEnviar.style.display = 'none';
    } else {
        btnSiguiente.style.display = 'none';
        btnEnviar.style.display = 'inline-flex';
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function irAlSiguiente() {
    if (pasoActual < 1) {
        mostrarPaso(pasoActual + 1);
    }
}

function irAlAnterior() {
    if (pasoActual > 1) {
        mostrarPaso(pasoActual - 1);
    }
}

function setupEventos() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.opcion-btn');
        if (!btn) return;

        const idPregunta = btn.dataset.idPregunta;
        const idOpcion = btn.dataset.idOpcion;
        const puntos = parseInt(btn.dataset.puntos);

        const parent = btn.closest('.opciones-grid');
        parent.querySelectorAll('.opcion-btn').forEach(b => b.classList.remove('selected'));

        btn.classList.add('selected');
        respuestas[idPregunta] = { id_opcion: parseInt(idOpcion), puntos };
    });

    document.getElementById('formularioSelect').addEventListener('change', async (e) => {
        const id = e.target.value;
        if (id) {
            formularioActual = parseInt(id);
            await cargarPreguntas(id);
        }
        validarPaso1();
    });

    document.getElementById('btnPaso1Siguiente').addEventListener('click', () => {
        mostrarPaso(1);
    });

    ['edadPaciente', 'carreraEstudiante'].forEach(id => {
        document.getElementById(id).addEventListener('change', validarPaso1);
        if (document.getElementById(id).tagName === 'INPUT') {
            document.getElementById(id).addEventListener('input', validarPaso1);
        }
    });

    document.getElementById('btnSiguiente').addEventListener('click', irAlSiguiente);
    document.getElementById('btnAnterior').addEventListener('click', irAlAnterior);
    document.getElementById('btnEnviar').addEventListener('click', enviarEvaluacion);
}

function validarPaso1() {
    const formulario = document.getElementById('formularioSelect').value;
    const edad = document.getElementById('edadPaciente').value;
    const carrera = document.getElementById('carreraEstudiante').value;

    const valido = formulario && edad && parseInt(edad) > 0 && parseInt(edad) <= 100 && carrera;
    document.getElementById('btnPaso1Siguiente').disabled = !valido;
}

async function enviarEvaluacion() {
    const btnEnviar = document.getElementById('btnEnviar');
    btnEnviar.disabled = true;
    btnEnviar.innerHTML = 'Enviando...';

    const idSesion = 'eval_' + Date.now() + '_' + Math.random().toString(36).substr(2, 6);

    const payload = {
        id_sesion: idSesion,
        id_formulario: formularioActual,
        edad: parseInt(document.getElementById('edadPaciente').value) || null,
        carrera: document.getElementById('carreraEstudiante').value,
        respuestas: Object.entries(respuestas).map(([idPregunta, data]) => ({
            id_pregunta: parseInt(idPregunta),
            id_opcion: data.id_opcion
        }))
    };

    try {
        const res = await fetch(`${API}?route=respuestas`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();

        if (data.success) {
            mostrarResultado(data);
        } else {
            alert('Error: ' + (data.error || 'No se pudo guardar la evaluacion'));
        }
    } catch (err) {
        alert('Error de conexion con el servidor');
    } finally {
        btnEnviar.disabled = false;
        btnEnviar.innerHTML = 'Enviar Evaluacion';
    }
}

function mostrarResultado(data) {
    const el = document.getElementById('resultRecomendacion');
    el.textContent = 'Su evaluacion fue registrada correctamente. La docencia analizara los resultados para brindar orientacion nutricional.';
    document.getElementById('modalResultado').style.display = 'flex';
}

document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
    }
});
