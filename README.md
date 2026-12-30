# Maison Dorée — Site Web Premium de Boulangerie Artisanale

Concept de site vitrine gastronomique haut de gamme avec catalogue interactif, système de commandes personnalisées, bouton WhatsApp configurable et interface d'administration sécurisée (PHP 8 + SQLite + GSAP).

> **Transparence** : Le nom **Maison Dorée**, le monogramme **MD**, les prix, les promotions, les coordonnées, le numéro WhatsApp et les deux commandes d'exemple pré-chargées sont des **données de démonstration personnalisables** depuis l'administration (`/admin/`).

## Démarrage rapide

### Option 1 — Via WAMP (Apache)
Le dossier est déjà placé dans `c:\wamp64\www\100 projets special formation Jonathan TIANDO\projet  1 - Copie (21)`.
Démarrez WAMP et ouvrez :
- Vitrine : `http://localhost/100%20projets%20special%20formation%20Jonathan%20TIANDO/projet%20%201%20-%20Copie%20(21)/`
- Administration : `http://localhost/100%20projets%20special%20formation%20Jonathan%20TIANDO/projet%20%201%20-%20Copie%20(21)/admin/`

### Option 2 — Serveur PHP intégré
```powershell
php -S 127.0.0.1:8080 -t "c:\wamp64\www\100 projets special formation Jonathan TIANDO\projet  1 - Copie (21)"
```
Puis ouvrez `http://127.0.0.1:8080/` et `http://127.0.0.1:8080/admin/`.

## Accès administration (démonstration)
- **URL** : `/admin/`
- **Identifiant** : `admin`
- **Mot de passe** : `Boulangerie2026!`

Changez ce mot de passe dès la mise en ligne dans l'onglet **Sécurité**.

## Personnalisation complète sans coder
Depuis l'onglet **Marque & Boutique** de l'administration, vous pouvez modifier en direct :
- Le nom de la marque, le monogramme du logo et la signature.
- La devise (`€`, `FCFA`, etc.) et le mode démonstration.
- Les textes du Hero et de la section *La Maison*.
- L'activation, le numéro et le message pré-rempli du bouton **WhatsApp**.
- L'adresse, le téléphone, l'e-mail, les horaires, les liens réseaux sociaux et les coordonnées GPS de la carte.

Depuis les autres onglets :
- **Produits** : ajout/édition/suppression, prix, prix promo, disponibilité, ingrédients/allergènes et téléversement d'images automatiquement converties en **WebP**.
- **Catégories** : gestion des univers produits et ordre d'affichage.
- **Promotions** : offres actives globales ou par catégorie (calculées automatiquement dans le catalogue et les commandes).
- **Commandes** : suivi des statuts (`Nouvelle`, `Confirmée`, `En préparation`, `Prête`, `Terminée`, `Annulée`), notes internes et raccourci WhatsApp client.

## Arborescence principale
- `index.php` — Vitrine publique (SSR + SEO + JSON-LD + 9 sections complètes).
- `admin/index.php` — Interface d'administration sécurisée.
- `api/public.php` — Catalogue JSON et enregistrement sécurisé des commandes (recalcul des prix côté serveur).
- `api/auth.php` — Authentification bcrypt, session sécurisée, CSRF et anti-bruteforce.
- `api/admin.php` — API CRUD protégée et upload WebP sécurisé.
- `includes/` — Configuration, SQLite PDO (`data/boulangerie.sqlite`), optimisation d'images.
- `assets/images/editorial/` et `assets/images/produits/` — Bibliothèque locale de 18 images `.webp` uniques.
- `docs/direction-artistique.md` — Phase 1 (identité, palette, typographies).
- `docs/maquettes.md` — Phase 3 (maquettes desktop/tablette/mobile).
