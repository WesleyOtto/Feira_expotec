<?php
// Parcial carregado por admin.php (aba: projetos)
?>
<div class="row g-3 align-items-start">
  <div class="col-12 col-lg-4">
    <div class="sticky-coluna-esquerda">
      <div class="card shadow-sm mb-3">
        <div class="card-body p-3 p-md-4">
          <h2 class="h6 fw-bold mb-3">
            <i class="bi bi-plus-circle-fill text-primary me-2"></i>Novo Projeto / Equipe (<?= (int) $anoSelecionado ?>)
          </h2>
          <form method="POST">
            <?= campoCsrf() ?>
            <input type="hidden" name="acao" value="cadastrar_projeto">
            <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
            <input type="hidden" name="aba" value="projetos">

            <div class="mb-2">
              <label class="form-label small fw-semibold">Equipe / Grupo</label>
              <input type="text" name="equipe" class="form-control form-control-sm" placeholder="Ex: Grupo 01 - João, Maria..." required>
            </div>

            <div class="mb-2">
              <label class="form-label small fw-semibold">Título do Projeto</label>
              <input type="text" name="titulo" class="form-control form-control-sm" placeholder="Ex: Sistema de Monitoramento Agrícola" required>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold">Curso / Categoria</label>
              <select name="curso_id" class="form-select form-select-sm">
                <option value="0">-- Sem Categoria --</option>
                <?php foreach ($cursos as $c): ?>
                  <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
              <i class="bi bi-plus-lg me-1"></i>Cadastrar Projeto
            </button>
          </form>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-body p-3 p-md-4">
          <h2 class="h6 fw-bold mb-3">
            <i class="bi bi-tags-fill text-secondary me-2"></i>Cursos / Categorias (<?= count($cursos) ?>)
          </h2>
          <form method="POST" class="d-flex gap-2 mb-3">
            <?= campoCsrf() ?>
            <input type="hidden" name="acao" value="cadastrar_curso">
            <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
            <input type="hidden" name="aba" value="projetos">
            <input type="text" name="nome_curso" class="form-control form-control-sm" placeholder="Nome do curso..." required>
            <button type="submit" class="btn btn-dark btn-sm">Adicionar</button>
          </form>

          <?php if (empty($cursos)): ?>
            <p class="text-muted small mb-0">Nenhum curso cadastrado.</p>
          <?php else: ?>
            <ul class="list-group list-group-flush" style="max-height: 220px; overflow-y: auto;">
              <?php foreach ($cursos as $c): ?>
                <li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center gap-2">
                  <span class="small fw-semibold text-break"><?= e($c['nome']) ?></span>
                  <form method="POST" onsubmit="return confirm('Excluir este curso?');">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="acao" value="excluir_curso">
                    <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                    <input type="hidden" name="aba" value="projetos">
                    <input type="hidden" name="curso_id" value="<?= (int) $c['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Excluir Curso">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-8">
    <div class="card shadow-sm">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-folder-fill text-primary me-2"></i>Projetos Cadastrados — EXPOTEC <?= (int) $anoSelecionado ?>
          </h2>
          <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="contadorProjetosCadastrados">
            Exibindo <?= count($projetosAno) ?> de <?= count($projetosAno) ?>
          </span>
        </div>

        <div class="row g-2 mb-3 bg-light p-2 rounded-3 border">
          <div class="col-12 col-sm-5">
            <label for="filtroCursoAbaProjetos" class="form-label small fw-semibold mb-1">Filtrar por Curso</label>
            <select id="filtroCursoAbaProjetos" class="form-select form-select-sm">
              <option value="todos">Todos os Cursos (<?= count($projetosAno) ?>)</option>
              <?php foreach ($cursos as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
              <?php endforeach; ?>
              <option value="0">Sem Categoria</option>
            </select>
          </div>

          <div class="col-12 col-sm-7">
            <label for="filtroTextoAbaProjetos" class="form-label small fw-semibold mb-1">Buscar Equipe ou Título</label>
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
              <input type="search" id="filtroTextoAbaProjetos" class="form-control" placeholder="Digite equipe, aluno ou tema...">
              <button type="button" class="btn btn-outline-secondary d-none" id="btnLimparFiltroAbaProjetos" title="Limpar filtro">
                <i class="bi bi-x-lg"></i>
              </button>
            </div>
          </div>
        </div>

        <?php if (empty($projetosAno)): ?>
          <p class="text-muted small mb-0">Nenhum projeto cadastrado para esta edição.</p>
        <?php else: ?>
          <div class="lista-projetos-scroll d-none d-md-block">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th style="width: 58%;">Equipe / Projeto</th>
                  <th style="width: 26%;">Curso</th>
                  <th class="text-end" style="width: 16%;">Ações</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($projetosAno as $p): ?>
                  <?php
                    $cid       = (int) ($p['curso_id'] ?? 0);
                    $buscaProj = $p['equipe'] . ' ' . $p['titulo'] . ' ' . $p['curso_nome'];
                  ?>
                  <tr class="item-projeto-cadastrado-desk"
                      data-curso-id="<?= $cid ?>"
                      data-busca="<?= e($buscaProj) ?>">
                    <td class="py-2">
                      <div class="fw-semibold small text-dark text-break"><?= e($p['equipe']) ?></div>
                      <div class="text-muted small text-break"><?= e($p['titulo']) ?></div>
                    </td>
                    <td>
                      <span class="badge bg-light text-dark border text-wrap text-start"><?= e($p['curso_nome']) ?></span>
                    </td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm py-0 px-2 btn-editar-projeto"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarProjeto"
                                data-id="<?= (int) $p['id'] ?>"
                                data-equipe="<?= e($p['equipe']) ?>"
                                data-titulo="<?= e($p['titulo']) ?>"
                                data-curso-id="<?= $cid ?>"
                                title="Editar Projeto">
                          <i class="bi bi-pencil-square"></i>
                        </button>

                        <form method="POST" onsubmit="return confirm('Excluir este projeto e todas as suas avaliações?');">
                          <?= campoCsrf() ?>
                          <input type="hidden" name="acao" value="excluir_projeto">
                          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                          <input type="hidden" name="aba" value="projetos">
                          <input type="hidden" name="projeto_id" value="<?= (int) $p['id'] ?>">
                          <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Excluir Projeto">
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

          <div class="lista-projetos-scroll p-2 d-md-none">
            <?php foreach ($projetosAno as $p): ?>
              <?php
                $cid       = (int) ($p['curso_id'] ?? 0);
                $buscaProj = $p['equipe'] . ' ' . $p['titulo'] . ' ' . $p['curso_nome'];
              ?>
              <div class="p-2 mb-2 bg-white border rounded-3 item-projeto-cadastrado-mob"
                   data-curso-id="<?= $cid ?>"
                   data-busca="<?= e($buscaProj) ?>">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                  <span class="badge bg-light text-dark border text-wrap text-start"><?= e($p['curso_nome']) ?></span>
                  <div class="d-inline-flex gap-1 flex-shrink-0">
                    <button type="button"
                            class="btn btn-outline-primary btn-sm py-0 px-2 btn-editar-projeto"
                            data-bs-toggle="modal"
                            data-bs-target="#modalEditarProjeto"
                            data-id="<?= (int) $p['id'] ?>"
                            data-equipe="<?= e($p['equipe']) ?>"
                            data-titulo="<?= e($p['titulo']) ?>"
                            data-curso-id="<?= $cid ?>">
                      <i class="bi bi-pencil-square"></i>
                    </button>

                    <form method="POST" onsubmit="return confirm('Excluir este projeto e todas as suas avaliações?');">
                      <?= campoCsrf() ?>
                      <input type="hidden" name="acao" value="excluir_projeto">
                      <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                      <input type="hidden" name="aba" value="projetos">
                      <input type="hidden" name="projeto_id" value="<?= (int) $p['id'] ?>">
                      <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </div>
                <div class="fw-semibold small text-dark text-break"><?= e($p['equipe']) ?></div>
                <div class="text-muted small text-break"><?= e($p['titulo']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <div id="avisoVazioAbaProjetos" class="alert alert-light border text-muted small text-center mt-3 d-none mb-0">
            Nenhum projeto encontrado para o curso ou termo digitado.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: EDITAR PROJETO -->
<div class="modal fade" id="modalEditarProjeto" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" class="modal-content border-0 shadow">
      <?= campoCsrf() ?>
      <div class="modal-header bg-dark text-white">
        <h3 class="modal-title h6 fw-bold mb-0">
          <i class="bi bi-pencil-square text-info me-2"></i>Editar Projeto
        </h3>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="acao" value="editar_projeto">
        <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
        <input type="hidden" name="aba" value="projetos">
        <input type="hidden" name="projeto_id" id="modalProjId">

        <div class="mb-2">
          <label class="form-label small fw-semibold">Equipe / Grupo</label>
          <input type="text" name="equipe" id="modalProjEquipe" class="form-control form-control-sm" required>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-semibold">Título do Projeto</label>
          <input type="text" name="titulo" id="modalProjTitulo" class="form-control form-control-sm" required>
        </div>

        <div class="mb-0">
          <label class="form-label small fw-semibold">Curso / Categoria</label>
          <select name="curso_id" id="modalProjCursoId" class="form-select form-select-sm">
            <option value="0">-- Sem Categoria --</option>
            <?php foreach ($cursos as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
            <?php endforeach; ?>
          </select>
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
  function normalizar(str) {
    return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  document.querySelectorAll('.btn-editar-projeto').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('modalProjId').value = btn.dataset.id || '';
      document.getElementById('modalProjEquipe').value = btn.dataset.equipe || '';
      document.getElementById('modalProjTitulo').value = btn.dataset.titulo || '';
      document.getElementById('modalProjCursoId').value = btn.dataset.cursoId || '0';
    });
  });

  const selectCurso = document.getElementById('filtroCursoAbaProjetos');
  const inputTexto  = document.getElementById('filtroTextoAbaProjetos');
  const btnLimpar   = document.getElementById('btnLimparFiltroAbaProjetos');
  const contador    = document.getElementById('contadorProjetosCadastrados');
  const avisoVazio  = document.getElementById('avisoVazioAbaProjetos');
  const linhasDesk  = Array.from(document.querySelectorAll('.item-projeto-cadastrado-desk'));
  const cardsMob    = Array.from(document.querySelectorAll('.item-projeto-cadastrado-mob'));
  const totalGeral  = linhasDesk.length;

  function filtrarProjetosCadastrados() {
    if (totalGeral === 0) return;

    const cursoSel = selectCurso?.value || 'todos';
    const termo    = normalizar(inputTexto?.value || '');
    let visiveis   = 0;

    btnLimpar?.classList.toggle('d-none', cursoSel === 'todos' && termo === '');

    linhasDesk.forEach((el, idx) => {
      const cursoEl = el.dataset.cursoId || '0';
      const textoEl = normalizar(el.dataset.busca || '');
      const exibir  = (cursoSel === 'todos' || cursoSel === cursoEl) && (termo === '' || textoEl.includes(termo));

      el.classList.toggle('d-none', !exibir);
      if (cardsMob[idx]) {
        cardsMob[idx].classList.toggle('d-none', !exibir);
      }
      if (exibir) visiveis++;
    });

    if (contador) {
      contador.textContent = `Exibindo ${visiveis} de ${totalGeral}`;
    }
    avisoVazio?.classList.toggle('d-none', visiveis > 0);
  }

  selectCurso?.addEventListener('change', filtrarProjetosCadastrados);
  inputTexto?.addEventListener('input', filtrarProjetosCadastrados);
  btnLimpar?.addEventListener('click', () => {
    if (selectCurso) selectCurso.value = 'todos';
    if (inputTexto) inputTexto.value = '';
    filtrarProjetosCadastrados();
  });
})();
</script>