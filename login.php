<?php
session_start();
if(isset($_SESSION['logged_in'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Manajemen Aktivitas Siswa</title>
    <!-- Use Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            overflow: hidden;
            position: relative;
        }

        /* Animated floating orbs */
        .login-wrap::before,
        .login-wrap::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }
        .login-wrap::before {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(129,140,248,0.15), transparent 70%);
            top: -100px;
            left: -100px;
            animation: floatOrb1 8s ease-in-out infinite;
        }
        .login-wrap::after {
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(34,211,238,0.1), transparent 70%);
            bottom: -80px;
            right: -80px;
            animation: floatOrb2 10s ease-in-out infinite;
        }

        @keyframes floatOrb1 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(60px, 40px) scale(1.1); }
        }
        @keyframes floatOrb2 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-50px, -30px) scale(1.15); }
        }

        .login-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            width: 100vw;
            padding: 20px;
            position: relative;
            z-index: 1;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            text-align: center;
            padding: 44px 40px;
            border: 1px solid rgba(129, 140, 248, 0.1);
            box-shadow:
                0 24px 80px rgba(0, 0, 0, 0.35),
                0 0 60px rgba(129, 140, 248, 0.04);
            position: relative;
            z-index: 2;
            animation: cardAppear 0.6s cubic-bezier(.34,1.56,.64,1);
        }

        @keyframes cardAppear {
            from { opacity: 0; transform: translateY(30px) scale(0.96); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .login-card .brand-logo {
            justify-content: center;
            font-size: 1.9rem;
            margin-bottom: 8px;
        }
        .login-card .brand-logo i {
            width: 34px;
            height: 34px;
        }
        .login-card h2 {
            margin-bottom: 32px;
            font-size: 0.95rem;
            color: var(--text-muted);
            font-weight: 400;
            letter-spacing: 0.01em;
        }
        .error-msg {
            color: var(--danger);
            background: rgba(251, 113, 133, 0.08);
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-size: 0.88rem;
            border: 1px solid rgba(251, 113, 133, 0.15);
            text-align: left;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .error-msg::before {
            content: '⚠';
            font-size: 1rem;
        }
        .btn-full {
            width: 100%;
            margin-top: 12px;
            padding: 13px 22px;
            font-size: 0.95rem;
        }
        .demo-credentials {
            font-size: 0.78rem;
            color: var(--text-muted);
            margin-bottom: 15px;
            text-align: left;
            background: rgba(129, 140, 248, 0.04);
            padding: 12px;
            border-radius: 8px;
            border: 1px solid rgba(129, 140, 248, 0.08);
        }
        .login-footer {
            margin-top: 24px;
            font-size: 0.75rem;
            color: var(--text-muted);
            opacity: 0.6;
        }
    </style>
</head>
<body>
    <div class="login-wrap">
        <div class="login-card glass-card">
            <div class="brand-logo">
                <i data-lucide="shield-check" class="logo-icon"></i>
                <span>EduTrack Pro</span>
            </div>
            <h2>Selamat datang, silakan masuk.</h2>
            
            <?php if(isset($_GET['error'])): ?>
                <div class="error-msg">Username atau Password salah!</div>
            <?php endif; ?>

            <form action="auth.php" method="POST">
                <div class="form-group" style="text-align: left;">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                </div>
                <div class="form-group" style="text-align: left;">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-full"><i data-lucide="log-in"></i> Masuk</button>
            </form>
        </div>
    </div>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
