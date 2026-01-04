<?php
session_start();
require_once '../config/database.php';
require_once '../models/Lote.php';
require_once '../models/Rollo.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $loteModel = new Lote($db);
    $rolloModel = new Rollo($db);
    
    // Verificar lote actual
    $loteActual = $loteModel->obtenerLoteActual();
    
    if (!$loteActual || $loteActual['estado'] != 'abierto') {
        $_SESSION['error'] = 'No hay un lote activo para agregar rollos';
        header('Location: ../index.php');
        exit;
    }
    
    $cantidad = intval($_POST['cantidad'] ?? 1);
    $tipo = $_POST['tipo_rollo'] ?? 'normal';
    
    if ($cantidad < 1 || $cantidad > 20) {
        $_SESSION['error'] = 'La cantidad debe estar entre 1 y 20';
        header('Location: ../index.php');
        exit;
    }
    
    // Obtener número actual de rollos en el lote
    $rollosActuales = $rolloModel->obtenerPorLote($loteActual['id']);
    $numeroEnLote = count($rollosActuales) + 1;
    
    // Agregar rollos individuales
    for ($i = 0; $i < $cantidad; $i++) {
        $rollo = new Rollo($db);
        $rollo->numero = $rolloModel->generarNumeroRollo();
        $rollo->lote_id = $loteActual['id'];
        $rollo->numero_en_lote = $numeroEnLote + $i;
        $rollo->medida_id = $loteActual['medida_rollo_id'];
        $rollo->empleado_produccion_id = $loteActual['empleado_produccion_id'];
        $rollo->empleado_calidad_id = $loteActual['empleado_calidad_id'];
        $rollo->fecha = date('Y-m-d');
        $rollo->hora = date('H:i:s');
        $rollo->tipo = $tipo;
        $rollo->es_individual = true;
        
        if (!$rollo->crear()) {
            $_SESSION['error'] = 'Error al agregar rollo individual';
            header('Location: ../index.php');
            exit;
        }
    }
    
    $_SESSION['success'] = "{$cantidad} rollo(s) individual(es) agregado(s) al lote {$loteActual['numero']}";
    header('Location: ../index.php');
    exit;
}
?>