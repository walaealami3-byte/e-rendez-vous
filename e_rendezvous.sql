-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 12:42 PM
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
-- Database: `e_rendezvous`
--

-- --------------------------------------------------------

--
-- Table structure for table `departement`
--

CREATE TABLE `departement` (
  `id_departement` int(11) NOT NULL,
  `nom_departement` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departement`
--

INSERT INTO `departement` (`id_departement`, `nom_departement`) VALUES
(1, 'Cardiologie'),
(2, 'Pédiatrie'),
(3, 'Gynécologie');

-- --------------------------------------------------------

--
-- Table structure for table `medecin`
--

CREATE TABLE `medecin` (
  `id_medecin` int(11) NOT NULL,
  `nom_m` varchar(50) NOT NULL,
  `prenom_m` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `mot_de_passe` varchar(255) NOT NULL DEFAULT '',
  `telephone` varchar(20) DEFAULT NULL,
  `id_specialite` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medecin`
--

INSERT INTO `medecin` (`id_medecin`, `nom_m`, `prenom_m`, `email`, `mot_de_passe`, `telephone`, `id_specialite`) VALUES
(1, 'Bennani', 'Karim', 'k.bennani@chu.ma', '$2y$10$T8Z23hB27N.H9jH89g9yXeU1X9E7i8S6V.rR6b5v5y3mR4Z4g3F6q', '0600000001', 1),
(2, 'Tazi', 'Sofia', 's.tazi@chu.ma', '$2b$10$uOhUcgeL21jeeHL.arqqsuzWU/N.QRFXotmkUFfxxXa9jPD45AgWm', '0600000002', 2),
(3, 'Idrissi', 'Salma', 's.idrissi@chu.ma', '$2b$10$uOhUcgeL21jeeHL.arqqsuzWU/N.QRFXotmkUFfxxXa9jPD45AgWm', '0600000003', 3),
(4, 'Cherkaoui', 'Omar', 'o.cherkaoui@chu.ma', '$2b$10$uOhUcgeL21jeeHL.arqqsuzWU/N.QRFXotmkUFfxxXa9jPD45AgWm', '0600000004', 4),
(5, 'Chraibi', 'Nadia', 'n.chraibi@chu.ma', '$2b$10$uOhUcgeL21jeeHL.arqqsuzWU/N.QRFXotmkUFfxxXa9jPD45AgWm', '0600000005', 5);

-- --------------------------------------------------------

--
-- Table structure for table `patient`
--

CREATE TABLE `patient` (
  `id_patient` int(11) NOT NULL,
  `nom_p` varchar(50) NOT NULL,
  `prenom_p` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `sexe` enum('M','F') DEFAULT NULL,
  `ville` varchar(50) DEFAULT NULL,
  `region` varchar(50) DEFAULT NULL,
  `date_inscription` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patient`
--

INSERT INTO `patient` (`id_patient`, `nom_p`, `prenom_p`, `email`, `mot_de_passe`, `telephone`, `date_naissance`, `sexe`, `ville`, `region`, `date_inscription`) VALUES
(1, 'Alami', 'Walae', 'walae@gmail.com', '$2y$10$uBJl4AlH/5zzlaE8V1OetuWgGnqQE10wXUhzBMsGGLREgstwO962C', '0672505529', '2005-06-19', 'F', 'Fès', 'Fès-Meknès', '2026-07-19 22:11:29'),
(2, 'Mernissi', 'Yasser', 'yasser@gmail.com', '$2y$10$Gyts.D1EzBRq5lT29mfz5.LRx8JurJfC3uS8cAUAsPHhwrg2oqUZS', '0756891265', '1999-02-03', 'M', 'Fès', 'Fès-Meknès', '2026-09-03 23:12:15');

-- --------------------------------------------------------

--
-- Table structure for table `rendez_vous`
--

CREATE TABLE `rendez_vous` (
  `id_rdv` int(11) NOT NULL,
  `date_reserve` date NOT NULL,
  `heure_reserve` time NOT NULL,
  `date_validee` date DEFAULT NULL,
  `statut_rdv` enum('en_attente','valide','change') NOT NULL DEFAULT 'en_attente',
  `id_patient` int(11) NOT NULL,
  `id_medecin` int(11) NOT NULL,
  `id_secretaire` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rendez_vous`
--

INSERT INTO `rendez_vous` (`id_rdv`, `date_reserve`, `heure_reserve`, `date_validee`, `statut_rdv`, `id_patient`, `id_medecin`, `id_secretaire`) VALUES
(1, '2026-08-14', '10:07:00', '2026-07-22', 'change', 1, 1, 1),
(2, '2026-07-29', '11:00:00', '2026-07-29', 'valide', 1, 4, 1),
(3, '2026-07-22', '10:30:00', '2026-07-22', 'valide', 1, 2, 1),
(4, '2026-07-31', '10:30:00', '2026-07-31', 'valide', 1, 2, 1),
(5, '2026-07-24', '14:50:00', '2026-07-31', 'change', 1, 2, 1),
(6, '2026-07-30', '10:00:00', '2026-07-30', 'valide', 1, 2, 1),
(7, '2026-08-20', '22:54:00', '2026-08-21', 'change', 1, 1, 1),
(8, '2026-08-31', '09:00:00', '2026-08-31', 'valide', 1, 1, 1),
(9, '2026-09-17', '15:22:00', '2026-10-16', 'change', 1, 5, 1),
(10, '2026-09-23', '15:22:00', '2026-10-16', 'change', 2, 4, 1),
(11, '2026-09-10', '10:30:00', '2026-09-10', 'valide', 1, 5, 1),
(12, '2026-10-15', '10:00:00', '2026-10-15', 'valide', 1, 1, 1),
(13, '2026-10-21', '09:30:00', '2026-10-21', 'valide', 1, 1, 1),
(14, '2026-10-20', '09:30:00', '2026-10-20', 'valide', 1, 1, 1),
(15, '2026-10-28', '08:30:00', '2026-10-16', 'change', 1, 5, 1),
(16, '2026-10-20', '08:30:00', '2026-10-17', 'change', 1, 3, 1),
(17, '2026-10-20', '15:30:00', '2026-10-20', 'valide', 1, 3, 1),
(18, '2026-10-21', '10:00:00', '2026-10-21', 'valide', 1, 5, 1),
(19, '2026-10-17', '10:00:00', '2026-10-17', 'valide', 1, 5, 1),
(20, '2026-10-21', '09:00:00', '2026-10-17', 'change', 1, 5, 1),
(21, '2026-10-21', '08:30:00', '2026-10-17', 'change', 1, 5, 1),
(22, '2026-10-21', '09:30:00', '2026-10-17', 'change', 1, 5, 1),
(23, '2026-10-28', '10:30:00', NULL, 'en_attente', 1, 5, NULL),
(24, '2026-10-28', '10:30:00', '2026-10-28', 'valide', 1, 5, 1),
(25, '2026-10-21', '08:30:00', '2026-10-19', 'change', 1, 5, 1),
(26, '2026-11-18', '10:00:00', NULL, 'en_attente', 1, 4, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `secretaire`
--

CREATE TABLE `secretaire` (
  `id_secretaire` int(11) NOT NULL,
  `nom_s` varchar(50) NOT NULL,
  `prenom_s` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `secretaire`
--

INSERT INTO `secretaire` (`id_secretaire`, `nom_s`, `prenom_s`, `email`, `mot_de_passe`) VALUES
(1, 'Alami', 'doha', 'doha.alami@hopital.ma', '$2b$10$wy3dK9hf57G7spGa3LfbP.ncQ.XeKS1nA6PyTjuKBC2ptoXyB8mja');

-- --------------------------------------------------------

--
-- Table structure for table `specialite`
--

CREATE TABLE `specialite` (
  `id_specialite` int(11) NOT NULL,
  `nom_specialite` varchar(100) NOT NULL,
  `id_departement` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `specialite`
--

INSERT INTO `specialite` (`id_specialite`, `nom_specialite`, `id_departement`) VALUES
(1, 'Cardiologie interventionnelle', 1),
(2, 'Rythmologie', 1),
(3, 'Pédiatrie générale', 2),
(4, 'Néonatologie', 2),
(5, 'Gynécologie obstétrique', 3),
(6, 'Suivi de grossesse', 3);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `departement`
--
ALTER TABLE `departement`
  ADD PRIMARY KEY (`id_departement`);

--
-- Indexes for table `medecin`
--
ALTER TABLE `medecin`
  ADD PRIMARY KEY (`id_medecin`),
  ADD KEY `fk_medecin_specialite` (`id_specialite`);

--
-- Indexes for table `patient`
--
ALTER TABLE `patient`
  ADD PRIMARY KEY (`id_patient`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `rendez_vous`
--
ALTER TABLE `rendez_vous`
  ADD PRIMARY KEY (`id_rdv`),
  ADD KEY `fk_rdv_patient` (`id_patient`),
  ADD KEY `fk_rdv_medecin` (`id_medecin`),
  ADD KEY `fk_rdv_secretaire` (`id_secretaire`);

--
-- Indexes for table `secretaire`
--
ALTER TABLE `secretaire`
  ADD PRIMARY KEY (`id_secretaire`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `specialite`
--
ALTER TABLE `specialite`
  ADD PRIMARY KEY (`id_specialite`),
  ADD KEY `fk_specialite_departement` (`id_departement`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `departement`
--
ALTER TABLE `departement`
  MODIFY `id_departement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `medecin`
--
ALTER TABLE `medecin`
  MODIFY `id_medecin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `patient`
--
ALTER TABLE `patient`
  MODIFY `id_patient` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `rendez_vous`
--
ALTER TABLE `rendez_vous`
  MODIFY `id_rdv` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `secretaire`
--
ALTER TABLE `secretaire`
  MODIFY `id_secretaire` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `specialite`
--
ALTER TABLE `specialite`
  MODIFY `id_specialite` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `medecin`
--
ALTER TABLE `medecin`
  ADD CONSTRAINT `fk_medecin_specialite` FOREIGN KEY (`id_specialite`) REFERENCES `specialite` (`id_specialite`) ON DELETE CASCADE;

--
-- Constraints for table `rendez_vous`
--
ALTER TABLE `rendez_vous`
  ADD CONSTRAINT `fk_rdv_medecin` FOREIGN KEY (`id_medecin`) REFERENCES `medecin` (`id_medecin`),
  ADD CONSTRAINT `fk_rdv_patient` FOREIGN KEY (`id_patient`) REFERENCES `patient` (`id_patient`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rdv_secretaire` FOREIGN KEY (`id_secretaire`) REFERENCES `secretaire` (`id_secretaire`) ON DELETE SET NULL;

--
-- Constraints for table `specialite`
--
ALTER TABLE `specialite`
  ADD CONSTRAINT `fk_specialite_departement` FOREIGN KEY (`id_departement`) REFERENCES `departement` (`id_departement`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
