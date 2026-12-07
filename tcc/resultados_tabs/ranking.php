<?php
// Parcial carregado por resultados.php (seção: ranking)
?>
<?php if (empty($rankingPorCurso)): ?>
  <div class="card shadow-sm">
    <div class="card-body p-4 text-center text-muted">
      <i class="bi bi-folder-x fs-2 d-block mb-2"></i>
      Nenhum projeto encontrado para a <strong>EXPOTEC <?= (int) $anoSelecionado ?></strong> com os filtros atuais.
    </div>
  </div>
<?php else: ?>
  <?php foreach ($rankingPorCurso as $nomeCurso => $listaCurso): ?>
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0 text-uppercase text-primary">
          <i class="bi bi-award-fill me-2"></i><?= e($nomeCurso) ?>
        </h2>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
          <?= count($listaCurso) ?> projeto(s)
        </span>
      </div>

      <div class="card-body p-3 p-md-4">
        <?php $top3 = array_slice($listaCurso, 0, 3); ?>
        <div class="row g-2 g-md-3 mb-3">
          <?php foreach ($top3 as $idxTop => $projTop): ?>
            <?php
              $posicao       = $idxTop + 1;
              $classeMedalha = "medalha-{$posicao}";
              $temNota       = ((int) ($projTop['total_avaliacoes'] ?? 0)) > 0;
            ?>
            <div class="col-12 col-md-4">
              <div class="p-3 rounded-3 h-100 podium-card <?= $temNota ? $classeMedalha : 'bg-light border' ?>">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge bg-dark"><?= $posicao ?>º Lugar</span>
                  <span class="fw-bold fs-5">
                    <?= $temNota ? number_format((float) $projTop['media_final'], 2, ',', '.') : '—' ?>
                  </span>
                </div>
                <div class="fw-bold mb-1 text-break"><?= e($projTop['equipe']) ?></div>
                <div class="small opacity-75 mb-2 text-break"><?= e($projTop['titulo']) ?></div>
                <div class="small">
                  <?php if (!empty($projTop['banca_concluida'])): ?>
                    <span class="badge bg-success">
                      <i class="bi bi-check-circle-fill me-1"></i><?= (int) $projTop['total_avaliacoes'] ?>/<?= (int) $projTop['total_atribuidos'] ?> avaliador(es)
                    </span>
                  <?php elseif (((int) ($projTop['total_avaliacoes'] ?? 0)) > 0): ?>
                    <span class="badge bg-warning text-dark">
                      <i class="bi bi-hourglass-split me-1"></i>Média por <?= (int) $projTop['total_avaliacoes'] ?> de <?= (int) $projTop['total_atribuidos'] ?>
                    </span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Aguardando avaliação</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 60px;">Pos.</th>
                <th>Equipe / Projeto</th>
                <th>Avaliadores que Passaram</th>
                <th class="text-center" style="width: 115px;">Divisor</th>
                <th class="text-end" style="width: 115px;">Média Final</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($listaCurso as $idxLinha => $item): ?>
                <?php
                  $pos   = $idxLinha + 1;
                  $qtd   = (int) ($item['total_avaliacoes'] ?? 0);
                  $atrib = (int) ($item['total_atribuidos'] ?? 0);
                ?>
                <tr>
                  <td class="fw-bold"><?= $pos ?>º</td>
                  <td>
                    <div class="fw-semibold text-break"><?= e($item['equipe']) ?></div>
                    <div class="small text-muted text-break"><?= e($item['titulo']) ?></div>
                  </td>
                  <td>
                    <?php if (!empty($item['avaliadores_concluidos'])): ?>
                      <?php foreach ($item['avaliadores_concluidos'] as $avOk): ?>
                        <?php $temCom = trim((string) ($avOk['comentario'] ?? '')) !== ''; ?>
                        <span class="chip-avaliador chip-avaliado"
                              <?= $temCom ? 'title="Parecer: ' . e($avOk['comentario']) . '"' : '' ?>>
                          <i class="bi bi-check2"></i>
                          <span><?= e($avOk['nome']) ?></span>
                          <strong>(<?= number_format((float) $avOk['nota'], 2, ',', '.') ?>)</strong>
                          <?php if ($temCom): ?>
                            <i class="bi bi-chat-dots-fill text-success ms-1"></i>
                          <?php endif; ?>
                        </span>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <span class="small text-muted fst-italic">Nenhuma avaliação enviada</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <?php if ($qtd > 0): ?>
                      <span class="badge <?= !empty($item['banca_concluida']) ? 'bg-success-subtle text-success' : 'bg-info-subtle text-info-emphasis' ?>">
                        <?= $qtd ?>/<?= $atrib ?> aval.
                      </span>
                    <?php else: ?>
                      <span class="badge bg-light text-muted border">0/<?= $atrib ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end fw-bold fs-6">
                    <?= $qtd > 0
                        ? number_format((float) $item['media_final'], 2, ',', '.')
                        : '<span class="text-muted fw-normal small">Pendente</span>' ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>