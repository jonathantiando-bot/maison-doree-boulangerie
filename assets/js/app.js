(() => {
    'use strict';

    const CART_STORAGE_KEY = 'maison_doree_cart_v1';
    const data = window.__INITIAL_DATA__ || {
        settings: {},
        categories: [],
        products: [],
        promotions: [],
        gallery: [],
    };

    const state = {
        settings: data.settings || {},
        categories: Array.isArray(data.categories) ? data.categories : [],
        products: Array.isArray(data.products) ? data.products : [],
        promotions: Array.isArray(data.promotions) ? data.promotions : [],
        gallery: Array.isArray(data.gallery) ? data.gallery : [],
        filters: {
            category: 'all',
            search: '',
            availability: 'all',
            sort: 'featured',
        },
        galleryTheme: 'all',
        lightboxIndex: 0,
        activeProductId: null,
        cart: loadCart(),
    };

    const currency = () => state.settings.currency_symbol || '€';

    function formatPrice(val) {
        const num = Number(val) || 0;
        return num.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency();
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function waDigits() {
        return String(state.settings.whatsapp_number || '').replace(/\D+/g, '');
    }

    function isWaEnabled() {
        return String(state.settings.whatsapp_enabled || '0') === '1' && waDigits().length >= 6;
    }

    function buildWhatsAppUrl(message) {
        if (!isWaEnabled()) return '#contact';
        return `https://wa.me/${waDigits()}?text=${encodeURIComponent(message)}`;
    }

    function loadCart() {
        try {
            const raw = localStorage.getItem(CART_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function saveCart() {
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(state.cart));
        } catch {
            // stockage indisponible
        }
    }

    function getProductById(id) {
        return state.products.find((p) => Number(p.id) === Number(id)) || null;
    }

    function toast(message) {
        const container = document.getElementById('toast-container');
        if (!container) return;
        const el = document.createElement('div');
        el.className = 'toast';
        el.textContent = message;
        container.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(8px)';
            el.style.transition = 'all 0.25s ease';
            setTimeout(() => el.remove(), 260);
        }, 2800);
    }

    /* ---------------- CART ---------------- */
    function addToCart(productId, qty = 1) {
        const product = getProductById(productId);
        if (!product || product.availability === 'unavailable') return;
        const cleanQty = Math.max(1, Math.min(100, Number(qty) || 1));
        const existing = state.cart.find((item) => Number(item.product_id) === Number(productId));
        if (existing) {
            existing.quantity = Math.min(100, existing.quantity + cleanQty);
        } else {
            state.cart.push({ product_id: Number(product.id), quantity: cleanQty });
        }
        saveCart();
        renderCartUI();
        toast(`${product.name} ajouté à votre commande.`);
    }

    function updateCartQty(productId, delta) {
        const idx = state.cart.findIndex((item) => Number(item.product_id) === Number(productId));
        if (idx === -1) return;
        const next = state.cart[idx].quantity + delta;
        if (next <= 0) {
            state.cart.splice(idx, 1);
        } else {
            state.cart[idx].quantity = Math.min(100, next);
        }
        saveCart();
        renderCartUI();
    }

    function removeFromCart(productId) {
        state.cart = state.cart.filter((item) => Number(item.product_id) !== Number(productId));
        saveCart();
        renderCartUI();
    }

    function getCartEnriched() {
        return state.cart
            .map((entry) => {
                const p = getProductById(entry.product_id);
                if (!p) return null;
                const unit = Number(p.effective_price ?? p.price);
                return {
                    product_id: Number(p.id),
                    name: p.name,
                    quantity: Number(entry.quantity),
                    unit_price: unit,
                    line_total: Math.round(unit * Number(entry.quantity) * 100) / 100,
                };
            })
            .filter(Boolean);
    }

    function renderCartUI() {
        const enriched = getCartEnriched();
        const totalQty = enriched.reduce((sum, x) => sum + x.quantity, 0);
        const totalPrice = enriched.reduce((sum, x) => sum + x.line_total, 0);

        const countEl = document.getElementById('header-cart-count');
        if (countEl) countEl.textContent = String(totalQty);

        const listEl = document.getElementById('selected-items-list');
        if (listEl) {
            if (!enriched.length) {
                listEl.innerHTML = '<p class="selected-empty">Aucun produit sélectionné pour le moment. Ajoutez des créations ci-dessus ou depuis le catalogue.</p>';
            } else {
                listEl.innerHTML = enriched.map((item) => `
                    <div class="selected-item-row">
                        <div>
                            <span class="selected-item-name">${escapeHtml(item.name)}</span>
                            <span class="selected-item-unit">${escapeHtml(formatPrice(item.unit_price))} / unité</span>
                        </div>
                        <div class="mini-qty">
                            <button type="button" data-cart-dec="${item.product_id}" aria-label="Retirer un">−</button>
                            <span>${item.quantity}</span>
                            <button type="button" data-cart-inc="${item.product_id}" aria-label="Ajouter un">+</button>
                        </div>
                        <span class="selected-item-total">${escapeHtml(formatPrice(item.line_total))}</span>
                        <button type="button" class="btn-remove-line" data-cart-del="${item.product_id}" aria-label="Supprimer ${escapeHtml(item.name)}">&times;</button>
                    </div>
                `).join('');
            }
        }

        const summaryLines = document.getElementById('summary-lines');
        if (summaryLines) {
            if (!enriched.length) {
                summaryLines.innerHTML = '<p class="summary-empty">Votre sélection apparaîtra ici.</p>';
            } else {
                summaryLines.innerHTML = enriched.map((item) => `
                    <div class="summary-line">
                        <span>${item.quantity} × ${escapeHtml(item.name)}</span>
                        <strong>${escapeHtml(formatPrice(item.line_total))}</strong>
                    </div>
                `).join('');
            }
        }

        const totalEl = document.getElementById('summary-total');
        if (totalEl) totalEl.textContent = formatPrice(totalPrice);
    }

    /* ---------------- CATALOG ---------------- */
    function getFilteredProducts() {
        const q = state.filters.search.trim().toLowerCase();
        let list = state.products.filter((p) => {
            if (state.filters.category !== 'all' && p.category_slug !== state.filters.category) {
                return false;
            }
            if (state.filters.availability === 'promo' && !p.has_promo) {
                return false;
            }
            if ((state.filters.availability === 'available' || state.filters.availability === 'preorder') && p.availability !== state.filters.availability) {
                return false;
            }
            if (q) {
                const hay = [p.name, p.short_description, p.description, p.ingredients, p.category_name].join(' ').toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        list = [...list];
        switch (state.filters.sort) {
            case 'price-asc':
                list.sort((a, b) => Number(a.effective_price) - Number(b.effective_price));
                break;
            case 'price-desc':
                list.sort((a, b) => Number(b.effective_price) - Number(a.effective_price));
                break;
            case 'name-asc':
                list.sort((a, b) => a.name.localeCompare(b.name, 'fr'));
                break;
            default:
                list.sort((a, b) => (Number(b.is_featured) - Number(a.is_featured)) || (Number(a.sort_order) - Number(b.sort_order)));
                break;
        }
        return list;
    }

    function renderCatalog() {
        const grid = document.getElementById('products-grid');
        const emptyEl = document.getElementById('catalog-empty');
        const countEl = document.getElementById('catalog-results-count');
        const resetBtn = document.getElementById('btn-reset-filters');
        if (!grid) return;

        const items = getFilteredProducts();
        const isFiltered = state.filters.category !== 'all'
            || state.filters.search.trim() !== ''
            || state.filters.availability !== 'all'
            || state.filters.sort !== 'featured';

        if (resetBtn) resetBtn.hidden = !isFiltered;
        if (countEl) {
            countEl.textContent = `${items.length} création${items.length > 1 ? 's' : ''} affichée${items.length > 1 ? 's' : ''}`;
        }

        if (!items.length) {
            grid.innerHTML = '';
            if (emptyEl) emptyEl.hidden = false;
            return;
        }
        if (emptyEl) emptyEl.hidden = true;

        grid.innerHTML = items.map((p) => {
            const availBadge = p.availability === 'preorder'
                ? '<span class="badge badge-preorder">Sur commande</span>'
                : p.availability === 'unavailable'
                    ? '<span class="badge badge-muted">Momentanément indisponible</span>'
                    : '<span class="badge badge-available">En boutique</span>';

            return `
                <article class="product-card" data-product-id="${p.id}">
                    <button type="button" class="product-media" data-open-product="${p.id}" aria-label="Voir la fiche de ${escapeHtml(p.name)}">
                        <img src="${escapeHtml(p.image_path)}" alt="${escapeHtml(p.name)}" decoding="async">
                        <div class="product-badges">
                            ${p.has_promo ? `<span class="badge badge-promo">${escapeHtml(p.promo_badge)}</span>` : ''}
                            ${availBadge}
                        </div>
                    </button>
                    <div class="product-body">
                        <div class="product-meta">
                            <span>${escapeHtml(p.category_name)}</span>
                            ${p.weight ? `<span>${escapeHtml(p.weight)}</span>` : ''}
                        </div>
                        <h3><button type="button" class="product-title-btn" data-open-product="${p.id}">${escapeHtml(p.name)}</button></h3>
                        <p class="product-desc">${escapeHtml(p.short_description)}</p>
                        <div class="product-footer">
                            <div class="price-group">
                                ${p.has_promo ? `<span class="price-old">${escapeHtml(formatPrice(p.price))}</span>` : ''}
                                <span class="price-current">${escapeHtml(formatPrice(p.effective_price))}</span>
                            </div>
                            <div class="product-btns">
                                <button type="button" class="btn-icon-soft" data-open-product="${p.id}">Détails</button>
                                <button type="button" class="btn-add" data-add-cart="${p.id}" ${p.availability === 'unavailable' ? 'disabled' : ''} aria-label="Ajouter ${escapeHtml(p.name)} à la commande">+</button>
                            </div>
                        </div>
                    </div>
                </article>
            `;
        }).join('');
    }

    function setCategoryFilter(slug, scrollToCatalog = false) {
        state.filters.category = slug || 'all';
        document.querySelectorAll('#category-chips .chip').forEach((chip) => {
            const active = chip.dataset.categoryFilter === state.filters.category;
            chip.classList.toggle('is-active', active);
            chip.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        renderCatalog();
        if (scrollToCatalog) {
            document.getElementById('catalogue')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function resetFilters() {
        state.filters = { category: 'all', search: '', availability: 'all', sort: 'featured' };
        const s = document.getElementById('catalog-search');
        const a = document.getElementById('catalog-availability');
        const sort = document.getElementById('catalog-sort');
        if (s) s.value = '';
        if (a) a.value = 'all';
        if (sort) sort.value = 'featured';
        setCategoryFilter('all', false);
    }

    /* ---------------- MODALS ---------------- */
    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.hidden = true;
        if (!document.querySelector('.modal:not([hidden])')) {
            document.body.style.overflow = '';
        }
    }

    function openProductModal(productId) {
        const p = getProductById(productId);
        if (!p) return;
        state.activeProductId = Number(p.id);

        document.getElementById('pm-img').src = p.image_path;
        document.getElementById('pm-img').alt = p.name;
        document.getElementById('pm-category').textContent = p.category_name;
        document.getElementById('pm-title').textContent = p.name;
        document.getElementById('pm-price').textContent = formatPrice(p.effective_price);
        document.getElementById('pm-weight').textContent = p.weight || '';
        document.getElementById('pm-desc').textContent = p.description || p.short_description;
        document.getElementById('pm-ingredients').textContent = p.ingredients || 'Selon la recette artisanale du jour.';
        document.getElementById('pm-allergens').textContent = p.allergens || 'Demandez conseil à notre équipe.';
        document.getElementById('pm-qty').value = '1';

        const oldEl = document.getElementById('pm-price-old');
        const promoEl = document.getElementById('pm-promo-badge');
        if (p.has_promo) {
            oldEl.hidden = false;
            oldEl.textContent = formatPrice(p.price);
            promoEl.hidden = false;
            promoEl.textContent = p.promo_badge;
        } else {
            oldEl.hidden = true;
            promoEl.hidden = true;
        }

        const addBtn = document.getElementById('pm-add-btn');
        if (addBtn) {
            addBtn.disabled = p.availability === 'unavailable';
            addBtn.textContent = p.availability === 'unavailable' ? 'Indisponible' : 'Ajouter à la commande';
        }

        const waLink = document.getElementById('pm-wa-link');
        if (waLink) {
            waLink.href = buildWhatsAppUrl(`Bonjour, je suis intéressé(e) par : ${p.name} (${formatPrice(p.effective_price)}). Est-il disponible ?`);
        }

        openModal('product-modal');
    }

    /* ---------------- GALLERY & LIGHTBOX ---------------- */
    function renderGalleryFilter(theme) {
        state.galleryTheme = theme;
        document.querySelectorAll('[data-gallery-filter]').forEach((btn) => {
            const active = btn.dataset.galleryFilter === theme;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('#gallery-grid .gallery-item').forEach((card) => {
            const match = theme === 'all' || card.dataset.theme === theme;
            card.style.display = match ? '' : 'none';
        });
    }

    function openLightbox(index) {
        if (!state.gallery.length) return;
        state.lightboxIndex = (index + state.gallery.length) % state.gallery.length;
        updateLightboxContent();
        openModal('lightbox-modal');
    }

    function updateLightboxContent() {
        const item = state.gallery[state.lightboxIndex];
        if (!item) return;
        document.getElementById('lb-img').src = item.src;
        document.getElementById('lb-img').alt = item.title;
        document.getElementById('lb-title').textContent = item.title;
        document.getElementById('lb-caption').textContent = item.caption;
        document.getElementById('lb-counter').textContent = `${state.lightboxIndex + 1} / ${state.gallery.length}`;
    }

    /* ---------------- ORDER SUBMISSION ---------------- */
    function composeWhatsAppOrderText(name, phone, date, items, total, instructions, ref = '') {
        const lines = [
            `Bonjour ${state.settings.brand_name || 'la boulangerie'},`,
            ref ? `Ma commande (${ref}) :` : 'Je souhaite passer une commande :',
            ...items.map((x) => `• ${x.quantity} × ${x.name} (${formatPrice(x.line_total)})`),
            `Total estimé : ${formatPrice(total)}`,
        ];
        if (date) lines.push(`Date souhaitée : ${date}`);
        if (name) lines.push(`Nom : ${name}`);
        if (phone) lines.push(`Téléphone : ${phone}`);
        if (instructions) lines.push(`Instructions : ${instructions}`);
        return lines.join('\n');
    }

    async function handleOrderSubmit(e) {
        e.preventDefault();
        const form = e.currentTarget;
        const feedback = document.getElementById('order-feedback');
        const submitBtn = document.getElementById('btn-order-submit');
        feedback.hidden = true;

        const name = form.customer_name.value.trim();
        const phone = form.customer_phone.value.trim();
        const date = form.desired_date.value.trim();
        const instructions = form.instructions.value.trim();
        const items = getCartEnriched();

        if (name.length < 2) {
            feedback.textContent = 'Veuillez renseigner votre nom (minimum 2 caractères).';
            feedback.hidden = false;
            form.customer_name.focus();
            return;
        }
        if (phone.replace(/\D+/g, '').length < 6) {
            feedback.textContent = 'Veuillez renseigner un numéro de téléphone valide.';
            feedback.hidden = false;
            form.customer_phone.focus();
            return;
        }
        if (!date) {
            feedback.textContent = 'Veuillez sélectionner une date souhaitée.';
            feedback.hidden = false;
            form.desired_date.focus();
            return;
        }
        if (!items.length) {
            feedback.textContent = 'Veuillez ajouter au moins un produit à votre commande.';
            feedback.hidden = false;
            document.getElementById('order-product-picker')?.focus();
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Envoi en cours...';

        try {
            const res = await fetch('api/public.php?action=order', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    customer_name: name,
                    customer_phone: phone,
                    desired_date: date,
                    instructions,
                    items: items.map((x) => ({ product_id: x.product_id, quantity: x.quantity })),
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                throw new Error(json.error || 'Une erreur est survenue lors de l\'envoi.');
            }

            const order = json.order;
            state.cart = [];
            saveCart();
            renderCartUI();
            form.reset();

            document.getElementById('confirm-name').textContent = order.customer_name;
            document.getElementById('confirm-ref').textContent = order.reference;
            document.getElementById('confirm-summary').innerHTML = `
                <p><strong>Date souhaitée :</strong> ${escapeHtml(order.desired_date)}</p>
                <p><strong>Téléphone :</strong> ${escapeHtml(order.customer_phone)}</p>
                <ul>${order.items.map((x) => `<li>${x.quantity} × ${escapeHtml(x.name)} — ${escapeHtml(formatPrice(x.line_total))}</li>`).join('')}</ul>
                <p><strong>Total estimé :</strong> ${escapeHtml(formatPrice(order.estimated_total))}</p>
            `;
            const confirmWa = document.getElementById('confirm-whatsapp-link');
            if (confirmWa) {
                confirmWa.href = buildWhatsAppUrl(composeWhatsAppOrderText(
                    order.customer_name,
                    order.customer_phone,
                    order.desired_date,
                    order.items,
                    order.estimated_total,
                    order.instructions,
                    order.reference
                ));
            }

            document.querySelector('.order-layout').hidden = true;
            document.getElementById('order-confirmation').hidden = false;
            document.getElementById('order-confirmation').scrollIntoView({ behavior: 'smooth', block: 'center' });
            toast(`Commande ${order.reference} enregistrée !`);
        } catch (err) {
            feedback.textContent = err.message || 'Impossible d\'envoyer la commande.';
            feedback.hidden = false;
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Envoyer ma commande';
        }
    }

    /* ---------------- EVENTS ---------------- */
    function bindEvents() {
        // Sticky header shadow
        const header = document.getElementById('site-header');
        window.addEventListener('scroll', () => {
            header?.classList.toggle('is-scrolled', window.scrollY > 40);
        }, { passive: true });

        // Mobile drawer
        const drawer = document.getElementById('mobile-drawer');
        const toggle = document.getElementById('btn-mobile-menu');
        const closeDrawer = () => {
            drawer?.classList.remove('is-open');
            drawer?.setAttribute('aria-hidden', 'true');
            toggle?.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        };
        toggle?.addEventListener('click', () => {
            drawer?.classList.add('is-open');
            drawer?.setAttribute('aria-hidden', 'false');
            toggle.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
        });
        document.getElementById('btn-drawer-close')?.addEventListener('click', closeDrawer);
        drawer?.addEventListener('click', (e) => {
            if (e.target === drawer || e.target.closest('a')) closeDrawer();
        });

        // Header cart jump
        document.getElementById('btn-header-cart')?.addEventListener('click', () => {
            document.getElementById('commander')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        // Global delegation
        document.addEventListener('click', (e) => {
            const catJump = e.target.closest('[data-category-jump]');
            if (catJump) {
                setCategoryFilter(catJump.dataset.categoryJump, true);
                return;
            }
            const promoPill = e.target.closest('[data-promo-category]');
            if (promoPill) {
                const slug = promoPill.dataset.promoCategory;
                if (slug) {
                    setCategoryFilter(slug, true);
                } else {
                    state.filters.availability = 'promo';
                    const sel = document.getElementById('catalog-availability');
                    if (sel) sel.value = 'promo';
                    renderCatalog();
                    document.getElementById('catalogue')?.scrollIntoView({ behavior: 'smooth' });
                }
                return;
            }
            const catFilter = e.target.closest('[data-category-filter]');
            if (catFilter) {
                setCategoryFilter(catFilter.dataset.categoryFilter, false);
                return;
            }
            const openProd = e.target.closest('[data-open-product]');
            if (openProd) {
                openProductModal(openProd.dataset.openProduct);
                return;
            }
            const addBtn = e.target.closest('[data-add-cart]');
            if (addBtn) {
                addToCart(addBtn.dataset.addCart, 1);
                return;
            }
            const closeBtn = e.target.closest('[data-close-modal]');
            if (closeBtn) {
                closeModal(closeBtn.dataset.closeModal);
                return;
            }
            const lbBtn = e.target.closest('[data-lightbox-index]');
            if (lbBtn) {
                openLightbox(Number(lbBtn.dataset.lightboxIndex));
                return;
            }
            const gFilter = e.target.closest('[data-gallery-filter]');
            if (gFilter) {
                renderGalleryFilter(gFilter.dataset.galleryFilter);
                return;
            }
            const dec = e.target.closest('[data-cart-dec]');
            if (dec) { updateCartQty(dec.dataset.cartDec, -1); return; }
            const inc = e.target.closest('[data-cart-inc]');
            if (inc) { updateCartQty(inc.dataset.cartInc, 1); return; }
            const del = e.target.closest('[data-cart-del]');
            if (del) { removeFromCart(del.dataset.cartDel); return; }
        });

        // Search & filters
        document.getElementById('catalog-search')?.addEventListener('input', (e) => {
            state.filters.search = e.target.value;
            renderCatalog();
        });
        document.getElementById('catalog-availability')?.addEventListener('change', (e) => {
            state.filters.availability = e.target.value;
            renderCatalog();
        });
        document.getElementById('catalog-sort')?.addEventListener('change', (e) => {
            state.filters.sort = e.target.value;
            renderCatalog();
        });
        document.getElementById('btn-reset-filters')?.addEventListener('click', resetFilters);
        document.getElementById('btn-empty-reset')?.addEventListener('click', resetFilters);

        // Product modal qty & add
        document.getElementById('pm-qty-minus')?.addEventListener('click', () => {
            const inp = document.getElementById('pm-qty');
            inp.value = String(Math.max(1, (Number(inp.value) || 1) - 1));
        });
        document.getElementById('pm-qty-plus')?.addEventListener('click', () => {
            const inp = document.getElementById('pm-qty');
            inp.value = String(Math.min(50, (Number(inp.value) || 1) + 1));
        });
        document.getElementById('pm-add-btn')?.addEventListener('click', () => {
            if (!state.activeProductId) return;
            const qty = Number(document.getElementById('pm-qty').value) || 1;
            addToCart(state.activeProductId, qty);
            closeModal('product-modal');
        });

        // Order picker
        document.getElementById('btn-picker-add')?.addEventListener('click', () => {
            const sel = document.getElementById('order-product-picker');
            const qty = Number(document.getElementById('order-picker-qty').value) || 1;
            if (!sel.value) {
                toast('Choisissez un produit dans la liste.');
                sel.focus();
                return;
            }
            addToCart(sel.value, qty);
            sel.value = '';
            document.getElementById('order-picker-qty').value = '1';
        });

        // Order submit & WhatsApp direct
        document.getElementById('order-form')?.addEventListener('submit', handleOrderSubmit);
        document.getElementById('btn-order-whatsapp')?.addEventListener('click', () => {
            const form = document.getElementById('order-form');
            const items = getCartEnriched();
            const total = items.reduce((s, x) => s + x.line_total, 0);
            const msg = items.length
                ? composeWhatsAppOrderText(
                    form.customer_name.value.trim(),
                    form.customer_phone.value.trim(),
                    form.desired_date.value.trim(),
                    items,
                    total,
                    form.instructions.value.trim()
                )
                : (state.settings.whatsapp_message || 'Bonjour, je souhaite passer une commande.');
            window.open(buildWhatsAppUrl(msg), '_blank', 'noopener,noreferrer');
        });
        document.getElementById('btn-new-order')?.addEventListener('click', () => {
            document.getElementById('order-confirmation').hidden = true;
            document.querySelector('.order-layout').hidden = false;
        });

        // Lightbox controls & keyboard
        document.getElementById('lb-prev')?.addEventListener('click', () => openLightbox(state.lightboxIndex - 1));
        document.getElementById('lb-next')?.addEventListener('click', () => openLightbox(state.lightboxIndex + 1));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal:not([hidden])').forEach((m) => closeModal(m.id));
                closeDrawer();
            }
            const lbOpen = !document.getElementById('lightbox-modal')?.hidden;
            if (lbOpen && e.key === 'ArrowLeft') openLightbox(state.lightboxIndex - 1);
            if (lbOpen && e.key === 'ArrowRight') openLightbox(state.lightboxIndex + 1);
        });

        // Contact helpers
        document.getElementById('btn-copy-address')?.addEventListener('click', async () => {
            const text = document.getElementById('contact-address')?.innerText.replace(/\n+/g, ', ').trim() || '';
            try {
                await navigator.clipboard.writeText(text);
                toast('Adresse copiée dans le presse-papiers.');
            } catch {
                toast('Copie manuelle : ' + text);
            }
        });

        // Legal & back to top
        document.getElementById('btn-open-legal')?.addEventListener('click', () => openModal('legal-modal'));
        document.getElementById('btn-back-top')?.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ---------------- GSAP ANIMATIONS ---------------- */
    function initAnimations() {
        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced || !window.gsap) return;

        const gsap = window.gsap;
        if (window.ScrollTrigger) {
            gsap.registerPlugin(window.ScrollTrigger);
        }

        // Entrée douce du Hero
        gsap.from('[data-hero-anim]', {
            y: 26,
            opacity: 0,
            duration: 0.85,
            stagger: 0.1,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
        });

        if (window.ScrollTrigger) {
            gsap.to('.hero-media img', {
                yPercent: 8,
                ease: 'none',
                scrollTrigger: {
                    trigger: '.hero',
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true,
                },
            });

            gsap.utils.toArray('.reveal').forEach((el) => {
                gsap.from(el, {
                    y: 22,
                    opacity: 0,
                    duration: 0.65,
                    ease: 'power2.out',
                    clearProps: 'transform,opacity',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 96%',
                        once: true,
                    },
                });
            });
            // Garantir la visibilité lors des sauts directs par ancre (#catalogue, #commander, etc.)
            const revealIfInView = () => {
                window.ScrollTrigger?.refresh();
                document.querySelectorAll('.reveal').forEach((el) => {
                    const rect = el.getBoundingClientRect();
                    if (rect.top < window.innerHeight * 1.15 && rect.bottom > -200) {
                        gsap.to(el, { y: 0, opacity: 1, duration: 0.35, overwrite: 'auto', clearProps: 'transform,opacity' });
                    }
                });
            };
            window.addEventListener('hashchange', () => setTimeout(revealIfInView, 120));
            document.addEventListener('click', (e) => {
                if (e.target.closest('a[href^="#"], [data-category-jump], [data-promo-category]')) {
                    setTimeout(revealIfInView, 350);
                }
            });
            ScrollTrigger.refresh();
        }
    }

    // Boot
    renderCartUI();
    bindEvents();
    // Synchro légère si le navigateur vient de recevoir une mise à jour admin
    fetch('api/public.php?action=bootstrap', { cache: 'no-store' })
        .then((r) => (r.ok ? r.json() : null))
        .then((fresh) => {
            if (fresh && fresh.ok && Array.isArray(fresh.products)) {
                state.products = fresh.products;
                state.categories = fresh.categories;
                state.settings = fresh.settings;
                renderCatalog();
                renderCartUI();
            }
        })
        .catch(() => { /* fallback silencieux vers les données SSR */ });

    window.addEventListener('load', initAnimations);
})();
