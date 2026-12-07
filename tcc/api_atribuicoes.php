<?php
require_once 'conexao.php';
require_once 'Classes/Usuario.php';
require_once 'Classes/Projeto.php';

header('Content-Type: application/json; charset=utf-8');

if (!Usuario::estaLogado() || Usuario::perfilAtual() !== 'admin') {
    http_response_code(403);
    echo json_encode(['erro' => 'Acesso negado.']);
    exit;
}

$usuarioAvaliador = trim($_GET['usuario_avaliador'] ?? '');
$ano              = isset($_GET['ano']) ? (int) $_GET['ano'] : (int) date('Y');

if ($usuarioAvaliador === '') {
    echo json_encode(['ids' => []]);
    exit;
}

try {
    $projetoModel = new Projeto($pdo);
    $ids = $projetoModel->buscarIdsAtribuidos($usuarioAvaliador, $ano);
    echo json_encode(['ids' => $ids]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao consultar atribuições.']);
}