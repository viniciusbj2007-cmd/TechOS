<?php

declare(strict_types=1);

function listarClientes(PDO $pdo): array
{
    $sql = 'SELECT id, nome, documento, telefone, email, endereco, criado_em
            FROM clientes
            ORDER BY nome ASC';

    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

function buscarClientePorId(PDO $pdo, int $id): ?array
{
    $sql = 'SELECT id, nome, documento, telefone, email, endereco, criado_em
            FROM clientes
            WHERE id = :id
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $cliente = $stmt->fetch();

    return $cliente ?: null;
}

function criarCliente(PDO $pdo, array $dados): int
{
    $sql = 'INSERT INTO clientes (nome, documento, telefone, email, endereco)
            VALUES (:nome, :documento, :telefone, :email, :endereco)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'nome' => trim($dados['nome']),
        'documento' => trim($dados['documento']),
        'telefone' => trim($dados['telefone']),
        'email' => !empty($dados['email']) ? trim($dados['email']) : null,
        'endereco' => !empty($dados['endereco']) ? trim($dados['endereco']) : null,
    ]);

    return (int) $pdo->lastInsertId();
}