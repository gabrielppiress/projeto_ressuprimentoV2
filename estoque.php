<?php
session_start();
if(!isset($_SESSION['usuario'])) { 
    header("Location: index.php"); 
    exit; 
}
require 'conexao.php';

$result = $conn->query("SELECT nome, estoque_min, estoque_atual FROM produtos ORDER BY nome ASC");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>📦 Estoque Atual</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="estoque-container">
        <div class="estoque-card">
            <h2 class="estoque-title">📦 Estoque Atual</h2>
            
            <table class="estoque-tabela">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Estoque Mínimo</th>
                        <th>Estoque Atual</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="linha-estoque 
                            <?= ($row['estoque_atual'] < $row['estoque_min']) ? 'baixo-estoque' : 'ok-estoque' ?>">
                            <td class="produto-nome"><?= htmlspecialchars($row['nome']) ?></td>
                            <td><?= intval($row['estoque_min']) ?></td>
                            <td><?= intval($row['estoque_atual']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="estoque-actions">
                <a href="dashboard.php" class="btn-voltar">⬅ Voltar ao Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
