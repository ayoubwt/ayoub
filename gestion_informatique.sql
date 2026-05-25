-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 25 mai 2026 à 03:10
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
-- Base de données : `gestion_informatique`
--

-- --------------------------------------------------------

--
-- Structure de la table `categories_materiel`
--

CREATE TABLE `categories_materiel` (
  `id_categorie` int(11) NOT NULL,
  `nom_categorie` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `categories_materiel`
--

INSERT INTO `categories_materiel` (`id_categorie`, `nom_categorie`) VALUES
(1, 'PC Portable'),
(2, 'PC Bureau'),
(3, 'Imprimante Laser'),
(4, 'Scanner'),
(5, 'Clavier USB'),
(6, 'Souris Sans Fil'),
(7, 'Ecran LED'),
(8, 'PC Portable'),
(9, 'PC Bureau'),
(10, 'Imprimante'),
(11, 'Scanner');

-- --------------------------------------------------------

--
-- Structure de la table `inventaire`
--

CREATE TABLE `inventaire` (
  `id_inv` int(11) NOT NULL,
  `marque` varchar(50) DEFAULT NULL,
  `quantite_min` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `inventaire`
--

INSERT INTO `inventaire` (`id_inv`, `marque`, `quantite_min`) VALUES
(1, 'HP', 5),
(2, 'Dell', 8),
(3, 'Logitech', 10),
(4, 'Lenovo', 4);

-- --------------------------------------------------------

--
-- Structure de la table `produits_details`
--

CREATE TABLE `produits_details` (
  `id_produit` int(11) NOT NULL,
  `num_serie` varchar(100) NOT NULL,
  `num_inventaire` varchar(100) DEFAULT NULL,
  `marque` varchar(50) DEFAULT NULL,
  `ref_marche` varchar(100) DEFAULT NULL,
  `id_categorie` int(11) DEFAULT NULL,
  `id_tribunal` int(11) DEFAULT NULL,
  `date_ajout` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `produits_details`
--

INSERT INTO `produits_details` (`id_produit`, `num_serie`, `num_inventaire`, `marque`, `ref_marche`, `id_categorie`, `id_tribunal`, `date_ajout`) VALUES
(2, 'LAT992035', NULL, 'Dell', NULL, 1, NULL, '2026-03-25 19:31:56'),
(19, '454144', '', 'hp', '', 7, 8, '2026-03-25 19:31:56'),
(20, '4541464', NULL, 'hp', NULL, 5, 4, '2026-03-25 19:31:56'),
(22, 'JHY65346', NULL, 'dell', NULL, 4, 6, '2026-03-25 19:31:56'),
(23, 'JJY653463', NULL, 'Lenovo', NULL, 2, 6, '2026-03-25 19:31:56');

-- --------------------------------------------------------

--
-- Structure de la table `services_affectation`
--

CREATE TABLE `services_affectation` (
  `id_service` int(11) NOT NULL,
  `id_produit` int(11) DEFAULT NULL,
  `nom_client` varchar(100) DEFAULT NULL,
  `date_livraison` date DEFAULT NULL,
  `type_contrat` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `services_affectation`
--

INSERT INTO `services_affectation` (`id_service`, `id_produit`, `nom_client`, `date_livraison`, `type_contrat`) VALUES
(2, 2, 'L-Wilaya d Rabat', '2024-03-10', 'Location');

-- --------------------------------------------------------

--
-- Structure de la table `tribunaux`
--

CREATE TABLE `tribunaux` (
  `id_tribunal` int(11) NOT NULL,
  `nom_tribunal` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `tribunaux`
--

INSERT INTO `tribunaux` (`id_tribunal`, `nom_tribunal`) VALUES
(1, 'المحكمة الابتدائية بآسفي - مصلحة كتابة الضبط'),
(2, 'المحكمة الابتدائية بآسفي - مصلحة كتابة النيابة العامة'),
(3, 'محكمة الاستئناف بآسفي - مصلحة كتابة الضبط'),
(4, 'محكمة الاستئناف بآسفي - مصلحة كتابة النيابة العامة'),
(5, 'المحكمة الابتدائية بالصويرة - مصلحة كتابة الضبط'),
(6, 'المحكمة الابتدائية بالصويرة - مصلحة كتابة النيابة العامة'),
(7, 'المحكمة الابتدائية باليوسفية - مصلحة كتابة الضبط'),
(8, 'المحكمة الابتدائية باليوسفية - مصلحة كتابة النيابة العامة'),
(9, 'المحكمة الابتدائية بآسفي'),
(10, 'محكمة الاستئناف بآسفي'),
(11, 'المحكمة الابتدائية باليوسفية');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'user',
  `statut` varchar(20) DEFAULT 'en_attente'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `username`, `password`, `role`, `statut`) VALUES
(4, 'ayoube', '$2y$10$ahXOFPQuqWYKWWofUswWYu8zO//4U5XzCj3uMp57dN8QDC.hvam3q', 'admin', 'approuve'),
(8, 'ahmed', '$2y$10$dmHcF4SMsb.KbjoBhylyN.qOOx26sCneivFjsFDRUT5DBepAHxEWm', 'user', 'approuve');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `categories_materiel`
--
ALTER TABLE `categories_materiel`
  ADD PRIMARY KEY (`id_categorie`);

--
-- Index pour la table `inventaire`
--
ALTER TABLE `inventaire`
  ADD PRIMARY KEY (`id_inv`),
  ADD UNIQUE KEY `marque` (`marque`);

--
-- Index pour la table `produits_details`
--
ALTER TABLE `produits_details`
  ADD PRIMARY KEY (`id_produit`),
  ADD UNIQUE KEY `num_serie` (`num_serie`),
  ADD KEY `id_categorie` (`id_categorie`);

--
-- Index pour la table `services_affectation`
--
ALTER TABLE `services_affectation`
  ADD PRIMARY KEY (`id_service`),
  ADD KEY `id_produit` (`id_produit`);

--
-- Index pour la table `tribunaux`
--
ALTER TABLE `tribunaux`
  ADD PRIMARY KEY (`id_tribunal`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `categories_materiel`
--
ALTER TABLE `categories_materiel`
  MODIFY `id_categorie` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `inventaire`
--
ALTER TABLE `inventaire`
  MODIFY `id_inv` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `produits_details`
--
ALTER TABLE `produits_details`
  MODIFY `id_produit` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `services_affectation`
--
ALTER TABLE `services_affectation`
  MODIFY `id_service` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `tribunaux`
--
ALTER TABLE `tribunaux`
  MODIFY `id_tribunal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `produits_details`
--
ALTER TABLE `produits_details`
  ADD CONSTRAINT `produits_details_ibfk_1` FOREIGN KEY (`id_categorie`) REFERENCES `categories_materiel` (`id_categorie`) ON DELETE CASCADE;

--
-- Contraintes pour la table `services_affectation`
--
ALTER TABLE `services_affectation`
  ADD CONSTRAINT `services_affectation_ibfk_1` FOREIGN KEY (`id_produit`) REFERENCES `produits_details` (`id_produit`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
