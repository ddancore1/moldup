<?php
class Empleado {
    private $conn;
    private $table_name = "empleados";

    public $id;
    public $nombre;
    public $rol;
    public $activo;
    public $fecha_ingreso;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear nuevo empleado
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . "
                SET nombre = :nombre,
                    rol = :rol,
                    fecha_ingreso = :fecha_ingreso";

        $stmt = $this->conn->prepare($query);

        // Sanitizar
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));

        // Bind parameters
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":rol", $this->rol);
        $stmt->bindParam(":fecha_ingreso", $this->fecha_ingreso);

        return $stmt->execute();
    }

    // Obtener todos los empleados activos
    public function obtenerTodos($filtros = []) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE 1=1";
        $params = [];

        if (isset($filtros['activo']) && $filtros['activo']) {
            $query .= " AND activo = :activo";
            $params[':activo'] = 1;
        }

        if (!empty($filtros['rol'])) {
            $query .= " AND rol = :rol";
            $params[':rol'] = $filtros['rol'];
        }

        $query .= " ORDER BY nombre ASC";

        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Actualizar empleado
    public function actualizar() {
        $query = "UPDATE " . $this->table_name . "
                SET nombre = :nombre,
                    rol = :rol,
                    activo = :activo
                WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitizar
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));

        // Bind parameters
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":rol", $this->rol);
        $stmt->bindParam(":activo", $this->activo);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    // Desactivar empleado
    public function desactivar($id) {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }
}
?>