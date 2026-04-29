<?php
// Create Listing — Darajani
require_once __DIR__ . '/../includes/header.php';

// Must be logged in and not a buyer
requireLogin();
$user = getCurrentUser();

if ($user['user_role'] === 'buyer') {
    header('Location: dashboard.php?error=unauthorized');
    exit;
}

$userId = $user['id'];
$userRole = $user['user_role'];
$subCategory = $user['sub_category'] ?? '';

// Determine listing type from user role
$listingTypeMap = [
    'producer'          => 'product',
    'service_provider'  => 'service',
    'experience_host'   => 'experience'
];
$listingType = $listingTypeMap[$userRole] ?? 'product';

// Sub-category label
$subCategoryLabels = [
    // Products
    'farm_produce'      => 'Farm Produce',
    'fish_seafood'      => 'Fish & Seafood',
    'handcraft_wood'    => 'Handcraft & Woodwork',
    'textiles_tailoring'=> 'Textiles & Tailoring',
    'food_beverages'    => 'Food & Beverages',
    'furniture_home'    => 'Furniture & Home Goods',
    'beauty_personal'   => 'Beauty & Personal Care',
    'other_product'     => 'Other Products',
    // Services
    'design_creative'   => 'Design & Creative',
    'writing_translation'=> 'Writing & Translation',
    'technology_it'     => 'Technology & IT',
    'education_tutoring'=> 'Education & Tutoring',
    'trades_repairs'    => 'Trades & Repairs',
    'health_wellness'   => 'Health & Wellness',
    'legal_financial'   => 'Legal & Financial',
    'other_service'     => 'Other Services',
    // Experiences
    'nature_wildlife'   => 'Nature & Wildlife',
    'cultural_historical'=> 'Cultural & Historical',
    'adventure_sport'   => 'Adventure & Sport',
    'food_culinary'     => 'Food & Culinary',
    'marine_water'      => 'Marine & Water',
    'community_village' => 'Community & Village',
    'other_experience'  => 'Other Experiences'
];
$subCategoryLabel = $subCategoryLabels[$subCategory] ?? $subCategory;

// Handle AI suggestions
$aiSuggestedPrice = null;
$aiTranslatedText = null;

// Check for AI feature triggers
$showAIPrice = isset($_GET['ai']) && $_GET['ai'] === 'price' && $userRole === 'producer';
$showAITranslate = isset($_GET['ai']) && $_GET['ai'] === 'translate' && $userRole === 'experience_host';

// Handle form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title          = trim($_POST['title'] ?? '');
    $description    = trim($_POST['description'] ?? '');
    $descriptionSw  = trim($_POST['description_sw'] ?? '');
    $price          = trim($_POST['price'] ?? '');
    $priceUnit      = trim($_POST['price_unit'] ?? '');
    $location       = trim($_POST['location'] ?? '');
    $useAIPrice     = isset($_POST['ai_priced']);
    
    // Dynamic fields
    $quantity       = trim($_POST['quantity'] ?? '');
    $deliveryTime   = trim($_POST['delivery_time'] ?? '');
    $duration       = trim($_POST['duration'] ?? '');
    $maxGroupSize   = trim($_POST['max_group_size'] ?? '');

    // Validation
    if (empty($title)) {
        $errors['title'] = 'Title is required.';
    } elseif (strlen($title) < 3) {
        $errors['title'] = 'Title must be at least 3 characters.';
    }

    if (empty($description) && empty($descriptionSw)) {
        $errors['description'] = 'Please provide a description in at least one language.';
    }

    if ($price === '') {
        $errors['price'] = 'Price is required.';
    } elseif (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Please enter a valid price.';
    }

    // Image uploads
    $uploadedImages = [];
    if (!empty($_FILES['images']['name'][0])) {
        $totalFiles = count($_FILES['images']['name']);
        $totalFiles = min($totalFiles, 3); // Max 3 images
        
        for ($i = 0; $i < $totalFiles; $i++) {
            $fileTmp   = $_FILES['images']['tmp_name'][$i];
            $fileName  = $_FILES['images']['name'][$i];
            $fileSize  = $_FILES['images']['size'][$i];
            $fileError = $_FILES['images']['error'][$i];
            
            if ($fileError === UPLOAD_ERR_OK) {
                // Validate file type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $fileTmp);
                finfo_close($finfo);
                
                if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
                    $errors['images'] = "File '{$fileName}' is not a valid image. Use JPG, PNG, or WebP.";
                    break;
                }
                
                // Validate file size
                if ($fileSize > MAX_UPLOAD_SIZE) {
                    $errors['images'] = "File '{$fileName}' is too large. Maximum size is " . (MAX_UPLOAD_SIZE / 1024 / 1024) . "MB.";
                    break;
                }
                
                // Generate unique filename
                $extension = pathinfo($fileName, PATHINFO_EXTENSION);
                $newFileName = 'listing_' . time() . '_' . $i . '.' . $extension;
                $uploadPath = __DIR__ . '/../assets/uploads/listings/' . $newFileName;
                
                if (move_uploaded_file($fileTmp, $uploadPath)) {
                    $uploadedImages[] = 'assets/uploads/listings/' . $newFileName;
                }
            }
        }
    }

    // If no errors, save the listing
    if (empty($errors)) {
        $imagesStr = !empty($uploadedImages) ? json_encode($uploadedImages) : null;
        
        $stmt = $pdo->prepare("
            INSERT INTO listings (user_id, title, description, description_sw, listing_type, sub_category, price, price_unit, location, images, ai_priced, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        
        try {
            $stmt->execute([
                $userId,
                $title,
                $description ?: null,
                $descriptionSw ?: null,
                $listingType,
                $subCategory,
                $price,
                $priceUnit ?: null,
                $location ?: null,
                $imagesStr,
                $useAIPrice ? 1 : 0
            ]);
            
            $newListingId = $pdo->lastInsertId();
            
            // Redirect to the new listing
            header('Location: ../listing.php?id=' . $newListingId . '&created=1');
            exit;
            
        } catch (PDOException $e) {
            error_log("Create listing error: " . $e->getMessage());
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

// Dynamic field labels based on role
$fieldLabels = [
    'producer' => [
        'price_placeholder' => 'e.g. 25000',
        'price_unit_placeholder' => 'e.g. per kg, per piece, per bag',
        'extra_field_label' => 'Quantity Available',
        'extra_field_placeholder' => 'e.g. 100 kg, 50 pieces',
        'extra_field_name' => 'quantity'
    ],
    'service_provider' => [
        'price_placeholder' => 'e.g. 50000',
        'price_unit_placeholder' => 'e.g. per project, per hour',
        'extra_field_label' => 'Delivery Time',
        'extra_field_placeholder' => 'e.g. 3 days, 1 week',
        'extra_field_name' => 'delivery_time'
    ],
    'experience_host' => [
        'price_placeholder' => 'e.g. 150000',
        'price_unit_placeholder' => 'e.g. per person, per group',
        'extra_field_label' => 'Duration',
        'extra_field_placeholder' => 'e.g. 1 day, 4 hours',
        'extra_field_name' => 'duration'
    ]
];

$labels = $fieldLabels[$userRole] ?? $fieldLabels['producer'];
?>

<div class="create-listing-page">
    <div class="container">
        <div class="create-listing-wrapper">
            
            <!-- Back link -->
            <a href="../dashboard.php" class="back-link">← Back to Dashboard</a>

            <div class="create-listing-card">
                <div class="create-listing-header">
                    <h1>Create New Listing</h1>
                    <p>
                        Listing as a 
                        <span class="badge badge-<?= $listingType === 'product' ? 'product' : ($listingType === 'service' ? 'service' : 'experience') ?>">
                            <?= htmlspecialchars($subCategoryLabel) ?>
                        </span>
                    </p>
                </div>

                <?php if (isset($errors['general'])): ?>
                    <div class="flash-message flash-error"><?= $errors['general'] ?></div>
                <?php endif; ?>

                <form method="POST" action="create_listing.php<?= $showAIPrice ? '?ai=price' : ($showAITranslate ? '?ai=translate' : '') ?>" enctype="multipart/form-data" class="create-listing-form" novalidate>
                    
                    <!-- Title -->
                    <div class="form-group">
                        <label for="title" class="form-label">Listing Title <span class="required">*</span></label>
                        <input 
                            type="text" 
                            id="title" 
                            name="title" 
                            class="form-input <?= isset($errors['title']) ? 'input-error' : '' ?>"
                            value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                            placeholder="<?php
                                if ($userRole === 'producer') echo 'e.g. Fresh Maize from Morogoro';
                                elseif ($userRole === 'service_provider') echo 'e.g. Professional Logo Design';
                                else echo 'e.g. Kilimanjaro Day Hike';
                            ?>"
                            required
                        >
                        <?php if (isset($errors['title'])): ?>
                            <span class="form-error"><?= $errors['title'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Description (English) -->
                    <div class="form-group">
                        <label for="description" class="form-label">Description (English)</label>
                        <textarea 
                            id="description" 
                            name="description" 
                            class="form-textarea <?= isset($errors['description']) ? 'input-error' : '' ?>"
                            rows="4"
                            placeholder="Describe what you're offering in detail..."
                        ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <span class="form-error"><?= $errors['description'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Description (Swahili) -->
                    <div class="form-group">
                        <label for="description_sw" class="form-label">Description (Swahili) <span class="form-hint">— optional</span></label>
                        <textarea 
                            id="description_sw" 
                            name="description_sw" 
                            class="form-textarea"
                            rows="4"
                            placeholder="Eleza unachotoa kwa Kiswahili..."
                        ><?= htmlspecialchars($_POST['description_sw'] ?? '') ?></textarea>
                        
                        <?php if ($userRole === 'experience_host'): ?>
                            <div class="ai-action-row">
                                <button type="button" class="btn btn-sm btn-ghost ai-translate-btn" id="translateToSw">
                                    🌐 Translate English → Swahili (AI)
                                </button>
                                <button type="button" class="btn btn-sm btn-ghost ai-translate-btn" id="translateToEn">
                                    🌐 Translate Swahili → English (AI)
                                </button>
                                <span class="ai-status" id="translateStatus"></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Price -->
                    <div class="form-row">
                        <div class="form-group form-group-flex">
                            <label for="price" class="form-label">Price (TSh) <span class="required">*</span></label>
                            <input 
                                type="number" 
                                id="price" 
                                name="price" 
                                class="form-input <?= isset($errors['price']) ? 'input-error' : '' ?>"
                                value="<?= htmlspecialchars($_POST['price'] ?? ($aiSuggestedPrice ?? '')) ?>"
                                placeholder="<?= $labels['price_placeholder'] ?>"
                                min="0"
                                step="100"
                                required
                            >
                            <?php if (isset($errors['price'])): ?>
                                <span class="form-error"><?= $errors['price'] ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="form-group form-group-flex">
                            <label for="price_unit" class="form-label">Unit</label>
                            <input 
                                type="text" 
                                id="price_unit" 
                                name="price_unit" 
                                class="form-input"
                                value="<?= htmlspecialchars($_POST['price_unit'] ?? '') ?>"
                                placeholder="<?= $labels['price_unit_placeholder'] ?>"
                            >
                        </div>
                    </div>

                    <!-- AI Price Suggestion (Producers only) -->
                    <?php if ($userRole === 'producer'): ?>
                        <div class="ai-action-row">
                            <button type="button" class="btn btn-sm btn-ghost ai-price-btn" id="suggestPriceBtn">
                                ✦ Suggest Fair Price (AI)
                            </button>
                            <label class="checkbox-label ai-priced-label">
                                <input type="checkbox" name="ai_priced" id="aiPricedCheck" <?= isset($_POST['ai_priced']) ? 'checked' : '' ?>>
                                <span>Show "Fair Price" badge on this listing</span>
                            </label>
                            <span class="ai-status" id="priceStatus"></span>
                        </div>
                    <?php endif; ?>

                    <!-- Dynamic Extra Field -->
                    <div class="form-group">
                        <label for="<?= $labels['extra_field_name'] ?>" class="form-label"><?= $labels['extra_field_label'] ?></label>
                        <input 
                            type="text" 
                            id="<?= $labels['extra_field_name'] ?>" 
                            name="<?= $labels['extra_field_name'] ?>" 
                            class="form-input"
                            value="<?= htmlspecialchars($_POST[$labels['extra_field_name']] ?? '') ?>"
                            placeholder="<?= $labels['extra_field_placeholder'] ?>"
                        >
                    </div>

                    <!-- Max Group Size (Experience Hosts only) -->
                    <?php if ($userRole === 'experience_host'): ?>
                        <div class="form-group">
                            <label for="max_group_size" class="form-label">Maximum Group Size</label>
                            <input 
                                type="number" 
                                id="max_group_size" 
                                name="max_group_size" 
                                class="form-input"
                                value="<?= htmlspecialchars($_POST['max_group_size'] ?? '') ?>"
                                placeholder="e.g. 10"
                                min="1"
                            >
                        </div>
                    <?php endif; ?>

                    <!-- Location -->
                    <div class="form-group">
                        <label for="location" class="form-label">Location</label>
                        <input 
                            type="text" 
                            id="location" 
                            name="location" 
                            class="form-input"
                            value="<?= htmlspecialchars($_POST['location'] ?? $user['location'] ?? '') ?>"
                            placeholder="e.g. Morogoro, Tanzania"
                        >
                    </div>

                    <!-- Images -->
                    <div class="form-group">
                        <label for="images" class="form-label">Images <span class="form-hint">— up to 3 images</span></label>
                        <div class="file-upload-area" id="fileUploadArea">
                            <input 
                                type="file" 
                                id="images" 
                                name="images[]" 
                                class="file-input"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                style="display:none;"
                            >
                            <div class="file-upload-content" id="uploadTrigger">
                                <span class="file-upload-icon">📷</span>
                                <p>Click to upload images</p>
                                <span class="file-upload-hint">JPG, PNG, or WebP — max 5MB each</span>
                            </div>
                            <div class="file-preview-grid" id="imagePreview"></div>
                        </div>
                        <?php if (isset($errors['images'])): ?>
                            <span class="form-error"><?= $errors['images'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Submit -->
                    <div class="form-actions">
                        <a href="../dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-accent btn-lg">Publish Listing</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<!-- Inline JavaScript for this page -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // ========== IMAGE UPLOAD PREVIEW ==========
    const fileInput = document.getElementById('images');
    const uploadTrigger = document.getElementById('uploadTrigger');
    const imagePreview = document.getElementById('imagePreview');
    
    if (uploadTrigger && fileInput) {
        uploadTrigger.addEventListener('click', function() {
            fileInput.click();
        });
        
        // Drag and drop
        const uploadArea = document.getElementById('fileUploadArea');
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', function() {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            fileInput.files = e.dataTransfer.files;
            updateImagePreview();
        });
        
        fileInput.addEventListener('change', updateImagePreview);
    }
    
    function updateImagePreview() {
        imagePreview.innerHTML = '';
        const files = Array.from(fileInput.files).slice(0, 3);
        
        files.forEach(function(file, index) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.createElement('div');
                preview.className = 'file-preview-item';
                preview.innerHTML = `
                    <img src="${e.target.result}" alt="Preview ${index + 1}">
                    <button type="button" class="file-preview-remove" data-index="${index}">×</button>
                `;
                imagePreview.appendChild(preview);
            };
            reader.readAsDataURL(file);
        });
        
        if (files.length > 0) {
            uploadTrigger.style.display = 'none';
        } else {
            uploadTrigger.style.display = 'flex';
        }
    }

    // ========== AI PRICE SUGGESTION ==========
    const suggestPriceBtn = document.getElementById('suggestPriceBtn');
    const priceStatus = document.getElementById('priceStatus');
    const priceInput = document.getElementById('price');
    const aiPricedCheck = document.getElementById('aiPricedCheck');
    
    if (suggestPriceBtn) {
        suggestPriceBtn.addEventListener('click', function() {
            const productType = '<?= htmlspecialchars($subCategory) ?>';
            const location = document.getElementById('location').value || '<?= htmlspecialchars($user['location'] ?? 'Tanzania') ?>';
            
            suggestPriceBtn.disabled = true;
            suggestPriceBtn.textContent = '⏳ Analyzing market...';
            priceStatus.textContent = '';
            
            // Simulate AI call (in production, this hits your Python script)
            setTimeout(function() {
                // This would be: fetch('ai_handler.php?action=price&product=' + productType + '&location=' + location)
                const suggestedPrice = Math.floor(Math.random() * (50000 - 5000) + 5000);
                priceInput.value = suggestedPrice;
                if (aiPricedCheck) aiPricedCheck.checked = true;
                
                suggestPriceBtn.disabled = false;
                suggestPriceBtn.textContent = '✦ Suggest Fair Price (AI)';
                priceStatus.textContent = '✅ Suggested price: TSh ' + suggestedPrice.toLocaleString();
                priceStatus.style.color = 'var(--color-success)';
            }, 1500);
        });
    }

    // ========== AI TRANSLATION ==========
    const translateToSw = document.getElementById('translateToSw');
    const translateToEn = document.getElementById('translateToEn');
    const translateStatus = document.getElementById('translateStatus');
    const descEn = document.getElementById('description');
    const descSw = document.getElementById('description_sw');
    
    if (translateToSw) {
        translateToSw.addEventListener('click', function() {
            if (!descEn.value.trim()) {
                translateStatus.textContent = 'Please enter English text first.';
                translateStatus.style.color = 'var(--color-error)';
                return;
            }
            
            translateToSw.disabled = true;
            translateToSw.textContent = '⏳ Translating...';
            
            // Simulate AI translation
            setTimeout(function() {
                descSw.value = '[Swahili translation of: ' + descEn.value.substring(0, 100) + '...]';
                translateToSw.disabled = false;
                translateToSw.textContent = '🌐 Translate English → Swahili (AI)';
                translateStatus.textContent = '✅ Translated to Swahili';
                translateStatus.style.color = 'var(--color-success)';
            }, 1000);
        });
    }
    
    if (translateToEn) {
        translateToEn.addEventListener('click', function() {
            if (!descSw.value.trim()) {
                translateStatus.textContent = 'Please enter Swahili text first.';
                translateStatus.style.color = 'var(--color-error)';
                return;
            }
            
            translateToEn.disabled = true;
            translateToEn.textContent = '⏳ Translating...';
            
            setTimeout(function() {
                descEn.value = '[English translation of: ' + descSw.value.substring(0, 100) + '...]';
                translateToEn.disabled = false;
                translateToEn.textContent = '🌐 Translate Swahili → English (AI)';
                translateStatus.textContent = '✅ Translated to English';
                translateStatus.style.color = 'var(--color-success)';
            }, 1000);
        });
    }

});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>