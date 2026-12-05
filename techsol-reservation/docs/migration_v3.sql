-- TECHSOL v3 : migration facultative (à exécuter dans phpMyAdmin sur la base bddreserv)
-- Les mots de passe existants (clair ou md5) sont migrés automatiquement vers bcrypt à la première connexion de chaque utilisateur.

-- Index pour accélérer la vérification de disponibilité et les recherches
ALTER TABLE `reservations` ADD INDEX `idx_service_date` (`idservice`, `dateresrvation`);
ALTER TABLE `utilisateurs` ADD INDEX `idx_email` (`email`);

-- Nettoyage optionnel des lignes de test vides ou incohérentes (vérifiez avant d'exécuter)
-- DELETE FROM `utilisateurs` WHERE `nom` = '' AND `email` = '' AND `idutilisateur` NOT IN (SELECT `idutilisateur` FROM `reservations`);
