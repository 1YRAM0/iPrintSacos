<?php
// views/dashboard_jefes.php
session_start();

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 1) {
    header("Location: login.php");
    exit();
}

require_once '../config/conexion.php';

try {
    // Consulta ÚNICA MAESTRA: Traemos todos los pedidos una sola vez para optimizar la velocidad
    $sql_todos = "SELECT ot.id, c.nombre_razon_social AS cliente, cy.nombre_diseno, ot.cantidad_solicitada, ot.fecha_creacion, ot.estado_pedido 
                  FROM ordenes_trabajo ot 
                  INNER JOIN clientes c ON ot.cliente_id = c.id 
                  INNER JOIN cyreles cy ON ot.cyrel_id = cy.id
                  ORDER BY ot.fecha_creacion DESC";
    
    $todos_los_pedidos = $conexion->query($sql_todos)->fetchAll();

    // Filtramos los datos en PHP usando array_filter para armar las listas
    $pendientes = array_filter($todos_los_pedidos, function($p) { return $p['estado_pedido'] == 'Pendiente de Autorizacion'; });
    $en_bodega  = array_filter($todos_los_pedidos, function($p) { return $p['estado_pedido'] == 'En Bodega'; });
    $listos     = array_filter($todos_los_pedidos, function($p) { return $p['estado_pedido'] == 'Impreso - Listo para Retiro'; });
    $entregados = array_filter($todos_los_pedidos, function($p) { return $p['estado_pedido'] == 'Entregado'; });

    // Contadores para las tarjetas
    $total_ordenes = count($todos_los_pedidos);
    $count_bodega  = count($en_bodega);
    $count_listos  = count($listos);
    $count_entreg  = count($entregados);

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
    <style>
        /* Efecto visual para que las tarjetas parezcan botones interactivos */
        .card-clickable { transition: transform 0.2s, box-shadow 0.2s; cursor: pointer; }
        .card-clickable:hover { transform: translateY(-3px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important; }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-speedometer2"></i> Panel Comercial (Jefatura)</span>
            <div class="d-flex">
                <span class="navbar-text me-3 text-white">Jefe: <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
                <a href="../controllers/logout.php" class="btn btn-outline-light btn-sm">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container px-4">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="mb-0">Resumen de Operaciones</h3>
            <a href="nueva_orden.php" class="btn btn-success"><i class="bi bi-plus-circle"></i> Crear Nuevo Pedido</a>
        </div>

        <!-- Tarjetas de Métricas (Ahora son cliqueables y abren modales) -->
        <div class="row g-3 mb-5">
            <div class="col-md-3">
                <div class="card card-clickable bg-white shadow-sm border-0 border-start border-primary border-4 p-3" data-bs-toggle="modal" data-bs-target="#modalTodos">
                    <div class="text-muted small">Total Pedidos (Clic para ver)</div>
                    <div class="fs-3 fw-bold"><?php echo $total_ordenes; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-clickable bg-white shadow-sm border-0 border-start border-warning border-4 p-3" data-bs-toggle="modal" data-bs-target="#modalBodega">
                    <div class="text-muted small">En Bodega (Taller)</div>
                    <div class="fs-3 fw-bold"><?php echo $count_bodega; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-clickable bg-white shadow-sm border-0 border-start border-info border-4 p-3" data-bs-toggle="modal" data-bs-target="#modalListos">
                    <div class="text-muted small">Listos para Retiro</div>
                    <div class="fs-3 fw-bold"><?php echo $count_listos; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-clickable bg-white shadow-sm border-0 border-start border-success border-4 p-3" data-bs-toggle="modal" data-bs-target="#modalEntregados">
                    <div class="text-muted small">Entregados</div>
                    <div class="fs-3 fw-bold"><?php echo $count_entreg; ?></div>
                </div>
            </div>
        </div>

        <!-- Tabla Principal: Pedidos Pendientes de Autorización -->
        <h4 class="mb-3 text-danger"><i class="bi bi-hourglass-split"></i> Pedidos en Espera de Pago / Anticipo</h4>
        <div class="card shadow-sm mb-5">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th># Orden</th>
                                <th>Cliente</th>
                                <th>Diseño</th>
                                <th>Cantidad</th>
                                <th>Fecha</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($pendientes) > 0): ?>
                                <?php foreach ($pendientes as $p): ?>
                                    <tr>
                                        <td><strong><?php echo $p['id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($p['cliente']); ?></td>
                                        <td><?php echo htmlspecialchars($p['nombre_diseno']); ?></td>
                                        <td><?php echo number_format($p['cantidad_solicitada']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($p['fecha_creacion'])); ?></td>
                                        <td class="text-center">
                                            <form action="../controllers/autorizar_orden_controller.php" method="POST" onsubmit="return confirm('¿Confirmas que recibiste el pago y deseas enviarlo a taller?');">
                                                <input type="hidden" name="orden_id" value="<?php echo $p['id']; ?>">
                                                <button type="submit" class="btn btn-warning btn-sm"><i class="bi bi-currency-dollar"></i> Registrar Pago</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">No hay pedidos esperando pago.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- ========================================== -->
    <!-- MODALES PARA VISUALIZAR LAS LISTAS -->
    <!-- ========================================== -->

    <!-- Modal Todos -->
    <div class="modal fade" id="modalTodos" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Historial Completo de Pedidos</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <?php generarTablaModal($todos_los_pedidos); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Bodega -->
    <div class="modal fade" id="modalBodega" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">Pedidos en Taller (En Bodega)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <?php generarTablaModal($en_bodega); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Listos -->
    <div class="modal fade" id="modalListos" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h5 class="modal-title">Pedidos Listos para Retiro</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <?php generarTablaModal($listos); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Entregados -->
    <div class="modal fade" id="modalEntregados" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Pedidos Entregados</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <?php generarTablaModal($entregados); ?>
                </div>
            </div>
        </div>
    </div>

    <?php 
    // Función PHP auxiliar para no repetir el HTML de la tabla 4 veces
    function generarTablaModal($lista) {
        if(count($lista) == 0) {
            echo '<div class="p-4 text-center text-muted">No hay registros en esta categoría.</div>';
            return;
        }
        echo '<table class="table table-striped table-hover mb-0 mb-0 align-middle">';
        echo '<thead class="table-light"><tr><th>#</th><th>Cliente</th><th>Diseño</th><th>Cant.</th><th>Estado</th></tr></thead><tbody>';
        foreach($lista as $item) {
            echo '<tr>';
            echo '<td><strong>' . $item['id'] . '</strong></td>';
            echo '<td>' . htmlspecialchars($item['cliente']) . '</td>';
            echo '<td>' . htmlspecialchars($item['nombre_diseno']) . '</td>';
            echo '<td>' . number_format($item['cantidad_solicitada']) . '</td>';
            echo '<td><span class="badge bg-secondary">' . $item['estado_pedido'] . '</span></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>