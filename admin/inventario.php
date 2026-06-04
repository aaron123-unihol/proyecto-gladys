<?php
include '../config.php'; 

// Controlar si vemos los productos activos o los eliminados (inactivos)
$ver_inactivos = isset($_GET['ver_inactivos']) && $_GET['ver_inactivos'] == '1';

// --- 1. AGREGAR PRODUCTO (CON IMAGEN) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_agregar'])) {
    $nombre = trim($_POST['nombre_nuevo']);
    $precio = $_POST['precio_nuevo'];
    $nombre_imagen = 'default.png'; 

    if (isset($_FILES['imagen_nueva']) && $_FILES['imagen_nueva']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['imagen_nueva']['tmp_name'];
        $file_name = $_FILES['imagen_nueva']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $extensiones = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_ext, $extensiones)) {
            $nombre_imagen = time() . '_' . basename($file_name);
            $target_dir = "../img/uploads/";
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            move_uploaded_file($file_tmp, $target_dir . $nombre_imagen);
        } else {
            $error = "Formato no válido. Usa JPG, JPEG, PNG o WEBP.";
        }
    }

    if ($precio >= 0 && !isset($error)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO producto (id_subcategoria, nombre, precio, estado_producto, imagen) VALUES (1, ?, ?, 'ACTIVO', ?)");
            $stmt->execute([$nombre, $precio, $nombre_imagen]);
            
            $nuevo_id = $pdo->lastInsertId();
            if (!$nuevo_id) {
                $nuevo_id = $pdo->query("SELECT MAX(id_producto) FROM producto")->fetchColumn();
            }

            // Seteamos el orden inicial igual a su ID para mantener consistencia
            $pdo->prepare("UPDATE producto SET orden = ? WHERE id_producto = ?")->execute([$nuevo_id, $nuevo_id]);
            $pdo->prepare("UPDATE inventario SET stock_actual = 0, stock_minimo = 5 WHERE id_producto = ?")->execute([$nuevo_id]);
            
            $pdo->commit();
            header("Location: inventario.php?success=1");
            exit;
        } catch (PDOException $e) { 
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = " Error al agregar: " . $e->getMessage(); 
        }
    }
}

// --- 2. ELIMINAR (AHORA ES BORRADO LÓGICO / DESAPARECER) ---
if (isset($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare("UPDATE producto SET estado_producto = 'INACTIVO' WHERE id_producto = ?");
        $stmt->execute([$_GET['eliminar']]);
        header("Location: inventario.php");
        exit;
    } catch (PDOException $e) { 
        $error = "Error al hacer desaparecer el producto: " . $e->getMessage(); 
    }
}

// --- 2.1 RECUPERAR (APARECER DE NUEVO) ---
if (isset($_GET['recuperar'])) {
    try {
        $stmt = $pdo->prepare("UPDATE producto SET estado_producto = 'ACTIVO' WHERE id_producto = ?");
        $stmt->execute([$_GET['recuperar']]);
        header("Location: inventario.php?ver_inactivos=1");
        exit;
    } catch (PDOException $e) { 
        $error = "Error al hacer aparecer el producto: " . $e->getMessage(); 
    }
}

// --- 3. ACTUALIZAR NOMBRE, STOCK, PRECIO E IMAGEN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_id'])) {
    $n_nombre = trim($_POST['nuevo_nombre']); 
    $n_stock = intval($_POST['nuevo_stock']);
    $n_minimo = intval($_POST['nuevo_minimo']);
    $n_precio = floatval($_POST['nuevo_precio']);
    $id_prod = $_POST['actualizar_id'];

    if (!empty($n_nombre) && $n_stock >= 0 && $n_minimo >= 0 && $n_precio >= 0) {
        try {
            $pdo->beginTransaction();
            
            $stmt1 = $pdo->prepare("UPDATE inventario SET stock_actual = ?, stock_minimo = ?, ultima_actualizacion = CURRENT_TIMESTAMP WHERE id_producto = ?");
            $stmt1->execute([$n_stock, $n_minimo, $id_prod]);
            
            $stmt2 = $pdo->prepare("UPDATE producto SET nombre = ?, precio = ? WHERE id_producto = ?");
            $stmt2->execute([$n_nombre, $n_precio, $id_prod]);

            if (isset($_FILES['actualizar_imagen']) && $_FILES['actualizar_imagen']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['actualizar_imagen']['tmp_name'];
                $file_name = $_FILES['actualizar_imagen']['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $nombre_imagen = time() . '_' . basename($file_name);
                    $target_dir = "../img/uploads/";
                    
                    if (move_uploaded_file($file_tmp, $target_dir . $nombre_imagen)) {
                        $stmt3 = $pdo->prepare("UPDATE producto SET imagen = ? WHERE id_producto = ?");
                        $stmt3->execute([$nombre_imagen, $id_prod]);
                    }
                }
            }

            $pdo->commit();
            
            $redir = $ver_inactivos ? "inventario.php?ver_inactivos=1&success=1" : "inventario.php?success=1";
            header("Location: " . $redir);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Error al actualizar: " . $e->getMessage();
        }
    }
}

// --- CONSULTA FILTRADA POR ESTADO (CAMBIADO PARA ORDENAR POR TU COLUMNA ORDEN PERSONALIZADA) ---
$estado_buscado = $ver_inactivos ? 'INACTIVO' : 'ACTIVO';
$stmt_prod = $pdo->prepare("SELECT p.id_producto, p.nombre, p.precio, p.imagen, p.estado_producto, p.orden, i.stock_actual, i.stock_minimo 
                            FROM producto p 
                            JOIN inventario i ON p.id_producto = i.id_producto 
                            WHERE p.estado_producto = ?
                            ORDER BY p.orden ASC");
$stmt_prod->execute([$estado_buscado]);
$productos = $stmt_prod->fetchAll(PDO::FETCH_ASSOC);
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
        .input-edit { border: 1px solid #dee2e6; background: #fff; width: 85px; text-align: center; border-radius: 5px; padding: 4px; }
        .input-nombre { border: 1px solid #dee2e6; font-weight: bold; background: #fff; border-radius: 5px; padding: 4px; width: 100%; max-width: 220px; }
        .price-input { width: 95px !important; font-weight: bold; color: #0d6efd; }
        .img-preview { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid #dee2e6; background-color: #fff; }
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
        <h2 class="fw-bold m-0">
            <i class="bi bi-box-seam me-2 text-primary"></i>
            <?= $ver_inactivos ? 'Productos Ocultos / Eliminados' : 'Control de Inventario' ?>
        </h2>
        <div>
            <?php if($ver_inactivos): ?>
                <a href="inventario.php" class="btn btn-outline-primary px-4 shadow-sm me-2"><i class="bi bi-eye me-1"></i> Ver Activos</a>
            <?php else: ?>
                <a href="inventario.php?ver_inactivos=1" class="btn btn-outline-danger px-4 shadow-sm me-2"><i class="bi bi-trash-fill me-1"></i> Ver Papelera (Ocultos)</a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn btn-dark px-4 shadow-sm">Regresar al Panel</a>
        </div>
    </div>

    <?php if(!$ver_inactivos): ?>
    <div class="card main-card mb-4">
        <div class="card-body p-4">
            <h5 class="card-title fw-bold mb-3 text-secondary">Registrar Nuevo Producto</h5>
            <form method="POST" enctype="multipart/form-data" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="nombre_nuevo" class="form-control form-control-lg" placeholder="Nombre del producto" required>
                </div>
                <div class="col-md-3">
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-light">$</span>
                        <input type="number" step="0.01" name="precio_nuevo" class="form-control" placeholder="Precio" required min="0">
                    </div>
                </div>
                <div class="col-md-3">
                    <input type="file" name="imagen_nueva" class="form-control form-control-lg" accept="image/*">
                </div>
                <div class="col-md-2">
                    <button type="submit" name="btn_agregar" class="btn btn-success btn-lg w-100 fw-bold shadow-sm">Añadir</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card main-card overflow-hidden">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4 py-3" style="width: 90px;">Foto</th>
                    <th>Producto (Editar Nombre)</th>
                    <th class="text-center">Precio ($)</th>
                    <th class="text-center">Stock Actual (kg)</th>
                    <th class="text-center">Mínimo (kg)</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($productos)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No hay productos en esta sección.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <form method="POST" enctype="multipart/form-data" style="margin:0; padding:0;">
                        <input type="hidden" name="actualizar_id" value="<?= $p['id_producto'] ?>">
                        
                        <td class="ps-4">
                            <?php 
                                $nombre_foto = !empty($p['imagen']) ? $p['imagen'] : 'default.png';
                                $ruta_img = "../img/uploads/" . $nombre_foto;
                                
                                if (!file_exists($ruta_img) || empty($p['imagen'])) {
                                    $ruta_img = "../img/logo.png"; 
                                }
                            ?>
                            <img src="<?= $ruta_img ?>?t=<?= time() ?>" class="img-preview shadow-sm" alt="producto">
                        </td>
                        <td>
                            <input type="text" name="nuevo_nombre" class="input-nombre shadow-sm text-dark mb-1" value="<?= htmlspecialchars($p['nombre']) ?>" required>
                            <small class="text-muted d-block">ID: #<?= $p['id_producto'] ?></small>
                            <input type="file" name="actualizar_imagen" class="form-control form-control-sm mt-1" style="font-size: 0.75rem; max-width: 185px;" accept="image/*">
                        </td>
                        <td class="text-center">
                            <div class="input-group input-group-sm mx-auto shadow-sm" style="width: 100px;">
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
                                <?php if($p['estado_producto'] == 'ACTIVO'): ?>
                                    <a href="cambiar_orden.php?id=<?= $p['id_producto'] ?>&direccion=subir" class="btn btn-outline-secondary btn-sm px-2" title="Subir Posición">
                                        <i class="bi bi-arrow-up"></i>
                                    </a>
                                    <a href="cambiar_orden.php?id=<?= $p['id_producto'] ?>&direccion=bajar" class="btn btn-outline-secondary btn-sm px-2" title="Bajar Posición">
                                        <i class="bi bi-arrow-down"></i>
                                    </a>
                                <?php endif; ?>

                                <button type="submit" class="btn btn-primary btn-sm px-3">
                                    <i class="bi bi-save me-1"></i> Guardar
                                </button>
                                
                                <?php if($p['estado_producto'] == 'ACTIVO'): ?>
                                    <a href="?eliminar=<?= $p['id_producto'] ?>" class="btn btn-outline-danger btn-sm px-2" onclick="return confirm('¿Quieres ocultar este producto del inventario?')">
                                        <i class="bi bi-eye-slash-fill"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="?recuperar=<?= $p['id_producto'] ?>" class="btn btn-success btn-sm px-2" onclick="return confirm('¿Quieres volver a activar este producto?')">
                                        <i class="bi bi-arrow-counterclockwise"></i> Recargar
                                    </a>
                                <?php endif; ?>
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