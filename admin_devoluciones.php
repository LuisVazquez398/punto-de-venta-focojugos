<?php
session_start();
include 'db.php';

// SEGURIDAD: Permitimos acceso a Admin Y Cajero
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// LÓGICA INTELIGENTE PARA EL BOTÓN VOLVER
$ruta_volver = ($_SESSION['user_rol'] == 'admin') ? 'admin_dashboard.php' : 'pos.php';
$texto_volver = ($_SESSION['user_rol'] == 'admin') ? 'Volver al Dashboard' : 'Volver a Caja';

$mensaje = "";
$tipo_mensaje = ""; 
$venta_encontrada = null;
$detalles_venta = [];

// 1. BUSCAR VENTA
if (isset($_POST['buscar_folio'])) {
    $folio = trim($_POST['folio_buscar']);
    
    // Buscar ID de venta por folio o ID directo
    $stmt = $mysqli->prepare("SELECT id, folio, fecha, total FROM ventas WHERE id = ? OR folio = ?");
    $stmt->bind_param("is", $folio, $folio);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($venta_encontrada = $res->fetch_assoc()) {
        $id_venta = $venta_encontrada['id'];
        
        // Consulta para saber qué se vendió y qué se ha devuelto ya
        $query_det = "
            SELECT 
                vd.id_item, 
                i.nombre, 
                vd.cantidad as cant_comprada, 
                vd.precio_unitario,
                IFNULL((SELECT SUM(dd.cantidad) 
                        FROM devoluciones_det dd 
                        JOIN devoluciones d ON dd.id_devolucion = d.id 
                        WHERE d.id_venta = $id_venta AND dd.id_item = vd.id_item), 0) as cant_devuelta_previa
            FROM ventas_det vd
            JOIN items i ON vd.id_item = i.id
            WHERE vd.id_venta = $id_venta
        ";
        $res_det = $mysqli->query($query_det);
        
        while($row = $res_det->fetch_assoc()){
            // Solo mostramos items que todavía se puedan devolver
            if (($row['cant_comprada'] - $row['cant_devuelta_previa']) > 0) {
                $detalles_venta[] = $row;
            }
        }
        
        if(empty($detalles_venta)) {
            $mensaje = "Esta venta ya fue devuelta en su totalidad.";
            $tipo_mensaje = "error";
            $venta_encontrada = null; 
        }
    } else {
        $mensaje = "Venta no encontrada (Verifica el Folio o ID).";
        $tipo_mensaje = "error";
    }
}

// 2. PROCESAR DEVOLUCION
if (isset($_POST['confirmar_devolucion'])) {
    $id_venta = $_POST['id_venta'];
    $motivo = $_POST['motivo'];
    $items_devolver = $_POST['devolver']; 
    
    // VALIDACION: Verificar que al menos un producto tenga cantidad > 0
    $hay_items = false;
    foreach ($items_devolver as $cant) {
        if ((int)$cant > 0) $hay_items = true;
    }

    if (!$hay_items) {
        $mensaje = "Error: Debes ingresar una cantidad mayor a 0 en al menos un producto.";
        $tipo_mensaje = "error";
    } else {
        $mysqli->begin_transaction();
        try {
            $total_dev = 0;
            
            // Insertar Encabezado Devolucion
            $stmt = $mysqli->prepare("INSERT INTO devoluciones (id_venta, motivo, total_devolucion) VALUES (?, ?, 0)");
            $stmt->bind_param("is", $id_venta, $motivo);
            if (!$stmt->execute()) throw new Exception("Error al crear devolución: " . $stmt->error);
            $id_devolucion = $mysqli->insert_id;
            
            foreach ($items_devolver as $id_item => $cantidad) {
                $cantidad = (int)$cantidad;
                if ($cantidad > 0) {
                    $q_precio = $mysqli->query("SELECT precio_unitario FROM ventas_det WHERE id_venta = $id_venta AND id_item = $id_item");
                    $row_precio = $q_precio->fetch_assoc();
                    $importe = $cantidad * $row_precio['precio_unitario'];
                    $total_dev += $importe;
                    
                    // Insertar Detalles
                    $res_ins = $mysqli->query("INSERT INTO devoluciones_det (id_devolucion, id_item, cantidad, importe) 
                                               VALUES ($id_devolucion, $id_item, $cantidad, $importe)");
                    if (!$res_ins) throw new Exception("Error al guardar detalle: " . $mysqli->error);
                    
                    // Suma a existenciass
                    $res_upd = $mysqli->query("UPDATE existencias SET cantidad = cantidad + $cantidad WHERE id_item = $id_item");
                    if (!$res_upd) throw new Exception("Error al actualizar inventario: " . $mysqli->error);
                }
            }
            
            // Actualizar total devolución
            $mysqli->query("UPDATE devoluciones SET total_devolucion = $total_dev WHERE id = $id_devolucion");
            
            $mysqli->commit();
            echo "<script>alert('Devolución procesada. El stock ha sido actualizado.'); window.location='admin_devoluciones.php';</script>";
            exit;
            
        } catch (Exception $e) {
            $mysqli->rollback();
            $mensaje = "Error crítico: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Devoluciones | Admin Juice Bar</title> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    </style>
</head>
<body class="page-admin"> 
    <div class="login-wrapper"> 
        <div class="login-card subpage-card">
            <header class="login-header subpage-header">
                <i class="fa-solid fa-arrow-rotate-left"></i> 
                <h1>Devoluciones</h1>
                <p>Buscar venta y procesar retorno de mercancía.</p>
            </header>

            <div class="subpage-content-placeholder" style="padding: 2rem;">
                
                <form method="POST" style="margin-bottom: 2rem; display:flex; gap:10px;">
                    <input type="text" name="folio_buscar" placeholder="Escanea o escribe el Folio / ID (Ej: 1)" 
                           required style="flex-grow:1; padding:10px; border-radius:10px; border:1px solid #ccc;">
                    <button type="submit" name="buscar_folio" class="login-btn" style="width:auto; margin:0;">Buscar</button>
                </form>
                
                <?php if($mensaje): ?>
                    <div class="alert <?php echo ($tipo_mensaje == 'error') ? 'alert-error' : 'alert-success'; ?>">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>

                <?php if($venta_encontrada && !empty($detalles_venta)): ?>
                    <div style="background:#fff; padding:20px; border-radius:10px; border:2px solid #eee; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
                        <h3 style="margin-top:0; color:var(--color-primary);">
                            Venta #<?php echo $venta_encontrada['id']; ?> 
                            <small style="color:#666; font-size:0.6em;">(<?php echo $venta_encontrada['folio']; ?>)</small>
                        </h3>
                        <p><strong>Fecha:</strong> <?php echo $venta_encontrada['fecha']; ?> | <strong>Total Original:</strong> $<?php echo $venta_encontrada['total']; ?></p>
                        
                        <form method="POST">
                            <input type="hidden" name="id_venta" value="<?php echo $venta_encontrada['id']; ?>">
                            
                            <table style="width:100%; border-collapse:collapse; margin-top:15px;">
                                <thead>
                                    <tr style="background:#f4f4f4; text-align:left;">
                                        <th style="padding:10px; border-radius: 8px 0 0 8px;">Producto</th>
                                        <th style="padding:10px;">Precio</th>
                                        <th style="padding:10px; text-align:center;">Comprado</th>
                                        <th style="padding:10px; text-align:center;">Ya Devuelto</th>
                                        <th style="padding:10px; border-radius: 0 8px 8px 0;">Cant. a Devolver</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($detalles_venta as $item): 
                                        $max_devolver = $item['cant_comprada'] - $item['cant_devuelta_previa'];
                                    ?>
                                    <tr style="border-bottom:1px solid #eee;">
                                        <td style="padding:10px; font-weight:500;"><?php echo $item['nombre']; ?></td>
                                        <td style="padding:10px;">$<?php echo $item['precio_unitario']; ?></td>
                                        <td style="padding:10px; text-align:center;"><?php echo $item['cant_comprada']; ?></td>
                                        <td style="padding:10px; text-align:center; color:#888;"><?php echo $item['cant_devuelta_previa']; ?></td>
                                        <td style="padding:10px;">
                                            <input type="number" name="devolver[<?php echo $item['id_item']; ?>]" 
                                                   value="0" min="0" max="<?php echo $max_devolver; ?>" 
                                                   style="width:80px; padding:8px; border:2px solid #ddd; border-radius:8px; text-align:center; font-weight:bold;"
                                                   onfocus="this.select();">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <div style="margin-top:20px;">
                                <label style="font-weight:bold; display:block; margin-bottom:5px;">Motivo de Devolución (Obligatorio):</label>
                                <textarea name="motivo" required placeholder="Ej: Producto dañado, cliente insatisfecho..." 
                                          style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-family:inherit;"></textarea>
                            </div>
                            
                            <button type="submit" name="confirmar_devolucion" class="login-btn" 
                                    style="background:#d9534f; margin-top:20px;"
                                    onclick="return confirm('¿Estás seguro? Esta acción aumentará el inventario.');">
                                <i class="fa-solid fa-check"></i> Confirmar Devolución
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

            </div>
            
            <div class="subpage-footer">
                <a href="<?php echo $ruta_volver; ?>" class="back-to-menu-btn">
                    <i class="fa-solid fa-arrow-left"></i> <?php echo $texto_volver; ?>
                </a>
            </div>
        </div>
    </div>
</body>
</html>