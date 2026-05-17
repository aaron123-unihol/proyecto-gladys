<?php 
// CORREGIDO: Salir de la carpeta admin para encontrar config.php
include '../config.php'; 

// Consulta usando tus tablas exactas: producto, inventario y subcategoria
// Usamos alias para evitar conflictos de nombres
$sql = "SELECT p.id_producto, p.nombre, p.precio, i.stock_actual, i.stock_minimo, s.nombre as subcat
        FROM producto p
        JOIN inventario i ON p.id_producto = i.id_producto
        JOIN subcategoria s ON p.id_subcategoria = s.id_subcategoria
        WHERE p.estado_producto = 'ACTIVO'
        ORDER BY s.nombre, p.nombre ASC";

try {
    $stmt = $pdo->query($sql);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error en la consulta: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Catálogo de Productos - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .main-card { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .table thead { background-color: #212529; color: white; }
    </style>
</head>
<body class="p-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-dark"><i class="bi bi-journal-text me-2"></i>Catálogo de Productos</h2>
            <a href="dashboard.php" class="btn btn-secondary shadow-sm">
                <i class="bi bi-arrow-left"></i> Volver al Dashboard
            </a>
        </div>

        <div class="card main-card overflow-hidden">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Nombre del Producto</th>
                            <th>Subcategoría</th>
                            <th class="text-center">Precio</th>
                            <th class="text-center">Stock</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($productos) > 0): ?>
                            <?php foreach ($productos as $pro): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?= htmlspecialchars($pro['nombre']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($pro['subcat']) ?></span></td>
                                <td class="text-center fw-bold">$<?= number_format($pro['precio'], 2) ?></td>
                                <td class="text-center"><?= number_format($pro['stock_actual'], 1) ?> kg</td>
                                <td class="text-center">
                                    <?php if($pro['stock_actual'] <= $pro['stock_minimo']): ?>
                                        <span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i>Stock Bajo</span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Disponible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No hay productos activos en el catálogo.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>