{{--
    Dialog konfirmasi milik aplikasi (pengganti confirm() bawaan browser).

    Cara pakai:
      1. Pada form hapus:   <form ... data-confirm="Hapus akun ini?" data-confirm-title="Hapus Akun" data-confirm-button="Ya, Hapus">
      2. Dari JavaScript:   if (await window.confirmDialog({ message: 'Hapus sesi ini?' })) { ... }
--}}
<div id="app-confirm" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="app-confirm-title" aria-describedby="app-confirm-message">
    <div id="app-confirm-backdrop" class="absolute inset-0 bg-slate-900/50 opacity-0 backdrop-blur-sm transition-opacity duration-200"></div>

    <div id="app-confirm-panel" class="relative w-full max-w-sm scale-95 rounded-2xl bg-white p-6 text-center opacity-0 shadow-2xl transition duration-200">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 text-rose-600">
            <i class="fa-solid fa-trash text-xl"></i>
        </div>
        <h3 id="app-confirm-title" class="text-lg font-bold text-slate-800">Konfirmasi</h3>
        <p id="app-confirm-message" class="mt-2 text-sm text-slate-500"></p>

        <div class="mt-6 flex gap-3">
            <button type="button" id="app-confirm-cancel" class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                Batal
            </button>
            <button type="button" id="app-confirm-ok" class="flex-1 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-300">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('app-confirm');
    var backdrop = document.getElementById('app-confirm-backdrop');
    var panel = document.getElementById('app-confirm-panel');
    var titleEl = document.getElementById('app-confirm-title');
    var msgEl = document.getElementById('app-confirm-message');
    var okBtn = document.getElementById('app-confirm-ok');
    var cancelBtn = document.getElementById('app-confirm-cancel');
    var resolver = null;
    var lastFocus = null;

    function close(result) {
        if (!resolver) return;
        var done = resolver; resolver = null;

        backdrop.classList.add('opacity-0');
        panel.classList.add('opacity-0', 'scale-95');
        document.body.style.overflow = '';
        setTimeout(function () { root.classList.add('hidden'); root.classList.remove('flex'); }, 200);

        if (lastFocus && lastFocus.focus) lastFocus.focus();
        done(result);
    }

    window.confirmDialog = function (opts) {
        opts = opts || {};
        if (resolver) close(false);

        titleEl.textContent = opts.title || 'Konfirmasi Hapus';
        msgEl.textContent = opts.message || 'Apakah Anda yakin ingin menghapus data ini?';
        okBtn.textContent = opts.confirmText || 'Ya, Hapus';
        cancelBtn.textContent = opts.cancelText || 'Batal';

        lastFocus = document.activeElement;
        root.classList.remove('hidden'); root.classList.add('flex');
        document.body.style.overflow = 'hidden';

        // paksa reflow agar transisi berjalan
        void panel.offsetWidth;
        backdrop.classList.remove('opacity-0');
        panel.classList.remove('opacity-0', 'scale-95');
        cancelBtn.focus();

        return new Promise(function (resolve) { resolver = resolve; });
    };

    okBtn.addEventListener('click', function () { close(true); });
    cancelBtn.addEventListener('click', function () { close(false); });
    backdrop.addEventListener('click', function () { close(false); });
    document.addEventListener('keydown', function (e) {
        if (!resolver) return;
        if (e.key === 'Escape') { close(false); }
        if (e.key === 'Tab') { // fokus tetap di dalam dialog
            e.preventDefault();
            (document.activeElement === okBtn ? cancelBtn : okBtn).focus();
        }
    });

    // Form dengan atribut data-confirm: tampilkan dialog dulu, kirim form hanya kalau dikonfirmasi.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;

        e.preventDefault();
        window.confirmDialog({
            title: form.dataset.confirmTitle,
            message: form.dataset.confirm,
            confirmText: form.dataset.confirmButton
        }).then(function (ok) {
            if (!ok) return;
            form.dataset.confirmed = '1';
            form.submit();
        });
    }, true);
})();
</script>
