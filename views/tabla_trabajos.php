<?php
// views/tabla_trabajos.php
session_start();

// Validar que el usuario haya iniciado sesión y sea Operario (rol_id = 2)
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: login.php");
    exit();
}

require_once '../config/conexion.php';

// Consulta PDO para obtener solo los pedidos listos para imprimir ("En Bodega")
// Hacemos JOIN con clientes, sacos y cyreles para traer los nombres y características reales
$sql = "SELECT 
            ot.id AS orden_id,
            c.nombre_razon_social AS cliente,
            s.medida,
            s.color_material,
            cy.nombre_diseno,
            cy.colores_frente,
            cy.colores_reverso,
            cy.ubicacion_fisica,
            ot.cantidad_solicitada,
            ot.caras_impresion
        FROM ordenes_trabajo ot
        INNER JOIN clientes c ON ot.cliente_id = c.id
        INNER JOIN inventario_sacos s ON ot.saco_id = s.id
        INNER JOIN cyreles cy ON ot.cyrel_id = cy.id
        WHERE ot.estado_pedido = 'En Bodega'
        ORDER BY ot.fecha_creacion ASC";

try {
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $trabajos = $stmt->fetchAll();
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
    <!-- Iconos de Bootstrap para los botones -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

    <!-- Barra de Navegación -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-printer"></i> Área de Producción</span>
            <div class="d-flex">
                <span class="navbar-text me-3">
                    Operario: <?php echo htmlspecialchars($_SESSION['nombre']); ?>
                </span>
                <a href="../controllers/logout.php" class="btn btn-outline-light btn-sm">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4">
        <h3 class="mb-4">Trabajos Pendientes de Impresión</h3>

        <div class="card shadow-sm">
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
                                        <small>
                                            Caras: <?php echo $trabajo['caras_impresion']; ?><br>
                                            Colores: F:<?php echo $trabajo['colores_frente']; ?> / R:<?php echo $trabajo['colores_reverso']; ?>
                                        </small>
                                    </td>
                                    
                                    <td>
                                        <i class="bi bi-box-seam"></i> <?php echo htmlspecialchars($trabajo['ubicacion_fisica'] ?? 'No especificada'); ?>
                                    </td>
                                    
                                    <td>
                                        <strong><?php echo number_format($trabajo['cantidad_solicitada']); ?></strong> uds.<br>
                                        <small class="text-muted">(<?php echo ceil($trabajo['cantidad_solicitada'] / 500); ?> bultos)</small>
                                    </td>
                                    
                                    <td class="text-center">
                                        <!-- Botón que abrirá el modal para registrar la producción -->
                                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalProduccion_<?php echo $trabajo['orden_id']; ?>">
                                            <i class="bi bi-check-circle"></i> Finalizar Trabajo
                                        </button>
                                    </td>
                                </tr>

                                <!-- Modal para registrar la producción de esta orden específica -->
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
                                                    
                                                    <div class="alert alert-info">
                                                        Meta: <?php echo $trabajo['cantidad_solicitada']; ?> sacos.
                                                    </div>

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
                                <!-- Fin Modal -->

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        No hay trabajos pendientes en bodega. ¡Buen trabajo!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts de Bootstrap para que funcionen los modales -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>