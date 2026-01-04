<?php
class Lote {
    private $conn;
    private $table_name = "lotes";

    public $id;
    public $numero;
    public $estado;
    public $fecha_creacion;
    public $hora_creacion;
    public $fecha_cierre;
    public $hora_cierre;
    public $cantidad_rollos;
    public $cantidad_maxima;
    public $medida_lote_id;
    public $medida_rollo_id;
    public $empleado_produccion_id;
    public $empleado_calidad_id;
    public $observaciones;
    public $qr_data;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear un nuevo lote
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . "
                SET numero = :numero,
                    estado = :estado,
                    fecha_creacion = :fecha_creacion,
                    hora_creacion = :hora_creacion,
                    cantidad_rollos = :cantidad_rollos,
                    cantidad_maxima = :cantidad_maxima,
                    medida_lote_id = :medida_lote_id,
                    medida_rollo_id = :medida_rollo_id,
                    empleado_produccion_id = :empleado_produccion_id,
                    empleado_calidad_id = :empleado_calidad_id,
                    observaciones = :observaciones";

        $stmt = $this->conn->prepare($query);

        // Sanitizar datos
        $this->numero = htmlspecialchars(strip_tags($this->numero));
        $this->observaciones = htmlspecialchars(strip_tags($this->observaciones));

        // Bind parameters
        $stmt->bindParam(":numero", $this->numero);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":fecha_creacion", $this->fecha_creacion);
        $stmt->bindParam(":hora_creacion", $this->hora_creacion);
        $stmt->bindParam(":cantidad_rollos", $this->cantidad_rollos);
        $stmt->bindParam(":cantidad_maxima", $this->cantidad_maxima);
        $stmt->bindParam(":medida_lote_id", $this->medida_lote_id);
        $stmt->bindParam(":medida_rollo_id", $this->medida_rollo_id);
        $stmt->bindParam(":empleado_produccion_id", $this->empleado_produccion_id);
        $stmt->bindParam(":empleado_calidad_id", $this->empleado_calidad_id);
        $stmt->bindParam(":observaciones", $this->observaciones);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Obtener lote por ID
    public function obtenerPorId($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Obtener lote actual (abierto)
    public function obtenerLoteActual() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE estado = 'abierto' ORDER BY id DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Cerrar lote
    public function cerrar($id) {
        $query = "UPDATE " . $this->table_name . "
                SET estado = 'cerrado',
                    fecha_cierre = :fecha_cierre,
                    hora_cierre = :hora_cierre,
                    qr_data = :qr_data,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":fecha_cierre", $this->fecha_cierre);
        $stmt->bindParam(":hora_cierre", $this->hora_cierre);
        $stmt->bindParam(":qr_data", $this->qr_data);
        $stmt->bindParam(":id", $id);

        return $stmt->execute();
    }

    // Obtener todos los lotes
    public function obtenerTodos($filtros = []) {
        $query = "SELECT l.*, 
                    ml.nombre as medida_lote_nombre,
                    mr.nombre as medida_rollo_nombre,
                    ep.nombre as empleado_produccion_nombre,
                    ec.nombre as empleado_calidad_nombre
                FROM " . $this->table_name . " l
                LEFT JOIN medidas ml ON l.medida_lote_id = ml.id
                LEFT JOIN medidas mr ON l.medida_rollo_id = mr.id
                LEFT JOIN empleados ep ON l.empleado_produccion_id = ep.id
                LEFT JOIN empleados ec ON l.empleado_calidad_id = ec.id
                WHERE 1=1";

        $params = [];

        // Aplicar filtros
        if (!empty($filtros['fecha'])) {
            $query .= " AND l.fecha_creacion = :fecha";
            $params[':fecha'] = $filtros['fecha'];
        }

        if (!empty($filtros['estado'])) {
            $query .= " AND l.estado = :estado";
            $params[':estado'] = $filtros['estado'];
        }

        $query .= " ORDER BY l.fecha_creacion DESC, l.hora_creacion DESC";

        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Buscar lotes
    public function buscar($termino) {
        $query = "SELECT DISTINCT l.*,
                    ml.nombre as medida_lote_nombre,
                    mr.nombre as medida_rollo_nombre,
                    ep.nombre as empleado_produccion_nombre,
                    ec.nombre as empleado_calidad_nombre
                FROM " . $this->table_name . " l
                LEFT JOIN medidas ml ON l.medida_lote_id = ml.id
                LEFT JOIN medidas mr ON l.medida_rollo_id = mr.id
                LEFT JOIN empleados ep ON l.empleado_produccion_id = ep.id
                LEFT JOIN empleados ec ON l.empleado_calidad_id = ec.id
                LEFT JOIN rollos r ON l.id = r.lote_id
                WHERE l.numero LIKE :termino 
                   OR r.numero LIKE :termino
                ORDER BY l.fecha_creacion DESC";

        $stmt = $this->conn->prepare($query);
        $termino = "%" . $termino . "%";
        $stmt->bindParam(":termino", $termino);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generar número de lote automático
    public function generarNumeroLote() {
        // Obtener el último número de lote
        $query = "SELECT numero FROM " . $this->table_name . " ORDER BY id DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $ultimoLote = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ultimoLote) {
            // Extraer número del formato LOTE-0001
            preg_match('/LOTE-(\d+)/', $ultimoLote['numero'], $matches);
            $numero = isset($matches[1]) ? intval($matches[1]) + 1 : 1;
        } else {
            $numero = 1;
        }
        
        return "LOTE-" . str_pad($numero, 4, '0', STR_PAD_LEFT);
    }
}
?>