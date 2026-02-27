<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != 'admin') {
    header("Location: login.php");
    exit;
}

$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : 'inventario';
$fecha_ini = isset($_GET['fecha_ini']) ? $_GET['fecha_ini'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// Variables para filtros de inventario
$q_inventario = isset($_GET['q']) ? $_GET['q'] : '';
$solo_activos = isset($_GET['solo_activos']) ? 1 : 0;

$sql_ini = $fecha_ini . " 00:00:00";
$sql_fin = $fecha_fin . " 23:59:59";
//Abajo estara el style aqui mismo del reporte
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    
    <title>Reportes | Los Focojugos</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; padding: 20px; color: #333; font-size: 12px; }
        .no-print { background: #f4f4f4; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; color: white; }
        .btn-primary { background: #FF5E3A; }
        .btn-success { background: #00A968; }
        .btn-dark { background: #333; }
        .report-header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; display: block; }
        .report-header h2 { margin: 0; text-transform: uppercase; padding-top: 10px; }
        .meta-info { font-size: 10px; color: #666; display: flex; justify-content: space-between; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #eee; text-align: left; padding: 6px; border-bottom: 2px solid #999; font-weight: bold; }
        td { padding: 6px; border-bottom: 1px solid #eee; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .text-right { text-align: right; }
        .footer { margin-top: 30px; border-top: 1px solid #333; padding-top: 10px; font-size: 10px; display: flex; justify-content: space-between; }
        @media print { .no-print { display: none !important; } body { padding: 0; margin: 0; } @page { margin: 1cm; size: A4; } }
    </style>
</head>
<body>

    <div class="no-print">
        <a href="admin_dashboard.php" class="btn btn-dark">⬅ Volver</a>
        <form method="GET" style="display:flex; gap:10px; align-items:center;">
            <select name="tipo" style="padding: 8px;" onchange="this.form.submit()">
                <option value="inventario" <?php if($tipo=='inventario') echo 'selected'; ?>>1. Inventario Actual</option>
                <option value="ventas" <?php if($tipo=='ventas') echo 'selected'; ?>>2. Ventas (Encabezados)</option>
                <option value="ventas_detalle" <?php if($tipo=='ventas_detalle') echo 'selected'; ?>>3. Detalle de Ventas</option>
                <option value="compras" <?php if($tipo=='compras') echo 'selected'; ?>>4. Compras</option>
                <option value="devoluciones" <?php if($tipo=='devoluciones') echo 'selected'; ?>>5. Devoluciones</option>
            </select>
            
            <?php if($tipo == 'inventario'): ?>
                <input type="text" name="q" placeholder="Código o Nombre" value="<?php echo htmlspecialchars($q_inventario); ?>" style="padding:8px;">
                <label><input type="checkbox" name="solo_activos" value="1" <?php if($solo_activos) echo 'checked'; ?>> Solo Activos</label>
            <?php else: ?>
                <input type="date" name="fecha_ini" value="<?php echo $fecha_ini; ?>" required>
                <input type="date" name="fecha_fin" value="<?php echo $fecha_fin; ?>" required>
            <?php endif; ?>
            
            <button type="submit" class="btn btn-primary">Generar</button>
        </form>
        <a href="exportar_csv.php?tipo=<?php echo $tipo; ?>&fecha_ini=<?php echo $fecha_ini; ?>&fecha_fin=<?php echo $fecha_fin; ?>&q=<?php echo $q_inventario; ?>&solo_activos=<?php echo $solo_activos; ?>" class="btn btn-success">CSV</a>
        <button onclick="window.print()" class="btn btn-dark">🖨</button>
    </div>

    <div class="report-header">
        <div style="float:left; width: 120px;">
            <img src="imagenes/logo.png" alt="Logo" style="width: 100%; height: auto;">
        </div>
        <h2><?php echo strtoupper(str_replace('_', ' ', $tipo)); ?></h2>
        <div style="clear:both;"></div>
        <div class="meta-info">
            <span>Negocio: LOS FOCOJUGOS</span>
            <span>Generado: <?php echo date('Y-m-d H:i'); ?></span>
            <?php if($tipo != 'inventario'): ?>
                <span>Rango: <?php echo $fecha_ini; ?> al <?php echo $fecha_fin; ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if($tipo == 'inventario'): ?>
        <table>
            <thead><tr><th>Código</th><th>Nombre</th><th class="text-right">Precio</th><th class="text-right">Existencia</th><th>Estado</th></tr></thead>
            <tbody>
                <?php
                // Construccion de filtros obligatorios
                $where = " WHERE 1=1 ";
                if($solo_activos) $where .= " AND i.activo = 1 ";
                if($q_inventario) {
                    $q = $mysqli->real_escape_string($q_inventario);
                    $where .= " AND (i.codigo LIKE '%$q%' OR i.nombre LIKE '%$q%') ";
                }

                $sql = "SELECT i.codigo, i.nombre, i.precio, i.activo, IFNULL(e.cantidad, 0) as cantidad 
                        FROM items i LEFT JOIN existencias e ON i.id = e.id_item $where";
                $res = $mysqli->query($sql);
                $suma_stock = 0;
                $total_prod = 0;
                while($row = $res->fetch_assoc()): 
                    $suma_stock += $row['cantidad'];
                    $total_prod++;
                ?>
                <tr>
                    <td><?php echo $row['codigo']; ?></td>
                    <td><?php echo $row['nombre']; ?></td>
                    <td class="text-right"><?php echo number_format($row['precio'], 2); ?></td>
                    <td class="text-right"><?php echo $row['cantidad']; ?></td>
                    <td><?php echo $row['activo'] ? 'ACTIVO' : 'INACTIVO'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr style="background:#ddd; font-weight:bold;">
                    <td colspan="3" class="text-right">TOTAL PRODUCTOS: <?php echo $total_prod; ?> | SUMA EXISTENCIAS:</td>
                    <td class="text-right"><?php echo $suma_stock; ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

    <?php elseif($tipo == 'ventas'): ?>
        <table>
            <thead><tr><th>Folio</th><th>Fecha/hora</th><th>Cajero</th><th class="text-right">Subtotal</th><th class="text-right">IVA (16%)</th><th class="text-right">Total</th></tr></thead>
            <tbody>
                <?php
                $sql = "SELECT v.*, u.nombre as cajero FROM ventas v JOIN usuarios u ON v.id_usuario = u.id WHERE v.fecha BETWEEN '$sql_ini' AND '$sql_fin'";
                $res = $mysqli->query($sql);
                $total_global = 0;
                $num_tickets = 0;
                while($row = $res->fetch_assoc()): 
                    $sub = $row['total'] / 1.16;
                    $iva = $row['total'] - $sub;
                    $total_global += $row['total'];
                    $num_tickets++;
                ?>
                <tr>
                    <td><?php echo $row['folio']; ?></td>
                    <td><?php echo $row['fecha']; ?></td>
                    <td><?php echo $row['cajero']; ?></td>
                    <td class="text-right"><?php echo number_format($sub, 2); ?></td>
                    <td class="text-right"><?php echo number_format($iva, 2); ?></td>
                    <td class="text-right"><?php echo number_format($row['total'], 2); ?></td>
                </tr>
                <?php endwhile; 
                $promedio = ($num_tickets > 0) ? $total_global / $num_tickets : 0;
                ?>
            </tbody>
            <tfoot>
                <tr style="background:#ddd; font-weight:bold;">
                    <td colspan="3" class="text-right">Tickets: <?php echo $num_tickets; ?> | Promedio: $<?php echo number_format($promedio, 2); ?></td>
                    <td colspan="2" class="text-right">TOTAL FACTURADO:</td>
                    <td class="text-right">$<?php echo number_format($total_global, 2); ?></td>
                </tr>
            </tfoot>
        </table>

    <?php elseif($tipo == 'ventas_detalle'): ?>
        <table>
            <thead><tr><th>Fecha</th><th>Folio</th><th>Código</th><th>Nombre</th><th class="text-right">Cant.</th><th class="text-right">P. Unit</th><th class="text-right">Importe</th></tr></thead>
            <tbody>
                <?php
                $sql = "SELECT v.fecha, v.folio, i.codigo, i.nombre, vd.cantidad, vd.precio_unitario, vd.importe 
                        FROM ventas_det vd JOIN ventas v ON vd.id_venta = v.id JOIN items i ON vd.id_item = i.id 
                        WHERE v.fecha BETWEEN '$sql_ini' AND '$sql_fin'";
                $res = $mysqli->query($sql);
                $total_unidades = 0; $total_importe = 0;
                while($row = $res->fetch_assoc()): 
                    $total_unidades += $row['cantidad'];
                    $total_importe += $row['importe'];
                ?>
                <tr>
                    <td><?php echo $row['fecha']; ?></td>
                    <td><?php echo $row['folio']; ?></td>
                    <td><?php echo $row['codigo']; ?></td>
                    <td><?php echo $row['nombre']; ?></td>
                    <td class="text-right"><?php echo $row['cantidad']; ?></td>
                    <td class="text-right"><?php echo number_format($row['precio_unitario'], 2); ?></td>
                    <td class="text-right"><?php echo number_format($row['importe'], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr style="background:#ddd; font-weight:bold;"><td colspan="4" class="text-right">TOTALES:</td><td class="text-right"><?php echo $total_unidades; ?></td><td></td><td class="text-right">$<?php echo number_format($total_importe, 2); ?></td></tr>
            </tfoot>
        </table>

    <?php elseif($tipo == 'compras'): ?>
        <table>
            <thead><tr><th>Folio</th><th>Fecha</th><th>Proveedor</th><th class="text-right">Total</th></tr></thead>
            <tbody>
                <?php
                $sql = "SELECT * FROM compras WHERE fecha BETWEEN '$sql_ini' AND '$sql_fin'";
                $res = $mysqli->query($sql);
                $total_compras = 0;
                while($row = $res->fetch_assoc()): 
                    $total_compras += $row['total'];
                ?>
                <tr>
                    <td>C-<?php echo $row['id']; ?></td>
                    <td><?php echo $row['fecha']; ?></td>
                    <td><?php echo $row['proveedor']; ?></td>
                    <td class="text-right">$<?php echo number_format($row['total'], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr style="background:#ddd; font-weight:bold;"><td colspan="3" class="text-right">TOTAL COMPRAS:</td><td class="text-right">$<?php echo number_format($total_compras, 2); ?></td></tr>
            </tfoot>
        </table>

    <?php elseif($tipo == 'devoluciones'): ?>
        <table>
            <thead><tr><th>Fecha</th><th>Folio Venta</th><th>Código</th><th>Nombre</th><th class="text-right">Cant. Dev.</th><th>Motivo</th></tr></thead>
            <tbody>
                <?php
                $sql = "SELECT d.fecha, v.folio, i.codigo, i.nombre, dd.cantidad, d.motivo
                        FROM devoluciones_det dd
                        JOIN devoluciones d ON dd.id_devolucion = d.id
                        JOIN ventas v ON d.id_venta = v.id
                        JOIN items i ON dd.id_item = i.id
                        WHERE d.fecha BETWEEN '$sql_ini' AND '$sql_fin'";
                $res = $mysqli->query($sql);
                $total_dev = 0;
                while($row = $res->fetch_assoc()): 
                    $total_dev += $row['cantidad'];
                ?>
                <tr>
                    <td><?php echo $row['fecha']; ?></td>
                    <td><?php echo $row['folio']; ?></td>
                    <td><?php echo $row['codigo']; ?></td>
                    <td><?php echo $row['nombre']; ?></td>
                    <td class="text-right"><?php echo $row['cantidad']; ?></td>
                    <td><?php echo $row['motivo']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr style="background:#ddd; font-weight:bold;"><td colspan="4" class="text-right">TOTAL UND. DEVUELTAS:</td><td class="text-right"><?php echo $total_dev; ?></td><td></td></tr>
            </tfoot>
        </table>
    <?php endif; ?>

    <div class="footer">
        <span>Responsable: <?php echo $_SESSION['user_name']; ?></span>
        <span>__________________________<br>Firma</span>
        <span>Página 1</span> 
    </div>
</body>
</html>