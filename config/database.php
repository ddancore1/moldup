<?php
// Configuración de la base de datos
class Database {
    private $host = "localhost";
    private $db_name = "moldup";
    private $username = "root";  // Cambiar según tu configuración
    private $password = "";      // Cambiar según tu configuración
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            error_log("Error de conexión: " . $exception->getMessage());
            die("Error de conexión a la base de datos. Por favor, intente más tarde.");
        }

        return $this->conn;
    }
}
?>