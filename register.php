<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$user_count    = (int)$conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$is_first_user = ($user_count === 0);

$success = '';
$error   = '';
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name        = trim($_POST['full_name'] ?? '');
    $username         = trim($_POST['username'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_type        = $_POST['user_type'] ?? 'Accountant';

    if (strlen($full_name) < 2)
        $errors[] = 'पूरा नाम कम्तीमा २ अक्षर हुनुपर्छ।';
    if (strlen($username) < 3)
        $errors[] = 'Username कम्तीमा ३ अक्षर हुनुपर्छ।';
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username))
        $errors[] = 'Username मा अक्षर, अङ्क र _ मात्र हुन सक्छ।';
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'Email ठीक छैन।';
    if (strlen($password) < 6)
        $errors[] = 'Password कम्तीमा ६ अक्षर हुनुपर्छ।';
    elseif (!preg_match('/[0-9]/', $password))
        $errors[] = 'Password मा कम्तीमा १ अङ्क हुनुपर्छ।';
    if ($password !== $confirm_password)
        $errors[] = 'Password र Confirm Password मिलेन!';
    if (!in_array($user_type, ['Admin','Accountant','Viewer']))
        $errors[] = 'User Type ठीक छैन।';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) $errors[] = 'Username "'.htmlspecialchars($username).'" पहिले नै छ।';
    }
    if (empty($errors) && !empty($email)) {
        $ecol = $conn->query("SHOW COLUMNS FROM users LIKE 'email'")->fetch();
        if ($ecol) {
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) $errors[] = 'यो Email पहिले नै register भइसकेको छ।';
        }
    }

    if (empty($errors)) {
        try {
            $hashed        = password_hash($password, PASSWORD_DEFAULT);
            $has_email_col = (bool)$conn->query("SHOW COLUMNS FROM users LIKE 'email'")->fetch();
            if ($has_email_col && !empty($email)) {
                $stmt = $conn->prepare("INSERT INTO users (username,password,full_name,user_type,email) VALUES (?,?,?,?,?)");
                $stmt->execute([$username,$hashed,$full_name,$user_type,$email]);
            } else {
                $stmt = $conn->prepare("INSERT INTO users (username,password,full_name,user_type) VALUES (?,?,?,?)");
                $stmt->execute([$username,$hashed,$full_name,$user_type]);
            }
            $new_id = $conn->lastInsertId();

            if ($is_first_user) {
                $_SESSION['user_id']   = $new_id;
                $_SESSION['username']  = $username;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['user_type'] = $user_type;
                header('Location: dashboard.php');
                exit();
            }
            $success = htmlspecialchars($full_name);
        } catch (PDOException $e) {
            $errors[] = 'Database Error: '.$e->getMessage();
        }
    }
    if (!empty($errors)) $error = implode('<br>', $errors);
}
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Nepali Accounting System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* ── Page wrapper ── */
        body.reg-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a365d 0%, #2c5282 60%, #1a365d 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            font-family: 'Mukta', Arial, sans-serif;
        }

        /* ── Card ── */
        .reg-card {
            background: #fff;
            width: 100%;
            max-width: 480px;
            border-radius: 16px;
            box-shadow: 0 12px 40px rgba(0,0,0,0.22);
            padding: 38px 36px 32px;
            animation: slideUp .4s ease;
        }
        @keyframes slideUp {
            from { opacity:0; transform:translateY(22px); }
            to   { opacity:1; transform:translateY(0);    }
        }

        /* ── Logo ── */
        .reg-logo { text-align:center; margin-bottom:24px; }
        .reg-logo .flag { font-size:38px; display:block; margin-bottom:8px; }
        .reg-logo h1 { font-size:21px; font-weight:700; color:#1a365d; margin:0 0 4px; }
        .reg-logo p  { font-size:13px; color:#718096; margin:0; }

        /* ── Divider label ── */
        .sec-divider {
            display:flex; align-items:center; gap:10px;
            margin: 6px 0 16px;
        }
        .sec-divider::before,
        .sec-divider::after { content:''; flex:1; height:1px; background:#e2e8f0; }
        .sec-divider span {
            font-size:11px; font-weight:700; text-transform:uppercase;
            letter-spacing:.7px; color:#a0aec0;
        }

        /* ── Form elements ── */
        .fg { margin-bottom:16px; }
        .fg label {
            display:block; margin-bottom:5px;
            font-size:14px; font-weight:600; color:#2d3748;
        }
        .fg label .req { color:#e53e3e; margin-left:2px; }
        .fg label .opt { color:#a0aec0; font-weight:400; font-size:13px; }
        .fg input, .fg select {
            width:100%; padding:11px 14px;
            border:1.5px solid #e2e8f0; border-radius:7px;
            font-size:14px; font-family:inherit; color:#2d3748;
            background:#fff; transition:border-color .2s, box-shadow .2s;
            box-sizing:border-box;
        }
        .fg input:focus, .fg select:focus {
            outline:none; border-color:#1a365d;
            box-shadow:0 0 0 3px rgba(26,54,93,.1);
        }

        /* password eye toggle */
        .pw-wrap { position:relative; }
        .pw-wrap input { padding-right:44px; }
        .eye-btn {
            position:absolute; right:12px; top:50%; transform:translateY(-50%);
            background:none; border:none; cursor:pointer;
            font-size:17px; color:#a0aec0; padding:0; line-height:1;
        }

        /* strength bar */
        .sbar { height:4px; background:#e2e8f0; border-radius:2px; margin-top:7px; overflow:hidden; }
        .sbar-fill { height:100%; width:0; border-radius:2px; transition:width .3s,background .3s; }
        .sbar-txt { font-size:12px; font-weight:600; min-height:18px; margin-top:3px; }

        /* requirements */
        .reqs { margin-top:5px; }
        .req-row {
            font-size:12px; display:flex; align-items:center;
            gap:5px; color:#a0aec0; line-height:1.9;
        }
        .req-row.ok  { color:#276749; }

        /* role cards */
        .role-wrap { display:flex; gap:8px; }
        .role-btn {
            flex:1; border:2px solid #e2e8f0; border-radius:8px;
            padding:10px 6px; cursor:pointer; text-align:center;
            background:#fff; transition:all .2s; user-select:none;
        }
        .role-btn:hover { border-color:#1a365d; background:#f0f4ff; }
        .role-btn.on    { border-color:#1a365d; background:#1a365d; color:#fff; }
        .role-btn .ri   { font-size:22px; display:block; margin-bottom:3px; }
        .role-btn .rn   { font-size:13px; font-weight:600; }
        .role-btn .rd   { font-size:11px; opacity:.7; margin-top:1px; }

        /* messages */
        .msg {
            padding:13px 16px; border-radius:7px;
            font-size:14px; font-weight:500; margin-bottom:16px;
            border:1px solid;
        }
        .msg.err  { background:#fff5f5; color:#c53030; border-color:#feb2b2; }
        .msg.info { background:#ebf8ff; color:#2b6cb0; border-color:#bee3f8; }

        /* submit button */
        .sub-btn {
            width:100%; padding:13px; margin-top:8px;
            background:#1a365d; color:#fff; border:none;
            border-radius:8px; font-size:15px; font-weight:600;
            font-family:inherit; cursor:pointer;
            transition:background .2s, transform .15s, box-shadow .2s;
            letter-spacing:.3px;
        }
        .sub-btn:hover {
            background:#2a4a7f;
            transform:translateY(-1px);
            box-shadow:0 4px 14px rgba(26,54,93,.3);
        }

        /* bottom login link */
        .login-link {
            text-align:center; margin-top:18px;
            font-size:14px; color:#718096;
        }
        .login-link a {
            color:#1a365d; font-weight:700; text-decoration:none;
        }
        .login-link a:hover { text-decoration:underline; }

        /* ── SUCCESS STATE ── */
        .success-state {
            text-align:center;
            padding:8px 0 4px;
            animation:slideUp .4s ease;
        }
        .success-state .checkmark {
            width:72px; height:72px;
            background:#f0fff4;
            border:3px solid #9ae6b4;
            border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            font-size:34px;
            margin:0 auto 18px;
            animation:popIn .5s cubic-bezier(.175,.885,.32,1.275);
        }
        @keyframes popIn {
            0%   { transform:scale(0); opacity:0; }
            70%  { transform:scale(1.15); }
            100% { transform:scale(1); opacity:1; }
        }
        .success-state h2 {
            font-size:22px; font-weight:700;
            color:#1a365d; margin:0 0 8px;
        }
        .success-state .succ-name {
            font-size:15px; color:#276749;
            font-weight:600; margin-bottom:6px;
        }
        .success-state p {
            font-size:14px; color:#718096;
            margin:0 0 26px; line-height:1.6;
        }
        .login-now-btn {
            display:inline-flex; align-items:center; gap:8px;
            padding:13px 36px;
            background:#1a365d; color:#fff;
            border:none; border-radius:8px;
            font-size:15px; font-weight:700;
            font-family:inherit; cursor:pointer;
            text-decoration:none;
            transition:background .2s, transform .15s, box-shadow .2s;
            letter-spacing:.3px;
        }
        .login-now-btn:hover {
            background:#2a4a7f;
            transform:translateY(-2px);
            box-shadow:0 6px 18px rgba(26,54,93,.3);
        }
        .login-now-btn .arrow { font-size:18px; }

        .or-divider {
            display:flex; align-items:center; gap:12px;
            margin:20px 0 16px; color:#a0aec0; font-size:13px;
        }
        .or-divider::before, .or-divider::after {
            content:''; flex:1; height:1px; background:#e2e8f0;
        }

        .back-home-link {
            display:block; text-align:center;
            font-size:13px; color:#a0aec0; text-decoration:none;
        }
        .back-home-link:hover { color:#1a365d; }
    </style>
</head>
<body class="reg-page">
<div class="reg-card">

    <div class="reg-logo">
        <span class="flag">🇳🇵</span>
        <h1>नयाँ Account बनाउनुहोस्</h1>
        <p>Nepali Accounting System</p>
    </div>

    <?php if ($success): ?>
    <!-- ══════════ SUCCESS ══════════ -->
    <div class="success-state">
        <div class="checkmark">✅</div>
        <h2>Account बन्यो!</h2>
        <div class="succ-name">👤 <?php echo $success; ?></div>
        <p>
            तपाईंको account सफलतापूर्वक register भयो।<br>
            अब Login गरेर Accounting System प्रयोग गर्न सक्नुहुन्छ।
        </p>

        <a href="login.php" class="login-now-btn">
            🔐 Login गर्नुहोस् <span class="arrow">→</span>
        </a>

        <div class="or-divider">वा</div>

        <a href="register.php" class="back-home-link">
            ➕ अर्को account बनाउनुहोस्
        </a>
    </div>

    <?php else: ?>
    <!-- ══════════ FORM ══════════ -->

    <?php if ($is_first_user): ?>
    <div class="msg info">
        🎉 पहिलो setup! यो account Admin हुनेछ — register भएपछि dashboard खुल्नेछ।
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="msg err">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>

        <div class="fg">
            <label>पूरा नाम <span class="req">*</span></label>
            <input type="text" name="full_name"
                   placeholder="e.g. Ram Prasad Sharma"
                   value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                   required autofocus>
        </div>

        <div class="sec-divider"><span>Account</span></div>

        <div class="fg">
            <label>Username <span class="req">*</span></label>
            <input type="text" name="username" id="unF"
                   placeholder="e.g. ram_sharma"
                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                   autocomplete="off" required
                   oninput="chkUn(this.value)">
            <div class="reqs">
                <div class="req-row" id="ru1">⚪ कम्तीमा ३ अक्षर</div>
                <div class="req-row" id="ru2">⚪ अक्षर, अङ्क र _ मात्र</div>
            </div>
        </div>

        <div class="fg">
            <label>Email <span class="opt">(optional)</span></label>
            <input type="email" name="email"
                   placeholder="example@gmail.com"
                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>

        <div class="sec-divider"><span>Password</span></div>

        <div class="fg">
            <label>Password <span class="req">*</span></label>
            <div class="pw-wrap">
                <input type="password" name="password" id="pw1"
                       placeholder="कम्तीमा ६ अक्षर + १ अङ्क" required
                       oninput="chkStr(this.value);chkMatch()">
                <button type="button" class="eye-btn" onclick="eye('pw1',this)">👁</button>
            </div>
            <div class="sbar"><div class="sbar-fill" id="sf"></div></div>
            <div class="sbar-txt" id="st"></div>
            <div class="reqs">
                <div class="req-row" id="rp1">⚪ कम्तीमा ६ अक्षर</div>
                <div class="req-row" id="rp2">⚪ कम्तीमा १ अङ्क</div>
            </div>
        </div>

        <div class="fg">
            <label>Confirm Password <span class="req">*</span></label>
            <div class="pw-wrap">
                <input type="password" name="confirm_password" id="pw2"
                       placeholder="Password फेरि लेख्नुहोस्" required
                       oninput="chkMatch()">
                <button type="button" class="eye-btn" onclick="eye('pw2',this)">👁</button>
            </div>
            <div class="sbar-txt" id="mt"></div>
        </div>

        <div class="sec-divider"><span>Role</span></div>

        <div class="fg">
            <label>User Type <span class="req">*</span></label>
            <input type="hidden" name="user_type" id="ut"
                   value="<?php echo htmlspecialchars($_POST['user_type'] ?? 'Admin'); ?>">
            <div class="role-wrap">
                <div class="role-btn <?php echo(($_POST['user_type']??'Admin')==='Admin'?'on':''); ?>"
                     onclick="role(this,'Admin')">
                    <span class="ri">👑</span><div class="rn">Admin</div><div class="rd">पूर्ण अधिकार</div>
                </div>
                <div class="role-btn <?php echo(($_POST['user_type']??'')==='Accountant'?'on':''); ?>"
                     onclick="role(this,'Accountant')">
                    <span class="ri">📊</span><div class="rn">Accountant</div><div class="rd">Data entry</div>
                </div>
                <div class="role-btn <?php echo(($_POST['user_type']??'')==='Viewer'?'on':''); ?>"
                     onclick="role(this,'Viewer')">
                    <span class="ri">👀</span><div class="rn">Viewer</div><div class="rd">हेर्ने मात्र</div>
                </div>
            </div>
        </div>

        <button type="submit" class="sub-btn">✅ Register गर्नुहोस्</button>
    </form>

    <div class="login-link">
        पहिले नै account छ? <a href="login.php">Login गर्नुहोस् →</a>
    </div>

    <?php endif; ?>
</div>

<script>
function eye(id, btn) {
    const f = document.getElementById(id);
    f.type  = f.type === 'password' ? 'text' : 'password';
    btn.textContent = f.type === 'password' ? '👁' : '🙈';
}

function setR(id, ok) {
    const el = document.getElementById(id);
    if (!el) return;
    const t = el.textContent.slice(2);
    el.className = 'req-row' + (ok ? ' ok' : '');
    el.textContent = (ok ? '✅' : '⚪') + t;
}

function chkUn(v) {
    setR('ru1', v.length >= 3);
    setR('ru2', /^[a-zA-Z0-9_]*$/.test(v));
}

function chkStr(pw) {
    let s = 0;
    if (pw.length >= 6)          s++;
    if (pw.length >= 10)         s++;
    if (/[0-9]/.test(pw))        s++;
    if (/[A-Z]/.test(pw))        s++;
    if (/[^a-zA-Z0-9]/.test(pw)) s++;
    const f = document.getElementById('sf');
    const t = document.getElementById('st');
    f.style.width = (s/5*100) + '%';
    if      (s <= 1) { f.style.background='#e53e3e'; t.textContent='🔴 कमजोर';  t.style.color='#e53e3e'; }
    else if (s <= 3) { f.style.background='#f6ad55'; t.textContent='🟡 ठीकठाक'; t.style.color='#c05621'; }
    else             { f.style.background='#276749'; t.textContent='🟢 बलियो';  t.style.color='#276749'; }
    setR('rp1', pw.length >= 6);
    setR('rp2', /[0-9]/.test(pw));
}

function chkMatch() {
    const pw = document.getElementById('pw1').value;
    const cp = document.getElementById('pw2').value;
    const mt = document.getElementById('mt');
    if (!cp) { mt.textContent = ''; return; }
    if (pw === cp) { mt.textContent = '✅ Password मिल्यो!'; mt.style.color = '#276749'; }
    else           { mt.textContent = '❌ Password मिलेन!';  mt.style.color = '#e53e3e'; }
}

function role(card, val) {
    document.querySelectorAll('.role-btn').forEach(c => c.classList.remove('on'));
    card.classList.add('on');
    document.getElementById('ut').value = val;
}
</script>
</body>
</html>