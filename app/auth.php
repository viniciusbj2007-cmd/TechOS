New-Item -ItemType Directory -Path app -Force | Out-Null

<?php

declare(strict_types=1);

function iniciarSessaoSegura(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function usuarioEstaAutenticado(): bool
{
    iniciarSessaoSegura();
    return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']);
}

function usuarioAtual(): ?array
{
    iniciarSessaoSegura();
    return $_SESSION['usuario'] ?? null;
}

function autenticarUsuario(PDO $pdo, string $email, string $senha): bool
{
    iniciarSessaoSegura();

    $sql = 'SELECT id, nome, email, senha_hash, perfil, ativo
            FROM usuarios
            WHERE email = :email AND ativo = 1
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => trim($email)]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id' => (int) $usuario['id'],
        'nome' => $usuario['nome'],
        'email' => $usuario['email'],
        'perfil' => $usuario['perfil'],
    ];

    return true;
}

function encerrarSessao(): void
{
    iniciarSessaoSegura();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'] ?? '',
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}