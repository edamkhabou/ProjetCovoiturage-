# 🚗 Plateforme de Covoiturage

Application web complète de covoiturage développée en PHP avec MySQL.

## 🎯 Vue d'ensemble

Plateforme permettant de:
- **Publier** des trajets de covoiturage
- **Rechercher** et **réserver** des trajets
- **Gérer** ses trajets publiés et réservations
- **Système d'authentification** sécurisé
- **Interface responsive** avec menu hamburger mobile

### Technologies utilisées
- **Backend**: PHP 7.4+ avec PDO
- **Base de données**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript vanilla
- **Design**: Custom CSS + Font Awesome 6
- **Sécurité**: Password hashing (bcrypt), prepared statements, sessions

## 🚀 Installation

### Prérequis
- PHP 7.4 ou supérieur
- MySQL 5.7 ou MariaDB 10.3+
- Apache ou serveur web avec support PHP
- XAMPP, WAMP, MAMP, ou serveur équivalent

### Étapes d'installation

#### 1. Cloner le repository
```bash
git clone https://github.com/VOTRE_USERNAME/ProjetCovoiturage.git
cd ProjetCovoiturage
```

#### 2. Configuration de la base de données
```bash
# Copiez le fichier de configuration exemple
cp config/database.example.php config/database.php
```

Éditez `config/database.php` avec vos identifiants MySQL:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'covoiturage');
```

#### 3. Créer la base de données
1. Ouvrez PHPMyAdmin ou votre client MySQL
2. Créez une base de données nommée `covoiturage`
3. Encodage: `utf8mb4_general_ci`
4. Importez le fichier SQL:
```bash
mysql -u root -p covoiturage < sql/create_database.sql
```

#### 4. Configuration du serveur web

**Pour XAMPP (Windows):**
```
Placez le projet dans: C:\xampp\htdocs\ProjetCovoiturage
Accédez à: http://localhost/ProjetCovoiturage
```

**Pour MAMP (Mac):**
```
Placez le projet dans: /Applications/MAMP/htdocs/ProjetCovoiturage
Accédez à: http://localhost:8888/ProjetCovoiturage
```

**Pour Linux:**
```bash
sudo cp -r ProjetCovoiturage /var/www/html/
sudo chown -R www-data:www-data /var/www/html/ProjetCovoiturage
```

#### 5. Accéder à l'application
Ouvrez votre navigateur et allez à:
```
http://localhost/ProjetCovoiturage
```

✅ **La base de données inclut 6 utilisateurs et 6 trajets de test!**

## ✨ Fonctionnalités Principales

### Pour tous les visiteurs
- ✅ Voir tous les trajets disponibles
- ✅ Rechercher par ville de départ/arrivée
- ✅ Filtrer par date (Aujourd'hui, Demain, Cette semaine)
- ✅ S'inscrire / Se connecter

### Pour les utilisateurs connectés
- ✅ Publier un nouveau trajet
- ✅ Réserver un trajet (1-4 places)
- ✅ Voir mes réservations
- ✅ Annuler une réservation
- ✅ Voir mes trajets publiés
- ✅ Gérer mes trajets (supprimer/annuler)
- ✅ Voir qui a réservé mes trajets

## 📁 Structure du projet

```
ProjetCovoiturage/
├── index.php                      # Point d'entrée
├── accueil.php                    # Page d'accueil
├── auth.php                       # Fonctions d'authentification
├── README.md                      # Documentation
├── .gitignore                     # Fichiers à ignorer
├── config/
│   ├── database.php              # Configuration DB (à créer)
│   ├── database.example.php      # Exemple de configuration
│   ├── config.php                # Configuration générale
│   └── paths.php                 # Chemins de l'application
├── pages/
│   ├── auth/                     # Authentification
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── register.html
│   │   └── logout.php
│   ├── trajets/                  # Gestion des trajets
│   │   ├── mes-trajets.php
│   │   ├── proposer-trajet.php
│   │   ├── trajet-details.php
│   │   └── supprimer-trajet.php
│   ├── reservations/             # Gestion des réservations
│   │   ├── mes-reservations.php
│   │   ├── reserver-trajet.php
│   │   ├── annuler-reservation.php
│   │   └── gerer-reservation.php
│   ├── messages/                 # Messagerie
│   │   ├── messages.php
│   │   └── conversation.php
│   ├── avis/                     # Système d'avis
│   │   ├── laisser-avis.php
│   │   └── voir-avis.php
│   └── admin/                    # Administration
│       ├── admin.php
│       └── admin-action.php
├── assets/
│   ├── css/
│   │   └── mobile-menu.css       # Styles menu mobile
│   └── js/
│       └── mobile-menu.js        # Scripts menu mobile
└── sql/
    ├── create_database.sql       # Script de création
    └── migration_admin.sql       # Migration admin
```

## 🗄️ Base de données

### Tables principales
- **utilisateurs**: Comptes utilisateurs avec authentification
- **trajets**: Offres de covoiturage publiées
- **reservations**: Réservations avec gestion de statut
- **avis**: Système d'évaluation entre utilisateurs
- **messages**: Messagerie privée entre utilisateurs

### Schéma
Le fichier `sql/create_database.sql` contient:
- Création de toutes les tables
- Index pour optimiser les performances
- Contraintes de clés étrangères
- Données de test (6 utilisateurs et 6 trajets)

## 👥 Comptes de test

Tous les comptes de test utilisent le mot de passe: `test123`

| Email | Nom |
|-------|-----|
| `marie.dupont@example.com` | Marie Dupont |
| `pierre.martin@example.com` | Pierre Martin |
| `sophie.bernard@example.com` | Sophie Bernard |
| `lucas.rousseau@example.com` | Lucas Rousseau |
| `camille.leroy@example.com` | Camille Leroy |
| `thomas.moreau@example.com` | Thomas Moreau |

## 🤝 Contribution

Les contributions sont les bienvenues! Pour contribuer:

1. Forkez le projet
2. Créez une branche (`git checkout -b feature/AmazingFeature`)
3. Committez vos changements (`git commit -m 'Add some AmazingFeature'`)
4. Pushez vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrez une Pull Request

## 📝 License

Ce projet est sous licence MIT. Voir le fichier `LICENSE` pour plus de détails.

## 📧 Contact

Pour toute question ou suggestion, n'hésitez pas à ouvrir une issue sur GitHub.

### Trajets de test

6 trajets sont déjà publiés:
- **Paris → Lyon** (15€, 2 places)
- **Marseille → Nice** (20€, 3 places)
- **Toulouse → Bordeaux** (12€, 2 places)
- **Lille → Bruxelles** (18€, 3 places)
- **Paris → Strasbourg** (25€, 2 places)
- **Nantes → Rennes** (10€, 3 places)

## � Guide d'utilisation

### 1. S'inscrire
1. Cliquez sur "Inscription"
2. Remplissez le formulaire
3. Auto-connexion après inscription

### 2. Publier un trajet
1. Connectez-vous
2. Cliquez sur "Proposer un trajet"
3. Remplissez: villes, date, places, prix
4. Soumettez → Apparaît sur l'accueil!

### 3. Réserver un trajet
1. Cliquez sur une carte de trajet
2. Choisissez le nombre de places
3. Prix calculé automatiquement
4. Cliquez sur "Réserver"

### 4. Gérer mes trajets/réservations
- **Mes trajets**: Voir/supprimer mes publications
- **Mes réservations**: Voir/annuler mes réservations

## 🔒 Sécurité

- ✅ Mots de passe hashés (bcrypt)
- ✅ Protection SQL injection (prepared statements)
- ✅ Protection XSS (htmlspecialchars)
- ✅ Sessions sécurisées
- ✅ Validation côté serveur

## ⚠️ Dépannage

### Base de données introuvable
Vérifiez dans `config/database.php`:
```php
$dbname = 'covoiturage';  // Exactement "covoiturage"
```

### MySQL non démarré
1. Ouvrez XAMPP Control Panel
2. Cliquez sur "Start" pour MySQL

### Les trajets ne s'affichent pas
1. Vérifiez que `create_database.sql` a été importé
2. Ouvrez PHPMyAdmin → covoiturage → trajets
3. Vérifiez qu'il y a des données

## 📚 Documentation complète

- **FEATURES_COMPLETE.md**: Liste complète des fonctionnalités
- **INSTALLATION_BDD.md**: Guide d'installation détaillé
- **create_database.sql**: Script SQL complet

## 🎨 Design

- Thème: Dégradé violet (#667eea → #764ba2)
- Responsive: Mobile, tablette, desktop
- Icons: Font Awesome 6.4.0
- Animations: Transitions fluides

## 🎉 Status: FULLY FUNCTIONAL

La plateforme est complète et prête à l'emploi! 🚀

Testez avec les comptes de test, puis créez votre propre compte.

**Bon voyage! 🚗💨**
