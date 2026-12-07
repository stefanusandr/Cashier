<?php
use SmartKasir\Utils\SessionManager;
$user = SessionManager::getUser();
$isLoggedIn = SessionManager::isLoggedIn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script>
    try {
        var savedScheme = localStorage.getItem('color-scheme');
        if (savedScheme === 'light' || savedScheme === 'dark') {
            document.querySelector('meta[name="color-scheme"]').content = savedScheme;
        }
    } catch (e) {}
    </script>
    <title><?= htmlspecialchars($pageTitle ?? 'SmartKasir POS') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/ui-system.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php if ($isLoggedIn):
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<header class="navbar">
    <div class="nav-left">
        <a href="/dashboard" class="nav-brand">
            <div class="nav-logo-badge">
                <i class="fa-solid fa-cash-register"></i>
            </div>
            <div class="nav-brand-text">Smart<span>Kasir</span></div>
        </a>
        <div class="nav-store-badge">
            <i class="fa-solid fa-store"></i>
            <span><?= htmlspecialchars($user['store_name']) ?></span>
        </div>
        <nav class="nav-links" aria-label="Navigasi utama">
            <a href="/dashboard" class="nav-link-pill <?= $currentPath === '/dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>
            <a href="/pos" class="nav-link-pill <?= strpos($currentPath, '/pos') === 0 ? 'active' : '' ?>">
                <i class="fa-solid fa-cart-shopping"></i> Kasir POS
            </a>
            <a href="/items" class="nav-link-pill <?= strpos($currentPath, '/items') === 0 ? 'active' : '' ?>">
                <i class="fa-solid fa-boxes-stacked"></i> Produk &amp; Stok
            </a>
            <a href="/orders" class="nav-link-pill <?= strpos($currentPath, '/orders') === 0 ? 'active' : '' ?>">
                <i class="fa-solid fa-clock-rotate-left"></i> Riwayat
            </a>
            <a href="/ai" class="nav-link-pill <?= strpos($currentPath, '/ai') === 0 ? 'active' : '' ?>">
                <i class="fa-solid fa-wand-magic-sparkles"></i> AI Insights
            </a>
        </nav>
    </div>

    <div class="nav-user-menu">
        <button type="button" class="theme-toggle-btn" id="theme-toggle" aria-label="Ganti mode warna">
            <span class="theme-opt-light"><i class="fa-solid fa-moon" aria-hidden="true"></i><span>Mode Malam</span></span>
            <span class="theme-opt-dark"><i class="fa-solid fa-sun" aria-hidden="true"></i><span>Mode Terang</span></span>
        </button>

        <div class="user-profile-pill">
            <div class="user-avatar">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                <span class="badge-role <?= $user['role'] === 'ADMIN' ? 'badge-admin' : 'badge-cashier' ?>">
                    <?= htmlspecialchars($user['role']) ?>
                </span>
            </div>
        </div>

        <a href="/logout" class="btn-logout" title="Keluar dari sistem" id="btn-logout">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Keluar</span>
        </a>
    </div>
</header>
<?php else: ?>
<button type="button" class="theme-toggle-btn theme-toggle-floating" id="theme-toggle" aria-label="Ganti mode warna">
    <span class="theme-opt-light"><i class="fa-solid fa-moon" aria-hidden="true"></i><span>Mode Malam</span></span>
    <span class="theme-opt-dark"><i class="fa-solid fa-sun" aria-hidden="true"></i><span>Mode Terang</span></span>
</button>
<?php endif; ?>
