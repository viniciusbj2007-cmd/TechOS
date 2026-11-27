<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDbConnection();
    $stmt = $pdo->query('SELECT DATABASE() AS banco_ativo');
    $resultado = $stmt->fetch();

    echo 'Conexao OK! Banco ativo: ' . ($resultado['banco_ativo'] ?? 'nenhum');
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Erro na conexao: ' . $e->getMessage();
}