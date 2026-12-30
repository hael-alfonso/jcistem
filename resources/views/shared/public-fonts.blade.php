{{-- Brand typography is essential on every connection, including with JavaScript disabled. --}}
<link rel="preload" href="{{ asset('assets/fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
<link rel="stylesheet" href="{{ asset('assets/css/jci-fonts.css') }}?v={{ filemtime(public_path('assets/css/jci-fonts.css')) }}">
<script>
(() => {
    const connection = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    const slowConnection = connection && (
        connection.saveData ||
        /^(slow-2g|2g)$/.test(connection.effectiveType || '') ||
        (typeof connection.downlink === 'number' && connection.downlink > 0 && connection.downlink < 1)
    );

    if (slowConnection) {
        document.documentElement.classList.add('data-saver');
    }
})();
</script>
