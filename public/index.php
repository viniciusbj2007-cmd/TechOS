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

try {
    $pdo = getDbConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'criar_os') {
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);
        $equipamentoId = (int) ($_POST['equipamento_id'] ?? 0);
        $defeito = trim($_POST['defeito_relatado'] ?? '');
        $prioridade = $_POST['prioridade'] ?? 'media';
        $valorTotal = $_POST['valor_total'] ?? '';

        if ($clienteId <= 0 || $equipamentoId <= 0 || $defeito === '') {
            $erro = 'Preencha cliente, equipamento e o defeito relatado para abrir a OS.';
        } else {
            $stmtAutor = $pdo->query('SELECT id FROM usuarios ORDER BY id ASC LIMIT 1');
            $autor = $stmtAutor->fetch();
            $autorId = $autor ? (int) $autor['id'] : 1;

            $novaOsId = criarOrdemServico($pdo, [
                'cliente_id' => $clienteId,
                'equipamento_id' => $equipamentoId,
                'defeito_relatado' => $defeito,
                'prioridade' => $prioridade,
                'valor_total' => $valorTotal,
            ], $autorId);

            $sucesso = "Ordem de servico #{$novaOsId} criada com sucesso!";
        }
    }

    $ordens = listarOrdensServico($pdo);
    $clientes = listarClientes($pdo);
    $equipamentos = listarEquipamentos($pdo);
} catch (Throwable $e) {
    $erro = 'Erro ao carregar dados do TechOS: ' . $e->getMessage();
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechOS — Ordens de Servico</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; background: #f4f6f9; color: #1f2937; }
        .container { max-width: 1100px; margin: 0 auto; }
        .card { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        h1, h2 { margin-top: 0; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        label { display: block; font-weight: bold; margin-bottom: 4px; font-size: 14px; }
        input, select, textarea, button { width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        button { background: #2563eb; color: #fff; font-weight: bold; border: none; cursor: pointer; margin-top: 12px; width: auto; padding: 10px 18px; }
        button:hover { background: #1d4ed8; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        th { background: #f8fafc; }
        .alerta-erro { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .alerta-ok { background: #dcfce7; color: #166534; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>TechOS — Gestao de Ordens de Servico</h1>

        <?php if ($erro !== null): ?>
            <div class="alerta-erro"><?= escapar($erro) ?></div>
        <?php endif; ?>

        <?php if ($sucesso !== null): ?>
            <div class="alerta-ok"><?= escapar($sucesso) ?></div>
        <?php endif; ?>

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
                                    <?= escapar($equipamento['tipo'] . ' - ' . $equipamento['marca'] . ' ' . $equipamento['modelo']) ?>
                                </option>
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
                <div style="margin-top: 12px;">
                    <label for="defeito_relatado">Defeito Relatado</label>
                    <textarea id="defeito_relatado" name="defeito_relatado" rows="3" required placeholder="Descreva o problema apresentado pelo equipamento..."></textarea>
                </div>
                <button type="submit">Abrir Ordem de Servico</button>
            </form>
        </div>

        <div class="card">
            <h2>Ordens de Servico Cadastradas</h2>
            <table>
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Cliente</th>
                        <th>Equipamento</th>
                        <th>Prioridade</th>
                        <th>Status</th>
                        <th>Defeito Relatado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ordens)): ?>
                        <tr>
                            <td colspan="6">Nenhuma ordem de servico cadastrada ainda.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ordens as $os): ?>
                            <tr>
                                <td>#<?= (int) $os['id'] ?></td>
                                <td><?= escapar($os['cliente_nome']) ?></td>
                                <td><?= escapar($os['equipamento_tipo'] . ' - ' . $os['equipamento_modelo']) ?></td>
                                <td><?= escapar($os['prioridade']) ?></td>
                                <td><?= escapar($os['status']) ?></td>
                                <td><?= escapar($os['defeito_relatado']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>