<?php
// Dashboard — Darajani
require_once __DIR__ . '/includes/header.php';

// Must be logged in
requireLogin();

$user = getCurrentUser();
$userId = $user['id'];
$userRole = $user['user_role'];

// Handle booking actions (confirm / decline)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['booking_id'])) {
    $bookingId = (int) $_POST['booking_id'];
    $action = $_POST['action'];
    
    if (in_array($action, ['confirmed', 'declined'])) {
        $stmt = $pdo->prepare("
            UPDATE bookings 
            SET status = ? 
            WHERE id = ? AND seller_id = ?
        ");
        $stmt->execute([$action, $bookingId, $userId]);
    }
    
    // Redirect to prevent form resubmission
    header('Location: dashboard.php?updated=1');
    exit;
}

// Get stats
$stats = [];

// Active listings count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM listings WHERE user_id = ? AND is_active = 1");
$stmt->execute([$userId]);
$stats['active_listings'] = $stmt->fetchColumn();

// Total bookings received
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE seller_id = ?");
$stmt->execute([$userId]);
$stats['total_bookings'] = $stmt->fetchColumn();

// Pending bookings
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE seller_id = ? AND status = 'pending'");
$stmt->execute([$userId]);
$stats['pending_bookings'] = $stmt->fetchColumn();

// Average rating
$stmt = $pdo->prepare("
    SELECT AVG(r.rating) 
    FROM reviews r 
    JOIN listings l ON r.listing_id = l.id 
    WHERE l.user_id = ?
");
$stmt->execute([$userId]);
$stats['avg_rating'] = round($stmt->fetchColumn(), 1) ?: '—';

// Get pending bookings
$stmt = $pdo->prepare("
    SELECT 
        b.id AS booking_id,
        b.status,
        b.created_at AS booking_date,
        b.notes,
        l.title AS listing_title,
        l.listing_type,
        l.price,
        l.price_unit,
        u.name AS buyer_name,
        u.location AS buyer_location
    FROM bookings b
    JOIN listings l ON b.listing_id = l.id
    JOIN users u ON b.buyer_id = u.id
    WHERE b.seller_id = ?
    ORDER BY b.created_at DESC
    LIMIT 20
");
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

// Get recent listings
$stmt = $pdo->prepare("
    SELECT * FROM listings 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$userId]);
$recentListings = $stmt->fetchAll();

// Welcome message for new users
$justRegistered = isset($_GET['welcome']);
$justUpdated = isset($_GET['updated']);

// Role labels
$roleLabels = [
    'producer'          => 'Producer',
    'service_provider'  => 'Service Provider',
    'experience_host'   => 'Experience Host',
    'buyer'             => 'Buyer'
];
$roleLabel = $roleLabels[$userRole] ?? $userRole;
?>

<div class="dashboard-page">
    <div class="container">
        
        <!-- Welcome Banner -->
        <?php if ($justRegistered): ?>
        <div class="welcome-banner">
            <div class="welcome-banner-content">
                <span class="welcome-icon">🎉</span>
                <div>
                    <h2>Welcome to Darajani, <?= htmlspecialchars($user['name']) ?>!</h2>
                    <p>Your account is ready. Now let's set up your profile and create your first listing.</p>
                </div>
                <a href="profile.php?id=<?= $userId ?>&edit=1" class="btn btn-white">Complete Your Profile →</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($justUpdated): ?>
        <div class="flash-message flash-success">Booking updated successfully.</div>
        <?php endif; ?>

        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div>
                <h1>Welcome back, <?= htmlspecialchars($user['name']) ?> 👋</h1>
                <p class="text-muted">
                    <?= htmlspecialchars($roleLabel) ?> 
                    <?php if ($user['sub_category']): ?>
                        · <?= htmlspecialchars(ucwords(str_replace('_', ' ', $user['sub_category']))) ?>
                    <?php endif; ?>
                    <?php if ($user['location']): ?>
                        · <?= htmlspecialchars($user['location']) ?>
                    <?php endif; ?>
                </p>
            </div>
            <a href="actions/create_listing.php" class="btn btn-accent">+ New Listing</a>
        </div>

        <!-- Stats Row -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <span class="stat-card-icon">📦</span>
                <div class="stat-card-value"><?= $stats['active_listings'] ?></div>
                <div class="stat-card-label">Active Listings</div>
            </div>
            <div class="stat-card">
                <span class="stat-card-icon">📋</span>
                <div class="stat-card-value"><?= $stats['total_bookings'] ?></div>
                <div class="stat-card-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <span class="stat-card-icon">⏳</span>
                <div class="stat-card-value"><?= $stats['pending_bookings'] ?></div>
                <div class="stat-card-label">Pending</div>
            </div>
            <div class="stat-card">
                <span class="stat-card-icon">★</span>
                <div class="stat-card-value"><?= $stats['avg_rating'] ?></div>
                <div class="stat-card-label">Rating</div>
            </div>
        </div>

        <!-- Main Dashboard Grid -->
        <div class="dashboard-grid">
            
            <!-- Left Column: Pending Bookings -->
            <div class="dashboard-main">
                <div class="dashboard-section">
                    <div class="dashboard-section-header">
                        <h2>Pending Bookings</h2>
                        <?php if ($stats['pending_bookings'] > 0): ?>
                            <span class="badge badge-status pending"><?= $stats['pending_bookings'] ?> waiting</span>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($bookings)): ?>
                        <div class="empty-state">
                            <span class="empty-state-icon">📋</span>
                            <h3>No bookings yet</h3>
                            <p>When someone buys your product, hires your service, or books your experience, it will appear here.</p>
                            <?php if ($stats['active_listings'] == 0): ?>
                                <a href="actions/create_listing.php" class="btn btn-primary">Create Your First Listing</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="bookings-list">
                            <?php foreach ($bookings as $booking): ?>
                                <div class="booking-card booking-<?= $booking['status'] ?>">
                                    <div class="booking-card-main">
                                        <div class="booking-card-info">
                                            <h3><?= htmlspecialchars($booking['listing_title']) ?></h3>
                                            <div class="booking-card-meta">
                                                <span class="badge badge-<?= $booking['listing_type'] === 'product' ? 'product' : ($booking['listing_type'] === 'service' ? 'service' : 'experience') ?>">
                                                    <?= ucfirst($booking['listing_type']) ?>
                                                </span>
                                                <span>From: <strong><?= htmlspecialchars($booking['buyer_name']) ?></strong></span>
                                                <?php if ($booking['buyer_location']): ?>
                                                    <span>· <?= htmlspecialchars($booking['buyer_location']) ?></span>
                                                <?php endif; ?>
                                                <span>· <?= date('M j, Y', strtotime($booking['booking_date'])) ?></span>
                                            </div>
                                            <?php if ($booking['price']): ?>
                                                <div class="booking-card-price">
                                                    TSh <?= number_format($booking['price'], 0) ?>
                                                    <?php if ($booking['price_unit']): ?>
                                                        <span>/ <?= htmlspecialchars($booking['price_unit']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($booking['notes']): ?>
                                                <p class="booking-card-notes">"<?= htmlspecialchars($booking['notes']) ?>"</p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="booking-card-status">
                                            <span class="badge badge-status <?= $booking['status'] ?>">
                                                <?= ucfirst($booking['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if ($booking['status'] === 'pending'): ?>
                                        <div class="booking-card-actions">
                                            <form method="POST" action="dashboard.php" style="display:inline;">
                                                <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                                                <button type="submit" name="action" value="declined" class="btn btn-danger btn-sm">Decline</button>
                                            </form>
                                            <form method="POST" action="dashboard.php" style="display:inline;">
                                                <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                                                <button type="submit" name="action" value="confirmed" class="btn btn-primary btn-sm">Confirm Booking</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- My Listings -->
                <div class="dashboard-section">
                    <div class="dashboard-section-header">
                        <h2>My Listings</h2>
                        <a href="actions/create_listing.php" class="btn btn-sm btn-primary">+ New</a>
                    </div>

                    <?php if (empty($recentListings)): ?>
                        <div class="empty-state">
                            <span class="empty-state-icon">📦</span>
                            <h3>No listings yet</h3>
                            <p>Create your first listing to start selling on Darajani.</p>
                            <a href="actions/create_listing.php" class="btn btn-primary">Create Listing</a>
                        </div>
                    <?php else: ?>
                        <div class="listings-mini-list">
                            <?php foreach ($recentListings as $listing): ?>
                                <div class="listing-mini-card">
                                    <div class="listing-mini-info">
                                        <h3><?= htmlspecialchars($listing['title']) ?></h3>
                                        <div class="listing-mini-meta">
                                            <span class="badge badge-<?= $listing['listing_type'] === 'product' ? 'product' : ($listing['listing_type'] === 'service' ? 'service' : 'experience') ?>">
                                                <?= ucfirst($listing['listing_type']) ?>
                                            </span>
                                            <?php if ($listing['ai_priced']): ?>
                                                <span class="badge badge-ai">✦ AI Priced</span>
                                            <?php endif; ?>
                                            <span>TSh <?= number_format($listing['price'], 0) ?></span>
                                            <span>· <?= $listing['is_active'] ? 'Active' : 'Hidden' ?></span>
                                        </div>
                                    </div>
                                    <div class="listing-mini-actions">
                                        <a href="listing.php?id=<?= $listing['id'] ?>" class="btn btn-ghost btn-sm">View</a>
                                        <a href="actions/edit_listing.php?id=<?= $listing['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($stats['active_listings'] > 5): ?>
                            <a href="actions/my_listings.php" class="view-all-link">View all listings →</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column: AI Tools & Quick Actions -->
            <div class="dashboard-sidebar">
                
                <!-- AI Tools (only for sellers, not buyers) -->
                <?php if ($userRole !== 'buyer'): ?>
                <div class="dashboard-section">
                    <div class="dashboard-section-header">
                        <h2>🤖 AI Tools</h2>
                    </div>
                    <div class="ai-tools-list">
                        <?php if ($userRole === 'producer'): ?>
                            <div class="ai-tool-card">
                                <div class="ai-tool-icon">✦</div>
                                <div>
                                    <h3>Price Suggestion</h3>
                                    <p>Get AI-suggested fair pricing for your products based on market data.</p>
                                    <a href="actions/create_listing.php?ai=price" class="btn btn-sm btn-primary">Try It</a>
                                </div>
                            </div>
                        <?php elseif ($userRole === 'service_provider'): ?>
                            <div class="ai-tool-card">
                                <div class="ai-tool-icon">✍️</div>
                                <div>
                                    <h3>Bio Generator</h3>
                                    <p>Generate a professional bio from your skills list automatically.</p>
                                    <a href="profile.php?id=<?= $userId ?>&edit=1&ai=bio" class="btn btn-sm btn-primary">Try It</a>
                                </div>
                            </div>
                        <?php elseif ($userRole === 'experience_host'): ?>
                            <div class="ai-tool-card">
                                <div class="ai-tool-icon">🌐</div>
                                <div>
                                    <h3>Translate Description</h3>
                                    <p>Auto-translate your experience listings between Swahili and English.</p>
                                    <a href="actions/create_listing.php?ai=translate" class="btn btn-sm btn-primary">Try It</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quick Links -->
                <div class="dashboard-section">
                    <div class="dashboard-section-header">
                        <h2>Quick Links</h2>
                    </div>
                    <ul class="quick-links-list">
                        <li>
                            <a href="profile.php?id=<?= $userId ?>">
                                <span>👤</span> View Public Profile
                            </a>
                        </li>
                        <li>
                            <a href="profile.php?id=<?= $userId ?>&edit=1">
                                <span>✏️</span> Edit Profile
                            </a>
                        </li>
                        <li>
                            <a href="marketplace.php">
                                <span>🔍</span> Browse Marketplace
                            </a>
                        </li>
                        <li>
                            <a href="opportunities.php">
                                <span>📋</span> Opportunities Feed
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Profile Completion -->
                <div class="dashboard-section">
                    <div class="dashboard-section-header">
                        <h2>Profile Strength</h2>
                    </div>
                    <?php
                    $profileScore = 0;
                    if (!empty($user['name'])) $profileScore += 20;
                    if (!empty($user['bio'])) $profileScore += 20;
                    if (!empty($user['avatar_url'])) $profileScore += 20;
                    if (!empty($user['location'])) $profileScore += 20;
                    if ($stats['active_listings'] > 0) $profileScore += 20;
                    ?>
                    <div class="profile-strength">
                        <div class="profile-strength-bar">
                            <div class="profile-strength-fill" style="width: <?= $profileScore ?>%;"></div>
                        </div>
                        <span class="profile-strength-label"><?= $profileScore ?>% Complete</span>
                    </div>
                    <?php if ($profileScore < 100): ?>
                        <a href="profile.php?id=<?= $userId ?>&edit=1" class="btn btn-sm btn-secondary" style="width:100%;margin-top:var(--space-md);">Complete Profile</a>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>