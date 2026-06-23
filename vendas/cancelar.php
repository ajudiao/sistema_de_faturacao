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

$query = "SELECT Cod_venda, Status_venda FROM venda WHERE Cod_venda = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$venda = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$venda) {
    $_SESSION['error'] = "Venda não encontrada.";
    header("Location: index.php");
    exit();
}

if($venda['Status_venda'] === 'Cancelada') {
    $_SESSION['info'] = "Esta venda já está cancelada.";
    header("Location: index.php");
    exit();
}

$query = "UPDATE venda SET Status_venda = 'Cancelada' WHERE Cod_venda = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();

$_SESSION['success'] = "Venda cancelada com sucesso.";
header("Location: index.php");
exit();
