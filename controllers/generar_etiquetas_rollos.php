<?php
// controllers/generar_etiquetas_rollos.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/qr_generator.php';

if (isset($_GET['lote_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $lote_id = intval($_GET['lote_id']);
    
    // Obtener rollos del lote
    $stmt = $db->prepare("SELECT * FROM rollos WHERE lote_id = ? ORDER BY numero_en_lote");
    $stmt->execute([$lote_id]);
    $rollos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($rollos && count($rollos) > 0) {
        $qrGenerator = new QRGenerator();
        $rollosConQR = [];
        
        foreach ($rollos as $rollo) {
            $qrRollo = $qrGenerator->generarQRRollo($rollo['id'], $rollo['numero']);
            if ($qrRollo) {
                $rollosConQR[] = [
                    'numero' => $rollo['numero'],
                    'qr_path' => $qrRollo['filepath']
                ];
            }
        }
        
        if (count($rollosConQR) > 0) {
            // Mostrar etiquetas para imprimir
            header('Content-Type: text/html; charset=utf-8');
            echo $qrGenerator->generarEtiquetasRollos($rollosConQR);
            exit;
        }
    }
}

// Si hay error, mostrar mensaje
echo "<h2 style='color: red; text-align: center; margin-top: 50px;'>Error: No hay rollos para este lote o no se pudieron generar los QR</h2>";
?>