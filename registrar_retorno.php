<?php
header('Content-Type: application/json; charset=UTF-8');
require_once 'conexao.php';

function responderRetorno($status, $mensagem, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode(
        ['status' => $status, 'mensagem' => $mensagem],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id_viajem'] ?? 0);
    $kmRetorno = $data['kmRetorno'] ?? null;
    $dataHoraRetorno = trim($data['dataHoraRetorno'] ?? '');

    if (
        $id <= 0 ||
        !is_numeric($kmRetorno) ||
        (float)$kmRetorno < 0 ||
        !preg_match('/^\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}:\\d{2}$/', $dataHoraRetorno)
    ) {
        responderRetorno('erro', 'Informe uma quilometragem de retorno válida.', 400);
    }

    $kmRetorno = (float)$kmRetorno;
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT
            v.id_viajem,
            v.idveiculo,
            v.kilometragem_saida,
            v.kilometragem_volta
         FROM viajem v
         WHERE v.id_viajem = ?
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute([$id]);
    $viagem = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$viagem) {
        $pdo->rollBack();
        responderRetorno('erro', 'Saída não encontrada.', 404);
    }

    if ($viagem['kilometragem_volta'] !== null &&
        $viagem['kilometragem_volta'] !== '') {
        $pdo->rollBack();
        responderRetorno('erro', 'O retorno desta saída já foi registrado.', 409);
    }

    if ($kmRetorno < (float)$viagem['kilometragem_saida']) {
        $pdo->rollBack();
        responderRetorno(
            'erro',
            'A quilometragem de retorno não pode ser menor que a quilometragem de saída.',
            400
        );
    }

    $stmt = $pdo->prepare(
        'UPDATE viajem
         SET kilometragem_volta = ?, data_hora_retorno = ?
         WHERE id_viajem = ?'
    );
    $stmt->execute([$kmRetorno, $dataHoraRetorno, $id]);

    $stmt = $pdo->prepare(
        'UPDATE veiculo SET kilometragem = ? WHERE id_veiculo = ?'
    );
    $stmt->execute([$kmRetorno, (int)$viagem['idveiculo']]);

    $pdo->commit();
    responderRetorno('sucesso', 'Retorno registrado com sucesso!');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro em registrar_retorno.php: ' . $e->getMessage());
    responderRetorno('erro', 'Não foi possível registrar o retorno.', 500);
}
