<?php
require_once __DIR__ . '/includes/auth.php';
$usuario = usuarioLogado();
exigePerfil('admin');

$paginaAtiva  = 'usuarios';
$tituloPagina = 'Usuários';

$db   = db();
$acao = $_GET['acao'] ?? 'listar';
$id   = (int)($_GET['id'] ?? 0);
$erro = '';

// Salvar novo usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'novo_usuario') {
    $nome   = trim($_POST['nome']  ?? '');
    $email  = trim($_POST['email'] ?? '');
    $senha  = $_POST['senha']      ?? '';
    $perfil = (int)($_POST['perfil'] ?? 0);

    if (!$nome || !$email || !$senha || !$perfil) {
        $erro = 'Todos os campos são obrigatórios.';
    } elseif (strlen($senha) < 8) {
        $erro = 'A senha deve ter no mínimo 8 caracteres.';
    } else {
        $chk = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $erro = 'Este e-mail já está cadastrado.';
        } else {
            $hash = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare(
                "INSERT INTO usuarios (nome, email, senha_hash, id_perfil) VALUES (?,?,?,?)"
            )->execute([$nome, $email, $hash, $perfil]);
            header('Location: usuarios.php?msg=criado');
            exit;
        }
    }
    $acao = 'novo';
}

// Alternar ativo/inativo
if ($acao === 'toggle' && $id) {
    if ($id == $usuario['id']) { header('Location: usuarios.php?msg=self'); exit; }
    $db->prepare("UPDATE usuarios SET ativo = NOT ativo WHERE id = ?")->execute([$id]);
    header('Location: usuarios.php?msg=atualizado');
    exit;
}

// Excluir
if ($acao === 'excluir' && $id) {
    if ($id == $usuario['id']) { header('Location: usuarios.php?msg=self'); exit; }
    $db->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);
    header('Location: usuarios.php?msg=excluido');
    exit;
}

$perfis  = $db->query("SELECT * FROM perfis")->fetchAll();
$usuarios = $db->query(
    "SELECT u.*, p.nome AS perfil_nome FROM usuarios u JOIN perfis p ON p.id = u.id_perfil ORDER BY u.nome"
)->fetchAll();

$msgSucesso = match($_GET['msg'] ?? '') {
    'criado'     => 'Usuário criado com sucesso!',
    'atualizado' => 'Status atualizado.',
    'excluido'   => 'Usuário removido.',
    'self'       => 'Você não pode alterar sua própria conta aqui.',
    default      => ''
};

require_once __DIR__ . '/includes/header.php';
?>

<div class="topbar">
  <h1 class="topbar-title">Usuários</h1>
  <div class="topbar-right">
    <button onclick="abrirModal('modal-novo-usuario')" class="btn btn-primary">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
      </svg>
      Novo usuário
    </button>
  </div>
</div>

<div class="page-content">

<?php if ($msgSucesso): ?>
<div class="alert <?= str_contains($msgSucesso,'sucesso') ? 'alert-success' : (str_contains($msgSucesso,'não pode') ? 'alert-error' : 'alert-info') ?>">
  <?= limpar($msgSucesso) ?>
</div>
<?php endif; ?>

<?php if ($erro): ?>
<div class="alert alert-error"><?= limpar($erro) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title"><?= count($usuarios) ?> usuário<?= count($usuarios) !== 1 ? 's' : '' ?> cadastrado<?= count($usuarios) !== 1 ? 's' : '' ?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nome</th>
          <th>E-mail</th>
          <th>Perfil</th>
          <th>Status</th>
          <th>Último acesso</th>
          <th>Cadastrado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $u): ?>
        <tr>
          <td style="font-weight:500;">
            <?= limpar($u['nome']) ?>
            <?php if ($u['id'] == $usuario['id']): ?>
            <span style="font-size:10px; background:rgba(232,255,71,0.1); color:var(--accent);
                         padding:2px 7px; border-radius:50px; margin-left:6px; font-weight:700;">VOCÊ</span>
            <?php endif; ?>
          </td>
          <td style="color:var(--muted); font-size:13px;"><?= limpar($u['email']) ?></td>
          <td>
            <span class="badge <?= $u['perfil_nome'] === 'admin' ? 'badge-4' : ($u['perfil_nome'] === 'operador' ? 'badge-3' : 'badge-1') ?>">
              <span class="badge-dot"></span><?= limpar($u['perfil_nome']) ?>
            </span>
          </td>
          <td>
            <span style="font-size:12px; font-weight:700;
                         color:<?= $u['ativo'] ? 'var(--green)' : 'var(--muted)' ?>;">
              <?= $u['ativo'] ? '● ATIVO' : '○ INATIVO' ?>
            </span>
          </td>
          <td style="color:var(--muted); font-size:13px;">
            <?= $u['ultimo_acesso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acesso'])) : '—' ?>
          </td>
          <td style="color:var(--muted); font-size:13px;"><?= date('d/m/Y', strtotime($u['criado_em'])) ?></td>
          <td>
            <?php if ($u['id'] != $usuario['id']): ?>
            <div style="display:flex; gap:6px;">
              <a href="usuarios.php?acao=toggle&id=<?= $u['id'] ?>"
                 class="btn btn-secondary btn-sm"><?= $u['ativo'] ? 'Desativar' : 'Ativar' ?></a>
              <button onclick="confirmarExclusao('Excluir usuário <?= addslashes(limpar($u['nome'])) ?>?', 'usuarios.php?acao=excluir&id=<?= $u['id'] ?>')"
                      class="btn btn-danger btn-sm btn-icon">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="3 6 5 6 21 6"/>
                  <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
                </svg>
              </button>
            </div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</div>

<!-- Modal novo usuário -->
<div class="modal-overlay <?= $acao === 'novo' ? 'open' : '' ?>" id="modal-novo-usuario">
  <div class="modal">
    <button class="modal-close" onclick="fecharModal('modal-novo-usuario')">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
      </svg>
    </button>
    <h2 class="modal-title">Novo Usuário</h2>

    <form method="POST" action="usuarios.php?acao=novo">
      <input type="hidden" name="form" value="novo_usuario">

      <div class="form-group">
        <label>Nome completo</label>
        <input type="text" name="nome" placeholder="Nome do usuário"
          value="<?= limpar($_POST['nome'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>E-mail</label>
        <input type="email" name="email" placeholder="email@exemplo.com"
          value="<?= limpar($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Senha (mínimo 8 caracteres)</label>
        <input type="password" name="senha" placeholder="••••••••" required>
      </div>
      <div class="form-group">
        <label>Perfil de acesso</label>
        <select name="perfil" required>
          <option value="">Selecione...</option>
          <?php foreach ($perfis as $p): ?>
          <option value="<?= $p['id'] ?>" <?= ($_POST['perfil'] ?? '') == $p['id'] ? 'selected' : '' ?>>
            <?= limpar($p['nome']) ?> — <?= limpar($p['descricao']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="display:flex; gap:12px; margin-top:8px;">
        <button type="submit" class="btn btn-primary">Criar usuário</button>
        <button type="button" class="btn btn-secondary" onclick="fecharModal('modal-novo-usuario')">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
