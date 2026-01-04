<?php
// Setup automático del sistema
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Setup - Sistema de Gestión de Rollos</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .step { margin: 20px 0; padding: 20px; border-left: 4px solid #3498db; background: #f8f9fa; }
        .success { color: #27ae60; }
        .error { color: #e74c3c; }
        .info { color: #3498db; }
        .actions { margin-top: 30px; }
        button { padding: 10px 20px; background: #3498db; color: white; border: none; cursor: pointer; }
        pre { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛠️ Setup del Sistema de Gestión de Rollos</h1>';

// Verificar PHP
echo '<div class="step">';
echo '<h2>1. Verificación de PHP</h2>';
echo '<p>Versión PHP: <strong>' . phpversion() . '</strong></p>';

// Verificar extensiones
$required_extensions = ['mysqli', 'json', 'mbstring', 'session'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo '<p class="success">✅ Extensión ' . $ext . ' cargada</p>';
    } else {
        echo '<p class="error">❌ Extensión ' . $ext . ' NO cargada</p>';
    }
}
echo '</div>';

// Configurar base de datos
echo '<div class="step">';
echo '<h2>2. Configuración de Base de Datos</h2>';

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'sistema_rollos';

try {
    $conn = new mysqli($host, $user, $pass);
    
    if ($conn->connect_error) {
        throw new Exception("Error conectando a MySQL: " . $conn->connect_error);
    }
    
    echo '<p class="success">✅ Conectado a MySQL Server</p>';
    
    // Crear base de datos
    $sql = "CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql)) {
        echo '<p class="success">✅ Base de datos creada: ' . $dbname . '</p>';
    } else {
        echo '<p class="error">❌ Error creando base de datos: ' . $conn->error . '</p>';
    }
    
    $conn->select_db($dbname);
    
    // Crear tablas
    include_once 'config.php';
    crearTablas($conn);
    
    echo '<p class="success">✅ Tablas creadas correctamente</p>';
    
    $conn->close();
    
} catch (Exception $e) {
    echo '<p class="error">❌ Error: ' . $e->getMessage() . '</p>';
    echo '<p>Verifique que MySQL esté ejecutándose y las credenciales sean correctas.</p>';
}
echo '</div>';

// Crear archivo config.php
echo '<div class="step">';
echo '<h2>3. Archivos de Configuración</h2>';

$config_content = '<?php
define("DB_HOST", "' . $host . '");
define("DB_USER", "' . $user . '");
define("DB_PASS", "' . $pass . '");
define("DB_NAME", "' . $dbname . '");
?>';

if (file_put_contents('config.php', $config_content)) {
    echo '<p class="success">✅ Archivo config.php creado</p>';
} else {
    echo '<p class="error">❌ Error creando config.php</p>';
}

// Verificar directorios
$directorios = ['api', 'export', 'css', 'js'];
foreach ($directorios as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
        echo '<p class="success">✅ Directorio ' . $dir . '/ creado</p>';
    } else {
        echo '<p class="info">📁 Directorio ' . $dir . '/ ya existe</p>';
    }
}
echo '</div>';

// Resumen final
echo '<div class="step">';
echo '<h2>4. Resumen del Setup</h2>';

echo '<h3>Credenciales por defecto:</h3>';
echo '<pre>Usuario: admin
Contraseña: admin123</pre>';

echo '<h3>Estructura del sistema:</h3>';
echo '<pre>';
echo 'sistema_rollos/
├── index.html              (Página principal)
├── login.html              (Sistema de login)
├── config.php              (Configuración BD)
├── setup.php               (Este instalador)
├── api/                    (APIs backend)
├── export/                 (Generación PDF)
├── css/                    (Estilos)
└── js/                     (JavaScript)
</pre>';
echo '</div>';

// Acciones
echo '<div class="actions">';
echo '<a href="login.html"><button>🔐 Ir al Login</button></a>';
echo '<a href="#" onclick="location.reload()"><button>🔄 Verificar de nuevo</button></a>';
echo '</div>';

echo '</div></body></html>';
?>