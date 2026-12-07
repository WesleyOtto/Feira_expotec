-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 07/12/2026 às 22:50
-- Versão do servidor: 10.11.19-MariaDB
-- Versão do PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `avaliacao_tcc`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `avaliacoes`
--

CREATE TABLE `avaliacoes` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_avaliador` varchar(100) NOT NULL,
  `projeto_id` int(10) UNSIGNED NOT NULL,
  `criterio_id` int(10) UNSIGNED NOT NULL,
  `nota` decimal(5,2) NOT NULL,
  `comentario` text DEFAULT NULL,
  `atualizado_em` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `avaliacoes_enviadas`
--

CREATE TABLE `avaliacoes_enviadas` (
  `id` int(11) NOT NULL,
  `usuario_avaliador` varchar(100) NOT NULL,
  `projeto_id` int(11) NOT NULL,
  `enviado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `avaliacoes_resetadas`
--

CREATE TABLE `avaliacoes_resetadas` (
  `id` int(11) NOT NULL,
  `projeto_id` int(11) NOT NULL,
  `usuario_avaliador` varchar(100) NOT NULL,
  `criado_em` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `avaliacoes_resetadas`
--

INSERT INTO `avaliacoes_resetadas` (`id`, `projeto_id`, `usuario_avaliador`, `criado_em`) VALUES
(25, 30, 'teste', '2026-12-07 21:48:21'),
(26, 30, 'teste2', '2026-12-07 21:48:32');

-- --------------------------------------------------------

--
-- Estrutura para tabela `avaliador_projetos`
--

CREATE TABLE `avaliador_projetos` (
  `usuario_avaliador` varchar(100) NOT NULL,
  `projeto_id` int(10) UNSIGNED NOT NULL,
  `atribuido_em` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `criterios`
--

CREATE TABLE `criterios` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(150) NOT NULL,
  `descricao` text DEFAULT NULL,
  `peso` decimal(5,2) NOT NULL DEFAULT 1.00,
  `nota_maxima` decimal(5,2) NOT NULL DEFAULT 10.00,
  `ano` int(4) NOT NULL DEFAULT 2026
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `criterios`
--

INSERT INTO `criterios` (`id`, `nome`, `descricao`, `peso`, `nota_maxima`, `ano`) VALUES
(8, 'Organização e Execução', 'Avalia o planejamento geral da pesquisa, o cumprimento de etapas, a coerência entre objetivos e metodologia, e a viabilidade ou consistência prática do que foi realizado. Considera-se também o controle de variáveis, o registro de testes e o alinhamento entre o que foi proposto e o que foi efetivamente executado.', 1.00, 10.00, 2026),
(9, 'Aplicação do método científico', 'Verifica se o trabalho segue uma lógica investigativa estruturada: definição clara do problema ou hipótese, levantamento de dados controlados ou observação sistemática, análise crítica dos resultados e conclusões embasadas nas evidências obtidas (diferenciando fatos comprovados de suposições).', 1.00, 10.00, 2026),
(10, 'Referencial Teórico:', 'Examina a qualidade, a pertinência e a atualização das fontes consultadas que fundamentam o projeto. Observa-se se os conceitos teóricos dialogam com o tema investigado, se há clareza na conexão entre teoria e prática e se as referências estão corretamente citadas e sem plágio.', 1.00, 10.00, 2026),
(11, 'Relevância do tema:', 'Analisa a importância científica, social, ambiental, tecnológica ou educacional do problema escolhido. Considera-se o impacto potencial dos resultados para a comunidade, o setor envolvido ou o avanço do conhecimento, bem como a justificativa da escolha do tema.', 1.00, 10.00, 2026),
(12, 'Criatividade e Inovação:', 'Avalia o grau de originalidade na abordagem do problema, na formulação da pergunta de pesquisa, no desenho experimental, na solução proposta ou na adaptação de métodos e recursos existentes. Diferencia soluções meramente reprodutivas de ideias novas, aprimoramentos relevantes ou aplicações criativas.', 1.00, 10.00, 2026),
(13, 'Postura', 'Observa a atitude ética, o respeito aos avaliadores e demais participantes, a abertura ao diálogo, a receptividade a perguntas e sugestões, e o comprometimento com o trabalho. Inclui aspectos como pontualidade, atenção durante a arguição e conduta responsável em relação à segurança e à ética na pesquisa.', 1.00, 10.00, 2026),
(14, 'Apresentação Oral:', 'Avalia a clareza, a fluência, a objetividade e a estrutura da fala ao expor o projeto dentro do tempo previsto. Considera-se a capacidade de organizar as ideias de forma lógica, manter o interesse da banca e comunicar os pontos centrais sem depender apenas de leitura mecânica.', 1.00, 10.00, 2026),
(15, 'Linguagem técnica:', 'Verifica o uso adequado, preciso e coerente dos termos próprios da área do conhecimento e do vocabulário científico ou acadêmico. Observa-se se o estudante compreende e emprega corretamente os conceitos técnicos, evitando imprecisões conceituais ou gírias inadequadas ao contexto.', 1.00, 10.00, 2026),
(16, 'Domínio do Conteúdo:', 'Mede a profundidade do conhecimento do estudante sobre todas as etapas do projeto, incluindo limitações, falhas experimentais, variáveis, cálculos ou processos utilizados. É evidenciado principalmente na capacidade de responder com segurança, coerência e autonomia às perguntas da banca avaliadora.', 1.00, 10.00, 2026),
(17, 'Banner:', 'Avalia a clareza visual, a organização das informações e a legibilidade do pôster ou painel expositivo. Considera-se a hierarquia de títulos e seções, a síntese do conteúdo (evitando excesso de texto corrido), a qualidade e relevância de gráficos, tabelas ou imagens, e a harmonia estética.', 1.00, 10.00, 2026),
(18, 'Caderno Impresso:', 'Analisa a estrutura, a clareza e a completude do relatório, trabalho escrito ou memorial impresso entregue à avaliação. Observa-se a organização das seções (introdução, objetivos, metodologia, resultados, discussão, conclusão, referências), a correção gramatical e a coerência interna do texto.', 1.00, 10.00, 2026),
(19, 'Diário de Bordo:', 'Verifica o registro cronológico e autêntico do processo de pesquisa ao longo do tempo: anotações de ideias, datas, procedimentos, observações, acertos, erros, ajustes de rota e reflexões. Valoriza-se a regularidade e a fidedignidade do registro como evidência do percurso real do estudante (e não apenas um resumo final reescrito).', 1.00, 10.00, 2026),
(20, 'Atendimento as normas:', 'Avalia a conformidade de todos os materiais (banner, caderno impresso, diário de bordo, citações e referências) às regras do evento ou às normas técnicas estabelecidas (como ABNT ou diretrizes específicas da feira/instituição), incluindo formatação, limites de tamanho/páginas, identificação e normas de segurança ou ética.', 1.00, 10.00, 2026);

-- --------------------------------------------------------

--
-- Estrutura para tabela `cursos`
--

CREATE TABLE `cursos` (
  `id` int(11) NOT NULL,
  `nome` varchar(120) NOT NULL,
  `criado_em` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `cursos`
--

INSERT INTO `cursos` (`id`, `nome`, `criado_em`) VALUES
(1, 'Administração', '2026-12-03 17:41:42'),
(3, 'Design de Interiores', '2026-12-03 18:23:25'),
(4, 'Edificações', '2026-12-07 14:44:41');

-- --------------------------------------------------------

--
-- Estrutura para tabela `login`
--

CREATE TABLE `login` (
  `usuario` varchar(100) NOT NULL,
  `nome` varchar(150) NOT NULL DEFAULT '',
  `senha` varchar(255) NOT NULL,
  `perfil` enum('admin','avaliador') NOT NULL DEFAULT 'avaliador',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `login`
--

INSERT INTO `login` (`usuario`, `nome`, `senha`, `perfil`, `ativo`, `criado_em`) VALUES
('admin', 'administrador', 'admin@#123*', 'admin', 1, '2026-12-03 21:35:53'),
('Katia', 'Katia', '$2y$12$SgXtLvBqeQBNr6Cnn915yOPZdW8ydUPxZYpTrgCbz44wSz8QOdSj2', 'admin', 1, '2026-12-03 21:33:58'),
('wesley', 'Wesley', '$2y$12$fYfgXxhJ0Pole36smBhYaeaHCq2X44L2AwyjO0MWkygklVJJNWbU2', 'admin', 1, '2026-12-03 14:20:23');

-- --------------------------------------------------------

--
-- Estrutura para tabela `projetos`
--

CREATE TABLE `projetos` (
  `id` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `equipe` varchar(255) NOT NULL,
  `curso_id` int(11) DEFAULT NULL,
  `ano` int(11) NOT NULL DEFAULT 2026,
  `descricao` text DEFAULT NULL,
  `criado_em` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `avaliacoes`
--
ALTER TABLE `avaliacoes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_avaliacao` (`usuario_avaliador`,`projeto_id`,`criterio_id`),
  ADD UNIQUE KEY `uk_avaliacao_unica` (`projeto_id`,`usuario_avaliador`,`criterio_id`),
  ADD KEY `fk_av_projeto` (`projeto_id`),
  ADD KEY `fk_av_criterio` (`criterio_id`),
  ADD KEY `idx_aval_proj_user` (`projeto_id`,`usuario_avaliador`);

--
-- Índices de tabela `avaliacoes_enviadas`
--
ALTER TABLE `avaliacoes_enviadas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_avaliador_projeto` (`usuario_avaliador`,`projeto_id`);

--
-- Índices de tabela `avaliacoes_resetadas`
--
ALTER TABLE `avaliacoes_resetadas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_reset_proj_user` (`projeto_id`,`usuario_avaliador`);

--
-- Índices de tabela `avaliador_projetos`
--
ALTER TABLE `avaliador_projetos`
  ADD PRIMARY KEY (`usuario_avaliador`,`projeto_id`),
  ADD UNIQUE KEY `uk_avaliador_projeto` (`usuario_avaliador`,`projeto_id`),
  ADD KEY `fk_ap_projeto` (`projeto_id`),
  ADD KEY `idx_ap_user_proj` (`usuario_avaliador`,`projeto_id`);

--
-- Índices de tabela `criterios`
--
ALTER TABLE `criterios`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `cursos`
--
ALTER TABLE `cursos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nome` (`nome`);

--
-- Índices de tabela `login`
--
ALTER TABLE `login`
  ADD PRIMARY KEY (`usuario`);

--
-- Índices de tabela `projetos`
--
ALTER TABLE `projetos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_projetos_curso` (`curso_id`),
  ADD KEY `idx_projetos_ano` (`ano`),
  ADD KEY `idx_projetos_ano_curso` (`ano`,`curso_id`),
  ADD KEY `idx_proj_ano_curso` (`ano`,`curso_id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `avaliacoes`
--
ALTER TABLE `avaliacoes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=490;

--
-- AUTO_INCREMENT de tabela `avaliacoes_enviadas`
--
ALTER TABLE `avaliacoes_enviadas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `avaliacoes_resetadas`
--
ALTER TABLE `avaliacoes_resetadas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de tabela `criterios`
--
ALTER TABLE `criterios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de tabela `cursos`
--
ALTER TABLE `cursos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `projetos`
--
ALTER TABLE `projetos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `avaliacoes`
--
ALTER TABLE `avaliacoes`
  ADD CONSTRAINT `fk_av_criterio` FOREIGN KEY (`criterio_id`) REFERENCES `criterios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_av_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `projetos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_av_usuario` FOREIGN KEY (`usuario_avaliador`) REFERENCES `login` (`usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Restrições para tabelas `avaliador_projetos`
--
ALTER TABLE `avaliador_projetos`
  ADD CONSTRAINT `fk_ap_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `projetos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ap_usuario` FOREIGN KEY (`usuario_avaliador`) REFERENCES `login` (`usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Restrições para tabelas `projetos`
--
ALTER TABLE `projetos`
  ADD CONSTRAINT `fk_projetos_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
