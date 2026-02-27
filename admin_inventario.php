<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != 'admin') header("Location: login.php");

// Busqueda
$registros_por_pagina = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;

$offset = ($pagina - 1) * $registros_por_pagina;

// Busqueda Inteligente
$busqueda = "";
$where_sql = "";
$params = [];
$types = "";

if (isset($_GET['q']) && !empty($_GET['q'])) {
    $busqueda = $_GET['q'];
    
    $palabras = explode(' ', $busqueda);
    $condiciones_grupo = []; 

    foreach ($palabras as $palabra) {
        if (!empty($palabra)) {
            $condiciones_grupo[] = "(i.codigo LIKE ? OR i.nombre LIKE ? OR i.descripcion LIKE ?)";
            $param_like = "%" . $palabra . "%";
            
            $params[] = $param_like;
            $params[] = $param_like;
            $params[] = $param_like;
            $types .= "sss";
        }
    }

    if (!empty($condiciones_grupo)) {
        $where_sql = " WHERE " . implode(' AND ', $condiciones_grupo);
    }
}

// Contar total de registros
$sql_count = "SELECT COUNT(*) as total FROM items i " . $where_sql;
$stmt_count = $mysqli->prepare($sql_count);
if ($types) $stmt_count->bind_param($types, ...$params);
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Obtener registros paginados
$sql_data = "SELECT i.*, e.cantidad, im.imagen 
             FROM items i 
             LEFT JOIN existencias e ON i.id = e.id_item
             LEFT JOIN imagenes_item im ON i.id = im.id_item " . 
             $where_sql . 
             " LIMIT ? OFFSET ?";

//LIMIT y OFFSET 
$params[] = $registros_por_pagina;
$params[] = $offset;
$types .= "ii";

$stmt = $mysqli->prepare($sql_data);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

// GUARDAR
if (isset($_POST['guardar'])) {
    $codigo = $_POST['codigo'];
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    $precio = $_POST['precio'];
    
    $mysqli->begin_transaction();
    try {
        $stmt_ins = $mysqli->prepare("INSERT INTO items (codigo, nombre, descripcion, precio) VALUES (?, ?, ?, ?)");
        $stmt_ins->bind_param("sssd", $codigo, $nombre, $descripcion, $precio);
        $stmt_ins->execute();
        $id_item = $mysqli->insert_id;

        if (isset($_FILES['imagen']['tmp_name']) && !empty($_FILES['imagen']['tmp_name'])) {
            $imgBin = file_get_contents($_FILES['imagen']['tmp_name']);
            if ($imgBin === false) throw new Exception("Error al leer imagen.");
            
            $stmtImg = $mysqli->prepare("INSERT INTO imagenes_item (id_item, imagen) VALUES (?, ?)");
            $stmtImg->bind_param("is", $id_item, $imgBin);
            $stmtImg->execute();
        }
        $mysqli->query("INSERT INTO existencias (id_item, cantidad) VALUES ($id_item, 0)");
        $mysqli->commit();
        echo "<script>alert('Producto creado correctamente'); window.location='admin_inventario.php';</script>";
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $msg = $e->getMessage();
        if(strpos($msg, 'Duplicate') !== false) $msg = "El código ya existe.";
        echo "<script>alert('Error: " . $msg . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario | Admin Juice Bar</title> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
        .pagination a { 
            padding: 8px 12px; border: 1px solid #ddd; border-radius: 5px; 
            text-decoration: none; color: #333; background: #fff; 
        }
        .pagination a.active { background: var(--color-primary); color: #fff; border-color: var(--color-primary); }
        .pagination a:hover:not(.active) { background: #f0f0f0; }
        
        .search-bar { display: flex; gap: 10px; margin-bottom: 20px; align-items: center; }
        .btn-clean {
            background-color: #666; color: white; padding: 0.75rem 1.5rem; 
            border-radius: 20px; text-decoration: none; font-weight: bold;
            display: inline-flex; align-items: center; justify-content: center;
            height: 100%; border: none; cursor: pointer;
        }
        .btn-clean:hover { background-color: #444; }
    </style>
</head>
<body class="page-admin"> 
    <div class="login-wrapper"> 
        <div class="login-card subpage-card">
            <header class="login-header subpage-header">
                <i class="fa-solid fa-boxes-stacked"></i> 
                <h1>Inventario</h1>
                <p>Gestión de catálogo con búsqueda y paginación.</p>
            </header>

            <div class="subpage-content-placeholder" style="padding: 2rem;">
                
                <details style="margin-bottom: 2rem; border: 1px solid #ddd; padding: 10px; border-radius: 8px;">
                    <summary style="cursor: pointer; font-weight: bold; color: var(--color-primary);">➕ Agregar Nuevo Producto</summary>
                    <form method="POST" enctype="multipart/form-data" style="margin-top: 15px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="input-group"><label>Código</label><input type="text" name="codigo" required></div>
                            <div class="input-group"><label>Nombre</label><input type="text" name="nombre" required></div>
                            <div class="input-group" style="grid-column: span 2;">
                                <label>Descripción</label>
                                <textarea name="descripcion" rows="2" style="width:100%; padding:10px; border-radius:10px; border:1px solid #ddd;" required></textarea>
                            </div>
                            <div class="input-group"><label>Precio</label><input type="number" step="0.01" name="precio" required></div>
                            <div class="input-group"><label>Imagen</label><input type="file" name="imagen" accept="image/*" required></div>
                        </div>
                        <button type="submit" name="guardar" class="login-btn" style="width: auto;">Guardar Producto</button>
                    </form>
                </details>

                <form method="GET" class="search-bar">
                    <input type="text" name="q" placeholder="Buscar por código, nombre o descripción..." 
                           value="<?php echo htmlspecialchars($busqueda); ?>" 
                           style="flex-grow: 1; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
                    
                    <button type="submit" class="login-btn" style="width: auto; margin:0;">Buscar</button>
                    
                    <?php if($busqueda): ?>
                        <a href="admin_inventario.php" class="btn-clean">Limpiar</a>
                    <?php endif; ?>
                </form>

                <div style="overflow-x:auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                        <thead>
                            <tr style="background: var(--color-primary); color: white; text-align: left;">
                                <th style="padding: 10px;">Img</th>
                                <th style="padding: 10px;">Código</th>
                                <th style="padding: 10px;">Nombre</th>
                                <th style="padding: 10px;">Descripción</th>
                                <th style="padding: 10px;">Precio</th>
                                <th style="padding: 10px;">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $res->fetch_assoc()): 
                                $imgSrc = "";
                                if (!empty($row['imagen'])) {
                                    $imgBase64 = base64_encode($row['imagen']);
                                    $imgSrc = "data:image/jpeg;base64," . $imgBase64;
                                }
                            ?>
                            <tr style="border-bottom: 1px solid #ddd;">
                                <td style="padding: 10px;">
                                    <?php if($imgSrc): ?><img src="<?php echo $imgSrc; ?>" width="40" height="40" style="object-fit:cover; border-radius:4px;"><?php else: ?><span>-</span><?php endif; ?>
                                </td>
                                <td style="padding: 10px;"><?php echo $row['codigo']; ?></td>
                                <td style="padding: 10px; font-weight:bold;"><?php echo $row['nombre']; ?></td>
                                <td style="padding: 10px; color:#666; font-size:0.85em;"><?php echo substr($row['descripcion'], 0, 30); ?>...</td>
                                <td style="padding: 10px;">$<?php echo number_format($row['precio'], 2); ?></td>
                                <td style="padding: 10px; font-weight: bold;"><?php echo $row['cantidad']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_paginas > 1): ?>
                <div class="pagination">
                    <?php if ($pagina > 1): ?>
                        <a href="?pagina=<?php echo $pagina-1; ?>&q=<?php echo urlencode($busqueda); ?>">« Anterior</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                        <a href="?pagina=<?php echo $i; ?>&q=<?php echo urlencode($busqueda); ?>" 
                           class="<?php echo ($i == $pagina) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pagina < $total_paginas): ?>
                        <a href="?pagina=<?php echo $pagina+1; ?>&q=<?php echo urlencode($busqueda); ?>">Siguiente »</a>
                    <?php endif; ?>
                </div>
                <p style="text-align:center; font-size:0.8em; margin-top:10px; color:#666;">
                    Mostrando <?php echo $res->num_rows; ?> de <?php echo $total_registros; ?> productos.
                </p>
                <?php endif; ?>

            </div>
            
            <div class="subpage-footer">
                <a href="admin_dashboard.php" class="back-to-menu-btn">
                    <i class="fa-solid fa-arrow-left"></i> Volver al Menú Principal
                </a>
            </div>
        </div>
    </div>
</body>
</html>