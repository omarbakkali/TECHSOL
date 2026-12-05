-- phpMyAdmin SQL Dump
-- version 2.11.2.1
-- http://www.phpmyadmin.net
--
-- Serveur: localhost
-- Généré le : Jeu 18 Juin 2026 à 13:48
-- Version du serveur: 5.0.45
-- Version de PHP: 5.2.5

SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";

--
-- Base de données: `bddreserv`
--

-- --------------------------------------------------------

--
-- Structure de la table `reservations`
--

CREATE TABLE `reservations` (
  `idresrvation` int(11) NOT NULL auto_increment,
  `idutilisateur` int(11) NOT NULL,
  `idservice` int(11) NOT NULL,
  `dateresrvation` date NOT NULL,
  `statut` varchar(100) default NULL,
  PRIMARY KEY  (`idresrvation`),
  KEY `idutilisateur` (`idutilisateur`),
  KEY `idservice` (`idservice`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=5 ;

--
-- Contenu de la table `reservations`
--

INSERT INTO `reservations` (`idresrvation`, `idutilisateur`, `idservice`, `dateresrvation`, `statut`) VALUES
(1, 1, 1, '2024-06-15', 'confirmée'),
(2, 2, 3, '2024-06-20', 'en attente'),
(3, 3, 2, '2024-06-18', 'annulée'),
(4, 4, 4, '2024-06-25', 'confirmée');

-- --------------------------------------------------------

--
-- Structure de la table `services`
--

CREATE TABLE `services` (
  `idservice` int(11) NOT NULL auto_increment,
  `nom` varchar(100) default NULL,
  `description` text,
  `prix` decimal(10,2) default NULL,
  PRIMARY KEY  (`idservice`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=5 ;

--
-- Contenu de la table `services`
--

INSERT INTO `services` (`idservice`, `nom`, `description`, `prix`) VALUES
(1, 'Salle de réunion', 'Salle équipée pour des réunions de 20 personnes', 150.00),
(2, 'Salle de conférence', 'Grande salle pour conférences et séminaires', 500.00),
(3, 'Bureau privé', 'Bureau individuel pour travail en silence', 100.00),
(4, 'Studio photo', 'Studio équipé pour séances photo professionnelles', 200.00);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `idutilisateur` int(11) NOT NULL auto_increment,
  `nom` varchar(100) default NULL,
  `prenom` varchar(100) default NULL,
  `email` varchar(100) default NULL,
  `motdepasse` varchar(255) default NULL,
  `datecreation` date default NULL,
  PRIMARY KEY  (`idutilisateur`)
) ENGINE=InnoDB  DEFAULT CHARSET=latin1 AUTO_INCREMENT=5 ;

--
-- Contenu de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`idutilisateur`, `nom`, `prenom`, `email`, `motdepasse`, `datecreation`) VALUES
(1, 'Dupont', 'Jean', 'jean.dupont@example.com', '111', '2025-12-21'),
(2, 'Martin', 'Sophie', 'sophie.martin@example.com', '222', '2025-12-21'),
(3, 'Durand', 'Alice', 'alice.durand@example.com', '333', '2025-12-21'),
(4, 'Petit', 'Luc', 'luc.petit@example.com', '444', '2025-12-21');

--
-- Contraintes pour les tables exportées
--

--
-- Contraintes pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`idutilisateur`) REFERENCES `utilisateurs` (`idutilisateur`),
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`idservice`) REFERENCES `services` (`idservice`);
