<?php
require_once __DIR__ . '/db.php';

$database = new Database();
$db = $database->getConnection();

$sqlFile = __DIR__ . '/sql/create_movimentacao_estoque.sql';
if(!file_exists($sqlFile)) {
    echo "Arquivo SQL não encontrado: $sqlFile\n";
    exit(1);
}

$sql = file_get_contents($sqlFile);
$statements = array_filter(array_map('trim', explode(';', $sql)));

try {
    foreach($statements as $statement) {
        if ($statement === '') continue;
        $db->exec($statement);
    }
    echo "Tabela movimentacao_estoque criada ou já existente com sucesso.\n";
} catch (PDOException $e) {
    echo "Erro ao criar tabela: " . $e->getMessage() . "\n";
    exit(1);
}

?>
