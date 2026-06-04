<?php include '../config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; width: 250px; background: #1a1c20; position: fixed; z-index: 100; }
        .main-content { margin-left: 250px; padding: 30px; width: calc(100% - 250px); }
        .card-stats { border-radius: 10px; border: none; background: white; transition: 0.3s; }
        .card-stats:hover { transform: translateY(-5px); }
        .nav-link { color: #adb5bd; }
        .nav-link.active { background: #0d6efd !important; color: white !important; }
    </style>
</head>
<body>

<div class="d-flex">
    <div class="sidebar p-3 text-white">
        <h4 class="text-center py-3 fw-bold">Puerquitos Chuy</h4>
        <hr>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item mb-2"><a href="dashboard.php" class="nav-link active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
            <li class="nav-item mb-2"><a href="ventas.php" class="nav-link"><i class="bi bi-cart me-2"></i> Ventas</a></li>
            <li class="nav-item mb-2"><a href="inventario.php" class="nav-link"><i class="bi bi-box me-2"></i> Inventario</a></li>
            <li class="nav-item mb-2"><a href="clientes.php" class="nav-link"><i class="bi bi-people me-2"></i> Clientes/Roles</a></li>
            <li class="nav-item mb-2"><a href="historial_ventas.php" class="nav-link"><i class="bi bi-clock-history me-2"></i> Historial</a></li>
        </ul>
        <hr>
        <a href="../login.php" class="nav-link text-danger fw-bold"><i class="bi bi-box-arrow-left me-2"></i> Salir</a>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-dark">Panel de Control <span class="badge bg-success" style="font-size: 10px;">En Vivo</span></h2>
            <button onclick="window.print()" class="btn btn-dark shadow-sm"><i class="bi bi-printer me-2"></i>Imprimir Reporte</button>
        </div>

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card card-stats shadow-sm p-3 border-start border-primary border-5">
                    <small class="text-muted fw-bold">STOCK TOTAL</small>
                    <h3 id="real_stock" class="fw-bold mt-2">--</h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats shadow-sm p-3 border-start border-success border-5">
                    <small class="text-muted fw-bold">VENTAS HOY</small>
                    <h3 id="real_ventas" class="fw-bold mt-2">--</h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats shadow-sm p-3 border-start border-danger border-5">
                    <small class="text-muted fw-bold">ALERTAS</small>
                    <h3 id="real_alertas" class="fw-bold mt-2 text-danger">--</h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats shadow-sm p-3 border-start border-warning border-5">
                    <small class="text-muted fw-bold">CLIENTES</small>
                    <h3 id="real_clientes_count" class="fw-bold mt-2">--</h3>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-dark text-white py-3 fw-bold">Últimos Movimientos</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Cliente</th><th>Producto</th><th>Cantidad</th><th>Precio Unit.</th><th>Total</th></tr>
                    </thead>
                    <tbody id="tabla_historial">
                        <tr><td colspan="5" class="text-center text-muted">Cargando datos...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 fw-bold border-bottom">Existencias Actuales</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th class="ps-4">Producto</th><th>Precio/Kg</th><th>Stock</th><th>Estado</th></tr>
                    </thead>
                    <tbody id="tabla_productos">
                        <tr><td colspan="4" class="text-center text-muted">Cargando datos...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function actualizarDashboard() {
    $.ajax({
        url: 'get_stats.php',
        type: 'GET',
        cache: false,
        success: function(data) {
            if (data) {
                // Actualizar números
                $('#real_stock').text((data.stock || 0) + " kg");
                $('#real_ventas').text("$" + (parseFloat(data.ventas) || 0).toFixed(2));
                $('#real_alertas').text((data.alertas || 0) + " Productos");
                $('#real_clientes_count').text(data.total_clientes || 0);

                // Llenar tabla historial
                let htmlHistorial = "";
                if (data.historial && data.historial.length > 0) {
                    data.historial.forEach(mov => {
                        htmlHistorial += `
                            <tr>
                                <td>${mov.cliente}</td>
                                <td>${mov.producto}</td>
                                <td>${mov.cantidad}</td>
                                <td>$${parseFloat(mov.precio_unit).toFixed(2)}</td>
                                <td>$${parseFloat(mov.total).toFixed(2)}</td>
                            </tr>`;
                    });
                } else {
                    htmlHistorial = "<tr><td colspan='5' class='text-center'>No hay ventas recientes</td></tr>";
                }
                $('#tabla_historial').html(htmlHistorial);

                // Llenar tabla productos
                let htmlProductos = "";
                if (data.productos && data.productos.length > 0) {
                    data.productos.forEach(prod => {
                        const badgeClass = prod.estado === 'ACTIVO' ? 'bg-success' : 'bg-danger';
                        htmlProductos += `
                            <tr>
                                <td class="ps-4"><strong>${prod.producto}</strong></td>
                                <td>$${parseFloat(prod.precio_kg).toFixed(2)}</td>
                                <td>${prod.stock} kg</td>
                                <td><span class="badge ${badgeClass}">${prod.estado}</span></td>
                            </tr>`;
                    });
                } else {
                    htmlProductos = "<tr><td colspan='4' class='text-center'>Sin productos en inventario</td></tr>";
                }
                $('#tabla_productos').html(htmlProductos);
            }
        }
    });
}

$(document).ready(function() {
    actualizarDashboard();
    setInterval(actualizarDashboard, 5000); // Actualización en vivo cada 5 seg
});
</script>
</body>
</html>