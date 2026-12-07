<?php
/**
 * ==============================================================================
 * SulaClass - Conexão com MariaDB / MySQL via PDO (Singleton)
 * ==============================================================================
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    /**
     * Obter instância única do PDO (Singleton)
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $host = DB_HOST;
            $port = DB_PORT;
            $dbname = DB_NAME;
            $user = DB_USER;
            $pass = DB_PASS;
            $charset = DB_CHARSET;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            // 1. Tentar Unix Socket do MAMP se existir
            $mampSocket = '/Applications/MAMP/tmp/mysql/mysql.sock';
            if (file_exists($mampSocket)) {
                try {
                    $dsnSocket = "mysql:unix_socket={$mampSocket};dbname={$dbname};charset={$charset}";
                    self::$instance = new PDO($dsnSocket, $user, $pass, $options);
                    self::$instance->exec("SET NAMES {$charset} COLLATE utf8mb4_unicode_ci");
                    return self::$instance;
                } catch (PDOException $eSocket) {
                    // continua para tentar via TCP
                }
            }

            try {
                $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
                self::$instance = new PDO($dsn, $user, $pass, $options);
                self::$instance->exec("SET NAMES {$charset} COLLATE utf8mb4_unicode_ci");
            } catch (PDOException $e) {
                // Se a porta inicial falhar (ex: 3306), tenta porta alternativa típica do MAMP (8889)
                if ($port == '3306') {
                    try {
                        $dsnFallback = "mysql:host={$host};port=8889;dbname={$dbname};charset={$charset}";
                        self::$instance = new PDO($dsnFallback, $user, $pass, $options);
                        return self::$instance;
                    } catch (PDOException $eFallback) {
                        // continua para lançar erro descritivo
                    }
                }

                // Log e mensagem amigável
                $errorMsg = "Falha na conexão com MariaDB/MySQL ({$host}:{$port}/{$dbname}): " . $e->getMessage();
                error_log($errorMsg);
                throw new Exception($errorMsg);
            }
        }

        return self::$instance;
    }
}
