<?php

class Projeto
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function criar(string $titulo, string $equipe, ?int $cursoId, ?string $descricao = null, int $ano = 2026): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO projetos (titulo, equipe, curso_id, ano, descricao)
             VALUES (:titulo, :equipe, :curso_id, :ano, :descricao)'
        );

        return $stmt->execute([
            'titulo'    => trim($titulo),
            'equipe'    => trim($equipe),
            'curso_id'  => ($cursoId !== null && $cursoId > 0) ? $cursoId : null,
            'ano'       => $ano,
            'descricao' => $descricao,
        ]);
    }

    public function editar(int $id, string $titulo, string $equipe, ?int $cursoId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE projetos
             SET equipe = :equipe, titulo = :titulo, curso_id = :curso_id
             WHERE id = :id'
        );

        return $stmt->execute([
            'equipe'   => trim($equipe),
            'titulo'   => trim($titulo),
            'curso_id' => ($cursoId !== null && $cursoId > 0) ? $cursoId : null,
            'id'       => $id,
        ]);
    }

    public function listarTodos(?int $ano = null): array
    {
        $sql = 'SELECT p.id, p.titulo, p.equipe, p.curso_id, p.ano,
                       COALESCE(c.nome, "Sem Categoria") AS curso_nome
                FROM projetos p
                LEFT JOIN cursos c ON c.id = p.curso_id';
        $params = [];

        if ($ano !== null && $ano > 0) {
            $sql .= ' WHERE p.ano = :ano';
            $params['ano'] = $ano;
        }

        $sql .= ' ORDER BY p.ano DESC, c.nome ASC, p.equipe ASC, p.titulo ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function excluir(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM avaliador_projetos WHERE projeto_id = :id')->execute(['id' => $id]);
            $this->pdo->prepare('DELETE FROM avaliacoes WHERE projeto_id = :id')->execute(['id' => $id]);

            try {
                $this->pdo->prepare('DELETE FROM avaliacoes_enviadas WHERE projeto_id = :id')->execute(['id' => $id]);
            } catch (PDOException $e) {
                // Ignora caso a tabela auxiliar não exista
            }

            $stmt = $this->pdo->prepare('DELETE FROM projetos WHERE id = :id');
            $ok = $stmt->execute(['id' => $id]);

            $this->pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Define os projetos de um avaliador apenas para o ano informado.
     * @param int[] $projetoIds
     */
    public function definirProjetosDoAvaliador(string $usuarioAvaliador, array $projetoIds, ?int $ano = null): void
    {
        $projetoIds = array_values(array_unique(array_filter(array_map('intval', $projetoIds), static fn($id) => $id > 0)));

        $this->pdo->beginTransaction();
        try {
            if ($ano !== null && $ano > 0) {
                $del = $this->pdo->prepare(
                    'DELETE ap FROM avaliador_projetos ap
                     INNER JOIN projetos p ON p.id = ap.projeto_id
                     WHERE ap.usuario_avaliador = :usuario AND p.ano = :ano'
                );
                $del->execute([
                    'usuario' => $usuarioAvaliador,
                    'ano'     => $ano,
                ]);
            } else {
                $del = $this->pdo->prepare(
                    'DELETE FROM avaliador_projetos WHERE usuario_avaliador = :usuario'
                );
                $del->execute(['usuario' => $usuarioAvaliador]);
            }

            if (!empty($projetoIds)) {
                if ($ano !== null && $ano > 0) {
                    $placeholders = implode(',', array_fill(0, count($projetoIds), '?'));
                    $stmtValid = $this->pdo->prepare("SELECT id FROM projetos WHERE ano = ? AND id IN ({$placeholders})");
                    $stmtValid->execute(array_merge([$ano], $projetoIds));
                    $idsValidos = $stmtValid->fetchAll(PDO::FETCH_COLUMN);
                } else {
                    $idsValidos = $projetoIds;
                }

                $ins = $this->pdo->prepare(
                    'INSERT INTO avaliador_projetos (usuario_avaliador, projeto_id) VALUES (:usuario, :projeto_id)'
                );
                foreach ($idsValidos as $projetoId) {
                    $ins->execute([
                        'usuario'    => $usuarioAvaliador,
                        'projeto_id' => (int) $projetoId,
                    ]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function buscarIdsAtribuidos(string $usuarioAvaliador, ?int $ano = null): array
    {
        $sql = 'SELECT ap.projeto_id
                FROM avaliador_projetos ap
                INNER JOIN projetos p ON p.id = ap.projeto_id
                WHERE ap.usuario_avaliador = :usuario';
        $params = ['usuario' => $usuarioAvaliador];

        if ($ano !== null && $ano > 0) {
            $sql .= ' AND p.ano = :ano';
            $params['ano'] = $ano;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function listarPorAvaliador(string $usuarioAvaliador, ?int $ano = null): array
    {
        $sql = 'SELECT p.id, p.titulo, p.equipe, p.curso_id, p.ano,
                       COALESCE(c.nome, "Geral") AS curso_nome
                FROM projetos p
                INNER JOIN avaliador_projetos ap ON ap.projeto_id = p.id
                LEFT JOIN cursos c ON c.id = p.curso_id
                WHERE ap.usuario_avaliador = :usuario';
        $params = ['usuario' => $usuarioAvaliador];

        if ($ano !== null && $ano > 0) {
            $sql .= ' AND p.ano = :ano';
            $params['ano'] = $ano;
        }

        $sql .= ' ORDER BY p.equipe ASC, p.titulo ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}