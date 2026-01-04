<?php
session_start();
require_once '../config/database.php';

// Verificar que se recibió el ID del empleado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['empleado_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $empleado_id = intval($_POST['empleado_id']);
    
    // Verificar que el empleado existe
    $stmt = $db->prepare("SELECT * FROM empleados WHERE id = ? AND activo = 1");
    $stmt->execute([$empleado_id]);
    $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$empleado) {
        $_SESSION['error'] = 'Empleado no encontrado o ya está desactivado';
        header('Location: ../index.php#empleados-section');
        exit;
    }
    
    // Verificar si el empleado está asignado a algún lote activo
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM lotes WHERE (empleado_produccion_id = ? OR empleado_calidad_id = ?) AND estado = 'abierto'");
    $stmt->execute([$empleado_id, $empleado_id]);
    $lotes_asignados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    if ($lotes_asignados > 0) {
        $_SESSION['error'] = 'No se puede desactivar el empleado porque está asignado a ' . $lotes_asignados . ' lote(s) activo(s). Cierre esos lotes primero.';
        header('Location: ../index.php#empleados-section');
        exit;
    }
    
    // Pedir confirmación
    if (!isset($_POST['confirmado'])) {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Confirmar desactivación</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    background: #f7fafc;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                    margin: 0;
                }
                .confirm-box {
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                    text-align: center;
                    max-width: 500px;
                }
                .warning-icon {
                    font-size: 48px;
                    color: #d69e2e;
                    margin-bottom: 20px;
                }
                h2 {
                    color: #2d3748;
                    margin-bottom: 15px;
                }
                .empleado-info {
                    background: #fffaf0;
                    padding: 20px;
                    border-radius: 8px;
                    margin: 15px 0;
                    border-left: 4px solid #d69e2e;
                }
                .avatar {
                    width: 60px;
                    height: 60px;
                    background: #3182ce;
                    color: white;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 24px;
                    font-weight: bold;
                    margin: 0 auto 15px;
                }
                .buttons {
                    display: flex;
                    gap: 10px;
                    justify-content: center;
                    margin-top: 25px;
                }
                button {
                    padding: 12px 24px;
                    border: none;
                    border-radius: 6px;
                    font-weight: bold;
                    cursor: pointer;
                    font-size: 16px;
                    transition: all 0.3s;
                }
                .btn-warning {
                    background: #d69e2e;
                    color: white;
                }
                .btn-warning:hover {
                    background: #b7791f;
                    transform: translateY(-2px);
                }
                .btn-secondary {
                    background: #a0aec0;
                    color: white;
                }
                .btn-secondary:hover {
                    background: #718096;
                }
            </style>
        </head>
        <body>
            <div class="confirm-box">
                <div class="warning-icon">⚠️</div>
                <h2>Confirmar Desactivación de Empleado</h2>
                
                <div class="empleado-info">
                    <div class="avatar">
                        <?php echo strtoupper(substr($empleado['nombre'], 0, 1)); ?>
                    </div>
                    <p><strong>Nombre:</strong> <?php echo htmlspecialchars($empleado['nombre']); ?></p>
                    <p><strong>Rol:</strong> <?php echo $empleado['rol'] == 'produccion' ? 'Producción' : 'Control de Calidad'; ?></p>
                    <p><strong>Fecha ingreso:</strong> <?php echo $empleado['fecha_ingreso']; ?></p>
                    
                    <?php
                    // Contar lotes donde participó
                    $stmt = $db->prepare("SELECT COUNT(*) as total FROM lotes WHERE empleado_produccion_id = ? OR empleado_calidad_id = ?");
                    $stmt->execute([$empleado_id, $empleado_id]);
                    $lotes_totales = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    ?>
                    <p><strong>Lotes asignados:</strong> <?php echo $lotes_totales; ?> (total)</p>
                </div>
                
                <p style="color: #718096; margin: 20px 0;">
                    <strong>¿Está seguro que desea desactivar este empleado?</strong><br>
                    El empleado no podrá ser seleccionado para nuevos lotes,<br>
                    pero los lotes existentes mantendrán su información.
                </p>
                
                <form method="POST" action="desactivar_empleado.php">
                    <input type="hidden" name="empleado_id" value="<?php echo $empleado_id; ?>">
                    <input type="hidden" name="confirmado" value="1">
                    
                    <div class="buttons">
                        <button type="submit" class="btn-warning">
                            👤 Sí, desactivar empleado
                        </button>
                        <a href="../index.php#empleados-section" class="btn-secondary" style="text-decoration: none; display: inline-block;">
                            ✖️ Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    // Si ya se confirmó, proceder con la desactivación
    try {
        $stmt = $db->prepare("UPDATE empleados SET activo = 0 WHERE id = ?");
        $stmt->execute([$empleado_id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Empleado " . $empleado['nombre'] . " desactivado correctamente";
        } else {
            $_SESSION['error'] = 'No se pudo desactivar el empleado';
        }
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al desactivar empleado: " . $e->getMessage();
    }
    
} else {
    $_SESSION['error'] = 'No se especificó el empleado a desactivar';
}

header('Location: ../index.php#empleados-section');
exit;
?>