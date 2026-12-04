<?php
/**
 * login.php - Autenticacion del administrador (docente)
 * Catedra de Nutricion - Carrera de Enfermeria
 */

/**
 * Verifica las credenciales y crea la sesion del admin
 */
function login_admin($data)
{
    $pdo       = db();
    $usuario   = trim($data['usuario'] ?? '');
    $contrasena = trim($data['contrasena'] ?? '');

    if (empty($usuario) || empty($contrasena)) {
        return ['success' => false, 'error' => 'Usuario y contrasena requeridos'];
    }

    if (!filter_var($usuario, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Debe ingresar un correo electronico valido'];
    }

    $stmt = $pdo->prepare('SELECT * FROM usuarios_admin WHERE nombre_usuario = ?');
    $stmt->execute([$usuario]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($contrasena, $admin['contraseña'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']      = $admin['id_admin'];
        $_SESSION['admin_usuario'] = $admin['nombre_usuario'];
        return ['success' => true, 'usuario' => $admin['nombre_usuario']];
    }

    return ['success' => false, 'error' => 'Credenciales invalidas'];
}

/**
 * Destruye la sesion del admin
 */
function logout_admin()
{
    $_SESSION = [];
    session_destroy();
    return ['success' => true];
}
