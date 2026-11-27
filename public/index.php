<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/clientes.php';
require_once __DIR__ . '/../app/equipamentos.php';
require_once __DIR__ . '/../app/ordens_servico.php';

iniciarSessaoSegura();

$erro = null;
$sucesso = null;
$ordens = [];
$clientes = [];
$equipamentos = [];
$tecnicos = [];
$historicoSelecionado = [];
$osSelecionadaId = isset($_GET['os_id']) ? (int) $_GET['os_id'] : 0;

$statusPermitidos = [
    'Aberta',
    'Em analise',
    'Aguardando peca',
    'Em execucao',
    'Concluida',
    'Cancelada',
];

try {
    $pdo = getDbConnection();

    $stmtAutor = $pdo->query('SELECT id FROM usuarios ORDER BY id ASC LIMIT 1');
    $autor = $stmtAutor->fetch();
    $autorId = $autor ? (int) $autor['id'] : 1;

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
                $sucesso = "Ordem de servico #{$osId} atualizada para '{$novoStatus}'!";
            }
        }
    }

    $ordens = listarOrdensServico($pdo);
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
            --bg: #eef2f7;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --teal: #0f766e;
            --teal-hover: #115e59;
            --radius: 12px;
            --shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }

        * { box-sizing: border-box; }

        body {
            font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif;
            margin: 0;
            padding: 28px 18px 48px;
            background: radial-gradient(circle at top right, #dbeafe 0%, var(--bg) 45%);
            color: var(--text);
        }

        .container { max-width: 1220px; margin: 0 auto; }

        .topbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }

        .brand-pill {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--primary);
            background: #dbeafe;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 6px;
        }

        h1 { margin: 0; font-size: 28px; letter-spacing: -0.02em; }
        .subtitle { margin: 4px 0 0; color: var(--muted); font-size: 14px; }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }

        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 16px 18px;
            box-shadow: var(--shadow);
        }

        .stat-label { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; }
        .stat-value { font-size: 26px; font-weight: 800; margin-top: 6px; }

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
            display: flex;
            align-items: center;
            gap: 8px;
        }

        h2::before {
            content: "";
            width: 4px;
            height: 18px;
            border-radius: 999px;
            background: var(--primary);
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
            color: #334155;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            color: var(--text);
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        button {
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 14px;
            padding: 11px 20px;
            transition: transform 0.1s ease, background 0.15s ease;
        }

        button:hover { background: var(--primary-hover); }
        button:active { transform: translateY(1px); }

        button.secundario { background: var(--teal); }
        button.secundario:hover { background: var(--teal-hover); }

        .btn-link {
            display: inline-block;
            background: #eff6ff;
            color: var(--primary);
            border: 1px solid #bfdbfe;
            padding: 7px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            transition: background 0.15s ease;
        }

        .btn-link:hover { background: #dbeafe; }

        .table-wrap { overflow-x: auto; border-radius: 10px; border: 1px solid var(--border); }

        table { width: 100%; border-collapse: collapse; min-width: 780px; }
        th, td {
            text-align: left;
            padding: 13px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
        }

        tbody tr:hover { background: #f8fafc; }
        tbody tr:last-child td { border-bottom: none; }

        .alerta-erro {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-weight: 600;
        }

        .alerta-ok {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
            padding: 13px 16px;
            border-radius: 10px;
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

        .st-aberta { background: #dbeafe; color: #1d4ed8; }
        .st-andamento { background: #fef3c7; color: #b45309; }
        .st-concluida { background: #dcfce7; color: #15803d; }
        .st-cancelada { background: #fee2e2; color: #b91c1c; }

        .hist-item {
            border-left: 3px solid var(--primary);
            background: #f8fafc;
            padding: 10px 14px;
            border-radius: 0 8px 8px 0;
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
                <p class="subtitle">Cadastre clientes e equipamentos, abra ordens e acompanhe o historico tecnico.</p>
            </div>
        </div>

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

        <?php if ($erro !== null): ?>
            <div class="alerta-erro"><?= escapar($erro) ?></div>
        <?php endif; ?>

        <?php if ($sucesso !== null): ?>
            <div class="alerta-ok"><?= escapar($sucesso) ?></div>
        <?php endif; ?>

        <div class="duplo">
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
        </div>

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

        <div class="card">
            <h2>Ordens de Servico Cadastradas</h2>
            <div class="table-wrap">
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
                                <td colspan="7">Nenhuma ordem de servico cadastrada ainda.</td>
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
                                        <a class="btn-link" href="?os_id=<?= (int) $os['id'] ?>#gerir-os">Gerir / Historico</a>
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
                        <p class="sub">Nenhum registro no historico desta ordem de servico.</p>
                    <?php else: ?>
                        <?php foreach ($historicoSelecionado as $hist): ?>
                            <div class="hist-item">
                                <div>
                                    <span class="badge <?= classeStatus($hist['status_novo']) ?>"><?= escapar($hist['status_novo']) ?></span>
                                    <span class="sub">por <?= escapar($hist['usuario_nome'] ?? 'Sistema') ?></span>
                                </div>
                                <div style="margin-top: 6px;"><?= escapar($hist['observacao'] ?? '') ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>