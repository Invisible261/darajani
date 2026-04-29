<?php
// Landing page — Darajani
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-badge">
        <span class="hero-badge-dot"></span>
        Now live across Tanzania
    </div>
    <h1 class="hero-title">
        Tanzania's Bridge to the World
        <span class="hero-title-sw">Daraja la Tanzania kwa Dunia</span>
    </h1>
    <p class="hero-subtitle">
        From farmers and fishers to designers and tour guides — Darajani gives every Tanzanian a verified economic presence and connects them to buyers worldwide.
    </p>
    <div class="hero-roles">
        <span class="hero-role-pill producer">🏭 Producers</span>
        <span class="hero-role-pill service">🛠️ Service Providers</span>
        <span class="hero-role-pill experience">🌍 Experience Hosts</span>
    </div>
    <div class="hero-actions">
        <a href="register.php" class="btn btn-accent btn-lg">Start Selling</a>
        <a href="marketplace.php" class="btn btn-secondary btn-lg">Browse Marketplace</a>
    </div>
</section>

<!-- Stats Ticker -->
<div class="stats-ticker">
    <div class="stats-ticker-track">
        <span class="stat-item"><span class="stat-number">2,847</span> Producers</span>
        <span class="stat-dot"></span>
        <span class="stat-item"><span class="stat-number">5,120</span> Service Providers</span>
        <span class="stat-dot"></span>
        <span class="stat-item"><span class="stat-number">389</span> Experience Hosts</span>
        <span class="stat-dot"></span>
        <span class="stat-item"><span class="stat-number">58,000+</span> Transactions</span>
        <span class="stat-dot"></span>
        <span class="stat-item">Trusted by <span class="stat-number">22,000+</span> Users</span>
        <span class="stat-dot"></span>
        <span class="stat-item"><span class="stat-number">2,847</span> Producers</span>
        <span class="stat-dot"></span>
        <span class="stat-item"><span class="stat-number">5,120</span> Service Providers</span>
        <span class="stat-dot"></span>
        <span class="stat-item"><span class="stat-number">389</span> Experience Hosts</span>
        <span class="stat-dot"></span>
        <span class="stat-item"><span class="stat-number">58,000+</span> Transactions</span>
        <span class="stat-dot"></span>
        <span class="stat-item">Trusted by <span class="stat-number">22,000+</span> Users</span>
    </div>
</div>

<!-- Role Cards Section -->
<section class="role-cards-section" id="roles">
    <div class="container">
        <div class="section-header">
            <span class="section-label">Three Ways to Earn</span>
            <h2 class="section-title">What do you do?</h2>
            <p class="section-subtitle">Choose your role. We handle the platform. You focus on what you do best.</p>
        </div>
        <div class="role-cards-grid">
            
            <!-- Producer Card -->
            <div class="role-card producer animate-on-scroll">
                <div class="role-card-header">
                    <span class="role-card-icon">🏭</span>
                    <span class="role-card-badge products">Products</span>
                </div>
                <h3>Producer</h3>
                <p class="role-card-desc">You make or grow something real. List your products, get AI-suggested fair pricing, and sell to buyers locally and internationally.</p>
                <div class="role-card-examples">
                    <span class="role-card-example-tag">Farmer</span>
                    <span class="role-card-example-tag">Fisher</span>
                    <span class="role-card-example-tag">Carpenter</span>
                    <span class="role-card-example-tag">Tailor</span>
                    <span class="role-card-example-tag">Potter</span>
                    <span class="role-card-example-tag">Baker</span>
                    <span class="role-card-example-tag">+ more</span>
                </div>
                <a href="register.php?role=producer" class="btn btn-primary">Join as Producer</a>
            </div>

            <!-- Service Provider Card -->
            <div class="role-card service animate-on-scroll">
                <div class="role-card-header">
                    <span class="role-card-icon">🛠️</span>
                    <span class="role-card-badge services">Services</span>
                </div>
                <h3>Service Provider</h3>
                <p class="role-card-desc">You offer a skill or trade. Build a verified profile with portfolio and ratings. Get hired by clients across Tanzania and beyond.</p>
                <div class="role-card-examples">
                    <span class="role-card-example-tag">Designer</span>
                    <span class="role-card-example-tag">Translator</span>
                    <span class="role-card-example-tag">Mechanic</span>
                    <span class="role-card-example-tag">Tutor</span>
                    <span class="role-card-example-tag">Photographer</span>
                    <span class="role-card-example-tag">Electrician</span>
                    <span class="role-card-example-tag">+ more</span>
                </div>
                <a href="register.php?role=service_provider" class="btn btn-primary">Join as Service Provider</a>
            </div>

            <!-- Experience Host Card -->
            <div class="role-card experience animate-on-scroll">
                <div class="role-card-header">
                    <span class="role-card-icon">🌍</span>
                    <span class="role-card-badge experiences">Experiences</span>
                </div>
                <h3>Experience Host</h3>
                <p class="role-card-desc">You offer a real-world experience. List your tours, classes, or adventures. Auto-translate listings for international visitors.</p>
                <div class="role-card-examples">
                    <span class="role-card-example-tag">Tour Guide</span>
                    <span class="role-card-example-tag">Safari Host</span>
                    <span class="role-card-example-tag">Cooking Class</span>
                    <span class="role-card-example-tag">Dive Instructor</span>
                    <span class="role-card-example-tag">Homestay Host</span>
                    <span class="role-card-example-tag">Cultural Performer</span>
                    <span class="role-card-example-tag">+ more</span>
                </div>
                <a href="register.php?role=experience_host" class="btn btn-primary">Join as Experience Host</a>
            </div>

        </div>
    </div>
</section>

<!-- How It Works -->
<section class="how-it-works" id="how-it-works">
    <div class="container">
        <div class="section-header">
            <span class="section-label">Simple & Fast</span>
            <h2 class="section-title">How Darajani works</h2>
            <p class="section-subtitle">From sign-up to your first sale in three easy steps.</p>
        </div>
        <div class="steps-grid">
            <div class="step-card animate-on-scroll">
                <div class="step-number">1</div>
                <h3>Create Your Profile</h3>
                <p>Choose your role and sub-category. Add photos and tell buyers what you offer. Takes under 2 minutes.</p>
            </div>
            <div class="step-card animate-on-scroll">
                <div class="step-number">2</div>
                <h3>List Your Offer</h3>
                <p>Post your products, services, or experiences. Use AI tools to set fair prices, write bios, or translate descriptions.</p>
            </div>
            <div class="step-card animate-on-scroll">
                <div class="step-number">3</div>
                <h3>Get Matched & Earn</h3>
                <p>Buyers find you. Bookings arrive. You confirm and earn. Real connections, real income, all from Tanzania.</p>
            </div>
        </div>
    </div>
</section>

<!-- Sub-Categories Preview -->
<section class="categories-preview" id="categories">
    <div class="container">
        <div class="section-header">
            <span class="section-label">Everyone Is Included</span>
            <h2 class="section-title">Sub-categories that fit your work</h2>
            <p class="section-subtitle">No matter what you do, there's a place for you on Darajani.</p>
        </div>
        <div class="categories-grid">
            
            <!-- Products -->
            <div class="category-column products animate-on-scroll">
                <h4>🏭 Products</h4>
                <ul>
                    <li>Farm produce — crops, fruits, vegetables</li>
                    <li>Fish & seafood</li>
                    <li>Handcraft & woodwork</li>
                    <li>Textiles & tailoring</li>
                    <li>Food & beverages</li>
                    <li>Furniture & home goods</li>
                    <li>Beauty & personal care</li>
                    <li>Other products</li>
                </ul>
            </div>

            <!-- Services -->
            <div class="category-column services animate-on-scroll">
                <h4>🛠️ Services</h4>
                <ul>
                    <li>Design & creative</li>
                    <li>Writing & translation</li>
                    <li>Technology & IT</li>
                    <li>Education & tutoring</li>
                    <li>Trades & repairs</li>
                    <li>Health & wellness</li>
                    <li>Legal & financial</li>
                    <li>Other services</li>
                </ul>
            </div>

            <!-- Experiences -->
            <div class="category-column experiences animate-on-scroll">
                <h4>🌍 Experiences</h4>
                <ul>
                    <li>Nature & wildlife</li>
                    <li>Cultural & historical</li>
                    <li>Adventure & sport</li>
                    <li>Food & culinary</li>
                    <li>Marine & water</li>
                    <li>Community & village</li>
                    <li>Other experiences</li>
                </ul>
            </div>

        </div>
    </div>
</section>

<!-- Trust Banner -->
<section class="trust-banner">
    <div class="trust-banner-content">
        <h2>Built on Trust. Verified. Real.</h2>
        <p>Every seller is verified. Every review is from a real transaction. Every listing is backed by the Darajani Guarantee — so buyers anywhere can trust what they're buying.</p>
        <div class="trust-badges">
            <span class="trust-badge">
                <span class="trust-badge-icon">🛡️</span> Verified Local Sellers
            </span>
            <span class="trust-badge">
                <span class="trust-badge-icon">★</span> Real Reviews Only
            </span>
            <span class="trust-badge">
                <span class="trust-badge-icon">🔄</span> Easy Bookings
            </span>
            <span class="trust-badge">
                <span class="trust-badge-icon">📋</span> Darajani Guarantee
            </span>
        </div>
    </div>
</section>

<!-- Opportunities Teaser -->
<section class="opportunities-teaser">
    <div class="container">
        <div class="opportunities-teaser-card">
            <div class="opportunities-teaser-badge">📋 Coming Soon</div>
            <h3>Opportunities Feed</h3>
            <p>Jobs, tenders, grants, and scholarships — matched to your role and location. Let opportunity find you, not the other way around.</p>
            <a href="opportunities.php" class="btn btn-ghost">Learn More →</a>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <h2>Ready to build your bridge?</h2>
        <p>Join thousands of Tanzanians already earning on Darajani. Your market. Your world. Your bridge.</p>
        <div class="cta-actions">
            <a href="register.php" class="btn btn-accent btn-lg">Create Your Free Account</a>
            <a href="marketplace.php" class="btn btn-secondary btn-lg">Explore the Marketplace</a>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>