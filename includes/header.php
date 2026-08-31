<?php
// includes/header.php
// Verificamos si la sesión ya está iniciada para evitar errores
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iPrintSacos - Sistema de Gestión</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Iconos de Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="#"><i class="bi bi-printer"></i> iPrintSacos</a>
            
            <!-- Botón para versión móvil -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPrincipal">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarPrincipal">
                <ul class="navbar-nav me-auto">
                    
                    <?php if (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1): ?>
                        <!-- ENLACES PARA JEFES (Admin) -->
                        <li class="nav-item">
                            <a class="nav-link" href="../views/dashboard_jefes.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../views/nueva_orden.php">Nueva Orden</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#">Directorio</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#">Inventario</a>
                        </li>
                    
                    <?php elseif (isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 2): ?>
                        <!-- ENLACES PARA OPERARIOS -->
                         <li class="nav-item">
                            <a class="nav-link" href="../views/tabla_trabajos.php">Cola de Producción</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../views/historial_operario.php">Historial de producción</a>
                        </li>
                    <?php endif; ?>
                    
                </ul>
                
                <!-- Info del Usuario y Cierre de Sesión -->
                <div class="d-flex text-white align-items-center mt-2 mt-lg-0">
                    <i class="bi bi-person-circle me-2"></i>
                    <span class="me-3">
                        <?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Usuario'); ?>
                    </span>
                    <a href="../controllers/logout.php" class="btn btn-outline-light btn-sm">Salir</a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Contenedor principal donde irá el contenido de cada vista -->
    <div class="container-fluid px-4">