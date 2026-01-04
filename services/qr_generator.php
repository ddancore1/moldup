<?php
// services/qr_generator.php
require_once __DIR__ . '/../vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;

class QRGenerator {
    
    // Cambia esto por la URL real de tu página de usuario
    private $baseUrl = "http://localhost/moldup/user_web/pagina_usuario.php"; 
    
    public function generarQRLote($loteId, $loteNumero) {
        $url = $this->baseUrl . "?tipo=lote&codigo=" . urlencode($loteNumero);
        return $this->generarQR($url, $loteNumero);
    }
    
    public function generarQRRollo($rolloId, $rolloNumero) {
        $url = $this->baseUrl . "?tipo=rollo&codigo=" . urlencode($rolloNumero);
        return $this->generarQR($url, $rolloNumero);
    }
    
    private function generarQR($data, $label = '') {
        $tempDir = __DIR__ . '/../temp/';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        try {
            $qrCode = QrCode::create($data)
                ->setEncoding(new Encoding('UTF-8'))
                ->setErrorCorrectionLevel(new ErrorCorrectionLevelHigh())
                ->setSize(300)
                ->setMargin(10)
                ->setForegroundColor(new Color(0, 0, 0))
                ->setBackgroundColor(new Color(255, 255, 255));
                
            $writer = new PngWriter();
            $result = $writer->write($qrCode);
            
            $filename = 'temp_qr_' . md5($data . time()) . '.png';
            $filepath = $tempDir . $filename;
            
            $result->saveToFile($filepath);
            
            return [
                'filepath' => $filepath,
                'filename' => $filename,
                'data' => $data,
                'url_path' => '../temp/' . $filename
            ];
            
        } catch (Exception $e) {
            error_log("Error generando QR: " . $e->getMessage());
            return false;
        }
    }
    
    public function generarEtiquetaLote($loteNumero, $qrData) {
        $qrUrl = $this->getWebPath($qrData['filepath']);
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Etiqueta Lote ' . htmlspecialchars($loteNumero) . '</title>
            <style>
                @page {
                    size: 100mm 70mm;
                    margin: 0;
                }
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 0;
                    padding: 0;
                    width: 100mm;
                    height: 70mm;
                }
                .etiqueta {
                    width: 100mm;
                    height: 70mm;
                    border: 2px solid #000;
                    padding: 5mm;
                    text-align: center;
                    box-sizing: border-box;
                    position: relative;
                }
                .controlado {
                    font-size: 14px;
                    font-weight: bold;
                    margin-bottom: 3mm;
                    color: #000;
                    text-transform: uppercase;
                }
                .qr-container {
                    margin: 2mm auto;
                }
                .qr-container img {
                    width: 50mm;
                    height: 50mm;
                    display: block;
                    margin: 0 auto;
                }
                .lote-numero {
                    font-size: 18px;
                    font-weight: bold;
                    margin-top: 3mm;
                    color: #000;
                }
                .sistema {
                    font-size: 10px;
                    margin-top: 2mm;
                    color: #666;
                    position: absolute;
                    bottom: 5mm;
                    width: calc(100% - 10mm);
                    text-align: center;
                }
                @media print {
                    .no-print { display: none !important; }
                    body { 
                        margin: 0 !important;
                        padding: 0 !important;
                    }
                    .etiqueta { 
                        border: 2px solid #000 !important;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                }
                .actions {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: white;
                    padding: 15px;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                    z-index: 1000;
                }
                .actions button {
                    display: block;
                    width: 100%;
                    padding: 10px;
                    margin: 5px 0;
                    background: #3498db;
                    color: white;
                    border: none;
                    border-radius: 5px;
                    cursor: pointer;
                    font-size: 14px;
                }
                .actions button:hover {
                    background: #2980b9;
                }
            </style>
        </head>
        <body>
            <div class="actions no-print">
                <button onclick="window.print()">🖨️ Imprimir</button>
                <button onclick="descargarQR()">💾 Descargar QR</button>
                <button onclick="window.close()">❌ Cerrar</button>
            </div>
            
            <div class="etiqueta">
                <div class="controlado">CONTROLADO</div>
                <div class="qr-container">
                    <img src="' . $qrUrl . '" alt="QR Lote">
                </div>
                <div class="lote-numero">LOTE ' . htmlspecialchars($loteNumero) . '</div>
                <div class="sistema">MOLDUP - Sistema de Gestión</div>
            </div>
            
            <script>
            function descargarQR() {
                var link = document.createElement("a");
                link.download = "QR_LOTE_' . htmlspecialchars($loteNumero) . '.png";
                link.href = "' . $qrUrl . '";
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
            
            // Imprimir automáticamente si se abre en ventana nueva
            if (window.opener) {
                setTimeout(function() {
                    window.print();
                }, 500);
            }
            </script>
        </body>
        </html>';
        
        return $html;
    }
    
    public function generarEtiquetasRollos($rollosData) {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Etiquetas de Rollos</title>
            <style>
                @page {
                    size: A4;
                    margin: 10mm;
                }
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 0;
                    padding: 0;
                }
                .rollo-item {
                    width: 70mm;
                    height: 50mm;
                    border: 1px solid #000;
                    padding: 5mm;
                    text-align: center;
                    page-break-inside: avoid;
                    display: inline-block;
                    margin: 0 5mm 5mm 0;
                    box-sizing: border-box;
                    vertical-align: top;
                }
                .controlado {
                    font-size: 12px;
                    font-weight: bold;
                    margin-bottom: 3mm;
                    color: #000;
                    text-transform: uppercase;
                }
                .rollo-qr {
                    margin: 2mm auto;
                }
                .rollo-qr img {
                    width: 35mm;
                    height: 35mm;
                    display: block;
                    margin: 0 auto;
                }
                .rollo-numero {
                    font-size: 14px;
                    font-weight: bold;
                    margin-top: 2mm;
                    color: #000;
                }
                @media print {
                    .no-print { display: none !important; }
                    .rollo-item { 
                        border: 1px solid #000 !important;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                }
                .actions {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: white;
                    padding: 15px;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                    z-index: 1000;
                }
                .actions button {
                    display: block;
                    width: 100%;
                    padding: 10px;
                    margin: 5px 0;
                    background: #2ecc71;
                    color: white;
                    border: none;
                    border-radius: 5px;
                    cursor: pointer;
                    font-size: 14px;
                }
                .actions button:hover {
                    background: #27ae60;
                }
            </style>
        </head>
        <body>
            <div class="actions no-print">
                <button onclick="window.print()">🖨️ Imprimir Todas</button>
                <button onclick="window.close()">❌ Cerrar</button>
            </div>';
        
        foreach ($rollosData as $index => $rollo) {
            $qrUrl = $this->getWebPath($rollo['qr_path']);
            $html .= '
            <div class="rollo-item">
                <div class="controlado">CONTROLADO</div>
                <div class="rollo-qr">
                    <img src="' . $qrUrl . '" alt="QR Rollo">
                </div>
                <div class="rollo-numero">' . htmlspecialchars($rollo['numero']) . '</div>
            </div>';
        }
        
        $html .= '
            <script>
            // Imprimir automáticamente si se abre en ventana nueva
            if (window.opener) {
                setTimeout(function() {
                    window.print();
                }, 1000);
            }
            </script>
        </body>
        </html>';
        
        return $html;
    }
    
    private function getWebPath($filepath) {
        // Convertir ruta absoluta a ruta web
        $basePath = __DIR__ . '/../';
        $relativePath = str_replace($basePath, '', $filepath);
        return '../' . str_replace('\\', '/', $relativePath);
    }
}
?>