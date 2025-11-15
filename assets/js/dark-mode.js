/**
 * assets/js/dark-mode.js
 *
 * Small helper for initializing and responding to system-dark-mode changes.
 * Works with `script.js`'s theme toggles. This file intentionally keeps only
 * theme-related logic for separation of concerns.
 */
// Enhanced dark mode functionality
document.addEventListener('DOMContentLoaded', function() {
    console.log('[Dark Mode] DOMContentLoaded triggered');
    // Initialize dark mode
    initDarkMode();

    // Add event listeners
    setupDarkModeToggle();
});

function initDarkMode() {
    // Check for saved theme preference or prefer OS setting
    const savedTheme = localStorage.getItem('theme');
    const osPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    console.log('[Dark Mode] Initializing... savedTheme:', savedTheme, 'osPrefersDark:', osPrefersDark);

    if (savedTheme === 'dark-mode' || (!savedTheme && osPrefersDark)) {
        document.body.classList.add('dark-mode');
        updateThemeButton('dark-mode');
    }
}

function setupDarkModeToggle() {
    // Try both IDs (themeToggle and headerThemeToggle) for compatibility
    const themeToggle = document.getElementById('themeToggle') || document.getElementById('headerThemeToggle');
    
    console.log('[Dark Mode] Looking for toggle button...');
    console.log('[Dark Mode] themeToggle element:', themeToggle);

    if (themeToggle) {
        console.log('[Dark Mode] Found toggle button, adding click listener');
        themeToggle.addEventListener('click', function() {
            console.log('[Dark Mode] Toggle clicked!');
            document.body.classList.toggle('dark-mode');

            if (document.body.classList.contains('dark-mode')) {
                localStorage.setItem('theme', 'dark-mode');
                updateThemeButton('dark-mode');
                console.log('[Dark Mode] Switched to dark mode');
            } else {
                localStorage.removeItem('theme');
                updateThemeButton('light-mode');
                console.log('[Dark Mode] Switched to light mode');
            }
        });
    } else {
        console.warn('[Dark Mode] Toggle button not found!');
    }
}

function updateThemeButton(theme) {
    // Try both IDs (themeToggle and headerThemeToggle) for compatibility
    const themeToggle = document.getElementById('themeToggle') || document.getElementById('headerThemeToggle');

    if (themeToggle) {
        if (theme === 'dark-mode') {
            themeToggle.innerHTML = '<i class="fas fa-sun"></i> <span>Light Mode</span>';
        } else {
            themeToggle.innerHTML = '<i class="fas fa-moon"></i> <span>Dark Mode</span>';
        }
    }
}

// Listen for system theme changes
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
    if (!localStorage.getItem('theme')) {
        if (e.matches) {
            document.body.classList.add('dark-mode');
            updateThemeButton('dark-mode');
        } else {
            document.body.classList.remove('dark-mode');
            updateThemeButton('light-mode');
        }
    }
});

