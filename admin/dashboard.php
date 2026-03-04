<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = usuarioLogado();

$paginaAtiva  = 'dashboard';
$tituloPagina = 'Dashboard';

// Totais para os cards de estatística
$db = db();

$totalPedidos  = $db->query("SELECT COUNT(*) FROM pedidos")->fetchColumn();
$totalClientes = $db->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$pedidosHoje   = $db->query("SELECT COUNT(*) FROM pedidos WHERE DATE(criado_em) = CURDATE()")->fetchColumn();
$entregues     = $db->query("SELECT COUNT(*) FROM pedidos WHERE id_etapa_atual = 5")->fetchColumn();

// Pedidos recentes
$recentes = $db->query(
    "SELECT p.codigo_rastreio, c.nome AS cliente, e.titulo AS etapa,
            e.ordem AS etapa_ordem, p.criado_em
       FROM pedidos p
       JOIN clientes c     ON c.id = p.id_cliente
       JOIN etapas_padrao e ON e.id = p.id_etapa_atual
      ORDER BY p.criado_em DESC
      LIMIT 8"
)->fetchAll();

// Contagem por etapa (para gráfico)
$porEtapa = $db->query(
    "SELECT e.titulo, e.ordem, COUNT(p.id) AS total
       FROM etapas_padrao e
  LEFT JOIN pedidos p ON p.id_etapa_atual = e.id
      GROUP BY e.id ORDER BY e.ordem"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

  <div class="topbar">
    <h1 class="topbar-title">Dashboard</h1>
    <div class="topbar-right">
      <a href="pedidos.php?acao=novo" class="btn btn-primary">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Novo pedido
      </a>
    </div>
  </div>

  <div class="page-content">

    <!-- Stats -->
    <div class="stat-grid">
      <div class="stat-card">
        <p class="stat-card-label">Total de pedidos</p>
        <span class="stat-card-num" data-count="<?= $totalPedidos ?>"><?= $totalPedidos ?></span>
        <p class="stat-card-sub">cadastrados no sistema</p>
        <svg class="stat-card-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/>
        </svg>
      </div>
      <div class="stat-card">
        <p class="stat-card-label">Clientes</p>
        <span class="stat-card-num" data-count="<?= $totalClientes ?>"><?= $totalClientes ?></span>
        <p class="stat-card-sub">cadastrados</p>
        <svg class="stat-card-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
        </svg>
      </div>
      <div class="stat-card">
        <p class="stat-card-label">Cadastros hoje</p>
        <span class="stat-card-num" data-count="<?= $pedidosHoje ?>"><?= $pedidosHoje ?></span>
        <p class="stat-card-sub">novos pedidos</p>
        <svg class="stat-card-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/>
          <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
        </svg>
      </div>
      <div class="stat-card">
        <p class="stat-card-label">Entregues</p>
        <span class="stat-card-num" data-count="<?= $entregues ?>"><?= $entregues ?></span>
        <p class="stat-card-sub">concluídos com sucesso</p>
        <svg class="stat-card-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
      </div>
    </div>

    <div style="display:grid; grid-template-columns: 1fr 340px; gap:24px;">

      <!-- Pedidos recentes -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">Pedidos recentes</span>
          <a href="pedidos.php" class="btn btn-secondary btn-sm">Ver todos</a>
        </div>
        <?php if ($recentes): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Código</th>
                <th>Cliente</th>
                <th>Etapa</th>
                <th>Data</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentes as $p): ?>
              <tr>
                <td><span class="tracking-code"><?= limpar($p['codigo_rastreio']) ?></span></td>
                <td><?= limpar($p['cliente']) ?></td>
                <td><span class="badge badge-<?= $p['etapa_ordem'] ?>"><span class="badge-dot"></span><?= limpar($p['etapa']) ?></span></td>
                <td style="color:var(--muted); font-size:13px;"><?= date('d/m/Y H:i', strtotime($p['criado_em'])) ?></td>
                <td>
                  <a href="pedidos.php?acao=editar&codigo=<?= urlencode($p['codigo_rastreio']) ?>"
                     class="btn btn-secondary btn-sm btn-icon" title="Gerenciar">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/>
                      <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/>
          </svg>
          <h3>Nenhum pedido ainda</h3>
          <p>Cadastre o primeiro pedido para começar.</p>
        </div>
        <?php endif; ?>
      </div>

      <!-- Distribuição por etapa -->
      <div class="card">
        <div class="card-header">
          <span class="card-title">Por etapa</span>
        </div>
        <div class="card-body" style="padding-top:20px;">
          <?php foreach ($porEtapa as $e): ?>
          <?php
            $max = max(array_column($porEtapa, 'total')) ?: 1;
            $pct = $max > 0 ? ($e['total'] / $max) * 100 : 0;
          ?>
          <div style="margin-bottom:18px;">
            <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:6px;">
              <span style="color:var(--muted); font-weight:500;"><?= limpar($e['titulo']) ?></span>
              <span style="font-family:var(--font-m); color:var(--accent);"><?= $e['total'] ?></span>
            </div>
            <div style="height:6px; background:var(--border); border-radius:3px; overflow:hidden;">
              <div style="height:100%; width:<?= round($pct) ?>%; background:var(--accent);
                          border-radius:3px; transition:width 1s ease;" class="bar-fill"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div>
  </div>

<script>
// Contadores animados
document.querySelectorAll('.stat-card-num').forEach(el => {
  const target = parseInt(el.dataset.count || el.textContent);
  gsap.to({ v: 0 }, {
    v: target, duration: 1.4, ease: 'power2.out', delay: 0.3,
    onUpdate: function() { el.textContent = Math.round(this.targets()[0].v); }
  });
});

// Barras de distribuição
setTimeout(() => {
  document.querySelectorAll('.bar-fill').forEach(b => {
    b.style.width = b.style.width; // force reflow
  });
}, 100);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
