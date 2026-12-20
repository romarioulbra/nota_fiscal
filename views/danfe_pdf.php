<?php
$isNfce = ($nf['modelo'] === '65');
$chaveFormatada = trim(chunk_split((string) $nf['chave_acesso'], 4, ' '));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; margin: 0; padding: 8px; }
        .box { border: 1px solid #1e293b; margin-bottom: 6px; padding: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #64748b; padding: 4px; vertical-align: top; }
        th { background: #f1f5f9; font-size: 8px; text-transform: uppercase; text-align: left; }
        .right { text-align: right; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .muted { color: #475569; font-size: 8px; }
        .homol { color: #dc2626; font-weight: bold; font-size: 8px; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 42%;">
                <div class="bold" style="font-size: 11px;"><?= htmlspecialchars($emitente['razao_social']) ?></div>
                <div class="muted"><?= htmlspecialchars($emitente['logradouro']) ?>, <?= htmlspecialchars($emitente['numero']) ?> - <?= htmlspecialchars($emitente['bairro']) ?></div>
                <div class="muted"><?= htmlspecialchars($emitente['municipio']) ?>/<?= htmlspecialchars($emitente['uf']) ?> - CEP <?= htmlspecialchars($emitente['cep']) ?></div>
                <div style="margin-top: 4px;"><strong>CNPJ:</strong> <?= htmlspecialchars($emitente['cnpj']) ?> &nbsp;|&nbsp; <strong>IE:</strong> <?= htmlspecialchars($emitente['ie']) ?></div>
            </td>
            <td class="center" style="width: 18%;">
                <div class="bold" style="font-size: 13px;">DANFE</div>
                <div class="muted"><?= $isNfce ? 'NFC-e' : 'NF-e (Mod. 55)' ?></div>
                <div class="bold" style="margin-top: 4px;">Nº <?= str_pad((string) $nf['numero'], 9, '0', STR_PAD_LEFT) ?></div>
                <div>SÉRIE <?= (int) $nf['serie'] ?></div>
            </td>
            <td style="width: 40%;">
                <div class="muted bold">CHAVE DE ACESSO</div>
                <div class="bold" style="font-size: 8.5px; margin-top: 2px;"><?= htmlspecialchars($chaveFormatada) ?></div>
                <div style="margin-top: 4px;"><strong>Protocolo:</strong> <?= htmlspecialchars((string) ($nf['protocolo'] ?: 'Pendente')) ?></div>
                <div><strong>Emissão:</strong> <?= date('d/m/Y H:i:s', strtotime($nf['data_emissao'])) ?></div>
                <?php if ((int) $nf['ambiente'] === 2): ?>
                    <div class="homol">HOMOLOGAÇÃO - SEM VALOR FISCAL</div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <div class="box" style="margin-top: 6px;">
        <div class="muted bold">DESTINATÁRIO / REMETENTE</div>
        <?php if ($cliente): ?>
            <div><strong>Nome/Razão:</strong> <?= htmlspecialchars($cliente['nome_razao']) ?> &nbsp;|&nbsp; <strong>CPF/CNPJ:</strong> <?= htmlspecialchars($cliente['cpf_cnpj']) ?></div>
            <div><strong>Endereço:</strong> <?= htmlspecialchars($cliente['logradouro']) ?>, <?= htmlspecialchars($cliente['numero']) ?> - <?= htmlspecialchars($cliente['bairro']) ?> — <?= htmlspecialchars($cliente['municipio']) ?>/<?= htmlspecialchars($cliente['uf']) ?></div>
        <?php else: ?>
            <div>Consumidor não identificado</div>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Descrição do Produto</th>
                <th>NCM</th>
                <th>CFOP</th>
                <th class="right">Qtd</th>
                <th class="right">V. Unit</th>
                <th class="right">V. Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($itens as $it): ?>
                <tr>
                    <td><?= htmlspecialchars($it['codigo']) ?></td>
                    <td><?= htmlspecialchars($it['descricao']) ?></td>
                    <td><?= htmlspecialchars($it['ncm']) ?></td>
                    <td><?= htmlspecialchars($it['cfop']) ?></td>
                    <td class="right"><?= number_format((float) $it['quantidade'], 2, ',', '.') ?></td>
                    <td class="right">R$ <?= number_format((float) $it['valor_unitario'], 2, ',', '.') ?></td>
                    <td class="right bold">R$ <?= number_format((float) $it['valor_total'], 2, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table style="margin-top: 6px;">
        <tr>
            <td class="right"><span class="muted">Valor Produtos</span><br><strong>R$ <?= number_format((float) $nf['valor_produtos'], 2, ',', '.') ?></strong></td>
            <td class="right"><span class="muted">Desconto</span><br><strong>R$ <?= number_format((float) $nf['valor_desconto'], 2, ',', '.') ?></strong></td>
            <td class="right"><span class="muted">ICMS</span><br><strong>R$ <?= number_format((float) $nf['valor_icms'], 2, ',', '.') ?></strong></td>
            <td class="right"><span class="muted">TOTAL DA NF-e</span><br><strong style="font-size: 11px; color: #4338ca;">R$ <?= number_format((float) $nf['valor_total'], 2, ',', '.') ?></strong></td>
        </tr>
        <tr>
            <td class="right"><span class="muted">IBS (Reforma Trib.)</span><br><strong>R$ <?= number_format((float) ($nf['valor_ibs'] ?? 0), 2, ',', '.') ?></strong></td>
            <td class="right"><span class="muted">CBS (Reforma Trib.)</span><br><strong>R$ <?= number_format((float) ($nf['valor_cbs'] ?? 0), 2, ',', '.') ?></strong></td>
            <td class="right"><span class="muted">IS (Imp. Seletivo)</span><br><strong>R$ <?= number_format((float) ($nf['valor_is'] ?? 0), 2, ',', '.') ?></strong></td>
            <td class="right"><span class="muted">PIS / COFINS</span><br><strong>R$ <?= number_format((float) $nf['valor_pis'] + (float) $nf['valor_cofins'], 2, ',', '.') ?></strong></td>
        </tr>
    </table>

    <?php if (!empty($nf['informacoes_complementares'])): ?>
        <div class="box" style="margin-top: 6px;">
            <div class="muted bold">INFORMAÇÕES COMPLEMENTARES</div>
            <div><?= nl2br(htmlspecialchars($nf['informacoes_complementares'])) ?></div>
        </div>
    <?php endif; ?>
</body>
</html>
