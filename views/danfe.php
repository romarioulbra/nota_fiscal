<?php
$isNfce = ($nf['modelo'] === '65');
$chaveFormatada = trim(chunk_split((string) $nf['chave_acesso'], 4, ' '));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>DANFE <?= $isNfce ? 'NFC-e' : 'NF-e' ?> #<?= (int) $nf['numero'] ?></title>
    <link rel="stylesheet" href="public/css/app.css">
    <style>
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 p-4 sm:p-6">
    <div class="no-print max-w-4xl mx-auto mb-4 flex items-center justify-between">
        <a href="./" class="text-sm text-indigo-700 hover:underline font-medium">&larr; Voltar ao Sistema</a>
        <div class="flex gap-2">
            <a href="?pdf=<?= (int) $nf['id'] ?>" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-sm hover:bg-rose-700">Baixar PDF</a>
            <a href="?xml=<?= (int) $nf['id'] ?>" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-sm hover:bg-slate-700">Baixar XML</a>
            <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 cursor-pointer">Imprimir DANFE</button>
        </div>
    </div>

    <?php if ($isNfce): ?>
        <!-- Cupom térmico NFC-e 80mm -->
        <div class="max-w-[340px] mx-auto bg-white border border-slate-300 p-4 text-xs font-mono shadow-sm">
            <div class="text-center border-b border-dashed border-slate-400 pb-2 mb-2">
                <div class="font-bold text-sm"><?= htmlspecialchars($emitente['razao_social']) ?></div>
                <div>CNPJ: <?= htmlspecialchars($emitente['cnpj']) ?> | IE: <?= htmlspecialchars($emitente['ie']) ?></div>
                <div><?= htmlspecialchars($emitente['logradouro']) ?>, <?= htmlspecialchars($emitente['numero']) ?> - <?= htmlspecialchars($emitente['bairro']) ?></div>
                <div><?= htmlspecialchars($emitente['municipio']) ?> - <?= htmlspecialchars($emitente['uf']) ?></div>
            </div>
            <div class="text-center font-bold mb-2">
                DANFE NFC-e - Documento Auxiliar da Nota Fiscal de Consumidor Eletrônica
                <?php if ((int) $nf['ambiente'] === 2): ?>
                    <div class="text-red-600 mt-1">EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO - SEM VALOR FISCAL</div>
                <?php endif; ?>
            </div>
            <table class="w-full border-t border-b border-dashed border-slate-400 my-2 text-[11px]">
                <thead><tr class="text-left"><th>CÓD / DESC</th><th class="text-right">QTD</th><th class="text-right">TOTAL</th></tr></thead>
                <tbody>
                <?php foreach ($itens as $it): ?>
                    <tr>
                        <td class="py-0.5 pr-1"><?= htmlspecialchars($it['codigo']) ?> <?= htmlspecialchars($it['descricao']) ?></td>
                        <td class="text-right align-top"><?= number_format((float) $it['quantidade'], 2, ',', '.') ?></td>
                        <td class="text-right align-top"><?= number_format((float) $it['valor_total'], 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="flex justify-between font-bold text-sm my-2">
                <span>TOTAL R$</span>
                <span><?= number_format((float) $nf['valor_total'], 2, ',', '.') ?></span>
            </div>
            <div class="border-t border-dashed border-slate-400 pt-2 text-center space-y-1">
                <div>NFC-e nº <?= (int) $nf['numero'] ?> Série <?= (int) $nf['serie'] ?></div>
                <div>Emissão: <?= date('d/m/Y H:i:s', strtotime($nf['data_emissao'])) ?></div>
                <div>Protocolo: <?= htmlspecialchars((string) ($nf['protocolo'] ?: '-')) ?></div>
                <div class="break-all font-bold pt-1">Chave: <?= htmlspecialchars($chaveFormatada) ?></div>
                <?php if (!empty($nf['qrcode_url'])): ?>
                    <div class="pt-2 text-[10px] break-all text-slate-600">URL QR Code SEFAZ-TO:<br><?= htmlspecialchars($nf['qrcode_url']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <!-- DANFE NF-e Modelo 55 A4 -->
        <div class="max-w-4xl mx-auto bg-white border border-slate-800 p-6 text-xs shadow-sm space-y-4">
            <div class="grid grid-cols-12 border border-slate-800">
                <div class="col-span-5 p-3 border-r border-slate-800">
                    <div class="text-sm font-bold"><?= htmlspecialchars($emitente['razao_social']) ?></div>
                    <div class="text-slate-600 mt-1"><?= htmlspecialchars($emitente['logradouro']) ?>, <?= htmlspecialchars($emitente['numero']) ?></div>
                    <div class="text-slate-600"><?= htmlspecialchars($emitente['bairro']) ?> - <?= htmlspecialchars($emitente['municipio']) ?>/<?= htmlspecialchars($emitente['uf']) ?></div>
                    <div class="mt-1 font-medium">CNPJ: <?= htmlspecialchars($emitente['cnpj']) ?> &bull; IE: <?= htmlspecialchars($emitente['ie']) ?></div>
                </div>
                <div class="col-span-2 p-3 border-r border-slate-800 text-center flex flex-col justify-center">
                    <div class="font-bold text-base">DANFE</div>
                    <div class="text-[10px] text-slate-600">Documento Auxiliar da NF-e</div>
                    <div class="mt-1 font-bold">Nº <?= str_pad((string) $nf['numero'], 9, '0', STR_PAD_LEFT) ?></div>
                    <div>SÉRIE <?= (int) $nf['serie'] ?></div>
                </div>
                <div class="col-span-5 p-3 flex flex-col justify-center">
                    <div class="text-[10px] font-bold uppercase text-slate-500">Chave de Acesso</div>
                    <div class="font-mono font-bold text-xs mt-1 break-all"><?= htmlspecialchars($chaveFormatada) ?></div>
                    <div class="mt-2 text-[10px] text-slate-600">Protocolo de Autorização: <strong><?= htmlspecialchars((string) ($nf['protocolo'] ?: 'Pendente')) ?></strong></div>
                    <?php if ((int) $nf['ambiente'] === 2): ?>
                        <div class="mt-1 text-[10px] font-bold text-red-600">HOMOLOGAÇÃO - SEM VALOR FISCAL</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="border border-slate-800 p-3">
                <div class="text-[10px] font-bold uppercase text-slate-500 mb-1">Destinatário / Remetente</div>
                <?php if ($cliente): ?>
                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-8"><strong>Nome/Razão:</strong> <?= htmlspecialchars($cliente['nome_razao']) ?></div>
                        <div class="col-span-4"><strong>CPF/CNPJ:</strong> <?= htmlspecialchars($cliente['cpf_cnpj']) ?></div>
                        <div class="col-span-8"><strong>Endereço:</strong> <?= htmlspecialchars($cliente['logradouro']) ?>, <?= htmlspecialchars($cliente['numero']) ?> - <?= htmlspecialchars($cliente['bairro']) ?></div>
                        <div class="col-span-4"><strong>Município/UF:</strong> <?= htmlspecialchars($cliente['municipio']) ?>/<?= htmlspecialchars($cliente['uf']) ?></div>
                    </div>
                <?php else: ?>
                    <div>Consumidor não identificado</div>
                <?php endif; ?>
            </div>

            <div class="border border-slate-800">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-100 border-b border-slate-800 text-[10px] uppercase">
                        <tr>
                            <th class="p-2 border-r border-slate-400">Código</th>
                            <th class="p-2 border-r border-slate-400">Descrição do Produto</th>
                            <th class="p-2 border-r border-slate-400">NCM</th>
                            <th class="p-2 border-r border-slate-400">CFOP</th>
                            <th class="p-2 border-r border-slate-400 text-right">Qtd</th>
                            <th class="p-2 border-r border-slate-400 text-right">V. Unit</th>
                            <th class="p-2 text-right">V. Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itens as $it): ?>
                            <tr class="border-b border-slate-300">
                                <td class="p-2 border-r border-slate-300 font-mono"><?= htmlspecialchars($it['codigo']) ?></td>
                                <td class="p-2 border-r border-slate-300"><?= htmlspecialchars($it['descricao']) ?></td>
                                <td class="p-2 border-r border-slate-300 font-mono"><?= htmlspecialchars($it['ncm']) ?></td>
                                <td class="p-2 border-r border-slate-300 font-mono"><?= htmlspecialchars($it['cfop']) ?></td>
                                <td class="p-2 border-r border-slate-300 text-right"><?= number_format((float) $it['quantidade'], 2, ',', '.') ?></td>
                                <td class="p-2 border-r border-slate-300 text-right">R$ <?= number_format((float) $it['valor_unitario'], 2, ',', '.') ?></td>
                                <td class="p-2 text-right font-medium">R$ <?= number_format((float) $it['valor_total'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-4 border border-slate-800 p-3 bg-slate-50 gap-2 text-right">
                <div><span class="block text-[10px] text-slate-500">Valor Produtos</span><strong>R$ <?= number_format((float) $nf['valor_produtos'], 2, ',', '.') ?></strong></div>
                <div><span class="block text-[10px] text-slate-500">Desconto</span><strong>R$ <?= number_format((float) $nf['valor_desconto'], 2, ',', '.') ?></strong></div>
                <div><span class="block text-[10px] text-slate-500">ICMS</span><strong>R$ <?= number_format((float) $nf['valor_icms'], 2, ',', '.') ?></strong></div>
                <div><span class="block text-[10px] text-slate-500">VALOR TOTAL DA NF-e</span><strong class="text-base text-indigo-700">R$ <?= number_format((float) $nf['valor_total'], 2, ',', '.') ?></strong></div>
                <div class="border-t border-slate-300 pt-2"><span class="block text-[10px] text-slate-500">IBS (Reforma Trib.)</span><strong>R$ <?= number_format((float) ($nf['valor_ibs'] ?? 0), 2, ',', '.') ?></strong></div>
                <div class="border-t border-slate-300 pt-2"><span class="block text-[10px] text-slate-500">CBS (Reforma Trib.)</span><strong>R$ <?= number_format((float) ($nf['valor_cbs'] ?? 0), 2, ',', '.') ?></strong></div>
                <div class="border-t border-slate-300 pt-2"><span class="block text-[10px] text-slate-500">IS (Imp. Seletivo)</span><strong>R$ <?= number_format((float) ($nf['valor_is'] ?? 0), 2, ',', '.') ?></strong></div>
                <div class="border-t border-slate-300 pt-2"><span class="block text-[10px] text-slate-500">PIS / COFINS</span><strong>R$ <?= number_format((float) $nf['valor_pis'] + (float) $nf['valor_cofins'], 2, ',', '.') ?></strong></div>
            </div>

            <?php if (!empty($nf['informacoes_complementares'])): ?>
                <div class="border border-slate-800 p-3">
                    <div class="text-[10px] font-bold uppercase text-slate-500">Informações Complementares</div>
                    <div class="mt-1"><?= nl2br(htmlspecialchars($nf['informacoes_complementares'])) ?></div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</body>
</html>
