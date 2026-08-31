<?php
// views/tabla_trabajos.php
session_start();

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: login.php");
    exit();
}

require_once '../config/conexion.php';
// Incluir la cabecera dinámica
require_once '../includes/header.php';

try {
    // Consulta 1: Trabajos que hay que imprimir
    $sql_pendientes = "SELECT ot.id AS orden_id, c.nombre_razon_social AS cliente, s.medida, s.color_material, 
                              cy.nombre_diseno, cy.colores_frente, cy.colores_reverso, cy.ubicacion_fisica, 
                              ot.cantidad_solicitada, ot.caras_impresion
                       FROM ordenes_trabajo ot
                       INNER JOIN clientes c ON ot.cliente_id = c.id
                       INNER JOIN inventario_sacos s ON ot.saco_id = s.id
                       INNER JOIN cyreles cy ON ot.cyrel_id = cy.id
                       WHERE ot.estado_pedido = 'En Bodega' ORDER BY ot.fecha_creacion ASC";
    $trabajos = $conexion->query($sql_pendientes)->fetchAll();

    // Consulta 2: Trabajos impresos esperando al repartidor
    $sql_listos = "SELECT ot.id AS orden_id, c.nombre_razon_social AS cliente, ot.cantidad_solicitada
                   FROM ordenes_trabajo ot
                   INNER JOIN clientes c ON ot.cliente_id = c.id
                   WHERE ot.estado_pedido = 'Impreso - Listo para Retiro' ORDER BY ot.fecha_creacion ASC";
    $listos = $conexion->query($sql_listos)->fetchAll();

} catch (PDOException $e) {
    die("Error al cargar los trabajos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Producción | Imprenta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-printer"></i> Área de Producción</span>
            <div class="d-flex">
                <span class="navbar-text me-3 text-white">Operario: <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
                <a href="../controllers/logout.php" class="btn btn-outline-light btn-sm">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 mb-5">
        
        <!-- SECCIÓN 1: TRABAJOS POR IMPRIMIR -->
        <h3 class="mb-3 text-primary"><i class="bi bi-gear-fill"></i> Pendientes de Impresión</h3>
        <div class="card shadow-sm mb-5">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th># Orden</th>
                                <th>Cliente / Diseño</th>
                                <th>Saco Base</th>
                                <th>Config. Impresión</th>
                                <th>Cyrel (Ubicación)</th>
                                <th>Cantidad</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($trabajos) > 0): ?>
                                <?php foreach ($trabajos as $trabajo): ?>
                                    <tr>
                                        <td><strong><?php echo $trabajo['orden_id']; ?></strong></td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($trabajo['cliente']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($trabajo['nombre_diseno']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo $trabajo['medida']; ?></span><br>
                                            <small><?php echo $trabajo['color_material']; ?></small>
                                        </td>
                                        <td>
                                            <small>Caras: <?php echo $trabajo['caras_impresion']; ?><br>Colores: F:<?php echo $trabajo['colores_frente']; ?> / R:<?php echo $trabajo['colores_reverso']; ?></small>
                                        </td>
                                        <td>
                                            <i class="bi bi-box-seam"></i> <?php echo htmlspecialchars($trabajo['ubicacion_fisica'] ?? 'No especificada'); ?>
                                        </td>
                                        <td>
                                            <strong><?php echo number_format($trabajo['cantidad_solicitada']); ?></strong> uds.
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalProduccion_<?php echo $trabajo['orden_id']; ?>">
                                                <i class="bi bi-check-circle"></i> Finalizar Trabajo
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- Modal de Producción (Se mantiene igual que antes) -->
                                    <div class="modal fade" id="modalProduccion_<?php echo $trabajo['orden_id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="../controllers/produccion_controller.php" method="POST">
                                                    <div class="modal-header bg-success text-white">
                                                        <h5 class="modal-title">Registrar Producción - Orden #<?php echo $trabajo['orden_id']; ?></h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="orden_id" value="<?php echo $trabajo['orden_id']; ?>">
                                                        <div class="alert alert-info">Meta: <?php echo $trabajo['cantidad_solicitada']; ?> sacos.</div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Sacos Impresos Correctamente</label>
                                                            <input type="number" class="form-control" name="sacos_buenos" required min="1" value="<?php echo $trabajo['cantidad_solicitada']; ?>">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Sacos Dañados (Merma)</label>
                                                            <input type="number" class="form-control" name="sacos_merma" required min="0" value="0">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Observaciones (Opcional)</label>
                                                            <textarea class="form-control" name="observaciones" rows="2"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-success">Guardar y Marcar Listo</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">No hay trabajos pendientes.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2: TRABAJOS ESPERANDO REPARTIDOR -->
        <h3 class="mb-3 text-info"><i class="bi bi-box2-fill"></i> Listos para Entregar</h3>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th># Orden</th>
                                <th>Cliente</th>
                                <th>Bultos Totales</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($listos) > 0): ?>
                                <?php foreach ($listos as $listo): ?>
                                    <tr>
                                        <td><strong><?php echo $listo['orden_id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($listo['cliente']); ?></td>
                                        <td><strong><?php echo number_format($listo['cantidad_solicitada']); ?></strong> sacos <small class="text-muted">(Aprox <?php echo ceil($listo['cantidad_solicitada'] / 500); ?> bultos)</small></td>
                                        <td class="text-center">
                                            <form action="../controllers/entregar_orden_controller.php" method="POST" onsubmit="return confirm('¿Confirmas que el repartidor se llevó los bultos?');">
                                                <input type="hidden" name="orden_id" value="<?php echo $listo['orden_id']; ?>">
                                                <button type="submit" class="btn btn-info btn-sm text-white">
                                                    <i class="bi bi-truck"></i> Marcar Entregado
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">No hay pedidos esperando retiro.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>