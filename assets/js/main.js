/* LV-RESTAURANT — Interactions côté client (sans dépendance externe) */
(function () {
    'use strict';

    const base = window.LV_BASE_URL || '/Lv-restaurant/';

    function toast(message, type) {
        const container = document.getElementById('toast');
        if (!container) return;
        const el = document.createElement('div');
        el.className = 'toast-msg' + (type === 'error' ? ' error' : '');
        el.textContent = message;
        container.appendChild(el);
        setTimeout(function () { el.remove(); }, 3600);
    }

    /* Menu mobile */
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('.site-header nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () { nav.classList.toggle('open'); });
        nav.addEventListener('click', function (event) {
            if (event.target.closest('a')) nav.classList.remove('open');
        });
    }

    /* Ajout au panier en AJAX ; repli navigateur si fetch échoue */
    document.addEventListener('submit', async function (event) {
        const form = event.target.closest('form.form-panier');
        if (!form) return;

        const button = form.querySelector('button[type="submit"]');
        if (button && button.dataset.loading === '1') {
            event.preventDefault();
            return;
        }
        if (button) button.dataset.loading = '1';

        event.preventDefault();
        try {
            const url = base.replace(/\/$/, '') + '/panier.php?ajax=1';
            const response = await fetch(url, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            });
            if (!response.ok) throw new Error('Réponse HTTP ' + response.status);
            const data = await response.json();
            if (!data.ok) throw new Error(data.message || 'Ajout impossible.');

            const badge = document.getElementById('cart-count');
            if (badge) badge.textContent = String(data.count || 0);
            toast(data.message || 'Ajouté au panier.', 'success');
            if (button) {
                const original = button.innerHTML;
                button.innerHTML = '✓ Ajouté';
                setTimeout(function () { button.innerHTML = original; }, 1300);
            }
        } catch (error) {
            /* Repli : envoi classique du formulaire */
            form.dataset.loading = 'failed';
            form.submit();
        } finally {
            if (button) button.dataset.loading = '0';
        }
    });

    /* Quantités : boutons +/- et saisie */
    document.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-qty-action]');
        if (!btn) return;
        const group = btn.closest('[data-qty-group]');
        if (!group) return;
        const input = group.querySelector('input[type="number"]');
        if (!input) return;
        const min = parseInt(input.min || '1', 10);
        const max = parseInt(input.max || '20', 10);
        let value = parseInt(input.value || String(min), 10);
        value = btn.dataset.qtyAction === 'plus' ? value + 1 : value - 1;
        input.value = String(Math.max(min, Math.min(max, value)));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    /* Modification automatique du panier après court délai */
    let qtyTimer = null;
    document.addEventListener('change', function (event) {
        const input = event.target.closest('form.form-qty input[name="quantite"]');
        if (!input) return;
        const form = input.closest('form');
        clearTimeout(qtyTimer);
        qtyTimer = setTimeout(function () { form.submit(); }, 450);
    });

    /* Champ adresse masqué en retrait sur la commande */
    function toggleAddress() {
        const mode = document.querySelector('input[name="mode_livraison"]:checked');
        const block = document.getElementById('adresse-block');
        if (!block) return;
        const needAddress = !mode || mode.value !== 'retrait';
        block.style.display = needAddress ? '' : 'none';
        const field = block.querySelector('input');
        if (field) field.required = needAddress;
    }
    document.addEventListener('change', function (event) {
        if (event.target && event.target.name === 'mode_livraison') toggleAddress();
    });
    toggleAddress();

    /* Recherche et filtres côté client sur la page menu */
    const search = document.getElementById('recherche-live');
    const cards = Array.from(document.querySelectorAll('.meal-card[data-search]'));
    const chips = Array.from(document.querySelectorAll('.chip[data-categorie]'));
    function applyFilters() {
        const term = (search ? search.value : '').trim().toLocaleLowerCase();
        const activeChip = chips.find(function (c) { return c.classList.contains('active'); });
        const cat = activeChip ? activeChip.dataset.categorie : '0';
        let visible = 0;
        cards.forEach(function (card) {
            const text = (card.dataset.search || '').toLocaleLowerCase();
            const catId = card.dataset.categorie || '0';
            const match = (!term || text.indexOf(term) !== -1) && (cat === '0' || catId === cat);
            card.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        const empty = document.getElementById('menu-empty');
        if (empty) empty.style.display = visible === 0 ? '' : 'none';
        const counter = document.getElementById('menu-count');
        if (counter) counter.textContent = String(visible);
    }
    if (search) search.addEventListener('input', applyFilters);
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            applyFilters();
        });
    });
    if (cards.length) applyFilters();

    /* Aperçu d'image dans les formulaires admin */
    document.addEventListener('change', function (event) {
        if (!event.target || event.target.name !== 'image') return;
        const file = event.target.files && event.target.files[0];
        const preview = document.getElementById('image-preview');
        if (!file || !preview) return;
        preview.src = URL.createObjectURL(file);
        preview.style.display = '';
    });

    /* Confirmations avant actions sensibles */
    document.addEventListener('submit', function (event) {
        const form = event.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm || 'Confirmer cette action ?')) {
            event.preventDefault();
        }
    });

    /* Empêche les doubles soumissions */
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!form.matches('form') || form.classList.contains('form-panier')) return;
        const button = form.querySelector('button[type="submit"]');
        if (!button) return;
        button.disabled = true;
        setTimeout(function () { button.disabled = false; }, 5000);
    });

    /* Animation d'apparition douce */
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.animationDelay = '0s';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });
        document.querySelectorAll('.reveal').forEach(function (el) { observer.observe(el); });
    }
})();
