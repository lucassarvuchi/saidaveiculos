<?php
header('Content-Type: application/json; charset=UTF-8');
require_once 'conexao.php';

try {
    $stmt = $pdo->query(
        'SELECT
            v.id_viajem,
            v.data_viagem,
            v.kilometragem_saida,
            ve.nome_veiculo,
            ve.placa_veiculo,
            m.nome_motorista
         FROM viajem v
         INNER JOIN veiculo ve ON ve.id_veiculo = v.idveiculo
         INNER JOIN motorista m ON m.id_motorista = v.idmotorista
         WHERE v.kilometragem_volta IS NULL
         ORDER BY v.data_viagem ASC'
    );

    echo json_encode([
        'status' => 'sucesso',
        'dados' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Erro em listar_pendencias.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'erro',
        'mensagem' => 'Não foi possível consultar as saídas pendentes.'
    ], JSON_UNESCAPED_UNICODE);
}


