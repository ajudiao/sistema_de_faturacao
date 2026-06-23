<?php
require_once '../auth.php';
$auth->redirectIfNotLoggedIn();
require_once '../includes/header.php';
require_once '../db.php';

$database = new Database();
$db = $database->getConnection();
// Garantir que a tabela de movimentações exista (cria se necessário)
$database->ensureMovimentacaoTableExists();

// Buscar categorias para filtro
$categorias = [];
$query = "SELECT DISTINCT Categoria FROM produto WHERE Categoria IS NOT NULL ORDER BY Categoria";
$stmt = $db->prepare($query);
$stmt->execute();
$categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Buscar clientes para o dropdown
$clientes = [];
$query = "SELECT Cod_cliente, Nome_cliente FROM cliente ORDER BY Nome_cliente";
$stmt = $db->prepare($query);
$stmt->execute();
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Processar venda
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['finalizar_venda'])) {
    $cod_cliente = $_POST['cod_cliente'] ?: null;
    $metodo_pagamento = $_POST['metodo_pagamento'];
    $itens = json_decode($_POST['itens_json'], true);
    
    try {
        $db->beginTransaction();
        
        // Calcular totais
        $subtotal = 0;
        foreach($itens as $item) {
            $subtotal += $item['preco'] * $item['quantidade'];
        }
        $iva = $subtotal * 0.14; // 23% de IVA
        $total = $subtotal + $iva;
        
        // Gerar número de venda
        $num_venda = 'VEN-' . date('Ymd') . '-' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Inserir venda
        $query = "INSERT INTO venda (Num_venda, Cod_cliente, Iva, Metodo_pagamento) 
                  VALUES (:num_venda, :cod_cliente, :iva, :metodo_pagamento)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':num_venda', $num_venda);
        $stmt->bindParam(':cod_cliente', $cod_cliente);
        $stmt->bindParam(':iva', $iva);
        $stmt->bindParam(':metodo_pagamento', $metodo_pagamento);
        $stmt->execute();
        $cod_venda = $db->lastInsertId();
        
        // Inserir itens da venda e atualizar estoque
        foreach($itens as $item) {
            // Inserir item da venda
            $query = "INSERT INTO venda_itens (Cod_venda, Cod_produto, Quantidade, Preco_unitario, Valor_total_item) 
                      VALUES (:cod_venda, :cod_produto, :quantidade, :preco_unitario, :valor_total)";
            $stmt = $db->prepare($query);
            $preco_unitario = floatval(str_replace(',', '.', $item['preco']));
            $valor_total = $preco_unitario * intval($item['quantidade']);
            $stmt->bindParam(':cod_venda', $cod_venda);
            $stmt->bindParam(':cod_produto', $item['id']);
            $stmt->bindParam(':quantidade', $item['quantidade']);
            $stmt->bindValue(':preco_unitario', number_format($preco_unitario, 2, '.', ''));
            $stmt->bindValue(':valor_total', number_format($valor_total, 2, '.', ''));
            $stmt->execute();
            
            // Atualizar estoque
            $query = "UPDATE estoque 
                      SET Quantidade_disponivel = Quantidade_disponivel - :quantidade 
                      WHERE Cod_produto = :cod_produto AND Cod_armazem = 1"; // Assumindo armazém principal
            $stmt = $db->prepare($query);
            $stmt->bindParam(':quantidade', $item['quantidade']);
            $stmt->bindParam(':cod_produto', $item['id']);
            $stmt->execute();
            
            // Registrar movimentação de estoque
            $query = "INSERT INTO movimentacao_estoque (Cod_produto, Cod_armazem, Tipo_movimentacao, Quantidade, Referencia, Observacao) 
                      VALUES (:cod_produto, 1, 'Saída', :quantidade, :referencia, 'venda realizada no POS')";
            $stmt = $db->prepare($query);
            $referencia = 'venda-' . $cod_venda;
            $stmt->bindParam(':cod_produto', $item['id']);
            $stmt->bindParam(':quantidade', $item['quantidade']);
            $stmt->bindParam(':referencia', $referencia);
            $stmt->execute();
        }
        
        // Verificar se o caixa está aberto e atualizar
        $query = "SELECT Cod_caixa FROM caixa WHERE Status_caixa = 'Aberto' LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $caixa = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($caixa) {
            $query = "UPDATE caixa SET Total_entradas = Total_entradas + :total WHERE Cod_caixa = :cod_caixa";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':total', $total);
            $stmt->bindParam(':cod_caixa', $caixa['Cod_caixa']);
            $stmt->execute();
        }
        
        $db->commit();
        
        $_SESSION['success'] = "venda realizada com sucesso! Número: $num_venda";
        header("Location: pos.php");
        exit();
    } catch(PDOException $e) {
        $db->rollBack();
        $error = "Erro ao processar venda: " . $e->getMessage();
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Ponto de venda (POS)</h1>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <div id="pos-container">
                <div id="product-list">
                    <div class="card mb-3">
                        <div class="card-header bg-purple text-white">
                            produtos
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <input type="text" id="search-products" class="form-control" placeholder="Buscar produto...">
                            </div>
                            <div class="mb-3">
                                <select id="filter-category" class="form-select">
                                    <option value="">Todas as categorias</option>
                                    <?php foreach($categorias as $categoria): ?>
                                        <option value="<?php echo htmlspecialchars($categoria); ?>"><?php echo htmlspecialchars($categoria); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="row" id="products-grid">
                                <?php
                                $query = "SELECT p.Cod_produto, p.Nome, p.Categoria, p.Peso_volume, e.Quantidade_disponivel 
                                          FROM produto p 
                                          JOIN estoque e ON p.Cod_produto = e.Cod_produto 
                                          WHERE e.Quantidade_disponivel > 0 
                                          ORDER BY p.Nome";
                                $stmt = $db->prepare($query);
                                $stmt->execute();
                                
                                while($row = $stmt->fetch(PDO::FETCH_ASSOC)): 
                                    $preco = rand(5, 100); // Simulando preço - em um sistema real, isso viria do banco de dados
                                ?>
                                    <div class="col-md-4 mb-3 product-card" data-id="<?php echo $row['Cod_produto']; ?>" data-name="<?php echo htmlspecialchars($row['Nome']); ?>" data-category="<?php echo htmlspecialchars($row['Categoria']); ?>" data-price="<?php echo $preco; ?>" data-stock="<?php echo $row['Quantidade_disponivel']; ?>">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($row['Nome']); ?></h6>
                                                <p class="card-text small text-muted"><?php echo htmlspecialchars($row['Categoria']); ?></p>
                                                <p class="card-text"> <?php echo number_format($preco, 2); ?> Kz</p>
                                                <p class="card-text small">estoque: <?php echo $row['Quantidade_disponivel']; ?></p>
                                                <button class="btn btn-sm btn-purple add-to-cart">Adicionar</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="cart-container">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            Carrinho de compras
                        </div>
                        <div class="card-body">
                            <form id="sale-form" method="POST">
                                <div class="mb-3">
                                    <label for="cod_cliente" class="form-label">cliente</label>
                                    <select class="form-select" id="cod_cliente" name="cod_cliente">
                                        <option value="">cliente não identificado</option>
                                        <?php foreach($clientes as $cliente): ?>
                                            <option value="<?php echo $cliente['Cod_cliente']; ?>"><?php echo htmlspecialchars($cliente['Nome_cliente']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="metodo_pagamento" class="form-label">Método de Pagamento</label>
                                    <select class="form-select" id="metodo_pagamento" name="metodo_pagamento" required>
                                        <option value="Dinheiro">Dinheiro</option>
                                        <option value="Cartão de Crédito">Cartão de Crédito</option>
                                        <option value="Cartão de Débito">Cartão de Débito</option>
                                        <option value="MB Way">MB Way</option>
                                        <option value="Transferência">Transferência</option>
                                    </select>
                                </div>
                                
                                <div id="cart-items" class="mb-3">
                                    <div class="text-center text-muted py-3">Carrinho vazio</div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <strong>Subtotal:</strong>
                                        <span id="subtotal">0.00 Kz</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <strong>IVA (14%):</strong>
                                        <span id="iva">0.00 Kz</span>
                                    </div>
                                    <div class="d-flex justify-content-between fs-5 mt-2">
                                        <strong>Total:</strong>
                                        <span id="total">0.00 Kz</span>
                                    </div>
                                </div>
                                
                                <input type="hidden" name="itens_json" id="itens_json" value="[]">
                                <input type="hidden" name="finalizar_venda" value="1">
                                
                                <button type="submit" class="btn btn-purple w-100" id="finalizar-venda" disabled>
                                    Finalizar venda
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cart = [];
    const productsGrid = document.getElementById('products-grid');
    const searchInput = document.getElementById('search-products');
    const categoryFilter = document.getElementById('filter-category');
    const cartItemsContainer = document.getElementById('cart-items');
    const subtotalElement = document.getElementById('subtotal');
    const ivaElement = document.getElementById('iva');
    const totalElement = document.getElementById('total');
    const itemsJsonInput = document.getElementById('itens_json');
    const finalizarvendaBtn = document.getElementById('finalizar-venda');
    
    // Adicionar produto ao carrinho
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function() {
            const productCard = this.closest('.product-card');
            const productId = parseInt(productCard.dataset.id);
            const productName = productCard.dataset.name;
            const productPrice = parseFloat(productCard.dataset.price);
            const productStock = parseInt(productCard.dataset.stock);
            
            // Verificar se o produto já está no carrinho
            const existingItem = cart.find(item => item.id === productId);
            
            if(existingItem) {
                if(existingItem.quantidade < productStock) {
                    existingItem.quantidade++;
                } else {
                    alert('Quantidade em estoque insuficiente!');
                    return;
                }
            } else {
                if(productStock > 0) {
                    cart.push({
                        id: productId,
                        name: productName,
                        preco: productPrice,
                        quantidade: 1
                    });
                } else {
                    alert('produto sem estoque disponível!');
                    return;
                }
            }
            
            updateCart();
        });
    });
    
    // Atualizar carrinho
    function updateCart() {
        if(cart.length === 0) {
            cartItemsContainer.innerHTML = '<div class="text-center text-muted py-3">Carrinho vazio</div>';
            subtotalElement.textContent = '0.00 Kz';
            ivaElement.textContent = '0.00 Kz';
            totalElement.textContent = '0.00 Kz';
            finalizarvendaBtn.disabled = true;
            itemsJsonInput.value = '[]';
            return;
        }
        
        let subtotal = 0;
        let html = '';
        
        cart.forEach((item, index) => {
            const itemTotal = item.preco * item.quantidade;
            subtotal += itemTotal;
            
            html += `
                <div class="cart-item">
                    <div class="d-flex justify-content-between">
                        <div>
                            <strong>${item.name}</strong><br>
                            <small>${item.preco.toFixed(2)} x ${item.quantidade} Kz</small>
                        </div>
                        <div class="text-end">
                            <div>${itemTotal.toFixed(2)} Kz</div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary decrease-quantity" data-index="${index}">-</button>
                                <button type="button" class="btn btn-outline-danger remove-item" data-index="${index}">×</button>
                                <button type="button" class="btn btn-outline-secondary increase-quantity" data-index="${index}">+</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        cartItemsContainer.innerHTML = html;
        
        const iva = subtotal * 0.14;
        const total = subtotal + iva;
        
        subtotalElement.textContent = `${subtotal.toFixed(2)} Kz`;
        ivaElement.textContent = `${iva.toFixed(2)} Kz`;
        totalElement.textContent = `${total.toFixed(2)} Kz`;
        finalizarvendaBtn.disabled = false;
        itemsJsonInput.value = JSON.stringify(cart);
        
        // Adicionar eventos aos botões do carrinho
        document.querySelectorAll('.decrease-quantity').forEach(button => {
            button.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                if(cart[index].quantidade > 1) {
                    cart[index].quantidade--;
                    updateCart();
                }
            });
        });
        
        document.querySelectorAll('.increase-quantity').forEach(button => {
            button.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                const productId = cart[index].id;
                const productCard = document.querySelector(`.product-card[data-id="${productId}"]`);
                const productStock = parseInt(productCard.dataset.stock);
                
                if(cart[index].quantidade < productStock) {
                    cart[index].quantidade++;
                    updateCart();
                } else {
                    alert('Quantidade em estoque insuficiente!');
                }
            });
        });
        
        document.querySelectorAll('.remove-item').forEach(button => {
            button.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                cart.splice(index, 1);
                updateCart();
            });
        });
    }
    
    // Filtrar produtos
    function filterProducts() {
        const searchTerm = searchInput.value.toLowerCase();
        const category = categoryFilter.value.toLowerCase();
        
        document.querySelectorAll('.product-card').forEach(card => {
            const name = card.dataset.name.toLowerCase();
            const cardCategory = card.dataset.category.toLowerCase();
            
            const matchesSearch = name.includes(searchTerm);
            const matchesCategory = category === '' || cardCategory === category;
            
            if(matchesSearch && matchesCategory) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
    
    searchInput.addEventListener('input', filterProducts);
    categoryFilter.addEventListener('change', filterProducts);
});
</script>

<?php require_once '../includes/footer.php'; ?>