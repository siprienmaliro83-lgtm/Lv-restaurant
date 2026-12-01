# LV-RESTAURANT

Site e-commerce de restaurant développé en **PHP procédural**, **MySQL/PDO**, HTML5, CSS3 et JavaScript vanilla. Aucun framework ni dépendance externe n’est requis.

Fonctionnalités : menu avec recherche et filtres, fiches repas, panier en session, commandes avec prix figés et transaction SQL, comptes clients, historique avec suivi de statut, formulaire de contact et espace administrateur complet.

---

## 1. Installation avec XAMPP (Windows)

1. Copier le dossier du projet dans :

   ```text
   C:\xamppe\htdocs\Lv-restaurant
   ```

2. Démarrer **Apache** et **MySQL** depuis le panneau de contrôle XAMPP.

3. Ouvrir phpMyAdmin :

   ```text
   http://localhost/phpmyadmin
   ```

4. Importer le fichier :

   ```text
   C:\xamppe\htdocs\Lv-restaurant\database\lv_restaurant.sql
   ```

   L’import crée automatiquement la base `lv_restaurant`, ses six tables et les données de démonstration.

5. Ouvrir le site :

   ```text
   http://localhost/Lv-restaurant/index.php
   ```

### Import en ligne de commande (recommandé pour préserver les accents)

Depuis `C:\xamppe\htdocs\Lv-restaurant` :

```bat
cmd /c "C:\xamppe\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\lv_restaurant.sql"
```

Si MySQL XAMPP n’a pas de mot de passe, laissez `-u root` tel quel. Sinon ajoutez `-p`.

---

## 2. Identifiants de démonstration

| Espace | Identifiant | Mot de passe |
|---|---|---|
| Administration | `admin@lvrestaurant.cd` | `admin123` |
| Client test | `client@lvrestaurant.cd` | `client123` |
| Client test | `serge@example.cd` | `client123` |

Connexion administrateur : `http://localhost/Lv-restaurant/admin/connexion.php`

> Les mots de passe sont stockés uniquement sous forme de hash `password_hash()`. Pour créer ou réinitialiser l’administrateur en toute sécurité, utilisez le script CLI `database/create_admin.php` (jamais accessible par HTTP).

---

## 3. Parcours de test rapide

1. Ouvrir le menu, rechercher « poulet », filtrer par catégorie.
2. Ouvrir une fiche repas, ajouter deux portions au panier.
3. Se connecter avec `client@lvrestaurant.cd` / `client123`.
4. Passer commande en choisissant livraison ou retrait.
5. Consulter la confirmation, puis « Mes commandes » pour voir la frise de statut.
6. Se connecter à l’administration, modifier le statut de la commande dans `admin/commandes.php`.
7. Ajouter un repas avec image, créer une catégorie, désactiver un client, lire un message de contact.

Commandes de démonstration présentes dans la base :

- `LV-20261128-0001` — livrée
- `LV-20261129-0002` — en préparation
- `LV-20261130-0003` — en attente

---

## 4. Configuration

Les constantes principales se trouvent dans `config/config.php` et `config/database.php` :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'lv_restaurant');
define('DB_USER', 'root');
define('DB_PASS', '');
```

`BASE_URL` est calculée automatiquement depuis le document root ; le repli est `/Lv-restaurant/`.

Les erreurs PHP sont masquées à l’écran et journalisées dans :

```text
C:\xamppe\htdocs\Lv-restaurant\logs\php_errors.log
```

---

## 5. Sécurité

- Connexion PDO avec `ATTR_EMULATE_PREPARES = false` et requêtes préparées sur toutes les données utilisateur.
- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()`.
- Jeton CSRF sur tous les formulaires en `POST`, vérifié côté serveur.
- Échappement systématique via `htmlspecialchars()` (`e()`).
- Contrôle des rôles : `require_login()` et `require_admin()`.
- Prix et disponibilité relus en base au moment de la commande, dans une transaction SQL.
- Quantités limitées à 20 par repas.
- Upload d’images validé par `finfo` (JPG/PNG/GIF/WebP, 2 Mo maximum) avec nom aléatoire.
- `.htaccess` interdit l’accès aux dossiers sensibles et l’exécution PHP dans `uploads/`.

> Le serveur PHP intégré ne tient pas compte des `.htaccess`. Utilisez bien Apache/XAMPP pour reproduire la protection réelle.

---

## 6. Structure du projet

```text
Lv-restaurant/
├── admin/
│   ├── connexion.php
│   ├── dashboard.php
│   ├── repas.php
│   ├── categories.php
│   ├── commandes.php
│   ├── commande-detail.php
│   ├── utilisateurs.php
│   ├── messages.php
│   └── includes/
├── assets/
│   ├── css/style.css
│   ├── js/main.js
│   └── images/*.svg
├── config/
│   ├── config.php
│   └── database.php
├── database/
│   ├── lv_restaurant.sql
│   └── create_admin.php
├── includes/
│   ├── auth.php
│   ├── bootstrap.php
│   ├── footer.php
│   ├── fonctions.php
│   ├── header.php
│   ├── icons.php
│   └── meal_card.php
├── tools/generate_images.php
├── uploads/
├── index.php
├── menu.php
├── repas.php
├── panier.php
├── commander.php
├── confirmation.php
├── historique.php
├── inscription.php
├── connexion.php
├── deconnexion.php
├── profil.php
├── contact.php
└── README.md
```

---

## 7. Dépannage

### MySQL ne démarre pas avec « Cannot find checkpoint record at LSN »

Le répertoire de données MySQL est endommagé. Avant toute manipulation, sauvegardez `C:\xamppe\mysql\data`. Ensuite :

1. Arrêtez MySQL.
2. Supprimez les fichiers `aria_log.########` présents dans `C:\xamppe\mysql\data`.
3. Redémarrez MySQL.
4. Réimportez `database/lv_restaurant.sql`.

### La page indique « La base de données est indisponible »

Vérifiez que MySQL est démarré, que la base `lv_restaurant` existe et que les identifiants de `config/database.php` sont corrects. Consultez `logs/php_errors.log`.

### Les accents sont incorrects après import

Utilisez la commande d’import avec `--default-character-set=utf8mb4` indiquée plus haut, puis réimportez le fichier SQL.

### Le panier semble vide après connexion

Le panier est lié à la session PHP. Ne supprimez pas les cookies du site entre l’ajout et la commande.

---

## 8. Créer ou réinitialiser l’administrateur

Ouvrir une invite de commande dans le dossier du projet :

```bat
php database/create_admin.php --nom="Administration LV" --telephone="+243970000001" --email="admin@lvrestaurant.cd" --password="NouveauMotDePasse" --force
```

Le mot de passe peut aussi être fourni via la variable d’environnement `LV_ADMIN_PASSWORD`. Le script refuse de s’exécuter via HTTP et ne stocke jamais le mot de passe en clair.

---

**LV-RESTAURANT — Butembo, République Démocratique du Congo.**
