<?php
require_once '../auth.php';
$auth->redirectIfNotLoggedIn();
require_once '../includes/header.php';
require_once '../db.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'];

// Buscar dados da venda
$query = "SELECT v.*, c.Nome_cliente, c.NIF as clienteNIF, c.Telefone as clienteTelefone
          FROM venda v
          LEFT JOIN cliente c ON v.Cod_cliente = c.Cod_cliente
          WHERE v.Cod_venda = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$venda = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$venda) {
    $_SESSION['error'] = "venda não encontrada.";
    header("Location: index.php");
    exit();
}

// Buscar itens da venda
$query = "SELECT vi.*, p.Nome as produtoNome 
          FROM venda_itens vi
          JOIN produto p ON vi.Cod_produto = p.Cod_produto
          WHERE vi.Cod_venda = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Detalhes da venda #<?php echo $venda['Num_venda']; ?></h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-purple text-white">
                            Informações da venda
                        </div>
                        <div class="card-body">
                            <p><strong>Data/Hora:</strong> <?php echo date('d/m/Y H:i', strtotime($venda['Data_hora_venda'])); ?></p>
                            <p><strong>Método de Pagamento:</strong> <?php echo htmlspecialchars($venda['Metodo_pagamento']); ?></p>
                            <p><strong>Status:</strong> 
                                <?php if($venda['Status_venda'] == 'Concluída'): ?>
                                    <span class="badge bg-success">Concluída</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Cancelada</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Informações do cliente
                        </div>
                        <div class="card-body">
                            <?php if($venda['Nome_cliente']): ?>
                                <p><strong>Nome:</strong> <?php echo htmlspecialchars($venda['Nome_cliente']); ?></p>
                                <p><strong>NIF:</strong> <?php echo htmlspecialchars($venda['clienteNIF']); ?></p>
                                <p><strong>Telefone:</strong> <?php echo htmlspecialchars($venda['clienteTelefone']); ?></p>
                            <?php else: ?>
                                <p>cliente não identificado</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Itens da venda
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>produto</th>
                                            <th>Qtd</th>
                                            <th>Preço Unit.</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($itens as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['produtoNome']); ?></td>
                                                <td><?php echo $item['Quantidade']; ?></td>
                                                <td>€ <?php echo number_format($item['Preco_unitario'], 2); ?></td>
                                                <td>€ <?php echo number_format($item['Valor_total_item'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3">Subtotal</th>
                                            <th>€ <?php echo number_format($venda['Iva'] / 0.23, 2); ?></th>
                                        </tr>
                                        <tr>
                                            <th colspan="3">IVA (23%)</th>
                                            <th>€ <?php echo number_format($venda['Iva'], 2); ?></th>
                                        </tr>
                                        <tr class="table-active">
                                            <th colspan="3">Total</th>
                                            <th>€ <?php echo number_format(($venda['Iva'] / 0.23) + $venda['Iva'], 2); ?></th>
                                        </tr>
                                    </tfoot>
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