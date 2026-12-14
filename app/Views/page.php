<?php
// AI disclosure: Codex generated this shared storefront view and design revision.
$titles = [
    'catalog' => 'Shop supplies', 'product' => $product['name'] ?? 'Product details', 'cart' => 'Your cart', 'signin' => 'Sign in',
    'register' => 'Create an account', 'account' => 'Your account',
    'order' => 'Order details', 'admin' => 'Administration', 'notfound' => 'Page not found', 'ai-declaration' => 'AI declaration',
];
$title = $titles[$page] ?? $titles['notfound'];
$label = static fn ($value): string => ucfirst(str_replace('_', ' ', (string) $value));
$decimal = static fn ($cents): string => number_format((int) $cents / 100, 2, '.', '');
$media = static function (?string $key): ?string {
    return $key && preg_match('/^[a-z0-9-]+$/D', $key) &&
        is_file(ROOT . '/public/media/products/' . $key . '.webp') ? 'media/products/' . $key . '.webp' : null;
};
$section = static function (string $destination, string $caption) use ($page): void {
    ?><a href="<?= e(url($destination)) ?>"<?= $page === $destination ? ' aria-current="page"' : '' ?>><?= e($caption) ?></a><?php
};
$catalogCategories = [
    'Protective wear' => ['nitrile-gloves', 'Gloves and masks for everyday protection.'],
    'Wound care' => ['gauze', 'Dressings and bandages for your care kit.'],
    'Diagnostics' => ['bp-monitor', 'Monitoring essentials for clinics and home.'],
];
$disclosureAreas = [
    'catalog' => 'Catalogue layout, search, category links, product cards and illustrative imagery',
    'product' => 'Product layout, stock and pricing display, and basket controls',
    'cart' => 'Basket, form validation, totals and hosted-payment integration',
    'signin' => 'Form, session and credential handling',
    'register' => 'Registration form, account creation and validation',
    'account' => 'Account, licence review application and order history',
    'order' => 'Order totals, tracking timeline, payment status and reorder flow',
    'admin' => 'Inventory, expiry alerts, account approval and fulfilment tools',
    'notfound' => 'Shared error layout and return navigation',
    'ai-declaration' => 'The layout of this page',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | MedSupply</title>
    <link rel="stylesheet" href="site.css">
    <link rel="icon" type="image/svg+xml" href="media/medsupply-mark.svg">
</head>
<body class="<?= $page === 'catalog' && $search === '' && $category === '' ? 'storefront' : '' ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="topbar"><div class="wrap topbar-inner">
    <a class="brand" href="<?= e(url('catalog')) ?>">
        <img src="media/medsupply.svg" alt="MedSupply" width="235" height="50">
    </a>
    <nav class="nav" aria-label="Main navigation">
        <?php $section('catalog', 'Shop'); ?>
        <a class="nav-clinic" href="<?= e(url('account')) ?>"><?= $user ? 'Orders' : 'For clinics & pharmacies' ?></a>
        <?php if (($user['role'] ?? '') === 'admin') { $section('admin', 'Admin'); } ?>
        <?php if ($user) { $section('account', 'Account'); } else { $section('signin', 'Sign in'); } ?>
        <?php if (!$user) { ?><a class="nav-create" href="<?= e(url('register')) ?>"<?= $page === 'register' ? ' aria-current="page"' : '' ?>>Create account</a><?php } ?>
        <a class="cart-link" href="<?= e(url('cart')) ?>"<?= $page === 'cart' ? ' aria-current="page"' : '' ?>>Cart <span><?= e($cartCount) ?></span></a>
    </nav>
</div></header>

<aside class="disclosure-bar" aria-label="AI contribution">
    <details class="wrap">
        <summary>AI declaration: 55% AI · 45% me (overall project)</summary>
        <p>I came up with the idea, features and business rules, and directed the build. AI tools (Codex, Claude and ChatGPT) wrote the code to my specifications, helped me debug and deploy, and polished some of my website text. Product and hero images were made with AI image tools. On this page, AI tools built the <?= e(lcfirst($disclosureAreas[$page] ?? $disclosureAreas['notfound'])) ?>. <a class="text-link" href="<?= e(url('ai-declaration')) ?>">Read the full AI declaration</a></p>
    </details>
</aside>
<main id="main" class="wrap content">
<?php if (!empty($notice)): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif; ?>
<?php if (!empty($error)): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>

<?php switch ($page): case 'catalog': ?>
<?php if ($search === '' && $category === ''): ?>
<section class="hero" aria-labelledby="hero-title">
    <img class="hero-photo" src="media/clinic-supplies.webp" alt="" width="900" height="600" fetchpriority="high">
    <div class="hero-copy">
        <h1 id="hero-title">Find the supplies you need.</h1>
        <p>Medical essentials for clinics, pharmacies and home care. Shop by the pack or order in bulk.</p>
        <form class="hero-search" method="get" action="./" role="search" aria-label="Search the shop">
            <input type="hidden" name="page" value="catalog">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.5"/><path d="m16 16 4.2 4.2"/></svg>
            <label class="sr" for="hero-search">Search the shop</label>
            <input id="hero-search" name="search" type="search" placeholder="Try nitrile gloves or gauze" maxlength="100" required>
            <button type="submit">Search</button>
        </form>
        <nav class="hero-chips" aria-label="Popular categories">
            <?php foreach ($catalogCategories as $name => $item): ?>
                <a href="<?= e(url('catalog', ['category' => $name])) ?>"><?= e($name) ?></a>
            <?php endforeach; ?>
            <a href="#supplies">All supplies</a>
        </nav>
    </div>
</section>
<section class="category-section" aria-labelledby="by-category">
    <div class="heading-row"><h2 id="by-category">Shop by category</h2><a class="text-link" href="#supplies">All supplies <span aria-hidden="true">↗</span></a></div>
    <div class="category-grid">
    <?php foreach ($catalogCategories as $name => [$asset, $summary]): ?>
        <a class="category-card" href="<?= e(url('catalog', ['category' => $name])) ?>">
            <img src="<?= e($media($asset)) ?>" alt="" width="384" height="512" loading="lazy">
            <div><h3><?= e($name) ?></h3><p><?= e($summary) ?></p></div>
            <span class="category-arrow" aria-hidden="true">↗</span>
        </a>
    <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<section aria-labelledby="supplies" class="catalog-section">
    <div class="heading-row"><div><h2 id="supplies"><?= e($search !== '' ? 'Search results' : ($category !== '' ? $category : 'Shop all supplies')) ?></h2></div><p class="muted"><?= count($products) ?> <?= count($products) === 1 ? 'product' : 'products' ?></p></div>
    <?php
    $catalogUrl = url('catalog');
    $route = [];
    parse_str(parse_url($catalogUrl, PHP_URL_QUERY) ?: '', $route);
    $formUrl = explode('?', $catalogUrl, 2)[0];
    ?>
    <form method="get" action="<?= e($formUrl !== '' ? $formUrl : '#supplies') ?>" class="filter" role="search">
        <?php foreach ($route as $key => $value): if (is_scalar($value) && !in_array($key, ['search', 'category'], true)): ?>
            <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
        <?php endif; endforeach; ?>
        <label>Search supplies<input type="search" name="search" value="<?= e($search) ?>" placeholder="Search by item name"></label>
        <label>Category<select name="category"><option value="">All categories</option>
            <?php foreach ($categories as $choice): $choice = is_array($choice) ? $choice['category'] : $choice; ?>
                <option value="<?= e($choice) ?>"<?= (string) $category === (string) $choice ? ' selected' : '' ?>><?= e($choice) ?></option>
            <?php endforeach; ?>
        </select></label>
        <button type="submit">Apply filters</button>
        <?php if ((string) $search !== '' || (string) $category !== ''): ?><a class="text-link" href="<?= e(url('catalog')) ?>">Clear</a><?php endif; ?>
    </form>
    <?php if (!$products): ?><p class="empty">No products match those filters. Try a different search or category.</p><?php endif; ?>
    <div class="product-grid">
    <?php foreach ($products as $product): $id = (int) $product['id']; $inStock = (int) $product['stock'] > 0; ?>
        <article class="product">
            <?php if ($photo = $media($product['asset_key'] ?? null)): ?>
            <a class="product-photo" href="<?= e(url('product', ['id' => $id])) ?>" aria-label="<?= e($product['name']) ?>">
                <img src="<?= e($photo) ?>" alt="" width="384" height="512" loading="lazy" decoding="async">
            </a>
            <?php endif; ?>
            <div class="product-body">
                <span class="badge"><?= e($product['category']) ?></span>
                <div class="product-meta"><?= e($product['pack']) ?> · <?= $inStock ? e($product['stock']) . ' in stock' : 'Out of stock' ?></div>
                <h3><a class="text-link" href="<?= e(url('product', ['id' => $id])) ?>"><?= e($product['name']) ?></a></h3>
                <p><?= e($product['description']) ?></p>
                <?php if (!empty($product['expiry'])): ?><p class="muted small">Expires <?= e($product['expiry']) ?></p><?php endif; ?>
                <div class="product-spacer"></div>
                <div class="entry-price"><?= e(money((int) $product['price'])) ?></div>
                <?php if ((int) $product['bulk_min'] > 0): ?><p class="muted small">Business rate: <?= e(money((int) $product['bulk_price'])) ?> each at <?= e($product['bulk_min']) ?>+</p><?php endif; ?>
                <form method="post" action="<?= e(url('catalog', ['search' => $search, 'category' => $category])) ?>" class="product-form">
                    <?= csrf() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id" value="<?= e($id) ?>">
                    <label class="sr" for="qty-<?= e($id) ?>">Quantity for <?= e($product['name']) ?></label>
                    <input id="qty-<?= e($id) ?>" type="number" inputmode="numeric" name="quantity" value="1" min="1" max="<?= e(max(1, (int) $product['stock'])) ?>" required<?= !$inStock ? ' disabled' : '' ?>>
                    <button type="submit"<?= !$inStock ? ' disabled' : '' ?>><?= $inStock ? 'Add to cart' : 'Unavailable' ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<?php if ($search === '' && $category === ''): ?>
<section class="business-strip panel" aria-labelledby="for-clinics">
    <div><h2 id="for-clinics">Ordering for a clinic or pharmacy?</h2>
    <p class="muted">Get verified for bulk pricing and reorder from your account.</p></div>
    <a class="button" href="<?= e(url('account')) ?>">Business account</a>
</section>
<?php endif; ?>

<?php break; case 'product': $available = (int) $product['stock'] > 0; ?>
<header class="page-head">
    <a class="text-link" href="<?= e(url('catalog')) ?>">Back to catalog</a>
    <p class="eyebrow"><?= e($product['category']) ?></p>
    <h1><?= e($product['name']) ?></h1>
    <p><?= e($product['description']) ?></p>
</header>
<div class="two-col">
    <section class="panel" aria-labelledby="pack-details">
        <?php if ($photo = $media($product['asset_key'] ?? null)): ?>
            <figure class="detail-photo"><img src="<?= e($photo) ?>" alt="<?= e($product['name']) ?>" width="384" height="512">
                <figcaption class="muted small">Illustrative product photo</figcaption>
            </figure>
        <?php endif; ?>
        <h2 id="pack-details">Pack details</h2>
        <dl class="totals">
            <div><dt>Pack size</dt><dd><?= e($product['pack']) ?></dd></div>
            <div><dt>Availability</dt><dd><?= $available ? e($product['stock']) . ' available' : 'Out of stock' ?></dd></div>
            <?php if ($product['expiry']): ?><div><dt>Expiry</dt><dd><time datetime="<?= e($product['expiry']) ?>"><?= e($product['expiry']) ?></time></dd></div><?php endif; ?>
        </dl>
        <p class="muted small">Quantities refer to full packs, not individual units.</p>
    </section>
    <section class="panel" aria-labelledby="product-buy">
        <h2 id="product-buy">Order supplies</h2>
        <p class="entry-price"><?= e(money($product['price'])) ?> per pack</p>
        <?php if (($user['business_status'] ?? '') === 'approved'): ?>
            <p class="muted">Your business rate is <?= e(money($product['bulk_price'])) ?> per pack when you order <?= e($product['bulk_min']) ?> or more.</p>
        <?php else: ?>
            <p class="muted">Verified clinics and pharmacies can access bulk pricing. <a class="text-link" href="<?= e(url('account')) ?>">Apply for a business account</a>.</p>
        <?php endif; ?>
        <?php if ($available): ?>
        <form method="post" action="<?= e(url('product', ['id' => $product['id']])) ?>" class="stack form">
            <?= csrf() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= e($product['id']) ?>">
            <label>How many packs?<input type="number" inputmode="numeric" name="quantity" value="1" min="1" max="<?= e(min(999, (int) $product['stock'])) ?>" required></label>
            <button type="submit">Add to cart</button>
        </form>
        <?php else: ?><p class="problem">This supply is currently out of stock.</p><?php endif; ?>
    </section>
</div>

<?php break; case 'cart': $lines = $quote['lines'] ?? []; $cartValid = true; ?>
<header class="page-head"><p class="eyebrow">Checkout</p><h1>Your cart</h1><p>Review your quantities and delivery details before placing your order.</p></header>
<?php if (!$lines): ?>
    <section class="empty"><h2>Your cart is empty</h2><p>Add supplies to see your order total.</p><a class="button" href="<?= e(url('catalog')) ?>">Browse supplies</a></section>
<?php else: ?>
<div class="two-col">
<section aria-label="Items in cart" class="stack">
    <?php foreach ($lines as $line):
        $product = is_array($line['product']) ? $line['product'] : ['name' => $line['product']];
        $itemName = $product['name'] ?? 'Unavailable item';
        $cartValid = $cartValid && !empty($line['valid']);
        $lineId = (int) $line['id'];
    ?>
        <article class="panel cart-item">
            <div><h2><?= e($itemName) ?></h2>
                <p class="muted"><?= e(money((int) $line['price'])) ?> each<?= !empty($line['bulk']) ? ' · business rate' : '' ?></p>
                <?php if (empty($line['valid'])): ?><p class="problem">This quantity is unavailable. Adjust or remove it to continue.</p><?php endif; ?>
            </div>
            <div class="cart-quantity">
                <form method="post" action="<?= e(url('cart')) ?>" class="cart-quantity">
                    <?= csrf() ?>
                    <input type="hidden" name="action" value="quantity">
                    <input type="hidden" name="id" value="<?= e($lineId) ?>">
                    <label for="line-<?= e($lineId) ?>">Quantity<input id="line-<?= e($lineId) ?>" name="quantity" type="number" min="0" value="<?= e($line['quantity']) ?>" required></label>
                    <button class="secondary" type="submit">Update</button>
                </form>
                <form method="post" action="<?= e(url('cart')) ?>">
                    <?= csrf() ?>
                    <input type="hidden" name="action" value="quantity">
                    <input type="hidden" name="id" value="<?= e($lineId) ?>">
                    <input type="hidden" name="quantity" value="0">
                    <button class="text-button" type="submit">Remove<span class="sr"> <?= e($itemName) ?></span></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    <a class="text-link" href="<?= e(url('catalog')) ?>">Continue shopping</a>
</section>
<aside class="panel checkout">
    <h2>Order summary</h2>
    <dl class="totals">
        <div><dt>Subtotal</dt><dd><?= e(money((int) $quote['subtotal'])) ?></dd></div>
        <div><dt>Delivery</dt><dd><?= e(money((int) $quote['delivery'])) ?></dd></div>
        <div class="grand-total"><dt>Total</dt><dd><?= e(money((int) $quote['total'])) ?></dd></div>
    </dl>
    <?php if (!$user): ?>
        <p>Sign in or create an account to place your order.</p>
        <a class="button" href="<?= e(url('signin')) ?>">Sign in</a>
    <?php elseif ($cartValid): ?>
        <form method="post" action="<?= e(url('cart')) ?>" class="stack form">
            <?= csrf() ?>
            <input type="hidden" name="action" value="checkout">
            <label>Delivery address<textarea name="address" rows="3" maxlength="220" required placeholder="Street address and area"></textarea></label>
            <label>Payment method<select name="method"><option value="momo">Mobile money</option><option value="card">Card</option></select></label>
            <?php if ($hostedPayment): ?>
            <p class="muted small">You’ll continue on Paystack. No funds will be collected and this order won’t ship.</p>
            <button type="submit">Continue to Paystack</button>
            <?php else: ?>
            <input type="hidden" name="outcome" value="approved">
            <p class="muted small">No payment will be collected and this order won’t ship.</p>
            <button type="submit">Place order</button>
            <?php endif; ?>
        </form>
    <?php else: ?><p class="problem">Fix unavailable items before checkout.</p><?php endif; ?>
</aside>
</div>
<?php endif; ?>

<?php break; case 'signin': case 'register': $newAccount = $page === 'register'; ?>
<div class="auth">
    <header class="page-head"><p class="eyebrow">MedSupply account</p><h1><?= e($title) ?></h1><p><?= $newAccount ? 'Create an account to place orders and track deliveries.' : 'Sign in to manage your orders and account.' ?></p></header>
    <form method="post" action="<?= e(url($page)) ?>" class="panel form stack">
        <?= csrf() ?><input type="hidden" name="action" value="<?= e($page) ?>">
        <?php if ($newAccount): ?><label>Name<input name="name" autocomplete="name" maxlength="120" required autofocus></label><?php endif; ?>
        <label>Email address<input type="email" name="email" autocomplete="username" maxlength="254" required<?= $newAccount ? '' : ' autofocus' ?>></label>
        <label>Password<input type="password" name="password" autocomplete="<?= $newAccount ? 'new-password' : 'current-password' ?>"<?= $newAccount ? ' minlength="8"' : '' ?> required></label>
        <button type="submit"><?= e($title) ?></button>
        <p class="muted"><?= $newAccount ? 'Already have an account?' : 'New here?' ?> <a class="text-link" href="<?= e(url($newAccount ? 'signin' : 'register')) ?>"><?= $newAccount ? 'Sign in' : 'Create an account' ?></a></p>
    </form>
</div>

<?php break; case 'account': $businessStatus = $user['business_status'] ?? 'none'; ?>
<header class="page-head heading-row"><div><p class="eyebrow">Your workspace</p><h1>Your account</h1><p><?= e($user['name'] ?? '') ?> · <?= e($user['email'] ?? '') ?></p></div>
    <form method="post" action="<?= e(url('account')) ?>"><?= csrf() ?><input type="hidden" name="action" value="signout"><button class="secondary" type="submit">Sign out</button></form>
</header>
<div class="two-col">
<section class="panel" aria-labelledby="orders">
    <h2 id="orders">Order history</h2>
    <?php if (!$orders): ?><p class="muted">You haven’t placed any orders yet.</p><a class="text-link" href="<?= e(url('catalog')) ?>">Browse supplies</a><?php endif; ?>
    <ul class="clean-list">
    <?php foreach ($orders as $history): ?>
        <li class="row"><div><a class="text-link" href="<?= e(url('order', ['id' => $history['id']])) ?>"><?= e($history['reference']) ?></a><p class="muted small"><?= e($history['created_at']) ?></p></div><span class="badge"><?= e($label($history['status'])) ?></span><strong><?= e(money((int) $history['total'])) ?></strong></li>
    <?php endforeach; ?>
    </ul>
</section>
<section class="panel" aria-labelledby="business">
    <h2 id="business">Business account</h2>
    <p>Approved business profiles are eligible for bulk rates on qualifying quantities.</p>
    <?php if (in_array($businessStatus, ['approved','pending'], true)): ?>
        <p class="status-note"><span class="badge"><?= e($label($businessStatus)) ?></span> <?= $businessStatus === 'approved' ? 'Your business account is active.' : 'Your application is under review.' ?></p>
    <?php else: ?>
        <?php if ($businessStatus === 'rejected'): ?><p class="status-note"><span class="badge">Rejected</span> You can submit another application.</p><?php endif; ?>
        <form method="post" action="<?= e(url('account')) ?>" class="stack form">
            <?= csrf() ?><input type="hidden" name="action" value="apply">
            <label>Registered business name<input name="business_name" maxlength="120" required></label>
            <label>Licence reference<input name="licence" maxlength="80" required></label>
            <button type="submit">Apply for business pricing</button>
        </form>
    <?php endif; ?>
</section>
</div>

<?php break; case 'order': ?>
<header class="page-head heading-row">
    <div><a class="text-link" href="<?= e(url('account')) ?>">Back to orders</a><p class="eyebrow">Order details</p><h1><?= e($order['reference']) ?></h1><p><span class="badge"><?= e($label($order['status'])) ?></span></p></div>
    <?php if (($user['business_status'] ?? '') === 'approved' && in_array($order['payment_status'], ['Test paid', 'Paystack paid'], true)): ?>
    <form method="post" action="<?= e(url('order', ['id' => $order['id']])) ?>">
        <?= csrf() ?><input type="hidden" name="action" value="reorder"><input type="hidden" name="id" value="<?= e($order['id']) ?>">
        <button class="secondary" type="submit">Add items to cart again</button>
    </form>
    <?php endif; ?>
</header>
<div class="two-col">
    <section class="panel" aria-labelledby="ordered"><h2 id="ordered">Items ordered</h2>
        <ul class="clean-list">
        <?php foreach ($order['items'] as $item): ?>
            <li class="row"><div><strong><?= e($item['product_name']) ?></strong><p class="muted small">Quantity: <?= e($item['quantity']) ?></p></div><span><?= e(money((int) $item['price'])) ?> each</span></li>
        <?php endforeach; ?>
        </ul>
        <dl class="totals"><div class="grand-total"><dt>Total</dt><dd><?= e(money((int) $order['total'])) ?></dd></div></dl>
        <h3>Payment</h3><p><?= e(match ($order['payment_status']) {
            'Test paid', 'Paystack paid' => 'Confirmed · no charge made',
            'Paystack pending' => 'Awaiting confirmation',
            'Paystack failed' => 'Payment unsuccessful',
            default => 'Not confirmed',
        }) ?></p>
        <?php if ($hostedPayment && $order['payment_status'] === 'Paystack pending' && (int)$order['user_id'] === (int)$user['id']): ?>
            <p class="muted small">Payment isn’t confirmed yet. If you have paid, check the status before trying again.</p>
            <?php if ($link = ($_SESSION['payment_links'][$order['id']] ?? null)): ?>
            <a class="button secondary" href="<?= e($link) ?>">Resume Paystack checkout</a>
            <?php endif; ?>
            <form method="post" action="<?= e(url('order', ['id' => $order['id']])) ?>">
                <?= csrf() ?><input type="hidden" name="action" value="verify_payment"><input type="hidden" name="id" value="<?= e($order['id']) ?>">
                <button type="submit">Check payment status</button>
            </form>
        <?php endif; ?>
        <h3>Delivery address</h3><p class="address"><?= e($order['address']) ?></p>
    </section>
    <section class="panel" aria-labelledby="tracking"><h2 id="tracking">Order tracking</h2>
        <ol class="timeline">
        <?php foreach ($order['events'] as $event): ?>
            <li><strong><?= e($label($event['status'])) ?></strong><span class="muted small"><?= e($event['occurred_at']) ?></span></li>
        <?php endforeach; ?>
        </ol>
    </section>
</div>

<?php break; case 'admin': $editing = $editProduct ?? null; ?>
<header class="page-head"><p class="eyebrow">Staff workspace</p><h1>Administration</h1><p>Manage inventory, review business applications, and update order tracking.</p></header>
<nav class="jump-links" aria-label="Administration sections"><a href="#inventory">Inventory</a><a href="#expiry-alerts">Expiry alerts</a><a href="#applications">Applications</a><a href="#fulfilment">Order fulfilment</a></nav>
<div class="two-col admin-cols">
<section class="panel" aria-labelledby="inventory">
    <div class="heading-row"><h2 id="inventory">Inventory</h2><span class="badge"><?= count($products) ?> items</span></div>
    <ul class="clean-list">
    <?php foreach ($products as $entry): ?>
        <li class="row">
            <div><strong><?= e($entry['name']) ?></strong><p class="muted small"><?= e($entry['category']) ?> · <?= e($entry['stock']) ?> in stock · <?= e(money((int) $entry['price'])) ?></p></div>
            <span class="badge"><?= !empty($entry['active']) ? 'Active' : 'Inactive' ?></span>
            <a class="text-link" href="<?= e(url('admin', ['id' => $entry['id']])) ?>#product-form">Edit<span class="sr"> <?= e($entry['name']) ?></span></a>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<section class="panel" aria-labelledby="product-form">
    <div class="heading-row"><h2 id="product-form"><?= $editing ? 'Edit product' : 'Add a product' ?></h2><?php if ($editing): ?><a class="text-link" href="<?= e(url('admin')) ?>#product-form">Cancel edit</a><?php endif; ?></div>
    <form class="form stack" method="post" action="<?= e(url('admin', $editing ? ['id' => $editing['id']] : [])) ?>">
        <?= csrf() ?><input type="hidden" name="action" value="save_product">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= e($editing['id']) ?>"><?php endif; ?>
        <label>Product name<input name="name" value="<?= e($editing['name'] ?? '') ?>" maxlength="120" required></label>
        <div class="field-grid">
            <label>Category<select name="category" required>
                <option value="">Choose a category</option>
                <?php foreach ($categories as $option): ?>
                    <option value="<?= e($option) ?>"<?= ($editing['category'] ?? '') === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Pack size<input name="pack" value="<?= e($editing['pack'] ?? '') ?>" maxlength="60" placeholder="e.g. Box of 20" required></label>
        </div>
        <label>Description<textarea name="description" rows="3" maxlength="500" required><?= e($editing['description'] ?? '') ?></textarea></label>
        <div class="field-grid">
            <label>Retail price (GHS)<input type="number" inputmode="decimal" name="price" min="0.01" step="0.01" value="<?= $editing ? e($decimal($editing['price'])) : '' ?>" required></label>
            <label>Bulk price (GHS)<input type="number" inputmode="decimal" name="bulk_price" min="0.01" step="0.01" value="<?= $editing ? e($decimal($editing['bulk_price'])) : '' ?>" required></label>
            <label>Bulk minimum<input type="number" inputmode="numeric" name="bulk_min" min="1" max="999" value="<?= e($editing['bulk_min'] ?? 5) ?>" required></label>
            <label>Available stock<input type="number" inputmode="numeric" name="stock" min="0" max="999999" value="<?= e($editing['stock'] ?? 0) ?>" required></label>
        </div>
        <label>Expiry date<input type="date" name="expiry" value="<?= e($editing['expiry'] ?? '') ?>"></label>
        <label class="checkbox"><input type="checkbox" name="active" value="1"<?= !$editing || !empty($editing['active']) ? ' checked' : '' ?>> Show in the catalog</label>
        <button type="submit">Save product</button>
    </form>
</section>
</div>
<section class="panel admin-section" aria-labelledby="expiry-alerts">
    <div class="heading-row"><h2 id="expiry-alerts">Expiry alerts</h2><span class="badge"><?= count($expiryAlerts) ?> items</span></div>
    <p class="muted">Stock already expired or due to expire within 30 days. Review and remove expired items from physical inventory.</p>
    <?php if (!$expiryAlerts): ?><p class="muted">No stock requires expiry review.</p><?php endif; ?>
    <ul class="clean-list">
    <?php foreach ($expiryAlerts as $item): ?>
        <li class="row">
            <div><strong><?= e($item['name']) ?></strong><p class="muted small"><?= e($item['stock']) ?> in stock · <time datetime="<?= e($item['expiry']) ?>"><?= e($item['expiry']) ?></time></p></div>
            <span class="badge"><?= $item['expired'] ? 'Expired' : 'Expires soon' ?></span>
            <a class="text-link" href="<?= e(url('admin', ['id' => $item['id']])) ?>#product-form">Review<span class="sr"> <?= e($item['name']) ?></span></a>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<section class="panel admin-section" aria-labelledby="applications">
    <h2 id="applications">Business applications</h2>
    <?php if (!$applications): ?><p class="muted">No business applications yet.</p><?php endif; ?>
    <ul class="clean-list">
    <?php foreach ($applications as $application): ?>
        <li class="row">
            <div><strong><?= e($application['business_name']) ?></strong><p class="muted small"><?= e($application['name']) ?> · <?= e($application['licence']) ?></p></div>
            <span class="badge"><?= e($label($application['business_status'])) ?></span>
            <?php if ($application['business_status'] === 'pending'): ?>
            <form class="button-row" method="post" action="<?= e(url('admin')) ?>">
                <?= csrf() ?><input type="hidden" name="action" value="review"><input type="hidden" name="id" value="<?= e($application['id']) ?>">
                <button class="secondary" name="decision" value="approved" type="submit">Approve</button>
                <button class="text-button" name="decision" value="rejected" type="submit">Reject</button>
            </form>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<section class="panel admin-section" aria-labelledby="fulfilment">
    <h2 id="fulfilment">Order fulfilment</h2>
    <?php if (!$orders): ?><p class="muted">No orders yet.</p><?php endif; ?>
    <ul class="clean-list">
    <?php foreach ($orders as $entry):
        $status = (string) $entry['status'];
        $next = $entry['next_status'] ?? ([
            'confirmed' => 'Packed',
            'packed' => 'Out for delivery',
            'out_for_delivery' => 'Delivered',
        ][str_replace(' ', '_', strtolower($status))] ?? null);
    ?>
        <li class="row">
            <div><strong><?= e($entry['reference']) ?></strong><p class="muted small"><?= e($entry['customer'] ?? $entry['name'] ?? $entry['customer_name'] ?? 'Customer') ?> · <?= e(money((int) $entry['total'])) ?></p></div>
            <span class="badge"><?= e($label($status)) ?></span>
            <?php if ($next): ?>
            <form method="post" action="<?= e(url('admin')) ?>">
                <?= csrf() ?><input type="hidden" name="action" value="advance"><input type="hidden" name="id" value="<?= e($entry['id']) ?>">
                <input type="hidden" name="status" value="<?= e($status) ?>"><button class="secondary" type="submit">Mark <?= e(strtolower($label($next))) ?></button>
            </form>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
    </ul>
</section>

<?php break; case 'ai-declaration': ?>
<header class="page-head"><p class="eyebrow">Transparency</p><h1>AI declaration</h1><p>How AI was used to build MedSupply.</p></header>
<div class="declaration">
<section class="panel" aria-labelledby="ai-summary">
    <h2 id="ai-summary">Summary</h2>
    <p>I designed MedSupply: the idea, the features, the business rules and the look. I directed AI tools to build it, then tested and corrected each version on the live server. The code itself was written by AI tools from my instructions. Product and hero images were made with AI image tools and are not real supplier photos.</p>
    <p><strong>Overall split: 55% AI · 45% me.</strong> AI share: writing the code, tests and database, debugging and deployment help, and polishing text. My share: the idea and proposal, features and business rules, design direction, testing and corrections, the walkthrough video and the client agreement.</p>
</section>
<section class="panel" aria-labelledby="ai-tools">
    <h2 id="ai-tools">Tools used and what they did</h2>
    <ul>
        <li><strong>OpenAI Codex:</strong> wrote the PHP code, database schema, tests and page layout to my specifications, and helped review and verify them.</li>
        <li><strong>Claude (Anthropic):</strong> helped with debugging, deploying to the school server, and polishing website text and documentation.</li>
        <li><strong>ChatGPT (OpenAI):</strong> helped write the stylesheet.</li>
        <li><strong>AI image tools:</strong> made the hero image and the eight product photos.</li>
    </ul>
</section>
<section class="panel" aria-labelledby="ai-mine">
    <h2 id="ai-mine">My own contribution</h2>
    <ul>
        <li>The business idea and the approved project proposal.</li>
        <li>The features: retail ordering, verified business accounts with bulk pricing, reorders, licence review, stock and expiry tracking, and order tracking.</li>
        <li>The visual direction, testing on the live server, feedback on each version, and the decisions on what to keep or change.</li>
        <li>The walkthrough video and the client agreement.</li>
    </ul>
</section>
<section class="panel" aria-labelledby="ai-data">
    <h2 id="ai-data">Data</h2>
    <p>All products, accounts, orders and licence details are made-up demonstration data. Payments use Paystack test mode only, so no real money is taken.</p>
</section>
</div>

<?php break; default: ?>
    <div class="empty"><p class="eyebrow">MedSupply</p><h1>Page not found</h1><p>We couldn’t find the page you requested.</p><a class="button" href="<?= e(url('catalog')) ?>">Go to catalog</a></div>
<?php endswitch; ?>
</main>
<footer><div class="wrap footer-inner"><strong>MedSupply</strong><span>Medical and surgical supplies for clinics, pharmacies and home care.</span><a class="text-link" href="<?= e(url('ai-declaration')) ?>">AI declaration</a></div></footer>
</body>
</html>
