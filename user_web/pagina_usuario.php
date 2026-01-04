<?php

// Incluir configuración de base de datos
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Variables iniciales
$tipo = $_GET['tipo'] ?? '';
$codigo = $_GET['codigo'] ?? '';
$busqueda = $_POST['busqueda'] ?? '';
$mensaje_exito = '';
$mensaje_error = '';

// Datos del producto (lote o rollo)
$producto = null;
$datos_produccion = [];
$reclamos = [];

// Si viene por QR, buscar automáticamente
if ($tipo && $codigo) {
    $busqueda = $codigo;
    $_POST['busqueda'] = $codigo;
    $_POST['tipo_busqueda'] = $tipo;
}

// Procesar búsqueda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($busqueda)) {
    $tipo_busqueda = $_POST['tipo_busqueda'] ?? 'auto';
    
    try {
        // Si es "auto", determinar si es lote o rollo por el formato
        if ($tipo_busqueda === 'auto') {
            if (strpos(strtoupper($busqueda), 'LOTE-') === 0) {
                $tipo_busqueda = 'lote';
            } elseif (strpos(strtoupper($busqueda), 'ROLLO-') === 0) {
                $tipo_busqueda = 'rollo';
            }
        }
        
        if ($tipo_busqueda === 'lote') {
            // Buscar lote
            $stmt = $db->prepare("
                SELECT l.*, 
                       ml.nombre as medida_lote_nombre,
                       mr.nombre as medida_rollo_nombre,
                       ep.nombre as empleado_produccion_nombre,
                       ec.nombre as empleado_calidad_nombre
                FROM lotes l
                LEFT JOIN medidas ml ON l.medida_lote_id = ml.id
                LEFT JOIN medidas mr ON l.medida_rollo_id = mr.id
                LEFT JOIN empleados ep ON l.empleado_produccion_id = ep.id
                LEFT JOIN empleados ec ON l.empleado_calidad_id = ec.id
                WHERE l.numero LIKE ?
            ");
            $stmt->execute(['%' . $busqueda . '%']);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($producto) {
                // Obtener rollos del lote
                $stmt = $db->prepare("
                    SELECT r.*, m.nombre as medida_nombre
                    FROM rollos r
                    LEFT JOIN medidas m ON r.medida_id = m.id
                    WHERE r.lote_id = ?
                    ORDER BY r.numero_en_lote
                ");
                $stmt->execute([$producto['id']]);
                $datos_produccion = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
        } elseif ($tipo_busqueda === 'rollo') {
            // Buscar rollo
            $stmt = $db->prepare("
                SELECT r.*, 
                       l.numero as lote_numero,
                       l.estado as lote_estado,
                       m.nombre as medida_nombre,
                       ep.nombre as empleado_produccion_nombre,
                       ec.nombre as empleado_calidad_nombre
                FROM rollos r
                LEFT JOIN lotes l ON r.lote_id = l.id
                LEFT JOIN medidas m ON r.medida_id = m.id
                LEFT JOIN empleados ep ON r.empleado_produccion_id = ep.id
                LEFT JOIN empleados ec ON r.empleado_calidad_id = ec.id
                WHERE r.numero LIKE ?
            ");
            $stmt->execute(['%' . $busqueda . '%']);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($producto) {
                $datos_produccion = [$producto]; // Mostrar el rollo como dato principal
            }
        }
        
        if (!$producto) {
            $mensaje_error = 'No se encontró ningún producto con ese código.';
        }
        
    } catch (Exception $e) {
        $mensaje_error = 'Error al buscar: ' . $e->getMessage();
    }
}

// Procesar reclamo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_reclamo'])) {
    $nombre = $_POST['nombre_reclamo'] ?? '';
    $email = $_POST['email_reclamo'] ?? '';
    $mensaje = $_POST['mensaje_reclamo'] ?? '';
    $producto_id = $_POST['producto_id'] ?? '';
    $producto_tipo = $_POST['producto_tipo'] ?? '';
    
    if (empty($nombre) || empty($email) || empty($mensaje) || empty($producto_id)) {
        $mensaje_error = 'Complete todos los campos del reclamo.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje_error = 'Ingrese un email válido.';
    } else {
        try {
            // Guardar reclamo en la base de datos
            $stmt = $db->prepare("
                INSERT INTO reclamos 
                (producto_tipo, producto_id, producto_codigo, nombre, email, mensaje, fecha_creacion, estado)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), 'pendiente')
            ");
            
            $producto_codigo = $producto_tipo === 'lote' ? $producto['numero'] : $producto['numero'];
            
            $stmt->execute([
                $producto_tipo,
                $producto_id,
                $producto_codigo,
                $nombre,
                $email,
                $mensaje
            ]);
            
            $mensaje_exito = '✅ Reclamo enviado correctamente. Nos contactaremos a la brevedad.';
            
            // Enviar email de notificación (opcional)
            // $this->enviarEmailReclamo($nombre, $email, $mensaje, $producto_codigo);
            
        } catch (Exception $e) {
            $mensaje_error = 'Error al enviar el reclamo: ' . $e->getMessage();
        }
    }
}

// Obtener reclamos anteriores para este producto
if ($producto) {
    try {
        $producto_tipo = strpos(strtoupper($producto['numero']), 'LOTE-') === 0 ? 'lote' : 'rollo';
        $producto_codigo = $producto['numero'];
        
        $stmt = $db->prepare("
            SELECT * FROM reclamos 
            WHERE producto_codigo = ? 
            ORDER BY fecha_creacion DESC 
            LIMIT 5
        ");
        $stmt->execute([$producto_codigo]);
        $reclamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        // Silenciar error si la tabla no existe
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOLDUP - Verificación de Productos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3498db;
            --secondary: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --dark: #2c3e50;
            --light: #ecf0f1;
            --gray: #95a5a6;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .header {
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary) 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .content {
            padding: 30px;
        }
        
        .search-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border-left: 5px solid var(--primary);
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .form-group {
            flex: 1;
            min-width: 250px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .notification {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .notification.success {
            background: #d5f4e6;
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }
        
        .notification.error {
            background: #ffeaea;
            color: #e74c3c;
            border-left: 4px solid #e74c3c;
        }
        
        .product-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: 1px solid #e9ecef;
        }
        
        .info-card h3 {
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f5f5f5;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--dark);
        }
        
        .info-value {
            color: #34495e;
            text-align: right;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .badge-success {
            background: #d5f4e6;
            color: #27ae60;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-danger {
            background: #ffeaea;
            color: #e74c3c;
        }
        
        .rollos-list {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
        }
        
        .rollo-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid var(--primary);
        }
        
        .reclamo-section {
            background: #fffaf0;
            padding: 25px;
            border-radius: 15px;
            border-left: 5px solid var(--warning);
            margin-top: 30px;
        }
        
        .reclamo-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .reclamo-form .form-group:last-child {
            grid-column: 1 / -1;
        }
        
        .reclamos-list {
            margin-top: 30px;
        }
        
        .reclamo-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #e74c3c;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .reclamo-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .reclamo-fecha {
            color: var(--gray);
            font-size: 14px;
        }
        
        .reclamo-estado {
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .estado-pendiente {
            background: #fff3cd;
            color: #856404;
        }
        
        .estado-resuelto {
            background: #d5f4e6;
            color: #27ae60;
        }
        
        .footer {
            text-align: center;
            padding: 25px;
            color: var(--gray);
            font-size: 14px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }
        
        @media (max-width: 768px) {
            .container {
                border-radius: 10px;
            }
            
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 24px;
                flex-direction: column;
                gap: 10px;
            }
            
            .content {
                padding: 20px;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        .qr-arrival {
            text-align: center;
            padding: 20px;
            background: #e8f4fd;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 2px dashed var(--primary);
        }
        
        .qr-arrival i {
            font-size: 48px;
            color: var(--primary);
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-qrcode"></i>
                MOLDUP - Verificación de Productos
            </h1>
            <p>Escanea el código QR o ingresa manualmente el código del producto</p>
        </div>
        
        <div class="content">
            <?php if ($tipo && $codigo): ?>
            <div class="qr-arrival">
                <i class="fas fa-qrcode"></i>
                <h3>✅ Producto escaneado por QR</h3>
                <p>Código: <strong><?php echo htmlspecialchars($codigo); ?></strong></p>
            </div>
            <?php endif; ?>
            
            <div class="search-section">
                <h2><i class="fas fa-search"></i> Buscar Producto</h2>
                
                <?php if ($mensaje_exito): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($mensaje_error): ?>
                <div class="notification error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $mensaje_error; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" class="search-form">
                    <div class="form-group">
                        <label for="busqueda"><i class="fas fa-barcode"></i> Código del Producto</label>
                        <input type="text" id="busqueda" name="busqueda" 
                               value="<?php echo htmlspecialchars($busqueda); ?>" 
                               placeholder="Ej: LOTE-0001 o ROLLO-000001" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo_busqueda"><i class="fas fa-filter"></i> Tipo de Búsqueda</label>
                        <select id="tipo_busqueda" name="tipo_busqueda">
                            <option value="auto" <?php echo ($_POST['tipo_busqueda'] ?? 'auto') === 'auto' ? 'selected' : ''; ?>>Auto-detectar</option>
                            <option value="lote" <?php echo ($_POST['tipo_busqueda'] ?? '') === 'lote' ? 'selected' : ''; ?>>Buscar Lote</option>
                            <option value="rollo" <?php echo ($_POST['tipo_busqueda'] ?? '') === 'rollo' ? 'selected' : ''; ?>>Buscar Rollo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Buscar Producto
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if ($producto): ?>
            <div class="product-info">
                <div class="info-card">
                    <h3><i class="fas fa-box"></i> Información del Producto</h3>
                    
                    <div class="info-item">
                        <span class="info-label">Código:</span>
                        <span class="info-value" style="font-weight: bold; font-size: 18px;">
                            <?php echo htmlspecialchars($producto['numero']); ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Tipo:</span>
                        <span class="info-value">
                            <?php echo (strpos(strtoupper($producto['numero']), 'LOTE-') === 0) ? 'LOTE' : 'ROLLO'; ?>
                        </span>
                    </div>
                    
                    <?php if (isset($producto['estado'])): ?>
                    <div class="info-item">
                        <span class="info-label">Estado:</span>
                        <span class="info-value">
                            <span class="badge <?php echo $producto['estado'] === 'cerrado' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo strtoupper($producto['estado']); ?>
                            </span>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($producto['fecha_creacion'])): ?>
                    <div class="info-item">
                        <span class="info-label">Fecha Creación:</span>
                        <span class="info-value"><?php echo $producto['fecha_creacion']; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($producto['lote_numero'])): ?>
                    <div class="info-item">
                        <span class="info-label">Lote Padre:</span>
                        <span class="info-value"><?php echo htmlspecialchars($producto['lote_numero']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="info-card">
                    <h3><i class="fas fa-users"></i> Personal Asignado</h3>
                    
                    <?php if (isset($producto['empleado_produccion_nombre'])): ?>
                    <div class="info-item">
                        <span class="info-label">Producción:</span>
                        <span class="info-value"><?php echo htmlspecialchars($producto['empleado_produccion_nombre']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($producto['empleado_calidad_nombre'])): ?>
                    <div class="info-item">
                        <span class="info-label">Control Calidad:</span>
                        <span class="info-value"><?php echo htmlspecialchars($producto['empleado_calidad_nombre']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($producto['medida_lote_nombre'])): ?>
                    <div class="info-item">
                        <span class="info-label">Medida Lote:</span>
                        <span class="info-value"><?php echo htmlspecialchars($producto['medida_lote_nombre']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($producto['medida_rollo_nombre'])): ?>
                    <div class="info-item">
                        <span class="info-label">Medida Rollo:</span>
                        <span class="info-value"><?php echo htmlspecialchars($producto['medida_rollo_nombre']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($producto['medida_nombre'])): ?>
                    <div class="info-item">
                        <span class="info-label">Medida:</span>
                        <span class="info-value"><?php echo htmlspecialchars($producto['medida_nombre']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (isset($producto['observaciones']) && !empty($producto['observaciones'])): ?>
            <div class="info-card">
                <h3><i class="fas fa-sticky-note"></i> Observaciones</h3>
                <p><?php echo nl2br(htmlspecialchars($producto['observaciones'])); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($datos_produccion) && count($datos_produccion) > 0): ?>
            <div class="info-card">
                <h3><i class="fas fa-list"></i> 
                    <?php echo (strpos(strtoupper($producto['numero']), 'LOTE-') === 0) ? 'Rollos del Lote' : 'Detalles del Rollo'; ?>
                </h3>
                
                <div class="rollos-list">
                    <?php foreach ($datos_produccion as $item): ?>
                    <div class="rollo-item">
                        <div>
                            <strong><?php echo htmlspecialchars($item['numero']); ?></strong>
                            <?php if (isset($item['numero_en_lote'])): ?>
                            <br><small>Posición: <?php echo $item['numero_en_lote']; ?></small>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if (isset($item['tipo'])): ?>
                            <span class="badge <?php echo $item['tipo'] === 'extra' ? 'badge-warning' : 'badge-success'; ?>">
                                <?php echo strtoupper($item['tipo']); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="reclamo-section">
                <h3><i class="fas fa-exclamation-triangle"></i> Formulario de Reclamo</h3>
                <p>Si tiene algún problema con este producto, complete el formulario a continuación:</p>
                
                <form method="POST" class="reclamo-form">
                    <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
                    <input type="hidden" name="producto_tipo" 
                           value="<?php echo (strpos(strtoupper($producto['numero']), 'LOTE-') === 0) ? 'lote' : 'rollo'; ?>">
                    
                    <div class="form-group">
                        <label for="nombre_reclamo"><i class="fas fa-user"></i> Nombre Completo</label>
                        <input type="text" id="nombre_reclamo" name="nombre_reclamo" 
                               value="<?php echo $_POST['nombre_reclamo'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email_reclamo"><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" id="email_reclamo" name="email_reclamo" 
                               value="<?php echo $_POST['email_reclamo'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="mensaje_reclamo"><i class="fas fa-comment"></i> Mensaje del Reclamo</label>
                        <textarea id="mensaje_reclamo" name="mensaje_reclamo" rows="4" required
                                  placeholder="Describa el problema o incidencia con el producto..."><?php echo $_POST['mensaje_reclamo'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="enviar_reclamo" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Enviar Reclamo
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if (!empty($reclamos)): ?>
            <div class="reclamos-list">
                <h3><i class="fas fa-history"></i> Reclamos Anteriores</h3>
                
                <?php foreach ($reclamos as $reclamo): ?>
                <div class="reclamo-item">
                    <div class="reclamo-header">
                        <strong><?php echo htmlspecialchars($reclamo['nombre']); ?></strong>
                        <span class="reclamo-fecha"><?php echo $reclamo['fecha_creacion']; ?></span>
                    </div>
                    <div class="reclamo-header">
                        <span><?php echo htmlspecialchars($reclamo['email']); ?></span>
                        <span class="reclamo-estado estado-<?php echo $reclamo['estado']; ?>">
                            <?php echo strtoupper($reclamo['estado']); ?>
                        </span>
                    </div>
                    <p style="margin-top: 10px; color: #555;"><?php echo nl2br(htmlspecialchars($reclamo['mensaje'])); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <p>MOLDUP - Sistema de Gestión y Control de Calidad</p>
            <p>© <?php echo date('Y'); ?> - Todos los derechos reservados</p>
        </div>
    </div>
    
    <script>
    // Autocompletar tipo de búsqueda basado en el código ingresado
    document.getElementById('busqueda').addEventListener('input', function() {
        const codigo = this.value.toUpperCase();
        const tipoSelect = document.getElementById('tipo_busqueda');
        
        if (codigo.includes('LOTE-')) {
            tipoSelect.value = 'lote';
        } else if (codigo.includes('ROLLO-')) {
            tipoSelect.value = 'rollo';
        }
    });
    
    // Mostrar/ocultar detalles del producto
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($producto): ?>
        // Si hay un producto, hacer scroll suave hasta la información
        setTimeout(function() {
            document.querySelector('.product-info').scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
        }, 500);
        <?php endif; ?>
    });
    </script>
</body>
</html>