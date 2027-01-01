<?php 

/**
 * Splash screen / welcome
 * 
 * As 'home' link that page show a long welcome text only first time.
 * Next, show only main link to user dashboard or user manual.
 * 
 */

?>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>yaPCP | Maintenance mode | 503</title>

        <!-- Fonts -->
        <!-- Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased font-sans">
        <div class="bg-gray-50 text-black/50 dark:bg-black dark:text-white/50">
            <div class="relative min-h-screen flex flex-col items-center justify-center selection:bg-[#FF2D20] selection:text-white">
                <div class="relative w-full max-w-2xl px-6 lg:max-w-7xl">
                    <header class="grid grid-cols-2 items-center gap-2 py-10 lg:grid-cols-3">
                        <div class="flex lg:justify-start fyk text-3xl ">yaPCP</div>
                        <div class="flex lg:justify-center lg:col-start-2">
                          <h1 class="fky txt-3xl">Maintenance mode</h1>
                        </div>
                    </header>

                    <footer class="py-16 text-center text-sm text-black dark:text-white/70 text-muted z-40">
                        &copy; {{ date('Y')}} - {{ config('app.name') }} - version {{ $appVersion }}
                    </footer>
                </div>
            </div>
        </div>
    </body>
</html>
