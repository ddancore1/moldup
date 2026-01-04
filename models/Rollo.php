<?php
class Rollo {
    private $conn;
    private $table_name = "rollos";

    public $id;
    public $numero;
    public $lote_id;
    public $numero_en_lote;
    public $medida_id;
    public $empleado_produccion_id;
    public $empleado_calidad_id;
    public $fecha;
    public $hora;
    public $tipo;
    public $es_individual;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear un nuevo rollo
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . "
                SET numero = :numero,
                    lote_id = :lote_id,
                    numero_en_lote = :numero_en_lote,
                    medida_id = :medida_id,
                    empleado_produccion_id = :empleado_produccion_id,
                    empleado_calidad_id = :empleado_calidad_id,
                    fecha = :fecha,
                    hora = :hora,
                    tipo = :tipo,
                    es_individual = :es_individual";

        $stmt = $this->conn->prepare($query);

        // Bind parameters
        $stmt->bindParam(":numero", $this->numero);
        $stmt->bindParam(":lote_id", $this->lote_id);
        $stmt->bindParam(":numero_en_lote", $this->numero_en_lote);
        $stmt->bindParam(":medida_id", $this->medida_id);
        $stmt->bindParam(":empleado_produccion_id", $this->empleado_produccion_id);
        $stmt->bindParam(":empleado_calidad_id", $this->empleado_calidad_id);
        $stmt->bindParam(":fecha", $this->fecha);
        $stmt->bindParam(":hora", $this->hora);
        $stmt->bindParam(":tipo", $this->tipo);
        $stmt->bindParam(":es_individual", $this->es_individual);

        return $stmt->execute();
    }

    // Obtener rollos por lote
    public function obtenerPorLote($lote_id) {
        $query = "SELECT r.*, 
                    m.nombre as medida_nombre,
                    ep.nombre as empleado_produccion_nombre,
                    ec.nombre as empleado_calidad_nombre
                FROM " . $this->table_name . " r
                LEFT JOIN medidas m ON r.medida_id = m.id
                LEFT JOIN empleados ep ON r.empleado_produccion_id = ep.id
                LEFT JOIN empleados ec ON r.empleado_calidad_id = ec.id
                WHERE r.lote_id = ?
                ORDER BY r.numero_en_lote ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $lote_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Generar número de rollo automático
    public function generarNumeroRollo() {
        // Obtener el último número de rollo
        $query = "SELECT numero FROM " . $this->table_name . " ORDER BY id DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $ultimoRollo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ultimoRollo) {
            // Extraer número del formato ROLLO-000001
            preg_match('/ROLLO-(\d+)/', $ultimoRollo['numero'], $matches);
            $numero = isset($matches[1]) ? intval($matches[1]) + 1 : 1;
        } else {
            $numero = 1;
        }
        
        return "ROLLO-" . str_pad($numero, 6, '0', STR_PAD_LEFT);
    }

    // Eliminar rollo
    public function eliminar($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }

    // Buscar rollos
    public function buscar($termino) {
        $query = "SELECT r.*, 
                    l.numero as lote_numero,
                    m.nombre as medida_nombre
                FROM " . $this->table_name . " r
                LEFT JOIN lotes l ON r.lote_id = l.id
                LEFT JOIN medidas m ON r.medida_id = m.id
                WHERE r.numero LIKE :termino
                ORDER BY r.fecha DESC, r.hora DESC";

        $stmt = $this->conn->prepare($query);
        $termino = "%" . $termino . "%";
        $stmt->bindParam(":termino", $termino);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>