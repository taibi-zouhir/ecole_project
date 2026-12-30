# Application Complète de Gestion Scolaire (PHP 8 + SQLite + Bootstrap 5)

Une application web SaaS complète, moderne et intuitive pour la gestion administrative, pédagogique et financière d'un établissement scolaire.

---

## 🚀 Fonctionnalités Clés

1. **Zéro Configuration & Installation Facile** :
   - Fonctionne avec SQLite (`database/school.sqlite`). Aucune installation de serveur MySQL requise.
   - Auto-initialisation automatique de la base de données et des tables au 1er lancement.
   - Compte Administrateur unique auto-généré :
     - **Nom d'utilisateur** : `admin`
     - **Mot de passe** : `admin123` (Sécurisé avec `password_hash()`).

2. **Système Multilingue Bilingue (Français 🇫🇷 / Arabe 🇲🇦)** :
   - Inversion dynamique de l'interface en **RTL** (`dir="rtl"`) lors du passage à l'Arabe.
   - Dictionnaire centralisé dans `lang/fr.php` et `lang/ar.php`.

3. **Gestion Financière Ultra-Détaillée** :
   - **Calculs Automatiques** : `Montant Net = Montant Formation - Remise`, `Reste à payer = Montant Net - Somme des paiements`.
   - **Suivi des Mensualités (Échéancier sur 10 mois)** : Statuts visuels 🟢 Payé, 🟠 Partiel, 🔴 Non payé.
   - **Barre de Progression Dynamique** (ex: `66.7% payé`).
   - **Génération & Impression de Reçus Officiels** avec mise en page imprimable `@media print`.

4. **Module d'Assiduité / Absences** :
   - Suivi des absences étudiants par date, classe et matière (Présent, Absent, Retard, Justifié).
   - Suivi des absences et congés des professeurs avec motifs et statistiques mensuelles.

5. **Tableau de Bord & Analytics Visuels** :
   - Cartes statistiques colorées (Étudiants, Professeurs, Classes, Encaissements, Dettes, Absences).
   - Graphiques interactifs **Chart.js** (Évolution encaissements vs dettes, répartition assiduité).
   - Alertes intelligentes de retards de paiement et créances d'étudiants.

6. **Modules Administratifs Complets (CRUD)** :
   - **Étudiants** (Recherche, Filtres, Fiche détaillée, Statuts Actif/Inactif/Diplômé/Abandonné).
   - **Professeurs** (Spécialités, Matières enseignées, Taux horaire / Salaire).
   - **Matières & Modules** (Regroupement de matières par unités d'enseignement/semestre).
   - **Classes & Groupes** (Niveau, Salle, Professeur principal, Capacité max).
   - **Inscriptions** (Contrats d'études et échéanciers).

---

## 🛠️ Instructions de Démarrage Rapide

### Option 1 : Avec le Serveur PHP Intégré (Recommandé)

1. Ouvrez un terminal dans le dossier du projet (`c:\Users\Administrator\Desktop\srifi`).
2. Exécutez la commande suivante :
   ```bash
   C:\xampp\php\php.exe -S localhost:8000
   ```
3. Ouvrez votre navigateur web à l'adresse :
   ```
   http://localhost:8000
   ```
4. Connectez-vous avec :
   - **Identifiant** : `admin`
   - **Mot de passe** : `admin123`

---

### Option 2 : Avec XAMPP / WAMP

1. Copiez l'ensemble du dossier dans votre répertoire web (ex: `C:\xampp\htdocs\srifi`).
2. Démarrez le service Apache dans XAMPP Control Panel.
3. Accédez dans votre navigateur à `http://localhost/srifi`.

---

## 📁 Structure du Projet

```
srifi/
├── index.php                 # Entrée principale
├── login.php                 # Interface de connexion
├── logout.php                # Déconnexion
├── dashboard.php             # Tableau de bord analytique
├── search.php                # Recherche globale instantanée
│
├── config/
│   └── config.php            # Configuration système & chargeur de langues
│
├── database/
│   ├── database.php          # Connexion PDO SQLite (PRAGMA foreign_keys = ON)
│   ├── init.php              # Auto-initialisation des tables & admin par défaut
│   └── school.sqlite         # Base SQLite auto-générée
│
├── auth/
│   ├── login_process.php     # Traitement du login
│   └── auth_check.php        # Sécurisation des pages
│
├── students/                 # CRUD Étudiants & Fiche détaillée
├── teachers/                 # CRUD Professeurs
├── subjects/                 # CRUD Matières
├── modules/                  # CRUD Modules Pédagogiques
├── classes/                  # CRUD Classes & Groupes
├── enrollments/              # Inscriptions aux formations
├── attendance/               # Gestion des absences (Étudiants & Professeurs)
├── payments/                 # Gestion financière, Mensualités & Reçus imprimables
├── reports/                  # Rapports financiers & statistiques Chart.js
├── settings/                 # Paramètres de l'établissement
│
├── includes/                 # Composants HTML (header, navbar, sidebar, footer, functions)
├── lang/                     # Traduction FR / AR (Support RTL)
├── assets/                   # CSS (Glassmorphism, SaaS theme, RTL, print) & JS
└── README.md
```
