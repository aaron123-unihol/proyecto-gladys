<?php
ob_start();
include '../config.php';
header('Content-Type: application/json');

try {
    // 1. KPIs Superiores
    $total_clientes = $pdo->query("SELECT COUNT(*) FROM cliente")->fetchColumn() ?: 0;
    $stock = $pdo->query("SELECT COALESCE(SUM(stock_actual), 0) FROM inventario")->fetchColumn() ?: 0;
    $ventas = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM pedido WHERE fecha_pedido::date = CURRENT_DATE")->fetchColumn() ?: 0;
    $alertas = $pdo->query("SELECT COUNT(*) FROM inventario WHERE stock_actual <= stock_minimo")->fetchColumn() ?: 0;

    // 2. TABLA: EXISTENCIAS ACTUALES
    $productos = $pdo->query("
        SELECT 
            p.nombre as producto, 
            p.precio as precio_kg, 
            i.stock_actual as stock,
            p.estado_producto as estado
        FROM producto p
        JOIN inventario i ON p.id_producto = i.id_producto
        ORDER BY p.nombre ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // 3. TABLA: ÚLTIMOS MOVIMIENTOS
    $historial = $pdo->query("
        SELECT 
            c.nombre as cliente, 
            pr.nombre as producto, 
            dp.cantidad, 
            dp.precio_unitario as precio_unit, 
            dp.subtotal as total
        FROM detalle_pedido dp
        JOIN pedido p ON dp.id_pedido = p.id_pedido
        JOIN producto pr ON dp.id_producto = pr.id_producto
        JOIN cliente c ON p.id_cliente = c.id_cliente
        ORDER BY p.fecha_pedido DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    ob_end_clean();
    echo json_encode([
        'stock' => (float)$stock,
        'ventas' => (float)$ventas,
        'alertas' => (int)$alertas,
        'total_clientes' => (int)$total_clientes,
        'productos' => $productos ?: [],
        'historial' => $historial ?: []
    ]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage(),
        'productos' => [],
        'historial' => []
    ]);
}