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

$query = "SELECT * FROM fornecedor WHERE Cod_fornecedor = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$fornecedor = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$fornecedor) {
    $_SESSION['error'] = "fornecedor não encontrado.";
    header("Location: index.php");
    exit();
}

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
        $query = "UPDATE fornecedor SET 
                    Nome = :nome, 
                    NIF = :nif, 
                    Telefone = :telefone, 
                    Email = :email, 
                    Morada = :morada, 
                    País = :pais, 
                    Status = :status, 
                    Classificacao = :classificacao, 
                    Website = :website 
                  WHERE Cod_fornecedor = :id";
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
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            $_SESSION['success'] = "fornecedor atualizado com sucesso!";
            header("Location: visualizar.php?id=$id");
            exit();
        } else {
            $error = "Erro ao atualizar fornecedor. Por favor, tente novamente.";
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
                <h1 class="h2">Editar fornecedor</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" class="form-control" id="nome" name="nome" value="<?php echo htmlspecialchars($fornecedor['Nome']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="nif" class="form-label">NIF</label>
                        <input type="text" class="form-control" id="nif" name="nif" value="<?php echo htmlspecialchars($fornecedor['NIF']); ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="telefone" class="form-label">Telefone</label>
                        <input type="text" class="form-control" id="telefone" name="telefone" value="<?php echo htmlspecialchars($fornecedor['Telefone']); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($fornecedor['Email']); ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="morada" class="form-label">Morada</label>
                    <textarea class="form-control" id="morada" name="morada" rows="2"><?php echo htmlspecialchars($fornecedor['Morada']); ?></textarea>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="pais" class="form-label">País</label>
                        <input type="text" class="form-control" id="pais" name="pais" value="<?php echo htmlspecialchars($fornecedor['País']); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="website" class="form-label">Website</label>
                        <input type="url" class="form-control" id="website" name="website" value="<?php echo htmlspecialchars($fornecedor['Website']); ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Ativo" <?php echo ($fornecedor['Status'] == 'Ativo') ? 'selected' : ''; ?>>Ativo</option>
                            <option value="Inativo" <?php echo ($fornecedor['Status'] == 'Inativo') ? 'selected' : ''; ?>>Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="classificacao" class="form-label">Classificação</label>
                        <select class="form-select" id="classificacao" name="classificacao">
                            <option value="Bom" <?php echo ($fornecedor['Classificacao'] == 'Bom') ? 'selected' : ''; ?>>Bom</option>
                            <option value="Mau" <?php echo ($fornecedor['Classificacao'] == 'Mau') ? 'selected' : ''; ?>>Mau</option>
                        </select>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-purple">Atualizar fornecedor</button>
                    <a href="visualizar.php?id=<?php echo $id; ?>" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>