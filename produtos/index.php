<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT p.*, f.Nome as fornecedorNome 
          FROM produto p 
          LEFT JOIN fornecedor f ON p.Cod_fornecedor = f.Cod_fornecedor 
          ORDER BY p.Nome";
$stmt = $db->prepare($query);
$stmt->execute();
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">produtos</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="cadastrar.php" class="btn btn-purple">
                        <i class="bi bi-plus-circle"></i> Adicionar produto
                    </a>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Marca</th>
                            <th>fornecedor</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['Cod_produto']; ?></td>
                                <td><?php echo htmlspecialchars($row['Nome']); ?></td>
                                <td><?php echo htmlspecialchars($row['Categoria']); ?></td>
                                <td><?php echo htmlspecialchars($row['Marca']); ?></td>
                                <td><?php echo htmlspecialchars($row['fornecedorNome'] ?? 'N/A'); ?></td>
                                <td>
                                    <a href="visualizar.php?id=<?php echo $row['Cod_produto']; ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?php echo $row['Cod_produto']; ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="excluir.php" method="POST" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja excluir este produto?');">
                                        <input type="hidden" name="id" value="<?php echo $row['Cod_produto']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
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