<?php

declare(strict_types=1);

namespace NotaFiscal\Sefaz;

use DOMDocument;
use RuntimeException;

/**
 * Cliente SOAP 1.2 + mTLS para comunicação com SEFAZ-TO (via SVRS)
 * Suporta NF-e (55) e NFC-e (65) nos ambientes de Homologação (2) e Produção (1),
 * além de modo Simulação Local quando sem certificado A1.
 */
class SefazClient
{
    private const NFE_NS = 'http://www.portalfiscal.inf.br/nfe';
    private const WSDL_BASE = 'http://www.portalfiscal.inf.br/nfe/wsdl/';

    private array $sefazConfig;

    public function __construct(array $sefazConfig)
    {
        $this->sefazConfig = $sefazConfig;
    }

    public function statusServico(array $emitente, string $modelo = '55', ?Certificate $cert = null): array
    {
        $ambiente = (string) ($emitente['ambiente'] ?? '2');
        $cUF = $this->sefazConfig['cUF'];

        $payload = sprintf(
            '<consStatServ xmlns="%s" versao="4.00"><tpAmb>%s</tpAmb><cUF>%s</cUF><xServ>STATUS</xServ></consStatServ>',
            self::NFE_NS,
            $ambiente,
            $cUF
        );

        if ((int) ($emitente['modo_simulacao'] ?? 1) === 1) {
            return $this->simulateStatus($ambiente, $cUF, $payload);
        }

        return $this->sendSoap($modelo, $ambiente, 'NFeStatusServico4', $payload, $cert);
    }

    public function autorizar(array $emitente, string $modelo, string $signedNfeXml, ?Certificate $cert = null): array
    {
        $ambiente = (string) ($emitente['ambiente'] ?? '2');
        $idLote = date('YmdHis') . random_int(1, 9);

        // Remove declaração <?xml ... > do XML assinado antes de embutir no lote
        $nfeBody = preg_replace('/<\?xml[^>]*\?>\s*/', '', $signedNfeXml) ?? $signedNfeXml;
        $payload = sprintf(
            '<enviNFe xmlns="%s" versao="4.00"><idLote>%s</idLote><indSinc>1</indSinc>%s</enviNFe>',
            self::NFE_NS,
            $idLote,
            $nfeBody
        );

        if ((int) ($emitente['modo_simulacao'] ?? 1) === 1) {
            return $this->simulateAutorizacao($ambiente, $signedNfeXml, $payload);
        }

        return $this->sendSoap($modelo, $ambiente, 'NFeAutorizacao4', $payload, $cert);
    }

    public function consultarProtocolo(array $emitente, string $modelo, string $chave, ?Certificate $cert = null): array
    {
        $ambiente = (string) ($emitente['ambiente'] ?? '2');
        $payload = sprintf(
            '<consSitNFe xmlns="%s" versao="4.00"><tpAmb>%s</tpAmb><xServ>CONSULTAR</xServ><chNFe>%s</chNFe></consSitNFe>',
            self::NFE_NS,
            $ambiente,
            $chave
        );

        if ((int) ($emitente['modo_simulacao'] ?? 1) === 1) {
            return [
                'ok' => true,
                'http_code' => 200,
                'tempo_ms' => 15,
                'endpoint' => 'SIMULADOR_LOCAL_TO',
                'request_xml' => $payload,
                'response_xml' => sprintf(
                    '<retConsSitNFe xmlns="%s" versao="4.00"><tpAmb>%s</tpAmb><verAplic>SVRS_SIM_TO</verAplic><cStat>100</cStat><xMotivo>Autorizado o uso da NF-e</xMotivo><cUF>17</cUF><chNFe>%s</chNFe></retConsSitNFe>',
                    self::NFE_NS,
                    $ambiente,
                    $chave
                ),
                'cstat' => '100',
                'xmotivo' => 'Autorizado o uso da NF-e (Simulação)',
                'protocolo' => null,
            ];
        }

        return $this->sendSoap($modelo, $ambiente, 'NFeConsultaProtocolo4', $payload, $cert);
    }

    public function enviarEvento(array $emitente, string $modelo, string $signedEventoXml, ?Certificate $cert = null): array
    {
        $ambiente = (string) ($emitente['ambiente'] ?? '2');
        $idLote = date('YmdHis') . random_int(1, 9);
        $evBody = preg_replace('/<\?xml[^>]*\?>\s*/', '', $signedEventoXml) ?? $signedEventoXml;

        $payload = sprintf(
            '<envEvento xmlns="%s" versao="1.00"><idLote>%s</idLote>%s</envEvento>',
            self::NFE_NS,
            $idLote,
            $evBody
        );

        if ((int) ($emitente['modo_simulacao'] ?? 1) === 1) {
            $proto = '117' . date('ymdHis') . random_int(10, 99);
            $resp = sprintf(
                '<retEnvEvento xmlns="%s" versao="1.00"><idLote>%s</idLote><tpAmb>%s</tpAmb><verAplic>SVRS_SIM_TO</verAplic><cOrgao>17</cOrgao><cStat>128</cStat><xMotivo>Lote de Evento Processado</xMotivo><retEvento versao="1.00"><infEvento><tpAmb>%s</tpAmb><cOrgao>17</cOrgao><cStat>135</cStat><xMotivo>Evento registrado e vinculado a NF-e</xMotivo><nProt>%s</nProt></infEvento></retEvento></retEnvEvento>',
                self::NFE_NS,
                $idLote,
                $ambiente,
                $ambiente,
                $proto
            );
            return [
                'ok' => true,
                'http_code' => 200,
                'tempo_ms' => 18,
                'endpoint' => 'SIMULADOR_LOCAL_TO',
                'request_xml' => $payload,
                'response_xml' => $resp,
                'cstat' => '135',
                'xmotivo' => 'Evento registrado e vinculado a NF-e (Simulação)',
                'protocolo' => $proto,
            ];
        }

        return $this->sendSoap($modelo, $ambiente, 'RecepcaoEvento4', $payload, $cert);
    }

    public function inutilizar(array $emitente, string $modelo, string $signedInutXml, ?Certificate $cert = null): array
    {
        $ambiente = (string) ($emitente['ambiente'] ?? '2');
        $payload = preg_replace('/<\?xml[^>]*\?>\s*/', '', $signedInutXml) ?? $signedInutXml;

        if ((int) ($emitente['modo_simulacao'] ?? 1) === 1) {
            $proto = '117' . date('ymdHis') . random_int(10, 99);
            $resp = sprintf(
                '<retInutNFe xmlns="%s" versao="4.00"><infInut><tpAmb>%s</tpAmb><verAplic>SVRS_SIM_TO</verAplic><cStat>102</cStat><xMotivo>Inutilizacao de numero homologado</xMotivo><cUF>17</cUF><nProt>%s</nProt></infInut></retInutNFe>',
                self::NFE_NS,
                $ambiente,
                $proto
            );
            return [
                'ok' => true,
                'http_code' => 200,
                'tempo_ms' => 12,
                'endpoint' => 'SIMULADOR_LOCAL_TO',
                'request_xml' => $payload,
                'response_xml' => $resp,
                'cstat' => '102',
                'xmotivo' => 'Inutilizacao de numero homologado (Simulação)',
                'protocolo' => $proto,
            ];
        }

        return $this->sendSoap($modelo, $ambiente, 'NFeInutilizacao4', $payload, $cert);
    }

    public static function montarNfeProc(string $signedNfeXml, string $protNFeXml): string
    {
        $nfeBody = preg_replace('/<\?xml[^>]*\?>\s*/', '', $signedNfeXml) ?? $signedNfeXml;
        $protBody = preg_replace('/<\?xml[^>]*\?>\s*/', '', $protNFeXml) ?? $protNFeXml;
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<nfeProc xmlns="' . self::NFE_NS . '" versao="4.00">'
            . $nfeBody
            . $protBody
            . '</nfeProc>';
    }

    private function sendSoap(string $modelo, string $ambiente, string $service, string $payloadXml, ?Certificate $cert): array
    {
        if ($cert === null) {
            throw new RuntimeException('Certificado digital A1 (.pfx) obrigatório para comunicação real com a SEFAZ-TO.');
        }

        $endpoint = $this->sefazConfig['endpoints'][$modelo][$ambiente][$service] ?? null;
        if (!$endpoint) {
            throw new RuntimeException("Endpoint {$service} não configurado para modelo {$modelo} / ambiente {$ambiente}.");
        }

        $wsdlNs = self::WSDL_BASE . $service;
        $soapEnvelope = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<soap12:Envelope xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" '
            . 'xmlns:xsd="http://www.w3.org/2001/XMLSchema" '
            . 'xmlns:soap12="http://www.w3.org/2003/05/soap-envelope">'
            . '<soap12:Body>'
            . '<nfeDadosMsg xmlns="' . $wsdlNs . '">' . $payloadXml . '</nfeDadosMsg>'
            . '</soap12:Body>'
            . '</soap12:Envelope>';

        $pem = $cert->createTempPemFiles();
        $start = microtime(true);

        try {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $soapEnvelope,
                CURLOPT_SSLCERT => $pem['cert'],
                CURLOPT_SSLKEY => $pem['key'],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/soap+xml; charset=utf-8',
                    'Content-Length: ' . strlen($soapEnvelope),
                ],
            ]);

            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            $tempoMs = (int) round((microtime(true) - $start) * 1000);

            if ($response === false) {
                throw new RuntimeException('Erro cURL ao comunicar com SEFAZ-TO: ' . $curlErr);
            }

            $parsed = $this->parseSoapResponse($response);
            return [
                'ok' => $httpCode >= 200 && $httpCode < 300,
                'http_code' => $httpCode,
                'tempo_ms' => $tempoMs,
                'endpoint' => $endpoint,
                'request_xml' => $soapEnvelope,
                'response_xml' => $response,
                'cstat' => $parsed['cstat'],
                'xmotivo' => $parsed['xmotivo'],
                'protocolo' => $parsed['protocolo'],
                'prot_nfe_xml' => $parsed['prot_nfe_xml'],
                'recibo' => $parsed['recibo'],
            ];
        } finally {
            ($pem['cleanup'])();
        }
    }

    private function parseSoapResponse(string $xml): array
    {
        $dom = new DOMDocument();
        if (!@$dom->loadXML($xml)) {
            return [
                'cstat' => null,
                'xmotivo' => 'Resposta não-XML da SEFAZ',
                'protocolo' => null,
                'prot_nfe_xml' => null,
                'recibo' => null,
            ];
        }

        $cstats = $dom->getElementsByTagName('cStat');
        $xmotivos = $dom->getElementsByTagName('xMotivo');
        $nProts = $dom->getElementsByTagName('nProt');
        $nRecs = $dom->getElementsByTagName('nRec');
        $protNFes = $dom->getElementsByTagName('protNFe');

        // Em envios síncronos, o último cStat/xMotivo costuma ser o da NF-e/Evento dentro de protNFe/retEvento
        $cstat = $cstats->length > 0 ? trim($cstats->item($cstats->length - 1)->textContent) : null;
        $xmotivo = $xmotivos->length > 0 ? trim($xmotivos->item($xmotivos->length - 1)->textContent) : null;
        $protocolo = $nProts->length > 0 ? trim($nProts->item(0)->textContent) : null;
        $recibo = $nRecs->length > 0 ? trim($nRecs->item(0)->textContent) : null;
        $protXml = $protNFes->length > 0 ? $dom->saveXML($protNFes->item(0)) : null;

        return [
            'cstat' => $cstat,
            'xmotivo' => $xmotivo,
            'protocolo' => $protocolo,
            'prot_nfe_xml' => $protXml,
            'recibo' => $recibo,
        ];
    }

    private function simulateStatus(string $ambiente, string $cUF, string $payload): array
    {
        $resp = sprintf(
            '<retConsStatServ xmlns="%s" versao="4.00"><tpAmb>%s</tpAmb><verAplic>SVRS_SIM_TO_4.00</verAplic><cStat>107</cStat><xMotivo>Servico em Operacao (Simulador Local TO)</xMotivo><cUF>%s</cUF><dhRecbto>%s</dhRecbto><tMed>1</tMed></retConsStatServ>',
            self::NFE_NS,
            $ambiente,
            $cUF,
            date('Y-m-d\TH:i:s-03:00')
        );
        return [
            'ok' => true,
            'http_code' => 200,
            'tempo_ms' => 12,
            'endpoint' => 'SIMULADOR_LOCAL_TO',
            'request_xml' => $payload,
            'response_xml' => $resp,
            'cstat' => '107',
            'xmotivo' => 'Servico em Operacao (Simulador Local TO)',
            'protocolo' => null,
        ];
    }

    private function simulateAutorizacao(string $ambiente, string $signedNfeXml, string $payload): array
    {
        $dom = new DOMDocument();
        @$dom->loadXML($signedNfeXml);
        $inf = $dom->getElementsByTagName('infNFe')->item(0);
        $chave = $inf ? str_replace('NFe', '', $inf->getAttribute('Id')) : '';
        $dig = XmlSigner::extractDigestValue($signedNfeXml) ?? '';
        $proto = '117' . date('ymdHis') . random_int(10, 99);
        $dhRecbto = date('Y-m-d\TH:i:s-03:00');

        $protNFe = sprintf(
            '<protNFe xmlns="%s" versao="4.00"><infProt><tpAmb>%s</tpAmb><verAplic>SVRS_SIM_TO_4.00</verAplic><chNFe>%s</chNFe><dhRecbto>%s</dhRecbto><nProt>%s</nProt><digVal>%s</digVal><cStat>100</cStat><xMotivo>Autorizado o uso da NF-e</xMotivo></infProt></protNFe>',
            self::NFE_NS,
            $ambiente,
            $chave,
            $dhRecbto,
            $proto,
            $dig
        );

        $resp = sprintf(
            '<retEnviNFe xmlns="%s" versao="4.00"><tpAmb>%s</tpAmb><verAplic>SVRS_SIM_TO_4.00</verAplic><cStat>104</cStat><xMotivo>Lote processado</xMotivo><cUF>17</cUF><dhRecbto>%s</dhRecbto>%s</retEnviNFe>',
            self::NFE_NS,
            $ambiente,
            $dhRecbto,
            $protNFe
        );

        return [
            'ok' => true,
            'http_code' => 200,
            'tempo_ms' => 24,
            'endpoint' => 'SIMULADOR_LOCAL_TO',
            'request_xml' => $payload,
            'response_xml' => $resp,
            'cstat' => '100',
            'xmotivo' => 'Autorizado o uso da NF-e (Simulador Local TO)',
            'protocolo' => $proto,
            'prot_nfe_xml' => $protNFe,
            'recibo' => null,
        ];
    }
}
