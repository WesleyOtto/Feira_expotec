<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/Classes/Usuario.php';

if (Usuario::estaLogado()) {
    header('Location: ' . Usuario::destinoPorPerfil());
    exit;
}

$logoPath = obterLogoInstitucional();
$anoAtual = (int) date('Y');
$erro = '';
$usuarioDigitado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioDigitado = trim((string) ($_POST['usuario'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    try {
        validarCsrf();

        if ($usuarioDigitado === '' || $senha === '') {
            $erro = 'Preencha usuário e senha para entrar.';
        } else {
            $usuarioModel = new Usuario($pdo);
            $user = $usuarioModel->login($usuarioDigitado, $senha);

            if ($user) {
                header('Location: ' . Usuario::destinoPorPerfil($user['perfil'] ?? 'avaliador'));
                exit;
            }
            $erro = 'Usuário ou senha inválidos.';
        }
    } catch (RuntimeException $e) {
        $erro = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Erro no login: ' . $e->getMessage());
        $erro = 'Ocorreu um erro interno ao autenticar. Tente novamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — EXPOTEC <?= $anoAtual ?> | Etec Polivalente de Americana</title>
  <?php if ($logoPath !== ''): ?>
    <link rel="icon" href="<?= e($logoPath) ?>">
  <?php endif; ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #0b132b 0%, #1c2541 55%, #0f172a 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      border: 0;
      border-radius: 1rem;
      overflow: hidden;
    }
    .login-header {
      background: linear-gradient(135deg, #111827 0%, #1e293b 100%);
      color: #fff;
      padding: 1.75rem 1.5rem 1.5rem;
      text-align: center;
      border-bottom: 3px solid #2563eb;
    }
    .logo-box {
      width: 74px;
      height: 74px;
      margin: 0 auto 0.85rem;
      border-radius: 1rem;
      background: rgba(255, 255, 255, 0.96);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0.45rem;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
    }
    .logo-box img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }
  </style>
</head>
<body>

<div class="card shadow-lg login-card">
  <div class="login-header">
    <div class="logo-box">
      <?php if ($logoPath !== ''): ?>
        <img src="<?= e($logoPath) ?>" alt="Logo Etec Polivalente de Americana">
      <?php else: ?>
        <i class="bi bi-mortarboard-fill text-primary fs-1"></i>
      <?php endif; ?>
    </div>
    <span class="badge bg-primary mb-2 px-3 py-1">EXPOTEC <?= $anoAtual ?></span>
    <h1 class="h5 fw-bold mb-1">Sistema de Avaliação</h1>
    <p class="small text-light opacity-75 mb-0">Etec Polivalente de Americana</p>
  </div>

  <div class="card-body p-4 bg-white">
    <?php if ($erro !== ''): ?>
      <div class="alert alert-danger py-2 px-3 small d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
        <span><?= e($erro) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="on">
      <?= campoCsrf() ?>

      <div class="mb-3">
        <label for="usuario" class="form-label small fw-semibold">Usuário</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-person text-muted"></i></span>
          <input type="text"
                 id="usuario"
                 name="usuario"
                 class="form-control"
                 value="<?= e($usuarioDigitado) ?>"
                 placeholder="Digite seu login"
                 autofocus
                 required>
        </div>
      </div>

      <div class="mb-4">
        <label for="senha" class="form-label small fw-semibold">Senha</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
          <input type="password"
                 id="senha"
                 name="senha"
                 class="form-control"
                 placeholder="Digite sua senha"
                 required>
          <button type="button" class="btn btn-outline-secondary" id="btnToggleSenha" title="Mostrar/Ocultar senha">
            <i class="bi bi-eye" id="iconeToggleSenha"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
        <i class="bi bi-box-arrow-in-right me-1"></i>Entrar no Sistema
      </button>
    </form>
  </div>
</div>

<?= renderizarRodape(true) ?>

<script>
(() => {
  const btn = document.getElementById('btnToggleSenha');
  const input = document.getElementById('senha');
  const icon = document.getElementById('iconeToggleSenha');
  btn?.addEventListener('click', () => {
    const mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';
    icon.className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
  });
})();
</script>
</body>
</html>