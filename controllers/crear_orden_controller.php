<?php
// controllers/crear_orden_controller.php
session_start();

// Validar seguridad
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 1) {
    header("Location: ../views/login.php");
    exit();
}

require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capturar datos del formulario
    $cliente_id          = intval($_POST['cliente_id']);
    $cyrel_id            = intval($_POST['cyrel_id']);
    $saco_id             = intval($_POST['saco_id']);
    $cantidad_solicitada = intval($_POST['cantidad_solicitada']);
    $caras_impresion     = $_POST['caras_impresion'];
    $observaciones       = trim($_POST['observaciones']);
    $usuario_creador_id  = $_SESSION['usuario_id'];

    // Para empezar el flujo que diseñamos, mandaremos el pedido directo a "En Bodega" 
    // para que aparezca inmediatamente en la tabla de los operarios.
    
    // El pedido nace en pausa, esperando confirmación de pago (50% o 100%)
$estado_pedido = 'Pendiente de Autorizacion';

    try {
        $sql = "INSERT INTO ordenes_trabajo 
                (cliente_id, usuario_creador_id, cyrel_id, saco_id, estado_pedido, cantidad_solicitada, caras_impresion, observaciones) 
                VALUES 
                (:cliente_id, :creador_id, :cyrel_id, :saco_id, :estado, :cantidad, :caras, :obs)";
        
        $stmt = $conexion->prepare($sql);
        
        $stmt->execute([
            ':cliente_id' => $cliente_id,
            ':creador_id' => $usuario_creador_id,
            ':cyrel_id'   => $cyrel_id,
            ':saco_id'    => $saco_id,
            ':estado'     => $estado_pedido,
            ':cantidad'   => $cantidad_solicitada,
            ':caras'      => $caras_impresion,
            ':obs'        => $observaciones
        ]);

        // Si todo sale bien, regresamos al dashboard con un mensaje de éxito en la URL
        header("Location: ../views/dashboard_jefes.php?status=orden_creada");
        exit();

    } catch (PDOException $e) {
        die("Error al registrar la orden: " . $e->getMessage());
    }
} else {
    header("Location: ../views/dashboard_jefes.php");
    exit();
}
?>