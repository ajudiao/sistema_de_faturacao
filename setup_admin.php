<?php

require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

// Verificar se já existe algum usuário admin
$query = "SELECT COUNT(*) as total FROM usuario";
$stmt = $db->prepare($query);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);



$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    
    // Validações
    if(empty($nome) || empty($email) || empty($senha)) {
        $error = "Todos os campos são obrigatórios!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email inválido!";
    } elseif(strlen($senha) < 6) {
        $error = "A senha deve ter pelo menos 6 caracteres!";
    } elseif($senha !== $confirmar_senha) {
        $error = "As senhas não coincidem!";
    } else {
        try {
            // Iniciar transação
            $db->beginTransaction();
            
            // 1. Criar primeiro um funcionário genérico para o admin
            $query = "INSERT INTO funcionario (Nome_funcionario, Email, Cargo, Data_admissao) 
                      VALUES (:nome, :email, 'Administrador', CURDATE())";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nome', $nome);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $cod_funcionario = $db->lastInsertId();
            
            // 2. Criar o usuário admin
            $senha_hash = password_hash($senha, PASSWORD_BCRYPT);
            
            $query = "INSERT INTO usuario (Nome_usuario, Email, Senha, Cod_funcionario, Status) 
                      VALUES (:nome, :email, :senha, :cod_funcionario, 'Ativo')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nome', $nome);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':senha', $senha_hash);
            $stmt->bindParam(':cod_funcionario', $cod_funcionario);
            $stmt->execute();
            $cod_usuario = $db->lastInsertId();
            
            // 3. Criar papel de Administrador se não existir
            $query = "SELECT Cod_papel FROM papel WHERE Nome = 'Administrador'";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $papel = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$papel) {
                $query = "INSERT INTO papel (Nome, Descricao) VALUES ('Administrador', 'Acesso total ao sistema')";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $cod_papel = $db->lastInsertId();
            } else {
                $cod_papel = $papel['Cod_papel'];
            }
            
            // 4. Atribuir papel ao usuário
            $query = "INSERT INTO usuario_papel (Cod_usuario, Cod_papel) VALUES (:cod_usuario, :cod_papel)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':cod_usuario', $cod_usuario);
            $stmt->bindParam(':cod_papel', $cod_papel);
            $stmt->execute();
            
            // Confirmar transação
            $db->commit();
            
            $success = "Administrador cadastrado com sucesso! Você será redirecionado para o login.";
            
            // Redirecionar após 3 segundos
            header("refresh:3;url=login.php");
            
        } catch(PDOException $e) {
            $db->rollBack();
            $error = "Erro ao cadastrar administrador: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuração do Sistema - Criar Administrador</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #6f42c1 0%, #8e6dc7 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        
        .setup-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .setup-header {
            background: linear-gradient(135deg, #6f42c1 0%, #8e6dc7 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 30px;
            text-align: center;
        }
        
        .setup-body {
            padding: 40px;
        }
        
        .btn-setup {
            background: linear-gradient(135deg, #6f42c1 0%, #8e6dc7 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            transition: transform 0.3s;
        }
        
        .btn-setup:hover {
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 5px 15px rgba(111, 66, 193, 0.4);
        }
        
        .form-control:focus {
            border-color: #6f42c1;
            box-shadow: 0 0 0 0.25rem rgba(111, 66, 193, 0.25);
        }
        
        .setup-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .setup-info ul {
            margin-bottom: 0;
        }
        
        .setup-info li {
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="setup-card">
                    <div class="setup-header">
                        <h2><i class="bi bi-shield-lock"></i> Configuração Inicial do Sistema</h2>
                        <p class="mb-0">Criação do Primeiro Administrador</p>
                    </div>
                    
                    <div class="setup-body">
                        <?php if($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <h4 class="alert-heading"><i class="bi bi-check-circle-fill"></i> Sucesso!</h4>
                                <p><?php echo $success; ?></p>
                                <hr>
                                <p class="mb-0">Aguarde o redirecionamento...</p>
                            </div>
                        <?php else: ?>
                            <div class="setup-info">
                                <h5><i class="bi bi-info-circle"></i> Informações Importantes:</h5>
                                <ul>
                                    <li>Este é o primeiro acesso ao sistema</li>
                                    <li>Você está criando o usuário <strong>administrador principal</strong></li>
                                    <li>Este usuário terá acesso total a todas as funcionalidades</li>
                                    <li>Guarde as credenciais em local seguro</li>
                                    <li>Após este passo, será necessário fazer login</li>
                                </ul>
                            </div>
                            
                            <?php if($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="setup_admin.php">
                                <div class="mb-4">
                                    <label for="nome" class="form-label fw-bold">
                                        <i class="bi bi-person-badge"></i> Nome Completo
                                    </label>
                                    <input type="text" class="form-control form-control-lg" id="nome" name="nome" 
                                           value="<?php echo isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>"
                                           placeholder="Digite seu nome completo" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="email" class="form-label fw-bold">
                                        <i class="bi bi-envelope"></i> Email
                                    </label>
                                    <input type="email" class="form-control form-control-lg" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                           placeholder="seu.email@exemplo.com" required>
                                    <div class="form-text">Este será seu usuário para login</div>
                                </div>
                                
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label for="senha" class="form-label fw-bold">
                                            <i class="bi bi-key"></i> Senha
                                        </label>
                                        <input type="password" class="form-control form-control-lg" id="senha" name="senha" 
                                               placeholder="Mínimo 6 caracteres" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="confirmar_senha" class="form-label fw-bold">
                                            <i class="bi bi-key-fill"></i> Confirmar Senha
                                        </label>
                                        <input type="password" class="form-control form-control-lg" id="confirmar_senha" name="confirmar_senha" 
                                               placeholder="Digite a senha novamente" required>
                                    </div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-setup btn-lg">
                                        <i class="bi bi-shield-check"></i> Criar Conta de Administrador
                                    </button>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <p class="text-muted">
                                        <small>
                                            <i class="bi bi-exclamation-circle"></i> 
                                            Este processo só precisa ser feito uma vez.
                                        </small>
                                    </p>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Verificar se as senhas coincidem
        document.addEventListener('DOMContentLoaded', function() {
            const senha = document.getElementById('senha');
            const confirmarSenha = document.getElementById('confirmar_senha');
            const form = document.querySelector('form');
            
            function validarSenhas() {
                if(senha.value !== confirmarSenha.value) {
                    confirmarSenha.setCustomValidity('As senhas não coincidem!');
                    return false;
                } else {
                    confirmarSenha.setCustomValidity('');
                    return true;
                }
            }
            
            confirmarSenha.addEventListener('input', validarSenhas);
            
            form.addEventListener('submit', function(e) {
                if(!validarSenhas()) {
                    e.preventDefault();
                    alert('As senhas não coincidem!');
                }
            });
        });
    </script>
</body>
</html>