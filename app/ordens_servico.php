<?php

declare(strict_types=1);

function listarOrdensServico(PDO $pdo): array
{
    $sql = 'SELECT os.id,
                   os.codigo,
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
                   os.status,
                   os.prioridade,
                   os.valor_estimado,
                   os.valor_final,
                   os.criado_em,
                   os.atualizado_em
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
        $codigo = 'OS-' . date('Ymd') . '-' . random_int(100, 999);
        $status = $dados['status'] ?? 'aberta';
        $prioridade = $dados['prioridade'] ?? 'media';
        $valorEstimado = isset($dados['valor_estimado']) && $dados['valor_estimado'] !== ''
            ? (float) $dados['valor_estimado']
            : null;
        $tecnicoId = !empty($dados['tecnico_id']) ? (int) $dados['tecnico_id'] : null;

        $sqlOs = 'INSERT INTO ordens_servico (
                      codigo, cliente_id, equipamento_id, tecnico_id,
                      defeito_relatado, status, prioridade, valor_estimado
                  ) VALUES (
                      :codigo, :cliente_id, :equipamento_id, :tecnico_id,
                      :defeito_relatado, :status, :prioridade, :valor_estimado
                  )';

        $stmtOs = $pdo->prepare($sqlOs);
        $stmtOs->execute([
            'codigo' => $codigo,
            'cliente_id' => (int) $dados['cliente_id'],
            'equipamento_id' => (int) $dados['equipamento_id'],
            'tecnico_id' => $tecnicoId,
            'defeito_relatado' => trim($dados['defeito_relatado']),
            'status' => $status,
            'prioridade' => $prioridade,
            'valor_estimado' => $valorEstimado,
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
    ?float $valorFinal = null
): void {
    $pdo->beginTransaction();

    try {
        $sqlUpdate = 'UPDATE ordens_servico
                      SET status = :status,
                          valor_final = COALESCE(:valor_final, valor_final)
                      WHERE id = :id';

        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            'id' => $osId,
            'status' => $novoStatus,
            'valor_final' => $valorFinal,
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