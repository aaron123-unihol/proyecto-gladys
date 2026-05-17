<?php
include '../config.php';

$mensaje_swal = ""; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_venta'])) {
    $id_cliente = $_POST['id_cliente'];
    $id_producto = $_POST['id_producto'];
    $cantidad_pedida = floatval($_POST['cantidad']); 

    try {
        $pdo->beginTransaction();

        // 1. Obtener precio del producto
        $st_precio = $pdo->prepare("SELECT precio FROM producto WHERE id_producto = ?");
        $st_precio->execute([$id_producto]);
        $precio = $st_precio->fetchColumn();
        
        if (!$precio) {
            throw new Exception("El producto no existe.");
        }

        // 2. Insertar Pedido (El total se actualizará solo por tu trigger 'actualizar_total')
        $st_pedido = $pdo->prepare("INSERT INTO pedido (id_cliente, id_estado, fecha_pedido, total) 
                                   VALUES (?, 1, CURRENT_TIMESTAMP, 0) RETURNING id_pedido");
        $st_pedido->execute([$id_cliente]);
        $id_pedido = $st_pedido->fetchColumn();

        // 3. Insertar Detalle 
        // Tu trigger 'revisar_stock' saltará aquí si la cantidad es mayor al stock
        $st_detalle = $pdo->prepare("INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario) 
                                    VALUES (?, ?, ?, ?)");
        $st_detalle->execute([$id_pedido, $id_producto, $cantidad_pedida, $precio]);

        $pdo->commit();
        $mensaje_swal = "swal('¡Venta Exitosa!', 'La venta se registró correctamente.', 'success').then(() => { window.location.href='ventas.php'; });";

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error_msg = $e->getMessage();
        
        // BUSCAMOS SI EL ERROR VIENE DEL TRIGGER DE STOCK
        if (strpos($error_msg, 'insuficiente') !== false || strpos($error_msg, 'Stock') !== false) {
            $mensaje_swal = "swal('Stock Insuficiente', 'No hay suficientes kilos para realizar esta venta.', 'warning');";
        } else {
            $mensaje_swal = "swal('Error', 'No se pudo registrar: " . addslashes($error_msg) . "', 'error');";
        }
    }
}

// Consultas para los selectores
$clientes = $pdo->query("SELECT id_cliente, nombre FROM cliente WHERE activo = true ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
$productos = $pdo->query("SELECT p.id_producto, p.nombre, p.precio, i.stock_actual 
                          FROM producto p 
                          JOIN inventario i ON p.id_producto = i.id_producto 
                          WHERE p.estado_producto = 'ACTIVO' AND i.stock_actual > 0 
                          ORDER BY p.nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva Venta - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <style>
        body { background-color: #f8f9fa; }
        .main-card { border: none; border-radius: 15px; box-shadow: 0 4px 25px rgba(0,0,0,0.1); max-width: 500px; margin: 40px auto; }
        .card-header-custom { background: #1a1c20; color: white; border-radius: 15px 15px 0 0; padding: 20px; }
    </style>
</head>
<body>
<div class="container">
    <div class="main-card card">
        <div class="card-header-custom d-flex justify-content-between align-items-center">
            <h4 class="mb-0 fw-bold"><i class="bi bi-cart-plus me-2"></i>Registrar Venta</h4>
            <a href="dashboard.php" class="btn btn-sm btn-outline-light border-0"><i class="bi bi-x-lg"></i></a>
        </div>
        <div class="card-body p-4">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold text-secondary">Seleccionar Cliente</label>
                    <select name="id_cliente" class="form-select form-select-lg" required>
                        <option value="" disabled selected>Elegir cliente...</option>
                        <?php foreach($clientes as $c): ?>
                            <option value="<?= $c['id_cliente'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold text-secondary">Producto</label>
                    <select name="id_producto" class="form-select form-select-lg" required>
                        <option value="" disabled selected>Elegir producto...</option>
                        <?php foreach($productos as $p): ?>
                            <option value="<?= $p['id_producto'] ?>">
                                <?= htmlspecialchars($p['nombre']) ?> - $<?= number_format($p['precio'], 2) ?> (Disp: <?= $p['stock_actual'] ?>kg)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold text-secondary">Cantidad a vender (kg)</label>
                    <div class="input-group">
                        <input type="number" step="0.01" name="cantidad" class="form-control form-control-lg" placeholder="0.00" required min="0.01">
                        <span class="input-group-text">kg</span>
                    </div>
                </div>
                <button type="submit" name="confirmar_venta" class="btn btn-success w-100 fw-bold py-3 shadow-sm mb-2">
                    <i class="bi bi-check-circle me-2"></i>Procesar Venta
                </button>
                <a href="dashboard.php" class="btn btn-light w-100 text-muted">Cancelar</a>
            </form>
        </div>
    </div>
</div>

<script>
    <?php if ($mensaje_swal) echo $mensaje_swal; ?>
</script>
</body>
</html>