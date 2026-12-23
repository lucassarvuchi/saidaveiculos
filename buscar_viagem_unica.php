
<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexao.php";

$id = $_GET["id"] ?? null;

if (!$id) {
    echo json_encode(["status" => "erro", "mensagem" => "ID não informado."]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            v.id_viajem,
            v.data_viagem,
            v.descricao,
            v.data_hora_retorno,
            ve.nome_veiculo,
            ve.placa_veiculo,
            v.kilometragem_saida,
            v.kilometragem_volta,
            m.nome_motorista,
            m.setor_motorista
        FROM viajem v
        INNER JOIN veiculo ve ON v.idveiculo = ve.id_veiculo
        INNER JOIN motorista m ON v.idmotorista = m.id_motorista
        WHERE v.id_viajem = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $viagem = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($viagem) {
        echo json_encode(["status" => "sucesso", "dados" => $viagem]);
    } else {
        echo json_encode(["status" => "erro", "mensagem" => "Viagem não encontrada."]);
    }
} catch (PDOException $e) {
    echo json_encode(["status" => "erro", "mensagem" => $e->getMessage()]);
}
?>
