<?php
session_start();
require_once '../config/database.php';
require_once '../models/Medida.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $medida = new Medida($db);
    $medida->nombre = $_POST['nombre'] ?? '';
    $medida->descripcion = $_POST['descripcion'] ?? '';
    $medida->tipo = $_POST['tipo'] ?? 'ambos';
    
    if (empty($medida->nombre)) {
        $_SESSION['error'] = 'Ingrese un nombre para la medida';
        header('Location: ../index.php#medidas-section');
        exit;
    }
    
    if ($medida->crear()) {
        $_SESSION['success'] = 'Medida agregada correctamente';
    } else {
        $_SESSION['error'] = 'Error al agregar medida';
    }
    
    header('Location: ../index.php#medidas-section');
    exit;
}
?>