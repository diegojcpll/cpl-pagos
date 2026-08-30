<?php
require_once __DIR__ . '/db.php';

// Función auxiliar para construir la consulta y los filtros
function construir_base_consulta_colegiados($termino, $estado, $con_conteo = false) {
    $whereHtml = [];
    $params = [];
    
    $select = "SELECT 
        concat(p.per_ape_paterno,' ',p.per_ape_materno,' ',p.per_nombres) as apellidos_nombres,
        c.col_nro_registro_cpp as colegiatura,
        e.esthab_nombre as estado,
        c.col_fecha_vigencia as fecha_vigencia";
        
    if ($con_conteo) {
        $select .= ",\n COUNT(*) OVER() as total_count";
    }

    $sql = $select . "
        FROM COLEGIADO c 
        inner join PERSONA p on c.per_id = p.per_id
        inner JOIN ESTADO_HABILITACION e on c.esthab_id = e.esthab_id ";

    if (!empty($estado) && $estado !== 'Seleccionar') {
        $whereHtml[] = "e.esthab_nombre = ?";
        $params[] = $estado;
    }

    if (!empty($termino)) {
        $whereHtml[] = "(concat(p.per_ape_paterno,' ',p.per_ape_materno,' ',p.per_nombres) LIKE ? OR c.col_nro_registro_cpp LIKE ?)";
        $params[] = "%$termino%";
        $params[] = "%$termino%";
    }

    if (!empty($whereHtml)) {
        $sql .= " WHERE " . implode(' AND ', $whereHtml);
    }
    
    return [$sql, $params];
}

function buscar_colegiados($pdo, $termino = '', $estado = '', $limite = 8, $offset = 0) {
    list($sql, $params) = construir_base_consulta_colegiados($termino, $estado, true);

    // Consulta única con límite y offset
    $sql .= " LIMIT " . (int)$limite . " OFFSET " . (int)$offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Extraemos el total del primer resultado o 0 si no hay resultados
    $total = count($resultados) > 0 ? $resultados[0]['total_count'] : 0;

    return [
        'resultados' => $resultados,
        'total' => $total
    ];
}

function obtener_todos_colegiados($pdo, $termino = '', $estado = '') {
    list($sql, $params) = construir_base_consulta_colegiados($termino, $estado, false);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
