<?php

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Clase encargada de gestionar una única conexión PDO segura hacia MySQL/MariaDB.
 * Configura consultas preparadas nativas y manejo estricto de excepciones.
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host    = $_ENV['DB_HOST'] ?? '127.0.0.1';
            $port    = $_ENV['DB_PORT'] ?? '3306';
            $dbName  = $_ENV['DB_NAME'] ?? 'mini_erp_ventas';
            $user    = $_ENV['DB_USER'] ?? 'root';
            $pass    = $_ENV['DB_PASS'] ?? '';
            $charset = 'utf8mb4';

            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // Prevención estricta contra SQL Injection
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                error_log('[DB_CONNECTION_ERROR] ' . $e->getMessage());
                throw new RuntimeException(
                    'No fue posible establecer conexión con el servidor de base de datos. Verifique el archivo .env.'
                );
            }
        }

        return self::$instance;
    }
}