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
            'observacao' => 'Ordem de servico criada no sistema.',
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

function atualizarStatusOrdemServico(
    PDO $pdo,
    int $osId,
    string $novoStatus,
    int $autorId,
    ?string $observacao = null,
    ?float $valorTotal = null
): void {
    $pdo->beginTransaction();

    try {
        $sqlUpdate = 'UPDATE ordens_servico
                      SET status = :status,
                          valor_total = COALESCE(:valor_total, valor_total)
                      WHERE id = :id';

        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            'id' => $osId,
            'status' => $novoStatus,
            'valor_total' => $valorTotal,
        ]);

        $sqlHist = 'INSERT INTO historico_os (os_id, usuario_id, status_novo, observacao)
                    VALUES (:os_id, :usuario_id, :status_novo, :observacao)';

        $stmtHist = $pdo->prepare($sqlHist);
        $stmtHist->execute([
            'os_id' => $osId,
            'usuario_id' => $autorId,
            'status_novo' => $novoStatus,
            'observacao' => $observacao !== null && trim($observacao) !== ''
                ? trim($observacao)
                : "Status alterado para {$novoStatus}.",
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}