<?php
$isNfce = ($nf['modelo'] === '65');
$isPrevia = (($nf['status'] ?? '') === 'rascunho');
$chave = preg_replace('/\D/', '', (string) $nf['chave_acesso']) ?? '';
$chaveFormatada = trim(chunk_split($chave, 4, ' '));
$numFmt = str_pad((string) $nf['numero'], 9, '0', STR_PAD_LEFT);
$numDot = substr($numFmt, 0, 3) . '.' . substr($numFmt, 3, 3) . '.' . substr($numFmt, 6, 3);
$serieFmt = str_pad((string) $nf['serie'], 3, '0', STR_PAD_LEFT);
$tsEmi = strtotime((string) $nf['data_emissao']) ?: time();
$dataEmi = date('d/m/Y', $tsEmi);
$horaEmi = date('H:i:s', $tsEmi);
$dataAut = !empty($nf['data_autorizacao']) ? date('d/m/Y H:i:s', strtotime((string) $nf['data_autorizacao'])) : '';
$fmtDoc = static function (?string $d): string {
    $d = preg_replace('/\D/', '', (string) $d) ?? '';
    if (strlen($d) === 14) return sprintf('%s.%s.%s/%s-%s', substr($d,0,2), substr($d,2,3), substr($d,5,3), substr($d,8,4), substr($d,12,2));
    if (strlen($d) === 11) return sprintf('%s.%s.%s-%s', substr($d,0,3), substr($d,3,3), substr($d,6,3), substr($d,9,2));
    return $d;
};
$fmtCep = static function (?string $c): string {
    $c = preg_replace('/\D/', '', (string) $c) ?? '';
    return strlen($c) === 8 ? substr($c,0,5) . '-' . substr($c,5,3) : $c;
};
$fmtBr = static fn($v, int $dec = 2): string => number_format((float) $v, $dec, ',', '.');
$barcodeUri = \NotaFiscal\Core\Barcode128::svgDataUri($chave, 40);
$crt = (int) ($emitente['crt'] ?? 1);
$freteLabel = ((float) ($nf['valor_frete'] ?? 0) > 0) ? '0 - EMITENTE' : '9 - SEM FRETE';
$tribAprox = round((float) ($nf['valor_total'] ?? 0) * 0.3513, 2);
$baseIcmsTotal = 0.0;
foreach ($itens as $it) {
    $baseIcmsTotal += (float) ($it['base_icms'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 14px 16px; }
        body { font-family: DejaVu Serif, serif; font-size: 8px; color: #000; margin: 0; padding: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 2px 3px; vertical-align: top; }
        th { font-family: DejaVu Sans, sans-serif; font-size: 5.5px; font-weight: bold; text-transform: uppercase; text-align: center; vertical-align: middle; }
        .lbl { font-family: DejaVu Sans, sans-serif; font-size: 5.5px; font-weight: bold; text-transform: uppercase; }
        .sec { font-family: DejaVu Sans, sans-serif; font-size: 6px; font-weight: bold; text-transform: uppercase; margin: 4px 0 1px 0; }
        .val { font-size: 8.5px; }
        .val-r { font-size: 8.5px; text-align: right; }
        .val-c { font-size: 8.5px; text-align: center; }
        .sep { border-top: 1px dashed #444; margin: 6px 0; }
    </style>
</head>
<body>
    <?php if ($isPrevia): ?>
        <div style="border: 2px solid #d97706; background: #fef3c7; color: #92400e; text-align: center; font-family: DejaVu Sans, sans-serif; font-weight: bold; padding: 4px; margin-bottom: 5px; font-size: 7.5px;">
            PREVIA / RASCUNHO - SEM VALOR FISCAL (AGUARDANDO TRANSMISSAO SEFAZ-TO)
        </div>
    <?php endif; ?>

    <!-- CANHOTO -->
    <table>
        <tr>
            <td colspan="2" style="width: 82%;">
                <div style="font-family: DejaVu Sans, sans-serif; font-size: 5.3px;">
                    RECEBEMOS DE <?= htmlspecialchars(mb_strtoupper((string) $emitente['razao_social'])) ?> OS PRODUTOS / SERVICOS CONSTANTES DA NOTA FISCAL INDICADA AO LADO
                    <div style="text-align: center; margin-top: 1px;">
                        EMISSAO: <?= $dataEmi ?> - DEST. / REM.: <?= htmlspecialchars(mb_strtoupper((string) ($cliente['nome_razao'] ?? 'CONSUMIDOR FINAL'))) ?> - VALOR TOTAL: R$ <?= $fmtBr($nf['valor_total']) ?>
                    </div>
                </div>
            </td>
            <td rowspan="2" style="width: 18%; text-align: center; vertical-align: middle;">
                <div style="font-weight: bold; font-size: 9px;">NF-e</div>
                <div style="font-weight: bold; font-size: 9px;">Nº <?= $numDot ?></div>
                <div style="font-weight: bold; font-size: 7.5px;">SERIE <?= $serieFmt ?></div>
            </td>
        </tr>
        <tr>
            <td style="width: 18%; height: 22px;"><div class="lbl">DATA DE RECEBIMENTO</div></td>
            <td style="width: 64%; height: 22px;"><div class="lbl">IDENTIFICACAO E ASSINATURA DO RECEBEDOR</div></td>
        </tr>
    </table>

    <div class="sep"></div>

    <!-- CABEÇALHO -->
    <table>
        <tr>
            <td rowspan="3" style="width: 39%; padding: 3px 5px;">
                <div class="lbl">IDENTIFICACAO DO EMITENTE</div>
                <table style="border: none; margin-top: 3px;">
                    <tr>
                        <td style="border: none; width: 46px; vertical-align: middle;">
                            <div style="width: 42px; height: 42px; border-radius: 21px; background: #a82020; color: #fff; text-align: center; line-height: 42px; font-family: DejaVu Sans, sans-serif; font-weight: bold; font-size: 11px;">NF-e</div>
                        </td>
                        <td style="border: none; vertical-align: middle; font-size: 7px;">
                            <div style="font-weight: bold; font-size: 8.5px; text-align: center; margin-bottom: 2px;"><?= htmlspecialchars(mb_strtoupper((string) ($emitente['nome_fantasia'] ?: $emitente['razao_social']))) ?></div>
                            <?= htmlspecialchars((string) $emitente['logradouro']) ?>, <?= htmlspecialchars((string) $emitente['numero']) ?> - <?= htmlspecialchars((string) $emitente['bairro']) ?><br>
                            CEP: <?= $fmtCep($emitente['cep']) ?> - <?= htmlspecialchars(mb_strtoupper((string) $emitente['municipio'])) ?> - <?= htmlspecialchars((string) $emitente['uf']) ?><br>
                            <?php if (!empty($emitente['telefone'])): ?>TEL: <?= htmlspecialchars((string) $emitente['telefone']) ?><?php endif; ?>
                        </td>
                    </tr>
                </table>
            </td>
            <td rowspan="3" style="width: 19%; text-align: center; padding: 3px;">
                <div style="font-weight: bold; font-size: 11px;">DANFE</div>
                <div style="font-size: 6px; font-weight: bold;">DOCUMENTO AUXILIAR DA<br>NOTA FISCAL ELETRONICA</div>
                <div style="margin: 3px 0; font-size: 6.5px;">0 - ENTRADA &nbsp; [<?= (int) ($nf['tipo_operacao'] ?? 1) ?>]<br>1 - SAIDA</div>
                <div style="font-weight: bold; font-size: 8.5px;">Nº <?= $numDot ?> <span style="font-weight: normal;">fl. 1 /1</span></div>
                <div style="font-weight: bold; font-size: 8px;">SERIE <?= $serieFmt ?></div>
            </td>
            <td style="width: 42%; text-align: center; padding: 3px;">
                <img src="<?= $barcodeUri ?>" style="width: 96%; height: 32px;">
            </td>
        </tr>
        <tr>
            <td>
                <div class="lbl">CHAVE DE ACESSO</div>
                <div style="font-family: DejaVu Sans, sans-serif; font-size: 6.8px; font-weight: bold; text-align: center; margin: 1px 0;"><?= htmlspecialchars($chaveFormatada) ?></div>
            </td>
        </tr>
        <tr>
            <td style="text-align: center; font-size: 6.5px; padding: 3px;">
                Consulta de autenticidade no portal nacional da NF-e<br>
                <strong>www.nfe.fazenda.gov.br/portal</strong><br>
                ou no site da Sefaz Autorizadora
            </td>
        </tr>
        <tr>
            <td colspan="2"><div class="lbl">NATUREZA DE OPERACAO</div><div class="val"><?= htmlspecialchars(mb_strtoupper((string) $nf['natureza_operacao'])) ?></div></td>
            <td><div class="lbl">PROTOCOLO DE AUTORIZACAO DE USO</div><div class="val-c"><?= $isPrevia ? 'PREVIA - AGUARDANDO' : htmlspecialchars((string) ($nf['protocolo'] ?: 'PENDENTE')) . ' ' . $dataAut ?></div></td>
        </tr>
        <tr>
            <td><div class="lbl">INSCRICAO ESTADUAL</div><div class="val"><?= htmlspecialchars((string) $emitente['ie']) ?></div></td>
            <td><div class="lbl">INSCRICAO ESTADUAL DO SUBST. TRIB.</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">CNPJ / CPF</div><div class="val-c"><?= htmlspecialchars($fmtDoc($emitente['cnpj'])) ?></div></td>
        </tr>
    </table>

    <!-- DESTINATÁRIO -->
    <div class="sec">DESTINATARIO / REMETENTE</div>
    <table>
        <tr>
            <td colspan="3" style="width: 66%;"><div class="lbl">NOME / RAZAO SOCIAL</div><div class="val"><?= htmlspecialchars(mb_strtoupper((string) ($cliente['nome_razao'] ?? 'CONSUMIDOR NAO IDENTIFICADO'))) ?></div></td>
            <td colspan="2" style="width: 21%;"><div class="lbl">CNPJ / CPF</div><div class="val-c"><?= htmlspecialchars($cliente ? $fmtDoc($cliente['cpf_cnpj']) : '') ?></div></td>
            <td style="width: 13%;"><div class="lbl">DATA DA EMISSAO</div><div class="val-c"><?= $dataEmi ?></div></td>
        </tr>
        <tr>
            <td colspan="2" style="width: 50%;"><div class="lbl">ENDERECO</div><div class="val"><?= htmlspecialchars($cliente ? mb_strtoupper($cliente['logradouro'] . ', ' . $cliente['numero']) : '') ?></div></td>
            <td colspan="2" style="width: 24%;"><div class="lbl">BAIRRO / DISTRITO</div><div class="val"><?= htmlspecialchars($cliente ? mb_strtoupper((string) $cliente['bairro']) : '') ?></div></td>
            <td style="width: 13%;"><div class="lbl">CEP</div><div class="val-c"><?= htmlspecialchars($cliente ? $fmtCep($cliente['cep']) : '') ?></div></td>
            <td style="width: 13%;"><div class="lbl">DATA SAIDA / ENTRADA</div><div class="val-c"><?= $dataEmi ?></div></td>
        </tr>
        <tr>
            <td style="width: 39%;"><div class="lbl">MUNICIPIO</div><div class="val"><?= htmlspecialchars($cliente ? mb_strtoupper((string) $cliente['municipio']) : '') ?></div></td>
            <td colspan="2" style="width: 24%;"><div class="lbl">FONE / FAX</div><div class="val"><?= htmlspecialchars((string) ($cliente['telefone'] ?? '')) ?></div></td>
            <td style="width: 6%;"><div class="lbl">UF</div><div class="val-c"><?= htmlspecialchars((string) ($cliente['uf'] ?? '')) ?></div></td>
            <td style="width: 18%;"><div class="lbl">INSCRICAO ESTADUAL</div><div class="val"><?= htmlspecialchars((string) ($cliente['ie'] ?? '')) ?></div></td>
            <td style="width: 13%;"><div class="lbl">HORA DA SAIDA</div><div class="val-c"><?= $horaEmi ?></div></td>
        </tr>
    </table>

    <!-- IMPOSTOS -->
    <div class="sec">CALCULO DO IMPOSTO</div>
    <table>
        <tr>
            <td style="width: 16%;"><div class="lbl">BASE CALC. ICMS</div><div class="val-r"><?= $fmtBr($baseIcmsTotal) ?></div></td>
            <td style="width: 16%;"><div class="lbl">VALOR DO ICMS</div><div class="val-r"><?= $fmtBr($nf['valor_icms']) ?></div></td>
            <td style="width: 17%;"><div class="lbl">BASE CALC. ICMS ST</div><div class="val-r">0,00</div></td>
            <td style="width: 17%;"><div class="lbl">VALOR ICMS SUBST.</div><div class="val-r">0,00</div></td>
            <td style="width: 16%;"><div class="lbl">VAL. APROX. TRIB.</div><div class="val-r"><?= $fmtBr($tribAprox) ?></div></td>
            <td style="width: 18%;"><div class="lbl">TOTAL DOS PRODUTOS</div><div class="val-r"><?= $fmtBr($nf['valor_produtos']) ?></div></td>
        </tr>
        <tr>
            <td><div class="lbl">VALOR DO FRETE</div><div class="val-r"><?= $fmtBr($nf['valor_frete']) ?></div></td>
            <td><div class="lbl">VALOR DO SEGURO</div><div class="val-r">0,00</div></td>
            <td><div class="lbl">DESCONTO</div><div class="val-r"><?= $fmtBr($nf['valor_desconto']) ?></div></td>
            <td><div class="lbl">OUTRAS DESP. ACESS.</div><div class="val-r">0,00</div></td>
            <td><div class="lbl">VALOR DO IPI</div><div class="val-r">0,00</div></td>
            <td><div class="lbl">VALOR TOTAL DA NOTA</div><div class="val-r" style="font-weight: bold;"><?= $fmtBr($nf['valor_total']) ?></div></td>
        </tr>
        <tr>
            <td><div class="lbl">IBS (REFORMA TRIB.)</div><div class="val-r"><?= $fmtBr($nf['valor_ibs'] ?? 0) ?></div></td>
            <td><div class="lbl">CBS (REFORMA TRIB.)</div><div class="val-r"><?= $fmtBr($nf['valor_cbs'] ?? 0) ?></div></td>
            <td><div class="lbl">IS (IMP. SELETIVO)</div><div class="val-r"><?= $fmtBr($nf['valor_is'] ?? 0) ?></div></td>
            <td><div class="lbl">PIS</div><div class="val-r"><?= $fmtBr($nf['valor_pis'] ?? 0) ?></div></td>
            <td><div class="lbl">COFINS</div><div class="val-r"><?= $fmtBr($nf['valor_cofins'] ?? 0) ?></div></td>
            <td><div class="lbl">AMBIENTE</div><div class="val-c" style="font-weight: bold;"><?= $isPrevia ? 'PREVIA' : ((int) $nf['ambiente'] === 1 ? 'PRODUCAO' : 'HOMOLOGACAO') ?></div></td>
        </tr>
    </table>

    <!-- TRANSPORTADOR -->
    <div class="sec">TRANSPORTADOR / VOLUMES TRANSPORTADOS</div>
    <table>
        <tr>
            <td style="width: 40%;"><div class="lbl">RAZAO SOCIAL</div><div class="val">&nbsp;</div></td>
            <td style="width: 15%;"><div class="lbl">FRETE POR CONTA</div><div class="val-c"><?= $freteLabel ?></div></td>
            <td style="width: 10%;"><div class="lbl">CODIGO ANTT</div><div class="val">&nbsp;</div></td>
            <td style="width: 11%;"><div class="lbl">PLACA DO VEICULO</div><div class="val">&nbsp;</div></td>
            <td style="width: 5%;"><div class="lbl">UF</div><div class="val">&nbsp;</div></td>
            <td style="width: 19%;"><div class="lbl">CNPJ / CPF</div><div class="val">&nbsp;</div></td>
        </tr>
        <tr>
            <td colspan="2"><div class="lbl">ENDERECO</div><div class="val">&nbsp;</div></td>
            <td colspan="2"><div class="lbl">MUNICIPIO</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">UF</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">INSCRICAO ESTADUAL</div><div class="val">&nbsp;</div></td>
        </tr>
        <tr>
            <td><div class="lbl">QUANTIDADE</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">ESPECIE</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">MARCA</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">NUMERACAO</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">PESO BRUTO</div><div class="val">&nbsp;</div></td>
            <td><div class="lbl">PESO LIQUIDO</div><div class="val">&nbsp;</div></td>
        </tr>
    </table>

    <!-- PRODUTOS -->
    <div class="sec">DADOS DO PRODUTO / SERVICOS</div>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 7%;">COD. PROD.</th>
                <th rowspan="2" style="width: 28%;">DESCRICAO DO PRODUTO / SERVICO</th>
                <th rowspan="2" style="width: 8%;">NCM/SH</th>
                <th rowspan="2" style="width: 5%;">CSOSN/CST</th>
                <th rowspan="2" style="width: 4.5%;">CFOP</th>
                <th rowspan="2" style="width: 4%;">UN.</th>
                <th rowspan="2" style="width: 5.5%;">QTD.</th>
                <th rowspan="2" style="width: 7.5%;">V. UNIT.</th>
                <th rowspan="2" style="width: 7.5%;">V. TOTAL</th>
                <th rowspan="2" style="width: 5.5%;">DESC.</th>
                <th rowspan="2" style="width: 6%;">BC ICMS</th>
                <th rowspan="2" style="width: 5%;">V. ICMS</th>
                <th rowspan="2" style="width: 4%;">V. IPI</th>
                <th colspan="2" style="width: 5.5%;">ALIQ.</th>
            </tr>
            <tr><th>ICMS</th><th>IPI</th></tr>
        </thead>
        <tbody>
            <?php foreach ($itens as $it): ?>
                <tr style="font-size: 7px;">
                    <td><?= htmlspecialchars((string) $it['codigo']) ?></td>
                    <td><?= htmlspecialchars((string) $it['descricao']) ?></td>
                    <td class="val-c"><?= htmlspecialchars((string) $it['ncm']) ?></td>
                    <td class="val-c"><?= htmlspecialchars(str_pad((string) ($it['csosn_cst'] ?? '102'), 4, '0', STR_PAD_LEFT)) ?></td>
                    <td class="val-c"><?= htmlspecialchars((string) $it['cfop']) ?></td>
                    <td class="val-c"><?= htmlspecialchars((string) $it['unidade']) ?></td>
                    <td class="val-r"><?= $fmtBr($it['quantidade'], 2) ?></td>
                    <td class="val-r"><?= $fmtBr($it['valor_unitario'], 2) ?></td>
                    <td class="val-r"><?= $fmtBr($it['valor_total'], 2) ?></td>
                    <td class="val-r"><?= $fmtBr($it['valor_desconto'] ?? 0, 2) ?></td>
                    <td class="val-r"><?= $fmtBr($it['base_icms'] ?? 0, 2) ?></td>
                    <td class="val-r"><?= $fmtBr($it['valor_icms'] ?? 0, 2) ?></td>
                    <td class="val-r">0,00</td>
                    <td class="val-r"><?= $fmtBr($it['aliq_icms'] ?? 0, 2) ?></td>
                    <td class="val-r">0,00</td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="15" style="height: 250px;">&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <!-- DADOS ADICIONAIS -->
    <div class="sec">DADOS ADICIONAIS</div>
    <table>
        <tr>
            <td style="width: 65%; height: 70px;">
                <div class="lbl">INFORMACOES COMPLEMENTARES</div>
                <div style="font-size: 7px; margin-top: 2px;">
                    <?php if (!empty($nf['informacoes_complementares'])): ?>
                        <?= nl2br(htmlspecialchars((string) $nf['informacoes_complementares'])) ?><br>
                    <?php endif; ?>
                    <?php if ($crt === 1): ?>
                        DOC EMITIDO POR OPTANTE SIMPLES NACIONAL LC 123/2006 NAO GERA DIREITO A CREDITO DE ICMS.<br>
                    <?php endif; ?>
                    Reforma Tributaria: IBS R$ <?= $fmtBr($nf['valor_ibs'] ?? 0) ?> | CBS R$ <?= $fmtBr($nf['valor_cbs'] ?? 0) ?> | IS R$ <?= $fmtBr($nf['valor_is'] ?? 0) ?>
                </div>
            </td>
            <td style="width: 35%; height: 70px;">
                <div class="lbl">RESERVADO AO FISCO</div>
                <?php if ($isPrevia): ?>
                    <div style="text-align: center; font-weight: bold; color: #b45309; margin-top: 12px;">PREVIA / RASCUNHO - SEM VALOR FISCAL</div>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</body>
</html>
