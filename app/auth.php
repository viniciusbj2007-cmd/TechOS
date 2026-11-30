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

    return !empty($_SESSION['usuario_id']);
}

function exigirAutenticacao(string $loginUrl = 'login.php'): void
{
    if (!usuarioEstaAutenticado()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

function autenticarUsuario(PDO $pdo, string $email, string $senha): ?array
{
    $sql = 'SELECT id, nome, email, senha_hash, perfil, ativo
            FROM usuarios
            WHERE email = :email
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => trim($email)]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        return null;
    }

    if (isset($usuario['ativo']) && (int) $usuario['ativo'] !== 1) {
        return null;
    }

    $hashArmazenado = (string) ($usuario['senha_hash'] ?? '');
    $senhaValida = false;

    if ($hashArmazenado !== '' && password_verify($senha, $hashArmazenado)) {
        $senhaValida = true;
    } elseif ($hashArmazenado !== '' && hash_equals($hashArmazenado, $senha)) {
        $senhaValida = true;
    }

    if (!$senhaValida) {
        return null;
    }

    iniciarSessaoSegura();
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_nome'] = (string) $usuario['nome'];
    $_SESSION['usuario_email'] = (string) $usuario['email'];
    $_SESSION['usuario_perfil'] = (string) $usuario['perfil'];

    return [
        'id' => (int) $usuario['id'],
        'nome' => (string) $usuario['nome'],
        'email' => (string) $usuario['email'],
        'perfil' => (string) $usuario['perfil'],
    ];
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

function usuarioAtualId(): int
{
    iniciarSessaoSegura();

    return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : 0;
}

function usuarioAtualNome(): string
{
    iniciarSessaoSegura();

    return (string) ($_SESSION['usuario_nome'] ?? 'Usuario');
}