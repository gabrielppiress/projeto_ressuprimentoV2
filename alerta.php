<?php
session_start();
if(!isset($_SESSION['usuario'])) { 
    header("Location: index.php"); 
    exit; 
}
require 'conexao.php';

$sql = "SELECT nome, estoque_atual, estoque_min 
        FROM produtos 
        WHERE estoque_atual < estoque_min 
        ORDER BY nome ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>🚨 Alerta de Ressuprimento</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="alert-container">
        <div class="alert-card">
            <h2 class="alert-title">⚠️ Produtos em Falta</h2>

            <?php if($result && $result->num_rows > 0): ?>
                <ul class="alert-list">
                <?php while($row = $result->fetch_assoc()): ?>
                    <li class="alert-item">
                        <span class="product-name"><?= htmlspecialchars($row['nome']) ?></span>
                        <span class="product-status">
                            Estoque Atual: <strong><?= intval($row['estoque_atual']) ?></strong> 
                            <span class="min-info">(Mín: <?= intval($row['estoque_min']) ?>)</span>
                        </span>
                    </li>
                <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p class="alert-ok">✅ Nenhum produto em falta! Seu estoque está em dia.</p>
            <?php endif; ?>

            <div class="alert-actions">
                <a href="dashboard.php" class="btn-voltar">⬅ Voltar ao Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
