# 🍹 Sistema de Punto de Venta: FocoJugos

Un sistema web de punto de venta (POS) y administración de inventario diseñado para un negocio de jugos y bebidas. Este proyecto está enfocado en la velocidad de atención en mostrador, el control estricto de caja y la integridad de los datos financieros.

## 🚀 Características Principales

* **Punto de Venta Ágil:** Interfaz optimizada con un buscador inteligente para encontrar productos por código o nombre, con cálculo automático de totales e impuestos (IVA 16%).
* **Gestión de Inventario en Tiempo Real:** Validación pre-venta que impide procesar compras si el stock es insuficiente.
* **Transacciones ACID:** Lógica de backend que garantiza la integridad de la base de datos (Commit/Rollback) ante cualquier fallo durante el cobro.
* **Impresión de Comprobantes:** Generación automática de tickets térmicos (80mm) sin márgenes.
* **Seguridad y Roles:** Control de acceso mediante Guards en PHP. Roles definidos para Cajero (solo POS) y Administrador (gestión total). Contraseñas encriptadas (`password_hash`).
* **Reportes Administrativos:** Dashboard con metricas y exportación nativa del historial de ventas a formato CSV.

## 🛠️ Tecnologías Utilizadas

* **Frontend:** HTML5, CSS3 (Grid/Flexbox para diseño responsivo), JavaScript (Vanilla).
* **Backend:** PHP (Nativo, sin frameworks).
* **Base de Datos:** MySQL (Motor InnoDB).
* **Entorno:** Diseñado para ejecutarse en servidor local (XAMPP/LAMP).

## ⚙️ Instalación y Configuración (Local)

1. Clona este repositorio o descarga el código fuente en la carpeta `htdocs` de tu servidor XAMPP.
2. Inicia los servicios de **Apache** y **MySQL**.
3. Accede a phpMyAdmin y crea una base de datos llamada `focojugos_db` con cotejamiento `utf8mb4_unicode_ci`.
4. Importa el archivo `schema.sql` (ubicado en la carpeta `/database` del proyecto) para crear las tablas y datos semilla.
5. Configura las credenciales de conexión en `/config/db.php` si son diferentes a las de por defecto en XAMPP.

## 🔑 Credenciales de Prueba

**Rol Administrador:**
* **Usuario:** `admin@focojugos.com`
* **Contraseña:** `12345`

**Rol Cajero:**
* **Usuario:** `caja@focojugos.com`
* **Contraseña:** `12345`
