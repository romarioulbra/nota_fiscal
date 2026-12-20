<?php

declare(strict_types=1);

namespace NotaFiscal\Core;

class Validator
{
    public static function onlyDigits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }

    public static function isValidCpf(string $cpf): bool
    {
        $cpf = self::onlyDigits($cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $d = 0;
            for ($c = 0; $c < $t; $c++) {
                $d += (int) $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ((int) $cpf[$c] !== $d) {
                return false;
            }
        }
        return true;
    }

    public static function isValidCnpj(string $cnpj): bool
    {
        $cnpj = self::onlyDigits($cnpj);
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }
        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $cnpj[$i] * $weights1[$i];
        }
        $rem = $sum % 11;
        $d1 = $rem < 2 ? 0 : 11 - $rem;
        if ((int) $cnpj[12] !== $d1) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += (int) $cnpj[$i] * $weights2[$i];
        }
        $rem = $sum % 11;
        $d2 = $rem < 2 ? 0 : 11 - $rem;
        return (int) $cnpj[13] === $d2;
    }

    public static function isValidCpfOrCnpj(string $doc): bool
    {
        $digits = self::onlyDigits($doc);
        if (strlen($digits) === 11) {
            return self::isValidCpf($digits);
        }
        if (strlen($digits) === 14) {
            return self::isValidCnpj($digits);
        }
        return false;
    }

    /**
     * Calcula Dígito Verificador Módulo 11 da Chave de Acesso (43 primeiros dígitos -> 1 dígito)
     */
    public static function calcularDvChave(string $chave43): string
    {
        if (strlen($chave43) !== 43 || !ctype_digit($chave43)) {
            throw new \InvalidArgumentException('Chave base deve conter exatamente 43 dígitos numéricos.');
        }
        $peso = 2;
        $soma = 0;
        for ($i = 42; $i >= 0; $i--) {
            $soma += (int) $chave43[$i] * $peso;
            $peso = $peso === 9 ? 2 : $peso + 1;
        }
        $resto = $soma % 11;
        $dv = ($resto === 0 || $resto === 1) ? 0 : 11 - $resto;
        return (string) $dv;
    }

    /**
     * Monta a Chave de Acesso de 44 dígitos conforme Manual de Orientação ao Contribuinte (MOC 7.0)
     */
    public static function gerarChaveAcesso(
        string $cUF,
        string $aamm,
        string $cnpj,
        string $mod,
        int $serie,
        int $numero,
        string $tpEmis = '1',
        ?string $cnf = null
    ): array {
        $cnpj = str_pad(self::onlyDigits($cnpj), 14, '0', STR_PAD_LEFT);
        $seriePad = str_pad((string) $serie, 3, '0', STR_PAD_LEFT);
        $numPad = str_pad((string) $numero, 9, '0', STR_PAD_LEFT);
        $cnf = $cnf !== null ? str_pad(self::onlyDigits($cnf), 8, '0', STR_PAD_LEFT) : str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);

        $base43 = $cUF . $aamm . $cnpj . $mod . $seriePad . $numPad . $tpEmis . $cnf;
        $dv = self::calcularDvChave($base43);

        return [
            'chave' => $base43 . $dv,
            'cnf' => $cnf,
            'dv' => $dv,
        ];
    }

    public static function sanitizeText(string $text, int $maxLength = 120): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        // Remove caracteres de controle inválidos em XML
        $text = preg_replace('/[\x00-\x1F\x7F]/', '', $text) ?? '';
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }
}
