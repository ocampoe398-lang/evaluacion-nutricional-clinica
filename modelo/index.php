<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../controlador/app.php';
require_once __DIR__ . '/../controlador/login.php';
require_once __DIR__ . '/../controlador/filtros.php';
require_once __DIR__ . '/../controlador/main_admin.php';
require_once __DIR__ . '/../controlador/formularios.php';

$route     = ltrim(trim($_GET['route'] ?? ''), '/');
$method    = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id        = entero_o_null($_GET['id'] ?? null);
$body      = null;
$ct        = $_SERVER['CONTENT_TYPE'] ?? '';

if ($method === 'POST' && strpos($ct, 'application/json') !== false) {
    $body = input_json();
    if (is_array($body) && !empty($body['_method'])) {
        $method = strtoupper($body['_method']);
    }
}

try {

    // ========== PUBLICAS ==========

    if ($route === 'formularios' && $method === 'GET') {
        json_response(listar_formularios_publicos());
    }

    if ($route === 'preguntas' && $method === 'GET') {
        $id_formulario = entero_o_null($_GET['id_formulario'] ?? null);
        json_response(listar_preguntas_con_opciones($id_formulario));
    }

    if ($route === 'respuestas' && $method === 'POST') {
        json_response(guardar_respuestas($body));
    }

    // ========== AUTENTICACION ==========

    if ($route === 'login' && $method === 'POST') {
        $data = [
            'usuario'    => $_POST['usuario'] ?? '',
            'contrasena' => $_POST['contrasena'] ?? '',
        ];
        $result = login_admin($data);
        if ($result['success']) {
            header('Location: ../controlador/dashboard.php');
            exit;
        }
        header('Location: ../vista/login.html?error=credenciales');
        exit;
    }

    if ($route === 'logout' && $method === 'GET') {
        json_response(logout_admin());
    }

    if ($route === 'admin_check' && $method === 'GET') {
        json_response([
            'autenticado' => isset($_SESSION['admin_id']),
            'usuario'     => $_SESSION['admin_usuario'] ?? null,
        ]);
    }

    // ========== PROTEGIDAS — PREGUNTAS ==========

    if ($route === 'preguntas_admin' && $method === 'GET') {
        admin_no_autenticado();
        json_response(listar_preguntas());
    }

    if ($route === 'preguntas_admin' && $method === 'POST') {
        admin_no_autenticado();
        json_response(crear_pregunta($body));
    }

    if ($route === 'pregunta_ver' && $method === 'GET' && $id) {
        admin_no_autenticado();
        json_response(listar_pregunta($id));
    }

    if ($route === 'pregunta_editar' && $method === 'PUT' && $id) {
        admin_no_autenticado();
        json_response(actualizar_pregunta($id, $body));
    }

    if ($route === 'pregunta_eliminar' && $method === 'DELETE' && $id) {
        admin_no_autenticado();
        json_response(eliminar_pregunta($id));
    }

    // ========== PROTEGIDAS — OPCIONES ==========

    if ($route === 'opciones_admin' && $method === 'GET') {
        admin_no_autenticado();
        json_response(listar_opciones());
    }

    if ($route === 'opciones_admin' && $method === 'POST') {
        admin_no_autenticado();
        json_response(crear_opcion($body));
    }

    if ($route === 'opciones_por_preg' && $method === 'GET' && $id) {
        admin_no_autenticado();
        json_response(listar_opciones_por_pregunta($id));
    }

    if ($route === 'opcion_editar' && $method === 'PUT' && $id) {
        admin_no_autenticado();
        json_response(actualizar_opcion($id, $body));
    }

    if ($route === 'opcion_eliminar' && $method === 'DELETE' && $id) {
        admin_no_autenticado();
        json_response(eliminar_opcion($id));
    }

    // ========== DASHBOARD / ESTADISTICAS ==========

    if ($route === 'estadisticas' && $method === 'GET') {
        admin_no_autenticado();
        json_response(obtener_estadisticas_completas());
    }

    // ========== PROTEGIDAS -- FORMULARIOS ==========

    if ($route === 'formularios_admin' && $method === 'GET') {
        admin_no_autenticado();
        json_response(listar_formularios());
    }

    if ($route === 'formularios_admin' && $method === 'POST') {
        admin_no_autenticado();
        json_response(crear_formulario($body));
    }

    if ($route === 'formulario_ver' && $method === 'GET' && $id) {
        admin_no_autenticado();
        json_response(listar_formulario($id));
    }

    if ($route === 'formulario_editar' && $method === 'PUT' && $id) {
        admin_no_autenticado();
        json_response(actualizar_formulario($id, $body));
    }

    if ($route === 'formulario_eliminar' && $method === 'DELETE' && $id) {
        admin_no_autenticado();
        json_response(eliminar_formulario($id));
    }

    if ($route === 'formulario_toggle' && $method === 'PUT' && $id) {
        admin_no_autenticado();
        json_response(toggle_formulario($id, $body));
    }

    // ========== 404 ==========

    json_response(['error' => 'Ruta no encontrada', 'route' => $route, 'method' => $method], 404);

} catch (Exception $e) {
    http_response_code(500);
    json_response(['error' => 'Error interno del servidor']);
}
