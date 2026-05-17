<?php
include 'config.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n = trim($_POST['nombre']);
    $t = trim($_POST['telefono']);
    $d = trim($_POST['direccion']);
    $u = strtolower(trim($_POST['usuario']));
    $p = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();
        
        // 1. Crear el Usuario en la tabla 'usuario'
        // El ROL se asigna como 'CLIENTE' por defecto para nuevos registros
        $st1 = $pdo->prepare("INSERT INTO usuario (usuario, password, rol, activo) VALUES (?, ?, 'CLIENTE', true) RETURNING id_usuario");
        $st1->execute([$u, $p]);
        $uid = $st1->fetchColumn();

        // 2. Crear el Cliente vinculado al usuario recién creado
        // Nota: Asegúrate que la columna sea 'usuario_id' en tu tabla 'cliente'
        $st2 = $pdo->prepare("INSERT INTO cliente (nombre, telefono, direccion, usuario_id) VALUES (?, ?, ?, ?)");
        $st2->execute([$n, $t, $d, $uid]);

        $pdo->commit();
        
        // Redirigir al login avisando que el registro fue exitoso
        header("Location: login.php?reg=success");
        exit;
        
    } catch (Exception $e) { 
        if ($pdo->inTransaction()) $pdo->rollBack(); 
        
        // Manejo específico si el usuario ya existe
        if (strpos($e->getMessage(), 'unique_usuario') !== false || strpos($e->getMessage(), 'duplicate key') !== false) {
            $error = "El nombre de usuario '$u' ya está en uso. Elige otro.";
        } else {
            $error = "Hubo un problema al crear tu cuenta. Intenta de nuevo.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Cliente - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            min-height: 100vh; 
            padding: 20px;
        }
        .card-registro { 
            background: #fff;
            border: none;
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            width: 100%;
            max-width: 450px; 
            padding: 2.5rem; 
        }
        .form-control { border-radius: 8px; padding: 12px; }
    </style>
</head>
<body>
    <div class="card-registro text-center">
        <img src="admin/img/logo.png" alt="Logo Puerquitos Chuy" style="width: 80px;" class="mb-3">
        
        <h3 class="fw-bold mb-1">Únete a nosotros</h3>
        <p class="text-muted mb-4 small">Crea tu cuenta para realizar pedidos</p>

        <?php if(!empty($error)): ?>
            <div class="alert alert-danger py-2 small mb-3 border-0 shadow-sm">
                <i class="bi bi-exclamation-circle me-1"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="text-start mb-3">
                <label class="form-label small fw-bold text-secondary">DATOS PERSONALES</label>
                <input type="text" name="nombre" class="form-control mb-2" placeholder="Nombre completo" required>
                <div class="row g-2">
                    <div class="col-6">
                        <input type="text" name="telefono" class="form-control" placeholder="Teléfono (10 dígitos)">
                    </div>
                    <div class="col-6">
                        <input type="text" name="direccion" class="form-control" placeholder="Dirección / Ciudad">
                    </div>
                </div>
            </div>

            <div class="text-start mb-4">
                <label class="form-label small fw-bold text-secondary">DATOS DE ACCESO</label>
                <div class="input-group mb-2">
                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                    <input type="text" name="usuario" class="form-control" placeholder="Nombre de usuario" required>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Contraseña segura" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success w-100 fw-bold py-3 shadow-sm mb-3">
                CREAR MI CUENTA
            </button>
            
            <div class="pt-3 border-top">
                <a href="login.php" class="text-primary small text-decoration-none fw-bold">
                    ¿Ya eres cliente? Inicia sesión aquí
                </a>
            </div>
        </form>
    </div>
</body>
</html>