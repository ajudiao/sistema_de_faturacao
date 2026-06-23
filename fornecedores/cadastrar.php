<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $nif = $_POST['nif'];
    $telefone = $_POST['telefone'];
    $email = $_POST['email'];
    $morada = $_POST['morada'];
    $pais = $_POST['pais'];
    $status = $_POST['status'];
    $classificacao = $_POST['classificacao'];
    $website = $_POST['website'];
    
    try {
        $query = "INSERT INTO fornecedor (Nome, NIF, Telefone, Email, Morada, País, Status, Classificacao, Website, Data_inicio_parceria) 
                  VALUES (:nome, :nif, :telefone, :email, :morada, :pais, :status, :classificacao, :website, CURDATE())";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':nif', $nif);
        $stmt->bindParam(':telefone', $telefone);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':morada', $morada);
        $stmt->bindParam(':pais', $pais);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':classificacao', $classificacao);
        $stmt->bindParam(':website', $website);
        
        if($stmt->execute()) {
            $cod_fornecedor = $db->lastInsertId();
            $_SESSION['success'] = "fornecedor cadastrado com sucesso!";
            header("Location: visualizar.php?id=$cod_fornecedor");
            exit();
        } else {
            $error = "Erro ao cadastrar fornecedor. Por favor, tente novamente.";
        }
    } catch(PDOException $e) {
        $error = "Erro: " . $e->getMessage();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Cadastrar Novo fornecedor</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" class="form-control" id="nome" name="nome" required>
                    </div>
                    <div class="col-md-6">
                        <label for="nif" class="form-label">NIF</label>
                        <input type="text" class="form-control" id="nif" name="nif">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="telefone" class="form-label">Telefone</label>
                        <input type="text" class="form-control" id="telefone" name="telefone">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="morada" class="form-label">Morada</label>
                    <textarea class="form-control" id="morada" name="morada" rows="2"></textarea>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="pais" class="form-label">País</label>
                        <input type="text" class="form-control" id="pais" name="pais" value="Portugal">
                    </div>
                    <div class="col-md-6">
                        <label for="website" class="form-label">Website</label>
                        <input type="url" class="form-control" id="website" name="website">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Ativo">Ativo</option>
                            <option value="Inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="classificacao" class="form-label">Classificação</label>
                        <select class="form-select" id="classificacao" name="classificacao">
                            <option value="Bom">Bom</option>
                            <option value="Mau">Mau</option>
                        </select>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-purple">Cadastrar fornecedor</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>