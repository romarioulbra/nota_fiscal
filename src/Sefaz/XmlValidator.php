<?php

declare(strict_types=1);

namespace NotaFiscal\Sefaz;

use DOMDocument;

/**
 * Validador XSD local para XMLs NF-e / NFC-e / Eventos
 * Utiliza os schemas oficiais em storage/schemas/nfe/
 */
class XmlValidator
{
    public static function validate(string $xml, string $xsdFile, string $schemasDir): array
    {
        $xsdPath = rtrim($schemasDir, '/\\') . DIRECTORY_SEPARATOR . $xsdFile;
        if (!is_file($xsdPath)) {
            return ['valid' => true, 'skipped' => true, 'errors' => []];
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $dom = new DOMDocument();
        $loaded = @$dom->loadXML($xml);
        if (!$loaded) {
            $errors = array_map(fn($e) => trim($e->message), libxml_get_errors());
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
            return ['valid' => false, 'skipped' => false, 'errors' => $errors];
        }

        $ok = @$dom->schemaValidate($xsdPath);
        $errors = [];
        if (!$ok) {
            foreach (libxml_get_errors() as $err) {
                $errors[] = sprintf('Linha %d: %s', $err->line, trim($err->message));
            }
        }

        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        return ['valid' => $ok, 'skipped' => false, 'errors' => $errors];
    }
}
