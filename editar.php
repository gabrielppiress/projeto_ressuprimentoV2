<?php
// Desabilitar warnings do PHP
error_reporting(E_ERROR | E_PARSE);

session_start();
require 'conexao.php';

// Proteção: se não estiver logado, redireciona para login
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit;
}

$mensagem = '';
$tipo_mensagem = '';

// Processar atualizações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_estoque_limits') {
        $id = intval($_POST['id']);
        $estoque_min = intval($_POST['estoque_min']);
        $estoque_max = intval($_POST['estoque_max']);
        $custo_unitario = floatval($_POST['custo_unitario']);
        
        // Validação básica
        if ($estoque_min < 0) {
            $mensagem = 'Estoque mínimo não pode ser negativo!';
            $tipo_mensagem = 'erro';
        } elseif ($estoque_max <= $estoque_min) {
            $mensagem = 'Estoque máximo deve ser maior que o estoque mínimo!';
            $tipo_mensagem = 'erro';
        } elseif ($custo_unitario < 0) {
            $mensagem = 'Valor unitário não pode ser negativo!';
            $tipo_mensagem = 'erro';
        } else {
            // Verificar se a coluna custo_unitario existe, se não, criar
            $check_column = $conn->query("SHOW COLUMNS FROM produtos LIKE 'custo_unitario'");
            if ($check_column->num_rows == 0) {
                $conn->query("ALTER TABLE produtos ADD COLUMN custo_unitario DECIMAL(10,2) DEFAULT 0.00");
            }
            
            // Atualizar no banco
            $stmt = $conn->prepare("UPDATE produtos SET estoque_min = ?, estoque_max = ?, custo_unitario = ? WHERE id = ?");
            $stmt->bind_param("iidi", $estoque_min, $estoque_max, $custo_unitario, $id);
            
            if ($stmt->execute()) {
                $mensagem = 'Dados atualizados com sucesso!';
                $tipo_mensagem = 'sucesso';
            } else {
                $mensagem = 'Erro ao atualizar dados!';
                $tipo_mensagem = 'erro';
            }
            $stmt->close();
        }
    }
}

// Buscar produtos
$produtos = [];
$res = $conn->query("SELECT id, nome, estoque_min, estoque_atual, estoque_max, 
                     IFNULL(custo_unitario, 10.00) as custo_unitario 
                     FROM produtos ORDER BY nome ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $produtos[] = $row;
    }
    $res->close();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Limites de Estoque</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: #f5f5f5; 
            margin: 0; 
            padding: 0; 
        }
        
        .header { 
            background: #2563eb; 
            color: #fff; 
            padding: 12px 20px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }
        
        .nav-links a { 
            color: #fff; 
            margin-left: 12px; 
            text-decoration: none; 
            font-weight: 600; 
        }
        
        .nav-links a:hover {
            text-decoration: underline;
        }
        
        .container { 
            max-width: 900px; 
            margin: 20px auto; 
            padding: 0 16px; 
        }
        
        .page-title {
            text-align: center;
            color: #2563eb;
            margin-bottom: 30px;
        }
        
        .mensagem {
            padding: 12px;
            margin: 20px 0;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
        }
        
        .mensagem.sucesso {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #10b981;
        }
        
        .mensagem.erro {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #ef4444;
        }
        
        .produto-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
        }
        
        .produto-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .produto-nome {
            font-size: 18px;
            font-weight: bold;
            color: #1f2937;
        }
        
        .estoque-atual {
            background: #3b82f6;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: bold;
            color: #374151;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .form-group input {
            padding: 10px;
            border: 2px solid #d1d5db;
            border-radius: 6px;
            font-size: 16px;
            transition: border-color 0.2s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
        }
        
        .btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.2s;
            width: 100%;
        }
        
        .btn:hover {
            background: #1d4ed8;
        }
        
        .status-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }
        
        .status-item {
            text-align: center;
            padding: 8px;
            border-radius: 6px;
            font-size: 13px;
        }
        
        .status-normal { background: #d1fae5; color: #065f46; }
        .status-warning { background: #fef3c7; color: #92400e; }
        .status-critical { background: #fee2e2; color: #991b1b; }
        
        .valor-total {
            background: #fef3c7;
            color: #92400e;
            font-weight: bold;
        }
        
        .input-money::before {
            content: "R$ ";
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-weight: bold;
        }
        
        .money-wrapper {
            position: relative;
        }
        
        .money-wrapper input {
            padding-left: 45px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div><strong>📦 Sistema de Estoque</strong> — Usuário: <?= htmlspecialchars($_SESSION['usuario']) ?></div>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="estoque.php">Estoque</a>
            <a href="editar.php">Editar Limites</a>
            <a href="alerta.php">Alertas</a>
            <a href="logout.php">Sair</a>
        </div>
    </div>

    <div class="container">
        <h2 class="page-title">⚙️ Editar Limites e Valores</h2>
        
        <?php if ($mensagem): ?>
            <div class="mensagem <?= $tipo_mensagem ?>">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <?php foreach ($produtos as $produto): 
            $estoque_atual = intval($produto['estoque_atual']);
            $estoque_min = intval($produto['estoque_min']);
            $estoque_max = isset($produto['estoque_max']) ? intval($produto['estoque_max']) : 100;
            $custo_unitario = isset($produto['custo_unitario']) ? floatval($produto['custo_unitario']) : 10.00;
            
            // Determinar status
            $status = '';
            if ($estoque_atual < $estoque_min) {
                $status = 'critical';
                $status_text = '🔴 Crítico';
            } elseif ($estoque_atual <= $estoque_min + 10) {
                $status = 'warning';
                $status_text = '⚠️ Atenção';
            } else {
                $status = 'normal';
                $status_text = '✅ Normal';
            }
            
            // Calcular valor total em estoque
            $valor_total_estoque = $estoque_atual * $custo_unitario;
        ?>
            <div class="produto-card">
                <div class="produto-header">
                    <div class="produto-nome"><?= htmlspecialchars($produto['nome']) ?></div>
                    <div class="estoque-atual">Atual: <?= $estoque_atual ?></div>
                </div>
                 
                <form method="POST">
                    <input type="hidden" name="action" value="update_estoque_limits">
                    <input type="hidden" name="id" value="<?= intval($produto['id']) ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="min_<?= $produto['id'] ?>">📉 Estoque Mínimo</label>
                            <input 
                                type="number" 
                                id="min_<?= $produto['id'] ?>" 
                                name="estoque_min" 
                                value="<?= $estoque_min ?>" 
                                min="0" 
                                required
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="max_<?= $produto['id'] ?>">📈 Estoque Máximo</label>
                            <input 
                                type="number" 
                                id="max_<?= $produto['id'] ?>" 
                                name="estoque_max" 
                                value="<?= $estoque_max ?>" 
                                min="1" 
                                required
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="valor_<?= $produto['id'] ?>">💰 Valor Unitário (R$)</label>
                            <div class="money-wrapper">
                                <span class="input-money"></span>
                                <input 
                                    type="number" 
                                    id="valor_<?= $produto['id'] ?>" 
                                    name="custo_unitario" 
                                    value="<?= number_format($custo_unitario, 2, '.', '') ?>" 
                                    min="0" 
                                    step="0.01"
                                    required
                                >
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">💾 Salvar Alterações</button>
                </form>
                
                <div class="status-info">
                    <div class="status-item status-<?= $status ?>">
                        <strong><?= $status_text ?></strong><br>
                        Status Atual
                    </div>
                    <div class="status-item" style="background: #f3f4f6; color: #4b5563;">
                        <strong><?= max(0, $estoque_min - $estoque_atual) ?></strong><br>
                        Faltam p/ mín.
                    </div>
                    <div class="status-item" style="background: #f3f4f6; color: #4b5563;">
                        <strong><?= max(0, $estoque_max - $estoque_atual) ?></strong><br>
                        Espaço p/ máx.
                    </div>
                    <div class="status-item valor-total">
                        <strong>R$ <?= number_format($valor_total_estoque, 2, ',', '.') ?></strong><br>
                        Valor em estoque
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if (empty($produtos)): ?>
            <div class="produto-card" style="text-align: center; color: #6b7280;">
                <h3>📦 Nenhum produto cadastrado</h3>
                <p>Cadastre produtos para poder editar os limites de estoque.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Validação em tempo real
        document.querySelectorAll('input[name="estoque_min"], input[name="estoque_max"]').forEach(input => {
            input.addEventListener('input', function() {
                const form = this.closest('form');
                const minInput = form.querySelector('input[name="estoque_min"]');
                const maxInput = form.querySelector('input[name="estoque_max"]');
                
                const minVal = parseInt(minInput.value) || 0;
                const maxVal = parseInt(maxInput.value) || 0;
                
                // Resetar cores
                minInput.style.borderColor = '#d1d5db';
                maxInput.style.borderColor = '#d1d5db';
                
                // Validações
                if (minVal < 0) {
                    minInput.style.borderColor = '#ef4444';
                }
                
                if (maxVal <= minVal && maxVal > 0) {
                    maxInput.style.borderColor = '#ef4444';
                    minInput.style.borderColor = '#ef4444';
                }
            });
        });
        
        // Validação para valor unitário
        document.querySelectorAll('input[name="custo_unitario"]').forEach(input => {
            input.addEventListener('input', function() {
                const val = parseFloat(this.value) || 0;
                
                // Resetar cor
                this.style.borderColor = '#d1d5db';
                
                // Validação
                if (val < 0) {
                    this.style.borderColor = '#ef4444';
                }
            });
        });
        
        // Formatar valor monetário ao sair do campo
        document.querySelectorAll('input[name="custo_unitario"]').forEach(input => {
            input.addEventListener('blur', function() {
                let val = parseFloat(this.value) || 0;
                this.value = val.toFixed(2);
            });
        });
    </script>
</body>
</html>