<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != 'admin') header("Location: login.php");

// LÓGICA DE COMPRA (TRANSACCIÓN)
if (isset($_POST['comprar'])) {
    $id_item = $_POST['id_item'];
    $cantidad = $_POST['cantidad'];
    $id_usuario = $_SESSION['user_id']; 
    
    $mysqli->begin_transaction();
    try {
        // Insertamos la compra vinculando al usuario logueado
        $stmt = $mysqli->prepare("INSERT INTO compras (proveedor, id_usuario, total) VALUES ('Proveedor General', ?, 0)");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $id_compra = $mysqli->insert_id;

        // Insertar detalle 
        $mysqli->query("INSERT INTO compras_det (id_compra, id_item, cantidad, costo_unitario) VALUES ($id_compra, $id_item, $cantidad, 0)");
        
        // ACTUALIZAR STOCK
        $mysqli->query("UPDATE existencias SET cantidad = cantidad + $cantidad WHERE id_item = $id_item");
        
        $mysqli->commit();
        echo "<script>alert('Stock actualizado correctamente');</script>";
    } catch (Exception $e) {
        $mysqli->rollback();
        echo "<script>alert('Error en la transacción: " . $e->getMessage() . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compras | Admin Juice Bar</title> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="page-admin"> 
    <div class="login-wrapper"> 
        <div class="login-card subpage-card">
            <header class="login-header subpage-header">
                <i class="fa-solid fa-cart-flatbed"></i> 
                <h1>Compras</h1>
                <p>Registrar entrada de mercancía (Surtir).</p>
            </header>
            <div class="subpage-content-placeholder" style="padding: 2rem;">
                <form method="POST">
                    <div class="input-group">
                        <label>Seleccionar Producto</label>
                        <select name="id_item" style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd;">
                            <?php
                            $items = $mysqli->query("SELECT id, nombre FROM items WHERE activo=1");
                            while($it = $items->fetch_assoc()) {
                                echo "<option value='".$it['id']."'>".$it['nombre']."</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="input-group">
                        <label>Cantidad a Agregar</label>
                        <input type="number" name="cantidad" min="1" required placeholder="Ej. 50">
                    </div>
                    <button type="submit" name="comprar" class="login-btn">Registrar Entrada</button>
                </form>
            </div>
            <div class="subpage-footer">
                <a href="admin_dashboard.php" class="back-to-menu-btn">
                    <i class="fa-solid fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>
</body>
</html>