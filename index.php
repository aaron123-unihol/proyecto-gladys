<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Puerquitos Chuy - Inicio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); 
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .welcome-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .btn-access {
            border-radius: 10px;
            padding: 12px 20px;
            transition: all 0.3s;
        }
        .btn-access:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card welcome-card bg-white">
                <div class="card-body p-5 text-center">
                    <img src="admin/img/logo.png" alt="Logo" style="width: 100px;" class="mb-4">
                    <h1 class="fw-bold mb-2">Puerquitos Chuy</h1>
                    <p class="text-muted mb-4">Sistema Integral de Gestión de Inventario y Ventas</p>
                    
                    <hr class="my-4">

                    <div class="d-grid gap-3">
                        <a href="admin/dashboard.php" class="btn btn-primary btn-access fw-bold">
                            <i class="bi bi-speedometer2 me-2"></i> Acceder al Panel de Control
                        </a>
                        
                        <div class="row g-2">
                            <div class="col-6">
                                <a href="admin/ventas.php" class="btn btn-outline-dark btn-access w-100">
                                    <i class="bi bi-cart4"></i> Ventas
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="admin/inventario.php" class="btn btn-outline-dark btn-access w-100">
                                    <i class="bi bi-box-seam"></i> Inventario
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light text-center py-3">
                    <small class="text-muted">Desarrollado para la gestión de productos cárnicos</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>