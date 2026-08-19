<?php
// views/dashboard_jefes.php
session_start();

// Validar que sea un usuario autenticado y con rol de Administrador/Jefe (rol_id = 1)
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 1) {
    header("Location: login.php");
    exit();
}

require_once '../config/conexion.php';

try {
    // Métricas rápidas para el dashboard
    $total_ordenes   = $conexion->query("SELECT COUNT(*) FROM ordenes_trabajo")->fetchColumn();
    $en_bodega       = $conexion->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado_pedido = 'En Bodega'")->fetchColumn();
    $listos_retiro   = $conexion->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado_pedido = 'Impreso - Listo para Retiro'")->fetchColumn();
    $entregados      = $conexion->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado_pedido = 'Entregado'")->fetchColumn();
} catch (PDOException $e) {
    die("Error al cargar datos del Dashboard: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Comercial | Imprenta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-speedometer2"></i> Panel Comercial</span>
            <div class="d-flex">
                <span class="navbar-text me-3 text-white">
                    Jefe: <?php echo htmlspecialchars($_SESSION['nombre']); ?>
                </span>
                <a href="../controllers/logout.php" class="btn btn-outline-light btn-sm">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container px-4">
        <h3 class="mb-4">Resumen de Operaciones</h3>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card bg-white shadow-sm border-0 border-start border-primary border-4 p-3">
                    <div class="text-muted small">Total Pedidos</div>
                    <div class="fs-3 fw-bold"><?php echo $total_ordenes; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-white shadow-sm border-0 border-start border-warning border-4 p-3">
                    <div class="text-muted small">En Bodega (Pendientes)</div>
                    <div class="fs-3 fw-bold"><?php echo $en_bodega; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-white shadow-sm border-0 border-start border-info border-4 p-3">
                    <div class="text-muted small">Listos para Retiro</div>
                    <div class="fs-3 fw-bold"><?php echo $listos_retiro; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-white shadow-sm border-0 border-start border-success border-4 p-3">
                    <div class="text-muted small">Entregados</div>
                    <div class="fs-3 fw-bold"><?php echo $entregados; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Resumen de Operaciones</h3>
    <a href="nueva_orden.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nueva Orden de Trabajo
    </a>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>