// Small UX helpers: show toasts and spinner toggle
(function(){
    function createToast(msg, type='success', timeout=3500){
        var container = document.getElementById('site-toast-container');
        if(!container) return;
        // Ensure container has ARIA role for announcements
        container.setAttribute('role', 'status');
        container.setAttribute('aria-live', 'polite');

        var el = document.createElement('div');
        el.className = 'toast ' + (type === 'error' ? 'error' : 'success');
        el.setAttribute('role', 'alert');
        el.setAttribute('aria-atomic', 'true');

        var text = document.createElement('div');
        text.className = 'toast-message';
        text.textContent = msg;
        el.appendChild(text);

        // Add a visually-hidden close button for screen readers
        var closeBtn = document.createElement('button');
        closeBtn.className = 'toast-close visually-hidden';
        closeBtn.setAttribute('aria-label', 'Dismiss notification');
        closeBtn.addEventListener('click', function(){ try{ container.removeChild(el); } catch(e){} });
        el.appendChild(closeBtn);

        container.appendChild(el);
        // Animate hide
        setTimeout(function(){ el.style.opacity = '0'; el.style.transform = 'translateY(6px)'; }, timeout - 300);
        setTimeout(function(){ try{ container.removeChild(el); } catch(e){} }, timeout);
        return el;
    }

    function showToast(msg, type, timeout){ return createToast(msg, type, timeout); }

    // spinner helper toggles a small inline spinner inside a button
    function showSpinnerOn(element){
        if(!element) return;
        if(element.querySelector('.spinner')) return; // already showing
        var s = document.createElement('span');
        s.className = 'spinner';
        s.setAttribute('aria-hidden','true');
        element.prepend(s);
        element.setAttribute('data-has-spinner','1');
    }
    function hideSpinnerOn(element){
        if(!element) return;
        var s = element.querySelector('.spinner');
        if(s) s.remove();
        element.removeAttribute('data-has-spinner');
    }

    // expose helpers globally
    window.SiteUX = {
        showToast: showToast,
        showSpinnerOn: showSpinnerOn,
        hideSpinnerOn: hideSpinnerOn
    };
})();
