# TECHSOL — Portail de réservation

Portail web de réservation de services (salles de réunion, bureaux privés, studio photo…) avec un **espace client** et un **espace administrateur**.

![PHP](https://img.shields.io/badge/PHP-5.2%20→%208.x-777BB4) ![MySQL](https://img.shields.io/badge/MySQL-mysqli-4479A1) ![Bootstrap](https://img.shields.io/badge/Bootstrap-Icons-7952B3) ![licence](https://img.shields.io/badge/licence-MIT-green)

> **English summary** — PHP/MySQL service-booking portal: service catalogue, live availability checks (no double booking), monthly calendar, printable receipts, admin dashboard with CSV/Excel export. bcrypt passwords, CSRF protection, prepared statements.

🔗 **Démo en ligne** : https://omar.gt.tc/techsol_portail_reservation_v3/

## Aperçu

| Connexion | Accueil client |
|---|---|
| ![Connexion](docs/screenshots/01-connexion.jpg) | ![Accueil client](docs/screenshots/02-accueil-client.jpg) |

| Catalogue des services | Calendrier des disponibilités |
|---|---|
| ![Catalogue des services](docs/screenshots/03-catalogue-services.jpg) | ![Calendrier des disponibilités](docs/screenshots/04-calendrier-disponibilites.jpg) |

| Reçu de réservation imprimable | Tableau de bord administrateur |
|---|---|
| ![Reçu de réservation imprimable](docs/screenshots/05-recu-reservation.jpg) | ![Tableau de bord administrateur](docs/screenshots/06-tableau-de-bord-admin.jpg) |

## Fonctionnalités

**Client**
- Inscription en ligne, connexion par e-mail et mot de passe
- Catalogue des services avec les dates déjà prises
- Réservation directe depuis un calendrier de disponibilités, avec vérification en direct
- Suivi des demandes (en attente, confirmée, annulée), filtre par statut et pagination
- Notifications de statut dans le tableau de bord, reçu imprimable (PDF via le navigateur) pour les réservations confirmées
- Modification du profil et du mot de passe, statistiques personnelles

**Administrateur**
- Tableau de bord : chiffres clés, répartition par statut, demandes à confirmer, chiffre par service
- CRUD complet des services et gestion des utilisateurs
- Confirmation / annulation en un clic, calendrier mensuel des réservations
- Export CSV / Excel (réservations filtrées, utilisateurs, services), impression avec total par période
- Changement du mot de passe administrateur depuis l'application

## Sécurité

Requêtes préparées, mots de passe hachés (bcrypt, migration automatique des anciens mots de passe), protection CSRF, suppressions en POST, verrou anti brute-force (60 s après 5 échecs), session régénérée à la connexion, déconnexion après 30 min d'inactivité, aucune fuite d'informations lors des erreurs de base de données.

## Installation (WAMP / XAMPP)

1. Copier le dossier dans `www/` (ou `htdocs/`).
2. Importer `docs/BDDRESERV.SQL` dans phpMyAdmin (base `bddreserv`), puis, facultatif, `docs/migration_v3.sql`.
3. Adapter si besoin la connexion dans `app/config.php` ou via les variables d'environnement `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` (voir `.env.example`).
4. Ouvrir `http://localhost/techsol-reservation/`.

**Comptes** : administrateur `admin` / `admin` (mot de passe **initial**, à changer dès la première connexion depuis « Mon compte ») ; client de démonstration `jean.dupont@example.com` / `111`.

> ⚠️ Données de démonstration uniquement — ne pas utiliser ces identifiants en production. Le fichier `app/admin_hash.php`, créé quand l'administrateur change son mot de passe, n'est volontairement pas versionné.

## Structure

```
*.php            pages (client et administrateur)
app/             configuration, session, fonctions
partials/        en-tête, menus, pied de page
assets/          styles et icône
docs/            base de données, migration, notes d'installation
```

## Auteur

**Omar El Bakkali** — Développeur Full-Stack junior, étudiant en cycle ingénieur (ISGI Tétouan).
[GitHub](https://github.com/omarbakkali) · [LinkedIn](https://www.linkedin.com/in/omar-bakkali/) · bakkaliomar26@gmail.com

## Licence

Distribué sous licence MIT — voir [`LICENSE`](LICENSE).
