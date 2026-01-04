<?php
session_start();
require_once '../config/database.php';
require_once '../models/Empleado.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $empleado = new Empleado($db);
    $empleado->nombre = $_POST['nombre'] ?? '';
    $empleado->rol = $_POST['rol'] ?? '';
    $empleado->fecha_ingreso = date('Y-m-d');
    
    if (empty($empleado->nombre) || empty($empleado->rol)) {
        $_SESSION['error'] = 'Complete todos los campos';
        header('Location: ../index.php#empleados-section');
        exit;
    }
    
    if ($empleado->crear()) {
        $_SESSION['success'] = 'Empleado agregado correctamente';
    } else {
        $_SESSION['error'] = 'Error al agregar empleado';
    }
    
    header('Location: ../index.php#empleados-section');
    exit;
}
?>