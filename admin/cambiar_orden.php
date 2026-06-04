<?php
include '../config.php';

if (isset($_GET['id']) && isset($_GET['direccion'])) {
    $id = (int)$_GET['id'];
    $direccion = $_GET['direccion']; // 'subir' o 'bajar'

    try {
        $pdo->beginTransaction();

        // 1. Obtener el orden actual del producto seleccionado
        $stmt = $pdo->prepare("SELECT orden FROM producto WHERE id_producto = ?");
        $stmt->execute([$id]);
        $prod_actual = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($prod_actual) {
            $orden_actual = $prod_actual['orden'];

            if ($direccion === 'subir') {
                // El de arriba tiene un valor de orden MENOR más cercano
                $stmt_vecino = $pdo->prepare("SELECT id_producto, orden FROM producto WHERE orden < ? AND estado_producto = 'ACTIVO' ORDER BY orden DESC LIMIT 1");
            } else {
                // El de abajo tiene un valor de orden MAYOR más cercano
                $stmt_vecino = $pdo->prepare("SELECT id_producto, orden FROM producto WHERE orden > ? AND estado_producto = 'ACTIVO' ORDER BY orden ASC LIMIT 1");
            }
            
            $stmt_vecino->execute([$orden_actual]);
            $vecino = $stmt_vecino->fetch(PDO::FETCH_ASSOC);

            if ($vecino) {
                $id_vecino = $vecino['id_producto'];
                $orden_vecino = $vecino['orden'];

                // 2. Intercambiar los valores de orden entre el renglón actual y su vecino
                $update1 = $pdo->prepare("UPDATE producto SET orden = ? WHERE id_producto = ?");
                $update1->execute([$orden_vecino, $id]);

                $update2 = $pdo->prepare("UPDATE producto SET orden = ? WHERE id_producto = ?");
                $update2->execute([$orden_actual, $id_vecino]);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
    }
}

// Redireccionar de forma limpia a la vista de inventario
header("Location: inventario.php");
exit;
?>