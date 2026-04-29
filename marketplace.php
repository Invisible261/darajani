<?php
// Marketplace — Darajani
require_once __DIR__ . '/includes/header.php';

// Get filter parameters
$typeFilter = isset($_GET['type']) ? $_GET['type'] : '';
$subFilter = isset($_GET['sub']) ? $_GET['sub'] : '';
$locationFilter = isset($_GET['location']) ? $_GET['location'] : '';
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';

// Validate type filter
$validTypes = ['product', 'service', 'experience'];
if (!in_array($typeFilter, $validTypes)) {
    $typeFilter = '';
}

// Build the query
$whereClauses = ["l.is_active = 1"];
$params = [];

if ($typeFilter) {
    $whereClauses[] = "l.listing_type = ?";
    $params[] = $typeFilter;
}

if ($subFilter) {
    $whereClauses[] = "l.sub_category = ?";
    $params[] = $subFilter;
}

if ($locationFilter) {
    $whereClauses[] = "l.location LIKE ?";
    $params[] = "%{$locationFilter}%";
}

if ($searchQuery) {
    $whereClauses[] = "(l.title LIKE ? OR l.description LIKE ? OR l.description_sw LIKE ? OR u.name LIKE ?)";
    $searchParam = "%{$searchQuery}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereSQL = implode(" AND ", $whereClauses);

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM listings l JOIN users u ON l.user_id = u.id WHERE {$whereSQL}");
$countStmt->execute($params);
$totalListings = $countStmt->fetchColumn();

// Get listings
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;
$totalPages = ceil($totalListings / $perPage);

$stmt = $pdo->prepare("
    SELECT 
        l.*,
        u.name AS seller_name,
        u.location AS seller_location,
        u.is_verified,
        u.avatar_url AS seller_avatar,
        (SELECT AVG(rating) FROM reviews WHERE listing_id = l.id) AS avg_rating,
        (SELECT COUNT(*) FROM reviews WHERE listing_id = l.id) AS review_count
    FROM listings l
    JOIN users u ON l.user_id = u.id
    WHERE {$whereSQL}
    ORDER BY l.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$listings = $stmt->fetchAll();

// Get unique locations for filter dropdown
$locStmt = $pdo->query("SELECT DISTINCT location FROM listings WHERE location IS NOT NULL AND location != '' AND is_active = 1 ORDER BY location");
$locations = $locStmt->fetchAll(PDO::FETCH_COLUMN);

// Sub-categories for filter display
$subCategories = [
    'product' => [
        'farm_produce'      => 'Farm Produce',
        'fish_seafood'      => 'Fish & Seafood',
        'handcraft_wood'    => 'Handcraft & Woodwork',
        'textiles_tailoring'=> 'Textiles & Tailoring',
        'food_beverages'    => 'Food & Beverages',
        'furniture_home'    => 'Furniture & Home Goods',
        'beauty_personal'   => 'Beauty & Personal Care',
        'other_product'     => 'Other Products'
    ],
    'service' => [
        'design_creative'    => 'Design & Creative',
        'writing_translation'=> 'Writing & Translation',
        'technology_it'      => 'Technology & IT',
        'education_tutoring' => 'Education & Tutoring',
        'trades_repairs'     => 'Trades & Repairs',
        'health_wellness'    => 'Health & Wellness',
        'legal_financial'    => 'Legal & Financial',
        'other_service'      => 'Other Services'
    ],
    'experience' => [
        'nature_wildlife'    => 'Nature & Wildlife',
        'cultural_historical'=> 'Cultural & Historical',
        'adventure_sport'    => 'Adventure & Sport',
        'food_culinary'      => 'Food & Culinary',
        'marine_water'       => 'Marine & Water',
        'community_village'  => 'Community & Village',
        'other_experience'   => 'Other Experiences'
    ]
];

// Current sub-categories based on type filter
$currentSubs = [];
if ($typeFilter && isset($subCategories[$typeFilter])) {
    $currentSubs = $subCategories[$typeFilter];
} elseif (!$typeFilter) {
    $currentSubs = array_merge(
        $subCategories['product'] ?? [],
        $subCategories['service'] ?? [],
        $subCategories['experience'] ?? []
    );
}
?>

<div class="marketplace-page">
    <div class="container">
        
        <!-- Marketplace Header -->
        <div class="marketplace-header">
            <h1>Marketplace</h1>
            <p class="text-muted"><?= number_format($totalListings) ?> listings from across Tanzania</p>
        </div>

        <!-- Search & Filter Bar -->
        <div class="marketplace-filters">
            <!-- Search -->
            <form method="GET" action="marketplace.php" class="marketplace-search-form" id="searchForm">
                <div class="search-input-wrapper">
                    <span class="search-icon">🔍</span>
                    <input 
                        type="text" 
                        name="q" 
                        id="searchInput"
                        class="form-input search-input" 
                        placeholder="Search products, services, experiences..." 
                        value="<?= htmlspecialchars($searchQuery) ?>"
                    >
                    <?php if ($searchQuery): ?>
                        <a href="marketplace.php?<?= http_build_query(array_filter(['type' => $typeFilter, 'sub' => $subFilter, 'location' => $locationFilter])) ?>" class="search-clear">✕</a>
                    <?php endif; ?>
                </div>
                <?php if ($typeFilter): ?>
                    <input type="hidden" name="type" value="<?= htmlspecialchars($typeFilter) ?>">
                <?php endif; ?>
                <?php if ($subFilter): ?>
                    <input type="hidden" name="sub" value="<?= htmlspecialchars($subFilter) ?>">
                <?php endif; ?>
                <button type="submit" class="btn btn-primary">Search</button>
            </form>

            <!-- Type Filter Pills -->
            <div class="filter-pills">
                <a href="marketplace.php?<?= http_build_query(array_filter(['q' => $searchQuery, 'location' => $locationFilter])) ?>" 
                   class="filter-pill <?= !$typeFilter ? 'active' : '' ?>">
                    All
                </a>
                <a href="marketplace.php?type=product<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?><?= $locationFilter ? '&location=' . urlencode($locationFilter) : '' ?>" 
                   class="filter-pill product <?= $typeFilter === 'product' ? 'active' : '' ?>">
                    🏭 Products
                </a>
                <a href="marketplace.php?type=service<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?><?= $locationFilter ? '&location=' . urlencode($locationFilter) : '' ?>" 
                   class="filter-pill service <?= $typeFilter === 'service' ? 'active' : '' ?>">
                    🛠️ Services
                </a>
                <a href="marketplace.php?type=experience<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?><?= $locationFilter ? '&location=' . urlencode($locationFilter) : '' ?>" 
                   class="filter-pill experience <?= $typeFilter === 'experience' ? 'active' : '' ?>">
                    🌍 Experiences
                </a>
            </div>

            <!-- Secondary Filters -->
            <div class="filter-secondary">
                <?php if (!empty($currentSubs)): ?>
                <select class="form-select filter-select" id="subFilter" onchange="applySubFilter(this.value)">
                    <option value="">All Categories</option>
                    <?php foreach ($currentSubs as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $subFilter === $value ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>

                <?php if (!empty($locations)): ?>
                <select class="form-select filter-select" id="locationFilter" onchange="applyLocationFilter(this.value)">
                    <option value="">All Locations</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= htmlspecialchars($loc) ?>" <?= $locationFilter === $loc ? 'selected' : '' ?>>
                            <?= htmlspecialchars($loc) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>

                <?php if ($searchQuery || $typeFilter || $subFilter || $locationFilter): ?>
                    <a href="marketplace.php" class="btn btn-ghost btn-sm">Clear All Filters</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active Filters Display -->
        <?php if ($searchQuery || $typeFilter || $subFilter || $locationFilter): ?>
        <div class="active-filters">
            <span class="active-filters-label">Active filters:</span>
            <?php if ($typeFilter): ?>
                <span class="active-filter-tag">
                    Type: <?= ucfirst($typeFilter) ?>
                    <a href="marketplace.php?<?= http_build_query(array_filter(['q' => $searchQuery, 'sub' => $subFilter, 'location' => $locationFilter])) ?>" class="active-filter-remove">×</a>
                </span>
            <?php endif; ?>
            <?php if ($subFilter && isset($currentSubs[$subFilter])): ?>
                <span class="active-filter-tag">
                    <?= htmlspecialchars($currentSubs[$subFilter]) ?>
                    <a href="marketplace.php?<?= http_build_query(array_filter(['type' => $typeFilter, 'q' => $searchQuery, 'location' => $locationFilter])) ?>" class="active-filter-remove">×</a>
                </span>
            <?php endif; ?>
            <?php if ($locationFilter): ?>
                <span class="active-filter-tag">
                    <?= htmlspecialchars($locationFilter) ?>
                    <a href="marketplace.php?<?= http_build_query(array_filter(['type' => $typeFilter, 'sub' => $subFilter, 'q' => $searchQuery])) ?>" class="active-filter-remove">×</a>
                </span>
            <?php endif; ?>
            <?php if ($searchQuery): ?>
                <span class="active-filter-tag">
                    "<?= htmlspecialchars($searchQuery) ?>"
                    <a href="marketplace.php?<?= http_build_query(array_filter(['type' => $typeFilter, 'sub' => $subFilter, 'location' => $locationFilter])) ?>" class="active-filter-remove">×</a>
                </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Listings Grid -->
        <?php if (empty($listings)): ?>
            <div class="empty-state marketplace-empty">
                <span class="empty-state-icon">🔍</span>
                <h3>No listings found</h3>
                <p>Try adjusting your filters or search for something different.</p>
                <a href="marketplace.php" class="btn btn-primary">Browse All Listings</a>
            </div>
        <?php else: ?>
            <div class="listings-grid">
                <?php foreach ($listings as $listing): ?>
                    <a href="listing.php?id=<?= $listing['id'] ?>" class="listing-card-link">
                        <div class="listing-card card">
                            <!-- Image -->
                            <div class="listing-card-image">
                                <?php 
                                $images = json_decode($listing['images'], true);
                                $firstImage = !empty($images) ? $images[0] : null;
                                ?>
                                <?php if ($firstImage): ?>
                                    <img src="<?= htmlspecialchars($firstImage) ?>" alt="<?= htmlspecialchars($listing['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="listing-card-image-placeholder">
                                        <span>
                                            <?= $listing['listing_type'] === 'product' ? '📦' : ($listing['listing_type'] === 'service' ? '🛠️' : '🌍') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Badges -->
                                <div class="listing-card-badges">
                                    <?php if ($listing['ai_priced']): ?>
                                        <span class="badge badge-ai listing-card-badge">✦ Fair Price</span>
                                    <?php endif; ?>
                                    <?php if ($listing['is_verified']): ?>
                                        <span class="badge badge-verified listing-card-badge">🛡️ Verified</span>
                                    <?php endif; ?>
                                </div>

                                <!-- Type Badge -->
                                <span class="listing-type-badge badge-<?= $listing['listing_type'] === 'product' ? 'product' : ($listing['listing_type'] === 'service' ? 'service' : 'experience') ?>">
                                    <?= $listing['listing_type'] === 'product' ? 'Product' : ($listing['listing_type'] === 'service' ? 'Service' : 'Experience') ?>
                                </span>
                            </div>

                            <!-- Content -->
                            <div class="listing-card-body">
                                <h3 class="listing-card-title"><?= htmlspecialchars($listing['title']) ?></h3>
                                
                                <div class="listing-card-seller">
                                    <div class="seller-avatar-mini">
                                        <?php if ($listing['seller_avatar']): ?>
                                            <img src="<?= htmlspecialchars($listing['seller_avatar']) ?>" alt="<?= htmlspecialchars($listing['seller_name']) ?>">
                                        <?php else: ?>
                                            <span class="avatar-placeholder-mini"><?= strtoupper(substr($listing['seller_name'], 0, 1)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="seller-name"><?= htmlspecialchars($listing['seller_name']) ?></span>
                                    <?php if ($listing['seller_location']): ?>
                                        <span class="seller-location">· <?= htmlspecialchars($listing['seller_location']) ?></span>
                                    <?php endif; ?>
                                </div>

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
                                            <span class="review-count">(<?= $listing['review_count'] ?>)</span>
                                        <?php else: ?>
                                            <span class="no-reviews">New</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="marketplace.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="btn btn-ghost pagination-btn">← Previous</a>
                <?php else: ?>
                    <span class="btn btn-ghost pagination-btn disabled">← Previous</span>
                <?php endif; ?>

                <div class="pagination-info">
                    Page <?= $page ?> of <?= $totalPages ?>
                </div>

                <?php if ($page < $totalPages): ?>
                    <a href="marketplace.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="btn btn-ghost pagination-btn">Next →</a>
                <?php else: ?>
                    <span class="btn btn-ghost pagination-btn disabled">Next →</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</div>

<!-- Inline JavaScript for filters -->
<script>
function applySubFilter(value) {
    const urlParams = new URLSearchParams(window.location.search);
    if (value) {
        urlParams.set('sub', value);
    } else {
        urlParams.delete('sub');
    }
    urlParams.delete('page');
    window.location.search = urlParams.toString();
}

function applyLocationFilter(value) {
    const urlParams = new URLSearchParams(window.location.search);
    if (value) {
        urlParams.set('location', value);
    } else {
        urlParams.delete('location');
    }
    urlParams.delete('page');
    window.location.search = urlParams.toString();
}

// Live search debounce
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    let debounceTimer;
    
    if (searchInput && searchForm) {
        // Only auto-submit if the user is typing a new search (not on initial load)
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                if (searchInput.value.length >= 2 || searchInput.value.length === 0) {
                    searchForm.submit();
                }
            }, 500);
        });
    }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>