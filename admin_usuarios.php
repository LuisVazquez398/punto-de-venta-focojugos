<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != 'admin') header("Location: login.php");

// Crear Uusario
if (isset($_POST['crear_usuario'])) {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $rol = $_POST['rol'];

    // Encriptar contraseña 
    $pass_hash = password_hash($password, PASSWORD_DEFAULT);

    // validacion con Try-Catch para evitar error por duplicados
    try {
        $stmt = $mysqli->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nombre, $email, $pass_hash, $rol);
        
        if ($stmt->execute()) {
            echo "<script>alert('Usuario creado correctamente'); window.location='admin_usuarios.php';</script>";
        }
    } catch (mysqli_sql_exception $e) {
        // Codigo 1062 es Duplicate entryy
        if ($e->getCode() == 1062) {
            echo "<script>alert('Error: El correo electrónico ya está registrado. Intenta con otro.');</script>";
        } else {
            echo "<script>alert('Error del sistema: " . $e->getMessage() . "');</script>";
        }
    }
}

// Borrar Usuario
if (isset($_GET['borrar'])) {
    $id_borrar = $_GET['borrar'];
    
    if ($id_borrar == $_SESSION['user_id']) {
        echo "<script>alert('No puedes borrar tu propia cuenta.'); window.location='admin_usuarios.php';</script>";
    } else {
        $mysqli->query("DELETE FROM usuarios WHERE id = $id_borrar");
        echo "<script>alert('Usuario eliminado'); window.location='admin_usuarios.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | Admin Juice Bar</title> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="page-admin"> 
    <div class="login-wrapper"> 
        <div class="login-card subpage-card">
            <header class="login-header subpage-header">
                <i class="fa-solid fa-users-gear"></i> 
                <h1>Gestión de Usuarios</h1>
                <p>Administrar cajeros y administradores.</p>
            </header>

            <div class="subpage-content-placeholder" style="padding: 2rem;">
                
                <form method="POST" style="margin-bottom: 2rem; border-bottom: 1px solid #eee; padding-bottom: 1rem;">
                    <h3>Nuevo Usuario</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="input-group">
                            <label>Nombre Completo</label>
                            <input type="text" name="nombre" required placeholder="Ej: Juan Pérez">
                        </div>
                        <div class="input-group">
                            <label>Correo (Login)</label>
                            <input type="email" name="email" required placeholder="usuario@focojugos.com">
                        </div>
                        <div class="input-group">
                            <label>Contraseña</label>
                            <input type="password" name="password" required placeholder="*****">
                        </div>
                        <div class="input-group">
                            <label>Rol (Permisos)</label>
                            <select name="rol" style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd;">
                                <option value="cajero">Cajero / Operador</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="crear_usuario" class="login-btn" style="width: auto;">Crear Usuario</button>
                </form>

                <div style="overflow-x:auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                        <thead>
                            <tr style="background: var(--color-primary); color: white; text-align: left;">
                                <th style="padding: 10px;">ID</th>
                                <th style="padding: 10px;">Nombre</th>
                                <th style="padding: 10px;">Email</th>
                                <th style="padding: 10px;">Rol</th>
                                <th style="padding: 10px; text-align: center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = $mysqli->query("SELECT * FROM usuarios");
                            while($row = $res->fetch_assoc()):
                            ?>
                            <tr style="border-bottom: 1px solid #ddd;">
                                <td style="padding: 10px;"><?php echo $row['id']; ?></td>
                                <td style="padding: 10px; font-weight:bold;"><?php echo $row['nombre']; ?></td>
                                <td style="padding: 10px;"><?php echo $row['email']; ?></td>
                                <td style="padding: 10px;">
                                    <?php if($row['rol'] == 'admin'): ?>
                                        <span style="background: #333; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 0.8em;">ADMIN</span>
                                    <?php else: ?>
                                        <span style="background: #00A968; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 0.8em;">CAJERO</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 10px; text-align: center;">
                                    <?php if($row['id'] != $_SESSION['user_id']): ?>
                                        <a href="admin_usuarios.php?borrar=<?php echo $row['id']; ?>" 
                                           onclick="return confirm('¿Eliminar a este usuario?');"
                                           style="color: red; text-decoration: none;">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <small style="color: #999;">(Tú)</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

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