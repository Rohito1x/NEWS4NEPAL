<!-- ================================
     FOOTER
================================ -->
<footer class="site-footer">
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
        </div>

        <!-- QUICK LINKS -->
        <div class="footer-column">
            <h3>DISCOVER</h3>
            <a href="index.php">Home</a>
            <a href="index.php#latest">Latest Stories</a>
            <a href="careers.php">Careers & Jobs</a>
            <a href="search.php">Search Archive</a>
            <a href="about.php">About Newsroom</a>
            <a href="contact.php">Contact & News Tips</a>
            <a href="rss.php">RSS News Feed</a>
        </div>

        <!-- CATEGORIES -->
        <div class="footer-column">
            <h3>CATEGORIES</h3>
            <a href="category.php?slug=politics">Politics</a>
            <a href="category.php?slug=nepal">Nepal</a>
            <a href="category.php?slug=business">Business</a>
            <a href="category.php?slug=technology">Technology</a>
            <a href="category.php?slug=sports">Sports</a>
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
        <span>© 2026 News4Nepal Network. Fearless & Independent Journalism.</span>
        <div>
            <a href="about.php">Editorial Standards</a>
            <a href="contact.php">Send a Tip</a>
            <a href="sitemap.php">XML Sitemap</a>
        </div>
    </div>
</footer>

<script>
document.addEventListener("DOMContentLoaded", function () {
    loadDatabaseCategories();
});

async function loadDatabaseCategories() {
    const container = document.getElementById("databaseCategories");
    const mobContainer = document.getElementById("mobileDatabaseCategories");
    if (!container && !mobContainer) return;
    try {
        const response = await fetch("./backend/api/categories.php");
        if (!response.ok) return;
        const result = await response.json();
        if (!result.success || !Array.isArray(result.data)) return;
        if (container) container.innerHTML = "";
        if (mobContainer) mobContainer.innerHTML = "";
        result.data.forEach(category => {
            if (container) {
                const link = document.createElement("a");
                link.href = "category.php?slug=" + encodeURIComponent(category.slug);
                link.className = "category-link";
                link.dataset.category = category.slug;
                link.textContent = category.name;
                container.appendChild(link);
            }
            if (mobContainer) {
                const mobLink = document.createElement("a");
                mobLink.href = "category.php?slug=" + encodeURIComponent(category.slug);
                mobLink.textContent = category.name;
                mobContainer.appendChild(mobLink);
            }
        });
    } catch (e) {
        console.error("Categories error:", e);
    }
}
</script>
<script src="assets/js/script.js"></script>
</body>
</html>
