<?php

require_once '../includes/header.php';
require_once '../db.php';
$auth->redirectIfNotLoggedIn();

$database = new Database();
$db = $database->getConnection();

// Verificar status do caixa
$query = "SELECT COUNT(*) as total FROM caixa WHERE Status_caixa = 'Aberto'";
$stmt = $db->prepare($query);
$stmt->execute();
$caixaAberto = ($stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0);

// Buscar histórico de caixas
$query = "SELECT c.*, f.Nome_funcionario as AbertoPor 
          FROM caixa c 
          JOIN funcionario f ON c.Cod_funcionario = f.Cod_funcionario 
          ORDER BY c.Data_hora_abertura DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$caixas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Gestão de caixa</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <?php if($caixaAberto): ?>
                        <a href="fechar.php" class="btn btn-sm btn-danger me-2">
                            <i class="bi bi-lock"></i> Fechar caixa
                        </a>
                    <?php else: ?>
                        <a href="abrir.php" class="btn btn-sm btn-success me-2">
                            <i class="bi bi-unlock"></i> Abrir caixa
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-purple text-white">
                    Status Atual
                </div>
                <div class="card-body">
                    <?php if($caixaAberto): ?>
                        <?php
                        $query = "SELECT c.*, f.Nome_funcionario 
                                  FROM caixa c 
                                  JOIN funcionario f ON c.Cod_funcionario = f.Cod_funcionario 
                                  WHERE c.Status_caixa = 'Aberto' 
                                  LIMIT 1";
                        $stmt = $db->prepare($query);
                        $stmt->execute();
                        $caixaAtual = $stmt->fetch(PDO::FETCH_ASSOC);
                        ?>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Status:</strong> <span class="badge bg-success">Aberto</span></p>
                                <p><strong>Aberto por:</strong> <?php echo htmlspecialchars($caixaAtual['Nome_funcionario']); ?></p>
                                <p><strong>Data/Hora Abertura:</strong> <?php echo date('d/m/Y H:i', strtotime($caixaAtual['Data_hora_abertura'])); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Saldo Inicial:</strong> € <?php echo number_format($caixaAtual['Saldo_inicial'], 2); ?></p>
                                <p><strong>Total Entradas:</strong> € <?php echo number_format($caixaAtual['Total_entradas'], 2); ?></p>
                                <p><strong>Total Saídas:</strong> € <?php echo number_format($caixaAtual['Total_saidas'], 2); ?></p>
                                <p><strong>Saldo Atual:</strong> € <?php echo number_format($caixaAtual['Saldo_inicial'] + $caixaAtual['Total_entradas'] - $caixaAtual['Total_saidas'], 2); ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <h4>caixa Fechado</h4>
                            <p>Nenhum caixa aberto no momento.</p>
                            <a href="abrir.php" class="btn btn-purple">Abrir Novo caixa</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-purple text-white">
                    Histórico de caixas
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Nº caixa</th>
                                    <th>Aberto Por</th>
                                    <th>Abertura</th>
                                    <th>Fechamento</th>
                                    <th>Status</th>
                                    <th>Saldo Final</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($caixas as $caixa): ?>
                                    <tr>
                                        <td><?php echo $caixa['Cod_caixa']; ?></td>
                                        <td><?php echo htmlspecialchars($caixa['AbertoPor']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($caixa['Data_hora_abertura'])); ?></td>
                                        <td>
                                            <?php if($caixa['Data_hora_fecho']): ?>
                                                <?php echo date('d/m/Y H:i', strtotime($caixa['Data_hora_fecho'])); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($caixa['Status_caixa'] == 'Aberto'): ?>
                                                <span class="badge bg-success">Aberto</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Fechado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($caixa['Status_caixa'] == 'Fechado'): ?>
                                                € <?php echo number_format($caixa['Saldo_final'], 2); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>