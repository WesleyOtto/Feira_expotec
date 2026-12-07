<?php

class Usuario
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function autenticar(string $usuario, string $senha): ?array
    {
        $usuarioLimpo = trim($usuario);

        $stmt = $this->pdo->prepare(
            'SELECT usuario, nome, senha, perfil, COALESCE(ativo, 1) AS ativo
             FROM login
             WHERE usuario = :usuario
             LIMIT 1'
        );
        $stmt->execute(['usuario' => $usuarioLimpo]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        if ((int) ($user['ativo'] ?? 1) !== 1) {
            throw new RuntimeException('Este usuário está inativo. Procure a coordenação da feira.');
        }

        $senhaBanco = (string) $user['senha'];
        $valida = password_verify($senha, $senhaBanco) || hash_equals($senhaBanco, $senha);

        if (!$valida) {
            return null;
        }

        // Atualiza automaticamente senhas antigas em texto puro para hash seguro
        if (!password_get_info($senhaBanco)['algo']) {
            $this->alterarSenha($user['usuario'], $senha);
        }

        unset($user['senha']);
        return $user;
    }

    public function login(string $usuario, string $senha): ?array
    {
        $user = $this->autenticar($usuario, $senha);
        if (!$user) {
            return null;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        session_regenerate_id(true);
        $_SESSION['usuario'] = $user['usuario'];
        $_SESSION['nome']    = $user['nome'];
        $_SESSION['perfil']  = $user['perfil'];
        $_SESSION['logado']  = true;

        return $user;
    }

    public static function estaLogado(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        return !empty($_SESSION['logado']) && !empty($_SESSION['usuario']);
    }

    public static function perfilAtual(): string
    {
        if (!self::estaLogado()) {
            return '';
        }

        return strtolower(trim((string) ($_SESSION['perfil'] ?? '')));
    }

    public static function destinoPorPerfil(?string $perfil = null): string
    {
        $perfilNormalizado = strtolower(trim((string) ($perfil ?? self::perfilAtual())));
        return $perfilNormalizado === 'admin' ? 'admin.php' : 'avaliador.php';
    }

    public static function exigirPerfil(string $perfilEsperado, string $redirect = 'index.php'): void
    {
        if (!self::estaLogado()) {
            header("Location: {$redirect}");
            exit;
        }

        if (self::perfilAtual() !== strtolower(trim($perfilEsperado))) {
            header('Location: ' . self::destinoPorPerfil());
            exit;
        }
    }

    public static function logout(string $redirect = 'index.php'): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        header("Location: {$redirect}");
        exit;
    }

    public function cadastrarAvaliador(string $usuario, string $nome, string $senha): bool
    {
        $usuarioLimpo = trim($usuario);
        if (mb_strlen($usuarioLimpo) > 100) {
            throw new RuntimeException('O login do usuário deve ter no máximo 100 caracteres.');
        }

        $hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            'INSERT INTO login (usuario, nome, senha, perfil, ativo)
             VALUES (:usuario, :nome, :senha, "avaliador", 1)'
        );

        return $stmt->execute([
            'usuario' => $usuarioLimpo,
            'nome'    => trim($nome),
            'senha'   => $hash,
        ]);
    }

    public function cadastrarAdministrador(string $usuario, string $nome, string $senha): bool
    {
        $usuarioLimpo = trim($usuario);
        if (mb_strlen($usuarioLimpo) > 100) {
            throw new RuntimeException('O login do administrador deve ter no máximo 100 caracteres.');
        }

        $hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            'INSERT INTO login (usuario, nome, senha, perfil, ativo)
             VALUES (:usuario, :nome, :senha, "admin", 1)'
        );

        return $stmt->execute([
            'usuario' => $usuarioLimpo,
            'nome'    => trim($nome),
            'senha'   => $hash,
        ]);
    }

    public function listarAvaliadores(bool $incluirInativos = false): array
    {
        $sql = 'SELECT usuario, nome, perfil, COALESCE(ativo, 1) AS ativo, criado_em
                FROM login
                WHERE perfil = "avaliador"';

        if (!$incluirInativos) {
            $sql .= ' AND COALESCE(ativo, 1) = 1';
        }

        $sql .= ' ORDER BY ativo DESC, nome ASC, usuario ASC';

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarAdministradores(): array
    {
        $stmt = $this->pdo->query(
            'SELECT usuario, nome, perfil, criado_em
             FROM login
             WHERE perfil = "admin"
             ORDER BY nome ASC, usuario ASC'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function alterarStatusAvaliador(string $usuario, bool $ativo): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE login
             SET ativo = :ativo
             WHERE usuario = :usuario AND perfil = "avaliador"'
        );

        return $stmt->execute([
            'ativo'   => $ativo ? 1 : 0,
            'usuario' => trim($usuario),
        ]);
    }

    public function alterarSenha(string $usuario, string $novaSenha): bool
    {
        $hash = password_hash($novaSenha, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            'UPDATE login SET senha = :senha WHERE usuario = :usuario'
        );

        return $stmt->execute([
            'usuario' => trim($usuario),
            'senha'   => $hash,
        ]);
    }

    public function excluirAvaliador(string $usuario): bool
    {
        $usuarioLimpo = trim($usuario);

        $delVinc = $this->pdo->prepare('DELETE FROM avaliador_projetos WHERE usuario_avaliador = :usuario');
        $delVinc->execute(['usuario' => $usuarioLimpo]);

        $stmt = $this->pdo->prepare("DELETE FROM login WHERE usuario = :usuario AND perfil = 'avaliador'");
        return $stmt->execute(['usuario' => $usuarioLimpo]);
    }

    public function excluirAdministrador(string $usuarioAlvo, string $usuarioLogado): bool
    {
        $alvoLimpo   = trim($usuarioAlvo);
        $logadoLimpo = trim($usuarioLogado);

        if ($alvoLimpo === '') {
            throw new RuntimeException('Administrador inválido para exclusão.');
        }

        if (strcasecmp($alvoLimpo, $logadoLimpo) === 0) {
            throw new RuntimeException('Você não pode excluir sua própria conta de administrador.');
        }

        $totalAdmins = (int) $this->pdo->query("SELECT COUNT(*) FROM login WHERE perfil = 'admin'")->fetchColumn();
        if ($totalAdmins <= 1) {
            throw new RuntimeException('Não é possível excluir o único administrador do sistema.');
        }

        $stmt = $this->pdo->prepare("DELETE FROM login WHERE usuario = :usuario AND perfil = 'admin'");
        return $stmt->execute(['usuario' => $alvoLimpo]);
    }
}