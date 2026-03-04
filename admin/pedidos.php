<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = usuarioLogado();

$paginaAtiva  = 'pedidos';
$tituloPagina = 'Pedidos';

$db     = db();
$acao   = $_GET['acao']   ?? 'listar';
$codigo = $_GET['codigo'] ?? '';
$msg    = '';
$erro   = '';

// ================================================
// SALVAR NOVO PEDIDO
// ================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'novo_pedido') {
    exigePerfil('admin', 'operador');

    $nomeCli  = trim($_POST['nome_cliente']   ?? '');
    $cpfCli   = cpfSomenteDigitos($_POST['cpf'] ?? '');
    $emailCli = trim($_POST['email_cliente']  ?? '');
    $telCli   = trim($_POST['telefone']        ?? '');
    $descricao = trim($_POST['descricao']      ?? '');
    $obs       = trim($_POST['observacoes']    ?? '');
    $codManual = trim($_POST['codigo_manual']  ?? '');

    if (!$nomeCli || strlen($cpfCli) !== 11) {
        $erro = 'Nome e CPF válido são obrigatórios.';
        $acao = 'novo';
    } else {
        // Upsert do cliente
        $stmtCli = $db->prepare(
            "INSERT INTO clientes (nome, cpf, email, telefone)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE nome = VALUES(nome), email = VALUES(email), telefone = VALUES(telefone)"
        );
        $stmtCli->execute([$nomeCli, $cpfCli, $emailCli ?: null, $telCli ?: null]);
        $idCliente = $db->lastInsertId() ?: $db->query("SELECT id FROM clientes WHERE cpf='$cpfCli'")->fetchColumn();

        // Código de rastreio
        $codRastreio = $codManual ?: gerarCodigo();

        // Verifica duplicidade de código manual
        if ($codManual) {
            $existe = $db->prepare("SELECT id FROM pedidos WHERE codigo_rastreio = ?");
            $existe->execute([$codManual]);
            if ($existe->fetch()) { $erro = 'Este código de rastreio já está em uso.'; $acao = 'novo'; }
        }

        if (!$erro) {
            $db->prepare(
                "INSERT INTO pedidos (codigo_rastreio, id_cliente, descricao, observacoes, criado_por)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute([$codRastreio, $idCliente, $descricao ?: null, $obs ?: null, $usuario['id']]);

            $idPedido = $db->lastInsertId();

            // Primeiro registro no histórico
            $db->prepare(
                "INSERT INTO historico_etapas (id_pedido, id_etapa, id_usuario, mensagem)
                 VALUES (?, 1, ?, 'Pedido cadastrado no sistema')"
            )->execute([$idPedido, $usuario['id']]);

            header("Location: pedidos.php?msg=criado&codigo=$codRastreio");
            exit;
        }
    }
}

// ================================================
// ATUALIZAR ETAPA
// ================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'atualizar_etapa') {
    exigePerfil('admin', 'operador');

    $idPedido    = (int)($_POST['id_pedido']  ?? 0);
    $novaEtapa   = (int)($_POST['nova_etapa'] ?? 0);
    $mensagemHist = trim($_POST['mensagem']   ?? '');

    if ($idPedido && $novaEtapa >= 1 && $novaEtapa <= 5) {
        $db->prepare("UPDATE pedidos SET id_etapa_atual = ? WHERE id = ?")
           ->execute([$novaEtapa, $idPedido]);

        $db->prepare(
            "INSERT INTO historico_etapas (id_pedido, id_etapa, id_usuario, mensagem)
             VALUES (?, ?, ?, ?)"
        )->execute([$idPedido, $novaEtapa, $usuario['id'], $mensagemHist ?: null]);

        $pedidoAtual = $db->prepare("SELECT codigo_rastreio FROM pedidos WHERE id = ?");
        $pedidoAtual->execute([$idPedido]);
        $row = $pedidoAtual->fetch();
        header("Location: pedidos.php?acao=editar&codigo={$row['codigo_rastreio']}&msg=etapa_atualizada");
        exit;
    }
}

// ================================================
// EXCLUIR PEDIDO
// ================================================
if ($acao === 'excluir' && $codigo) {
    exigePerfil('admin');
    $db->prepare("DELETE FROM pedidos WHERE codigo_rastreio = ?")->execute([$codigo]);
    header('Location: pedidos.php?msg=excluido');
    exit;
}

// ================================================
// CARREGAR PEDIDO PARA EDIÇÃO
// ================================================
$pedidoEdit = null;
$historicoEdit = [];
$etapas = $db->query("SELECT * FROM etapas_padrao ORDER BY ordem")->fetchAll();

if ($acao === 'editar' && $codigo) {
    $stmt = $db->prepare(
        "SELECT p.*, c.nome AS cliente_nome, c.cpf AS cliente_cpf,
                c.email AS cliente_email, c.telefone AS cliente_telefone,
                e.titulo AS etapa_titulo, e.ordem AS etapa_ordem
           FROM pedidos p
           JOIN clientes c      ON c.id = p.id_cliente
           JOIN etapas_padrao e ON e.id = p.id_etapa_atual
          WHERE p.codigo_rastreio = ?"
    );
    $stmt->execute([$codigo]);
    $pedidoEdit = $stmt->fetch();

    if ($pedidoEdit) {
        $stmtH = $db->prepare(
            "SELECT h.*, e.titulo AS etapa_titulo, u.nome AS usuario_nome
               FROM historico_etapas h
               JOIN etapas_padrao e ON e.id = h.id_etapa
               JOIN usuarios u      ON u.id = h.id_usuario
              WHERE h.id_pedido = ?
              ORDER BY h.registrado_em DESC"
        );
        $stmtH->execute([$pedidoEdit['id']]);
        $historicoEdit = $stmtH->fetchAll();
    }
}

// ================================================
// LISTAR PEDIDOS (com busca e paginação)
// ================================================
$porPagina = 15;
$pagina    = max(1, (int)($_GET['pagina'] ?? 1));
$offset    = ($pagina - 1) * $porPagina;
$busca     = trim($_GET['busca'] ?? '');
$filtroEtapa = (int)($_GET['etapa'] ?? 0);

$where = '1=1';
$params = [];
if ($busca) {
    $where .= " AND (p.codigo_rastreio LIKE ? OR c.nome LIKE ? OR c.cpf LIKE ?)";
    $params[] = "%$busca%"; $params[] = "%$busca%"; $params[] = "%$busca%";
}
if ($filtroEtapa) {
    $where .= " AND p.id_etapa_atual = ?";
    $params[] = $filtroEtapa;
}

$total = $db->prepare(
    "SELECT COUNT(*) FROM pedidos p JOIN clientes c ON c.id = p.id_cliente WHERE $where"
);
$total->execute($params);
$totalRegistros = $total->fetchColumn();
$totalPaginas   = max(1, ceil($totalRegistros / $porPagina));

$lista = $db->prepare(
    "SELECT p.codigo_rastreio, p.descricao, p.criado_em,
            c.nome AS cliente, c.cpf AS cpf,
            e.titulo AS etapa, e.ordem AS etapa_ordem
       FROM pedidos p
       JOIN clientes c      ON c.id = p.id_cliente
       JOIN etapas_padrao e ON e.id = p.id_etapa_atual
      WHERE $where
      ORDER BY p.criado_em DESC
      LIMIT $porPagina OFFSET $offset"
);
$lista->execute($params);
$pedidos = $lista->fetchAll();

$msgSucesso = match($_GET['msg'] ?? '') {
    'criado'          => 'Pedido cadastrado com sucesso!',
    'excluido'        => 'Pedido excluído.',
    'etapa_atualizada'=> 'Etapa atualizada com sucesso!',
    default           => ''
};

require_once __DIR__ . '/includes/header.php';
?>

<div class="topbar">
  <h1 class="topbar-title">
    <?= $acao === 'novo' ? 'Novo Pedido' : ($acao === 'editar' ? 'Gerenciar Pedido' : 'Pedidos') ?>
  </h1>
  <div class="topbar-right">
    <?php if ($acao !== 'listar'): ?>
      <a href="pedidos.php" class="btn btn-secondary">← Voltar</a>
    <?php else: ?>
      <a href="pedidos.php?acao=novo" class="btn btn-primary">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Novo pedido
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="page-content">

<?php if ($msgSucesso): ?>
<div class="alert alert-success">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
  </svg>
  <?= limpar($msgSucesso) ?>
</div>
<?php endif; ?>

<?php if ($erro): ?>
<div class="alert alert-error">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
  </svg>
  <?= limpar($erro) ?>
</div>
<?php endif; ?>

<!-- ============ FORMULÁRIO NOVO PEDIDO ============ -->
<?php if ($acao === 'novo'): ?>
<div class="card">
  <div class="card-header"><span class="card-title">Dados do pedido e cliente</span></div>
  <div class="card-body">
    <form method="POST" action="pedidos.php?acao=novo">
      <input type="hidden" name="form" value="novo_pedido">

      <p style="font-size:12px; font-weight:700; letter-spacing:1.5px; color:var(--accent); text-transform:uppercase; margin-bottom:16px;">
        Dados do cliente
      </p>
      <div class="form-grid">
        <div class="form-group">
          <label>Nome completo *</label>
          <input type="text" name="nome_cliente" placeholder="Nome do destinatário"
            value="<?= limpar($_POST['nome_cliente'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>CPF *</label>
          <input type="text" name="cpf" placeholder="000.000.000-00" maxlength="14"
            id="cpf-input" value="<?= limpar($_POST['cpf'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>E-mail</label>
          <input type="email" name="email_cliente" placeholder="opcional"
            value="<?= limpar($_POST['email_cliente'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Telefone</label>
          <input type="tel" name="telefone" placeholder="(00) 00000-0000"
            value="<?= limpar($_POST['telefone'] ?? '') ?>">
        </div>
      </div>

      <hr style="border-color:var(--border); margin:24px 0;">

      <p style="font-size:12px; font-weight:700; letter-spacing:1.5px; color:var(--accent); text-transform:uppercase; margin-bottom:16px;">
        Dados do pedido
      </p>
      <div class="form-grid">
        <div class="form-group">
          <label>Código de rastreio</label>
          <input type="text" name="codigo_manual" placeholder="Deixe em branco para gerar automaticamente"
            style="font-family:var(--font-m); letter-spacing:1.5px; text-transform:uppercase;"
            value="<?= limpar($_POST['codigo_manual'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Descrição</label>
          <input type="text" name="descricao" placeholder="Ex: Tênis Nike Air Max"
            value="<?= limpar($_POST['descricao'] ?? '') ?>">
        </div>
        <div class="form-group col-span-2">
          <label>Observações internas</label>
          <textarea name="observacoes" placeholder="Notas internas (não visíveis ao cliente)"><?= limpar($_POST['observacoes'] ?? '') ?></textarea>
        </div>
      </div>

      <div style="display:flex; gap:12px; margin-top:8px;">
        <button type="submit" class="btn btn-primary">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
          </svg>
          Salvar pedido
        </button>
        <a href="pedidos.php" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<!-- ============ GERENCIAR PEDIDO ============ -->
<?php elseif ($acao === 'editar' && $pedidoEdit): ?>

<div style="display:grid; grid-template-columns:1fr 360px; gap:24px;">

  <!-- Coluna principal -->
  <div style="display:flex; flex-direction:column; gap:24px;">

    <!-- Info do pedido -->
    <div class="card">
      <div class="card-header">
        <span class="card-title">Informações do pedido</span>
        <span class="tracking-code" style="font-size:16px;"><?= limpar($pedidoEdit['codigo_rastreio']) ?></span>
      </div>
      <div class="card-body">
        <div class="form-grid">
          <div>
            <label>Cliente</label>
            <p style="font-size:15px; font-weight:600;"><?= limpar($pedidoEdit['cliente_nome']) ?></p>
          </div>
          <div>
            <label>CPF</label>
            <p style="font-family:var(--font-m); font-size:14px;"><?= formatarCPF($pedidoEdit['cliente_cpf']) ?></p>
          </div>
          <div>
            <label>Descrição</label>
            <p style="font-size:14px;"><?= limpar($pedidoEdit['descricao'] ?? '—') ?></p>
          </div>
          <div>
            <label>Cadastrado em</label>
            <p style="font-size:14px;"><?= date('d/m/Y \à\s H:i', strtotime($pedidoEdit['criado_em'])) ?></p>
          </div>
          <?php if ($pedidoEdit['observacoes']): ?>
          <div class="col-span-2">
            <label>Observações internas</label>
            <p style="font-size:14px; color:var(--muted);"><?= limpar($pedidoEdit['observacoes']) ?></p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Atualizar etapa -->
    <?php if (in_array($usuario['perfil_nome'], ['admin','operador'])): ?>
    <div class="card">
      <div class="card-header"><span class="card-title">Atualizar etapa de entrega</span></div>
      <div class="card-body">
        <form method="POST" action="pedidos.php?acao=editar&codigo=<?= urlencode($pedidoEdit['codigo_rastreio']) ?>">
          <input type="hidden" name="form" value="atualizar_etapa">
          <input type="hidden" name="id_pedido" value="<?= $pedidoEdit['id'] ?>">

          <!-- Etapas visuais clicáveis -->
          <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:20px;" id="etapas-selector">
            <?php foreach ($etapas as $et): ?>
            <?php $isCurrent = $et['ordem'] == $pedidoEdit['etapa_ordem']; ?>
            <label style="display:flex; align-items:center; gap:14px; padding:14px 16px;
                          border-radius:10px; cursor:pointer;
                          border:1.5px solid <?= $isCurrent ? 'var(--accent)' : 'var(--border)' ?>;
                          background:<?= $isCurrent ? 'rgba(232,255,71,0.06)' : 'var(--surface)' ?>;
                          transition:all 0.2s;" class="etapa-option">
              <input type="radio" name="nova_etapa" value="<?= $et['ordem'] ?>"
                     <?= $isCurrent ? 'checked' : '' ?>
                     style="accent-color:var(--accent); width:16px; height:16px;">
              <span class="badge badge-<?= $et['ordem'] ?>"><span class="badge-dot"></span><?= limpar($et['titulo']) ?></span>
            </label>
            <?php endforeach; ?>
          </div>

          <div class="form-group">
            <label>Mensagem para o histórico (opcional)</label>
            <input type="text" name="mensagem" placeholder="Ex: Entregue ao porteiro às 14h30">
          </div>

          <button type="submit" class="btn btn-primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
            Salvar etapa
          </button>
        </form>
      </div>
    </div>
    <?php endif; ?>

  </div>

  <!-- Coluna lateral: histórico -->
  <div class="card" style="height:fit-content;">
    <div class="card-header"><span class="card-title">Histórico de etapas</span></div>
    <div style="padding:20px;">
      <?php if ($historicoEdit): ?>
      <div style="position:relative; padding-left:28px;">
        <div style="position:absolute; left:11px; top:8px; bottom:8px; width:2px; background:var(--border);"></div>
        <?php foreach ($historicoEdit as $h): ?>
        <div style="position:relative; margin-bottom:20px;">
          <div style="position:absolute; left:-28px; top:2px; width:14px; height:14px; border-radius:50%;
                      background:var(--accent); border:2px solid var(--bg);"></div>
          <span class="badge badge-<?= match($h['etapa_titulo']) {
            'Recebemos seu pedido' => 1,
            'O pedido já está conosco' => 2,
            'Em trânsito para sua área' => 3,
            'Saiu para entrega' => 4,
            default => 5
          } ?>" style="margin-bottom:6px; display:inline-flex;">
            <span class="badge-dot"></span><?= limpar($h['etapa_titulo']) ?>
          </span>
          <?php if ($h['mensagem']): ?>
          <p style="font-size:13px; color:var(--muted); margin-top:4px;"><?= limpar($h['mensagem']) ?></p>
          <?php endif; ?>
          <p style="font-size:11px; color:var(--muted); margin-top:4px; font-family:var(--font-m);">
            <?= date('d/m/Y H:i', strtotime($h['registrado_em'])) ?> — <?= limpar($h['usuario_nome']) ?>
          </p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <p style="color:var(--muted); font-size:14px;">Nenhum registro ainda.</p>
      <?php endif; ?>
    </div>

    <?php if ($usuario['perfil_nome'] === 'admin'): ?>
    <div style="padding:16px 20px; border-top:1px solid var(--border);">
      <button onclick="confirmarExclusao('Excluir este pedido permanentemente?', 'pedidos.php?acao=excluir&codigo=<?= urlencode($pedidoEdit['codigo_rastreio']) ?>')"
              class="btn btn-danger btn-sm" style="width:100%;">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
        </svg>
        Excluir pedido
      </button>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ============ LISTAGEM ============ -->
<?php else: ?>

<!-- Filtros -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-body" style="padding:16px 24px;">
    <form method="GET" action="pedidos.php" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
      <div style="flex:1; min-width:200px;">
        <label>Buscar</label>
        <input type="text" name="busca" placeholder="Código, cliente ou CPF..."
          value="<?= limpar($busca) ?>">
      </div>
      <div style="min-width:180px;">
        <label>Etapa</label>
        <select name="etapa">
          <option value="">Todas as etapas</option>
          <?php foreach ($etapas as $et): ?>
          <option value="<?= $et['ordem'] ?>" <?= $filtroEtapa == $et['ordem'] ? 'selected' : '' ?>>
            <?= limpar($et['titulo']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Filtrar</button>
      <?php if ($busca || $filtroEtapa): ?>
      <a href="pedidos.php" class="btn btn-secondary">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">
      <?= number_format($totalRegistros, 0, ',', '.') ?> pedido<?= $totalRegistros !== 1 ? 's' : '' ?> encontrado<?= $totalRegistros !== 1 ? 's' : '' ?>
    </span>
  </div>
  <?php if ($pedidos): ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Código</th>
          <th>Cliente</th>
          <th>CPF</th>
          <th>Descrição</th>
          <th>Etapa</th>
          <th>Cadastrado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pedidos as $p): ?>
        <tr>
          <td><span class="tracking-code"><?= limpar($p['codigo_rastreio']) ?></span></td>
          <td style="font-weight:500;"><?= limpar($p['cliente']) ?></td>
          <td style="font-family:var(--font-m); font-size:13px; color:var(--muted);"><?= formatarCPF($p['cpf']) ?></td>
          <td style="color:var(--muted); font-size:13px;"><?= limpar(substr($p['descricao'] ?? '—', 0, 35)) ?></td>
          <td><span class="badge badge-<?= $p['etapa_ordem'] ?>"><span class="badge-dot"></span><?= limpar($p['etapa']) ?></span></td>
          <td style="color:var(--muted); font-size:13px;"><?= date('d/m/Y', strtotime($p['criado_em'])) ?></td>
          <td>
            <a href="pedidos.php?acao=editar&codigo=<?= urlencode($p['codigo_rastreio']) ?>"
               class="btn btn-secondary btn-sm">Gerenciar</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Paginação -->
  <?php if ($totalPaginas > 1): ?>
  <div class="pagination">
    <?php if ($pagina > 1): ?>
    <a href="pedidos.php?pagina=<?= $pagina-1 ?>&busca=<?= urlencode($busca) ?>&etapa=<?= $filtroEtapa ?>"
       class="page-btn">‹</a>
    <?php endif; ?>
    <?php for ($p = max(1,$pagina-2); $p <= min($totalPaginas,$pagina+2); $p++): ?>
    <a href="pedidos.php?pagina=<?= $p ?>&busca=<?= urlencode($busca) ?>&etapa=<?= $filtroEtapa ?>"
       class="page-btn <?= $p === $pagina ? 'active' : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <?php if ($pagina < $totalPaginas): ?>
    <a href="pedidos.php?pagina=<?= $pagina+1 ?>&busca=<?= urlencode($busca) ?>&etapa=<?= $filtroEtapa ?>"
       class="page-btn">›</a>
    <?php endif; ?>
    <span style="margin-left:auto; font-size:12px; color:var(--muted);">
      Página <?= $pagina ?> de <?= $totalPaginas ?>
    </span>
  </div>
  <?php endif; ?>

  <?php else: ?>
  <div class="empty-state">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
      <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
    </svg>
    <h3>Nenhum pedido encontrado</h3>
    <p>Tente outros termos de busca ou <a href="pedidos.php?acao=novo" style="color:var(--accent);">cadastre um novo pedido</a>.</p>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

</div><!-- .page-content -->

<script>
// Máscara CPF
const cpfInput = document.getElementById('cpf-input');
if (cpfInput) {
  cpfInput.addEventListener('input', function() {
    let v = this.value.replace(/\D/g,'');
    if (v.length > 3)  v = v.slice(0,3)+'.'+v.slice(3);
    if (v.length > 7)  v = v.slice(0,7)+'.'+v.slice(7);
    if (v.length > 11) v = v.slice(0,11)+'-'+v.slice(11);
    this.value = v;
  });
}

// Destaca etapa selecionada
document.querySelectorAll('.etapa-option input[type=radio]').forEach(radio => {
  radio.addEventListener('change', function() {
    document.querySelectorAll('.etapa-option').forEach(l => {
      l.style.borderColor = 'var(--border)';
      l.style.background  = 'var(--surface)';
    });
    if (this.checked) {
      this.closest('.etapa-option').style.borderColor = 'var(--accent)';
      this.closest('.etapa-option').style.background  = 'rgba(232,255,71,0.06)';
    }
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
