# Plan de travail v2 — Admin, Dashboard CRUD, design Tailwind

Complète `PLAN_DE_TRAVAIL.md` (phases 0 à 8, terminées). Demande du 23/12/2026.

## Objectifs
1. Publier le projet sur GitHub (`Mohamedademm/symfony_meuble`). **Fait** (commit initial).
2. Compte administrateur `admin@gmail.com` + **dashboard admin** (`/admin`).
3. L'admin fait le **CRUD complet** : meubles (liste, ajout, modification, suppression) et catégories (idem).
4. Design **moderne et professionnel** avec **Tailwind CSS**, **palette claire et sombre** (bascule + mémorisation + préférence système).

## Phases
| Phase | Contenu | Contrôle |
|-------|---------|----------|
| A. Publication | `git init`, commit, push `main` | dépôt visible sur GitHub |
| B. Tailwind | Tailwind 3.4 (npm, sans binaire natif), `assets/app.css`, build vers `public/build/app.css` | build OK, CSS chargé |
| C. Palette | Variables CSS `--c-*` clair/sombre, classe `dark`, bascule sans flash (script en `<head>`) | contrastes AA vérifiés |
| D. Thème de formulaire | Thème Twig maison (labels, champs, erreurs) en Tailwind | formulaires stylés |
| E. Admin | `/admin` (statistiques, derniers meubles), `/admin/meubles`, `/admin/categories` : CRUD complet, tableau, confirmation + CSRF, refus de supprimer une catégorie non vide | tests fonctionnels |
| F. Compte admin | Commande `app:create-admin`, fixtures alignées, connexion → dashboard | connexion testée |
| G. Pages publiques | Refonte accueil, liste, fiche, catégories, connexion en Tailwind | revue visuelle clair + sombre |
| H. Qualité | PHPUnit (admin, CRUD catégories, protection), rendu navigateur, verdict, push final (après accord) | verdict écrit |

## Palette (jetons sémantiques)
| Jeton | Clair | Sombre |
|-------|-------|--------|
| fond | `#f8f6f2` | `#12100e` |
| surface | `#ffffff` | `#1c1917` |
| bordure | `#e7e2d9` | `#2e2a26` |
| texte | `#1c1917` | `#f5f5f4` |
| texte atténué | `#6b645d` | `#a8a29e` |
| primaire (terracotta) | `#b4552d` | `#e07a4f` |
| accent (sarcelle) | `#0f766e` | `#2dd4bf` |

## Sécurité et règles
- Le compte admin est créé par commande/fixtures (jamais de formulaire d'inscription public). Mot de passe haché ; `admin123` est un mot de passe de démonstration **faible** à changer avant toute mise en ligne.
- Accès `/admin/*` : `ROLE_ADMIN` via `access_control` (défense en profondeur avec `#[IsGranted]`).
- Pas de `make:crud` ; pas de nouveau push sans accord.
