<?php

$host = "sql203.infinityfree.com";
$dbname = "if0_43612989_planilha_veiculos";
$username = "if0_43612989";
$password = "Sarvuchi1992";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados.");
}
?>