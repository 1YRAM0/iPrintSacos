<?php
// controllers/autorizar_orden_controller.php
session_start();

// Validar que sea Administrador/Jefe
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 1) {
    header("Location: ../views/login.php");
    exit();
}

require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orden_id = intval($_POST['orden_id']);
    
    // Opcional: Aquí podríamos registrar en la base de datos si pagó el 50% o el 100%
    // Por ahora, simplemente autorizamos el trabajo y lo enviamos al taller.

    try {
        $sql = "UPDATE ordenes_trabajo 
                SET estado_pedido = 'En Bodega' 
                WHERE id = :id";
        
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $orden_id]);

        header("Location: ../views/dashboard_jefes.php?status=autorizado");
        exit();

    } catch (PDOException $e) {
        die("Error al autorizar la orden: " . $e->getMessage());
    }
} else {
    header("Location: ../views/dashboard_jefes.php");
    exit();
}
?>