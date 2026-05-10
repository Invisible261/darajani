<?php
// Shared header — included at the top of every page
require_once __DIR__ . '/auth.php';

$currentUser = isLoggedIn() ? getCurrentUser() : null;
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Darajani - Tanzania's Digital Marketplace. Connecting product sellers, service sellers, and buyers worldwide.">
    <title>Darajani — Tanzania's Digital Marketplace</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Stylesheet -->
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

    <!-- Offline Banner -->
    <div class="offline-banner" id="offlineBanner">
        ⚠️ You're offline. Some features may be limited.
    </div>

    <!-- Navigation -->
    <nav class="nav" id="navbar">
        <a href="<?= SITE_URL ?>/index.php" class="nav-brand">
            <span class="nav-brand-icon">🇹🇿</span>
            Darajani
        </a>
        
        <ul class="nav-links" id="navLinks">
            <li><a href="<?= SITE_URL ?>/marketplace.php" class="<?= $currentPage === 'marketplace.php' ? 'active' : '' ?>">Marketplace</a></li>
            <li><a href="<?= SITE_URL ?>/marketplace.php?type=product">Products</a></li>
            <li><a href="<?= SITE_URL ?>/marketplace.php?type=service">Services</a></li>
            
            <?php if ($currentUser): ?>
                <li><a href="<?= SITE_URL ?>/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
                <li><a href="<?= SITE_URL ?>/opportunities.php" class="<?= $currentPage === 'opportunities.php' ? 'active' : '' ?>">Opportunities</a></li>
                <li class="nav-user-menu">
                    <a href="<?= SITE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>" class="nav-user-link">
                        <span class="nav-user-avatar">
                            <?= !empty($currentUser['avatar_url']) 
                                ? '<img src="' . htmlspecialchars($currentUser['avatar_url']) . '" alt="' . htmlspecialchars($currentUser['name']) . '">'
                                : '<span class="avatar-placeholder">' . strtoupper(substr($currentUser['name'], 0, 1)) . '</span>'
                            ?>
                        </span>
                        <span class="nav-user-name"><?= htmlspecialchars($currentUser['name']) ?></span>
                    </a>
                </li>
                <li><a href="<?= SITE_URL ?>/actions/logout.php" class="nav-logout">Log Out</a></li>
            <?php else: ?>
                <li><a href="<?= SITE_URL ?>/login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Log In</a></li>
                <li>
                    <button class="nav-lang-toggle" id="langToggle" aria-label="Switch language">
                        🇹🇿 SW
                    </button>
                </li>
            <?php endif; ?>
        </ul>

        <div style="display: flex; align-items: center; gap: var(--space-md);">
            <?php if (!$currentUser): ?>
                <a href="<?= SITE_URL ?>/register.php" class="btn btn-primary btn-sm">Get Started</a>
            <?php endif; ?>
            <button class="nav-hamburger" id="hamburgerBtn" aria-label="Toggle menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
