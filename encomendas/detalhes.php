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

$query = "SELECT e.*, c.Nome_cliente, c.NIF as clienteNIF, c.Telefone as clienteTelefone, p.Nome as produtoNome, p.Categoria as produtoCategoria
          FROM encomenda e
          LEFT JOIN cliente c ON e.Cod_cliente = c.Cod_cliente
          LEFT JOIN produto p ON e.Cod_produto = p.Cod_produto
          WHERE e.Cod_encomenda = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$encomenda = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$encomenda) {
    $_SESSION['error'] = "Encomenda não encontrada.";
    header("Location: index.php");
    exit();
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Detalhes da encomenda #<?php echo htmlspecialchars($encomenda['Num_encomenda']); ?></h1>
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
                            Informações da encomenda
                        </div>
                        <div class="card-body">
                            <p><strong>Data/Hora:</strong> <?php echo date('d/m/Y H:i', strtotime($encomenda['Data_hora_encomenda'])); ?></p>
                            <p><strong>Quantidade:</strong> <?php echo intval($encomenda['Quantidade_a_encomendar']); ?></p>
                            <p><strong>Entrega Prevista:</strong> <?php echo date('d/m/Y', strtotime($encomenda['Data_prevista_entrega'])); ?></p>
                            <p><strong>Total:</strong> € <?php echo number_format($encomenda['Valor_total_item'], 2); ?></p>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header bg-purple text-white">
                            Informações do cliente
                        </div>
                        <div class="card-body">
                            <?php if($encomenda['Nome_cliente']): ?>
                                <p><strong>Nome:</strong> <?php echo htmlspecialchars($encomenda['Nome_cliente']); ?></p>
                                <p><strong>NIF:</strong> <?php echo htmlspecialchars($encomenda['clienteNIF']); ?></p>
                                <p><strong>Telefone:</strong> <?php echo htmlspecialchars($encomenda['clienteTelefone']); ?></p>
                            <?php else: ?>
                                <p>Cliente não identificado</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Produto pedido
                        </div>
                        <div class="card-body">
                            <?php if($encomenda['produtoNome']): ?>
                                <p><strong>Produto:</strong> <?php echo htmlspecialchars($encomenda['produtoNome']); ?></p>
                                <p><strong>Categoria:</strong> <?php echo htmlspecialchars($encomenda['produtoCategoria']); ?></p>
                            <?php else: ?>
                                <p>Produto não encontrado</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Observações
                        </div>
                        <div class="card-body">
                            <p><?php echo nl2br(htmlspecialchars($encomenda['Observacoes'] ?? 'Nenhuma observação adicionada.')); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
