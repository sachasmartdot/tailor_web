(function () {
    'use strict';

    var panel = document.getElementById('cartDrawer');
    var list = document.getElementById('cartDrawerItems');
    var totalNode = document.getElementById('cartDrawerTotal');
    var countNode = document.getElementById('cartDrawerCount');
    var status = document.getElementById('cartDrawerStatus');
    var items = window.tailorCartItems || [];
    var csrfNode = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfNode ? csrfNode.content : '';

    if (!panel || !list) return;

    function money(value) {
        return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(value) || 0) + ' FCFA';
    }

    function safeImage(value) {
        var path = String(value || '');
        return /^(assets\/|https:\/\/)/i.test(path) ? path : '';
    }

    function post(data) {
        data.append('csrf', csrf);
        return fetch('cart_api.php', {
            method: 'POST', body: data, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            return response.json().then(function (body) {
                if (!response.ok || !body.ok) throw new Error(body.message || 'Cart update failed.');
                return body;
            });
        });
    }

    function updateView(result) {
        items = result.items || [];
        document.body.classList.toggle('has-cart', items.length > 0);
        var count = Number(result.count) || 0;
        document.querySelectorAll('.btn-outline-cart').forEach(function (link) {
            link.setAttribute('aria-label', 'Cart, ' + count + ' item(s)');
            var badge = link.querySelector('.badge-cart');
            if (count > 0 && !badge) {
                badge = document.createElement('span');
                badge.className = 'badge-cart';
                link.appendChild(document.createTextNode(' '));
                link.appendChild(badge);
            }
            if (badge) {
                badge.textContent = String(count);
                badge.hidden = count < 1;
            }
        });
        countNode.textContent = '(' + count + ')';
        totalNode.textContent = money(result.total);
        panel.setAttribute('aria-hidden', items.length ? 'false' : 'true');
        list.replaceChildren();

        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'cart-drawer-empty';
            empty.textContent = 'Your cart is empty. Browse garments to find something you love.';
            list.appendChild(empty);
            return;
        }

        items.forEach(function (item, index) {
            var row = document.createElement('article');
            row.className = 'cart-drawer-item';
            var imagePath = safeImage(item.image);
            if (imagePath) {
                var image = document.createElement('img');
                image.src = imagePath; image.alt = '';
                image.className = 'cart-drawer-item__image';
                row.appendChild(image);
            }
            var content = document.createElement('div');
            content.className = 'cart-drawer-item__content';
            var title = document.createElement('a');
            title.className = 'cart-drawer-item__title';
            title.href = 'article_detail.php?id=' + encodeURIComponent(item.model_id || '');
            title.textContent = item.title || 'Garment';
            content.appendChild(title);
            var options = document.createElement('p');
            options.className = 'cart-drawer-item__options';
            options.textContent = [item.couleur, item.taille, item.size_reference].filter(Boolean).join(' · ');
            content.appendChild(options);
            var price = document.createElement('p');
            price.className = 'cart-drawer-item__price';
            price.textContent = money(item.prix_unitaire || item.prix) + ' × ' + String(item.quantity || 1) + ' = ' + money(item.prix);
            content.appendChild(price);

            var controls = document.createElement('div');
            controls.className = 'cart-drawer-item__controls';
            var quantityLabel = document.createElement('label');
            quantityLabel.textContent = 'Qty';
            var quantity = document.createElement('input');
            quantity.type = 'number'; quantity.min = '1'; quantity.max = '20';
            quantity.value = String(item.quantity || 1);
            quantity.setAttribute('aria-label', 'Quantity for ' + (item.title || 'garment'));
            quantity.addEventListener('change', function () {
                var data = new FormData(); data.append('action', 'quantity');
                data.append('index', String(index)); data.append('quantity', quantity.value);
                post(data).then(updateView).catch(showError);
            });
            quantityLabel.appendChild(quantity);
            controls.appendChild(quantityLabel);
            var remove = document.createElement('button');
            remove.type = 'button'; remove.className = 'cart-drawer-remove'; remove.textContent = 'Remove';
            remove.addEventListener('click', function () {
                var data = new FormData(); data.append('action', 'remove'); data.append('index', String(index));
                post(data).then(updateView).catch(showError);
            });
            controls.appendChild(remove);
            content.appendChild(controls);

            var measurements = document.createElement('textarea');
            measurements.rows = 2; measurements.maxLength = 1000;
            measurements.placeholder = 'Measurements or notes for the tailor (optional)';
            measurements.setAttribute('aria-label', 'Measurements or notes for ' + (item.title || 'garment'));
            measurements.value = item.mesures || '';
            var measurementTimer;
            measurements.addEventListener('input', function () {
                window.clearTimeout(measurementTimer);
                measurementTimer = window.setTimeout(function () {
                    var data = new FormData(); data.append('action', 'measurements');
                    data.append('index', String(index)); data.append('mesures', measurements.value);
                    post(data).then(function (result) {
                        items = result.items || [];
                        totalNode.textContent = money(result.total);
                        status.textContent = 'Note saved.';
                        status.hidden = false;
                    }).catch(showError);
                }, 500);
            });
            content.appendChild(measurements);
            row.appendChild(content);
            list.appendChild(row);
        });
    }

    function showError(error) {
        status.textContent = error.message || 'An error occurred.';
        status.hidden = false;
    }

    // Keep the cart link useful and non-blocking: navigating is always possible.
    var customizeForm = document.getElementById('customizeForm');
    if (customizeForm) {
        customizeForm.addEventListener('submit', function (event) {
            event.preventDefault();
            status.hidden = true;
            var data = new FormData(customizeForm);
            data.append('action', 'add');
            var match = window.location.search.match(/[?&]id=([^&]+)/);
            if (!match) { showError(new Error('Could not identify this garment.')); return; }
            data.append('model_id', decodeURIComponent(match[1]));
            var submit = customizeForm.querySelector('[type="submit"]');
            if (submit) submit.disabled = true;
            post(data).then(function (result) {
                updateView(result);
                status.textContent = 'Added to your cart. You can keep browsing; your cart will stay here.';
                status.hidden = false;
            }).catch(showError).finally(function () { if (submit) submit.disabled = false; });
        });
    }

    updateView({
        items: items,
        count: items.reduce(function (sum, item) { return sum + Number(item.quantity || 1); }, 0),
        total: items.reduce(function (sum, item) { return sum + Number(item.prix || 0); }, 0)
    });
}());
