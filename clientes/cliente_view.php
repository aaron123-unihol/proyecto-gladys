<?php
// 1. Configuración de sesión y seguridad
session_start();
include '../config.php'; 

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'CLIENTE') {
    header("Location: ../login.php");
    exit;
}

$id_usuario = $_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['nombre']; 

// 2. Lógica del Buscador (Modificado para respetar el orden personalizado)
$buscar = $_GET['q'] ?? '';
$query = "SELECT p.*, i.stock_actual 
          FROM producto p 
          JOIN inventario i ON p.id_producto = i.id_producto 
          WHERE p.estado_producto = 'ACTIVO' AND p.nombre ILIKE ?
          ORDER BY p.orden ASC";
$stmt = $pdo->prepare($query);
$stmt->execute(["%$buscar%"]);
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Avisos Dinámicos basados en la Compra Reciente
$avisos = [];

if (isset($_SESSION['ultimo_pedido']) && $_SESSION['ultimo_pedido']['usuario_id'] == $id_usuario) {
    // Si el cliente acaba de realizar una compra con éxito
    $pedido = $_SESSION['ultimo_pedido'];
    $avisos[] = [
        "titulo" => "🎉 ¡Pedido Procesado!", 
        "msg" => "Tu orden por un total de <strong>$" . number_format($pedido['total'], 2) . "</strong> ya fue generada con éxito.", 
        "tipo" => "success"
    ];
    $avisos[] = [
        "titulo" => "🏪 Notificado a Sucursal", 
        "msg" => "El personal de la sucursal ya recibió tu pedido y está preparando tus productos frescos.", 
        "tipo" => "info"
    ];
} else {
    // Avisos por defecto si no hay compras recientes en la sesión
    $avisos[] = [
        "titulo" => "¡Pedido en camino!", 
        "msg" => "Tu repartidor salió hace 5 min.", 
        "tipo" => "info"
    ];
    $avisos[] = [
        "titulo" => "Promoción del día", 
        "msg" => "Chicharrón 10% de descuento en la compra de 2kg.", 
        "tipo" => "success"
    ];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Puerquitos Chuy - Tienda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .nav-cliente { background-color: #1a1c20; }
        .product-card { transition: 0.3s; border-radius: 15px; border: none; box-shadow: 0 4px 10px rgba(0,0,0,0.05); overflow: hidden; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        /* Ajuste para que las imágenes mantengan proporción dentro de la tarjeta */
        .product-img-container { height: 180px; width: 100%; background: #fff; display: flex; align-items: center; justify-content: center; border-bottom: 1px solid #eee; }
        .product-img { width: 100%; height: 100%; object-fit: cover; }
        .sticky-cart { position: sticky; top: 90px; }
        
        /* Animación de pulso estético para cuando el pedido se procesa */
        .pulse-alert { animation: alertGlow 2.5s infinite; }
        @keyframes alertGlow {
            0% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.5); }
            70% { box-shadow: 0 0 0 12px rgba(25, 135, 84, 0); }
            100% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0); }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark nav-cliente sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">
            <i class="bi bi-piggy-bank text-warning me-2"></i> Puerquitos Chuy
        </a>
        <div class="d-flex align-items-center text-white">
            <div class="me-3 text-end d-none d-md-block">
                <small class="d-block text-muted" style="font-size: 10px;">CLIENTE</small>
                <span class="fw-bold"><?= htmlspecialchars($nombre_usuario) ?></span> 
            </div>
            <a href="../logout.php" class="btn btn-outline-danger btn-sm border-0"><i class="bi bi-box-arrow-right fs-5"></i></a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold">Nuestros Productos</h3>
                <form class="d-flex gap-2 w-50">
                    <input type="text" name="q" class="form-control form-control-sm shadow-sm" placeholder="Buscar..." value="<?= htmlspecialchars($buscar) ?>">
                    <button class="btn btn-primary btn-sm px-3"><i class="bi bi-search"></i></button>
                </form>
            </div>

            <div class="row row-cols-1 row-cols-md-2 g-4 mb-5">
                <?php foreach($productos as $p): ?>
                <div class="col">
                    <div class="card h-100 product-card">
                        
                        <div class="product-img-container">
                            <?php 
                                // Definimos el nombre del archivo guardado o cargamos el default
                                $archivo_imagen = !empty($p['imagen']) ? $p['imagen'] : 'default.png';
                                $ruta_final_imagen = "../img/uploads/" . $archivo_imagen;
                                
                                // Si físicamente no existe la foto en uploads, mostramos el logo corporativo de respaldo
                                if (!file_exists($ruta_final_imagen)) {
                                    $ruta_final_imagen = "../img/logo.png";
                                }
                            ?>
                            <img src="<?= $ruta_final_imagen ?>" class="product-img" alt="<?= htmlspecialchars($p['nombre']) ?>">
                        </div>
                        
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <h5 class="card-title fw-bold"><?= htmlspecialchars($p['nombre']) ?></h5>
                                <span class="badge bg-light text-dark border">Stock: <?= $p['stock_actual'] ?>kg</span>
                            </div>
                            <p class="text-muted small"><?= htmlspecialchars($p['descripcion'] ?? 'Producto fresco del día.') ?></p>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="fs-4 fw-bold text-success">$<?= number_format($p['precio'], 2) ?> <small class="text-muted" style="font-size: 12px;">/ kg</small></span>
                            </div>

                            <div class="mt-3">
                                <select class="form-select form-select-sm mb-2" id="peso_<?= $p['id_producto'] ?>">
                                    <option value="1">1 Kilo</option>
                                    <option value="0.5">Medio Kilo (500g)</option>
                                    <option value="2">2 Kilos</option>
                                </select>
                                <button onclick="agregarAlCarrito(<?= $p['id_producto'] ?>, '<?= htmlspecialchars($p['nombre']) ?>', <?= $p['precio'] ?>)" class="btn btn-dark w-100 btn-sm fw-bold">
                                    <i class="bi bi-cart-plus me-1"></i> Agregar al carrito
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4 border-0 shadow-sm rounded-4 overflow-hidden <?= isset($_SESSION['ultimo_pedido']) ? 'pulse-alert' : '' ?>">
                <div class="card-header <?= isset($_SESSION['ultimo_pedido']) ? 'bg-success text-white' : 'bg-warning text-dark' ?> fw-bold py-3 border-0">
                    <i class="bi <?= isset($_SESSION['ultimo_pedido']) ? 'bi-check-circle-fill' : 'bi-bell-fill' ?> me-2"></i>Avisos Importantes
                </div>
                <div class="card-body">
                    <?php foreach($avisos as $a): ?>
                        <div class="alert alert-<?= $a['tipo'] ?> py-2 mb-2 border-0 shadow-sm small">
                            <strong><?= $a['titulo'] ?></strong><br><?= $a['msg'] ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card shadow rounded-4 border-0 sticky-cart">
                <div class="card-header bg-primary text-white fw-bold py-3 border-0">Resumen de Pedido</div>
                <div class="card-body">
                    <ul id="lista-carrito" class="list-group list-group-flush mb-3">
                        <li class="list-group-item text-center text-muted py-4">Tu carrito está vacío</li>
                    </ul>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                        <span>Total:</span>
                        <span id="total-precio" class="text-primary">$0.00</span>
                    </div>
                    <button onclick="confirmarCompra()" id="btn-comprar" class="btn btn-success w-100 py-2 fw-bold shadow-sm" disabled>
                        CONFIRMAR PEDIDO
                    </button>
                    <p class="text-center text-muted small mt-2">* Pago en efectivo al recibir</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let carrito = [];

function agregarAlCarrito(id, nombre, precioBase) {
    const selector = document.getElementById('peso_' + id);
    const cantidad = parseFloat(selector.value);
    const subtotal = precioBase * cantidad;

    carrito.push({ id, nombre, cantidad, subtotal });
    renderCarrito();
    swal("Agregado", nombre + " se añadió al carrito", "success");
}

function renderCarrito() {
    const lista = document.getElementById('lista-carrito');
    const totalTxt = document.getElementById('total-precio');
    const btn = document.getElementById('btn-comprar');
    lista.innerHTML = '';
    let total = 0;

    if(carrito.length === 0) {
        lista.innerHTML = '<li class="list-group-item text-center text-muted py-4">Tu carrito está vacío</li>';
        btn.disabled = true;
    } else {
        btn.disabled = false;
        carrito.forEach((item, index) => {
            total += item.subtotal;
            lista.innerHTML += `
                <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-0 small">
                    <div>
                        <span class="fw-bold d-block">${item.nombre}</span>
                        <span class="text-muted">${item.cantidad}kg</span>
                    </div>
                    <div class="text-end">
                        <span class="d-block fw-bold">$${item.subtotal.toFixed(2)}</span>
                        <button onclick="eliminarItem(${index})" class="btn btn-link btn-sm text-danger p-0 border-0"><i class="bi bi-trash"></i></button>
                    </div>
                </li>`;
        });
    }
    totalTxt.innerText = `$${total.toFixed(2)}`;
}

function eliminarItem(index) {
    carrito.splice(index, 1);
    renderCarrito();
}

function confirmarCompra() {
    if (carrito.length === 0) return;

    let totalEnvio = carrito.reduce((sum, item) => sum + item.subtotal, 0);

    swal({
        title: "¿Enviar pedido?",
        text: "Total a pagar: $" + totalEnvio.toFixed(2),
        icon: "info",
        buttons: ["Cancelar", "¡Pedir ya!"],
    }).then((ok) => {
        if (ok) {
            fetch('procesar_pedido.php', {
                method: 'POST',
                body: JSON.stringify({ 
                    carrito: carrito,
                    total: totalEnvio 
                }),
                headers: { 'Content-Type': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'ok') {
                    swal("¡Éxito!", "Pedido recibido. El administrador ya puede verlo.", "success")
                    .then(() => {
                        window.location.reload(); 
                    });
                } else {
                    swal("Error", "No se pudo procesar: " + data.msg, "error");
                }
            })
            .catch(err => {
                swal("Error", "No se pudo conectar con el servidor", "error");
            });
        }
    });
}
</script>
</body>
</html>