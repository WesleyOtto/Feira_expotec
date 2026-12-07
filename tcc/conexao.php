<?php

require_once __DIR__ . '/includes/helpers.php';

$host    = '127.0.0.1';
$db      = 'avaliacao_tcc';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Erro de conexão PDO: ' . $e->getMessage());
    http_response_code(500);
    exit('Erro de conexão com o banco de dados.');
}