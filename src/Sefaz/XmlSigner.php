<?php

declare(strict_types=1);

namespace NotaFiscal\Sefaz;

use DOMDocument;
use DOMElement;
use RuntimeException;

/**
 * Assinador XMLDSig padrão SEFAZ NF-e / NFC-e 4.00 (C14N + SHA-1 + RSA-SHA1)
 */
class XmlSigner
{
    private const DS_NS = 'http://www.w3.org/2000/09/xmldsig#';
    private const C14N_ALGO = 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315';
    private const ENVELOPED_ALGO = 'http://www.w3.org/2000/09/xmldsig#enveloped-signature';
    private const SIG_ALGO = 'http://www.w3.org/2000/09/xmldsig#rsa-sha1';
    private const DIGEST_ALGO = 'http://www.w3.org/2000/09/xmldsig#sha1';

    public static function sign(string $xml, string $tagToSign, Certificate $cert, ?string $rootParentTag = null): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        if (!$dom->loadXML($xml)) {
            throw new RuntimeException('XML inválido para assinatura digital.');
        }

        $nodes = $dom->getElementsByTagName($tagToSign);
        if ($nodes->length === 0) {
            throw new RuntimeException("Tag <{$tagToSign}> não encontrada no XML para assinatura.");
        }

        /** @var DOMElement $targetNode */
        $targetNode = $nodes->item(0);
        $idAttr = $targetNode->getAttribute('Id');
        if ($idAttr === '') {
            throw new RuntimeException("Atributo Id ausente na tag <{$tagToSign}>.");
        }

        // Canonicaliza o nó alvo (C14N inclusivo sem comentários)
        $canonicalData = $targetNode->C14N(false, false);
        if ($canonicalData === false) {
            throw new RuntimeException('Falha ao canonicalizar nó XML.');
        }
        $digestValue = base64_encode(sha1($canonicalData, true));

        // Monta <Signature>
        $signature = $dom->createElementNS(self::DS_NS, 'Signature');

        $signedInfo = $dom->createElement('SignedInfo');
        $signature->appendChild($signedInfo);

        $canonMethod = $dom->createElement('CanonicalizationMethod');
        $canonMethod->setAttribute('Algorithm', self::C14N_ALGO);
        $signedInfo->appendChild($canonMethod);

        $sigMethod = $dom->createElement('SignatureMethod');
        $sigMethod->setAttribute('Algorithm', self::SIG_ALGO);
        $signedInfo->appendChild($sigMethod);

        $reference = $dom->createElement('Reference');
        $reference->setAttribute('URI', '#' . $idAttr);
        $signedInfo->appendChild($reference);

        $transforms = $dom->createElement('Transforms');
        $reference->appendChild($transforms);

        $t1 = $dom->createElement('Transform');
        $t1->setAttribute('Algorithm', self::ENVELOPED_ALGO);
        $transforms->appendChild($t1);

        $t2 = $dom->createElement('Transform');
        $t2->setAttribute('Algorithm', self::C14N_ALGO);
        $transforms->appendChild($t2);

        $digestMethod = $dom->createElement('DigestMethod');
        $digestMethod->setAttribute('Algorithm', self::DIGEST_ALGO);
        $reference->appendChild($digestMethod);

        $digestEl = $dom->createElement('DigestValue', $digestValue);
        $reference->appendChild($digestEl);

        // Anexa temporariamente ao pai correto para herdar namespaces na canonicalização de SignedInfo
        $parent = $rootParentTag
            ? ($dom->getElementsByTagName($rootParentTag)->item(0) ?? $targetNode->parentNode)
            : $targetNode->parentNode;

        if (!$parent instanceof DOMElement) {
            throw new RuntimeException('Nó pai inválido para inserção da assinatura.');
        }

        // Para NFC-e (modelo 65), <Signature> deve ficar ANTES de <infNFeSupl>
        $infNFeSupl = null;
        if ($parent->nodeName === 'NFe') {
            $suplNodes = $parent->getElementsByTagName('infNFeSupl');
            if ($suplNodes->length > 0) {
                $infNFeSupl = $suplNodes->item(0);
            }
        }

        if ($infNFeSupl !== null) {
            $parent->insertBefore($signature, $infNFeSupl);
        } else {
            $parent->appendChild($signature);
        }

        // Canonicaliza <SignedInfo> e assina com RSA-SHA1
        $signedInfoC14n = $signedInfo->C14N(false, false);
        $rawSignature = '';
        $pkey = openssl_pkey_get_private($cert->getPrivateKeyPem());
        if ($pkey === false) {
            throw new RuntimeException('Chave privada inválida para assinatura XML.');
        }
        if (!openssl_sign($signedInfoC14n, $rawSignature, $pkey, OPENSSL_ALGO_SHA1)) {
            throw new RuntimeException('Falha ao assinar <SignedInfo> com OpenSSL.');
        }

        $sigValue = $dom->createElement('SignatureValue', base64_encode($rawSignature));
        $signature->appendChild($sigValue);

        $keyInfo = $dom->createElement('KeyInfo');
        $x509Data = $dom->createElement('X509Data');
        $x509Cert = $dom->createElement('X509Certificate', $cert->getCleanCertBase64());
        $x509Data->appendChild($x509Cert);
        $keyInfo->appendChild($x509Data);
        $signature->appendChild($keyInfo);

        return $dom->saveXML() ?: throw new RuntimeException('Falha ao serializar XML assinado.');
    }

    public static function extractDigestValue(string $signedXml): ?string
    {
        $dom = new DOMDocument();
        if (!@$dom->loadXML($signedXml)) {
            return null;
        }
        $nodes = $dom->getElementsByTagName('DigestValue');
        return $nodes->length > 0 ? trim($nodes->item(0)->textContent) : null;
    }
}
