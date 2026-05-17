<?php
session_start();
include 'config.php';

$error = ""; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Limpiamos las entradas
    $u = strtolower(trim($_POST['usuario']));
    $p = trim($_POST['password']);

    try {
        // Buscamos al usuario en la BD
        // Nota: Asegúrate que tu tabla 'usuario' tenga la columna 'activo' o cámbialo si es necesario
        $st = $pdo->prepare("SELECT * FROM usuario WHERE usuario = ?");
        $st->execute([$u]);
        $user = $st->fetch();

        // Verificamos contraseña con BCRYPT
        if ($user && password_verify($p, $user['password'])) {
            
            // Guardamos datos esenciales en la sesión
            $_SESSION['usuario_id'] = $user['id_usuario'];
            $_SESSION['rol']        = strtoupper($user['rol']); // Forzamos mayúsculas para comparar mejor
            $_SESSION['nombre']     = $user['usuario']; 

            // Redirección lógica según el ROL
            if ($_SESSION['rol'] === 'ADMIN') {
                header("Location: admin/dashboard.php");
            } else {
                // Si es un cliente, va a su vista especial
                header("Location: clientes/cliente_view.php");
            }
            exit;
        } else {
            $error = "Usuario o contraseña incorrectos.";
        }
    } catch (PDOException $e) {
        $error = "Error de conexión con la base de datos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        .login-card { 
            background: #fff; 
            padding: 2.5rem; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            width: 100%;
            max-width: 400px; 
            text-align: center; 
        }
        .logo-img {
            width: 100px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <img src="img/logo.png" alt="Puerquitos Chuy Logo" class="logo-img">
        <h3 class="fw-bold mb-1 text-dark">Bienvenido</h3>
        <p class="text-muted mb-4 small">Ingresa tus credenciales para continuar</p>
        
        <?php if(!empty($error)): ?>
            <div class="alert alert-danger py-2 small mb-3 border-0 shadow-sm">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3 text-start">
                <label class="form-label small fw-bold text-secondary">USUARIO</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-person"></i></span>
                    <input type="text" name="usuario" class="form-control border-start-0 bg-light" placeholder="Ej: juan88" required>
                </div>
            </div>
            
            <div class="mb-4 text-start">
                <label class="form-label small fw-bold text-secondary">CONTRASEÑA</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control border-start-0 bg-light" placeholder="••••••••" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 fw-bold py-3 shadow">
                INGRESAR AL SISTEMA
            </button>
            
            <div class="mt-4 pt-3 border-top">
                <p class="small text-muted mb-0">¿No tienes cuenta?</p>
                <a href="registro.php" class="text-primary small text-decoration-none fw-bold">
                    Regístrate como nuevo cliente
                </a>
            </div>
        </form>
    </div>
</body>
</html>