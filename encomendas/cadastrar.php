<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Buscar clientes
$clientes = [];
$query = "SELECT Cod_cliente, Nome_cliente FROM cliente ORDER BY Nome_cliente";
$stmt = $db->prepare($query);
$stmt->execute();
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar produtos
$produtos = [];
$query = "SELECT Cod_produto, Nome, Categoria FROM produto ORDER BY Nome";
$stmt = $db->prepare($query);
$stmt->execute();
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cod_cliente = $_POST['cod_cliente'];
    $cod_produto = $_POST['cod_produto'];
    $quantidade = intval($_POST['quantidade']);
    $preco_unitario = floatval(str_replace(',', '.', $_POST['preco_unitario']));
    $data_prevista = $_POST['data_prevista'];
    
    try {
        $valor_total = $quantidade * $preco_unitario;
        
        // Gerar número de encomenda
        $num_encomenda = 'ENC-' . date('Ymd') . '-' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        $query = "INSERT INTO encomenda (Num_encomenda, Cod_cliente, Cod_produto, 
                                         Quantidade_a_encomendar, Preco_unitario, 
                                         Valor_total_item, Data_prevista_entrega)
                  VALUES (:num_encomenda, :cod_cliente, :cod_produto, 
                          :quantidade, :preco_unitario, 
                          :valor_total, :data_prevista)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':num_encomenda', $num_encomenda);
        $stmt->bindParam(':cod_cliente', $cod_cliente);
        $stmt->bindParam(':cod_produto', $cod_produto);
        $stmt->bindParam(':quantidade', $quantidade);
        $stmt->bindValue(':preco_unitario', number_format($preco_unitario, 2, '.', ''));
        $stmt->bindValue(':valor_total', number_format($valor_total, 2, '.', ''));
        $stmt->bindParam(':data_prevista', $data_prevista);
        
        if($stmt->execute()) {
            $_SESSION['success'] = "encomenda cadastrada com sucesso!";
            header("Location: index.php");
            exit();
        } else {
            $error = "Erro ao cadastrar encomenda. Por favor, tente novamente.";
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
                <h1 class="h2">Nova encomenda</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="cod_cliente" class="form-label">cliente</label>
                        <select class="form-select" id="cod_cliente" name="cod_cliente" required>
                            <option value="">Selecione um cliente</option>
                            <?php foreach($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['Cod_cliente']; ?>"><?php echo htmlspecialchars($cliente['Nome_cliente']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="cod_produto" class="form-label">produto</label>
                        <select class="form-select" id="cod_produto" name="cod_produto" required>
                            <option value="">Selecione um produto</option>
                            <?php foreach($produtos as $produto): ?>
                                <option value="<?php echo $produto['Cod_produto']; ?>"><?php echo htmlspecialchars($produto['Nome']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="quantidade" class="form-label">Quantidade</label>
                        <input type="number" class="form-control" id="quantidade" name="quantidade" min="1" required>
                    </div>
                    <div class="col-md-4">
                        <label for="preco_unitario" class="form-label">Preço Unitário (€)</label>
                        <input type="text" class="form-control money-mask" id="preco_unitario" name="preco_unitario" required>
                    </div>
                    <div class="col-md-4">
                        <label for="data_prevista" class="form-label">Data Prevista Entrega</label>
                        <input type="date" class="form-control" id="data_prevista" name="data_prevista" required>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-purple">Cadastrar encomenda</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>