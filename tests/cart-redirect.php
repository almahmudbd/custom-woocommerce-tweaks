<?php
// Run: php tests/cart-redirect.php (no WordPress installation required).
function add_action(...$args) {}
function add_filter(...$args) {}
function get_option($name, $default = false) { return $GLOBALS['state']['option']; }
function is_cart() { return $GLOBALS['state']['cart_page']; }
function is_admin() { return $GLOBALS['state']['admin']; }
function is_checkout() { return $GLOBALS['state']['checkout']; }
function is_wc_endpoint_url() { return $GLOBALS['state']['endpoint']; }
function WC() { return $GLOBALS['woocommerce']; }
function wc_get_checkout_url() { return 'https://example.test/checkout/'; }
function wp_safe_redirect($url) {
    // Stop before production's exit so each scenario can run in this process.
    throw new RuntimeException($url);
}

require dirname(__DIR__) . '/custom-woocommerce-tweaks-core.php';

$defaults = array(
    'option' => 'yes', 'cart_page' => true, 'admin' => false,
    'checkout' => false, 'endpoint' => false, 'empty' => false,
    'missing_cart' => false,
);
$cases = array(
    'non-empty cart redirects' => array(array(), true),
    'empty cart after failed payment does not loop' => array(array('empty' => true), false),
    'disabled setting' => array(array('option' => 'no'), false),
    'not a cart page' => array(array('cart_page' => false), false),
    'admin request' => array(array('admin' => true), false),
    'checkout also detected as cart' => array(array('checkout' => true), false),
    'payment endpoint also detected as cart' => array(array('checkout' => true, 'endpoint' => true), false),
    'other WooCommerce endpoint' => array(array('endpoint' => true), false),
    'cart not initialized' => array(array('missing_cart' => true), false),
);

foreach ($cases as $name => $case) {
    $GLOBALS['state'] = array_merge($defaults, $case[0]);
    $GLOBALS['woocommerce'] = (object) array('cart' => $GLOBALS['state']['missing_cart'] ? null : new class {
        public function is_empty() { return $GLOBALS['state']['empty']; }
    });
    $redirected = false;
    try {
        redirect_cart_page_to_checkout();
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== wc_get_checkout_url()) {
            throw $e;
        }
        $redirected = true;
    }
    if ($redirected !== $case[1]) {
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }
}
printf("PASS: %d cart redirect scenarios\n", count($cases));
