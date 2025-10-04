<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1 user-scalable=no">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Telegram-Auth Dominet-ISP')</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"
              integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">

        <script src="https://telegram.org/js/telegram-web-app.js"></script>
        <script>
            // Handle Telegram WebApp initialization
            function initTelegramWebApp() {
                console.log('Telegram WebApp detection started...');

                if (window.Telegram && window.Telegram.WebApp) {
                    console.log('Telegram WebApp API found');
                    window.Telegram.WebApp.ready();

                    const urlParams = new URLSearchParams(window.location.search);
                    const hasToken = urlParams.get('token');
                    const hasTgData = urlParams.get('tgWebAppData');

                    console.log('URL Analysis:', {
                        hasToken: !!hasToken,
                        hasTgData: !!hasTgData,
                        initData: window.Telegram.WebApp.initData,
                        currentPath: window.location.pathname
                    });

                    // If no token and no tgWebAppData, try to add initData
                    if (!hasToken && !hasTgData && window.Telegram.WebApp.initData) {
                        console.log('Adding Telegram WebApp data to URL...');
                        const currentUrl = new URL(window.location.href);
                        currentUrl.searchParams.set('tgWebAppData', window.Telegram.WebApp.initData);

                        // Avoid infinite redirects
                        if (currentUrl.toString() !== window.location.href) {
                            console.log('Redirecting to:', currentUrl.toString());
                            window.location.href = currentUrl.toString();
                            return;
                        }
                    }

                    // Expand the WebApp for better UX
                    window.Telegram.WebApp.expand();
                } else {
                    console.log('Telegram WebApp API not available');
                }
            }

            // Initialize when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTelegramWebApp);
            } else {
                initTelegramWebApp();
            }
        </script>

        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

        @yield('head')
    </head>
    <body class="telegram-auth-body">

        <main class="main-container">
            @yield('content')
        </main>

        <!-- Custom JavaScript -->
        @vite(['resources/js/telegram-auth/app.js'])

        @yield('scripts')
    </body>
</html>
