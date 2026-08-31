<?php
// views/nueva_orden.php
session_start();

// Validar que sea Administrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 1) {
    header("Location: login.php");
    exit();
}

require_once '../config/conexion.php';

// Obtener datos para llenar los menús desplegables (Selects)
try {
    // Consulta para traer solo las tintas (excluyendo disolventes y waipe)
    $sql_tintas = "SELECT id, nombre_insumo FROM inventario_insumos WHERE tipo = 'Tinta'";
    $stmt_tintas = $conexion->query($sql_tintas);
    $lista_tintas = $stmt_tintas->fetchAll();
    $clientes = $conexion->query("SELECT id, nombre_razon_social FROM clientes")->fetchAll();
    $sacos = $conexion->query("SELECT id, medida, color_material FROM inventario_sacos")->fetchAll();
    $cyreles = $conexion->query("SELECT id, nombre_diseno FROM cyreles")->fetchAll();
} catch (PDOException $e) {
    die("Error al cargar los catálogos: " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Orden | Imprenta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="bi bi-file-earmark-plus"></i> Crear Orden de Trabajo</span>
            <div class="d-flex">
                <a href="dashboard_jefes.php" class="btn btn-outline-light btn-sm me-2">Volver al Panel</a>
            </div>
        </div>
    </nav>

    <div class="container px-4">
        <div class="card shadow-sm max-w-lg mx-auto" style="max-width: 800px;">
            <div class="card-header bg-white pb-0 border-bottom-0 pt-4">
                <h4 class="mb-0">Detalles del Nuevo Pedido</h4>
            </div>
            <div class="card-body p-4">
                <form action="../controllers/crear_orden_controller.php" method="POST">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Cliente</label>
                            <select name="cliente_id" class="form-select" required>
                                <option value="">Seleccione un cliente...</option>
                                <?php foreach ($clientes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre_razon_social']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Cyrel (Diseño)</label>
                            <select name="cyrel_id" class="form-select" required>
                                <option value="">Seleccione el diseño...</option>
                                <?php foreach ($cyreles as $cy): ?>
                                    <option value="<?php echo $cy['id']; ?>"><?php echo htmlspecialchars($cy['nombre_diseno']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Saco Base (Materia Prima)</label>
                            <select name="saco_id" class="form-select" required>
                                <option value="">Seleccione el saco...</option>
                                <?php foreach ($sacos as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo $s['medida'] . ' - ' . $s['color_material']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Cantidad</label>
                            <input type="number" name="cantidad_solicitada" class="form-control" required min="1" placeholder="Ej: 5000">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Caras a Imprimir</label>
                            <select name="caras_impresion" id="caras_impresion_select" class="form-select" required>
                                <option value="Solo Frente">Solo Frente</option>
                                <option value="Frente y Reverso">Frente y Reverso</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Observaciones para el taller</label>
                        <textarea name="observaciones" class="form-control" rows="2" placeholder="Instrucciones especiales para los operarios..."></textarea>
                    </div>

                <!-- Sección de Configuración de Tintas -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-secondary text-white">
                        <i class="bi bi-palette"></i> Configuración de Colores (Selección de Tintas)
                    </div>
                    <div class="card-body">
                        <div class="row">
                            
                            <!-- Casillas Frente -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tintas Frontales</label>
                                <!-- Contenedor con scroll para no hacer la página eterna en móviles -->
                                <div class="p-3 border rounded bg-light" style="max-height: 250px; overflow-y: auto;">
                                    <?php foreach ($lista_tintas as $tinta): ?>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="tintas_frente[]" value="<?php echo $tinta['id']; ?>" id="frente_<?php echo $tinta['id']; ?>">
                                            <label class="form-check-label w-100" for="frente_<?php echo $tinta['id']; ?>" style="cursor: pointer;">
                                                <?php echo htmlspecialchars($tinta['nombre_insumo']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="form-text">Marca hasta 5 colores.</div>
                            </div>
                            
                            <!-- Casillas Reverso -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tintas Reverso</label>
                                <div class="p-3 border rounded bg-light" id="contenedor_reverso" style="max-height: 250px; overflow-y: auto;">
                                    <?php foreach ($lista_tintas as $tinta): ?>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input tinta-reverso-checkbox" type="checkbox" name="tintas_reverso[]" value="<?php echo $tinta['id']; ?>" id="reverso_<?php echo $tinta['id']; ?>">
                                            <label class="form-check-label w-100" for="reverso_<?php echo $tinta['id']; ?>" style="cursor: pointer;">
                                                <?php echo htmlspecialchars($tinta['nombre_insumo']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="form-text">Selecciona solo si la impresión es Frente y Reverso.</div>
                            </div>
                            
                        </div>
                    </div>
                </div>    

                    <!-- Campos Comerciales Ocultos (Para la futura venta del software) -->
                    <input type="hidden" name="precio_unitario" value="0.00">
                    <input type="hidden" name="subtotal" value="0.00">
                    <input type="hidden" name="impuestos" value="0.00">
                    <input type="hidden" name="total" value="0.00">

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard_jefes.php" class="btn btn-secondary me-md-2">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar y Enviar a Taller</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectCaras = document.getElementById('caras_impresion_select');
            const checkboxesReverso = document.querySelectorAll('.tinta-reverso-checkbox');
            const contenedorReverso = document.getElementById('contenedor_reverso');

            function actualizarEstadoReverso() {
                if (selectCaras.value === 'Solo Frente') {
                    // Recorrer todas las casillas del reverso: desmarcar y bloquear
                    checkboxesReverso.forEach(function(checkbox) {
                        checkbox.checked = false;
                        checkbox.disabled = true;
                    });
                    // Oscurecer el contenedor completo
                    contenedorReverso.classList.add('bg-secondary', 'bg-opacity-10');
                } else {
                    // Habilitar todas las casillas
                    checkboxesReverso.forEach(function(checkbox) {
                        checkbox.disabled = false;
                    });
                    // Quitar el sombreado
                    contenedorReverso.classList.remove('bg-secondary', 'bg-opacity-10');
                }
            }

            // Ejecutar al inicio y cada vez que cambie la opción
            actualizarEstadoReverso();
            selectCaras.addEventListener('change', actualizarEstadoReverso);
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php
    // 4. Cargar el Pie de Página y los Scripts
    require_once '../includes/footer.php';
    ?>
    

</body>
</html>