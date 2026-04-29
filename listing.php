<?php
// Single Listing Detail — Darajani
require_once __DIR__ . '/includes/header.php';

// Get listing ID
$listingId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($listingId <= 0) {
    header('Location: marketplace.php');
    exit;
}

// Fetch listing with seller info
$stmt = $pdo->prepare("
    SELECT 
        l.*,
        u.name AS seller_name,
        u.email AS seller_email,
        u.location AS seller_location,
        u.bio AS seller_bio,
        u.avatar_url AS seller_avatar,
        u.is_verified,
        u.response_time,
        u.user_role,
        u.sub_category AS seller_sub_category,
        u.created_at AS seller_joined,
        (SELECT AVG(rating) FROM reviews r JOIN listings l2 ON r.listing_id = l2.id WHERE l2.user_id = u.id) AS seller_rating,
        (SELECT COUNT(*) FROM reviews r JOIN listings l2 ON r.listing_id = l2.id WHERE l2.user_id = u.id) AS seller_review_count,
        (SELECT COUNT(*) FROM listings WHERE user_id = u.id AND is_active = 1) AS seller_listing_count
    FROM listings l
    JOIN users u ON l.user_id = u.id
    WHERE l.id = ? AND l.is_active = 1
");
$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    // Listing not found or inactive
    header('Location: marketplace.php');
    exit;
}

// Get reviews for this listing
$reviewsStmt = $pdo->prepare("
    SELECT r.*, u.name AS reviewer_name, u.avatar_url AS reviewer_avatar
    FROM reviews r
    JOIN users u ON r.reviewer_id = u.id
    WHERE r.listing_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$reviewsStmt->execute([$listingId]);
$reviews = $reviewsStmt->fetchAll();

// Calculate average rating for this listing
$avgRatingStmt = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE listing_id = ?");
$avgRatingStmt->execute([$listingId]);
$avgRatingValue = $avgRatingStmt->fetchColumn();
$avgRating = $avgRatingValue !== null ? round($avgRatingValue, 1) : null;
$reviewCount = count($reviews);

// Get other listings from this seller
$otherStmt = $pdo->prepare("
    SELECT * FROM listings 
    WHERE user_id = ? AND id != ? AND is_active = 1
    ORDER BY created_at DESC
    LIMIT 4
");
$otherStmt->execute([$listing['user_id'], $listingId]);
$otherListings = $otherStmt->fetchAll();

// Handle booking
$bookingSuccess = false;
$bookingError = '';
$currentUser = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book') {
    if (!$currentUser) {
        header('Location: login.php?redirect=' . urlencode("listing.php?id={$listingId}"));
        exit;
    }
    
    if ($currentUser['id'] == $listing['user_id']) {
        $bookingError = "You can't book your own listing.";
    } else {
        $notes = trim($_POST['notes'] ?? '');
        
        $bookStmt = $pdo->prepare("
            INSERT INTO bookings (listing_id, buyer_id, seller_id, status, notes)
            VALUES (?, ?, ?, 'pending', ?)
        ");
        
        try {
            $bookStmt->execute([
                $listingId,
                $currentUser['id'],
                $listing['user_id'],
                $notes ?: null
            ]);
            
            $bookingSuccess = true;
            
        } catch (PDOException $e) {
            error_log("Booking error: " . $e->getMessage());
            $bookingError = 'Something went wrong. Please try again.';
        }
    }
}

// Parse images
$images = !empty($listing['images']) ? json_decode($listing['images'], true) : [];
$images = is_array($images) ? $images : [];

// Sub-category label
$subCategoryLabels = [
    'farm_produce'      => 'Farm Produce',
    'fish_seafood'      => 'Fish & Seafood',
    'handcraft_wood'    => 'Handcraft & Woodwork',
    'textiles_tailoring'=> 'Textiles & Tailoring',
    'food_beverages'    => 'Food & Beverages',
    'furniture_home'    => 'Furniture & Home Goods',
    'beauty_personal'   => 'Beauty & Personal Care',
    'design_creative'   => 'Design & Creative',
    'writing_translation'=> 'Writing & Translation',
    'technology_it'     => 'Technology & IT',
    'education_tutoring'=> 'Education & Tutoring',
    'trades_repairs'    => 'Trades & Repairs',
    'health_wellness'   => 'Health & Wellness',
    'legal_financial'   => 'Legal & Financial',
    'nature_wildlife'   => 'Nature & Wildlife',
    'cultural_historical'=> 'Cultural & Historical',
    'adventure_sport'   => 'Adventure & Sport',
    'food_culinary'     => 'Food & Culinary',
    'marine_water'      => 'Marine & Water',
    'community_village' => 'Community & Village',
];

// Action button text
$actionLabels = [
    'product'    => 'Buy Now',
    'service'    => 'Hire Now',
    'experience' => 'Book Now'
];
$actionLabel = $actionLabels[$listing['listing_type']] ?? 'Order Now';

// Role labels
$roleLabels = [
    'producer'          => 'Producer',
    'service_provider'  => 'Service Provider',
    'experience_host'   => 'Experience Host',
    'buyer'             => 'Buyer'
];
$sellerRole = $roleLabels[$listing['user_role']] ?? $listing['user_role'];
?>

<div class="listing-detail-page">
    <div class="container">
        
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="marketplace.php">Marketplace</a>
            <span>›</span>
            <a href="marketplace.php?type=<?= $listing['listing_type'] ?>"><?= ucfirst($listing['listing_type']) ?>s</a>
            <?php if ($listing['sub_category'] && isset($subCategoryLabels[$listing['sub_category']])): ?>
                <span>›</span>
                <a href="marketplace.php?type=<?= $listing['listing_type'] ?>&sub=<?= $listing['sub_category'] ?>">
                    <?= htmlspecialchars($subCategoryLabels[$listing['sub_category']]) ?>
                </a>
            <?php endif; ?>
            <span>›</span>
            <span class="breadcrumb-current"><?= htmlspecialchars($listing['title']) ?></span>
        </div>

        <!-- Booking Success -->
        <?php if ($bookingSuccess): ?>
        <div class="booking-success-banner">
            <div class="booking-success-content">
                <span class="booking-success-icon">🎉</span>
                <div>
                    <h2>Booking Request Sent!</h2>
                    <p>Your request has been sent to <strong><?= htmlspecialchars($listing['seller_name']) ?></strong>. You'll be notified when they confirm.</p>
                </div>
                <a href="dashboard.php" class="btn btn-white">View My Bookings</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($bookingError): ?>
            <div class="flash-message flash-error"><?= $bookingError ?></div>
        <?php endif; ?>

        <!-- Main Detail Grid -->
        <div class="listing-detail-grid">
            
            <!-- Left: Image Gallery -->
            <div class="listing-gallery">
                <?php if (!empty($images)): ?>
                    <div class="gallery-main">
                        <img id="mainImage" src="<?= htmlspecialchars($images[0]) ?>" alt="<?= htmlspecialchars($listing['title']) ?>">
                    </div>
                    <?php if (count($images) > 1): ?>
                        <div class="gallery-thumbnails">
                            <?php foreach ($images as $index => $image): ?>
                                <button class="gallery-thumb <?= $index === 0 ? 'active' : '' ?>" 
                                        onclick="changeImage('<?= htmlspecialchars($image) ?>', this)"
                                        aria-label="View image <?= $index + 1 ?>">
                                    <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($listing['title']) ?> - Image <?= $index + 1 ?>">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="gallery-placeholder">
                        <span>
                            <?= $listing['listing_type'] === 'product' ? '📦' : ($listing['listing_type'] === 'service' ? '🛠️' : '🌍') ?>
                        </span>
                        <p>No images available</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Listing Info -->
            <div class="listing-info">
                
                <!-- Badges -->
                <div class="listing-info-badges">
                    <span class="badge badge-<?= $listing['listing_type'] === 'product' ? 'product' : ($listing['listing_type'] === 'service' ? 'service' : 'experience') ?>">
                        <?= ucfirst($listing['listing_type']) ?>
                    </span>
                    <?php if ($listing['sub_category'] && isset($subCategoryLabels[$listing['sub_category']])): ?>
                        <span class="badge badge-subcategory">
                            <?= htmlspecialchars($subCategoryLabels[$listing['sub_category']]) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($listing['ai_priced']): ?>
                        <span class="badge badge-ai">✦ Fair Price</span>
                    <?php endif; ?>
                </div>

                <!-- Title -->
                <h1 class="listing-title"><?= htmlspecialchars($listing['title']) ?></h1>

                <!-- Location -->
                <?php if ($listing['location']): ?>
                    <div class="listing-location">
                        📍 <?= htmlspecialchars($listing['location']) ?>
                    </div>
                <?php endif; ?>

                <!-- Price -->
                <div class="listing-price-section">
                    <div class="listing-price-main">
                        TSh <?= number_format($listing['price'], 0) ?>
                    </div>
                    <?php if ($listing['price_unit']): ?>
                        <div class="listing-price-unit">per <?= htmlspecialchars($listing['price_unit']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Seller Card -->
                <div class="seller-card">
                    <div class="seller-card-header">
                        <a href="profile.php?id=<?= $listing['user_id'] ?>" class="seller-avatar-link">
                            <div class="seller-avatar-large">
                                <?php if ($listing['seller_avatar']): ?>
                                    <img src="<?= htmlspecialchars($listing['seller_avatar']) ?>" alt="<?= htmlspecialchars($listing['seller_name']) ?>">
                                <?php else: ?>
                                    <span class="avatar-placeholder-large"><?= strtoupper(substr($listing['seller_name'], 0, 1)) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="seller-info-main">
                            <a href="profile.php?id=<?= $listing['user_id'] ?>" class="seller-name-link">
                                <?= htmlspecialchars($listing['seller_name']) ?>
                            </a>
                            <div class="seller-meta">
                                <span class="badge badge-verified-sm"><?= $listing['is_verified'] ? '🛡️ Verified' : 'New Seller' ?></span>
                                <span class="seller-role-tag"><?= htmlspecialchars($sellerRole) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="seller-card-stats">
                        <?php if ($listing['seller_rating']): ?>
                            <div class="seller-stat">
                                <span class="seller-stat-value">★ <?= round($listing['seller_rating'], 1) ?></span>
                                <span class="seller-stat-label">(<?= $listing['seller_review_count'] ?> reviews)</span>
                            </div>
                        <?php endif; ?>
                        <div class="seller-stat">
                            <span class="seller-stat-value"><?= $listing['seller_listing_count'] ?></span>
                            <span class="seller-stat-label">active listings</span>
                        </div>
                        <?php if ($listing['response_time']): ?>
                            <div class="seller-stat">
                                <span class="seller-stat-value"><?= htmlspecialchars($listing['response_time']) ?></span>
                                <span class="seller-stat-label">response time</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <a href="profile.php?id=<?= $listing['user_id'] ?>" class="btn btn-sm btn-ghost seller-profile-btn">
                        View Full Profile →
                    </a>
                </div>

                <!-- Action Button -->
                <?php if (!$bookingSuccess): ?>
                    <button class="btn btn-accent btn-lg listing-action-btn" onclick="openBookingModal()">
                        <?= $actionLabel ?>
                    </button>
                    <p class="darajani-guarantee">
                        🛡️ Backed by the <strong>Darajani Guarantee</strong>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Description Section -->
        <div class="listing-description-section">
            <div class="listing-section-tabs">
                <button class="section-tab active" onclick="switchTab('description', this)">Description</button>
                <?php if ($listing['description_sw']): ?>
                    <button class="section-tab" onclick="switchTab('description-sw', this)">Maelezo (Swahili)</button>
                <?php endif; ?>
                <button class="section-tab" onclick="switchTab('reviews', this)">Reviews (<?= $reviewCount ?>)</button>
                <button class="section-tab" onclick="switchTab('seller', this)">About the Seller</button>
            </div>

            <!-- Description Tab -->
            <div class="section-tab-content active" id="tab-description">
                <div class="listing-description">
                    <?php if ($listing['description']): ?>
                        <p><?= nl2br(htmlspecialchars($listing['description'])) ?></p>
                    <?php else: ?>
                        <p class="text-muted">No description provided in English.</p>
                    <?php endif; ?>
                </div>
                <div class="listing-details-grid">
                    <?php if ($listing['listing_type'] === 'product'): ?>
                        <div class="listing-detail-item">
                            <span class="detail-label">Category</span>
                            <span class="detail-value"><?= htmlspecialchars($subCategoryLabels[$listing['sub_category']] ?? $listing['sub_category']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="listing-detail-item">
                        <span class="detail-label">Location</span>
                        <span class="detail-value"><?= htmlspecialchars($listing['location'] ?: 'Tanzania') ?></span>
                    </div>
                    <div class="listing-detail-item">
                        <span class="detail-label">Listed</span>
                        <span class="detail-value"><?= date('F j, Y', strtotime($listing['created_at'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Swahili Description Tab -->
            <?php if ($listing['description_sw']): ?>
            <div class="section-tab-content" id="tab-description-sw">
                <div class="listing-description">
                    <p><?= nl2br(htmlspecialchars($listing['description_sw'])) ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Reviews Tab -->
            <div class="section-tab-content" id="tab-reviews">
                <div class="reviews-section">
                    <div class="reviews-summary">
                        <?php if ($avgRating): ?>
                            <div class="reviews-avg-rating">
                                <span class="reviews-big-rating">★ <?= $avgRating ?></span>
                                <span class="reviews-total">(<?= $reviewCount ?> review<?= $reviewCount !== 1 ? 's' : '' ?>)</span>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No reviews yet. Be the first to review!</p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($reviews)): ?>
                        <div class="reviews-list">
                            <?php foreach ($reviews as $review): ?>
                                <div class="review-card">
                                    <div class="review-header">
                                        <div class="reviewer-info">
                                            <div class="reviewer-avatar">
                                                <?php if ($review['reviewer_avatar']): ?>
                                                    <img src="<?= htmlspecialchars($review['reviewer_avatar']) ?>" alt="<?= htmlspecialchars($review['reviewer_name']) ?>">
                                                <?php else: ?>
                                                    <span class="avatar-placeholder-mini"><?= strtoupper(substr($review['reviewer_name'], 0, 1)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="reviewer-name"><?= htmlspecialchars($review['reviewer_name']) ?></span>
                                        </div>
                                        <div class="review-rating">
                                            <?= str_repeat('★', $review['rating']) ?><?= str_repeat('☆', 5 - $review['rating']) ?>
                                        </div>
                                    </div>
                                    <?php if ($review['comment']): ?>
                                        <p class="review-comment"><?= htmlspecialchars($review['comment']) ?></p>
                                    <?php endif; ?>
                                    <div class="review-date"><?= date('F j, Y', strtotime($review['created_at'])) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- About the Seller Tab -->
            <div class="section-tab-content" id="tab-seller">
                <div class="about-seller-section">
                    <div class="seller-bio">
                        <?php if ($listing['seller_bio']): ?>
                            <p><?= nl2br(htmlspecialchars($listing['seller_bio'])) ?></p>
                        <?php else: ?>
                            <p class="text-muted">This seller hasn't written a bio yet.</p>
                        <?php endif; ?>
                    </div>
                    <div class="seller-details-list">
                        <div class="seller-detail-item">
                            <span class="detail-label">Member since</span>
                            <span class="detail-value"><?= date('F Y', strtotime($listing['seller_joined'])) ?></span>
                        </div>
                        <div class="seller-detail-item">
                            <span class="detail-label">Role</span>
                            <span class="detail-value"><?= htmlspecialchars($sellerRole) ?></span>
                        </div>
                        <?php if ($listing['seller_sub_category'] && isset($subCategoryLabels[$listing['seller_sub_category']])): ?>
                            <div class="seller-detail-item">
                                <span class="detail-label">Specialty</span>
                                <span class="detail-value"><?= htmlspecialchars($subCategoryLabels[$listing['seller_sub_category']]) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($listing['seller_location']): ?>
                            <div class="seller-detail-item">
                                <span class="detail-label">Location</span>
                                <span class="detail-value"><?= htmlspecialchars($listing['seller_location']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <a href="profile.php?id=<?= $listing['user_id'] ?>" class="btn btn-primary">View Full Profile</a>
                </div>
            </div>
        </div>

        <!-- More from this seller -->
        <?php if (!empty($otherListings)): ?>
        <div class="more-from-seller">
            <h2>More from <?= htmlspecialchars($listing['seller_name']) ?></h2>
            <div class="related-listings-grid">
                <?php foreach ($otherListings as $other): ?>
                    <a href="listing.php?id=<?= $other['id'] ?>" class="listing-card-link">
                        <div class="listing-card card">
                            <div class="listing-card-image">
                                <?php 
                                $otherImages = json_decode($other['images'], true) ?: [];
                                $otherFirstImage = !empty($otherImages) ? $otherImages[0] : null;
                                ?>
                                <?php if ($otherFirstImage): ?>
                                    <img src="<?= htmlspecialchars($otherFirstImage) ?>" alt="<?= htmlspecialchars($other['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="listing-card-image-placeholder">
                                        <span><?= $other['listing_type'] === 'product' ? '📦' : ($other['listing_type'] === 'service' ? '🛠️' : '🌍') ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="listing-card-body">
                                <h3 class="listing-card-title"><?= htmlspecialchars($other['title']) ?></h3>
                                <div class="listing-card-price">TSh <?= number_format($other['price'], 0) ?></div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- Booking Modal -->
<div class="modal-overlay" id="bookingModal">
    <div class="modal">
        <div class="modal-header">
            <h2><?= $actionLabel ?></h2>
            <button class="modal-close" onclick="closeBookingModal()">✕</button>
        </div>
        <div class="modal-body">
            <div class="modal-listing-summary">
                <h3><?= htmlspecialchars($listing['title']) ?></h3>
                <p class="modal-seller">by <?= htmlspecialchars($listing['seller_name']) ?></p>
                <div class="modal-price">
                    TSh <?= number_format($listing['price'], 0) ?>
                    <?php if ($listing['price_unit']): ?>
                        <span>/ <?= htmlspecialchars($listing['price_unit']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <form method="POST" action="listing.php?id=<?= $listingId ?>" id="bookingForm">
                <input type="hidden" name="action" value="book">
                <div class="form-group">
                    <label for="notes" class="form-label">Message to seller <span class="form-hint">(optional)</span></label>
                    <textarea 
                        name="notes" 
                        id="notes" 
                        class="form-textarea" 
                        rows="3"
                        placeholder="E.g. I'm interested in buying 50kg. Can you deliver to Dar es Salaam?"
                    ></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeBookingModal()">Cancel</button>
                    <button type="submit" class="btn btn-accent">Confirm <?= $actionLabel ?></button>
                </div>
            </form>
            <p class="modal-guarantee">
                🛡️ Your booking will be reviewed by the seller. No payment is required at this stage.
            </p>
        </div>
    </div>
</div>

<!-- Inline JavaScript -->
<script>
function changeImage(src, thumb) {
    document.getElementById('mainImage').src = src;
    document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
}

function openBookingModal() {
    document.getElementById('bookingModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeBookingModal() {
    document.getElementById('bookingModal').style.display = 'none';
    document.body.style.overflow = '';
}

// Close modal on backdrop click
document.getElementById('bookingModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBookingModal();
    }
});

// Tab switching
function switchTab(tabName, btn) {
    // Update tab buttons
    document.querySelectorAll('.section-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    
    // Update content
    document.querySelectorAll('.section-tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById('tab-' + tabName).classList.add('active');
}

// Escape key closes modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeBookingModal();
    }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
