<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/auth.php';

iniciarSessaoSegura();

if (usuarioEstaAutenticado()) {
    header('Location: index.php');
    exit;
}

$erro = null;
$emailPreenchido = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailPreenchido = trim($_POST['email'] ?? '');
    $senha = (string) ($_POST['senha'] ?? '');

    if ($emailPreenchido === '' || $senha === '') {
        $erro = 'Preencha o e-mail e a senha para entrar.';
    } else {
        try {
            $pdo = getDbConnection();
            $usuario = autenticarUsuario($pdo, $emailPreenchido, $senha);

            if ($usuario !== null) {
                header('Location: index.php');
                exit;
            }

            $erro = 'E-mail ou senha invalidos.';
        } catch (Throwable $e) {
            $erro = 'Erro ao conectar ao banco de dados: ' . $e->getMessage();
        }
    }
}

function escaparLogin(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechOS — Login</title>
    <style>
        :root {
            --bg: #090d16;
            --card: #111827;
            --text: #f1f5f9;
            --muted: #94a3b8;
            --border: rgba(148, 163, 184, 0.16);
            --input-bg: #0b1120;
            --input-border: rgba(148, 163, 184, 0.24);
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --radius: 14px;
            --shadow: 0 18px 40px rgba(2, 6, 23, 0.65);
        }

        * { box-sizing: border-box; }

        body {
            font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background:
                radial-gradient(circle at 20% 15%, rgba(59, 130, 246, 0.18) 0%, transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(20, 184, 166, 0.12) 0%, transparent 42%),
                var(--bg);
            color: var(--text);
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 28px 26px;
            box-shadow: var(--shadow);
        }

        .brand-pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #93c5fd;
            background: rgba(59, 130, 246, 0.16);
            border: 1px solid rgba(96, 165, 250, 0.28);
            padding: 5px 11px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        h1 { margin: 0; font-size: 24px; letter-spacing: -0.02em; color: #f8fafc; }
        .subtitle { margin: 6px 0 20px; color: var(--muted); font-size: 14px; }

        .campo { margin-bottom: 14px; }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 13px;
            color: #cbd5e1;
        }

        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--input-border);
            border-radius: 9px;
            background: var(--input-bg);
            color: var(--text);
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        input::placeholder { color: #64748b; }

        input:focus {
            outline: none;
            border-color: #60a5fa;
            background: #0f172a;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.22);
        }

        button {
            width: 100%;
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            border: none;
            border-radius: 9px;
            cursor: pointer;
            margin-top: 8px;
            padding: 12px 18px;
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.32);
            transition: transform 0.1s ease, background 0.15s ease;
        }

        button:hover { background: var(--primary-hover); }
        button:active { transform: translateY(1px); }

        .alerta-erro {
            background: rgba(239, 68, 68, 0.14);
            color: #fca5a5;
            border: 1px solid rgba(248, 113, 113, 0.35);
            padding: 11px 14px;
            border-radius: 9px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <span class="brand-pill">TechOS • Acesso ao Sistema</span>
        <h1>Entrar no Painel</h1>
        <p class="subtitle">Informe o seu e-mail e senha para gerir ordens de servico.</p>

        <?php if ($erro !== null): ?>
            <div class="alerta-erro"><?= escaparLogin($erro) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="campo">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required autofocus placeholder="seuemail@techos.local" value="<?= escaparLogin($emailPreenchido) ?>">
            </div>

            <div class="campo">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required placeholder="Digite a sua senha">
            </div>

            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>