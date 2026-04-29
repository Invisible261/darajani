<?php
// Public Profile — Darajani
require_once __DIR__ . '/includes/header.php';

// Get user ID
$profileId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($profileId <= 0) {
    header('Location: marketplace.php');
    exit;
}

// Fetch user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$profileId]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    header('Location: marketplace.php');
    exit;
}

// Check if this is the logged-in user viewing their own profile
$currentUser = getCurrentUser();
$isOwner = $currentUser && $currentUser['id'] === $profileId;
$editMode = isset($_GET['edit']) && $isOwner;

// Handle profile update
$updateSuccess = false;
$updateErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwner && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $bio = trim($_POST['bio'] ?? '');
    $location = trim($_POST['location'] ?? '');
    
    // Handle avatar upload
    $avatarUrl = $profileUser['avatar_url'];
    if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['avatar']['tmp_name'];
        $fileName = $_FILES['avatar']['name'];
        $fileSize = $_FILES['avatar']['size'];
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $fileTmp);
        finfo_close($finfo);
        
        if (in_array($mimeType, ALLOWED_IMAGE_TYPES) && $fileSize <= MAX_UPLOAD_SIZE) {
            $extension = pathinfo($fileName, PATHINFO_EXTENSION);
            $newFileName = 'profile_' . $profileId . '_' . time() . '.' . $extension;
            $uploadPath = __DIR__ . '/assets/uploads/profiles/' . $newFileName;
            
            if (move_uploaded_file($fileTmp, $uploadPath)) {
                // Delete old avatar if exists
                if ($avatarUrl && file_exists(__DIR__ . '/' . $avatarUrl)) {
                    unlink(__DIR__ . '/' . $avatarUrl);
                }
                $avatarUrl = 'assets/uploads/profiles/' . $newFileName;
            }
        } else {
            $updateErrors['avatar'] = 'Invalid image file. Use JPG, PNG, or WebP under 5MB.';
        }
    }
    
    $stmt = $pdo->prepare("UPDATE users SET bio = ?, location = ?, avatar_url = ? WHERE id = ?");
    $stmt->execute([$bio, $location, $avatarUrl, $profileId]);
    
    // Refresh profile data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$profileId]);
    $profileUser = $stmt->fetch();
    
    $updateSuccess = true;
    $editMode = false; // Exit edit mode after save
}

// Fetch user's listings
$listingsStmt = $pdo->prepare("
    SELECT l.*, 
           (SELECT AVG(rating) FROM reviews WHERE listing_id = l.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews WHERE listing_id = l.id) AS review_count
    FROM listings l
    WHERE l.user_id = ? AND l.is_active = 1
    ORDER BY l.created_at DESC
");
$listingsStmt->execute([$profileId]);
$listings = $listingsStmt->fetchAll();

// Fetch reviews received
$reviewsStmt = $pdo->prepare("
    SELECT r.*, 
           u.name AS reviewer_name, 
           u.avatar_url AS reviewer_avatar,
           l.title AS listing_title,
           l.id AS listing_id
    FROM reviews r
    JOIN users u ON r.reviewer_id = u.id
    JOIN listings l ON r.listing_id = l.id
    WHERE l.user_id = ?
    ORDER BY r.created_at DESC
    LIMIT 20
");
$reviewsStmt->execute([$profileId]);
$reviews = $reviewsStmt->fetchAll();

// Calculate stats
$avgRatingStmt = $pdo->prepare("
    SELECT AVG(r.rating) 
    FROM reviews r 
    JOIN listings l ON r.listing_id = l.id 
    WHERE l.user_id = ?
");
$avgRatingStmt->execute([$profileId]);
$avgRating = round($avgRatingStmt->fetchColumn(), 1) ?: null;

$totalReviews = count($reviews);
$totalListings = count($listings);

$completedStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE seller_id = ? AND status = 'completed'");
$completedStmt->execute([$profileId]);
$completedBookings = $completedStmt->fetchColumn();

// Role labels
$roleLabels = [
    'producer'          => 'Producer',
    'service_provider'  => 'Service Provider',
    'experience_host'   => 'Experience Host',
    'buyer'             => 'Buyer'
];
$roleLabel = $roleLabels[$profileUser['user_role']] ?? $profileUser['user_role'];

// Sub-category labels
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

// Dynamic profile fields based on sub-category
$dynamicFields = [];
$subCat = $profileUser['sub_category'];

// Producer fields
if ($profileUser['user_role'] === 'producer') {
    if (in_array($subCat, ['farm_produce'])) {
        $dynamicFields[] = ['label' => 'Crops Grown', 'icon' => '🌱'];
        $dynamicFields[] = ['label' => 'Farm Location', 'icon' => '📍'];
        $dynamicFields[] = ['label' => 'Harvest Season', 'icon' => '📅'];
    } elseif (in_array($subCat, ['fish_seafood'])) {
        $dynamicFields[] = ['label' => 'Species Caught', 'icon' => '🐟'];
        $dynamicFields[] = ['label' => 'Fishing Area', 'icon' => '📍'];
        $dynamicFields[] = ['label' => 'Available Days', 'icon' => '📅'];
    } elseif (in_array($subCat, ['handcraft_wood', 'furniture_home'])) {
        $dynamicFields[] = ['label' => 'Materials Used', 'icon' => '🪵'];
        $dynamicFields[] = ['label' => 'Lead Time', 'icon' => '⏱️'];
        $dynamicFields[] = ['label' => 'Custom Orders', 'icon' => '✅'];
    } elseif (in_array($subCat, ['textiles_tailoring'])) {
        $dynamicFields[] = ['label' => 'Garment Types', 'icon' => '👕'];
        $dynamicFields[] = ['label' => 'Fabric Preference', 'icon' => '🧵'];
        $dynamicFields[] = ['label' => 'Measurements Offered', 'icon' => '📏'];
    }
}

// Service Provider fields
if ($profileUser['user_role'] === 'service_provider') {
    $dynamicFields[] = ['label' => 'Skills', 'icon' => '🛠️'];
    $dynamicFields[] = ['label' => 'Languages', 'icon' => '🗣️'];
    $dynamicFields[] = ['label' => 'Portfolio', 'icon' => '📂'];
}

// Experience Host fields
if ($profileUser['user_role'] === 'experience_host') {
    $dynamicFields[] = ['label' => 'Languages Spoken', 'icon' => '🗣️'];
    $dynamicFields[] = ['label' => 'Years of Experience', 'icon' => '⭐'];
    $dynamicFields[] = ['label' => 'Tour Specialties', 'icon' => '🎯'];
}
?>

<div class="profile-page">
    <div class="container">
        
        <!-- Cover & Avatar Section -->
        <div class="profile-cover">
            <div class="profile-cover-bg"></div>
            <div class="profile-avatar-section">
                <div class="profile-avatar-wrapper">
                    <?php if ($profileUser['avatar_url']): ?>
                        <img src="<?= htmlspecialchars($profileUser['avatar_url']) ?>" alt="<?= htmlspecialchars($profileUser['name']) ?>" class="profile-avatar-img">
                    <?php else: ?>
                        <div class="profile-avatar-placeholder">
                            <?= strtoupper(substr($profileUser['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($isOwner && !$editMode): ?>
                        <a href="?id=<?= $profileId ?>&edit=1" class="profile-avatar-edit-btn" title="Edit profile">✏️</a>
                    <?php endif; ?>
                </div>
                <div class="profile-name-section">
                    <h1 class="profile-name"><?= htmlspecialchars($profileUser['name']) ?></h1>
                    <div class="profile-badges">
                        <?php if ($profileUser['is_verified']): ?>
                            <span class="badge badge-verified">🛡️ Verified Local</span>
                        <?php endif; ?>
                        <span class="badge badge-<?= $profileUser['user_role'] === 'producer' ? 'product' : ($profileUser['user_role'] === 'service_provider' ? 'service' : ($profileUser['user_role'] === 'experience_host' ? 'experience' : '')) ?>">
                            <?= htmlspecialchars($roleLabel) ?>
                        </span>
                        <?php if ($profileUser['sub_category'] && isset($subCategoryLabels[$profileUser['sub_category']])): ?>
                            <span class="badge badge-subcategory">
                                <?= htmlspecialchars($subCategoryLabels[$profileUser['sub_category']]) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($profileUser['location']): ?>
                        <div class="profile-location">📍 <?= htmlspecialchars($profileUser['location']) ?></div>
                    <?php endif; ?>
                    <div class="profile-member-since">
                        Member since <?= date('F Y', strtotime($profileUser['created_at'])) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="profile-stats">
            <div class="profile-stat-card">
                <span class="profile-stat-value"><?= $totalListings ?></span>
                <span class="profile-stat-label">Active Listings</span>
            </div>
            <div class="profile-stat-card">
                <span class="profile-stat-value"><?= $avgRating ? '★ ' . $avgRating : '—' ?></span>
                <span class="profile-stat-label">Rating (<?= $totalReviews ?> reviews)</span>
            </div>
            <div class="profile-stat-card">
                <span class="profile-stat-value"><?= $completedBookings ?></span>
                <span class="profile-stat-label">Completed Bookings</span>
            </div>
            <?php if ($profileUser['response_time']): ?>
            <div class="profile-stat-card">
                <span class="profile-stat-value"><?= htmlspecialchars($profileUser['response_time']) ?></span>
                <span class="profile-stat-label">Response Time</span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Edit Mode -->
        <?php if ($editMode): ?>
        <div class="profile-edit-section">
            <div class="profile-edit-card">
                <h2>Edit Profile</h2>
                
                <?php if ($updateSuccess): ?>
                    <div class="flash-message flash-success">Profile updated successfully!</div>
                <?php endif; ?>
                
                <?php if (isset($updateErrors['avatar'])): ?>
                    <div class="flash-message flash-error"><?= $updateErrors['avatar'] ?></div>
                <?php endif; ?>

                <form method="POST" action="profile.php?id=<?= $profileId ?>" enctype="multipart/form-data" class="profile-edit-form">
                    <input type="hidden" name="action" value="update_profile">

                    <!-- Avatar Upload -->
                    <div class="form-group">
                        <label class="form-label">Profile Photo</label>
                        <div class="avatar-upload-row">
                            <div class="avatar-preview">
                                <?php if ($profileUser['avatar_url']): ?>
                                    <img src="<?= htmlspecialchars($profileUser['avatar_url']) ?>" alt="Current avatar">
                                <?php else: ?>
                                    <div class="profile-avatar-placeholder" style="width:80px;height:80px;font-size:2rem;">
                                        <?= strtoupper(substr($profileUser['name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>

                    <!-- Bio -->
                    <div class="form-group">
                        <label for="bio" class="form-label">Bio</label>
                        <textarea 
                            name="bio" 
                            id="bio" 
                            class="form-textarea" 
                            rows="5"
                            placeholder="Tell people about yourself, your work, and what you offer..."
                        ><?= htmlspecialchars($profileUser['bio'] ?? '') ?></textarea>
                        <span class="form-hint">
                            <?php if ($profileUser['user_role'] === 'service_provider'): ?>
                                <a href="profile.php?id=<?= $profileId ?>&edit=1&ai=bio" class="ai-link">🤖 Generate bio with AI</a>
                            <?php endif; ?>
                        </span>
                    </div>

                    <!-- Location -->
                    <div class="form-group">
                        <label for="location" class="form-label">Location</label>
                        <input 
                            type="text" 
                            name="location" 
                            id="location" 
                            class="form-input"
                            value="<?= htmlspecialchars($profileUser['location'] ?? '') ?>"
                            placeholder="e.g. Morogoro, Tanzania"
                        >
                    </div>

                    <!-- Dynamic Fields -->
                    <?php if (!empty($dynamicFields)): ?>
                        <div class="form-group">
                            <label class="form-label">Additional Information</label>
                            <p class="form-hint" style="margin-bottom:var(--space-md);">These fields will appear on your public profile. Add details relevant to your specialty.</p>
                            <?php foreach ($dynamicFields as $field): ?>
                                <div class="dynamic-field-row">
                                    <span class="dynamic-field-icon"><?= $field['icon'] ?></span>
                                    <input 
                                        type="text" 
                                        class="form-input"
                                        placeholder="<?= htmlspecialchars($field['label']) ?>"
                                    >
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-actions">
                        <a href="profile.php?id=<?= $profileId ?>" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-accent">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Bio Section -->
        <?php if (!$editMode): ?>
        <div class="profile-content-grid">
            <!-- Main Content -->
            <div class="profile-main">
                
                <!-- Bio -->
                <?php if ($profileUser['bio']): ?>
                <div class="profile-section">
                    <h2>About</h2>
                    <div class="profile-bio">
                        <?= nl2br(htmlspecialchars($profileUser['bio'])) ?>
                    </div>
                </div>
                <?php elseif ($isOwner): ?>
                <div class="profile-section">
                    <div class="empty-state" style="padding:var(--space-xl);">
                        <span class="empty-state-icon">✍️</span>
                        <h3>No bio yet</h3>
                        <p>Tell visitors about yourself and what you offer.</p>
                        <a href="?id=<?= $profileId ?>&edit=1" class="btn btn-primary">Write Your Bio</a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Dynamic Fields Display -->
                <?php if (!empty($dynamicFields)): ?>
                <div class="profile-section">
                    <h2>Details</h2>
                    <div class="profile-details-grid">
                        <?php foreach ($dynamicFields as $field): ?>
                            <div class="profile-detail-item">
                                <span class="profile-detail-icon"><?= $field['icon'] ?></span>
                                <span class="profile-detail-label"><?= htmlspecialchars($field['label']) ?></span>
                                <span class="profile-detail-value text-muted">Not specified</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Listings -->
                <div class="profile-section">
                    <div class="profile-section-header">
                        <h2>Active Listings (<?= $totalListings ?>)</h2>
                        <?php if ($isOwner): ?>
                            <a href="actions/create_listing.php" class="btn btn-sm btn-primary">+ New Listing</a>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($listings)): ?>
                        <div class="empty-state" style="padding:var(--space-xl);">
                            <span class="empty-state-icon">📦</span>
                            <h3>No listings yet</h3>
                            <?php if ($isOwner): ?>
                                <p>Create your first listing to start selling on Darajani.</p>
                                <a href="actions/create_listing.php" class="btn btn-primary">Create Listing</a>
                            <?php else: ?>
                                <p><?= htmlspecialchars($profileUser['name']) ?> hasn't posted any listings yet.</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="listings-grid profile-listings-grid">
                            <?php foreach ($listings as $listing): ?>
                                <a href="listing.php?id=<?= $listing['id'] ?>" class="listing-card-link">
                                    <div class="listing-card card">
                                        <div class="listing-card-image">
                                            <?php 
                                            $images = json_decode($listing['images'], true) ?: [];
                                            $firstImage = !empty($images) ? $images[0] : null;
                                            ?>
                                            <?php if ($firstImage): ?>
                                                <img src="<?= htmlspecialchars($firstImage) ?>" alt="<?= htmlspecialchars($listing['title']) ?>" loading="lazy">
                                            <?php else: ?>
                                                <div class="listing-card-image-placeholder">
                                                    <span><?= $listing['listing_type'] === 'product' ? '📦' : ($listing['listing_type'] === 'service' ? '🛠️' : '🌍') ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($listing['ai_priced']): ?>
                                                <div class="listing-card-badges">
                                                    <span class="badge badge-ai listing-card-badge">✦ Fair Price</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="listing-card-body">
                                            <h3 class="listing-card-title"><?= htmlspecialchars($listing['title']) ?></h3>
                                            <div class="listing-card-footer">
                                                <div class="listing-card-price">
                                                    TSh <?= number_format($listing['price'], 0) ?>
                                                    <?php if ($listing['price_unit']): ?>
                                                        <span class="price-unit">/ <?= htmlspecialchars($listing['price_unit']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="listing-card-rating">
                                                    <?php if ($listing['avg_rating']): ?>
                                                        ★ <?= round($listing['avg_rating'], 1) ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Reviews -->
                <div class="profile-section">
                    <h2>Reviews (<?= $totalReviews ?>)</h2>

                    <?php if (empty($reviews)): ?>
                        <div class="empty-state" style="padding:var(--space-xl);">
                            <span class="empty-state-icon">★</span>
                            <h3>No reviews yet</h3>
                            <p>Reviews will appear here once <?= htmlspecialchars($profileUser['name']) ?> completes transactions.</p>
                        </div>
                    <?php else: ?>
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
                                    <div class="review-meta">
                                        <span>On: <a href="listing.php?id=<?= $review['listing_id'] ?>"><?= htmlspecialchars($review['listing_title']) ?></a></span>
                                        <span>· <?= date('F j, Y', strtotime($review['created_at'])) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="profile-sidebar">
                <!-- Quick Info -->
                <div class="profile-sidebar-card">
                    <h3>Quick Info</h3>
                    <ul class="profile-info-list">
                        <li>
                            <span class="info-label">Role</span>
                            <span class="info-value"><?= htmlspecialchars($roleLabel) ?></span>
                        </li>
                        <?php if ($profileUser['sub_category'] && isset($subCategoryLabels[$profileUser['sub_category']])): ?>
                        <li>
                            <span class="info-label">Specialty</span>
                            <span class="info-value"><?= htmlspecialchars($subCategoryLabels[$profileUser['sub_category']]) ?></span>
                        </li>
                        <?php endif; ?>
                        <?php if ($profileUser['location']): ?>
                        <li>
                            <span class="info-label">Location</span>
                            <span class="info-value"><?= htmlspecialchars($profileUser['location']) ?></span>
                        </li>
                        <?php endif; ?>
                        <li>
                            <span class="info-label">Joined</span>
                            <span class="info-value"><?= date('F Y', strtotime($profileUser['created_at'])) ?></span>
                        </li>
                        <?php if ($profileUser['response_time']): ?>
                        <li>
                            <span class="info-label">Response</span>
                            <span class="info-value"><?= htmlspecialchars($profileUser['response_time']) ?></span>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Verified Badge -->
                <?php if ($profileUser['is_verified']): ?>
                <div class="profile-sidebar-card verified-card">
                    <h3>🛡️ Verified Local</h3>
                    <p>This seller has been verified by Darajani. Their identity and location have been confirmed.</p>
                </div>
                <?php endif; ?>

                <!-- Darajani Guarantee -->
                <div class="profile-sidebar-card guarantee-card">
                    <h3>📋 Darajani Guarantee</h3>
                    <p>All transactions on Darajani are backed by our guarantee. Real people. Real products. Real trust.</p>
                </div>

                <?php if ($isOwner): ?>
                <div class="profile-sidebar-card">
                    <h3>Manage</h3>
                    <ul class="profile-manage-list">
                        <li><a href="?id=<?= $profileId ?>&edit=1" class="btn btn-ghost btn-sm">✏️ Edit Profile</a></li>
                        <li><a href="dashboard.php" class="btn btn-ghost btn-sm">📊 Dashboard</a></li>
                        <li><a href="actions/create_listing.php" class="btn btn-ghost btn-sm">+ New Listing</a></li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>