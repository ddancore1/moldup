<?php
// controllers/generar_etiqueta_lote.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/qr_generator.php';

if (isset($_GET['lote_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $lote_id = intval($_GET['lote_id']);
    
    // Obtener lote
    $stmt = $db->prepare("SELECT * FROM lotes WHERE id = ?");
    $stmt->execute([$lote_id]);
    $lote = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($lote) {
        $qrGenerator = new QRGenerator();
        $qrData = $qrGenerator->generarQRLote($lote_id, $lote['numero']);
        
        if ($qrData) {
            // Mostrar etiqueta para imprimir
            header('Content-Type: text/html; charset=utf-8');
            echo $qrGenerator->generarEtiquetaLote($lote['numero'], $qrData);
            exit;
        }
    }
}

// Si hay error, mostrar mensaje
echo "<h2 style='color: red; text-align: center; margin-top: 50px;'>Error: Lote no encontrado o QR no generado</h2>";
?>