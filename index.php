<?php

declare(strict_types=1);

$config = require __DIR__ . '/config/config.php';
$sefazConfig = require __DIR__ . '/config/sefaz_to.php';
date_default_timezone_set($config['timezone']);

spl_autoload_register(static function (string $class): void {
    $prefix = 'NotaFiscal\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
    $file = __DIR__ . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use NotaFiscal\Core\Auth;
use NotaFiscal\Core\Database;
use NotaFiscal\Core\Response;
use NotaFiscal\Core\Validator;
use NotaFiscal\Sefaz\Certificate;
use NotaFiscal\Services\NotaFiscalService;

try {
    $pdo = Database::getInstance($config);
    $nfService = new NotaFiscalService($pdo, $config, $sefazConfig);
} catch (Throwable $e) {
    if (isset($_GET['api'])) {
        Response::error($e->getMessage(), 500);
    }
    http_response_code(500);
    echo '<h1>Erro de inicialização</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}

$vendorAutoload = __DIR__ . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require $vendorAutoload;
}

// Download direto de PDF (DANFE via Dompdf)
if (isset($_GET['pdf'])) {
    try {
        $authUser = Auth::user();
        if (!$authUser) {
            http_response_code(401);
            echo 'Não autenticado. Faça login no sistema.';
            exit;
        }
        $nfService->setEmitenteId((int) $authUser['emitente_id']);
        if (!class_exists(\Dompdf\Dompdf::class)) {
            throw new RuntimeException('Biblioteca Dompdf não encontrada em vendor/.');
        }
        $nf = $nfService->getNotaById((int) $_GET['pdf']);
        $emitente = $pdo->query('SELECT * FROM emitentes WHERE id = ' . (int) $nf['emitente_id'])->fetch();
        $cliente = $nf['cliente_id']
            ? $pdo->query('SELECT * FROM clientes WHERE id = ' . (int) $nf['cliente_id'])->fetch()
            : null;
        $stmtIt = $pdo->prepare('SELECT * FROM nota_fiscal_itens WHERE nota_fiscal_id = ? ORDER BY n_item');
        $stmtIt->execute([$nf['id']]);
        $itens = $stmtIt->fetchAll();

        ob_start();
        require __DIR__ . '/views/danfe_pdf.php';
        $html = ob_get_clean();

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($nf['modelo'] === '65' ? [0, 0, 226.77, 600] : 'A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('DANFE_' . $nf['chave_acesso'] . '.pdf', ['Attachment' => true]);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo htmlspecialchars($e->getMessage());
        exit;
    }
}

// Download de XML autorizado/assinado
if (isset($_GET['xml'])) {
    try {
        $authUser = Auth::user();
        if (!$authUser) {
            http_response_code(401);
            echo 'Não autenticado. Faça login no sistema.';
            exit;
        }
        $nfService->setEmitenteId((int) $authUser['emitente_id']);
        $nf = $nfService->getNotaById((int) $_GET['xml']);
        $xml = $nf['xml_autorizado'] ?: ($nf['xml_assinado'] ?: $nf['xml_gerado']);
        if (!$xml) {
            throw new RuntimeException('XML não disponível.');
        }
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="NFe_' . $nf['chave_acesso'] . '.xml"');
        echo $xml;
        exit;
    } catch (Throwable $e) {
        http_response_code(404);
        echo htmlspecialchars($e->getMessage());
        exit;
    }
}

// Visualização DANFE (HTML imprimível)
if (isset($_GET['danfe'])) {
    try {
        $authUser = Auth::user();
        if (!$authUser) {
            http_response_code(401);
            echo 'Não autenticado. Faça login no sistema.';
            exit;
        }
        $nfService->setEmitenteId((int) $authUser['emitente_id']);
        $nf = $nfService->getNotaById((int) $_GET['danfe']);
        $emitente = $pdo->query('SELECT * FROM emitentes WHERE id = ' . (int) $nf['emitente_id'])->fetch();
        $cliente = $nf['cliente_id']
            ? $pdo->query('SELECT * FROM clientes WHERE id = ' . (int) $nf['cliente_id'])->fetch()
            : null;
        $stmtIt = $pdo->prepare('SELECT * FROM nota_fiscal_itens WHERE nota_fiscal_id = ? ORDER BY n_item');
        $stmtIt->execute([$nf['id']]);
        $itens = $stmtIt->fetchAll();
        require __DIR__ . '/views/danfe.php';
        exit;
    } catch (Throwable $e) {
        http_response_code(404);
        echo htmlspecialchars($e->getMessage());
        exit;
    }
}

// Rotas API JSON
if (isset($_GET['api'])) {
    $action = (string) $_GET['api'];
    $body = json_decode(file_get_contents('php://input') ?: '[]', true);
    if (!is_array($body)) {
        $body = [];
    }

    try {
        $publicActions = ['login', 'logout', 'me'];
        $eid = 0;
        if (!in_array($action, $publicActions, true)) {
            $authUser = Auth::user();
            if (!$authUser) {
                Response::error('Sessão expirada ou não autenticada. Faça login novamente.', 401);
            }
            $eid = (int) $authUser['emitente_id'];
            $nfService->setEmitenteId($eid);
        }

        switch ($action) {
            case 'login':
                $email = (string) ($body['email'] ?? '');
                $senha = (string) ($body['senha'] ?? '');
                $user = Auth::attempt($pdo, $email, $senha);
                if (!$user) {
                    Response::error('E-mail ou senha inválidos.', 401);
                }
                Response::ok(['user' => $user], 'Login realizado com sucesso.');

            case 'logout':
                Auth::logout();
                Response::ok([], 'Sessão encerrada.');

            case 'me':
                $user = Auth::user();
                Response::ok(['authenticated' => $user !== null, 'user' => $user]);

            case 'dashboard':
                $emitente = $nfService->getEmitente();
                unset($emitente['certificado_senha']);
                $eid = (int) $emitente['id'];
                $stats = [
                    'clientes' => (int) $pdo->query("SELECT COUNT(*) FROM clientes WHERE ativo = 1 AND emitente_id = {$eid}")->fetchColumn(),
                    'produtos' => (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1 AND emitente_id = {$eid}")->fetchColumn(),
                    'vendas_abertas' => (int) $pdo->query("SELECT COUNT(*) FROM vendas WHERE status = 'aberta' AND emitente_id = {$eid}")->fetchColumn(),
                    'notas_autorizadas' => (int) $pdo->query("SELECT COUNT(*) FROM notas_fiscais WHERE status = 'autorizada' AND emitente_id = {$eid}")->fetchColumn(),
                    'total_faturado' => (float) $pdo->query("SELECT COALESCE(SUM(valor_total),0) FROM notas_fiscais WHERE status = 'autorizada' AND emitente_id = {$eid}")->fetchColumn(),
                ];
                $ultimasNotas = $pdo->query(
                    "SELECT n.id, n.modelo, n.serie, n.numero, n.chave_acesso, n.status, n.valor_total, n.cstat, n.xmotivo, n.data_emissao, c.nome_razao AS cliente_nome
                     FROM notas_fiscais n LEFT JOIN clientes c ON c.id = n.cliente_id
                     WHERE n.emitente_id = {$eid}
                     ORDER BY n.id DESC LIMIT 6"
                )->fetchAll();
                Response::ok([
                    'emitente' => $emitente,
                    'stats' => $stats,
                    'ultimas_notas' => $ultimasNotas,
                    'municipios_to' => $sefazConfig['municipios_to'],
                    'endpoints' => $sefazConfig['endpoints'],
                ]);

            case 'emitente':
                $emitSafe = $nfService->getEmitente();
                unset($emitSafe['certificado_senha']);
                Response::ok($emitSafe);

            case 'emitente_save':
                $emit = $nfService->getEmitente();
                $cnpj = Validator::onlyDigits($body['cnpj'] ?? '');
                if (strlen($cnpj) !== 14) {
                    Response::error('CNPJ do emitente deve ter 14 dígitos.');
                }
                $stmt = $pdo->prepare(
                    'UPDATE emitentes SET cnpj=?, razao_social=?, nome_fantasia=?, ie=?, im=?, cnae=?, crt=?,
                     cep=?, logradouro=?, numero=?, complemento=?, bairro=?, codigo_municipio_ibge=?, municipio=?,
                     uf=?, telefone=?, email=?, ambiente=?, modo_simulacao=?, serie_nfe=?, serie_nfce=?, id_csc=?, csc=?
                     WHERE id=?'
                );
                $stmt->execute([
                    $cnpj,
                    trim((string) ($body['razao_social'] ?? '')),
                    trim((string) ($body['nome_fantasia'] ?? '')),
                    Validator::onlyDigits($body['ie'] ?? ''),
                    Validator::onlyDigits($body['im'] ?? '') ?: null,
                    Validator::onlyDigits($body['cnae'] ?? '') ?: null,
                    (int) ($body['crt'] ?? 1),
                    Validator::onlyDigits($body['cep'] ?? ''),
                    trim((string) ($body['logradouro'] ?? '')),
                    trim((string) ($body['numero'] ?? 'S/N')),
                    trim((string) ($body['complemento'] ?? '')) ?: null,
                    trim((string) ($body['bairro'] ?? '')),
                    Validator::onlyDigits($body['codigo_municipio_ibge'] ?? '1721000'),
                    trim((string) ($body['municipio'] ?? 'Palmas')),
                    strtoupper(trim((string) ($body['uf'] ?? 'TO'))),
                    Validator::onlyDigits($body['telefone'] ?? '') ?: null,
                    trim((string) ($body['email'] ?? '')) ?: null,
                    (int) ($body['ambiente'] ?? 2),
                    (int) ($body['modo_simulacao'] ?? 1),
                    max(1, (int) ($body['serie_nfe'] ?? 1)),
                    max(1, (int) ($body['serie_nfce'] ?? 1)),
                    trim((string) ($body['id_csc'] ?? '000001')),
                    trim((string) ($body['csc'] ?? '')),
                    $emit['id'],
                ]);
                $emitSafe = $nfService->getEmitente();
                unset($emitSafe['certificado_senha']);
                Response::ok($emitSafe, 'Configurações do emitente salvas.');

            case 'cert_upload':
                if (empty($_FILES['pfx']) || $_FILES['pfx']['error'] !== UPLOAD_ERR_OK) {
                    Response::error('Selecione um arquivo .pfx válido.');
                }
                $senha = (string) ($_POST['senha'] ?? '');
                $dir = $config['paths']['certs'];
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $emit = $nfService->getEmitente();
                $filename = 'emitente_' . (int) $emit['id'] . '.pfx';
                $dest = $dir . DIRECTORY_SEPARATOR . $filename;
                if (!move_uploaded_file($_FILES['pfx']['tmp_name'], $dest)) {
                    Response::error('Falha ao salvar arquivo do certificado.');
                }
                try {
                    $cert = Certificate::fromPfxFile($dest, $senha);
                } catch (Throwable $e) {
                    @unlink($dest);
                    Response::error($e->getMessage());
                }
                $senhaEnc = \NotaFiscal\Core\Crypto::encrypt($senha);
                $health = $cert->getHealthStatus((string) ($emit['cnpj'] ?? ''));
                $pdo->prepare('UPDATE emitentes SET certificado_arquivo=?, certificado_senha=?, certificado_validade=?, certificado_titular=? WHERE id=?')
                    ->execute([$filename, $senhaEnc, $cert->getValidTo(), $cert->getSubjectCn(), $emit['id']]);
                Response::ok([
                    'titular' => $cert->getSubjectCn(),
                    'validade' => $cert->getValidTo(),
                    'expirado' => $cert->isExpired(),
                    'health' => $health,
                ], 'Certificado A1 validado e salvo com sucesso.');

            case 'cert_remove':
                $emit = $nfService->getEmitente();
                $oldFile = (string) ($emit['certificado_arquivo'] ?? '');
                if ($oldFile !== '') {
                    $oldPath = $config['paths']['certs'] . DIRECTORY_SEPARATOR . basename($oldFile);
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $pdo->prepare('UPDATE emitentes SET certificado_arquivo=NULL, certificado_senha=NULL, certificado_validade=NULL, certificado_titular=NULL, modo_simulacao=1 WHERE id=?')
                    ->execute([$eid]);
                $emitSafe = $nfService->getEmitente();
                unset($emitSafe['certificado_senha']);
                Response::ok($emitSafe, 'Certificado removido. Sistema retornou para o modo Simulador Local.');

            case 'clientes':
                $stmt = $pdo->prepare('SELECT * FROM clientes WHERE ativo = 1 AND emitente_id = ? ORDER BY id DESC');
                $stmt->execute([$eid]);
                Response::ok($stmt->fetchAll());

            case 'cliente_save':
                $doc = Validator::onlyDigits($body['cpf_cnpj'] ?? '');
                if (!in_array(strlen($doc), [11, 14], true)) {
                    Response::error('CPF/CNPJ inválido (informe 11 ou 14 dígitos).');
                }
                $id = (int) ($body['id'] ?? 0);
                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE clientes SET tipo_pessoa=?, cpf_cnpj=?, nome_razao=?, ie=?, ind_ie_dest=?, email=?, telefone=?, cep=?, logradouro=?, numero=?, bairro=?, codigo_municipio_ibge=?, municipio=?, uf=? WHERE id=? AND emitente_id=?'
                    )->execute([
                        strlen($doc) === 14 ? 'J' : 'F', $doc, trim((string) $body['nome_razao']),
                        Validator::onlyDigits($body['ie'] ?? '') ?: null, (int) ($body['ind_ie_dest'] ?? 9),
                        trim((string) ($body['email'] ?? '')) ?: null, Validator::onlyDigits($body['telefone'] ?? '') ?: null,
                        Validator::onlyDigits($body['cep'] ?? '77001002'), trim((string) ($body['logradouro'] ?? '')),
                        trim((string) ($body['numero'] ?? 'S/N')), trim((string) ($body['bairro'] ?? '')),
                        Validator::onlyDigits($body['codigo_municipio_ibge'] ?? '1721000'),
                        trim((string) ($body['municipio'] ?? 'Palmas')), strtoupper(trim((string) ($body['uf'] ?? 'TO'))), $id, $eid,
                    ]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO clientes (emitente_id, tipo_pessoa, cpf_cnpj, nome_razao, ie, ind_ie_dest, email, telefone, cep, logradouro, numero, bairro, codigo_municipio_ibge, municipio, uf)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                    )->execute([
                        $eid, strlen($doc) === 14 ? 'J' : 'F', $doc, trim((string) $body['nome_razao']),
                        Validator::onlyDigits($body['ie'] ?? '') ?: null, (int) ($body['ind_ie_dest'] ?? 9),
                        trim((string) ($body['email'] ?? '')) ?: null, Validator::onlyDigits($body['telefone'] ?? '') ?: null,
                        Validator::onlyDigits($body['cep'] ?? '77001002'), trim((string) ($body['logradouro'] ?? '')),
                        trim((string) ($body['numero'] ?? 'S/N')), trim((string) ($body['bairro'] ?? '')),
                        Validator::onlyDigits($body['codigo_municipio_ibge'] ?? '1721000'),
                        trim((string) ($body['municipio'] ?? 'Palmas')), strtoupper(trim((string) ($body['uf'] ?? 'TO'))),
                    ]);
                }
                Response::ok(null, 'Cliente salvo com sucesso.');

            case 'cliente_delete':
                $pdo->prepare('UPDATE clientes SET ativo = 0 WHERE id = ? AND emitente_id = ?')->execute([(int) ($body['id'] ?? 0), $eid]);
                Response::ok(null, 'Cliente removido.');

            case 'produtos':
                $stmt = $pdo->prepare('SELECT * FROM produtos WHERE ativo = 1 AND emitente_id = ? ORDER BY id DESC');
                $stmt->execute([$eid]);
                Response::ok($stmt->fetchAll());

            case 'produto_save':
                $ncm = Validator::onlyDigits($body['ncm'] ?? '');
                if (strlen($ncm) !== 8) {
                    Response::error('NCM deve conter 8 dígitos.');
                }
                $id = (int) ($body['id'] ?? 0);
                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE produtos SET codigo=?, ean=?, descricao=?, ncm=?, cest=?, cfop_padrao=?, cfop_interestadual=?, unidade=?, valor_unitario=?, origem=?, csosn=?, cst_icms=?, aliq_icms=?, cst_ibscbs=?, cclasstrib=?, aliq_ibs_uf=?, aliq_ibs_mun=?, aliq_cbs=?, aliq_is=?, estoque_atual=? WHERE id=? AND emitente_id=?'
                    )->execute([
                        trim((string) $body['codigo']), trim((string) ($body['ean'] ?? 'SEM GTIN')) ?: 'SEM GTIN',
                        trim((string) $body['descricao']), $ncm, Validator::onlyDigits($body['cest'] ?? '') ?: null,
                        Validator::onlyDigits($body['cfop_padrao'] ?? '5102'), Validator::onlyDigits($body['cfop_interestadual'] ?? '6102'),
                        strtoupper(trim((string) ($body['unidade'] ?? 'UN'))), (float) ($body['valor_unitario'] ?? 0),
                        (int) ($body['origem'] ?? 0), trim((string) ($body['csosn'] ?? '102')), trim((string) ($body['cst_icms'] ?? '00')),
                        (float) ($body['aliq_icms'] ?? 0),
                        trim((string) ($body['cst_ibscbs'] ?? '000')), trim((string) ($body['cclasstrib'] ?? '000001')),
                        (float) ($body['aliq_ibs_uf'] ?? 0.10), (float) ($body['aliq_ibs_mun'] ?? 0.00),
                        (float) ($body['aliq_cbs'] ?? 0.90), (float) ($body['aliq_is'] ?? 0.00),
                        (float) ($body['estoque_atual'] ?? 0), $id, $eid,
                    ]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO produtos (emitente_id, codigo, ean, descricao, ncm, cest, cfop_padrao, cfop_interestadual, unidade, valor_unitario, origem, csosn, cst_icms, aliq_icms, cst_ibscbs, cclasstrib, aliq_ibs_uf, aliq_ibs_mun, aliq_cbs, aliq_is, estoque_atual)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                    )->execute([
                        $eid, trim((string) $body['codigo']), trim((string) ($body['ean'] ?? 'SEM GTIN')) ?: 'SEM GTIN',
                        trim((string) $body['descricao']), $ncm, Validator::onlyDigits($body['cest'] ?? '') ?: null,
                        Validator::onlyDigits($body['cfop_padrao'] ?? '5102'), Validator::onlyDigits($body['cfop_interestadual'] ?? '6102'),
                        strtoupper(trim((string) ($body['unidade'] ?? 'UN'))), (float) ($body['valor_unitario'] ?? 0),
                        (int) ($body['origem'] ?? 0), trim((string) ($body['csosn'] ?? '102')), trim((string) ($body['cst_icms'] ?? '00')),
                        (float) ($body['aliq_icms'] ?? 0),
                        trim((string) ($body['cst_ibscbs'] ?? '000')), trim((string) ($body['cclasstrib'] ?? '000001')),
                        (float) ($body['aliq_ibs_uf'] ?? 0.10), (float) ($body['aliq_ibs_mun'] ?? 0.00),
                        (float) ($body['aliq_cbs'] ?? 0.90), (float) ($body['aliq_is'] ?? 0.00),
                        (float) ($body['estoque_atual'] ?? 0),
                    ]);
                }
                Response::ok(null, 'Produto salvo com sucesso.');

            case 'produto_delete':
                $pdo->prepare('UPDATE produtos SET ativo = 0 WHERE id = ? AND emitente_id = ?')->execute([(int) ($body['id'] ?? 0), $eid]);
                Response::ok(null, 'Produto removido.');

            case 'vendas':
                $stmt = $pdo->prepare(
                    'SELECT v.*, c.nome_razao AS cliente_nome,
                            (SELECT COUNT(*) FROM venda_itens vi WHERE vi.venda_id = v.id) AS qtd_itens
                     FROM vendas v LEFT JOIN clientes c ON c.id = v.cliente_id
                     WHERE v.emitente_id = ?
                     ORDER BY v.id DESC'
                );
                $stmt->execute([$eid]);
                Response::ok($stmt->fetchAll());

            case 'venda_save':
                $itens = $body['itens'] ?? [];
                if (empty($itens)) {
                    Response::error('Adicione ao menos 1 item à venda.');
                }
                $subtotal = 0.0;
                $parsedItens = [];
                foreach ($itens as $it) {
                    $qtd = max(0.001, (float) ($it['quantidade'] ?? 1));
                    $unit = max(0.0, (float) ($it['valor_unitario'] ?? 0));
                    $vTot = round($qtd * $unit, 2);
                    $subtotal += $vTot;
                    $parsedItens[] = [
                        'produto_id' => (int) $it['produto_id'],
                        'quantidade' => $qtd,
                        'valor_unitario' => $unit,
                        'valor_total' => $vTot,
                    ];
                }
                $desconto = max(0.0, (float) ($body['desconto'] ?? 0));
                $frete = max(0.0, (float) ($body['frete'] ?? 0));
                $total = max(0.0, round($subtotal - $desconto + $frete, 2));
                $nextId = (int) $pdo->query('SELECT COALESCE(MAX(id),0) + 1 FROM vendas')->fetchColumn();
                $numPed = 'PED-' . date('Y') . '-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

                $pdo->beginTransaction();
                $pdo->prepare(
                    'INSERT INTO vendas (emitente_id, numero_pedido, cliente_id, forma_pagamento, subtotal, desconto, frete, total, observacoes)
                     VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $eid,
                    $numPed,
                    !empty($body['cliente_id']) ? (int) $body['cliente_id'] : null,
                    (string) ($body['forma_pagamento'] ?? '01'),
                    $subtotal, $desconto, $frete, $total,
                    trim((string) ($body['observacoes'] ?? '')) ?: null,
                ]);
                $vendaId = (int) $pdo->lastInsertId();
                $stmtVi = $pdo->prepare('INSERT INTO venda_itens (venda_id, produto_id, quantidade, valor_unitario, desconto, valor_total) VALUES (?,?,?,?,0,?)');
                foreach ($parsedItens as $pi) {
                    $stmtVi->execute([$vendaId, $pi['produto_id'], $pi['quantidade'], $pi['valor_unitario'], $pi['valor_total']]);
                }
                $pdo->commit();
                Response::ok(['id' => $vendaId, 'numero_pedido' => $numPed], 'Venda criada com sucesso.');

            case 'notas':
                $stmt = $pdo->prepare(
                    'SELECT n.id, n.venda_id, n.modelo, n.serie, n.numero, n.chave_acesso, n.natureza_operacao,
                            n.ambiente, n.status, n.protocolo, n.cstat, n.xmotivo, n.valor_total,
                            n.data_emissao, n.data_autorizacao, c.nome_razao AS cliente_nome
                     FROM notas_fiscais n LEFT JOIN clientes c ON c.id = n.cliente_id
                     WHERE n.emitente_id = ?
                     ORDER BY n.id DESC'
                );
                $stmt->execute([$eid]);
                Response::ok($stmt->fetchAll());

            case 'nota_emitir':
                $res = $nfService->emitirDaVenda(
                    (int) ($body['venda_id'] ?? 0),
                    (string) ($body['modelo'] ?? '55'),
                    $body['natureza_operacao'] ?? null,
                    $body['informacoes_complementares'] ?? null
                );
                Response::ok($res, ($res['status'] === 'autorizada' ? 'Nota fiscal autorizada!' : 'Nota processada com rejeição.'));

            case 'nota_previa':
                $res = $nfService->gerarPreviaDaVenda(
                    (int) ($body['venda_id'] ?? 0),
                    (string) ($body['modelo'] ?? '55'),
                    $body['natureza_operacao'] ?? null,
                    $body['informacoes_complementares'] ?? null
                );
                $msg = empty($res['validacoes']['erros'])
                    ? 'Prévia gerada e validada! Confira antes de transmitir.'
                    : 'Prévia gerada com ' . count($res['validacoes']['erros']) . ' pendência(s) para corrigir.';
                Response::ok($res, $msg);

            case 'nota_transmitir_previa':
                $res = $nfService->transmitirPrevia((int) ($body['id'] ?? 0));
                Response::ok($res, ($res['status'] === 'autorizada' ? 'Prévia validada e nota fiscal autorizada!' : 'Transmissão concluída com rejeição.'));

            case 'nota_descartar_previa':
                $nfService->descartarPrevia((int) ($body['id'] ?? 0));
                Response::ok(null, 'Prévia descartada.');

            case 'nota_cancelar':
                $res = $nfService->cancelar((int) ($body['id'] ?? 0), (string) ($body['justificativa'] ?? ''));
                Response::ok($res, $res['xmotivo'] ?? 'Solicitação enviada.');

            case 'nota_cce':
                $res = $nfService->cartaCorrecao((int) ($body['id'] ?? 0), (string) ($body['texto'] ?? ''));
                Response::ok($res, $res['xmotivo'] ?? 'Carta de Correção enviada.');

            case 'sefaz_status':
                $res = $nfService->statusServico((string) ($body['modelo'] ?? '55'));
                Response::ok($res, $res['xmotivo'] ?? 'Consulta realizada.');

            case 'nota_consultar_chave':
                $res = $nfService->consultarChave((string) ($body['chave'] ?? ''));
                Response::ok($res, 'Chave validada e consultada com sucesso.');

            case 'nota_importar_xml':
                if (empty($_FILES['xml_file']) || $_FILES['xml_file']['error'] !== UPLOAD_ERR_OK) {
                    Response::error('Selecione um arquivo .xml válido.');
                }
                $content = file_get_contents($_FILES['xml_file']['tmp_name']);
                if ($content === false || trim($content) === '') {
                    Response::error('Arquivo XML vazio.');
                }
                $res = $nfService->importarXml($content);
                Response::ok($res, 'XML importado com sucesso! (' . $res['itens'] . ' itens)');

            case 'nota_importar_pdf':
                if (empty($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
                    Response::error('Selecione um arquivo .pdf válido.');
                }
                $res = $nfService->extrairDadosPdf($_FILES['pdf_file']['tmp_name']);
                Response::ok($res, $res['chave'] ? 'Dados extraídos do PDF com sucesso!' : 'PDF lido, mas a chave de 44 dígitos não foi encontrada automaticamente.');

            case 'nota_salvar_pdf':
                $res = $nfService->salvarNotaExtraida($body);
                Response::ok($res, 'Nota fiscal #' . $res['numero'] . ' armazenada no sistema!');

            case 'ncm_search':
                $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')), 'UTF-8');
                if (mb_strlen($q, 'UTF-8') < 2) {
                    Response::ok([]);
                }
                $ncmFile = $config['paths']['storage'] . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ncm.json';
                if (!is_file($ncmFile)) {
                    Response::ok([]);
                }
                $rawNcm = file_get_contents($ncmFile);
                $decoded = json_decode((string) $rawNcm, true);
                $items = $decoded['Nomenclaturas'] ?? [];
                $qDigits = Validator::onlyDigits($q);
                $out = [];
                foreach ($items as $item) {
                    $codDigits = Validator::onlyDigits((string) ($item['Codigo'] ?? ''));
                    if (strlen($codDigits) !== 8) {
                        continue;
                    }
                    $desc = (string) ($item['Descricao'] ?? '');
                    $matchCod = ($qDigits !== '' && str_starts_with($codDigits, $qDigits));
                    $matchDesc = str_contains(mb_strtolower($desc, 'UTF-8'), $q);
                    if ($matchCod || $matchDesc) {
                        $out[] = [
                            'codigo' => $codDigits,
                            'codigo_fmt' => (string) $item['Codigo'],
                            'descricao' => trim(ltrim($desc, '- ')),
                        ];
                        if (count($out) >= 20) {
                            break;
                        }
                    }
                }
                Response::ok($out);

            case 'cest_search':
                $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')), 'UTF-8');
                if (mb_strlen($q, 'UTF-8') < 2) {
                    Response::ok([]);
                }
                $cestFile = $config['paths']['storage'] . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'cest.json';
                $items = is_file($cestFile) ? (json_decode((string) file_get_contents($cestFile), true) ?: []) : [];
                $qDigits = Validator::onlyDigits($q);
                $out = [];
                foreach ($items as $it) {
                    $cest = (string) ($it['cest'] ?? '');
                    $ncm = (string) ($it['ncm'] ?? '');
                    $desc = (string) ($it['descricao'] ?? '');
                    if (
                        ($qDigits !== '' && (str_starts_with($cest, $qDigits) || str_starts_with($ncm, $qDigits)))
                        || str_contains(mb_strtolower($desc, 'UTF-8'), $q)
                    ) {
                        $out[] = $it;
                        if (count($out) >= 20) break;
                    }
                }
                Response::ok($out);

            case 'gtin_lookup':
                $gtin = Validator::onlyDigits((string) ($_GET['gtin'] ?? ''));
                if (!in_array(strlen($gtin), [8, 12, 13, 14], true)) {
                    Response::error('Informe um GTIN/EAN válido com 8, 12, 13 ou 14 dígitos.');
                }
                // Validação matemática do dígito verificador GS1
                $sum = 0;
                $len = strlen($gtin);
                for ($i = $len - 2, $pos = 1; $i >= 0; $i--, $pos++) {
                    $sum += ((int) $gtin[$i]) * ($pos % 2 === 1 ? 3 : 1);
                }
                $dvCalc = (10 - ($sum % 10)) % 10;
                $dvOk = ($dvCalc === (int) $gtin[$len - 1]);

                $ch = curl_init("https://world.openfoodfacts.org/api/v2/product/{$gtin}.json");
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_USERAGENT => 'ComercioNFeTO/1.0',
                ]);
                $raw = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($raw !== false && $code === 200) {
                    $j = json_decode($raw, true);
                    if (($j['status'] ?? 0) === 1 && !empty($j['product'])) {
                        $p = $j['product'];
                        Response::ok([
                            'gtin' => $gtin,
                            'dv_valido' => $dvOk,
                            'encontrado' => true,
                            'fonte' => 'Open Food Facts',
                            'descricao' => trim((string) ($p['product_name_pt'] ?? $p['product_name'] ?? '')),
                            'marca' => trim((string) ($p['brands'] ?? '')),
                            'unidade' => 'UN',
                        ], 'GTIN encontrado na base Open Food Facts.');
                    }
                }
                Response::ok([
                    'gtin' => $gtin,
                    'dv_valido' => $dvOk,
                    'encontrado' => false,
                    'fonte' => 'Validação GS1 local',
                    'descricao' => '',
                    'marca' => '',
                ], $dvOk ? 'GTIN com dígito verificador GS1 válido (não encontrado na base pública).' : 'Atenção: dígito verificador GS1 inválido.');

            case 'produto_fiscal_lookup':
                $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')), 'UTF-8');
                $qDigits = Validator::onlyDigits($q);
                if (mb_strlen($q, 'UTF-8') < 2) {
                    Response::error('Informe ao menos 2 caracteres para pesquisar.');
                }

                $ncmFile = $config['paths']['storage'] . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ncm.json';
                $cestFile = $config['paths']['storage'] . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'cest.json';
                $ncmAll = is_file($ncmFile) ? ((json_decode((string) file_get_contents($ncmFile), true)['Nomenclaturas'] ?? [])) : [];
                $cestAll = is_file($cestFile) ? (json_decode((string) file_get_contents($cestFile), true) ?: []) : [];

                // 1. Busca em produtos já cadastrados no banco local
                $stmtP = $pdo->prepare(
                    'SELECT codigo, ean, descricao, ncm, cest FROM produtos WHERE ativo = 1 AND emitente_id = ? AND (LOWER(descricao) LIKE ? OR ncm LIKE ? OR cest LIKE ? OR ean = ?) LIMIT 1'
                );
                $like = '%' . $q . '%';
                $stmtP->execute([$eid, $like, $qDigits !== '' ? $qDigits . '%' : '__NONE__', $qDigits !== '' ? $qDigits . '%' : '__NONE__', $qDigits !== '' ? $qDigits : '__NONE__']);
                $prodDb = $stmtP->fetch() ?: null;

                // 2. Busca na tabela NCM oficial
                $ncmMatch = null;
                foreach ($ncmAll as $it) {
                    $cod = Validator::onlyDigits((string) ($it['Codigo'] ?? ''));
                    if (strlen($cod) !== 8) continue;
                    $desc = trim(ltrim((string) ($it['Descricao'] ?? ''), '- '));
                    if (($qDigits !== '' && str_starts_with($cod, $qDigits)) || str_contains(mb_strtolower($desc, 'UTF-8'), $q)) {
                        $ncmMatch = ['codigo' => $cod, 'descricao' => $desc];
                        break;
                    }
                }

                // 3. Busca na tabela CEST local (por CEST, NCM ou descrição)
                $cestMatch = null;
                $targetNcm = $prodDb['ncm'] ?? $ncmMatch['codigo'] ?? $qDigits;
                foreach ($cestAll as $it) {
                    $cestCod = (string) ($it['cest'] ?? '');
                    $cestNcm = (string) ($it['ncm'] ?? '');
                    $cestDesc = (string) ($it['descricao'] ?? '');
                    if (
                        ($targetNcm !== '' && str_starts_with($cestNcm, substr($targetNcm, 0, 8)))
                        || ($qDigits !== '' && str_starts_with($cestCod, $qDigits))
                        || str_contains(mb_strtolower($cestDesc, 'UTF-8'), $q)
                    ) {
                        $cestMatch = $it;
                        break;
                    }
                }

                $finalDescricao = $prodDb['descricao'] ?? $cestMatch['descricao'] ?? $ncmMatch['descricao'] ?? '';
                $finalNcm = $prodDb['ncm'] ?? $ncmMatch['codigo'] ?? $cestMatch['ncm'] ?? '';
                $finalCest = $prodDb['cest'] ?? $cestMatch['cest'] ?? '';
                $finalGtin = $prodDb['ean'] ?? '';

                Response::ok([
                    'descricao' => $finalDescricao,
                    'ncm' => $finalNcm,
                    'cest' => $finalCest,
                    'gtin' => $finalGtin,
                    'justificativas' => [
                        'ncm' => $finalNcm !== '' ? null : 'Nenhum NCM de 8 dígitos encontrado para este termo na tabela da Receita Federal.',
                        'cest' => $finalCest !== '' ? null : 'CEST não obrigatório ou não mapeado na tabela local para este NCM (verifique Convênio ICMS 142/18 se houver ST).',
                        'gtin' => ($finalGtin !== '' && strtoupper($finalGtin) !== 'SEM GTIN') ? null : 'Produto sem código de barras GTIN/EAN cadastrado — use "SEM GTIN" na NF-e.',
                    ],
                ], 'Busca fiscal unificada concluída.');

            case 'logs':
                $stmt = $pdo->prepare('SELECT id, nota_fiscal_id, servico, ambiente, endpoint, http_code, cstat, xmotivo, tempo_ms, created_at FROM nota_fiscal_logs WHERE emitente_id = ? ORDER BY id DESC LIMIT 50');
                $stmt->execute([$eid]);
                Response::ok($stmt->fetchAll());

            case 'cnpj_lookup':
                $cnpj = Validator::onlyDigits((string) ($_GET['cnpj'] ?? $body['cnpj'] ?? ''));
                if (strlen($cnpj) !== 14) {
                    Response::error('Informe um CNPJ válido com 14 dígitos.');
                }
                $ch = curl_init("https://brasilapi.com.br/api/cnpj/v1/{$cnpj}");
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 12,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_USERAGENT => 'ComercioNFeTO/1.0',
                ]);
                $raw = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($raw !== false && $code === 200) {
                    $j = json_decode($raw, true);
                    if (is_array($j)) {
                        Response::ok([
                            'cnpj' => $cnpj,
                            'razao_social' => $j['razao_social'] ?? '',
                            'nome_fantasia' => $j['nome_fantasia'] ?? '',
                            'cep' => Validator::onlyDigits($j['cep'] ?? ''),
                            'logradouro' => trim(($j['descricao_tipo_de_logradouro'] ?? '') . ' ' . ($j['logradouro'] ?? '')),
                            'numero' => $j['numero'] ?? 'S/N',
                            'complemento' => $j['complemento'] ?? '',
                            'bairro' => $j['bairro'] ?? '',
                            'municipio' => $j['municipio'] ?? '',
                            'codigo_municipio_ibge' => (string) ($j['codigo_municipio_ibge'] ?? ''),
                            'uf' => strtoupper((string) ($j['uf'] ?? '')),
                            'telefone' => Validator::onlyDigits($j['ddd_telefone_1'] ?? ''),
                            'email' => strtolower((string) ($j['email'] ?? '')),
                            'cnae' => Validator::onlyDigits((string) ($j['cnae_fiscal'] ?? '')),
                            'situacao' => $j['descricao_situacao_cadastral'] ?? '',
                        ], 'CNPJ consultado com sucesso (BrasilAPI).');
                    }
                }
                Response::error('Não foi possível consultar este CNPJ na BrasilAPI (HTTP ' . $code . ').', 404);

            default:
                Response::error('Rota API desconhecida: ' . $action, 404);
        }
    } catch (Throwable $e) {
        Response::error($e->getMessage(), 400);
    }
}

require __DIR__ . '/views/app.php';
