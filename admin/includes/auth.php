<?php
require_once __DIR__ . '/db.php';

// Inicia sessão segura
function iniciarSessao(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_TEMPO,
            'path'     => '/',
            'secure'   => false,  // mude para true em HTTPS
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

// Realiza o login — retorna array do usuário ou null
function login(string $email, string $senha): ?array {
    $stmt = db()->prepare(
        "SELECT u.*, p.nome AS perfil_nome
           FROM usuarios u
           JOIN perfis p ON p.id = u.id_perfil
          WHERE u.email = ? AND u.ativo = 1"
    );
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
        // Atualiza último acesso
        db()->prepare("UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?")
            ->execute([$usuario['id']]);

        unset($usuario['senha_hash']); // nunca mantém hash na sessão
        return $usuario;
    }
    return null;
}

// Salva usuário na sessão
function salvarSessao(array $usuario): void {
    iniciarSessao();
    session_regenerate_id(true);
    $_SESSION['usuario'] = $usuario;
    $_SESSION['token']   = bin2hex(random_bytes(32));
    $_SESSION['expira']  = time() + SESSION_TEMPO;
}

// Retorna usuário logado ou redireciona
function usuarioLogado(): array {
    iniciarSessao();
    if (empty($_SESSION['usuario']) || time() > ($_SESSION['expira'] ?? 0)) {
        header('Location: login.php');
        exit;
    }
    // Renova expiração a cada request
    $_SESSION['expira'] = time() + SESSION_TEMPO;
    return $_SESSION['usuario'];
}

// Verifica se usuário tem permissão mínima
function exigePerfil(string ...$perfisPermitidos): void {
    $usuario = usuarioLogado();
    if (!in_array($usuario['perfil_nome'], $perfisPermitidos, true)) {
        header('Location: dashboard.php?erro=sem_permissao');
        exit;
    }
}

// Encerra sessão
function logout(): void {
    iniciarSessao();
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

// Gera código de rastreio único (TRK-XXXXXXX)
function gerarCodigo(): string {
    do {
        $codigo = 'TRK-' . strtoupper(substr(md5(uniqid('', true)), 0, 7));
        $existe = db()->prepare("SELECT id FROM pedidos WHERE codigo_rastreio = ?");
        $existe->execute([$codigo]);
    } while ($existe->fetch());
    return $codigo;
}

// Sanitiza entrada de texto
function limpar(string $v): string {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

// Formata CPF para exibição: 000.000.000-00
function formatarCPF(string $cpf): string {
    $c = preg_replace('/\D/', '', $cpf);
    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $c);
}

// Retorna apenas dígitos do CPF
function cpfSomenteDigitos(string $cpf): string {
    return preg_replace('/\D/', '', $cpf);
}
