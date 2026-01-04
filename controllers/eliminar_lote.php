<?php
session_start();
require_once '../config/database.php';

// Verificar que se recibió el ID del lote
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lote_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $lote_id = intval($_POST['lote_id']);
    
    // Verificar que el lote existe y está abierto
    $stmt = $db->prepare("SELECT * FROM lotes WHERE id = ? AND estado = 'abierto'");
    $stmt->execute([$lote_id]);
    $lote = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$lote) {
        $_SESSION['error'] = 'No se puede eliminar el lote. Puede que ya esté cerrado o no exista.';
        header('Location: ../index.php');
        exit;
    }
    
    // Pedir confirmación (esto es opcional, ya que el usuario ya confirmó en JavaScript)
    if (!isset($_POST['confirmado'])) {
        // Mostrar página de confirmación
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Confirmar eliminación</title>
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
                    color: #e53e3e;
                    margin-bottom: 20px;
                }
                h2 {
                    color: #2d3748;
                    margin-bottom: 15px;
                }
                .lote-info {
                    background: #fff5f5;
                    padding: 15px;
                    border-radius: 8px;
                    margin: 15px 0;
                    border-left: 4px solid #e53e3e;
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
                .btn-danger {
                    background: #e53e3e;
                    color: white;
                }
                .btn-danger:hover {
                    background: #c53030;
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
                <h2>Confirmar Eliminación de Lote</h2>
                
                <div class="lote-info">
                    <p><strong>Lote:</strong> <?php echo htmlspecialchars($lote['numero']); ?></p>
                    <p><strong>Rollos:</strong> 
                        <?php 
                        // Contar rollos del lote
                        $stmt = $db->prepare("SELECT COUNT(*) as total FROM rollos WHERE lote_id = ?");
                        $stmt->execute([$lote_id]);
                        $total_rollos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                        echo $total_rollos;
                        ?>
                    </p>
                    <p><strong>Fecha creación:</strong> <?php echo $lote['fecha_creacion']; ?></p>
                </div>
                
                <p style="color: #718096; margin: 20px 0;">
                    <strong>¿Está seguro que desea eliminar este lote?</strong><br>
                    Se eliminarán todos los rollos asociados y esta acción no se puede deshacer.
                </p>
                
                <form method="POST" action="eliminar_lote.php">
                    <input type="hidden" name="lote_id" value="<?php echo $lote_id; ?>">
                    <input type="hidden" name="confirmado" value="1">
                    
                    <div class="buttons">
                        <button type="submit" class="btn-danger">
                            🗑️ Sí, eliminar lote
                        </button>
                        <a href="../index.php" class="btn-secondary" style="text-decoration: none; display: inline-block;">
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
    
    // Si ya se confirmó, proceder con la eliminación
    try {
        $db->beginTransaction();
        
        // 1. Eliminar todos los rollos del lote (CASCADE debería hacerlo automáticamente)
        $stmt = $db->prepare("DELETE FROM rollos WHERE lote_id = ?");
        $stmt->execute([$lote_id]);
        
        // 2. Eliminar el lote
        $stmt = $db->prepare("DELETE FROM lotes WHERE id = ?");
        $stmt->execute([$lote_id]);
        
        // 3. Actualizar contador global de rollos si es necesario
        // (Opcional: llevar un registro en otra tabla)
        
        $db->commit();
        
        $_SESSION['success'] = "Lote " . $lote['numero'] . " eliminado correctamente";
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Error al eliminar el lote: " . $e->getMessage();
    }
    
} else {
    $_SESSION['error'] = 'No se especificó el lote a eliminar';
}

header('Location: ../index.php');
exit;
?>