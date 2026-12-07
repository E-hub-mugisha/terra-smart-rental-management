{{--
    Toast notifications.
    - Feedback for the action just taken (session success / error / warning / status, validation errors).
    - Live alerts: the header bell polls the notification feed and pops new ones up here.
    JS API for any page: window.TerraToast.show({ tone: 'success'|'info'|'warning'|'danger', title, message, url, icon, timeout })
--}}
<style>
    .terra-toasts {
        position: fixed; z-index: 1090; top: 78px; right: 20px; width: min(380px, calc(100vw - 32px));
        display: flex; flex-direction: column; gap: 10px; pointer-events: none;
    }
    .terra-toast {
        --tone: #2563EB; --tone-soft: #EFF4FF;
        position: relative; overflow: hidden; display: flex; gap: 12px; align-items: flex-start;
        padding: 14px 14px 16px 16px; background: #fff; border: 1px solid #E7EAF0; border-left: 4px solid var(--tone);
        border-radius: 14px; box-shadow: 0 14px 34px rgba(25, 38, 93, .16), 0 2px 6px rgba(25, 38, 93, .06);
        pointer-events: auto; transform: translateX(24px); opacity: 0;
        transition: transform .28s cubic-bezier(.2, .8, .2, 1), opacity .28s ease;
    }
    .terra-toast.is-in { transform: none; opacity: 1; }
    .terra-toast.is-out { transform: translateX(24px); opacity: 0; }
    .terra-toast.tone-success { --tone: #16A34A; --tone-soft: #ECFDF3; }
    .terra-toast.tone-warning { --tone: #D97706; --tone-soft: #FFF7E6; }
    .terra-toast.tone-danger  { --tone: #DC2626; --tone-soft: #FEF2F2; }
    .terra-toast.tone-info    { --tone: #2563EB; --tone-soft: #EFF4FF; }
    .terra-toast.tone-alert   { --tone: #D05208; --tone-soft: #FFF3EA; }
    .terra-toast-icon {
        width: 34px; height: 34px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; background: var(--tone-soft); color: var(--tone); font-size: 1.05rem;
    }
    .terra-toast-body { flex: 1; min-width: 0; }
    .terra-toast-title { font-weight: 700; font-size: 13.5px; color: #19265D; line-height: 1.35; }
    .terra-toast-msg { font-size: 13px; color: #4B5670; line-height: 1.5; margin-top: 2px; overflow-wrap: anywhere; }
    .terra-toast-more { font-size: 12px; color: #748094; margin-top: 2px; }
    .terra-toast-link { display: inline-flex; align-items: center; gap: 4px; margin-top: 6px; font-size: 12.5px; font-weight: 600; color: var(--tone); text-decoration: none; }
    .terra-toast-link:hover { text-decoration: underline; color: var(--tone); }
    .terra-toast-close {
        flex-shrink: 0; width: 26px; height: 26px; margin: -4px -4px 0 0; border: 0; border-radius: 8px;
        background: transparent; color: #8A94A6; display: flex; align-items: center; justify-content: center;
    }
    .terra-toast-close:hover, .terra-toast-close:focus-visible { background: #F3F5FA; color: #19265D; }
    .terra-toast-bar { position: absolute; left: 0; bottom: 0; height: 3px; width: 100%; background: var(--tone); opacity: .35; transform-origin: left; }
    @media (max-width: 575.98px) {
        .terra-toasts { top: auto; bottom: 16px; right: 16px; left: 16px; width: auto; }
    }
    @media (prefers-reduced-motion: reduce) {
        .terra-toast, .terra-toast.is-out { transition: none; transform: none; }
    }
    @keyframes terra-bell-ring { 0%, 100% { transform: rotate(0); } 20% { transform: rotate(14deg); } 40% { transform: rotate(-12deg); } 60% { transform: rotate(8deg); } 80% { transform: rotate(-4deg); } }
    .terra-bell-ring .bi-bell { display: inline-block; animation: terra-bell-ring .9s ease; }
    @media (prefers-reduced-motion: reduce) { .terra-bell-ring .bi-bell { animation: none; } }
</style>

<script>
(() => {
    const stack = document.getElementById('terraToasts');
    if (!stack) return;

    const ICONS = { success: 'bi-check-circle-fill', info: 'bi-info-circle-fill', warning: 'bi-exclamation-triangle-fill', danger: 'bi-x-octagon-fill', alert: 'bi-bell-fill' };
    const TITLES = {{ \Illuminate\Support\Js::from(['success' => __('Done'), 'info' => __('For your information'), 'warning' => __('Please note'), 'danger' => __('Something went wrong'), 'alert' => __('New notification')]) }};
    const WORDS = {{ \Illuminate\Support\Js::from(['open' => __('Open'), 'view' => __('View'), 'now' => __('just now'), 'dismiss' => __('Dismiss')]) }};
    const MAX = 4;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function dismiss(el) {
        if (!el || el.classList.contains('is-out')) return;
        el.classList.add('is-out');
        setTimeout(() => el.remove(), reduceMotion ? 0 : 280);
    }

    function show(opts) {
        const tone = ICONS[opts.tone] ? opts.tone : 'info';
        // Errors stay until closed; everything else fades after a while (paused on hover/focus).
        const timeout = opts.timeout ?? (tone === 'danger' ? 0 : (tone === 'warning' ? 9000 : 6000));
        const el = document.createElement('div');
        el.className = 'terra-toast tone-' + tone;
        el.setAttribute('role', tone === 'danger' || tone === 'warning' ? 'alert' : 'status');
        el.innerHTML =
            '<span class="terra-toast-icon"><i class="bi ' + esc(opts.icon || ICONS[tone]) + '"></i></span>' +
            '<div class="terra-toast-body">' +
                '<div class="terra-toast-title">' + esc(opts.title || TITLES[tone]) + '</div>' +
                (opts.message ? '<div class="terra-toast-msg">' + esc(opts.message) + '</div>' : '') +
                (opts.more ? '<div class="terra-toast-more">' + esc(opts.more) + '</div>' : '') +
                (opts.url ? '<a class="terra-toast-link" href="' + esc(opts.url) + '">' + esc(opts.action || WORDS.open) + ' <i class="bi bi-arrow-right"></i></a>' : '') +
            '</div>' +
            '<button type="button" class="terra-toast-close" aria-label="' + esc(WORDS.dismiss) + '"><i class="bi bi-x-lg"></i></button>' +
            (timeout ? '<span class="terra-toast-bar"></span>' : '');

        el.querySelector('.terra-toast-close').addEventListener('click', () => dismiss(el));
        stack.appendChild(el);
        while (stack.children.length > MAX) dismiss(stack.firstElementChild);
        requestAnimationFrame(() => el.classList.add('is-in'));

        if (timeout) {
            const bar = el.querySelector('.terra-toast-bar');
            let remaining = timeout, started = Date.now(), timer = null, anim = null;
            if (bar && bar.animate && !reduceMotion) {
                anim = bar.animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], { duration: timeout, easing: 'linear', fill: 'forwards' });
            }
            const run = () => { started = Date.now(); timer = setTimeout(() => dismiss(el), remaining); anim && anim.play(); };
            const pause = () => { clearTimeout(timer); remaining -= Date.now() - started; anim && anim.pause(); };
            el.addEventListener('mouseenter', pause);
            el.addEventListener('mouseleave', run);
            el.addEventListener('focusin', pause);
            el.addEventListener('focusout', run);
            run();
        }
        return el;
    }

    window.TerraToast = { show, dismiss };

    /* ---------- Feedback for the action just taken ---------- */
    try {
        const flash = JSON.parse(document.getElementById('terraFlashData')?.textContent || '[]');
        flash.forEach((t, i) => setTimeout(() => show(t), 120 + i * 140));
    } catch (e) { /* no flash */ }

    /* ---------- Live notifications for the header bell ---------- */
    const bell = document.getElementById('terraBell');
    if (!bell || !window.fetch) return;

    const badge = document.getElementById('terraBellBadge');
    const count = document.getElementById('terraBellCount');
    const list = document.getElementById('terraBellList');
    let since = bell.dataset.since;
    let lastUnread = badge && !badge.hidden ? parseInt(badge.textContent, 10) || 0 : 0;
    let busy = false;
    const seen = new Set();

    function setUnread(n) {
        if (badge) { badge.hidden = n < 1; badge.textContent = n > 9 ? '9+' : String(n); }
        if (count) { count.hidden = n < 1; count.textContent = n + ' new'; }
        const base = document.title.replace(/^\(\d+\+?\)\s*/, '');
        document.title = n > 0 ? '(' + (n > 9 ? '9+' : n) + ') ' + base : base;
    }

    function addToMenu(item) {
        if (!list) return;
        document.getElementById('terraBellEmpty')?.remove();
        const a = document.createElement('a');
        a.href = item.url;
        a.className = 'terra-notify-item text-decoration-none';
        a.innerHTML = '<span class="terra-notify-icon"><i class="bi ' + esc(item.icon) + '"></i></span>' +
            '<span><span class="terra-notify-text d-block">' + esc(item.message || item.title) + '</span>' +
            '<span class="terra-notify-time d-block">' + esc(item.time || WORDS.now) + '</span></span>';
        list.prepend(a);
        while (list.children.length > 5) list.lastElementChild.remove();
    }

    async function poll() {
        if (busy || document.hidden || !navigator.onLine) return;
        busy = true;
        try {
            const res = await fetch(bell.dataset.feedUrl + '?since=' + encodeURIComponent(since), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            since = data.now || since;
            (data.items || []).forEach((item) => {
                if (seen.has(item.id)) return;
                seen.add(item.id);
                addToMenu(item);
                show({ tone: item.tone === 'danger' || item.tone === 'warning' ? item.tone : 'alert', title: item.title, message: item.message, icon: item.icon, url: item.url, action: WORDS.view, timeout: 8000 });
            });
            if (data.unread > lastUnread) {
                bell.classList.remove('terra-bell-ring'); void bell.offsetWidth; bell.classList.add('terra-bell-ring');
            }
            lastUnread = data.unread;
            setUnread(data.unread);
        } catch (e) {
            /* network hiccup: try again next round */
        } finally {
            busy = false;
        }
    }

    setUnread(lastUnread);
    setInterval(poll, 30000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    window.addEventListener('focus', poll);
})();
</script>
