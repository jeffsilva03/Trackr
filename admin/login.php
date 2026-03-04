<?php
require_once __DIR__ . '/includes/auth.php';

iniciarSessao();

// Se já está logado, vai direto ao dashboard
if (!empty($_SESSION['usuario']) && time() < ($_SESSION['expira'] ?? 0)) {
    header('Location: dashboard.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!$email || !$senha) {
        $erro = 'Preencha todos os campos.';
    } else {
        $usuario = login($email, $senha);
        if ($usuario) {
            salvarSessao($usuario);
            header('Location: dashboard.php');
            exit;
        } else {
            $erro = 'E-mail ou senha inválidos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TRACKR — Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<style>
:root {
  --bg: #050608; --surface: #0d0f12; --card: #111318;
  --border: #1e2229; --accent: #e8ff47; --text: #f0f2f5;
  --muted: #5a6070; --red: #ff4747;
  --font-d: 'Bebas Neue', sans-serif;
  --font-b: 'DM Sans', sans-serif;
  --font-m: 'DM Mono', monospace;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
  background: var(--bg); color: var(--text);
  font-family: var(--font-b); min-height: 100vh;
  display: flex; align-items: center; justify-content: center;
  overflow: hidden;
}
/* Grade de fundo */
body::before {
  content: '';
  position: fixed; inset: 0;
  background-image:
    linear-gradient(rgba(232,255,71,0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(232,255,71,0.03) 1px, transparent 1px);
  background-size: 50px 50px;
  mask-image: radial-gradient(ellipse 70% 70% at 50% 50%, black, transparent);
}
/* Orb de luz */
body::after {
  content: '';
  position: fixed; width: 500px; height: 500px; border-radius: 50%;
  background: radial-gradient(circle, rgba(232,255,71,0.1), transparent 70%);
  top: 50%; left: 50%; transform: translate(-50%,-50%);
  filter: blur(80px); pointer-events: none;
}

.login-wrap {
  width: 100%; max-width: 440px;
  padding: 24px;
  position: relative; z-index: 1;
}

.login-card {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 24px;
  padding: 44px 40px;
  position: relative; overflow: hidden;
}
.login-card::after {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; height: 1px;
  background: linear-gradient(90deg, transparent, var(--accent), transparent);
}

.login-header { text-align: center; margin-bottom: 36px; }
.login-logo {
  display: inline-flex; align-items: center; gap: 10px;
  margin-bottom: 24px;
}
.login-logo-mark {
  width: 40px; height: 40px; border-radius: 10px;
  background: var(--accent); display: grid; place-items: center;
}
.login-logo-mark svg { color: #000; }
.login-logo-text {
  font-family: var(--font-d); font-size: 28px; letter-spacing: 3px;
}
.login-logo-text span { color: var(--accent); }
.login-subtitle { font-size: 14px; color: var(--muted); }

.form-group { margin-bottom: 18px; }
label {
  display: block; font-size: 11px; font-weight: 700;
  letter-spacing: 1.5px; color: var(--muted);
  text-transform: uppercase; margin-bottom: 8px;
}
.input-wrap { position: relative; }
.input-icon {
  position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
  color: var(--muted); pointer-events: none; transition: color 0.3s;
}
input {
  width: 100%; padding: 13px 14px 13px 44px;
  background: var(--surface); border: 1.5px solid var(--border);
  border-radius: 10px; color: var(--text);
  font-family: var(--font-b); font-size: 14px;
  outline: none; transition: border-color 0.3s, box-shadow 0.3s;
}
input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(232,255,71,0.1);
}
input:focus ~ .input-icon { color: var(--accent); }

.btn-login {
  width: 100%; padding: 15px;
  background: var(--accent); color: #000;
  border: none; border-radius: 10px;
  font-family: var(--font-b); font-size: 15px; font-weight: 700;
  letter-spacing: 0.5px; cursor: pointer;
  transition: transform 0.2s, box-shadow 0.3s;
  margin-top: 8px;
}
.btn-login:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 32px rgba(232,255,71,0.35);
}
.btn-login:active { transform: translateY(0); }

.alert-error {
  display: flex; align-items: center; gap: 10px;
  padding: 12px 16px; border-radius: 10px;
  background: rgba(255,71,71,0.08); border: 1px solid rgba(255,71,71,0.25);
  color: #ff9090; font-size: 13px; margin-bottom: 20px;
}

.login-hint {
  text-align: center; margin-top: 20px;
  font-size: 12px; color: var(--muted);
  font-family: 'DM Mono', monospace;
}
.login-hint span { color: rgba(232,255,71,0.6); }

.back-link {
  display: flex; align-items: center; justify-content: center; gap: 6px;
  margin-top: 24px; font-size: 13px; color: var(--muted);
  text-decoration: none; transition: color 0.3s;
}
.back-link:hover { color: var(--accent); }
</style>
</head>
<body>

<div class="login-wrap" id="login-wrap">
  <div class="login-card">
    <div class="login-header">
      <div class="login-logo">
        <div class="login-logo-mark">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>
          </svg>
        </div>
        <span class="login-logo-text">TRACK<span>R</span></span>
      </div>
      <p class="login-subtitle">Painel administrativo — acesso restrito</p>
    </div>

    <?php if ($erro): ?>
    <div class="alert-error">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
      <?= limpar($erro) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label>E-mail</label>
        <div class="input-wrap">
          <input type="email" name="email" placeholder="seu@email.com"
            value="<?= limpar($_POST['email'] ?? '') ?>" autocomplete="email" required>
          <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
            <polyline points="22,6 12,13 2,6"/>
          </svg>
        </div>
      </div>

      <div class="form-group">
        <label>Senha</label>
        <div class="input-wrap">
          <input type="password" name="senha" placeholder="••••••••" autocomplete="current-password" required>
          <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0110 0v4"/>
          </svg>
        </div>
      </div>

      <button type="submit" class="btn-login">Entrar no painel</button>
    </form>

    <p class="login-hint">credencial padrão: <span>admin@rastreio.com</span> / <span>Admin@123</span></p>
  </div>

  <a href="../index.html" class="back-link">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <polyline points="15 18 9 12 15 6"/>
    </svg>
    Voltar ao site
  </a>
</div>

<script>
gsap.from('#login-wrap', { y: 40, opacity: 0, duration: 0.8, ease: 'expo.out' });
</script>
</body>
</html>
