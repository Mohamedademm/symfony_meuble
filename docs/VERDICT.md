# Verdict (phase 1 à 8, relecture par l'auteur — pas de relecteur indépendant)

**PASS conditionnel.**
- Prouvé : `doctrine:schema:validate` OK sur la base `ProjectDB` ; 6 tests PHPUnit verts (34 assertions) ; test mutation : suppression de `#[IsGranted]` sur `delete` → `MeubleFlowTest::testAnonymousCannotWrite` rouge, fichier restauré (cmp identique) ; pages 200 et redirection 302 vers /login pour un anonyme vérifiées par HTTP.
- Vérifié dans le navigateur le 23/12/2026 : navbar et liste (images CDN chargées), connexion admin, upload d'un vrai PNG (affiché sur la fiche), suppression (ligne en base à 0, fichier uploadé supprimé du disque).
- Non vérifié : tests mobile/responsive, exécution de `claude-security`/`code-review` indépendants.
- Améliorations suggérées : interdire la suppression d'une catégorie (action non demandée par la fiche, donc non ajoutée) ; CSRF explicite testé sur le login ; images Bootstrap en local plutôt que CDN pour usage hors ligne.

## Mise à jour v2 (23/12/2026) — admin, dashboard, Tailwind
- Prouvé : 12 tests verts (6 + 6 nouveaux : anonyme redirigé, simple utilisateur 403, dashboard, CRUD catégories, refus de supprimer une catégorie non vide, CRUD meubles avec CSRF) ; connexion `admin@gmail.com` → `/admin` vue dans le navigateur ; modes clair et sombre vus (accueil, dashboard, liste admin, formulaire).
- Non vérifié : rendu mobile, contrastes mesurés par outil (palette choisie pour AA, non mesurée), suppression/édition cliquées à la main dans le navigateur (couvertes par tests).
- Risque : `admin123` est faible ; ne pas déployer tel quel.

## Mise à jour v3 (23/12/2026) — mobile, contrastes, sécurité
- Prouvé : rendu mobile 375 px (liste publique et liste admin) sans débordement horizontal (scrollWidth = clientWidth) ; en-tête public corrigé (retour à la ligne propre). Contrastes WCAG calculés : tous les couples texte/fond ≥ 4,5 (clair et sombre) ; badge clair corrigé (4,25 → 6,27) en assombrissant l'accent ; lien actif corrigé (texte `ink`).
- Corrigé : déconnexion protégée par jeton CSRF (`logout_path()`), `APP_SECRET` désormais défini hors dépôt (`.env.local`) et documenté.
- Non fait / à savoir : pas d'en-têtes de sécurité HTTP ; relecture par moi-même uniquement, sans `claude-security`/`code-review` indépendants.

## Mise à jour v4 (25/12/2026) — limitation des tentatives de connexion
- Ajouté : `symfony/rate-limiter` + `login_throttling` (5 échecs / 15 min, par IP et identifiant), message dédié sur la page de connexion.
- Prouvé : `LoginThrottlingTest::testLockedAfterFiveFailedAttempts` (5 échecs puis le BON mot de passe est refusé) ; retrait du correctif → rouge, restauré (cmp identique) ; suite complète 13 tests verts.
- Non vérifié : comportement derrière un proxy (IP vue = celle du proxy) ; stockage = cache fichiers (suffisant en mono-serveur).

## Mise à jour v5 (25/12/2026) — correction du filtre (erreur 400)
- Cause : `getInt('category')` lève une erreur 400 quand le formulaire envoie `category=` (« Toutes les catégories »). Même risque pour `page=abc` ou des paramètres en tableau.
- Corrigé : lecture tolérante (`MeubleFilterTrait`) pour la liste publique, la liste admin et le pré-remplissage de catégorie.
- Prouvé : `FilterParamsTest` (8 cas) rouge avant (6 échecs, dont l'URL exacte du bug), vert après ; suite complète 21 tests verts ; URL du bug testée dans le navigateur (« banc » → 1 résultat).
