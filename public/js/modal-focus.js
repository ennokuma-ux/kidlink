// Manages keyboard focus for overlays that use the existing show and hide controls.
(() => {
    const selector = '[data-kl-focus-trap], :is([role="dialog"], [role="alertdialog"])[aria-modal="true"]:not(dialog, .swal2-popup)';
    const focusable = 'a[href], button, input, select, textarea, summary, [tabindex]';
    const open = new Map();
    let lastFocused = document.activeElement;

    // Reports whether an element is rendered, using layout boxes where checkVisibility is missing.
    function visible(element) {
        return element.checkVisibility ? element.checkVisibility({ visibilityProperty: true }) : element.getClientRects().length > 0;
    }

    // Finds controls that can actually receive focus in the current overlay.
    function tabStops(overlay) {
        return Array.from(overlay.querySelectorAll(focusable)).filter(
            // Skips controls hidden by conditional sections and disabled fields.
            control => control.tabIndex >= 0 && !control.matches(':disabled') && visible(control)
        );
    }

    // Lets native dialogs and SweetAlert retain their own focus management.
    function activeOverlay() {
        if (document.querySelector('dialog:modal, .swal2-container.swal2-backdrop-show')) return null;

        return Array.from(open.keys()).at(-1);
    }

    // Focuses the first control, or the overlay itself while controls are unavailable.
    function focusOverlay(overlay) {
        const target = tabStops(overlay)[0] ?? overlay;
        if (target === overlay && !overlay.hasAttribute('tabindex')) overlay.tabIndex = -1;
        target.focus({ preventScroll: true });
    }

    // Records the opener when an overlay appears and restores it when the overlay closes.
    function updateOverlay(overlay) {
        if (overlay.matches(selector) && overlay.isConnected && visible(overlay)) {
            if (open.has(overlay)) return;
            const active = document.activeElement;
            const focusedInside = overlay.contains(active);
            open.set(overlay, focusedInside ? lastFocused : active);
            if (activeOverlay() === overlay && !focusedInside) focusOverlay(overlay);
        } else if (open.has(overlay)) {
            const opener = open.get(overlay);
            const wasActive = activeOverlay() === overlay;
            open.delete(overlay);
            if (wasActive && opener?.isConnected) opener.focus({ preventScroll: true });
        }
    }

    // Notices changes to marked overlays and newly inserted modal markup.
    const observer = new MutationObserver(records => {
        for (const { target, addedNodes, removedNodes } of records) {
            if (target.matches(selector) || open.has(target)) updateOverlay(target);
            for (const node of addedNodes) {
                if (!(node instanceof Element)) continue;
                if (node.matches(selector)) updateOverlay(node);
                node.querySelectorAll(selector).forEach(updateOverlay);
            }
            if (removedNodes.length) {
                for (const overlay of open.keys()) updateOverlay(overlay);
            }
        }
    });
    observer.observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'style', 'hidden', 'data-kl-focus-trap'] });
    document.querySelectorAll(selector).forEach(updateOverlay);

    // Holds focus inside the top overlay while allowing its own focus changes.
    document.addEventListener('focusin', event => {
        const opening = event.target.closest(selector);
        if (opening && !open.has(opening)) updateOverlay(opening);
        const overlay = activeOverlay();
        if (overlay && !overlay.contains(event.target)) {
            focusOverlay(overlay);
            return;
        }
        lastFocused = event.target;
    });

    // Wraps tab navigation at the first and last visible control.
    document.addEventListener('keydown', event => {
        const overlay = activeOverlay();
        if (!overlay || event.key !== 'Tab') return;
        const stops = tabStops(overlay);
        const active = document.activeElement;
        if (!stops.includes(active) || active === (event.shiftKey ? stops[0] : stops.at(-1))) {
            event.preventDefault();
            (stops.length ? (event.shiftKey ? stops.at(-1) : stops[0]) : overlay).focus({ preventScroll: true });
        }
    });
})();
