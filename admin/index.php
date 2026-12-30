<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';

sendSecurityHeaders();
$pdo = getDb();
$settings = getAllSettings($pdo);
$brandName = $settings['brand_name'] ?? 'Maison Dorée';
$brandMonogram = $settings['brand_monogram'] ?? 'MD';
$isDemoMode = ($settings['is_demo_mode'] ?? '1') === '1';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Administration — <?= e($brandName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=1.0">
</head>
<body>
    <!-- ÉCRAN DE CONNEXION -->
    <section class="login-screen" id="login-screen">
        <div class="login-card">
            <div class="login-brand">
                <span class="admin-monogram"><?= e($brandMonogram) ?></span>
                <div>
                    <h1><?= e($brandName) ?></h1>
                    <p>Espace d'administration sécurisé</p>
                </div>
            </div>

            <form id="login-form" novalidate>
                <div class="field">
                    <label for="login-username">Identifiant</label>
                    <input type="text" id="login-username" name="username" required autocomplete="username" placeholder="admin">
                </div>
                <div class="field">
                    <label for="login-password">Mot de passe</label>
                    <input type="password" id="login-password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </div>
                <div class="alert alert-error" id="login-error" hidden></div>
                <button type="submit" class="btn btn-primary btn-block" id="btn-login-submit">Se connecter</button>
            </form>

            <?php if ($isDemoMode): ?>
                <div class="login-demo-hint">
                    <strong>Accès démonstration :</strong> identifiant <code>admin</code> / mot de passe <code>Boulangerie2026!</code> — Pensez à le modifier dans l'onglet <em>Sécurité</em>.
                </div>
            <?php endif; ?>

            <a href="../" class="login-back-link">← Retour au site vitrine</a>
        </div>
    </section>

    <!-- APPLICATION ADMIN -->
    <div class="admin-app" id="admin-app" hidden>
        <aside class="sidebar" id="admin-sidebar">
            <div class="sidebar-top">
                <div class="sidebar-brand">
                    <span class="admin-monogram" id="sb-monogram"><?= e($brandMonogram) ?></span>
                    <div>
                        <strong id="sb-brand-name"><?= e($brandName) ?></strong>
                        <span>Gestion Boutique</span>
                    </div>
                </div>
                <button type="button" class="sidebar-close" id="btn-sidebar-close" aria-label="Fermer le menu">&times;</button>
            </div>

            <nav class="sidebar-nav" aria-label="Navigation administration">
                <button type="button" class="nav-item is-active" data-tab="dashboard">Tableau de bord</button>
                <button type="button" class="nav-item" data-tab="orders">Commandes <span class="nav-badge" id="badge-new-orders">0</span></button>
                <button type="button" class="nav-item" data-tab="products">Produits</button>
                <button type="button" class="nav-item" data-tab="categories">Catégories</button>
                <button type="button" class="nav-item" data-tab="promotions">Promotions</button>
                <button type="button" class="nav-item" data-tab="settings">Marque &amp; Boutique</button>
                <button type="button" class="nav-item" data-tab="security">Sécurité</button>
            </nav>

            <div class="sidebar-bottom">
                <a href="../" target="_blank" rel="noopener" class="btn btn-outline-light btn-sm btn-block">Voir le site ↗</a>
                <button type="button" class="btn btn-ghost-light btn-sm btn-block" id="btn-logout">Déconnexion</button>
            </div>
        </aside>

        <div class="admin-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="topbar-menu-btn" id="btn-sidebar-open" aria-label="Ouvrir le menu">☰</button>
                    <h2 id="page-title">Tableau de bord</h2>
                </div>
                <div class="topbar-right">
                    <span class="user-pill" id="admin-user-pill">Administrateur</span>
                    <button type="button" class="btn btn-outline-dark btn-sm" id="btn-refresh">Actualiser</button>
                </div>
            </header>

            <main class="admin-content">
                <!-- TAB: DASHBOARD -->
                <section class="tab-panel is-active" id="tab-dashboard">
                    <div class="kpi-grid">
                        <div class="kpi-card">
                            <span class="kpi-label">Commandes totales</span>
                            <strong class="kpi-val" id="kpi-orders-total">0</strong>
                            <span class="kpi-sub"><span id="kpi-orders-new">0</span> nouvelle(s) à traiter</span>
                        </div>
                        <div class="kpi-card">
                            <span class="kpi-label">Montant estimé cumulé</span>
                            <strong class="kpi-val" id="kpi-revenue">0 €</strong>
                            <span class="kpi-sub">Hors commandes annulées</span>
                        </div>
                        <div class="kpi-card">
                            <span class="kpi-label">Produits actifs</span>
                            <strong class="kpi-val" id="kpi-products-active">0</strong>
                            <span class="kpi-sub"><span id="kpi-categories-total">0</span> catégories</span>
                        </div>
                        <div class="kpi-card">
                            <span class="kpi-label">Promotions actives</span>
                            <strong class="kpi-val" id="kpi-promos-active">0</strong>
                            <span class="kpi-sub">Appliquées au catalogue</span>
                        </div>
                    </div>

                    <div class="panel-card">
                        <div class="panel-head">
                            <h3>Commandes récentes</h3>
                            <button type="button" class="btn btn-outline-dark btn-sm" data-goto-tab="orders">Gérer toutes les commandes</button>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Référence</th>
                                        <th>Client</th>
                                        <th>Date souhaitée</th>
                                        <th>Total estimé</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody id="dashboard-orders-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- TAB: ORDERS -->
                <section class="tab-panel" id="tab-orders">
                    <div class="panel-card">
                        <div class="panel-head">
                            <h3>Gestion des commandes</h3>
                            <div class="head-controls">
                                <select id="orders-status-filter" aria-label="Filtrer par statut">
                                    <option value="all">Tous les statuts</option>
                                    <option value="new">Nouvelle</option>
                                    <option value="confirmed">Confirmée</option>
                                    <option value="preparing">En préparation</option>
                                    <option value="ready">Prête</option>
                                    <option value="completed">Retirée / Terminée</option>
                                    <option value="cancelled">Annulée</option>
                                </select>
                            </div>
                        </div>
                        <div id="orders-list" class="orders-cards-grid"></div>
                    </div>
                </section>

                <!-- TAB: PRODUCTS -->
                <section class="tab-panel" id="tab-products">
                    <div class="panel-card">
                        <div class="panel-head">
                            <h3>Produits du catalogue</h3>
                            <button type="button" class="btn btn-primary btn-sm" id="btn-add-product">+ Nouveau produit</button>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Visuel</th>
                                        <th>Produit</th>
                                        <th>Catégorie</th>
                                        <th>Prix</th>
                                        <th>Disponibilité</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="products-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- TAB: CATEGORIES -->
                <section class="tab-panel" id="tab-categories">
                    <div class="panel-card">
                        <div class="panel-head">
                            <h3>Catégories de produits</h3>
                            <button type="button" class="btn btn-primary btn-sm" id="btn-add-category">+ Nouvelle catégorie</button>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Ordre</th>
                                        <th>Catégorie</th>
                                        <th>Produits liés</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="categories-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- TAB: PROMOTIONS -->
                <section class="tab-panel" id="tab-promotions">
                    <div class="panel-card">
                        <div class="panel-head">
                            <h3>Promotions &amp; offres</h3>
                            <button type="button" class="btn btn-primary btn-sm" id="btn-add-promo">+ Nouvelle promotion</button>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Badge</th>
                                        <th>Titre</th>
                                        <th>Catégorie ciblée</th>
                                        <th>Remise</th>
                                        <th>Période</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="promotions-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- TAB: SETTINGS -->
                <section class="tab-panel" id="tab-settings">
                    <form class="panel-card" id="settings-form">
                        <div class="panel-head">
                            <h3>Identité de marque, coordonnées &amp; WhatsApp</h3>
                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer les modifications</button>
                        </div>
                        <div class="settings-grid">
                            <div class="field"><label>Nom de la marque</label><input name="brand_name" required></div>
                            <div class="field"><label>Monogramme du logo (2 lettres)</label><input name="brand_monogram" maxlength="3"></div>
                            <div class="field field-wide"><label>Signature / Sous-titre</label><input name="brand_tagline"></div>
                            <div class="field"><label>Symbole devise</label><input name="currency_symbol" maxlength="6" placeholder="€ ou FCFA"></div>
                            <div class="field field-checkbox">
                                <label><input type="checkbox" name="is_demo_mode"> Afficher le bandeau « Mode démonstration »</label>
                            </div>
                            <div class="field field-wide"><label>Surtitre Hero</label><input name="hero_kicker"></div>
                            <div class="field field-wide"><label>Titre principal Hero</label><input name="hero_title"></div>
                            <div class="field field-wide"><label>Sous-titre Hero</label><textarea name="hero_subtitle" rows="2"></textarea></div>
                            <div class="field field-wide"><label>Titre section « La Maison »</label><input name="brand_story_title"></div>
                            <div class="field field-wide"><label>Histoire de la marque</label><textarea name="brand_story" rows="3"></textarea></div>
                            <div class="field field-wide"><label>Délai recommandé pour commandes personnalisées</label><input name="custom_order_lead_time"></div>

                            <div class="field-divider field-wide"><h4>Bouton WhatsApp configurable</h4></div>
                            <div class="field field-checkbox">
                                <label><input type="checkbox" name="whatsapp_enabled"> Activer le bouton WhatsApp sur le site</label>
                            </div>
                            <div class="field"><label>Numéro WhatsApp (indicatif sans +)</label><input name="whatsapp_number" placeholder="33600000000"></div>
                            <div class="field field-wide"><label>Message WhatsApp pré-rempli</label><textarea name="whatsapp_message" rows="2"></textarea></div>

                            <div class="field-divider field-wide"><h4>Coordonnées &amp; localisation</h4></div>
                            <div class="field"><label>Téléphone affiché</label><input name="phone"></div>
                            <div class="field"><label>E-mail de contact</label><input type="email" name="email"></div>
                            <div class="field"><label>Adresse</label><input name="address"></div>
                            <div class="field"><label>Ville / Pays</label><input name="city"></div>
                            <div class="field field-wide"><label>Horaires d'ouverture (1 ligne par plage)</label><textarea name="opening_hours" rows="3"></textarea></div>
                            <div class="field"><label>Latitude carte (ex. 48.8566)</label><input name="map_lat"></div>
                            <div class="field"><label>Longitude carte (ex. 2.3522)</label><input name="map_lng"></div>
                            <div class="field"><label>URL Instagram (optionnel)</label><input name="instagram_url" placeholder="https://instagram.com/..."></div>
                            <div class="field"><label>URL Facebook (optionnel)</label><input name="facebook_url" placeholder="https://facebook.com/..."></div>
                        </div>
                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary">Enregistrer tous les paramètres</button>
                        </div>
                    </form>
                </section>

                <!-- TAB: SECURITY -->
                <section class="tab-panel" id="tab-security">
                    <form class="panel-card panel-narrow" id="password-form">
                        <h3>Changer le mot de passe administrateur</h3>
                        <p class="muted">Recommandé dès la mise en ligne ou après personnalisation du site.</p>
                        <div class="field"><label>Mot de passe actuel</label><input type="password" name="current_password" required></div>
                        <div class="field"><label>Nouveau mot de passe (min. 8 caractères)</label><input type="password" name="new_password" required minlength="8"></div>
                        <div class="field"><label>Confirmer le nouveau mot de passe</label><input type="password" name="confirm_password" required minlength="8"></div>
                        <button type="submit" class="btn btn-primary">Mettre à jour le mot de passe</button>
                    </form>
                </section>
            </main>
        </div>
    </div>

    <!-- MODALE PRODUIT -->
    <div class="modal" id="modal-product" hidden>
        <div class="modal-backdrop" data-close="modal-product"></div>
        <form class="modal-card" id="product-form">
            <div class="modal-head">
                <h3 id="modal-product-title">Nouveau produit</h3>
                <button type="button" class="icon-close" data-close="modal-product">&times;</button>
            </div>
            <input type="hidden" name="id">
            <div class="form-grid-2">
                <div class="field"><label>Nom du produit *</label><input name="name" required></div>
                <div class="field"><label>Catégorie *</label><select name="category_id" id="prod-category-select" required></select></div>
                <div class="field"><label>Prix normal *</label><input name="price" type="number" step="0.01" min="0.01" required></div>
                <div class="field"><label>Prix promo (optionnel)</label><input name="promo_price" type="number" step="0.01" min="0"></div>
                <div class="field"><label>Poids / Format</label><input name="weight" placeholder="Ex. 250 g ou 6–8 parts"></div>
                <div class="field">
                    <label>Disponibilité</label>
                    <select name="availability">
                        <option value="available">En boutique chaque jour</option>
                        <option value="preorder">Sur commande</option>
                        <option value="unavailable">Momentanément indisponible</option>
                    </select>
                </div>
                <div class="field field-wide"><label>Description courte</label><input name="short_description" maxlength="200"></div>
                <div class="field field-wide"><label>Description complète</label><textarea name="description" rows="3"></textarea></div>
                <div class="field"><label>Ingrédients</label><input name="ingredients"></div>
                <div class="field"><label>Allergènes</label><input name="allergens"></div>
                <div class="field field-wide">
                    <label>Image du produit (chemin ou téléversement WebP)</label>
                    <div class="image-upload-row">
                        <img id="prod-img-preview" src="../assets/images/produits/pain-campagne-levain.webp" alt="Aperçu" class="thumb-preview">
                        <div class="image-upload-controls">
                            <input name="image_path" id="prod-image-path" placeholder="assets/images/produits/...">
                            <label class="btn btn-outline-dark btn-sm upload-btn">
                                Importer une image
                                <input type="file" id="prod-image-file" accept="image/jpeg,image/png,image/webp" hidden>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="field"><label>Ordre d'affichage</label><input name="sort_order" type="number" value="0"></div>
                <div class="field field-checkbox-stack">
                    <label><input type="checkbox" name="is_featured"> Produit coup de cœur</label>
                    <label><input type="checkbox" name="is_active" checked> Visible dans le catalogue</label>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-outline-dark" data-close="modal-product">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>

    <!-- MODALE CATÉGORIE -->
    <div class="modal" id="modal-category" hidden>
        <div class="modal-backdrop" data-close="modal-category"></div>
        <form class="modal-card modal-sm" id="category-form">
            <div class="modal-head">
                <h3 id="modal-category-title">Nouvelle catégorie</h3>
                <button type="button" class="icon-close" data-close="modal-category">&times;</button>
            </div>
            <input type="hidden" name="id">
            <div class="field"><label>Nom de la catégorie *</label><input name="name" required></div>
            <div class="field"><label>Description</label><textarea name="description" rows="2"></textarea></div>
            <div class="field"><label>Chemin d'image</label><input name="image_path" placeholder="assets/images/produits/..."></div>
            <div class="form-grid-2">
                <div class="field"><label>Ordre</label><input name="sort_order" type="number" value="0"></div>
                <div class="field field-checkbox"><label><input type="checkbox" name="is_active" checked> Active</label></div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-outline-dark" data-close="modal-category">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>

    <!-- MODALE PROMOTION -->
    <div class="modal" id="modal-promo" hidden>
        <div class="modal-backdrop" data-close="modal-promo"></div>
        <form class="modal-card modal-sm" id="promo-form">
            <div class="modal-head">
                <h3 id="modal-promo-title">Nouvelle promotion</h3>
                <button type="button" class="icon-close" data-close="modal-promo">&times;</button>
            </div>
            <input type="hidden" name="id">
            <div class="field"><label>Titre *</label><input name="title" required></div>
            <div class="field"><label>Sous-titre / Détail</label><input name="subtitle"></div>
            <div class="form-grid-2">
                <div class="field"><label>Texte badge</label><input name="badge_text" placeholder="-15 %"></div>
                <div class="field"><label>Remise (%)</label><input name="discount_percent" type="number" step="0.5" min="0" max="90" value="10"></div>
            </div>
            <div class="field"><label>Catégorie ciblée</label><select name="category_id" id="promo-category-select"></select></div>
            <div class="form-grid-2">
                <div class="field"><label>Date début</label><input name="starts_at" type="date"></div>
                <div class="field"><label>Date fin</label><input name="ends_at" type="date"></div>
            </div>
            <div class="field field-checkbox"><label><input type="checkbox" name="is_active" checked> Promotion active</label></div>
            <div class="modal-foot">
                <button type="button" class="btn btn-outline-dark" data-close="modal-promo">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>

    <div class="toast-stack" id="toast-stack" aria-live="polite"></div>
    <script src="../assets/js/admin.js?v=1.0" defer></script>
</body>
</html>
