<?php
// Parcial carregado por admin.php (aba: usuarios)
?>
<div class="row g-3 align-items-start">
  <div class="col-12 col-lg-4">
    <div class="card shadow-sm sticky-coluna-esquerda">
      <div class="card-body p-3 p-md-4">
        <h2 class="h6 fw-bold mb-3">
          <i class="bi bi-person-plus-fill text-primary me-2"></i>Cadastrar Usuário
        </h2>
        <form method="POST" autocomplete="off">
          <?= campoCsrf() ?>
          <input type="hidden" name="acao" value="cadastrar_usuario">
          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
          <input type="hidden" name="aba" value="usuarios">

          <div class="mb-2">
            <label class="form-label small fw-semibold">Perfil</label>
            <select name="perfil" class="form-select form-select-sm">
              <option value="avaliador">Avaliador</option>
              <option value="admin">Administrador</option>
            </select>
          </div>

          <div class="mb-2">
            <label class="form-label small fw-semibold">Nome Completo</label>
            <input type="text" name="nome" class="form-control form-control-sm" placeholder="Ex: Profa. Nilza Silva" required>
          </div>

          <div class="mb-2">
            <label class="form-label small fw-semibold">Login (Usuário)</label>
            <input type="text" name="usuario" class="form-control form-control-sm" placeholder="Ex: nilza.silva" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Senha Inicial</label>
            <input type="password" name="senha" class="form-control form-control-sm" required>
          </div>

          <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i>Cadastrar Usuário
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-8">
    <div class="card shadow-sm mb-3">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mb-3">
          <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-person-badge text-primary me-2"></i>Avaliadores Cadastrados (<?= count($todosAvaliadores) ?>)
          </h2>
          <input type="search" id="filtroUsuariosAvaliadores" class="form-control form-control-sm" style="max-width: 250px;" placeholder="Filtrar avaliador...">
        </div>

        <?php if (empty($todosAvaliadores)): ?>
          <p class="text-muted small mb-0">Nenhum avaliador cadastrado.</p>
        <?php else: ?>
          <div class="lista-projetos-scroll" style="max-height: 400px;">
            <table class="table table-sm table-hover align-middle mb-0" id="tabelaAvaliadores">
              <thead>
                <tr>
                  <th>Nome / Login</th>
                  <th>Status</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($todosAvaliadores as $av): ?>
                  <?php
                    $ativo = ((int) ($av['ativo'] ?? 1)) === 1;
                    $qtdVinculosAno = count($vinculosPorAvaliador[$av['usuario']] ?? []);
                  ?>
                  <tr data-busca="<?= e($av['nome'] . ' ' . $av['usuario']) ?>">
                    <td>
                      <div class="fw-semibold small"><?= e($av['nome']) ?></div>
                      <div class="text-muted small">
                        <?= e($av['usuario']) ?>
                        <span class="badge bg-light text-secondary border ms-1"><?= $qtdVinculosAno ?> proj.</span>
                      </div>
                    </td>
                    <td>
                      <?php if ($ativo): ?>
                        <span class="badge bg-success-subtle text-success">Ativo</span>
                      <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary">Inativo</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm py-0 px-2 btn-abrir-modal-senha"
                                data-bs-toggle="modal"
                                data-bs-target="#modalAlterarSenha"
                                data-usuario="<?= e($av['usuario']) ?>"
                                data-nome="<?= e($av['nome']) ?>"
                                title="Trocar Senha">
                          <i class="bi bi-key-fill"></i>
                        </button>

                        <form method="POST">
                          <?= campoCsrf() ?>
                          <input type="hidden" name="acao" value="alternar_status_avaliador">
                          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                          <input type="hidden" name="aba" value="usuarios">
                          <input type="hidden" name="usuario" value="<?= e($av['usuario']) ?>">
                          <input type="hidden" name="ativo" value="<?= $ativo ? 0 : 1 ?>">
                          <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" title="<?= $ativo ? 'Inativar Avaliador' : 'Reativar Avaliador' ?>">
                            <i class="bi <?= $ativo ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i>
                          </button>
                        </form>

                        <form method="POST" onsubmit="return confirm('Excluir permanentemente este avaliador?');">
                          <?= campoCsrf() ?>
                          <input type="hidden" name="acao" value="excluir_usuario">
                          <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                          <input type="hidden" name="aba" value="usuarios">
                          <input type="hidden" name="perfil" value="avaliador">
                          <input type="hidden" name="usuario" value="<?= e($av['usuario']) ?>">
                          <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Excluir">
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

    <div class="card shadow-sm">
      <div class="card-body p-3 p-md-4">
        <h2 class="h6 fw-bold mb-3">
          <i class="bi bi-shield-lock-fill text-dark me-2"></i>Administradores (<?= count($administradores) ?>)
        </h2>
        <ul class="list-group list-group-flush">
          <?php foreach ($administradores as $adm): ?>
            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
              <div>
                <span class="fw-semibold small"><?= e($adm['nome']) ?></span>
                <span class="text-muted small ms-1">(<?= e($adm['usuario']) ?>)</span>
                <?php if (strcasecmp($adm['usuario'], $usuarioLogado) === 0): ?>
                  <span class="badge bg-primary-subtle text-primary ms-1">Você</span>
                <?php endif; ?>
              </div>

              <div class="d-inline-flex gap-1">
                <button type="button"
                        class="btn btn-outline-primary btn-sm py-0 px-2 btn-abrir-modal-senha"
                        data-bs-toggle="modal"
                        data-bs-target="#modalAlterarSenha"
                        data-usuario="<?= e($adm['usuario']) ?>"
                        data-nome="<?= e($adm['nome']) ?>"
                        title="Trocar Senha">
                  <i class="bi bi-key-fill"></i>
                </button>

                <?php if (strcasecmp($adm['usuario'], $usuarioLogado) !== 0): ?>
                  <form method="POST" onsubmit="return confirm('Excluir este administrador?');">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="acao" value="excluir_usuario">
                    <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
                    <input type="hidden" name="aba" value="usuarios">
                    <input type="hidden" name="perfil" value="admin">
                    <input type="hidden" name="usuario" value="<?= e($adm['usuario']) ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Excluir Administrador">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: TROCAR SENHA -->
<div class="modal fade" id="modalAlterarSenha" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" class="modal-content border-0 shadow">
      <?= campoCsrf() ?>
      <div class="modal-header bg-dark text-white">
        <h3 class="modal-title h6 fw-bold mb-0">
          <i class="bi bi-key-fill text-warning me-2"></i>Alterar Senha
        </h3>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="acao" value="alterar_senha">
        <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
        <input type="hidden" name="aba" value="usuarios">
        <input type="hidden" name="usuario" id="modalSenhaUsuario">

        <p class="small text-muted mb-3">
          Definindo nova senha para: <strong class="text-dark" id="modalSenhaNome"></strong>
        </p>

        <div class="mb-2">
          <label class="form-label small fw-semibold">Nova Senha</label>
          <input type="password" name="nova_senha" class="form-control form-control-sm" required>
        </div>

        <div class="mb-0">
          <label class="form-label small fw-semibold">Confirmar Nova Senha</label>
          <input type="password" name="confirmar_senha" class="form-control form-control-sm" required>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Salvar Nova Senha</button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  function normalizar(str) {
    return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  }

  document.querySelectorAll('.btn-abrir-modal-senha').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('modalSenhaUsuario').value = btn.dataset.usuario || '';
      document.getElementById('modalSenhaNome').textContent = `${btn.dataset.nome || ''} (${btn.dataset.usuario || ''})`;
    });
  });

  const inputFiltroAval = document.getElementById('filtroUsuariosAvaliadores');
  inputFiltroAval?.addEventListener('input', () => {
    const termo = normalizar(inputFiltroAval.value);
    document.querySelectorAll('#tabelaAvaliadores tbody tr').forEach((tr) => {
      const texto = normalizar(tr.dataset.busca);
      tr.classList.toggle('d-none', termo !== '' && !texto.includes(termo));
    });
  });
})();
</script>