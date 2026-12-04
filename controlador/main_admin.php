<?php
/**
 * main_admin.php - CRUD de preguntas y opciones
 * Catedra de Nutricion - Carrera de Enfermeria
 */

// =====================================================
// PREGUNTAS
// =====================================================

function listar_preguntas()
{
    $pdo  = db();
    $id_formulario = entero_o_null($_GET['id_formulario'] ?? null);

    if ($id_formulario) {
        $stmt = $pdo->prepare('SELECT * FROM preguntas WHERE id_formulario = ? ORDER BY id_pregunta DESC');
        $stmt->execute([$id_formulario]);
    } else {
        $stmt = $pdo->query('SELECT * FROM preguntas ORDER BY id_pregunta DESC');
    }
    return $stmt->fetchAll();
}

function listar_pregunta($id)
{
    $pdo  = db();
    $stmt = $pdo->prepare('SELECT * FROM preguntas WHERE id_pregunta = ?');
    $stmt->execute([$id]);
    $pregunta = $stmt->fetch();
    if (!$pregunta) {
        json_response(['error' => 'Pregunta no encontrada'], 404);
    }
    return $pregunta;
}

function crear_pregunta($data)
{
    $pdo          = db();
    $enunciado    = trim($data['enunciado'] ?? '');
    $id_formulario = entero_o_null($data['id_formulario'] ?? null) ?: 1;

    if (empty($enunciado)) {
        return ['success' => false, 'error' => 'El enunciado es requerido'];
    }

    $stmt = $pdo->prepare('INSERT INTO preguntas (id_formulario, enunciado) VALUES (?, ?)');
    $stmt->execute([$id_formulario, $enunciado]);

    return ['success' => true, 'id_pregunta' => (int) $pdo->lastInsertId()];
}

function actualizar_pregunta($id, $data)
{
    $pdo       = db();
    $enunciado = trim($data['enunciado'] ?? '');

    if (empty($enunciado)) {
        return ['success' => false, 'error' => 'El enunciado es requerido'];
    }

    $stmt = $pdo->prepare('UPDATE preguntas SET enunciado = ? WHERE id_pregunta = ?');
    $stmt->execute([$enunciado, $id]);

    return ['success' => true];
}

function eliminar_pregunta($id)
{
    $pdo  = db();
    $stmt = $pdo->prepare('DELETE FROM preguntas WHERE id_pregunta = ?');
    $stmt->execute([$id]);
    return ['success' => true, 'eliminado' => $stmt->rowCount() > 0];
}

// =====================================================
// OPCIONES
// =====================================================

function listar_opciones()
{
    $pdo  = db();
    $stmt = $pdo->query('SELECT o.*, p.enunciado as pregunta_enunciado
                          FROM opciones o
                          JOIN preguntas p ON o.id_pregunta = p.id_pregunta
                          ORDER BY o.id_pregunta, o.id_opcion');
    return $stmt->fetchAll();
}

function listar_opciones_por_pregunta($id_pregunta)
{
    $pdo  = db();
    $stmt = $pdo->prepare('SELECT * FROM opciones WHERE id_pregunta = ? ORDER BY id_opcion');
    $stmt->execute([$id_pregunta]);
    return $stmt->fetchAll();
}

function crear_opcion($data)
{
    $pdo         = db();
    $id_pregunta = entero_o_null($data['id_pregunta'] ?? null);
    $texto_opcion = trim($data['texto_opcion'] ?? '');
    $puntos      = (int) ($data['puntos'] ?? 0);

    if (!$id_pregunta || empty($texto_opcion)) {
        return ['success' => false, 'error' => 'Datos incompletos'];
    }

    $stmt = $pdo->prepare('INSERT INTO opciones (id_pregunta, texto_opcion, puntos) VALUES (?, ?, ?)');
    $stmt->execute([$id_pregunta, $texto_opcion, $puntos]);

    return ['success' => true, 'id_opcion' => (int) $pdo->lastInsertId()];
}

function actualizar_opcion($id, $data)
{
    $pdo         = db();
    $texto_opcion = trim($data['texto_opcion'] ?? '');
    $puntos      = (int) ($data['puntos'] ?? 0);

    if (empty($texto_opcion)) {
        return ['success' => false, 'error' => 'El texto de la opcion es requerido'];
    }

    $stmt = $pdo->prepare('UPDATE opciones SET texto_opcion = ?, puntos = ? WHERE id_opcion = ?');
    $stmt->execute([$texto_opcion, $puntos, $id]);

    return ['success' => true];
}

function eliminar_opcion($id)
{
    $pdo  = db();
    $stmt = $pdo->prepare('DELETE FROM opciones WHERE id_opcion = ?');
    $stmt->execute([$id]);
    return ['success' => true, 'eliminado' => $stmt->rowCount() > 0];
}

// =====================================================
// API PUBLICA
// =====================================================

/**
 * Retorna todos los formularios activos (publico)
 */
function listar_formularios_publicos()
{
    $pdo  = db();
    $stmt = $pdo->query("SELECT id_formulario, titulo, descripcion FROM formularios WHERE activo = 1 ORDER BY id_formulario");
    return $stmt->fetchAll();
}

/**
 * Retorna todas las preguntas con sus opciones, filtradas por formulario
 */
function listar_preguntas_con_opciones($id_formulario = null)
{
    $pdo  = db();

    if ($id_formulario) {
        $stmt = $pdo->prepare('SELECT * FROM preguntas WHERE id_formulario = ? ORDER BY id_pregunta');
        $stmt->execute([$id_formulario]);
    } else {
        $stmt = $pdo->query('SELECT * FROM preguntas ORDER BY id_pregunta');
    }
    $preguntas = $stmt->fetchAll();

    foreach ($preguntas as &$pregunta) {
        $stmt2 = $pdo->prepare('SELECT * FROM opciones WHERE id_pregunta = ? ORDER BY id_opcion');
        $stmt2->execute([$pregunta['id_pregunta']]);
        $pregunta['opciones'] = $stmt2->fetchAll();
    }

    return $preguntas;
}

/**
 * Guarda una evaluacion completa (datos del paciente + respuestas)
 */
function guardar_respuestas($data)
{
    $pdo = db();

    $id_sesion          = $data['id_sesion'] ?? uniqid('eval_', true);
    $id_formulario      = entero_o_null($data['id_formulario'] ?? null) ?: 1;
    $edad_paciente      = entero_o_null($data['edad'] ?? null);
    $carrera_estudiante = sanitizar($data['carrera'] ?? '');
    $respuestas         = $data['respuestas'] ?? [];

    if (empty($carrera_estudiante)) {
        return ['success' => false, 'error' => 'La carrera es requerida'];
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('INSERT INTO encuestados (id_sesion, id_formulario, edad, carrera)
                               VALUES (?, ?, ?, ?)');
        $stmt->execute([$id_sesion, $id_formulario, $edad_paciente, $carrera_estudiante]);

        $stmt_r = $pdo->prepare('INSERT INTO respuestas (id_sesion, id_pregunta, id_opcion) VALUES (?, ?, ?)');

        foreach ($respuestas as $resp) {
            $id_pregunta = (int) ($resp['id_pregunta'] ?? 0);
            $id_opcion   = !empty($resp['id_opcion']) ? (int) $resp['id_opcion'] : null;

            if ($id_pregunta > 0) {
                $stmt_r->execute([$id_sesion, $id_pregunta, $id_opcion]);
            }
        }

        $pdo->commit();

        $puntaje_total = calcular_puntaje_sesion($id_sesion);
        $clasificacion = clasificar_riesgo($puntaje_total);

        return [
            'success'        => true,
            'id_sesion'      => $id_sesion,
            'puntaje_total'  => $puntaje_total,
            'clasificacion'  => $clasificacion,
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'error' => 'Error al guardar la evaluacion'];
    }
}

/**
 * Calcula el puntaje total de una sesion
 */
function calcular_puntaje_sesion($id_sesion)
{
    $pdo  = db();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(o.puntos), 0) as total
                            FROM respuestas r
                            JOIN opciones o ON r.id_opcion = o.id_opcion
                            WHERE r.id_sesion = ?');
    $stmt->execute([$id_sesion]);
    return (int) $stmt->fetch()['total'];
}
