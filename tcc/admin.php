<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/Classes/Usuario.php';
require_once __DIR__ . '/Classes/Curso.php';
require_once __DIR__ . '/Classes/Projeto.php';
require_once __DIR__ . '/Classes/Criterio.php';

Usuario::exigirPerfil('admin');

$usuarioLogado = (string) $_SESSION['usuario'];
$nomeLogado    = (string) ($_SESSION['nome'] ?? $usuarioLogado);
$logoPath      = obterLogoInstitucional();

$usuarioModel  = new Usuario($pdo);
$cursoModel    = new Curso($pdo);
$projetoModel  = new Projeto($pdo);
$criterioModel = new Criterio($pdo);

$anoAtual        = (int) date('Y');
$anosDisponiveis = obterAnosDisponiveis($pdo);

$anoSelecionado = isset($_REQUEST['ano']) ? (int) $_REQUEST['ano'] : $anoAtual;
if ($anoSelecionado <= 2000) {
    $anoSelecionado = $anoAtual;
}
if (!in_array($anoSelecionado, $anosDisponiveis, true)) {
    $anosDisponiveis[] = $anoSelecionado;
    rsort($anosDisponiveis);
}

$abasPermitidas = ['usuarios', 'projetos', 'atribuicoes', 'criterios', 'status_bancas'];
$abaAtiva = (string) ($_REQUEST['aba'] ?? 'usuarios');
if (!in_array($abaAtiva, $abasPermitidas, true)) {
    $abaAtiva = 'usuarios';
}

$mensagem   = '';
$tipoAlerta = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');

    try {
        validarCsrf();

        switch ($acao) {
            // --- PROJETOS ---
            case 'cadastrar_projeto':
                $equipe  = trim((string) ($_POST['equipe'] ?? ''));
                $titulo  = trim((string) ($_POST['titulo'] ?? ''));
                $cursoId = (int) ($_POST['curso_id'] ?? 0);

                if ($equipe === '' || $titulo === '') {
                    throw new RuntimeException('Preencha o nome da equipe e o título do projeto.');
                }

                $projetoModel->criar($titulo, $equipe, $cursoId > 0 ? $cursoId : null, null, $anoSelecionado);
                $mensagem = 'Projeto cadastrado com sucesso!';
                break;

            case 'editar_projeto':
                $projetoId = (int) ($_POST['projeto_id'] ?? 0);
                $equipe    = trim((string) ($_POST['equipe'] ?? ''));
                $titulo    = trim((string) ($_POST['titulo'] ?? ''));
                $cursoId   = (int) ($_POST['curso_id'] ?? 0);

                if ($projetoId <= 0 || $equipe === '' || $titulo === '') {
                    throw new RuntimeException('Dados inválidos para edição do projeto.');
                }

                $projetoModel->editar($projetoId, $titulo, $equipe, $cursoId > 0 ? $cursoId : null);
                $mensagem = 'Projeto atualizado com sucesso!';
                break;

            case 'excluir_projeto':
                $projetoId = (int) ($_POST['projeto_id'] ?? 0);
                if ($projetoId <= 0) {
                    throw new RuntimeException('Projeto inválido para exclusão.');
                }

                $projetoModel->excluir($projetoId);
                $mensagem = 'Projeto e seus vínculos foram excluídos.';
                break;

            // --- CURSOS / CATEGORIAS ---
            case 'cadastrar_curso':
                $nomeCurso = trim((string) ($_POST['nome_curso'] ?? ''));
                if ($nomeCurso === '') {
                    throw new RuntimeException('Informe o nome do curso ou categoria.');
                }

                $cursoModel->cadastrar($nomeCurso);
                $mensagem = 'Curso/categoria cadastrado com sucesso!';
                break;

            case 'excluir_curso':
                $cursoId = (int) ($_POST['curso_id'] ?? 0);
                if ($cursoId <= 0) {
                    throw new RuntimeException('Curso inválido para exclusão.');
                }

                $cursoModel->excluir($cursoId);
                $mensagem = 'Curso/categoria excluído.';
                break;

            // --- ATRIBUIÇÕES DE BANCA ---
            case 'salvar_atribuicoes':
                $usuarioAvaliador = trim((string) ($_POST['usuario_avaliador'] ?? ''));
                $projetosMarcados = $_POST['projetos'] ?? [];

                if ($usuarioAvaliador === '') {
                    throw new RuntimeException('Selecione um avaliador antes de salvar as atribuições.');
                }

                if (!is_array($projetosMarcados)) {
                    $projetosMarcados = [];
                }

                $projetoModel->definirProjetosDoAvaliador($usuarioAvaliador, $projetosMarcados, $anoSelecionado);
                $mensagem = 'Atribuições do avaliador atualizadas com sucesso!';
                break;

            // --- RESET DE AVALIAÇÕES (COM AVISO AO AVALIADOR) ---
            case 'resetar_avaliacoes_ano':
                $confirmacaoTexto = mb_strtoupper(trim((string) ($_POST['confirmacao_zerar'] ?? '')), 'UTF-8');
                if ($confirmacaoTexto !== 'ZERAR') {
                    throw new RuntimeException('Digite exatamente a palavra ZERAR para confirmar a exclusão das avaliações.');
                }

                // Busca primeiro todos os pares (projeto_id, usuario_avaliador) que tinham notas neste ano
                $stmtBuscar = $pdo->prepare(
                    'SELECT DISTINCT a.projeto_id, TRIM(a.usuario_avaliador) AS usuario_avaliador
                     FROM avaliacoes a
                     INNER JOIN projetos p ON p.id = a.projeto_id
                     WHERE p.ano = :ano'
                );
                $stmtBuscar->execute(['ano' => $anoSelecionado]);
                $paresAvaliados = $stmtBuscar->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($paresAvaliados)) {
                    $stmtInsReset = $pdo->prepare(
                        'INSERT INTO avaliacoes_resetadas (projeto_id, usuario_avaliador, criado_em)
                         VALUES (:pid, :avaliador, NOW())
                         ON DUPLICATE KEY UPDATE criado_em = NOW()'
                    );
                    foreach ($paresAvaliados as $par) {
                        $stmtInsReset->execute([
                            'pid'       => (int) $par['projeto_id'],
                            'avaliador' => (string) $par['usuario_avaliador'],
                        ]);
                    }
                }

                $stmtDelAno = $pdo->prepare(
                    'DELETE a FROM avaliacoes a
                     INNER JOIN projetos p ON p.id = a.projeto_id
                     WHERE p.ano = :ano'
                );
                $stmtDelAno->execute(['ano' => $anoSelecionado]);
                $qtdRemovidas   = $stmtDelAno->rowCount();
                $qtdNotificados = count($paresAvaliados);
                $mensagem = "Avaliações da EXPOTEC {$anoSelecionado} resetadas ({$qtdRemovidas} nota(s) excluída(s) e {$qtdNotificados} avaliação(ões) marcada(s) para reenvio).";
                break;

            case 'resetar_avaliacoes_projeto':
                $projetoId = (int) ($_POST['projeto_id'] ?? 0);
                if ($projetoId <= 0) {
                    throw new RuntimeException('Projeto inválido para resetar avaliações.');
                }

                $stmtBuscarProj = $pdo->prepare(
                    'SELECT DISTINCT TRIM(usuario_avaliador) AS usuario_avaliador
                     FROM avaliacoes
                     WHERE projeto_id = :pid'
                );
                $stmtBuscarProj->execute(['pid' => $projetoId]);
                $avaliadoresProj = $stmtBuscarProj->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($avaliadoresProj)) {
                    $stmtInsResetProj = $pdo->prepare(
                        'INSERT INTO avaliacoes_resetadas (projeto_id, usuario_avaliador, criado_em)
                         VALUES (:pid, :avaliador, NOW())
                         ON DUPLICATE KEY UPDATE criado_em = NOW()'
                    );
                    foreach ($avaliadoresProj as $uAvProj) {
                        $stmtInsResetProj->execute([
                            'pid'       => $projetoId,
                            'avaliador' => (string) $uAvProj,
                        ]);
                    }
                }

                $stmtDelProj = $pdo->prepare('DELETE FROM avaliacoes WHERE projeto_id = :pid');
                $stmtDelProj->execute(['pid' => $projetoId]);
                $mensagem = 'Todas as avaliações deste projeto foram zeradas e os avaliadores foram notificados.';
                break;

            case 'resetar_avaliacao_individual':
                $projetoId        = (int) ($_POST['projeto_id'] ?? 0);
                $usuarioAvaliador = trim((string) ($_POST['usuario_avaliador'] ?? ''));

                if ($projetoId <= 0 || $usuarioAvaliador === '') {
                    throw new RuntimeException('Dados inválidos para resetar a avaliação individual.');
                }

                $pdo->prepare(
                    'INSERT INTO avaliacoes_resetadas (projeto_id, usuario_avaliador, criado_em)
                     VALUES (:pid, :avaliador, NOW())
                     ON DUPLICATE KEY UPDATE criado_em = NOW()'
                )->execute([
                    'pid'       => $projetoId,
                    'avaliador' => $usuarioAvaliador,
                ]);

                $stmtDelInd = $pdo->prepare(
                    'DELETE FROM avaliacoes
                     WHERE projeto_id = :pid AND TRIM(usuario_avaliador) = :avaliador'
                );
                $stmtDelInd->execute([
                    'pid'       => $projetoId,
                    'avaliador' => $usuarioAvaliador,
                ]);
                $mensagem = 'Avaliação zerada! Um alerta de reenvio aparecerá no painel do avaliador.';
                break;

            // --- CRITÉRIOS (Média Aritmética: peso padrão = 1.0) ---
            case 'cadastrar_criterio':
                $nomeCrit = trim((string) ($_POST['nome_criterio'] ?? ''));
                $descCrit = trim((string) ($_POST['descricao_criterio'] ?? ''));
                $notaMax  = (float) str_replace(',', '.', (string) ($_POST['nota_maxima'] ?? '10'));

                if ($nomeCrit === '' || $notaMax <= 0) {
                    throw new RuntimeException('Informe nome e nota máxima válidos para o critério.');
                }

                $criterioModel->criar($nomeCrit, $descCrit, 1.0, $notaMax, $anoSelecionado);
                $mensagem = 'Critério cadastrado com sucesso!';
                break;

            case 'editar_criterio':
                $critId   = (int) ($_POST['criterio_id'] ?? 0);
                $nomeCrit = trim((string) ($_POST['nome_criterio'] ?? ''));
                $descCrit = trim((string) ($_POST['descricao_criterio'] ?? ''));
                $notaMax  = (float) str_replace(',', '.', (string) ($_POST['nota_maxima'] ?? '10'));

                if ($critId <= 0 || $nomeCrit === '' || $notaMax <= 0) {
                    throw new RuntimeException('Dados inválidos para edição do critério.');
                }

                $criterioModel->editar($critId, $nomeCrit, $descCrit, 1.0, $notaMax);
                $mensagem = 'Critério atualizado com sucesso!';
                break;

            case 'excluir_criterio':
                $critId = (int) ($_POST['criterio_id'] ?? 0);
                if ($critId <= 0) {
                    throw new RuntimeException('Critério inválido para exclusão.');
                }

                $criterioModel->excluir($critId);
                $mensagem = 'Critério excluído.';
                break;

            case 'importar_criterios':
                $anoOrigem = (int) ($_POST['ano_origem'] ?? 0);
                if ($anoOrigem <= 0) {
                    throw new RuntimeException('Selecione o ano de origem para importar os critérios.');
                }

                $qtdCopiados = $criterioModel->copiarDeAno($anoOrigem, $anoSelecionado);
                $mensagem = "{$qtdCopiados} critério(s) importado(s) da EXPOTEC {$anoOrigem}!";
                break;

            // --- USUÁRIOS ---
            case 'cadastrar_usuario':
                $perfil  = trim((string) ($_POST['perfil'] ?? 'avaliador'));
                $nome    = trim((string) ($_POST['nome'] ?? ''));
                $usuario = trim((string) ($_POST['usuario'] ?? ''));
                $senha   = (string) ($_POST['senha'] ?? '');

                if ($nome === '' || $usuario === '' || $senha === '') {
                    throw new RuntimeException('Preencha nome, login e senha para cadastrar o usuário.');
                }

                if ($perfil === 'admin') {
                    $usuarioModel->cadastrarAdministrador($usuario, $nome, $senha);
                    $mensagem = 'Administrador cadastrado com sucesso!';
                } else {
                    $usuarioModel->cadastrarAvaliador($usuario, $nome, $senha);
                    $mensagem = 'Avaliador cadastrado com sucesso!';
                }
                break;

            case 'alternar_status_avaliador':
                $usuario = trim((string) ($_POST['usuario'] ?? ''));
                $ativo   = ((int) ($_POST['ativo'] ?? 1)) === 1;

                if ($usuario === '') {
                    throw new RuntimeException('Avaliador inválido.');
                }

                $usuarioModel->alterarStatusAvaliador($usuario, $ativo);
                $mensagem = $ativo ? 'Avaliador reativado.' : 'Avaliador inativado.';
                break;

            case 'alterar_senha':
                $usuario   = trim((string) ($_POST['usuario'] ?? ''));
                $novaSenha = (string) ($_POST['nova_senha'] ?? '');
                $confSenha = (string) ($_POST['confirmar_senha'] ?? '');

                if ($usuario === '' || $novaSenha === '') {
                    throw new RuntimeException('Informe a nova senha.');
                }
                if ($novaSenha !== $confSenha) {
                    throw new RuntimeException('A confirmação de senha não confere.');
                }

                $usuarioModel->alterarSenha($usuario, $novaSenha);
                $mensagem = 'Senha alterada com sucesso!';
                break;

            case 'excluir_usuario':
                $usuarioAlvo = trim((string) ($_POST['usuario'] ?? ''));
                $perfilAlvo  = trim((string) ($_POST['perfil'] ?? 'avaliador'));

                if ($perfilAlvo === 'admin') {
                    $usuarioModel->excluirAdministrador($usuarioAlvo, $usuarioLogado);
                    $mensagem = 'Administrador excluído.';
                } else {
                    $usuarioModel->excluirAvaliador($usuarioAlvo);
                    $mensagem = 'Avaliador excluído.';
                }
                break;

            default:
                throw new RuntimeException('Ação não reconhecida.');
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $mensagem = 'Registro duplicado ou em uso por outros dados do sistema.';
        } else {
            error_log('Erro PDO admin.php: ' . $e->getMessage());
            $mensagem = 'Erro no banco de dados ao executar a operação.';
        }
        $tipoAlerta = 'danger';
    } catch (RuntimeException $e) {
        $mensagem   = $e->getMessage();
        $tipoAlerta = 'danger';
    } catch (Throwable $e) {
        error_log('Erro geral admin.php: ' . $e->getMessage());
        $mensagem   = 'Erro interno inesperado. Tente novamente.';
        $tipoAlerta = 'danger';
    }
}

// Dados compartilhados entre as abas
$cursos            = $cursoModel->listarTodos();
$projetosAno       = $projetoModel->listarTodos($anoSelecionado);
$criteriosAno      = $criterioModel->listarTodos($anoSelecionado);
$todosAvaliadores  = $usuarioModel->listarAvaliadores(true);
$avaliadoresAtivos = $usuarioModel->listarAvaliadores(false);
$administradores   = $usuarioModel->listarAdministradores();

// Mapeia vínculos entre avaliadores e projetos no ano selecionado
$vinculosPorAvaliador  = [];
$avaliadoresPorProjeto = [];

$stmtVinc = $pdo->prepare(
    'SELECT ap.usuario_avaliador, ap.projeto_id, COALESCE(l.nome, ap.usuario_avaliador) AS nome_avaliador
     FROM avaliador_projetos ap
     INNER JOIN projetos p ON p.id = ap.projeto_id
     LEFT JOIN login l ON l.usuario = ap.usuario_avaliador
     WHERE p.ano = :ano
     ORDER BY nome_avaliador ASC'
);
$stmtVinc->execute(['ano' => $anoSelecionado]);

foreach ($stmtVinc->fetchAll(PDO::FETCH_ASSOC) as $v) {
    $uAv = (string) $v['usuario_avaliador'];
    $pid = (int) $v['projeto_id'];
    $vinculosPorAvaliador[$uAv][]  = $pid;
    $avaliadoresPorProjeto[$pid][] = [
        'usuario' => $uAv,
        'nome'    => (string) $v['nome_avaliador'],
    ];
}

// Mapeia quais avaliadores já lançaram nota por projeto (para permitir reset individual)
$avaliadoresQueJaAvaliaram = [];
$stmtQuemAvaliou = $pdo->prepare(
    'SELECT DISTINCT a.projeto_id, a.usuario_avaliador
     FROM avaliacoes a
     INNER JOIN projetos p ON p.id = a.projeto_id
     WHERE p.ano = :ano'
);
$stmtQuemAvaliou->execute(['ano' => $anoSelecionado]);

foreach ($stmtQuemAvaliou->fetchAll(PDO::FETCH_ASSOC) as $qa) {
    $pid = (int) $qa['projeto_id'];
    $uAv = (string) $qa['usuario_avaliador'];
    $avaliadoresQueJaAvaliaram[$pid][$uAv] = true;
}

// Conta quantas avaliações (bancas) já têm notas lançadas por projeto neste ano
$avaliacoesPorProjeto = [];
$totalNotasLancadasAno = 0;

$stmtAvalAno = $pdo->prepare(
    'SELECT a.projeto_id, COUNT(DISTINCT a.usuario_avaliador) AS qtd_avaliadores, COUNT(*) AS qtd_notas
     FROM avaliacoes a
     INNER JOIN projetos p ON p.id = a.projeto_id
     WHERE p.ano = :ano
     GROUP BY a.projeto_id'
);
$stmtAvalAno->execute(['ano' => $anoSelecionado]);

foreach ($stmtAvalAno->fetchAll(PDO::FETCH_ASSOC) as $rowAv) {
    $pid = (int) $rowAv['projeto_id'];
    $avaliacoesPorProjeto[$pid] = (int) $rowAv['qtd_avaliadores'];
    $totalNotasLancadasAno += (int) $rowAv['qtd_notas'];
}

$totalProjetosComBanca = 0;
$totalProjetosSemBanca = 0;
foreach ($projetosAno as $p) {
    $pid = (int) $p['id'];
    if (!empty($avaliadoresPorProjeto[$pid])) {
        $totalProjetosComBanca++;
    } else {
        $totalProjetosSemBanca++;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Coordenação — EXPOTEC <?= (int) $anoSelecionado ?></title>
  <?php if ($logoPath !== ''): ?>
    <link rel="icon" href="<?= e($logoPath) ?>">
  <?php endif; ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background-color: #f1f5f9;
      color: #0f172a;
    }
    .expotec-topbar {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      color: #fff;
      border-bottom: 3px solid #2563eb;
    }
    .brand-logo {
      width: 44px;
      height: 44px;
      border-radius: 0.65rem;
      background: #fff;
      padding: 4px;
      object-fit: contain;
    }
    .sticky-coluna-esquerda {
      position: sticky;
      top: 1rem;
    }
    .lista-projetos-scroll {
      max-height: 540px;
      overflow-y: auto;
    }
    .lista-projetos-scroll thead th {
      position: sticky;
      top: 0;
      background-color: #f8fafc;
      z-index: 2;
    }
    .item-check-projeto {
      cursor: pointer;
      transition: background-color 0.12s ease, border-color 0.12s ease;
    }
    .item-check-projeto:hover {
      background-color: #f8fafc;
    }
    .item-check-projeto.selecionado {
      background-color: #eff6ff;
      border-color: #3b82f6 !important;
    }
    .chip-avaliador-banca {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      background: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      border-radius: 999px;
      padding: 0.15rem 0.55rem;
      font-size: 0.76rem;
      font-weight: 600;
      margin: 0.1rem;
    }
    .nav-pills .nav-link {
      color: #334155;
      font-weight: 600;
      font-size: 0.88rem;
    }
    .nav-pills .nav-link.active {
      background-color: #2563eb;
      color: #fff;
    }
  </style>
</head>
<body>

<header class="expotec-topbar py-3 mb-4 shadow-sm">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3">
        <?php if ($logoPath !== ''): ?>
          <img src="<?= e($logoPath) ?>" alt="Logo" class="brand-logo">
        <?php else: ?>
          <div class="brand-logo d-flex align-items-center justify-content-center text-primary">
            <i class="bi bi-mortarboard-fill fs-4"></i>
          </div>
        <?php endif; ?>
        <div>
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary">EXPOTEC <?= (int) $anoSelecionado ?></span>
            <span class="small text-light opacity-75">Painel da Coordenação</span>
          </div>
          <h1 class="h5 fw-bold mb-0 mt-1"><?= e($nomeLogado) ?></h1>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" class="m-0">
          <input type="hidden" name="aba" value="<?= e($abaAtiva) ?>">
          <select name="ano" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
            <?php foreach ($anosDisponiveis as $aOpt): ?>
              <option value="<?= (int) $aOpt ?>" <?= (int) $aOpt === $anoSelecionado ? 'selected' : '' ?>>
                Edição <?= (int) $aOpt ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>

        <a href="resultados.php?ano=<?= (int) $anoSelecionado ?>" class="btn btn-info btn-sm fw-semibold text-dark">
          <i class="bi bi-trophy-fill me-1"></i>Resultados & Ranking
        </a>

        <a href="logout.php" class="btn btn-outline-light btn-sm">
          <i class="bi bi-box-arrow-right me-1"></i>Sair
        </a>
      </div>
    </div>
  </div>
</header>

<main class="container pb-5 flex-grow-1">
  <?php if ($mensagem !== ''): ?>
    <div class="alert alert-<?= e($tipoAlerta) ?> alert-dismissible fade show shadow-sm" role="alert">
      <i class="bi <?= $tipoAlerta === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
      <?= e($mensagem) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
  <?php endif; ?>

  <!-- Navegação das Abas na ordem solicitada -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-2">
      <ul class="nav nav-pills flex-nowrap overflow-auto gap-1">
        <li class="nav-item">
          <a class="nav-link text-nowrap <?= $abaAtiva === 'usuarios' ? 'active' : '' ?>"
             href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=usuarios">
            <i class="bi bi-people me-1"></i>1. Usuários
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?= $abaAtiva === 'projetos' ? 'active' : '' ?>"
             href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=projetos">
            <i class="bi bi-folder me-1"></i>2. Projetos e Cursos (<?= count($projetosAno) ?>)
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?= $abaAtiva === 'atribuicoes' ? 'active' : '' ?>"
             href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=atribuicoes">
            <i class="bi bi-diagram-3 me-1"></i>3. Atribuir Bancas
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?= $abaAtiva === 'criterios' ? 'active' : '' ?>"
             href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=criterios">
            <i class="bi bi-list-check me-1"></i>4. Critérios (<?= count($criteriosAno) ?>)
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-nowrap <?= $abaAtiva === 'status_bancas' ? 'active' : '' ?>"
             href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=status_bancas">
            <i class="bi bi-clipboard2-check me-1"></i>5. Status das Bancas
            <?php if ($totalProjetosSemBanca > 0): ?>
              <span class="badge bg-danger ms-1"><?= $totalProjetosSemBanca ?></span>
            <?php endif; ?>
          </a>
        </li>
      </ul>
    </div>
  </div>

  <?php require __DIR__ . "/admin_tabs/{$abaAtiva}.php"; ?>
</main>

<?= renderizarRodape() ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>