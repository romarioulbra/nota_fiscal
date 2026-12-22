<?php

declare(strict_types=1);

namespace NotaFiscal\Core;

use RuntimeException;

/**
 * Utilitário de criptografia simétrica AES-256-GCM para proteger segredos
 * (ex.: senha do certificado digital A1) no banco de dados.
 */
class Crypto
{
    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'enc:v1:';

    private static function getKey(): string
    {
        $raw = getenv('NF_APP_KEY');
        if ($raw === false || trim($raw) === '') {
            // Chave derivada para ambiente local de desenvolvimento.
            // Em produção, defina a variável de ambiente NF_APP_KEY.
            $raw = 'local-dev-change-me-nf-app-key-to-svrs';
        }
        return hash('sha256', $raw, true);
    }

    public static function isEncrypted(?string $value): bool
    {
        return $value !== null && str_starts_with($value, self::PREFIX);
    }

    public static function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }
        if (self::isEncrypted($plaintext)) {
            return $plaintext;
        }

        $key = self::getKey();
        $ivLen = openssl_cipher_iv_length(self::CIPHER);
        $iv = random_bytes($ivLen);
        $tag = '';

        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Falha ao criptografar dado sensível.');
        }

        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(?string $stored): string
    {
        if ($stored === null || $stored === '') {
            return '';
        }
        // Compatibilidade com registros antigos ainda em texto puro
        if (!self::isEncrypted($stored)) {
            return $stored;
        }

        $payload = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($payload === false) {
            throw new RuntimeException('Dado criptografado inválido.');
        }

        $key = self::getKey();
        $ivLen = openssl_cipher_iv_length(self::CIPHER);
        $tagLen = 16;

        if (strlen($payload) < $ivLen + $tagLen) {
            throw new RuntimeException('Payload criptografado corrompido.');
        }

        $iv = substr($payload, 0, $ivLen);
        $tag = substr($payload, $ivLen, $tagLen);
        $ciphertext = substr($payload, $ivLen + $tagLen);

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new RuntimeException('Não foi possível descriptografar o dado (verifique NF_APP_KEY).');
        }

        return $plaintext;
    }
}
