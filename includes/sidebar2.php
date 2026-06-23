<div class="container-fluid">
    <div class="row">
        <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo APP_ROOT; ?>/dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    
                    <?php if($auth->isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/produtos/">
                            <i class="bi bi-box-seam me-2"></i>
                            produtos
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/clientes/">
                            <i class="bi bi-people me-2"></i>
                            clientes
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/fornecedores/">
                            <i class="bi bi-truck me-2"></i>
                            fornecedores
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/estoque/">
                            <i class="bi bi-archive me-2"></i>
                            estoque
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/compras/">
                            <i class="bi bi-cart-plus me-2"></i>
                            compras
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/encomendas/">
                            <i class="bi bi-clipboard-check me-2"></i>
                            encomendas
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/usuarios/">
                            <i class="bi bi-person-lock me-2"></i>
                            Usuários
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/vendas/">
                            <i class="bi bi-cash-stack me-2"></i>
                            vendas
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/caixa/">
                            <i class="bi bi-cash-coin me-2"></i>
                            caixa
                        </a>
                    </li>

                    <?php if($auth->isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_ROOT; ?>/relatorios_vendas.php">
                            <i class="bi bi-graph-up"></i> Relatórios
                        </a>
                    </li>
                    <?php endif; ?>
                    
                </ul>
            </div>
        </nav>