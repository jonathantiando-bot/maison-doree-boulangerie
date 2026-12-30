# Phase 3 — Maquettes des Pages Principales & Architecture UI/UX

## 1. Système de grille responsive

| Format | Largeur | Colonnes | Gouttière | Marges latérales |
| --- | --- | --- | --- | --- |
| Desktop large | ≥ 1200 px | 12 colonnes | 28 px | `auto` (conteneur max `1320 px`) |
| Tablette | 768 px – 1199 px | 8 colonnes | 20 px | 32 px |
| Mobile | ≤ 767 px | 4 colonnes | 16 px | 18 px |

---

## 2. Maquette — Page Vitrine Complète (`index.php`)

### A. Navigation sticky
```text
+-------------------------------------------------------------------------+
| [Logo Arche + MD] Maison Dorée   La Maison  Catalogue  Savoir-faire     |
|                                  Galerie  Commander  Contact  [Panier]  |
+-------------------------------------------------------------------------+
```
- Sur mobile : logo + icône panier avec compteur + bouton menu hamburger (tiroir plein écran élégant).
- Au défilement : fond ivoire translucide + léger flou (`backdrop-filter`) + filet beige fin.

### B. Section 1 — Hero immersif + Ruban Promotions
```text
+-------------------------------------------------------------------------+
| [Photo plein écran hero-boulangerie.webp + dégradé sombre chaleureux]   |
|                                                                         |
|   ARTISANAT AU LEVAIN · FOURNIL DE DÉMONSTRATION                        |
|   Le goût du temps,                                                     |
|   façonné chaque matin.                                                 |
|   Sous-titre éditorial court et sensoriel...                            |
|                                                                         |
|   [ Découvrir le catalogue ]   [ Passer une commande ]                  |
|                                                                         |
|   (01 Fermentation lente · 02 Beurre AOP · 03 Fournées du jour)         |
+-------------------------------------------------------------------------+
| [Ruban dynamique Promotions actives — ex: -15% Petit-Déjeuner | -10%]   |
+-------------------------------------------------------------------------+
```

### C. Section 2 — Présentation de la marque (`La Maison`)
- **Desktop (12 col)** : 6 col texte éditorial + valeurs artisanales (3 piliers chiffrés/icônes) | 6 col composition photographique asymétrique (`boutique-interieur.webp` + vignette `petit-dejeuner-table.webp`).
- Mention discrète du mode démonstration si `is_demo_mode = 1`.

### D. Section 3 — Catégories de produits
- Grille `3 × 2` (desktop), `2 × 3` (tablette), `1 × 6` ou `2 × 3` compact (mobile) :
  - *Pains artisanaux*, *Baguettes*, *Viennoiseries*, *Pâtisseries*, *Gâteaux*, *Sandwichs*.
- Chaque carte affiche un visuel dédié, le nom, le nombre de créations et **filtre immédiatement le catalogue** en faisant défiler vers `#catalogue`.

### E. Section 4 — Catalogue interactif
```text
+-------------------------------------------------------------------------+
| [🔍 Rechercher un pain, une viennoiserie...]   [Disponibilité v] [Tri v]|
| (Tous) (Pains artisanaux) (Baguettes) (Viennoiseries) (Pâtisseries)...  |
+-------------------------------------------------------------------------+
| [ Carte Produit 1 ]    [ Carte Produit 2 ]    [ Carte Produit 3 ]       |
|  Photo 4:3 unique       Photo 4:3 unique       Photo 4:3 unique         |
|  Badge Dispo / Promo    Badge Dispo / Promo    Badge Sur commande       |
|  Catégorie · Poids      Catégorie · Poids      Catégorie · Poids        |
|  Nom Cormorant          Nom Cormorant          Nom Cormorant            |
|  Description courte     Description courte     Description courte       |
|  Prix tabulaire  [+ ]   Prix tabulaire  [+ ]   Prix tabulaire  [+ ]     |
+-------------------------------------------------------------------------+
```
- **Modale Fiche Produit** : photo plein format, catégorie, poids, disponibilité, prix (avec prix barré si promotion active), description complète, ingrédients & allergènes, sélecteur de quantité, bouton *Ajouter à ma commande* et bouton *Demander sur WhatsApp*.

### F. Section 5 — Savoir-faire et fabrication (Fond chocolat `#2A1B12`)
- Contraste immersif sombre : 2 grandes photographies (`savoir-faire-petrissage.webp` et `savoir-faire-four.webp`) + frise chronologique verticale/grille en 4 temps :
  1. *01 — Sélection des farines & levain naturel*
  2. *02 — Pétrissage doux & hydratation maîtrisée*
  3. *03 — Fermentation lente à froid (24h à 48h)*
  4. *04 — Cuisson sur sole de pierre à la buée*

### G. Section 6 — Galerie photographique éditoriale + Lightbox
- Filtres : *Tout*, *Boutique*, *Atelier*, *Créations*, *Petit-déjeuner*.
- Grille éditoriale rythmée (format masonry/bento propre sur 12 colonnes).
- Clic sur une photo → **Lightbox plein écran** avec légende, compteur `X / N`, navigation flèches clavier/souris et fermeture `Échap`.

### H. Section 7 — Commandes personnalisées
- **Colonne gauche (7 col)** : Formulaire complet :
  - Nom du client *
  - Téléphone *
  - Date souhaitée * (`min = aujourd'hui`)
  - Sélecteur dynamique de produits (liste des lignes ajoutées avec `+ / - / supprimer`, plus bouton *Ajouter un produit*)
  - Instructions complémentaires (horaire souhaité, message sur gâteau, allergie…)
  - Bouton principal *Envoyer ma demande de commande*
- **Colonne droite (5 col)** : Carte récapitulative sticky (panier synchronisé en temps réel avec `localStorage`, sous-total estimé, remises promotions éventuelles, mention transparence paiement en boutique, raccourci WhatsApp pré-rempli avec la liste des produits).
- Après soumission : panneau de confirmation avec **référence unique `CMD-YYYYMMDD-XXX`**, total confirmé côté serveur, et bouton d'envoi direct du récapitulatif sur WhatsApp.

### I. Section 8 — Contact & Localisation
- **Colonne gauche (5 col)** : Adresse (bouton *Copier l'adresse*), téléphone, e-mail, horaires détaillés, bouton WhatsApp direct, badge de transparence si coordonnées d'exemple.
- **Colonne droite (7 col)** : Carte interactive OpenStreetMap embarquée centrée sur `map_lat` / `map_lng` configurables.

### J. Section 9 — Footer complet + Bouton WhatsApp flottant
- Fond brun chocolat `#2A1B12`, texte ivoire/doré.
- 4 colonnes : Identité & slogan + note démo, Navigation rapide, Catégories cliquables, Coordonnées & accès `/admin/`.
- Bas de footer : Mention droits d'auteur, lien **Mentions légales & Confidentialité** (modale fonctionnelle), bouton **Retour en haut**.
- **Bouton WhatsApp flottant** en bas à droite (masqué si `whatsapp_enabled = 0`).

---

## 3. Maquette — Interface d'Administration (`/admin/index.php`)

### A. Écran de connexion
- Centré sur fond ivoire/crème avec carte épurée brun chocolat/doré, logo **Maison Dorée**, champs Identifiant & Mot de passe, message d'erreur clair, protection anti-bruteforce, note d'accès de démonstration affichée uniquement tant que `is_demo_mode = 1`.

### B. Espace de gestion (Sidebar fixe à gauche + contenu à droite)
```text
+-------------------+-----------------------------------------------------+
| [Logo MD] Admin   |  En-tête page + [Voir le site] [Actualiser]         |
|                   +-----------------------------------------------------+
| • Tableau de bord |  [KPI Commandes] [KPI Produits] [KPI Promos] [CA]   |
| • Commandes (N)   +-----------------------------------------------------+
| • Produits        |  Tableau / Grille d'édition avec recherche & CRUD   |
| • Catégories      |  (Actions : Modifier, Dupliquer/Activer, Supprimer) |
| • Promotions      |                                                     |
| • Marque & Bout.  |  Modales d'édition + Upload image WebP + Aperçu     |
| • Sécurité        |                                                     |
|                   |                                                     |
| [Déconnexion]     |                                                     |
+-------------------+-----------------------------------------------------+
```
- Responsive : sur mobile/tablette, la sidebar se replie en menu tiroir accessible depuis la barre supérieure.
- Notifications toast en bas à droite pour chaque enregistrement, suppression ou erreur de validation.
