<?php
session_start();
include 'db.php';

// Permitir a cualquier usuario logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Configuración de volver 
$ruta_volver = ($_SESSION['user_rol'] == 'admin') ? 'admin_dashboard.php' : 'pos.php';
$texto_volver = ($_SESSION['user_rol'] == 'admin') ? 'Volver al Dashboard' : 'Volver a Caja';

// Busqueda
$filtro = "";
if (isset($_GET['q'])) {
    $q = $mysqli->real_escape_string($_GET['q']);
    $filtro = " WHERE i.codigo LIKE '%$q%' OR i.nombre LIKE '%$q%' OR i.descripcion LIKE '%$q%' ";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultas | Juice Bar</title> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="page-admin"> 
    <div class="login-wrapper"> 
        <div class="login-card subpage-card">
            <header class="login-header subpage-header" style="background: linear-gradient(90deg, #00A968 0%, #009688 100%);">
                <i class="fa-solid fa-magnifying-glass-chart"></i> 
                <h1>Verificador de Precios</h1>
                <p>Consulta de inventario y características del producto.</p>
            </header>

            <div class="subpage-content-placeholder" style="padding: 2rem;">
                
                <form method="GET" style="margin-bottom: 2rem; display:flex; gap:10px;">
                    <input type="text" name="q" placeholder="Buscar por Nombre, Código o Descripción..." 
                           value="<?php echo isset($_GET['q']) ? $_GET['q'] : ''; ?>"
                           style="flex-grow:1; padding:10px; border-radius:10px; border:1px solid #ccc;">
                    <button type="submit" class="login-btn" style="width:auto; margin:0; background-color: #00A968;">Buscar</button>
                </form>

                <div style="overflow-x:auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                        <thead>
                            <tr style="background: #333; color: white; text-align: left;">
                                <th style="padding: 10px;">Img</th>
                                <th style="padding: 10px;">Código</th>
                                <th style="padding: 10px;">Nombre / Descripción</th>
                                <th style="padding: 10px;">Precio</th>
                                <th style="padding: 10px;">Existencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT i.*, e.cantidad, im.imagen 
                                      FROM items i 
                                      LEFT JOIN existencias e ON i.id = e.id_item
                                      LEFT JOIN imagenes_item im ON i.id = im.id_item" . $filtro;
                            
                            $res = $mysqli->query($query);
                            
                            if($res->num_rows > 0):
                                while($row = $res->fetch_assoc()):
                                    $imgSrc = "";
                                    if (!empty($row['imagen'])) {
                                        $imgBase64 = base64_encode($row['imagen']);
                                        $imgSrc = "data:image/jpeg;base64," . $imgBase64;
                                    }
                            ?>
                            <tr style="border-bottom: 1px solid #ddd;">
                                <td style="padding: 10px;">
                                    <?php if($imgSrc): ?>
                                        <img src="<?php echo $imgSrc; ?>" width="50" height="50" style="object-fit:cover; border-radius:4px;">
                                    <?php else: ?>
                                        <span style="color:#999; font-size:0.8em;">Sin foto</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 10px;"><?php echo $row['codigo']; ?></td>
                                <td style="padding: 10px;">
                                    <strong><?php echo $row['nombre']; ?></strong><br>
                                    <span style="font-size:0.85em; color:#666;"><?php echo $row['descripcion']; ?></span>
                                </td>
                                <td style="padding: 10px; font-weight:bold; color: var(--color-primary); font-size:1.1em;">
                                    $<?php echo number_format($row['precio'], 2); ?>
                                </td>
                                <td style="padding: 10px; text-align:center;">
                                    <?php if($row['cantidad'] > 5): ?>
                                        <span style="color: green; font-weight:bold;"><?php echo $row['cantidad']; ?></span>
                                    <?php elseif($row['cantidad'] > 0): ?>
                                        <span style="color: orange; font-weight:bold;"><?php echo $row['cantidad']; ?> (Bajo)</span>
                                    <?php else: ?>
                                        <span style="color: red; font-weight:bold;">Agotado</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; 
                            else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:20px; color:#666;">
                                        No se encontraron productos con esa búsqueda.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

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