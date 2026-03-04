<?php
// Configurações do banco de dados — ajuste conforme seu servidor
define('DB_HOST', 'localhost');
define('DB_NAME', 'rastreio_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');

// Configurações da aplicação
define('APP_NAME', 'TRACKR');
define('SESSION_TEMPO', 3600 * 8); // 8 horas
define('SALT_EXTRA', 'tr@ckr#2025!'); // chave extra para tokens

// Fuso horário
date_default_timezone_set('America/Sao_Paulo');

// Exibir erros apenas em desenvolvimento — desative em produção
ini_set('display_errors', 1);
error_reporting(E_ALL);
