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

// Buscar dados do produto
$query = "SELECT p.*, f.Nome as fornecedorNome 
          FROM produto p 
          LEFT JOIN fornecedor f ON p.Cod_fornecedor = f.Cod_fornecedor 
          WHERE p.Cod_produto = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$produto = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$produto) {
    $_SESSION['error'] = "produto não encontrado.";
    header("Location: index.php");
    exit();
}

// Buscar estoque do produto
$query = "SELECT e.*, a.Nome_armazem 
          FROM estoque e 
          JOIN armazem a ON e.Cod_armazem = a.Cod_armazem 
          WHERE e.Cod_produto = :id 
          ORDER BY a.Nome_armazem";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$estoque = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Detalhes do produto</h1>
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
                    Informações do produto
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="card-title"><?php echo htmlspecialchars($produto['Nome']); ?></h5>
                            <p class="card-text"><strong>Categoria:</strong> <?php echo htmlspecialchars($produto['Categoria']); ?></p>
                            <p class="card-text"><strong>Marca:</strong> <?php echo htmlspecialchars($produto['Marca']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="card-text"><strong>Peso/Volume:</strong> <?php echo htmlspecialchars($produto['Peso_volume']); ?></p>
                            <p class="card-text"><strong>Lote:</strong> <?php echo htmlspecialchars($produto['Lote']); ?></p>
                            <p class="card-text"><strong>fornecedor:</strong> <?php echo htmlspecialchars($produto['fornecedorNome'] ?? 'N/A'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-purple text-white">
                    estoque do produto
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Armazém</th>
                                    <th>Lote</th>
                                    <th>Disponível</th>
                                    <th>Mínimo</th>
                                    <th>Máximo</th>
                                    <th>Validade</th>
                                    <th>Localização</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($estoque) > 0): ?>
                                    <?php foreach($estoque as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['Nome_armazem']); ?></td>
                                            <td><?php echo htmlspecialchars($item['Lote']); ?></td>
                                            <td><?php echo $item['Quantidade_disponivel']; ?></td>
                                            <td><?php echo $item['Quantidade_minima']; ?></td>
                                            <td><?php echo $item['Quantidade_maxima']; ?></td>
                                            <td><?php echo $item['Data_validade'] ? date('d/m/Y', strtotime($item['Data_validade'])) : 'N/A'; ?></td>
                                            <td><?php echo htmlspecialchars($item['Localizacao']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Nenhum registro de estoque encontrado para este produto.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>