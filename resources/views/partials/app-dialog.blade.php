{{--
    Fenêtre de confirmation / d'alerte de l'application (remplace confirm() et alert() du navigateur).

    Formulaire : ajouter data-confirm="Message" sur le <form>.
        - Formulaire DELETE : bouton rouge « Supprimer » (automatique).
        - Options : data-confirm-title, data-confirm-ok, data-confirm-variant (danger | confirm).
    JavaScript :
        appConfirm('Message', { title, ok, cancel, variant }).then(ok => { if (ok) ... });
        appAlert('Message', { title, variant: 'warning' | 'error' | 'success' });
--}}
<div id="app-dialog" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true" aria-labelledby="app-dialog-title" aria-describedby="app-dialog-message">
    <div data-dialog-backdrop class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-200"></div>
    <div data-dialog-wrapper class="relative flex min-h-full items-center justify-center p-4">
        <div data-dialog-panel class="w-full max-w-md bg-white rounded-2xl shadow-2xl ring-1 ring-black/5 overflow-hidden opacity-0 scale-95 transition duration-200">
            <div class="p-6 flex items-start gap-4">
                <div data-dialog-icon class="shrink-0 w-12 h-12 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d=""></path>
                    </svg>
                </div>
                <div class="min-w-0 pt-0.5">
                    <h3 id="app-dialog-title" class="text-lg font-black text-gray-900 leading-snug"></h3>
                    <p id="app-dialog-message" class="mt-1.5 text-sm text-gray-600 leading-relaxed whitespace-pre-line break-words"></p>
                </div>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                <button type="button" data-dialog-cancel
                        class="inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-white border border-gray-300 text-sm font-bold text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-400 transition">
                    Annuler
                </button>
                <button type="button" data-dialog-ok
                        class="inline-flex justify-center items-center px-5 py-2.5 rounded-xl text-sm font-bold text-white shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 transition">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('app-dialog');
    if (!root || window.appConfirm) return;

    var backdrop = root.querySelector('[data-dialog-backdrop]');
    var wrapper = root.querySelector('[data-dialog-wrapper]');
    var panel = root.querySelector('[data-dialog-panel]');
    var iconBox = root.querySelector('[data-dialog-icon]');
    var iconPath = iconBox.querySelector('path');
    var titleEl = document.getElementById('app-dialog-title');
    var messageEl = document.getElementById('app-dialog-message');
    var okBtn = root.querySelector('[data-dialog-ok]');
    var cancelBtn = root.querySelector('[data-dialog-cancel]');

    // Icônes SVG intégrées (pas de dépendance au CDN d'icônes)
    var ICONS = {
        trash: 'M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0',
        question: 'M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z',
        warning: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
        error: 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z',
        success: 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
    };
    var VARIANTS = {
        danger:  { title: 'Confirmer la suppression', ok: 'Supprimer', icon: 'trash',    box: 'bg-rose-100 text-rose-600',       btn: 'bg-rose-600 hover:bg-rose-700 focus-visible:ring-rose-500' },
        confirm: { title: 'Confirmation',             ok: 'Confirmer', icon: 'question', box: 'bg-emerald-100 text-emerald-600', btn: 'bg-emerald-600 hover:bg-emerald-700 focus-visible:ring-emerald-500' },
        warning: { title: 'Attention',                ok: 'Compris',   icon: 'warning',  box: 'bg-amber-100 text-amber-600',     btn: 'bg-gray-900 hover:bg-gray-800 focus-visible:ring-gray-700' },
        error:   { title: 'Erreur',                   ok: 'Fermer',    icon: 'error',    box: 'bg-rose-100 text-rose-600',       btn: 'bg-gray-900 hover:bg-gray-800 focus-visible:ring-gray-700' },
        success: { title: 'Succès',                   ok: 'OK',        icon: 'success',  box: 'bg-emerald-100 text-emerald-600', btn: 'bg-emerald-600 hover:bg-emerald-700 focus-visible:ring-emerald-500' }
    };
    var current = null;   // { resolve, withCancel, lastFocus }
    var hideTimer = null;

    function setClasses(el, base, extra) { el.className = base + ' ' + extra; }

    function open(message, opts, withCancel) {
        if (current) close(false);
        clearTimeout(hideTimer);

        var v = VARIANTS[opts.variant] || VARIANTS.confirm;
        setClasses(iconBox, 'shrink-0 w-12 h-12 rounded-full flex items-center justify-center', v.box);
        iconPath.setAttribute('d', ICONS[v.icon]);
        titleEl.textContent = opts.title || v.title;
        messageEl.textContent = message == null ? '' : String(message);
        okBtn.textContent = opts.ok || v.ok;
        setClasses(okBtn, 'inline-flex justify-center items-center px-5 py-2.5 rounded-xl text-sm font-bold text-white shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 transition', v.btn);
        cancelBtn.textContent = opts.cancel || 'Annuler';
        cancelBtn.classList.toggle('hidden', !withCancel);

        root.classList.remove('hidden');
        requestAnimationFrame(function () {
            backdrop.classList.remove('opacity-0');
            panel.classList.remove('opacity-0', 'scale-95');
        });

        return new Promise(function (resolve) {
            current = { resolve: resolve, withCancel: withCancel, lastFocus: document.activeElement };
            // Suppression : le focus va sur « Annuler » pour éviter une validation par erreur avec Entrée
            setTimeout(function () { (withCancel && opts.variant === 'danger' ? cancelBtn : okBtn).focus(); }, 30);
        });
    }

    function close(result) {
        if (!current) return;
        var c = current;
        current = null;
        backdrop.classList.add('opacity-0');
        panel.classList.add('opacity-0', 'scale-95');
        hideTimer = setTimeout(function () { root.classList.add('hidden'); }, 200);
        if (c.lastFocus && typeof c.lastFocus.focus === 'function') {
            try { c.lastFocus.focus({ preventScroll: true }); } catch (e) {}
        }
        c.resolve(c.withCancel ? !!result : undefined);
    }

    okBtn.addEventListener('click', function () { close(true); });
    cancelBtn.addEventListener('click', function () { close(false); });
    wrapper.addEventListener('mousedown', function (e) { if (e.target === wrapper) close(false); });

    document.addEventListener('keydown', function (e) {
        if (!current) return;
        if (e.key === 'Escape') { e.preventDefault(); close(false); return; }
        if (e.key === 'Tab') {
            // Garder le focus dans la fenêtre
            var items = [cancelBtn, okBtn].filter(function (b) { return !b.classList.contains('hidden'); });
            var i = items.indexOf(document.activeElement);
            e.preventDefault();
            items[(i + (e.shiftKey ? items.length - 1 : 1)) % items.length].focus();
        }
    }, true);

    window.appConfirm = function (message, opts) {
        return open(message, Object.assign({ variant: 'confirm' }, opts || {}), true);
    };
    window.appAlert = function (message, opts) {
        return open(message, Object.assign({ variant: 'warning' }, opts || {}), false);
    };

    // Formulaires avec data-confirm : confirmation avant l'envoi
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm') || form._appConfirmed) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        var methodInput = form.querySelector('input[name="_method"]');
        var isDelete = !!methodInput && String(methodInput.value).toUpperCase() === 'DELETE';
        var submitter = e.submitter || null;

        window.appConfirm(form.getAttribute('data-confirm'), {
            variant: form.getAttribute('data-confirm-variant') || (isDelete ? 'danger' : 'confirm'),
            title: form.getAttribute('data-confirm-title') || undefined,
            ok: form.getAttribute('data-confirm-ok') || undefined
        }).then(function (ok) {
            if (!ok) return;
            form._appConfirmed = true;
            try {
                if (typeof form.requestSubmit === 'function') {
                    submitter ? form.requestSubmit(submitter) : form.requestSubmit();
                } else {
                    form.submit();
                }
            } finally {
                form._appConfirmed = false;
            }
        });
    }, true);
})();
</script>
