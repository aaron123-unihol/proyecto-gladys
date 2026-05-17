<?php
include '../config.php';

if (isset($_GET['id']) && isset($_GET['precio'])) {
    $id = $_GET['id'];
    $nuevo_precio = $_GET['precio'];

    try {
        $stmt = $pdo->prepare("UPDATE producto SET precio = ? WHERE id_producto = ?");
        $stmt->execute([$nuevo_precio, $id]);

        // Redirigir de vuelta al inventario con un mensaje de éxito
        header("Location: inventario.php?msg=precio_actualizado");
    } catch (PDOException $e) {
        echo "Error al actualizar: " . $e->getMessage();
    }
}