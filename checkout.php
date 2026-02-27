<?php
session_start();
include 'db.php';

// Validaciones 
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['carrito'])) {
    header("Location: pos.php?error=carrito_vacio");
    exit;
}

$id_usuario = $_SESSION['user_id'];
$carrito = $_SESSION['carrito'];
$total_venta = 0;

// Calcular total 
foreach ($carrito as $item) {
    $total_venta += $item['precio'] * $item['qty'];
}

$folio = "V-" . date('Ymd') . "-" . time(); 

// Transaccion
$mysqli->begin_transaction();

try {
    $stmt = $mysqli->prepare("INSERT INTO ventas (folio, id_usuario, total, fecha) VALUES (?, ?, ?, NOW())");
    if (!$stmt) throw new Exception("Error BD Ventas: " . $mysqli->error);
    
    $stmt->bind_param("sid", $folio, $id_usuario, $total_venta);
    if (!$stmt->execute()) throw new Exception("Error al guardar venta");
    
    $id_venta = $mysqli->insert_id;
    $stmt->close();

    // Procesar Detalles y Stock
    $stmt_check_stock = $mysqli->prepare("SELECT cantidad FROM existencias WHERE id_item = ? FOR UPDATE");
    $stmt_insert_det = $mysqli->prepare("INSERT INTO ventas_det (id_venta, id_item, cantidad, precio_unitario, importe) VALUES (?, ?, ?, ?, ?)");
    $stmt_update_stock = $mysqli->prepare("UPDATE existencias SET cantidad = cantidad - ? WHERE id_item = ?");

    foreach ($carrito as $id_item => $item) {
        $cantidad = $item['qty'];
        $precio = $item['precio'];
        $importe = $cantidad * $precio;

        //Verificar Stock
        $stmt_check_stock->bind_param("i", $id_item);
        $stmt_check_stock->execute();
        $res_stock = $stmt_check_stock->get_result();
        $row_stock = $res_stock->fetch_assoc();

        if (!$row_stock) {
            throw new Exception("El producto con ID $id_item no existe en inventario.");
        }
        if ($row_stock['cantidad'] < $cantidad) {
            throw new Exception("Stock insuficiente para: " . $item['nombre']);
        }

        // Insertar Detalle 
        $stmt_insert_det->bind_param("iiidd", $id_venta, $id_item, $cantidad, $precio, $importe);
        if (!$stmt_insert_det->execute()) {
            throw new Exception("Error al guardar detalle del producto.");
        }

        // Descontar Stock
        $stmt_update_stock->bind_param("di", $cantidad, $id_item);
        if (!$stmt_update_stock->execute()) {
            throw new Exception("Error al actualizar inventario.");
        }
    }

    // Confirmacioon
    $mysqli->commit();
    
    // Limpiar
    unset($_SESSION['carrito']);
    
    //  Redirigir
    header("Location: ticket.php?folio=" . $id_venta);
    exit;

} catch (Exception $e) {
    $mysqli->rollback();
    $error_msg = urlencode($e->getMessage());
    header("Location: pos.php?error=" . $error_msg);
    exit;
}
?>