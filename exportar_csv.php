<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != 'admin') exit;

$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : 'inventario';
$fecha_ini = isset($_GET['fecha_ini']) ? $_GET['fecha_ini'] : '';
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : '';
$sql_ini = $fecha_ini . " 00:00:00";
$sql_fin = $fecha_fin . " 23:59:59";

// Filtros Inventario
$q_inventario = isset($_GET['q']) ? $_GET['q'] : '';
$solo_activos = isset($_GET['solo_activos']) ? 1 : 0;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=reporte_' . $tipo . '_' . date('Ymd_His') . '.csv');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); 

// Aqui se uso ; en vez dde coma como se solicitaba porque el excel esta en español
$separador = ";";

if ($tipo == 'inventario') {
    fputcsv($output, array('Codigo', 'Nombre', 'Precio', 'Existencia', 'Estado'), $separador);
    
    $where = " WHERE 1=1 ";
    if($solo_activos) $where .= " AND i.activo = 1 ";
    if($q_inventario) {
        $q = $mysqli->real_escape_string($q_inventario);
        $where .= " AND (i.codigo LIKE '%$q%' OR i.nombre LIKE '%$q%') ";
    }

    $sql = "SELECT i.codigo, i.nombre, i.precio, IFNULL(e.cantidad, 0) as cantidad, i.activo 
            FROM items i LEFT JOIN existencias e ON i.id = e.id_item $where";
    $res = $mysqli->query($sql);
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, array($row['codigo'], $row['nombre'], $row['precio'], $row['cantidad'], $row['activo']?'ACTIVO':'INACTIVO'), $separador);
    }

} elseif ($tipo == 'ventas') {
    fputcsv($output, array('Folio', 'Fecha', 'Cajero', 'Subtotal', 'IVA', 'Total'), $separador);
    $sql = "SELECT v.*, u.nombre as cajero FROM ventas v JOIN usuarios u ON v.id_usuario = u.id WHERE v.fecha BETWEEN '$sql_ini' AND '$sql_fin'";
    $res = $mysqli->query($sql);
    while ($row = $res->fetch_assoc()) {
        $sub = $row['total'] / 1.16;
        $iva = $row['total'] - $sub;
        fputcsv($output, array($row['folio'], $row['fecha'], $row['cajero'], number_format($sub,2), number_format($iva,2), number_format($row['total'],2)), $separador);
    }

} elseif ($tipo == 'ventas_detalle') {
    fputcsv($output, array('Fecha', 'Folio', 'Codigo', 'Nombre', 'Cantidad', 'Precio Unit', 'Importe'), $separador);
    $sql = "SELECT v.fecha, v.folio, i.codigo, i.nombre, vd.cantidad, vd.precio_unitario, vd.importe FROM ventas_det vd JOIN ventas v ON vd.id_venta = v.id JOIN items i ON vd.id_item = i.id WHERE v.fecha BETWEEN '$sql_ini' AND '$sql_fin'";
    $res = $mysqli->query($sql);
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, array($row['fecha'], $row['folio'], $row['codigo'], $row['nombre'], $row['cantidad'], $row['precio_unitario'], $row['importe']), $separador);
    }

} elseif ($tipo == 'compras') {
    fputcsv($output, array('Folio', 'Fecha', 'Proveedor', 'Total'), $separador);
    $sql = "SELECT * FROM compras WHERE fecha BETWEEN '$sql_ini' AND '$sql_fin'";
    $res = $mysqli->query($sql);
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, array('C-'.$row['id'], $row['fecha'], $row['proveedor'], $row['total']), $separador);
    }

} elseif ($tipo == 'devoluciones') {
    fputcsv($output, array('Fecha', 'Folio Venta', 'Codigo', 'Nombre', 'Cantidad Devuelta', 'Motivo'), $separador);
    $sql = "SELECT d.fecha, v.folio, i.codigo, i.nombre, dd.cantidad, d.motivo FROM devoluciones_det dd JOIN devoluciones d ON dd.id_devolucion = d.id JOIN ventas v ON d.id_venta = v.id JOIN items i ON dd.id_item = i.id WHERE d.fecha BETWEEN '$sql_ini' AND '$sql_fin'";
    $res = $mysqli->query($sql);
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, array($row['fecha'], $row['folio'], $row['codigo'], $row['nombre'], $row['cantidad'], $row['motivo']), $separador);
    }
}

fclose($output);
exit;
?>