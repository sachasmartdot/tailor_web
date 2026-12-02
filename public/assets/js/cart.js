(function () {
    'use strict';

    var panel = document.getElementById('cartDrawer');
    var overlay = document.getElementById('cartDrawerOverlay');
    var list = document.getElementById('cartDrawerItems');
    var countBadges = document.querySelectorAll('[data-cart-count]');
    var totalNode = document.getElementById('cartDrawerTotal');
    var status = document.getElementById('cartDrawerStatus');
    var items = window.tailorCartItems || [];
    var csrfNode = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfNode ? csrfNode.content : '';

    if (!panel || !overlay || !list) return;

    function money(value) {
        return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(value) || 0) + ' FCFA';
    }

    function safeImage(value) {
        var path = String(value || '');
        return /^(assets\/|https:\/\/)/i.test(path) ? path : '';
    }

    function show() {
        panel.classList.add('is-open');
        overlay.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        document.body.classList.add('cart-drawer-open');
        var close = panel.querySelector('[data-cart-close]');
        if (close) close.focus();
    }

    function hide() {
        panel.classList.remove('is-open');
        overlay.hidden = true;
        panel.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('cart-drawer-open');
    }

    function post(data) {
        data.append('csrf', csrf);
        return fetch('cart_api.php', { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) { return response.json().then(function (body) { if (!response.ok || !body.ok) throw new Error(body.message || 'Mise à jour impossible.'); return body; }); });
    }

    function updateView(result) {
        items = result.items || [];
        countBadges.forEach(function (badge) {
            badge.textContent = result.count > 0 ? String(result.count) : '';
            badge.hidden = !(result.count > 0);
        });
        var cartLink = document.querySelector('.btn-outline-cart');
        if (cartLink) {
            cartLink.setAttribute('aria-label', 'Panier, ' + result.count + ' article(s)');
        }
        totalNode.textContent = money(result.total);
        list.replaceChildren();
        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'cart-drawer-empty';
            empty.textContent = 'Votre panier est vide.';
            list.appendChild(empty);
            return;
        }
        items.forEach(function (item, index) {
            var row = document.createElement('article');
            row.className = 'cart-drawer-item';
            var imagePath = safeImage(item.image);
            if (imagePath) {
                var image = document.createElement('img');
                image.src = imagePath;
                image.alt = '';
                image.className = 'cart-drawer-item__image';
                row.appendChild(image);
            }
            var content = document.createElement('div');
            content.className = 'cart-drawer-item__content';
            var title = document.createElement('strong');
            title.className = 'cart-drawer-item__title';
            title.textContent = item.title || 'Article';
            content.appendChild(title);
            var options = document.createElement('p');
            options.className = 'cart-drawer-item__options';
            options.textContent = [item.couleur, item.taille].filter(Boolean).join(' · ');
            content.appendChild(options);
            var unit = Number(item.prix_unitaire || item.prix || 0);
            var price = document.createElement('p');
            price.className = 'cart-drawer-item__price';
            price.textContent = money(unit) + ' × ' + String(item.quantity || 1) + ' = ' + money(item.prix);
            content.appendChild(price);

            var controls = document.createElement('div');
            controls.className = 'cart-drawer-item__controls';
            var quantityLabel = document.createElement('label');
            quantityLabel.textContent = 'Qté';
            var quantity = document.createElement('input');
            quantity.type = 'number';
            quantity.min = '1';
            quantity.max = '20';
            quantity.value = String(item.quantity || 1);
            quantity.setAttribute('aria-label', 'Quantité pour ' + (item.title || 'article'));
            quantity.addEventListener('change', function () {
                var data = new FormData(); data.append('action', 'quantity'); data.append('index', String(index)); data.append('quantity', quantity.value);
                post(data).then(updateView).catch(showError);
            });
            quantityLabel.appendChild(quantity);
            controls.appendChild(quantityLabel);
            var remove = document.createElement('button');
            remove.type = 'button'; remove.className = 'cart-drawer-remove'; remove.textContent = 'Supprimer';
            remove.addEventListener('click', function () {
                var data = new FormData(); data.append('action', 'remove'); data.append('index', String(index));
                post(data).then(updateView).catch(showError);
            });
            controls.appendChild(remove);
            content.appendChild(controls);

            var measurements = document.createElement('textarea');
            measurements.rows = 2;
            measurements.maxLength = 1000;
            measurements.placeholder = 'Mensurations ou consignes pour le tailleur (facultatif)';
            measurements.setAttribute('aria-label', 'Mensurations ou consignes pour ' + (item.title || 'article'));
            measurements.value = item.mesures || '';
            var measurementTimer;
            measurements.addEventListener('input', function () {
                window.clearTimeout(measurementTimer);
                measurementTimer = window.setTimeout(function () {
                    var data = new FormData(); data.append('action', 'measurements'); data.append('index', String(index)); data.append('mesures', measurements.value);
                    post(data).then(updateView).catch(showError);
                }, 500);
            });
            content.appendChild(measurements);
            row.appendChild(content);
            list.appendChild(row);
        });
    }

    function showError(error) {
        status.textContent = error.message || 'Une erreur est survenue.';
        status.hidden = false;
    }

    document.querySelectorAll('.btn-outline-cart').forEach(function (link) {
        link.addEventListener('click', function (event) { event.preventDefault(); show(); });
    });
    panel.querySelectorAll('[data-cart-close]').forEach(function (button) { button.addEventListener('click', hide); });
    overlay.addEventListener('click', hide);
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && panel.classList.contains('is-open')) hide(); });

    // Progressive enhancement: keep the no-JavaScript POST flow working, but add
    // the item in the background and open the persistent drawer when JS is available.
    var customizeForm = document.getElementById('customizeForm');
    if (customizeForm) {
        customizeForm.addEventListener('submit', function (event) {
            event.preventDefault();
            status.hidden = true;
            var data = new FormData(customizeForm);
            data.append('action', 'add');
            var match = window.location.search.match(/[?&]id=([^&]+)/);
            if (!match) { showError(new Error('Impossible d’identifier cet article.')); return; }
            data.append('model_id', decodeURIComponent(match[1]));
            post(data).then(function (result) { updateView(result); show(); }).catch(function (error) { showError(error); });
        });
    }

    updateView({ items: items, count: items.reduce(function (sum, item) { return sum + Number(item.quantity || 1); }, 0), total: items.reduce(function (sum, item) { return sum + Number(item.prix || 0); }, 0) });
}());
