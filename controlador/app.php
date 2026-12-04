<?php
/**
 * app.php - Funciones base del sistema
 * Catedra de Nutricion - Carrera de Enfermeria
 */

mb_internal_encoding('UTF-8');

require_once __DIR__ . '/../config.php';

/**
 * Obtiene la conexion PDO a la base de datos (Singleton)
 */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error de conexion a la base de datos'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    return $pdo;
}

/**
 * Envia una respuesta JSON y termina la ejecucion
 */
function json_response($data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Obtiene y decodifica el body JSON de la peticion
 */
function input_json()
{
    $input = file_get_contents('php://input');
    $data  = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        json_response(['error' => 'JSON invalido'], 400);
    }
    return $data;
}

/**
 * Middleware: verifica que el admin este autenticado
 */
function admin_no_autenticado()
{
    if (!isset($_SESSION['admin_id'])) {
        json_response(['error' => 'No autorizado'], 401);
    }
}

/**
 * Convierte un valor a entero o null si esta vacio
 */
function entero_o_null($valor)
{
    if ($valor === null || $valor === '' || $valor === false) {
        return null;
    }
    return (int) $valor;
}

/**
 * Sanitiza un string de entrada
 */
function sanitizar($valor)
{
    return htmlspecialchars(strip_tags(trim($valor ?? '')), ENT_QUOTES, 'UTF-8');
}
