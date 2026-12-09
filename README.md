# TECHSOL — Portail de réservation

Application web de réservation et de gestion développée en PHP et SQL (`techsol_portail_reservation_v3`), incluant la gestion des comptes, la consultation des disponibilités, le suivi des réservations, l'impression/reçus et l'export de données.

## Fonctionnalités principales
- **Authentification & profils** : inscription, connexion/déconnexion (`authentification.php`, `inscription.php`, `deconnexion.php`), profil utilisateur (`mon-profil.php`, `utilisateur.php`) et accès admin (`admin.php`, `admin-profil.php`, `partials/menu_admin.php`).
- **Réservations & planning** : tableau de bord (`dashboard.php`), services (`service.php`, `services-client.php`), vérification des disponibilités (`disponibilites.php`), calendrier (`calendrier.php`), création et suivi (`reservation.php`, `mesreservations.php`).
- **Documents & exports** : génération de reçus (`recu.php`), vue impression (`impression.php`) et export (`export.php`).
- **Configuration & base de données** : logique métier et sessions dans `app/` (`config.php`, `session.php`, `functions.php`, `admin_hash.php`), scripts SQL dans `docs/` (`BDDRESERV.SQL`, `migration_v3.sql`) et notice d'installation (`INSTALLATION_V2.txt`).

## Stack technique
- **Backend** : PHP, SQL (`BDDRESERV.SQL`, `migration_v3.sql`)
- **Frontend** : HTML/PHP, CSS (`assets/main.css`), SVG (`assets/techsol-icon.svg`), composants partagés (`partials/`)
```[cite: 4]

---

Ila bghiti nbadlo chi 7aja (b7al ila bghiti t3tini l'contenu dyal `README.md` walla `INSTALLATION_V2.txt` li kayn f l'archive bach n7assno walla ndmjouh m3ah), 9olli chno kayn!
