<?php

declare(strict_types=1);

namespace NotaFiscal\Core;

use PDO;

/**
 * Autenticação por sessão e isolamento de emitente_id (multi-empresa).
 */
class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
            ]);
        }
    }

    public static function user(): ?array
    {
        self::start();
        $user = $_SESSION['nf_user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function emitenteId(): ?int
    {
        $user = self::user();
        return isset($user['emitente_id']) ? (int) $user['emitente_id'] : null;
    }

    public static function attempt(PDO $pdo, string $email, string $senha): ?array
    {
        self::start();
        $stmt = $pdo->prepare(
            'SELECT id, emitente_id, nome, email, senha_hash, perfil, ativo
             FROM usuarios
             WHERE email = ? AND ativo = 1
             LIMIT 1'
        );
        $stmt->execute([trim(mb_strtolower($email))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($senha, (string) $row['senha_hash'])) {
            return null;
        }

        unset($row['senha_hash']);
        session_regenerate_id(true);
        $_SESSION['nf_user'] = $row;
        return $row;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        session_destroy();
    }
}
