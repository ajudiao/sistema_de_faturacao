<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../db.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$id = intval($_POST['id']);

try {
    // Checar dependências
    $deps = [];

    $checks = [
        'venda_itens' => "SELECT COUNT(*) FROM venda_itens WHERE Cod_produto = :id",
        'compra_itens' => "SELECT COUNT(*) FROM compra_itens WHERE Cod_produto = :id",
        'encomenda' => "SELECT COUNT(*) FROM encomenda WHERE Cod_produto = :id",
        'estoque' => "SELECT COUNT(*) FROM estoque WHERE Cod_produto = :id"
    ];

    foreach($checks as $name => $sql) {
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int) $stmt->fetchColumn();
        if($count > 0) {
            $deps[$name] = $count;
        }
    }

    if(count($deps) > 0) {
        $messages = [];
        foreach($deps as $table => $c) {
            $messages[] = "{$c} registro(s) em {$table}";
        }
        $_SESSION['error'] = "Não é possível excluir o produto: " . implode(', ', $messages) . ". Remova primeiro as associações ou desative o produto.";
        header("Location: index.php");
        exit();
    }

    // Sem dependências — deletar produto
    $db->beginTransaction();

    // Remover do estoque por segurança (se existir registro órfão)
    $stmt = $db->prepare("DELETE FROM estoque WHERE Cod_produto = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    $stmt = $db->prepare("DELETE FROM produto WHERE Cod_produto = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    $db->commit();

    $_SESSION['success'] = "Produto excluído com sucesso.";
    header("Location: index.php");
    exit();

} catch(PDOException $e) {
    if($db->inTransaction()) $db->rollBack();
    $_SESSION['error'] = "Erro ao excluir produto: " . $e->getMessage();
    header("Location: index.php");
    exit();
}
