<?php
// controllers/crear_orden_controller.php
session_start();

// Validar seguridad
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 1) {
    header("Location: ../views/login.php");
    exit();
}


require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cliente_id = $_POST['cliente_id'];
    $cyrel_id = $_POST['cyrel_id'];
    $saco_id = $_POST['saco_id'];
    $cantidad = $_POST['cantidad_solicitada'];
    $caras = $_POST['caras_impresion'];
    $usuario_id = $_SESSION['usuario_id']; // Extraído del login
    
    // Arrays provenientes de un <select multiple> en el formulario
    $tintas_frente = $_POST['tintas_frente'] ?? [];
    $tintas_reverso = $_POST['tintas_reverso'] ?? [];

    try {
        // Iniciar transacción de seguridad
        $conexion->beginTransaction();

        // 1. Insertar la orden principal
        $sql_orden = "INSERT INTO ordenes_trabajo (cliente_id, usuario_creador_id, cyrel_id, saco_id, cantidad_solicitada, caras_impresion) 
                      VALUES (:cliente, :creador, :cyrel, :saco, :cantidad, :caras)";
        $stmt = $conexion->prepare($sql_orden);
        $stmt->execute([
            ':cliente' => $cliente_id,
            ':creador' => $usuario_id,
            ':cyrel' => $cyrel_id,
            ':saco' => $saco_id,
            ':cantidad' => $cantidad,
            ':caras' => $caras
        ]);

        // Obtener el ID de la orden recién creada para ligarla a los colores
        $orden_id = $conexion->lastInsertId();

        // 2. Insertar los colores seleccionados para el frente
        $sql_color = "INSERT INTO orden_colores (orden_id, insumo_id, cara) VALUES (:orden, :insumo, :cara)";
        $stmt_color = $conexion->prepare($sql_color);

        foreach ($tintas_frente as $insumo_id) {
            $stmt_color->execute([':orden' => $orden_id, ':insumo' => $insumo_id, ':cara' => 'Frente']);
        }

        // 3. Insertar los colores del reverso (solo si aplica)
        if ($caras === 'Frente y Reverso') {
            foreach ($tintas_reverso as $insumo_id) {
                $stmt_color->execute([':orden' => $orden_id, ':insumo' => $insumo_id, ':cara' => 'Reverso']);
            }
        }

        // Confirmar y guardar todos los cambios
        $conexion->commit();
        header("Location: ../views/dashboard_jefes.php?exito=orden_creada");
        exit();

    } catch (PDOException $e) {
        $conexion->rollBack(); // Deshacer cambios si hay error
        die("Error al registrar el pedido: " . $e->getMessage());
    }
}   
?>
