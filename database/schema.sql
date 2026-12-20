-- Banco de Dados: Sistema Comercial + NF-e / NFC-e Tocantins (SEFAZ-TO / SVRS)
CREATE DATABASE IF NOT EXISTS `comercio_nfe` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `comercio_nfe`;

CREATE TABLE IF NOT EXISTS `emitentes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `cnpj` VARCHAR(14) NOT NULL,
    `razao_social` VARCHAR(120) NOT NULL,
    `nome_fantasia` VARCHAR(120) NULL,
    `ie` VARCHAR(20) NOT NULL,
    `im` VARCHAR(20) NULL,
    `cnae` VARCHAR(10) NULL,
    `crt` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Simples Nacional, 2=Simples Excesso, 3=Regime Normal',
    `cep` VARCHAR(8) NOT NULL,
    `logradouro` VARCHAR(120) NOT NULL,
    `numero` VARCHAR(20) NOT NULL,
    `complemento` VARCHAR(60) NULL,
    `bairro` VARCHAR(80) NOT NULL,
    `codigo_municipio_ibge` VARCHAR(7) NOT NULL DEFAULT '1721000',
    `municipio` VARCHAR(60) NOT NULL DEFAULT 'Palmas',
    `uf` CHAR(2) NOT NULL DEFAULT 'TO',
    `telefone` VARCHAR(20) NULL,
    `email` VARCHAR(120) NULL,
    `ambiente` TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT '1=Producao, 2=Homologacao',
    `modo_simulacao` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Simulador local sem certificado A1, 0=Comunicacao real SEFAZ-TO',
    `serie_nfe` INT UNSIGNED NOT NULL DEFAULT 1,
    `ultimo_numero_nfe` INT UNSIGNED NOT NULL DEFAULT 0,
    `serie_nfce` INT UNSIGNED NOT NULL DEFAULT 1,
    `ultimo_numero_nfce` INT UNSIGNED NOT NULL DEFAULT 0,
    `id_csc` VARCHAR(6) NULL DEFAULT '000001',
    `csc` VARCHAR(64) NULL,
    `certificado_arquivo` VARCHAR(255) NULL,
    `certificado_senha` VARCHAR(255) NULL,
    `certificado_validade` DATETIME NULL,
    `certificado_titular` VARCHAR(200) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clientes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tipo_pessoa` CHAR(1) NOT NULL DEFAULT 'F' COMMENT 'F=Fisica, J=Juridica',
    `cpf_cnpj` VARCHAR(14) NOT NULL,
    `nome_razao` VARCHAR(120) NOT NULL,
    `nome_fantasia` VARCHAR(120) NULL,
    `ie` VARCHAR(20) NULL,
    `ind_ie_dest` TINYINT UNSIGNED NOT NULL DEFAULT 9 COMMENT '1=Contribuinte ICMS, 2=Isento, 9=Nao Contribuinte',
    `email` VARCHAR(120) NULL,
    `telefone` VARCHAR(20) NULL,
    `cep` VARCHAR(8) NOT NULL,
    `logradouro` VARCHAR(120) NOT NULL,
    `numero` VARCHAR(20) NOT NULL,
    `complemento` VARCHAR(60) NULL,
    `bairro` VARCHAR(80) NOT NULL,
    `codigo_municipio_ibge` VARCHAR(7) NOT NULL DEFAULT '1721000',
    `municipio` VARCHAR(60) NOT NULL DEFAULT 'Palmas',
    `uf` CHAR(2) NOT NULL DEFAULT 'TO',
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_clientes_cpf_cnpj` (`cpf_cnpj`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `produtos` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `codigo` VARCHAR(40) NOT NULL,
    `ean` VARCHAR(14) NULL DEFAULT 'SEM GTIN',
    `descricao` VARCHAR(120) NOT NULL,
    `ncm` VARCHAR(8) NOT NULL,
    `cest` VARCHAR(7) NULL,
    `cfop_padrao` VARCHAR(4) NOT NULL DEFAULT '5102',
    `cfop_interestadual` VARCHAR(4) NOT NULL DEFAULT '6102',
    `unidade` VARCHAR(6) NOT NULL DEFAULT 'UN',
    `valor_unitario` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `origem` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=Nacional, 1=Estrangeira Imp Direta, etc.',
    `csosn` VARCHAR(3) NOT NULL DEFAULT '102' COMMENT 'Simples Nacional: 101, 102, 500, 900',
    `cst_icms` VARCHAR(2) NOT NULL DEFAULT '00' COMMENT 'Regime Normal: 00, 20, 40, 60',
    `aliq_icms` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `cst_pis` VARCHAR(2) NOT NULL DEFAULT '07',
    `aliq_pis` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `cst_cofins` VARCHAR(2) NOT NULL DEFAULT '07',
    `aliq_cofins` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `cst_ibscbs` VARCHAR(3) NOT NULL DEFAULT '000',
    `cclasstrib` VARCHAR(6) NOT NULL DEFAULT '000001',
    `aliq_ibs_uf` DECIMAL(5,2) NOT NULL DEFAULT 0.10,
    `aliq_ibs_mun` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `aliq_cbs` DECIMAL(5,2) NOT NULL DEFAULT 0.90,
    `aliq_is` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `estoque_atual` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_produtos_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendas` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `numero_pedido` VARCHAR(20) NOT NULL,
    `cliente_id` INT UNSIGNED NULL,
    `data_venda` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('aberta','faturada','cancelada') NOT NULL DEFAULT 'aberta',
    `forma_pagamento` VARCHAR(2) NOT NULL DEFAULT '01' COMMENT '01=Dinheiro,03=Credito,04=Debito,17=PIX,99=Outros',
    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `desconto` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `frete` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `observacoes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_vendas_numero` (`numero_pedido`),
    CONSTRAINT `fk_vendas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `venda_itens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `venda_id` INT UNSIGNED NOT NULL,
    `produto_id` INT UNSIGNED NOT NULL,
    `quantidade` DECIMAL(15,3) NOT NULL DEFAULT 1.000,
    `valor_unitario` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `desconto` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `fk_venda_itens_venda` FOREIGN KEY (`venda_id`) REFERENCES `vendas`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_venda_itens_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notas_fiscais` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `venda_id` INT UNSIGNED NULL,
    `emitente_id` INT UNSIGNED NOT NULL,
    `cliente_id` INT UNSIGNED NULL,
    `modelo` VARCHAR(2) NOT NULL DEFAULT '55' COMMENT '55=NF-e, 65=NFC-e',
    `serie` INT UNSIGNED NOT NULL DEFAULT 1,
    `numero` INT UNSIGNED NOT NULL,
    `chave_acesso` VARCHAR(44) NOT NULL,
    `cnf` VARCHAR(8) NOT NULL,
    `dv` CHAR(1) NOT NULL,
    `natureza_operacao` VARCHAR(60) NOT NULL DEFAULT 'VENDA DE MERCADORIA',
    `tipo_operacao` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '0=Entrada, 1=Saida',
    `finalidade` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Normal, 2=Complementar, 3=Ajuste, 4=Devolucao',
    `indicador_presenca` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Presencial, 2=Internet, 9=Outros',
    `forma_pagamento` VARCHAR(2) NOT NULL DEFAULT '01',
    `ambiente` TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT '1=Producao, 2=Homologacao',
    `status` ENUM('rascunho','assinada','enviada','autorizada','rejeitada','cancelada','inutilizada','denegada') NOT NULL DEFAULT 'rascunho',
    `protocolo` VARCHAR(30) NULL,
    `recibo` VARCHAR(30) NULL,
    `digest_value` VARCHAR(64) NULL,
    `cstat` VARCHAR(5) NULL,
    `xmotivo` VARCHAR(255) NULL,
    `data_emissao` DATETIME NOT NULL,
    `data_autorizacao` DATETIME NULL,
    `valor_produtos` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_desconto` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_frete` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_icms` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_pis` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_cofins` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_ibs` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_cbs` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_is` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `valor_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `informacoes_complementares` TEXT NULL,
    `xml_gerado` LONGTEXT NULL,
    `xml_assinado` LONGTEXT NULL,
    `xml_autorizado` LONGTEXT NULL,
    `qrcode_url` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_nf_chave` (`chave_acesso`),
    CONSTRAINT `fk_nf_venda` FOREIGN KEY (`venda_id`) REFERENCES `vendas`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_nf_emitente` FOREIGN KEY (`emitente_id`) REFERENCES `emitentes`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_nf_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nota_fiscal_itens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nota_fiscal_id` INT UNSIGNED NOT NULL,
    `produto_id` INT UNSIGNED NULL,
    `n_item` INT UNSIGNED NOT NULL,
    `codigo` VARCHAR(40) NOT NULL,
    `ean` VARCHAR(14) NOT NULL DEFAULT 'SEM GTIN',
    `descricao` VARCHAR(120) NOT NULL,
    `ncm` VARCHAR(8) NOT NULL,
    `cest` VARCHAR(7) NULL,
    `cfop` VARCHAR(4) NOT NULL,
    `unidade` VARCHAR(6) NOT NULL,
    `quantidade` DECIMAL(15,4) NOT NULL,
    `valor_unitario` DECIMAL(15,4) NOT NULL,
    `valor_total` DECIMAL(15,2) NOT NULL,
    `valor_desconto` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `origem` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `csosn_cst` VARCHAR(3) NOT NULL,
    `base_icms` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `aliq_icms` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `valor_icms` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `cst_pis` VARCHAR(2) NOT NULL DEFAULT '07',
    `aliq_pis` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `valor_pis` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `cst_cofins` VARCHAR(2) NOT NULL DEFAULT '07',
    `aliq_cofins` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `valor_cofins` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `cst_ibscbs` VARCHAR(3) NOT NULL DEFAULT '000',
    `cclasstrib` VARCHAR(6) NOT NULL DEFAULT '000001',
    `aliq_ibs_uf` DECIMAL(5,2) NOT NULL DEFAULT 0.10,
    `aliq_ibs_mun` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `valor_ibs` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `aliq_cbs` DECIMAL(5,2) NOT NULL DEFAULT 0.90,
    `valor_cbs` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `aliq_is` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `valor_is` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `fk_nf_itens_nf` FOREIGN KEY (`nota_fiscal_id`) REFERENCES `notas_fiscais`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nota_fiscal_eventos` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nota_fiscal_id` INT UNSIGNED NOT NULL,
    `tipo_evento` VARCHAR(6) NOT NULL COMMENT '110111=Cancelamento, 110110=Carta Correcao',
    `seq_evento` INT UNSIGNED NOT NULL DEFAULT 1,
    `descricao_evento` VARCHAR(60) NOT NULL,
    `justificativa` TEXT NOT NULL,
    `protocolo` VARCHAR(30) NULL,
    `cstat` VARCHAR(5) NULL,
    `xmotivo` VARCHAR(255) NULL,
    `xml_envio` LONGTEXT NULL,
    `xml_retorno` LONGTEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_nf_eventos_nf` FOREIGN KEY (`nota_fiscal_id`) REFERENCES `notas_fiscais`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nota_fiscal_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nota_fiscal_id` INT UNSIGNED NULL,
    `servico` VARCHAR(50) NOT NULL,
    `ambiente` TINYINT UNSIGNED NOT NULL DEFAULT 2,
    `endpoint` VARCHAR(255) NOT NULL,
    `http_code` INT NULL,
    `cstat` VARCHAR(5) NULL,
    `xmotivo` VARCHAR(255) NULL,
    `tempo_ms` INT NULL,
    `request_xml` LONGTEXT NULL,
    `response_xml` LONGTEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed inicial (somente se tabelas estiverem vazias)
INSERT INTO `emitentes` (`id`, `cnpj`, `razao_social`, `nome_fantasia`, `ie`, `cnae`, `crt`, `cep`, `logradouro`, `numero`, `bairro`, `codigo_municipio_ibge`, `municipio`, `uf`, `telefone`, `email`, `ambiente`, `modo_simulacao`, `serie_nfe`, `ultimo_numero_nfe`, `serie_nfce`, `ultimo_numero_nfce`, `id_csc`, `csc`)
SELECT 1, '11222333000181', 'COMERCIO MODELO TOCANTINS LTDA', 'COMERCIO TO', '290000001', '4751201', 1, '77001002', 'QUADRA 104 SUL RUA SE 03', '15', 'PLANO DIRETOR SUL', '1721000', 'Palmas', 'TO', '6332150000', 'fiscal@comercioto.com.br', 2, 1, 1, 0, 1, 0, '000001', 'SEFAZ-TO-HOMOLOGACAO-CSC-EXEMPLO'
WHERE NOT EXISTS (SELECT 1 FROM `emitentes` LIMIT 1);

INSERT IGNORE INTO `clientes` (`id`, `tipo_pessoa`, `cpf_cnpj`, `nome_razao`, `nome_fantasia`, `ie`, `ind_ie_dest`, `email`, `telefone`, `cep`, `logradouro`, `numero`, `bairro`, `codigo_municipio_ibge`, `municipio`, `uf`) VALUES
(1, 'J', '04182647000105', 'DISTRIBUIDORA PALMAS CENTRAL LTDA', 'PALMAS CENTRAL', '294561230', 1, 'compras@palmascentral.com.br', '6332148800', '77006070', 'AVENIDA JUSCELINO KUBITSCHEK', '120', 'CENTRO', '1721000', 'Palmas', 'TO'),
(2, 'F', '52998224725', 'MARIA FERNANDA SILVA', NULL, NULL, 9, 'maria.silva@email.com', '63999123456', '77804010', 'RUA QUINZE DE NOVEMBRO', '450', 'CENTRO', '1702109', 'Araguaína', 'TO');

INSERT IGNORE INTO `produtos` (`id`, `codigo`, `ean`, `descricao`, `ncm`, `cest`, `cfop_padrao`, `cfop_interestadual`, `unidade`, `valor_unitario`, `origem`, `csosn`, `cst_icms`, `aliq_icms`, `cst_pis`, `aliq_pis`, `cst_cofins`, `aliq_cofins`, `estoque_atual`) VALUES
(1, 'PROD-001', '7891234567895', 'NOTEBOOK CORPORATIVO 15.6 I5 16GB SSD 512GB', '84713019', '2102900', '5102', '6102', 'UN', 3490.00, 0, '102', '00', 18.00, '07', 0.00, '07', 0.00, 12.000),
(2, 'PROD-002', '7891234567901', 'MONITOR LED 24 FULL HD IPS HDMI', '85285220', '2106900', '5102', '6102', 'UN', 890.00, 0, '102', '00', 18.00, '07', 0.00, '07', 0.00, 25.000),
(3, 'PROD-003', 'SEM GTIN', 'TECLADO E MOUSE SEM FIO ABNT2', '84716052', NULL, '5102', '6102', 'KIT', 145.00, 0, '102', '00', 18.00, '07', 0.00, '07', 0.00, 40.000),
(4, 'PROD-004', 'SEM GTIN', 'CABO DE REDE CAT6 10M', '85444200', NULL, '5102', '6102', 'UN', 49.90, 0, '102', '00', 18.00, '07', 0.00, '07', 0.00, 100.000);

INSERT IGNORE INTO `vendas` (`id`, `numero_pedido`, `cliente_id`, `data_venda`, `status`, `forma_pagamento`, `subtotal`, `desconto`, `frete`, `total`, `observacoes`) VALUES
(1, 'PED-2026-0001', 1, NOW(), 'aberta', '17', 4380.00, 0.00, 0.00, 4380.00, 'Pedido inicial de demonstracao - Palmas/TO');

INSERT IGNORE INTO `venda_itens` (`id`, `venda_id`, `produto_id`, `quantidade`, `valor_unitario`, `desconto`, `valor_total`) VALUES
(1, 1, 1, 1.000, 3490.00, 0.00, 3490.00),
(2, 1, 2, 1.000, 890.00, 0.00, 890.00);
