-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 06 oct. 2025 à 16:54
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `sgpi`
--

-- --------------------------------------------------------

--
-- Structure de la table `equipement`
--

CREATE TABLE `equipement` (
  `id_equipement` int(11) NOT NULL,
  `nom_equipement` varchar(100) NOT NULL,
  `serie_equipement` varchar(100) DEFAULT NULL,
  `numero_serie_equipement` varchar(100) DEFAULT NULL,
  `type_equipement` varchar(100) DEFAULT NULL,
  `utilisateur_equipement` varchar(100) DEFAULT NULL,
  `site_equipement` varchar(100) DEFAULT NULL,
  `marque_equipement` varchar(100) DEFAULT NULL,
  `etat_equipement` varchar(50) DEFAULT NULL,
  `annee` year(4) DEFAULT NULL,
  `date_entree` date DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `id_structure` int(11) DEFAULT NULL,
  `id_service` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_region` int(11) DEFAULT NULL,
  `id_departement` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `equipement`
--

INSERT INTO `equipement` (`id_equipement`, `nom_equipement`, `serie_equipement`, `numero_serie_equipement`, `type_equipement`, `utilisateur_equipement`, `site_equipement`, `marque_equipement`, `etat_equipement`, `annee`, `date_entree`, `commentaire`, `id_structure`, `id_service`, `id_user`, `id_region`, `id_departement`) VALUES
(3, 'DESKTOP-5QPKPK1', '12345', '123456', 'Ordinateur ', 'Sandrine Floride', 'minddevel gov.vm', 'lenovo thinkpad', 'Inactif', '2025', '2025-09-17', 'en cour d\'utilisation', 1, NULL, NULL, NULL, NULL),
(7, 'DESKTOP-5QDPKP2', '56783', '102345', 'Ordinateur', 'Winnersh', 'minddevel gov.cm', 'dell', 'Actif', '2025', '2025-09-18', 'en bon usage', 2, NULL, 6, NULL, NULL),
(9, 'desktop-5tzwqio', '235564', '78273', 'ordinateur', 'Miguelito Nodiero', 'It', 'mac book', 'Inactif', '2025', '2025-09-22', 'en panne depuis plus d\'un bon bout de temps...', NULL, 1, NULL, 1, NULL),
(21, 'Elitebook', '3549823', '45774', 'Ordinateur', 'kabir', 'It', 'lenovo thinkpad', 'Actif', '2025', '2025-09-23', 'en panne depuis ...', NULL, 1, NULL, 1, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `role`
--

CREATE TABLE `role` (
  `id_role` int(11) NOT NULL,
  `nom_role` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `role`
--

INSERT INTO `role` (`id_role`, `nom_role`) VALUES
(1, 'SuperAdmin'),
(2, 'Admin'),
(3, 'User');

-- --------------------------------------------------------

--
-- Structure de la table `service`
--

CREATE TABLE `service` (
  `id_service` int(11) NOT NULL,
  `nom_service` varchar(150) NOT NULL,
  `id_departement` int(11) DEFAULT NULL,
  `id_region` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `service`
--

INSERT INTO `service` (`id_service`, `nom_service`, `id_departement`, `id_region`) VALUES
(1, 'It', 1, 1);

-- --------------------------------------------------------

--
-- Structure de la table `structure`
--

CREATE TABLE `structure` (
  `id_structure` int(11) NOT NULL,
  `nom_structure` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `structure`
--

INSERT INTO `structure` (`id_structure`, `nom_structure`) VALUES
(1, 'DRCP\r\n'),
(2, 'DSI');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_user` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `id_role` int(11) DEFAULT NULL,
  `id_structure` int(11) DEFAULT NULL,
  `id_service` int(11) DEFAULT NULL,
  `id_departement` int(11) DEFAULT NULL,
  `id_region` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_user`, `username`, `password`, `photo`, `id_role`, `id_structure`, `id_service`, `id_departement`, `id_region`) VALUES
(1, 'superAdmin', '$2y$10$gJS15cos7S3qqTqjWemstOUgAobrMEud0MwX8JnxuyKrtQURYUio6', 'uploads/contacts_8483659.png', 1, NULL, NULL, NULL, NULL),
(4, 'Admin', '$2y$10$fj8nqm4YtF/aurwNItWro.Dagik/VFNUJbGsw7S3Vc2r6e8We0g62', 'uploads/1757692336_IMG-20250329-WA0010.jpg', 2, NULL, 1, NULL, 1),
(5, 'Admin1', '$2y$10$Nf.LtFwcl6gTyJNtAjWlKOT4GeQVARIAmME4Yz8hQB1nDEwW5K4uW', NULL, 2, NULL, 1, 2, NULL),
(6, 'Admin2', '$2y$10$S3uyuC18lV7rCl3xNd8l6OWodJwwFExqk345TyrNyaTOXb9DNWF3C', NULL, 2, 1, NULL, NULL, NULL),
(7, 'User', '$2y$10$pFuv.OCS4gF3GxQOYnXPXeI0s66/g7/j7ee24RQnmWsbLGFNHRoXu', NULL, 3, 2, NULL, NULL, NULL);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `equipement`
--
ALTER TABLE `equipement`
  ADD PRIMARY KEY (`id_equipement`),
  ADD KEY `id_structure` (`id_structure`),
  ADD KEY `id_service` (`id_service`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_region` (`id_region`),
  ADD KEY `id_departement` (`id_departement`);

--
-- Index pour la table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`id_role`);

--
-- Index pour la table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`id_service`),
  ADD KEY `id_departement` (`id_departement`),
  ADD KEY `id_region` (`id_region`);

--
-- Index pour la table `structure`
--
ALTER TABLE `structure`
  ADD PRIMARY KEY (`id_structure`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_user`),
  ADD KEY `id_role` (`id_role`),
  ADD KEY `id_structure` (`id_structure`),
  ADD KEY `id_service` (`id_service`),
  ADD KEY `id_departement` (`id_departement`),
  ADD KEY `id_region` (`id_region`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `equipement`
--
ALTER TABLE `equipement`
  MODIFY `id_equipement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT pour la table `role`
--
ALTER TABLE `role`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `service`
--
ALTER TABLE `service`
  MODIFY `id_service` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `structure`
--
ALTER TABLE `structure`
  MODIFY `id_structure` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `equipement`
--
ALTER TABLE `equipement`
  ADD CONSTRAINT `equipement_ibfk_1` FOREIGN KEY (`id_structure`) REFERENCES `structure` (`id_structure`),
  ADD CONSTRAINT `equipement_ibfk_2` FOREIGN KEY (`id_service`) REFERENCES `service` (`id_service`),
  ADD CONSTRAINT `equipement_ibfk_3` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`),
  ADD CONSTRAINT `equipement_ibfk_4` FOREIGN KEY (`id_region`) REFERENCES `region` (`id_region`),
  ADD CONSTRAINT `equipement_ibfk_5` FOREIGN KEY (`id_departement`) REFERENCES `departement` (`id_departement`);

--
-- Contraintes pour la table `service`
--
ALTER TABLE `service`
  ADD CONSTRAINT `service_ibfk_1` FOREIGN KEY (`id_departement`) REFERENCES `departement` (`id_departement`),
  ADD CONSTRAINT `service_ibfk_2` FOREIGN KEY (`id_region`) REFERENCES `region` (`id_region`);

--
-- Contraintes pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD CONSTRAINT `utilisateur_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `role` (`id_role`),
  ADD CONSTRAINT `utilisateur_ibfk_2` FOREIGN KEY (`id_structure`) REFERENCES `structure` (`id_structure`),
  ADD CONSTRAINT `utilisateur_ibfk_3` FOREIGN KEY (`id_service`) REFERENCES `service` (`id_service`),
  ADD CONSTRAINT `utilisateur_ibfk_4` FOREIGN KEY (`id_departement`) REFERENCES `departement` (`id_departement`),
  ADD CONSTRAINT `utilisateur_ibfk_5` FOREIGN KEY (`id_region`) REFERENCES `region` (`id_region`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
