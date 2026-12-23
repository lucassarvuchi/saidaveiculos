<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=UTF-8');

require_once 'conexao.php';

function responder($status, $mensagem, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode(
        ['status' => $status, 'mensagem' => $mensagem],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        responder('erro', 'Dados inválidos.', 400);
    }

    $carro = trim($data['carName'] ?? '');
    $placa = strtoupper(trim($data['plate'] ?? ''));
    $pessoa = trim($data['person'] ?? '');
    $setor = trim($data['setor'] ?? 'Não informado');
    $dataHora = trim($data['dateTime'] ?? '');
    $km = $data['km'] ?? null;
    $observacoes = trim($data['notes'] ?? '');

    if ($carro === '' || $placa === '' || $pessoa === '' ||
        $dataHora === '' || !is_numeric($km) || (float)$km < 0) {
        responder('erro', 'Preencha os dados obrigatórios e confira a quilometragem.', 400);
    }

    $km = (float)$km;
    $pdo->beginTransaction();

    // Localiza ou cria o motorista.
    $stmt = $pdo->prepare(
        'SELECT id_motorista FROM motorista WHERE nome_motorista = ? LIMIT 1'
    );
    $stmt->execute([$pessoa]);
    $motorista = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($motorista) {
        $idMotorista = (int)$motorista['id_motorista'];
        $stmt = $pdo->prepare(
            'UPDATE motorista SET setor_motorista = ? WHERE id_motorista = ?'
        );
        $stmt->execute([$setor, $idMotorista]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO motorista (nome_motorista, setor_motorista) VALUES (?, ?)'
        );
        $stmt->execute([$pessoa, $setor]);
        $idMotorista = (int)$pdo->lastInsertId();
    }

    // Localiza e bloqueia o veículo durante a verificação.
    $stmt = $pdo->prepare(
        'SELECT id_veiculo FROM veiculo WHERE placa_veiculo = ? LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([$placa]);
    $veiculo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($veiculo) {
        $idVeiculo = (int)$veiculo['id_veiculo'];

        // Regra definitiva: não permite nova saída se houver retorno em branco.
        $stmt = $pdo->prepare(
            'SELECT id_viajem
             FROM viajem
             WHERE idveiculo = ?
               AND kilometragem_volta IS NULL
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute([$idVeiculo]);

        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->rollBack();
            responder(
                'erro',
                'Este veículo ainda não retornou ou não teve o retorno registrado. Registre a volta antes de adicionar outra saída.',
                409
            );
        }

        $stmt = $pdo->prepare(
            'UPDATE veiculo
             SET nome_veiculo = ?, kilometragem = ?
             WHERE id_veiculo = ?'
        );
        $stmt->execute([$carro, $km, $idVeiculo]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO veiculo (nome_veiculo, placa_veiculo, kilometragem)
             VALUES (?, ?, ?)'
        );
        $stmt->execute([$carro, $placa, $km]);
        $idVeiculo = (int)$pdo->lastInsertId();
    }

    // A saída sempre começa sem quilometragem de retorno.
    $stmt = $pdo->prepare(
        'INSERT INTO viajem
         (data_viagem, descricao, idveiculo, idmotorista,
          kilometragem_saida, kilometragem_volta)
         VALUES (?, ?, ?, ?, ?, NULL)'
    );
    $stmt->execute([
        $dataHora,
        $observacoes,
        $idVeiculo,
        $idMotorista,
        $km
    ]);

    $pdo->commit();
    responder('sucesso', 'Saída registrada com sucesso!');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro em salvar_saida.php: ' . $e->getMessage());
    responder('erro', 'Não foi possível salvar a saída. Verifique os dados e tente novamente.', 500);
}
