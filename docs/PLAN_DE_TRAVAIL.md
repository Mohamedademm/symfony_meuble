# Plan de travail — Projet 8 « Meubles / Category »

Référence : `CAHIER_DES_CHARGES.md`. Chaque phase se termine par un point de contrôle (✔).

| Phase | Contenu | Livrable | Contrôle |
|-------|---------|----------|----------|
| 0. Cadrage | Lecture de la fiche, cahier des charges, plan | `docs/` | Revue de l'utilisateur |
| 1. Socle | Symfony 7.4, bibliothèques, `.env` → `ProjectDB`, conteneur PostgreSQL (port 5436), création base | projet qui démarre | `doctrine:database:create` OK |
| 2. Modèle | Entités Category, Meuble, User ; migration | `src/Entity`, `migrations/` | `doctrine:schema:validate` |
| 3. Interface commune | `base.html.twig` (Bootstrap 5, navbar, style H1, flash) | gabarit | navbar sur chaque page |
| 4. Catégories | Contrôleur manuel : index, add, show | pages + formulaire | test manuel + test fonctionnel |
| 5. Meubles | index (recherche/filtre/tri/pagination), show, add, editAll, delete, upload image | pages + `ImageUploader` | test manuel + tests |
| 6. Authentification (bonus) | User, login/logout, rôles, contrôle d'accès | `security.yaml`, login | écriture refusée aux anonymes |
| 7. Données de démo | Fixtures (catégories, meubles, admin) | `DataFixtures` | chargement OK |
| 8. Qualité | Tests PHPUnit, relecture sécurité, README | tests verts, README | verdict écrit PASS/FAIL |

## Règles
- Pas de `make:crud` (sanction) : `make:entity` et `make:migration` autorisés ; contrôleurs et formulaires rédigés à la main.
- Pas de commit sans demande explicite ; aucun secret versionné.
- Ordre : 1 → 2 → 3 → (4 ∥ 5) → 6 → 7 → 8.

## Risques
| Risque | Parade |
|--------|--------|
| Réseau lent, téléchargements Composer interrompus | Composer relancé, cache réutilisé, téléchargements en série |
| Conflit de port avec les autres bases Docker | Port dédié 5436 |
| Interprétation de « editAll() » | Hypothèse notée au cahier, à confirmer avec l'enseignant |
