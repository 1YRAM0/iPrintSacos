<?php
// views/historial_operario.php
session_start();

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: login.php");
    exit();
}

require_once '../config/conexion.php';

// Consulta para traer solo los trabajos terminados
// Consulta actualizada contando los registros en orden_colores
// Consulta actualizada: ahora trae la medida del saco
$sql = "SELECT 
            ot.id,
            c.nombre_razon_social AS cliente,
            s.medida,
            ot.fecha_creacion,
            ot.cantidad_solicitada,
            (SELECT COUNT(*) FROM orden_colores WHERE orden_id = ot.id AND cara = 'Frente') AS cant_frente,
            (SELECT COUNT(*) FROM orden_colores WHERE orden_id = ot.id AND cara = 'Reverso') AS cant_reverso
        FROM ordenes_trabajo ot
        INNER JOIN clientes c ON ot.cliente_id = c.id
        INNER JOIN inventario_sacos s ON ot.saco_id = s.id
        WHERE ot.estado_pedido IN ('Impreso - Listo para Retiro', 'Entregado')
        ORDER BY ot.fecha_creacion DESC";

$stmt = $conexion->query($sql);
$historial = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="card shadow-sm mt-4">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Historial de Trabajos Realizados</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th># Orden</th>
                        <th>Fecha de Ingreso</th>
                        <th>Cliente</th>
                        <th>Medida Saco</th>
                        <th>Colores (Frente / Reverso)</th>
                        <th>Cantidad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historial as $fila): ?>
                    <tr>
                        <td><strong><?php echo $fila['id']; ?></strong></td>
                        <td>
                            <?php 
                                // Formatear la fecha timestamp a un formato más legible
                                echo date("d/m/Y h:i A", strtotime($fila['fecha_creacion'])); 
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($fila['cliente']); ?></td>
                        <td>
                            <span class="badge bg-info text-dark"><?php echo htmlspecialchars($fila['medida']); ?></span>
                        </td>
                        <td>
                            <span class="badge bg-primary">F: <?php echo $fila['cant_frente']; ?></span>
                            <span class="badge bg-secondary">R: <?php echo $fila['cant_reverso']; ?></span>
                        </td>
                        <td><?php echo number_format($fila['cantidad_solicitada']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>