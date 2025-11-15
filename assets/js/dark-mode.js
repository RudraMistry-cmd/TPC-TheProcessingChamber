/**
 * assets/js/dark-mode.js
 *
 * Small helper for initializing and responding to system-dark-mode changes.
 * Works with `script.js`'s theme toggles. This file intentionally keeps only
 * theme-related logic for separation of concerns.
 */

// Initialize on load
window.addEventListener('load', function() {
    console.log('[Dark Mode] Page loaded, initializing...');
    initDarkMode();
    setupDarkModeToggle();
});

// Also try DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('[Dark Mode] DOMContentLoaded triggered');
});

function initDarkMode() {
    // Check for saved theme preference or prefer OS setting
    const savedTheme = localStorage.getItem('theme');
    const osPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    console.log('[Dark Mode] Initializing... savedTheme:', savedTheme, 'osPrefersDark:', osPrefersDark);

    if (savedTheme === 'dark-mode' || (!savedTheme && osPrefersDark)) {
        document.body.classList.add('dark-mode');
        updateThemeButton('dark-mode');
        console.log('[Dark Mode] Applied dark mode on init');
    }
}

function setupDarkModeToggle() {
    // Find the button
    const themeToggle = document.getElementById('headerThemeToggle');
    
    console.log('[Dark Mode] setupDarkModeToggle() called');
    console.log('[Dark Mode] Button element:', themeToggle);

    if (!themeToggle) {
        console.error('[Dark Mode] headerThemeToggle button not found!');
        console.log('[Dark Mode] Available elements with id:', Array.from(document.querySelectorAll('[id]')).map(e => e.id).join(', '));
        return;
    }

    console.log('[Dark Mode] Button found! Current innerHTML:', themeToggle.innerHTML);
    
    // Remove any previous listeners by cloning
    const newToggle = themeToggle.cloneNode(true);
    themeToggle.parentNode.replaceChild(newToggle, themeToggle);
    
    // Add click listener to the new element
    newToggle.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('[Dark Mode] *** BUTTON CLICKED ***');
        console.log('[Dark Mode] Current body classes:', document.body.className);
        
        const isDarkMode = document.body.classList.contains('dark-mode');
        console.log('[Dark Mode] Currently in dark mode?', isDarkMode);
        
        document.body.classList.toggle('dark-mode');
        
        const nowDark = document.body.classList.contains('dark-mode');
        console.log('[Dark Mode] After toggle, dark mode?', nowDark);
        console.log('[Dark Mode] New body classes:', document.body.className);

        if (nowDark) {
            localStorage.setItem('theme', 'dark-mode');
            updateThemeButton('dark-mode');
            console.log('[Dark Mode] ✓ Switched to DARK mode');
        } else {
            localStorage.removeItem('theme');
            updateThemeButton('light-mode');
            console.log('[Dark Mode] ✓ Switched to LIGHT mode');
        }
    });
}

function updateThemeButton(theme) {
    const themeToggle = document.getElementById('headerThemeToggle');

    if (themeToggle) {
        if (theme === 'dark-mode') {
            themeToggle.innerHTML = '<i class="fas fa-sun"></i> <span>Light Mode</span>';
            console.log('[Dark Mode] Button updated to show "Light Mode"');
        } else {
            themeToggle.innerHTML = '<i class="fas fa-moon"></i> <span>Dark Mode</span>';
            console.log('[Dark Mode] Button updated to show "Dark Mode"');
        }
    } else {
        console.warn('[Dark Mode] Cannot update button - element not found');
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

