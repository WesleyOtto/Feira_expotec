<?php
// Parcial carregado por admin.php (aba: criterios)
?>
<div class="row g-3 align-items-start">
  <div class="col-12 col-lg-5">
    <div class="card shadow-sm mb-3">
      <div class="card-body p-3 p-md-4">
        <h2 class="h6 fw-bold mb-2">
          <i class="bi bi-plus-circle-fill text-primary me-2"></i>Novo Critério (EXPOTEC <?= (int) $anoSelecionado ?>)
        </h2>
        <p class="small text-muted mb-3">
          A nota final do avaliador será calculada pela <strong>média aritmética simples</strong> de todos os critérios ativos.
        </p>

        <form method="POST">
          <?= campoCsrf() ?>
          <input type="hidden" name="acao" value="cadastrar_criterio">
          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
          <input type="hidden" name="aba" value="criterios">

          <div class="mb-2">
            <label class="form-label small fw-semibold">Nome do Critério</label>
            <input type="text" name="nome_criterio" class="form-control form-control-sm" placeholder="Ex: Inovação e Aplicabilidade" required>
          </div>

          <div class="mb-2">
            <label class="form-label small fw-semibold">Descrição (opcional)</label>
            <input type="text" name="descricao_criterio" class="form-control form-control-sm" placeholder="Orientações para o avaliador...">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Nota Máxima</label>
            <input type="number" name="nota_maxima" class="form-control form-control-sm" step="0.5" min="1" value="10" required>
          </div>

          <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Adicionar Critério</button>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body p-3 p-md-4">
        <h2 class="h6 fw-bold mb-2">
          <i class="bi bi-copy text-secondary me-2"></i>Importar de Outra Edição
        </h2>
        <form method="POST" class="d-flex gap-2">
          <?= campoCsrf() ?>
          <input type="hidden" name="acao" value="importar_criterios">
          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
          <input type="hidden" name="aba" value="criterios">
          <select name="ano_origem" class="form-select form-select-sm" required>
            <option value="">Copiar critérios de...</option>
            <?php foreach ($anosDisponiveis as $aOpt): ?>
              <?php if ((int) $aOpt !== $anoSelecionado): ?>
                <option value="<?= (int) $aOpt ?>">EXPOTEC <?= (int) $aOpt ?></option>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">Importar</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-7">
    <div class="card shadow-sm">
      <div class="card-body p-3 p-md-4">
        <h2 class="h6 fw-bold mb-3">
          <i class="bi bi-list-ol text-primary me-2"></i>Critérios Ativos na EXPOTEC <?= (int) $anoSelecionado ?>
        </h2>

        <?php if (empty($criteriosAno)): ?>
          <p class="text-muted small mb-0">Nenhum critério configurado para este ano.</p>
        <?php else: ?>
          <div class="lista-projetos-scroll">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>Critério</th>
                  <th class="text-center">Escala</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($criteriosAno as $cr): ?>
                  <tr>
                    <td>
                      <div class="fw-semibold small text-break"><?= e($cr['nome']) ?></div>
                      <?php if (!empty($cr['descricao'])): ?>
                        <div class="text-muted small text-break"><?= e($cr['descricao']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="text-center small">0 a <?= number_format((float) $cr['nota_maxima'], 1, ',', '.') ?></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm py-0 px-2 btn-editar-criterio"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarCriterio"
                                data-id="<?= (int) $cr['id'] ?>"
                                data-nome="<?= e($cr['nome']) ?>"
                                data-descricao="<?= e((string) ($cr['descricao'] ?? '')) ?>"
                                data-nota-maxima="<?= (float) $cr['nota_maxima'] ?>"
                                title="Editar Critério">
                          <i class="bi bi-pencil-square"></i>
                        </button>

                        <form method="POST" onsubmit="return confirm('Excluir este critério?');">
                          <?= campoCsrf() ?>
                          <input type="hidden" name="acao" value="excluir_criterio">
                          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                          <input type="hidden" name="aba" value="criterios">
                          <input type="hidden" name="criterio_id" value="<?= (int) $cr['id'] ?>">
                          <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Excluir Critério">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: EDITAR CRITÉRIO -->
<div class="modal fade" id="modalEditarCriterio" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" class="modal-content border-0 shadow">
      <?= campoCsrf() ?>
      <div class="modal-header bg-dark text-white">
        <h3 class="modal-title h6 fw-bold mb-0">
          <i class="bi bi-pencil-square text-info me-2"></i>Editar Critério
        </h3>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="acao" value="editar_criterio">
        <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
        <input type="hidden" name="aba" value="criterios">
        <input type="hidden" name="criterio_id" id="modalCritId">

        <div class="mb-2">
          <label class="form-label small fw-semibold">Nome do Critério</label>
          <input type="text" name="nome_criterio" id="modalCritNome" class="form-control form-control-sm" required>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-semibold">Descrição (opcional)</label>
          <input type="text" name="descricao_criterio" id="modalCritDesc" class="form-control form-control-sm">
        </div>

        <div class="mb-0">
          <label class="form-label small fw-semibold">Nota Máxima</label>
          <input type="number" name="nota_maxima" id="modalCritMax" class="form-control form-control-sm" step="0.5" min="1" required>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Salvar Alterações</button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  document.querySelectorAll('.btn-editar-criterio').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('modalCritId').value = btn.dataset.id || '';
      document.getElementById('modalCritNome').value = btn.dataset.nome || '';
      document.getElementById('modalCritDesc').value = btn.dataset.descricao || '';
      document.getElementById('modalCritMax').value = btn.dataset.notaMaxima || '10';
    });
  });
})();
</script>