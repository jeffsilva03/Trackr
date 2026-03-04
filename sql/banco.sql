-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 05, 2026 at 12:39 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rastreio_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `clientes`
--

CREATE TABLE `clientes` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(150) NOT NULL,
  `cpf` char(11) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clientes`
--

INSERT INTO `clientes` (`id`, `nome`, `cpf`, `email`, `telefone`, `criado_em`) VALUES
(1, 'jeff', '47432964807', NULL, NULL, '2026-03-04 19:21:18');

-- --------------------------------------------------------

--
-- Table structure for table `etapas_padrao`
--

CREATE TABLE `etapas_padrao` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `ordem` tinyint(3) UNSIGNED NOT NULL,
  `icone` varchar(50) NOT NULL DEFAULT 'package'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `etapas_padrao`
--

INSERT INTO `etapas_padrao` (`id`, `codigo`, `titulo`, `ordem`, `icone`) VALUES
(1, 'recebido', 'Recebemos seu pedido', 1, 'clipboard-check'),
(2, 'conosco', 'O pedido já está conosco', 2, 'box'),
(3, 'em_transito', 'Em trânsito para sua área', 3, 'truck'),
(4, 'saiu_entrega', 'Saiu para entrega', 4, 'map-pin'),
(5, 'entregue', 'Entregue', 5, 'check-circle');

-- --------------------------------------------------------

--
-- Table structure for table `historico_etapas`
--

CREATE TABLE `historico_etapas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_pedido` int(10) UNSIGNED NOT NULL,
  `id_etapa` tinyint(3) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `mensagem` varchar(255) DEFAULT NULL,
  `registrado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `historico_etapas`
--

INSERT INTO `historico_etapas` (`id`, `id_pedido`, `id_etapa`, `id_usuario`, `mensagem`, `registrado_em`) VALUES
(1, 1, 1, 1, 'Pedido cadastrado no sistema', '2026-03-04 19:21:18'),
(2, 1, 5, 1, 'TESTE', '2026-03-04 19:21:40');

-- --------------------------------------------------------

--
-- Table structure for table `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo_rastreio` varchar(20) NOT NULL,
  `id_cliente` int(10) UNSIGNED NOT NULL,
  `id_etapa_atual` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `descricao` varchar(255) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `criado_por` int(10) UNSIGNED NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pedidos`
--

INSERT INTO `pedidos` (`id`, `codigo_rastreio`, `id_cliente`, `id_etapa_atual`, `descricao`, `observacoes`, `criado_por`, `criado_em`, `atualizado_em`) VALUES
(1, '123', 1, 5, 'tenis', 'teste', 1, '2026-03-04 19:21:18', '2026-03-04 19:21:40');

-- --------------------------------------------------------

--
-- Table structure for table `perfis`
--

CREATE TABLE `perfis` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nome` varchar(50) NOT NULL,
  `descricao` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `perfis`
--

INSERT INTO `perfis` (`id`, `nome`, `descricao`) VALUES
(1, 'admin', 'Acesso total ao sistema'),
(2, 'operador', 'Atualiza etapas dos pedidos'),
(3, 'visualizador', 'Somente consulta');

-- --------------------------------------------------------

--
-- Table structure for table `sessoes`
--

CREATE TABLE `sessoes` (
  `token` char(64) NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `ip` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `expira_em` datetime NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `senha_hash` varchar(255) NOT NULL,
  `id_perfil` tinyint(3) UNSIGNED NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acesso` datetime DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha_hash`, `id_perfil`, `ativo`, `ultimo_acesso`, `criado_em`) VALUES
(1, 'Administrador', 'admin@rastreio.com', '$2y$10$3Iwxds1TzR1fps0XjbeFHeVroZPqPsJ88C/lZYzol3ICIZvItBHWK', 1, 1, '2026-03-04 19:20:46', '2026-03-04 19:16:18');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_pedidos_resumo`
-- (See below for the actual view)
--
CREATE TABLE `v_pedidos_resumo` (
`id` int(10) unsigned
,`codigo_rastreio` varchar(20)
,`cliente_nome` varchar(150)
,`cliente_cpf` char(11)
,`etapa_atual` varchar(100)
,`etapa_ordem` tinyint(3) unsigned
,`descricao` varchar(255)
,`criado_em` datetime
,`atualizado_em` datetime
);

-- --------------------------------------------------------

--
-- Structure for view `v_pedidos_resumo`
--
DROP TABLE IF EXISTS `v_pedidos_resumo`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_pedidos_resumo`  AS SELECT `p`.`id` AS `id`, `p`.`codigo_rastreio` AS `codigo_rastreio`, `c`.`nome` AS `cliente_nome`, `c`.`cpf` AS `cliente_cpf`, `e`.`titulo` AS `etapa_atual`, `e`.`ordem` AS `etapa_ordem`, `p`.`descricao` AS `descricao`, `p`.`criado_em` AS `criado_em`, `p`.`atualizado_em` AS `atualizado_em` FROM ((`pedidos` `p` join `clientes` `c` on(`c`.`id` = `p`.`id_cliente`)) join `etapas_padrao` `e` on(`e`.`id` = `p`.`id_etapa_atual`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_clientes_cpf` (`cpf`),
  ADD KEY `idx_clientes_nome` (`nome`);

--
-- Indexes for table `etapas_padrao`
--
ALTER TABLE `etapas_padrao`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_etapas_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_etapas_ordem` (`ordem`);

--
-- Indexes for table `historico_etapas`
--
ALTER TABLE `historico_etapas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_hist_pedido` (`id_pedido`),
  ADD KEY `idx_hist_etapa` (`id_etapa`),
  ADD KEY `idx_hist_registrado` (`registrado_em`),
  ADD KEY `fk_hist_usuario` (`id_usuario`);

--
-- Indexes for table `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pedidos_codigo` (`codigo_rastreio`),
  ADD KEY `idx_pedidos_cliente` (`id_cliente`),
  ADD KEY `idx_pedidos_etapa` (`id_etapa_atual`),
  ADD KEY `idx_pedidos_criado_em` (`criado_em`),
  ADD KEY `fk_pedidos_criador` (`criado_por`);

--
-- Indexes for table `perfis`
--
ALTER TABLE `perfis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_perfis_nome` (`nome`);

--
-- Indexes for table `sessoes`
--
ALTER TABLE `sessoes`
  ADD PRIMARY KEY (`token`),
  ADD KEY `idx_sessoes_usuario` (`id_usuario`),
  ADD KEY `idx_sessoes_expira` (`expira_em`);

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_usuarios_email` (`email`),
  ADD KEY `idx_usuarios_perfil` (`id_perfil`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `etapas_padrao`
--
ALTER TABLE `etapas_padrao`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `historico_etapas`
--
ALTER TABLE `historico_etapas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `perfis`
--
ALTER TABLE `perfis`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `historico_etapas`
--
ALTER TABLE `historico_etapas`
  ADD CONSTRAINT `fk_hist_etapa` FOREIGN KEY (`id_etapa`) REFERENCES `etapas_padrao` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hist_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hist_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `fk_pedidos_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pedidos_criador` FOREIGN KEY (`criado_por`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pedidos_etapa` FOREIGN KEY (`id_etapa_atual`) REFERENCES `etapas_padrao` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `sessoes`
--
ALTER TABLE `sessoes`
  ADD CONSTRAINT `fk_sessoes_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `perfis` (`id`) ON UPDATE CASCADE;

DELIMITER $$
--
-- Events
--
CREATE DEFINER=`root`@`localhost` EVENT `limpa_sessoes_expiradas` ON SCHEDULE EVERY 1 HOUR STARTS '2026-03-04 19:16:19' ON COMPLETION NOT PRESERVE ENABLE DO DELETE FROM sessoes WHERE expira_em < NOW()$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
