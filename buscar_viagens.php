<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexao.php";

try {
    $data = $_GET["data"] ?? null;
    $q = $_GET["q"] ?? null;

    if ($data) {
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
            WHERE DATE(v.data_viagem) = ?
            ORDER BY v.data_viagem
        ");
        $stmt->execute([$data]);
    } elseif ($q) {
        $like = "%$q%";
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
            WHERE ve.nome_veiculo LIKE ? OR ve.placa_veiculo LIKE ? OR m.nome_motorista LIKE ?
            ORDER BY v.data_viagem
        ");
        $stmt->execute([$like, $like, $like]);
    } else {
        $stmt = $pdo->query("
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
            ORDER BY v.data_viagem
        ");
    }

    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ✅ Formata a data para exibição brasileira (com hora)
    foreach ($dados as &$d) {
        $d["data_formatada"] = !empty($d["data_viagem"]) ? date("d/m/Y H:i", strtotime($d["data_viagem"])) : "-";
        $d["data_hora_retorno_formatada"] = !empty($d["data_hora_retorno"])
           ? date("d/m/Y H:i", strtotime($d["data_hora_retorno"]))
           : "-";

    }

    echo json_encode(["status" => "sucesso", "total" => count($dados), "dados" => $dados]);
} catch (PDOException $e) {
    echo json_encode(["status" => "erro", "mensagem" => $e->getMessage()]);
}
?>
