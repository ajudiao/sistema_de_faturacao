<?php
require_once '../auth.php';
$auth->checkPermission('Administrador');
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();

// Buscar fornecedores
$fornecedores = [];
$query = "SELECT Cod_fornecedor, Nome FROM fornecedor WHERE Status = 'Ativo' ORDER BY Nome";
$stmt = $db->prepare($query);
$stmt->execute();
$fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar produtos
$produtos = [];
$query = "SELECT p.Cod_produto, p.Nome, p.Categoria, e.Quantidade_disponivel 
          FROM produto p
          JOIN estoque e ON p.Cod_produto = e.Cod_produto
          WHERE e.Cod_armazem = 1
          ORDER BY p.Nome";
$stmt = $db->prepare($query);
$stmt->execute();
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cod_fornecedor = $_POST['cod_fornecedor'];
    $metodo_pagamento = $_POST['metodo_pagamento'];
    $itens = json_decode($_POST['itens_json'], true);
    
    try {
        $db->beginTransaction();
        
        // Calcular total
        $total = 0;
        foreach($itens as $item) {
            $total += $item['preco'] * $item['quantidade'];
        }
        
        // Gerar número de compra
        $num_compra = 'COMP-' . date('Ymd') . '-' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Inserir compra
        $query = "INSERT INTO compra (Num_compra, Cod_fornecedor, Metodo_pagamento, Valor_total_compra) 
                  VALUES (:num_compra, :cod_fornecedor, :metodo_pagamento, :valor_total)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':num_compra', $num_compra);
        $stmt->bindParam(':cod_fornecedor', $cod_fornecedor);
        $stmt->bindParam(':metodo_pagamento', $metodo_pagamento);
        $stmt->bindParam(':valor_total', $total);
        $stmt->execute();
        $cod_compra = $db->lastInsertId();
        
        // Inserir itens da compra
        foreach($itens as $item) {
            $query = "INSERT INTO compra_itens (Cod_compra, Cod_produto, Quantidade_compra, Preco_unitario, Valor_total_item, Cod_armazem) 
                      VALUES (:cod_compra, :cod_produto, :quantidade, :preco_unitario, :valor_total, 1)";
            $stmt = $db->prepare($query);
            $preco_unitario = floatval(str_replace(',', '.', $item['preco']));
            $valor_total = $preco_unitario * intval($item['quantidade']);
            $stmt->bindParam(':cod_compra', $cod_compra);
            $stmt->bindParam(':cod_produto', $item['id']);
            $stmt->bindParam(':quantidade', $item['quantidade']);
            $stmt->bindValue(':preco_unitario', number_format($preco_unitario, 2, '.', ''));
            $stmt->bindValue(':valor_total', number_format($valor_total, 2, '.', ''));
            $stmt->execute();
        }
        
        $db->commit();
        
        $_SESSION['success'] = "compra cadastrada com sucesso! Número: $num_compra";
        header("Location: index.php");
        exit();
    } catch(PDOException $e) {
        $db->rollBack();
        $error = "Erro ao cadastrar compra: " . $e->getMessage();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Nova compra</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div id="compra-container" class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-purple text-white">
                            Dados da compra
                        </div>
                        <div class="card-body">
                            <form id="compra-form" method="POST">
                                <div class="mb-3">
                                    <label for="cod_fornecedor" class="form-label">fornecedor</label>
                                    <select class="form-select" id="cod_fornecedor" name="cod_fornecedor" required>
                                        <option value="">Selecione um fornecedor</option>
                                        <?php foreach($fornecedores as $fornecedor): ?>
                                            <option value="<?php echo $fornecedor['Cod_fornecedor']; ?>"><?php echo htmlspecialchars($fornecedor['Nome']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="metodo_pagamento" class="form-label">Método de Pagamento</label>
                                    <select class="form-select" id="metodo_pagamento" name="metodo_pagamento" required>
                                        <option value="Transferência Bancária">Transferência Bancária</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="Dinheiro">Dinheiro</option>
                                        <option value="Cartão">Cartão</option>
                                    </select>
                                </div>
                                
                                <input type="hidden" name="itens_json" id="itens_json" value="[]">
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            produtos Disponíveis
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <input type="text" id="search-produtos" class="form-control" placeholder="Buscar produto...">
                            </div>
                            
                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>produto</th>
                                            <th>estoque</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody id="produtos-list">
                                        <?php foreach($produtos as $produto): ?>
                                            <tr data-id="<?php echo $produto['Cod_produto']; ?>" data-name="<?php echo htmlspecialchars($produto['Nome']); ?>" data-category="<?php echo htmlspecialchars($produto['Categoria']); ?>">
                                                <td><?php echo htmlspecialchars($produto['Nome']); ?></td>
                                                <td><?php echo $produto['Quantidade_disponivel']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-purple add-produto" data-id="<?php echo $produto['Cod_produto']; ?>" data-name="<?php echo htmlspecialchars($produto['Nome']); ?>">
                                                        <i class="bi bi-plus"></i> Adicionar
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Itens da compra
                        </div>
                        <div class="card-body">
                            <div id="itens-compra" class="mb-3" style="max-height: 400px; overflow-y: auto;">
                                <div class="text-center text-muted py-3">Nenhum item adicionado</div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <strong>Total:</strong>
                                    <span id="total-compra">€ 0.00</span>
                                </div>
                            </div>
                            
                            <button type="button" id="finalizar-compra" class="btn btn-purple w-100" disabled>
                                Finalizar compra
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const itens = [];
    const produtosList = document.getElementById('produtos-list');
    const itenscompra = document.getElementById('itens-compra');
    const totalcompra = document.getElementById('total-compra');
    const itensJsonInput = document.getElementById('itens_json');
    const finalizarcompraBtn = document.getElementById('finalizar-compra');
    const searchInput = document.getElementById('search-produtos');
    
    // Adicionar produto à compra
    document.querySelectorAll('.add-produto').forEach(button => {
        button.addEventListener('click', function() {
            const produtoId = parseInt(this.dataset.id);
            const produtoNome = this.dataset.name;
            
            const existingItem = itens.find(item => item.id === produtoId);
            
            if(existingItem) {
                existingItem.quantidade++;
            } else {
                itens.push({
                    id: produtoId,
                    name: produtoNome,
                    preco: 0,
                    quantidade: 1
                });
            }
            
            updateItenscompra();
        });
    });
    
    // Atualizar lista de itens da compra
    function updateItenscompra() {
        if(itens.length === 0) {
            itenscompra.innerHTML = '<div class="text-center text-muted py-3">Nenhum item adicionado</div>';
            totalcompra.textContent = '€ 0.00';
            finalizarcompraBtn.disabled = true;
            itensJsonInput.value = '[]';
            return;
        }
        
        let html = '';
        let total = 0;
        
        itens.forEach((item, index) => {
            const itemTotal = item.preco * item.quantidade;
            total += itemTotal;
            
            html += `
                <div class="item-compra mb-3 p-2 border rounded">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>${item.name}</strong>
                        <button type="button" class="btn btn-sm btn-danger remove-item" data-index="${index}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small">Preço Unitário</label>
                            <input type="number" step="0.01" class="form-control form-control-sm item-price" data-index="${index}" value="${item.preco.toFixed(2)}">
                        </div>
                        <div class="col-4">
                            <label class="form-label small">Quantidade</label>
                            <input type="number" class="form-control form-control-sm item-quantity" data-index="${index}" value="${item.quantidade}" min="1">
                        </div>
                        <div class="col-2 d-flex align-items-end">
                            <span class="small">${itemTotal.toFixed(2)} €</span>
                        </div>
                    </div>
                </div>
            `;
        });
        
        itenscompra.innerHTML = html;
        totalcompra.textContent = `€ ${total.toFixed(2)}`;
        finalizarcompraBtn.disabled = false;
        itensJsonInput.value = JSON.stringify(itens);
        
        // Adicionar eventos aos inputs
        document.querySelectorAll('.item-price').forEach(input => {
            input.addEventListener('change', function() {
                const index = parseInt(this.dataset.index);
                itens[index].preco = parseFloat(this.value);
                updateItenscompra();
            });
        });
        
        document.querySelectorAll('.item-quantity').forEach(input => {
            input.addEventListener('change', function() {
                const index = parseInt(this.dataset.index);
                itens[index].quantidade = parseInt(this.value);
                updateItenscompra();
            });
        });
        
        document.querySelectorAll('.remove-item').forEach(button => {
            button.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                itens.splice(index, 1);
                updateItenscompra();
            });
        });
    }
    
    // Filtrar produtos
    function filterProducts() {
        const searchTerm = searchInput.value.toLowerCase();
        
        document.querySelectorAll('#produtos-list tr').forEach(row => {
            const name = row.dataset.name.toLowerCase();
            const category = row.dataset.category.toLowerCase();
            
            if(name.includes(searchTerm) || category.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    searchInput.addEventListener('input', filterProducts);
    
    // Finalizar compra
    finalizarcompraBtn.addEventListener('click', function() {
        document.getElementById('compra-form').submit();
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>