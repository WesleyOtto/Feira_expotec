<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/Classes/Usuario.php';
require_once __DIR__ . '/Classes/Curso.php';
require_once __DIR__ . '/Classes/Projeto.php';
require_once __DIR__ . '/Classes/Criterio.php';

Usuario::exigirPerfil('admin');

$logoPath = obterLogoInstitucional();

$cursoModel    = new Curso($pdo);
$projetoModel  = new Projeto($pdo);
$criterioModel = new Criterio($pdo);

$anoAtual        = (int) date('Y');
$anosDisponiveis = obterAnosDisponiveis($pdo);

$anoSelecionado = isset($_GET['ano']) ? (int) $_GET['ano'] : $anoAtual;
if ($anoSelecionado <= 2000) {
    $anoSelecionado = $anoAtual;
}
if (!in_array($anoSelecionado, $anosDisponiveis, true)) {
    $anosDisponiveis[] = $anoSelecionado;
    rsort($anosDisponiveis);
}

$secoesPermitidas = ['ranking', 'pendencias'];
$secaoAtiva = (string) ($_GET['secao'] ?? 'ranking');
if (!in_array($secaoAtiva, $secoesPermitidas, true)) {
    $secaoAtiva = 'ranking';
}

$cursoFiltroId  = isset($_GET['curso_id']) ? (int) $_GET['curso_id'] : 0;
$autoRefreshSeg = isset($_GET['refresh']) ? (int) $_GET['refresh'] : 0;

$cursos       = $cursoModel->listarTodos();
$projetosAno  = $projetoModel->listarTodos($anoSelecionado);
$criteriosAno = $criterioModel->listarTodos($anoSelecionado);

$criteriosPorId = [];
foreach ($criteriosAno as $cr) {
    $criteriosPorId[(int) $cr['id']] = [
        'nota_maxima' => max(0.0001, (float) $cr['nota_maxima']),
    ];
}

// Mapeia avaliadores atribuídos a cada projeto no ano
$atribuidosPorProjeto = [];
$stmtAtrib = $pdo->prepare(
    'SELECT ap.projeto_id, ap.usuario_avaliador, COALESCE(l.nome, ap.usuario_avaliador) AS nome_avaliador
     FROM avaliador_projetos ap
     INNER JOIN projetos p ON p.id = ap.projeto_id
     LEFT JOIN login l ON l.usuario = ap.usuario_avaliador
     WHERE p.ano = :ano
     ORDER BY nome_avaliador ASC'
);
$stmtAtrib->execute(['ano' => $anoSelecionado]);

foreach ($stmtAtrib->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $pid = (int) $row['projeto_id'];
    $uAv = (string) $row['usuario_avaliador'];
    $atribuidosPorProjeto[$pid][$uAv] = (string) $row['nome_avaliador'];
}

// Busca todas as notas lançadas no ano selecionado
$notasPorProjetoAvaliador = [];
$comentariosPorProjAval   = [];

$stmtNotas = $pdo->prepare(
    'SELECT a.projeto_id, a.usuario_avaliador, a.criterio_id, a.nota, a.comentario,
            COALESCE(l.nome, a.usuario_avaliador) AS nome_avaliador
     FROM avaliacoes a
     INNER JOIN projetos p ON p.id = a.projeto_id
     LEFT JOIN login l ON l.usuario = a.usuario_avaliador
     WHERE p.ano = :ano'
);
$stmtNotas->execute(['ano' => $anoSelecionado]);

$nomesAvaliadoresExtras = [];
foreach ($stmtNotas->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $pid = (int) $row['projeto_id'];
    $uAv = (string) $row['usuario_avaliador'];
    $cid = (int) $row['criterio_id'];

    $notasPorProjetoAvaliador[$pid][$uAv][$cid] = (float) $row['nota'];
    $nomesAvaliadoresExtras[$uAv] = (string) $row['nome_avaliador'];

    $com = trim((string) ($row['comentario'] ?? ''));
    if ($com !== '' && !isset($comentariosPorProjAval[$pid][$uAv])) {
        $comentariosPorProjAval[$pid][$uAv] = $com;
    }
}

// Consolida médias (MÉDIA ARITMÉTICA), status de banca e pendências por projeto
$listaAcompanhamento  = [];
$rankingPorCurso      = [];
$totalComAlgumaNota   = 0;
$totalBancasCompletas = 0;

foreach ($projetosAno as $proj) {
    $pid       = (int) $proj['id'];
    $cidProj   = (int) ($proj['curso_id'] ?? 0);
    $nomeCurso = (string) ($proj['curso_nome'] ?? 'Sem Categoria');

    if ($cursoFiltroId > 0 && $cidProj !== $cursoFiltroId) {
        continue;
    }

    $atribuidos = $atribuidosPorProjeto[$pid] ?? [];
    $notasProj  = $notasPorProjetoAvaliador[$pid] ?? [];

    $avaliadoresConcluidos = [];
    $avaliadoresPendentes  = [];
    $somaMediasAvaliadores = 0.0;

    $todosUsuariosProjeto = $atribuidos;
    foreach ($notasProj as $uAv => $_) {
        if (!isset($todosUsuariosProjeto[$uAv])) {
            $todosUsuariosProjeto[$uAv] = $nomesAvaliadoresExtras[$uAv] ?? $uAv;
        }
    }

    foreach ($todosUsuariosProjeto as $uAv => $nomeAv) {
        $notasDoAvaliador = $notasProj[$uAv] ?? [];

        if (!empty($notasDoAvaliador) && !empty($criteriosPorId)) {
            $somaNotas = 0.0;
            $qtdCrit   = 0;

            foreach ($criteriosPorId as $cidCrit => $metaCrit) {
                if (!isset($notasDoAvaliador[$cidCrit])) {
                    continue;
                }
                $notaEscala10 = ($notasDoAvaliador[$cidCrit] / $metaCrit['nota_maxima']) * 10.0;
                $somaNotas += $notaEscala10;
                $qtdCrit++;
            }

            $mediaAvaliador = $qtdCrit > 0 ? round($somaNotas / $qtdCrit, 2) : 0.0;
            $somaMediasAvaliadores += $mediaAvaliador;

            $avaliadoresConcluidos[] = [
                'usuario'    => $uAv,
                'nome'       => $nomeAv,
                'nota'       => $mediaAvaliador,
                'comentario' => $comentariosPorProjAval[$pid][$uAv] ?? '',
            ];
        } else {
            $avaliadoresPendentes[] = [
                'usuario' => $uAv,
                'nome'    => $nomeAv,
            ];
        }
    }

    $totalAvaliacoes = count($avaliadoresConcluidos);
    $totalAtribuidos = count($todosUsuariosProjeto);
    $bancaConcluida  = ($totalAtribuidos > 0 && count($avaliadoresPendentes) === 0);
    $mediaFinal      = $totalAvaliacoes > 0 ? round($somaMediasAvaliadores / $totalAvaliacoes, 2) : 0.0;

    if ($totalAvaliacoes > 0) {
        $totalComAlgumaNota++;
    }
    if ($bancaConcluida) {
        $totalBancasCompletas++;
    }

    $itemConsolidado = [
        'id'                     => $pid,
        'equipe'                 => (string) $proj['equipe'],
        'titulo'                 => (string) $proj['titulo'],
        'curso_id'               => $cidProj,
        'curso_nome'             => $nomeCurso,
        'total_atribuidos'       => $totalAtribuidos,
        'total_avaliacoes'       => $totalAvaliacoes,
        'banca_concluida'        => $bancaConcluida,
        'media_final'            => $mediaFinal,
        'avaliadores_concluidos' => $avaliadoresConcluidos,
        'avaliadores_pendentes'  => $avaliadoresPendentes,
    ];

    $listaAcompanhamento[]         = $itemConsolidado;
    $rankingPorCurso[$nomeCurso][] = $itemConsolidado;
}

ksort($rankingPorCurso);
foreach ($rankingPorCurso as $nomeCurso => &$listaCurso) {
    usort($listaCurso, static function (array $a, array $b): int {
        $temA = $a['total_avaliacoes'] > 0 ? 1 : 0;
        $temB = $b['total_avaliacoes'] > 0 ? 1 : 0;
        if ($temA !== $temB) {
            return $temB <=> $temA;
        }
        if ($a['media_final'] !== $b['media_final']) {
            return $b['media_final'] <=> $a['media_final'];
        }
        if ($a['total_avaliacoes'] !== $b['total_avaliacoes']) {
            return $b['total_avaliacoes'] <=> $a['total_avaliacoes'];
        }
        return strcasecmp($a['equipe'], $b['equipe']);
    });
}
unset($listaCurso);

// Exportação CSV direta para Excel
if (($_GET['export'] ?? '') === 'csv') {
    $nomeArquivo = "ranking_expotec_{$anoSelecionado}.csv";
    header('Content-Type: text/csv; charset=UTF-8');
    header("Content-Disposition: attachment; filename=\"{$nomeArquivo}\"");

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'Curso / Categoria',
        'Classificacao',
        'Equipe / Grupo',
        'Titulo do Projeto',
        'Avaliacoes Concluidas',
        'Total Banca',
        'Media Final (0 a 10)',
        'Detalhamento Avaliadores',
        'Pareceres / Comentarios',
    ], ';');

    foreach ($rankingPorCurso as $nomeCurso => $listaCurso) {
        foreach ($listaCurso as $idx => $item) {
            $pos = $idx + 1;
            $detalhes = array_map(
                static fn($av) => $av['nome'] . ' (' . number_format((float) $av['nota'], 2, ',', '.') . ')',
                $item['avaliadores_concluidos']
            );
            $comentarios = [];
            foreach ($item['avaliadores_concluidos'] as $av) {
                if ($av['comentario'] !== '') {
                    $comentarios[] = $av['nome'] . ': ' . str_replace(["\r", "\n"], ' ', $av['comentario']);
                }
            }

            fputcsv($out, [
                $nomeCurso,
                $pos . 'º',
                $item['equipe'],
                $item['titulo'],
                $item['total_avaliacoes'],
                $item['total_atribuidos'],
                $item['total_avaliacoes'] > 0 ? number_format((float) $item['media_final'], 2, ',', '.') : 'Pendente',
                implode(' | ', $detalhes),
                implode(' | ', $comentarios),
            ], ';');
        }
    }

    fclose($out);
    exit;
}

$totalProjetosFiltrados = count($listaAcompanhamento);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if ($autoRefreshSeg > 0): ?>
    <meta http-equiv="refresh" content="<?= (int) $autoRefreshSeg ?>">
  <?php endif; ?>
  <title>Resultados & Ranking — EXPOTEC <?= (int) $anoSelecionado ?></title>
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
    .podium-card {
      border: 1px solid #e2e8f0;
    }
    .medalha-1 {
      background: linear-gradient(135deg, #fef9c3 0%, #fde047 100%);
      border-color: #eab308;
    }
    .medalha-2 {
      background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
      border-color: #94a3b8;
    }
    .medalha-3 {
      background: linear-gradient(135deg, #ffedd5 0%, #fed7aa 100%);
      border-color: #fb923c;
    }
    .chip-avaliador {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      border-radius: 999px;
      padding: 0.16rem 0.6rem;
      font-size: 0.76rem;
      margin: 0.12rem;
    }
    .chip-avaliado {
      background: #dcfce7;
      color: #166534;
      border: 1px solid #bbf7d0;
    }
    .chip-pendente {
      background: #fef3c7;
      color: #92400e;
      border: 1px solid #fde68a;
    }
    @media print {
      .no-print, .expotec-topbar, .btn {
        display: none !important;
      }
      body {
        background: #fff !important;
      }
      .card {
        box-shadow: none !important;
        border: 1px solid #cbd5e1 !important;
        break-inside: avoid;
      }
    }
  </style>
</head>
<body>

<header class="expotec-topbar py-3 mb-4 shadow-sm no-print">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3">
        <?php if ($logoPath !== ''): ?>
          <img src="<?= e($logoPath) ?>" alt="Logo" class="brand-logo">
        <?php else: ?>
          <div class="brand-logo d-flex align-items-center justify-content-center text-primary">
            <i class="bi bi-trophy-fill fs-4"></i>
          </div>
        <?php endif; ?>
        <div>
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-info text-dark fw-bold">APURAÇÃO & RANKING</span>
            <span class="small text-light opacity-75">EXPOTEC <?= (int) $anoSelecionado ?></span>
          </div>
          <h1 class="h5 fw-bold mb-0 mt-1">Resultados da Feira Tecnológica</h1>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="admin.php?ano=<?= (int) $anoSelecionado ?>" class="btn btn-outline-light btn-sm">
          <i class="bi bi-arrow-left me-1"></i>Coordenação
        </a>

        <a href="resultados.php?ano=<?= (int) $anoSelecionado ?>&curso_id=<?= (int) $cursoFiltroId ?>&export=csv"
           class="btn btn-success btn-sm fw-semibold">
          <i class="bi bi-file-earmark-excel-fill me-1"></i>Exportar CSV
        </a>

        <button type="button" class="btn btn-light btn-sm fw-semibold" onclick="window.print()">
          <i class="bi bi-printer-fill me-1"></i>Imprimir
        </button>

        <a href="logout.php" class="btn btn-outline-danger btn-sm">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
</header>

<main class="container pb-5 flex-grow-1">
  <!-- Barra de Filtros Globais -->
  <div class="card border-0 shadow-sm mb-3 no-print">
    <div class="card-body p-3">
      <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="secao" value="<?= e($secaoAtiva) ?>">

        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Edição</label>
          <select name="ano" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach ($anosDisponiveis as $aOpt): ?>
              <option value="<?= (int) $aOpt ?>" <?= (int) $aOpt === $anoSelecionado ? 'selected' : '' ?>>
                <?= (int) $aOpt ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-6 col-md-4">
          <label class="form-label small fw-semibold mb-1">Filtrar por Curso</label>
          <select name="curso_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="0">Todos os Cursos</option>
            <?php foreach ($cursos as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $cursoFiltroId ? 'selected' : '' ?>>
                <?= e($c['nome']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">Atualização Automática</label>
          <select name="refresh" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="0" <?= $autoRefreshSeg === 0 ? 'selected' : '' ?>>Desativada (Manual)</option>
            <option value="30" <?= $autoRefreshSeg === 30 ? 'selected' : '' ?>>A cada 30 segundos</option>
            <option value="60" <?= $autoRefreshSeg === 60 ? 'selected' : '' ?>>A cada 60 segundos</option>
          </select>
        </div>

        <div class="col-6 col-md-3 text-end">
          <a href="resultados.php?ano=<?= (int) $anoSelecionado ?>&secao=<?= e($secaoAtiva) ?>&curso_id=<?= (int) $cursoFiltroId ?>&refresh=<?= (int) $autoRefreshSeg ?>"
             class="btn btn-outline-primary btn-sm w-100">
            <i class="bi bi-arrow-clockwise me-1"></i>Atualizar Agora
          </a>
        </div>
      </form>
    </div>
  </div>

  <!-- Indicadores Gerais -->
  <div class="row g-2 g-md-3 mb-3">
    <div class="col-4">
      <div class="card border-0 shadow-sm text-center p-2 p-md-3">
        <div class="small text-muted fw-semibold">Projetos</div>
        <div class="fs-4 fw-bold text-primary"><?= $totalProjetosFiltrados ?></div>
      </div>
    </div>
    <div class="col-4">
      <div class="card border-0 shadow-sm text-center p-2 p-md-3">
        <div class="small text-muted fw-semibold">Com Nota Lançada</div>
        <div class="fs-4 fw-bold text-info"><?= $totalComAlgumaNota ?></div>
      </div>
    </div>
    <div class="col-4">
      <div class="card border-0 shadow-sm text-center p-2 p-md-3">
        <div class="small text-muted fw-semibold">Bancas 100% Concluídas</div>
        <div class="fs-4 fw-bold text-success"><?= $totalBancasCompletas ?></div>
      </div>
    </div>
  </div>

  <!-- Navegação entre Ranking e Pendências -->
  <div class="card border-0 shadow-sm mb-3 no-print">
    <div class="card-body p-2">
      <ul class="nav nav-pills gap-1">
        <li class="nav-item">
          <a class="nav-link fw-semibold <?= $secaoAtiva === 'ranking' ? 'active' : '' ?>"
             href="resultados.php?ano=<?= (int) $anoSelecionado ?>&secao=ranking&curso_id=<?= (int) $cursoFiltroId ?>&refresh=<?= (int) $autoRefreshSeg ?>">
            <i class="bi bi-trophy-fill me-1"></i>Ranking por Curso
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link fw-semibold <?= $secaoAtiva === 'pendencias' ? 'active' : '' ?>"
             href="resultados.php?ano=<?= (int) $anoSelecionado ?>&secao=pendencias&curso_id=<?= (int) $cursoFiltroId ?>&refresh=<?= (int) $autoRefreshSeg ?>">
            <i class="bi bi-clipboard-check me-1"></i>Acompanhamento de Bancas
          </a>
        </li>
      </ul>
    </div>
  </div>

  <?php require __DIR__ . "/resultados_tabs/{$secaoAtiva}.php"; ?>
</main>

<?= renderizarRodape() ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
  function normalizar(str) {
    return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  const inputBusca = document.getElementById('buscaAcompanhamentoBanca');
  const selectStatus = document.getElementById('filtroStatusBanca');
  const cards = Array.from(document.querySelectorAll('.card-acompanhamento-item'));
  const contador = document.getElementById('contadorAcompanhamentoBanca');
  const avisoVazio = document.getElementById('avisoVazioAcompanhamento');

  function filtrarAcompanhamento() {
    if (cards.length === 0) return;
    const termo = normalizar(inputBusca?.value || '');
    const status = selectStatus?.value || 'todos';
    let visiveis = 0;

    cards.forEach((card) => {
      const ok = (status === 'todos' || status === card.dataset.status)
              && (termo === '' || normalizar(card.dataset.busca).includes(termo));
      card.classList.toggle('d-none', !ok);
      if (ok) visiveis++;
    });

    if (contador) contador.textContent = `${visiveis} equipe(s) exibida(s)`;
    avisoVazio?.classList.toggle('d-none', visiveis > 0);
  }

  inputBusca?.addEventListener('input', filtrarAcompanhamento);
  selectStatus?.addEventListener('change', filtrarAcompanhamento);
})();
</script>
</body>
</html>