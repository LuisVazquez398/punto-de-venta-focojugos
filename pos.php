<?php
session_start();
include 'db.php';

// Validar que esté logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Logica del carrito
if (isset($_POST['add_to_cart'])) {
    $id = $_POST['id'];
    $nombre = $_POST['nombre'];
    $precio = $_POST['precio'];
    
    if(isset($_SESSION['carrito'][$id])) {
        $_SESSION['carrito'][$id]['qty']++;
    } else {
        $_SESSION['carrito'][$id] = [
            'nombre' => $nombre,
            'precio' => $precio,
            'qty' => 1
        ];
    }
    $q_param = isset($_GET['q']) ? "?q=" . urlencode($_GET['q']) : "";
    header("Location: pos.php" . $q_param);
    exit;
}

// Logica de vaciar carrito
if (isset($_GET['clear'])) {
    $_SESSION['carrito'] = [];
    header("Location: pos.php");
    exit;
}

// Busqueda
$busqueda = "";
$sql_filtro = "";
if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $busqueda = trim($_GET['q']);
    $palabras = explode(' ', $busqueda);
    $condiciones = [];
    foreach ($palabras as $palabra) {
        if (!empty($palabra)) {
            $p = $mysqli->real_escape_string($palabra);
            $condiciones[] = "(i.nombre LIKE '%$p%' OR i.codigo LIKE '%$p%' OR i.descripcion LIKE '%$p%')";
        }
    }
    if (count($condiciones) > 0) {
        $sql_filtro = " AND " . implode(' AND ', $condiciones);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos | Los Focojugos</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="page-home">

    <aside class="left-sidebar">
        <button class="menu-toggle" aria-label="Toggle Menu"><i class="fa-solid fa-bars"></i></button>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="pos.php" class="active-link" title="Ventas / Caja"><i class="fa-solid fa-cash-register"></i></a></li>
                
                <li><a href="consultas.php" title="Verificador de Precios"><i class="fa-solid fa-magnifying-glass-chart"></i></a></li>

                <li><a href="admin_devoluciones.php" title="Devoluciones"><i class="fa-solid fa-arrow-rotate-left"></i></a></li>

                <?php if($_SESSION['user_rol'] == 'admin'): ?>
                    <li><a href="admin_dashboard.php" title="Panel Admin" style="color: var(--color-primary);"><i class="fa-solid fa-screwdriver-wrench"></i></a></li>
                <?php endif; ?>

                <li><a href="logout.php" title="Cerrar sesión"><i class="fa-solid fa-right-from-bracket"></i></a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <header class="main-header">
            <form action="pos.php" method="GET" class="search-form" style="display: flex; gap: 10px; width: 100%; align-items: center;">
                <input type="search" name="q" placeholder="Buscar producto..." value="<?php echo htmlspecialchars($busqueda); ?>" 
                       style="flex-grow: 1; padding: 0.8rem 1rem; border-radius: 20px; border: 1px solid #ddd; font-size: 1rem;" autocomplete="off">
                <button type="submit" style="background: var(--color-primary); color: white; width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; padding: 0; border: none; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <button id="openCartBtn" class="cart-toggle-btn" type="button" style="position: relative; top: auto; right: auto; background: none; border: none; font-size: 1.5rem; margin-left: 5px;"> 🛒 </button>
            </form>
        </header>

        <?php if(isset($_GET['error'])): ?>
            <div style="background-color: #ffebee; color: #c62828; border: 1px solid #ffcdd2; padding: 15px; margin-bottom: 20px; border-radius: 10px; text-align: center; font-weight: bold;">
                 <?php echo htmlspecialchars(urldecode($_GET['error'])); ?>
            </div>
        <?php endif; ?>

        <section class="product-grid" style="margin-top: 20px;">
            <?php
            $query = "SELECT i.id, i.nombre, i.precio, im.imagen 
                      FROM items i 
                      LEFT JOIN imagenes_item im ON i.id = im.id_item 
                      WHERE i.activo = 1" . $sql_filtro;
            
            $result = $mysqli->query($query);
            
            if($result && $result->num_rows > 0):
                while($prod = $result->fetch_assoc()):
                    if (!empty($prod['imagen'])) {
                        $imgData = base64_encode($prod['imagen']);
                        $src = 'data:image/jpeg;base64,' . $imgData;
                    } else {
                        $src = 'https://via.placeholder.com/150?text=Sin+Imagen';
                    }
            ?>
            <article class="product-item">
                <img src="<?php echo $src; ?>" alt="<?php echo $prod['nombre']; ?>">
                <h3><?php echo $prod['nombre']; ?></h3>
                <p class="price">$<?php echo number_format($prod['precio'], 2); ?></p>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?php echo $prod['id']; ?>">
                    <input type="hidden" name="nombre" value="<?php echo $prod['nombre']; ?>">
                    <input type="hidden" name="precio" value="<?php echo $prod['precio']; ?>">
                    <button type="submit" name="add_to_cart" class="add-btn">+</button>
                </form>
            </article>
            <?php 
                endwhile; 
            else:
                if(!empty($busqueda)) {
                    echo "<div style='grid-column: 1/-1; text-align: center; color: #666;'>";
                    echo "<p style='font-size: 1.2rem;'>No encontramos nada para: <strong>" . htmlspecialchars($busqueda) . "</strong></p>";
                    echo "<a href='pos.php' style='display:inline-block; margin-top:10px; color: var(--color-primary); font-weight:bold; text-decoration:none;'>Ver todo el menú</a>";
                    echo "</div>";
                } else {
                    echo "<p>No hay productos activos en el inventario.</p>";
                }
            endif;
            ?>
        </section>
    </main>

    <aside class="right-sidebar cart-summary" id="cart-sidebar">
        <div class="cart-header">
            <button id="closeCartBtn" class="cart-close-btn"> ✖ </button>
            <h2>Tu Pedido</h2>
        </div>

        <?php if(empty($_SESSION['carrito'])): ?>
            <div class="cart-empty-state">
                <p class="empty-cart-emoji">🥤</p> 
                <p>Tu carrito está vacío</p>
            </div>
        <?php else: ?>
            <div style="flex-grow: 1; overflow-y: auto;">
                <?php 
                $total = 0;
                foreach($_SESSION['carrito'] as $id => $item): 
                    $sub = $item['precio'] * $item['qty'];
                    $total += $sub;
                ?>
                <div style="display:flex; justify-content:space-between; margin-bottom:10px; padding:10px; background:#f9f9f9; border-radius:10px;">
                    <div>
                        <strong><?php echo $item['nombre']; ?></strong><br>
                        <small>$<?php echo $item['precio']; ?> x <?php echo $item['qty']; ?></small>
                    </div>
                    <div>$<?php echo number_format($sub, 2); ?></div>
                </div>
                <?php endforeach; ?>
                <a href="pos.php?clear=1" style="font-size:0.8rem; color:red; text-decoration:underline;">Vaciar Carrito</a>
            </div>
        <?php endif; ?>

        <div class="cart-footer">
            <div class="total-row">
                <p>Total</p>
                <p class="total-amount">$<?php echo isset($total) ? number_format($total, 2) : '0.00'; ?></p>
            </div>
            
            <form action="checkout.php" method="POST">
                <button type="submit" class="checkout-btn" onclick="return confirm('¿Confirmar venta y procesar cobro?');">
                    Pagar / Confirmar
                </button>
            </form>
        </div>
    </aside>

    <script>
        const openBtn = document.getElementById('openCartBtn');
        const closeBtn = document.getElementById('closeCartBtn');
        const cart = document.getElementById('cart-sidebar');

        if(openBtn){
            openBtn.addEventListener('click', (e) => {
                e.preventDefault(); 
                cart.classList.add('cart-open');
                document.body.style.overflow = 'hidden'; 
            });
        }

        if(closeBtn){
            closeBtn.addEventListener('click', () => {
                cart.classList.remove('cart-open');
                document.body.style.overflow = 'auto'; 
            });
        }
        
        <?php if(!empty($_SESSION['carrito'])): ?>
            if(cart) cart.classList.add('cart-open');
        <?php endif; ?>
    </script>
</body>
</html>