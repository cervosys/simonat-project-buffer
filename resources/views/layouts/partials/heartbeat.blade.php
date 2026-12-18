{{-- Ping tiap 60 detik supaya pengguna yang membiarkan halaman terbuka tetap tercatat online. --}}
@auth
<script>
    (function () {
        var url = @json(route('heartbeat'));
        var token = @json(csrf_token());
        var timer = null;

        function ping() {
            fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                keepalive: true
            }).then(function (res) {
                if (res.status === 401 || res.status === 419) { clearInterval(timer); }
            }).catch(function () {});
        }

        timer = setInterval(ping, 60000);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') { ping(); }
        });
    })();
</script>
@endauth
