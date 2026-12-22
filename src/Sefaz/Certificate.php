<?php

declare(strict_types=1);

namespace NotaFiscal\Sefaz;

use RuntimeException;

class Certificate
{
    private string $privateKeyPem;
    private string $publicCertPem;
    private array $certInfo;

    public function __construct(string $privateKeyPem, string $publicCertPem)
    {
        $this->privateKeyPem = $privateKeyPem;
        $this->publicCertPem = $publicCertPem;
        $parsed = openssl_x509_parse($publicCertPem);
        if ($parsed === false) {
            throw new RuntimeException('Não foi possível interpretar o certificado X.509.');
        }
        $this->certInfo = $parsed;
    }

    public static function fromPfxFile(string $pfxPath, string $password): self
    {
        if (!is_file($pfxPath)) {
            throw new RuntimeException('Arquivo de certificado A1 (.pfx) não encontrado.');
        }
        $pfxContent = file_get_contents($pfxPath);
        if ($pfxContent === false) {
            throw new RuntimeException('Não foi possível ler o arquivo .pfx.');
        }

        $certs = [];
        if (openssl_pkcs12_read($pfxContent, $certs, $password)) {
            return new self($certs['pkey'], $certs['cert']);
        }

        // Fallback para OpenSSL 3.x com certificados ICP-Brasil antigos (RC2-40-CBC / 3DES)
        $opensslErr = openssl_error_string() ?: 'Senha inválida ou algoritmo legado.';
        $legacy = self::tryReadLegacyPfx($pfxPath, $password);
        if ($legacy !== null) {
            return new self($legacy['pkey'], $legacy['cert']);
        }
        throw new RuntimeException('Falha ao abrir certificado PFX: ' . $opensslErr);
    }

    /**
     * Tenta converter/ler um PFX legado (RC2-40-CBC / 3DES) usando o binário openssl com flag -legacy.
     */
    private static function tryReadLegacyPfx(string $pfxPath, string $password): ?array
    {
        $opensslBin = null;
        foreach (['C:/xampp/apache/bin/openssl.exe', 'C:/xampp/php/openssl.exe', 'openssl'] as $candidate) {
            if ($candidate === 'openssl' || is_file($candidate)) {
                $opensslBin = $candidate;
                break;
            }
        }
        if ($opensslBin === null || !function_exists('proc_open')) {
            return null;
        }

        $cmd = escapeshellarg($opensslBin)
            . ' pkcs12 -legacy -in ' . escapeshellarg($pfxPath)
            . ' -nodes -passin stdin';

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            return null;
        }

        fwrite($pipes[0], $password . "\n");
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]) ?: '';
        fclose($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        if ($exitCode !== 0 || $stdout === '') {
            return null;
        }

        if (
            preg_match('/-----BEGIN CERTIFICATE-----.*?-----END CERTIFICATE-----/s', $stdout, $certMatch) &&
            preg_match('/-----BEGIN (?:RSA )?PRIVATE KEY-----.*?-----END (?:RSA )?PRIVATE KEY-----/s', $stdout, $keyMatch)
        ) {
            return [
                'cert' => $certMatch[0],
                'pkey' => $keyMatch[0],
            ];
        }

        return null;
    }

    /**
     * Gera certificado temporário autoassinado exclusivamente para o Simulador Local
     * (quando o usuário ainda não subiu o A1 ICP-Brasil e está testando o fluxo).
     */
    public static function createEphemeralTest(string $razaoSocial = 'COMERCIO MODELO TO'): self
    {
        $opensslConfig = null;
        foreach ([
            'C:/xampp/php/extras/ssl/openssl.cnf',
            'C:/xampp/apache/conf/openssl.cnf',
            getenv('OPENSSL_CONF') ?: '',
        ] as $candidate) {
            if ($candidate !== '' && is_file($candidate)) {
                $opensslConfig = $candidate;
                break;
            }
        }

        $opts = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        if ($opensslConfig !== null) {
            $opts['config'] = $opensslConfig;
        }

        $privKey = openssl_pkey_new($opts);
        if ($privKey === false) {
            throw new RuntimeException('Falha ao gerar chave RSA temporária para simulação.');
        }

        $orgName = substr($razaoSocial, 0, 64);
        $commonName = substr($razaoSocial . ' (SIM)', 0, 64);
        $dn = [
            'countryName' => 'BR',
            'stateOrProvinceName' => 'TO',
            'localityName' => 'Palmas',
            'organizationName' => $orgName,
            'commonName' => $commonName,
        ];
        $csrOpts = ['digest_alg' => 'sha256'];
        if ($opensslConfig !== null) {
            $csrOpts['config'] = $opensslConfig;
        }
        $csr = openssl_csr_new($dn, $privKey, $csrOpts);
        $x509 = openssl_csr_sign($csr, null, $privKey, 365, $csrOpts);

        openssl_x509_export($x509, $certPem);
        openssl_pkey_export($privKey, $keyPem, null, $opts);

        return new self($keyPem, $certPem);
    }

    public function getPrivateKeyPem(): string
    {
        return $this->privateKeyPem;
    }

    public function getPublicCertPem(): string
    {
        return $this->publicCertPem;
    }

    /**
     * Certificado limpo em Base64 (sem cabeçalhos BEGIN/END) para <X509Certificate>
     */
    public function getCleanCertBase64(): string
    {
        $clean = str_replace(
            ["-----BEGIN CERTIFICATE-----", "-----END CERTIFICATE-----", "\r", "\n", " "],
            '',
            $this->publicCertPem
        );
        return $clean;
    }

    public function getValidTo(): ?string
    {
        if (!isset($this->certInfo['validTo_time_t'])) {
            return null;
        }
        return date('Y-m-d H:i:s', (int) $this->certInfo['validTo_time_t']);
    }

    public function getSubjectCn(): string
    {
        return (string) ($this->certInfo['subject']['CN'] ?? 'Certificado A1');
    }

    public function isExpired(): bool
    {
        $validTo = (int) ($this->certInfo['validTo_time_t'] ?? 0);
        return $validTo > 0 && $validTo < time();
    }

    public function daysUntilExpiration(): ?int
    {
        if (!isset($this->certInfo['validTo_time_t'])) {
            return null;
        }
        $diff = (int) $this->certInfo['validTo_time_t'] - time();
        return (int) floor($diff / 86400);
    }

    /**
     * Extrai o CNPJ (14 dígitos) do Subject CN ou serialNumber (padrão ICP-Brasil).
     */
    public function extractCnpj(): ?string
    {
        $cn = $this->getSubjectCn();
        if (preg_match('/\b(\d{14})\b/', $cn, $m)) {
            return $m[1];
        }
        $serial = (string) ($this->certInfo['subject']['serialNumber'] ?? '');
        if (preg_match('/(\d{14})/', $serial, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Valida se o certificado está vigente e compatível com o CNPJ do emitente.
     *
     * @return array{ok: bool, expired: bool, days_remaining: ?int, cnpj: ?string, cnpj_match: ?bool, warnings: string[]}
     */
    public function getHealthStatus(?string $expectedCnpj = null): array
    {
        $expired = $this->isExpired();
        $daysRemaining = $this->daysUntilExpiration();
        $certCnpj = $this->extractCnpj();
        $cnpjMatch = null;
        $warnings = [];

        if ($expired) {
            $warnings[] = 'Certificado digital vencido em ' . ($this->getValidTo() ?? 'data desconhecida') . '.';
        } elseif ($daysRemaining !== null && $daysRemaining <= 30) {
            $warnings[] = "Certificado digital vence em {$daysRemaining} dia(s).";
        }

        if ($expectedCnpj !== null && $expectedCnpj !== '' && $certCnpj !== null) {
            $cleanExpected = preg_replace('/\D+/', '', $expectedCnpj) ?? '';
            $cnpjMatch = $cleanExpected === $certCnpj;
            if (!$cnpjMatch) {
                $warnings[] = "CNPJ do certificado ({$certCnpj}) diverge do emitente ({$cleanExpected}).";
            }
        }

        return [
            'ok' => !$expired && ($cnpjMatch !== false),
            'expired' => $expired,
            'days_remaining' => $daysRemaining,
            'cnpj' => $certCnpj,
            'cnpj_match' => $cnpjMatch,
            'warnings' => $warnings,
        ];
    }

    /**
     * Cria arquivos PEM temporários para uso com cURL mTLS e retorna caminhos + função de limpeza.
     */
    public function createTempPemFiles(): array
    {
        $tmpDir = sys_get_temp_dir();
        $certFile = tempnam($tmpDir, 'nf_cert_');
        $keyFile = tempnam($tmpDir, 'nf_key_');
        if ($certFile === false || $keyFile === false) {
            throw new RuntimeException('Não foi possível criar arquivos temporários PEM para mTLS.');
        }
        file_put_contents($certFile, $this->publicCertPem);
        file_put_contents($keyFile, $this->privateKeyPem);

        return [
            'cert' => $certFile,
            'key' => $keyFile,
            'cleanup' => static function () use ($certFile, $keyFile): void {
                if (is_file($certFile)) {
                    @unlink($certFile);
                }
                if (is_file($keyFile)) {
                    @unlink($keyFile);
                }
            },
        ];
    }
}
