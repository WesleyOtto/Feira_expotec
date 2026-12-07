<?php

class Curso
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function cadastrar(string $nome): bool
    {
        return $this->criar($nome);
    }

    public function criar(string $nome): bool
    {
        $stmt = $this->pdo->prepare('INSERT INTO cursos (nome) VALUES (:nome)');
        return $stmt->execute(['nome' => trim($nome)]);
    }

    public function listarTodos(): array
    {
        $stmt = $this->pdo->query('SELECT id, nome FROM cursos ORDER BY nome ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function excluir(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM cursos WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}