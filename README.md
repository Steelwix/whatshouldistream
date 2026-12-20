# WhatShouldIStream

Application Symfony qui compare les catégories Twitch et aide les créateurs à trouver des jeux avec une audience potentielle intéressante.

## Déploiement sur le serveur

Cette procédure décrit le déploiement actuel : Docker Compose pour PHP, Nginx, MariaDB et Redis ; Apache sur l’hôte reçoit le trafic public et le transmet au Nginx Docker sur `127.0.0.1:8081`.

### 1. Prérequis

- Docker Engine et le plugin Docker Compose.
- Apache avec les modules `proxy`, `proxy_http`, `rewrite` et `ssl`.
- Un domaine dont le DNS A pointe vers l’IP publique du serveur. Ajouter un enregistrement AAAA uniquement si IPv6 est configuré sur le serveur.
- Les identifiants Twitch et les paramètres SMTP de production.

Vérifier le DNS avant de demander le certificat :

```bash
dig +short whatshouldistream.org
```

Le résultat doit être l’IP publique du serveur.

### 2. Cloner le projet

```bash
cd /var/www
git clone <URL_DU_DEPOT> whatshouldistream
cd /var/www/whatshouldistream
```

Garder les fichiers de production locaux au serveur : `env.local` et `compose.prod.yaml` ne doivent pas être commités.

```bash
git check-ignore -v env.local compose.prod.yaml
```

Si `env.local` n’est pas ignoré, l’ajouter à `.git/info/exclude` sur le serveur :

```bash
echo 'env.local' >> .git/info/exclude
```

### 3. Créer la configuration secrète

```bash
nano env.local
```

Exemple de structure — remplacer les valeurs d’exemple, ne pas utiliser ces placeholders :

```dotenv
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=REMPLACER_PAR_UN_SECRET_ALEATOIRE
DATABASE_URL="mysql://whatshouldistream:REMPLACER_PAR_LE_MEME_MOT_DE_PASSE@database:3306/whatshouldistream?serverVersion=11.0.0-MariaDB&charset=utf8mb4"
DEFAULT_URI=https://whatshouldistream.org
MAILER_DSN=REMPLACER_PAR_LE_DSN_SMTP_DE_PRODUCTION
TWITCH_CLIENT=REMPLACER_PAR_LE_CLIENT_ID_TWITCH
TWITCH_SECRET=REMPLACER_PAR_LE_SECRET_TWITCH
TWITCH_REDIRECT_URI=https://whatshouldistream.org/twitch/callback
```

Générer une valeur pour `APP_SECRET` :

```bash
openssl rand -hex 32
```

Le mot de passe présent dans `DATABASE_URL` doit être identique à `MARIADB_PASSWORD` dans `compose.prod.yaml`. Si le mot de passe contient des caractères réservés aux URL, les encoder dans `DATABASE_URL`.

`TWITCH_REDIRECT_URI` doit correspondre exactement à l’URL de callback déclarée dans la console Twitch. En local, utiliser `http://localhost:8080/twitch/callback` ; en production, utiliser `https://whatshouldistream.org/twitch/callback`.

Protéger le fichier :

```bash
chmod 600 env.local
```

### 4. Créer `compose.prod.yaml`

Ce fichier est spécifique au serveur et reste ignoré par Git. Il doit contenir les services `php`, `nginx`, `database` et `redis` :

- `php` charge `env.local` avec `env_file: - env.local`, et définit aussi `APP_ENV: prod` ainsi que `APP_DEBUG: "0"` dans `environment`.
- `nginx` publie `127.0.0.1:8081:80` et monte le projet en lecture seule.
- `php` monte le projet dans `/var/www/html` et attend que MariaDB soit healthy.
- `database` utilise l’image `mariadb:11`, le volume `database_data` et les valeurs `MARIADB_DATABASE`, `MARIADB_USER`, `MARIADB_PASSWORD`, `MARIADB_ROOT_PASSWORD`.
- Ne pas publier le port MariaDB sur l’hôte. Ne pas ajouter les services Node ou Mailpit à la production.

Exemple de fichier complet. Remplacer les deux mots de passe MariaDB par des secrets privés et mettre le même mot de passe utilisateur dans `DATABASE_URL` :

```yaml
services:
  php:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
    env_file:
      - env.local
    environment:
      APP_ENV: prod
      APP_DEBUG: "0"
    volumes:
      - ./:/var/www/html
    depends_on:
      database:
        condition: service_healthy
    networks:
      - whatshouldistream

  nginx:
    image: nginx:alpine
    ports:
      - "127.0.0.1:8081:80"
    volumes:
      - ./:/var/www/html:ro
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - php
    networks:
      - whatshouldistream

  database:
    image: mariadb:11
    environment:
      MARIADB_DATABASE: whatshouldistream
      MARIADB_USER: whatshouldistream
      MARIADB_PASSWORD: REMPLACER_PAR_UN_SECRET_PRIVE
      MARIADB_ROOT_PASSWORD: REMPLACER_PAR_UN_AUTRE_SECRET_PRIVE
    volumes:
      - database_data:/var/lib/mysql
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      interval: 5s
      timeout: 5s
      retries: 10
    networks:
      - whatshouldistream

  redis:
    image: redis:alpine
    networks:
      - whatshouldistream

volumes:
  database_data:

networks:
  whatshouldistream:
```

Valider la syntaxe avant de démarrer :

```bash
docker compose -f compose.prod.yaml config
```

### 5. Installer les dépendances et démarrer les conteneurs

```bash
# Construire l’image PHP et démarrer PHP, MariaDB, Redis et Nginx.
docker compose -f compose.prod.yaml up -d --build

# Vérifier l’état des conteneurs.
docker compose -f compose.prod.yaml ps

# Vérifier la réponse locale de Nginx Docker.
curl -I http://127.0.0.1:8081

# Installer uniquement les dépendances PHP nécessaires en production.
docker compose -f compose.prod.yaml exec php composer install --no-dev --optimize-autoloader
```

`APP_ENV=prod` et `APP_DEBUG=0` doivent être définis avant Composer : le bundle Web Profiler est une dépendance de développement et n’est pas installé avec `--no-dev`.

### 6. Préparer les droits et la base

```bash
# Préparer les répertoires Symfony et autoriser PHP-FPM à écrire dans var/.
docker compose -f compose.prod.yaml exec -u root php sh -c 'mkdir -p var/cache var/log && chown -R www-data:www-data var && chmod -R ug+rwX var'

# Créer ou mettre à jour le schéma de production.
docker compose -f compose.prod.yaml exec php php bin/console doctrine:migrations:migrate --no-interaction
```

Ne jamais utiliser `docker compose down -v` pour un redémarrage : l’option `-v` supprime le volume de base de données.

### 7. Compiler les assets front-end

Faire cette étape après `composer install`, car Encore utilise les assets UX présents dans `vendor/` :

```bash
# Installer les dépendances npm et générer les fichiers optimisés de production.
docker compose run --rm --no-deps node sh -c 'npm ci && npm run build'
```

Vérifier que le manifeste a été créé :

```bash
test -f public/build/entrypoints.json && echo "Assets compilés"
```

### 8. Configurer Apache en HTTP

Apache occupe les ports publics `80` et `443`. Nginx Docker reste exposé uniquement en local sur le port `8081`.

Activer les modules requis :

```bash
a2enmod proxy proxy_http rewrite ssl
```

Créer `/etc/apache2/sites-available/whatshouldistream.conf` :

```apache
<VirtualHost *:80>
    ServerName whatshouldistream.org

    ProxyPreserveHost On
    ProxyRequests Off
    ProxyPass / http://127.0.0.1:8081/
    ProxyPassReverse / http://127.0.0.1:8081/

    ErrorLog /var/www/whatshouldistream/var/log/whatshouldistream_error.log
    CustomLog /var/www/whatshouldistream/var/log/whatshouldistream_access.log combined

    RewriteEngine On
    RewriteCond %{HTTP_HOST} !^whatshouldistream\.org$ [NC]
    RewriteRule ^ - [F,L]
</VirtualHost>
```

Créer le dossier de logs, activer le site et vérifier Apache :

```bash
mkdir -p /var/www/whatshouldistream/var/log
a2ensite whatshouldistream.conf
apachectl configtest && systemctl reload apache2
```

### 9. Obtenir et activer HTTPS

Une fois le DNS propagé et le VirtualHost HTTP actif :

```bash
certbot --apache -d whatshouldistream.org
```

Certbot crée le certificat et le VirtualHost SSL. Dans `/etc/apache2/sites-available/whatshouldistream-le-ssl.conf`, vérifier que le VirtualHost `*:443` transmet aussi les requêtes à `http://127.0.0.1:8081/` :

```apache
ProxyPreserveHost On
ProxyRequests Off
ProxyPass / http://127.0.0.1:8081/
ProxyPassReverse / http://127.0.0.1:8081/
```

Conserver les chemins de certificat créés par Certbot (`/etc/letsencrypt/live/whatshouldistream.org/`). Puis activer le site SSL et recharger Apache :

```bash
a2ensite whatshouldistream-le-ssl.conf
apachectl configtest && systemctl reload apache2
```

Vérifier le site :

```bash
curl -I https://whatshouldistream.org
```

### 10. Mettre à jour le site

Depuis le dossier du projet sur le serveur :

```bash
# Récupérer la version publiée.
git pull

# Recréer/démarrer les conteneurs avec les images actuelles.
docker compose -f compose.prod.yaml up -d --build

# Mettre à jour les dépendances PHP et le cache de production.
docker compose -f compose.prod.yaml exec php composer install --no-dev --optimize-autoloader

# Appliquer les migrations ajoutées par la mise à jour.
docker compose -f compose.prod.yaml exec php php bin/console doctrine:migrations:migrate --no-interaction

# Recompiler les fichiers CSS/JS.
docker compose run --rm --no-deps node sh -c 'npm ci && npm run build'

# Vérifier l’état final.
docker compose -f compose.prod.yaml ps
curl -I https://whatshouldistream.org
```

Si une commande échoue, consulter les logs concernés :

```bash
docker compose -f compose.prod.yaml logs --tail=100 php nginx database
```
