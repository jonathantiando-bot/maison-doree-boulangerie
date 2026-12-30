# Phase 1 — Concept de Marque, Identité Visuelle & Direction Artistique

> **Note de transparence** : Le nom **Maison Dorée**, le monogramme **MD**, les coordonnées, le numéro WhatsApp et les exemples de prix/commandes sont des **éléments de démonstration 100 % personnalisables** depuis l'interface d'administration (`/admin/`). Aucune information fictive n'est présentée comme une donnée réelle.

## 1. Concept de marque

- **Nom conceptuel** : **Maison Dorée** *(configurable)*
- **Signature** : *Boulangerie & Pâtisserie Artisanale au Levain* *(configurable)*
- **Positionnement** : Maison gastronomique artisanale célébrant la fermentation lente au levain naturel, les farines sélectionnées, le beurre AOP et la pâtisserie de saison.
- **Ton éditorial** : Chaleureux, exigeant, sensoriel et mesuré — vocabulaire du fournil (croûte ambrée, mie alvéolée, feuilletage inversé, pétrissage doux, four à sole).
- **Promesse digitale** : Offrir une expérience de marque élégante et immersive — loin des sites vitrines génériques — tout en rendant la découverte des produits, la pré-commande et le contact WhatsApp fluides et immédiats.

## 2. Identité visuelle & Logo

- **Logo original (SVG vectoriel minimaliste)** :
  - Forme extérieure : arche de four à sole en pierre (`rx` doux évoquant la voûte du four).
  - Motif central : épi de blé finement tracé en doré discret (`#B89352`) et/ou monogramme configurable (`MD`).
  - Déclinaisons : version brun chocolat sur fond ivoire (header, factures/confirmations) et version ivoire/doré sur fond brun chocolat (section savoir-faire, footer, écran d'administration).
  - Aucun logo ou signe distinctif d'une marque existante n'est utilisé.

## 3. Palette chromatique

| Rôle | Nom | Code Hex | Usage principal |
| --- | --- | --- | --- |
| Fond principal | Ivoire | `#FAF6F0` | Arrière-plan global, respiration visuelle |
| Fond secondaire | Crème douce | `#F4ECE0` | Alternance de sections, rubans, champs |
| Surface élevée | Blanc crème | `#FFFDF9` | Cartes produits, modales, panneau admin |
| Neutre structurel | Beige naturel | `#E7D8C3` | Bordures fines, filets éditoriaux, badges neutres |
| Neutre chaud | Sable blé | `#D4BEA0` | Séparateurs, accents discrets, survols |
| Texte principal / Dark | Brun chocolat | `#2A1B12` | Titres, section Savoir-faire, Footer |
| Texte courant | Cacao | `#4A3326` | Paragraphes, descriptions produits |
| Texte secondaire | Noisette | `#6B5141` | Métadonnées, légendes, horodatages |
| Accent précieux | Doré discret | `#B89352` / `#CFAF73` | Monogramme, filets, icônes fines, notes clés |
| Accent d'action | Terracotta | `#B85A3A` / `#96442A` | CTA principaux, badges promo, état actif |

### Accessibilité & Contrastes
- Brun chocolat (`#2A1B12`) sur Ivoire (`#FAF6F0`) : contraste **> 14:1** (WCAG AAA).
- Cacao (`#4A3326`) sur Ivoire (`#FAF6F0`) : contraste **> 9.5:1** (WCAG AAA).
- Ivoire (`#FAF6F0`) sur Terracotta (`#B85A3A`) : contraste **~4.7:1** (WCAG AA).
- Ivoire (`#FAF6F0`) sur Brun chocolat (`#2A1B12`) : contraste **> 14:1** (WCAG AAA).

## 4. Système typographique

- **Titres & Display** : `Cormorant Garamond` (Google Fonts — graisses 400, 500, 600, 700, romain & italique).
  - Hiérarchie fluide via `clamp()` :
    - H1 Hero : `clamp(2.8rem, 6vw, 5.4rem)`, interligne `1.04`, approche `-0.02em`.
    - H2 Section : `clamp(2.1rem, 4vw, 3.4rem)`, interligne `1.1`.
    - H3 Carte : `1.45rem – 1.7rem`.
- **Interface & Corps de texte** : `Plus Jakarta Sans` (Google Fonts — graisses 300, 400, 500, 600, 700).
  - Taille de base : `16px`, interligne `1.65`.
  - Chiffres tabulaires (`font-variant-numeric: tabular-nums`) pour tous les prix, totaux, quantités et références de commande.
  - Surtitres éditoriaux : `0.75rem`, capitales, espacement `+0.18em`, couleur terracotta ou doré discret.

## 5. Références artistiques & Direction photographique

- **Lumière** : Lumière naturelle matinale rasante, douce et dorée, sans flash dur ni ombres froides.
- **Matières de stylisme** : Lin naturel écru/beige, pierre travertin claire, chêne massif vieilli, céramique/grès artisanal mat, laiton brossé, touches terracotta subtiles.
- **Cadrage** : Compositions éditoriales épurées avec espace négatif respirant, faible profondeur de champ (`f/2.8`–`f/4`), mise en valeur des textures (cloques de croûte, alvéolage du levain, feuillets de croissant, brillance du glaçage).
- **Cohérence technique & transparence** : 18 visuels uniques optimisés localement en `.webp` (aucune image réutilisée entre deux produits distincts) : les visuels principaux *Hero* et *Intérieur boutique* proviennent de la génération IA locale du projet, et les photographies culinaires complémentaires sont des photos libres de droits (Openverse / Wikimedia Commons) téléchargées localement, recadrées, harmonisées dans une tonalité chaude et converties en WebP (traçabilité dans `assets/images/sources.json`). Tous les visuels sont remplaçables en un clic depuis l'administration.

## 6. Principe de mouvement (GSAP)

- Animations mesurées, fluides et naturelles (`power3.out`, durées `0.6s – 0.9s`) :
  - Entrée élégante du Hero au chargement.
  - Révélation progressive des sections et masquage doux des images au défilement (`ScrollTrigger`).
  - Micro-interactions discrètes sur les cartes produits (élévation légère + zoom photo `1.04`).
  - Respect strict de `@media (prefers-reduced-motion: reduce)`.
  - Visibilité garantie même sans chargement externe du CDN GSAP (fallback CSS/JS gracieux).
