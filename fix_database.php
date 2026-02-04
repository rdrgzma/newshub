<?php
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance()->getConnection();

try {
    echo "Iniciando correção da base de dados...<br>";

    // 1. Adicionar colunas em falta na tabela 'sources'
    // O SQLite não permite adicionar múltiplas colunas num único comando ALTER TABLE
    $cols_to_add = [
        "default_category_id INTEGER",
        "default_region_id INTEGER"
    ];

    foreach ($cols_to_add as $col) {
        try {
            $db->exec("ALTER TABLE sources ADD COLUMN $col");
            echo "Coluna adicionada: $col<br>";
        } catch (PDOException $e) {
            // Ignora se a coluna já existir
            echo "Nota: Coluna já existe ou erro menor: " . $e->getMessage() . "<br>";
        }
    }

    // 2. Corrigir o erro de CURDATE() no admin/index.php
    // Esta correção é feita via código, mas vamos verificar se as tabelas têm dados
    $totalNews = $db->query("SELECT COUNT(*) FROM news")->fetchColumn();
    echo "Total de notícias encontradas: " . $totalNews . "<br>";

    echo "<br><b>Sucesso!</b> Tente aceder ao painel agora.";
    echo "<br><a href='admin/index.php'>Ir para o Dashboard</a>";

} catch (Exception $e) {
    die("<br>Erro fatal: " . $e->getMessage());
}
?>