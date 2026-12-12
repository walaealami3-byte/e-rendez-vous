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
   git clone https://github.com/walaealami3-byte/e-rendez-vous.git e-rendez-vous
   ```
2. **Démarrer** Apache et MySQL depuis le panneau de contrôle XAMPP.
3. **Créer la base de données** : ouvrir [phpMyAdmin](http://localhost/phpmyadmin), créer une base `e_rendezvous`, puis l'importer depuis le fichier `e_rendezvous.sql` (onglet *Importer*).
4. **Vérifier la connexion** à la base dans `config/db.php` :
   ```php
   $host   = "localhost";
   $dbname = "e_rendezvous";
   $user   = "root";
   $pass   = "";   // mot de passe vide par défaut sous XAMPP
   ```
5. **Ouvrir** l'application : [http://localhost/e-rendez-vous/index1.html](http://localhost/e-rendez-vous/index1.html)

Un nouveau patient peut créer son compte depuis la page d'inscription. Les données de la base fournie sont **fictives**.

---

## Structure du projet

```
e-rendez-vous/
├── index1.html              # Page d'accueil
├── style1.css               # Feuille de style
├── inscription.php          # Inscription patient
├── connexion.php            # Connexion patient
├── connexion-med.php        # Connexion médecin
├── connexion-secret.php     # Connexion secrétaire
├── deconnexion.php          # Déconnexion
├── dashboard_patient.php    # Espace patient
├── reserverRDV.php          # Réservation en 3 étapes
├── mes_rendezvous.php       # Suivi des rendez-vous du patient
├── profil.php               # Profil du patient
├── dashboard-secret.php     # Espace secrétaire
├── dashboard-med.php        # Espace médecin (planning)
├── fonctions_creneau.php    # Algorithme de recherche de créneau libre
├── config/
│   └── db.php               # Connexion à la base de données
└── e_rendezvous.sql         # Script de la base de données
```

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