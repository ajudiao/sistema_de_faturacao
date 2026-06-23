<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT e.Cod_encomenda, e.Num_encomenda, e.Data_hora_encomenda, 
                 c.Nome_cliente, p.Nome as produtoNome, e.Quantidade_a_encomendar,
                 e.Data_prevista_entrega, e.Valor_total_item
          FROM encomenda e
          JOIN cliente c ON e.Cod_cliente = c.Cod_cliente
          JOIN produto p ON e.Cod_produto = p.Cod_produto
          ORDER BY e.Data_hora_encomenda DESC";
$stmt = $db->prepare($query);
$stmt->execute();
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">encomendas</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="cadastrar.php" class="btn btn-purple">
                        <i class="bi bi-clipboard-plus"></i> Nova encomenda
                    </a>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nº encomenda</th>
                            <th>Data</th>
                            <th>cliente</th>
                            <th>produto</th>
                            <th>Quantidade</th>
                            <th>Entrega Prevista</th>
                            <th>Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['Num_encomenda']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['Data_hora_encomenda'])); ?></td>
                                <td><?php echo htmlspecialchars($row['Nome_cliente']); ?></td>
                                <td><?php echo htmlspecialchars($row['produtoNome']); ?></td>
                                <td><?php echo $row['Quantidade_a_encomendar']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['Data_prevista_entrega'])); ?></td>
                                <td>€ <?php echo number_format($row['Valor_total_item'], 2); ?></td>
                                <td>
                                    <a href="detalhes.php?id=<?php echo $row['Cod_encomenda']; ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Detalhes
                                    </a>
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