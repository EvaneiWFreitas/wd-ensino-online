<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

final class Migrator
{
    public static function run(): void
    {
        $db = db();
        $db->exec('CREATE TABLE IF NOT EXISTS migracoes (
            arquivo VARCHAR(180) NOT NULL PRIMARY KEY,
            aplicada_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $applied = array_map('strval', $db->query('SELECT arquivo FROM migracoes')->fetchAll(PDO::FETCH_COLUMN));
        $files = glob(DATABASE_PATH . '/migrations/*.sql') ?: [];
        sort($files);

        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $applied, true)) {
                continue;
            }
            $sql = (string) file_get_contents($file);
            if (!self::alreadyApplied($db, $sql)) {
                foreach (self::statements($sql) as $statement) {
                    $db->exec($statement);
                }
            }
            self::mark($db, $name);
        }
    }

    private static function statements(string $sql): array
    {
        $parts = array_map('trim', explode(';', $sql));
        return array_values(array_filter($parts, static fn(string $part): bool => $part !== '' && !str_starts_with($part, '--')));
    }

    private static function alreadyApplied(PDO $db, string $sql): bool
    {
        if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i', $sql, $match)) {
            return self::tableExists($db, $match[1]);
        }
        if (preg_match('/ALTER\s+TABLE\s+`?([A-Za-z0-9_]+)`?\s+ADD\s+(?:COLUMN\s+)?`?([A-Za-z0-9_]+)`?/i', $sql, $match)) {
            return self::columnExists($db, $match[1], $match[2]);
        }
        return false;
    }

    private static function tableExists(PDO $db, string $table): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $stmt->execute([$table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function columnExists(PDO $db, string $table, string $column): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private static function mark(PDO $db, string $file): void
    {
        try {
            $stmt = $db->prepare('INSERT IGNORE INTO migracoes (arquivo) VALUES (?)');
            $stmt->execute([$file]);
        } catch (Throwable) {
        }
    }
}
