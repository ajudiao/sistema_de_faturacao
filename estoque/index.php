<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Buscar produtos com estoque
$query = "SELECT p.Cod_produto, p.Nome, p.Categoria, 
                 SUM(e.Quantidade_disponivel) as Total_estoque,
                 MIN(e.Quantidade_disponivel <= e.Quantidade_minima) as Baixo_estoque
          FROM produto p
          JOIN estoque e ON p.Cod_produto = e.Cod_produto
          GROUP BY p.Cod_produto
          ORDER BY Baixo_estoque DESC, p.Nome";
$stmt = $db->prepare($query);
$stmt->execute();
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Gestão de estoque</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="movimentacoes.php" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left-right"></i> Movimentações
                    </a>
                    <a href="relatorios.php" class="btn btn-sm btn-outline-purple">
                        <i class="bi bi-file-earmark-bar-graph"></i> Relatórios
                    </a>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>produto</th>
                            <th>Categoria</th>
                            <th>estoque Total</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr class="<?php echo $row['Baixo_estoque'] ? 'table-warning' : ''; ?>">
                                <td><?php echo $row['Cod_produto']; ?></td>
                                <td><?php echo htmlspecialchars($row['Nome']); ?></td>
                                <td><?php echo htmlspecialchars($row['Categoria']); ?></td>
                                <td><?php echo $row['Total_estoque']; ?></td>
                                <td>
                                    <?php if($row['Baixo_estoque']): ?>
                                        <span class="badge bg-warning text-dark">estoque Baixo</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="../produtos/visualizar.php?id=<?php echo $row['Cod_produto']; ?>" class="btn btn-sm btn-info">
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