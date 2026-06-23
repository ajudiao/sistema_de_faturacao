<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Processar nova movimentação
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cod_produto = $_POST['cod_produto'];
    $cod_armazem = $_POST['cod_armazem'];
    $tipo_movimentacao = $_POST['tipo_movimentacao'];
    $quantidade = $_POST['quantidade'];
    $observacao = $_POST['observacao'];
    
    try {
        $db->beginTransaction();
        
        // Registrar movimentação
        $query = "INSERT INTO movimentacao_estoque (Cod_produto, Cod_armazem, Tipo_movimentacao, Quantidade, Observacao) 
                  VALUES (:cod_produto, :cod_armazem, :tipo_movimentacao, :quantidade, :observacao)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':cod_produto', $cod_produto);
        $stmt->bindParam(':cod_armazem', $cod_armazem);
        $stmt->bindParam(':tipo_movimentacao', $tipo_movimentacao);
        $stmt->bindParam(':quantidade', $quantidade);
        $stmt->bindParam(':observacao', $observacao);
        $stmt->execute();
        
        // Atualizar estoque
        if($tipo_movimentacao == 'Entrada') {
            $query = "UPDATE estoque 
                      SET Quantidade_disponivel = Quantidade_disponivel + :quantidade 
                      WHERE Cod_produto = :cod_produto AND Cod_armazem = :cod_armazem";
        } else {
            $query = "UPDATE estoque 
                      SET Quantidade_disponivel = Quantidade_disponivel - :quantidade 
                      WHERE Cod_produto = :cod_produto AND Cod_armazem = :cod_armazem";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':quantidade', $quantidade);
        $stmt->bindParam(':cod_produto', $cod_produto);
        $stmt->bindParam(':cod_armazem', $cod_armazem);
        $stmt->execute();
        
        $db->commit();
        $_SESSION['success'] = "Movimentação registrada com sucesso!";
        header("Location: movimentacoes.php");
        exit();
    } catch(PDOException $e) {
        $db->rollBack();
        $error = "Erro ao registrar movimentação: " . $e->getMessage();
    }
}

// Buscar produtos para dropdown
$produtos = [];
$query = "SELECT Cod_produto, Nome FROM produto ORDER BY Nome";
$stmt = $db->prepare($query);
$stmt->execute();
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar armazéns para dropdown
$armazens = [];
$query = "SELECT Cod_armazem, Nome_armazem FROM armazem WHERE Status = 'Ativo' ORDER BY Nome_armazem";
$stmt = $db->prepare($query);
$stmt->execute();
$armazens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar histórico de movimentações
$query = "SELECT m.*, p.Nome as produtoNome, a.Nome_armazem 
          FROM movimentacao_estoque m
          JOIN produto p ON m.Cod_produto = p.Cod_produto
          JOIN armazem a ON m.Cod_armazem = a.Cod_armazem
          ORDER BY m.Data_movimentacao DESC
          LIMIT 100";
$stmt = $db->prepare($query);
$stmt->execute();
$movimentacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Movimentações de estoque</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-5">
                    <div class="card mb-4">
                        <div class="card-header bg-purple text-white">
                            Nova Movimentação
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="cod_produto" class="form-label">produto</label>
                                    <select class="form-select" id="cod_produto" name="cod_produto" required>
                                        <option value="">Selecione um produto</option>
                                        <?php foreach($produtos as $produto): ?>
                                            <option value="<?php echo $produto['Cod_produto']; ?>"><?php echo htmlspecialchars($produto['Nome']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="cod_armazem" class="form-label">Armazém</label>
                                    <select class="form-select" id="cod_armazem" name="cod_armazem" required>
                                        <option value="">Selecione um armazém</option>
                                        <?php foreach($armazens as $armazem): ?>
                                            <option value="<?php echo $armazem['Cod_armazem']; ?>"><?php echo htmlspecialchars($armazem['Nome_armazem']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="tipo_movimentacao" class="form-label">Tipo de Movimentação</label>
                                    <select class="form-select" id="tipo_movimentacao" name="tipo_movimentacao" required>
                                        <option value="Entrada">Entrada</option>
                                        <option value="Saída">Saída</option>
                                        <option value="Ajuste">Ajuste</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="quantidade" class="form-label">Quantidade</label>
                                    <input type="number" class="form-control" id="quantidade" name="quantidade" min="1" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="observacao" class="form-label">Observação</label>
                                    <textarea class="form-control" id="observacao" name="observacao" rows="2"></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-purple">Registrar Movimentação</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-7">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Histórico de Movimentações
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>Data</th>
                                            <th>produto</th>
                                            <th>Armazém</th>
                                            <th>Tipo</th>
                                            <th>Qtd</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($movimentacoes as $mov): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($mov['Data_movimentacao'])); ?></td>
                                                <td><?php echo htmlspecialchars($mov['produtoNome']); ?></td>
                                                <td><?php echo htmlspecialchars($mov['Nome_armazem']); ?></td>
                                                <td>
                                                    <?php if($mov['Tipo_movimentacao'] == 'Entrada'): ?>
                                                        <span class="badge bg-success">Entrada</span>
                                                    <?php elseif($mov['Tipo_movimentacao'] == 'Saída'): ?>
                                                        <span class="badge bg-danger">Saída</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-info">Ajuste</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $mov['Quantidade']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>