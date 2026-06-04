<?php 
include '../config.php'; 

try {
    // Consulta adaptada perfectamente a tu estructura de PostgreSQL
    $query = "SELECT 
                c.nombre AS cliente, 
                p.nombre AS producto, 
                dp.cantidad, 
                dp.precio_unitario AS precio_unit, 
                (dp.cantidad * dp.precio_unitario) AS total, 
                ped.fecha_pedido AS fecha_venta
              FROM detalle_pedido dp
              JOIN pedido ped ON dp.id_pedido = ped.id_pedido
              JOIN producto p ON dp.id_producto = p.id_producto
              JOIN cliente c ON ped.id_cliente = c.id_cliente
              JOIN estado_pedido ep ON ped.id_estado = ep.id_estado
              WHERE ep.nombre_estado <> 'CANCELADO'
              ORDER BY ped.fecha_pedido DESC";
              
    $stmt = $pdo->query($query);
    $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error al obtener el historial completo: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Ventas - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; width: 250px; background: #1a1c20; position: fixed; z-index: 100; }
        .main-content { margin-left: 250px; padding: 30px; width: calc(100% - 250px); }
        .nav-link { color: #adb5bd; }
        .nav-link.active { background: #0d6efd !important; color: white !important; }
        .main-card { border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
    </style>
</head>
<body>

<div class="d-flex">
    <div class="sidebar p-3 text-white">
        <h4 class="text-center py-3 fw-bold">Puerquitos Chuy</h4>
        <hr>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item mb-2"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
            <li class="nav-item mb-2"><a href="ventas.php" class="nav-link"><i class="bi bi-cart me-2"></i> Ventas</a></li>
            <li class="nav-item mb-2"><a href="inventario.php" class="nav-link"><i class="bi bi-box me-2"></i> Inventario</a></li>
            <li class="nav-item mb-2"><a href="clientes.php" class="nav-link"><i class="bi bi-people me-2"></i> Clientes/Roles</a></li>
            <li class="nav-item mb-2"><a href="historial_ventas.php" class="nav-link active"><i class="bi bi-clock-history me-2"></i> Historial</a></li>
        </ul>
        <hr>
        <a href="../login.php" class="nav-link text-danger fw-bold"><i class="bi bi-box-arrow-left me-2"></i> Salir</a>
    </div>

    <div class="main-content">
        <?php if(isset($error)): ?>
            <div class="alert alert-danger shadow-sm border-0 mb-4"><?= $error ?></div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-dark"><i class="bi bi-clock-history me-2 text-primary"></i>Historial Completo de Ventas</h2>
            <button onclick="window.print()" class="btn btn-dark shadow-sm"><i class="bi bi-printer me-2"></i>Imprimir Historial</button>
        </div>

        <div class="card main-card overflow-hidden">
            <div class="card-header bg-dark text-white py-3 fw-bold">Todas las Transacciones Registradas</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Fecha / Hora</th>
                            <th>Cliente</th>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-center">Precio Unit.</th>
                            <th class="text-center">Total Pagado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($ventas)): ?>
                            <?php foreach ($ventas as $v): ?>
                                <tr>
                                    <td class="ps-4 text-muted" style="font-size: 0.9rem;">
                                        <i class="bi bi-calendar3 me-1"></i> <?= date('d/m/Y H:i', strtotime($v['fecha_venta'])) ?>
                                    </td>
                                    <td class="fw-bold text-secondary"><?= htmlspecialchars($v['cliente'] ?? '') ?></td>
                                    <td><span class="badge bg-light text-dark border p-2 px-3"><?= htmlspecialchars($v['producto'] ?? '') ?></span></td>
                                    <td class="text-center fw-bold"><?= $v['cantidad'] ?> kg</td>
                                    <td class="text-center text-primary fw-bold">$<?= number_format($v['precio_unit'], 2) ?></td>
                                    <td class="text-center text-success fw-bold" style="font-size: 1.05rem;">$<?= number_format($v['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox h3 d-block mb-2"></i> No se han registrado ventas aún en el sistema.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>