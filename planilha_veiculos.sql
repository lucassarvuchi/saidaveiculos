-- Adminer 5.4.1 MariaDB 10.4.32-MariaDB dump

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

DROP TABLE IF EXISTS `motorista`;
CREATE TABLE `motorista` (
  `id_motorista` int(11) NOT NULL AUTO_INCREMENT,
  `nome_motorista` varchar(50) NOT NULL,
  `setor_motorista` varchar(50) NOT NULL,
  PRIMARY KEY (`id_motorista`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


DROP TABLE IF EXISTS `veiculo`;
CREATE TABLE `veiculo` (
  `id_veiculo` int(11) NOT NULL,
  `nome_veiculo` varchar(50) NOT NULL,
  `placa_veiculo` varchar(10) NOT NULL,
  `kilometragem` int(10) NOT NULL,
  PRIMARY KEY (`id_veiculo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


DROP TABLE IF EXISTS `viajem`;
CREATE TABLE `viajem` (
  `id_viajem` int(11) NOT NULL AUTO_INCREMENT,
  `data_viagem` date NOT NULL,
  `descricao` varchar(150) NOT NULL,
  `idveiculo` int(11) NOT NULL,
  `idmotorista` int(11) NOT NULL,
  PRIMARY KEY (`id_viajem`),
  KEY `fk_id_veiculo` (`idveiculo`),
  KEY `fk_id_motorista` (`idmotorista`),
  CONSTRAINT `fk_id_motorista` FOREIGN KEY (`idmotorista`) REFERENCES `motorista` (`id_motorista`),
  CONSTRAINT `fk_id_veiculo` FOREIGN KEY (`idveiculo`) REFERENCES `veiculo` (`id_veiculo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


-- 2025-10-17 14:47:33 UTC
