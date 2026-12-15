<!-- ================================
     FOOTER
================================ -->
<footer class="site-footer">
    <?php
    require_once __DIR__ . '/../backend/include/company_info.php';
    require_once __DIR__ . '/../backend/include/settings_helper.php';
    $footerContact = SettingsStore::contactInfo();
    ?>
    <div class="footer-main">
        <!-- BRAND -->
        <div class="footer-brand">
            <div class="logo">
                <a href="index.php"><img src="assets/images/logo.png?v=2" alt="News4Nepal"></a>
            </div>
            <p>
                Independent news and information from Nepal and around
                the world. Stay informed with the stories that matter.
            </p>
            <span class="footer-status">
                ● NEWS4NEPAL ONLINE
            </span>
            <?= CompanyInfo::renderFooterContact($footerContact) ?>
        </div>

        <!-- QUICK LINKS -->
        <div class="footer-column">
            <h3>DISCOVER</h3>
            <a href="index.php">Home</a>
            <a href="index.php#latest">Latest Stories</a>
            <a href="careers.php">Careers & Jobs</a>
            <a href="search.php">Search Archive</a>
            <a href="about.php">About Newsroom</a>
            <a href="team.php">Our Team</a>
            <a href="contact.php">Contact & News Tips</a>
            <a href="rss.php">RSS News Feed</a>
        </div>

        <!-- CATEGORIES -->
        <div class="footer-column">
            <h3>CATEGORIES</h3>
            <a href="category.php?slug=politics">Politics</a>
            <a href="category.php?slug=nepal">Nepal</a>
            <a href="category.php?slug=world">World</a>
            <a href="category.php?slug=business">Business</a>
            <div class="footer-other-cats" id="footerOtherCatWrap">
                <button type="button" class="footer-other-cat-btn" id="footerOtherCatBtn" aria-expanded="false">
                    <span>Other Categories</span>
                    <span class="nav-dropdown-caret" aria-hidden="true">▾</span>
                </button>
                <div class="footer-other-cat-menu" id="footerOtherCategories">
                    <a href="category.php?slug=technology">Technology</a>
                    <a href="category.php?slug=sports">Sports</a>
                    <a href="category.php?slug=entertainment">Entertainment</a>
                    <a href="category.php?slug=all">All Categories →</a>
                </div>
            </div>
        </div>

        <!-- SOCIAL -->
        <div class="footer-column">
            <h3>FOLLOW US</h3>
            <a href="https://facebook.com" target="_blank">Facebook</a>
            <a href="https://instagram.com" target="_blank">Instagram</a>
            <a href="https://youtube.com" target="_blank">YouTube</a>
            <a href="https://x.com" target="_blank">X / Twitter</a>
            <a href="admin/login.php" style="opacity:0.6; font-size:12px; margin-top:8px; display:inline-block;">Staff Portal 🔐</a>
        </div>
    </div>

    <!-- FOOTER BOTTOM -->
    <div class="footer-bottom">
        <div class="footer-copyright">
            <span>© 2026 <strong><?= htmlspecialchars(CompanyInfo::BRAND_NAME, ENT_QUOTES, 'UTF-8') ?></strong> &bull; <?= htmlspecialchars(CompanyInfo::NAME, ENT_QUOTES, 'UTF-8') ?>. All rights reserved.</span>
            <span class="footer-subtext footer-reg-line"><?= htmlspecialchars(CompanyInfo::footerMetaLine(), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="footer-legal-links">
            <a href="about.php">Editorial Standards</a>
            <a href="contact.php">Send a Tip</a>
            <a href="sitemap.php">XML Sitemap</a>
        </div>
    </div>
</footer>

<script src="assets/js/nepali-date.js?v=1"></script>
<script src="assets/js/script.js?v=3"></script>
</body>
</html>
