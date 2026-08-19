<?php
// controllers/produccion_controller.php
session_start();

// Validar que la sesión esté activa y sea un operario
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../views/login.php");
    exit();
}

require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orden_id      = intval($_POST['orden_id']);
    $sacos_buenos  = intval($_POST['sacos_buenos']);
    $sacos_merma   = intval($_POST['sacos_merma']);
    $observaciones = trim($_POST['observaciones'] ?? '');
    $operario_id   = $_SESSION['usuario_id'];

    try {
        // Iniciamos una transacción para asegurar que todos los cambios se hagan juntos
        $conexion->beginTransaction();

        // A. Insertar el registro de producción
        $sql_prod = "INSERT INTO produccion (orden_id, usuario_operario_id, sacos_buenos, sacos_merma, observaciones_operario) 
                     VALUES (:orden_id, :operario_id, :buenos, :merma, :obs)";
        $stmt_prod = $conexion->prepare($sql_prod);
        $stmt_prod->execute([
            ':orden_id'    => $orden_id,
            ':operario_id' => $operario_id,
            ':buenos'      => $sacos_buenos,
            ':merma'       => $sacos_merma,
            ':obs'         => $observaciones
        ]);

        // B. Actualizar el estado de la orden de trabajo
        $sql_orden = "UPDATE ordenes_trabajo 
                      SET estado_pedido = 'Impreso - Listo para Retiro' 
                      WHERE id = :orden_id";
        $stmt_orden = $conexion->prepare($sql_orden);
        $stmt_orden->execute([':orden_id' => $orden_id]);

        // C. Obtener el id del saco usado para descontar del inventario
        $sql_saco = "SELECT saco_id FROM ordenes_trabajo WHERE id = :orden_id";
        $stmt_saco = $conexion->prepare($sql_saco);
        $stmt_saco->execute([':orden_id' => $orden_id]);
        $saco_id = $stmt_saco->fetchColumn();

        if ($saco_id) {
            $total_gastado = $sacos_buenos + $sacos_merma;
            $sql_inv = "UPDATE inventario_sacos 
                        SET stock_unidades = GREATEST(0, stock_unidades - :gastado) 
                        WHERE id = :saco_id";
            $stmt_inv = $conexion->prepare($sql_inv);
            $stmt_inv->execute([
                ':gastado' => $total_gastado,
                ':saco_id' => $saco_id
            ]);
        }

        // Confirmar transacción
        $conexion->commit();

        // Redirigir de vuelta con éxito
        header("Location: ../views/tabla_trabajos.php?status=success");
        exit();

    } catch (PDOException $e) {
        $conexion->rollBack();
        die("Error al registrar la producción: " . $e->getMessage());
    }
} else {
    header("Location: ../views/tabla_trabajos.php");
    exit();
}
?>