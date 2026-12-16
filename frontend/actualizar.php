<?php
$projectDir = dirname(__DIR__);
$branch = trim(shell_exec("cd $projectDir && git branch --show-current 2>&1"));
$lastCommit = trim(shell_exec("cd $projectDir && git log -1 --oneline 2>&1"));
$remoteUrl = trim(shell_exec("cd $projectDir && git remote get-url origin 2>&1"));

$result = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $output = shell_exec("cd $projectDir && git pull 2>&1");
    if (stripos($output, 'error') !== false || stripos($output, 'fatal') !== false) {
        $error = $output;
    } else {
        $result = $output;
        $lastCommit = trim(shell_exec("cd $projectDir && git log -1 --oneline 2>&1"));
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualizar Sistema PV</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #1a1a2e;
            color: #eee;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: #16213e;
            border-radius: 12px;
            padding: 40px;
            width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        h1 {
            text-align: center;
            margin-bottom: 30px;
            color: #0f3460;
            background: #e94560;
            padding: 15px;
            border-radius: 8px;
        }
        .info {
            background: #0f3460;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .info p { margin: 5px 0; }
        .info span { color: #e94560; font-weight: bold; }
        .btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-update {
            background: #e94560;
            color: white;
        }
        .btn-update:hover { background: #c73650; }
        .btn-update:disabled {
            background: #555;
            cursor: not-allowed;
        }
        .output {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 13px;
            white-space: pre-wrap;
            word-break: break-all;
        }
        .success { background: #1b4332; color: #95d5b2; border: 1px solid #2d6a4f; }
        .error { background: #3d0000; color: #ff6b6b; border: 1px solid #6a040f; }
        .spinner {
            display: none;
            text-align: center;
            margin-top: 20px;
        }
        .spinner::after {
            content: '';
            display: inline-block;
            width: 30px;
            height: 30px;
            border: 4px solid #e94560;
            border-top: 4px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="container">
        <h1>Actualizar Sistema PV</h1>

        <div class="info">
            <p><span>Rama:</span> <?php echo htmlspecialchars($branch); ?></p>
            <p><span>Ultima version:</span> <?php echo htmlspecialchars($lastCommit); ?></p>
            <p><span>Servidor:</span> <?php echo htmlspecialchars($remoteUrl); ?></p>
        </div>

        <form method="POST" id="form">
            <button type="submit" class="btn btn-update" id="btn">ACTUALIZAR SISTEMA</button>
        </form>

        <div class="spinner" id="spinner"></div>

        <?php if ($result): ?>
            <div class="output success"><?php echo htmlspecialchars($result); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="output error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
    </div>

    <script>
        document.getElementById('form').addEventListener('submit', function() {
            document.getElementById('btn').disabled = true;
            document.getElementById('btn').textContent = 'Actualizando...';
            document.getElementById('spinner').style.display = 'block';
        });
    </script>
</body>
</html>
