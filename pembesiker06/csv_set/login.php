<?php
require '../conn.php';

// Zaten giriş yapılmışsa dashboard'a git
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
// Ana admin session'ı varsa da dashboard'a git
if (isset($_SESSION['username']) && isset($_SESSION['is_admin'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Lütfen tüm alanları doldurun.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users_csv WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['is_admin'] = ($user['role'] === 'admin');
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Kullanıcı adı veya şifre hatalı!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>CSV Giriş</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Inter', sans-serif;
    background: #0f0f1a;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
}
.wrap { width: 100%; max-width: 400px; }
.brand {
    display: flex; align-items: center; gap: 12px;
    justify-content: center; margin-bottom: 32px;
}
.brand-icon {
    width: 48px; height: 48px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; color: white;
    box-shadow: 0 4px 16px rgba(99,102,241,0.4);
}
.brand-text { font-size: 20px; font-weight: 700; color: #f1f5f9; }
.brand-text span { display: block; font-size: 11px; font-weight: 400; color: rgba(255,255,255,0.4); letter-spacing: 1px; text-transform: uppercase; }
.card {
    background: #161622;
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: 20px;
    padding: 32px;
    box-shadow: 0 24px 48px rgba(0,0,0,0.4);
}
.card h2 { font-size: 18px; font-weight: 700; color: #f1f5f9; margin-bottom: 6px; }
.card p { font-size: 13px; color: rgba(255,255,255,0.4); margin-bottom: 28px; }
.fg { margin-bottom: 16px; }
.fg label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.6); }
.input-wrap { position: relative; }
.input-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.25); font-size: 14px; }
.input-wrap input {
    width: 100%; padding: 12px 14px 12px 40px;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px;
    color: #f1f5f9; font-size: 14px; font-family: 'Inter', sans-serif;
    transition: border-color .2s, box-shadow .2s;
}
.input-wrap input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.2); }
.input-wrap input::placeholder { color: rgba(255,255,255,0.2); }
.btn-login {
    width: 100%; padding: 13px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    border: none; border-radius: 10px;
    color: white; font-size: 14px; font-weight: 600;
    font-family: 'Inter', sans-serif;
    cursor: pointer; transition: opacity .2s, transform .1s;
    box-shadow: 0 4px 16px rgba(99,102,241,0.35);
    margin-top: 8px;
}
.btn-login:hover { opacity: .92; }
.btn-login:active { transform: scale(.98); }
.error-box {
    background: rgba(239,68,68,0.12);
    border: 1px solid rgba(239,68,68,0.3);
    border-radius: 10px;
    padding: 12px 14px;
    color: #fca5a5;
    font-size: 13px;
    margin-bottom: 20px;
    display: flex; align-items: center; gap: 8px;
}
.back-link {
    display: block; text-align: center;
    margin-top: 20px; font-size: 13px;
    color: rgba(255,255,255,0.3);
    text-decoration: none; transition: color .15s;
}
.back-link:hover { color: rgba(255,255,255,0.6); }
</style>
</head>
<body>
<div class="wrap">
    <div class="brand">
        <div class="brand-icon"><i class="fas fa-file-csv"></i></div>
        <div class="brand-text">CSV Yönetimi <span>shbndn panel</span></div>
    </div>
    <div class="card">
        <h2>Giriş Yap</h2>
        <p>Devam etmek için hesabınıza giriş yapın.</p>

        <?php if ($error): ?>
        <div class="error-box"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="fg">
                <label>Kullanıcı Adı</label>
                <div class="input-wrap">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="kullanici_adi" required autocomplete="username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
            </div>
            <div class="fg">
                <label>Şifre</label>
                <div class="input-wrap">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                </div>
            </div>
            <button type="submit" class="btn-login">
                <i class="fas fa-arrow-right-to-bracket"></i> Giriş Yap
            </button>
        </form>
    </div>
    <a href="../index.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Admin panele dön
    </a>
</div>
</body>
</html>
