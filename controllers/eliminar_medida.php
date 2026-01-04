<?php
session_start();
require_once '../config/database.php';

// Verificar que se recibió el ID de la medida
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['medida_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $medida_id = intval($_POST['medida_id']);
    
    // Verificar que la medida existe
    $stmt = $db->prepare("SELECT * FROM medidas WHERE id = ?");
    $stmt->execute([$medida_id]);
    $medida = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$medida) {
        $_SESSION['error'] = 'Medida no encontrada';
        header('Location: ../index.php#medidas-section');
        exit;
    }
    
    // Verificar si la medida está en uso en lotes
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM lotes WHERE medida_lote_id = ? OR medida_rollo_id = ?");
    $stmt->execute([$medida_id, $medida_id]);
    $lotes_con_medida = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Verificar si la medida está en uso en rollos
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM rollos WHERE medida_id = ?");
    $stmt->execute([$medida_id]);
    $rollos_con_medida = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $total_en_uso = $lotes_con_medida + $rollos_con_medida;
    
    if ($total_en_uso > 0) {
        // Mostrar información detallada del uso
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Medida en uso</title>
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
                .warning-box {
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                    text-align: center;
                    max-width: 600px;
                }
                .error-icon {
                    font-size: 48px;
                    color: #e53e3e;
                    margin-bottom: 20px;
                }
                h2 {
                    color: #2d3748;
                    margin-bottom: 15px;
                }
                .usage-info {
                    background: #fff5f5;
                    padding: 20px;
                    border-radius: 8px;
                    margin: 15px 0;
                    border-left: 4px solid #e53e3e;
                    text-align: left;
                }
                .buttons {
                    display: flex;
                    gap: 10px;
                    justify-content: center;
                    margin-top: 25px;
                }
                a {
                    padding: 12px 24px;
                    border: none;
                    border-radius: 6px;
                    font-weight: bold;
                    cursor: pointer;
                    font-size: 16px;
                    transition: all 0.3s;
                    text-decoration: none;
                    display: inline-block;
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
                .btn-primary {
                    background: #3182ce;
                    color: white;
                }
                .btn-primary:hover {
                    background: #2c5282;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 15px 0;
                }
                th, td {
                    padding: 10px;
                    text-align: left;
                    border-bottom: 1px solid #e2e8f0;
                }
                th {
                    background: #fed7d7;
                    color: #c53030;
                }
            </style>
        </head>
        <body>
            <div class="warning-box">
                <div class="error-icon">❌</div>
                <h2>No se puede eliminar la medida</h2>
                
                <div class="usage-info">
                    <p><strong>Medida:</strong> <?php echo htmlspecialchars($medida['nombre']); ?></p>
                    <p><strong>Descripción:</strong> <?php echo htmlspecialchars($medida['descripcion']); ?></p>
                    <p><strong>Tipo:</strong> <?php echo htmlspecialchars($medida['tipo']); ?></p>
                    
                    <p style="margin-top: 20px; color: #c53030;">
                        <strong>⚠️ Esta medida está siendo utilizada en:</strong>
                    </p>
                    
                    <ul>
                        <li><?php echo $lotes_con_medida; ?> lote(s)</li>
                        <li><?php echo $rollos_con_medida; ?> rollo(s)</li>
                    </ul>
                    
                    <?php if ($lotes_con_medida > 0): ?>
                    <h3>Lotes que usan esta medida:</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Número</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $db->prepare("
                                SELECT numero, estado, fecha_creacion 
                                FROM lotes 
                                WHERE medida_lote_id = ? OR medida_rollo_id = ?
                                ORDER BY fecha_creacion DESC
                                LIMIT 10
                            ");
                            $stmt->execute([$medida_id, $medida_id]);
                            while ($lote = $stmt->fetch(PDO::FETCH_ASSOC)):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($lote['numero']); ?></td>
                                <td><?php echo $lote['estado'] == 'abierto' ? '🔓 Abierto' : '🔒 Cerrado'; ?></td>
                                <td><?php echo $lote['fecha_creacion']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
                
                <p style="color: #718096; margin: 20px 0;">
                    <strong>Para eliminar esta medida primero debe:</strong><br>
                    1. Cambiar la medida en todos los lotes y rollos que la usan<br>
                    2. O esperar a que los lotes sean eliminados/archivados
                </p>
                
                <div class="buttons">
                    <a href="../index.php#medidas-section" class="btn-secondary">
                        ✖️ Volver
                    </a>
                    <?php if ($medida['tipo'] != 'ambos'): ?>
                    <a href="cambiar_tipo_medida.php?id=<?php echo $medida_id; ?>&tipo=ambos" class="btn-primary">
                        🔄 Cambiar a tipo "Ambos"
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    // Pedir confirmación si no está en uso
    if (!isset($_POST['confirmado'])) {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Confirmar eliminación de medida</title>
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
                .medida-info {
                    background: #fff5f5;
                    padding: 20px;
                    border-radius: 8px;
                    margin: 15px 0;
                    border-left: 4px solid #e53e3e;
                }
                .medida-nombre {
                    font-size: 24px;
                    font-weight: bold;
                    color: #2d3748;
                    margin-bottom: 10px;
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
                <h2>Confirmar Eliminación de Medida</h2>
                
                <div class="medida-info">
                    <div class="medida-nombre"><?php echo htmlspecialchars($medida['nombre']); ?></div>
                    <p><strong>Descripción:</strong> <?php echo htmlspecialchars($medida['descripcion']); ?></p>
                    <p><strong>Tipo:</strong> <?php echo htmlspecialchars($medida['tipo']); ?></p>
                    <p><strong>Fecha creación:</strong> <?php echo $medida['created_at']; ?></p>
                </div>
                
                <p style="color: #718096; margin: 20px 0;">
                    <strong>¿Está seguro que desea eliminar esta medida?</strong><br>
                    La medida no podrá ser seleccionada para nuevos lotes o rollos.
                    Esta acción no se puede deshacer.
                </p>
                
                <form method="POST" action="eliminar_medida.php">
                    <input type="hidden" name="medida_id" value="<?php echo $medida_id; ?>">
                    <input type="hidden" name="confirmado" value="1">
                    
                    <div class="buttons">
                        <button type="submit" class="btn-danger">
                            🗑️ Sí, eliminar medida
                        </button>
                        <a href="../index.php#medidas-section" class="btn-secondary" style="text-decoration: none; display: inline-block;">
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
        $stmt = $db->prepare("DELETE FROM medidas WHERE id = ?");
        $stmt->execute([$medida_id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Medida " . $medida['nombre'] . " eliminada correctamente";
        } else {
            $_SESSION['error'] = 'No se pudo eliminar la medida';
        }
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Error al eliminar medida: " . $e->getMessage();
    }
    
} else {
    $_SESSION['error'] = 'No se especificó la medida a eliminar';
}

header('Location: ../index.php#medidas-section');
exit;
?>