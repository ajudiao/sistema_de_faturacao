<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'];

// Buscar dados do usuário
$query = "SELECT u.*, f.Nome_funcionario 
          FROM usuario u
          LEFT JOIN funcionario f ON u.Cod_funcionario = f.Cod_funcionario
          WHERE u.Cod_usuario = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$usuario) {
    $_SESSION['error'] = "Usuário não encontrado.";
    header("Location: index.php");
    exit();
}

// Buscar funcionários
$funcionarios = [];
$query = "SELECT Cod_funcionario, Nome_funcionario FROM funcionario ORDER BY Nome_funcionario";
$stmt = $db->prepare($query);
$stmt->execute();
$funcionarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    $cod_funcionario = $_POST['cod_funcionario'] ?: null;
    $status = $_POST['status'];
    
    if($senha && $senha !== $confirmar_senha) {
        $error = "As senhas não coincidem!";
    } else {
        try {
            if($senha) {
                $query = "UPDATE usuario SET 
                            Nome_usuario = :nome, 
                            Email = :email, 
                            Senha = :senha, 
                            Cod_funcionario = :cod_funcionario, 
                            Status = :status 
                          WHERE Cod_usuario = :id";
                $stmt = $db->prepare($query);
                
                $senha_hash = password_hash($senha, PASSWORD_BCRYPT);
                $stmt->bindParam(':senha', $senha_hash);
            } else {
                $query = "UPDATE usuario SET 
                            Nome_usuario = :nome, 
                            Email = :email, 
                            Cod_funcionario = :cod_funcionario, 
                            Status = :status 
                          WHERE Cod_usuario = :id";
                $stmt = $db->prepare($query);
            }
            
            $stmt->bindParam(':nome', $nome);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':cod_funcionario', $cod_funcionario);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $id);
            
            if($stmt->execute()) {
                // Atualizar papel se necessário
                $novopapel = ($cod_funcionario) ? 'Operador de caixa' : 'Administrador';
                
                // Verificar papel atual
                $query = "SELECT p.Nome 
                          FROM usuario_papel up
                          JOIN papel p ON up.Cod_papel = p.Cod_papel
                          WHERE up.Cod_usuario = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                $papelAtual = $stmt->fetch(PDO::FETCH_ASSOC)['Nome'];
                
                if($papelAtual != $novopapel) {
                    // Remover papel atual
                    $query = "DELETE FROM usuario_papel WHERE Cod_usuario = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $id);
                    $stmt->execute();
                    
                    // Adicionar novo papel
                    $query = "SELECT Cod_papel FROM papel WHERE Nome = :nome";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':nome', $novopapel);
                    $stmt->execute();
                    $cod_papel = $stmt->fetch(PDO::FETCH_ASSOC)['Cod_papel'];
                    
                    if(!$cod_papel) {
                        // Criar papel se não existir
                        $query = "INSERT INTO papel (Nome, Descricao) VALUES (:nome, :descricao)";
                        $stmt = $db->prepare($query);
                        $descricao = ($novopapel == 'Administrador') ? 'Acesso total ao sistema' : 'Acesso apenas ao POS e caixa';
                        $stmt->bindParam(':nome', $novopapel);
                        $stmt->bindParam(':descricao', $descricao);
                        $stmt->execute();
                        $cod_papel = $db->lastInsertId();
                    }
                    
                    $query = "INSERT INTO usuario_papel (Cod_usuario, Cod_papel) VALUES (:cod_usuario, :cod_papel)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':cod_usuario', $id);
                    $stmt->bindParam(':cod_papel', $cod_papel);
                    $stmt->execute();
                }
                
                $_SESSION['success'] = "Usuário atualizado com sucesso!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Erro ao atualizar usuário. Por favor, tente novamente.";
            }
        } catch(PDOException $e) {
            if($e->getCode() == '23000') {
                $error = "Este email já está em uso por outro usuário.";
            } else {
                $error = "Erro: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Editar Usuário</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" class="form-control" id="nome" name="nome" value="<?php echo htmlspecialchars($usuario['Nome_usuario']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($usuario['Email']); ?>" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="senha" class="form-label">Nova Senha</label>
                        <input type="password" class="form-control" id="senha" name="senha">
                        <small class="text-muted">Deixe em branco para manter a senha atual</small>
                    </div>
                    <div class="col-md-6">
                        <label for="confirmar_senha" class="form-label">Confirmar Nova Senha</label>
                        <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="cod_funcionario" class="form-label">Funcionário Associado</label>
                        <select class="form-select" id="cod_funcionario" name="cod_funcionario">
                            <option value="">Nenhum (Administrador)</option>
                            <?php foreach($funcionarios as $funcionario): ?>
                                <option value="<?php echo $funcionario['Cod_funcionario']; ?>" <?php echo ($funcionario['Cod_funcionario'] == $usuario['Cod_funcionario']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($funcionario['Nome_funcionario']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Se associar a um funcionário, o usuário terá permissões de Operador de caixa</small>
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Ativo" <?php echo ($usuario['Status'] == 'Ativo') ? 'selected' : ''; ?>>Ativo</option>
                            <option value="Inativo" <?php echo ($usuario['Status'] == 'Inativo') ? 'selected' : ''; ?>>Inativo</option>
                        </select>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-purple">Atualizar Usuário</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>