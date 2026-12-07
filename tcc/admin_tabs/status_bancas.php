<?php
// Parcial carregado por admin.php (aba: status_bancas)
?>
<div class="row g-2 g-md-3 mb-3">
  <div class="col-4">
    <div class="card border-0 shadow-sm text-center p-2 p-md-3">
      <div class="small text-muted fw-semibold">Total de Projetos</div>
      <div class="fs-4 fw-bold text-primary"><?= count($projetosAno) ?></div>
    </div>
  </div>
  <div class="col-4">
    <div class="card border-0 shadow-sm text-center p-2 p-md-3">
      <div class="small text-muted fw-semibold">Com Banca Definida</div>
      <div class="fs-4 fw-bold text-success"><?= $totalProjetosComBanca ?></div>
    </div>
  </div>
  <div class="col-4">
    <div class="card border-0 shadow-sm text-center p-2 p-md-3">
      <div class="small text-muted fw-semibold">Sem Avaliador</div>
      <div class="fs-4 fw-bold text-danger"><?= $totalProjetosSemBanca ?></div>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body p-3 p-md-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 mb-3">
      <h2 class="h6 fw-bold mb-0">
        <i class="bi bi-clipboard2-check-fill text-primary me-2"></i>Cobertura de Avaliadores por Projeto (EXPOTEC <?= (int) $anoSelecionado ?>)
      </h2>

      <div class="d-flex flex-wrap gap-2">
        <select id="filtroCursoCobertura" class="form-select form-select-sm" style="width: auto;">
          <option value="todos">Todos os Cursos</option>
          <?php foreach ($cursos as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
          <?php endforeach; ?>
          <option value="0">Sem categoria definida</option>
        </select>

        <select id="filtroStatusCobertura" class="form-select form-select-sm" style="width: auto;">
          <option value="todos">Todos os Projetos</option>
          <option value="sem_banca">Sem Nenhum Avaliador (<?= $totalProjetosSemBanca ?>)</option>
          <option value="com_banca">Com Avaliador Atribuído (<?= $totalProjetosComBanca ?>)</option>
        </select>

        <input type="search" id="filtroBuscaCobertura" class="form-control form-control-sm" style="max-width: 230px;" placeholder="Buscar projeto ou avaliador...">

        <button type="button"
                class="btn btn-outline-danger btn-sm fw-semibold"
                data-bs-toggle="modal"
                data-bs-target="#modalResetarAvaliacoes"
                <?= $totalNotasLancadasAno === 0 ? 'disabled' : '' ?>
                title="Excluir todas as avaliações lançadas neste ano">
          <i class="bi bi-arrow-counterclockwise me-1"></i>Resetar Avaliações (<?= count($avaliacoesPorProjeto) ?>)
        </button>
      </div>
    </div>

    <?php if (empty($projetosAno)): ?>
      <p class="text-muted small mb-0">Nenhum projeto cadastrado neste ano.</p>
    <?php else: ?>
      <div class="lista-projetos-scroll">
        <table class="table table-sm table-hover align-middle mb-0" id="tabelaCoberturaBancas">
          <thead>
            <tr>
              <th>Curso</th>
              <th>Projeto / Equipe</th>
              <th>Avaliadores Vinculados</th>
              <th class="text-center">Avaliações</th>
              <th class="text-end">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($projetosAno as $p): ?>
              <?php
                $pid = (int) $p['id'];
                $cursoIdProj = (int) ($p['curso_id'] ?? 0);
                $avs = $avaliadoresPorProjeto[$pid] ?? [];
                $temBanca = !empty($avs);
                $qtdAvaliacoesProj = $avaliacoesPorProjeto[$pid] ?? 0;
                $nomesAvsBusca = array_map(static fn($item) => is_array($item) ? (string) $item['nome'] : (string) $item, $avs);
                $busca = $p['curso_nome'] . ' ' . $p['titulo'] . ' ' . $p['equipe'] . ' ' . implode(' ', $nomesAvsBusca);
              ?>
              <tr data-curso-id="<?= $cursoIdProj ?>"
                  data-cobertura="<?= $temBanca ? 'com_banca' : 'sem_banca' ?>"
                  data-busca="<?= e($busca) ?>">
                <td class="small text-muted"><?= e($p['curso_nome']) ?></td>
                <td>
                  <div class="fw-semibold small text-break"><?= e($p['titulo']) ?></div>
                  <div class="text-muted small text-break"><?= e($p['equipe']) ?></div>
                </td>
                <td>
                  <?php if ($temBanca): ?>
                    <?php foreach ($avs as $avItem): ?>
                      <?php
                        $uAvItem    = is_array($avItem) ? (string) $avItem['usuario'] : '';
                        $nomeAvItem = is_array($avItem) ? (string) $avItem['nome'] : (string) $avItem;
                        $jaLancou   = $uAvItem !== '' && !empty($avaliadoresQueJaAvaliaram[$pid][$uAvItem]);
                      ?>
                      <span class="chip-avaliador-banca">
                        <?= e($nomeAvItem) ?>
                        <?php if ($jaLancou): ?>
                          <span class="text-success" title="Já lançou nota"><i class="bi bi-check-circle-fill"></i></span>
                          <form method="POST"
                                class="d-inline m-0 p-0"
                                onsubmit="return confirm('Resetar APENAS a avaliação de <?= e(addslashes($nomeAvItem)) ?> neste projeto?');">
                            <?= campoCsrf() ?>
                            <input type="hidden" name="acao" value="resetar_avaliacao_individual">
                            <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                            <input type="hidden" name="aba" value="status_bancas">
                            <input type="hidden" name="projeto_id" value="<?= $pid ?>">
                            <input type="hidden" name="usuario_avaliador" value="<?= e($uAvItem) ?>">
                            <button type="submit"
                                    class="btn btn-link text-danger p-0 ms-1 border-0 lh-1"
                                    style="font-size: 0.78rem;"
                                    title="Zerar nota somente deste avaliador">
                              <i class="bi bi-x-circle-fill"></i>
                            </button>
                          </form>
                        <?php endif; ?>
                      </span>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <span class="badge bg-danger-subtle text-danger">Nenhum avaliador vinculado</span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <?php if ($qtdAvaliacoesProj > 0): ?>
                    <span class="badge bg-success-subtle text-success"><?= $qtdAvaliacoesProj ?> avaliada(s)</span>
                  <?php else: ?>
                    <span class="badge bg-light text-muted border">0</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <?php if ($qtdAvaliacoesProj > 0): ?>
                    <form method="POST"
                          class="d-inline"
                          onsubmit="return confirm('Tem certeza que deseja EXCLUIR TODAS as notas lançadas para o projeto \'<?= e(addslashes($p['titulo'])) ?>\'?');">
                      <?= campoCsrf() ?>
                      <input type="hidden" name="acao" value="resetar_avaliacoes_projeto">
                      <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                      <input type="hidden" name="aba" value="status_bancas">
                      <input type="hidden" name="projeto_id" value="<?= $pid ?>">
                      <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Resetar todas as notas deste projeto">
                        <i class="bi bi-eraser-fill"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- MODAL: RESETAR TODAS AS AVALIAÇÕES DO ANO (DUPLA CONFIRMAÇÃO) -->
<div class="modal fade" id="modalResetarAvaliacoes" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST"
          class="modal-content border-0 shadow"
          onsubmit="return confirm('ATENÇÃO: Todas as notas da EXPOTEC <?= (int) $anoSelecionado ?> serão excluídas permanentemente. Deseja continuar?');">
      <?= campoCsrf() ?>
      <div class="modal-header bg-danger text-white">
        <h3 class="modal-title h6 fw-bold mb-0">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>Resetar Todas as Avaliações (EXPOTEC <?= (int) $anoSelecionado ?>)
        </h3>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="acao" value="resetar_avaliacoes_ano">
        <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
        <input type="hidden" name="aba" value="status_bancas">

        <p class="small text-dark mb-2">
          Esta ação apagará <strong>todas as notas e pareceres</strong> lançados na edição <strong><?= (int) $anoSelecionado ?></strong> (ideal para limpar após testes).
        </p>
        <p class="small text-muted mb-3">
          Os usuários, cursos, projetos e critérios cadastrados <strong>não serão afetados</strong>.
        </p>

        <label for="inputConfirmacaoZerar" class="form-label small fw-bold text-danger">
          Digite <code>ZERAR</code> abaixo para liberar o botão:
        </label>
        <input type="text"
               name="confirmacao_zerar"
               id="inputConfirmacaoZerar"
               class="form-control form-control-sm"
               placeholder="ZERAR"
               autocomplete="off"
               required>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" id="btnConfirmarResetAno" class="btn btn-danger btn-sm fw-semibold" disabled>
          <i class="bi bi-trash3-fill me-1"></i>Excluir Todas as Avaliações
        </button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  function normalizar(str) {
    return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  const selCur = document.getElementById('filtroCursoCobertura');
  const selCob = document.getElementById('filtroStatusCobertura');
  const inpCob = document.getElementById('filtroBuscaCobertura');

  function filtrarCobertura() {
    const cr = selCur?.value || 'todos';
    const st = selCob?.value || 'todos';
    const tx = normalizar(inpCob?.value || '');

    document.querySelectorAll('#tabelaCoberturaBancas tbody tr').forEach((tr) => {
      const ok = (cr === 'todos' || cr === tr.dataset.cursoId)
              && (st === 'todos' || st === tr.dataset.cobertura)
              && (tx === '' || normalizar(tr.dataset.busca).includes(tx));
      tr.classList.toggle('d-none', !ok);
    });
  }

  selCur?.addEventListener('change', filtrarCobertura);
  selCob?.addEventListener('change', filtrarCobertura);
  inpCob?.addEventListener('input', filtrarCobertura);

  // Libera botão de reset geral apenas quando digitar ZERAR
  const inpZerar = document.getElementById('inputConfirmacaoZerar');
  const btnZerar = document.getElementById('btnConfirmarResetAno');
  inpZerar?.addEventListener('input', () => {
    if (btnZerar) {
      btnZerar.disabled = inpZerar.value.trim().toUpperCase() !== 'ZERAR';
    }
  });
})();
</script>