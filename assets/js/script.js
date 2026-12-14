document.addEventListener("DOMContentLoaded", function () {

    const searchToggle = document.getElementById("searchToggle");
    const searchPanel = document.getElementById("searchPanel");
    const searchClose = document.getElementById("searchClose");
    const searchInput = document.getElementById("searchInput");
    const searchResults = document.getElementById("searchResults");

    /* OPEN SEARCH */
    if (searchToggle && searchPanel) {
        searchToggle.addEventListener("click", function () {
            searchPanel.classList.toggle("active");
            if (searchPanel.classList.contains("active") && searchInput) {
                searchInput.focus();
            }
        });
    }

    /* CLOSE SEARCH */
    if (searchClose && searchPanel) {
        searchClose.addEventListener("click", function () {
            searchPanel.classList.remove("active");
            if (searchInput) searchInput.value = "";
            document.body.classList.remove("searching");
            showAllNews();
        });
    }

    /* SEARCH NEWS */
    if (searchInput && searchResults) {
        searchInput.addEventListener("input", function () {
            document.body.classList.add("searching");
            const searchText = searchInput.value.toLowerCase().trim();
            searchResults.innerHTML = "";

            if (searchText === "") {
                return;
            }

            const cards = document.querySelectorAll(".news-card");
            let found = false;

            cards.forEach(function (card) {
                const cardText = card.innerText.toLowerCase();
                if (cardText.includes(searchText)) {
                    found = true;
                    const resultCard = card.cloneNode(true);
                    resultCard.style.display = "";
                    searchResults.appendChild(resultCard);
                }
            });

            if (!found) {
                searchResults.innerHTML = `
                    <div class="search-no-results">
                        No news found for "<strong>${escapeHtml(searchText)}</strong>"
                    </div>
                `;
            }
        });
    }

    /* SHOW ALL NEWS */
    function showAllNews() {
        if (searchResults) searchResults.innerHTML = "";
        const cards = document.querySelectorAll(".news-card");
        cards.forEach(function (card) {
            card.style.display = "";
        });
    }

    /* CATEGORY FILTER */
    document.addEventListener("click", function (e) {
        const link = e.target.closest(".category-link");
        if (!link) return;

        const href = link.getAttribute("href") || "";
        // Only prevent default and filter in-place if it's an anchor on this page
        if (href.startsWith("#") || href === "") {
            e.preventDefault();
            const category = (link.dataset.category || "all").toLowerCase();
            const allLinks = document.querySelectorAll(".category-link");
            allLinks.forEach(item => item.classList.remove("active"));
            link.classList.add("active");

            const cards = document.querySelectorAll(".news-card");
            cards.forEach(function (card) {
                const cardCat = (card.dataset.category || "").toLowerCase();
                if (category === "all" || cardCat === category) {
                    card.style.display = "";
                } else {
                    card.style.display = "none";
                }
            });
        }
    });

    /* LIVE PLAYER */
    const playButton = document.getElementById("playButton");
    const livePlayer = document.querySelector(".live-player");
    if (playButton) {
        let isPlaying = false;
        playButton.addEventListener("click", function () {
            isPlaying = !isPlaying;
            if (isPlaying) {
                playButton.innerHTML = "❚❚";
                if (livePlayer) livePlayer.classList.add("playing");
            } else {
                playButton.innerHTML = "▶";
                if (livePlayer) livePlayer.classList.remove("playing");
            }
        });
    }

    /* MOBILE MENU & BACKDROP */
    const mobileMenuBtn = document.getElementById("mobileMenuBtn");
    const mobileMenu = document.getElementById("mobileMenu");
    const mobileMenuClose = document.getElementById("mobileMenuClose");
    const mobileMenuBackdrop = document.getElementById("mobileMenuBackdrop");
    const mobileMenuLinks = document.querySelectorAll(".mobile-menu nav a");
    const mobileDarkToggleBtn = document.getElementById("mobileDarkToggleBtn");

    function openMobileMenu() {
        if (mobileMenu) mobileMenu.classList.add("active");
        if (mobileMenuBackdrop) mobileMenuBackdrop.classList.add("active");
        document.body.style.overflow = "hidden";
    }

    function closeMobileMenu() {
        if (mobileMenu) mobileMenu.classList.remove("active");
        if (mobileMenuBackdrop) mobileMenuBackdrop.classList.remove("active");
        document.body.style.overflow = "";
    }

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener("click", function(e) {
            e.stopPropagation();
            openMobileMenu();
        });
    }

    if (mobileMenuClose) {
        mobileMenuClose.addEventListener("click", function(e) {
            e.stopPropagation();
            closeMobileMenu();
        });
    }

    if (mobileMenuBackdrop) {
        mobileMenuBackdrop.addEventListener("click", closeMobileMenu);
    }

    if (mobileMenu) {
        mobileMenu.addEventListener("click", function (e) {
            if (e.target.closest("nav a")) {
                closeMobileMenu();
            }
        });
    }

    if (mobileDarkToggleBtn) {
        mobileDarkToggleBtn.addEventListener("click", function (e) {
            e.stopPropagation();
            const currentMode = document.documentElement.getAttribute("data-mode") || "light";
            const newMode = currentMode === "dark" ? "light" : "dark";
            if (newMode === "dark") {
                document.documentElement.setAttribute("data-mode", "dark");
            } else {
                document.documentElement.removeAttribute("data-mode");
            }
            const dmToggle = document.getElementById("darkModeToggle");
            if (dmToggle) dmToggle.classList.toggle("active", newMode === "dark");
            localStorage.setItem("news_theme_mode", newMode);
        });
    }

    /* LOGIN MODAL (if present on page) */
    const loginButton = document.getElementById("loginButton");
    const loginModal = document.getElementById("loginModal");
    const loginClose = document.getElementById("loginClose");

    if (loginButton && loginModal) {
        loginButton.addEventListener("click", function () {
            loginModal.classList.add("active");
            document.body.style.overflow = "hidden";
        });
    }

    if (loginClose && loginModal) {
        loginClose.addEventListener("click", function () {
            loginModal.classList.remove("active");
            document.body.style.overflow = "";
        });
    }

    if (loginModal) {
        loginModal.addEventListener("click", function (e) {
            if (e.target === loginModal) {
                loginModal.classList.remove("active");
                document.body.style.overflow = "";
            }
        });
    }

});

/* =================================
   MARKET CARD INTERACTION
================================= */

const marketCards = document.querySelectorAll(".market-card");

marketCards.forEach(function (card) {

    card.addEventListener("click", function () {

        marketCards.forEach(function (item) {
            item.classList.remove("selected");
        });

        card.classList.add("selected");

    });

});

/* ================================
/* ================================
   REAL-TIME LIVE WEATHER SYSTEM
================================ */

const weatherLocation = document.getElementById("weatherLocation");
const weatherTemperature = document.querySelector(".weather-temperature");
const weatherCondition = document.querySelector(".weather-condition");
const weatherRange = document.querySelector(".weather-range");
const weatherDetails = document.querySelectorAll(".weather-detail strong");
const weatherUpdated = document.querySelector(".weather-updated");

async function loadWeatherForCity(city) {
    try {
        const response = await fetch("./backend/api/weather.php?city=" + encodeURIComponent(city));
        if (!response.ok) return;
        const data = await response.json();

        if (data.success) {
            // Update main weather section
            if (weatherTemperature) weatherTemperature.textContent = data.temp + "°";
            if (weatherCondition) weatherCondition.textContent = data.condition;
            if (weatherRange) weatherRange.textContent = data.range_str;
            if (weatherUpdated) weatherUpdated.textContent = "UPDATED " + data.updated_time;

            if (weatherDetails && weatherDetails.length >= 4) {
                weatherDetails[0].textContent = data.humidity;
                weatherDetails[1].textContent = data.wind;
                weatherDetails[2].textContent = data.visibility;
                weatherDetails[3].textContent = data.uv_index;
            }

            // Update topbar weather display
            const topbarItems = document.querySelectorAll(".utility-item");
            topbarItems.forEach(item => {
                if (item.innerText && (item.innerText.includes("Kathmandu:") || item.innerText.includes("📍") || item.id === "topbarWeatherWidget")) {
                    item.innerHTML = `<span>📍</span> <span>${data.city_name}: <strong>${data.temp_str}</strong> ${data.condition}</span>`;
                }
            });
        }
    } catch (err) {
        console.log("Weather API error:", err);
    }
}

if (weatherLocation) {
    weatherLocation.addEventListener("change", function () {
        loadWeatherForCity(weatherLocation.value);
    });
}

// Initial load
loadWeatherForCity(weatherLocation ? weatherLocation.value : "kathmandu");


/* =================================
   LATEST NEWS
================================= */

async function loadLatestNews() {

    const newsGrid = document.getElementById("newsGrid");

    if (!newsGrid) {
        return;
    }

    try {

        const response = await fetch(
            "./backend/api/news.php?action=latest"
        );

        if (!response.ok) {
            throw new Error(
                "News request failed: " + response.status
            );
        }

        const result = await response.json();

        console.log("Latest news data:", result);

        if (
            !result.success ||
            !result.data ||
            result.data.length === 0
        ) {

            newsGrid.innerHTML = `
                <div class="news-empty">
                    No news available.
                </div>
            `;

            return;
        }

        let newsHTML = "";

        result.data.forEach(function (article) {

            const title =
                escapeHtml(article.title || "Untitled News");

            const excerpt =
                escapeHtml(article.excerpt || "");

            const category =
                escapeHtml(
                    article.category_name || "NEWS"
                );

            const date =
                formatNewsDate(article.published_at);

            const slug =
                encodeURIComponent(article.slug || "");

            const hasFeaturedImage = Boolean(article.featured_image && String(article.featured_image).trim() !== "");
            const image = hasFeaturedImage
                ? article.featured_image
                : "assets/images/logo.png?v=2";
            const imgFallbackClass = hasFeaturedImage ? "" : "is-logo-fallback";

            newsHTML += `

                <article
                    class="news-card"
                    data-category="${category.toLowerCase()}"
                >

                    <div class="news-card-image">

                        <img
                            src="${image}"
                            alt="${title}"
                            class="${imgFallbackClass}"
                            loading="lazy"
                            onerror="this.src='assets/images/logo.png?v=2'; this.classList.add('is-logo-fallback');"
                        >

                    </div>

                    <div class="news-card-content">

                        <span class="news-category">
                            ${category.toUpperCase()}
                        </span>

                        <h3>
                            <a
                                href="article.php?slug=${slug}"
                            >
                                ${title}
                            </a>
                        </h3>

                        <p>
                            ${excerpt}
                        </p>

                        <span class="news-date">
                            ${date}
                        </span>

                    </div>

                </article>

            `;

        });

        newsGrid.innerHTML = newsHTML;

    } catch (error) {

        console.error(
            "Latest news loading error:",
            error
        );

        newsGrid.innerHTML = `
            <div class="news-empty">
                Unable to load latest news.
            </div>
        `;

    }

}

/* =================================
   POLL SYSTEM
================================= */

async function loadPoll() {

    const container = document.getElementById("poll-container");

    if (!container) {
        return;
    }

    container.innerHTML = "<p>Loading poll...</p>";

    try {

        const response = await fetch(
            "backend/api/poll.php",
            {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                },
                cache: "no-cache"
            }
        );

        const text = await response.text();

        console.log("Poll GET status:", response.status);
        console.log("Poll GET response:", text);

        let result;

        try {
            result = JSON.parse(text);
        } catch (error) {
            throw new Error(
                "Invalid JSON from poll API: " + text
            );
        }

        console.log("Poll data:", result);

        if (!result.success || !result.poll) {

            container.innerHTML = `
                <div class="poll-empty">
                    <p>No active poll available.</p>
                </div>
            `;

            return;
        }

        const poll = result.poll;

        let html = `
            <div class="poll-box">

                <h3 class="poll-question">
                    ${escapePollHTML(poll.question)}
                </h3>

                <div class="poll-options">
        `;

        poll.options.forEach(function (option) {

            html += `
                <label class="poll-option">

                    <input
                        type="radio"
                        name="poll_option"
                        value="${option.id}"
                    >

                    <span>
                        ${escapePollHTML(option.label)}
                    </span>

                </label>
            `;

        });

        html += `
                </div>

                <button
                    type="button"
                    id="poll-vote-button"
                    class="poll-vote-button"
                >
                    Vote
                </button>

                <div
                    id="poll-message"
                    class="poll-message"
                ></div>

                <div
                    id="poll-results"
                    class="poll-results"
                ></div>

            </div>
        `;

        container.innerHTML = html;

        const voteButton =
            document.getElementById("poll-vote-button");

        const message =
            document.getElementById("poll-message");

        if (poll.already_voted) {

            voteButton.disabled = true;
            voteButton.textContent = "Already Voted";

            showPollResults(poll.id);

            return;
        }

        voteButton.addEventListener("click", async function () {

            const selected =
                document.querySelector(
                    'input[name="poll_option"]:checked'
                );

            if (!selected) {

                message.innerHTML =
                    "<p>Please select an option first.</p>";

                return;
            }

            voteButton.disabled = true;
            voteButton.textContent = "Submitting...";
            message.innerHTML = "";

            try {

                const response = await fetch(
                    "backend/api/poll.php",
                    {
                        method: "POST",
                        headers: {
                            "Content-Type":
                                "application/json",
                            "Accept":
                                "application/json"
                        },
                        body: JSON.stringify({
                            poll_id: Number(poll.id),
                            option_id: Number(selected.value)
                        })
                    }
                );

                const text = await response.text();

                console.log(
                    "Poll POST status:",
                    response.status
                );

                console.log(
                    "Poll POST response:",
                    text
                );

                let result;

                try {
                    result = JSON.parse(text);
                } catch (error) {
                    throw new Error(
                        "Invalid server response: " + text
                    );
                }

                console.log("Vote response:", result);

                if (!response.ok || !result.success) {

                    throw new Error(
                        result.message ||
                        "Unable to submit vote."
                    );
                }

                message.innerHTML = `
                    <p>✓ Your vote has been recorded.</p>
                `;

                voteButton.textContent = "Voted";

                setTimeout(function () {
                    showPollResults(poll.id);
                }, 500);

            } catch (error) {

                console.error(
                    "Poll vote error:",
                    error
                );

                message.innerHTML = `
                    <p>
                        ${escapePollHTML(error.message)}
                    </p>
                `;

                voteButton.disabled = false;
                voteButton.textContent = "Vote";
            }

        });

    } catch (error) {

        console.error(
            "Poll loading error:",
            error
        );

        container.innerHTML = `
            <div class="poll-empty">
                <p>Unable to load poll.</p>
            </div>
        `;

    }
}


/* =================================
   POLL RESULTS
================================= */

async function showPollResults(pollId) {

    const resultsContainer =
        document.getElementById("poll-results");

    if (!resultsContainer) {
        return;
    }

    try {

        const response = await fetch(
            "backend/api/poll.php",
            {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                },
                cache: "no-cache"
            }
        );

        const result = await response.json();

        if (!result.success || !result.poll) {
            return;
        }

        const poll = result.poll;

        if (!poll.options || !poll.options.length) {
            return;
        }

        const total =
            Number(poll.total_votes) || 0;

        let html = `
            <div class="poll-results-title">
                Results
            </div>
        `;

        poll.options.forEach(function (option) {

            const votes =
                Number(option.votes) || 0;

            const percentage =
                total > 0
                    ? Math.round((votes / total) * 100)
                    : 0;

            html += `
                <div class="poll-result">

                    <div class="poll-result-header">

                        <span>
                            ${escapePollHTML(option.label)}
                        </span>

                        <strong>
                            ${percentage}%
                        </strong>

                    </div>

                    <div class="poll-bar">

                        <div
                            class="poll-bar-fill"
                            style="width:${percentage}%"
                        ></div>

                    </div>

                </div>
            `;

        });

        resultsContainer.innerHTML = html;

    } catch (error) {

        console.error(
            "Poll results error:",
            error
        );

    }
}


/* =================================
   ESCAPE HTML
================================= */

function escapePollHTML(text) {

    const div = document.createElement("div");

    div.textContent =
        text == null ? "" : text;

    return div.innerHTML;
}


/* =================================
   START
================================= */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        loadPoll();
        initThemeManager();
        initCategoryDropdowns();
        loadAllSiteCategories();
        initScrollAnimations();
        initLiveClock();
        initBreakingTicker();
        initNewsletterForm();
        if (typeof initLiveMarketData === "function") initLiveMarketData();
        if (typeof loadTrendingNews === "function") loadTrendingNews();

    }
);

/* =================================
   HEADER & SECTION CATEGORY DROPDOWNS
================================= */
function initCategoryDropdowns() {
    const popupWrappers = [
        { wrapId: "otherCategoriesDropdownWrap", btnId: "otherCategoriesBtn", hover: true },
        { wrapId: "latestCategoriesDropdownWrap", btnId: "latestCategoriesBtn", hover: false },
        { wrapId: "pageCategoryDropdownWrap", btnId: "pageCategoryDropdownBtn", hover: false }
    ];

    function closeAllPopups(exceptWrap) {
        popupWrappers.forEach(cfg => {
            const w = document.getElementById(cfg.wrapId);
            const b = document.getElementById(cfg.btnId);
            if (w && w !== exceptWrap) {
                w.classList.remove("open", "pinned");
                if (b) b.setAttribute("aria-expanded", "false");
            }
        });
    }

    popupWrappers.forEach(cfg => {
        const wrap = document.getElementById(cfg.wrapId);
        const btn = document.getElementById(cfg.btnId);
        if (!wrap || !btn) return;

        let hoverTimer = null;

        btn.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();
            const isPinned = wrap.classList.contains("pinned");
            closeAllPopups(wrap);
            if (isPinned) {
                wrap.classList.remove("open", "pinned");
                btn.setAttribute("aria-expanded", "false");
            } else {
                wrap.classList.add("open", "pinned");
                btn.setAttribute("aria-expanded", "true");
            }
        });

        if (cfg.hover) {
            wrap.addEventListener("mouseenter", function () {
                if (hoverTimer) clearTimeout(hoverTimer);
                closeAllPopups(wrap);
                wrap.classList.add("open");
                btn.setAttribute("aria-expanded", "true");
            });

            wrap.addEventListener("mouseleave", function () {
                if (wrap.classList.contains("pinned")) return;
                hoverTimer = setTimeout(function () {
                    wrap.classList.remove("open");
                    btn.setAttribute("aria-expanded", "false");
                }, 140);
            });
        }
    });

    // Mobile drawer expandable "Other Categories" accordion
    const mobileBtn = document.getElementById("mobileOtherCatBtn");
    const mobileWrap = document.getElementById("mobileOtherCatWrap");
    if (mobileBtn && mobileWrap) {
        mobileBtn.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = mobileWrap.classList.toggle("open");
            mobileBtn.setAttribute("aria-expanded", isOpen ? "true" : "false");
        });
    }

    // Footer "Other Categories" expandable dropdown
    const footerBtn = document.getElementById("footerOtherCatBtn");
    const footerWrap = document.getElementById("footerOtherCatWrap");
    if (footerBtn && footerWrap) {
        footerBtn.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = footerWrap.classList.toggle("open");
            footerBtn.setAttribute("aria-expanded", isOpen ? "true" : "false");
        });
    }

    document.addEventListener("click", function (e) {
        if (!e.target.closest(".nav-dropdown, .section-cat-dropdown")) {
            closeAllPopups(null);
        }
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            closeAllPopups(null);
        }
    });
}

async function loadAllSiteCategories() {
    const primaryNav = document.getElementById("databaseCategories");
    const otherMenu = document.getElementById("otherCategoriesMenu");
    const otherBtn = document.getElementById("otherCategoriesBtn");
    const mobilePrimary = document.getElementById("mobileDatabaseCategories");
    const mobileOther = document.getElementById("mobileOtherCategories");
    const latestOtherMenu = document.getElementById("latestCategoriesMenu");
    const footerOtherMenu = document.getElementById("footerOtherCategories");

    if (!primaryNav && !otherMenu && !mobilePrimary && !mobileOther && !latestOtherMenu && !footerOtherMenu) {
        return;
    }

    try {
        const response = await fetch("./backend/api/categories.php");
        if (!response.ok) return;
        const result = await response.json();
        if (!result.success || !Array.isArray(result.data)) return;

        const allCats = result.data;
        const catById = {};
        allCats.forEach(c => { catById[String(c.id)] = c; });

        const topLevel = allCats.filter(c => !c.parent_id);
        const childCats = allCats.filter(c => !!c.parent_id);

        const PRIMARY_LIMIT = 4;
        const primaryCats = topLevel.slice(0, PRIMARY_LIMIT);
        const overflowCats = topLevel.slice(PRIMARY_LIMIT).concat(childCats);
        const dropdownCats = overflowCats.length > 0 ? overflowCats : allCats;

        const params = new URLSearchParams(window.location.search);
        const activeSlug = (window.location.pathname.endsWith("category.php") ? (params.get("slug") || "") : "").toLowerCase();

        function makeCategoryHref(slug) {
            return "category.php?slug=" + encodeURIComponent(slug || "");
        }

        function buildDropdownItems(container, itemClass) {
            if (!container) return false;
            container.innerHTML = "";
            let hasActiveChild = false;

            dropdownCats.forEach(cat => {
                const a = document.createElement("a");
                a.href = makeCategoryHref(cat.slug);
                a.className = itemClass;
                a.setAttribute("role", "menuitem");

                const slugLower = String(cat.slug || "").toLowerCase();
                if (activeSlug && slugLower === activeSlug) {
                    a.classList.add("active");
                    hasActiveChild = true;
                }

                const nameSpan = document.createElement("span");
                nameSpan.textContent = cat.name;
                a.appendChild(nameSpan);

                if (cat.parent_id && catById[String(cat.parent_id)]) {
                    const sub = document.createElement("span");
                    sub.className = "nav-dropdown-sublabel";
                    sub.textContent = catById[String(cat.parent_id)].name;
                    a.appendChild(sub);
                }

                container.appendChild(a);
            });

            const divider = document.createElement("div");
            divider.className = "nav-dropdown-divider";
            container.appendChild(divider);

            const allLink = document.createElement("a");
            allLink.href = "category.php?slug=all";
            allLink.className = itemClass + " nav-dropdown-all";
            allLink.setAttribute("role", "menuitem");
            allLink.textContent = "All Categories →";
            if (activeSlug === "all") {
                allLink.classList.add("active");
                hasActiveChild = true;
            }
            container.appendChild(allLink);

            return hasActiveChild;
        }

        if (primaryNav) {
            primaryNav.innerHTML = "";
            primaryCats.forEach(cat => {
                const link = document.createElement("a");
                link.href = makeCategoryHref(cat.slug);
                link.className = "category-link";
                link.dataset.category = cat.slug;
                link.textContent = cat.name;
                if (activeSlug && String(cat.slug || "").toLowerCase() === activeSlug) {
                    link.classList.add("active");
                }
                primaryNav.appendChild(link);
            });
        }

        const activeInHeaderDropdown = buildDropdownItems(otherMenu, "nav-dropdown-item");
        if (otherBtn && activeInHeaderDropdown) {
            otherBtn.classList.add("active");
        }

        if (mobilePrimary) {
            mobilePrimary.innerHTML = "";
            primaryCats.forEach(cat => {
                const link = document.createElement("a");
                link.href = makeCategoryHref(cat.slug);
                link.textContent = cat.name;
                mobilePrimary.appendChild(link);
            });
        }

        if (mobileOther) {
            mobileOther.innerHTML = "";
            dropdownCats.forEach(cat => {
                const link = document.createElement("a");
                link.href = makeCategoryHref(cat.slug);
                link.textContent = cat.parent_id && catById[String(cat.parent_id)]
                    ? `${cat.name} (${catById[String(cat.parent_id)].name})`
                    : cat.name;
                mobileOther.appendChild(link);
            });
            const allMob = document.createElement("a");
            allMob.href = "category.php?slug=all";
            allMob.textContent = "All Categories →";
            mobileOther.appendChild(allMob);
        }

        buildDropdownItems(latestOtherMenu, "section-cat-item");

        if (footerOtherMenu) {
            footerOtherMenu.innerHTML = "";
            dropdownCats.forEach(cat => {
                const link = document.createElement("a");
                link.href = makeCategoryHref(cat.slug);
                link.textContent = cat.name;
                footerOtherMenu.appendChild(link);
            });
            const allFooter = document.createElement("a");
            allFooter.href = "category.php?slug=all";
            allFooter.textContent = "All Categories →";
            footerOtherMenu.appendChild(allFooter);
        }
    } catch (err) {
        console.error("Categories loading error:", err);
    }
}

/* =================================
   THEME MANAGER & COLOR CHANGER
================================= */

function initThemeManager() {
    const themeBtn = document.getElementById("themePickerBtn");
    const themeDropdown = document.getElementById("themeDropdown");
    const darkModeToggle = document.getElementById("darkModeToggle");
    const colorButtons = document.querySelectorAll(".color-circle-btn");
    const themeDot = document.querySelector(".theme-color-dot");
    const resetBtn = document.getElementById("resetToAdminThemeBtn");

    const headerColorPicker = document.getElementById("headerColorPicker");
    const footerColorPicker = document.getElementById("footerColorPicker");
    const swatchBtns = document.querySelectorAll(".swatch-mini-btn");

    // Defaults configured by admin from database
    const adminHeader = (window.SITE_SETTINGS && window.SITE_SETTINGS.headerColor) ? window.SITE_SETTINGS.headerColor : '#27F56F';
    const adminFooter = (window.SITE_SETTINGS && window.SITE_SETTINGS.footerColor) ? window.SITE_SETTINGS.footerColor : '#27F56F';
    const adminAccent = (window.SITE_SETTINGS && window.SITE_SETTINGS.accentColor) ? window.SITE_SETTINGS.accentColor : '#e8231a';

    // Track if admin changed the default colors in CMS
    const lastAdminHeader = localStorage.getItem("news_admin_default_header");
    const lastAdminFooter = localStorage.getItem("news_admin_default_footer");
    const userHasCustomColors = localStorage.getItem("news_user_has_custom_colors") === "true";

    let savedHeaderBg = adminHeader;
    let savedFooterBg = adminFooter;

    // If admin updated colors in admin panel, automatically update to the new admin colors!
    if (lastAdminHeader !== adminHeader || lastAdminFooter !== adminFooter) {
        localStorage.setItem("news_admin_default_header", adminHeader);
        localStorage.setItem("news_admin_default_footer", adminFooter);
        localStorage.setItem("news_header_bg", adminHeader);
        localStorage.setItem("news_footer_bg", adminFooter);
        localStorage.removeItem("news_user_has_custom_colors");
        savedHeaderBg = adminHeader;
        savedFooterBg = adminFooter;
    } else if (userHasCustomColors) {
        savedHeaderBg = localStorage.getItem("news_header_bg") || adminHeader;
        savedFooterBg = localStorage.getItem("news_footer_bg") || adminFooter;
    } else {
        savedHeaderBg = adminHeader;
        savedFooterBg = adminFooter;
    }

    const savedTheme = localStorage.getItem("news_theme_color") || "red";
    const savedMode = localStorage.getItem("news_theme_mode") || "light";

    applyTheme(savedTheme);
    applyMode(savedMode);
    applyHeaderColor(savedHeaderBg);
    applyFooterColor(savedFooterBg);

    // Toggle dropdown
    if (themeBtn && themeDropdown) {
        function toggleDropdown(e) {
            e.preventDefault();
            e.stopPropagation();
            themeDropdown.classList.toggle("show");
        }

        themeBtn.addEventListener("click", toggleDropdown);

        // Prevent clicks inside the dropdown from closing it
        themeDropdown.addEventListener("click", function (e) {
            e.stopPropagation();
        });

        // Close dropdown when clicking anywhere outside
        document.addEventListener("click", function (e) {
            if (themeDropdown.classList.contains("show")) {
                if (!themeDropdown.contains(e.target) && e.target !== themeBtn && !themeBtn.contains(e.target)) {
                    themeDropdown.classList.remove("show");
                }
            }
        });
    }

    // Color buttons (Accent)
    colorButtons.forEach(btn => {
        btn.addEventListener("click", function (e) {
            e.stopPropagation();
            const chosen = this.getAttribute("data-color");
            applyTheme(chosen);
            localStorage.setItem("news_theme_color", chosen);
        });
    });

    // Custom Header Color Input
    if (headerColorPicker) {
        headerColorPicker.value = savedHeaderBg;
        headerColorPicker.addEventListener("input", function (e) {
            applyHeaderColor(e.target.value);
            localStorage.setItem("news_header_bg", e.target.value);
            localStorage.setItem("news_user_has_custom_colors", "true");
        });
    }

    // Custom Footer Color Input
    if (footerColorPicker) {
        footerColorPicker.value = savedFooterBg;
        footerColorPicker.addEventListener("input", function (e) {
            applyFooterColor(e.target.value);
            localStorage.setItem("news_footer_bg", e.target.value);
            localStorage.setItem("news_user_has_custom_colors", "true");
        });
    }

    // Reset to Admin Default Color Button
    if (resetBtn) {
        resetBtn.addEventListener("click", function (e) {
            e.stopPropagation();
            localStorage.removeItem("news_user_has_custom_colors");
            localStorage.setItem("news_header_bg", adminHeader);
            localStorage.setItem("news_footer_bg", adminFooter);
            applyHeaderColor(adminHeader);
            applyFooterColor(adminFooter);
            if (headerColorPicker) headerColorPicker.value = adminHeader;
            if (footerColorPicker) footerColorPicker.value = adminFooter;
        });
    }

    // Quick Swatches for Header + Footer
    swatchBtns.forEach(btn => {
        btn.addEventListener("click", function (e) {
            e.stopPropagation();
            const hColor = this.getAttribute("data-header");
            const fColor = this.getAttribute("data-footer");
            if (hColor) {
                applyHeaderColor(hColor);
                localStorage.setItem("news_header_bg", hColor);
                if (headerColorPicker) headerColorPicker.value = hColor;
            }
            if (fColor) {
                applyFooterColor(fColor);
                localStorage.setItem("news_footer_bg", fColor);
                if (footerColorPicker) footerColorPicker.value = fColor;
            }
        });
    });

    // Dark Mode Toggle
    if (darkModeToggle) {
        darkModeToggle.addEventListener("click", function (e) {
            e.stopPropagation();
            const currentMode = document.documentElement.getAttribute("data-mode") || "light";
            const newMode = currentMode === "dark" ? "light" : "dark";
            applyMode(newMode);
            localStorage.setItem("news_theme_mode", newMode);
        });
    }

    function applyHeaderColor(color) {
        document.documentElement.style.setProperty("--header-bg", color);
    }

    function applyFooterColor(color) {
        document.documentElement.style.setProperty("--footer-bg", color);
    }

    function applyTheme(themeName) {
        if (themeName === "red") {
            document.documentElement.removeAttribute("data-theme");
        } else {
            document.documentElement.setAttribute("data-theme", themeName);
        }

        colorButtons.forEach(b => {
            if (b.getAttribute("data-color") === themeName) {
                b.classList.add("active");
            } else {
                b.classList.remove("active");
            }
        });

        // Update dot indicator color
        if (themeDot) {
            const activeBtn = document.querySelector(`.color-circle-btn[data-color="${themeName}"]`);
            if (activeBtn) {
                themeDot.style.background = activeBtn.style.background;
                themeDot.style.boxShadow = `0 0 8px ${activeBtn.style.background}`;
            }
        }
    }

    function applyMode(modeName) {
        if (modeName === "dark") {
            document.documentElement.setAttribute("data-mode", "dark");
        } else {
            document.documentElement.removeAttribute("data-mode");
        }
    }
}

/* =================================
   SCROLL ANIMATIONS & READING PROGRESS
================================= */

function initScrollAnimations() {
    const progressBar = document.getElementById("readingProgressBar");
    const backToTopBtn = document.getElementById("backToTopBtn");

    // Reading progress & Back to top
    window.addEventListener("scroll", function () {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const scrollPercent = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;

        if (progressBar) {
            progressBar.style.width = scrollPercent + "%";
        }

        if (backToTopBtn) {
            if (scrollTop > 350) {
                backToTopBtn.classList.add("visible");
            } else {
                backToTopBtn.classList.remove("visible");
            }
        }
    }, { passive: true });

    if (backToTopBtn) {
        backToTopBtn.addEventListener("click", function () {
            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        });
    }

    // IntersectionObserver for sleek scroll-in effects
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add("is-revealed");
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: "0px 0px -40px 0px"
    });

    // Automatically observe news cards and key sections
    function attachReveals() {
        const items = document.querySelectorAll(".news-card, .trending-box, .poll-section, .category-box, .hero-section");
        items.forEach((item, index) => {
            if (!item.classList.contains("reveal-on-scroll")) {
                item.classList.add("reveal-on-scroll");
                item.style.transitionDelay = `${(index % 4) * 0.08}s`;
                revealObserver.observe(item);
            }
        });
    }

    attachReveals();

    // Re-attach whenever news is loaded dynamically
    const newsGrid = document.querySelector(".news-grid");
    if (newsGrid) {
        const mutationObserver = new MutationObserver(() => {
            attachReveals();
        });
        mutationObserver.observe(newsGrid, { childList: true });
    }
}

/* =================================
   LIVE DIGITAL CLOCK UPDATER
================================= */
function initLiveClock() {
    const timeDisplay = document.getElementById("currentTimeDisplay");
    const dateDisplay = document.getElementById("currentDateDisplay");

    if (!timeDisplay) return;

    function updateTime() {
        const now = new Date();
        if (window.NepaliDate) {
            const bs = window.NepaliDate.adToBs(now);
            if (bs) {
                const secNp = window.NepaliDate.toDevanagariDigits(bs.ss);
                timeDisplay.textContent = `${bs.timeHmNp}:${secNp} NPT`;
                if (dateDisplay) {
                    dateDisplay.textContent = `${bs.weekday}, ${bs.yearNp} ${bs.monthName} ${bs.dayNp}`;
                }
                return;
            }
        }
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        timeDisplay.textContent = `${hours}:${minutes}:${seconds} NPT`;

        if (dateDisplay) {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            dateDisplay.textContent = now.toLocaleDateString('en-US', options);
        }
    }

    updateTime();
    setInterval(updateTime, 1000);
}

/* =================================
   DYNAMIC BREAKING NEWS TICKER
================================= */
async function initBreakingTicker() {
    const track = document.querySelector(".breaking-track");
    if (!track) return;

    try {
        // Try to fetch breaking news first
        let response = await fetch("./backend/api/news.php?action=breaking");
        let result = await response.json();

        // If no breaking news items, fallback to latest news
        if (!result.success || !Array.isArray(result.data) || result.data.length === 0) {
            response = await fetch("./backend/api/news.php?action=list&limit=6");
            result = await response.json();
        }

        if (result.success && Array.isArray(result.data) && result.data.length > 0) {
            track.innerHTML = result.data.map(item => `
                <span>
                    <a href="article.php?slug=${encodeURIComponent(item.slug)}" style="color: inherit; text-decoration: none;">
                        ${escapePollHTML(item.title)}
                    </a>
                </span>
            `).join('');
        }
    } catch (err) {
        console.log("Could not fetch breaking ticker items:", err);
    }
}

/* =================================
   NEWSLETTER SUBSCRIPTION HANDLER
================================= */
function initNewsletterForm() {
    const form = document.querySelector(".newsletter-form, form[action*='newsletter'], #newsletterForm");
    if (!form) return;

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        const input = form.querySelector("input[type='email']");
        if (!input || !input.value.trim()) return;

        const email = input.value.trim();
        const btn = form.querySelector("button[type='submit']");
        const originalText = btn ? btn.textContent : "Subscribe";

        if (btn) {
            btn.textContent = "Subscribed! ✓";
            btn.disabled = true;
        }

        input.value = "";
        setTimeout(() => {
            if (btn) {
                btn.textContent = originalText;
                btn.disabled = false;
            }
        }, 4000);
    });
}

/* =================================
   MULTI-LANGUAGE TRANSLATOR ENGINE
================================= */
function changeWebsiteLanguage(langCode) {
    if (!langCode) return;
    localStorage.setItem("news_preferred_lang", langCode);

    // Synchronize all language dropdowns on page
    const quickSelect = document.getElementById("quickLangSelect");
    const mobileSelect = document.getElementById("mobileLangSelect");
    if (quickSelect) quickSelect.value = langCode;
    if (mobileSelect) mobileSelect.value = langCode;

    // Highlight active chip in mobile menu
    document.querySelectorAll(".mobile-lang-chip").forEach(chip => {
        if (chip.getAttribute("data-lang") === langCode) {
            chip.classList.add("active");
        } else {
            chip.classList.remove("active");
        }
    });

    // Save cookie for PHP Language engine
    document.cookie = "news4nepal_language=" + langCode + "; path=/; max-age=" + (365 * 24 * 3600);

    // Save cookies for Google Translate engine
    const host = window.location.hostname;
    document.cookie = "googtrans=/auto/" + langCode + "; path=/;";
    if (host && host !== 'localhost' && !host.match(/^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/)) {
        document.cookie = "googtrans=/auto/" + langCode + "; path=/; domain=" + host;
    }

    // If Google Translate combo is available
    const select = document.querySelector(".goog-te-combo");
    if (select) {
        select.value = langCode;
        select.dispatchEvent(new Event("change"));
    } else {
        // Fallback: reload page with cookie set so Google Translate initializes with selected language
        location.reload();
    }
}

// Google Translate Initialization
window.googleTranslateElementInit = function () {
    if (window.google && window.google.translate) {
        // Ensure translator container element exists in DOM
        if (!document.getElementById("google_translate_element")) {
            const wrap = document.createElement("div");
            wrap.id = "google_translate_element";
            wrap.style.display = "none";
            document.body.appendChild(wrap);
        }

        new window.google.translate.TranslateElement({
            pageLanguage: 'en',
            includedLanguages: 'en,ne,hi,es,fr,de,zh-CN,ja,ar',
            layout: window.google.translate.TranslateElement.InlineLayout.SIMPLE,
            autoDisplay: false
        }, 'google_translate_element');

        // Apply saved language preference across topbar and mobile drawer
        const savedLang = localStorage.getItem("news_preferred_lang");
        if (savedLang) {
            const quickSelect = document.getElementById("quickLangSelect");
            const mobileSelect = document.getElementById("mobileLangSelect");
            if (quickSelect) quickSelect.value = savedLang;
            if (mobileSelect) mobileSelect.value = savedLang;

            document.querySelectorAll(".mobile-lang-chip").forEach(chip => {
                if (chip.getAttribute("data-lang") === savedLang) {
                    chip.classList.add("active");
                }
            });

            if (savedLang !== 'en') {
                setTimeout(function () {
                    const select = document.querySelector(".goog-te-combo");
                    if (select && select.value !== savedLang) {
                        select.value = savedLang;
                        select.dispatchEvent(new Event("change"));
                    }
                }, 400);
            }
        }
    }
};

// Auto-load Google Translate script dynamically with HTTPS
(function loadGoogleTranslateScript() {
    if (!document.getElementById("google-translate-script")) {
        const s = document.createElement("script");
        s.id = "google-translate-script";
        s.type = "text/javascript";
        s.async = true;
        s.src = "https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit";
        document.head.appendChild(s);
    }
})();

/* =================================
   LIVE MARKET & NEPSE TICKER
================================= */
async function initLiveMarketData() {
    try {
        const res = await fetch("./backend/api/market.php");
        if (!res.ok) return;
        const data = await res.json();
        if (!data.success) return;

        // 1. Update Utility Topbar
        const stockWrap = document.querySelector(".utility-stock-wrap");
        if (stockWrap && data.nepse && data.gold) {
            const tagClass = data.nepse.is_positive ? "up" : "down";
            stockWrap.innerHTML = `
                <span>📈 <strong>NEPSE</strong> ${data.nepse.index} <span class="utility-stock-tag ${tagClass}">${data.nepse.change} (${data.nepse.percent})</span></span>
                <span style="opacity:0.3; margin:0 4px;">|</span>
                <span><strong>GOLD</strong> ${data.gold.rate}</span>
            `;
        }

        // 2. Update Market Watch cards on index.php
        const marketCards = document.querySelectorAll(".market-card");
        if (marketCards.length >= 4) {
            // S&P 500
            if (data.indices && data.indices.sp500) {
                const parts = data.indices.sp500.split(' ');
                const val = marketCards[0].querySelector(".market-value");
                const chg = marketCards[0].querySelector(".market-change");
                if (val && parts[0]) val.textContent = parts[0];
                if (chg && parts[1]) chg.textContent = "▲ " + parts[1].replace(/[()]/g, '');
            }
            // Bitcoin
            if (data.indices && data.indices.btc) {
                const parts = data.indices.btc.split(' ');
                const val = marketCards[1].querySelector(".market-value");
                const chg = marketCards[1].querySelector(".market-change");
                if (val && parts[0]) val.textContent = parts[0];
                if (chg && parts[1]) chg.textContent = "▲ " + parts[1].replace(/[()]/g, '');
            }
            // EUR/USD
            if (data.forex && data.forex.eur_usd) {
                const val = marketCards[2].querySelector(".market-value");
                if (val) val.textContent = data.forex.eur_usd;
            }
            // NEPSE
            if (data.nepse) {
                const val = marketCards[3].querySelector(".market-value");
                const chg = marketCards[3].querySelector(".market-change");
                if (val) val.textContent = data.nepse.index;
                if (chg) {
                    chg.className = "market-change " + (data.nepse.is_positive ? "positive" : "negative");
                    chg.textContent = (data.nepse.is_positive ? "▲ " : "▼ ") + data.nepse.percent;
                }
            }
        }
    } catch (e) {
        console.log("Market fetch error:", e);
    }
}

/* =================================
   DYNAMIC TRENDING STORIES
================================= */
async function loadTrendingNews() {
    const list = document.querySelector(".trending-list");
    if (!list) return;

    try {
        const response = await fetch("./backend/api/news.php?action=trending");
        if (!response.ok) return;
        const result = await response.json();

        if (result.success && Array.isArray(result.data) && result.data.length > 0) {
            list.innerHTML = result.data.map((item, index) => {
                const num = String(index + 1).padStart(2, '0');
                const cat = (item.category_name || "NEWS").toUpperCase();
                const title = item.title || "";
                const slug = encodeURIComponent(item.slug || "");
                const timeStr = typeof formatNewsDate === 'function' ? formatNewsDate(item.published_at) : '';

                return `
                    <article class="trending-item">
                        <span class="trend-number">${num}</span>
                        <div class="trend-content">
                            <span class="trend-category">${cat}</span>
                            <h3><a href="article.php?slug=${slug}">${title}</a></h3>
                            <span class="trend-time">${timeStr}</span>
                        </div>
                    </article>
                `;
            }).join('');
        }
    } catch (err) {
        console.log("Trending fetch error:", err);
    }
}

/* =================================
   COOKIE CONSENT NOTICE
================================= */
function initCookieConsent() {
    if (localStorage.getItem("news_cookie_accepted")) return;

    const banner = document.createElement("div");
    banner.className = "cookie-consent-banner";
    banner.innerHTML = `
        <p><strong>Privacy & Cookie Preferences:</strong> We use essential cookies to personalize news updates, remember your language choice, and optimize delivery performance. By continuing to use News4Nepal, you agree to our policies.</p>
        <div class="cookie-buttons">
            <button class="cookie-accept-btn" id="cookieAcceptBtn">Accept All</button>
            <button class="cookie-decline-btn" id="cookieDeclineBtn">Essential Only</button>
        </div>
    `;
    document.body.appendChild(banner);

    setTimeout(() => {
        banner.style.display = "block";
    }, 1200);

    document.getElementById("cookieAcceptBtn")?.addEventListener("click", () => {
        localStorage.setItem("news_cookie_accepted", "all");
        banner.style.display = "none";
    });

    document.getElementById("cookieDeclineBtn")?.addEventListener("click", () => {
        localStorage.setItem("news_cookie_accepted", "essential");
        banner.style.display = "none";
    });
}


