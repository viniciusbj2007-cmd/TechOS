<?php

declare(strict_types=1);

function listarEquipamentos(PDO $pdo): array
{
    $sql = 'SELECT e.id, e.cliente_id, c.nome AS cliente_nome, e.tipo, e.marca, e.modelo, e.numero_serie, e.criado_em
            FROM equipamentos e
            INNER JOIN clientes c ON c.id = e.cliente_id
            ORDER BY e.id DESC';

    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

function buscarEquipamentoPorId(PDO $pdo, int $id): ?array
{
    $sql = 'SELECT e.id, e.cliente_id, c.nome AS cliente_nome, e.tipo, e.marca, e.modelo, e.numero_serie, e.criado_em
            FROM equipamentos e
            INNER JOIN clientes c ON c.id = e.cliente_id
            WHERE e.id = :id
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $equipamento = $stmt->fetch();

    return $equipamento ?: null;
}

function criarEquipamento(PDO $pdo, array $dados): int
{
    $sql = 'INSERT INTO equipamentos (cliente_id, tipo, marca, modelo, numero_serie)
            VALUES (:cliente_id, :tipo, :marca, :modelo, :numero_serie)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'cliente_id' => (int) $dados['cliente_id'],
        'tipo' => trim($dados['tipo']),
        'marca' => trim($dados['marca']),
        'modelo' => trim($dados['modelo']),
        'numero_serie' => !empty($dados['numero_serie']) ? trim($dados['numero_serie']) : null,
    ]);

    return (int) $pdo->lastInsertId();
}