<?php

class Criterio
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listarTodos(?int $ano = null): array
    {
        if ($ano !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT id, nome, descricao, peso, nota_maxima, ano
                 FROM criterios
                 WHERE ano = :ano
                 ORDER BY id ASC'
            );
            $stmt->execute(['ano' => $ano]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $this->pdo->query(
            'SELECT id, nome, descricao, peso, nota_maxima, ano
             FROM criterios
             ORDER BY ano DESC, id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function criar(string $nome, ?string $descricao, float $peso, float $notaMaxima, int $ano): void
    {
        $descLimpa = trim((string) $descricao);
        $stmt = $this->pdo->prepare(
            'INSERT INTO criterios (nome, descricao, peso, nota_maxima, ano)
             VALUES (:nome, :descricao, :peso, :nota_maxima, :ano)'
        );
        $stmt->execute([
            'nome'        => trim($nome),
            'descricao'   => $descLimpa !== '' ? $descLimpa : null,
            'peso'        => $peso,
            'nota_maxima' => $notaMaxima,
            'ano'         => $ano,
        ]);
    }

    public function editar(int $id, string $nome, ?string $descricao, float $peso, float $notaMaxima): void
    {
        $descLimpa = trim((string) $descricao);
        $stmt = $this->pdo->prepare(
            'UPDATE criterios
             SET nome = :nome, descricao = :descricao, peso = :peso, nota_maxima = :nota_maxima
             WHERE id = :id'
        );
        $stmt->execute([
            'nome'        => trim($nome),
            'descricao'   => $descLimpa !== '' ? $descLimpa : null,
            'peso'        => $peso,
            'nota_maxima' => $notaMaxima,
            'id'          => $id,
        ]);
    }

    public function copiarDeAno(int $anoOrigem, int $anoDestino): int
    {
        if ($anoOrigem === $anoDestino) {
            throw new RuntimeException('O ano de origem e de destino devem ser diferentes.');
        }

        $originais = $this->listarTodos($anoOrigem);
        if (empty($originais)) {
            throw new RuntimeException("Nenhum critério encontrado na edição {$anoOrigem} para importar.");
        }

        $stmtInsert = $this->pdo->prepare(
            'INSERT INTO criterios (nome, descricao, peso, nota_maxima, ano)
             VALUES (:nome, :descricao, :peso, :nota_maxima, :ano)'
        );

        $copiados = 0;
        foreach ($originais as $crit) {
            $stmtInsert->execute([
                'nome'        => $crit['nome'],
                'descricao'   => $crit['descricao'],
                'peso'        => $crit['peso'],
                'nota_maxima' => $crit['nota_maxima'],
                'ano'         => $anoDestino,
            ]);
            $copiados++;
        }

        return $copiados;
    }

    public function excluir(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM criterios WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}