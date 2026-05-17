<?php
include '../config.php'; 

// --- 1. AGREGAR PRODUCTO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_agregar'])) {
    $nombre = trim($_POST['nombre_nuevo']);
    $precio = $_POST['precio_nuevo'];
    if ($precio >= 0) {
        try {
            $pdo->beginTransaction();
            // Insertamos en producto (id_subcategoria 1 por defecto según tu lógica)
            $stmt = $pdo->prepare("INSERT INTO producto (id_subcategoria, nombre, precio, estado_producto) VALUES (1, ?, ?, 'ACTIVO') RETURNING id_producto");
            $stmt->execute([$nombre, $precio]);
            $nuevo_id = $stmt->fetchColumn();

            // Aseguramos el registro en inventario
            $pdo->prepare("UPDATE inventario SET stock_actual = 0, stock_minimo = 5 WHERE id_producto = ?")->execute([$nuevo_id]);
            
            $pdo->commit();
            header("Location: inventario.php");
            exit;
        } catch (PDOException $e) { 
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = " Error al agregar: " . $e->getMessage(); 
        }
    }
}

// --- 2. ELIMINAR ---
if (isset($_GET['eliminar'])) {
    try {
        $pdo->beginTransaction();
        // Intentamos borrar de ambas tablas
        $pdo->prepare("DELETE FROM inventario WHERE id_producto = ?")->execute([$_GET['eliminar']]);
        $pdo->prepare("DELETE FROM producto WHERE id_producto = ?")->execute([$_GET['eliminar']]);
        $pdo->commit();
        header("Location: inventario.php");
        exit;
    } catch (PDOException $e) { 
        if ($pdo->inTransaction()) $pdo->rollBack();
        // Error común cuando hay pedidos o ventas asociadas
        $error = "No se puede eliminar: El producto tiene movimientos asociados en ventas o pedidos."; 
    }
}

// --- 3. ACTUALIZAR STOCK Y PRECIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_id'])) {
    $n_stock = intval($_POST['nuevo_stock']);
    $n_minimo = intval($_POST['nuevo_minimo']);
    $n_precio = floatval($_POST['nuevo_precio']);
    $id_prod = $_POST['actualizar_id'];

    if ($n_stock >= 0 && $n_minimo >= 0 && $n_precio >= 0) {
        try {
            $pdo->beginTransaction();
            
            // Actualiza tabla inventario
            $stmt1 = $pdo->prepare("UPDATE inventario SET stock_actual = ?, stock_minimo = ?, ultima_actualizacion = CURRENT_TIMESTAMP WHERE id_producto = ?");
            $stmt1->execute([$n_stock, $n_minimo, $id_prod]);
            
            // Actualiza tabla producto (el precio)
            $stmt2 = $pdo->prepare("UPDATE producto SET precio = ? WHERE id_producto = ?");
            $stmt2->execute([$n_precio, $id_prod]);

            $pdo->commit();
            header("Location: inventario.php?success=1");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Error al actualizar: " . $e->getMessage();
        }
    }
}

// --- CONSULTA DE PRODUCTOS (Trae nombre, precio y stock) ---
$productos = $pdo->query("SELECT p.id_producto, p.nombre, p.precio, i.stock_actual, i.stock_minimo 
                          FROM producto p 
                          JOIN inventario i ON p.id_producto = i.id_producto 
                          ORDER BY p.nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .main-card { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .table thead { background-color: #212529; color: white; }
        .input-edit { border: 1px solid #dee2e6; background: #fff; width: 90px; text-align: center; border-radius: 5px; padding: 4px; }
        .price-input { width: 100px !important; font-weight: bold; color: #0d6efd; }
    </style>
</head>
<body>
<div class="container py-5">
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold m-0"><i class="bi bi-box-seam me-2 text-primary"></i>Control de Inventario</h2>
        <a href="dashboard.php" class="btn btn-dark px-4 shadow-sm">Regresar al Panel</a>
    </div>

    <div class="card main-card mb-4">
        <div class="card-body p-4">
            <h5 class="card-title fw-bold mb-3 text-secondary">Registrar Nuevo Producto</h5>
            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="nombre_nuevo" class="form-control form-control-lg" placeholder="Nombre del producto" required>
                </div>
                <div class="col-md-3">
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-light">$</span>
                        <input type="number" step="0.01" name="precio_nuevo" class="form-control" placeholder="Precio" required min="0">
                    </div>
                </div>
                <div class="col-md-3">
                    <button type="submit" name="btn_agregar" class="btn btn-success btn-lg w-100 fw-bold shadow-sm">Añadir</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card main-card overflow-hidden">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4 py-3">Producto</th>
                    <th class="text-center">Precio ($)</th>
                    <th class="text-center">Stock Actual (kg)</th>
                    <th class="text-center">Mínimo (kg)</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <form method="POST">
                        <input type="hidden" name="actualizar_id" value="<?= $p['id_producto'] ?>">
                        <td class="ps-4">
                            <span class="fw-bold d-block text-dark"><?= htmlspecialchars($p['nombre']) ?></span>
                            <small class="text-muted">ID: #<?= $p['id_producto'] ?></small>
                        </td>
                        <td class="text-center">
                            <div class="input-group input-group-sm mx-auto shadow-sm" style="width: 110px;">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" name="nuevo_precio" class="form-control input-edit price-input" value="<?= $p['precio'] ?>" min="0">
                            </div>
                        </td>
                        <td class="text-center">
                            <input type="number" name="nuevo_stock" class="input-edit shadow-sm" value="<?= $p['stock_actual'] ?>" min="0">
                        </td>
                        <td class="text-center">
                            <input type="number" name="nuevo_minimo" class="input-edit shadow-sm" value="<?= $p['stock_minimo'] ?>" min="0">
                        </td>
                        <td class="text-center">
                            <?php $bajo = ($p['stock_actual'] <= $p['stock_minimo']); ?>
                            <span class="badge rounded-pill p-2 px-3 <?= $bajo ? 'bg-danger' : 'bg-success' ?>">
                                <i class="bi <?= $bajo ? 'bi-exclamation-triangle' : 'bi-check-circle' ?> me-1"></i>
                                <?= $bajo ? 'STOCK BAJO' : 'SUFICIENTE' ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group shadow-sm">
                                <button type="submit" class="btn btn-primary btn-sm px-3" title="Guardar cambios">
                                    <i class="bi bi-save me-1"></i> Guardar
                                </button>
                                <a href="?eliminar=<?= $p['id_producto'] ?>" class="btn btn-outline-danger btn-sm px-2" onclick="return confirm('¿Eliminar producto?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </td>
                    </form>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>