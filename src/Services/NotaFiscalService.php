<?php

declare(strict_types=1);

namespace NotaFiscal\Services;

use NotaFiscal\Core\Crypto;
use NotaFiscal\Core\Validator;
use NotaFiscal\Sefaz\Certificate;
use NotaFiscal\Sefaz\NfeBuilder;
use NotaFiscal\Sefaz\SefazClient;
use NotaFiscal\Sefaz\XmlSigner;
use NotaFiscal\Sefaz\XmlValidator;
use PDO;
use RuntimeException;

class NotaFiscalService
{
    private const NFE_NS = 'http://www.portalfiscal.inf.br/nfe';
    private ?int $emitenteId = null;

    public function __construct(
        private PDO $pdo,
        private array $config,
        private array $sefazConfig
    ) {
    }

    public function setEmitenteId(int $emitenteId): void
    {
        $this->emitenteId = $emitenteId;
    }

    public function getEmitenteId(): ?int
    {
        return $this->emitenteId;
    }

    public function getEmitente(): array
    {
        if ($this->emitenteId !== null) {
            $stmt = $this->pdo->prepare('SELECT * FROM emitentes WHERE id = ? LIMIT 1');
            $stmt->execute([$this->emitenteId]);
            $row = $stmt->fetch();
        } else {
            $row = $this->pdo->query('SELECT * FROM emitentes ORDER BY id ASC LIMIT 1')->fetch();
        }
        if (!$row) {
            throw new RuntimeException('Nenhum emitente configurado no banco de dados.');
        }
        return $row;
    }

    public function loadCertificate(array $emitente): ?Certificate
    {
        if ((int) ($emitente['modo_simulacao'] ?? 1) === 1) {
            return Certificate::createEphemeralTest((string) $emitente['razao_social']);
        }
        $file = (string) ($emitente['certificado_arquivo'] ?? '');
        if ($file === '') {
            return null;
        }
        $path = $this->config['paths']['certs'] . DIRECTORY_SEPARATOR . basename($file);
        $senha = Crypto::decrypt(isset($emitente['certificado_senha']) ? (string) $emitente['certificado_senha'] : null);
        return Certificate::fromPfxFile($path, $senha);
    }

    public function statusServico(string $modelo = '55'): array
    {
        $emitente = $this->getEmitente();
        $cert = $this->loadCertificate($emitente);
        $client = new SefazClient($this->sefazConfig);
        $res = $client->statusServico($emitente, $modelo, $cert);

        $this->log(null, 'NFeStatusServico4', (int) $emitente['ambiente'], $res);
        return $res;
    }

    public function emitirDaVenda(int $vendaId, string $modelo = '55', ?string $natOp = null, ?string $infCpl = null): array
    {
        $emitente = $this->getEmitente();
        $eid = (int) $emitente['id'];
        $stmtVenda = $this->pdo->prepare('SELECT * FROM vendas WHERE id = ? AND emitente_id = ?');
        $stmtVenda->execute([$vendaId, $eid]);
        $venda = $stmtVenda->fetch();
        if (!$venda) {
            throw new RuntimeException('Venda não encontrada.');
        }

        $stmtItens = $this->pdo->prepare(
            'SELECT vi.*, p.codigo, p.ean, p.descricao, p.ncm, p.cest, p.cfop_padrao, p.cfop_interestadual,
                    p.unidade, p.origem, p.csosn, p.cst_icms, p.aliq_icms, p.cst_pis, p.aliq_pis,
                    p.cst_cofins, p.aliq_cofins, p.cst_ibscbs, p.cclasstrib, p.aliq_ibs_uf, p.aliq_ibs_mun,
                    p.aliq_cbs, p.aliq_is
             FROM venda_itens vi
             INNER JOIN produtos p ON p.id = vi.produto_id
             WHERE vi.venda_id = ?'
        );
        $stmtItens->execute([$vendaId]);
        $vendaItens = $stmtItens->fetchAll();
        if (empty($vendaItens)) {
            throw new RuntimeException('A venda não possui itens.');
        }

        $cliente = null;
        if (!empty($venda['cliente_id'])) {
            $stmtCli = $this->pdo->prepare('SELECT * FROM clientes WHERE id = ? AND emitente_id = ?');
            $stmtCli->execute([$venda['cliente_id'], $eid]);
            $cliente = $stmtCli->fetch() ?: null;
        }
        if ($modelo === '55' && $cliente === null) {
            throw new RuntimeException('NF-e (modelo 55) exige destinatário (cliente) vinculado à venda.');
        }

        $ambiente = (int) $emitente['ambiente'];
        $crt = (int) $emitente['crt'];
        $serieCol = $modelo === '65' ? 'serie_nfce' : 'serie_nfe';
        $numCol = $modelo === '65' ? 'ultimo_numero_nfce' : 'ultimo_numero_nfe';

        $serie = (int) $emitente[$serieCol];
        $numero = (int) $emitente[$numCol] + 1;

        $ufEmit = strtoupper((string) $emitente['uf']);
        $ufDest = $cliente ? strtoupper((string) $cliente['uf']) : $ufEmit;
        $interestadual = ($modelo === '55' && $ufDest !== $ufEmit);

        $itensNf = [];
        foreach ($vendaItens as $idx => $vi) {
            $cfop = $interestadual ? (string) $vi['cfop_interestadual'] : (string) $vi['cfop_padrao'];
            $vTotal = round((float) $vi['quantidade'] * (float) $vi['valor_unitario'], 2);
            $itensNf[] = [
                'produto_id' => (int) $vi['produto_id'],
                'n_item' => $idx + 1,
                'codigo' => $vi['codigo'],
                'ean' => $vi['ean'] ?: 'SEM GTIN',
                'descricao' => $vi['descricao'],
                'ncm' => $vi['ncm'],
                'cest' => $vi['cest'],
                'cfop' => $cfop,
                'unidade' => $vi['unidade'],
                'quantidade' => (float) $vi['quantidade'],
                'valor_unitario' => (float) $vi['valor_unitario'],
                'valor_total' => $vTotal,
                'valor_desconto' => (float) $vi['desconto'],
                'origem' => (int) $vi['origem'],
                'csosn_cst' => $crt === 1 ? $vi['csosn'] : $vi['cst_icms'],
                'aliq_icms' => (float) $vi['aliq_icms'],
                'cst_pis' => $vi['cst_pis'],
                'aliq_pis' => (float) $vi['aliq_pis'],
                'cst_cofins' => $vi['cst_cofins'],
                'aliq_cofins' => (float) $vi['aliq_cofins'],
                'cst_ibscbs' => $vi['cst_ibscbs'] ?? '000',
                'cclasstrib' => $vi['cclasstrib'] ?? '000001',
                'aliq_ibs_uf' => (float) ($vi['aliq_ibs_uf'] ?? 0.10),
                'aliq_ibs_mun' => (float) ($vi['aliq_ibs_mun'] ?? 0.00),
                'aliq_cbs' => (float) ($vi['aliq_cbs'] ?? 0.90),
                'aliq_is' => (float) ($vi['aliq_is'] ?? 0.00),
            ];
        }

        $notaData = [
            'modelo' => $modelo,
            'serie' => $serie,
            'numero' => $numero,
            'natureza_operacao' => $natOp ?: 'VENDA DE MERCADORIA',
            'tipo_operacao' => 1,
            'finalidade' => 1,
            'indicador_presenca' => 1,
            'forma_pagamento' => $venda['forma_pagamento'] ?: '01',
            'ambiente' => $ambiente,
            'data_emissao' => date('Y-m-d H:i:s'),
            'valor_frete' => (float) $venda['frete'],
            'informacoes_complementares' => $infCpl ?: ($venda['observacoes'] ?? ''),
        ];

        $builder = new NfeBuilder($this->sefazConfig);
        $built = $builder->build($emitente, $cliente, $notaData, $itensNf);

        $cert = $this->loadCertificate($emitente);
        if ($cert === null) {
            throw new RuntimeException('Envie o certificado digital A1 (.pfx) ou ative o Simulador Local.');
        }

        $xmlAssinado = XmlSigner::sign($built['xml'], 'infNFe', $cert, 'NFe');
        $digest = XmlSigner::extractDigestValue($xmlAssinado);

        $client = new SefazClient($this->sefazConfig);
        $sefazRes = $client->autorizar($emitente, $modelo, $xmlAssinado, $cert);

        $autorizada = ($sefazRes['cstat'] ?? '') === '100';
        $status = $autorizada ? 'autorizada' : 'rejeitada';
        $subdir = $modelo === '65' ? 'nfce' : 'nfe';
        $xmlAutorizado = null;
        if ($autorizada && !empty($sefazRes['prot_nfe_xml'])) {
            $xmlAutorizado = SefazClient::montarNfeProc($xmlAssinado, $sefazRes['prot_nfe_xml']);
            $this->saveXmlFile($built['chave'], $xmlAutorizado, $subdir);
        } else {
            $this->saveXmlFile($built['chave'] . '_assinado', $xmlAssinado, $subdir);
        }

        $this->pdo->beginTransaction();
        try {
            $stmtNf = $this->pdo->prepare(
                'INSERT INTO notas_fiscais (
                    venda_id, emitente_id, cliente_id, modelo, serie, numero, chave_acesso, cnf, dv,
                    natureza_operacao, tipo_operacao, finalidade, indicador_presenca, forma_pagamento,
                    ambiente, status, protocolo, recibo, digest_value, cstat, xmotivo,
                    data_emissao, data_autorizacao, valor_produtos, valor_desconto, valor_frete,
                    valor_icms, valor_pis, valor_cofins, valor_ibs, valor_cbs, valor_is, valor_total, informacoes_complementares,
                    xml_gerado, xml_assinado, xml_autorizado, qrcode_url
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmtNf->execute([
                $vendaId, $emitente['id'], $cliente['id'] ?? null, $modelo, $serie, $numero,
                $built['chave'], $built['cnf'], $built['dv'], $notaData['natureza_operacao'],
                1, 1, 1, $notaData['forma_pagamento'], $ambiente, $status,
                $sefazRes['protocolo'] ?? null, $sefazRes['recibo'] ?? null, $digest,
                $sefazRes['cstat'] ?? null, $sefazRes['xmotivo'] ?? null,
                $notaData['data_emissao'], $autorizada ? date('Y-m-d H:i:s') : null,
                $built['totais']['valor_produtos'], $built['totais']['valor_desconto'], $built['totais']['valor_frete'],
                $built['totais']['valor_icms'], $built['totais']['valor_pis'], $built['totais']['valor_cofins'],
                $built['totais']['valor_ibs'], $built['totais']['valor_cbs'], $built['totais']['valor_is'],
                $built['totais']['valor_total'], $notaData['informacoes_complementares'],
                $built['xml'], $xmlAssinado, $xmlAutorizado, $built['qrcode_url'],
            ]);
            $nfId = (int) $this->pdo->lastInsertId();

            $stmtItem = $this->pdo->prepare(
                'INSERT INTO nota_fiscal_itens (
                    nota_fiscal_id, produto_id, n_item, codigo, ean, descricao, ncm, cest, cfop,
                    unidade, quantidade, valor_unitario, valor_total, valor_desconto, origem,
                    csosn_cst, base_icms, aliq_icms, valor_icms, cst_pis, aliq_pis, valor_pis,
                    cst_cofins, aliq_cofins, valor_cofins,
                    cst_ibscbs, cclasstrib, aliq_ibs_uf, aliq_ibs_mun, valor_ibs, aliq_cbs, valor_cbs, aliq_is, valor_is
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            foreach ($itensNf as $it) {
                $vBase = max(0.0, round($it['valor_total'] - $it['valor_desconto'], 2));
                $vIcms = ($crt !== 1 && $it['csosn_cst'] === '00') ? round($vBase * ($it['aliq_icms'] / 100), 2) : 0.0;
                $vPis = in_array($it['cst_pis'], ['01', '02'], true) ? round($vBase * ($it['aliq_pis'] / 100), 2) : 0.0;
                $vCofins = in_array($it['cst_cofins'], ['01', '02'], true) ? round($vBase * ($it['aliq_cofins'] / 100), 2) : 0.0;
                $vIbs = round($vBase * (($it['aliq_ibs_uf'] + $it['aliq_ibs_mun']) / 100), 2);
                $vCbs = round($vBase * ($it['aliq_cbs'] / 100), 2);
                $vIs = round($vBase * ($it['aliq_is'] / 100), 2);

                $stmtItem->execute([
                    $nfId, $it['produto_id'], $it['n_item'], $it['codigo'], $it['ean'],
                    $it['descricao'], $it['ncm'], $it['cest'], $it['cfop'], $it['unidade'],
                    $it['quantidade'], $it['valor_unitario'], $it['valor_total'], $it['valor_desconto'],
                    $it['origem'], $it['csosn_cst'], $vIcms > 0 ? $vBase : 0.0, $it['aliq_icms'], $vIcms,
                    $it['cst_pis'], $it['aliq_pis'], $vPis, $it['cst_cofins'], $it['aliq_cofins'], $vCofins,
                    $it['cst_ibscbs'], $it['cclasstrib'], $it['aliq_ibs_uf'], $it['aliq_ibs_mun'], $vIbs,
                    $it['aliq_cbs'], $vCbs, $it['aliq_is'], $vIs,
                ]);
            }

            // Atualiza numeração sequencial do emitente

        $this->pdo->prepare("UPDATE emitentes SET {$numCol} = ? WHERE id = ?")->execute([$numero, $emitente['id']]);
            if ($autorizada) {

        $this->pdo->prepare("UPDATE vendas SET status = 'faturada' WHERE id = ?")->execute([$vendaId]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->log($nfId, 'NFeAutorizacao4', $ambiente, $sefazRes);

        return [
            'id' => $nfId,
            'chave' => $built['chave'],
            'numero' => $numero,
            'serie' => $serie,
            'modelo' => $modelo,
            'status' => $status,
            'cstat' => $sefazRes['cstat'] ?? null,
            'xmotivo' => $sefazRes['xmotivo'] ?? null,
            'protocolo' => $sefazRes['protocolo'] ?? null,
        ];
    }

    /**
     * Etapa 1 (estilo Hotline): Gera uma PRÉVIA (rascunho) da NF-e / NFC-e a partir de uma venda,
     * sem consumir numeração oficial nem transmitir para a SEFAZ-TO.
     */
    public function gerarPreviaDaVenda(int $vendaId, string $modelo = '55', ?string $natOp = null, ?string $infCpl = null): array
    {
        $ctx = $this->prepararDadosDaVenda($vendaId, $modelo, $natOp, $infCpl);
        $validacoes = $this->validarDadosPrevia($modelo, $ctx['emitente'], $ctx['cliente'], $ctx['itensNf']);

        $builder = new NfeBuilder($this->sefazConfig);
        $built = $builder->build($ctx['emitente'], $ctx['cliente'], $ctx['notaData'], $ctx['itensNf']);

        $emitente = $ctx['emitente'];
        $cliente = $ctx['cliente'];
        $notaData = $ctx['notaData'];
        $itensNf = $ctx['itensNf'];
        $crt = (int) $emitente['crt'];
        $ambiente = (int) $emitente['ambiente'];
        $serie = (int) $notaData['serie'];
        $numeroPrevisto = (int) $notaData['numero'];

        // Se já existe rascunho para a mesma venda + modelo, remove para manter apenas a prévia atual
        $this->pdo->beginTransaction();
        try {
            $stOld = $this->pdo->prepare("SELECT id FROM notas_fiscais WHERE venda_id = ? AND modelo = ? AND status = 'rascunho'");
            $stOld->execute([$vendaId, $modelo]);
            foreach ($stOld->fetchAll(\PDO::FETCH_COLUMN) as $oldId) {
                $this->pdo->prepare('DELETE FROM notas_fiscais WHERE id = ?')->execute([(int) $oldId]);
            }

            $xmotivo = empty($validacoes['erros'])
                ? 'PREVIA - Validada localmente, aguardando transmissao'
                : 'PREVIA COM PENDENCIAS (' . count($validacoes['erros']) . ')';

            $this->pdo->prepare(
                'INSERT INTO notas_fiscais (
                    venda_id, emitente_id, cliente_id, modelo, serie, numero, chave_acesso, cnf, dv,
                    natureza_operacao, tipo_operacao, finalidade, indicador_presenca, forma_pagamento,
                    ambiente, status, protocolo, recibo, digest_value, cstat, xmotivo,
                    data_emissao, data_autorizacao, valor_produtos, valor_desconto, valor_frete,
                    valor_icms, valor_pis, valor_cofins, valor_ibs, valor_cbs, valor_is, valor_total,
                    informacoes_complementares, xml_gerado, qrcode_url
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'rascunho\',NULL,NULL,NULL,\'000\',?,?,NULL,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $vendaId, $emitente['id'], $cliente['id'] ?? null, $modelo, $serie, $numeroPrevisto,
                $built['chave'], $built['cnf'], $built['dv'], $notaData['natureza_operacao'],
                1, 1, 1, $notaData['forma_pagamento'], $ambiente,
                $xmotivo,
                $notaData['data_emissao'],
                $built['totais']['valor_produtos'], $built['totais']['valor_desconto'], $built['totais']['valor_frete'],
                $built['totais']['valor_icms'], $built['totais']['valor_pis'], $built['totais']['valor_cofins'],
                $built['totais']['valor_ibs'], $built['totais']['valor_cbs'], $built['totais']['valor_is'],
                $built['totais']['valor_total'], $notaData['informacoes_complementares'],
                $built['xml'], $built['qrcode_url'],
            ]);
            $nfId = (int) $this->pdo->lastInsertId();

            $this->inserirItensNota($nfId, $crt, $itensNf);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return [
            'id' => $nfId,
            'venda_id' => $vendaId,
            'chave' => $built['chave'],
            'numero_previsto' => $numeroPrevisto,
            'serie' => $serie,
            'modelo' => $modelo,
            'status' => 'rascunho',
            'totais' => $built['totais'],
            'validacoes' => $validacoes,
        ];
    }

    /**
     * Etapa 2 (estilo Hotline): Valida, numera definitivamente, assina e transmite uma PRÉVIA para a SEFAZ-TO.
     */
    public function transmitirPrevia(int $nfId): array
    {
        $nf = $this->getNotaById($nfId);
        if ($nf['status'] !== 'rascunho') {
            throw new RuntimeException('Apenas notas em status de rascunho/prévia podem ser transmitidas.');
        }

        $modelo = (string) $nf['modelo'];
        $vendaId = $nf['venda_id'] ? (int) $nf['venda_id'] : null;

        $emitente = $this->getEmitente();
        $cliente = !empty($nf['cliente_id'])
            ? ($this->pdo->query('SELECT * FROM clientes WHERE id = ' . (int) $nf['cliente_id'])->fetch() ?: null)
            : null;

        $stIt = $this->pdo->prepare('SELECT * FROM nota_fiscal_itens WHERE nota_fiscal_id = ? ORDER BY n_item');
        $stIt->execute([$nfId]);
        $itensNf = $stIt->fetchAll();

        $validacoes = $this->validarDadosPrevia($modelo, $emitente, $cliente, $itensNf);
        if (!empty($validacoes['erros'])) {
            throw new RuntimeException('Corrija as pendências antes de transmitir: ' . implode(' | ', $validacoes['erros']));
        }

        $ambiente = (int) $emitente['ambiente'];
        $serieCol = $modelo === '65' ? 'serie_nfce' : 'serie_nfe';
        $numCol = $modelo === '65' ? 'ultimo_numero_nfce' : 'ultimo_numero_nfe';
        $serie = (int) $emitente[$serieCol];
        $numeroDefinitivo = (int) $emitente[$numCol] + 1;

        $notaData = [
            'modelo' => $modelo,
            'serie' => $serie,
            'numero' => $numeroDefinitivo,
            'natureza_operacao' => $nf['natureza_operacao'],
            'tipo_operacao' => (int) $nf['tipo_operacao'],
            'finalidade' => (int) $nf['finalidade'],
            'indicador_presenca' => (int) $nf['indicador_presenca'],
            'forma_pagamento' => $nf['forma_pagamento'] ?: '01',
            'ambiente' => $ambiente,
            'data_emissao' => date('Y-m-d H:i:s'),
            'valor_frete' => (float) $nf['valor_frete'],
            'informacoes_complementares' => $nf['informacoes_complementares'] ?? '',
        ];

        $builder = new NfeBuilder($this->sefazConfig);
        $built = $builder->build($emitente, $cliente, $notaData, $itensNf);

        $cert = $this->loadCertificate($emitente);
        if ($cert === null) {
            throw new RuntimeException('Envie o certificado digital A1 (.pfx) ou ative o Simulador Local.');
        }

        $xmlAssinado = XmlSigner::sign($built['xml'], 'infNFe', $cert, 'NFe');
        $digest = XmlSigner::extractDigestValue($xmlAssinado);

        $client = new SefazClient($this->sefazConfig);
        $sefazRes = $client->autorizar($emitente, $modelo, $xmlAssinado, $cert);

        $autorizada = ($sefazRes['cstat'] ?? '') === '100';
        $status = $autorizada ? 'autorizada' : 'rejeitada';
        $subdir = $modelo === '65' ? 'nfce' : 'nfe';
        $xmlAutorizado = null;
        if ($autorizada && !empty($sefazRes['prot_nfe_xml'])) {
            $xmlAutorizado = SefazClient::montarNfeProc($xmlAssinado, $sefazRes['prot_nfe_xml']);
            $this->saveXmlFile($built['chave'], $xmlAutorizado, $subdir);
        } else {
            $this->saveXmlFile($built['chave'] . '_assinado', $xmlAssinado, $subdir);
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'UPDATE notas_fiscais SET
                    serie = ?, numero = ?, chave_acesso = ?, cnf = ?, dv = ?,
                    ambiente = ?, status = ?, protocolo = ?, recibo = ?, digest_value = ?,
                    cstat = ?, xmotivo = ?, data_emissao = ?, data_autorizacao = ?,
                    valor_produtos = ?, valor_desconto = ?, valor_frete = ?,
                    valor_icms = ?, valor_pis = ?, valor_cofins = ?,
                    valor_ibs = ?, valor_cbs = ?, valor_is = ?, valor_total = ?,
                    xml_gerado = ?, xml_assinado = ?, xml_autorizado = ?, qrcode_url = ?
                 WHERE id = ?'
            )->execute([
                $serie, $numeroDefinitivo, $built['chave'], $built['cnf'], $built['dv'],
                $ambiente, $status, $sefazRes['protocolo'] ?? null, $sefazRes['recibo'] ?? null, $digest,
                $sefazRes['cstat'] ?? null, $sefazRes['xmotivo'] ?? null, $notaData['data_emissao'],
                $autorizada ? date('Y-m-d H:i:s') : null,
                $built['totais']['valor_produtos'], $built['totais']['valor_desconto'], $built['totais']['valor_frete'],
                $built['totais']['valor_icms'], $built['totais']['valor_pis'], $built['totais']['valor_cofins'],
                $built['totais']['valor_ibs'], $built['totais']['valor_cbs'], $built['totais']['valor_is'],
                $built['totais']['valor_total'],
                $built['xml'], $xmlAssinado, $xmlAutorizado, $built['qrcode_url'],
                $nfId,
            ]);

            $this->pdo->prepare("UPDATE emitentes SET {$numCol} = ? WHERE id = ?")->execute([$numeroDefinitivo, $emitente['id']]);
            if ($autorizada && $vendaId) {
                $this->pdo->prepare("UPDATE vendas SET status = 'faturada' WHERE id = ?")->execute([$vendaId]);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        $this->log($nfId, 'NFeAutorizacao4', $ambiente, $sefazRes);

        return [
            'id' => $nfId,
            'chave' => $built['chave'],
            'numero' => $numeroDefinitivo,
            'serie' => $serie,
            'modelo' => $modelo,
            'status' => $status,
            'cstat' => $sefazRes['cstat'] ?? null,
            'xmotivo' => $sefazRes['xmotivo'] ?? null,
            'protocolo' => $sefazRes['protocolo'] ?? null,
        ];
    }

    public function descartarPrevia(int $nfId): void
    {
        $nf = $this->getNotaById($nfId);
        if ($nf['status'] !== 'rascunho') {
            throw new RuntimeException('Somente notas em status de rascunho/prévia podem ser descartadas.');
        }
        $this->pdo->prepare('DELETE FROM notas_fiscais WHERE id = ?')->execute([$nfId]);
    }

    private function prepararDadosDaVenda(int $vendaId, string $modelo, ?string $natOp, ?string $infCpl): array
    {
        $emitente = $this->getEmitente();
        $eid = (int) $emitente['id'];
        $stmtVenda = $this->pdo->prepare('SELECT * FROM vendas WHERE id = ? AND emitente_id = ?');
        $stmtVenda->execute([$vendaId, $eid]);
        $venda = $stmtVenda->fetch();
        if (!$venda) {
            throw new RuntimeException('Venda não encontrada.');
        }

        $stmtItens = $this->pdo->prepare(
            'SELECT vi.*, p.codigo, p.ean, p.descricao, p.ncm, p.cest, p.cfop_padrao, p.cfop_interestadual,
                    p.unidade, p.origem, p.csosn, p.cst_icms, p.aliq_icms, p.cst_pis, p.aliq_pis,
                    p.cst_cofins, p.aliq_cofins, p.cst_ibscbs, p.cclasstrib, p.aliq_ibs_uf, p.aliq_ibs_mun,
                    p.aliq_cbs, p.aliq_is
             FROM venda_itens vi
             INNER JOIN produtos p ON p.id = vi.produto_id
             WHERE vi.venda_id = ?'
        );
        $stmtItens->execute([$vendaId]);
        $vendaItens = $stmtItens->fetchAll();
        if (empty($vendaItens)) {
            throw new RuntimeException('A venda não possui itens.');
        }

        $cliente = null;
        if (!empty($venda['cliente_id'])) {
            $stmtCli = $this->pdo->prepare('SELECT * FROM clientes WHERE id = ? AND emitente_id = ?');
            $stmtCli->execute([$venda['cliente_id'], $eid]);
            $cliente = $stmtCli->fetch() ?: null;
        }
        if ($modelo === '55' && $cliente === null) {
            throw new RuntimeException('NF-e (modelo 55) exige destinatário (cliente) vinculado à venda.');
        }

        $ambiente = (int) $emitente['ambiente'];
        $crt = (int) $emitente['crt'];
        $serieCol = $modelo === '65' ? 'serie_nfce' : 'serie_nfe';
        $numCol = $modelo === '65' ? 'ultimo_numero_nfce' : 'ultimo_numero_nfe';
        $serie = (int) $emitente[$serieCol];
        $numero = (int) $emitente[$numCol] + 1;

        $ufEmit = strtoupper((string) $emitente['uf']);
        $ufDest = $cliente ? strtoupper((string) $cliente['uf']) : $ufEmit;
        $interestadual = ($modelo === '55' && $ufDest !== $ufEmit);

        $itensNf = [];
        foreach ($vendaItens as $idx => $vi) {
            $cfop = $interestadual ? (string) $vi['cfop_interestadual'] : (string) $vi['cfop_padrao'];
            $vTotal = round((float) $vi['quantidade'] * (float) $vi['valor_unitario'], 2);
            $itensNf[] = [
                'produto_id' => (int) $vi['produto_id'],
                'n_item' => $idx + 1,
                'codigo' => $vi['codigo'],
                'ean' => $vi['ean'] ?: 'SEM GTIN',
                'descricao' => $vi['descricao'],
                'ncm' => $vi['ncm'],
                'cest' => $vi['cest'],
                'cfop' => $cfop,
                'unidade' => $vi['unidade'],
                'quantidade' => (float) $vi['quantidade'],
                'valor_unitario' => (float) $vi['valor_unitario'],
                'valor_total' => $vTotal,
                'valor_desconto' => (float) $vi['desconto'],
                'origem' => (int) $vi['origem'],
                'csosn_cst' => $crt === 1 ? $vi['csosn'] : $vi['cst_icms'],
                'aliq_icms' => (float) $vi['aliq_icms'],
                'cst_pis' => $vi['cst_pis'],
                'aliq_pis' => (float) $vi['aliq_pis'],
                'cst_cofins' => $vi['cst_cofins'],
                'aliq_cofins' => (float) $vi['aliq_cofins'],
                'cst_ibscbs' => $vi['cst_ibscbs'] ?? '000',
                'cclasstrib' => $vi['cclasstrib'] ?? '000001',
                'aliq_ibs_uf' => (float) ($vi['aliq_ibs_uf'] ?? 0.10),
                'aliq_ibs_mun' => (float) ($vi['aliq_ibs_mun'] ?? 0.00),
                'aliq_cbs' => (float) ($vi['aliq_cbs'] ?? 0.90),
                'aliq_is' => (float) ($vi['aliq_is'] ?? 0.00),
            ];
        }

        $notaData = [
            'modelo' => $modelo,
            'serie' => $serie,
            'numero' => $numero,
            'natureza_operacao' => $natOp ?: 'VENDA DE MERCADORIA',
            'tipo_operacao' => 1,
            'finalidade' => 1,
            'indicador_presenca' => 1,
            'forma_pagamento' => $venda['forma_pagamento'] ?: '01',
            'ambiente' => $ambiente,
            'data_emissao' => date('Y-m-d H:i:s'),
            'valor_frete' => (float) $venda['frete'],
            'informacoes_complementares' => $infCpl ?: ($venda['observacoes'] ?? ''),
        ];

        return compact('venda', 'emitente', 'cliente', 'itensNf', 'notaData');
    }

    private function validarDadosPrevia(string $modelo, array $emitente, ?array $cliente, array $itens): array
    {
        $erros = [];
        $avisos = [];

        if (strlen(Validator::onlyDigits((string) ($emitente['cnpj'] ?? ''))) !== 14) {
            $erros[] = 'CNPJ do emitente inválido (deve ter 14 dígitos).';
        }
        if (empty(Validator::onlyDigits((string) ($emitente['ie'] ?? '')))) {
            $erros[] = 'Inscrição Estadual (IE) do emitente não informada.';
        }
        if (strlen(Validator::onlyDigits((string) ($emitente['codigo_municipio_ibge'] ?? ''))) !== 7) {
            $erros[] = 'Código IBGE do município do emitente deve ter 7 dígitos.';
        }
        if ((int) ($emitente['modo_simulacao'] ?? 1) === 0 && empty($emitente['certificado_arquivo'])) {
            $erros[] = 'Modo real SEFAZ-TO exige envio do Certificado Digital A1 (.pfx).';
        } elseif ((int) ($emitente['modo_simulacao'] ?? 1) === 1) {
            $avisos[] = 'Emitente está em Simulador Local (troque para Comunicação Real SEFAZ-TO após enviar o certificado A1).';
        }

        if ($modelo === '55') {
            if ($cliente === null) {
                $erros[] = 'NF-e (modelo 55) exige destinatário vinculado.';
            } else {
                $doc = Validator::onlyDigits((string) ($cliente['cpf_cnpj'] ?? ''));
                if (!in_array(strlen($doc), [11, 14], true)) {
                    $erros[] = 'CPF/CNPJ do destinatário inválido.';
                }
                if (strlen(Validator::onlyDigits((string) ($cliente['codigo_municipio_ibge'] ?? ''))) !== 7) {
                    $erros[] = 'Código IBGE do destinatário deve ter 7 dígitos.';
                }
                if (strlen(Validator::onlyDigits((string) ($cliente['cep'] ?? ''))) !== 8) {
                    $erros[] = 'CEP do destinatário inválido (8 dígitos).';
                }
            }
        }

        if (empty($itens)) {
            $erros[] = 'A nota fiscal deve possuir ao menos 1 item.';
        }
        foreach ($itens as $idx => $it) {
            $n = $idx + 1;
            if (strlen(Validator::onlyDigits((string) ($it['ncm'] ?? ''))) !== 8) {
                $erros[] = "Item #{$n} ({$it['codigo']}): NCM deve ter 8 dígitos.";
            }
            if (strlen(Validator::onlyDigits((string) ($it['cfop'] ?? ''))) !== 4) {
                $erros[] = "Item #{$n} ({$it['codigo']}): CFOP deve ter 4 dígitos.";
            }
            if ((float) ($it['quantidade'] ?? 0) <= 0 || (float) ($it['valor_unitario'] ?? 0) <= 0) {
                $erros[] = "Item #{$n} ({$it['codigo']}): quantidade e valor unitário devem ser maiores que zero.";
            }
            if (empty($it['ean']) || strtoupper((string) $it['ean']) === 'SEM GTIN') {
                $avisos[] = "Item #{$n} ({$it['codigo']}): sem código de barras (será enviado como SEM GTIN).";
            }
        }

        return ['ok' => empty($erros), 'erros' => $erros, 'avisos' => $avisos];
    }

    private function inserirItensNota(int $nfId, int $crt, array $itensNf): void
    {
        $stmtItem = $this->pdo->prepare(
            'INSERT INTO nota_fiscal_itens (
                nota_fiscal_id, produto_id, n_item, codigo, ean, descricao, ncm, cest, cfop,
                unidade, quantidade, valor_unitario, valor_total, valor_desconto, origem,
                csosn_cst, base_icms, aliq_icms, valor_icms, cst_pis, aliq_pis, valor_pis,
                cst_cofins, aliq_cofins, valor_cofins,
                cst_ibscbs, cclasstrib, aliq_ibs_uf, aliq_ibs_mun, valor_ibs, aliq_cbs, valor_cbs, aliq_is, valor_is
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        foreach ($itensNf as $it) {
            $vBase = max(0.0, round($it['valor_total'] - $it['valor_desconto'], 2));
            $vIcms = ($crt !== 1 && $it['csosn_cst'] === '00') ? round($vBase * ($it['aliq_icms'] / 100), 2) : 0.0;
            $vPis = in_array($it['cst_pis'], ['01', '02'], true) ? round($vBase * ($it['aliq_pis'] / 100), 2) : 0.0;
            $vCofins = in_array($it['cst_cofins'], ['01', '02'], true) ? round($vBase * ($it['aliq_cofins'] / 100), 2) : 0.0;
            $vIbs = round($vBase * (($it['aliq_ibs_uf'] + $it['aliq_ibs_mun']) / 100), 2);
            $vCbs = round($vBase * ($it['aliq_cbs'] / 100), 2);
            $vIs = round($vBase * ($it['aliq_is'] / 100), 2);

            $stmtItem->execute([
                $nfId, $it['produto_id'], $it['n_item'], $it['codigo'], $it['ean'],
                $it['descricao'], $it['ncm'], $it['cest'], $it['cfop'], $it['unidade'],
                $it['quantidade'], $it['valor_unitario'], $it['valor_total'], $it['valor_desconto'],
                $it['origem'], $it['csosn_cst'], $vIcms > 0 ? $vBase : 0.0, $it['aliq_icms'], $vIcms,
                $it['cst_pis'], $it['aliq_pis'], $vPis, $it['cst_cofins'], $it['aliq_cofins'], $vCofins,
                $it['cst_ibscbs'], $it['cclasstrib'], $it['aliq_ibs_uf'], $it['aliq_ibs_mun'], $vIbs,
                $it['aliq_cbs'], $vCbs, $it['aliq_is'], $vIs,
            ]);
        }
    }

    public function cancelar(int $nfId, string $justificativa): array
    {
        $justificativa = Validator::sanitizeText($justificativa, 255);
        if (mb_strlen($justificativa) < 15) {
            throw new RuntimeException('A justificativa de cancelamento deve ter no mínimo 15 caracteres.');
        }

        $nf = $this->getNotaById($nfId);
        if ($nf['status'] !== 'autorizada') {
            throw new RuntimeException('Somente notas autorizadas podem ser canceladas.');
        }

        $emitente = $this->getEmitente();
        $cert = $this->loadCertificate($emitente);
        if ($cert === null) {
            throw new RuntimeException('Certificado A1 obrigatório para cancelamento.');
        }

        $cnpj = str_pad(Validator::onlyDigits((string) $emitente['cnpj']), 14, '0', STR_PAD_LEFT);
        $chave = $nf['chave_acesso'];
        $idEvento = 'ID110111' . $chave . '01';
        $dhEvento = date('Y-m-d\TH:i:s-03:00');
        $ambiente = (int) $nf['ambiente'];

        $xmlEvento = sprintf(
            '<evento xmlns="%s" versao="1.00"><infEvento Id="%s"><cOrgao>17</cOrgao><tpAmb>%d</tpAmb><CNPJ>%s</CNPJ><chNFe>%s</chNFe><dhEvento>%s</dhEvento><tpEvento>110111</tpEvento><nSeqEvento>1</nSeqEvento><verEvento>1.00</verEvento><detEvento versao="1.00"><descEvento>Cancelamento</descEvento><nProt>%s</nProt><xJust>%s</xJust></detEvento></infEvento></evento>',
            self::NFE_NS,
            $idEvento,
            $ambiente,
            $cnpj,
            $chave,
            $dhEvento,
            htmlspecialchars((string) ($nf['protocolo'] ?? ''), ENT_XML1),
            htmlspecialchars($justificativa, ENT_XML1)
        );

        $signedEvento = XmlSigner::sign($xmlEvento, 'infEvento', $cert, 'evento');
        $client = new SefazClient($this->sefazConfig);
        $res = $client->enviarEvento($emitente, (string) $nf['modelo'], $signedEvento, $cert);

        $this->log($nfId, 'RecepcaoEvento4', $ambiente, $res);

        $ok = in_array($res['cstat'] ?? '', ['135', '136', '155'], true);
        if ($ok) {

        $this->pdo->prepare("UPDATE notas_fiscais SET status = 'cancelada', cstat = ?, xmotivo = ? WHERE id = ?")
                ->execute([$res['cstat'], $res['xmotivo'], $nfId]);
        }

        $this->saveXmlFile('evento_canc_' . $chave, $signedEvento, 'eventos');

        $this->pdo->prepare(
            'INSERT INTO nota_fiscal_eventos (nota_fiscal_id, tipo_evento, seq_evento, descricao_evento, justificativa, protocolo, cstat, xmotivo, xml_envio, xml_retorno)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $nfId, '110111', 1, 'Cancelamento', $justificativa,
            $res['protocolo'] ?? null, $res['cstat'] ?? null, $res['xmotivo'] ?? null,
            $signedEvento, $res['response_xml'] ?? null,
        ]);

        return $res;
    }

    public function cartaCorrecao(int $nfId, string $textoCorrecao): array
    {
        $textoCorrecao = Validator::sanitizeText($textoCorrecao, 1000);
        if (mb_strlen($textoCorrecao) < 15) {
            throw new RuntimeException('O texto da Carta de Correção deve ter no mínimo 15 caracteres.');
        }

        $nf = $this->getNotaById($nfId);
        if ($nf['status'] !== 'autorizada') {
            throw new RuntimeException('Somente notas autorizadas podem receber CC-e.');
        }

        $stmtSeq = $this->pdo->prepare("SELECT COALESCE(MAX(seq_evento), 0) + 1 FROM nota_fiscal_eventos WHERE nota_fiscal_id = ? AND tipo_evento = '110110'");
        $stmtSeq->execute([$nfId]);
        $seq = (int) $stmtSeq->fetchColumn();

        $emitente = $this->getEmitente();
        $cert = $this->loadCertificate($emitente);
        if ($cert === null) {
            throw new RuntimeException('Certificado A1 obrigatório para CC-e.');
        }

        $cnpj = str_pad(Validator::onlyDigits((string) $emitente['cnpj']), 14, '0', STR_PAD_LEFT);
        $chave = $nf['chave_acesso'];
        $idEvento = 'ID110110' . $chave . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
        $dhEvento = date('Y-m-d\TH:i:s-03:00');
        $ambiente = (int) $nf['ambiente'];
        $xCondUso = 'A Carta de Correcao e disciplinada pelo paragrafo 1o-A do art. 7o do Convenio S/N, de 15 de dezembro de 1970.';

        $xmlEvento = sprintf(
            '<evento xmlns="%s" versao="1.00"><infEvento Id="%s"><cOrgao>17</cOrgao><tpAmb>%d</tpAmb><CNPJ>%s</CNPJ><chNFe>%s</chNFe><dhEvento>%s</dhEvento><tpEvento>110110</tpEvento><nSeqEvento>%d</nSeqEvento><verEvento>1.00</verEvento><detEvento versao="1.00"><descEvento>Carta de Correcao</descEvento><xCorrecao>%s</xCorrecao><xCondUso>%s</xCondUso></detEvento></infEvento></evento>',
            self::NFE_NS,
            $idEvento,
            $ambiente,
            $cnpj,
            $chave,
            $dhEvento,
            $seq,
            htmlspecialchars($textoCorrecao, ENT_XML1),
            htmlspecialchars($xCondUso, ENT_XML1)
        );

        $signedEvento = XmlSigner::sign($xmlEvento, 'infEvento', $cert, 'evento');
        $client = new SefazClient($this->sefazConfig);
        $res = $client->enviarEvento($emitente, (string) $nf['modelo'], $signedEvento, $cert);

        $this->log($nfId, 'RecepcaoEvento4', $ambiente, $res);


        $this->pdo->prepare(
            'INSERT INTO nota_fiscal_eventos (nota_fiscal_id, tipo_evento, seq_evento, descricao_evento, justificativa, protocolo, cstat, xmotivo, xml_envio, xml_retorno)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $nfId, '110110', $seq, 'Carta de Correcao', $textoCorrecao,
            $res['protocolo'] ?? null, $res['cstat'] ?? null, $res['xmotivo'] ?? null,
            $signedEvento, $res['response_xml'] ?? null,
        ]);

        return $res;
    }

    public function getNotaById(int $nfId): array
    {
        if ($this->emitenteId !== null) {
            $stmt = $this->pdo->prepare('SELECT * FROM notas_fiscais WHERE id = ? AND emitente_id = ?');
            $stmt->execute([$nfId, $this->emitenteId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM notas_fiscais WHERE id = ?');
            $stmt->execute([$nfId]);
        }
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Nota fiscal não encontrada.');
        }
        return $row;
    }

    public function consultarChave(string $rawChave): array
    {
        $chave = Validator::onlyDigits($rawChave);
        if (strlen($chave) !== 44) {
            throw new RuntimeException('A chave de acesso deve conter exatamente 44 dígitos numéricos.');
        }
        $dvCalculado = Validator::calcularDvChave(substr($chave, 0, 43));
        $dvInformado = $chave[43];
        if ($dvCalculado !== $dvInformado) {
            throw new RuntimeException("Dígito verificador inválido (informado: {$dvInformado}, esperado: {$dvCalculado}).");
        }

        $modelo = substr($chave, 20, 2);
        $decoded = [
            'chave' => $chave,
            'cUF' => substr($chave, 0, 2),
            'aamm' => substr($chave, 2, 4),
            'cnpj' => substr($chave, 6, 14),
            'modelo' => $modelo,
            'serie' => (int) substr($chave, 22, 3),
            'numero' => (int) substr($chave, 25, 9),
            'tpEmis' => substr($chave, 34, 1),
            'cnf' => substr($chave, 35, 8),
            'dv' => $dvInformado,
            'dv_valido' => true,
        ];

        $emitente = $this->getEmitente();
        $cert = $this->loadCertificate($emitente);
        $client = new SefazClient($this->sefazConfig);
        $sefaz = $client->consultarProtocolo($emitente, $modelo === '65' ? '65' : '55', $chave, $cert);
        $this->log(null, 'NFeConsultaProtocolo4', (int) $emitente['ambiente'], $sefaz);

        // Busca nota completa no banco local, se já existir para este emitente
        $stmtLocal = $this->pdo->prepare('SELECT * FROM notas_fiscais WHERE chave_acesso = ? AND emitente_id = ? LIMIT 1');
        $stmtLocal->execute([$chave, (int) $emitente['id']]);
        $notaLocal = $stmtLocal->fetch() ?: null;

        $detalhes = null;
        if ($notaLocal) {
            $emitLocal = $this->pdo->query('SELECT razao_social, nome_fantasia, cnpj, ie, crt, logradouro, numero, bairro, municipio, uf, cep FROM emitentes WHERE id = ' . (int) $notaLocal['emitente_id'])->fetch() ?: $emitente;
            $destLocal = $notaLocal['cliente_id']
                ? ($this->pdo->query('SELECT nome_razao, cpf_cnpj, ie, logradouro, numero, bairro, municipio, uf, cep FROM clientes WHERE id = ' . (int) $notaLocal['cliente_id'])->fetch() ?: null)
                : null;
            $stIt = $this->pdo->prepare('SELECT codigo, descricao, ncm, cest, cfop, unidade, quantidade, valor_unitario, valor_desconto, valor_total, base_icms, aliq_icms, valor_icms, valor_ibs, valor_cbs, valor_is FROM nota_fiscal_itens WHERE nota_fiscal_id = ? ORDER BY n_item');
            $stIt->execute([$notaLocal['id']]);
            $itensLocal = $stIt->fetchAll();

            $detalhes = [
                'id' => (int) $notaLocal['id'],
                'natureza_operacao' => $notaLocal['natureza_operacao'],
                'protocolo' => $notaLocal['protocolo'],
                'data_emissao' => $notaLocal['data_emissao'],
                'status' => $notaLocal['status'],
                'emitente' => $emitLocal,
                'destinatario' => $destLocal,
                'itens' => $itensLocal,
                'impostos' => [
                    'valor_produtos' => (float) $notaLocal['valor_produtos'],
                    'valor_desconto' => (float) $notaLocal['valor_desconto'],
                    'valor_frete' => (float) $notaLocal['valor_frete'],
                    'valor_icms' => (float) $notaLocal['valor_icms'],
                    'valor_pis' => (float) $notaLocal['valor_pis'],
                    'valor_cofins' => (float) $notaLocal['valor_cofins'],
                    'valor_ibs' => (float) ($notaLocal['valor_ibs'] ?? 0),
                    'valor_cbs' => (float) ($notaLocal['valor_cbs'] ?? 0),
                    'valor_is' => (float) ($notaLocal['valor_is'] ?? 0),
                    'valor_total' => (float) $notaLocal['valor_total'],
                ],
                'transportador' => [
                    'modalidade_frete' => ((float) $notaLocal['valor_frete'] > 0) ? '0 - Por conta do Emitente' : '9 - Sem Ocorrência de Transporte (Sem Frete)',
                ],
            ];
        }

        return [
            'decodificada' => $decoded,
            'sefaz' => [
                'cstat' => $sefaz['cstat'] ?? null,
                'xmotivo' => $sefaz['xmotivo'] ?? null,
                'protocolo' => $sefaz['protocolo'] ?? null,
                'endpoint' => $sefaz['endpoint'] ?? null,
            ],
            'detalhes' => $detalhes,
        ];
    }

    public function importarXml(string $xmlContent): array
    {
        $dom = new \DOMDocument();
        if (!@$dom->loadXML($xmlContent)) {
            throw new RuntimeException('Arquivo XML inválido ou corrompido.');
        }

        $infNFe = $dom->getElementsByTagName('infNFe')->item(0);
        if (!$infNFe instanceof \DOMElement) {
            throw new RuntimeException('Tag <infNFe> não encontrada no XML enviado.');
        }

        $chave = Validator::onlyDigits(str_replace('NFe', '', $infNFe->getAttribute('Id')));
        if (strlen($chave) !== 44) {
            throw new RuntimeException('Chave de acesso inválida no XML (esperado 44 dígitos).');
        }

        $stmtExists = $this->pdo->prepare('SELECT id FROM notas_fiscais WHERE chave_acesso = ?');
        $stmtExists->execute([$chave]);
        if ($stmtExists->fetchColumn()) {
            throw new RuntimeException('Esta nota fiscal já está cadastrada/importada no sistema.');
        }

        $txt = static function (\DOMElement $parent, string $tag, string $default = ''): string {
            $nodes = $parent->getElementsByTagName($tag);
            return $nodes->length > 0 ? trim($nodes->item(0)->textContent) : $default;
        };

        $ide = $dom->getElementsByTagName('ide')->item(0);
        $modelo = $ide instanceof \DOMElement ? $txt($ide, 'mod', substr($chave, 20, 2)) : substr($chave, 20, 2);
        $serie = (int) ($ide instanceof \DOMElement ? $txt($ide, 'serie', '1') : substr($chave, 22, 3));
        $numero = (int) ($ide instanceof \DOMElement ? $txt($ide, 'nNF', '1') : substr($chave, 25, 9));
        $cnf = $ide instanceof \DOMElement ? $txt($ide, 'cNF', substr($chave, 35, 8)) : substr($chave, 35, 8);
        $dv = $ide instanceof \DOMElement ? $txt($ide, 'cDV', substr($chave, 43, 1)) : substr($chave, 43, 1);
        $natOp = $ide instanceof \DOMElement ? $txt($ide, 'natOp', 'IMPORTACAO XML') : 'IMPORTACAO XML';
        $tpNF = (int) ($ide instanceof \DOMElement ? $txt($ide, 'tpNF', '1') : 1);
        $finNFe = (int) ($ide instanceof \DOMElement ? $txt($ide, 'finNFe', '1') : 1);
        $indPres = (int) ($ide instanceof \DOMElement ? $txt($ide, 'indPres', '1') : 1);
        $tpAmb = (int) ($ide instanceof \DOMElement ? $txt($ide, 'tpAmb', '2') : 2);
        $dhEmiRaw = $ide instanceof \DOMElement ? $txt($ide, 'dhEmi', date('Y-m-d H:i:s')) : date('Y-m-d H:i:s');
        $dataEmissao = date('Y-m-d H:i:s', strtotime($dhEmiRaw) ?: time());

        $protEl = $dom->getElementsByTagName('infProt')->item(0);
        $protocolo = $protEl instanceof \DOMElement ? ($txt($protEl, 'nProt') ?: null) : null;
        $cstat = $protEl instanceof \DOMElement ? ($txt($protEl, 'cStat') ?: '100') : '100';
        $xmotivo = $protEl instanceof \DOMElement ? ($txt($protEl, 'xMotivo') ?: 'Importada via XML') : 'Importada via XML';
        $status = $cstat === '101' ? 'cancelada' : ($cstat === '100' ? 'autorizada' : 'enviada');

        // Destinatário (cadastra se não existir para este emitente)
        $emitenteImport = $this->getEmitente();
        $eidImport = (int) $emitenteImport['id'];
        $clienteId = null;
        $destEl = $dom->getElementsByTagName('dest')->item(0);
        if ($destEl instanceof \DOMElement) {
            $docDest = Validator::onlyDigits($txt($destEl, 'CNPJ') ?: $txt($destEl, 'CPF'));
            if (in_array(strlen($docDest), [11, 14], true)) {
                $stC = $this->pdo->prepare('SELECT id FROM clientes WHERE cpf_cnpj = ? AND emitente_id = ? LIMIT 1');
                $stC->execute([$docDest, $eidImport]);
                $existingId = $stC->fetchColumn();
                if ($existingId) {
                    $clienteId = (int) $existingId;
                } else {
                    $ed = $destEl->getElementsByTagName('enderDest')->item(0);
                    $this->pdo->prepare(
                        'INSERT INTO clientes (emitente_id, tipo_pessoa, cpf_cnpj, nome_razao, ie, ind_ie_dest, email, cep, logradouro, numero, bairro, codigo_municipio_ibge, municipio, uf)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                    )->execute([
                        $eidImport,
                        strlen($docDest) === 14 ? 'J' : 'F',
                        $docDest,
                        $txt($destEl, 'xNome', 'CLIENTE XML'),
                        Validator::onlyDigits($txt($destEl, 'IE')) ?: null,
                        (int) $txt($destEl, 'indIEDest', '9'),
                        $txt($destEl, 'email') ?: null,
                        $ed instanceof \DOMElement ? Validator::onlyDigits($txt($ed, 'CEP', '77001002')) : '77001002',
                        $ed instanceof \DOMElement ? $txt($ed, 'xLgr', 'NAO INFORMADO') : 'NAO INFORMADO',
                        $ed instanceof \DOMElement ? $txt($ed, 'nro', 'S/N') : 'S/N',
                        $ed instanceof \DOMElement ? $txt($ed, 'xBairro', 'CENTRO') : 'CENTRO',
                        $ed instanceof \DOMElement ? Validator::onlyDigits($txt($ed, 'cMun', '1721000')) : '1721000',
                        $ed instanceof \DOMElement ? $txt($ed, 'xMun', 'Palmas') : 'Palmas',
                        $ed instanceof \DOMElement ? strtoupper($txt($ed, 'UF', 'TO')) : 'TO',
                    ]);
                    $clienteId = (int) $this->pdo->lastInsertId();
                }
            }
        }

        $icmsTot = $dom->getElementsByTagName('ICMSTot')->item(0);
        $vProd = $icmsTot instanceof \DOMElement ? (float) $txt($icmsTot, 'vProd', '0') : 0.0;
        $vDesc = $icmsTot instanceof \DOMElement ? (float) $txt($icmsTot, 'vDesc', '0') : 0.0;
        $vFrete = $icmsTot instanceof \DOMElement ? (float) $txt($icmsTot, 'vFrete', '0') : 0.0;
        $vIcms = $icmsTot instanceof \DOMElement ? (float) $txt($icmsTot, 'vICMS', '0') : 0.0;
        $vPis = $icmsTot instanceof \DOMElement ? (float) $txt($icmsTot, 'vPIS', '0') : 0.0;
        $vCofins = $icmsTot instanceof \DOMElement ? (float) $txt($icmsTot, 'vCOFINS', '0') : 0.0;
        $vTotal = $icmsTot instanceof \DOMElement ? (float) $txt($icmsTot, 'vNF', '0') : 0.0;

        $ibsCbsTot = $dom->getElementsByTagName('IBSCBSTot')->item(0);
        $vIbs = $ibsCbsTot instanceof \DOMElement ? (float) $txt($ibsCbsTot, 'vIBS', '0') : 0.0;
        $vCbs = $ibsCbsTot instanceof \DOMElement ? (float) $txt($ibsCbsTot, 'vCBS', '0') : 0.0;
        $isTot = $dom->getElementsByTagName('ISTot')->item(0);
        $vIs = $isTot instanceof \DOMElement ? (float) $txt($isTot, 'vIS', '0') : 0.0;

        $emitente = $this->getEmitente();
        $subdir = $modelo === '65' ? 'nfce' : 'nfe';
        $this->saveXmlFile($chave, $xmlContent, $subdir);

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO notas_fiscais (
                    venda_id, emitente_id, cliente_id, modelo, serie, numero, chave_acesso, cnf, dv,
                    natureza_operacao, tipo_operacao, finalidade, indicador_presenca, forma_pagamento,
                    ambiente, status, protocolo, cstat, xmotivo, data_emissao, data_autorizacao,
                    valor_produtos, valor_desconto, valor_frete, valor_icms, valor_pis, valor_cofins,
                    valor_ibs, valor_cbs, valor_is, valor_total, xml_autorizado
                ) VALUES (NULL,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $emitente['id'], $clienteId, $modelo, $serie, $numero, $chave, $cnf, $dv,
                $natOp, $tpNF, $finNFe, $indPres, '99',
                $tpAmb, $status, $protocolo, $cstat, $xmotivo, $dataEmissao,
                $status === 'autorizada' ? $dataEmissao : null,
                $vProd, $vDesc, $vFrete, $vIcms, $vPis, $vCofins,
                $vIbs, $vCbs, $vIs, $vTotal, $xmlContent,
            ]);
            $nfId = (int) $this->pdo->lastInsertId();

            $stmtIt = $this->pdo->prepare(
                'INSERT INTO nota_fiscal_itens (
                    nota_fiscal_id, produto_id, n_item, codigo, ean, descricao, ncm, cest, cfop,
                    unidade, quantidade, valor_unitario, valor_total, valor_desconto, origem,
                    csosn_cst, base_icms, aliq_icms, valor_icms, cst_pis, aliq_pis, valor_pis,
                    cst_cofins, aliq_cofins, valor_cofins, valor_ibs, valor_cbs, valor_is
                ) VALUES (?,NULL,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );

            $dets = $dom->getElementsByTagName('det');
            $countItens = 0;
            foreach ($dets as $det) {
                if (!$det instanceof \DOMElement) continue;
                $prod = $det->getElementsByTagName('prod')->item(0);
                if (!$prod instanceof \DOMElement) continue;
                $countItens++;
                $nItem = (int) ($det->getAttribute('nItem') ?: $countItens);
                $stmtIt->execute([
                    $nfId, $nItem,
                    $txt($prod, 'cProd', 'ITEM-' . $nItem),
                    $txt($prod, 'cEAN', 'SEM GTIN') ?: 'SEM GTIN',
                    $txt($prod, 'xProd', 'PRODUTO IMPORTADO'),
                    Validator::onlyDigits($txt($prod, 'NCM', '00000000')),
                    Validator::onlyDigits($txt($prod, 'CEST')) ?: null,
                    Validator::onlyDigits($txt($prod, 'CFOP', '5102')),
                    $txt($prod, 'uCom', 'UN'),
                    (float) $txt($prod, 'qCom', '1'),
                    (float) $txt($prod, 'vUnCom', '0'),
                    (float) $txt($prod, 'vProd', '0'),
                    (float) $txt($prod, 'vDesc', '0'),
                    (int) $txt($det, 'orig', '0'),
                    $txt($det, 'CSOSN') ?: $txt($det, 'CST', '00'),
                    (float) $txt($det, 'vBC', '0'),
                    (float) $txt($det, 'pICMS', '0'),
                    (float) $txt($det, 'vICMS', '0'),
                    '07', 0.0, (float) $txt($det, 'vPIS', '0'),
                    '07', 0.0, (float) $txt($det, 'vCOFINS', '0'),
                    (float) $txt($det, 'vIBSUF', '0') + (float) $txt($det, 'vIBSMun', '0'),
                    (float) $txt($det, 'vCBS', '0'),
                    (float) $txt($det, 'vIS', '0'),
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return [
            'id' => $nfId,
            'chave' => $chave,
            'numero' => $numero,
            'serie' => $serie,
            'modelo' => $modelo,
            'itens' => $countItens,
            'valor_total' => $vTotal,
        ];
    }

    public function extrairDadosPdf(string $pdfPath): array
    {
        if (!is_file($pdfPath)) {
            throw new RuntimeException('Arquivo PDF não encontrado.');
        }

        $text = '';
        if (class_exists(\Smalot\PdfParser\Parser::class)) {
            try {
                $parser = new \Smalot\PdfParser\Parser();
                $pdf = $parser->parseFile($pdfPath);
                $text = $pdf->getText();
            } catch (\Throwable) {
                $text = '';
            }
        }

        if (trim($text) === '') {
            $pdftotext = trim((string) @shell_exec('where pdftotext 2>NUL'));
            if ($pdftotext !== '') {
                $tmpTxt = tempnam(sys_get_temp_dir(), 'danfe_');
                if ($tmpTxt !== false) {
                    @exec('pdftotext -layout ' . escapeshellarg($pdfPath) . ' ' . escapeshellarg($tmpTxt));
                    if (is_file($tmpTxt)) {
                        $text = (string) file_get_contents($tmpTxt);
                        @unlink($tmpTxt);
                    }
                }
            }
        }

        if (trim($text) === '') {
            $raw = (string) file_get_contents($pdfPath);
            $chunks = [];
            if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $m)) {
                foreach ($m[1] as $stream) {
                    $decoded = @gzuncompress($stream);
                    if ($decoded === false) {
                        $decoded = @gzinflate($stream);
                    }
                    if ($decoded === false) {
                        continue;
                    }
                    if (preg_match_all('/\(([^()]*)\)/', $decoded, $tm)) {
                        $part = implode(' ', $tm[1]);
                        // Dompdf/fontes Unicode gravam strings em UTF-16BE (com bytes \x00 intercalados)
                        $part = str_replace("\x00", '', $part);
                        $chunks[] = $part;
                    }
                }
            }
            $text = implode("\n", $chunks);
        }

        // Remove bytes nulos remanescentes e normaliza encoding
        $text = str_replace("\x00", '', $text);
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        }

        if (trim($text) === '') {
            throw new RuntimeException('Não foi possível extrair texto deste PDF (pode ser imagem escaneada). Use a aba Importar XML.');
        }

        // Extrai Chave de Acesso (44 dígitos com ou sem espaços)
        $chave = null;
        if (preg_match('/\b\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\b/', $text, $mc)) {
            $chave = Validator::onlyDigits($mc[0]);
        } elseif (preg_match('/((?:1[1-7]|2[1-9]|3[1-35]|4[1-3]|5[0-3])\d{2}\d{14}(?:55|65)\d{22})/', preg_replace('/\s+/', '', $text) ?? '', $mc2)) {
            $chave = $mc2[1];
        } elseif (preg_match('/(?:\d[\s\.]*){44}/', $text, $mc3)) {
            $digits = Validator::onlyDigits($mc3[0]);
            if (strlen($digits) >= 44) {
                $chave = substr($digits, 0, 44);
            }
        }

        // Extrai CNPJs (com ou sem máscara)
        $cnpjList = [];
        if (preg_match_all('/\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}/', $text, $cnpjs)) {
            $cnpjList = array_merge($cnpjList, $cnpjs[0]);
        }
        if (preg_match_all('/CNPJ[:\s]*(\d{14})/i', $text, $cnpjsRaw)) {
            $cnpjList = array_merge($cnpjList, $cnpjsRaw[1]);
        }
        $cnpjList = array_values(array_unique($cnpjList));

        // Extrai Protocolo (15 a 17 dígitos geralmente após PROTOCOLO ou 217/117)
        $protocolo = null;
        if (preg_match('/(?:PROTOCOLO|AUTORIZA[ÇC][ÃA]O)[^0-9]{0,40}(\d{15,17})/i', $text, $mp)) {
            $protocolo = $mp[1];
        } elseif (preg_match('/\b([12]17\d{12,14})\b/', $text, $mp2)) {
            $protocolo = $mp2[1];
        }

        // Extrai Valor Total da Nota
        $valorTotal = null;
        if (preg_match('/(?:VALOR\s+TOTAL\s+DA\s+(?:NOTA|NF-?E)|TOTAL\s+DA\s+NF-?E)[^0-9]{0,30}([\d\.]+,\d{2})/i', $text, $mv)) {
            $valorTotal = (float) str_replace(['.', ','], ['', '.'], $mv[1]);
        }

        // Extrai Valor Total dos Produtos
        $valorProdutos = $valorTotal;
        if (preg_match('/VALOR\s+TOTAL\s+DOS\s+PRODUTOS[^0-9]{0,30}([\d\.]+,\d{2})/i', $text, $mvp)) {
            $valorProdutos = (float) str_replace(['.', ','], ['', '.'], $mvp[1]);
        }

        // Extrai Desconto
        $valorDesconto = 0.0;
        if (preg_match('/DESCONTO[^0-9]{0,20}([\d\.]+,\d{2})/i', $text, $mvd)) {
            $valorDesconto = (float) str_replace(['.', ','], ['', '.'], $mvd[1]);
        }

        // Extrai Data de Emissão
        $dataEmissao = date('Y-m-d');
        if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $text, $md)) {
            $dataEmissao = "{$md[3]}-{$md[2]}-{$md[1]}";
        }

        // Extrai Natureza da Operação
        $natOp = 'VENDA DE MERCADORIA';
        if (preg_match('/VENDA\s+[A-ZÀ-Ú\s\-]{3,45}(?:SAIDA|SAÍDA|UF|ESTADO|MERCADORIA)/iu', $text, $mn)) {
            $natOp = trim(preg_replace('/\s+/', ' ', $mn[0]) ?? $natOp);
        }

        // Extrai Inscrição Estadual
        $ie = null;
        if (preg_match('/\b(29\d{7})\b/', $text, $mie)) {
            $ie = $mie[1];
        }

        $decodedKey = null;
        if ($chave !== null && strlen($chave) === 44) {
            $decodedKey = [
                'cUF' => substr($chave, 0, 2),
                'aamm' => substr($chave, 2, 4),
                'cnpj' => substr($chave, 6, 14),
                'modelo' => substr($chave, 20, 2),
                'serie' => (int) substr($chave, 22, 3),
                'numero' => (int) substr($chave, 25, 9),
                'dv' => substr($chave, 43, 1),
            ];
        }

        return [
            'chave' => $chave,
            'decodificada' => $decodedKey,
            'cnpjs_encontrados' => $cnpjList,
            'ie' => $ie,
            'data_emissao' => $dataEmissao,
            'natureza_operacao' => $natOp,
            'protocolo' => $protocolo,
            'valor_produtos' => $valorProdutos,
            'valor_desconto' => $valorDesconto,
            'valor_total' => $valorTotal,
            'preview_texto' => mb_substr(preg_replace('/\s+/', ' ', $text) ?? '', 0, 500, 'UTF-8'),
        ];
    }

    public function salvarNotaExtraida(array $data): array
    {
        $chave = Validator::onlyDigits((string) ($data['chave'] ?? ''));
        if (strlen($chave) !== 44) {
            throw new RuntimeException('A chave de acesso deve conter 44 dígitos.');
        }

        $stmtExists = $this->pdo->prepare('SELECT id FROM notas_fiscais WHERE chave_acesso = ?');
        $stmtExists->execute([$chave]);
        if ($stmtExists->fetchColumn()) {
            throw new RuntimeException('Esta nota fiscal já está armazenada no sistema.');
        }

        $emitente = $this->getEmitente();
        $modelo = substr($chave, 20, 2);
        $serie = (int) substr($chave, 22, 3);
        $numero = (int) substr($chave, 25, 9);
        $cnf = substr($chave, 35, 8);
        $dv = substr($chave, 43, 1);
        $natOp = Validator::sanitizeText((string) ($data['natureza_operacao'] ?? 'IMPORTADA VIA PDF'), 60);
        $protocolo = trim((string) ($data['protocolo'] ?? '')) ?: null;
        $dataEmi = !empty($data['data_emissao']) ? $data['data_emissao'] . ' 12:00:00' : date('Y-m-d H:i:s');
        $vTotal = (float) ($data['valor_total'] ?? 0);
        $vProd = (float) ($data['valor_produtos'] ?? $vTotal);
        $vDesc = (float) ($data['valor_desconto'] ?? 0);
        $infCpl = trim((string) ($data['observacoes'] ?? 'Importada via leitura de DANFE PDF')) ?: null;

        $this->pdo->prepare(
            'INSERT INTO notas_fiscais (
                venda_id, emitente_id, cliente_id, modelo, serie, numero, chave_acesso, cnf, dv,
                natureza_operacao, tipo_operacao, finalidade, indicador_presenca, forma_pagamento,
                ambiente, status, protocolo, cstat, xmotivo, data_emissao, data_autorizacao,
                valor_produtos, valor_desconto, valor_frete, valor_icms, valor_pis, valor_cofins,
                valor_ibs, valor_cbs, valor_is, valor_total, informacoes_complementares
            ) VALUES (
                NULL, ?, NULL, ?, ?, ?, ?, ?, ?,
                ?, 1, 1, 1, "99",
                1, "autorizada", ?, "100", "Armazenada via PDF", ?, ?,
                ?, ?, 0, 0, 0, 0,
                0, 0, 0, ?, ?
            )'
        )->execute([
            $emitente['id'], $modelo, $serie, $numero, $chave, $cnf, $dv,
            $natOp, $protocolo, $dataEmi, $dataEmi,
            $vProd, $vDesc, $vTotal, $infCpl,
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'chave' => $chave,
            'numero' => $numero,
            'serie' => $serie,
        ];
    }

    private function saveXmlFile(string $name, string $content, string $subdir = 'nfe'): void
    {
        $dir = $this->config['paths']['xml'] . DIRECTORY_SEPARATOR . $subdir;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($dir . DIRECTORY_SEPARATOR . $name . '.xml', $content);
    }

    private function log(?int $nfId, string $servico, int $ambiente, array $res): void
    {
        $eid = $this->emitenteId ?? 1;
        $this->pdo->prepare(
            'INSERT INTO nota_fiscal_logs (emitente_id, nota_fiscal_id, servico, ambiente, endpoint, http_code, cstat, xmotivo, tempo_ms, request_xml, response_xml)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $eid,
            $nfId,
            $servico,
            $ambiente,
            $res['endpoint'] ?? '',
            $res['http_code'] ?? null,
            $res['cstat'] ?? null,
            $res['xmotivo'] ?? null,
            $res['tempo_ms'] ?? null,
            $res['request_xml'] ?? null,
            $res['response_xml'] ?? null,
        ]);
    }
}
