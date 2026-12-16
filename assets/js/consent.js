/**
 * Gestor de cookies de Bingo Las Vegas (ver includes/consent.php).
 *
 * Guarda la elección en la cookie propia "blv_consent" y activa los
 * contenidos bloqueados ([data-blv-gate]) solo si su categoría está
 * permitida. API: window.blvConsent.has('mapas'), .open(), .get();
 * evento "blv:consent" en document cada vez que cambia la elección.
 */
(function () {
    'use strict';

    var root = document.getElementById('blv-consent');
    if (!root) {
        return;
    }

    var CFG = {
        name: root.getAttribute('data-cookie') || 'blv_consent',
        version: root.getAttribute('data-version') || '1',
        days: parseInt(root.getAttribute('data-days'), 10) || 365,
        optional: (root.getAttribute('data-optional') || '').split(',').filter(Boolean)
    };

    var banner = root.querySelector('.blv-cc__banner');
    var panel = document.getElementById('blv-cc-panel');
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var state = read();

    /* ---------- Cookie ---------- */

    function read() {
        var m = document.cookie.match(new RegExp('(?:^|; )' + CFG.name + '=([^;]*)'));
        if (!m) {
            return null;
        }
        try {
            var data = JSON.parse(decodeURIComponent(m[1]));
            return data && String(data.v) === CFG.version && data.c ? data : null;
        } catch (e) {
            return null;
        }
    }

    function save(choices) {
        var clean = {};
        CFG.optional.forEach(function (cat) {
            clean[cat] = !!choices[cat];
        });
        state = { v: CFG.version, t: new Date().toISOString(), c: clean };
        document.cookie = CFG.name + '=' + encodeURIComponent(JSON.stringify(state)) +
            '; Max-Age=' + (CFG.days * 86400) + '; Path=/; SameSite=Lax' +
            (location.protocol === 'https:' ? '; Secure' : '');
        apply();
        hideBanner();
        document.dispatchEvent(new CustomEvent('blv:consent', { detail: state }));
    }

    function all(value) {
        var out = {};
        CFG.optional.forEach(function (cat) {
            out[cat] = value;
        });
        return out;
    }

    function has(cat) {
        return !!(state && state.c && state.c[cat]);
    }

    /* ---------- Contenidos bloqueados ---------- */

    function apply() {
        document.querySelectorAll('[data-blv-gate]').forEach(function (gate) {
            var frame = gate.querySelector('iframe[data-blv-src]');
            var on = has(gate.getAttribute('data-blv-gate'));
            if (!frame) {
                return;
            }
            if (on && !gate.classList.contains('is-on')) {
                frame.addEventListener('load', function () {
                    gate.classList.add('is-loaded');
                }, { once: true });
                frame.src = frame.getAttribute('data-blv-src');
                gate.classList.add('is-on');
            } else if (!on && gate.classList.contains('is-on')) {
                // Retirada del consentimiento: se descarga el mapa.
                frame.removeAttribute('src');
                gate.classList.remove('is-on', 'is-loaded');
            }
        });

        document.querySelectorAll('[data-blv-consent-status]').forEach(function (el) {
            el.textContent = status();
        });
    }

    function status() {
        if (!state) {
            return 'Todavía no has elegido: solo funcionan las cookies necesarias.';
        }
        var date = new Date(state.t);
        var when = isNaN(date) ? '' : ' (' + date.toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' }) + ')';
        return has('mapas')
            ? 'Tu elección: mapas de Google permitidos' + when + '.'
            : 'Tu elección: solo cookies necesarias, mapas de Google bloqueados' + when + '.';
    }

    /* ---------- Primera capa ---------- */

    function showBanner() {
        banner.hidden = false;
        if (reduced) {
            banner.classList.add('is-in');
            return;
        }
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                banner.classList.add('is-in');
            });
        });
    }

    function hideBanner() {
        if (banner.hidden) {
            return;
        }
        var focusInside = banner.contains(document.activeElement);
        banner.classList.remove('is-in');
        window.setTimeout(function () {
            banner.hidden = true;
        }, reduced ? 0 : 320);
        if (focusInside && document.activeElement.blur) {
            document.activeElement.blur();
        }
    }

    /* ---------- Segunda capa ---------- */

    function openPanel() {
        if (!panel) {
            return;
        }
        panel.querySelectorAll('[data-blv-cc-cat]').forEach(function (input) {
            input.checked = has(input.getAttribute('data-blv-cc-cat'));
        });
        if (typeof panel.showModal === 'function') {
            if (!panel.open) {
                panel.showModal();
            }
        } else {
            panel.setAttribute('open', '');
        }
        document.documentElement.classList.add('blv-cc-lock');
    }

    function closePanel() {
        if (!panel) {
            return;
        }
        if (typeof panel.close === 'function' && panel.open) {
            panel.close();
        } else {
            panel.removeAttribute('open');
            document.documentElement.classList.remove('blv-cc-lock');
        }
    }

    if (panel) {
        panel.addEventListener('close', function () {
            document.documentElement.classList.remove('blv-cc-lock');
        });
        // Clic en el fondo oscuro: cierra sin guardar.
        panel.addEventListener('click', function (e) {
            if (e.target === panel) {
                closePanel();
            }
        });
    }

    function selection() {
        var out = {};
        panel.querySelectorAll('[data-blv-cc-cat]').forEach(function (input) {
            out[input.getAttribute('data-blv-cc-cat')] = input.checked;
        });
        return out;
    }

    /* ---------- Clics ---------- */

    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target : e.target.parentElement;
        if (!t) {
            return;
        }

        var opener = t.closest('[data-blv-consent-open], a[href$="#configurar-cookies"]');
        if (opener) {
            e.preventDefault();
            openPanel();
            return;
        }

        var gateBtn = t.closest('[data-blv-gate-accept]');
        if (gateBtn) {
            var choices = state ? Object.assign({}, state.c) : all(false);
            choices[gateBtn.getAttribute('data-blv-gate-accept')] = true;
            save(choices);
            return;
        }

        var action = t.closest('[data-blv-cc]');
        if (!action || !root.contains(action)) {
            return;
        }
        switch (action.getAttribute('data-blv-cc')) {
            case 'accept':
                save(all(true));
                closePanel();
                break;
            case 'reject':
                save(all(false));
                closePanel();
                break;
            case 'save':
                save(selection());
                closePanel();
                break;
            case 'close':
                closePanel();
                break;
        }
    });

    /* ---------- Arranque ---------- */

    window.blvConsent = {
        get: function () {
            return state;
        },
        has: has,
        open: openPanel
    };

    apply();
    if (!state) {
        showBanner();
    }
    if (location.hash === '#configurar-cookies') {
        openPanel();
    }
})();
