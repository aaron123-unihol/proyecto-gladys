<?php
include '../config.php'; 

$error = "";
$msg = "";

// --- LÓGICA DE PROCESAMIENTO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. CREAR NUEVO CLIENTE Y USUARIO
    if (isset($_POST['btn_guardar'])) {
        $nom = trim($_POST['nombre']);
        $tel = trim($_POST['telefono']);
        $dir = trim($_POST['direccion']);
        $usr = strtolower(trim($_POST['nuevo_usuario']));
        $pas = trim($_POST['nueva_password']);
        $rol = $_POST['rol_asignado'];

        try {
            $pdo->beginTransaction();
            
            // A. Crear el usuario (Usamos RETURNING para obtener el ID en Postgres)
            $hash = password_hash($pas, PASSWORD_DEFAULT);
            $st1 = $pdo->prepare("INSERT INTO usuario (usuario, password, rol, activo) VALUES (?, ?, ?, true) RETURNING id_usuario");
            $st1->execute([$usr, $hash, $rol]);
            $uid = $st1->fetchColumn();

            // B. Crear el cliente vinculado
            // Nota: Asegúrate que la columna se llame 'usuario_id' o 'id_usuario' en tu DB
            $st2 = $pdo->prepare("INSERT INTO cliente (nombre, telefono, direccion, usuario_id) VALUES (?, ?, ?, ?)");
            $st2->execute([$nom, $tel, $dir, $uid]);

            $pdo->commit();
            header("Location: clientes.php?msg=creado"); 
            exit;
        } catch (Exception $e) { 
            $pdo->rollBack(); 
            $error = "Error al guardar: El nombre de usuario ya existe o hay un error en las columnas."; 
        }
    }

    // 2. ACTUALIZAR CLIENTE Y ROL
    if (isset($_POST['btn_editar'])) {
        $id_c = $_POST['id_cliente'];
        $id_u = $_POST['id_usuario'];
        $pass = trim($_POST['cambiar_clave']);
        $nuevo_rol = $_POST['rol'];

        try {
            $pdo->beginTransaction();
            
            // Actualizar datos personales
            $up1 = $pdo->prepare("UPDATE cliente SET nombre=?, telefono=?, direccion=? WHERE id_cliente=?");
            $up1->execute([$_POST['nombre'], $_POST['telefono'], $_POST['direccion'], $id_c]);

            // Actualizar Rol y/o Contraseña
            if (!empty($id_u)) {
                if (!empty($pass)) {
                    $nuevo_hash = password_hash($pass, PASSWORD_DEFAULT);
                    $up2 = $pdo->prepare("UPDATE usuario SET rol=?, password=? WHERE id_usuario=?");
                    $up2->execute([$nuevo_rol, $nuevo_hash, $id_u]);
                } else {
                    $up2 = $pdo->prepare("UPDATE usuario SET rol=? WHERE id_usuario=?");
                    $up2->execute([$nuevo_rol, $id_u]);
                }
            }
            
            $pdo->commit();
            header("Location: clientes.php?msg=ok"); 
            exit;
        } catch (Exception $e) { 
            $pdo->rollBack(); 
            $error = "No se pudieron actualizar los datos."; 
        }
    }
}

// --- CONSULTA PARA LA TABLA ---
$clientes = $pdo->query("SELECT c.*, u.id_usuario, u.usuario as login_user, u.rol 
                         FROM cliente c 
                         LEFT JOIN usuario u ON c.usuario_id = u.id_usuario 
                         ORDER BY c.id_cliente DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Usuarios y Roles - Puerquitos Chuy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; }
        .main-card { background: white; border-radius: 15px; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .input-table { border: 1px solid transparent; background: transparent; width: 100%; padding: 4px; transition: 0.2s; }
        .input-table:focus { border-color: #0d6efd; background: white; outline: none; border-radius: 4px; }
        .table thead { background-color: #212529; color: white; }
    </style>
</head>
<body class="p-4">

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold"><i class="bi bi-people-fill text-primary"></i> Gestión de Usuarios y Roles</h2>
        <a href="dashboard.php" class="btn btn-dark shadow-sm px-4">Volver al Dashboard</a>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger shadow-sm"><?= $error ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success shadow-sm">¡Operación realizada con éxito!</div>
    <?php endif; ?>

    <div class="card main-card mb-4 p-4">
        <h5 class="fw-bold mb-3">Registrar Nueva Cuenta</h5>
        <form method="POST" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Nombre del Cliente</label>
                <input type="text" name="nombre" class="form-control" placeholder="Nombre completo" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Teléfono</label>
                <input type="text" name="telefono" class="form-control" placeholder="667...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Usuario Access</label>
                <input type="text" name="nuevo_usuario" class="form-control" placeholder="Login ID" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Rol</label>
                <select name="rol_asignado" class="form-select">
                    <option value="CLIENTE">CLIENTE</option>
                    <option value="EMPLEADO">EMPLEADO</option>
                    <option value="ADMIN">ADMIN</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Contraseña</label>
                <input type="password" name="nueva_password" class="form-control" required>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" name="btn_guardar" class="btn btn-success w-100 fw-bold">CREAR</button>
            </div>
            <div class="col-12">
                <label class="form-label small fw-bold text-muted text-uppercase">Dirección Inicial</label>
                <input type="text" name="direccion" class="form-control" placeholder="Calle, Colonia, etc.">
            </div>
        </form>
    </div>

    <div class="card main-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4 py-3">ID</th>
                        <th>Nombre / Dirección</th>
                        <th>Usuario (Login)</th>
                        <th>Rol</th>
                        <th>Actualizar Contraseña</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($clientes as $c): ?>
                    <tr>
                        <form method="POST">
                            <input type="hidden" name="id_cliente" value="<?= $c['id_cliente'] ?>">
                            <input type="hidden" name="id_usuario" value="<?= $c['id_usuario'] ?>">
                            
                            <td class="ps-4 text-muted">#<?= $c['id_cliente'] ?></td>
                            <td>
                                <input type="text" name="nombre" class="input-table fw-bold" value="<?= htmlspecialchars($c['nombre']) ?>">
                                <input type="text" name="direccion" class="input-table small text-muted" value="<?= htmlspecialchars($c['direccion']) ?>">
                                <input type="hidden" name="telefono" value="<?= htmlspecialchars($c['telefono']) ?>">
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border p-2">
                                    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($c['login_user'] ?? 'SIN CUENTA') ?>
                                </span>
                            </td>
                            <td>
                                <select name="rol" class="form-select form-select-sm fw-bold border-0 bg-light">
                                    <option value="CLIENTE" <?= $c['rol']=='CLIENTE'?'selected':'' ?>>CLIENTE</option>
                                    <option value="EMPLEADO" <?= $c['rol']=='EMPLEADO'?'selected':'' ?>>EMPLEADO</option>
                                    <option value="ADMIN" <?= $c['rol']=='ADMIN'?'selected':'' ?>>ADMIN</option>
                                </select>
                            </td>
                            <td>
                                <input type="password" name="cambiar_clave" class="form-control form-control-sm" placeholder="Nueva clave...">
                            </td>
                            <td class="text-center">
                                <button type="submit" name="btn_editar" class="btn btn-primary btn-sm px-3 shadow-none me-2">
                                    <i class="bi bi-check-circle-fill me-1"></i> Guardar
                                </button>
                                <a href="eliminar_cliente.php?id=<?= $c['id_cliente'] ?>" class="btn btn-outline-danger btn-sm border-0" onclick="return confirm('¿Seguro que deseas eliminar este cliente y su usuario?')">
                                    <i class="bi bi-trash3-fill"></i>
                                </a>
                            </td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>