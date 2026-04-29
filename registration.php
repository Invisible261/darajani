<?php
// Registration page — Darajani
require_once __DIR__ . '/includes/header.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Get pre-selected role from URL (from landing page cards)
$preselectedRole = isset($_GET['role']) ? $_GET['role'] : '';
$validRoles = ['producer', 'service_provider', 'experience_host', 'buyer'];
if (!in_array($preselectedRole, $validRoles)) {
    $preselectedRole = '';
}

// Define sub-categories for each role
$subCategories = [
    'producer' => [
        'farm_produce'     => 'Farm Produce — crops, fruits, vegetables',
        'fish_seafood'     => 'Fish & Seafood',
        'handcraft_wood'   => 'Handcraft & Woodwork',
        'textiles_tailoring' => 'Textiles & Tailoring',
        'food_beverages'   => 'Food & Beverages',
        'furniture_home'   => 'Furniture & Home Goods',
        'beauty_personal'  => 'Beauty & Personal Care',
        'other_product'    => 'Other Products'
    ],
    'service_provider' => [
        'design_creative'   => 'Design & Creative',
        'writing_translation' => 'Writing & Translation',
        'technology_it'     => 'Technology & IT',
        'education_tutoring' => 'Education & Tutoring',
        'trades_repairs'    => 'Trades & Repairs',
        'health_wellness'   => 'Health & Wellness',
        'legal_financial'   => 'Legal & Financial',
        'other_service'     => 'Other Services'
    ],
    'experience_host' => [
        'nature_wildlife'   => 'Nature & Wildlife',
        'cultural_historical' => 'Cultural & Historical',
        'adventure_sport'   => 'Adventure & Sport',
        'food_culinary'     => 'Food & Culinary',
        'marine_water'      => 'Marine & Water',
        'community_village' => 'Community & Village',
        'other_experience'  => 'Other Experiences'
    ],
    'buyer' => [] // Buyers don't need sub-category
];

// Handle form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = trim($_POST['name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';
    $confirmPass  = $_POST['confirm_password'] ?? '';
    $userRole     = $_POST['user_role'] ?? '';
    $subCategory  = $_POST['sub_category'] ?? '';
    $location     = trim($_POST['location'] ?? '');

    // Validation
    if (empty($name)) {
        $errors['name'] = 'Name is required.';
    } elseif (strlen($name) < 2) {
        $errors['name'] = 'Name must be at least 2 characters.';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        // Check if email already exists
        $existing = getUserByEmail($email);
        if ($existing) {
            $errors['email'] = 'An account with this email already exists. <a href="login.php">Log in instead?</a>';
        }
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }

    if ($password !== $confirmPass) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!in_array($userRole, $validRoles)) {
        $errors['user_role'] = 'Please select a valid role.';
    }

    // Sub-category required for non-buyer roles
    if ($userRole !== 'buyer' && empty($subCategory)) {
        $errors['sub_category'] = 'Please select a sub-category.';
    }

    // If no errors, create the user
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password, user_role, sub_category, location)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        try {
            $stmt->execute([
                $name,
                $email,
                $hashedPassword,
                $userRole,
                $userRole !== 'buyer' ? $subCategory : null,
                $location ?: null
            ]);
            
            $newUserId = $pdo->lastInsertId();
            
            // Log the user in
            loginUser($newUserId);
            
            // Redirect to dashboard
            header('Location: dashboard.php?welcome=1');
            exit;
            
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

// Determine current step
$step = 1;
if ($preselectedRole || isset($_POST['user_role'])) {
    $step = 2;
}
?>

<div class="register-page">
    <div class="container">
        <div class="register-wrapper">
            
            <!-- Progress Steps -->
            <div class="register-progress">
                <div class="progress-step <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>">
                    <div class="progress-step-number">1</div>
                    <span class="progress-step-label">Choose Role</span>
                </div>
                <div class="progress-line <?= $step >= 2 ? 'active' : '' ?>"></div>
                <div class="progress-step <?= $step >= 2 ? 'active' : '' ?>">
                    <div class="progress-step-number">2</div>
                    <span class="progress-step-label">Create Account</span>
                </div>
            </div>

            <!-- Flash Messages -->
            <?php if (!empty($errors['general'])): ?>
                <div class="flash-message flash-error"><?= $errors['general'] ?></div>
            <?php endif; ?>

            <!-- Step 1: Role Selection -->
            <?php if ($step === 1): ?>
            <div class="register-card" id="step1">
                <div class="register-card-header">
                    <h1>Join Darajani</h1>
                    <p>What brings you here? Choose the role that best describes what you do.</p>
                </div>
                
                <form method="POST" action="register.php" id="roleForm">
                    <div class="role-selection-grid">
                        <!-- Producer -->
                        <label class="role-option producer">
                            <input type="radio" name="user_role" value="producer" required>
                            <span class="role-option-content">
                                <span class="role-option-icon">🏭</span>
                                <span class="role-option-title">Producer</span>
                                <span class="role-option-desc">You make or grow something physical — farmer, fisher, carpenter, tailor, baker, potter...</span>
                                <span class="role-option-badge products">Products</span>
                            </span>
                        </label>

                        <!-- Service Provider -->
                        <label class="role-option service">
                            <input type="radio" name="user_role" value="service_provider" required>
                            <span class="role-option-content">
                                <span class="role-option-icon">🛠️</span>
                                <span class="role-option-title">Service Provider</span>
                                <span class="role-option-desc">You offer a skill or trade — designer, translator, mechanic, tutor, photographer, electrician...</span>
                                <span class="role-option-badge services">Services</span>
                            </span>
                        </label>

                        <!-- Experience Host -->
                        <label class="role-option experience">
                            <input type="radio" name="user_role" value="experience_host" required>
                            <span class="role-option-content">
                                <span class="role-option-icon">🌍</span>
                                <span class="role-option-title">Experience Host</span>
                                <span class="role-option-desc">You offer a real-world experience — tour guide, safari host, cooking class, dive instructor...</span>
                                <span class="role-option-badge experiences">Experiences</span>
                            </span>
                        </label>

                        <!-- Buyer -->
                        <label class="role-option buyer-option">
                            <input type="radio" name="user_role" value="buyer" required>
                            <span class="role-option-content">
                                <span class="role-option-icon">👤</span>
                                <span class="role-option-title">Buyer</span>
                                <span class="role-option-desc">You're here to browse, buy products, hire services, or book experiences. No selling — just discovering.</span>
                                <span class="role-option-badge buyer-badge">Browse & Buy</span>
                            </span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-accent btn-lg register-continue-btn">
                        Continue →
                    </button>
                </form>

                <p class="register-login-link">
                    Already have an account? <a href="login.php">Log in</a>
                </p>
            </div>
            <?php endif; ?>

            <!-- Step 2: Account Details -->
            <?php if ($step === 2): ?>
            <?php 
                $selectedRole = $preselectedRole ?: ($_POST['user_role'] ?? '');
                $roleLabels = [
                    'producer'          => 'Producer',
                    'service_provider'  => 'Service Provider',
                    'experience_host'   => 'Experience Host',
                    'buyer'             => 'Buyer'
                ];
                $roleLabel = $roleLabels[$selectedRole] ?? '';
            ?>
            <div class="register-card" id="step2">
                <div class="register-card-header">
                    <a href="register.php" class="register-back-link">← Change role</a>
                    <h1>Create Your Account</h1>
                    <p>You're joining as a <strong><?= htmlspecialchars($roleLabel) ?></strong></p>
                </div>

                <form method="POST" action="register.php" class="register-form" novalidate>
                    <input type="hidden" name="user_role" value="<?= htmlspecialchars($selectedRole) ?>">

                    <!-- Name -->
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="form-input <?= isset($errors['name']) ? 'input-error' : '' ?>"
                            value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                            placeholder="e.g. Amina Mwangi"
                            required
                        >
                        <?php if (isset($errors['name'])): ?>
                            <span class="form-error"><?= $errors['name'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input <?= isset($errors['email']) ? 'input-error' : '' ?>"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            placeholder="e.g. amina@example.com"
                            required
                        >
                        <?php if (isset($errors['email'])): ?>
                            <span class="form-error"><?= $errors['email'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Location -->
                    <div class="form-group">
                        <label for="location" class="form-label">Location <span class="form-hint">(optional)</span></label>
                        <input 
                            type="text" 
                            id="location" 
                            name="location" 
                            class="form-input"
                            value="<?= htmlspecialchars($_POST['location'] ?? '') ?>"
                            placeholder="e.g. Morogoro, Tanzania"
                        >
                    </div>

                    <!-- Sub-Category (only for non-buyer roles) -->
                    <?php if ($selectedRole !== 'buyer' && isset($subCategories[$selectedRole])): ?>
                    <div class="form-group">
                        <label for="sub_category" class="form-label">What do you offer?</label>
                        <select 
                            id="sub_category" 
                            name="sub_category" 
                            class="form-select <?= isset($errors['sub_category']) ? 'input-error' : '' ?>"
                            required
                        >
                            <option value="">— Select your sub-category —</option>
                            <?php foreach ($subCategories[$selectedRole] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= (isset($_POST['sub_category']) && $_POST['sub_category'] === $value) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['sub_category'])): ?>
                            <span class="form-error"><?= $errors['sub_category'] ?></span>
                        <?php endif; ?>
                        <span class="form-hint">This helps buyers find you in the marketplace.</span>
                    </div>
                    <?php endif; ?>

                    <!-- Password -->
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input <?= isset($errors['password']) ? 'input-error' : '' ?>"
                            placeholder="At least 6 characters"
                            required
                            minlength="6"
                        >
                        <?php if (isset($errors['password'])): ?>
                            <span class="form-error"><?= $errors['password'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-input <?= isset($errors['confirm_password']) ? 'input-error' : '' ?>"
                            placeholder="Type your password again"
                            required
                        >
                        <?php if (isset($errors['confirm_password'])): ?>
                            <span class="form-error"><?= $errors['confirm_password'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Terms -->
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="terms" required>
                            <span>I agree to the <a href="#" target="_blank">Terms of Service</a> and <a href="#" target="_blank">Privacy Policy</a></span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-accent btn-lg register-submit-btn">
                        Create Account
                    </button>
                </form>

                <p class="register-login-link">
                    Already have an account? <a href="login.php">Log in</a>
                </p>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>