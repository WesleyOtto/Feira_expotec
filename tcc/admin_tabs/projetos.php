<?php
// Parcial carregado por admin.php (aba: projetos)
?>
<div class="row g-3 align-items-start">
  <div class="col-12 col-lg-4">
    <!-- Cadastrar Projeto -->
    <div class="card shadow-sm mb-3">
      <div class="card-body p-3 p-md-4">
        <h2 class="h6 fw-bold mb-3">
          <i class="bi bi-folder-plus text-primary me-2"></i>Cadastrar Projeto (EXPOTEC <?= (int) $anoSelecionado ?>)
        </h2>
        <form method="POST">
          <?= campoCsrf() ?>
          <input type="hidden" name="acao" value="cadastrar_projeto">
          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
          <input type="hidden" name="aba" value="projetos">

          <div class="mb-2">
            <label class="form-label small fw-semibold">Curso / Categoria</label>
            <select name="curso_id" class="form-select form-select-sm">
              <option value="0">Sem categoria definida</option>
              <?php foreach ($cursos as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-2">
            <label class="form-label small fw-semibold">Título do Projeto</label>
            <input type="text" name="titulo" class="form-control form-control-sm" placeholder="Ex: Sistema de Irrigação Inteligente" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Equipe / Alunos</label>
            <input type="text" name="equipe" class="form-control form-control-sm" placeholder="Ex: Ana, Bruno e Carla" required>
          </div>

          <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
            <i class="bi bi-plus-circle me-1"></i>Cadastrar Projeto
          </button>
        </form>
      </div>
    </div>

    <!-- Cadastrar / Gerenciar Cursos -->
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
          <input type="text" name="nome_curso" class="form-control form-control-sm" placeholder="Novo curso..." required>
          <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">Adicionar</button>
        </form>

        <?php if (empty($cursos)): ?>
          <p class="text-muted small mb-0">Nenhum curso cadastrado.</p>
        <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($cursos as $c): ?>
              <li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center">
                <span class="small fw-semibold"><?= e($c['nome']) ?></span>
                <form method="POST" onsubmit="return confirm('Tem certeza que deseja excluir o curso \'<?= e(addslashes($c['nome'])) ?>\'?');">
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

  <!-- Lista de Projetos -->
  <div class="col-12 col-lg-8">
    <div class="card shadow-sm">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mb-3">
          <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-kanban text-primary me-2"></i>Projetos Cadastrados (<?= count($projetosAno) ?>)
          </h2>
          <input type="search" id="filtroListaProjetosAdmin" class="form-control form-control-sm" style="max-width: 250px;" placeholder="Filtrar projeto, equipe ou curso...">
        </div>

        <?php if (empty($projetosAno)): ?>
          <p class="text-muted small mb-0">Nenhum projeto cadastrado para a EXPOTEC <?= (int) $anoSelecionado ?>.</p>
        <?php else: ?>
          <div class="lista-projetos-scroll">
            <table class="table table-sm table-hover align-middle mb-0" id="tabelaProjetosAdmin">
              <thead>
                <tr>
                  <th>Curso</th>
                  <th>Título / Equipe</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($projetosAno as $p): ?>
                  <tr data-busca="<?= e($p['curso_nome'] . ' ' . $p['titulo'] . ' ' . $p['equipe']) ?>">
                    <td class="small text-muted"><?= e($p['curso_nome']) ?></td>
                    <td>
                      <div class="fw-semibold small text-break"><?= e($p['titulo']) ?></div>
                      <div class="text-muted small text-break"><?= e($p['equipe']) ?></div>
                    </td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm py-0 px-2 btn-editar-projeto"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarProjeto"
                                data-id="<?= (int) $p['id'] ?>"
                                data-titulo="<?= e($p['titulo']) ?>"
                                data-equipe="<?= e($p['equipe']) ?>"
                                data-curso-id="<?= (int) ($p['curso_id'] ?? 0) ?>"
                                title="Editar Projeto">
                          <i class="bi bi-pencil-square"></i>
                        </button>

                        <form method="POST" onsubmit="return confirm('Tem certeza que deseja excluir permanentemente o projeto \'<?= e(addslashes($p['titulo'])) ?>\' e todas as suas notas?');">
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
          <label class="form-label small fw-semibold">Curso / Categoria</label>
          <select name="curso_id" id="modalProjCursoId" class="form-select form-select-sm">
            <option value="0">Sem categoria definida</option>
            <?php foreach ($cursos as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-semibold">Título do Projeto</label>
          <input type="text" name="titulo" id="modalProjTitulo" class="form-control form-control-sm" required>
        </div>

        <div class="mb-0">
          <label class="form-label small fw-semibold">Equipe / Alunos</label>
          <input type="text" name="equipe" id="modalProjEquipe" class="form-control form-control-sm" required>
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
      document.getElementById('modalProjCursoId').value = btn.dataset.cursoId || '0';
      document.getElementById('modalProjTitulo').value = btn.dataset.titulo || '';
      document.getElementById('modalProjEquipe').value = btn.dataset.equipe || '';
    });
  });

  const inpFiltro = document.getElementById('filtroListaProjetosAdmin');
  inpFiltro?.addEventListener('input', () => {
    const termo = normalizar(inpFiltro.value);
    document.querySelectorAll('#tabelaProjetosAdmin tbody tr').forEach((tr) => {
      tr.classList.toggle('d-none', termo !== '' && !normalizar(tr.dataset.busca).includes(termo));
    });
  });
})();
</script>