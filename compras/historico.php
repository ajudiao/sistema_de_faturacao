<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Filtros
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');
$status = $_GET['status'] ?? '';

$query = "SELECT c.Cod_compra, c.Num_compra, c.Data_hora_compra, f.Nome as fornecedorNome, 
                 c.Valor_total_compra, c.Status_compra
          FROM compra c
          JOIN fornecedor f ON c.Cod_fornecedor = f.Cod_fornecedor
          WHERE DATE(c.Data_hora_compra) BETWEEN :data_inicio AND :data_fim
          " . ($status ? " AND c.Status_compra = :status" : "") . "
          ORDER BY c.Data_hora_compra DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':data_inicio', $data_inicio);
$stmt->bindParam(':data_fim', $data_fim);
if($status) {
    $stmt->bindParam(':status', $status);
}
$stmt->execute();

// Totalizadores
$queryTotal = "SELECT 
                SUM(CASE WHEN c.Status_compra = 'Recebida' THEN c.Valor_total_compra ELSE 0 END) as TotalRecebidas,
                SUM(CASE WHEN c.Status_compra = 'Cancelada' THEN c.Valor_total_compra ELSE 0 END) as TotalCanceladas,
                SUM(CASE WHEN c.Status_compra = 'Em processamento' THEN c.Valor_total_compra ELSE 0 END) as TotalProcessamento
               FROM compra c
               WHERE DATE(c.Data_hora_compra) BETWEEN :data_inicio AND :data_fim";
$stmtTotal = $db->prepare($queryTotal);
$stmtTotal->bindParam(':data_inicio', $data_inicio);
$stmtTotal->bindParam(':data_fim', $data_fim);
$stmtTotal->execute();
$totais = $stmtTotal->fetch(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Histórico de compras</h1>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-purple text-white">
                    Filtros
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="data_inicio" class="form-label">Data Início</label>
                            <input type="date" class="form-control" id="data_inicio" name="data_inicio" value="<?php echo $data_inicio; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="data_fim" class="form-label">Data Fim</label>
                            <input type="date" class="form-control" id="data_fim" name="data_fim" value="<?php echo $data_fim; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Todos</option>
                                <option value="Recebida" <?php echo ($status == 'Recebida') ? 'selected' : ''; ?>>Recebidas</option>
                                <option value="Em processamento" <?php echo ($status == 'Em processamento') ? 'selected' : ''; ?>>Em processamento</option>
                                <option value="Cancelada" <?php echo ($status == 'Cancelada') ? 'selected' : ''; ?>>Canceladas</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-purple">Filtrar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h5 class="card-title">compras Recebidas</h5>
                            <h2 class="card-text">€ <?php echo number_format($totais['TotalRecebidas'], 2); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <h5 class="card-title">Em Processamento</h5>
                            <h2 class="card-text">€ <?php echo number_format($totais['TotalProcessamento'], 2); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-danger">
                        <div class="card-body">
                            <h5 class="card-title">compras Canceladas</h5>
                            <h2 class="card-text">€ <?php echo number_format($totais['TotalCanceladas'], 2); ?></h2>
                        </div>
                    </div>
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