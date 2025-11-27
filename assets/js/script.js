/**
 * assets/js/script.js
 *
 * Main frontend behavior for navigation, theme toggles, and small UI
 * enhancements (tooltips, add-to-cart niceties). Keep this file lean —
 * complex features should be split into separate modules.
 */
// Main script
document.addEventListener('DOMContentLoaded', function() {
    const navToggle = document.querySelector('.nav-toggle');
    const sidebar = document.querySelector('.sidebar');
    const body = document.body;
    const headerHomeBtn = document.querySelector('.header-left .home-btn');

    // Show or hide the header Home button depending on whether the mobile
    // nav toggle is visible. This keeps the Home button available on small
    // screens (where the hamburger appears) but hides it on larger layouts
    // where the sidebar already provides navigation.
    function updateHomeButtonVisibility() {
        if (!headerHomeBtn) return;
        if (navToggle) {
            const navStyle = window.getComputedStyle(navToggle);
            if (navStyle.display === 'none') {
                headerHomeBtn.style.display = 'none';
            } else {
                headerHomeBtn.style.display = '';
            }
        } else {
            // Fallback: if there's no .nav-toggle element, use viewport width
            headerHomeBtn.style.display = window.innerWidth >= 901 ? 'none' : '';
        }
    }

    function debounce(fn, wait = 150) {
        let timer = null;
        return function() {
            const args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function() { fn.apply(null, args); }, wait);
        };
    }

    // Update visibility now and on resize
    updateHomeButtonVisibility();
    window.addEventListener('resize', debounce(updateHomeButtonVisibility));

    // Ensure overlay exists only once
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }

    function toggleSidebar() {
        if (!sidebar) return;
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        body.classList.toggle('sidebar-active');
        // update aria-expanded for accessibility
        try {
            var navToggleBtn = document.querySelector('.nav-toggle');
            if (navToggleBtn) {
                var expanded = sidebar.classList.contains('active');
                navToggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                if (expanded) {
                    // move focus into the sidebar for keyboard users
                    var firstLink = sidebar.querySelector('a, button');
                    if (firstLink) firstLink.focus();
                } else {
                    // return focus to the toggle
                    if (navToggleBtn) navToggleBtn.focus();
                }
            }
        } catch (e) { /* ignore */ }
    }

    // Persistent sidebar collapse control removed; keep mobile overlay toggle only.

    if (navToggle && sidebar) {
        navToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });
    }

    overlay.addEventListener('click', function() { toggleSidebar(); });

    document.addEventListener('click', function(e) {
        if (sidebar && sidebar.classList.contains('active') && !sidebar.contains(e.target) && e.target !== navToggle) {
            toggleSidebar();
        }
    });

    document.querySelectorAll('.nav-menu a').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 992) toggleSidebar();
        });
    });

    // Theme initialization and toggles
    const themeToggle = document.getElementById('themeToggle');
    const headerThemeToggle = document.getElementById('headerThemeToggle');

    // Initialize theme from localStorage regardless of which toggle exists
    const initialTheme = localStorage.getItem('theme');
    if (initialTheme === 'dark-mode') {
        document.body.classList.add('dark-mode');
    }
    // Update both buttons to reflect saved theme
    updateThemeButton(initialTheme === 'dark-mode' ? 'dark-mode' : '');

    // Shared toggle handler
    function toggleTheme() {
        document.body.classList.toggle('dark-mode');
        if (document.body.classList.contains('dark-mode')) {
            localStorage.setItem('theme', 'dark-mode');
            updateThemeButton('dark-mode');
        } else {
            localStorage.removeItem('theme');
            updateThemeButton('');
        }
    }

    if (themeToggle) themeToggle.addEventListener('click', toggleTheme);
    if (headerThemeToggle) headerThemeToggle.addEventListener('click', toggleTheme);

    function updateThemeButton(theme) {
        if (themeToggle) {
            if (theme === 'dark-mode') {
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> <span>Light Mode</span>';
            } else {
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> <span>Dark Mode</span>';
            }
        }
        if (headerThemeToggle) {
            if (theme === 'dark-mode') {
                headerThemeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            } else {
                headerThemeToggle.innerHTML = '<i class="fas fa-moon"></i>';
            }
        }
    }

    // Add to cart animation (links that include action=add)
    const addToCartButtons = document.querySelectorAll('.btn[href*="action=add"]');
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            this.style.opacity = '0.7';
            this.disabled = true;
            setTimeout(() => {
                window.location.href = this.href;
                this.innerHTML = originalText;
                this.style.opacity = '1';
                this.disabled = false;
            }, 700);
        });
    });

    // Smooth anchor scrolling
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
});

// Initialize tooltips
function initTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    tooltipElements.forEach(el => {
        el.addEventListener('mouseenter', showTooltip);
        el.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltipText = this.getAttribute('data-tooltip');
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = tooltipText;
    document.body.appendChild(tooltip);

    const rect = this.getBoundingClientRect();
    tooltip.style.left = rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
}

function hideTooltip() {
    const tooltip = document.querySelector('.tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}


