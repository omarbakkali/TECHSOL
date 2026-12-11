<div align="center">

# 📅 TECHSOL — Portail Web de Réservation & Gestion de Services

**Application web complète de réservation d'espaces professionnels (bureaux privés, salles de réunion, salles de conférence, studio photo) avec vérification en direct des disponibilités, calendrier interactif, reçus PDF et back-office d'administration.**

[![PHP](https://img.shields.io/badge/PHP-5.2%20%E2%86%92%208.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-mysqli-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)](#)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)](#)
[![Licence MIT](https://img.shields.io/badge/Licence-MIT-2ea44f?style=for-the-badge)](techsol-reservation/LICENSE)

<br />

[![Démo en ligne](https://img.shields.io/badge/%F0%9F%8C%90%20Voir%20la%20D%C3%A9mo%20en%20ligne-2563EB?style=for-the-badge)](https://omar.gt.tc/techsol_portail_reservation_v3/authentification.php)
[![Étude de cas](https://img.shields.io/badge/%F0%9F%93%96%20%C3%89tude%20de%20cas%20Portfolio-111827?style=for-the-badge)](https://omarbk-portfolio.vercel.app/project-techsol.html)

<br />

<img src="techsol-reservation/docs/screenshots/06-tableau-de-bord-admin.jpg" alt="TECHSOL — Tableau de bord Administrateur" width="100%" />

</div>

---

## 📌 Présentation

**TECHSOL** est un portail web métier développé en **PHP / MySQL** permettant aux clients de consulter un catalogue d'espaces et de prestations, de vérifier leur disponibilité en temps réel sur un calendrier mensuel sans risque de double réservation, puis de suivre la validation de leurs demandes jusqu'à l'impression du reçu officiel.

Il intègre deux environnements distincts : un **Espace Client** fluide et intuitif, ainsi qu'un **Espace Administrateur** dédié au pilotage de l'activité, à la validation en un clic et à l'export comptable.

---

## 📸 Aperçu en images

| 🔐 Portail de Connexion | 👤 Tableau de bord Client |
| :---: | :---: |
| ![Connexion](techsol-reservation/docs/screenshots/01-connexion.jpg) | ![Accueil client](techsol-reservation/docs/screenshots/02-accueil-client.jpg) |
| *Connexion sécurisée et création rapide de compte client* | * Compteurs personnels et notifications de suivi en temps réel* |

| 🗂️ Catalogue des Services | 🗓️ Calendrier des Disponibilités |
| :---: | :---: |
| ![Catalogue des services](techsol-reservation/docs/screenshots/03-catalogue-services.jpg) | ![Calendrier des disponibilités](techsol-reservation/docs/screenshots/04-calendrier-disponibilites.jpg) |
| *Tarifs, descriptifs et affichage immédiat des dates déjà prises* | *Sélection directe d'un créneau libre avec blocage anti-doublon* |

| 🧾 Reçu de Réservation Imprimable | 📊 Back-Office Administrateur |
| :---: | :---: |
| ![Reçu de réservation](techsol-reservation/docs/screenshots/05-recu-reservation.jpg) | ![Tableau de bord admin](techsol-reservation/docs/screenshots/06-tableau-de-bord-admin.jpg) |
| *Récapitulatif officiel numéroté imprimable / exportable en PDF* | *KPIs, répartition par statut, chiffre d'affaires et validation rapide* |

---

## ✨ Fonctionnalités principales

### 👤 Espace Client
- **Inscription & authentification** : Création de compte en ligne, connexion sécurisée et gestion du profil / mot de passe.
- **Catalogue intelligent** : Consultation des prestations (Bureau privé, Salle de conférence, Salle de réunion, Studio photo…) avec aperçu des prochaines dates occupées.
- **Calendrier interactif** : Visualisation mensuelle claire (`Disponible`, `Réservé`, `Passé`) et réservation en un clic avec contrôle côté serveur contre les conflits.
- **Suivi & notifications** : Historique filtrable et paginé des réservations (`En attente`, `Confirmée`, `Annulée`) accompagné d'alertes sur le tableau de bord.
- **Reçus PDF** : Édition d'un reçu officiel référencé (`TS-XXXXXX`) prêt à imprimer ou enregistrer en PDF dès confirmation.

### 🛡️ Espace Administrateur
- **Vue d'ensemble décisionnelle** : Indicateurs clés (total réservations, demandes en attente, utilisateurs actifs, chiffre d'affaires confirmé et répartition par service).
- **Traitement rapide** : Confirmation ou annulation des demandes en attente en un seul clic et vue calendrier globale.
- **Gestion complète (CRUD)** : Ajout, modification et suppression des services proposés ainsi que gestion des comptes clients.
- **Exports & impressions** : Exportation **CSV / Excel** (réservations filtrées, services, clients) et états imprimables avec calcul automatique du total sur période.

---

## 🔐 Sécurité intégrée

- **Mots de passe hachés (`bcrypt`)** avec migration transparente des anciens hachages.
- **Requêtes préparées (`mysqli`)** sur l'ensemble des interactions SQL et **protection CSRF** sur toutes les actions sensibles.
- **Protection anti brute-force** : Temporisation automatique de 60 secondes après 5 échecs consécutifs.
- **Gestion stricte des sessions** : Régénération de l'identifiant de session à la connexion et déconnexion automatique après 30 minutes d'inactivité.

---

## 🚀 Installation en local (XAMPP / WAMP)

1. Clonez le dépôt :
   ```bash
   git clone https://github.com/omarbakkali/TECHSOL.git
   ```
2. Copiez le dossier `techsol-reservation/` dans `htdocs/` (XAMPP) ou `www/` (WAMP).
3. Dans **phpMyAdmin**, importez [`techsol-reservation/docs/BDDRESERV.SQL`](techsol-reservation/docs/BDDRESERV.SQL) (puis optionnellement `migration_v3.sql`).
4. Ajustez au besoin les paramètres MySQL dans `techsol-reservation/app/config.php` (ou via variables d'environnement `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`).
5. Accédez à `http://localhost/techsol-reservation/`.

### Comptes de démonstration
| Rôle | Identifiant | Mot de passe |
| :--- | :--- | :--- |
| **Administrateur** | `admin` | `admin` *(à modifier dès la 1ʳᵉ connexion)* |
| **Client démo** | `jean.dupont@example.com` | `111` |

---

## 📂 Structure du projet

```text
TECHSOL/
└── techsol-reservation/
    ├── app/                  # Configuration BDD, sécurité de session et fonctions métier
    ├── partials/             # Composants d'interface partagés (head, sidebar, menus client/admin, footer)
    ├── assets/               # Feuille de style principale (main.css) et identité visuelle SVG
    ├── docs/                 # Scripts SQL (BDDRESERV.SQL, migration_v3.sql), guide et captures d'écran
    └── *.php                 # Contrôleurs et vues (authentification, dashboard, calendrier, reçu, export, admin)
```

---

## 🌐 Autres Projets & Repositories

| Projet | Description courte | Liens |
| :--- | :--- | :---: |
| **[Omarbk-portfolio](https://github.com/omarbakkali/Omarbk-portfolio)** | Portfolio interactif trilingue (FR/EN/AR) avec études de cas | [🌐 Site](https://omarbk-portfolio.vercel.app) · [💻 Repo](https://github.com/omarbakkali/Omarbk-portfolio) |
| **MOREA Concierge** | Plateforme vitrine & réservation pour conciergerie premium | [🌐 Site](https://moreaconcierge.com/) · [📖 Étude](https://omarbk-portfolio.vercel.app/project-morea.html) |
| **[SyndicPro](https://github.com/omarbakkali/SyndicPro)** | Gestion complète de copropriété (Admin, Syndic, Copropriétaire) | [🌐 Démo](https://omar.gt.tc/SyndicPro/syndic-app-php5/login.php) · [💻 Repo](https://github.com/omarbakkali/SyndicPro) |
| **[Dar-Anfa-Palace](https://github.com/omarbakkali/Dar-Anfa-Palace)** | Site d'hôtel de luxe à Casablanca & réservation directe | [🌐 Site](https://dar-anfa-palace.vercel.app/) · [💻 Repo](https://github.com/omarbakkali/Dar-Anfa-Palace) |
| **[zone-des-jeux](https://github.com/omarbakkali/zone-des-jeux)** | Boutique gaming animée (GSAP/Lenis) + API Serverless | [🌐 Site](https://zone-de-jeux.vercel.app) · [💻 Repo](https://github.com/omarbakkali/zone-des-jeux) |
| **[NETTOCAR](https://github.com/omarbakkali/NETTOCAR)** | Application desktop VB.NET de gestion de centres de lavage auto | [💻 Repo](https://github.com/omarbakkali/NETTOCAR) · [📖 Étude](https://omarbk-portfolio.vercel.app/project-nettocar.html) |

---

## 👤 Auteur & Licence

**Omar El Bakkali** — *Développeur Web & Logiciel Full-Stack*
[Portfolio](https://omarbk-portfolio.vercel.app) · [GitHub](https://github.com/omarbakkali) · [LinkedIn](https://www.linkedin.com/in/omar-bakkali/) · [bakkaliomar26@gmail.com](mailto:bakkaliomar26@gmail.com)

Distribué sous licence **MIT** — voir [`LICENSE`](techsol-reservation/LICENSE).
