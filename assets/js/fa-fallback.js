/*
 * assets/js/fa-fallback.js
 *
 * Improved fallback for Font Awesome: if the webfont/CSS fails to
 * load (offline or blocked), replace common <i class="fa-..."> icons
 * with small inline SVGs to keep visuals consistent and crisp.
 */
(function(){
    if (typeof window === 'undefined') return;
    function domReady(fn){
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
        else fn();
    }

    domReady(function(){
        try {
            var test = document.createElement('span');
            test.className = 'fas fa-home';
            test.style.position = 'absolute'; test.style.visibility = 'hidden'; test.style.fontSize = '32px';
            document.body.appendChild(test);
            var fam = window.getComputedStyle(test).fontFamily || '';
            document.body.removeChild(test);

            var f = fam.toLowerCase();
            if (f.indexOf('fontawesome') !== -1 || f.indexOf('fa-') !== -1 || f.indexOf('font awesome') !== -1) return;

            // Minimal inline SVGs (monochrome, currentColor) for common icons
            var svgs = {
                'fa-video': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M17 10.5V6a2 2 0 0 0-2-2H3a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4.5l4 4v-11l-4 4z" fill="currentColor"/></svg>' ,
                'fa-plug': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M6 2v6h2V4h2v4a6 6 0 0 0 6 6v6h-4v2h8v-8h-2v-6a2 2 0 0 0-2-2h-6V2H6z" fill="currentColor"/></svg>',
                'fa-hdd': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2" ry="2" fill="currentColor"/><circle cx="6" cy="12" r="1" fill="#fff"/></svg>',
                'fa-microchip': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="1" ry="1" fill="currentColor"/><path d="M4 9h2M18 9h2M4 15h2M18 15h2M9 4v2M15 4v2M9 18v2M15 18v2" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>',
                'fa-fan': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 12m-1 0a1 1 0 1 0 2 0" fill="currentColor"/><path d="M12 2c2.8 0 5 2.2 5 5 0 0-3 1-3 1s1 3 1 3c0 2.8-2.2 5-5 5s-5-2.2-5-5c0 0 3-1 3-1s-1-3-1-3c0-2.8 2.2-5 5-5z" fill="currentColor"/></svg>',
                'fa-box': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73L13 3l-7 3.27A2 2 0 0 0 5 8v8a2 2 0 0 0 1 1.73L11 21l7-3.27A2 2 0 0 0 21 16z" fill="currentColor"/></svg>',
                'fa-desktop': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="1" ry="1" fill="currentColor"/><path d="M8 21h8v-2H8v2z" fill="currentColor"/></svg>',
                'fa-bolt': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z" fill="currentColor"/></svg>',
                'fa-shopping-cart': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M7 4h-2l-1 2h2l3.6 7.59-1.35 2.45A1 1 0 0 0 9 17h9v-2H10.42l.93-1.68L18 6H6.21" fill="currentColor"/></svg>',
                'fa-home': '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3l9 7v11a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10l9-7z" fill="currentColor"/></svg>'
            };

            document.querySelectorAll('i[class*="fa-"]').forEach(function(el){
                var classes = (el.className || '').split(/\s+/);
                var found = null;
                for (var i=0;i<classes.length;i++){
                    var c = classes[i];
                    if (c.indexOf('fa-') === 0) { found = c; break; }
                }
                var svg = svgs[found] || svgs['fa-box'];
                var span = document.createElement('span');
                span.className = 'fa-fallback';
                span.setAttribute('aria-hidden','true');
                span.innerHTML = svg;
                // copy some spacing from original element
                try { span.style.marginRight = window.getComputedStyle(el).marginRight || '0.6rem'; } catch (e) {}
                el.parentNode.replaceChild(span, el);
            });
        } catch (e) {
            // silently ignore fallback errors
            console && console.debug && console.debug('fa-fallback error', e);
        }
    });
})();


