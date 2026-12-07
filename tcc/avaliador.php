<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/Classes/Usuario.php';
require_once __DIR__ . '/Classes/Projeto.php';
require_once __DIR__ . '/Classes/Criterio.php';
require_once __DIR__ . '/Classes/Avaliacao.php';

Usuario::exigirPerfil('avaliador');

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$usuarioLogado = (string) $_SESSION['usuario'];
$nomeLogado    = (string) ($_SESSION['nome'] ?? $usuarioLogado);
$logoPath      = obterLogoInstitucional();

$projetoModel   = new Projeto($pdo);
$criterioModel  = new Criterio($pdo);
$avaliacaoModel = new Avaliacao($pdo);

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

$mensagem   = '';
$tipoAlerta = 'success';

// Recupera mensagem flash após redirecionamento PRG
if (!empty($_SESSION['flash_aval_msg'])) {
    $mensagem   = (string) $_SESSION['flash_aval_msg'];
    $tipoAlerta = (string) ($_SESSION['flash_aval_tipo'] ?? 'success');
    unset($_SESSION['flash_aval_msg'], $_SESSION['flash_aval_tipo']);
}

// Carrega critérios da edição
$criterios = $criterioModel->listarTodos($anoSelecionado);

// Processa gravação definitiva após a etapa de revisão (com redirecionamento PRG para evitar reenvio no F5)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'confirmar_avaliacao') {
    try {
        validarCsrf();

        $stmtAtivo = $pdo->prepare('SELECT ativo FROM login WHERE usuario = ? LIMIT 1');
        $stmtAtivo->execute([$usuarioLogado]);
        $statusAval = $stmtAtivo->fetchColumn();
        if ($statusAval !== false && (int) $statusAval !== 1) {
            throw new RuntimeException('Seu acesso de avaliador está inativo. Procure a coordenação.');
        }

        $projetoId  = (int) ($_POST['projeto_id'] ?? 0);
        $notasPost  = $_POST['notas'] ?? [];
        $comentario = trim((string) ($_POST['comentario'] ?? ''));

        if ($projetoId <= 0) {
            throw new RuntimeException('Projeto inválido selecionado.');
        }

        if (empty($criterios)) {
            throw new RuntimeException('Não há critérios cadastrados para esta edição.');
        }

        $idsPermitidos = $projetoModel->buscarIdsAtribuidos($usuarioLogado, $anoSelecionado);
        if (!in_array($projetoId, $idsPermitidos, true)) {
            throw new RuntimeException('Você não está vinculado à banca deste projeto.');
        }

        $pdo->beginTransaction();
        try {
            foreach ($criterios as $cr) {
                $cid     = (int) $cr['id'];
                $notaMax = (float) $cr['nota_maxima'];

                if (!isset($notasPost[$cid]) || $notasPost[$cid] === '') {
                    throw new RuntimeException("Preencha a nota do critério: {$cr['nome']}.");
                }

                $valorBruto = str_replace(',', '.', trim((string) $notasPost[$cid]));
                if (!is_numeric($valorBruto)) {
                    throw new RuntimeException("Valor numérico inválido no critério: {$cr['nome']}.");
                }

                $notaFloat = round((float) $valorBruto, 2);
                if ($notaFloat < 0 || $notaFloat > $notaMax) {
                    throw new RuntimeException(
                        "A nota do critério \"{$cr['nome']}\" deve estar entre 0 e " . number_format($notaMax, 1, ',', '.') . '.'
                    );
                }

                $salvou = $avaliacaoModel->salvarNota(
                    $usuarioLogado,
                    $projetoId,
                    $cid,
                    $notaFloat,
                    $comentario !== '' ? $comentario : null
                );

                if (!$salvou) {
                    throw new RuntimeException('Não foi possível registrar uma das notas.');
                }
            }

            $pdo->prepare('DELETE FROM avaliacoes_resetadas WHERE projeto_id = ? AND LOWER(TRIM(usuario_avaliador)) = LOWER(TRIM(?))')
                ->execute([$projetoId, $usuarioLogado]);

            $pdo->commit();

            $_SESSION['flash_aval_msg']  = 'Avaliação registrada com sucesso!';
            $_SESSION['flash_aval_tipo'] = 'success';
            header('Location: avaliador.php?ano=' . (int) $anoSelecionado);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    } catch (RuntimeException $e) {
        $_SESSION['flash_aval_msg']  = $e->getMessage();
        $_SESSION['flash_aval_tipo'] = 'danger';
        header('Location: avaliador.php?ano=' . (int) $anoSelecionado);
        exit;
    } catch (Throwable $e) {
        error_log('Erro ao salvar avaliação: ' . $e->getMessage());
        $_SESSION['flash_aval_msg']  = 'Erro interno ao salvar avaliação. Tente novamente.';
        $_SESSION['flash_aval_tipo'] = 'danger';
        header('Location: avaliador.php?ano=' . (int) $anoSelecionado);
        exit;
    }
}

// Carrega projetos atribuídos ao avaliador no ano selecionado
$projetosBanca = $projetoModel->listarPorAvaliador($usuarioLogado, $anoSelecionado);

// Verifica se há projetos com solicitação de reavaliação pela coordenação
$projetosResetadosMap = [];
$projetosResetadosLista = [];
if (!empty($projetosBanca)) {
    $idsProj = array_map(static fn($p) => (int) $p['id'], $projetosBanca);
    $placeholders = implode(',', array_fill(0, count($idsProj), '?'));

    $stmtRes = $pdo->prepare(
        "SELECT DISTINCT ar.projeto_id
         FROM avaliacoes_resetadas ar
         WHERE LOWER(TRIM(ar.usuario_avaliador)) = LOWER(TRIM(?))
           AND ar.projeto_id IN ({$placeholders})"
    );
    $stmtRes->execute(array_merge([$usuarioLogado], $idsProj));

    foreach ($stmtRes->fetchAll(PDO::FETCH_COLUMN) as $pidRes) {
        $projetosResetadosMap[(int) $pidRes] = true;
    }

    foreach ($projetosBanca as $p) {
        if (!empty($projetosResetadosMap[(int) $p['id']])) {
            $projetosResetadosLista[] = $p;
        }
    }
}

// Carrega notas e comentários já salvos pelo avaliador nesses projetos
$notasSalvasPorProjeto = [];
$comentarioPorProjeto  = [];
$mediasPorProjeto      = [];

if (!empty($projetosBanca)) {
    $idsProj = array_map(static fn($p) => (int) $p['id'], $projetosBanca);
    $placeholders = implode(',', array_fill(0, count($idsProj), '?'));

    $stmtNotas = $pdo->prepare(
        "SELECT projeto_id, criterio_id, nota, comentario
         FROM avaliacoes
         WHERE usuario_avaliador = ? AND projeto_id IN ({$placeholders})"
    );
    $stmtNotas->execute(array_merge([$usuarioLogado], $idsProj));

    foreach ($stmtNotas->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pid = (int) $row['projeto_id'];
        $cid = (int) $row['criterio_id'];
        $notasSalvasPorProjeto[$pid][$cid] = (float) $row['nota'];

        if (!empty($row['comentario']) && !isset($comentarioPorProjeto[$pid])) {
            $comentarioPorProjeto[$pid] = (string) $row['comentario'];
        }
    }

    // Calcula a MÉDIA ARITMÉTICA simples (escala 0 a 10) de cada projeto já avaliado
    foreach ($projetosBanca as $p) {
        $pid = (int) $p['id'];
        $notasProj = $notasSalvasPorProjeto[$pid] ?? [];
        if (empty($notasProj) || empty($criterios)) {
            continue;
        }

        $somaNotas = 0.0;
        $qtdCriteriosAvaliados = 0;

        foreach ($criterios as $cr) {
            $cid = (int) $cr['id'];
            if (!isset($notasProj[$cid])) {
                continue;
            }
            $notaMax = max(0.0001, (float) $cr['nota_maxima']);
            $notaEscala10 = ($notasProj[$cid] / $notaMax) * 10.0;

            $somaNotas += $notaEscala10;
            $qtdCriteriosAvaliados++;
        }

        if ($qtdCriteriosAvaliados > 0) {
            $mediasPorProjeto[$pid] = round($somaNotas / $qtdCriteriosAvaliados, 2);
        }
    }
}

$totalAtribuidos = count($projetosBanca);
$totalAvaliados  = count($mediasPorProjeto);
$totalPendentes  = max(0, $totalAtribuidos - $totalAvaliados);

$cursosBanca = [];
foreach ($projetosBanca as $p) {
    $cid = (int) ($p['curso_id'] ?? 0);
    $cursosBanca[$cid] = $p['curso_nome'] ?? 'Geral';
}
asort($cursosBanca);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Painel do Avaliador — EXPOTEC <?= (int) $anoSelecionado ?></title>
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
    .card-projeto {
      transition: transform 0.15s ease, box-shadow 0.15s ease;
      border-left: 4px solid #cbd5e1;
    }
    .card-projeto.pendente {
      border-left-color: #f59e0b;
    }
    .card-projeto.reavaliar {
      border-left-color: #dc2626;
    }
    .card-projeto.avaliado {
      border-left-color: #16a34a;
    }
    .card-projeto:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08) !important;
    }
    .criterio-box {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 0.75rem;
      padding: 0.9rem;
    }
    .nota-input {
      font-size: 1.15rem;
      font-weight: 700;
      text-align: center;
    }
    .atalho-nota {
      min-width: 36px;
      font-weight: 600;
      padding-left: 0.45rem;
      padding-right: 0.45rem;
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
            <span class="small text-light opacity-75">Painel do Avaliador</span>
          </div>
          <h1 class="h5 fw-bold mb-0 mt-1"><?= e($nomeLogado) ?></h1>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <form method="GET" class="m-0">
          <select name="ano" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
            <?php foreach ($anosDisponiveis as $aOpt): ?>
              <option value="<?= (int) $aOpt ?>" <?= (int) $aOpt === $anoSelecionado ? 'selected' : '' ?>>
                Edição <?= (int) $aOpt ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>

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

  <?php if (!empty($projetosResetadosLista)): ?>
    <div class="alert alert-danger shadow-sm border-danger" role="alert">
      <div class="d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-octagon-fill fs-5 mt-1"></i>
        <div>
          <div class="fw-bold">Atenção: A coordenação zerou a sua avaliação anterior nos seguintes projetos:</div>
          <ul class="mb-1 mt-1 small">
            <?php foreach ($projetosResetadosLista as $pRes): ?>
              <li><strong><?= e($pRes['titulo']) ?></strong> (<?= e($pRes['equipe']) ?>)</li>
            <?php endforeach; ?>
          </ul>
          <div class="small">Por favor, abra o(s) projeto(s) marcado(s) como <strong>Reavaliação Solicitada</strong> e envie as notas novamente.</div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Resumo da Banca -->
  <div class="row g-2 g-md-3 mb-4">
    <div class="col-4">
      <div class="card border-0 shadow-sm text-center p-2 p-md-3">
        <div class="small text-muted fw-semibold">Minha Banca</div>
        <div class="fs-4 fw-bold text-primary"><?= $totalAtribuidos ?></div>
      </div>
    </div>
    <div class="col-4">
      <div class="card border-0 shadow-sm text-center p-2 p-md-3">
        <div class="small text-muted fw-semibold">Pendentes</div>
        <div class="fs-4 fw-bold text-warning"><?= $totalPendentes ?></div>
      </div>
    </div>
    <div class="col-4">
      <div class="card border-0 shadow-sm text-center p-2 p-md-3">
        <div class="small text-muted fw-semibold">Avaliados</div>
        <div class="fs-4 fw-bold text-success"><?= $totalAvaliados ?></div>
      </div>
    </div>
  </div>

  <?php if (empty($projetosBanca)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 text-center text-muted">
        <i class="bi bi-clipboard-x fs-1 d-block mb-2"></i>
        <p class="mb-0">Nenhum projeto foi atribuído à sua banca na <strong>EXPOTEC <?= (int) $anoSelecionado ?></strong> até o momento.</p>
      </div>
    </div>
  <?php else: ?>
    <!-- Filtros Rápidos -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body p-3">
        <div class="row g-2">
          <div class="col-12 col-md-4">
            <select id="filtroStatusAvaliador" class="form-select form-select-sm">
              <option value="todos">Todos os Projetos (<?= $totalAtribuidos ?>)</option>
              <option value="pendente">Apenas Pendentes (<?= $totalPendentes ?>)</option>
              <option value="avaliado">Apenas Já Avaliados (<?= $totalAvaliados ?>)</option>
            </select>
          </div>
          <div class="col-12 col-md-4">
            <select id="filtroCursoAvaliador" class="form-select form-select-sm">
              <option value="todos">Todos os Cursos</option>
              <?php foreach ($cursosBanca as $cid => $cnome): ?>
                <option value="<?= (int) $cid ?>"><?= e($cnome) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-4">
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
              <input type="search" id="filtroTextoAvaliador" class="form-control" placeholder="Buscar título ou alunos...">
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Lista de Projetos -->
    <div class="row g-3" id="listaProjetosAvaliador">
      <?php foreach ($projetosBanca as $proj): ?>
        <?php
          $pid             = (int) $proj['id'];
          $cid             = (int) ($proj['curso_id'] ?? 0);
          $jaAvaliado      = isset($mediasPorProjeto[$pid]);
          $foiResetado     = !$jaAvaliado && !empty($projetosResetadosMap[$pid]);
          $statusKey       = $jaAvaliado ? 'avaliado' : 'pendente';
          $classeCard      = $jaAvaliado ? 'avaliado' : ($foiResetado ? 'reavaliar' : 'pendente');
          $notasJson       = json_encode($notasSalvasPorProjeto[$pid] ?? new stdClass(), JSON_UNESCAPED_UNICODE);
          $comentarioSalvo = $comentarioPorProjeto[$pid] ?? '';
          $buscaTexto      = $proj['titulo'] . ' ' . $proj['equipe'] . ' ' . $proj['curso_nome'];
        ?>
        <div class="col-12 col-md-6 item-projeto-banca"
             data-status="<?= $statusKey ?>"
             data-curso-id="<?= $cid ?>"
             data-busca="<?= e($buscaTexto) ?>">
          <div class="card border-0 shadow-sm h-100 card-projeto <?= $classeCard ?>">
            <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                  <span class="badge bg-light text-secondary border"><?= e($proj['curso_nome']) ?></span>
                  <?php if ($jaAvaliado): ?>
                    <span class="badge bg-success">
                      <i class="bi bi-check-circle-fill me-1"></i>Média: <?= number_format($mediasPorProjeto[$pid], 2, ',', '.') ?>
                    </span>
                  <?php elseif ($foiResetado): ?>
                    <span class="badge bg-danger">
                      <i class="bi bi-arrow-repeat me-1"></i>Reavaliação Solicitada
                    </span>
                  <?php else: ?>
                    <span class="badge bg-warning text-dark">
                      <i class="bi bi-hourglass-split me-1"></i>Pendente
                    </span>
                  <?php endif; ?>
                </div>

                <!-- Título em negrito e nome dos alunos/equipe logo abaixo -->
                <h2 class="h6 fw-bold text-dark mb-1 text-break"><?= e($proj['titulo']) ?></h2>
                <p class="small text-muted mb-3 text-break">
                  <i class="bi bi-people me-1"></i><?= e($proj['equipe']) ?>
                </p>
              </div>

              <button type="button"
                      class="btn <?= $jaAvaliado ? 'btn-outline-success' : ($foiResetado ? 'btn-danger' : 'btn-primary') ?> btn-sm fw-semibold w-100 btn-abrir-avaliacao"
                      data-bs-toggle="modal"
                      data-bs-target="#modalAvaliarProjeto"
                      data-projeto-id="<?= $pid ?>"
                      data-titulo="<?= e($proj['titulo']) ?>"
                      data-equipe="<?= e($proj['equipe']) ?>"
                      data-curso="<?= e($proj['curso_nome']) ?>"
                      data-notas="<?= e($notasJson) ?>"
                      data-comentario="<?= e($comentarioSalvo) ?>">
                <i class="bi <?= $jaAvaliado ? 'bi-pencil-square' : 'bi-clipboard2-check' ?> me-1"></i>
                <?= $jaAvaliado ? 'Revisar / Editar Avaliação' : ($foiResetado ? 'Reavaliar Projeto Agora' : 'Avaliar Projeto') ?>
              </button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div id="avisoVazioAvaliador" class="alert alert-light border text-center text-muted small mt-3 d-none">
      Nenhum projeto encontrado para o filtro selecionado.
    </div>
  <?php endif; ?>
</main>

<?= renderizarRodape() ?>

<!-- MODAL DE AVALIAÇÃO COM ETAPA DE REVISÃO -->
<div class="modal fade" id="modalAvaliarProjeto" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form method="POST" action="avaliador.php?ano=<?= (int) $anoSelecionado ?>" id="formAvaliacaoProjeto" class="modal-content border-0 shadow-lg">
      <?= campoCsrf() ?>
      <input type="hidden" name="acao" value="confirmar_avaliacao">
      <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
      <input type="hidden" name="projeto_id" id="modalAvalProjetoId">

      <div class="modal-header bg-dark text-white">
        <div>
          <span class="badge bg-primary mb-1" id="modalAvalCurso"></span>
          <h3 class="modal-title h6 fw-bold mb-0" id="modalAvalTitulo"></h3>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="modal-body p-3 p-md-4">
        <p class="small text-muted mb-3 pb-2 border-bottom">
          <i class="bi bi-people me-1"></i><span id="modalAvalEquipe"></span>
        </p>

        <?php if (empty($criterios)): ?>
          <div class="alert alert-warning small mb-0">
            Nenhum critério de avaliação foi configurado pela coordenação para esta edição.
          </div>
        <?php else: ?>
          <!-- ETAPA 1: LANÇAMENTO DE NOTAS -->
          <div id="etapaLancamentoNotas">
            <div class="d-flex flex-column gap-3 mb-3">
              <?php foreach ($criterios as $cr): ?>
                <?php
                  $cid     = (int) $cr['id'];
                  $notaMax = (float) $cr['nota_maxima'];
                ?>
                <div class="criterio-box"
                     data-criterio-id="<?= $cid ?>"
                     data-nome="<?= e($cr['nome']) ?>"
                     data-max="<?= $notaMax ?>">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <label for="inputNota_<?= $cid ?>" class="fw-bold small text-dark mb-0">
                      <?= e($cr['nome']) ?>
                    </label>
                    <span class="badge bg-secondary-subtle text-dark">
                      Nota de 0 a <?= number_format($notaMax, 1, ',', '.') ?>
                    </span>
                  </div>

                  <?php if (!empty($cr['descricao'])): ?>
                    <p class="small text-muted mb-2"><?= e($cr['descricao']) ?></p>
                  <?php endif; ?>

                  <div class="row g-2 align-items-center mt-1">
                    <div class="col-12 col-sm-3">
                      <input type="number"
                             step="0.1"
                             min="0"
                             max="<?= $notaMax ?>"
                             name="notas[<?= $cid ?>]"
                             id="inputNota_<?= $cid ?>"
                             class="form-control nota-input input-nota-criterio"
                             data-criterio-id="<?= $cid ?>"
                             placeholder="0.0"
                             required>
                    </div>
                    <div class="col-12 col-sm-9">
                      <div class="d-flex flex-wrap gap-1">
                        <?php
                          $atalhos = [];
                          for ($i = 0; $i <= 10; $i++) {
                              $atalhos[] = ($notaMax == 10.0) ? (float) $i : round(($notaMax * $i) / 10.0, 1);
                          }
                        ?>
                        <?php foreach ($atalhos as $valAtalho): ?>
                          <button type="button"
                                  class="btn btn-outline-secondary btn-sm atalho-nota"
                                  data-target="inputNota_<?= $cid ?>"
                                  data-valor="<?= $valAtalho ?>">
                            <?= ($notaMax == 10.0) ? (int) $valAtalho : number_format($valAtalho, 1, ',', '.') ?>
                          </button>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Parecer / Observação Opcional -->
            <div class="mb-2">
              <label for="modalAvalComentario" class="form-label small fw-semibold">
                <i class="bi bi-chat-left-text me-1"></i>Observações / Feedback para a Equipe (opcional)
              </label>
              <textarea name="comentario"
                        id="modalAvalComentario"
                        rows="2"
                        class="form-control form-control-sm"
                        placeholder="Pontos fortes, sugestões de melhoria ou observações da banca..."></textarea>
            </div>
          </div>

          <!-- ETAPA 2: CONFERÊNCIA ANTES DE CONFIRMAR -->
          <div id="etapaRevisaoNotas" class="d-none">
            <div class="alert alert-info small d-flex align-items-center gap-2 mb-3">
              <i class="bi bi-info-circle-fill fs-5"></i>
              <span>Confira as notas lançadas abaixo antes de confirmar o envio definitivo (Média Aritmética).</span>
            </div>

            <div class="table-responsive mb-3">
              <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Critério</th>
                    <th class="text-center">Nota Lançada</th>
                    <th class="text-center">Escala 0–10</th>
                  </tr>
                </thead>
                <tbody id="tabelaResumoRevisao"></tbody>
              </table>
            </div>

            <div id="boxResumoComentario" class="p-2 rounded bg-light border small mb-2 d-none">
              <strong>Observação da banca:</strong> <span id="textoResumoComentario"></span>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="modal-footer bg-light d-flex justify-content-between align-items-center">
        <div>
          <span class="small text-muted d-block">Média Aritmética (0 a 10):</span>
          <strong class="fs-4 text-primary" id="displayMediaParcial">0,00</strong>
        </div>

        <div class="d-flex gap-2">
          <button type="button" class="btn btn-secondary btn-sm" id="btnCancelarModal" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="btnVoltarEdicao">
            <i class="bi bi-arrow-left me-1"></i>Voltar e Corrigir
          </button>
          <?php if (!empty($criterios)): ?>
            <button type="button" class="btn btn-primary btn-sm fw-semibold px-3" id="btnAvancarRevisao">
              Revisar Notas <i class="bi bi-arrow-right ms-1"></i>
            </button>
            <button type="submit" class="btn btn-success btn-sm fw-semibold px-3 d-none" id="btnConfirmarEnvio">
              <i class="bi bi-check2-circle me-1"></i>Confirmar Avaliação
            </button>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
  function normalizar(str) {
    return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  const filtroStatus = document.getElementById('filtroStatusAvaliador');
  const filtroCurso  = document.getElementById('filtroCursoAvaliador');
  const filtroTexto  = document.getElementById('filtroTextoAvaliador');
  const cardsBanca   = Array.from(document.querySelectorAll('.item-projeto-banca'));
  const avisoVazio   = document.getElementById('avisoVazioAvaliador');

  function filtrarCardsBanca() {
    if (cardsBanca.length === 0) return;
    const st = filtroStatus?.value || 'todos';
    const cr = filtroCurso?.value || 'todos';
    const tx = normalizar(filtroTexto?.value || '');
    let visiveis = 0;

    cardsBanca.forEach((card) => {
      const ok = (st === 'todos' || st === card.dataset.status)
              && (cr === 'todos' || cr === card.dataset.cursoId)
              && (tx === '' || normalizar(card.dataset.busca).includes(tx));
      card.classList.toggle('d-none', !ok);
      if (ok) visiveis++;
    });

    avisoVazio?.classList.toggle('d-none', visiveis > 0);
  }

  filtroStatus?.addEventListener('change', filtrarCardsBanca);
  filtroCurso?.addEventListener('change', filtrarCardsBanca);
  filtroTexto?.addEventListener('input', filtrarCardsBanca);

  const caixasCriterios = Array.from(document.querySelectorAll('.criterio-box'));
  const displayMedia    = document.getElementById('displayMediaParcial');
  const etapaLancamento = document.getElementById('etapaLancamentoNotas');
  const etapaRevisao    = document.getElementById('etapaRevisaoNotas');
  const btnCancelar     = document.getElementById('btnCancelarModal');
  const btnVoltar       = document.getElementById('btnVoltarEdicao');
  const btnAvancar      = document.getElementById('btnAvancarRevisao');
  const btnConfirmar    = document.getElementById('btnConfirmarEnvio');
  const tabelaResumo    = document.getElementById('tabelaResumoRevisao');
  const inputComentario = document.getElementById('modalAvalComentario');
  const boxResumoCom    = document.getElementById('boxResumoComentario');
  const txtResumoCom    = document.getElementById('textoResumoComentario');

  function destacarBotaoAtalho(box, valorAtual) {
    box.querySelectorAll('.atalho-nota').forEach((btn) => {
      const valBtn = parseFloat(btn.dataset.valor || '0');
      const ativo = !Number.isNaN(valorAtual) && Math.abs(valBtn - valorAtual) < 0.001;
      btn.classList.toggle('btn-primary', ativo);
      btn.classList.toggle('btn-outline-secondary', !ativo);
    });
  }

  function recalcularMediaParcial() {
    let somaNotas = 0;
    let qtdPreenchidos = 0;

    caixasCriterios.forEach((box) => {
      const input = box.querySelector('.input-nota-criterio');
      const max   = parseFloat(box.dataset.max || '10') || 10;
      const raw   = (input?.value || '').trim();
      const val   = raw === '' ? Number.NaN : parseFloat(raw.replace(',', '.'));

      destacarBotaoAtalho(box, val);

      if (!Number.isNaN(val) && val >= 0) {
        const notaEscala10 = (val / max) * 10;
        somaNotas += notaEscala10;
        qtdPreenchidos++;
      }
    });

    const media = qtdPreenchidos > 0 ? (somaNotas / qtdPreenchidos) : 0;
    if (displayMedia) {
      displayMedia.textContent = media.toFixed(2).replace('.', ',');
    }
  }

  function mostrarEtapaLancamento() {
    etapaLancamento?.classList.remove('d-none');
    etapaRevisao?.classList.add('d-none');
    btnCancelar?.classList.remove('d-none');
    btnVoltar?.classList.add('d-none');
    btnAvancar?.classList.remove('d-none');
    btnConfirmar?.classList.add('d-none');
  }

  document.querySelectorAll('.btn-abrir-avaliacao').forEach((btn) => {
    btn.addEventListener('click', () => {
      mostrarEtapaLancamento();
      document.getElementById('modalAvalProjetoId').value = btn.dataset.projetoId || '';
      document.getElementById('modalAvalTitulo').textContent = btn.dataset.titulo || '';
      document.getElementById('modalAvalEquipe').textContent = btn.dataset.equipe || '';
      document.getElementById('modalAvalCurso').textContent = btn.dataset.curso || '';
      if (inputComentario) {
        inputComentario.value = btn.dataset.comentario || '';
      }

      let notas = {};
      try {
        notas = JSON.parse(btn.dataset.notas || '{}');
      } catch (e) {
        notas = {};
      }

      caixasCriterios.forEach((box) => {
        const cid = box.dataset.criterioId;
        const input = box.querySelector('.input-nota-criterio');
        if (input) {
          input.value = notas[cid] !== undefined ? notas[cid] : '';
        }
      });

      recalcularMediaParcial();
    });
  });

  document.querySelectorAll('.atalho-nota').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.target);
      if (target) {
        target.value = btn.dataset.valor;
        recalcularMediaParcial();
      }
    });
  });

  document.querySelectorAll('.input-nota-criterio').forEach((inp) => {
    inp.addEventListener('input', recalcularMediaParcial);
  });

  btnAvancar?.addEventListener('click', () => {
    let valido = true;
    let htmlLinhas = '';

    for (const box of caixasCriterios) {
      const input = box.querySelector('.input-nota-criterio');
      const nome  = box.dataset.nome || '';
      const max   = parseFloat(box.dataset.max || '10') || 10;
      const raw   = (input?.value || '').trim();
      const val   = raw === '' ? Number.NaN : parseFloat(raw.replace(',', '.'));

      if (Number.isNaN(val) || val < 0 || val > max) {
        input?.reportValidity();
        input?.focus();
        valido = false;
        break;
      }

      const nota10 = (val / max) * 10;
      htmlLinhas += `
        <tr>
          <td class="small fw-semibold">${nome}</td>
          <td class="text-center fw-bold">${val.toFixed(1).replace('.', ',')} / ${max.toFixed(1).replace('.', ',')}</td>
          <td class="text-center text-primary fw-bold">${nota10.toFixed(2).replace('.', ',')}</td>
        </tr>`;
    }

    if (!valido) return;

    if (tabelaResumo) tabelaResumo.innerHTML = htmlLinhas;

    const comTexto = (inputComentario?.value || '').trim();
    if (comTexto !== '') {
      if (txtResumoCom) txtResumoCom.textContent = comTexto;
      boxResumoCom?.classList.remove('d-none');
    } else {
      boxResumoCom?.classList.add('d-none');
    }

    etapaLancamento?.classList.add('d-none');
    etapaRevisao?.classList.remove('d-none');
    btnCancelar?.classList.add('d-none');
    btnVoltar?.classList.remove('d-none');
    btnAvancar?.classList.add('d-none');
    btnConfirmar?.classList.remove('d-none');
  });

  btnVoltar?.addEventListener('click', mostrarEtapaLancamento);

  document.getElementById('formAvaliacaoProjeto')?.addEventListener('submit', () => {
    if (btnConfirmar) {
      btnConfirmar.disabled = true;
      btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Salvando...';
    }
  });
})();
</script>
</body>
</html>