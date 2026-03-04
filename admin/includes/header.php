<?php
// Cabeçalho HTML compartilhado por todas as páginas do painel
// $paginaAtiva deve ser definida antes de incluir este arquivo
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> — <?= $tituloPagina ?? 'Painel' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<style>
:root {
  --bg:      #050608;
  --surface: #0d0f12;
  --card:    #111318;
  --border:  #1e2229;
  --accent:  #e8ff47;
  --accent2: #00d4ff;
  --red:     #ff4747;
  --green:   #47ff8a;
  --text:    #f0f2f5;
  --muted:   #5a6070;
  --sidebar: 240px;
  --font-d:  'Bebas Neue', sans-serif;
  --font-b:  'DM Sans', sans-serif;
  --font-m:  'DM Mono', monospace;
  --r:       10px;
  --r2:      18px;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
  background: var(--bg); color: var(--text);
  font-family: var(--font-b); font-size: 15px;
  line-height: 1.6; overflow-x: hidden;
  display: flex; min-height: 100vh;
}

/* ---- SIDEBAR ---- */
.sidebar {
  width: var(--sidebar); flex-shrink: 0;
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex; flex-direction: column;
  position: fixed; top: 0; left: 0; bottom: 0;
  z-index: 100;
  transition: transform 0.3s;
}
.sidebar-logo {
  padding: 28px 24px 20px;
  border-bottom: 1px solid var(--border);
  text-decoration: none;
  display: flex; align-items: center; gap: 10px;
}
.sidebar-logo-mark {
  width: 32px; height: 32px; border-radius: 8px;
  background: var(--accent); display: grid; place-items: center; flex-shrink: 0;
}
.sidebar-logo-mark svg { color: #000; }
.sidebar-logo-text {
  font-family: var(--font-d); font-size: 22px;
  letter-spacing: 3px; color: var(--text);
}
.sidebar-logo-text span { color: var(--accent); }

.sidebar-nav { flex: 1; padding: 20px 12px; overflow-y: auto; }
.nav-group-label {
  font-size: 10px; font-weight: 700; letter-spacing: 2px;
  color: var(--muted); text-transform: uppercase;
  padding: 0 12px 8px; display: block;
}
.nav-item {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 12px; border-radius: var(--r);
  text-decoration: none; color: var(--muted);
  font-size: 14px; font-weight: 500;
  transition: all 0.2s; margin-bottom: 2px;
}
.nav-item svg { flex-shrink: 0; }
.nav-item:hover { color: var(--text); background: var(--card); }
.nav-item.active { color: #000; background: var(--accent); }
.nav-item.active svg { color: #000; }

.sidebar-footer {
  padding: 16px 12px;
  border-top: 1px solid var(--border);
}
.user-info {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 12px; border-radius: var(--r);
  margin-bottom: 8px;
}
.user-avatar {
  width: 34px; height: 34px; border-radius: 50%;
  background: rgba(232,255,71,0.12);
  border: 1.5px solid rgba(232,255,71,0.3);
  display: grid; place-items: center; flex-shrink: 0;
  font-size: 13px; font-weight: 700; color: var(--accent);
}
.user-name { font-size: 13px; font-weight: 600; line-height: 1.3; }
.user-role {
  font-size: 11px; color: var(--muted);
  text-transform: capitalize; letter-spacing: 0.5px;
}
.btn-logout {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 12px; border-radius: var(--r);
  text-decoration: none; color: var(--muted);
  font-size: 13px; font-weight: 500;
  transition: all 0.2s; width: 100%;
  background: none; border: none; cursor: pointer;
  font-family: var(--font-b);
}
.btn-logout:hover { color: var(--red); background: rgba(255,71,71,0.08); }

/* ---- MAIN ---- */
.main {
  margin-left: var(--sidebar);
  flex: 1; display: flex; flex-direction: column;
  min-height: 100vh;
}
.topbar {
  background: var(--surface); border-bottom: 1px solid var(--border);
  padding: 16px 32px;
  display: flex; align-items: center; justify-content: space-between;
  position: sticky; top: 0; z-index: 50;
}
.topbar-title {
  font-family: var(--font-d); font-size: 26px; letter-spacing: 1px;
}
.topbar-right { display: flex; align-items: center; gap: 12px; }

.page-content { padding: 32px; flex: 1; }

/* ---- COMPONENTES ---- */
.card {
  background: var(--card); border: 1px solid var(--border);
  border-radius: var(--r2); overflow: hidden;
}
.card-header {
  padding: 20px 24px; border-bottom: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
}
.card-title {
  font-size: 15px; font-weight: 600;
}
.card-body { padding: 24px; }

/* Stat cards */
.stat-grid {
  display: grid; grid-template-columns: repeat(4, 1fr);
  gap: 20px; margin-bottom: 32px;
}
.stat-card {
  background: var(--card); border: 1px solid var(--border);
  border-radius: var(--r2); padding: 24px;
  position: relative; overflow: hidden;
  transition: border-color 0.3s, transform 0.3s;
}
.stat-card:hover { border-color: rgba(232,255,71,0.2); transform: translateY(-2px); }
.stat-card::before {
  content: ''; position: absolute; inset: 0;
  background: linear-gradient(135deg, rgba(232,255,71,0.03), transparent);
}
.stat-card-label {
  font-size: 12px; font-weight: 600; letter-spacing: 1.5px;
  color: var(--muted); text-transform: uppercase; margin-bottom: 10px;
}
.stat-card-num {
  font-family: var(--font-d); font-size: 44px;
  line-height: 1; color: var(--accent);
}
.stat-card-sub { font-size: 12px; color: var(--muted); margin-top: 6px; }
.stat-card-icon {
  position: absolute; right: 20px; top: 20px;
  color: rgba(232,255,71,0.1);
}

/* Tabela */
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
thead tr { border-bottom: 1px solid var(--border); }
th {
  padding: 12px 16px; text-align: left;
  font-size: 11px; font-weight: 700; letter-spacing: 1.5px;
  color: var(--muted); text-transform: uppercase;
  white-space: nowrap;
}
td {
  padding: 14px 16px;
  font-size: 14px; border-bottom: 1px solid rgba(30,34,41,0.6);
  vertical-align: middle;
}
tbody tr { transition: background 0.15s; }
tbody tr:hover { background: rgba(255,255,255,0.02); }
tbody tr:last-child td { border-bottom: none; }

/* Badges de etapa */
.badge {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 4px 10px; border-radius: 50px;
  font-size: 11px; font-weight: 600; letter-spacing: 1px;
  white-space: nowrap; text-transform: uppercase;
}
.badge-1 { background: rgba(90,96,112,0.2); color: var(--muted); border: 1px solid rgba(90,96,112,0.3); }
.badge-2 { background: rgba(0,212,255,0.1); color: var(--accent2); border: 1px solid rgba(0,212,255,0.2); }
.badge-3 { background: rgba(232,150,47,0.1); color: #ffaa47; border: 1px solid rgba(232,150,47,0.2); }
.badge-4 { background: rgba(232,255,71,0.1); color: var(--accent); border: 1px solid rgba(232,255,71,0.2); }
.badge-5 { background: rgba(71,255,138,0.1); color: var(--green); border: 1px solid rgba(71,255,138,0.2); }
.badge-dot { width: 5px; height: 5px; border-radius: 50%; background: currentColor; }

/* Botões */
.btn {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 10px 18px; border-radius: var(--r);
  font-family: var(--font-b); font-size: 13px; font-weight: 600;
  letter-spacing: 0.5px; text-decoration: none;
  border: none; cursor: pointer; transition: all 0.2s;
}
.btn-primary { background: var(--accent); color: #000; }
.btn-primary:hover { box-shadow: 0 8px 24px rgba(232,255,71,0.35); transform: translateY(-1px); }
.btn-secondary { background: var(--surface); color: var(--text); border: 1px solid var(--border); }
.btn-secondary:hover { border-color: rgba(232,255,71,0.3); color: var(--accent); }
.btn-danger { background: rgba(255,71,71,0.1); color: var(--red); border: 1px solid rgba(255,71,71,0.2); }
.btn-danger:hover { background: rgba(255,71,71,0.2); }
.btn-sm { padding: 6px 12px; font-size: 12px; }
.btn-icon { padding: 8px; }

/* Formulários */
.form-group { margin-bottom: 20px; }
label {
  display: block; font-size: 12px; font-weight: 600;
  letter-spacing: 1px; color: var(--muted); text-transform: uppercase;
  margin-bottom: 8px;
}
input[type=text], input[type=email], input[type=password],
input[type=tel], select, textarea {
  width: 100%; padding: 12px 16px;
  background: var(--surface); border: 1.5px solid var(--border);
  border-radius: var(--r); color: var(--text);
  font-family: var(--font-b); font-size: 14px;
  outline: none; transition: border-color 0.3s, box-shadow 0.3s;
  appearance: none;
}
input:focus, select:focus, textarea:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(232,255,71,0.1);
}
select option { background: var(--card); }
textarea { resize: vertical; min-height: 90px; }

/* Alertas */
.alert {
  padding: 14px 18px; border-radius: var(--r);
  font-size: 14px; margin-bottom: 20px;
  display: flex; align-items: center; gap: 10px;
}
.alert-success { background: rgba(71,255,138,0.08); border: 1px solid rgba(71,255,138,0.2); color: var(--green); }
.alert-error   { background: rgba(255,71,71,0.08);  border: 1px solid rgba(255,71,71,0.2);  color: var(--red); }
.alert-info    { background: rgba(0,212,255,0.08);  border: 1px solid rgba(0,212,255,0.2);  color: var(--accent2); }

/* Grid de formulário */
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.form-grid-3 { grid-template-columns: 1fr 1fr 1fr; }
.col-span-2 { grid-column: span 2; }

/* Paginação */
.pagination {
  display: flex; align-items: center; gap: 6px;
  padding: 20px 24px; border-top: 1px solid var(--border);
}
.page-btn {
  width: 34px; height: 34px; border-radius: 8px;
  display: grid; place-items: center;
  font-size: 13px; font-weight: 500;
  text-decoration: none; color: var(--muted);
  background: none; border: 1px solid var(--border);
  cursor: pointer; transition: all 0.2s;
}
.page-btn:hover, .page-btn.active {
  background: var(--accent); color: #000; border-color: var(--accent);
}

/* Modal */
.modal-overlay {
  position: fixed; inset: 0; z-index: 999;
  background: rgba(5,6,8,0.85); backdrop-filter: blur(8px);
  display: none; align-items: center; justify-content: center;
}
.modal-overlay.open { display: flex; }
.modal {
  background: var(--card); border: 1px solid var(--border);
  border-radius: var(--r2); width: 100%; max-width: 560px;
  max-height: 90vh; overflow-y: auto;
  padding: 32px;
  position: relative;
}
.modal-title {
  font-family: var(--font-d); font-size: 28px;
  letter-spacing: 1px; margin-bottom: 24px;
}
.modal-close {
  position: absolute; top: 20px; right: 20px;
  width: 32px; height: 32px; border-radius: 8px;
  background: var(--surface); border: 1px solid var(--border);
  display: grid; place-items: center; cursor: pointer;
  color: var(--muted); transition: all 0.2s;
}
.modal-close:hover { color: var(--text); border-color: var(--muted); }

/* Código de rastreio */
.tracking-code {
  font-family: var(--font-m); font-size: 13px;
  color: var(--accent); letter-spacing: 1.5px;
}

/* Empty state */
.empty-state {
  text-align: center; padding: 60px 24px; color: var(--muted);
}
.empty-state svg { margin-bottom: 16px; opacity: 0.3; }
.empty-state h3 { font-size: 16px; font-weight: 600; color: var(--text); margin-bottom: 8px; }
.empty-state p { font-size: 14px; }

/* Responsive */
@media (max-width: 1024px) {
  .stat-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
  .sidebar { transform: translateX(-100%); }
  .main { margin-left: 0; }
  .form-grid { grid-template-columns: 1fr; }
  .form-grid .col-span-2 { grid-column: span 1; }
}
</style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">
  <a href="dashboard.php" class="sidebar-logo">
    <div class="sidebar-logo-mark">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>
      </svg>
    </div>
    <span class="sidebar-logo-text">TRACK<span>R</span></span>
  </a>

  <nav class="sidebar-nav">
    <span class="nav-group-label">Principal</span>

    <a href="dashboard.php" class="nav-item <?= ($paginaAtiva ?? '') === 'dashboard' ? 'active' : '' ?>">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
        <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
      </svg>
      Dashboard
    </a>

    <a href="pedidos.php" class="nav-item <?= ($paginaAtiva ?? '') === 'pedidos' ? 'active' : '' ?>">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/>
      </svg>
      Pedidos
    </a>

    <a href="clientes.php" class="nav-item <?= ($paginaAtiva ?? '') === 'clientes' ? 'active' : '' ?>">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
      </svg>
      Clientes
    </a>

    <br>
    <?php if (($usuario['perfil_nome'] ?? '') === 'admin'): ?>
    <span class="nav-group-label">Administração</span>
    <a href="usuarios.php" class="nav-item <?= ($paginaAtiva ?? '') === 'usuarios' ? 'active' : '' ?>">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
      </svg>
      Usuários
    </a>
    <?php endif; ?>

    <br>
    <span class="nav-group-label">Site</span>
    <a href="../index.html" target="_blank" class="nav-item">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/>
        <path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/>
      </svg>
      Ver site público
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($usuario['nome'] ?? 'U', 0, 1)) ?></div>
      <div>
        <p class="user-name"><?= limpar($usuario['nome'] ?? '') ?></p>
        <p class="user-role"><?= limpar($usuario['perfil_nome'] ?? '') ?></p>
      </div>
    </div>
    <a href="logout.php" class="btn-logout">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Sair da conta
    </a>
  </div>
</aside>

<!-- ===== MAIN ===== -->
<div class="main" id="main-content">
