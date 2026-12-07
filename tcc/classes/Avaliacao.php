<?php

class Avaliacao
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function salvarNota(
        string $usuarioAvaliador,
        int $projetoId,
        int $criterioId,
        float $nota,
        ?string $comentario = null
    ): bool {
        $usuarioLimpo = trim($usuarioAvaliador);

        // Garante que o projeto realmente pertence a esse avaliador
        $check = $this->pdo->prepare(
            'SELECT 1 FROM avaliador_projetos
             WHERE usuario_avaliador = :usuario AND projeto_id = :projeto_id LIMIT 1'
        );
        $check->execute([
            'usuario'    => $usuarioLimpo,
            'projeto_id' => $projetoId,
        ]);

        if (!$check->fetchColumn()) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO avaliacoes (usuario_avaliador, projeto_id, criterio_id, nota, comentario)
             VALUES (:usuario, :projeto_id, :criterio_id, :nota, :comentario)
             ON DUPLICATE KEY UPDATE
                 nota = VALUES(nota),
                 comentario = VALUES(comentario)'
        );

        return $stmt->execute([
            'usuario'     => $usuarioLimpo,
            'projeto_id'  => $projetoId,
            'criterio_id' => $criterioId,
            'nota'        => $nota,
            'comentario'  => $comentario !== null ? trim($comentario) : null,
        ]);
    }
}