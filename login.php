<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username र Password दुवै अनिवार्य छ!';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Username वा Password मिलेन!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Nepali Accounting System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .login-box {
            animation: fadeUp 0.4s ease;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 44px; }
        .pw-toggle {
            position: absolute; right: 12px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none;
            cursor: pointer; font-size: 17px;
            color: var(--text-muted); padding: 0;
        }

        /* Wrong password hint box */
        .hint-box {
            display: none;
            background: #fff8f0;
            border: 1.5px solid #fbd38d;
            border-radius: var(--radius-sm);
            padding: 14px 16px;
            margin-top: 14px;
            font-size: 13.5px;
            color: #744210;
            animation: fadeIn 0.3s ease;
        }
        .hint-box.show { display: block; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .hint-box p { margin-bottom: 6px; font-weight: 600; }
        .hint-box ul { padding-left: 18px; line-height: 2; }
        .hint-register-btn {
            display: block;
            width: 100%;
            margin-top: 12px;
            padding: 10px;
            background: #1a365d;
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 600;
            font-family: 'Mukta', sans-serif;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: background 0.2s;
        }
        .hint-register-btn:hover { background: #2a4a7f; }

        .divider-text {
            text-align: center;
            font-size: 13px;
            color: var(--text-muted);
            margin: 16px 0 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .divider-text::before,
        .divider-text::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        .register-link-btn {
            display: block;
            width: 100%;
            margin-top: 10px;
            padding: 11px;
            background: transparent;
            color: #1a365d;
            border: 2px solid #1a365d;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 600;
            font-family: 'Mukta', sans-serif;
            text-align: center;
            text-decoration: none;
            transition: all 0.2s;
        }
        .register-link-btn:hover {
            background: #1a365d;
            color: white;
        }
    </style>
</head>
<body class="login-page">
    <div class="login-box">
        <div class="login-logo">
            <span class="flag">🇳🇵</span>
            <h1>Accounting System</h1>
            <p>नेपाली लेखा प्रणाली</p>
        </div>

        <?php if ($error): ?>
            <div class="message error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="login-form" id="loginForm">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username"
                       placeholder="आफ्नो username लेख्नुहोस्"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                       required autofocus id="usernameInput">
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="pw-wrap">
                    <input type="password" name="password" id="pwInput"
                           placeholder="••••••••" required>
                    <button type="button" class="pw-toggle" onclick="togglePw()">👁</button>
                </div>
            </div>
            <button type="submit" class="login-btn">🔐 Login गर्नुहोस्</button>
        </form>

        <!-- Password wrong bhayepachi dekhincha -->
        <?php if ($error && strpos($error, 'मिलेन') !== false): ?>
        <div class="hint-box show" id="hintBox">
            <p>⚠️ Password मिलेन — के गर्ने?</p>
            <ul>
                <li>Caps Lock बन्द छ कि छैन हेर्नुहोस्</li>
                <li>Username ठीक छ कि छैन जाँच्नुहोस्</li>
                <li>अझै याद छैन भने नयाँ account बनाउनुहोस्</li>
            </ul>
            <a href="register.php" class="hint-register-btn">
                ✨ नयाँ Account बनाउनुहोस्
            </a>
        </div>
        <?php endif; ?>

        <!-- Always visible register link -->
        <div class="divider-text">वा</div>
        <a href="register.php" class="register-link-btn">
            📝 नयाँ Account Register गर्नुहोस्
        </a>
    </div>

    <script>
    function togglePw() {
        const f   = document.getElementById('pwInput');
        const btn = document.querySelector('.pw-toggle');
        f.type    = f.type === 'password' ? 'text' : 'password';
        btn.textContent = f.type === 'password' ? '👁' : '🙈';
    }
    </script>
</body>
</html>