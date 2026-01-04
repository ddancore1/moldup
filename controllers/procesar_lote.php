<?php
session_start();
require_once '../config/database.php';
require_once '../models/Lote.php';
require_once '../models/Rollo.php';

// Verificar si es una petición AJAX
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Inicializar conexión
    $database = new Database();
    $db = $database->getConnection();
    
    $loteModel = new Lote($db);
    $rolloModel = new Rollo($db);
    
    // Verificar si ya hay un lote abierto
    $loteActual = $loteModel->obtenerLoteActual();
    
    if ($loteActual && $loteActual['estado'] == 'abierto') {
        echo json_encode([
            'success' => false,
            'message' => 'Ya hay un lote abierto. Debe cerrarlo antes de crear uno nuevo.',
            'lote_actual' => $loteActual['numero']
        ]);
        exit;
    }
    
    // Obtener datos del formulario
    $cantidad_rollos = intval($_POST['cantidad_rollos'] ?? 20);
    $medida_lote_id = intval($_POST['medida_lote_id'] ?? 0);
    $medida_rollo_id = intval($_POST['medida_rollo_id'] ?? 0);
    $empleado_produccion_id = intval($_POST['empleado_produccion_id'] ?? 0);
    $empleado_calidad_id = intval($_POST['empleado_calidad_id'] ?? 0);
    $observaciones = $_POST['observaciones'] ?? '';
    
    // Validaciones
    if ($cantidad_rollos < 1 || $cantidad_rollos > 1000) {
        echo json_encode(['success' => false, 'message' => 'La cantidad de rollos debe estar entre 1 y 1000']);
        exit;
    }
    
    if (!$medida_lote_id || !$medida_rollo_id || !$empleado_produccion_id || !$empleado_calidad_id) {
        echo json_encode(['success' => false, 'message' => 'Complete todos los campos obligatorios']);
        exit;
    }
    
    // Iniciar transacción
    $db->beginTransaction();
    
    try {
        // Crear el lote
        $lote = new Lote($db);
        $lote->numero = $lote->generarNumeroLote();
        $lote->estado = 'abierto';
        $lote->fecha_creacion = date('Y-m-d');
        $lote->hora_creacion = date('H:i:s');
        $lote->cantidad_rollos = $cantidad_rollos;
        $lote->cantidad_maxima = $cantidad_rollos + 100;
        $lote->medida_lote_id = $medida_lote_id;
        $lote->medida_rollo_id = $medida_rollo_id;
        $lote->empleado_produccion_id = $empleado_produccion_id;
        $lote->empleado_calidad_id = $empleado_calidad_id;
        $lote->observaciones = $observaciones;
        
        $lote_id = $lote->crear();
        
        if (!$lote_id) {
            throw new Exception('Error al crear el lote');
        }
        
        // Crear rollos
        for ($i = 1; $i <= $cantidad_rollos; $i++) {
            $rollo = new Rollo($db);
            $rollo->numero = $rolloModel->generarNumeroRollo();
            $rollo->lote_id = $lote_id;
            $rollo->numero_en_lote = $i;
            $rollo->medida_id = $medida_rollo_id;
            $rollo->empleado_produccion_id = $empleado_produccion_id;
            $rollo->empleado_calidad_id = $empleado_calidad_id;
            $rollo->fecha = date('Y-m-d');
            $rollo->hora = date('H:i:s');
            $rollo->tipo = 'normal';
            $rollo->es_individual = false;
            
            if (!$rollo->crear()) {
                throw new Exception('Error al crear el rollo ' . $i);
            }
        }
        
        // Confirmar transacción
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => "Lote {$lote->numero} creado con {$cantidad_rollos} rollos",
            'lote_id' => $lote_id,
            'lote_numero' => $lote->numero
        ]);
        
    } catch (Exception $e) {
        // Revertir transacción
        $db->rollBack();
        
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    
} else {
    // Redireccionar si no es POST
    header('Location: ../index.php');
    exit;
}
?>