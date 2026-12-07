<?php
/**
 * ==============================================================================
 * SulaClass - Conexão com o Banco de Dados do SIGAA (PostgreSQL) - Leitura
 * ==============================================================================
 */

require_once __DIR__ . '/config.php';

class SigaaDatabase {
    private static ?PDO $instance = null;
    private static bool $conexaoTestada = false;
    private static bool $conexaoDisponivel = false;
    private static ?string $ultimoErro = null;

    /**
     * Obter instância Singleton da conexão PDO com o SIGAA (PostgreSQL)
     *
     * @throws Exception caso a conexão falhe
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            if (!extension_loaded('pdo_pgsql')) {
                $erro = "Extensão PHP 'pdo_pgsql' não está carregada no servidor.";
                self::$ultimoErro = $erro;
                self::$conexaoDisponivel = false;
                error_log("[SulaClass SIGAA] " . $erro);
                throw new Exception($erro);
            }

            $host = SIGAA_DB_HOST;
            $port = SIGAA_DB_PORT;
            $dbname = SIGAA_DB_NAME;
            $user = SIGAA_DB_USER;
            $pass = SIGAA_DB_PASS;

            $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};options='--client_encoding=UTF8'";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 6, // Timeout de 6s para evitar travamento em falha de rede
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
                self::$conexaoDisponivel = true;
                self::$conexaoTestada = true;
                self::$ultimoErro = null;
            } catch (PDOException $e) {
                $erro = "Falha ao conectar com o banco do SIGAA ({$host}:{$port}/{$dbname}): " . $e->getMessage();
                self::$ultimoErro = $erro;
                self::$conexaoDisponivel = false;
                self::$conexaoTestada = true;
                error_log("[SulaClass SIGAA] " . $erro);
                throw new Exception($erro);
            }
        }

        return self::$instance;
    }

    /**
     * Verifica rapidamente se a conexão com o SIGAA está online e acessível
     */
    public static function isDisponivel(): bool {
        if (self::$conexaoTestada) {
            return self::$conexaoDisponivel;
        }

        try {
            self::getConnection();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Retorna a última mensagem de erro de conexão, se houver
     */
    public static function getUltimoErro(): ?string {
        return self::$ultimoErro;
    }
}

