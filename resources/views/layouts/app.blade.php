@if(request()->header('X-SPA-Request'))
<div id="spa-payload" data-title="{{ $title ?? 'Big Dreams' }}">
    @isset($header)
    <div id="spa-header-source" class="bg-white shadow-sm border border-gray-200 w-full mb-3 rounded-lg shrink-0">
        <div class="py-2 px-4 text-center sm:text-left font-semibold text-gray-800">
            {{ $header }}
        </div>
    </div>
    @endisset

    <div id="spa-main-source" class="w-full lg:flex-1 lg:min-h-0 flex flex-col">
        {{ $slot }}
    </div>
</div>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Big Dreams' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    x-data="spaApp()"
    @click="handleLinkClick($event)"
    @popstate.window="loadPage(window.location.href, false)"
    class="font-sans antialiased bg-gray-100 lg:h-screen lg:overflow-hidden flex flex-col">

    <!-- Navbar tetap di atas -->
    <header class="w-full shrink-0">
        @include('layouts.navigation')
    </header>

    <!-- Kontainer utama: Di HP bisa scroll, di PC (lg) terkunci pas -->
    <div class="w-full lg:flex-1 lg:min-h-0 py-3 px-4 sm:px-6 lg:px-8 flex flex-col">
        <div class="max-w-7xl mx-auto w-full lg:flex-1 lg:min-h-0 flex flex-col">

            <div id="spa-header-container">
                @isset($header)
                <div class="bg-white shadow-sm border border-gray-200 w-full mb-3 rounded-lg shrink-0">
                    <div class="py-2 px-4 text-center sm:text-left font-semibold text-gray-800">
                        {{ $header }}
                    </div>
                </div>
                @endisset
            </div>

            <!-- Main slot -->
            <main
                id="spa-main-container"
                class="w-full lg:flex-1 lg:min-h-0 flex flex-col overflow-y-auto transition-opacity duration-150"
                :class="navigating ? 'opacity-50 pointer-events-none' : 'opacity-100'">
                {{ $slot }}
            </main>

        </div>
    </div>

    <x-toast-container />

    <script>
        function spaApp() {
            return {
                navigating: false,

                handleLinkClick(event) {
                    const link = event.target.closest('a');
                    if (!link) return;

                    // Abaikan jika link eksternal, tab baru, download, atau ditandai data-no-spa
                    if (
                        link.hasAttribute('data-no-spa') ||
                        link.target === '_blank' ||
                        link.hasAttribute('download') ||
                        event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
                    ) {
                        return;
                    }

                    const url = new URL(link.href, window.location.origin);
                    if (url.origin !== window.location.origin) return;
                    if (url.pathname === window.location.pathname && url.hash) return;

                    // Abaikan route logout / auth jika berupa form atau action khusus
                    if (url.pathname.includes('/logout')) return;

                    event.preventDefault();
                    this.navigate(link.href);
                },

                navigate(url) {
                    if (url === window.location.href) return;
                    this.loadPage(url, true);
                },

                async loadPage(url, pushState = true) {
                    this.navigating = true;
                    try {
                        const response = await fetch(url, {
                            headers: {
                                'X-SPA-Request': 'true',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html',
                            }
                        });

                        // Jika session habis / redirect ke login, lakukan full redirect
                        if (response.redirected && response.url.includes('/login')) {
                            window.location.href = response.url;
                            return;
                        }

                        const html = await response.text();
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const payload = doc.getElementById('spa-payload');

                        // Fallback jika response bukan partial SPA (misal halaman error / layout lain)
                        if (!payload) {
                            window.location.href = url;
                            return;
                        }

                        const newHeader = payload.querySelector('#spa-header-source');
                        const newMain = payload.querySelector('#spa-main-source');

                        const headerContainer = document.getElementById('spa-header-container');
                        const mainContainer = document.getElementById('spa-main-container');

                        headerContainer.innerHTML = newHeader ? newHeader.outerHTML : '';
                        mainContainer.innerHTML = newMain ? newMain.innerHTML : '';
                        mainContainer.scrollTop = 0;

                        // Eksekusi ulang inline <script> di dalam konten baru jika belum pernah dimuat
                        mainContainer.querySelectorAll('script').forEach((oldScript) => {
                            const newScript = document.createElement('script');
                            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                            newScript.textContent = oldScript.textContent;
                            oldScript.replaceWith(newScript);
                        });

                        if (payload.dataset.title) {
                            document.title = payload.dataset.title;
                        }

                        if (pushState) {
                            window.history.pushState({}, '', url);
                        }
                    } catch (error) {
                        console.error('SPA Navigation Error:', error);
                        window.location.href = url;
                    } finally {
                        this.navigating = false;
                    }
                }
            };
        }

        // Helper global agar baris tabel bisa memicu navigasi SPA dengan mudah
        window.spaNavigate = function(url) {
            const bodyEl = document.body;
            if (bodyEl && bodyEl._x_dataStack) {
                const appData = Alpine.$data(bodyEl);
                if (appData && typeof appData.navigate === 'function') {
                    appData.navigate(url);
                    return;
                }
            }
            window.location.href = url;
        };
    </script>
</body>

</html>
@endif