<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $nif = $_POST['nif'];
    $telefone = $_POST['telefone'];
    $email = $_POST['email'];
    $morada = $_POST['morada'];
    $codigo_postal = $_POST['codigo_postal'];
    $pais = $_POST['pais'];
    $provincia = $_POST['provincia'];
    
    try {
        $query = "INSERT INTO cliente (Nome_cliente, NIF, Telefone, Email, Morada, Código_postal, País, Província) 
                  VALUES (:nome, :nif, :telefone, :email, :morada, :codigo_postal, :pais, :provincia)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':nif', $nif);
        $stmt->bindParam(':telefone', $telefone);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':morada', $morada);
        $stmt->bindParam(':codigo_postal', $codigo_postal);
        $stmt->bindParam(':pais', $pais);
        $stmt->bindParam(':provincia', $provincia);
        
        if($stmt->execute()) {
            $cod_cliente = $db->lastInsertId();
            $_SESSION['success'] = "cliente cadastrado com sucesso!";
            header("Location: visualizar.php?id=$cod_cliente");
            exit();
        } else {
            $error = "Erro ao cadastrar cliente. Por favor, tente novamente.";
        }
    } catch(PDOException $e) {
        $error = "Erro: " . $e->getMessage();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Cadastrar Novo cliente</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome Completo</label>
                        <input type="text" class="form-control" id="nome" name="nome" required>
                    </div>
                    <div class="col-md-6">
                        <label for="nif" class="form-label">NIF</label>
                        <input type="text" class="form-control" id="nif" name="nif">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="telefone" class="form-label">Telefone</label>
                        <input type="text" class="form-control" id="telefone" name="telefone">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="morada" class="form-label">Morada</label>
                    <input type="text" class="form-control" id="morada" name="morada">
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="codigo_postal" class="form-label">Código Postal</label>
                        <input type="text" class="form-control" id="codigo_postal" name="codigo_postal">
                    </div>
                    <div class="col-md-4">
                        <label for="pais" class="form-label">País</label>
                        <input type="text" class="form-control" id="pais" name="pais" value="Portugal">
                    </div>
                    <div class="col-md-4">
                        <label for="provincia" class="form-label">Província</label>
                        <input type="text" class="form-control" id="provincia" name="provincia">
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-purple">Cadastrar cliente</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>