# Projet 8 — Meubles / Category (Symfony 7.4)

Polytech Sousse. Cahier des charges et plan : `docs/`.

## Installation
```
composer install
docker run -d --name meubles-db -e POSTGRES_USER=app -e POSTGRES_PASSWORD=meubles_dev -p 127.0.0.1:5436:5432 postgres:16-alpine
```
Créer `.env.local` : `DATABASE_URL="postgresql://app:meubles_dev@127.0.0.1:5436/ProjectDB?serverVersion=16&charset=utf8"`
```
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
php -S 127.0.0.1:8000 -t public
```
Compte administrateur : `admin@gmail.com` / `admin123` (démo locale, mot de passe faible : à changer avant toute mise en ligne). Création : `php bin/console app:create-admin EMAIL MOT_DE_PASSE`. Après connexion : dashboard `/admin` (CRUD meubles et catégories).

## Tests
Copier `.env.local` vers `.env.test.local`, puis :
`php bin/console doctrine:database:create --env=test`, `doctrine:migrations:migrate --env=test`, `php bin/phpunit`.

`make:crud` n'est pas utilisé : contrôleurs, formulaires et vues écrits à la main.

## Design (Tailwind CSS, mode clair/sombre)
`npm install` puis `npm run build` (le CSS compilé `public/build/app.css` est versionné ; `npm run watch` en développement). Palette : variables CSS dans `assets/app.css`, bascule clair/sombre mémorisée (`localStorage`), préférence système par défaut.

## Variables d'environnement
Dans `.env.local` : `DATABASE_URL` et `APP_SECRET` (valeur aléatoire : `php -r "echo bin2hex(random_bytes(16));"`). Ne jamais versionner `.env.local`.
