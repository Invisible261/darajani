<?php
// Shared footer — included at the bottom of every page
?>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div>
                <div class="footer-brand-text">🇹🇿 Darajani</div>
                <p class="footer-tagline">Tanzania's bridge to the world. Connecting local producers, service providers, and experience hosts to global opportunity.</p>
            </div>
            <div class="footer-links">
                <h4>Marketplace</h4>
                <ul>
                    <li><a href="marketplace.php?type=product">Products</a></li>
                    <li><a href="marketplace.php?type=service">Services</a></li>
                    <li><a href="marketplace.php?type=experience">Experiences</a></li>
                    <li><a href="marketplace.php">Browse All</a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4>Company</h4>
                <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Contact</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4>Join</h4>
                <ul>
                    <li><a href="register.php?role=producer">As a Producer</a></li>
                    <li><a href="register.php?role=service_provider">As a Service Provider</a></li>
                    <li><a href="register.php?role=experience_host">As an Experience Host</a></li>
                    <li><a href="register.php">As a Buyer</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> Darajani. All rights reserved.</span>
            <span>Made in Tanzania 🇹🇿</span>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
