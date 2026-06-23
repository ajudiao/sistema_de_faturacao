<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';

class Auth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();

        if($this->db === null) {
            die('Erro: não foi possível conectar à base de dados. Verifique as configurações de conexão.');
        }
    }
    
    public function login($email, $senha) {
        $query = "SELECT u.*, p.Nome as papel FROM usuario u 
                  LEFT JOIN usuario_papel up ON u.Cod_usuario = up.Cod_usuario
                  LEFT JOIN papel p ON up.Cod_papel = p.Cod_papel
                  WHERE u.Email = :email AND u.Status = 'Ativo'";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(password_verify($senha, $row['Senha'])) {
                $_SESSION['user_id'] = $row['Cod_usuario'];
                $_SESSION['user_name'] = $row['Nome_usuario'];
                $_SESSION['user_role'] = $row['papel'] ?? 'Operador de caixa';
                $_SESSION['user_email'] = $row['Email'];
                
                return true;
            }
        }
        
        return false;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function redirectIfNotLoggedIn() {
        if(!$this->isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }
    
    public function logout() {
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit();
    }
    
    public function isAdmin() {
        return ($_SESSION['user_role'] ?? '') === 'Administrador';
    }
    
    public function checkPermission($requiredRole) {
        $this->redirectIfNotLoggedIn();
        
        if($requiredRole === 'Administrador' && !$this->isAdmin()) {
            header("Location: dashboard.php");
            exit();
        }
    }
}

$auth = new Auth();
?>