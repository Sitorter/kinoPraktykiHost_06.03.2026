<?php
session_start();

// --------------------------------------------------
//    USTAWIENIA LOGOWANIA – ZMIEŃ TO NATYCHMIAST !
// --------------------------------------------------
$ADMIN_LOGIN    = 'admin';
$ADMIN_HASLO    = 'haslo';   // ← tutaj zmień na własne, mocne hasło

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === $ADMIN_LOGIN && $password === $ADMIN_HASLO) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: index.php");
        exit;
    } else {
        $error = 'Nieprawidłowy login lub hasło';
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel administracyjny – logowanie</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f0f4f8;
            font-family: system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .login-box {
            background: white;
            width: 100%;
            max-width: 420px;
            padding: 2.5rem 2rem;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }

        h1 {
            color: #1d4ed8;
            font-size: 1.8rem;
            text-align: center;
            margin-bottom: 1.8rem;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.9rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.4rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #475569;
            font-weight: 500;
            font-size: 0.95rem;
        }

        input {
            width: 100%;
            padding: 0.9rem 1rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 1rem;
            background: #f8fafc;
            transition: all 0.15s;
        }

        input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
            background: white;
        }

        button {
            width: 100%;
            padding: 1rem;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.05rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.18s;
        }

        button:hover {
            background: #2563eb;
        }

        .info {
            text-align: center;
            margin-top: 1.8rem;
            color: #64748b;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<div class="login-box">
    <h1>Panel administracyjny</h1>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="username">Login</label>
            <input type="text" id="username" name="username" required autofocus placeholder="admin" value="<?= htmlspecialchars($ADMIN_LOGIN) ?>">
        </div>

        <div class="form-group">
            <label for="password">Hasło</label>
            <input type="password" id="password" name="password" required placeholder="••••••••">
        </div>

        <button type="submit">Zaloguj się</button>
    </form>

    <div class="info">
        Dostęp tylko dla administratora
    </div>
</div>

</body>
</html>