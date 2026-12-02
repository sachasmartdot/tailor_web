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

<aside class="cart-drawer" id="cartDrawer" aria-label="Your shopping cart" aria-hidden="true">
  <div class="cart-drawer__header">
    <h2>Your cart <span class="cart-drawer__count" id="cartDrawerCount">(<?= \App\Support\CartService::count() ?>)</span></h2>
    <a class="cart-drawer__checkout btn btn-primary" href="cart.php">Review &amp; checkout</a>
  </div>
  <p class="cart-drawer__status" id="cartDrawerStatus" role="status" aria-live="polite" hidden></p>
  <div class="cart-drawer__items" id="cartDrawerItems"></div>
  <div class="cart-drawer__footer">
    <div class="cart-drawer__total"><span>Subtotal</span><strong id="cartDrawerTotal"><?= e(formatPrice(\App\Support\CartService::total())) ?></strong></div>
    <a class="cart-drawer__continue" href="catalogue.php">Continue shopping</a>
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
