# E-Rendez-vous

Plateforme web de gestion des rendez-vous médicaux, réalisée dans le cadre d'un stage d'initiation au **CHU Hassan II de Fès** (Division des Systèmes d'Information), du 01/07/2026 au 31/07/2026.

Le patient réserve en ligne, la secrétaire valide ou reprogramme les demandes, et le médecin consulte son planning.

> **Statut : prototype fonctionnel**, testé en local (XAMPP / localhost), non déployé en production.

---

## Contexte et problème

La prise de rendez-vous était une démarche manuelle, principalement par téléphone : horaires limités au secrétariat, files d'attente, risques d'erreurs et de doubles réservations, peu de suivi pour le patient, et un médecin dépendant du secrétariat pour connaître son planning.

**E-Rendez-vous** digitalise ce processus avec un parcours en ligne, disponible à tout moment.

---

## Fonctionnalités

### Patient
- Inscription et connexion
- Réservation en **3 étapes** : choix du département et de la spécialité, choix du médecin et du créneau, confirmation avec récapitulatif
- Suivi du statut de ses demandes : *en attente*, *confirmé*, *nouvelle date proposée*
- Consultation et modification de son profil

### Secrétaire
- Tableau de bord de toutes les demandes (les demandes en attente sont mises en avant)
- **Valider** le créneau demandé ou **proposer un autre créneau**
- **Algorithme de recherche du premier créneau libre** : il parcourt les jours et horaires à venir, exclut les dimanches et les créneaux déjà occupés par le médecin (confirmés ou en attente), puis propose la première date libre. La secrétaire peut l'ajuster avant de confirmer.

### Médecin
- Consultation de son planning en **lecture seule**, avec les coordonnées des patients et le statut de chaque rendez-vous

---

## Technologies

| Technologie | Rôle dans le projet |
|---|---|
| **HTML5** | Structure des pages |
| **CSS3** | Mise en forme |
| **JavaScript** | Interactivité (ex. filtrage des spécialités et des médecins sans recharger la page) |
| **PHP** | Logique côté serveur : authentification, traitement des demandes |
| **MySQL** | Stockage des données |
| **PDO** | Accès à la base avec requêtes préparées |
| **XAMPP** | Serveur local (Apache, MySQL, PHP) |
| **phpMyAdmin** | Administration de la base de données |

---

## Conception

- **UML** : diagramme de cas d'utilisation, diagramme de séquence, diagramme d'activité
- **Merise** : Modèle Conceptuel de Données (MCD) puis Modèle Logique de Données (MLD)

Le modèle comporte **6 entités** : `Patient`, `Secrétaire`, `Département`, `Spécialité`, `Médecin` et `Rendez-vous`. Le département et la spécialité d'un rendez-vous sont retrouvés à travers le médecin, sans être dupliqués dans la table des rendez-vous.

---

## Sécurité

- Authentification pour chaque profil, avec accès limité à son propre espace
- Mots de passe **hachés**, jamais stockés en clair
- **Requêtes préparées (PDO)** contre les injections SQL

---

## Installation

### Prérequis
- [XAMPP](https://www.apachefriends.org/) (Apache, MySQL, PHP)
- Un navigateur web

### Étapes

1. **Cloner le dépôt** dans le dossier `htdocs` de XAMPP :
   ```bash
   cd C:/xampp/htdocs
   git clone [URL_DU_DEPOT] e-rendez-vous
   ```
2. **Démarrer** Apache et MySQL depuis le panneau de contrôle XAMPP.
3. **Créer la base de données** : ouvrir [phpMyAdmin](http://localhost/phpmyadmin), créer une base `[NOM_DE_LA_BASE]`, puis l'importer depuis `[CHEMIN]/[FICHIER].sql`.
4. **Configurer la connexion** à la base dans `[FICHIER_DE_CONNEXION]` :
   ```php
   $pdo = new PDO(
       'mysql:host=localhost;dbname=[NOM_DE_LA_BASE];charset=utf8mb4',
       'root',   // utilisateur
       ''        // mot de passe (vide par défaut sous XAMPP)
   );
   ```
5. **Ouvrir** l'application : [http://localhost/e-rendez-vous/](http://localhost/e-rendez-vous/)

### Comptes de test

Les données fournies sont **fictives**.

| Profil | Identifiant | Mot de passe |
|---|---|---|
| Patient | `[à compléter]` | `[à compléter]` |
| Secrétaire | `[à compléter]` | `[à compléter]` |
| Médecin | `[à compléter]` | `[à compléter]` |

---

## Structure du projet

> À adapter à l'arborescence réelle du dépôt.

```
e-rendez-vous/
├── index.php              # Page d'accueil
├── [pages patient]
├── [pages secrétaire]
├── [pages médecin]
├── config/                # Connexion à la base
├── assets/                # CSS, JavaScript, images
├── database/              # Script SQL de la base
└── docs/                  # Rapport, diagrammes, captures d'écran
```

---

## Captures d'écran

| Réservation (étape 2) | Tableau de bord secrétaire | Planning du médecin |
|---|---|---|
| ![Réservation](docs/screenshots/reservation.png) | ![Secrétaire](docs/screenshots/secretaire.png) | ![Médecin](docs/screenshots/medecin.png) |

---

## Limites et perspectives

**Limites actuelles**
- L'envoi automatique d'e-mails de confirmation n'est pas implémenté
- La gestion des disponibilités des médecins reste simple : le système connaît les créneaux déjà pris, mais pas les horaires de consultation de chaque médecin
- Application testée en local uniquement, avec des tests manuels

**Pistes d'amélioration**
- Notifications par e-mail, puis par SMS
- Table de disponibilités propre à chaque médecin
- Interface d'administration (gestion des départements, spécialités et médecins)
- Tableau de bord statistique pour la direction
- Mise en production sécurisée (serveur dédié, HTTPS, sauvegardes)

---

## Auteure et encadrement

- **Réalisé par** : Walae Alami Chentoufi, élève ingénieure en Génie Informatique, École Nationale des Sciences Appliquées de Fès (ENSAF), Université Sidi Mohamed Ben Abdellah
- **Encadrant au CHU** : M. Abiza El Mehdi
- **Encadrant ENSAF** : M. [Nom]

## Licence

Projet académique réalisé dans le cadre d'un stage. Licence : `[à définir]`.