<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = usuarioLogado();

$paginaAtiva  = 'clientes';
$tituloPagina = 'Clientes';

$db    = db();
$acao  = $_GET['acao'] ?? 'listar';
$id    = (int)($_GET['id'] ?? 0);
$busca = trim($_GET['busca'] ?? '');
$erro  = '';

// Excluir cliente
if ($acao === 'excluir' && $id) {
    exigePerfil('admin');
    // Verifica se tem pedidos vinculados
    $temPedidos = $db->prepare("SELECT COUNT(*) FROM pedidos WHERE id_cliente = ?");
    $temPedidos->execute([$id]);
    if ($temPedidos->fetchColumn() > 0) {
        header('Location: clientes.php?msg=tem_pedidos');
    } else {
        $db->prepare("DELETE FROM clientes WHERE id = ?")->execute([$id]);
        header('Location: clientes.php?msg=excluido');
    }
    exit;
}

// Listagem com paginação
$porPagina = 20;
$pagina    = max(1, (int)($_GET['pagina'] ?? 1));
$offset    = ($pagina - 1) * $porPagina;

$where  = '1=1';
$params = [];
if ($busca) {
    $where .= " AND (c.nome LIKE ? OR c.cpf LIKE ? OR c.email LIKE ?)";
    $params[] = "%$busca%"; $params[] = "%$busca%"; $params[] = "%$busca%";
}

$total = $db->prepare("SELECT COUNT(*) FROM clientes c WHERE $where");
$total->execute($params);
$totalRegistros = $total->fetchColumn();
$totalPaginas   = max(1, ceil($totalRegistros / $porPagina));

$lista = $db->prepare(
    "SELECT c.*, COUNT(p.id) AS total_pedidos,
            MAX(p.criado_em) AS ultimo_pedido
       FROM clientes c
  LEFT JOIN pedidos p ON p.id_cliente = c.id
      WHERE $where
      GROUP BY c.id
      ORDER BY c.nome
      LIMIT $porPagina OFFSET $offset"
);
$lista->execute($params);
$clientes = $lista->fetchAll();

$msgSucesso = match($_GET['msg'] ?? '') {
    'excluido'   => 'Cliente removido com sucesso.',
    'tem_pedidos'=> 'Não é possível excluir: cliente possui pedidos vinculados.',
    default      => ''
};

require_once __DIR__ . '/includes/header.php';
?>

<div class="topbar">
  <h1 class="topbar-title">Clientes</h1>
</div>

<div class="page-content">

<?php if ($msgSucesso): ?>
<div class="alert <?= str_contains($msgSucesso,'exclu') && !str_contains($msgSucesso,'possível') ? 'alert-success' : 'alert-error' ?>">
  <?= limpar($msgSucesso) ?>
</div>
<?php endif; ?>

<!-- Filtro -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-body" style="padding:16px 24px;">
    <form method="GET" style="display:flex; gap:12px; align-items:flex-end;">
      <div style="flex:1;">
        <label>Buscar cliente</label>
        <input type="text" name="busca" placeholder="Nome, CPF ou e-mail..."
          value="<?= limpar($busca) ?>">
      </div>
      <button type="submit" class="btn btn-primary">Filtrar</button>
      <?php if ($busca): ?>
      <a href="clientes.php" class="btn btn-secondary">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title"><?= number_format($totalRegistros,0,',','.') ?> cliente<?= $totalRegistros !== 1 ? 's' : '' ?></span>
    <span style="font-size:12px; color:var(--muted);">Clientes são criados automaticamente ao cadastrar pedidos</span>
  </div>
  <?php if ($clientes): ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nome</th>
          <th>CPF</th>
          <th>E-mail</th>
          <th>Telefone</th>
          <th>Pedidos</th>
          <th>Último pedido</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clientes as $c): ?>
        <tr>
          <td style="font-weight:500;"><?= limpar($c['nome']) ?></td>
          <td style="font-family:var(--font-m); font-size:13px;"><?= formatarCPF($c['cpf']) ?></td>
          <td style="color:var(--muted); font-size:13px;"><?= limpar($c['email'] ?? '—') ?></td>
          <td style="color:var(--muted); font-size:13px;"><?= limpar($c['telefone'] ?? '—') ?></td>
          <td>
            <a href="pedidos.php?busca=<?= urlencode($c['cpf']) ?>" style="font-weight:700; color:var(--accent); text-decoration:none;">
              <?= $c['total_pedidos'] ?>
            </a>
          </td>
          <td style="color:var(--muted); font-size:13px;">
            <?= $c['ultimo_pedido'] ? date('d/m/Y', strtotime($c['ultimo_pedido'])) : '—' ?>
          </td>
          <td style="display:flex; gap:6px;">
            <a href="pedidos.php?busca=<?= urlencode($c['cpf']) ?>"
               class="btn btn-secondary btn-sm">Ver pedidos</a>
            <?php if ($usuario['perfil_nome'] === 'admin'): ?>
            <button onclick="confirmarExclusao('Excluir cliente <?= addslashes(limpar($c['nome'])) ?>?', 'clientes.php?acao=excluir&id=<?= $c['id'] ?>')"
                    class="btn btn-danger btn-sm btn-icon" title="Excluir">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
              </svg>
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPaginas > 1): ?>
  <div class="pagination">
    <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
    <a href="clientes.php?pagina=<?= $p ?>&busca=<?= urlencode($busca) ?>"
       class="page-btn <?= $p === $pagina ? 'active' : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>

  <?php else: ?>
  <div class="empty-state">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
      <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
    </svg>
    <h3>Nenhum cliente encontrado</h3>
    <p>Os clientes são cadastrados automaticamente ao criar pedidos.</p>
  </div>
  <?php endif; ?>
</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
