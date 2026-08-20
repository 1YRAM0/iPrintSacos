<?php
// controllers/entregar_orden_controller.php
session_start();

// Validar que sea Operario (rol_id = 2)
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../views/login.php");
    exit();
}

require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orden_id = intval($_POST['orden_id']);

    try {
        $sql = "UPDATE ordenes_trabajo SET estado_pedido = 'Entregado' WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $orden_id]);

        header("Location: ../views/tabla_trabajos.php?status=entregado");
        exit();

    } catch (PDOException $e) {
        die("Error al registrar la entrega: " . $e->getMessage());
    }
} else {
    header("Location: ../views/tabla_trabajos.php");
    exit();
}
?>