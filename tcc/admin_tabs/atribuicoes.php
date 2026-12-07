<?php
// Parcial carregado por admin.php (aba: atribuicoes)
?>
<?php if (empty($avaliadoresAtivos) || empty($projetosAno)): ?>
  <div class="card shadow-sm">
    <div class="card-body p-4">
      <div class="alert alert-warning small mb-0">
        Cadastre pelo menos um avaliador ativo e um projeto na EXPOTEC <?= (int) $anoSelecionado ?> para fazer as atribuições.
      </div>
    </div>
  </div>
<?php else: ?>
  <form method="POST" autocomplete="off">
    <?= campoCsrf() ?>
    <input type="hidden" name="acao" value="salvar_atribuicoes">
    <input type="hidden" name="ano" value="<?= (int) $anoSelecionado ?>">
    <input type="hidden" name="aba" value="atribuicoes">

    <div class="row g-3 align-items-start">
      <div class="col-12 col-lg-5">
        <div class="card shadow-sm sticky-coluna-esquerda">
          <div class="card-body p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-primary-subtle text-primary fw-semibold">Passo 1</span>
              <a href="admin.php?ano=<?= (int) $anoSelecionado ?>&aba=status_bancas" class="btn btn-link btn-sm text-decoration-none p-0">
                <i class="bi bi-clipboard2-check me-1"></i>Status das Bancas
              </a>
            </div>

            <h2 class="h5 fw-bold mb-1">
              <i class="bi bi-person-badge-fill text-primary me-2"></i>Avaliador
            </h2>
            <p class="text-muted small mb-3">
              Busque e selecione quem vai avaliar. Ao trocar de avaliador, os projetos marcados à direita são zerados e atualizados automaticamente.
            </p>

            <div class="mb-2">
              <label for="filtroBuscaAvaliadorAtribuicao" class="form-label small fw-semibold mb-1">Buscar Avaliador</label>
              <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="search"
                       id="filtroBuscaAvaliadorAtribuicao"
                       class="form-control"
                       placeholder="Digite o nome ou login do avaliador...">
                <button type="button"
                        class="btn btn-outline-secondary d-none"
                        id="btnLimparBuscaAvaliador"
                        title="Limpar busca de avaliador">
                  <i class="bi bi-x-lg"></i>
                </button>
              </div>
              <div class="form-text small text-muted" id="contadorAvaliadoresFiltrados">
                <?= count($avaliadoresAtivos) ?> avaliador(es) disponível(is)
              </div>
            </div>

            <div class="mb-3">
              <label for="selectAvaliadorAtribuicao" class="form-label small fw-semibold">Escolha o Avaliador</label>
              <select name="usuario_avaliador" id="selectAvaliadorAtribuicao" class="form-select" required>
                <option value="">-- Selecione um avaliador --</option>
                <?php foreach ($avaliadoresAtivos as $av): ?>
                  <?php
                    $qtdAtualAv = count($vinculosPorAvaliador[$av['usuario']] ?? []);
                    $textoAv = $av['nome'] . ' (' . $av['usuario'] . ') — ' . $qtdAtualAv . ' proj.';
                  ?>
                  <option value="<?= e($av['usuario']) ?>"
                          data-busca="<?= e($av['nome'] . ' ' . $av['usuario']) ?>">
                    <?= e($textoAv) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="p-3 rounded-3 bg-light border mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">Projetos selecionados:</span>
                <span class="badge bg-primary fs-6" id="contadorProjetosMarcados">0</span>
              </div>
              <div class="small text-muted" id="resumoAvaliadorSelecionado">
                Nenhum avaliador selecionado no momento.
              </div>
            </div>

            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-primary fw-semibold py-2">
                <i class="bi bi-save me-1"></i>Salvar Atribuições do Avaliador
              </button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparSelecaoProjetos">
                <i class="bi bi-eraser me-1"></i>Desmarcar Todos os Projetos
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-7">
        <div class="card shadow-sm">
          <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <div>
                <span class="badge bg-primary-subtle text-primary fw-semibold mb-1">Passo 2</span>
                <h2 class="h5 fw-bold mb-0">
                  <i class="bi bi-folder-check text-primary me-2"></i>Projetos que ele vai avaliar (<?= (int) $anoSelecionado ?>)
                </h2>
              </div>
              <span class="small text-muted" id="contadorProjetosVisiveisAtribuicao">
                Exibindo <?= count($projetosAno) ?> projeto(s)
              </span>
            </div>

            <div class="row g-2 mb-3 bg-light p-2 rounded-3 border">
              <div class="col-12 col-sm-5">
                <label for="filtroCursoAtribuicao" class="form-label small fw-semibold mb-1">Filtrar por Curso</label>
                <select id="filtroCursoAtribuicao" class="form-select form-select-sm">
                  <option value="todos">Todos os Cursos</option>
                  <?php foreach ($cursos as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
                  <?php endforeach; ?>
                  <option value="0">Sem Categoria</option>
                </select>
              </div>
              <div class="col-12 col-sm-7">
                <label for="filtroProjetosAtribuicao" class="form-label small fw-semibold mb-1">Buscar Equipe ou Título</label>
                <div class="input-group input-group-sm">
                  <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                  <input type="search" id="filtroProjetosAtribuicao" class="form-control" placeholder="Ex: Grupo 01, Automação...">
                </div>
              </div>
            </div>

            <div class="border rounded-3 p-2" style="max-height: 480px; overflow-y: auto;">
              <?php foreach ($projetosAno as $proj): ?>
                <?php
                  $pid = (int) $proj['id'];
                  $cid = (int) ($proj['curso_id'] ?? 0);
                  $qtdBancaAtual = count($avaliadoresPorProjeto[$pid] ?? []);
                  $textoBusca = $proj['equipe'] . ' ' . $proj['titulo'] . ' ' . $proj['curso_nome'];
                ?>
                <label class="d-flex align-items-start gap-2 p-2 rounded-2 border mb-1 item-check-projeto"
                       data-curso-id="<?= $cid ?>"
                       data-busca="<?= e($textoBusca) ?>">
                  <input type="checkbox"
                         name="projetos[]"
                         value="<?= $pid ?>"
                         class="form-check-input mt-1 check-projeto-atribuicao">
                  <div class="flex-grow-1">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1">
                      <span class="fw-semibold small text-break"><?= e($proj['equipe']) ?></span>
                      <div class="d-flex align-items-center gap-1">
                        <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">
                          <?= e($proj['curso_nome']) ?>
                        </span>
                        <span class="badge <?= $qtdBancaAtual > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>" style="font-size: 0.72rem;">
                          <?= $qtdBancaAtual ?> aval.
                        </span>
                      </div>
                    </div>
                    <div class="small text-muted text-break"><?= e($proj['titulo']) ?></div>
                  </div>
                </label>
              <?php endforeach; ?>

              <div id="avisoVazioFiltroAtribuicao" class="text-center text-muted small py-4 d-none">
                Nenhum projeto encontrado neste curso ou filtro de busca.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>

  <script>
  (() => {
    function normalizar(str) {
      return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    }

    const vinculosPorAvaliador = <?= json_encode($vinculosPorAvaliador, JSON_UNESCAPED_UNICODE) ?>;
    const inputBuscaAvaliador = document.getElementById('filtroBuscaAvaliadorAtribuicao');
    const btnLimparBuscaAval = document.getElementById('btnLimparBuscaAvaliador');
    const contadorAvalFiltrados = document.getElementById('contadorAvaliadoresFiltrados');
    const selectAvaliador = document.getElementById('selectAvaliadorAtribuicao');
    const opcoesAvaliadores = selectAvaliador
      ? Array.from(selectAvaliador.querySelectorAll('option[value]:not([value=""])'))
      : [];

    const checkboxesProjetos = Array.from(document.querySelectorAll('.check-projeto-atribuicao'));
    const contadorMarcados = document.getElementById('contadorProjetosMarcados');
    const resumoAvaliadorSel = document.getElementById('resumoAvaliadorSelecionado');
    const btnLimparSelecao = document.getElementById('btnLimparSelecaoProjetos');
    const selectCursoAtribuicao = document.getElementById('filtroCursoAtribuicao');
    const inputFiltroProj = document.getElementById('filtroProjetosAtribuicao');
    const contadorVisiveisAtrib = document.getElementById('contadorProjetosVisiveisAtribuicao');
    const avisoVazioAtrib = document.getElementById('avisoVazioFiltroAtribuicao');

    function atualizarEstiloEContador() {
      let total = 0;
      checkboxesProjetos.forEach((chk) => {
        const cardLabel = chk.closest('.item-check-projeto');
        if (chk.checked) {
          total++;
          cardLabel?.classList.add('selecionado');
        } else {
          cardLabel?.classList.remove('selecionado');
        }
      });

      if (contadorMarcados) contadorMarcados.textContent = String(total);
      if (resumoAvaliadorSel && selectAvaliador) {
        if (selectAvaliador.value === '') {
          resumoAvaliadorSel.textContent = 'Nenhum avaliador selecionado no momento.';
        } else {
          const nomeSel = selectAvaliador.options[selectAvaliador.selectedIndex]?.text || selectAvaliador.value;
          resumoAvaliadorSel.textContent = `Editando banca de ${nomeSel}.`;
        }
      }
    }

    function resetarESincronizarPorAvaliador() {
      if (!selectAvaliador) return;
      const usuario = selectAvaliador.value;
      const vinculados = (vinculosPorAvaliador[usuario] || []).map(Number);

      checkboxesProjetos.forEach((chk) => { chk.checked = false; });

      if (usuario !== '') {
        checkboxesProjetos.forEach((chk) => {
          const pid = parseInt(chk.value, 10);
          if (vinculados.includes(pid)) chk.checked = true;
        });
      }
      atualizarEstiloEContador();
    }

    function filtrarOpcoesAvaliadores() {
      if (!selectAvaliador) return;
      const termo = normalizar(inputBuscaAvaliador?.value || '');
      btnLimparBuscaAval?.classList.toggle('d-none', termo === '');

      let visiveis = 0;
      let primeiraVisivel = null;

      opcoesAvaliadores.forEach((opt) => {
        const textoBusca = normalizar(opt.dataset.busca || opt.textContent || '');
        const match = termo === '' || textoBusca.includes(termo);
        opt.hidden = !match;
        opt.disabled = !match;
        if (match) {
          visiveis++;
          if (!primeiraVisivel) primeiraVisivel = opt;
        }
      });

      if (selectAvaliador.value !== '') {
        const optAtual = selectAvaliador.selectedOptions[0];
        if (optAtual && optAtual.disabled) {
          selectAvaliador.value = '';
          resetarESincronizarPorAvaliador();
        }
      }

      if (termo !== '' && visiveis === 1 && primeiraVisivel && selectAvaliador.value !== primeiraVisivel.value) {
        selectAvaliador.value = primeiraVisivel.value;
        resetarESincronizarPorAvaliador();
      }

      if (contadorAvalFiltrados) {
        contadorAvalFiltrados.textContent = termo === ''
          ? `${opcoesAvaliadores.length} avaliador(es) disponível(is)`
          : `${visiveis} de ${opcoesAvaliadores.length} avaliador(es) encontrado(s)`;
      }
    }

    function filtrarProjetosAtribuicao() {
      const cursoSel = selectCursoAtribuicao?.value || 'todos';
      const termo = normalizar(inputFiltroProj?.value || '');
      let visiveis = 0;

      checkboxesProjetos.forEach((chk) => {
        const label = chk.closest('.item-check-projeto');
        if (!label) return;
        const cursoCard = label.dataset.cursoId || '0';
        const texto = normalizar(label.dataset.busca);
        const mostrar = (cursoSel === 'todos' || cursoSel === cursoCard) && (termo === '' || texto.includes(termo));
        label.classList.toggle('d-none', !mostrar);
        if (mostrar) visiveis++;
      });

      if (contadorVisiveisAtrib) contadorVisiveisAtrib.textContent = `Exibindo ${visiveis} projeto(s)`;
      avisoVazioAtrib?.classList.toggle('d-none', visiveis > 0);
    }

    inputBuscaAvaliador?.addEventListener('input', filtrarOpcoesAvaliadores);
    btnLimparBuscaAval?.addEventListener('click', () => {
      if (!inputBuscaAvaliador) return;
      inputBuscaAvaliador.value = '';
      filtrarOpcoesAvaliadores();
      inputBuscaAvaliador.focus();
    });

    if (selectAvaliador) {
      selectAvaliador.value = '';
      resetarESincronizarPorAvaliador();
      selectAvaliador.addEventListener('change', resetarESincronizarPorAvaliador);
    }

    checkboxesProjetos.forEach((chk) => chk.addEventListener('change', atualizarEstiloEContador));
    btnLimparSelecao?.addEventListener('click', () => {
      checkboxesProjetos.forEach((chk) => { chk.checked = false; });
      atualizarEstiloEContador();
    });
    selectCursoAtribuicao?.addEventListener('change', filtrarProjetosAtribuicao);
    inputFiltroProj?.addEventListener('input', filtrarProjetosAtribuicao);
  })();
  </script>
<?php endif; ?>