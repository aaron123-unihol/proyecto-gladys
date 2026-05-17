<?php
include '../config.php'; 

if (isset($_GET['id'])) {
    $id_cliente = $_GET['id'];

    try {
        $pdo->beginTransaction();

        // 1. Obtener el usuario_id vinculado al cliente
        $stmt = $pdo->prepare("SELECT usuario_id FROM cliente WHERE id_cliente = ?");
        $stmt->execute([$id_cliente]);
        $uid = $stmt->fetchColumn();

        // 2. BORRADO EN ORDEN (Para evitar errores de llaves foráneas)
        
        // Primero: Borrar pagos de los pedidos de este cliente
        $pdo->prepare("DELETE FROM pago WHERE id_pedido IN (SELECT id_pedido FROM pedido WHERE id_cliente = ?)")
            ->execute([$id_cliente]);

        // Segundo: Borrar detalles de los pedidos de este cliente
        $pdo->prepare("DELETE FROM detalle_pedido WHERE id_pedido IN (SELECT id_pedido FROM pedido WHERE id_cliente = ?)")
            ->execute([$id_cliente]);

        // Tercero: Borrar los pedidos del cliente
        $pdo->prepare("DELETE FROM pedido WHERE id_cliente = ?")
            ->execute([$id_cliente]);

        // Cuarto: Borrar las direcciones de entrega del cliente
        $pdo->prepare("DELETE FROM direccion_entrega WHERE id_cliente = ?")
            ->execute([$id_cliente]);

        // Quinto: Borrar al cliente
        $pdo->prepare("DELETE FROM cliente WHERE id_cliente = ?")
            ->execute([$id_cliente]);

        // Sexto: Borrar la cuenta de acceso en la tabla 'usuario'
        if ($uid) {
            $pdo->prepare("DELETE FROM usuario WHERE id_usuario = ?")
                ->execute([$uid]);
        }

        $pdo->commit();
        header("Location: clientes.php?msg=eliminado");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo "Error crítico al eliminar: " . $e->getMessage();
    }
} else {
    header("Location: clientes.php");
    exit;
}