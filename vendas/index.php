<?php
require_once '../auth.php';
$auth->redirectIfNotLoggedIn();
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT v.Cod_venda, v.Num_venda, v.Data_hora_venda, c.Nome_cliente, 
                 SUM(vi.Valor_total_item) as Total, v.Metodo_pagamento, v.Status_venda
          FROM venda v
          LEFT JOIN cliente c ON v.Cod_cliente = c.Cod_cliente
          LEFT JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda
          GROUP BY v.Cod_venda
          ORDER BY v.Data_hora_venda DESC";
$stmt = $db->prepare($query);
$stmt->execute();
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">vendas</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="pos.php" class="btn btn-purple">
                        <i class="bi bi-cash-stack"></i> Nova venda
                    </a>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nº venda</th>
                            <th>Data/Hora</th>
                            <th>cliente</th>
                            <th>Total</th>
                            <th>Pagamento</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['Num_venda']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($row['Data_hora_venda'])); ?></td>
                                <td><?php echo htmlspecialchars($row['Nome_cliente'] ?? 'cliente não identificado'); ?></td>
                                <td><?php echo number_format($row['Total'], 2); ?> Kz</td>
                                <td><?php echo htmlspecialchars($row['Metodo_pagamento']); ?></td>
                                <td>
                                    <?php if($row['Status_venda'] == 'Concluída'): ?>
                                        <span class="badge bg-success">Concluída</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Cancelada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="detalhes.php?id=<?php echo $row['Cod_venda']; ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Detalhes
                                    </a>
                                    <?php if($row['Status_venda'] == 'Concluída' && $auth->isAdmin()): ?>
                                        <form action="cancelar.php" method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja cancelar esta venda?');">
                                            <input type="hidden" name="id" value="<?php echo $row['Cod_venda']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-x-circle"></i> Cancelar
                                            </button>
                                        </form>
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