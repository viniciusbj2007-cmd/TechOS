<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/clientes.php';
require_once __DIR__ . '/../app/equipamentos.php';
require_once __DIR__ . '/../app/ordens_servico.php';

iniciarSessaoSegura();

if (isset($_GET['sair'])) {
    encerrarSessao();
    header('Location: login.php');
    exit;
}

exigirAutenticacao('login.php');

$erro = null;
$sucesso = null;
$ordens = [];
$clientes = [];
$equipamentos = [];
$tecnicos = [];
$historicoSelecionado = [];
$osSelecionadaId = isset($_GET['os_id']) ? (int) $_GET['os_id'] : 0;
$usuarioLogadoId = usuarioAtualId();
$usuarioLogadoNome = usuarioAtualNome();

$statusPermitidos = [
    'Aberta',
    'Em analise',
    'Aguardando peca',
    'Em execucao',
    'Concluida',
    'Cancelada',
];

$filtroBusca = trim((string) ($_GET['busca'] ?? ''));
$filtroStatus = trim((string) ($_GET['status'] ?? ''));

if ($filtroStatus !== '' && !in_array($filtroStatus, $statusPermitidos, true)) {
    $filtroStatus = '';
}

$abasPermitidas = ['os', 'nova-os', 'clientes', 'equipamentos'];
$abaAtiva = trim((string) ($_GET['aba'] ?? 'os'));
if (!in_array($abaAtiva, $abasPermitidas, true)) {
    $abaAtiva = 'os';
}

try {
    $pdo = getDbConnection();
    $autorId = $usuarioLogadoId > 0 ? $usuarioLogadoId : 1;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = $_POST['acao'] ?? '';

        if ($acao === 'criar_cliente') {
            $nome = trim($_POST['nome'] ?? '');
            $documento = trim($_POST['documento'] ?? '');
            $telefone = trim($_POST['telefone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $endereco = trim($_POST['endereco'] ?? '');

            if ($nome === '' || $documento === '' || $telefone === '') {
                $erro = 'Preencha nome, documento e telefone para cadastrar o cliente.';
            } else {
                $novoClienteId = criarCliente($pdo, [
                    'nome' => $nome,
                    'documento' => $documento,
                    'telefone' => $telefone,
                    'email' => $email,
                    'endereco' => $endereco,
                ]);
                $abaAtiva = 'clientes';
                $sucesso = "Cliente #{$novoClienteId} ({$nome}) cadastrado com sucesso!";
            }
        } elseif ($acao === 'criar_equipamento') {
            $clienteId = (int) ($_POST['cliente_id'] ?? 0);
            $tipo = trim($_POST['tipo'] ?? '');
            $marca = trim($_POST['marca'] ?? '');
            $modelo = trim($_POST['modelo'] ?? '');
            $numeroSerie = trim($_POST['numero_serie'] ?? '');

            if ($clienteId <= 0 || $tipo === '' || $marca === '' || $modelo === '') {
                $erro = 'Preencha cliente, tipo, marca e modelo para cadastrar o equipamento.';
            } else {
                $novoEquipId = criarEquipamento($pdo, [
                    'cliente_id' => $clienteId,
                    'tipo' => $tipo,
                    'marca' => $marca,
                    'modelo' => $modelo,
                    'numero_serie' => $numeroSerie,
                ]);
                $abaAtiva = 'equipamentos';
                $sucesso = "Equipamento #{$novoEquipId} ({$tipo} - {$modelo}) cadastrado com sucesso!";
            }
        } elseif ($acao === 'criar_os') {
            $clienteId = (int) ($_POST['cliente_id'] ?? 0);
            $equipamentoId = (int) ($_POST['equipamento_id'] ?? 0);
            $tecnicoId = (int) ($_POST['tecnico_id'] ?? 0);
            $defeito = trim($_POST['defeito_relatado'] ?? '');
            $prioridade = $_POST['prioridade'] ?? 'media';
            $valorTotal = $_POST['valor_total'] ?? '';

            if ($clienteId <= 0 || $equipamentoId <= 0 || $defeito === '') {
                $erro = 'Preencha cliente, equipamento e o defeito relatado para abrir a OS.';
            } else {
                $novaOsId = criarOrdemServico($pdo, [
                    'cliente_id' => $clienteId,
                    'equipamento_id' => $equipamentoId,
                    'tecnico_id' => $tecnicoId > 0 ? $tecnicoId : null,
                    'defeito_relatado' => $defeito,
                    'prioridade' => $prioridade,
                    'valor_total' => $valorTotal,
                ], $autorId);

                $osSelecionadaId = $novaOsId;
                $abaAtiva = 'os';
                $sucesso = "Ordem de servico #{$novaOsId} criada com sucesso!";
            }
        } elseif ($acao === 'atualizar_os') {
            $osId = (int) ($_POST['os_id'] ?? 0);
            $novoStatus = $_POST['status'] ?? 'Aberta';
            $diagnostico = trim($_POST['diagnostico'] ?? '');
            $solucao = trim($_POST['solucao'] ?? '');
            $observacao = trim($_POST['observacao'] ?? '');
            $valorTotal = $_POST['valor_total'] ?? '';

            if ($osId <= 0 || !in_array($novoStatus, $statusPermitidos, true)) {
                $erro = 'Selecione uma ordem de servico e um status valido para atualizar.';
            } else {
                atualizarOrdemServico($pdo, $osId, $novoStatus, $autorId, [
                    'diagnostico' => $diagnostico,
                    'solucao' => $solucao,
                    'observacao' => $observacao,
                    'valor_total' => $valorTotal,
                ]);
                $osSelecionadaId = $osId;
                $abaAtiva = 'os';
                $sucesso = "Ordem de servico #{$osId} atualizada para '{$novoStatus}'!";
            }
        }
    }

    $ordens = filtrarOrdensServico($pdo, $filtroBusca, $filtroStatus);
    $clientes = listarClientes($pdo);
    $equipamentos = listarEquipamentos($pdo);
    $tecnicos = $pdo->query("SELECT id, nome FROM usuarios WHERE perfil IN ('tecnico', 'admin') ORDER BY nome ASC")->fetchAll();

    if ($osSelecionadaId <= 0 && !empty($ordens)) {
        $osSelecionadaId = (int) $ordens[0]['id'];
    }

    if ($osSelecionadaId > 0) {
        $historicoSelecionado = listarHistoricoOrdemServico($pdo, $osSelecionadaId);
    }
} catch (Throwable $e) {
    $erro = 'Erro ao carregar dados do TechOS: ' . $e->getMessage();
}

$totalOs = count($ordens);
$osAbertas = 0;
$osEmAndamento = 0;
$osConcluidas = 0;

foreach ($ordens as $item) {
    $st = $item['status'] ?? '';
    if ($st === 'Aberta') {
        $osAbertas++;
    } elseif ($st === 'Concluida') {
        $osConcluidas++;
    } elseif ($st !== 'Cancelada') {
        $osEmAndamento++;
    }
}

$osAtual = null;
foreach ($ordens as $item) {
    if ((int) $item['id'] === $osSelecionadaId) {
        $osAtual = $item;
        break;
    }
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function classeStatus(string $status): string
{
    return match ($status) {
        'Aberta' => 'st-aberta',
        'Concluida' => 'st-concluida',
        'Cancelada' => 'st-cancelada',
        default => 'st-andamento',
    };
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechOS — Gestao de Ordens de Servico</title>
    <style>
        :root {
            --bg: #090d16;
            --card: #111827;
            --card-elevated: #162033;
            --text: #f1f5f9;
            --muted: #94a3b8;
            --border: rgba(148, 163, 184, 0.16);
            --input-bg: #0b1120;
            --input-border: rgba(148, 163, 184, 0.24);
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --teal: #14b8a6;
            --teal-hover: #0d9488;
            --radius: 14px;
            --shadow: 0 14px 32px rgba(2, 6, 23, 0.55);
        }

        * { box-sizing: border-box; }

        body {
            font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif;
            margin: 0;
            padding: 28px 18px 52px;
            background:
                radial-gradient(circle at 12% 8%, rgba(59, 130, 246, 0.16) 0%, transparent 42%),
                radial-gradient(circle at 88% 12%, rgba(20, 184, 166, 0.12) 0%, transparent 38%),
                var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        .container { max-width: 1220px; margin: 0 auto; }

        .topbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 20px;
        }

        .user-box {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--card);
            border: 1px solid var(--border);
            padding: 10px 15px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            font-size: 13px;
            color: var(--text);
        }

        .btn-sair {
            display: inline-block;
            background: rgba(239, 68, 68, 0.14);
            color: #fca5a5;
            border: 1px solid rgba(248, 113, 113, 0.35);
            padding: 6px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 12px;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .btn-sair:hover {
            background: rgba(239, 68, 68, 0.26);
            color: #fecaca;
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
            margin-bottom: 8px;
        }

        h1 { margin: 0; font-size: 28px; letter-spacing: -0.02em; color: #f8fafc; }
        .subtitle { margin: 5px 0 0; color: var(--muted); font-size: 14px; }

        .tabs-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 22px;
        }

        .tab-btn {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            background: var(--card);
            border: 1px solid var(--border);
            transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .tab-btn:hover {
            color: var(--text);
            background: var(--card-elevated);
        }

        .tab-btn.ativa {
            color: #eff6ff;
            background: rgba(59, 130, 246, 0.22);
            border-color: rgba(96, 165, 250, 0.55);
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }

        .stat-card {
            background: linear-gradient(180deg, var(--card-elevated) 0%, var(--card) 100%);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 17px 18px;
            box-shadow: var(--shadow);
        }

        .stat-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            margin-top: 6px;
            color: #f8fafc;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            padding: 22px 24px;
            border-radius: var(--radius);
            margin-bottom: 22px;
            box-shadow: var(--shadow);
        }

        .duplo {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 22px;
        }

        h2, h3 {
            margin: 0 0 16px;
            font-size: 18px;
            color: #f8fafc;
            display: flex;
            align-items: center;
            gap: 9px;
        }

        h2::before {
            content: "";
            width: 4px;
            height: 18px;
            border-radius: 999px;
            background: linear-gradient(180deg, #60a5fa, #14b8a6);
            display: inline-block;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 13px;
            color: #cbd5e1;
        }

        input, select, textarea {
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

        input::placeholder, textarea::placeholder {
            color: #64748b;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #60a5fa;
            background: #0f172a;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.22);
        }

        button {
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            border: none;
            border-radius: 9px;
            cursor: pointer;
            margin-top: 14px;
            padding: 11px 20px;
            transition: transform 0.1s ease, background 0.15s ease, box-shadow 0.15s ease;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.28);
        }

        button:hover { background: var(--primary-hover); }
        button:active { transform: translateY(1px); }

        button.secundario {
            background: var(--teal);
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.25);
        }
        button.secundario:hover { background: var(--teal-hover); }

        .btn-link {
            display: inline-block;
            background: rgba(59, 130, 246, 0.14);
            color: #93c5fd;
            border: 1px solid rgba(96, 165, 250, 0.3);
            padding: 7px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .btn-link:hover {
            background: rgba(59, 130, 246, 0.26);
            color: #dbeafe;
        }

        .tbody-wrap {
            overflow-x: auto;
            border-radius: 11px;
            border: 1px solid var(--border);
            background: #0b1120;
        }

        table { width: 100%; border-collapse: collapse; min-width: 780px; }
        th, td {
            text-align: left;
            padding: 13px 14px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
            font-size: 14px;
            vertical-align: top;
        }

        th {
            background: #131c31;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
        }

        tbody tr:hover { background: rgba(30, 41, 59, 0.55); }
        tbody tr:last-child td { border-bottom: none; }

        .alerta-erro {
            background: rgba(239, 68, 68, 0.14);
            color: #fca5a5;
            border: 1px solid rgba(248, 113, 113, 0.35);
            padding: 13px 16px;
            border-radius: 11px;
            margin-bottom: 18px;
            font-weight: 600;
        }

        .alerta-ok {
            background: rgba(34, 197, 94, 0.14);
            color: #86efac;
            border: 1px solid rgba(74, 222, 128, 0.35);
            padding: 13px 16px;
            border-radius: 11px;
            margin-bottom: 18px;
            font-weight: 600;
        }

        .sub { color: var(--muted); font-size: 12px; }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .st-aberta {
            background: rgba(59, 130, 246, 0.18);
            color: #93c5fd;
            border: 1px solid rgba(96, 165, 250, 0.3);
        }

        .st-andamento {
            background: rgba(245, 158, 11, 0.18);
            color: #fcd34d;
            border: 1px solid rgba(251, 191, 36, 0.32);
        }

        .st-concluida {
            background: rgba(34, 197, 94, 0.18);
            color: #86efac;
            border: 1px solid rgba(74, 222, 128, 0.32);
        }

        .st-cancelada {
            background: rgba(239, 68, 68, 0.18);
            color: #fca5a5;
            border: 1px solid rgba(248, 113, 113, 0.32);
        }

        .hist-item {
            border-left: 3px solid #3b82f6;
            background: #0b1120;
            border-top: 1px solid rgba(148, 163, 184, 0.1);
            border-right: 1px solid rgba(148, 163, 184, 0.1);
            border-bottom: 1px solid rgba(148, 163, 184, 0.1);
            padding: 11px 14px;
            border-radius: 0 9px 9px 0;
            margin-bottom: 12px;
        }

        .hist-item:last-child { margin-bottom: 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="topbar">
            <div>
                <span class="brand-pill">TechOS • Assistencia Tecnica</span>
                <h1>Gestao de Ordens de Servico</h1>
                <p class="subtitle">Navegue entre ordens de servico, abertura, clientes e equipamentos.</p>
            </div>
            <div class="user-box">
                <span>Ola, <strong><?= escapar($usuarioLogadoNome) ?></strong></span>
                <a class="btn-sair" href="?sair=1">Sair</a>
            </div>
        </div>

        <nav class="tabs-nav" aria-label="Navegacao do TechOS">
            <a class="tab-btn <?= $abaAtiva === 'os' ? 'ativa' : '' ?>" href="?aba=os">Ordens de Servico</a>
            <a class="tab-btn <?= $abaAtiva === 'nova-os' ? 'ativa' : '' ?>" href="?aba=nova-os">Nova OS</a>
            <a class="tab-btn <?= $abaAtiva === 'clientes' ? 'ativa' : '' ?>" href="?aba=clientes">Clientes</a>
            <a class="tab-btn <?= $abaAtiva === 'equipamentos' ? 'ativa' : '' ?>" href="?aba=equipamentos">Equipamentos</a>
        </nav>

        <?php if ($erro !== null): ?>
            <div class="alerta-erro"><?= escapar($erro) ?></div>
        <?php endif; ?>

        <?php if ($sucesso !== null): ?>
            <div class="alerta-ok"><?= escapar($sucesso) ?></div>
        <?php endif; ?>

        <?php if ($abaAtiva === 'os'): ?>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-label">Total de OS</div>
                    <div class="stat-value"><?= $totalOs ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Abertas</div>
                    <div class="stat-value"><?= $osAbertas ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Em Andamento</div>
                    <div class="stat-value"><?= $osEmAndamento ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Concluidas</div>
                    <div class="stat-value"><?= $osConcluidas ?></div>
                </div>
            </div>

            <div class="card">
                <h2>Ordens de Servico Cadastradas</h2>

                <form method="GET" class="grid" style="margin-bottom: 16px; align-items: end;">
                    <input type="hidden" name="aba" value="os">
                    <div>
                        <label for="filtro_busca">Buscar por OS, cliente ou modelo</label>
                        <input
                            type="text"
                            id="filtro_busca"
                            name="busca"
                            value="<?= escapar($filtroBusca) ?>"
                            placeholder="Ex.: #12, 12, Ana ou IdeaPad"
                        >
                    </div>
                    <div>
                        <label for="filtro_status">Status</label>
                        <select id="filtro_status" name="status">
                            <option value="">Todos os status</option>
                            <?php foreach ($statusPermitidos as $st): ?>
                                <option value="<?= escapar($st) ?>" <?= $filtroStatus === $st ? 'selected' : '' ?>>
                                    <?= escapar($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="submit" style="margin-top: 0;">Filtrar</button>
                        <a class="btn-link" href="?aba=os" style="padding: 10px 14px; font-size: 13px;">Limpar</a>
                    </div>
                </form>

                <div class="tbody-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Cliente / Equipamento</th>
                                <th>Tecnico</th>
                                <th>Prioridade / Status</th>
                                <th>Valor</th>
                                <th>Detalhes Tecnicos</th>
                                <th>Acao</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ordens)): ?>
                                <tr>
                                    <td colspan="7">Nenhuma ordem de servico encontrada com os filtros atuais.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ordens as $os): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?= (int) $os['id'] ?></strong><br>
                                            <span class="sub">Aberta: <?= escapar($os['aberta_em']) ?></span>
                                            <?php if (!empty($os['concluida_em'])): ?>
                                                <br><span class="sub">Concluida: <?= escapar($os['concluida_em']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= escapar($os['cliente_nome']) ?></strong><br>
                                            <?= escapar($os['equipamento_tipo'] . ' - ' . $os['equipamento_marca'] . ' ' . $os['equipamento_modelo']) ?>
                                            <?php if (!empty($os['numero_serie'])): ?>
                                                <br><span class="sub">S/N: <?= escapar($os['numero_serie']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= escapar($os['tecnico_nome'] ?? 'Nao atribuido') ?></td>
                                        <td>
                                            <span class="badge <?= classeStatus($os['status']) ?>"><?= escapar($os['status']) ?></span><br>
                                            <span class="sub">Prioridade: <?= escapar($os['prioridade']) ?></span>
                                        </td>
                                        <td><strong>R$ <?= number_format((float) $os['valor_total'], 2, ',', '.') ?></strong></td>
                                        <td>
                                            <strong>Defeito:</strong> <?= escapar($os['defeito_relatado']) ?>
                                            <?php if (!empty($os['diagnostico'])): ?>
                                                <br><span class="sub"><strong>Diagnostico:</strong> <?= escapar($os['diagnostico']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($os['solucao'])): ?>
                                                <br><span class="sub"><strong>Solucao:</strong> <?= escapar($os['solucao']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a class="btn-link" href="?aba=os&os_id=<?= (int) $os['id'] ?>#gerir-os">Gerir / Historico</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($osAtual !== null): ?>
                <div class="duplo" id="gerir-os">
                    <div class="card">
                        <h2>Atualizar OS #<?= (int) $osAtual['id'] ?></h2>
                        <form method="POST">
                            <input type="hidden" name="acao" value="atualizar_os">
                            <input type="hidden" name="os_id" value="<?= (int) $osAtual['id'] ?>">
                            <div class="grid">
                                <div>
                                    <label for="upd_status">Status</label>
                                    <select id="upd_status" name="status" required>
                                        <?php foreach ($statusPermitidos as $st): ?>
                                            <option value="<?= escapar($st) ?>" <?= $osAtual['status'] === $st ? 'selected' : '' ?>>
                                                <?= escapar($st) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="upd_valor">Valor Total (R$)</label>
                                    <input type="number" step="0.01" min="0" id="upd_valor" name="valor_total" value="<?= escapar((string) $osAtual['valor_total']) ?>">
                                </div>
                            </div>
                            <div style="margin-top: 14px;">
                                <label for="upd_diagnostico">Diagnostico Tecnico</label>
                                <textarea id="upd_diagnostico" name="diagnostico" rows="2" placeholder="Ex.: Fonte queimada / SSD com setores defeituosos..."><?= escapar((string) ($osAtual['diagnostico'] ?? '')) ?></textarea>
                            </div>
                            <div style="margin-top: 14px;">
                                <label for="upd_solucao">Solucao Aplicada</label>
                                <textarea id="upd_solucao" name="solucao" rows="2" placeholder="Ex.: Troca da fonte e reinstalacao do sistema..."><?= escapar((string) ($osAtual['solucao'] ?? '')) ?></textarea>
                            </div>
                            <div style="margin-top: 14px;">
                                <label for="upd_obs">Observacao para o Historico</label>
                                <input type="text" id="upd_obs" name="observacao" placeholder="Ex.: Cliente aprovou o orcamento por telefone">
                            </div>
                            <button type="submit">Salvar Atualizacao da OS</button>
                        </form>
                    </div>

                    <div class="card">
                        <h2>Historico da OS #<?= (int) $osAtual['id'] ?></h2>
                        <?php if (empty($historicoSelecionado)): ?>
                            <p class="sub">Nenhum registo de historico encontrado para esta ordem de servico.</p>
                        <?php else: ?>
                            <?php foreach ($historicoSelecionado as $hist): ?>
                                <div class="hist-item">
                                    <div>
                                        <strong><?= escapar($hist['status_novo'] ?? $hist['acao'] ?? 'Atualizacao') ?></strong>
                                        <?php if (!empty($hist['criado_em'])): ?>
                                            <span class="sub"> • <?= escapar($hist['criado_em']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($hist['observacao'])): ?>
                                        <div class="sub" style="margin-top: 4px;"><?= escapar($hist['observacao']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($abaAtiva === 'nova-os'): ?>
            <div class="card">
                <h2>Nova Ordem de Servico</h2>
                <form method="POST">
                    <input type="hidden" name="acao" value="criar_os">
                    <div class="grid">
                        <div>
                            <label for="cliente_id">Cliente</label>
                            <select id="cliente_id" name="cliente_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?= (int) $cliente['id'] ?>"><?= escapar($cliente['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="equipamento_id">Equipamento</label>
                            <select id="equipamento_id" name="equipamento_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($equipamentos as $equipamento): ?>
                                    <option value="<?= (int) $equipamento['id'] ?>">
                                        <?= escapar($equipamento['tipo'] . ' - ' . $equipamento['marca'] . ' ' . $equipamento['modelo'] . ' (' . $equipamento['cliente_nome'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="tecnico_id">Tecnico</label>
                            <select id="tecnico_id" name="tecnico_id">
                                <option value="">A definir</option>
                                <?php foreach ($tecnicos as $tecnico): ?>
                                    <option value="<?= (int) $tecnico['id'] ?>"><?= escapar($tecnico['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="prioridade">Prioridade</label>
                            <select id="prioridade" name="prioridade">
                                <option value="baixa">Baixa</option>
                                <option value="media" selected>Media</option>
                                <option value="alta">Alta</option>
                                <option value="urgente">Urgente</option>
                            </select>
                        </div>
                        <div>
                            <label for="valor_total">Valor Total (R$)</label>
                            <input type="number" step="0.01" min="0" id="valor_total" name="valor_total" placeholder="0.00">
                        </div>
                    </div>
                    <div style="margin-top: 14px;">
                        <label for="defeito_relatado">Defeito Relatado</label>
                        <textarea id="defeito_relatado" name="defeito_relatado" rows="3" required placeholder="Descreva o problema apresentado pelo equipamento..."></textarea>
                    </div>
                    <button type="submit">Abrir Ordem de Servico</button>
                </form>
            </div>

        <?php elseif ($abaAtiva === 'clientes'): ?>
            <div class="card">
                <h2>Novo Cliente</h2>
                <form method="POST">
                    <input type="hidden" name="acao" value="criar_cliente">
                    <div class="grid">
                        <div>
                            <label for="cli_nome">Nome completo</label>
                            <input type="text" id="cli_nome" name="nome" required placeholder="Ex.: Carlos Eduardo">
                        </div>
                        <div>
                            <label for="cli_documento">CPF / CNPJ</label>
                            <input type="text" id="cli_documento" name="documento" required placeholder="000.000.000-00">
                        </div>
                        <div>
                            <label for="cli_telefone">Telefone</label>
                            <input type="text" id="cli_telefone" name="telefone" required placeholder="(81) 99999-9999">
                        </div>
                        <div>
                            <label for="cli_email">E-mail</label>
                            <input type="email" id="cli_email" name="email" placeholder="cliente@email.com">
                        </div>
                    </div>
                    <div style="margin-top: 14px;">
                        <label for="cli_endereco">Endereco</label>
                        <input type="text" id="cli_endereco" name="endereco" placeholder="Rua, numero, bairro">
                    </div>
                    <button type="submit" class="secundario">Salvar Cliente</button>
                </form>
            </div>

            <div class="card">
                <h2>Clientes Cadastrados</h2>
                <div class="tbody-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Nome</th>
                                <th>Documento</th>
                                <th>Telefone</th>
                                <th>E-mail</th>
                                <th>Endereco</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clientes)): ?>
                                <tr>
                                    <td colspan="6">Nenhum cliente cadastrado ainda.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clientes as $cliente): ?>
                                    <tr>
                                        <td><strong>#<?= (int) $cliente['id'] ?></strong></td>
                                        <td><strong><?= escapar($cliente['nome']) ?></strong></td>
                                        <td><?= escapar((string) ($cliente['documento'] ?? '')) ?></td>
                                        <td><?= escapar((string) ($cliente['telefone'] ?? '')) ?></td>
                                        <td><?= escapar((string) ($cliente['email'] ?? '-')) ?></td>
                                        <td><?= escapar((string) ($cliente['endereco'] ?? '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($abaAtiva === 'equipamentos'): ?>
            <div class="card">
                <h2>Novo Equipamento</h2>
                <form method="POST">
                    <input type="hidden" name="acao" value="criar_equipamento">
                    <div class="grid">
                        <div>
                            <label for="eq_cliente_id">Cliente dono</label>
                            <select id="eq_cliente_id" name="cliente_id" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?= (int) $cliente['id'] ?>"><?= escapar($cliente['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="eq_tipo">Tipo</label>
                            <select id="eq_tipo" name="tipo" required>
                                <option value="Notebook">Notebook</option>
                                <option value="Desktop">Desktop</option>
                                <option value="Smartphone">Smartphone</option>
                                <option value="Impressora">Impressora</option>
                                <option value="Monitor">Monitor</option>
                                <option value="Console">Console</option>
                                <option value="Outro">Outro</option>
                            </select>
                        </div>
                        <div>
                            <label for="eq_marca">Marca</label>
                            <input type="text" id="eq_marca" name="marca" required placeholder="Ex.: Lenovo, Samsung">
                        </div>
                        <div>
                            <label for="eq_modelo">Modelo</label>
                            <input type="text" id="eq_modelo" name="modelo" required placeholder="Ex.: IdeaPad 3">
                        </div>
                    </div>
                    <div style="margin-top: 14px;">
                        <label for="eq_serie">Numero de serie</label>
                        <input type="text" id="eq_serie" name="numero_serie" placeholder="Opcional">
                    </div>
                    <button type="submit" class="secundario">Salvar Equipamento</button>
                </form>
            </div>

            <div class="card">
                <h2>Equipamentos Cadastrados</h2>
                <div class="tbody-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Cliente</th>
                                <th>Tipo</th>
                                <th>Marca / Modelo</th>
                                <th>Numero de Serie</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($equipamentos)): ?>
                                <tr>
                                    <td colspan="5">Nenhum equipamento cadastrado ainda.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($equipamentos as $equipamento): ?>
                                    <tr>
                                        <td><strong>#<?= (int) $equipamento['id'] ?></strong></td>
                                        <td><strong><?= escapar((string) ($equipamento['cliente_nome'] ?? '')) ?></strong></td>
                                        <td><?= escapar((string) ($equipamento['tipo'] ?? '')) ?></td>
                                        <td><?= escapar((string) (($equipamento['marca'] ?? '') . ' ' . ($equipamento['modelo'] ?? ''))) ?></td>
                                        <td><?= escapar((string) ($equipamento['numero_serie'] ?? '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>