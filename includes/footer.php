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
    <a class="cart-drawer__checkout btn btn-primary" href="cart.php" id="openCheckout" data-checkout-open>Review &amp; checkout</a>
  </div>
  <p class="cart-drawer__status" id="cartDrawerStatus" role="status" aria-live="polite" hidden></p>
  <div class="cart-drawer__items" id="cartDrawerItems"></div>
  <div class="cart-drawer__footer">
    <div class="cart-drawer__total"><span>Subtotal</span><strong id="cartDrawerTotal"><?= e(formatPrice(\App\Support\CartService::total())) ?></strong></div>
    <a class="cart-drawer__continue" href="catalogue.php">Continue shopping</a>
  </div>
</aside>

<div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content checkout-modal">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="checkoutModalTitle">Review &amp; checkout</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="checkout-modal__summary">
          <h3 class="h6">Order summary</h3>
          <div id="checkoutSummaryItems"></div>
          <div class="checkout-modal__total"><span>Total to pay</span><strong id="checkoutSummaryTotal">0 FCFA</strong></div>
        </div>
        <form id="checkoutForm" class="mt-3">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <label class="form-label fw-semibold" for="checkoutPhone">Phone number to charge</label>
          <input type="tel" class="form-control" id="checkoutPhone" name="telephone" placeholder="6XXXXXXXX" inputmode="tel" autocomplete="tel-national" pattern="6[0-9]{8}" maxlength="9" required>
          <div class="form-text mb-3">Cameroon mobile number, 9 digits, starting with 6.</div>
          <p class="mb-2 fw-semibold">Choose your payment method</p>
          <div class="checkout-modal__methods">
            <button type="submit" class="btn btn-momo" name="operateur" value="mtn">MTN Mobile Money</button>
            <button type="submit" class="btn btn-orange" name="operateur" value="orange">Orange Money</button>
          </div>
        </form>
        <div id="checkoutStatus" class="checkout-modal__status" role="status" aria-live="polite" hidden></div>
        <button type="button" id="checkoutCheckAgain" class="btn btn-outline-secondary btn-sm mt-3" hidden>Check payment status again</button>
        <div id="checkoutReceiptLinks" class="checkout-modal__receipts" aria-live="polite"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Continue shopping</button>
        <a href="client_orders.php" id="checkoutOrdersLink" class="btn btn-primary" hidden>View my orders</a>
      </div>
    </div>
  </div>
</div>

<script>window.tailorIsAuthenticated = <?= isset($_SESSION['user']) ? 'true' : 'false' ?>; window.tailorCartItems = <?= json_encode(array_values(\App\Support\CartService::getItems()), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js" defer></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-auth-compat.js" defer></script>
<script src="assets/js/google-auth.js" defer></script>
<script src="assets/js/cart.js" defer></script>
</body>
</html>
