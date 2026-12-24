# LexCabinet — Gestion d'un cabinet d'avocats

**Laravel 13** (dernière version, PHP 8.4) · Blade · MySQL 8.4 · Docker.
L'image Docker télécharge automatiquement Laravel `^13.0` puis y applique le code du dossier `src/`.

```
Dockerfile                 image de l'application (PHP 8.4 + Apache + Laravel 13)
docker-compose.yml         pile complète sur UNE machine (db + app)
docker-compose.db.yml      SERVEUR BASE DE DONNÉES (machine 1)
docker-compose.app.yml     SERVEUR APPLICATIF (machine 2)
.env.example               variables à copier dans .env
docker/                    entrypoint + php.ini     scripts/backup.sh   sauvegardes
src/                       code LexCabinet (modèles, contrôleurs, vues Blade, traductions…)
```

## Déploiement sur deux serveurs (recommandé)

**Machine 1 – base de données** (ex. 192.168.1.10)
```bash
cp .env.example .env            # renseigner DB_DATABASE, DB_USERNAME, DB_PASSWORD, DB_ROOT_PASSWORD
docker compose -f docker-compose.db.yml up -d
```
Le port 3306 est publié sur toutes les interfaces ; **restreignez-le par pare-feu à l'IP du serveur applicatif**
(ex. `ufw allow from 192.168.1.20 to any port 3306`).

**Machine 2 – application** (ex. 192.168.1.20)
```bash
cp .env.example .env
# DB_HOST=192.168.1.10  (mêmes identifiants que ci-dessus)  APP_URL=http://192.168.1.20:8080
# ADMIN_EMAIL / ADMIN_PASSWORD = premier administrateur
docker compose -f docker-compose.app.yml up -d --build
```
Au démarrage, le conteneur attend la base, exécute les migrations et crée le premier administrateur.
L'application est accessible depuis tout le réseau : `http://<ip-serveur-app>:8080` (pas seulement localhost).
Pour un nom de domaine + HTTPS, placez un reverse-proxy (Nginx/Traefik/Caddy) devant le port 8080.

## Test rapide sur une seule machine
```bash
cp .env.example .env && sed -i 's/SEED_DEMO=false/SEED_DEMO=true/' .env
docker compose up -d --build        # http://localhost:8080
```
Comptes de démonstration (mot de passe `Password123`) : `admin@`, `associe@`, `avocat@`, `assistant@`, `stagiaire@`, `secretariat@`, `client@lexcabinet.test`.
Ne jamais activer `SEED_DEMO` en production.

## Tests
Suite PHPUnit (`src/tests/`) : génération du PDF de facture (accès par rôle, langues FR/AR/EN, feuille de style) et barre de recherche (résultats par rôle et par droits).
Les migrations étant écrites pour MySQL, les tests tournent sur une base MySQL jetable dédiée (`lexcabinet_test`), jamais sur la base réelle :
```bash
docker compose -f docker-compose.test.yml up --build --abort-on-container-exit --exit-code-from tests
```

## Exploitation
- Journaux / lien « mot de passe oublié » (si `MAIL_MAILER=log`) : `docker compose logs -f app`
- Mise à jour : `git pull && docker compose -f docker-compose.app.yml up -d --build` (les migrations sont rejouées).
- Sauvegardes : `./scripts/backup.sh db` (serveur DB) et `./scripts/backup.sh files` (documents, serveur app).
- Les documents sont dans le volume `app_storage`, la base dans `db_data` : à sauvegarder.

## Acteurs

Administrateur, **avocat associé** (copropriétaire du cabinet : toutes les permissions de l'avocat, plus la gestion des comptes, des rôles et des paramètres généraux), avocat, assistant juridique (permissions choisies par dossier), **stagiaire** (lecture seule, limité aux dossiers qui lui sont affectés), **secrétariat / accueil** (gère uniquement le calendrier des audiences et échéances de tout le cabinet, aucun accès aux dossiers ni aux clients), client.

Le cahier des charges révisé (`CahierDesCharges_revise.docx`, livré à part) documente ces acteurs et justifie leur ajout.

## Écrans et fonctionnalités
Tous les écrans de la maquette Figma (connexion, mot de passe oublié, tableaux de bord admin / avocat / client,
utilisateurs : liste, ajout, modification, détail, confirmation de désactivation ; clients, affaires, calendrier,
documents ; espace client : affaires, détail, audiences, documents, visionneuse, profil, modification du profil),
plus les écrans complémentaires dans le même style : formulaires client / affaire / audience-échéance / import de document,
fiche client, visionneuse de document du personnel, permissions de l'assistant, paramètres généraux, journal d'activité,
recherche globale, pages d'erreur (403, 404, 419, 429, 500, 503).
Multilingue FR / AR (RTL) / EN ; contrôle d'accès côté serveur par rôle et permissions ; documents stockés hors `public/`.
