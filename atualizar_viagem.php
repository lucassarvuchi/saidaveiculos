<?php
// atualizar_viagem.php (robusto) -------------------------------------------------

// NÃO exibir HTML de erro ao usuário — vamos registrar e devolver JSON
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs_php_errors.log'); // cria este arquivo se não existir
error_reporting(E_ALL);

// sempre retornar JSON
header("Content-Type: application/json; charset=UTF-8");

// transformar warnings/notices em Exception para garantir captura no try/catch
set_error_handler(function($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// captar qualquer output vindouro de includes e limpar
ob_start();

try {
    require_once "conexao.php"; // deve definir $pdo (PDO)

    // limpar qualquer output inesperado vindo do require
    $extraOutput = ob_get_clean();
    if (!empty($extraOutput)) {
        // registra para análise, mas não devolve para o front (evita JSON inválido)
        error_log("Output inesperado em atualizar_viagem.php: " . $extraOutput);
    }

    // ler JSON de entrada
    $dados = json_decode(file_get_contents("php://input"), true);
    if (!$dados || !isset($dados["id_viajem"])) {
        echo json_encode(["status" => "erro", "mensagem" => "Dados inválidos ou ID ausente."]);
        exit;
    }

    // --- Normalização dos campos (aceita nomes usados no front) ---
    $id_viajem = (int)$dados["id_viajem"];

    // aceitar tanto nomes "data_viagem"/"descricao"/"idveiculo" etc
    // quanto os campos que você envia do formulário (carName, plate, person, setor, dateTime, km, notes)
    $data_viagem = $dados["data_viagem"] ?? substr(($dados["dateTime"] ?? ""), 0, 10);
    $descricao = trim($dados["descricao"] ?? $dados["notes"] ?? "");
    $km = isset($dados["km"]) ? (float)$dados["km"] : null;
    $kmRetorno = isset($dados["kmRetorno"]) && $dados["kmRetorno"] !== ""
    ? (float)$dados["kmRetorno"]
    : null;

    // campos de veículo/motorista como enviados no formulário
    $nome_veiculo = trim($dados["carName"] ?? $dados["veiculo"] ?? "");
    $placa_veiculo = strtoupper(trim($dados["plate"] ?? $dados["placa"] ?? ""));
    $nome_motorista = trim($dados["person"] ?? $dados["motorista"] ?? "");
    $setor_motorista = trim($dados["setor"] ?? "Não informado");

    // --- Verifica/Cria motorista (mesma lógica do salvar_saida) ---
    if ($nome_motorista !== "") {
        $stmt = $pdo->prepare("SELECT id_motorista FROM motorista WHERE nome_motorista = ?");
        $stmt->execute([$nome_motorista]);
        $motorista = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$motorista) {
            $stmt = $pdo->prepare("INSERT INTO motorista (nome_motorista, setor_motorista) VALUES (?, ?)");
            $stmt->execute([$nome_motorista, $setor_motorista]);
            $idmotorista = (int)$pdo->lastInsertId();
        } else {
            $idmotorista = (int)$motorista["id_motorista"];
            // atualiza setor caso haja alteração
            $stmt = $pdo->prepare("UPDATE motorista SET setor_motorista = ? WHERE id_motorista = ?");
            $stmt->execute([$setor_motorista, $idmotorista]);
        }
    } else {
        // se nome_motorista não foi enviado, tentar extrair id enviado diretamente
        $idmotorista = isset($dados["idmotorista"]) ? (int)$dados["idmotorista"] : null;
    }

    // --- Verifica/Cria veículo ---
    if ($nome_veiculo !== "" || $placa_veiculo !== "") {
        // tentar buscar por placa se informada, senão por nome
        if (!empty($placa_veiculo)) {
            $stmt = $pdo->prepare("SELECT id_veiculo FROM veiculo WHERE placa_veiculo = ?");
            $stmt->execute([$placa_veiculo]);
            $veiculo = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->prepare("SELECT id_veiculo FROM veiculo WHERE nome_veiculo = ?");
            $stmt->execute([$nome_veiculo]);
            $veiculo = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$veiculo) {
            $stmt = $pdo->prepare("INSERT INTO veiculo (nome_veiculo, placa_veiculo, kilometragem) VALUES (?, ?, ?)");
            // se km não foi enviado, passar NULL (ou 0)
            $stmt->execute([$nome_veiculo, $placa_veiculo, $km ?? 0]);
            $idveiculo = (int)$pdo->lastInsertId();
        } else {
            $idveiculo = (int)$veiculo["id_veiculo"];
            // atualizar kilometragem se fornecida
            if ($km !== null) {
                $stmt = $pdo->prepare("UPDATE veiculo SET kilometragem = ? WHERE id_veiculo = ?");
                $stmt->execute([$km, $idveiculo]);
            }
            // também atualizar nome/placa se vierem e estiverem diferentes
            // (opcional — adicione se desejar)
        }
    } else {
        $idveiculo = isset($dados["idveiculo"]) ? (int)$dados["idveiculo"] : null;
    }

    // validações mínimas
    if (!$idmotorista || !$idveiculo) {
        // se ainda não tem ids, podemos tentar resgatar os ids atuais da viajem para evitar nulidade
        $stmt = $pdo->prepare("SELECT idveiculo, idmotorista FROM viajem WHERE id_viajem = ?");
        $stmt->execute([$id_viajem]);
        $curr = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($curr) {
            if (!$idveiculo) $idveiculo = (int)$curr["idveiculo"];
            if (!$idmotorista) $idmotorista = (int)$curr["idmotorista"];
        }
    }

    // --- Prepara valor da data: garante formato YYYY-MM-DD ---
    if (!empty($data_viagem)) {
    $data_viagem = str_replace("T", " ", $dados["dateTime"] ?? $dados["data_viagem"] ?? date('Y-m-d H:i:s'));
    if (strlen($data_viagem) === 16) $data_viagem .= ":00"; // adiciona segundos
}
    $stmt = $pdo->prepare(
    "SELECT id_viajem
     FROM viajem
     WHERE idveiculo = ?
       AND id_viajem <> ?
       AND kilometragem_volta IS NULL
     LIMIT 1"
    );
    $stmt->execute([$idveiculo, $id_viajem]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
    echo json_encode([
        "status" => "erro",
        "mensagem" => "Esse veículo já possui outra saída sem retorno registrado."
    ], JSON_UNESCAPED_UNICODE);
    exit;
    }

    // --- Executa UPDATE na viajem ---
    $sql = "UPDATE viajem SET data_viagem = :data_viagem, descricao = :descricao, idveiculo = :idveiculo, idmotorista = :idmotorista, kilometragem_saida = :km_saida, kilometragem_volta = :km_volta WHERE id_viajem = :id_viajem";
    $stmt = $pdo->prepare($sql);
    $ok = $stmt->execute([
        "data_viagem" => $data_viagem,
        "descricao" => $descricao,
        "idveiculo" => $idveiculo,
        "idmotorista" => $idmotorista,
        "km_saida" => $km,
        "km_volta" => $kmRetorno ?? null,
        "id_viajem" => $id_viajem
    ]);

    if ($ok) {
        echo json_encode(["status" => "sucesso", "mensagem" => "Viagem atualizada com sucesso."]);
    } else {
        echo json_encode(["status" => "erro", "mensagem" => "Falha na atualização (execute retornou false)."]);
    }

} catch (Throwable $e) {
    // registra o erro para análise e retorna JSON limpo
    error_log("Erro em atualizar_viagem.php: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    echo json_encode(["status" => "erro", "mensagem" => "Erro interno: " . $e->getMessage()]);
}
