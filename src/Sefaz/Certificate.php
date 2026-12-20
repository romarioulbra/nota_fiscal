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
        throw new RuntimeException('Falha ao abrir certificado PFX: ' . $opensslErr);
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

        $dn = [
            'countryName' => 'BR',
            'stateOrProvinceName' => 'TO',
            'localityName' => 'Palmas',
            'organizationName' => $razaoSocial,
            'commonName' => $razaoSocial . ' (SIMULACAO LOCAL)',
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
