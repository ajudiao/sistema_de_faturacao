<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT c.Cod_compra, c.Num_compra, c.Data_hora_compra, f.Nome as fornecedorNome, 
                 c.Valor_total_compra, c.Status_compra
          FROM compra c
          JOIN fornecedor f ON c.Cod_fornecedor = f.Cod_fornecedor
          ORDER BY c.Data_hora_compra DESC";
$stmt = $db->prepare($query);
$stmt->execute();
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">compras</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="cadastrar.php" class="btn btn-purple">
                        <i class="bi bi-cart-plus"></i> Nova compra
                    </a>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nº compra</th>
                            <th>Data/Hora</th>
                            <th>fornecedor</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['Num_compra']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($row['Data_hora_compra'])); ?></td>
                                <td><?php echo htmlspecialchars($row['fornecedorNome']); ?></td>
                                <td>€ <?php echo number_format($row['Valor_total_compra'], 2); ?></td>
                                <td>
                                    <?php if($row['Status_compra'] == 'Recebida'): ?>
                                        <span class="badge bg-success">Recebida</span>
                                    <?php elseif($row['Status_compra'] == 'Cancelada'): ?>
                                        <span class="badge bg-danger">Cancelada</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Em processamento</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="detalhes.php?id=<?php echo $row['Cod_compra']; ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Detalhes
                                    </a>
                                    <?php if($row['Status_compra'] != 'Cancelada' && $row['Status_compra'] != 'Recebida'): ?>
                                        <a href="receber.php?id=<?php echo $row['Cod_compra']; ?>" class="btn btn-sm btn-success">
                                            <i class="bi bi-check-circle"></i> Receber
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>