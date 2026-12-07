<?php


if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function campoCsrf(): string
{
    $token = e($_SESSION['csrf_token'] ?? '');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function validarCsrf(): void
{
    $tokenSessao = (string) ($_SESSION['csrf_token'] ?? '');
    $tokenPost   = (string) ($_POST['csrf_token'] ?? '');

    if ($tokenSessao === '' || $tokenPost === '' || !hash_equals($tokenSessao, $tokenPost)) {
        throw new RuntimeException('Sessão expirada ou requisição inválida (CSRF). Atualize a página e tente novamente.');
    }
}

function obterLogoInstitucional(): string
{
    $raiz = dirname(__DIR__);
    $candidatosLogo = [
        'assets/logo.png',
        'assets/logo.jpg',
        'assets/logo.jpeg',
        'assets/logo.webp',
        'assets/logo.svg',
        'assets/logo-etec.png',
        'assets/logo_etec.png',
        'assets/etec.png',
        'assets/etec.jpg',
        'assets/brasao.png',
    ];

    foreach ($candidatosLogo as $arq) {
        if (is_file($raiz . '/' . $arq)) {
            return $arq;
        }
    }

    if (is_dir($raiz . '/assets')) {
        $arquivosAssets = glob($raiz . '/assets/*.{png,jpg,jpeg,webp,svg,gif,PNG,JPG,JPEG}', GLOB_BRACE) ?: [];
        foreach ($arquivosAssets as $arquivoCompleto) {
            $nomeBase = basename($arquivoCompleto);
            if (stripos($nomeBase, 'favicon') === false) {
                return 'assets/' . $nomeBase;
            }
        }
    }

    return '';
}

/**
 * Retorna a lista de anos disponíveis (anos do banco + ano atual + próximo ano).
 */
function obterAnosDisponiveis(PDO $pdo): array
{
    $anoAtual   = (int) date('Y');
    $proximoAno = $anoAtual + 1;

    $stmtAnos = $pdo->query(
        'SELECT DISTINCT ano FROM projetos
         UNION
         SELECT DISTINCT ano FROM criterios
         ORDER BY ano DESC'
    );
    $anos = array_map('intval', $stmtAnos->fetchAll(PDO::FETCH_COLUMN));
    $anos[] = $anoAtual;
    $anos[] = $proximoAno;

    $anos = array_values(array_unique(array_filter($anos, static fn($a) => $a > 2000)));
    rsort($anos);
    return $anos;
}

/**
 * Renderiza o rodapé institucional padrão em todas as páginas.
 */
function renderizarRodape(bool $modoLogin = false): string
{
    if ($modoLogin) {
        return '<footer class="text-center text-white-50 small mt-4 px-2">'
             . '<div class="fw-semibold">Expotec - Exposição de Trabalhos de Conclusão de Curso</div>'
             . '<div class="opacity-75">Etec Polivalente de Americana - Centro Paula Souza</div>'
             . '</footer>';
    }

    return '<footer class="bg-white border-top py-3 mt-auto no-print">'
         . '<div class="container text-center text-muted small">'
         . '<div class="fw-semibold">Expotec - Exposição de Trabalhos de Conclusão de Curso</div>'
         . '<div>Etec Polivalente de Americana - Centro Paula Souza</div>'
         . '</div>'
         . '</footer>';
}