<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Admin Juice Bar</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="page-admin"> 
    <div class="login-wrapper"> 
        <div class="login-card admin-card">
            <header class="login-header">
                <i class="fa-solid fa-screwdriver-wrench"></i>
                <h1>Admin Dashboard</h1>
                <p>Hola, <?php echo $_SESSION['user_name']; ?></p>
            </header>
            <div class="admin-menu-content">
                <div class="admin-button-grid">
                    <a href="admin_inventario.php" class="admin-menu-btn">
                        <i class="fa-solid fa-boxes-stacked"></i>
                        <span>Inventario</span>
                    </a>
                    
                    <a href="admin_compras.php" class="admin-menu-btn">
                        <i class="fa-solid fa-cart-flatbed"></i>
                        <span>Compras</span>
                    </a>
                    
                    <a href="admin_devoluciones.php" class="admin-menu-btn">
                        <i class="fa-solid fa-arrow-rotate-left"></i>
                        <span>Devoluciones</span>
                    </a>

                    <a href="pos.php" class="admin-menu-btn" style="background-color: #fff3e0;">
                        <i class="fa-solid fa-cash-register" style="color: #ff9800;"></i>
                        <span>Ir a Caja</span>
                    </a>

                    <a href="admin_usuarios.php" class="admin-menu-btn">
                        <i class="fa-solid fa-users-gear"></i>
                        <span>Usuarios</span>
                    </a>

                    <a href="reportes.php" class="admin-menu-btn">
                        <i class="fa-solid fa-chart-line"></i>
                        <span>Reportes</span>
                    </a>
                </div>
                
                <a href="logout.php" class="admin-logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </div>
</body>
</html>