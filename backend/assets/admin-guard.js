(function adminTextNormalizer() {
    function tryRepairMojibake(text) {
        if (!text || typeof text !== 'string') {
            return text;
        }

        let normalized = text;
        const looksMojibake = /(?:\u00C3.|\u00C2.|\u00E2\u20AC|\u00EF\u00BF\u00BD|\uFFFD)/.test(normalized);
        if (looksMojibake) {
            try {
                const repaired = decodeURIComponent(escape(normalized));
                if (repaired && repaired !== normalized) {
                    normalized = repaired;
                }
            } catch (e) {
                // Ignore decode failures and keep original text.
            }
        }

        return normalized;
    }

    function normalizeNode(node) {
        if (!node) {
            return;
        }

        if (node.nodeType === Node.TEXT_NODE) {
            const parentTag = node.parentElement ? node.parentElement.tagName : '';
            if (parentTag === 'SCRIPT' || parentTag === 'STYLE') {
                return;
            }
            const original = node.nodeValue;
            const normalized = tryRepairMojibake(original);
            if (original !== normalized) {
                node.nodeValue = normalized;
            }
            return;
        }

        if (node.nodeType !== Node.ELEMENT_NODE) {
            return;
        }

        ['title', 'placeholder', 'aria-label', 'value', 'href'].forEach(attr => {
            if (!node.hasAttribute(attr)) {
                return;
            }
            const original = node.getAttribute(attr);
            const normalized = tryRepairMojibake(original);
            if (original !== normalized) {
                node.setAttribute(attr, normalized);
            }
        });

        if (node.childNodes && node.childNodes.length) {
            node.childNodes.forEach(normalizeNode);
        }
    }

    function normalizeDocument() {
        document.title = tryRepairMojibake(document.title);
        normalizeNode(document.body);
    }

    const safeNormalize = () => {
        try {
            normalizeDocument();
        } catch (e) {
            // Keep page usable even if normalization fails.
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', safeNormalize, { once: true });
    } else {
        safeNormalize();
    }

    const observer = new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            if (mutation.type === 'characterData') {
                normalizeNode(mutation.target);
                return;
            }
            mutation.addedNodes.forEach(normalizeNode);
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        observer.observe(document.body, {
            childList: true,
            subtree: true,
            characterData: true,
        });
    }, { once: true });
})();

(async function adminGuard() {
    const loginPage = '/Demo-main/3. Admin (Quản trị)/admin_login.html';
    const path = window.location.pathname || '';
    if (path.toLowerCase().endsWith('/admin_login.html')) {
        return;
    }

    try {
        const me = await Auth.me('admin');
        if (me && me.success) {
            return;
        }
    } catch (e) {
        // Fall through to redirect
    }

    const next = encodeURIComponent(path + (window.location.search || ''));
    window.location.replace(loginPage + '?next=' + next);
})();
