<?php
session_start();
include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    $data = json_decode(file_get_contents('php://input'), true);
    $carrito = $data['carrito'];
    $total = $data['total'];
    $id_usuario = $_SESSION['usuario_id'];

    try {
        $pdo->beginTransaction();

        // 1. Buscamos el id_cliente asociado a este usuario_id
        // Tu tabla 'cliente' tiene una columna 'usuario_id'
        $stClie = $pdo->prepare("SELECT id_cliente FROM cliente WHERE usuario_id = ? LIMIT 1");
        $stClie->execute([$id_usuario]);
        $id_cliente = $stClie->fetchColumn();

        if (!$id_cliente) {
            // Si no tiene perfil de cliente, usamos el 'Publico General' (ID 1 usualmente)
            $id_cliente = 1; 
        }

        // 2. Insertar en la tabla 'pedido' (En tu SQL es id_estado = 1 para PENDIENTE)
        $st = $pdo->prepare("INSERT INTO pedido (id_cliente, id_estado, total, fecha_pedido, prioridad) 
                             VALUES (?, 1, ?, NOW(), 'NORMAL') RETURNING id_pedido");
        $st->execute([$id_cliente, $total]);
        $id_pedido = $st->fetchColumn();

        // 3. Insertar en 'detalle_pedido' 
        // Tu trigger 'mover_stock' en la BD se encargará de descontar el inventario automáticamente
        foreach ($carrito as $item) {
            $stDetalle = $pdo->prepare("INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario) 
                                        VALUES (?, ?, ?, ?)");
            
            // Calculamos el precio unitario (subtotal / cantidad)
            $precio_u = $item['subtotal'] / $item['cantidad'];
            
            $stDetalle->execute([$id_pedido, $item['id'], $item['cantidad'], $precio_u]);
        }

        $pdo->commit();
        echo json_encode(['status' => 'ok']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    }
}