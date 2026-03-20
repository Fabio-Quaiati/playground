<?php
// Configuração
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';

// Carrega o banco atual da URL (padrão: exercicio)
$DB_NAME = $_GET['db'] ?? 'exercicio';

// Conecta sem banco fixo no DSN
try {
    $pdo = new PDO("mysql:host=$DB_HOST;charset=utf8", $DB_USER, $DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Erro ao conectar ao MySQL: " . $e->getMessage());
}

// Seleciona a base escolhida
try {
    $pdo->query("USE `$DB_NAME`");
} catch (Exception $e) {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME`");
    $pdo->query("USE `$DB_NAME`");
}

// Recupera o banco ativo atual
$banco_atual = $pdo->query("SELECT DATABASE()")->fetchColumn();

$mensagem = '';
$dados    = [];

// Processa o comando SQL digitado pelo aluno
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sql'])) {
    $sql = trim($_POST['sql']);
    $sql = rtrim($sql, '; ');

    if (!$sql) {
        $mensagem = "Digite um comando SQL.";
    } else {
        try {
            $sqlUpper = strtoupper($sql);

            // ======= Use para mudar de banco (atualiza a URL) =======
            if (preg_match('/^\s*USE\s+(\w+)/i', $sqlUpper, $m)) {
                $banco = $m[1];
                $pdo->exec("USE `$banco`");
                // Redireciona para atualizar a URL no navegador
                header("Location: index.php?db=" . urlencode($banco));
                
                exit;
            }

            // ======= SELECT =======
            elseif (preg_match('/^\s*SELECT/i', $sqlUpper)) {
                $stmt   = $pdo->prepare($sql);
                $stmt->execute();
                $dados  = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $mensagem = "Consulta SELECT executada. Resultado abaixo:";
            }

            // ======= INSERT, UPDATE, DELETE, CREATE DATABASE/TABLE =======
            elseif (preg_match('/^\s*(INSERT|UPDATE|DELETE|CREATE\s+(DATABASE|TABLE))/i', $sqlUpper)) {
                $pdo->exec($sql);
                $acao = ucfirst(strtok($sqlUpper, ' '));
                $mensagem = "$acao executado com sucesso.";

                // Depois de INSERT/UPDATE/DELETE, tenta mostrar a tabela atualizada
                $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($tables)) {
                    $tabela = $tables[0];
                    $stmt   = $pdo->query("SELECT * FROM `$tabela`");
                    $dados  = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }

            // ======= Outros comandos (DROP, ALTER, etc.) =======
            else {
                $pdo->exec($sql);
                $mensagem = "Comando SQL executado (sem exibição de tabela).";
            }
        } catch (Exception $e) {
            $mensagem = "ERRO: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Playground SQL (CRUD + CREATE DATABASE/TABLE)</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }

        textarea {
            width: 100%;
            height: 120px;
            margin-bottom: 10px;
            font-family: monospace;
            font-size: 18px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 6px 10px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }

        .msg {
            margin-top: 10px;
            padding: 8px;
            border-radius: 4px;
        }

        .erro {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }

        .sucesso {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>

<body>
    <h2>Playground SQL (CRUD + CREATE DATABASE/TABLE)</h2>

    <p>
        Banco atual: <strong><?= htmlspecialchars($banco_atual) ?></strong>
    </p>

    <p>
        Para mudar de banco, digite no campo SQL:<br>
        <br>
        Depois, a página recarrega com a URL atualizada.
    </p>

    <form method="POST" action="">
        <label>Comando SQL:</label><br>
        <textarea name="sql">
Digite seu comando SQL aqui...</textarea><br>
        <button type="submit">Executar</button>
    </form>

    <?php if ($mensagem): ?>
        <div class="msg <?= strpos($mensagem, 'ERRO:') !== false ? 'erro' : 'sucesso' ?>">
            <?= htmlspecialchars($mensagem) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($dados)): ?>
        <h3>Resultado em tabela</h3>
        <table>
            <thead>
                <tr>
                    <?php foreach ($dados[0] as $key => $value): ?>
                        <th><?= htmlspecialchars(ucfirst($key)) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dados as $row): ?>
                    <tr>
                        <?php foreach ($row as $value): ?>
                            <td><?= htmlspecialchars($value) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>

</html>