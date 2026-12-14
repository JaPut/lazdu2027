<?php
// config/database.php
// Vienkāršs PDO pieslēgums pasaku DB. Ja vajag - nomaini lietotāju/paroli.

class Database {
    private static string $host = 'localhost';
    private static string $db   = 'u811229970_u157595267_pas';
    private static string $user = 'u811229970_pasakas';
    private static string $pass = '$Aules123';
    private static string $charset = 'utf8mb4';

    public static function connect(): PDO {
        $dsn = "mysql:host=" . self::$host . ";dbname=" . self::$db . ";charset=" . self::$charset;
        return new PDO($dsn, self::$user, self::$pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
