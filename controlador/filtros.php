<?php
/**
 * filtros.php - Consultas con filtros y estadisticas
 * Catedra de Nutricion - Carrera de Enfermeria
 */

/**
 * Obtiene evaluaciones con filtros opcionales
 * Retorna array con datos del paciente + puntaje total
 */
function filtrar_respuestas($params = [])
{
    $pdo   = db();
    $where = [];
    $binds = [];

    if (!empty($params['edad_min'])) {
        $where[] = 'pe.edad >= ?';
        $binds[] = (int) $params['edad_min'];
    }

    if (!empty($params['edad_max'])) {
        $where[] = 'pe.edad <= ?';
        $binds[] = (int) $params['edad_max'];
    }

    if (!empty($params['carrera'])) {
        $where[] = 'pe.carrera = ?';
        $binds[] = $params['carrera'];
    }

    if (!empty($params['fecha_desde'])) {
        $where[] = 'DATE(pe.fecha_creacion) >= ?';
        $binds[] = $params['fecha_desde'];
    }

    if (!empty($params['fecha_hasta'])) {
        $where[] = 'DATE(pe.fecha_creacion) <= ?';
        $binds[] = $params['fecha_hasta'];
    }

    if (!empty($params['id_formulario'])) {
        $where[] = 'pe.id_formulario = ?';
        $binds[] = (int) $params['id_formulario'];
    }

    $select_extra = '';
    $join_extra   = '';

    if (!empty($params['id_pregunta'])) {
        $select_extra = ",\n                   MAX(pq.enunciado)  AS pregunta_enunciado,\n                   MAX(oq.texto_opcion) AS opcion_texto,\n                   MAX(oq.puntos)       AS puntaje_pregunta";
        $join_extra   = "INNER JOIN respuestas rq ON pe.id_sesion = rq.id_sesion\n            LEFT JOIN preguntas pq ON pq.id_pregunta = rq.id_pregunta\n            LEFT JOIN opciones oq ON oq.id_opcion = rq.id_opcion";
        $where[]      = 'rq.id_pregunta = ?';
        $binds[]      = (int) $params['id_pregunta'];
    }

    $sql_where = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT pe.*,
                   COALESCE(SUM(o.puntos), 0) as puntaje_total{$select_extra}
            FROM encuestados pe
            LEFT JOIN respuestas r ON pe.id_sesion = r.id_sesion
            LEFT JOIN opciones o ON r.id_opcion = o.id_opcion
            {$join_extra}
            {$sql_where}
            GROUP BY pe.id_sesion
            ORDER BY pe.fecha_creacion DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($binds);
    return $stmt->fetchAll();
}

/**
 * Clasifica el riesgo nutricional segun el puntaje
 */
function clasificar_riesgo($puntaje)
{
    if ($puntaje <= 2) {
        return ['nivel' => 'Sin Riesgo Nutricional', 'clave' => 'sin_riesgo'];
    } elseif ($puntaje <= 5) {
        return ['nivel' => 'Riesgo Nutricional Leve', 'clave' => 'riesgo_leve'];
    } elseif ($puntaje <= 9) {
        return ['nivel' => 'Riesgo Nutricional Moderado', 'clave' => 'riesgo_moderado'];
    } else {
        return ['nivel' => 'Riesgo Nutricional Severo', 'clave' => 'riesgo_severo'];
    }
}

/**
 * Obtiene datos para graficos estadisticos
 * Clasifica cada evaluacion y cuenta por categoria
 */
function obtener_datos_grafico($params = [])
{
    $resultados = filtrar_respuestas($params);

    $sin_riesgo    = 0;
    $riesgo_leve   = 0;
    $riesgo_moderado = 0;
    $riesgo_severo = 0;

    $carreras = [];

    foreach ($resultados as $r) {
        $puntos = (int) $r['puntaje_total'];
        $clasif = clasificar_riesgo($puntos);

        switch ($clasif['clave']) {
            case 'sin_riesgo':
                $sin_riesgo++;
                break;
            case 'riesgo_leve':
                $riesgo_leve++;
                break;
            case 'riesgo_moderado':
                $riesgo_moderado++;
                break;
            case 'riesgo_severo':
                $riesgo_severo++;
                break;
        }

        $carrera = $r['carrera'] ?? 'Sin especificar';
        if (!isset($carreras[$carrera])) {
            $carreras[$carrera] = 0;
        }
        $carreras[$carrera]++;
    }

    $total = count($resultados);

    return [
        'total'    => $total,
        'riesgos'  => [
            'sin_riesgo'    => $sin_riesgo,
            'riesgo_leve'   => $riesgo_leve,
            'riesgo_moderado' => $riesgo_moderado,
            'riesgo_severo' => $riesgo_severo,
        ],
        'porcentajes' => [
            'sin_riesgo'    => $total > 0 ? round($sin_riesgo / $total * 100, 1) : 0,
            'riesgo_leve'   => $total > 0 ? round($riesgo_leve / $total * 100, 1) : 0,
            'riesgo_moderado' => $total > 0 ? round($riesgo_moderado / $total * 100, 1) : 0,
            'riesgo_severo' => $total > 0 ? round($riesgo_severo / $total * 100, 1) : 0,
        ],
        'carreras'     => $carreras,
        'evaluaciones' => $resultados,
        'preguntas'    => obtener_datos_preguntas($resultados, $params),
        'detalle_respuestas' => obtener_detalle_respuestas($resultados, $params),
    ];
}

/**
 * Detalle de respuestas por persona (sesion)
 * Devuelve las columnas de preguntas y, para cada sesion, la opcion seleccionada en cada una
 * Si se filtra por pregunta, devuelve solo esa columna
 */
function obtener_detalle_respuestas(array $resultados, array $params = [])
{
    $vacio = ['preguntas' => [], 'sesiones' => []];

    $ids = array_column($resultados, 'id_sesion');
    if (empty($ids)) {
        return $vacio;
    }

    $in          = implode(',', array_fill(0, count($ids), '?'));
    $pdo         = db();
    $where_extra = '';
    $binds       = $ids;

    if (!empty($params['id_pregunta'])) {
        $where_extra = ' AND r.id_pregunta = ?';
        $binds[]     = (int) $params['id_pregunta'];
    }

    $stmt = $pdo->prepare("
        SELECT r.id_sesion, p.id_pregunta, p.enunciado, o.texto_opcion, o.puntos
        FROM respuestas r
        JOIN preguntas p ON p.id_pregunta = r.id_pregunta
        LEFT JOIN opciones o ON o.id_opcion = r.id_opcion
        WHERE r.id_sesion IN ($in) {$where_extra}
        ORDER BY p.id_pregunta");
    $stmt->execute($binds);
    $filas = $stmt->fetchAll();

    $preguntas = [];
    $por_sesion = [];

    foreach ($filas as $f) {
        if (!isset($preguntas[$f['id_pregunta']])) {
            $preguntas[$f['id_pregunta']] = [
                'id_pregunta' => (int) $f['id_pregunta'],
                'enunciado'   => $f['enunciado'],
            ];
        }
        $por_sesion[$f['id_sesion']][$f['id_pregunta']] = [
            'opcion' => $f['texto_opcion'],
            'puntos' => (int) $f['puntos'],
        ];
    }

    $sesiones = [];
    foreach ($resultados as $r) {
        $clasif = clasificar_riesgo((int) $r['puntaje_total']);
        $sesiones[] = [
            'id_sesion'          => $r['id_sesion'],
            'fecha_creacion'     => $r['fecha_creacion'],
            'edad'               => $r['edad'],
            'carrera'            => $r['carrera'],
            'puntaje_total'      => (int) $r['puntaje_total'],
            'clasificacion'      => $clasif['nivel'],
            'clasificacion_clave'=> $clasif['clave'],
            'respuestas'         => $por_sesion[$r['id_sesion']] ?? [],
        ];
    }

    return [
        'preguntas' => array_values($preguntas),
        'sesiones'  => $sesiones,
    ];
}

/**
 * Calcula los datos del grafico de barras por pregunta
 * - Sin pregunta seleccionada: puntaje promedio de cada pregunta
 * - Con pregunta seleccionada: cantidad de respuestas por opcion
 */
function obtener_datos_preguntas(array $resultados, array $params = [])
{
    $ids = array_column($resultados, 'id_sesion');
    if (empty($ids)) {
        return [];
    }

    $in  = implode(',', array_fill(0, count($ids), '?'));
    $pdo = db();

    if (!empty($params['id_pregunta'])) {
        $stmt = $pdo->prepare("
            SELECT o.texto_opcion AS label,
                   o.puntos         AS puntos,
                   COUNT(*)         AS valor
            FROM respuestas r
            JOIN opciones o ON o.id_opcion = r.id_opcion
            WHERE r.id_pregunta = ? AND r.id_sesion IN ($in)
            GROUP BY o.id_opcion, o.texto_opcion, o.puntos
            ORDER BY o.id_opcion");
        $stmt->execute(array_merge([(int) $params['id_pregunta']], $ids));
    } else {
        $stmt = $pdo->prepare("
            SELECT p.enunciado                          AS label,
                   ROUND(AVG(o.puntos), 2)              AS valor,
                   COUNT(DISTINCT r.id_sesion)          AS n_sesiones
            FROM preguntas p
            JOIN respuestas r ON r.id_pregunta = p.id_pregunta
            JOIN opciones o ON o.id_opcion = r.id_opcion
            WHERE r.id_sesion IN ($in)
            GROUP BY p.id_pregunta, p.enunciado
            ORDER BY p.id_pregunta");
        $stmt->execute($ids);
    }

    return $stmt->fetchAll();
}

/**
 * Obtiene estadisticas completas para el dashboard
 */
function obtener_estadisticas_completas()
{
    $data = obtener_datos_grafico($_GET);

    $pdo = db();

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM encuestados');
    $data['total_db'] = (int) $stmt->fetch()['total'];

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM preguntas');
    $data['total_preguntas'] = (int) $stmt->fetch()['total'];

    return $data;
}
