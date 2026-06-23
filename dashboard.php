<?php
require_once 'includes/header.php';
require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

// Consultas para o dashboard
$vendasHoje = 0;
$estoqueBaixo = 0;
$caixaAberto = false;

try {
    // Total de vendas hoje
    $query = "SELECT COUNT(*) as total FROM venda WHERE DATE(Data_hora_venda) = CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $vendasHoje = $row['total'];
    
    // produtos com estoque baixo
    $query = "SELECT COUNT(*) as total FROM estoque WHERE Quantidade_disponivel <= Quantidade_minima";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $estoqueBaixo = $row['total'];
    
    // Verificar se o caixa está aberto
    $query = "SELECT COUNT(*) as total FROM caixa WHERE Status_caixa = 'Aberto'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $caixaAberto = ($row['total'] > 0);
} catch(PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once 'includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard</h1>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card text-white bg-purple">
                        <div class="card-body">
                            <h5 class="card-title">vendas Hoje</h5>
                            <h2 class="card-text"><?php echo $vendasHoje; ?></h2>
                            <a href="vendas/" class="text-white">Ver detalhes</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <h5 class="card-title">estoque Baixo</h5>
                            <h2 class="card-text"><?php echo $estoqueBaixo; ?></h2>
                            <a href="estoque/" class="text-white">Ver produtos</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card text-white <?php echo $caixaAberto ? 'bg-success' : 'bg-danger'; ?>">
                        <div class="card-body">
                            <h5 class="card-title">Status do caixa</h5>
                            <h2 class="card-text"><?php echo $caixaAberto ? 'Aberto' : 'Fechado'; ?></h2>
                            <a href="caixa/" class="text-white">Gerenciar caixa</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Últimas vendas
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>Nº venda</th>
                                            <th>cliente</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "SELECT v.Num_venda, c.Nome_cliente, SUM(vi.Valor_total_item) as Total 
                                                  FROM venda v 
                                                  LEFT JOIN cliente c ON v.Cod_cliente = c.Cod_cliente 
                                                  LEFT JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda 
                                                  GROUP BY v.Cod_venda 
                                                  ORDER BY v.Data_hora_venda DESC 
                                                  LIMIT 5";
                                        $stmt = $db->prepare($query);
                                        $stmt->execute();
                                        
                                        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo "<tr>
                                                    <td>{$row['Num_venda']}</td>
                                                    <td>{$row['Nome_cliente']}</td>
                                                    <td>" . number_format($row['Total'], 2) . " Kz</td>
                                                  </tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            produtos com estoque Baixo
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-sm">
                                    <thead>
                                        <tr>
                                            <th>produto</th>
                                            <th>estoque</th>
                                            <th>Mínimo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "SELECT p.Nome, e.Quantidade_disponivel, e.Quantidade_minima 
                                                  FROM estoque e 
                                                  JOIN produto p ON e.Cod_produto = p.Cod_produto 
                                                  WHERE e.Quantidade_disponivel <= e.Quantidade_minima 
                                                  ORDER BY e.Quantidade_disponivel ASC 
                                                  LIMIT 5";
                                        $stmt = $db->prepare($query);
                                        $stmt->execute();
                                        
                                        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo "<tr>
                                                    <td>{$row['Nome']}</td>
                                                    <td>{$row['Quantidade_disponivel']}</td>
                                                    <td>{$row['Quantidade_minima']}</td>
                                                  </tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>