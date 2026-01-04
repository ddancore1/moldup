<?php
session_start();

// Mostrar errores para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Incluir configuración
require_once 'config/database.php';

// Inicializar conexión
$database = new Database();
$db = null;

try {
    $db = $database->getConnection();
} catch (Exception $e) {
    $error_conexion = "Error de conexión: " . $e->getMessage();
}

// Función para obtener datos
function obtenerDatos($db) {
    $datos = ['empleados' => [], 'medidas' => [], 'lote_actual' => null, 'rollos' => [], 'lotes' => []];
    
    if (!$db) return $datos;
    
    try {
        // Empleados
        $stmt = $db->query("SELECT * FROM empleados WHERE activo = 1 ORDER BY nombre");
        $datos['empleados'] = $stmt->fetchAll();
        
        // Medidas
        $stmt = $db->query("SELECT * FROM medidas ORDER BY nombre");
        $datos['medidas'] = $stmt->fetchAll();
        
        // Lote actual
        $stmt = $db->query("SELECT * FROM lotes WHERE estado = 'abierto' ORDER BY id DESC LIMIT 1");
        $datos['lote_actual'] = $stmt->fetch();
        
        // Rollos del lote actual
        if ($datos['lote_actual']) {
            $stmt = $db->prepare("SELECT * FROM rollos WHERE lote_id = ? ORDER BY numero_en_lote");
            $stmt->execute([$datos['lote_actual']['id']]);
            $datos['rollos'] = $stmt->fetchAll();
        }
        
        // Todos los lotes
        $stmt = $db->query("SELECT * FROM lotes ORDER BY fecha_creacion DESC");
        $datos['lotes'] = $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Error obteniendo datos: " . $e->getMessage());
    }
    
    return $datos;
}

// Obtener datos
$datos = $db ? obtenerDatos($db) : [];

// Mensajes de sesión
$mensaje_exito = $_SESSION['success'] ?? '';
$mensaje_error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOLDUP - Gestión de Rollos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php if (isset($error_conexion)): ?>
    <div class="error-conexion">
        <h2>⚠️ Error de conexión</h2>
        <p><?php echo $error_conexion; ?></p>
        <p>Por favor, ejecuta <a href="setup.php">setup.php</a> primero.</p>
    </div>
    <?php endif; ?>
    
    <?php if ($mensaje_exito): ?>
    <div class="notification success">
        ✅ <?php echo htmlspecialchars($mensaje_exito); ?>
    </div>
    <?php endif; ?>
    
    <?php if ($mensaje_error): ?>
    <div class="notification error">
        ❌ <?php echo htmlspecialchars($mensaje_error); ?>
    </div>
    <?php endif; ?>
    
    <div class="container">
        <header class="header">
            <div class="logo">
                <i class="fas fa-cogs"></i>
                <h1>MOLDUP</h1>
                <p class="tagline">Gestión de Rollos</p>
            </div>
            <div class="fecha">
                <i class="fas fa-calendar-alt"></i>
                <?php echo date('d/m/Y'); ?>
            </div>
        </header>
        
        <nav class="navbar">
            <a href="#" class="nav-link active" data-section="produccion">
                <i class="fas fa-plus-circle"></i> Crear Lote
            </a>
            <a href="#" class="nav-link" data-section="lotes">
                <i class="fas fa-boxes"></i> Ver Lotes
            </a>
            <a href="#" class="nav-link" data-section="empleados">
                <i class="fas fa-users"></i> Empleados
            </a>
            <a href="#" class="nav-link" data-section="medidas">
                <i class="fas fa-ruler"></i> Medidas
            </a>
        </nav>
        
        <main class="main-content">
            <!-- Sección Producción -->
            <section id="produccion-section" class="content-section active">
                <div class="card">
                    <h2><i class="fas fa-play-circle"></i> Crear Nuevo Lote</h2>
                    
                    <form id="lote-form" action="controllers/procesar_lote.php" method="POST">
                        <div class="form-group">
                            <label for="cantidad-rollos">Cantidad de Rollos:</label>
                            <input type="number" id="cantidad-rollos" name="cantidad_rollos" min="1" max="1000" value="20" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="medida-lote">Medida del Lote:</label>
                                <select id="medida-lote" name="medida_lote_id" required>
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($datos['medidas'] as $medida): ?>
                                        <?php if (in_array($medida['tipo'], ['lote', 'ambos'])): ?>
                                            <option value="<?php echo $medida['id']; ?>">
                                                <?php echo htmlspecialchars($medida['nombre']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="medida-rollo">Medida por Rollo:</label>
                                <select id="medida-rollo" name="medida_rollo_id" required>
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($datos['medidas'] as $medida): ?>
                                        <?php if (in_array($medida['tipo'], ['rollo', 'ambos'])): ?>
                                            <option value="<?php echo $medida['id']; ?>">
                                                <?php echo htmlspecialchars($medida['nombre']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="empleado-produccion">Producción:</label>
                                <select id="empleado-produccion" name="empleado_produccion_id" required>
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($datos['empleados'] as $empleado): ?>
                                        <?php if ($empleado['rol'] == 'produccion'): ?>
                                            <option value="<?php echo $empleado['id']; ?>">
                                                <?php echo htmlspecialchars($empleado['nombre']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="empleado-calidad">Calidad:</label>
                                <select id="empleado-calidad" name="empleado_calidad_id" required>
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($datos['empleados'] as $empleado): ?>
                                        <?php if ($empleado['rol'] == 'calidad'): ?>
                                            <option value="<?php echo $empleado['id']; ?>">
                                                <?php echo htmlspecialchars($empleado['nombre']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="observaciones">Observaciones:</label>
                            <textarea id="observaciones" name="observaciones" rows="2"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Crear Lote
                        </button>
                        
                        <?php if ($datos['lote_actual']): ?>
                        <button type="button" id="cerrar-lote-btn" class="btn btn-warning">
                             <i class="fas fa-qrcode"></i> Cerrar Lote y Generar QR
                        </button>

                        
                        <button type="button" id="eliminar-lote-btn" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Eliminar Lote
                        </button>
                        <?php endif; ?>
                    </form>
                </div>
                
                <?php if ($datos['lote_actual']): ?>
                <div class="card">
                    <h3>Lote Actual: <?php echo htmlspecialchars($datos['lote_actual']['numero']); ?></h3>
                    <p>Rollos: <?php echo count($datos['rollos']); ?> | Estado: <?php echo $datos['lote_actual']['estado']; ?></p>
                    
                    <div class="rollos-lista">
                        <?php foreach ($datos['rollos'] as $rollo): ?>
                        <div class="rollo-item">
                            <span class="rollo-numero"><?php echo htmlspecialchars($rollo['numero']); ?></span>
                            <span class="rollo-posicion">Posición: <?php echo $rollo['numero_en_lote']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button id="agregar-rollo-btn" class="btn btn-secondary">
                        <i class="fas fa-plus"></i> Agregar Rollo Individual
                    </button>
                </div>
                <?php endif; ?>
            </section>
            
            <!-- Sección Lotes -->
            <section id="lotes-section" class="content-section">
                <div class="card">
                    <h2><i class="fas fa-boxes"></i> Lotes Creados</h2>
                    
                    <div class="lotes-grid">
                        <?php foreach ($datos['lotes'] as $lote): ?>
                        <div class="lote-card">
                            <div class="lote-header">
                                <h4><?php echo htmlspecialchars($lote['numero']); ?></h4>
                                <span class="lote-estado <?php echo $lote['estado']; ?>">
                                    <?php echo $lote['estado']; ?>
                                </span>
                            </div>
                            <p>Fecha: <?php echo $lote['fecha_creacion']; ?></p>
                            <button class="btn btn-sm ver-detalles" data-id="<?php echo $lote['id']; ?>">
                                <i class="fas fa-eye"></i> Ver
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            
            <!-- Sección Empleados -->
            <section id="empleados-section" class="content-section">
                <div class="card">
                    <h2><i class="fas fa-users"></i> Empleados</h2>
                    
                    <form action="controllers/procesar_empleado.php" method="POST" class="form-agregar">
                        <div class="form-row">
                            <input type="text" name="nombre" placeholder="Nombre completo" required>
                            <select name="rol" required>
                                <option value="">Rol</option>
                                <option value="produccion">Producción</option>
                                <option value="calidad">Calidad</option>
                            </select>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Agregar
                            </button>
                        </div>
                    </form>
                    
                    <div class="empleados-lista">
                        <?php foreach ($datos['empleados'] as $empleado): ?>
                        <div class="empleado-item">
                            <div class="empleado-info">
                                <strong><?php echo htmlspecialchars($empleado['nombre']); ?></strong>
                                <span class="rol <?php echo $empleado['rol']; ?>">
                                    <?php echo $empleado['rol']; ?>
                                </span>
                            </div>
                            <form action="controllers/desactivar_empleado.php" method="POST">
                                <input type="hidden" name="empleado_id" value="<?php echo $empleado['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('¿Desactivar?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            
            <!-- Sección Medidas -->
            <section id="medidas-section" class="content-section">
                <div class="card">
                    <h2><i class="fas fa-ruler"></i> Medidas</h2>
                    
                    <form action="controllers/procesar_medida.php" method="POST" class="form-agregar">
                        <div class="form-row">
                            <input type="text" name="nombre" placeholder="Ej: 6m, 80B" required>
                            <input type="text" name="descripcion" placeholder="Descripción">
                            <select name="tipo" required>
                                <option value="">Tipo</option>
                                <option value="lote">Lote</option>
                                <option value="rollo">Rollo</option>
                                <option value="ambos">Ambos</option>
                            </select>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Agregar
                            </button>
                        </div>
                    </form>
                    
                    <div class="medidas-lista">
                        <?php foreach ($datos['medidas'] as $medida): ?>
                        <div class="medida-item">
                            <div class="medida-info">
                                <strong><?php echo htmlspecialchars($medida['nombre']); ?></strong>
                                <span><?php echo htmlspecialchars($medida['descripcion']); ?></span>
                                <small>Tipo: <?php echo $medida['tipo']; ?></small>
                            </div>
                            <form action="controllers/eliminar_medida.php" method="POST">
                                <input type="hidden" name="medida_id" value="<?php echo $medida['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        </main>
        
        <footer class="footer">
            <p>MOLDUP v2.0 | Total Lotes: <?php echo count($datos['lotes']); ?></p>
        </footer>
    </div>
    
    <!-- Modal para agregar rollo -->
    <div id="modal-agregar-rollo" class="modal">
        <div class="modal-content">
            <h3>Agregar Rollo Individual</h3>
            <form action="controllers/procesar_rollo_individual.php" method="POST">
                <input type="hidden" name="lote_id" value="<?php echo $datos['lote_actual']['id'] ?? 0; ?>">
                
                <div class="form-group">
                    <label>Cantidad:</label>
                    <input type="number" name="cantidad" min="1" max="20" value="1">
                </div>
                
                <div class="form-group">
                    <label>Tipo:</label>
                    <select name="tipo_rollo">
                        <option value="normal">Normal</option>
                        <option value="extra">Extra</option>
                    </select>
                </div>
                
                <div class="modal-actions">
                    <button type="submit" class="btn btn-primary">Agregar</button>
                    <button type="button" class="btn btn-secondary cerrar-modal">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>