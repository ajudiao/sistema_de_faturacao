<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'sistema_de_faturacao';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Erro de conexão: " . $exception->getMessage();
        }

        return $this->conn;
    }

    // Garante que a tabela movimentacao_estoque exista, criando-a a partir do SQL local se necessário
    public function ensureMovimentacaoTableExists()
    {
        if ($this->conn === null) {
            $this->getConnection();
        }

        $sqlFile = __DIR__ . '/sql/create_movimentacao_estoque.sql';
        if (!file_exists($sqlFile)) {
            return false;
        }

        $sql = file_get_contents($sqlFile);
        $statements = array_filter(array_map('trim', explode(';', $sql)));

        try {
            foreach ($statements as $statement) {
                if ($statement === '') continue;
                $this->conn->exec($statement);
            }
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>