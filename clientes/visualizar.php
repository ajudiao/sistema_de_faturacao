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

$query = "SELECT * FROM cliente WHERE Cod_cliente = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$cliente) {
    $_SESSION['error'] = "cliente não encontrado.";
    header("Location: index.php");
    exit();
}

// Buscar histórico de compras do cliente
$query = "SELECT v.Cod_venda, v.Num_venda, v.Data_hora_venda, SUM(vi.Valor_total_item) as Total 
          FROM venda v
          LEFT JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda
          WHERE v.Cod_cliente = :id
          GROUP BY v.Cod_venda
          ORDER BY v.Data_hora_venda DESC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$compras = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Detalhes do cliente</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="editar.php?id=<?php echo $id; ?>" class="btn btn-sm btn-purple me-2">
                        <i class="bi bi-pencil"></i> Editar
                    </a>
                    <a href="index.php" class="btn btn-sm btn-secondary">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                </div>
            </div>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-purple text-white">
                    Informações do cliente
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="card-title"><?php echo htmlspecialchars($cliente['Nome_cliente']); ?></h5>
                            <p class="card-text"><strong>NIF:</strong> <?php echo htmlspecialchars($cliente['NIF']); ?></p>
                            <p class="card-text"><strong>Telefone:</strong> <?php echo htmlspecialchars($cliente['Telefone']); ?></p>
                            <p class="card-text"><strong>Email:</strong> <?php echo htmlspecialchars($cliente['Email']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="card-text"><strong>Morada:</strong> <?php echo htmlspecialchars($cliente['Morada']); ?></p>
                            <p class="card-text"><strong>Código Postal:</strong> <?php echo htmlspecialchars($cliente['Código_postal']); ?></p>
                            <p class="card-text"><strong>País:</strong> <?php echo htmlspecialchars($cliente['País']); ?></p>
                            <p class="card-text"><strong>Província:</strong> <?php echo htmlspecialchars($cliente['Província']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-purple text-white">
                    Histórico de compras
                </div>
                <div class="card-body">
                    <?php if(count($compras) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nº venda</th>
                                        <th>Data/Hora</th>
                                        <th>Total</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($compras as $compra): ?>
                                        <tr>
                                            <td><?php echo $compra['Num_venda']; ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($compra['Data_hora_venda'])); ?></td>
                                            <td>€ <?php echo number_format($compra['Total'], 2); ?></td>
                                            <td>
                                                <a href="../vendas/detalhes.php?id=<?php echo $compra['Cod_venda']; ?>" class="btn btn-sm btn-info">
                                                    <i class="bi bi-eye"></i> Detalhes
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <p>Nenhuma compra registrada para este cliente.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>