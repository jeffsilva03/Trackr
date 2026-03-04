<?php
// API pública de rastreio — retorna JSON
// Consumida pela página index.html via fetch()

require_once __DIR__ . '/../admin/includes/db.php';

// Cabeçalhos CORS e JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache');

// Apenas GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

$tipo  = trim($_GET['tipo']  ?? '');  // 'cpf' ou 'codigo'
$valor = trim($_GET['valor'] ?? '');

if (!$tipo || !$valor) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Parâmetros obrigatórios ausentes.']);
    exit;
}

$db = db();

// Monta condição conforme tipo de busca
if ($tipo === 'cpf') {
    $cpf = preg_replace('/\D/', '', $valor);
    if (strlen($cpf) !== 11) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'CPF inválido.']);
        exit;
    }
    // Retorna todos os pedidos do CPF
    $stmt = $db->prepare(
        "SELECT p.id, p.codigo_rastreio, p.descricao, p.criado_em,
                c.nome AS cliente_nome,
                e.ordem AS etapa_ordem, e.titulo AS etapa_titulo
           FROM pedidos p
           JOIN clientes c      ON c.id = p.id_cliente
           JOIN etapas_padrao e ON e.id = p.id_etapa_atual
          WHERE c.cpf = ?
          ORDER BY p.criado_em DESC"
    );
    $stmt->execute([$cpf]);
    $pedidos = $stmt->fetchAll();

    if (!$pedidos) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Nenhum pedido encontrado para este CPF.']);
        exit;
    }

    // Para cada pedido busca o histórico
    $resultado = [];
    foreach ($pedidos as $ped) {
        $resultado[] = montarPedido($ped, $db);
    }

    echo json_encode(['sucesso' => true, 'pedidos' => $resultado]);

} elseif ($tipo === 'codigo') {
    $codigo = strtoupper(preg_replace('/[^A-Z0-9\-]/', '', $valor));
    $stmt = $db->prepare(
        "SELECT p.id, p.codigo_rastreio, p.descricao, p.criado_em,
                c.nome AS cliente_nome,
                e.ordem AS etapa_ordem, e.titulo AS etapa_titulo
           FROM pedidos p
           JOIN clientes c      ON c.id = p.id_cliente
           JOIN etapas_padrao e ON e.id = p.id_etapa_atual
          WHERE p.codigo_rastreio = ?"
    );
    $stmt->execute([$codigo]);
    $ped = $stmt->fetch();

    if (!$ped) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Código de rastreio não encontrado.']);
        exit;
    }

    echo json_encode(['sucesso' => true, 'pedidos' => [montarPedido($ped, $db)]]);

} else {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Tipo de busca inválido. Use "cpf" ou "codigo".']);
}

// Monta o objeto completo do pedido com histórico
function montarPedido(array $ped, PDO $db): array {
    $stmtH = $db->prepare(
        "SELECT h.registrado_em, e.titulo AS etapa, e.ordem, h.mensagem
           FROM historico_etapas h
           JOIN etapas_padrao e ON e.id = h.id_etapa
          WHERE h.id_pedido = ?
          ORDER BY h.registrado_em ASC"
    );
    $stmtH->execute([$ped['id']]);
    $historico = $stmtH->fetchAll();

    return [
        'codigo'       => $ped['codigo_rastreio'],
        'descricao'    => $ped['descricao'] ?? null,
        'cliente_nome' => $ped['cliente_nome'],
        'etapa_atual'  => [
            'ordem'  => (int)$ped['etapa_ordem'],
            'titulo' => $ped['etapa_titulo'],
        ],
        'criado_em'    => $ped['criado_em'],
        'historico'    => array_map(fn($h) => [
            'etapa'        => $h['etapa'],
            'ordem'        => (int)$h['ordem'],
            'mensagem'     => $h['mensagem'],
            'registrado_em'=> $h['registrado_em'],
        ], $historico),
    ];
}
