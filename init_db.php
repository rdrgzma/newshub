<?php
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance()->getConnection();

$sql = file_get_contents(__DIR__ . '/database_sqlite.sql');

try {
    $db->exec($sql);
    echo "Banco de dados SQLite inicializado com sucesso!\n";
} catch (PDOException $e) {
    echo "Erro ao inicializar banco de dados: " . $e->getMessage() . "\n";
}
?>