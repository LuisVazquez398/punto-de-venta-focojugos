<?php
session_start();
include 'db.php';

// Validar folio
if (!isset($_GET['folio'])) die("Folio no especificado");
$folio = trim($_GET['folio']);

// Buscar
$busqueda_id = 0;
$busqueda_folio = $folio;
if (is_numeric($folio)) {
    $busqueda_id = $folio;
}

// BACKEND: Obtener Encabezado
$stmt = $mysqli->prepare("
    SELECT v.*, u.nombre as cajero 
    FROM ventas v 
    LEFT JOIN usuarios u ON v.id_usuario = u.id 
    WHERE v.id = ? OR v.folio = ?
");
$stmt->bind_param("is", $busqueda_id, $busqueda_folio);
$stmt->execute();
$venta = $stmt->get_result()->fetch_assoc();

if (!$venta) die("Venta no encontrada");

// Obtener Líneas (Detalles)
$stmt_det = $mysqli->prepare("
    SELECT vd.cantidad, i.nombre as descripcion, vd.precio_unitario, vd.importe 
    FROM ventas_det vd 
    JOIN items i ON vd.id_item = i.id 
    WHERE id_venta = ?
");
$stmt_det->bind_param("i", $venta['id']);
$stmt_det->execute();
$detalles = $stmt_det->get_result();

// Calculos Financieros
$total = $venta['total'];
$subtotal = $total / 1.16;
$iva = $total - $subtotal;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?php echo $venta['folio']; ?></title>
    <style>
        /* FRONTEND: Configuracion para la impresion */
        @page {
            size: 80mm auto; 
            margin: 0mm;     
        }
        body {
            font-family: 'Courier New', Courier, monospace; 
            font-size: 12px;
            color: #000;
            background: #fff;
            width: 72mm; 
            margin: 2mm auto;
            text-transform: uppercase;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .left { text-align: left; }
        
        .logo-img {
            max-width: 220px; 
            display: block;
            margin: 0 auto 5px auto;
            filter: grayscale(100%) contrast(120%); 
        }

        .solid-line {
            border-top: 1px solid #000; 
            margin: 5px 0;
            width: 100%;
        }

        /* Tabla */
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }

        .truncate {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 45mm; 
            display: inline-block;
        }

        @media print {
            .no-print { display: none !important; }
        }
        .no-print { margin-top: 20px; text-align: center; border-top: 2px dashed #000; padding-top: 10px; }
        .btn-ticket { padding: 10px; background: #000; color: #fff; text-decoration: none; font-family: sans-serif; cursor: pointer; }
    </style>
</head>
<body>

    <div class="center">
        <img src="imagenes/logo.png" alt="Logo" class="logo-img">
        
        <div style="font-weight: bold; font-size: 14px; margin-bottom: 2px;">UPSIN - LOS FOCOJUGOS</div>
        <div>RFC: FOCO-230912-ABC</div>
        <div>AV. SIEMPRE VIVA 123, MAZATLÁN, SIN</div>
        <div>TEL: 555-123-4567</div>
    </div>

    <br>

    <div class="left">
        <strong>FOLIO: <?php echo $venta['folio']; ?></strong><br>
        FECHA: <?php echo date("Y-m-d H:i", strtotime($venta['fecha'])); ?><br> CAJERO: <?php echo $venta['cajero'] ? substr($venta['cajero'], 0, 20) : 'GENERAL'; ?>
    </div>

    <div class="solid-line"></div>

    <table>
        <?php while($row = $detalles->fetch_assoc()): ?>
        <tr>
            <td class="left" colspan="2">
                <?php echo $row['cantidad']; ?> x 
                <span class="truncate"><?php echo $row['descripcion']; ?></span>
            </td>
        </tr>
        <tr>
            <td class="right" style="font-size: 11px; color: #333;">
                Unit: $<?php echo number_format($row['precio_unitario'], 2); ?>
            </td>
            <td class="right" style="font-weight: bold;">
                $<?php echo number_format($row['importe'], 2); ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>

    <div class="solid-line"></div>

    <table style="margin-top: 5px;">
        <tr>
            <td class="right">SUBTOTAL:</td>
            <td class="right" style="width: 35%;">$<?php echo number_format($subtotal, 2); ?></td>
        </tr>
        <tr>
            <td class="right">IVA (16%):</td>
            <td class="right">$<?php echo number_format($iva, 2); ?></td>
        </tr>
        <tr>
            <td class="right" style="font-size: 16px; font-weight: bold;">TOTAL:</td>
            <td class="right" style="font-size: 16px; font-weight: bold;">$<?php echo number_format($total, 2); ?></td>
        </tr>
    </table>

    <br>

    <div class="center">
        <div style="font-weight: bold; margin-bottom: 5px;">¡GRACIAS POR SU COMPRA!</div>
        <div style="font-size: 10px;">CAMBIOS SOLO CON TICKET (3 DÍAS)</div>
        <div style="font-size: 10px; margin-top: 5px;">PRECIOS CON IVA INCLUIDO</div>
    </div>

    <div class="no-print">
        <p>Vista previa del ticket (80mm)</p>
        <button onclick="window.print();" class="btn-ticket">🖨 REIMPRIMIR</button>
        <a href="pos.php" class="btn-ticket" style="background: #333;">⬅ VOLVER A CAJA</a>
    </div>

    <script>
        window.onload = function() {
            // Lanzar impresión automáticamente
            window.print();
            
            // Retorno automático a Venta 
            // Espera 1 segundo después de abrir el diálogo
            setTimeout(function() {
                window.location.href = 'pos.php';
            }, 1000); 
        }
    </script>

</body>
</html>