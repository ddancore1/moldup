<?php
// controllers/cerrar_lote.php
session_start();
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $lote_id = intval($_POST['lote_id'] ?? 0);
    
    if ($lote_id > 0) {
        // Obtener información del lote
        $stmt = $db->prepare("SELECT * FROM lotes WHERE id = ?");
        $stmt->execute([$lote_id]);
        $lote = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$lote) {
            $_SESSION['error'] = 'Lote no encontrado';
            header('Location: ../index.php');
            exit;
        }
        
        // Cerrar el lote
        $stmt = $db->prepare("UPDATE lotes SET estado = 'cerrado', fecha_cierre = CURDATE(), hora_cierre = CURTIME() WHERE id = ?");
        $stmt->execute([$lote_id]);
        
        if ($stmt->rowCount() > 0) {
            // Incluir el generador de QR
            require_once __DIR__ . '/../services/qr_generator.php';
            
            // Generar QR para el lote
            $qrGenerator = new QRGenerator();
            $qrLote = $qrGenerator->generarQRLote($lote_id, $lote['numero']);
            
            if (!$qrLote) {
                $_SESSION['error'] = 'Error generando QR del lote';
                header('Location: ../index.php');
                exit;
            }
            
            // Guardar datos del QR en la base de datos
            $stmt = $db->prepare("UPDATE lotes SET qr_data = ? WHERE id = ?");
            $stmt->execute([json_encode($qrLote), $lote_id]);
            
            // Obtener rollos del lote
            $stmt = $db->prepare("SELECT * FROM rollos WHERE lote_id = ?");
            $stmt->execute([$lote_id]);
            $rollos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mostrar ventana con opciones de descarga
            ?>
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>QR Generados - Lote <?php echo $lote['numero']; ?></title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        min-height: 100vh;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        margin: 0;
                        padding: 20px;
                    }
                    .qr-modal {
                        background: white;
                        border-radius: 20px;
                        padding: 40px;
                        text-align: center;
                        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
                        max-width: 700px;
                        width: 100%;
                        animation: slideUp 0.5s ease;
                    }
                    @keyframes slideUp {
                        from { transform: translateY(50px); opacity: 0; }
                        to { transform: translateY(0); opacity: 1; }
                    }
                    .success-icon {
                        font-size: 80px;
                        color: #4CAF50;
                        margin-bottom: 20px;
                        animation: pulse 2s infinite;
                    }
                    @keyframes pulse {
                        0% { transform: scale(1); }
                        50% { transform: scale(1.1); }
                        100% { transform: scale(1); }
                    }
                    h1 {
                        color: #333;
                        margin-bottom: 10px;
                        font-size: 28px;
                    }
                    .lote-info {
                        background: #f8f9fa;
                        padding: 20px;
                        border-radius: 15px;
                        margin: 25px 0;
                        border-left: 6px solid #3498db;
                        text-align: left;
                    }
                    .info-row {
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 8px;
                        padding-bottom: 8px;
                        border-bottom: 1px solid #e0e0e0;
                    }
                    .info-label {
                        font-weight: bold;
                        color: #2c3e50;
                        min-width: 120px;
                    }
                    .info-value {
                        color: #34495e;
                        text-align: right;
                    }
                    .qr-preview {
                        margin: 25px auto;
                        padding: 15px;
                        background: white;
                        border-radius: 15px;
                        border: 3px solid #3498db;
                        max-width: 200px;
                        box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
                    }
                    .qr-preview img {
                        max-width: 100%;
                        height: auto;
                        border-radius: 8px;
                    }
                    .preview-label {
                        font-size: 12px;
                        color: #7f8c8d;
                        margin-top: 8px;
                    }
                    .buttons-container {
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 20px;
                        margin-top: 35px;
                    }
                    @media (max-width: 600px) {
                        .buttons-container {
                            grid-template-columns: 1fr;
                        }
                    }
                    .qr-btn {
                        padding: 20px;
                        border: none;
                        border-radius: 15px;
                        font-size: 17px;
                        font-weight: bold;
                        cursor: pointer;
                        transition: all 0.3s;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: center;
                        gap: 12px;
                        text-decoration: none;
                        color: white;
                        min-height: 100px;
                    }
                    .qr-btn:hover {
                        transform: translateY(-5px);
                        box-shadow: 0 15px 30px rgba(0,0,0,0.2);
                    }
                    .btn-lote {
                        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
                    }
                    .btn-rollos {
                        background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
                    }
                    .btn-close {
                        background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
                        grid-column: span 2;
                        padding: 18px;
                        flex-direction: row;
                    }
                    @media (max-width: 600px) {
                        .btn-close {
                            grid-column: span 1;
                        }
                    }
                    .btn-icon {
                        font-size: 32px;
                    }
                    .btn-text {
                        font-size: 16px;
                    }
                    .stats {
                        display: flex;
                        justify-content: space-around;
                        margin: 25px 0;
                        padding: 20px;
                        background: linear-gradient(135deg, #f1f8ff 0%, #e3f2fd 100%);
                        border-radius: 15px;
                        border: 2px solid #bbdefb;
                    }
                    .stat-item {
                        text-align: center;
                        flex: 1;
                    }
                    .stat-number {
                        font-size: 32px;
                        font-weight: bold;
                        color: #3498db;
                        display: block;
                    }
                    .stat-label {
                        font-size: 13px;
                        color: #546e7a;
                        margin-top: 5px;
                        text-transform: uppercase;
                        letter-spacing: 1px;
                    }
                    .footer-note {
                        color: #95a5a6;
                        font-size: 13px;
                        margin-top: 25px;
                        padding-top: 15px;
                        border-top: 1px solid #ecf0f1;
                    }
                </style>
            </head>
            <body>
                <div class="qr-modal">
                    <div class="success-icon">✅</div>
                    <h1>✅ Lote Cerrado Exitosamente</h1>
                    
                    <div class="lote-info">
                        <div class="info-row">
                            <span class="info-label">LOTE:</span>
                            <span class="info-value" style="font-size: 22px; font-weight: bold; color: #2c3e50;">
                                <?php echo htmlspecialchars($lote['numero']); ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Fecha:</span>
                            <span class="info-value"><?php echo date('d/m/Y'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Hora:</span>
                            <span class="info-value"><?php echo date('H:i:s'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Estado:</span>
                            <span class="info-value" style="color: #e74c3c; font-weight: bold;">CERRADO</span>
                        </div>
                    </div>
                    
                    <div class="stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo count($rollos); ?></span>
                            <span class="stat-label">Rollos Creados</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $lote['cantidad_rollos']; ?></span>
                            <span class="stat-label">Total Programado</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">100%</span>
                            <span class="stat-label">Completado</span>
                        </div>
                    </div>
                    
                    <div class="qr-preview">
                        <img src="<?php echo str_replace('../', '', $qrLote['url_path']); ?>" 
                             alt="QR Lote <?php echo $lote['numero']; ?>">
                        <div class="preview-label">Vista previa del QR</div>
                    </div>
                    
                    <h2 style="color: #2c3e50; margin: 30px 0 20px 0;">📱 Generar Etiquetas con QR</h2>
                    
                    <div class="buttons-container">
                        <a href="generar_etiqueta_lote.php?lote_id=<?php echo $lote_id; ?>" 
                           class="qr-btn btn-lote" target="_blank">
                            <span class="btn-icon">🏷️</span>
                            <span class="btn-text">Etiqueta del Lote<br><small>(1 etiqueta)</small></span>
                        </a>
                        
                        <a href="generar_etiquetas_rollos.php?lote_id=<?php echo $lote_id; ?>" 
                           class="qr-btn btn-rollos" target="_blank">
                            <span class="btn-icon">🏷️🏷️</span>
                            <span class="btn-text">Etiquetas de Rollos<br><small>(<?php echo count($rollos); ?> etiquetas)</small></span>
                        </a>
                        
                        <a href="../index.php" class="qr-btn btn-close">
                            <span class="btn-icon">🏠</span>
                            <span class="btn-text">Volver al Sistema Principal</span>
                        </a>
                    </div>
                    
                    <div class="footer-note">
                        <p>Los códigos QR redirigen al sistema de control MOLDUP</p>
                        <p style="font-size: 11px; margin-top: 5px;">URL: <?php echo $qrLote['data']; ?></p>
                    </div>
                </div>
                
                <script>
                // Abrir automáticamente la etiqueta del lote en nueva ventana
                setTimeout(function() {
                    window.open('generar_etiqueta_lote.php?lote_id=<?php echo $lote_id; ?>', 
                                'etiqueta_lote', 
                                'width=400,height=500,scrollbars=no,resizable=no');
                }, 1000);
                </script>
            </body>
            </html>
            <?php
            exit;
            
        } else {
            $_SESSION['error'] = 'No se pudo cerrar el lote';
            header('Location: ../index.php');
            exit;
        }
    }
}

header('Location: ../index.php');
exit;
?>