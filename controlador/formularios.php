<?php
/**
 * formularios.php - CRUD de formularios (encuestas)
 * Catedra de Nutricion - Carrera de Enfermeria
 */

function listar_formularios()
{
    $pdo  = db();
    $stmt = $pdo->query('SELECT f.*,
        (SELECT COUNT(*) FROM preguntas WHERE id_formulario = f.id_formulario) as total_preguntas
        FROM formularios f
        ORDER BY f.id_formulario DESC');
    return $stmt->fetchAll();
}

function listar_formulario($id)
{
    $pdo  = db();
    $stmt = $pdo->prepare('SELECT * FROM formularios WHERE id_formulario = ?');
    $stmt->execute([$id]);
    $formulario = $stmt->fetch();
    if (!$formulario) {
        json_response(['error' => 'Formulario no encontrado'], 404);
    }

    $stmt2 = $pdo->prepare('SELECT * FROM preguntas WHERE id_formulario = ? ORDER BY id_pregunta');
    $stmt2->execute([$id]);
    $formulario['preguntas'] = $stmt2->fetchAll();

    return $formulario;
}

function crear_formulario($data)
{
    $pdo         = db();
    $titulo      = trim($data['titulo'] ?? '');
    $descripcion = trim($data['descripcion'] ?? '');

    if (empty($titulo)) {
        return ['success' => false, 'error' => 'El titulo es requerido'];
    }

    $stmt = $pdo->prepare('INSERT INTO formularios (titulo, descripcion) VALUES (?, ?)');
    $stmt->execute([$titulo, $descripcion]);

    return ['success' => true, 'id_formulario' => (int) $pdo->lastInsertId()];
}

function actualizar_formulario($id, $data)
{
    $pdo         = db();
    $titulo      = trim($data['titulo'] ?? '');
    $descripcion = trim($data['descripcion'] ?? '');

    if (empty($titulo)) {
        return ['success' => false, 'error' => 'El titulo es requerido'];
    }

    $stmt = $pdo->prepare('UPDATE formularios SET titulo = ?, descripcion = ? WHERE id_formulario = ?');
    $stmt->execute([$titulo, $descripcion, $id]);

    return ['success' => true];
}

function eliminar_formulario($id)
{
    $pdo  = db();

    if ((int) $id === 1) {
        return ['success' => false, 'error' => 'No se puede eliminar el formulario por defecto'];
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM formularios WHERE id_formulario = ?');
        $stmt->execute([$id]);
        return ['success' => true, 'eliminado' => $stmt->rowCount() > 0];
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'No se puede eliminar: tiene datos asociados'];
    }
}

function toggle_formulario($id, $data)
{
    $pdo    = db();
    $activo = (int) ($data['activo'] ?? 1);

    $stmt = $pdo->prepare('UPDATE formularios SET activo = ? WHERE id_formulario = ?');
    $stmt->execute([$activo, $id]);

    return ['success' => true];
}
