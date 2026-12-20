<?php

declare(strict_types=1);

namespace NotaFiscal\Sefaz;

use DOMDocument;
use DOMElement;
use NotaFiscal\Core\Validator;
use RuntimeException;

/**
 * Construtor de XML NF-e (modelo 55) e NFC-e (modelo 65) Layout 4.00
 * Regras aplicadas para o Estado do Tocantins (cUF=17 / SVRS)
 */
class NfeBuilder
{
    private const NFE_NS = 'http://www.portalfiscal.inf.br/nfe';

    private array $sefazConfig;

    public function __construct(array $sefazConfig)
    {
        $this->sefazConfig = $sefazConfig;
    }

    /**
     * Monta o XML completo da NF-e / NFC-e (não assinado) e retorna ['xml', 'chave', 'cnf', 'dv', 'qrcode_url']
     */
    public function build(array $emitente, ?array $cliente, array $nota, array $itens): array
    {
        if (empty($itens)) {
            throw new RuntimeException('A nota fiscal deve possuir ao menos 1 item.');
        }

        $modelo = (string) ($nota['modelo'] ?? '55');
        $ambiente = (string) ($nota['ambiente'] ?? $emitente['ambiente'] ?? '2');
        $serie = (int) ($nota['serie'] ?? 1);
        $numero = (int) ($nota['numero'] ?? 1);
        $dataEmissao = $nota['data_emissao'] ?? date('Y-m-d H:i:s');
        $ts = strtotime($dataEmissao) ?: time();
        $aamm = date('ym', $ts);
        $dhEmi = date('Y-m-d\TH:i:s-03:00', $ts);

        $cUF = $this->sefazConfig['cUF']; // 17 = Tocantins
        $chaveData = Validator::gerarChaveAcesso(
            $cUF,
            $aamm,
            $emitente['cnpj'],
            $modelo,
            $serie,
            $numero,
            '1',
            $nota['cnf'] ?? null
        );
        $chave = $chaveData['chave'];

        // Determina idDest (1=Interna, 2=Interestadual, 3=Exterior)
        $ufEmit = strtoupper((string) ($emitente['uf'] ?? 'TO'));
        $ufDest = $cliente ? strtoupper((string) ($cliente['uf'] ?? $ufEmit)) : $ufEmit;
        $idDest = ($modelo === '65' || $ufDest === $ufEmit) ? '1' : '2';

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $nfe = $dom->createElementNS(self::NFE_NS, 'NFe');
        $dom->appendChild($nfe);

        $infNFe = $dom->createElement('infNFe');
        $infNFe->setAttribute('versao', '4.00');
        $infNFe->setAttribute('Id', 'NFe' . $chave);
        $nfe->appendChild($infNFe);

        // 1. <ide>
        $ide = $dom->createElement('ide');
        $this->addEl($dom, $ide, 'cUF', $cUF);
        $this->addEl($dom, $ide, 'cNF', $chaveData['cnf']);
        $this->addEl($dom, $ide, 'natOp', Validator::sanitizeText((string) ($nota['natureza_operacao'] ?? 'VENDA DE MERCADORIA'), 60));
        $this->addEl($dom, $ide, 'mod', $modelo);
        $this->addEl($dom, $ide, 'serie', (string) $serie);
        $this->addEl($dom, $ide, 'nNF', (string) $numero);
        $this->addEl($dom, $ide, 'dhEmi', $dhEmi);
        if ($modelo === '55') {
            $this->addEl($dom, $ide, 'dhSaiEnt', $dhEmi);
        }
        $this->addEl($dom, $ide, 'tpNF', (string) ($nota['tipo_operacao'] ?? '1'));
        $this->addEl($dom, $ide, 'idDest', $idDest);
        $this->addEl($dom, $ide, 'cMunFG', str_pad(Validator::onlyDigits((string) $emitente['codigo_municipio_ibge']), 7, '0', STR_PAD_LEFT));
        $this->addEl($dom, $ide, 'tpImp', $modelo === '65' ? '4' : '1');
        $this->addEl($dom, $ide, 'tpEmis', '1');
        $this->addEl($dom, $ide, 'cDV', $chaveData['dv']);
        $this->addEl($dom, $ide, 'tpAmb', $ambiente);
        $this->addEl($dom, $ide, 'finNFe', (string) ($nota['finalidade'] ?? '1'));
        $indFinal = ($modelo === '65' || !$cliente || (int) $cliente['ind_ie_dest'] === 9) ? '1' : '0';
        $this->addEl($dom, $ide, 'indFinal', $indFinal);
        $this->addEl($dom, $ide, 'indPres', $modelo === '65' ? '1' : (string) ($nota['indicador_presenca'] ?? '1'));
        $this->addEl($dom, $ide, 'procEmi', '0');
        $this->addEl($dom, $ide, 'verProc', 'ComercioTO_1.0');
        $infNFe->appendChild($ide);

        // 2. <emit>
        $emit = $dom->createElement('emit');
        $this->addEl($dom, $emit, 'CNPJ', str_pad(Validator::onlyDigits((string) $emitente['cnpj']), 14, '0', STR_PAD_LEFT));
        $this->addEl($dom, $emit, 'xNome', Validator::sanitizeText((string) $emitente['razao_social'], 60));
        if (!empty($emitente['nome_fantasia'])) {
            $this->addEl($dom, $emit, 'xFant', Validator::sanitizeText((string) $emitente['nome_fantasia'], 60));
        }
        $enderEmit = $dom->createElement('enderEmit');
        $this->addEl($dom, $enderEmit, 'xLgr', Validator::sanitizeText((string) $emitente['logradouro'], 60));
        $this->addEl($dom, $enderEmit, 'nro', Validator::sanitizeText((string) $emitente['numero'], 60));
        if (!empty($emitente['complemento'])) {
            $this->addEl($dom, $enderEmit, 'xCpl', Validator::sanitizeText((string) $emitente['complemento'], 60));
        }
        $this->addEl($dom, $enderEmit, 'xBairro', Validator::sanitizeText((string) $emitente['bairro'], 60));
        $this->addEl($dom, $enderEmit, 'cMun', str_pad(Validator::onlyDigits((string) $emitente['codigo_municipio_ibge']), 7, '0', STR_PAD_LEFT));
        $this->addEl($dom, $enderEmit, 'xMun', Validator::sanitizeText((string) $emitente['municipio'], 60));
        $this->addEl($dom, $enderEmit, 'UF', $ufEmit);
        $this->addEl($dom, $enderEmit, 'CEP', str_pad(Validator::onlyDigits((string) $emitente['cep']), 8, '0', STR_PAD_LEFT));
        $this->addEl($dom, $enderEmit, 'cPais', '1058');
        $this->addEl($dom, $enderEmit, 'xPais', 'BRASIL');
        if (!empty($emitente['telefone'])) {
            $this->addEl($dom, $enderEmit, 'fone', Validator::onlyDigits((string) $emitente['telefone']));
        }
        $emit->appendChild($enderEmit);
        $this->addEl($dom, $emit, 'IE', Validator::onlyDigits((string) $emitente['ie']));
        if (!empty($emitente['im'])) {
            $this->addEl($dom, $emit, 'IM', Validator::onlyDigits((string) $emitente['im']));
            if (!empty($emitente['cnae'])) {
                $this->addEl($dom, $emit, 'CNAE', Validator::onlyDigits((string) $emitente['cnae']));
            }
        }
        $this->addEl($dom, $emit, 'CRT', (string) ($emitente['crt'] ?? '1'));
        $infNFe->appendChild($emit);

        // 3. <dest>
        if ($cliente !== null) {
            $dest = $dom->createElement('dest');
            $docDest = Validator::onlyDigits((string) $cliente['cpf_cnpj']);
            if (strlen($docDest) === 14) {
                $this->addEl($dom, $dest, 'CNPJ', $docDest);
            } else {
                $this->addEl($dom, $dest, 'CPF', str_pad($docDest, 11, '0', STR_PAD_LEFT));
            }
            $xNomeDest = ($ambiente === '2')
                ? 'NF-E EMITIDA EM AMBIENTE DE HOMOLOGACAO - SEM VALOR FISCAL'
                : Validator::sanitizeText((string) $cliente['nome_razao'], 60);
            $this->addEl($dom, $dest, 'xNome', $xNomeDest);

            if ($modelo === '55' || !empty($cliente['logradouro'])) {
                $enderDest = $dom->createElement('enderDest');
                $this->addEl($dom, $enderDest, 'xLgr', Validator::sanitizeText((string) $cliente['logradouro'], 60));
                $this->addEl($dom, $enderDest, 'nro', Validator::sanitizeText((string) $cliente['numero'], 60));
                if (!empty($cliente['complemento'])) {
                    $this->addEl($dom, $enderDest, 'xCpl', Validator::sanitizeText((string) $cliente['complemento'], 60));
                }
                $this->addEl($dom, $enderDest, 'xBairro', Validator::sanitizeText((string) $cliente['bairro'], 60));
                $this->addEl($dom, $enderDest, 'cMun', str_pad(Validator::onlyDigits((string) $cliente['codigo_municipio_ibge']), 7, '0', STR_PAD_LEFT));
                $this->addEl($dom, $enderDest, 'xMun', Validator::sanitizeText((string) $cliente['municipio'], 60));
                $this->addEl($dom, $enderDest, 'UF', $ufDest);
                $this->addEl($dom, $enderDest, 'CEP', str_pad(Validator::onlyDigits((string) $cliente['cep']), 8, '0', STR_PAD_LEFT));
                $this->addEl($dom, $enderDest, 'cPais', '1058');
                $this->addEl($dom, $enderDest, 'xPais', 'BRASIL');
                if (!empty($cliente['telefone'])) {
                    $this->addEl($dom, $enderDest, 'fone', Validator::onlyDigits((string) $cliente['telefone']));
                }
                $dest->appendChild($enderDest);
            }

            $indIEDest = (string) ($cliente['ind_ie_dest'] ?? '9');
            $this->addEl($dom, $dest, 'indIEDest', $indIEDest);
            if ($indIEDest === '1' && !empty($cliente['ie'])) {
                $this->addEl($dom, $dest, 'IE', Validator::onlyDigits((string) $cliente['ie']));
            }
            if (!empty($cliente['email'])) {
                $this->addEl($dom, $dest, 'email', Validator::sanitizeText((string) $cliente['email'], 60));
            }
            $infNFe->appendChild($dest);
        }

        // 4. <det> (Itens + Tributos)
        $crt = (int) ($emitente['crt'] ?? 1);
        $vProdTotal = 0.0;
        $vDescTotal = 0.0;
        $vFreteTotal = (float) ($nota['valor_frete'] ?? 0);
        $vBCTotal = 0.0;
        $vICMSTotal = 0.0;
        $vPISTotal = 0.0;
        $vCOFINSTotal = 0.0;
        $vIBSTotal = 0.0;
        $vIBSUFTotal = 0.0;
        $vIBSMunTotal = 0.0;
        $vCBSTotal = 0.0;
        $vISTotal = 0.0;
        $vBCIBSCBSTotal = 0.0;

        foreach ($itens as $idx => $item) {
            $nItem = $idx + 1;
            $qCom = (float) $item['quantidade'];
            $vUnCom = (float) $item['valor_unitario'];
            $vProd = round($qCom * $vUnCom, 2);
            $vDesc = round((float) ($item['valor_desconto'] ?? 0), 2);
            $vFreteItem = ($idx === 0) ? round($vFreteTotal, 2) : 0.0;

            $vProdTotal += $vProd;
            $vDescTotal += $vDesc;

            $det = $dom->createElement('det');
            $det->setAttribute('nItem', (string) $nItem);

            $prod = $dom->createElement('prod');
            $this->addEl($dom, $prod, 'cProd', Validator::sanitizeText((string) $item['codigo'], 60));
            $ean = trim((string) ($item['ean'] ?? 'SEM GTIN'));
            $this->addEl($dom, $prod, 'cEAN', $ean !== '' ? $ean : 'SEM GTIN');
            $xProd = ($ambiente === '2' && $modelo === '65' && $nItem === 1)
                ? 'NOTA FISCAL EMITIDA EM AMBIENTE DE HOMOLOGACAO - SEM VALOR FISCAL'
                : Validator::sanitizeText((string) $item['descricao'], 120);
            $this->addEl($dom, $prod, 'xProd', $xProd);
            $this->addEl($dom, $prod, 'NCM', str_pad(Validator::onlyDigits((string) $item['ncm']), 8, '0', STR_PAD_LEFT));
            if (!empty($item['cest'])) {
                $this->addEl($dom, $prod, 'CEST', str_pad(Validator::onlyDigits((string) $item['cest']), 7, '0', STR_PAD_LEFT));
            }
            $cfop = (string) $item['cfop'];
            if ($idDest === '2' && str_starts_with($cfop, '5')) {
                $cfop = '6' . substr($cfop, 1);
            }
            $this->addEl($dom, $prod, 'CFOP', $cfop);
            $this->addEl($dom, $prod, 'uCom', Validator::sanitizeText((string) $item['unidade'], 6));
            $this->addEl($dom, $prod, 'qCom', number_format($qCom, 4, '.', ''));
            $this->addEl($dom, $prod, 'vUnCom', number_format($vUnCom, 4, '.', ''));
            $this->addEl($dom, $prod, 'vProd', number_format($vProd, 2, '.', ''));
            $this->addEl($dom, $prod, 'cEANTrib', $ean !== '' ? $ean : 'SEM GTIN');
            $this->addEl($dom, $prod, 'uTrib', Validator::sanitizeText((string) $item['unidade'], 6));
            $this->addEl($dom, $prod, 'qTrib', number_format($qCom, 4, '.', ''));
            $this->addEl($dom, $prod, 'vUnTrib', number_format($vUnCom, 4, '.', ''));
            if ($vFreteItem > 0) {
                $this->addEl($dom, $prod, 'vFrete', number_format($vFreteItem, 2, '.', ''));
            }
            if ($vDesc > 0) {
                $this->addEl($dom, $prod, 'vDesc', number_format($vDesc, 2, '.', ''));
            }
            $this->addEl($dom, $prod, 'indTot', '1');
            $det->appendChild($prod);

            // <imposto>
            $imposto = $dom->createElement('imposto');
            $vBaseItem = max(0.0, round($vProd - $vDesc + $vFreteItem, 2));

            // ICMS
            $icms = $dom->createElement('ICMS');
            $orig = (string) ($item['origem'] ?? '0');
            if ($crt === 1) {
                // Simples Nacional
                $csosn = (string) ($item['csosn_cst'] ?? '102');
                $this->appendIcmsSimples($dom, $icms, $orig, $csosn);
            } else {
                // Regime Normal
                $cst = str_pad((string) ($item['csosn_cst'] ?? '00'), 2, '0', STR_PAD_LEFT);
                $aliqIcms = (float) ($item['aliq_icms'] ?? 0);
                [$bc, $vIcms] = $this->appendIcmsNormal($dom, $icms, $orig, $cst, $vBaseItem, $aliqIcms);
                $vBCTotal += $bc;
                $vICMSTotal += $vIcms;
            }
            $imposto->appendChild($icms);

            // PIS
            $pis = $dom->createElement('PIS');
            $cstPis = str_pad((string) ($item['cst_pis'] ?? '07'), 2, '0', STR_PAD_LEFT);
            $aliqPis = (float) ($item['aliq_pis'] ?? 0);
            $vPis = $this->appendPis($dom, $pis, $cstPis, $vBaseItem, $aliqPis);
            $vPISTotal += $vPis;
            $imposto->appendChild($pis);

            // COFINS
            $cofins = $dom->createElement('COFINS');
            $cstCofins = str_pad((string) ($item['cst_cofins'] ?? '07'), 2, '0', STR_PAD_LEFT);
            $aliqCofins = (float) ($item['aliq_cofins'] ?? 0);
            $vCofins = $this->appendCofins($dom, $cofins, $cstCofins, $vBaseItem, $aliqCofins);
            $vCOFINSTotal += $vCofins;
            $imposto->appendChild($cofins);

            // Reforma Tributária (EC 132/2023 - NT 2025.002): IS + IBS/CBS
            $aliqIs = (float) ($item['aliq_is'] ?? 0);
            if ($aliqIs > 0) {
                $vIs = round($vBaseItem * ($aliqIs / 100), 2);
                $vISTotal += $vIs;
                $isEl = $dom->createElement('IS');
                $this->addEl($dom, $isEl, 'CSTIS', '000');
                $this->addEl($dom, $isEl, 'cClassTribIS', '000001');
                $this->addEl($dom, $isEl, 'vBCIS', number_format($vBaseItem, 2, '.', ''));
                $this->addEl($dom, $isEl, 'pIS', number_format($aliqIs, 4, '.', ''));
                $this->addEl($dom, $isEl, 'vIS', number_format($vIs, 2, '.', ''));
                $imposto->appendChild($isEl);
            }

            $cstIbsCbs = str_pad((string) ($item['cst_ibscbs'] ?? '000'), 3, '0', STR_PAD_LEFT);
            $cClassTrib = str_pad((string) ($item['cclasstrib'] ?? '000001'), 6, '0', STR_PAD_LEFT);
            $aliqIbsUf = (float) ($item['aliq_ibs_uf'] ?? 0.10);
            $aliqIbsMun = (float) ($item['aliq_ibs_mun'] ?? 0.00);
            $aliqCbs = (float) ($item['aliq_cbs'] ?? 0.90);

            $vIbsUf = round($vBaseItem * ($aliqIbsUf / 100), 2);
            $vIbsMun = round($vBaseItem * ($aliqIbsMun / 100), 2);
            $vIbs = round($vIbsUf + $vIbsMun, 2);
            $vCbs = round($vBaseItem * ($aliqCbs / 100), 2);

            $vBCIBSCBSTotal += $vBaseItem;
            $vIBSUFTotal += $vIbsUf;
            $vIBSMunTotal += $vIbsMun;
            $vIBSTotal += $vIbs;
            $vCBSTotal += $vCbs;

            $ibscbs = $dom->createElement('IBSCBS');
            $this->addEl($dom, $ibscbs, 'CST', $cstIbsCbs);
            $this->addEl($dom, $ibscbs, 'cClassTrib', $cClassTrib);
            $gIbsCbs = $dom->createElement('gIBSCBS');
            $this->addEl($dom, $gIbsCbs, 'vBC', number_format($vBaseItem, 2, '.', ''));

            $gIbsUf = $dom->createElement('gIBSUF');
            $this->addEl($dom, $gIbsUf, 'pIBSUF', number_format($aliqIbsUf, 4, '.', ''));
            $this->addEl($dom, $gIbsUf, 'vIBSUF', number_format($vIbsUf, 2, '.', ''));
            $gIbsCbs->appendChild($gIbsUf);

            $gIbsMun = $dom->createElement('gIBSMun');
            $this->addEl($dom, $gIbsMun, 'pIBSMun', number_format($aliqIbsMun, 4, '.', ''));
            $this->addEl($dom, $gIbsMun, 'vIBSMun', number_format($vIbsMun, 2, '.', ''));
            $gIbsCbs->appendChild($gIbsMun);

            $gCbs = $dom->createElement('gCBS');
            $this->addEl($dom, $gCbs, 'pCBS', number_format($aliqCbs, 4, '.', ''));
            $this->addEl($dom, $gCbs, 'vCBS', number_format($vCbs, 2, '.', ''));
            $gIbsCbs->appendChild($gCbs);

            $ibscbs->appendChild($gIbsCbs);
            $imposto->appendChild($ibscbs);

            $det->appendChild($imposto);
            $infNFe->appendChild($det);
        }

        $vNFTotal = max(0.0, round($vProdTotal - $vDescTotal + $vFreteTotal, 2));

        // 5. <total>
        $total = $dom->createElement('total');
        $icmsTot = $dom->createElement('ICMSTot');
        $this->addEl($dom, $icmsTot, 'vBC', number_format($vBCTotal, 2, '.', ''));
        $this->addEl($dom, $icmsTot, 'vICMS', number_format($vICMSTotal, 2, '.', ''));
        $this->addEl($dom, $icmsTot, 'vICMSDeson', '0.00');
        $this->addEl($dom, $icmsTot, 'vFCP', '0.00');
        $this->addEl($dom, $icmsTot, 'vBCST', '0.00');
        $this->addEl($dom, $icmsTot, 'vST', '0.00');
        $this->addEl($dom, $icmsTot, 'vFCPST', '0.00');
        $this->addEl($dom, $icmsTot, 'vFCPSTRet', '0.00');
        $this->addEl($dom, $icmsTot, 'vProd', number_format($vProdTotal, 2, '.', ''));
        $this->addEl($dom, $icmsTot, 'vFrete', number_format($vFreteTotal, 2, '.', ''));
        $this->addEl($dom, $icmsTot, 'vSeg', '0.00');
        $this->addEl($dom, $icmsTot, 'vDesc', number_format($vDescTotal, 2, '.', ''));
        $this->addEl($dom, $icmsTot, 'vII', '0.00');
        $this->addEl($dom, $icmsTot, 'vIPI', '0.00');
        $this->addEl($dom, $icmsTot, 'vIPIDevol', '0.00');
        $this->addEl($dom, $icmsTot, 'vPIS', number_format($vPISTotal, 2, '.', ''));
        $this->addEl($dom, $icmsTot, 'vCOFINS', number_format($vCOFINSTotal, 2, '.', ''));
        $this->addEl($dom, $icmsTot, 'vOutro', '0.00');
        $this->addEl($dom, $icmsTot, 'vNF', number_format($vNFTotal, 2, '.', ''));
        $total->appendChild($icmsTot);

        if ($vISTotal > 0) {
            $isTot = $dom->createElement('ISTot');
            $this->addEl($dom, $isTot, 'vIS', number_format($vISTotal, 2, '.', ''));
            $total->appendChild($isTot);
        }

        $ibsCbsTot = $dom->createElement('IBSCBSTot');
        $this->addEl($dom, $ibsCbsTot, 'vBCIBSCBS', number_format($vBCIBSCBSTotal, 2, '.', ''));
        $gIbsTot = $dom->createElement('gIBS');
        $gIbsUfTot = $dom->createElement('gIBSUF');
        $this->addEl($dom, $gIbsUfTot, 'vIBSUF', number_format($vIBSUFTotal, 2, '.', ''));
        $gIbsTot->appendChild($gIbsUfTot);
        $gIbsMunTot = $dom->createElement('gIBSMun');
        $this->addEl($dom, $gIbsMunTot, 'vIBSMun', number_format($vIBSMunTotal, 2, '.', ''));
        $gIbsTot->appendChild($gIbsMunTot);
        $this->addEl($dom, $gIbsTot, 'vIBS', number_format($vIBSTotal, 2, '.', ''));
        $ibsCbsTot->appendChild($gIbsTot);
        $gCbsTot = $dom->createElement('gCBS');
        $this->addEl($dom, $gCbsTot, 'vCBS', number_format($vCBSTotal, 2, '.', ''));
        $ibsCbsTot->appendChild($gCbsTot);
        $total->appendChild($ibsCbsTot);

        $infNFe->appendChild($total);

        // 6. <transp>
        $transp = $dom->createElement('transp');
        $this->addEl($dom, $transp, 'modFrete', $vFreteTotal > 0 ? '0' : '9');
        $infNFe->appendChild($transp);

        // 7. <pag>
        $pag = $dom->createElement('pag');
        $detPag = $dom->createElement('detPag');
        $this->addEl($dom, $detPag, 'indPag', '0');
        $this->addEl($dom, $detPag, 'tPag', str_pad((string) ($nota['forma_pagamento'] ?? '01'), 2, '0', STR_PAD_LEFT));
        $this->addEl($dom, $detPag, 'vPag', number_format($vNFTotal, 2, '.', ''));
        $pag->appendChild($detPag);
        $infNFe->appendChild($pag);

        // 8. <infAdic>
        if (!empty($nota['informacoes_complementares'])) {
            $infAdic = $dom->createElement('infAdic');
            $this->addEl($dom, $infAdic, 'infCpl', Validator::sanitizeText((string) $nota['informacoes_complementares'], 2000));
            $infNFe->appendChild($infAdic);
        }

        // 9. <infNFeSupl> para NFC-e (modelo 65) com QR Code 2.0 SEFAZ-TO
        $qrCodeUrl = null;
        if ($modelo === '65') {
            $ep = $this->sefazConfig['endpoints']['65'][$ambiente];
            $idCsc = (string) ((int) ($emitente['id_csc'] ?? 1));
            $csc = (string) ($emitente['csc'] ?? 'SEFAZ-TO-HOMOLOGACAO-CSC-EXEMPLO');
            $paramsSemHash = sprintf('%s|2|%s|%s', $chave, $ambiente, $idCsc);
            $hashQr = strtoupper(sha1($paramsSemHash . $csc));
            $qrCodeUrl = $ep['urlQRCode'] . '?p=' . $paramsSemHash . '|' . $hashQr;

            $supl = $dom->createElement('infNFeSupl');
            $qrEl = $dom->createElement('qrCode');
            $qrEl->appendChild($dom->createCDATASection($qrCodeUrl));
            $supl->appendChild($qrEl);
            $this->addEl($dom, $supl, 'urlChave', $ep['urlChave']);
            $nfe->appendChild($supl);
        }

        return [
            'xml' => $dom->saveXML() ?: throw new RuntimeException('Erro ao gerar XML da NF-e.'),
            'chave' => $chave,
            'cnf' => $chaveData['cnf'],
            'dv' => $chaveData['dv'],
            'qrcode_url' => $qrCodeUrl,
            'totais' => [
                'valor_produtos' => round($vProdTotal, 2),
                'valor_desconto' => round($vDescTotal, 2),
                'valor_frete' => round($vFreteTotal, 2),
                'valor_icms' => round($vICMSTotal, 2),
                'valor_pis' => round($vPISTotal, 2),
                'valor_cofins' => round($vCOFINSTotal, 2),
                'valor_ibs' => round($vIBSTotal, 2),
                'valor_cbs' => round($vCBSTotal, 2),
                'valor_is' => round($vISTotal, 2),
                'valor_total' => round($vNFTotal, 2),
            ],
        ];
    }

    private function appendIcmsSimples(DOMDocument $dom, DOMElement $icms, string $orig, string $csosn): void
    {
        if (in_array($csosn, ['102', '103', '300', '400'], true)) {
            $tag = $dom->createElement('ICMSSN102');
            $this->addEl($dom, $tag, 'orig', $orig);
            $this->addEl($dom, $tag, 'CSOSN', $csosn);
            $icms->appendChild($tag);
            return;
        }
        if ($csosn === '500') {
            $tag = $dom->createElement('ICMSSN500');
            $this->addEl($dom, $tag, 'orig', $orig);
            $this->addEl($dom, $tag, 'CSOSN', '500');
            $icms->appendChild($tag);
            return;
        }
        $tag = $dom->createElement('ICMSSN' . ($csosn === '101' ? '101' : '900'));
        $this->addEl($dom, $tag, 'orig', $orig);
        $this->addEl($dom, $tag, 'CSOSN', $csosn === '101' ? '101' : '900');
        if ($csosn === '101') {
            $this->addEl($dom, $tag, 'pCredSN', '0.00');
            $this->addEl($dom, $tag, 'vCredICMSSN', '0.00');
        }
        $icms->appendChild($tag);
    }

    private function appendIcmsNormal(DOMDocument $dom, DOMElement $icms, string $orig, string $cst, float $vBase, float $aliq): array
    {
        if ($cst === '00') {
            $vIcms = round($vBase * ($aliq / 100), 2);
            $tag = $dom->createElement('ICMS00');
            $this->addEl($dom, $tag, 'orig', $orig);
            $this->addEl($dom, $tag, 'CST', '00');
            $this->addEl($dom, $tag, 'modBC', '3');
            $this->addEl($dom, $tag, 'vBC', number_format($vBase, 2, '.', ''));
            $this->addEl($dom, $tag, 'pICMS', number_format($aliq, 2, '.', ''));
            $this->addEl($dom, $tag, 'vICMS', number_format($vIcms, 2, '.', ''));
            $icms->appendChild($tag);
            return [$vBase, $vIcms];
        }
        $tagName = in_array($cst, ['40', '41', '50'], true) ? 'ICMS40' : 'ICMS60';
        $tag = $dom->createElement($tagName);
        $this->addEl($dom, $tag, 'orig', $orig);
        $this->addEl($dom, $tag, 'CST', $tagName === 'ICMS40' ? $cst : '60');
        $icms->appendChild($tag);
        return [0.0, 0.0];
    }

    private function appendPis(DOMDocument $dom, DOMElement $pis, string $cst, float $vBase, float $aliq): float
    {
        if (in_array($cst, ['01', '02'], true)) {
            $vPis = round($vBase * ($aliq / 100), 2);
            $tag = $dom->createElement('PISAliq');
            $this->addEl($dom, $tag, 'CST', $cst);
            $this->addEl($dom, $tag, 'vBC', number_format($vBase, 2, '.', ''));
            $this->addEl($dom, $tag, 'pPIS', number_format($aliq, 2, '.', ''));
            $this->addEl($dom, $tag, 'vPIS', number_format($vPis, 2, '.', ''));
            $pis->appendChild($tag);
            return $vPis;
        }
        if (in_array($cst, ['04', '05', '06', '07', '08', '09'], true)) {
            $tag = $dom->createElement('PISNT');
            $this->addEl($dom, $tag, 'CST', $cst);
            $pis->appendChild($tag);
            return 0.0;
        }
        $tag = $dom->createElement('PISOutr');
        $this->addEl($dom, $tag, 'CST', $cst);
        $this->addEl($dom, $tag, 'vBC', '0.00');
        $this->addEl($dom, $tag, 'pPIS', '0.00');
        $this->addEl($dom, $tag, 'vPIS', '0.00');
        $pis->appendChild($tag);
        return 0.0;
    }

    private function appendCofins(DOMDocument $dom, DOMElement $cofins, string $cst, float $vBase, float $aliq): float
    {
        if (in_array($cst, ['01', '02'], true)) {
            $vCofins = round($vBase * ($aliq / 100), 2);
            $tag = $dom->createElement('COFINSAliq');
            $this->addEl($dom, $tag, 'CST', $cst);
            $this->addEl($dom, $tag, 'vBC', number_format($vBase, 2, '.', ''));
            $this->addEl($dom, $tag, 'pCOFINS', number_format($aliq, 2, '.', ''));
            $this->addEl($dom, $tag, 'vCOFINS', number_format($vCofins, 2, '.', ''));
            $cofins->appendChild($tag);
            return $vCofins;
        }
        if (in_array($cst, ['04', '05', '06', '07', '08', '09'], true)) {
            $tag = $dom->createElement('COFINSNT');
            $this->addEl($dom, $tag, 'CST', $cst);
            $cofins->appendChild($tag);
            return 0.0;
        }
        $tag = $dom->createElement('COFINSOutr');
        $this->addEl($dom, $tag, 'CST', $cst);
        $this->addEl($dom, $tag, 'vBC', '0.00');
        $this->addEl($dom, $tag, 'pCOFINS', '0.00');
        $this->addEl($dom, $tag, 'vCOFINS', '0.00');
        $cofins->appendChild($tag);
        return 0.0;
    }

    private function addEl(DOMDocument $dom, DOMElement $parent, string $name, string $value): DOMElement
    {
        $el = $dom->createElement($name);
        $el->appendChild($dom->createTextNode($value));
        $parent->appendChild($el);
        return $el;
    }
}
