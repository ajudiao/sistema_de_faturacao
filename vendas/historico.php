<?php
require_once '../auth.php';
$auth->redirectIfNotLoggedIn();
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Filtros
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');
$status = $_GET['status'] ?? '';

$query = "SELECT v.Cod_venda, v.Num_venda, v.Data_hora_venda, c.Nome_cliente, 
                 SUM(vi.Valor_total_item) as Total, v.Metodo_pagamento, v.Status_venda
          FROM venda v
          LEFT JOIN cliente c ON v.Cod_cliente = c.Cod_cliente
          LEFT JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda
          WHERE DATE(v.Data_hora_venda) BETWEEN :data_inicio AND :data_fim
          " . ($status ? " AND v.Status_venda = :status" : "") . "
          GROUP BY v.Cod_venda
          ORDER BY v.Data_hora_venda DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':data_inicio', $data_inicio);
$stmt->bindParam(':data_fim', $data_fim);
if($status) {
    $stmt->bindParam(':status', $status);
}
$stmt->execute();

// Totalizadores
$queryTotal = "SELECT 
                SUM(CASE WHEN v.Status_venda = 'Concluída' THEN vi.Valor_total_item ELSE 0 END) as TotalConcluidas,
                SUM(CASE WHEN v.Status_venda = 'Cancelada' THEN vi.Valor_total_item ELSE 0 END) as TotalCanceladas
               FROM venda v
               JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda
               WHERE DATE(v.Data_hora_venda) BETWEEN :data_inicio AND :data_fim";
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
                <h1 class="h2">Histórico de vendas</h1>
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
                                <option value="Concluída" <?php echo ($status == 'Concluída') ? 'selected' : ''; ?>>Concluídas</option>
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
                <div class="col-md-6">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h5 class="card-title">vendas Concluídas</h5>
                            <h2 class="card-text">€ <?php echo number_format($totais['TotalConcluidas'], 2); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card text-white bg-danger">
                        <div class="card-body">
                            <h5 class="card-title">vendas Canceladas</h5>
                            <h2 class="card-text">€ <?php echo number_format($totais['TotalCanceladas'], 2); ?></h2>
                        </div>
                    </div>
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
                                <td>€ <?php echo number_format($row['Total'], 2); ?></td>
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