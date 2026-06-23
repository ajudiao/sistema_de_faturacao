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

$query = "SELECT * FROM fornecedor WHERE Cod_fornecedor = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$fornecedor = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$fornecedor) {
    $_SESSION['error'] = "fornecedor não encontrado.";
    header("Location: index.php");
    exit();
}

// Buscar produtos deste fornecedor
$query = "SELECT p.Cod_produto, p.Nome, p.Categoria, p.Marca 
          FROM produto p 
          WHERE p.Cod_fornecedor = :id 
          ORDER BY p.Nome";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar compras deste fornecedor
$query = "SELECT c.Cod_compra, c.Num_compra, c.Data_hora_compra, c.Valor_total_compra 
          FROM compra c 
          WHERE c.Cod_fornecedor = :id 
          ORDER BY c.Data_hora_compra DESC 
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
                <h1 class="h2">Detalhes do fornecedor</h1>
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
                    Informações do fornecedor
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="card-title"><?php echo htmlspecialchars($fornecedor['Nome'] ?? ''); ?></h5>
                            <p class="card-text"><strong>NIF:</strong> <?php echo htmlspecialchars($fornecedor['NIF'] ?? ''); ?></p>
                            <p class="card-text"><strong>Status:</strong> 
                                <?php if($fornecedor['Status'] == 'Ativo'): ?>
                                    <span class="badge bg-success">Ativo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inativo</span>
                                <?php endif; ?>
                            </p>
                            <p class="card-text"><strong>Classificação:</strong> 
                                <?php if($fornecedor['Classificacao'] == 'Bom'): ?>
                                    <span class="badge bg-success">Bom</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Mau</span>
                                <?php endif; ?>
                            </p>
                            <p class="card-text"><strong>Telefone:</strong> <?php echo htmlspecialchars($fornecedor['Telefone'] ?? ''); ?></p>
                            <p class="card-text"><strong>Email:</strong> <?php echo htmlspecialchars($fornecedor['Email'] ?? ''); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="card-text"><strong>Morada:</strong> <?php echo nl2br(htmlspecialchars($fornecedor['Morada'] ?? '')); ?></p>
                            <p class="card-text"><strong>País:</strong> <?php echo htmlspecialchars($fornecedor['País'] ?? ''); ?></p>
                            <p class="card-text"><strong>Website:</strong> 
                                <?php if(!empty($fornecedor['Website'])): ?>
                                    <a href="<?php echo htmlspecialchars($fornecedor['Website'] ?? ''); ?>" target="_blank"><?php echo htmlspecialchars($fornecedor['Website'] ?? ''); ?></a>
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </p>
                            <p class="card-text"><strong>Data Início Parceria:</strong> <?php echo !empty($fornecedor['Data_inicio_parceria']) ? date('d/m/Y', strtotime($fornecedor['Data_inicio_parceria'])) : 'N/A'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-purple text-white">
                            produtos Fornecidos
                        </div>
                        <div class="card-body">
                            <?php if(count($produtos) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-sm">
                                        <thead>
                                            <tr>
                                                <th>Código</th>
                                                <th>Nome</th>
                                                <th>Categoria</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($produtos as $produto): ?>
                                                <tr>
                                                    <td><?php echo $produto['Cod_produto']; ?></td>
                                                    <td><?php echo htmlspecialchars($produto['Nome']); ?></td>
                                                    <td><?php echo htmlspecialchars($produto['Categoria']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <p>Nenhum produto associado a este fornecedor.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Últimas compras
                        </div>
                        <div class="card-body">
                            <?php if(count($compras) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-sm">
                                        <thead>
                                            <tr>
                                                <th>Nº compra</th>
                                                <th>Data</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($compras as $compra): ?>
                                                <tr>
                                                    <td><?php echo $compra['Num_compra']; ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($compra['Data_hora_compra'])); ?></td>
                                                    <td>€ <?php echo number_format($compra['Valor_total_compra'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <p>Nenhuma compra registrada com este fornecedor.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>