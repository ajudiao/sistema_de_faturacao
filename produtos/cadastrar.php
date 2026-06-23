<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Buscar fornecedores para o dropdown
$fornecedores = [];
$query = "SELECT Cod_fornecedor, Nome FROM fornecedor WHERE Status = 'Ativo' ORDER BY Nome";
$stmt = $db->prepare($query);
$stmt->execute();
$fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $categoria = $_POST['categoria'];
    $marca = $_POST['marca'];
    $peso_volume = $_POST['peso_volume'];
    $lote = $_POST['lote'];
    $cod_fornecedor = $_POST['cod_fornecedor'] ?: null;
    
    try {
        $query = "INSERT INTO produto (Nome, Categoria, Marca, Peso_volume, Lote, Cod_fornecedor) 
                  VALUES (:nome, :categoria, :marca, :peso_volume, :lote, :cod_fornecedor)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':categoria', $categoria);
        $stmt->bindParam(':marca', $marca);
        $stmt->bindParam(':peso_volume', $peso_volume);
        $stmt->bindParam(':lote', $lote);
        $stmt->bindParam(':cod_fornecedor', $cod_fornecedor);
        
        if($stmt->execute()) {
            $cod_produto = $db->lastInsertId();
            $_SESSION['success'] = "produto cadastrado com sucesso!";
            header("Location: visualizar.php?id=$cod_produto");
            exit();
        } else {
            $error = "Erro ao cadastrar produto. Por favor, tente novamente.";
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
                <h1 class="h2">Cadastrar Novo produto</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome do produto</label>
                        <input type="text" class="form-control" id="nome" name="nome" required>
                    </div>
                    <div class="col-md-6">
                        <label for="categoria" class="form-label">Categoria</label>
                        <input type="text" class="form-control" id="categoria" name="categoria" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="marca" class="form-label">Marca</label>
                        <input type="text" class="form-control" id="marca" name="marca">
                    </div>
                    <div class="col-md-6">
                        <label for="peso_volume" class="form-label">Peso/Volume</label>
                        <input type="text" class="form-control" id="peso_volume" name="peso_volume">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="lote" class="form-label">Lote</label>
                        <input type="text" class="form-control" id="lote" name="lote">
                    </div>
                    <div class="col-md-6">
                        <label for="cod_fornecedor" class="form-label">fornecedor</label>
                        <select class="form-select" id="cod_fornecedor" name="cod_fornecedor">
                            <option value="">Selecione um fornecedor</option>
                            <?php foreach($fornecedores as $fornecedor): ?>
                                <option value="<?php echo $fornecedor['Cod_fornecedor']; ?>">
                                    <?php echo htmlspecialchars($fornecedor['Nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-purple">Cadastrar produto</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>