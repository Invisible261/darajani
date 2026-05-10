<?php
// Login page — Darajani
require_once __DIR__ . '/includes/header.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Handle form submission
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($email)) {
        $errors['email'] = 'Email is required.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    }

    // Attempt login if no validation errors
    if (empty($errors)) {
        $user = getUserByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            loginUser($user['id']);
            
            // Redirect to intended page or dashboard
            $redirect = $_GET['redirect'] ?? 'dashboard.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $errors['general'] = 'Invalid email or password. Please try again.';
        }
    }
}

// Check for logout message
$justLoggedOut = isset($_GET['message']) && $_GET['message'] === 'logged_out';
?>

<div class="login-page">
    <div class="container">
        <div class="login-wrapper">
            <div class="login-card">
                <div class="login-card-header">
                    <a href="index.php" class="login-brand">
                        <span>🇹🇿</span> Darajani
                    </a>
                    <h1>Welcome back</h1>
                    <p>Log in to your Darajani account</p>
                </div>

                <?php if ($justLoggedOut): ?>
                    <div class="flash-message flash-info">You've been logged out. See you soon!</div>
                <?php endif; ?>

                <?php if (isset($errors['general'])): ?>
                    <div class="flash-message flash-error"><?= $errors['general'] ?></div>
                <?php endif; ?>

                <form method="POST" action="login.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" class="login-form" novalidate>
                    
                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input <?= isset($errors['email']) ? 'input-error' : '' ?>"
                            value="<?= htmlspecialchars($email) ?>"
                            placeholder="e.g. amina@example.com"
                            required
                            autofocus
                        >
                        <?php if (isset($errors['email'])): ?>
                            <span class="form-error"><?= $errors['email'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input <?= isset($errors['password']) ? 'input-error' : '' ?>"
                            placeholder="Enter your password"
                            required
                        >
                        <?php if (isset($errors['password'])): ?>
                            <span class="form-error"><?= $errors['password'] ?></span>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-accent btn-lg login-submit-btn">
                        Log In
                    </button>
                </form>

                <p class="login-register-link">
                    Don't have an account? <a href="register.php">Create one</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
