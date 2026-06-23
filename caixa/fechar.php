<?php
require_once '../auth.php';
$auth->redirectIfNotLoggedIn();
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Buscar caixa aberto
$query = "SELECT c.*, f.Nome_funcionario 
          FROM caixa c 
          JOIN funcionario f ON c.Cod_funcionario = f.Cod_funcionario 
          WHERE c.Status_caixa = 'Aberto' 
          LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$caixa = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$caixa) {
    $_SESSION['error'] = "Nenhum caixa aberto encontrado.";
    header("Location: index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $saldo_final = str_replace(',', '.', $_POST['saldo_final']);
    $observacoes = $_POST['observacoes'];
    
    try {
        $db->beginTransaction();
        
        // Atualizar caixa
        $query = "UPDATE caixa 
                  SET Data_hora_fecho = NOW(), 
                      Saldo_final = :saldo_final, 
                      Responsavel_fecho = :responsavel, 
                      Status_caixa = 'Fechado' 
                  WHERE Cod_caixa = :cod_caixa";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':saldo_final', $saldo_final);
        $stmt->bindParam(':responsavel', $_SESSION['user_name']);
        $stmt->bindParam(':cod_caixa', $caixa['Cod_caixa']);
        $stmt->execute();
        
        $db->commit();
        
        $_SESSION['success'] = "caixa fechado com sucesso!";
        header("Location: index.php");
        exit();
    } catch(PDOException $e) {
        $db->rollBack();
        $error = "Erro ao fechar caixa: " . $e->getMessage();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Fechamento de caixa</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-purple text-white">
                    Resumo do caixa
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Aberto por:</strong> <?php echo htmlspecialchars($caixa['Nome_funcionario']); ?></p>
                            <p><strong>Data/Hora Abertura:</strong> <?php echo date('d/m/Y H:i', strtotime($caixa['Data_hora_abertura'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Saldo Inicial:</strong> € <?php echo number_format($caixa['Saldo_inicial'], 2); ?></p>
                            <p><strong>Total Entradas:</strong> € <?php echo number_format($caixa['Total_entradas'], 2); ?></p>
                            <p><strong>Total Saídas:</strong> € <?php echo number_format($caixa['Total_saidas'], 2); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="saldo_final" class="form-label">Saldo Final (€)</label>
                            <input type="text" class="form-control" id="saldo_final" name="saldo_final" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="observacoes" class="form-label">Observações</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="3"></textarea>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" class="btn btn-purple">Fechar caixa</button>
                            <a href="index.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Máscara para o valor monetário
    document.getElementById('saldo_final').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        value = (value / 100).toFixed(2) + '';
        value = value.replace(".", ",");
        value = value.replace(/(\d)(\d{3})(\d{3}),/g, "$1.$2.$3,");
        value = value.replace(/(\d)(\d{3}),/g, "$1.$2,");
        e.target.value = value;
    });
    
    // Calcular saldo final esperado
    const saldoInicial = <?php echo $caixa['Saldo_inicial']; ?>;
    const totalEntradas = <?php echo $caixa['Total_entradas']; ?>;
    const totalSaidas = <?php echo $caixa['Total_saidas']; ?>;
    const saldoFinalEsperado = saldoInicial + totalEntradas - totalSaidas;
    
    document.getElementById('saldo_final').value = saldoFinalEsperado.toFixed(2).replace('.', ',');
});
</script>

<?php require_once '../includes/footer.php'; ?>