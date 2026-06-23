<?php
require_once 'auth.php';
$auth->checkPermission('Administrador');
require_once 'db.php';

// Incluir a biblioteca TCPDF para geração de PDF
require_once 'tcpdf/tcpdf.php';

$database = new Database();
$db = $database->getConnection();

// Verificar se foi solicitado a geração de PDF
$gerar_pdf = isset($_GET['pdf']) && $_GET['pdf'] == 1;
$tipo_relatorio = $_GET['tipo'] ?? 'diario';
$data_selecionada = $_GET['data'] ?? date('Y-m-d');
$mes_selecionado = $_GET['mes'] ?? date('Y-m');
$ano_selecionado = $_GET['ano'] ?? date('Y');

// Função para gerar o PDF
function gerarPDF($titulo, $cabecalho, $dados, $total) {
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Configurações do documento
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Sistema de Faturação');
    $pdf->SetTitle($titulo);
    $pdf->SetSubject('Relatório de vendas');
    
    // Margens
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
    
    // Quebras de página automáticas
    $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
    
    // Fator de escala da imagem
    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
    
    // Adicionar página
    $pdf->AddPage();
    
    // Logo
    $pdf->Image('assets/logo.png', 10, 10, 30, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
    
    // Título
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 15, $titulo, 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 10, 'Gerado em: ' . date('d/m/Y H:i:s'), 0, 1, 'C');
    $pdf->Ln(10);
    
    // Cabeçalho da tabela
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(25, 7, $cabecalho[0], 1, 0, 'C', 1);
    $pdf->Cell(40, 7, $cabecalho[1], 1, 0, 'C', 1);
    $pdf->Cell(30, 7, $cabecalho[2], 1, 0, 'C', 1);
    $pdf->Cell(25, 7, $cabecalho[3], 1, 0, 'C', 1);
    $pdf->Cell(25, 7, $cabecalho[4], 1, 0, 'C', 1);
    $pdf->Cell(40, 7, $cabecalho[5], 1, 1, 'C', 1);
    
    // Dados
    $pdf->SetFont('helvetica', '', 9);
    foreach($dados as $row) {
        $pdf->Cell(25, 6, $row['Num_venda'], 1, 0, 'C');
        $pdf->Cell(40, 6, date('d/m/Y H:i', strtotime($row['Data_hora_venda'])), 1, 0, 'C');
        $pdf->Cell(30, 6, $row['Nome_cliente'] ?? 'N/A', 1, 0, 'L');
        $pdf->Cell(25, 6, '€ ' . number_format($row['Subtotal'], 2), 1, 0, 'R');
        $pdf->Cell(25, 6, '€ ' . number_format($row['IVA'], 2), 1, 0, 'R');
        $pdf->Cell(40, 6, $row['Metodo_pagamento'], 1, 1, 'C');
    }
    
    // Total
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(120, 7, 'TOTAL:', 1, 0, 'R');
    $pdf->Cell(25, 7, '€ ' . number_format($total['Subtotal'], 2), 1, 0, 'R');
    $pdf->Cell(25, 7, '€ ' . number_format($total['IVA'], 2), 1, 0, 'R');
    $pdf->Cell(40, 7, '€ ' . number_format($total['Total'], 2), 1, 1, 'R');
    
    // Rodapé
    $pdf->SetY(-15);
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->Cell(0, 10, 'Página ' . $pdf->getAliasNumPage() . '/' . $pdf->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    
    // Saída do PDF
    $pdf->Output('relatorio_vendas_' . date('YmdHis') . '.pdf', 'I');
}

// Consulta para relatório diário
if($tipo_relatorio == 'diario') {
    $query = "SELECT v.Num_venda, v.Data_hora_venda, c.Nome_cliente, 
                     SUM(vi.Valor_total_item) as Subtotal, 
                     v.Iva AS IVA, v.Metodo_pagamento,
                     (SUM(vi.Valor_total_item) + v.Iva) as Total
              FROM venda v
              LEFT JOIN cliente c ON v.Cod_cliente = c.Cod_cliente
              LEFT JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda
              WHERE DATE(v.Data_hora_venda) = :data
              GROUP BY v.Cod_venda
              ORDER BY v.Data_hora_venda";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':data', $data_selecionada);
    $stmt->execute();
    $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totais
    $total_subtotal = 0;
    $total_iva = 0;
    $total_geral = 0;
    
    foreach($vendas as $venda) {
        $total_subtotal += $venda['Subtotal'];
        $total_iva += $venda['IVA'];
        $total_geral += $venda['Total'];
    }
    
    $totais = [
        'Subtotal' => $total_subtotal,
        'IVA' => $total_iva,
        'Total' => $total_geral
    ];
    
    $titulo = "Relatório Diário de vendas - " . date('d/m/Y', strtotime($data_selecionada));
    $cabecalho = ['Nº venda', 'Data/Hora', 'cliente', 'Subtotal', 'IVA (23%)', 'Método Pagamento'];
    
    if($gerar_pdf) {
        gerarPDF($titulo, $cabecalho, $vendas, $totais);
        exit();
    }
}

// Consulta para relatório mensal
if($tipo_relatorio == 'mensal') {
    list($ano, $mes) = explode('-', $mes_selecionado);
    
    $query = "SELECT v.Num_venda, v.Data_hora_venda, c.Nome_cliente, 
                     SUM(vi.Valor_total_item) as Subtotal, 
                     v.Iva AS IVA, v.Metodo_pagamento,
                     (SUM(vi.Valor_total_item) + v.Iva) as Total
              FROM venda v
              LEFT JOIN cliente c ON v.Cod_cliente = c.Cod_cliente
              LEFT JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda
              WHERE YEAR(v.Data_hora_venda) = :ano AND MONTH(v.Data_hora_venda) = :mes
              GROUP BY v.Cod_venda
              ORDER BY v.Data_hora_venda";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':ano', $ano);
    $stmt->bindParam(':mes', $mes);
    $stmt->execute();
    $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totais
    $total_subtotal = 0;
    $total_iva = 0;
    $total_geral = 0;
    
    foreach($vendas as $venda) {
        $total_subtotal += $venda['Subtotal'];
        $total_iva += $venda['IVA'];
        $total_geral += $venda['Total'];
    }
    
    $totais = [
        'Subtotal' => $total_subtotal,
        'IVA' => $total_iva,
        'Total' => $total_geral
    ];
    
    $meses = [
        '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março',
        '04' => 'Abril', '05' => 'Maio', '06' => 'Junho',
        '07' => 'Julho', '08' => 'Agosto', '09' => 'Setembro',
        '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro'
    ];
    
    $titulo = "Relatório Mensal de vendas - " . $meses[$mes] . " de " . $ano;
    $cabecalho = ['Nº venda', 'Data/Hora', 'cliente', 'Subtotal', 'IVA (23%)', 'Método Pagamento'];
    
    if($gerar_pdf) {
        gerarPDF($titulo, $cabecalho, $vendas, $totais);
        exit();
    }
}

// Consulta para relatório anual
if($tipo_relatorio == 'anual') {
    $query = "SELECT 
                MONTH(v.Data_hora_venda) as Mes,
                COUNT(v.Cod_venda) as Totalvendas,
                SUM(vi.Valor_total_item) as Subtotal,
                SUM(v.Iva) as Iva,
                SUM(vi.Valor_total_item + v.Iva) as Total
              FROM venda v
              LEFT JOIN venda_itens vi ON v.Cod_venda = vi.Cod_venda
              WHERE YEAR(v.Data_hora_venda) = :ano
              GROUP BY MONTH(v.Data_hora_venda)
              ORDER BY MONTH(v.Data_hora_venda)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':ano', $ano_selecionado);
    $stmt->execute();
    $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totais
    $total_vendas = 0;
    $total_subtotal = 0;
    $total_iva = 0;
    $total_geral = 0;
    
    foreach($vendas as $venda) {
        $total_vendas += $venda['Totalvendas'];
        $total_subtotal += $venda['Subtotal'];
        $total_iva += $venda['Iva'];
        $total_geral += $venda['Total'];
    }
    
    $totais = [
        'Subtotal' => $total_subtotal,
        'IVA' => $total_iva,
        'Total' => $total_geral
    ];
    
    $meses = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
        4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
        7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
        10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
    ];
    
    // Preparar dados para o PDF
    $dados_formatados = [];
    foreach($vendas as $venda) {
        $dados_formatados[] = [
            'Num_venda' => $meses[$venda['Mes']],
            'Data_hora_venda' => '',
            'Nome_cliente' => $venda['Totalvendas'] . ' vendas',
            'Subtotal' => $venda['Subtotal'],
            'IVA' => $venda['Iva'],
            'Metodo_pagamento' => '',
            'Total' => $venda['Total']
        ];
    }
    
    $titulo = "Relatório Anual de vendas - " . $ano_selecionado;
    $cabecalho = ['Mês', '', 'Total vendas', 'Subtotal', 'IVA (23%)', ''];
    
    if($gerar_pdf) {
        gerarPDF($titulo, $cabecalho, $dados_formatados, $totais);
        exit();
    }
}

if(!$gerar_pdf) {
    require_once 'includes/header.php';
}
?>

<div class="container-fluid">
    <div class="row">
        <?php require_once 'includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Relatórios de vendas</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <?php if(!empty($vendas)): ?>
                        <a href="relatorios_vendas.php?tipo=<?php echo $tipo_relatorio; ?>&<?php echo $tipo_relatorio == 'diario' ? 'data' : ($tipo_relatorio == 'mensal' ? 'mes' : 'ano'); ?>=<?php echo $tipo_relatorio == 'diario' ? $data_selecionada : ($tipo_relatorio == 'mensal' ? $mes_selecionado : $ano_selecionado); ?>&pdf=1" class="btn btn-purple">
                            <i class="bi bi-file-earmark-pdf"></i> Exportar PDF
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <ul class="nav nav-tabs mb-4" id="relatoriosTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $tipo_relatorio == 'diario' ? 'active' : ''; ?>" id="diario-tab" data-bs-toggle="tab" data-bs-target="#diario" type="button" role="tab" aria-controls="diario" aria-selected="true">
                        Diário
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $tipo_relatorio == 'mensal' ? 'active' : ''; ?>" id="mensal-tab" data-bs-toggle="tab" data-bs-target="#mensal" type="button" role="tab" aria-controls="mensal" aria-selected="false">
                        Mensal
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $tipo_relatorio == 'anual' ? 'active' : ''; ?>" id="anual-tab" data-bs-toggle="tab" data-bs-target="#anual" type="button" role="tab" aria-controls="anual" aria-selected="false">
                        Anual
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="relatoriosTabContent">
                <!-- Relatório Diário -->
                <div class="tab-pane fade <?php echo $tipo_relatorio == 'diario' ? 'show active' : ''; ?>" id="diario" role="tabpanel" aria-labelledby="diario-tab">
                    <form method="GET" class="mb-4">
                        <input type="hidden" name="tipo" value="diario">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="data" class="form-label">Selecione a Data</label>
                                <input type="date" class="form-control" id="data" name="data" value="<?php echo $data_selecionada; ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-purple">Filtrar</button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if($tipo_relatorio == 'diario'): ?>
                        <h4 class="mb-3">vendas do dia <?php echo date('d/m/Y', strtotime($data_selecionada)); ?></h4>
                        
                        <?php if(!empty($vendas)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Nº venda</th>
                                            <th>Data/Hora</th>
                                            <th>cliente</th>
                                            <th>Subtotal</th>
                                            <th>IVA (23%)</th>
                                            <th>Total</th>
                                            <th>Pagamento</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($vendas as $venda): ?>
                                            <tr>
                                                <td><?php echo $venda['Num_venda']; ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($venda['Data_hora_venda'])); ?></td>
                                                <td><?php echo $venda['Nome_cliente'] ?? 'N/A'; ?></td>
                                                <td>€ <?php echo number_format($venda['Subtotal'], 2); ?></td>
                                                <td>€ <?php echo number_format($venda['IVA'], 2); ?></td>
                                                <td>€ <?php echo number_format($venda['Total'], 2); ?></td>
                                                <td><?php echo $venda['Metodo_pagamento']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-active">
                                            <th colspan="3">TOTAL</th>
                                            <th>€ <?php echo number_format($totais['Subtotal'], 2); ?></th>
                                            <th>€ <?php echo number_format($totais['IVA'], 2); ?></th>
                                            <th>€ <?php echo number_format($totais['Total'], 2); ?></th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">Nenhuma venda encontrada para esta data.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Relatório Mensal -->
                <div class="tab-pane fade <?php echo $tipo_relatorio == 'mensal' ? 'show active' : ''; ?>" id="mensal" role="tabpanel" aria-labelledby="mensal-tab">
                    <form method="GET" class="mb-4">
                        <input type="hidden" name="tipo" value="mensal">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="mes" class="form-label">Selecione o Mês</label>
                                <input type="month" class="form-control" id="mes" name="mes" value="<?php echo $mes_selecionado; ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-purple">Filtrar</button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if($tipo_relatorio == 'mensal'): ?>
                        <?php 
                        $meses = [
                            '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março',
                            '04' => 'Abril', '05' => 'Maio', '06' => 'Junho',
                            '07' => 'Julho', '08' => 'Agosto', '09' => 'Setembro',
                            '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro'
                        ];
                        list($ano, $mes) = explode('-', $mes_selecionado);
                        ?>
                        <h4 class="mb-3">vendas de <?php echo $meses[$mes]; ?> de <?php echo $ano; ?></h4>
                        
                        <?php if(!empty($vendas)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Nº venda</th>
                                            <th>Data/Hora</th>
                                            <th>cliente</th>
                                            <th>Subtotal</th>
                                            <th>IVA (23%)</th>
                                            <th>Total</th>
                                            <th>Pagamento</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($vendas as $venda): ?>
                                            <tr>
                                                <td><?php echo $venda['Num_venda']; ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($venda['Data_hora_venda'])); ?></td>
                                                <td><?php echo $venda['Nome_cliente'] ?? 'N/A'; ?></td>
                                                <td>€ <?php echo number_format($venda['Subtotal'], 2); ?></td>
                                                <td>€ <?php echo number_format($venda['IVA'], 2); ?></td>
                                                <td>€ <?php echo number_format($venda['Total'], 2); ?></td>
                                                <td><?php echo $venda['Metodo_pagamento']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-active">
                                            <th colspan="3">TOTAL</th>
                                            <th>€ <?php echo number_format($totais['Subtotal'], 2); ?></th>
                                            <th>€ <?php echo number_format($totais['IVA'], 2); ?></th>
                                            <th>€ <?php echo number_format($totais['Total'], 2); ?></th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">Nenhuma venda encontrada para este mês.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Relatório Anual -->
                <div class="tab-pane fade <?php echo $tipo_relatorio == 'anual' ? 'show active' : ''; ?>" id="anual" role="tabpanel" aria-labelledby="anual-tab">
                    <form method="GET" class="mb-4">
                        <input type="hidden" name="tipo" value="anual">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="ano" class="form-label">Selecione o Ano</label>
                                <select class="form-select" id="ano" name="ano">
                                    <?php 
                                    $ano_atual = date('Y');
                                    for($i = $ano_atual; $i >= $ano_atual - 5; $i--): 
                                    ?>
                                        <option value="<?php echo $i; ?>" <?php echo $i == $ano_selecionado ? 'selected' : ''; ?>><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-purple">Filtrar</button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if($tipo_relatorio == 'anual'): ?>
                        <h4 class="mb-3">vendas do ano de <?php echo $ano_selecionado; ?></h4>
                        
                        <?php if(!empty($vendas)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Mês</th>
                                            <th>Total vendas</th>
                                            <th>Subtotal</th>
                                            <th>IVA (23%)</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $meses = [
                                            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
                                            4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
                                            7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
                                            10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
                                        ];
                                        
                                        foreach($vendas as $venda): 
                                        ?>
                                            <tr>
                                                <td><?php echo $meses[$venda['Mes']]; ?></td>
                                                <td><?php echo $venda['Totalvendas']; ?></td>
                                                <td>€ <?php echo number_format($venda['Subtotal'], 2); ?></td>
                                                <td>€ <?php echo number_format($venda['Iva'], 2); ?></td>
                                                <td>€ <?php echo number_format($venda['Total'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-active">
                                            <th>TOTAL ANUAL</th>
                                            <th><?php echo $total_vendas; ?></th>
                                            <th>€ <?php echo number_format($totais['Subtotal'], 2); ?></th>
                                            <th>€ <?php echo number_format($totais['IVA'], 2); ?></th>
                                            <th>€ <?php echo number_format($totais['Total'], 2); ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">Nenhuma venda encontrada para este ano.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>