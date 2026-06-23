<?php
require_once __DIR__ . '/../auth.php';
$auth->redirectIfNotLoggedIn();
// Caminho base da aplicação usado para links absolutos nas includes
if (!defined('APP_ROOT')) {
    define('APP_ROOT', '/sistema_de_faturacao');
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Faturação</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?php echo APP_ROOT; ?>/css/style.css" rel="stylesheet">
</head>
<body>
    <header class="navbar navbar-dark sticky-top bg-purple flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="<?php echo APP_ROOT; ?>/dashboard.php">Sistema de Faturação</a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="navbar-nav">
            <div class="nav-item text-nowrap d-flex align-items-center">
                <span class="px-3 text-white"><?php echo $_SESSION['user_name']; ?></span>
                <a class="nav-link px-3" href="<?php echo APP_ROOT; ?>/logout.php">Sair</a>
            </div>
        </div>
    </header>