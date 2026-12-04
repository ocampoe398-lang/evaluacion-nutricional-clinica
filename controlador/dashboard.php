<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../vista/login.html');
    exit;
}
header('Content-Type: text/html; charset=utf-8');
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Evaluacion Nutricional</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="../vista/estilo/estilo.css">
</head>
<body class="dashboard-body">
    <nav class="dashboard-nav">
        <div class="nav-brand">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <span>Panel Docente</span>
        </div>
        <div class="nav-tabs">
            <button class="nav-tab active" data-tab="dashboard">Dashboard</button>
            <button class="nav-tab" data-tab="formularios">Formularios</button>
            <button class="nav-tab" data-tab="preguntas">Gestionar Preguntas</button>
        </div>
        <button id="btnLogout" class="btn btn-sm btn-outline">Cerrar Sesion</button>
    </nav>

    <div class="dashboard-content">
        <section id="tab-dashboard" class="tab-content active">
            <div class="dashboard-formulario-bar">
                <label for="filtroFormularioDashboard">Formulario:</label>
                <select id="filtroFormularioDashboard" class="form-input filter-input">
                    <option value="">Todos los formularios</option>
                </select>
            </div>
            <div class="stats-grid" id="statsGrid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number" id="totalEvaluaciones">0</span>
                        <span class="stat-label">Evaluaciones</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="15"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number" id="totalSinRiesgo">0</span>
                        <span class="stat-label">Sin Riesgo</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon yellow">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number" id="totalRiesgoLeve">0</span>
                        <span class="stat-label">Riesgo Leve</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number" id="totalRiesgoModerado">0</span>
                        <span class="stat-label">Riesgo Moderado</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number" id="totalRiesgoSevero">0</span>
                        <span class="stat-label">Riesgo Severo</span>
                    </div>
                </div>
            </div>

            <div class="filters-bar">
                <h3>Filtros</h3>
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Edad min</label>
                        <input type="number" id="filtroEdadMin" class="form-input filter-input" placeholder="Min" min="0" max="100" oninput="if(this.value>100)this.value=100;if(this.value<0)this.value=0">
                    </div>
                    <div class="filter-group">
                        <label>Edad max</label>
                        <input type="number" id="filtroEdadMax" class="form-input filter-input" placeholder="Max" min="0" max="100" oninput="if(this.value>100)this.value=100;if(this.value<0)this.value=0">
                    </div>
                    <div class="filter-group">
                        <label>Carrera</label>
                        <select id="filtroCarrera" class="form-input filter-input">
                            <option value="">Todas</option>
                            <option value="Enfermeria">Enfermeria</option>
                            <option value="Recursos Humanos">Recursos Humanos</option>
                            <option value="Seguridad e Higiene">Seguridad e Higiene</option>
                            <option value="Instrumentacion Quirurgica">Instrumentacion Quirurgica</option>
                            <option value="Bibliotecologia">Bibliotecologia</option>
                            <option value="Analisis de Sistemas">Analisis de Sistemas</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Fecha desde</label>
                        <input type="date" id="filtroFechaDesde" class="form-input filter-input">
                    </div>
                    <div class="filter-group">
                        <label>Fecha hasta</label>
                        <input type="date" id="filtroFechaHasta" class="form-input filter-input">
                    </div>
                    <div class="filter-group">
                        <label>Aplicar</label>
                        <button id="btnFiltrar" class="btn btn-primary">Aplicar Filtros</button>
                    </div>
                    <div class="filter-group">
                        <label>Limpiar</label>
                        <button id="btnLimpiarFiltros" class="btn btn-outline">Limpiar</button>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <h3>Distribucion de Riesgo Nutricional</h3>
                    <div class="chart-wrapper">
                        <canvas id="chartDoughnut"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <h3>Evaluaciones por Carrera</h3>
                    <div class="chart-wrapper">
                        <canvas id="chartBarras"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section id="tab-formularios" class="tab-content">
            <div class="section-header">
                <h2>Gestion de Formularios</h2>
                <button id="btnNuevoFormulario" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Nuevo Formulario
                </button>
            </div>
            <div id="formulariosList" class="preguntas-list"></div>
        </section>

        <section id="tab-preguntas" class="tab-content">
            <div class="section-header">
                <h2>Gestion de Preguntas</h2>
                <div class="section-header-actions">
                    <select id="filtroFormularioPreguntas" class="form-input filter-input">
                        <option value="">Todos los formularios</option>
                    </select>
                    <button id="btnNuevaPregunta" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Nueva Pregunta
                    </button>
                </div>
            </div>
            <div id="preguntasList" class="preguntas-list"></div>
        </section>

    </div>

    <div id="modalPregunta" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalPreguntaTitle">Nueva Pregunta</h3>
                <button class="modal-close" onclick="cerrarModal('modalPregunta')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editPreguntaId" value="">
                <div class="form-group">
                    <label for="preguntaEnunciado">Enunciado</label>
                    <textarea id="preguntaEnunciado" class="form-input" rows="3" required></textarea>
                </div>
                <hr class="divider">
                <h4>Opciones de respuesta</h4>
                <div id="opcionesContainer"></div>
                <button id="btnAgregarOpcion" class="btn btn-sm btn-outline">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Agregar opcion
                </button>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="cerrarModal('modalPregunta')">Cancelar</button>
                <button id="btnGuardarPregunta" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>

    <div id="modalFormulario" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalFormularioTitle">Nuevo Formulario</h3>
                <button class="modal-close" onclick="cerrarModal('modalFormulario')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editFormularioId" value="">
                <div class="form-group">
                    <label for="formularioTitulo">Titulo</label>
                    <input type="text" id="formularioTitulo" class="form-input" placeholder="Titulo del formulario" required>
                </div>
                <div class="form-group">
                    <label for="formularioDescripcion">Descripcion</label>
                    <textarea id="formularioDescripcion" class="form-input" rows="3" placeholder="Descripcion opcional"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="cerrarModal('modalFormulario')">Cancelar</button>
                <button id="btnGuardarFormulario" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>

    <div id="modalConfirmar" class="modal-overlay" style="display:none;">
        <div class="modal-content modal-sm">
            <div class="modal-header">
                <h3>Confirmar eliminacion</h3>
                <button class="modal-close" onclick="cerrarModal('modalConfirmar')">&times;</button>
            </div>
            <div class="modal-body">
                <p id="confirmarMensaje">Esta seguro de eliminar este elemento?</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="cerrarModal('modalConfirmar')">Cancelar</button>
                <button id="btnConfirmarEliminar" class="btn btn-danger">Eliminar</button>
            </div>
        </div>
    </div>

    <div id="toast" class="toast"></div>

    <script src="../vista/dashboard.js?v=6"></script>
</body>
</html>
