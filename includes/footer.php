</main>

<footer class="site-footer">
  <div class="container site-footer__inner">
    <p class="site-footer__brand">Tailor Platform</p>
    <p class="site-footer__text">Made-to-measure clothing from independent tailors.</p>
    <nav class="site-footer__links" aria-label="Footer">
      <a href="catalogue.php">Garments</a>
      <a href="tailors.php">Tailors</a>
    </nav>
  </div>
</footer>

<div class="cart-drawer-overlay" id="cartDrawerOverlay" hidden></div>
<aside class="cart-drawer" id="cartDrawer" aria-label="Panier" aria-hidden="true" aria-modal="true" role="dialog">
  <div class="cart-drawer__header">
    <h2>Votre panier <span class="cart-drawer__count">(<?= \App\Support\CartService::count() ?>)</span></h2>
    <button type="button" class="cart-drawer__close" data-cart-close aria-label="Fermer le panier">&times;</button>
  </div>
  <p class="cart-drawer__status" id="cartDrawerStatus" role="status" hidden></p>
  <div class="cart-drawer__items" id="cartDrawerItems"></div>
  <div class="cart-drawer__footer">
    <div class="cart-drawer__total"><span>Total</span><strong id="cartDrawerTotal"><?= e(formatPrice(\App\Support\CartService::total())) ?></strong></div>
    <a class="btn btn-primary cart-drawer__checkout" href="cart.php">Voir le panier et payer</a>
    <button type="button" class="btn btn-outline-secondary cart-drawer__continue" data-cart-close>Continuer mes achats</button>
  </div>
</aside>
<script>window.tailorCartItems = <?= json_encode(array_values(\App\Support\CartService::getItems()), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js" defer></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-auth-compat.js" defer></script>
<script src="assets/js/google-auth.js" defer></script>
<script src="assets/js/cart.js" defer></script>
</body>
</html>
