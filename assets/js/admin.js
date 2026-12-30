(() => {
    'use strict';

    const STATUS_LABELS = {
        new: 'Nouvelle',
        confirmed: 'Confirmée',
        preparing: 'En préparation',
        ready: 'Prête',
        completed: 'Terminée',
        cancelled: 'Annulée',
    };

    const AVAIL_LABELS = {
        available: 'En boutique',
        preorder: 'Sur commande',
        unavailable: 'Indisponible',
    };

    const state = {
        csrf: '',
        user: null,
        categories: [],
        products: [],
        promotions: [],
        orders: [],
        settings: {},
        media: [],
        stats: {},
        orderFilter: 'all',
    };

    const $ = (sel) => document.querySelector(sel);
    const esc = (s) => String(s ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    const currency = () => state.settings.currency_symbol || '€';
    const money = (v) => Number(v || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency();

    function toast(msg, isError = false) {
        const stack = $('#toast-stack');
        const el = document.createElement('div');
        el.className = 'toast' + (isError ? ' is-error' : '');
        el.textContent = msg;
        stack.appendChild(el);
        setTimeout(() => el.remove(), 3400);
    }

    async function api(url, opts = {}) {
        const headers = { ...(opts.headers || {}) };
        if (state.csrf) headers['X-CSRF-Token'] = state.csrf;
        if (opts.body && !(opts.body instanceof FormData) && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, { ...opts, headers, credentials: 'same-origin' });
        const json = await res.json().catch(() => ({ ok: false, error: 'Réponse serveur invalide.' }));
        if (!res.ok || !json.ok) {
            if (res.status === 401 && !url.includes('auth.php?action=login')) {
                showLogin();
            }
            throw new Error(json.error || `Erreur HTTP ${res.status}`);
        }
        return json;
    }

    function showLogin() {
        $('#login-screen').hidden = false;
        $('#admin-app').hidden = true;
    }

    function showApp() {
        $('#login-screen').hidden = true;
        $('#admin-app').hidden = false;
        if (state.user) {
            $('#admin-user-pill').textContent = state.user.display_name || state.user.username;
        }
    }

    function switchTab(tab) {
        document.querySelectorAll('.nav-item').forEach((b) => b.classList.toggle('is-active', b.dataset.tab === tab));
        document.querySelectorAll('.tab-panel').forEach((p) => p.classList.toggle('is-active', p.id === `tab-${tab}`));
        const titles = {
            dashboard: 'Tableau de bord',
            orders: 'Commandes',
            products: 'Produits',
            categories: 'Catégories',
            promotions: 'Promotions',
            settings: 'Marque & Boutique',
            security: 'Sécurité',
        };
        $('#page-title').textContent = titles[tab] || 'Administration';
        $('#admin-sidebar').classList.remove('is-open');
    }

    function openModal(id) { $(`#${id}`).hidden = false; }
    function closeModal(id) { $(`#${id}`).hidden = true; }

    async function loadDashboard() {
        const data = await api('../api/admin.php?resource=dashboard');
        state.categories = data.categories;
        state.products = data.products;
        state.promotions = data.promotions;
        state.orders = data.orders;
        state.settings = data.settings;
        state.media = data.media || [];
        state.stats = data.stats;

        $('#sb-brand-name').textContent = state.settings.brand_name || 'Maison Dorée';
        $('#sb-monogram').textContent = state.settings.brand_monogram || 'MD';
        renderAll();
    }

    function renderAll() {
        // KPIs
        $('#kpi-orders-total').textContent = String(state.stats.orders_total ?? 0);
        $('#kpi-orders-new').textContent = String(state.stats.orders_new ?? 0);
        $('#badge-new-orders').textContent = String(state.stats.orders_new ?? 0);
        $('#kpi-revenue').textContent = money(state.stats.estimated_revenue ?? 0);
        $('#kpi-products-active').textContent = String(state.stats.products_active ?? 0);
        $('#kpi-categories-total').textContent = String(state.stats.categories_total ?? 0);
        $('#kpi-promos-active').textContent = String(state.stats.promotions_active ?? 0);

        // Recent orders
        const recentTbody = $('#dashboard-orders-tbody');
        recentTbody.innerHTML = state.orders.slice(0, 6).map((o) => `
            <tr>
                <td><strong>${esc(o.reference)}</strong></td>
                <td>${esc(o.customer_name)}</td>
                <td>${esc(o.desired_date)}</td>
                <td>${esc(money(o.estimated_total))}</td>
                <td><span class="pill pill-${esc(o.status)}">${esc(STATUS_LABELS[o.status] || o.status)}</span></td>
            </tr>
        `).join('') || '<tr><td colspan="5" class="muted">Aucune commande enregistrée.</td></tr>';

        renderOrders();
        renderProducts();
        renderCategories();
        renderPromotions();
        fillSettingsForm();
    }

    function renderOrders() {
        const box = $('#orders-list');
        const list = state.orderFilter === 'all'
            ? state.orders
            : state.orders.filter((o) => o.status === state.orderFilter);

        if (!list.length) {
            box.innerHTML = '<p class="muted">Aucune commande pour ce filtre.</p>';
            return;
        }
        const waNum = String(state.settings.whatsapp_number || '').replace(/\D+/g, '');
        box.innerHTML = list.map((o) => {
            const itemsHtml = (o.items || []).map((x) => `<li>${x.quantity} × ${esc(x.name)} — ${esc(money(x.line_total))}</li>`).join('');
            const clientPhone = String(o.customer_phone || '').replace(/\D+/g, '');
            const waText = `Bonjour ${o.customer_name}, concernant votre commande ${o.reference} (${money(o.estimated_total)}) pour le ${o.desired_date}.`;
            const waHref = clientPhone.length >= 8 ? `https://wa.me/${clientPhone}?text=${encodeURIComponent(waText)}` : (waNum ? `https://wa.me/${waNum}?text=${encodeURIComponent(waText)}` : '');
            return `
                <article class="order-card" data-order-id="${o.id}">
                    <div class="order-card-top">
                        <div>
                            <span class="order-ref">${esc(o.reference)}</span>
                            ${o.is_demo ? '<span class="pill pill-inactive">Démo</span>' : ''}
                            <strong> — ${esc(o.customer_name)}</strong>
                            <span class="muted">(${esc(o.customer_phone)})</span>
                        </div>
                        <div>
                            <strong>${esc(money(o.estimated_total))}</strong>
                            <span class="pill pill-${esc(o.status)}">${esc(STATUS_LABELS[o.status] || o.status)}</span>
                        </div>
                    </div>
                    <div class="muted">Date souhaitée : <strong>${esc(o.desired_date)}</strong> · Reçue le ${esc(o.created_at)}</div>
                    <ul class="order-items-ul">${itemsHtml}</ul>
                    ${o.instructions ? `<div><strong>Instructions client :</strong> ${esc(o.instructions)}</div>` : ''}
                    <div class="order-controls">
                        <select class="ord-status-sel">
                            ${Object.entries(STATUS_LABELS).map(([k, lbl]) => `<option value="${k}" ${o.status === k ? 'selected' : ''}>${lbl}</option>`).join('')}
                        </select>
                        <input type="text" class="ord-notes-inp" value="${esc(o.admin_notes || '')}" placeholder="Notes internes...">
                        <button type="button" class="btn btn-primary btn-sm" data-save-order="${o.id}">Sauvegarder</button>
                        ${waHref ? `<a href="${waHref}" target="_blank" rel="noopener" class="btn btn-wa btn-sm">WhatsApp</a>` : ''}
                        <button type="button" class="btn btn-danger-soft btn-sm" data-del-order="${o.id}">Supprimer</button>
                    </div>
                </article>
            `;
        }).join('');
    }

    function renderProducts() {
        $('#products-tbody').innerHTML = state.products.map((p) => `
            <tr>
                <td><img class="table-thumb" src="../${esc(p.image_path)}" alt="${esc(p.name)}"></td>
                <td><strong>${esc(p.name)}</strong><div class="muted">${esc(p.weight || '')}</div></td>
                <td>${esc(p.category_name)}</td>
                <td>${p.promo_price ? `<span style="text-decoration:line-through;color:#888">${esc(money(p.price))}</span><br><strong>${esc(money(p.promo_price))}</strong>` : `<strong>${esc(money(p.price))}</strong>`}</td>
                <td>${esc(AVAIL_LABELS[p.availability] || p.availability)}</td>
                <td><span class="pill ${p.is_active ? 'pill-active' : 'pill-inactive'}">${p.is_active ? 'Visible' : 'Masqué'}</span></td>
                <td>
                    <div class="row-actions">
                        <button type="button" class="btn btn-outline-dark btn-sm" data-edit-prod="${p.id}">Modifier</button>
                        <button type="button" class="btn btn-danger-soft btn-sm" data-del-prod="${p.id}">Supprimer</button>
                    </div>
                </td>
            </tr>
        `).join('');

        $('#prod-category-select').innerHTML = state.categories.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
    }

    function renderCategories() {
        $('#categories-tbody').innerHTML = state.categories.map((c) => `
            <tr>
                <td>${c.sort_order}</td>
                <td><strong>${esc(c.name)}</strong><div class="muted">${esc(c.description || '')}</div></td>
                <td>${c.product_count}</td>
                <td><span class="pill ${c.is_active ? 'pill-active' : 'pill-inactive'}">${c.is_active ? 'Active' : 'Inactive'}</span></td>
                <td>
                    <div class="row-actions">
                        <button type="button" class="btn btn-outline-dark btn-sm" data-edit-cat="${c.id}">Modifier</button>
                        <button type="button" class="btn btn-danger-soft btn-sm" data-del-cat="${c.id}">Supprimer</button>
                    </div>
                </td>
            </tr>
        `).join('');

        $('#promo-category-select').innerHTML = '<option value="">Toutes les catégories</option>'
            + state.categories.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
    }

    function renderPromotions() {
        $('#promotions-tbody').innerHTML = state.promotions.map((pr) => `
            <tr>
                <td><span class="pill pill-new">${esc(pr.badge_text)}</span></td>
                <td><strong>${esc(pr.title)}</strong><div class="muted">${esc(pr.subtitle || '')}</div></td>
                <td>${esc(pr.category_name || 'Global')}</td>
                <td>-${pr.discount_percent} %</td>
                <td class="muted">${esc(pr.starts_at || '—')} → ${esc(pr.ends_at || '—')}</td>
                <td><span class="pill ${pr.is_active ? 'pill-active' : 'pill-inactive'}">${pr.is_active ? 'Active' : 'Inactive'}</span></td>
                <td>
                    <div class="row-actions">
                        <button type="button" class="btn btn-outline-dark btn-sm" data-edit-promo="${pr.id}">Modifier</button>
                        <button type="button" class="btn btn-danger-soft btn-sm" data-del-promo="${pr.id}">Supprimer</button>
                    </div>
                </td>
            </tr>
        `).join('') || '<tr><td colspan="7" class="muted">Aucune promotion enregistrée.</td></tr>';
    }

    function fillSettingsForm() {
        const form = $('#settings-form');
        Object.keys(state.settings).forEach((k) => {
            const el = form.elements[k];
            if (!el) return;
            if (el.type === 'checkbox') {
                el.checked = state.settings[k] === '1';
            } else {
                el.value = state.settings[k] ?? '';
            }
        });
    }

    function openProductModal(product = null) {
        const form = $('#product-form');
        form.reset();
        $('#modal-product-title').textContent = product ? 'Modifier le produit' : 'Nouveau produit';
        form.elements.id.value = product ? product.id : '';
        form.elements.name.value = product ? product.name : '';
        form.elements.category_id.value = product ? product.category_id : (state.categories[0]?.id || '');
        form.elements.price.value = product ? product.price : '';
        form.elements.promo_price.value = product && product.promo_price ? product.promo_price : '';
        form.elements.weight.value = product ? (product.weight || '') : '';
        form.elements.availability.value = product ? product.availability : 'available';
        form.elements.short_description.value = product ? (product.short_description || '') : '';
        form.elements.description.value = product ? (product.description || '') : '';
        form.elements.ingredients.value = product ? (product.ingredients || '') : '';
        form.elements.allergens.value = product ? (product.allergens || '') : '';
        const img = product ? product.image_path : 'assets/images/produits/pain-campagne-levain.webp';
        form.elements.image_path.value = img;
        $('#prod-img-preview').src = '../' + img;
        form.elements.sort_order.value = product ? product.sort_order : 0;
        form.elements.is_featured.checked = product ? !!product.is_featured : false;
        form.elements.is_active.checked = product ? !!product.is_active : true;
        openModal('modal-product');
    }

    function openCategoryModal(cat = null) {
        const form = $('#category-form');
        form.reset();
        $('#modal-category-title').textContent = cat ? 'Modifier la catégorie' : 'Nouvelle catégorie';
        form.elements.id.value = cat ? cat.id : '';
        form.elements.name.value = cat ? cat.name : '';
        form.elements.description.value = cat ? (cat.description || '') : '';
        form.elements.image_path.value = cat ? (cat.image_path || '') : '';
        form.elements.sort_order.value = cat ? cat.sort_order : 0;
        form.elements.is_active.checked = cat ? !!cat.is_active : true;
        openModal('modal-category');
    }

    function openPromoModal(pr = null) {
        const form = $('#promo-form');
        form.reset();
        $('#modal-promo-title').textContent = pr ? 'Modifier la promotion' : 'Nouvelle promotion';
        form.elements.id.value = pr ? pr.id : '';
        form.elements.title.value = pr ? pr.title : '';
        form.elements.subtitle.value = pr ? (pr.subtitle || '') : '';
        form.elements.badge_text.value = pr ? pr.badge_text : '-10 %';
        form.elements.discount_percent.value = pr ? pr.discount_percent : 10;
        form.elements.category_id.value = pr && pr.category_id ? pr.category_id : '';
        form.elements.starts_at.value = pr ? (pr.starts_at || '') : '';
        form.elements.ends_at.value = pr ? (pr.ends_at || '') : '';
        form.elements.is_active.checked = pr ? !!pr.is_active : true;
        openModal('modal-promo');
    }

    /* ---------------- EVENTS ---------------- */
    $('#login-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errEl = $('#login-error');
        errEl.hidden = true;
        const btn = $('#btn-login-submit');
        btn.disabled = true;
        try {
            const res = await api('../api/auth.php?action=login', {
                method: 'POST',
                body: JSON.stringify({
                    username: $('#login-username').value.trim(),
                    password: $('#login-password').value,
                }),
            });
            state.csrf = res.csrf_token;
            state.user = res.user;
            showApp();
            await loadDashboard();
            toast('Bienvenue dans votre espace d\'administration.');
        } catch (err) {
            errEl.textContent = err.message;
            errEl.hidden = false;
        } finally {
            btn.disabled = false;
        }
    });

    $('#btn-logout').addEventListener('click', async () => {
        try {
            await api('../api/auth.php?action=logout', { method: 'POST' });
        } catch { /* ignore */ }
        state.user = null;
        showLogin();
    });

    document.querySelectorAll('.nav-item').forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });
    document.querySelectorAll('[data-goto-tab]').forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.dataset.gotoTab));
    });
    $('#btn-sidebar-open').addEventListener('click', () => $('#admin-sidebar').classList.add('is-open'));
    $('#btn-sidebar-close').addEventListener('click', () => $('#admin-sidebar').classList.remove('is-open'));
    $('#btn-refresh').addEventListener('click', () => loadDashboard().then(() => toast('Données actualisées.')));

    document.querySelectorAll('[data-close]').forEach((el) => {
        el.addEventListener('click', () => closeModal(el.dataset.close));
    });

    $('#orders-status-filter').addEventListener('change', (e) => {
        state.orderFilter = e.target.value;
        renderOrders();
    });

    $('#btn-add-product').addEventListener('click', () => openProductModal(null));
    $('#btn-add-category').addEventListener('click', () => openCategoryModal(null));
    $('#btn-add-promo').addEventListener('click', () => openPromoModal(null));

    $('#prod-image-path').addEventListener('input', (e) => {
        const v = e.target.value.trim();
        if (v) $('#prod-img-preview').src = v.startsWith('http') ? v : '../' + v;
    });

    $('#prod-image-file').addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('image', file);
        try {
            const res = await api('../api/admin.php?resource=upload', { method: 'POST', body: fd });
            $('#prod-image-path').value = res.path;
            $('#prod-img-preview').src = '../' + res.path;
            toast(`Image optimisée en WebP (${Math.round(res.bytes / 1024)} Ko).`);
        } catch (err) {
            toast(err.message, true);
        } finally {
            e.target.value = '';
        }
    });

    // Global click delegation
    document.addEventListener('click', async (e) => {
        const editProd = e.target.closest('[data-edit-prod]');
        if (editProd) {
            openProductModal(state.products.find((x) => x.id === Number(editProd.dataset.editProd)));
            return;
        }
        const delProd = e.target.closest('[data-del-prod]');
        if (delProd && confirm('Supprimer définitivement ce produit ?')) {
            try {
                await api(`../api/admin.php?resource=products&id=${delProd.dataset.delProd}`, { method: 'DELETE' });
                await loadDashboard();
                toast('Produit supprimé.');
            } catch (err) { toast(err.message, true); }
            return;
        }
        const editCat = e.target.closest('[data-edit-cat]');
        if (editCat) {
            openCategoryModal(state.categories.find((x) => x.id === Number(editCat.dataset.editCat)));
            return;
        }
        const delCat = e.target.closest('[data-del-cat]');
        if (delCat && confirm('Supprimer cette catégorie ?')) {
            try {
                await api(`../api/admin.php?resource=categories&id=${delCat.dataset.delCat}`, { method: 'DELETE' });
                await loadDashboard();
                toast('Catégorie supprimée.');
            } catch (err) { toast(err.message, true); }
            return;
        }
        const editPromo = e.target.closest('[data-edit-promo]');
        if (editPromo) {
            openPromoModal(state.promotions.find((x) => x.id === Number(editPromo.dataset.editPromo)));
            return;
        }
        const delPromo = e.target.closest('[data-del-promo]');
        if (delPromo && confirm('Supprimer cette promotion ?')) {
            try {
                await api(`../api/admin.php?resource=promotions&id=${delPromo.dataset.delPromo}`, { method: 'DELETE' });
                await loadDashboard();
                toast('Promotion supprimée.');
            } catch (err) { toast(err.message, true); }
            return;
        }
        const saveOrd = e.target.closest('[data-save-order]');
        if (saveOrd) {
            const card = saveOrd.closest('.order-card');
            try {
                await api(`../api/admin.php?resource=orders&id=${saveOrd.dataset.saveOrder}`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        status: card.querySelector('.ord-status-sel').value,
                        admin_notes: card.querySelector('.ord-notes-inp').value,
                    }),
                });
                await loadDashboard();
                toast('Commande mise à jour.');
            } catch (err) { toast(err.message, true); }
            return;
        }
        const delOrd = e.target.closest('[data-del-order]');
        if (delOrd && confirm('Supprimer cette commande ?')) {
            try {
                await api(`../api/admin.php?resource=orders&id=${delOrd.dataset.delOrder}`, { method: 'DELETE' });
                await loadDashboard();
                toast('Commande supprimée.');
            } catch (err) { toast(err.message, true); }
        }
    });

    // Submit Product
    $('#product-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.currentTarget;
        const id = f.elements.id.value;
        const payload = {
            name: f.elements.name.value,
            category_id: Number(f.elements.category_id.value),
            price: Number(f.elements.price.value),
            promo_price: f.elements.promo_price.value === '' ? null : Number(f.elements.promo_price.value),
            weight: f.elements.weight.value,
            availability: f.elements.availability.value,
            short_description: f.elements.short_description.value,
            description: f.elements.description.value,
            ingredients: f.elements.ingredients.value,
            allergens: f.elements.allergens.value,
            image_path: f.elements.image_path.value,
            sort_order: Number(f.elements.sort_order.value || 0),
            is_featured: f.elements.is_featured.checked,
            is_active: f.elements.is_active.checked,
        };
        try {
            const url = id ? `../api/admin.php?resource=products&id=${id}` : '../api/admin.php?resource=products';
            await api(url, { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
            closeModal('modal-product');
            await loadDashboard();
            toast(id ? 'Produit mis à jour.' : 'Produit ajouté au catalogue.');
        } catch (err) { toast(err.message, true); }
    });

    // Submit Category
    $('#category-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.currentTarget;
        const id = f.elements.id.value;
        const payload = {
            name: f.elements.name.value,
            description: f.elements.description.value,
            image_path: f.elements.image_path.value,
            sort_order: Number(f.elements.sort_order.value || 0),
            is_active: f.elements.is_active.checked,
        };
        try {
            const url = id ? `../api/admin.php?resource=categories&id=${id}` : '../api/admin.php?resource=categories';
            await api(url, { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
            closeModal('modal-category');
            await loadDashboard();
            toast(id ? 'Catégorie mise à jour.' : 'Catégorie créée.');
        } catch (err) { toast(err.message, true); }
    });

    // Submit Promotion
    $('#promo-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.currentTarget;
        const id = f.elements.id.value;
        const payload = {
            title: f.elements.title.value,
            subtitle: f.elements.subtitle.value,
            badge_text: f.elements.badge_text.value,
            discount_percent: Number(f.elements.discount_percent.value || 0),
            category_id: f.elements.category_id.value ? Number(f.elements.category_id.value) : null,
            starts_at: f.elements.starts_at.value,
            ends_at: f.elements.ends_at.value,
            is_active: f.elements.is_active.checked,
        };
        try {
            const url = id ? `../api/admin.php?resource=promotions&id=${id}` : '../api/admin.php?resource=promotions';
            await api(url, { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
            closeModal('modal-promo');
            await loadDashboard();
            toast(id ? 'Promotion mise à jour.' : 'Promotion ajoutée.');
        } catch (err) { toast(err.message, true); }
    });

    // Submit Settings
    $('#settings-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.currentTarget;
        const payload = {};
        Array.from(f.elements).forEach((el) => {
            if (!el.name) return;
            payload[el.name] = el.type === 'checkbox' ? el.checked : el.value;
        });
        try {
            await api('../api/admin.php?resource=settings', { method: 'PUT', body: JSON.stringify(payload) });
            await loadDashboard();
            toast('Paramètres de la marque enregistrés.');
        } catch (err) { toast(err.message, true); }
    });

    // Submit Password
    $('#password-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.currentTarget;
        try {
            await api('../api/auth.php?action=password', {
                method: 'POST',
                body: JSON.stringify({
                    current_password: f.elements.current_password.value,
                    new_password: f.elements.new_password.value,
                    confirm_password: f.elements.confirm_password.value,
                }),
            });
            f.reset();
            toast('Mot de passe mis à jour avec succès.');
        } catch (err) { toast(err.message, true); }
    });

    // Init session check
    (async () => {
        try {
            const me = await api('../api/auth.php?action=me');
            state.csrf = me.csrf_token;
            if (me.authenticated) {
                state.user = me.user;
                showApp();
                await loadDashboard();
            } else {
                showLogin();
            }
        } catch {
            showLogin();
        }
    })();
})();
