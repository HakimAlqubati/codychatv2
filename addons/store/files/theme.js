(function (window, document) {
    'use strict';
    if (window.CodyStoreTheme) {
        window.CodyStoreTheme.refresh();
        return;
    }

    var currentScheme = '';
    var scheduled = false;

    function colorParts(value) {
        var match = String(value || '').match(/rgba?\(\s*([\d.]+)[, ]+([\d.]+)[, ]+([\d.]+)(?:\s*[,/]\s*([\d.]+))?\s*\)/i);
        if (!match) return null;
        return { r: Number(match[1]), g: Number(match[2]), b: Number(match[3]), a: match[4] === undefined ? 1 : Number(match[4]) };
    }

    function luminance(color) {
        if (!color || color.a < 0.08) return null;
        var channels = [color.r, color.g, color.b].map(function (channel) {
            var value = channel / 255;
            return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
    }

    function sampleBackground(className) {
        var probe = document.createElement('div');
        probe.className = className;
        probe.setAttribute('aria-hidden', 'true');
        probe.style.cssText = 'position:fixed!important;left:-10000px!important;top:-10000px!important;width:24px!important;height:24px!important;display:block!important;visibility:hidden!important;pointer-events:none!important;';
        document.body.appendChild(probe);
        var style = window.getComputedStyle(probe);
        var color = colorParts(style.backgroundColor);
        var image = style.backgroundImage;
        probe.remove();
        if (color && color.a >= 0.35) return { color: color, image: image };
        return null;
    }

    function detectScheme() {
        var candidates = ['backglob', 'page_element', 'back_box', 'back_chat', 'back_panel'];
        for (var i = 0; i < candidates.length; i++) {
            var sample = sampleBackground(candidates[i]);
            if (!sample) continue;
            var value = luminance(sample.color);
            if (value !== null) return value < 0.46 ? 'dark' : 'light';
        }
        var bodyStyle = window.getComputedStyle(document.body);
        var bodyColor = colorParts(bodyStyle.backgroundColor);
        var bodyLuminance = bodyColor && bodyColor.a >= 0.35 ? luminance(bodyColor) : null;
        if (bodyLuminance !== null) return bodyLuminance < 0.46 ? 'dark' : 'light';
        var themeLink = document.getElementById('actual_theme');
        var href = themeLink ? themeLink.getAttribute('href') || '' : '';
        return /dark|black|night/i.test(href) ? 'dark' : 'light';
    }

    function applyScheme() {
        scheduled = false;
        if (!document.body) return;
        var scheme = detectScheme();
        currentScheme = scheme;
        applyRoots(scheme);
    }

    function applyRoots(scheme) {
        var roots = document.querySelectorAll('#cody-store-shell, #cody-store-admin');
        var changed = false;
        for (var i = 0; i < roots.length; i++) {
            if (roots[i].getAttribute('data-theme-scheme') !== scheme) changed = true;
            roots[i].setAttribute('data-theme-scheme', scheme);
            roots[i].setAttribute('data-theme-ready', '1');
        }
        if (changed) {
            try {
                window.dispatchEvent(new CustomEvent('codyStoreThemeChange', { detail: { scheme: scheme } }));
            } catch (error) {}
        }
    }

    function refresh() {
        if (scheduled) return;
        scheduled = true;
        window.requestAnimationFrame(applyScheme);
    }

    window.CodyStoreTheme = { refresh: refresh, getScheme: function () { return currentScheme || detectScheme(); } };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', refresh, { once: true });
    } else {
        refresh();
    }

    var link = document.getElementById('actual_theme');
    if (link && window.MutationObserver) {
        new MutationObserver(refresh).observe(link, { attributes: true, attributeFilter: ['href'] });
        link.addEventListener('load', refresh);
    }
    if (window.MutationObserver && document.head) {
        new MutationObserver(function () {
            var activeLink = document.getElementById('actual_theme');
            if (activeLink && activeLink !== link) {
                link = activeLink;
                new MutationObserver(refresh).observe(link, { attributes: true, attributeFilter: ['href'] });
                link.addEventListener('load', refresh);
                refresh();
            }
        }).observe(document.head, { childList: true });
    }

    if (window.MutationObserver && document.body) {
        new MutationObserver(function (records) {
            for (var i = 0; i < records.length; i++) {
                for (var j = 0; j < records[i].addedNodes.length; j++) {
                    var node = records[i].addedNodes[j];
                    if (node.nodeType !== 1) continue;
                    if (node.id === 'cody-store-shell' || node.id === 'cody-store-admin' || (node.querySelector && (node.querySelector('#cody-store-shell') || node.querySelector('#cody-store-admin')))) {
                        refresh();
                        return;
                    }
                }
            }
        }).observe(document.body, { childList: true, subtree: true });
    }
})(window, document);
