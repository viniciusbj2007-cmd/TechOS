<?php

declare(strict_types=1);

function listarOrdensServico(PDO $pdo): array
{
    $sql = 'SELECT os.id,
                   os.cliente_id,
                   c.nome AS cliente_nome,
                   os.equipamento_id,
                   e.tipo AS equipamento_tipo,
                   e.marca AS equipamento_marca,
                   e.modelo AS equipamento_modelo,
                   e.numero_serie,
                   os.tecnico_id,
                   u.nome AS tecnico_nome,
                   os.defeito_relatado,
                   os.diagnostico,
                   os.solucao,
                   os.prioridade,
                   os.status,
                   os.valor_total,
                   os.aberta_em,
                   os.concluida_em
            FROM ordens_servico os
            INNER JOIN clientes c ON c.id = os.cliente_id
            INNER JOIN equipamentos e ON e.id = os.equipamento_id
            LEFT JOIN usuarios u ON u.id = os.tecnico_id
            ORDER BY os.id DESC';

    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}
function filtrarOrdensServico(PDO $pdo, string $buscaOs = '', string $status = ''): array
{
    $sql = 'SELECT os.id,
                   os.cliente_id,
                   c.nome AS cliente_nome,
                   os.equipamento_id,
                   e.tipo AS equipamento_tipo,
                   e.marca AS equipamento_marca,
                   e.modelo AS equipamento_modelo,
                   e.numero_serie,
                   os.tecnico_id,
                   u.nome AS tecnico_nome,
                   os.defeito_relatado,
                   os.diagnostico,
                   os.solucao,
                   os.prioridade,
                   os.status,
                   os.valor_total,
                   os.aberta_em,
                   os.concluida_em
            FROM ordens_servico os
            INNER JOIN clientes c ON c.id = os.cliente_id
            INNER JOIN equipamentos e ON e.id = os.equipamento_id
            LEFT JOIN usuarios u ON u.id = os.tecnico_id
            WHERE 1 = 1';

    $params = [];
    $buscaLimpa = trim($buscaOs);

    if ($buscaLimpa !== '') {
        $numeroOs = ltrim($buscaLimpa, '#');
        if (ctype_digit($numeroOs)) {
            $sql .= ' AND os.id = :os_id';
            $params[':os_id'] = (int) $numeroOs;
        } else {
            $sql .= ' AND (c.nome LIKE :busca OR e.modelo LIKE :busca OR e.numero_serie LIKE :busca)';
            $params[':busca'] = '%' . $buscaLimpa . '%';
        }
    }

    if (trim($status) !== '') {
        $sql .= ' AND os.status = :status';
        $params[':status'] = trim($status);
    }

    $sql .= ' ORDER BY os.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function criarOrdemServico(PDO $pdo, array $dados, int $autorId): int
{
    $pdo->beginTransaction();

    try {
        $status = $dados['status'] ?? 'Aberta';
        $prioridade = $dados['prioridade'] ?? 'media';
        $valorTotal = isset($dados['valor_total']) && $dados['valor_total'] !== ''
            ? (float) $dados['valor_total']
            : 0.00;
        $tecnicoId = !empty($dados['tecnico_id']) ? (int) $dados['tecnico_id'] : null;

        $sqlOs = 'INSERT INTO ordens_servico (
                      cliente_id, equipamento_id, tecnico_id,
                      defeito_relatado, prioridade, status, valor_total
                  ) VALUES (
                      :cliente_id, :equipamento_id, :tecnico_id,
                      :defeito_relatado, :prioridade, :status, :valor_total
                  )';

        $stmtOs = $pdo->prepare($sqlOs);
        $stmtOs->execute([
            'cliente_id' => (int) $dados['cliente_id'],
            'equipamento_id' => (int) $dados['equipamento_id'],
            'tecnico_id' => $tecnicoId,
            'defeito_relatado' => trim($dados['defeito_relatado']),
            'prioridade' => $prioridade,
            'status' => $status,
            'valor_total' => $valorTotal,
        ]);

        $osId = (int) $pdo->lastInsertId();

        $sqlHist = 'INSERT INTO historico_os (os_id, usuario_id, status_novo, observacao)
                    VALUES (:os_id, :usuario_id, :status_novo, :observacao)';

        $stmtHist = $pdo->prepare($sqlHist);
        $stmtHist->execute([
            'os_id' => $osId,
            'usuario_id' => $autorId,
            'status_novo' => $status,
            'observacao' => 'Ordem de servico aberta no sistema.',
        ]);

        $pdo->commit();

        return $osId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function atualizarOrdemServico(
    PDO $pdo,
    int $osId,
    string $novoStatus,
    int $autorId,
    array $dados = []
): void {
    $pdo->beginTransaction();

    try {
        $diagnostico = isset($dados['diagnostico']) && trim((string) $dados['diagnostico']) !== ''
            ? trim((string) $dados['diagnostico'])
            : null;
        $solucao = isset($dados['solucao']) && trim((string) $dados['solucao']) !== ''
            ? trim((string) $dados['solucao'])
            : null;
        $valorTotal = isset($dados['valor_total']) && $dados['valor_total'] !== ''
            ? (float) $dados['valor_total']
            : null;
        $observacao = isset($dados['observacao']) && trim((string) $dados['observacao']) !== ''
            ? trim((string) $dados['observacao'])
            : "Status atualizado para {$novoStatus}.";

        $concluidaExpr = $novoStatus === 'Concluida'
            ? 'NOW()'
            : ($novoStatus === 'Cancelada' ? 'concluida_em' : 'NULL');

        $sqlUpdate = "UPDATE ordens_servico
                      SET status = :status,
                          diagnostico = COALESCE(:diagnostico, diagnostico),
                          solucao = COALESCE(:solucao, solucao),
                          valor_total = COALESCE(:valor_total, valor_total),
                          concluida_em = {$concluidaExpr}
                      WHERE id = :id";

        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            'id' => $osId,
            'status' => $novoStatus,
            'diagnostico' => $diagnostico,
            'solucao' => $solucao,
            'valor_total' => $valorTotal,
        ]);

        $sqlHist = 'INSERT INTO historico_os (os_id, usuario_id, status_novo, observacao)
                    VALUES (:os_id, :usuario_id, :status_novo, :observacao)';

        $stmtHist = $pdo->prepare($sqlHist);
        $stmtHist->execute([
            'os_id' => $osId,
            'usuario_id' => $autorId,
            'status_novo' => $novoStatus,
            'observacao' => $observacao,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function listarHistoricoOrdemServico(PDO $pdo, int $osId): array
{
    $sql = 'SELECT h.id,
                   h.os_id,
                   h.status_novo,
                   h.observacao,
                   u.nome AS usuario_nome
            FROM historico_os h
            LEFT JOIN usuarios u ON u.id = h.usuario_id
            WHERE h.os_id = :os_id
            ORDER BY h.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['os_id' => $osId]);

    return $stmt->fetchAll();
}