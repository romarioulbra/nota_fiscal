<?php

declare(strict_types=1);

namespace NotaFiscal\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $pdo = null;
    private static bool $initialized = false;

    public static function getInstance(array $config): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $db = $config['db'];
        $dsnWithoutDb = sprintf('mysql:host=%s;port=%s;charset=%s', $db['host'], $db['port'], $db['charset']);

        try {
            $pdo = new PDO($dsnWithoutDb, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            if (!self::$initialized) {
                $pdo->exec(sprintf(
                    'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                    str_replace('`', '', $db['name'])
                ));
                $pdo->exec(sprintf('USE `%s`', str_replace('`', '', $db['name'])));

                $stmt = $pdo->query("SHOW TABLES LIKE 'emitentes'");
                if ($stmt->fetchColumn() === false) {
                    self::runSchema($pdo, $config['paths']['schema']);
                }
                self::$initialized = true;
            } else {
                $pdo->exec(sprintf('USE `%s`', str_replace('`', '', $db['name'])));
            }

            self::$pdo = $pdo;
            return self::$pdo;
        } catch (PDOException $e) {
            throw new RuntimeException('Erro ao conectar/inicializar o banco de dados MySQL: ' . $e->getMessage(), 0, $e);
        }
    }

    private static function runSchema(PDO $pdo, string $schemaPath): void
    {
        if (!is_file($schemaPath)) {
            throw new RuntimeException('Arquivo schema.sql não encontrado em: ' . $schemaPath);
        }
        $sql = file_get_contents($schemaPath);
        if ($sql === false) {
            throw new RuntimeException('Não foi possível ler schema.sql');
        }

        // Remove comentários de linha -- e executa comandos separados por ;
        $lines = preg_split('/\R/', $sql);
        $clean = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $clean[] = $line;
        }
        $statements = array_filter(array_map('trim', explode(';', implode("\n", $clean))));
        foreach ($statements as $statement) {
            if ($statement !== '') {
                $pdo->exec($statement);
            }
        }
    }
}
