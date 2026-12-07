<?php
// Parcial carregado por admin.php (aba: status_bancas)
?>
<div class="card shadow-sm">
  <div class="card-body p-3 p-md-4">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
      <div>
        <h2 class="h5 fw-bold mb-1">
          <i class="bi bi-clipboard2-check-fill text-primary me-2"></i>Conferência de Projetos com e sem Avaliadores (EXPOTEC <?= (int) $anoSelecionado ?>)
        </h2>
        <p class="text-muted small mb-0">
          Verifique quais equipes já possuem banca formada e quais ainda estão sem nenhum avaliador vinculado.
        </p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-2">
          <i class="bi bi-check-circle-fill me-1"></i>Com Avaliador: <?= (int) $totalProjetosComBanca ?>
        </span>
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-2">
          <i class="bi bi-exclamation-triangle-fill me-1"></i>Sem Avaliador: <?= (int) $totalProjetosSemBanca ?>
        </span>
      </div>
    </div>

    <div class="row g-2 mb-3 bg-light p-2 rounded-3 border">
      <div class="col-12 col-md-4">
        <label for="filtroStatusBancaAdmin" class="form-label small fw-semibold mb-1">Filtrar por Situação</label>
        <select id="filtroStatusBancaAdmin" class="form-select form-select-sm">
          <option value="todos">Todos os Projetos (<?= count($projetosAno) ?>)</option>
          <option value="sem_avaliador">Somente Sem Avaliador (<?= (int) $totalProjetosSemBanca ?>)</option>
          <option value="com_avaliador">Somente Com Avaliador (<?= (int) $totalProjetosComBanca ?>)</option>
        </select>
      </div>

      <div class="col-12 col-md-4">
        <label for="filtroCursoBancaAdmin" class="form-label small fw-semibold mb-1">Filtrar por Curso / Categoria</label>
        <select id="filtroCursoBancaAdmin" class="form-select form-select-sm">
          <option value="todos">Todos os Cursos</option>
          <?php foreach ($cursos as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
          <?php endforeach; ?>
          <option value="0">Sem Categoria</option>
        </select>
      </div>

      <div class="col-12 col-md-4">
        <label for="filtroTextoBancaAdmin" class="form-label small fw-semibold mb-1">Buscar Equipe, Projeto ou Avaliador</label>
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="search" id="filtroTextoBancaAdmin" class="form-control" placeholder="Ex: Grupo 01 ou avaliador...">
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="small text-muted" id="contadorFiltradoBancas">
        Exibindo <?= count($projetosAno) ?> de <?= count($projetosAno) ?> projeto(s)
      </span>
    </div>

    <?php if (empty($projetosAno)): ?>
      <p class="text-muted small mb-0">Nenhum projeto cadastrado para a EXPOTEC <?= (int) $anoSelecionado ?>.</p>
    <?php else: ?>
      <div class="lista-projetos-scroll d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th style="width: 165px;">Status</th>
              <th>Equipe / Projeto</th>
              <th>Curso</th>
              <th>Avaliadores Atribuídos</th>
              <th class="text-end" style="width: 115px;">Ação</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($projetosAno as $proj): ?>
              <?php
                $pid          = (int) $proj['id'];
                $cid          = (int) ($proj['curso_id'] ?? 0);
                $banca        = $avaliadoresPorProjeto[$pid] ?? [];
                $temAvaliador = count($banca) > 0;
                $statusKey    = $temAvaliador ? 'com_avaliador' : 'sem_avaliador';
                $textoBusca   = $proj['equipe'] . ' ' . $proj['titulo'] . ' ' . $proj['curso_nome'] . ' ' . implode(' ', $banca);
              ?>
              <tr class="linha-status-banca-desk <?= !$temAvaliador ? 'table-danger' : '' ?>"
                  data-status="<?= $statusKey ?>"
                  data-curso-id="<?= $cid ?>"
                  data-busca="<?= e($textoBusca) ?>">
                <td>
                  <?php if ($temAvaliador): ?>
                    <span class="badge bg-success">
                      <i class="bi bi-check-circle-fill me-1"></i>Atribuído (<?= count($banca) ?>)
                    </span>
                  <?php else: ?>
                    <span class="badge bg-danger">
                      <i class="bi bi-exclamation-circle-fill me-1"></i>Sem Avaliador
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="fw-semibold small text-break"><?= e($proj['equipe']) ?></div>
                  <div class="small text-muted text-break"><?= e($proj['titulo']) ?></div>
                </td>
                <td>
                  <span class="badge bg-light text-dark border text-wrap text-start"><?= e($proj['curso_nome']) ?></span>
                </td>
                <td>
                  <?php if ($temAvaliador): ?>
                    <?php foreach ($banca as $nomeAv): ?>
                      <span class="chip-avaliador-banca">
                        <i class="bi bi-person-check-fill"></i>
                        <?= e($nomeAv) ?>
                      </span>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <span class="small text-danger fw-semibold fst-italic">Nenhum avaliador vinculado</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <a href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=atribuicoes" class="btn btn-outline-primary btn-sm py-0 px-2">
                    <i class="bi bi-plus-lg me-1"></i>Atribuir
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="lista-projetos-scroll p-2 d-md-none">
        <?php foreach ($projetosAno as $proj): ?>
          <?php
            $pid          = (int) $proj['id'];
            $cid          = (int) ($proj['curso_id'] ?? 0);
            $banca        = $avaliadoresPorProjeto[$pid] ?? [];
            $temAvaliador = count($banca) > 0;
            $statusKey    = $temAvaliador ? 'com_avaliador' : 'sem_avaliador';
            $textoBusca   = $proj['equipe'] . ' ' . $proj['titulo'] . ' ' . $proj['curso_nome'] . ' ' . implode(' ', $banca);
          ?>
          <div class="p-2 mb-2 border rounded-3 linha-status-banca-mob <?= !$temAvaliador ? 'bg-danger-subtle border-danger-subtle' : 'bg-white' ?>"
               data-status="<?= $statusKey ?>"
               data-curso-id="<?= $cid ?>"
               data-busca="<?= e($textoBusca) ?>">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
              <?php if ($temAvaliador): ?>
                <span class="badge bg-success">
                  <i class="bi bi-check-circle-fill me-1"></i>Atribuído (<?= count($banca) ?>)
                </span>
              <?php else: ?>
                <span class="badge bg-danger">
                  <i class="bi bi-exclamation-circle-fill me-1"></i>Sem Avaliador
                </span>
              <?php endif; ?>

              <a href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=atribuicoes" class="btn btn-outline-primary btn-sm py-0 px-2">
                <i class="bi bi-plus-lg me-1"></i>Atribuir
              </a>
            </div>

            <div class="fw-semibold small text-dark text-break"><?= e($proj['equipe']) ?></div>
            <div class="small text-muted text-break mb-1"><?= e($proj['titulo']) ?></div>
            <div class="small mb-1">
              <span class="badge bg-light text-dark border"><?= e($proj['curso_nome']) ?></span>
            </div>

            <?php if ($temAvaliador): ?>
              <div>
                <?php foreach ($banca as $nomeAv): ?>
                  <span class="chip-avaliador-banca">
                    <i class="bi bi-person-check-fill"></i>
                    <?= e($nomeAv) ?>
                  </span>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="small text-danger fw-semibold fst-italic">Nenhum avaliador vinculado</div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <div id="avisoVazioStatusBancas" class="alert alert-light border text-muted small text-center mt-3 d-none mb-0">
        Nenhum projeto encontrado com os filtros selecionados.
      </div>
    <?php endif; ?>

  </div>
</div>

<script>
(() => {
  function normalizar(str) {
    return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  const selectStatusBanca = document.getElementById('filtroStatusBancaAdmin');
  const selectCursoBanca  = document.getElementById('filtroCursoBancaAdmin');
  const inputTextoBanca   = document.getElementById('filtroTextoBancaAdmin');
  const linhasDesk        = Array.from(document.querySelectorAll('.linha-status-banca-desk'));
  const cardsMob          = Array.from(document.querySelectorAll('.linha-status-banca-mob'));
  const contadorBancas    = document.getElementById('contadorFiltradoBancas');
  const avisoVazioBancas  = document.getElementById('avisoVazioStatusBancas');
  const totalGeral        = linhasDesk.length;

  function filtrarStatusBancas() {
    if (totalGeral === 0) return;

    const statusFiltro = selectStatusBanca?.value || 'todos';
    const cursoFiltro  = selectCursoBanca?.value || 'todos';
    const textoFiltro  = normalizar(inputTextoBanca?.value || '');
    let visiveis = 0;

    linhasDesk.forEach((tr, idx) => {
      const statusLinha = tr.dataset.status || '';
      const cursoLinha  = tr.dataset.cursoId || '0';
      const textoLinha  = normalizar(tr.dataset.busca || '');

      const exibir = (statusFiltro === 'todos' || statusFiltro === statusLinha)
                  && (cursoFiltro === 'todos' || cursoFiltro === cursoLinha)
                  && (textoFiltro === '' || textoLinha.includes(textoFiltro));

      tr.classList.toggle('d-none', !exibir);
      if (cardsMob[idx]) {
        cardsMob[idx].classList.toggle('d-none', !exibir);
      }
      if (exibir) visiveis++;
    });

    if (contadorBancas) {
      contadorBancas.textContent = `Exibindo ${visiveis} de ${totalGeral} projeto(s)`;
    }
    avisoVazioBancas?.classList.toggle('d-none', visiveis > 0);
  }

  selectStatusBanca?.addEventListener('change', filtrarStatusBancas);
  selectCursoBanca?.addEventListener('change', filtrarStatusBancas);
  inputTextoBanca?.addEventListener('input', filtrarStatusBancas);
})();
</script>