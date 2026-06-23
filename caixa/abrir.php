<?php
require_once '../auth.php';
$auth->redirectIfNotLoggedIn();
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Verificar se já existe caixa aberto
$query = "SELECT COUNT(*) as total FROM caixa WHERE Status_caixa = 'Aberto'";
$stmt = $db->prepare($query);
$stmt->execute();
$caixaAberto = ($stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0);

if($caixaAberto) {
    $_SESSION['error'] = "Já existe um caixa aberto. Feche o caixa atual antes de abrir um novo.";
    header("Location: index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $saldo_inicial_raw = trim($_POST['saldo_inicial']);
    $saldo_inicial_raw = preg_replace('/[^0-9.,-]/', '', $saldo_inicial_raw);
    
    $hasComma = strpos($saldo_inicial_raw, ',') !== false;
    $hasDot = strpos($saldo_inicial_raw, '.') !== false;

    if($hasComma && $hasDot) {
        $saldo_inicial_raw = str_replace('.', '', $saldo_inicial_raw);
        $saldo_inicial_raw = str_replace(',', '.', $saldo_inicial_raw);
    } elseif($hasComma) {
        $saldo_inicial_raw = str_replace(',', '.', $saldo_inicial_raw);
    }

    $saldo_inicial = is_numeric($saldo_inicial_raw) ? $saldo_inicial_raw : 0;
    
    try {
        $db->beginTransaction();
        
        // Inserir caixa
        $query = "INSERT INTO caixa (Saldo_inicial, Total_entradas, Total_saidas, Cod_funcionario, Status_caixa) 
                  VALUES (:saldo_inicial, 0, 0, :cod_funcionario, 'Aberto')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':saldo_inicial', $saldo_inicial);
        $stmt->bindParam(':cod_funcionario', $_SESSION['user_id']);
        $stmt->execute();
        $cod_caixa = $db->lastInsertId();
        
        // Registrar abertura
        $query = "INSERT INTO abertura_de_caixa (Cod_caixa, Saldo_inicial, Cod_funcionario) 
                  VALUES (:cod_caixa, :saldo_inicial, :cod_funcionario)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':cod_caixa', $cod_caixa);
        $stmt->bindParam(':saldo_inicial', $saldo_inicial);
        $stmt->bindParam(':cod_funcionario', $_SESSION['user_id']);
        $stmt->execute();
        
        $db->commit();
        
        $_SESSION['success'] = "caixa aberto com sucesso!";
        header("Location: index.php");
        exit();
    } catch(PDOException $e) {
        $db->rollBack();
        $error = "Erro ao abrir caixa: " . $e->getMessage();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Abertura de caixa</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="saldo_inicial" class="form-label">Saldo Inicial (€)</label>
                            <input type="text" class="form-control" id="saldo_inicial" name="saldo_inicial" required>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" class="btn btn-purple">Abrir caixa</button>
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
    document.getElementById('saldo_inicial').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        value = (value / 100).toFixed(2) + '';
        value = value.replace(".", ",");
        value = value.replace(/(\d)(\d{3})(\d{3}),/g, "$1.$2.$3,");
        value = value.replace(/(\d)(\d{3}),/g, "$1.$2,");
        e.target.value = value;
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>