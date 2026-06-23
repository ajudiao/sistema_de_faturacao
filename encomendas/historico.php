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

$query = "SELECT e.Cod_encomenda, e.Num_encomenda, e.Data_hora_encomenda, 
                 c.Nome_cliente, p.Nome as produtoNome, e.Quantidade_a_encomendar,
                 e.Data_prevista_entrega, e.Valor_total_item,
                 CASE 
                    WHEN e.Data_prevista_entrega < CURDATE() THEN 'Atrasada'
                    ELSE 'Pendente'
                 END as Status
          FROM encomenda e
          JOIN cliente c ON e.Cod_cliente = c.Cod_cliente
          JOIN produto p ON e.Cod_produto = p.Cod_produto
          WHERE DATE(e.Data_hora_encomenda) BETWEEN :data_inicio AND :data_fim
          " . ($status ? " AND CASE 
                    WHEN e.Data_prevista_entrega < CURDATE() THEN 'Atrasada'
                    ELSE 'Pendente'
                 END = :status" : "") . "
          ORDER BY e.Data_hora_encomenda DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':data_inicio', $data_inicio);
$stmt->bindParam(':data_fim', $data_fim);
if($status) {
    $stmt->bindParam(':status', $status);
}
$stmt->execute();

// Totalizadores
$queryTotal = "SELECT 
                COUNT(*) as Totalencomendas,
                SUM(Valor_total_item) as TotalValor
               FROM encomenda
               WHERE DATE(Data_hora_encomenda) BETWEEN :data_inicio AND :data_fim";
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
                <h1 class="h2">Histórico de encomendas</h1>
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
                                <option value="Pendente" <?php echo ($status == 'Pendente') ? 'selected' : ''; ?>>Pendentes</option>
                                <option value="Atrasada" <?php echo ($status == 'Atrasada') ? 'selected' : ''; ?>>Atrasadas</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-purple">Filtrar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card text-white bg-purple">
                        <div class="card-body">
                            <h5 class="card-title">Total encomendas</h5>
                            <h2 class="card-text"><?php echo $totais['Totalencomendas']; ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h5 class="card-title">Valor Total</h5>
                            <h2 class="card-text">€ <?php echo number_format($totais['TotalValor'], 2); ?></h2>
                        </div>
                    </div>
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
                            <th>Status</th>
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
                                    <?php if($row['Status'] == 'Atrasada'): ?>
                                        <span class="badge bg-danger">Atrasada</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Pendente</span>
                                    <?php endif; ?>
                                </td>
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