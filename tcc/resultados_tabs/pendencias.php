<?php
// Parcial carregado por resultados.php (seção: pendencias)
$listaAcomp = $listaAcompanhamento ?? [];
?>
<div class="card shadow-sm">
  <div class="card-body p-3 p-md-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 mb-3">
      <div>
        <h2 class="h5 fw-bold mb-1">
          <i class="bi bi-clipboard-check text-primary me-2"></i>Conferência por Equipe / Grupo — EXPOTEC <?= (int) $anoSelecionado ?>
        </h2>
        <p class="text-muted small mb-0">
          Veja rapidamente quais avaliadores ainda precisam passar em cada equipe.
        </p>
      </div>
      <span class="badge bg-light text-dark border align-self-start align-self-md-center" id="contadorAcompanhamentoBanca">
        <?= count($listaAcomp) ?> equipe(s) exibida(s)
      </span>
    </div>

    <div class="row g-2 mb-3 no-print">
      <div class="col-12 col-md-7">
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="search" id="buscaAcompanhamentoBanca" class="form-control"
                 placeholder="Buscar por grupo, projeto ou nome do avaliador...">
        </div>
      </div>
      <div class="col-12 col-md-5">
        <select id="filtroStatusBanca" class="form-select form-select-sm">
          <option value="todos">Mostrar Todas as Equipes</option>
          <option value="pendente">Apenas com Avaliadores Faltando</option>
          <option value="concluido">Apenas Bancas Concluídas</option>
          <option value="sem_banca">Sem Avaliadores Atribuídos</option>
        </select>
      </div>
    </div>

    <?php if (empty($listaAcomp)): ?>
      <p class="text-muted small mb-0">Nenhuma equipe cadastrada para a <strong>EXPOTEC <?= (int) $anoSelecionado ?></strong>.</p>
    <?php else: ?>
      <div class="d-flex flex-column gap-2" id="listaCardsAcompanhamento">
        <?php foreach ($listaAcomp as $item): ?>
          <?php
            $qtdOk  = (int) ($item['total_avaliacoes'] ?? 0);
            $qtdTot = (int) ($item['total_atribuidos'] ?? 0);
            $pends  = $item['avaliadores_pendentes'] ?? [];
            $concls = $item['avaliadores_concluidos'] ?? [];

            if ($qtdTot === 0) {
                $statusKey   = 'sem_banca';
                $bordaClasse = 'border-secondary-subtle';
            } elseif (count($pends) > 0) {
                $statusKey   = 'pendente';
                $bordaClasse = 'border-warning';
            } else {
                $statusKey   = 'concluido';
                $bordaClasse = 'border-success-subtle';
            }

            $nomesTodosBusca = implode(' ', array_merge(
                [$item['equipe'], $item['titulo'], $item['curso_nome']],
                array_map(static fn($a) => $a['nome'], $pends),
                array_map(static fn($a) => $a['nome'], $concls)
            ));
          ?>
          <div class="p-3 rounded-3 bg-white border <?= $bordaClasse ?> card-acompanhamento-item"
               data-status="<?= $statusKey ?>"
               data-busca="<?= e($nomesTodosBusca) ?>">

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2 mb-2">
              <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span class="fw-bold fs-6 text-dark text-break"><?= e($item['equipe']) ?></span>
                  <span class="badge bg-light text-secondary border"><?= e($item['curso_nome']) ?></span>
                </div>
                <div class="small text-muted text-break"><?= e($item['titulo']) ?></div>
              </div>

              <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <?php if ($statusKey === 'sem_banca'): ?>
                  <span class="badge bg-secondary-subtle text-secondary">Sem banca definida</span>
                <?php elseif ($statusKey === 'pendente'): ?>
                  <span class="badge bg-warning text-dark">
                    <i class="bi bi-exclamation-circle me-1"></i>Falta(m) <?= count($pends) ?> de <?= $qtdTot ?>
                  </span>
                <?php else: ?>
                  <span class="badge bg-success">
                    <i class="bi bi-check-circle-fill me-1"></i>Concluído (<?= $qtdOk ?>/<?= $qtdTot ?>)
                  </span>
                <?php endif; ?>

                <?php if ($qtdOk > 0): ?>
                  <span class="badge bg-primary-subtle text-primary fw-bold">
                    Média: <?= number_format((float) $item['media_final'], 2, ',', '.') ?>
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($pends)): ?>
              <div class="mb-2 p-2 rounded-2 bg-warning-subtle text-warning-emphasis small">
                <strong><i class="bi bi-clock-history me-1"></i>Falta avaliar:</strong>
                <?= e(implode(', ', array_map(static fn($p) => $p['nome'], $pends))) ?>
              </div>
            <?php endif; ?>

            <div class="d-flex flex-wrap align-items-center gap-1">
              <?php foreach ($concls as $avOk): ?>
                <span class="chip-avaliador chip-avaliado" title="Já avaliou">
                  <i class="bi bi-check2"></i>
                  <span><?= e($avOk['nome']) ?></span>
                  <strong>(<?= number_format((float) $avOk['nota'], 2, ',', '.') ?>)</strong>
                </span>
              <?php endforeach; ?>

              <?php foreach ($pends as $avPend): ?>
                <span class="chip-avaliador chip-pendente" title="Pendente">
                  <i class="bi bi-hourglass-split"></i>
                  <span><?= e($avPend['nome']) ?></span>
                </span>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div id="avisoVazioAcompanhamento" class="alert alert-light border text-muted small text-center mt-3 d-none mb-0">
        Nenhuma equipe encontrada com esse filtro ou nome de avaliador.
      </div>
    <?php endif; ?>
  </div>
</div>