<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $cfg = require CONFIG_PATH . '/database.php';
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['database'],
                $cfg['charset']
            );

            $initCmdAttr = defined('Pdo\\Mysql::ATTR_INIT_COMMAND')
                ? \Pdo\Mysql::ATTR_INIT_COMMAND
                : PDO::MYSQL_ATTR_INIT_COMMAND;

            try {
                self::$connection = new PDO($dsn, $cfg['username'], $cfg['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    $initCmdAttr => "SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'",
                ]);
            } catch (PDOException $e) {
                if (PHP_SAPI === 'cli') {
                    throw $e;
                }
                http_response_code(503);
                echo '<h1>Falha na conexão com o banco de dados</h1><p>Execute o instalador em <a href="/wd-ensino-online/install.php">/wd-ensino-online/install.php</a>.</p>';
                exit;
            }
        }

        return self::$connection;
    }
}
