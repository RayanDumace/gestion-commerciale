# Logiciel de gestion d’entreprise intégré

Stocks, ventes, caisse, comptabilité, facturation, clients, articles, mouvements, rapports et exports.

Application **Laravel 12 + Inertia 2 + Vue 3 + Tailwind 4**, également empaquetable en application de bureau avec **NativePHP**.

---

## 1. Pré-requis

| Outil | Version conseillée | Remarque |
|---|---|---|
| PHP | **8.4** (8.2 → 8.4 acceptés) | **PHP 8.5 n'est pas supporté** par `sabberworm/php-css-parser` (dépendance de DomPDF) |
| Composer | 2.x | |
| Node.js | 20 LTS ou supérieur | Vite 6 |
| npm | 10.x | |
| Git | 2.x | |

Extensions PHP nécessaires : `pdo_sqlite`, `pdo_mysql` (si MySQL), `dom`, `xml`, `mbstring`, `curl`, `openssl`, `zip`, `gd`, `fileinfo`, `tokenizer`, `session`.

Vérification rapide :

```bash
php -v
composer --version
node --version
npm --version
php -m | grep -E 'pdo_sqlite|pdo_mysql|dom|gd|zip'
```

---

## 2. Récupérer le projet (clone)

Dépôt : `https://github.com/RayanDumace/gestion-commerciale.git`

### 2.1 Configurer l'identité Git (une seule fois)

```bash
git config --global user.name "RayanDumace"
git config --global user.email "rayanduracemassoda@gmail.com"
```

### 2.2 Configurer l'authentification GitHub

GitHub **n'accepte plus le mot de passe du compte** pour `git clone` / `pull` / `push` en HTTPS. Il faut un **Personal Access Token (PAT)**.

1. GitHub → avatar → **Settings** → **Developer settings** → **Personal access tokens** → **Tokens (classic)** → **Generate new token**
2. Cocher le scope **`repo`**, définir une expiration, copier le token (affiché une seule fois).
3. Enregistrer le token localement :

```bash
git config --global credential.helper store
```

> Le token est stocké en clair dans `~/.git-credentials` (droits `600`). Ne le partagez jamais et ne le commitez jamais. L'email fourni ci-dessus sert à **l'auteur des commits**, pas à l'authentification GitHub.

### 2.3 Cloner

```bash
git clone https://github.com/RayanDumace/gestion-commerciale.git
cd gestion-commerciale
```

À l'invite : `Username` = `RayanDumace`, `Password` = **le token** (pas le mot de passe GitHub).

Pour un dépôt déjà présent, mettre à jour :

```bash
git pull origin main
```

---

## 3. Installation locale (pas à pas)

Depuis la racine du projet :

```bash
# 1. Dépendances PHP
composer install

# 2. Dépendances JavaScript
npm install

# 3. Fichier d'environnement
cp .env.example .env

# 4. Clé applicative
php artisan key:generate

# 5. Base SQLite (par défaut)
touch database/database.sqlite

# 6. Migrations + données initiales (rôles, admin, paramètres)
php artisan migrate --seed

# 7. Assets frontend (nécessaire au premier lancement et après modification Vue/CSS)
npm run build

# 8. Lien symbolique des fichiers publics (si utilisé)
php artisan storage:link
```

Points importants :

- La base par défaut est **SQLite** (`database/database.sqlite`, ignorée par Git).
- Les rôles/permissions sont créés par les migrations, puis le seeder crée l'administrateur.
- Si vous voyez `Vite manifest not found`, relancez `npm run build` (ou `npm run dev`).

### Connexion

```bash
composer run dev
```

Ouvre ensuite : **http://127.0.0.1:8000/login**

Compte initial créé par `UserSeeder` :

| Email | Mot de passe |
|---|---|
| `admin@example.com` | `admin123` |

> Changez ce mot de passe immédiatement après la première connexion.

`composer run dev` lance en parallèle : serveur Laravel, file d'attente (`queue:listen`) et Vite (HMR).

---

## 4. Base de données MySQL (optionnel)

L'application **force SQLite** tant qu'une configuration MySQL active n'existe pas. Modifier seulement `.env` ne suffit pas.

Deux méthodes :

### 4.1 Via l'interface (recommandé)

Connectez-vous, puis allez sur **`/parametre-reseau`** : renseignez hôte, port, base, utilisateur, mot de passe, testez la connexion puis activez-la (`connection_active = true`).

Le fichier `storage/app/database_config.json` est alors généré (ignoré par Git).

Vérification :

```bash
php artisan db:show
```

### 4.2 Migration des données locales vers MySQL

```bash
php artisan db:export-all-data
php artisan db:import-all-data
```

---

## 5. Mode application de bureau (NativePHP)

### Développement

```bash
composer install
npm install
php artisan native:install
composer run native:dev
```

`composer run native:dev` lance `php artisan native:run --no-interaction` et `npm run dev` ensemble.

Équivalent manuel :

```bash
php artisan native:run --no-interaction
npm run dev
```

### Build de production (binaire)

```bash
npm run build
php artisan native:build linux x64
php artisan native:build mac arm64
php artisan native:build win x64
```

Syntaxe : `php artisan native:build <os> [<arch>]` avec `os = all|linux|mac|win` et `arch = x64|arm64`.

Les installateurs sont générés dans **`nativephp/electron/dist/`** (dossier ignoré par Git).

Avant une release, incrémenter `NATIVEPHP_APP_VERSION` dans `.env` (ou `config/nativephp.php`).

---

## 6. Déploiement web en production

Exemple sur un serveur Linux avec Apache/Nginx. Le **document root doit pointer sur `public/`**.

```bash
cd /var/www/gestion-commerciale

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build

cp .env.example .env
# Éditer .env : APP_ENV=production, APP_DEBUG=false, APP_URL=https://votre-domaine
php artisan key:generate

touch database/database.sqlite
php artisan migrate --force --seed
php artisan storage:link

chmod -R ug+rwX storage bootstrap/cache
php artisan optimize
```

`php artisan optimize` met en cache la configuration, les routes et les vues. Après chaque modification de `.env`, de routes ou de vues, relancez-le (ou `php artisan optimize:clear`).

### Processus à maintenir

```bash
# File d'attente (QUEUE_CONNECTION=database) — à superviser (Supervisor/systemd)
php artisan queue:work --daemon --tries=3

# Planificateur — cron à ajouter
* * * * * cd /var/www/gestion-commerciale && php artisan schedule:run >> /dev/null 2>&1
```

### Synchronisation local ↔ en ligne (si configurée)

Renseigner dans `.env` :

```dotenv
SYNC_REMOTE_URL=
SYNC_REMOTE_TOKEN=
SYNC_DEVICE_ID=
```

Commandes disponibles :

```bash
php artisan sync:initial
php artisan sync:run
php artisan sync:existing-users
```

La tâche `sync:run` est automatiquement exécutée toutes les 5 minutes par le scheduler lorsque l'URL et le token sont définis.

---

## 7. Tests et qualité

```bash
php artisan test --compact
vendor/bin/pint --dirty
npm run lint
npm run format:check
npm run build
```

---

## 8. Dépannage rapide

| Symptôme | Solution |
|---|---|
| `Vite manifest not found` | `npm run build` ou laisser tourner `npm run dev` |
| `could not read Username for 'https://github.com'` | Configurer PAT + `credential.helper store` (§2.2) |
| `HTTP 408` lors d'un gros `git push` | `git -c http.postBuffer=524288000 -c http.lowSpeedLimit=0 -c http.lowSpeedTime=999999 push origin main` |
| Avertissements CRLF → LF | Normaux : Git normalise les fins de ligne |
| Token perdu / révoqué | Sur GitHub : révoquer puis générer un nouveau PAT, puis le re-enregistrer avec `git credential approve` |
| Page blanche après déploiement | `php artisan optimize:clear` puis vérifier `storage/` et `bootstrap/cache` en écriture |

---

## Propriété intellectuelle — Mentions légales

### Titulaire des droits / Copyright

**Ce logiciel est la propriété exclusive de :**

**RAYAN Durace Massoda**

**Tous droits réservés.**  
Toute reproduction, représentation, modification, distribution, exploitation ou utilisation du logiciel (code source, interfaces, bases de données, documentation et éléments associés), en tout ou en partie, sans autorisation écrite préalable du titulaire, est **strictement interdite** et peut faire l’objet de poursuites judiciaires.

### Références juridiques

La protection des droits s’appuie notamment sur :

- **Convention de Berne** (œuvres littéraires et artistiques)  
- **OMPI** (Organisation Mondiale de la Propriété Intellectuelle)  
- **Accord ADPIC/TRIPS** (OMC)  
- **Accord de Bangui (OAPI)** — applicable au Cameroun  
- **Loi camerounaise n° 2000/011 du 19 décembre 2000** relative au droit d’auteur et aux droits voisins  

La licence détaillée et les conditions d’utilisation sont définies dans le fichier **LICENCE** à la racine du projet.

---

**© RAYAN Durace Massoda. Tous droits réservés.**
