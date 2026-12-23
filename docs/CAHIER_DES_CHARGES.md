# Cahier des charges — Projet 8 « Meubles / Category »

Polytech Sousse — Symfony 7.* — Fiche « Liste des Projets Symfony » (CHOUCHANE M.H)
Version 1.0 — 22/12/2026

## 1. Contexte et objectif

Application web de gestion d'un catalogue de meubles classés par catégories.
Une **Category** contient plusieurs **Meuble** (relation 1 → *). L'application
permet de lister, consulter, ajouter, modifier et supprimer des meubles, et
d'ajouter et consulter des catégories.

## 2. Exigences imposées par la fiche (non négociables)

| # | Exigence | Traitement |
|---|----------|------------|
| E1 | Symfony version 7.* | Symfony 7.4 (LTS) |
| E2 | Base nommée `ProjectDB`, créée via `.env` | `DATABASE_URL` → `ProjectDB`, `doctrine:database:create` |
| E3 | Bibliothèques manquantes installées (commandes du classroom) | orm-pack, twig-pack, form, validator, security-bundle, asset, mime, maker-bundle (dev) |
| E4 | `base.html.twig` commune (fond, police, style H1) + navbar avec un menu par module (Catégories, Meubles) | Bootstrap 5, navbar `bg-info` avec boutons « Gestion Catégories » / « Gestion Meubles » |
| E5 | Champ « Upload image » de type String dans une entité | `Meuble.image` (string), upload fichier → nom stocké ; URL (CDN) acceptée aussi |
| E6 | **Interdit : la commande `make:crud`** (sanction) | Contrôleurs, formulaires et vues écrits à la main ; `make:crud` jamais utilisé |
| E7 | Authentification = 2 points de bonus | Connexion / déconnexion, rôle `ROLE_ADMIN` pour écrire |
| E8 | Entités et actions du projet 8 | voir §3 et §4 |

## 3. Modèle de données

**Category** : `id`, `nomCategory` (string 100, obligatoire, unique).
**Meuble** : `id`, `nomM` (string 150, obligatoire), `prix` (float > 0), `sinceAt` (date, `since_At`),
`image` (string, nullable : nom de fichier uploadé ou URL), `description` (text, nullable),
`category` (ManyToOne → Category, obligatoire).
Relation : une Category a plusieurs Meubles ; suppression d'une catégorie non vide **refusée** avec message.
**User** (bonus auth) : `id`, `email` (unique), `roles`, `password` (haché).

## 4. Fonctionnalités

### 4.1 Imposées (actions nommées dans la fiche)
- **Meuble** : `editAll()` (modification de tous les champs), `add`, `delete`.
- **Category** : `add` (Ajouter), `show`.

### 4.2 Complémentaires nécessaires à l'usage
- Meuble : `index` (liste), `show` (détail). Category : `index` (liste) ; `show` affiche les meubles de la catégorie.
- Accueil avec statistiques (nombre de catégories, de meubles, prix moyen).

### 4.3 Améliorations (valeur ajoutée sur la fiche)
1. Recherche par nom, filtre par catégorie, tri par prix / date, pagination (QueryBuilder maison, sans bundle externe).
2. Upload sécurisé : types jpeg/png/webp, taille max 2 Mo, nom aléatoire, suppression de l'ancienne image au remplacement.
3. Messages flash (succès / erreur) et confirmation avant suppression (formulaire POST + jeton CSRF).
4. Validation côté serveur (contraintes Symfony) avec messages en français.
5. Jeu de données de démonstration (fixtures) : 5 catégories, ~20 meubles, 1 compte admin de test.
6. Interface responsive, accessible (labels, contrastes, `aria-live` sur les messages), image de repli si absente.
7. Tests automatisés (PHPUnit) : entités, contrôleurs (accès, création, validation, suppression).

## 5. Authentification et sécurité (bonus)
- Pages publiques : accueil, listes, détails. Actions d'écriture (add / editAll / delete) réservées à `ROLE_ADMIN`.
- Mots de passe hachés (`auto`), CSRF sur tous les formulaires et suppressions, requêtes Doctrine paramétrées, échappement Twig.
- Aucun secret dans le dépôt : `.env.local` ignoré par git ; mot de passe admin de démo documenté comme fictif.

## 6. Exigences non fonctionnelles
- PHP ≥ 8.2, Symfony 7.4, Doctrine ORM + migrations, PostgreSQL (conteneur Docker local dédié, nom de base `ProjectDB`).
- Code lisible, PSR-12, contrôleurs fins ; une seule responsabilité par fichier.
- Livrable : dépôt + `README` (installation en 5 commandes) + ce cahier + le plan de travail.

## 7. Critères d'acceptation
1. `php bin/console doctrine:schema:validate` → OK ; la base s'appelle `ProjectDB`.
2. Navbar présente sur toutes les pages via `base.html.twig`.
3. Ajouter / modifier / supprimer un meuble fonctionne ; l'image uploadée s'affiche.
4. Ajouter et afficher une catégorie fonctionne ; elle liste ses meubles.
5. Un visiteur non connecté ne peut pas écrire (redirection vers la connexion) ; un admin le peut.
6. Aucune trace de `make:crud` dans l'historique du projet ; tests verts.

## 8. Hors périmètre
Paiement, panier, gestion de stock, multi-langue, API publique.

## 9. Hypothèses à valider
- « editAll() » est interprété comme l'action de modification complète d'un meuble (tous les champs).
- « image description (text) » lu comme deux champs distincts : `image` (string) et `description` (text).
- Le nom exact de la table de catégories : `category` ; de meubles : `meuble`.
