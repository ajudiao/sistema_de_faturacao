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

$query = "SELECT c.*, f.Nome AS fornecedorNome, f.NIF AS fornecedorNIF, f.Telefone AS fornecedorTelefone
          FROM compra c
          LEFT JOIN fornecedor f ON c.Cod_fornecedor = f.Cod_fornecedor
          WHERE c.Cod_compra = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$compra = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$compra) {
    $_SESSION['error'] = "Compra não encontrada.";
    header("Location: index.php");
    exit();
}

$query = "SELECT ci.*, p.Nome AS produtoNome
          FROM compra_itens ci
          LEFT JOIN produto p ON ci.Cod_produto = p.Cod_produto
          WHERE ci.Cod_compra = :id";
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
                <h1 class="h2">Detalhes da compra #<?php echo htmlspecialchars($compra['Num_compra']); ?></h1>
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
                            Informações da compra
                        </div>
                        <div class="card-body">
                            <p><strong>Data/Hora:</strong> <?php echo date('d/m/Y H:i', strtotime($compra['Data_hora_compra'])); ?></p>
                            <p><strong>Método de Pagamento:</strong> <?php echo htmlspecialchars($compra['Metodo_pagamento']); ?></p>
                            <p><strong>Status:</strong>
                                <?php if($compra['Status_compra'] == 'Recebida'): ?>
                                    <span class="badge bg-success">Recebida</span>
                                <?php elseif($compra['Status_compra'] == 'Cancelada'): ?>
                                    <span class="badge bg-danger">Cancelada</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Em processamento</span>
                                <?php endif; ?>
                            </p>
                            <p><strong>Total:</strong> € <?php echo number_format($compra['Valor_total_compra'], 2); ?></p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Informações do fornecedor
                        </div>
                        <div class="card-body">
                            <?php if(!empty($compra['fornecedorNome'])): ?>
                                <p><strong>Fornecedor:</strong> <?php echo htmlspecialchars($compra['fornecedorNome'] ?? ''); ?></p>
                                <p><strong>NIF:</strong> <?php echo htmlspecialchars($compra['fornecedorNIF'] ?? ''); ?></p>
                                <p><strong>Telefone:</strong> <?php echo htmlspecialchars($compra['fornecedorTelefone'] ?? ''); ?></p>
                            <?php else: ?>
                                <p>Fornecedor não identificado</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Itens da compra
                        </div>
                        <div class="card-body">
                            <?php if(count($itens) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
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
                                                    <td><?php echo $item['Quantidade_compra']; ?></td>
                                                    <td>€ <?php echo number_format($item['Preco_unitario'], 2); ?></td>
                                                    <td>€ <?php echo number_format($item['Valor_total_item'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="3">Total</th>
                                                <th>€ <?php echo number_format($compra['Valor_total_compra'], 2); ?></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted">Nenhum item registrado para esta compra.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
