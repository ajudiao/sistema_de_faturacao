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

// Buscar fornecedores para o dropdown
$fornecedores = [];
$query = "SELECT Cod_fornecedor, Nome FROM fornecedor WHERE Status = 'Ativo' ORDER BY Nome";
$stmt = $db->prepare($query);
$stmt->execute();
$fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar dados do produto
$query = "SELECT * FROM produto WHERE Cod_produto = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$produto = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$produto) {
    $_SESSION['error'] = "produto não encontrado.";
    header("Location: index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $categoria = $_POST['categoria'];
    $marca = $_POST['marca'];
    $peso_volume = $_POST['peso_volume'];
    $lote = $_POST['lote'];
    $cod_fornecedor = $_POST['cod_fornecedor'] ?: null;
    
    try {
        $query = "UPDATE produto SET 
                    Nome = :nome, 
                    Categoria = :categoria, 
                    Marca = :marca, 
                    Peso_volume = :peso_volume, 
                    Lote = :lote, 
                    Cod_fornecedor = :cod_fornecedor 
                  WHERE Cod_produto = :id";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':categoria', $categoria);
        $stmt->bindParam(':marca', $marca);
        $stmt->bindParam(':peso_volume', $peso_volume);
        $stmt->bindParam(':lote', $lote);
        $stmt->bindParam(':cod_fornecedor', $cod_fornecedor);
        $stmt->bindParam(':id', $id);
        
        if($stmt->execute()) {
            $_SESSION['success'] = "produto atualizado com sucesso!";
            header("Location: visualizar.php?id=$id");
            exit();
        } else {
            $error = "Erro ao atualizar produto. Por favor, tente novamente.";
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
                <h1 class="h2">Editar produto</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome do produto</label>
                        <input type="text" class="form-control" id="nome" name="nome" value="<?php echo htmlspecialchars($produto['Nome']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="categoria" class="form-label">Categoria</label>
                        <input type="text" class="form-control" id="categoria" name="categoria" value="<?php echo htmlspecialchars($produto['Categoria']); ?>" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="marca" class="form-label">Marca</label>
                        <input type="text" class="form-control" id="marca" name="marca" value="<?php echo htmlspecialchars($produto['Marca']); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="peso_volume" class="form-label">Peso/Volume</label>
                        <input type="text" class="form-control" id="peso_volume" name="peso_volume" value="<?php echo htmlspecialchars($produto['Peso_volume']); ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="lote" class="form-label">Lote</label>
                        <input type="text" class="form-control" id="lote" name="lote" value="<?php echo htmlspecialchars($produto['Lote']); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="cod_fornecedor" class="form-label">fornecedor</label>
                        <select class="form-select" id="cod_fornecedor" name="cod_fornecedor">
                            <option value="">Selecione um fornecedor</option>
                            <?php foreach($fornecedores as $fornecedor): ?>
                                <option value="<?php echo $fornecedor['Cod_fornecedor']; ?>" <?php echo ($fornecedor['Cod_fornecedor'] == $produto['Cod_fornecedor']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($fornecedor['Nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-purple">Atualizar produto</button>
                    <a href="visualizar.php?id=<?php echo $id; ?>" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>