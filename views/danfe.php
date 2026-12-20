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
$barcodeUri = \NotaFiscal\Core\Barcode128::svgDataUri($chave, 46);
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
    <title>DANFE <?= $isNfce ? 'NFC-e' : 'NF-e' ?> #<?= (int) $nf['numero'] ?></title>
    <link rel="stylesheet" href="public/css/app.css">
    <style>
        .danfe-page { font-family: "Times New Roman", Times, Georgia, serif; color: #000; background: #fff; }
        .danfe-box { border: 1px solid #000; }
        .danfe-lbl { font-family: Arial, Helvetica, sans-serif; font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.2px; color: #111; line-height: 1.1; }
        .danfe-val { font-family: "Times New Roman", Times, Georgia, serif; font-size: 11px; line-height: 1.25; }
        .danfe-val-sm { font-family: "Times New Roman", Times, Georgia, serif; font-size: 9.5px; line-height: 1.2; }
        .danfe-sec { font-family: Arial, Helvetica, sans-serif; font-size: 7.5px; font-weight: bold; text-transform: uppercase; margin: 5px 0 1px 0; }
        .danfe-tbl { width: 100%; border-collapse: collapse; }
        .danfe-tbl th, .danfe-tbl td { border: 1px solid #000; padding: 2px 3px; vertical-align: top; }
        .danfe-tbl th { font-family: Arial, Helvetica, sans-serif; font-size: 6.5px; font-weight: bold; text-transform: uppercase; text-align: center; vertical-align: middle; line-height: 1.1; }
        .danfe-canhoto-sep { border-top: 1px dashed #333; margin: 8px 0; }
        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .danfe-sheet { box-shadow: none !important; padding: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-200 text-slate-900 p-4 sm:p-6">
    <div class="no-print max-w-[210mm] mx-auto mb-3 flex flex-wrap items-center justify-between gap-2">
        <a href="./" class="text-sm text-indigo-700 hover:underline font-medium">&larr; Voltar ao Sistema</a>
        <div class="flex gap-2">
            <?php if ($isPrevia): ?>
                <button id="btn-transmitir-danfe" onclick="transmitirPreviaDanfe(<?= (int) $nf['id'] ?>)" class="px-4 py-1.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 cursor-pointer">Validar e Transmitir para SEFAZ-TO</button>
            <?php endif; ?>
            <a href="?pdf=<?= (int) $nf['id'] ?>" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-sm hover:bg-rose-700">Baixar PDF</a>
            <a href="?xml=<?= (int) $nf['id'] ?>" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-sm hover:bg-slate-700">Baixar XML</a>
            <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 cursor-pointer">Imprimir DANFE</button>
        </div>
    </div>

    <?php if ($isPrevia): ?>
        <div class="no-print max-w-[210mm] mx-auto mb-3 p-2.5 rounded-lg bg-amber-100 border-2 border-amber-500 text-amber-900 text-center text-xs font-bold">
            PRÉVIA / RASCUNHO — SEM VALOR FISCAL &bull; CONFIRA TODOS OS DADOS ANTES DE TRANSMITIR À SEFAZ-TO
        </div>
        <script>
            async function transmitirPreviaDanfe(id) {
                if (!confirm('Confirma a validação e transmissão oficial desta nota para a SEFAZ-TO?')) return;
                const btn = document.getElementById('btn-transmitir-danfe');
                btn.disabled = true;
                btn.textContent = 'Transmitindo...';
                try {
                    const r = await fetch('?api=nota_transmitir_previa', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id })
                    });
                    const res = await r.json();
                    if (!r.ok || !res.ok) throw new Error(res.error || 'Erro ao transmitir');
                    alert(res.message + ' (Protocolo: ' + (res.data.protocolo || '-') + ')');
                    window.location.reload();
                } catch (e) {
                    alert('Erro: ' + e.message);
                    btn.disabled = false;
                    btn.textContent = 'Validar e Transmitir para SEFAZ-TO';
                }
            }
        </script>
    <?php endif; ?>

    <?php if ($isNfce): ?>
        <!-- Cupom térmico NFC-e 80mm -->
        <div class="max-w-[340px] mx-auto bg-white border border-slate-400 p-4 text-xs font-mono shadow">
            <div class="text-center border-b border-dashed border-slate-400 pb-2 mb-2">
                <div class="font-bold text-sm"><?= htmlspecialchars($emitente['razao_social']) ?></div>
                <div>CNPJ: <?= htmlspecialchars($fmtDoc($emitente['cnpj'])) ?> | IE: <?= htmlspecialchars($emitente['ie']) ?></div>
                <div><?= htmlspecialchars($emitente['logradouro']) ?>, <?= htmlspecialchars($emitente['numero']) ?> - <?= htmlspecialchars($emitente['bairro']) ?></div>
                <div><?= htmlspecialchars($emitente['municipio']) ?> - <?= htmlspecialchars($emitente['uf']) ?></div>
            </div>
            <div class="text-center font-bold mb-2">
                DANFE NFC-e - Documento Auxiliar da Nota Fiscal de Consumidor Eletrônica
                <?php if ($isPrevia): ?>
                    <div class="text-amber-700 mt-1">PRÉVIA / RASCUNHO - SEM VALOR FISCAL</div>
                <?php elseif ((int) $nf['ambiente'] === 2): ?>
                    <div class="text-red-600 mt-1">EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO - SEM VALOR FISCAL</div>
                <?php endif; ?>
            </div>
            <table class="w-full border-t border-b border-dashed border-slate-400 my-2 text-[11px]">
                <thead><tr class="text-left"><th>CÓD / DESC</th><th class="text-right">QTD</th><th class="text-right">TOTAL</th></tr></thead>
                <tbody>
                <?php foreach ($itens as $it): ?>
                    <tr>
                        <td class="py-0.5 pr-1"><?= htmlspecialchars($it['codigo']) ?> <?= htmlspecialchars($it['descricao']) ?></td>
                        <td class="text-right align-top"><?= $fmtBr($it['quantidade'], 2) ?></td>
                        <td class="text-right align-top"><?= $fmtBr($it['valor_total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="flex justify-between font-bold text-sm my-2">
                <span>TOTAL R$</span>
                <span><?= $fmtBr($nf['valor_total'], 2) ?></span>
            </div>
            <div class="border-t border-dashed border-slate-400 pt-2 text-center space-y-1">
                <div>NFC-e nº <?= (int) $nf['numero'] ?> Série <?= (int) $nf['serie'] ?></div>
                <div>Emissão: <?= $dataEmi ?> <?= $horaEmi ?></div>
                <div>Protocolo: <?= htmlspecialchars((string) ($nf['protocolo'] ?: '-')) ?></div>
                <div class="break-all font-bold pt-1">Chave: <?= htmlspecialchars($chaveFormatada) ?></div>
                <?php if (!empty($nf['qrcode_url'])): ?>
                    <div class="pt-2 text-[10px] break-all text-slate-600">URL QR Code SEFAZ-TO:<br><?= htmlspecialchars($nf['qrcode_url']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <!-- DANFE NF-e Modelo 55 - Padrão Oficial Clássico Brasileiro (A4) -->
        <div class="danfe-sheet danfe-page max-w-[210mm] mx-auto bg-white p-5 shadow-md">
            <!-- CANHOTO -->
            <table class="danfe-tbl">
                <tr>
                    <td colspan="2" style="width: 83%;">
                        <div class="danfe-lbl" style="font-size: 6.5px; font-weight: normal;">
                            RECEBEMOS DE <?= htmlspecialchars(mb_strtoupper((string) $emitente['razao_social'])) ?> OS PRODUTOS / SERVIÇOS CONSTANTES DA NOTA FISCAL INDICADA AO LADO
                            <div style="text-align: center; margin-top: 1px;">
                                EMISSÃO: <?= $dataEmi ?> &nbsp;-&nbsp; DEST. / REM.: <?= htmlspecialchars(mb_strtoupper((string) ($cliente['nome_razao'] ?? 'CONSUMIDOR FINAL'))) ?> &nbsp;-&nbsp; VALOR TOTAL: R$ <?= $fmtBr($nf['valor_total']) ?>
                            </div>
                        </div>
                    </td>
                    <td rowspan="2" style="width: 17%; text-align: center; vertical-align: middle;">
                        <div style="font-weight: bold; font-size: 11px;">NF-e</div>
                        <div style="font-weight: bold; font-size: 11px;">Nº <?= $numDot ?></div>
                        <div style="font-weight: bold; font-size: 9.5px;">SÉRIE <?= $serieFmt ?></div>
                    </td>
                </tr>
                <tr>
                    <td style="width: 19%; height: 26px;"><div class="danfe-lbl">DATA DE RECEBIMENTO</div></td>
                    <td style="width: 64%; height: 26px;"><div class="danfe-lbl">IDENTIFICAÇÃO E ASSINATURA DO RECEBEDOR</div></td>
                </tr>
            </table>

            <div class="danfe-canhoto-sep"></div>

            <!-- CABEÇALHO PRINCIPAL -->
            <table class="danfe-tbl">
                <tr>
                    <td rowspan="3" style="width: 39%; padding: 4px 6px;">
                        <div class="danfe-lbl">IDENTIFICAÇÃO DO EMITENTE</div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-top: 6px;">
                            <div style="width: 62px; height: 62px; border-radius: 50%; background: #a82020; color: #fff; display: flex; align-items: center; justify-content: center; font-family: Arial, sans-serif; font-weight: 900; font-size: 16px; flex-shrink: 0;">
                                NF-e
                            </div>
                            <div style="font-family: 'Times New Roman', serif;">
                                <div style="font-weight: bold; font-size: 11.5px; text-align: center; margin-bottom: 4px;">
                                    <?= htmlspecialchars(mb_strtoupper((string) ($emitente['nome_fantasia'] ?: $emitente['razao_social']))) ?>
                                </div>
                                <div style="font-size: 9px; line-height: 1.25;">
                                    <?= htmlspecialchars((string) $emitente['logradouro']) ?>, <?= htmlspecialchars((string) $emitente['numero']) ?> - <?= htmlspecialchars((string) $emitente['bairro']) ?><br>
                                    CEP: <?= $fmtCep($emitente['cep']) ?> - <?= htmlspecialchars(mb_strtoupper((string) $emitente['municipio'])) ?> - <?= htmlspecialchars((string) $emitente['uf']) ?><br>
                                    <?php if (!empty($emitente['telefone'])): ?>
                                        TEL: <?= htmlspecialchars((string) $emitente['telefone']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td rowspan="3" style="width: 19%; text-align: center; padding: 4px;">
                        <div style="font-weight: bold; font-size: 14px; letter-spacing: 0.5px;">DANFE</div>
                        <div style="font-size: 8px; font-weight: bold; line-height: 1.15; margin: 2px 0;">
                            DOCUMENTO AUXILIAR DA<br>NOTA FISCAL ELETRÔNICA
                        </div>
                        <div style="display: flex; align-items: center; justify-content: center; gap: 8px; margin: 4px 0;">
                            <div style="text-align: left; font-size: 8.5px; line-height: 1.25;">
                                0 - ENTRADA<br>1 - SAÍDA
                            </div>
                            <div style="border: 1px solid #000; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 13px;">
                                <?= (int) ($nf['tipo_operacao'] ?? 1) ?>
                            </div>
                        </div>
                        <div style="font-weight: bold; font-size: 10.5px; margin-top: 2px;">
                            Nº <?= $numDot ?> &nbsp; <span style="font-weight: normal;">fl. 1 /1</span>
                        </div>
                        <div style="font-weight: bold; font-size: 10.5px;">SÉRIE <?= $serieFmt ?></div>
                    </td>
                    <td style="width: 42%; text-align: center; padding: 4px 6px;">
                        <img src="<?= $barcodeUri ?>" alt="Código de Barras" style="width: 96%; height: 42px; display: block; margin: 2px auto 0 auto;">
                    </td>
                </tr>
                <tr>
                    <td style="padding: 2px 5px;">
                        <div class="danfe-lbl">CHAVE DE ACESSO</div>
                        <div style="text-align: center; font-family: Arial, sans-serif; font-size: 8.5px; font-weight: bold; margin: 2px 0;">
                            <?= htmlspecialchars($chaveFormatada) ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="text-align: center; font-size: 8.5px; line-height: 1.2; padding: 4px;">
                        Consulta de autenticidade no portal nacional da NF-e<br>
                        <strong>www.nfe.fazenda.gov.br/portal</strong><br>
                        ou no site da Sefaz Autorizadora
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 2px 5px;">
                        <div class="danfe-lbl">NATUREZA DE OPERAÇÃO</div>
                        <div class="danfe-val"><?= htmlspecialchars(mb_strtoupper((string) $nf['natureza_operacao'])) ?></div>
                    </td>
                    <td style="padding: 2px 5px;">
                        <div class="danfe-lbl">PROTOCOLO DE AUTORIZAÇÃO DE USO</div>
                        <div class="danfe-val" style="text-align: center;">
                            <?php if ($isPrevia): ?>
                                <strong style="color: #b45309;">PRÉVIA — AGUARDANDO TRANSMISSÃO</strong>
                            <?php else: ?>
                                <?= htmlspecialchars((string) ($nf['protocolo'] ?: 'PENDENTE')) ?> <?= $dataAut ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 2px 5px;">
                        <div class="danfe-lbl">INSCRIÇÃO ESTADUAL</div>
                        <div class="danfe-val"><?= htmlspecialchars((string) $emitente['ie']) ?></div>
                    </td>
                    <td style="padding: 2px 5px;">
                        <div class="danfe-lbl">INSCRIÇÃO ESTADUAL DO SUBST. TRIB.</div>
                        <div class="danfe-val">&nbsp;</div>
                    </td>
                    <td style="padding: 2px 5px;">
                        <div class="danfe-lbl">CNPJ / CPF</div>
                        <div class="danfe-val" style="text-align: center;"><?= htmlspecialchars($fmtDoc($emitente['cnpj'])) ?></div>
                    </td>
                </tr>
            </table>

            <!-- DESTINATÁRIO / REMETENTE -->
            <div class="danfe-sec">DESTINATÁRIO / REMETENTE</div>
            <table class="danfe-tbl">
                <tr>
                    <td colspan="3" style="width: 66%;">
                        <div class="danfe-lbl">NOME / RAZÃO SOCIAL</div>
                        <div class="danfe-val"><?= htmlspecialchars(mb_strtoupper((string) ($cliente['nome_razao'] ?? 'CONSUMIDOR NÃO IDENTIFICADO'))) ?></div>
                    </td>
                    <td colspan="2" style="width: 21%;">
                        <div class="danfe-lbl">CNPJ / CPF</div>
                        <div class="danfe-val" style="text-align: center;"><?= htmlspecialchars($cliente ? $fmtDoc($cliente['cpf_cnpj']) : '') ?></div>
                    </td>
                    <td style="width: 13%;">
                        <div class="danfe-lbl">DATA DA EMISSÃO</div>
                        <div class="danfe-val" style="text-align: center;"><?= $dataEmi ?></div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="width: 50%;">
                        <div class="danfe-lbl">ENDEREÇO</div>
                        <div class="danfe-val"><?= htmlspecialchars($cliente ? mb_strtoupper($cliente['logradouro'] . ', ' . $cliente['numero']) : '') ?></div>
                    </td>
                    <td colspan="2" style="width: 24%;">
                        <div class="danfe-lbl">BAIRRO / DISTRITO</div>
                        <div class="danfe-val"><?= htmlspecialchars($cliente ? mb_strtoupper((string) $cliente['bairro']) : '') ?></div>
                    </td>
                    <td style="width: 13%;">
                        <div class="danfe-lbl">CEP</div>
                        <div class="danfe-val" style="text-align: center;"><?= htmlspecialchars($cliente ? $fmtCep($cliente['cep']) : '') ?></div>
                    </td>
                    <td style="width: 13%;">
                        <div class="danfe-lbl">DATA SAÍDA / ENTRADA</div>
                        <div class="danfe-val" style="text-align: center;"><?= $dataEmi ?></div>
                    </td>
                </tr>
                <tr>
                    <td style="width: 39%;">
                        <div class="danfe-lbl">MUNICÍPIO</div>
                        <div class="danfe-val"><?= htmlspecialchars($cliente ? mb_strtoupper((string) $cliente['municipio']) : '') ?></div>
                    </td>
                    <td colspan="2" style="width: 24%;">
                        <div class="danfe-lbl">FONE / FAX</div>
                        <div class="danfe-val"><?= htmlspecialchars((string) ($cliente['telefone'] ?? '')) ?></div>
                    </td>
                    <td style="width: 6%;">
                        <div class="danfe-lbl">UF</div>
                        <div class="danfe-val" style="text-align: center;"><?= htmlspecialchars((string) ($cliente['uf'] ?? '')) ?></div>
                    </td>
                    <td style="width: 18%;">
                        <div class="danfe-lbl">INSCRIÇÃO ESTADUAL</div>
                        <div class="danfe-val"><?= htmlspecialchars((string) ($cliente['ie'] ?? '')) ?></div>
                    </td>
                    <td style="width: 13%;">
                        <div class="danfe-lbl">HORA DA SAÍDA</div>
                        <div class="danfe-val" style="text-align: center;"><?= $horaEmi ?></div>
                    </td>
                </tr>
            </table>

            <!-- CÁLCULO DO IMPOSTO -->
            <div class="danfe-sec">CÁLCULO DO IMPOSTO</div>
            <table class="danfe-tbl">
                <tr>
                    <td style="width: 16%;"><div class="danfe-lbl">BASE DE CÁLCULO DO ICMS</div><div class="danfe-val" style="text-align: right;"><?= $fmtBr($baseIcmsTotal) ?></div></td>
                    <td style="width: 16%;"><div class="danfe-lbl">VALOR DO ICMS</div><div class="danfe-val" style="text-align: right;"><?= $fmtBr($nf['valor_icms']) ?></div></td>
                    <td style="width: 17%;"><div class="danfe-lbl">BASE CÁLC. ICMS SUBST.</div><div class="danfe-val" style="text-align: right;">0,00</div></td>
                    <td style="width: 17%;"><div class="danfe-lbl">VALOR DO ICMS SUBST.</div><div class="danfe-val" style="text-align: right;">0,00</div></td>
                    <td style="width: 16%;"><div class="danfe-lbl">VALOR APROX. DOS TRIBUTOS</div><div class="danfe-val" style="text-align: right;"><?= $fmtBr($tribAprox) ?></div></td>
                    <td style="width: 18%;"><div class="danfe-lbl">VALOR TOTAL DOS PRODUTOS</div><div class="danfe-val" style="text-align: right;"><?= $fmtBr($nf['valor_produtos']) ?></div></td>
                </tr>
                <tr>
                    <td><div class="danfe-lbl">VALOR DO FRETE</div><div class="danfe-val" style="text-align: right;"><?= $fmtBr($nf['valor_frete']) ?></div></td>
                    <td><div class="danfe-lbl">VALOR DO SEGURO</div><div class="danfe-val" style="text-align: right;">0,00</div></td>
                    <td><div class="danfe-lbl">DESCONTO</div><div class="danfe-val" style="text-align: right;"><?= $fmtBr($nf['valor_desconto']) ?></div></td>
                    <td><div class="danfe-lbl">OUTRAS DESP. ACESS.</div><div class="danfe-val" style="text-align: right;">0,00</div></td>
                    <td><div class="danfe-lbl">VALOR DO IPI</div><div class="danfe-val" style="text-align: right;">0,00</div></td>
                    <td><div class="danfe-lbl">VALOR TOTAL DA NOTA</div><div class="danfe-val" style="text-align: right; font-weight: bold;"><?= $fmtBr($nf['valor_total']) ?></div></td>
                </tr>
                <tr>
                    <td><div class="danfe-lbl">IBS (REFORMA TRIB.)</div><div class="danfe-val-sm" style="text-align: right;"><?= $fmtBr($nf['valor_ibs'] ?? 0) ?></div></td>
                    <td><div class="danfe-lbl">CBS (REFORMA TRIB.)</div><div class="danfe-val-sm" style="text-align: right;"><?= $fmtBr($nf['valor_cbs'] ?? 0) ?></div></td>
                    <td><div class="danfe-lbl">IS (IMP. SELETIVO)</div><div class="danfe-val-sm" style="text-align: right;"><?= $fmtBr($nf['valor_is'] ?? 0) ?></div></td>
                    <td><div class="danfe-lbl">PIS</div><div class="danfe-val-sm" style="text-align: right;"><?= $fmtBr($nf['valor_pis'] ?? 0) ?></div></td>
                    <td><div class="danfe-lbl">COFINS</div><div class="danfe-val-sm" style="text-align: right;"><?= $fmtBr($nf['valor_cofins'] ?? 0) ?></div></td>
                    <td><div class="danfe-lbl">AMBIENTE</div><div class="danfe-val-sm" style="text-align: center; font-weight: bold;"><?= $isPrevia ? 'PRÉVIA / RASCUNHO' : ((int) $nf['ambiente'] === 1 ? 'PRODUÇÃO' : 'HOMOLOGAÇÃO') ?></div></td>
                </tr>
            </table>

            <!-- TRANSPORTADOR / VOLUMES -->
            <div class="danfe-sec">TRANSPORTADOR / VOLUMES TRANSPORTADOS</div>
            <table class="danfe-tbl">
                <tr>
                    <td style="width: 40%;"><div class="danfe-lbl">RAZÃO SOCIAL</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td style="width: 15%;"><div class="danfe-lbl">FRETE POR CONTA</div><div class="danfe-val-sm" style="text-align: center;"><?= $freteLabel ?></div></td>
                    <td style="width: 10%;"><div class="danfe-lbl">CÓDIGO ANTT</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td style="width: 11%;"><div class="danfe-lbl">PLACA DO VEÍCULO</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td style="width: 5%;"><div class="danfe-lbl">UF</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td style="width: 19%;"><div class="danfe-lbl">CNPJ / CPF</div><div class="danfe-val-sm">&nbsp;</div></td>
                </tr>
                <tr>
                    <td colspan="2"><div class="danfe-lbl">ENDEREÇO</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td colspan="2"><div class="danfe-lbl">MUNICÍPIO</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td><div class="danfe-lbl">UF</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td><div class="danfe-lbl">INSCRIÇÃO ESTADUAL</div><div class="danfe-val-sm">&nbsp;</div></td>
                </tr>
                <tr>
                    <td><div class="danfe-lbl">QUANTIDADE</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td><div class="danfe-lbl">ESPÉCIE</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td><div class="danfe-lbl">MARCA</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td><div class="danfe-lbl">NUMERAÇÃO</div><div class="danfe-val-sm">&nbsp;</div></td>
                    <td colspan="2">
                        <div style="display: flex;">
                            <div style="width: 50%; border-right: 1px solid #000; padding-right: 3px;"><div class="danfe-lbl">PESO BRUTO (Kg)</div><div class="danfe-val-sm">&nbsp;</div></div>
                            <div style="width: 50%; padding-left: 3px;"><div class="danfe-lbl">PESO LÍQUIDO (Kg)</div><div class="danfe-val-sm">&nbsp;</div></div>
                        </div>
                    </td>
                </tr>
            </table>

            <!-- DADOS DO PRODUTO / SERVIÇOS -->
            <div class="danfe-sec">DADOS DO PRODUTO / SERVIÇOS</div>
            <table class="danfe-tbl" style="min-height: 290px;">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 7%;">CÓDIGO DO PROD./SERV.</th>
                        <th rowspan="2" style="width: 28%;">DESCRIÇÃO DO PRODUTO / SERVIÇO</th>
                        <th rowspan="2" style="width: 8%;">NCM / SH</th>
                        <th rowspan="2" style="width: 5%;">CSOSN / CST</th>
                        <th rowspan="2" style="width: 4.5%;">CFOP</th>
                        <th rowspan="2" style="width: 4%;">UNID.</th>
                        <th rowspan="2" style="width: 5.5%;">QUANT.</th>
                        <th rowspan="2" style="width: 7.5%;">VALOR UNITÁRIO</th>
                        <th rowspan="2" style="width: 7.5%;">VALOR TOTAL</th>
                        <th rowspan="2" style="width: 6%;">DESCONTO</th>
                        <th rowspan="2" style="width: 6%;">BASE CÁLC. ICMS</th>
                        <th rowspan="2" style="width: 5%;">VALOR I.C.M.S.</th>
                        <th rowspan="2" style="width: 4%;">VALOR I.P.I.</th>
                        <th colspan="2" style="width: 6%;">ALÍQUOTAS</th>
                    </tr>
                    <tr>
                        <th style="width: 3%;">ICMS</th>
                        <th style="width: 3%;">IPI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($itens as $it): ?>
                        <tr style="font-size: 9px;">
                            <td style="text-align: left;"><?= htmlspecialchars((string) $it['codigo']) ?></td>
                            <td style="text-align: left;"><?= htmlspecialchars((string) $it['descricao']) ?></td>
                            <td style="text-align: center;"><?= htmlspecialchars((string) $it['ncm']) ?></td>
                            <td style="text-align: center;"><?= htmlspecialchars(str_pad((string) ($it['csosn_cst'] ?? '102'), 4, '0', STR_PAD_LEFT)) ?></td>
                            <td style="text-align: center;"><?= htmlspecialchars((string) $it['cfop']) ?></td>
                            <td style="text-align: center;"><?= htmlspecialchars((string) $it['unidade']) ?></td>
                            <td style="text-align: right;"><?= $fmtBr($it['quantidade'], 2) ?></td>
                            <td style="text-align: right;"><?= $fmtBr($it['valor_unitario'], 2) ?></td>
                            <td style="text-align: right;"><?= $fmtBr($it['valor_total'], 2) ?></td>
                            <td style="text-align: right;"><?= $fmtBr($it['valor_desconto'] ?? 0, 2) ?></td>
                            <td style="text-align: right;"><?= $fmtBr($it['base_icms'] ?? 0, 2) ?></td>
                            <td style="text-align: right;"><?= $fmtBr($it['valor_icms'] ?? 0, 2) ?></td>
                            <td style="text-align: right;">0,00</td>
                            <td style="text-align: right;"><?= $fmtBr($it['aliq_icms'] ?? 0, 2) ?></td>
                            <td style="text-align: right;">0,00</td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="height: 220px;">
                        <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                        <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                        <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                    </tr>
                </tbody>
            </table>

            <!-- DADOS ADICIONAIS -->
            <div class="danfe-sec">DADOS ADICIONAIS</div>
            <table class="danfe-tbl">
                <tr>
                    <td style="width: 65%; height: 85px;">
                        <div class="danfe-lbl">INFORMAÇÕES COMPLEMENTARES</div>
                        <div class="danfe-val-sm" style="margin-top: 2px;">
                            <?php if (!empty($nf['informacoes_complementares'])): ?>
                                <?= nl2br(htmlspecialchars((string) $nf['informacoes_complementares'])) ?><br>
                            <?php endif; ?>
                            <?php if ($crt === 1): ?>
                                DOC EMITIDO POR OPTANTE SIMPLES NACIONAL LC 123/2006 NAO GERA DIREITO A CREDITO DE ICMS.<br>
                                CSOSN.: 102=<?= $fmtBr($nf['valor_total']) ?><br>
                            <?php endif; ?>
                            <?php if ((int) $nf['ambiente'] === 2 && !$isPrevia): ?>
                                <strong style="color: #b91c1c;">EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO — SEM VALOR FISCAL</strong><br>
                            <?php endif; ?>
                            Reforma Tributária (IBS/CBS/IS): IBS R$ <?= $fmtBr($nf['valor_ibs'] ?? 0) ?> | CBS R$ <?= $fmtBr($nf['valor_cbs'] ?? 0) ?> | IS R$ <?= $fmtBr($nf['valor_is'] ?? 0) ?>
                        </div>
                    </td>
                    <td style="width: 35%; height: 85px;">
                        <div class="danfe-lbl">RESERVADO AO FISCO</div>
                        <?php if ($isPrevia): ?>
                            <div style="margin-top: 12px; text-align: center; font-weight: bold; color: #b45309; font-size: 10px;">
                                PRÉVIA / RASCUNHO<br>SEM VALOR FISCAL
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <div style="text-align: right; font-family: Arial, sans-serif; font-size: 7px; color: #555; margin-top: 2px;">
                Comercial &amp; NF-e Tocantins (SEFAZ-TO / SVRS 4.00)
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
