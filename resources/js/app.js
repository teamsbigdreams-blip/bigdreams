import 'bootstrap';
import axios from 'axios';
import Alpine from 'alpinejs';
import { Calendar } from 'vanilla-calendar-pro';
import 'vanilla-calendar-pro/styles/index.css';
import dataTable from './components/data-table';
import toastManager from './components/toast-manager';
import { createChart, CandlestickSeries, HistogramSeries, createSeriesMarkers } from 'lightweight-charts';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

let token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
}

window.Alpine = Alpine;

window.LightweightCharts = {
    createChart,
    CandlestickSeries,
    HistogramSeries,
    createSeriesMarkers,
};

function syncDateInput(input, value) {
    if (!input) return;
    input.value = value;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

window.initDatePickers = function (root = document) {
    const calendarConfig = (input) => ({
        inputMode: true,
        dateFormat: 'YYYY-MM-DD',
        onClickDate(self) {
            const selectedDate = self.context.selectedDates[0] ?? '';
            syncDateInput(input, selectedDate);
        },
    });

    const startInput = root.querySelector('#start_date');
    if (startInput && !startInput.dataset.vcInitialized) {
        startInput.dataset.vcInitialized = 'true';
        new Calendar(startInput, calendarConfig(startInput)).init();
    }

    const endInput = root.querySelector('#end_date');
    if (endInput && !endInput.dataset.vcInitialized) {
        endInput.dataset.vcInitialized = 'true';
        new Calendar(endInput, calendarConfig(endInput)).init();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    window.initDatePickers(document);
});

// SPA Router Alpine
Alpine.data('spaApp', () => ({
    navigating: false,

    handleLinkClick(event) {
        const link = event.target.closest('a');
        if (!link) return;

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

            if (response.redirected && response.url.includes('/login')) {
                window.location.href = response.url;
                return;
            }

            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const payload = doc.getElementById('spa-payload');

            if (!payload) {
                window.location.href = url;
                return;
            }

            const newHeader = payload.querySelector('#spa-header-source');
            const newMain = payload.querySelector('#spa-main-source');

            const headerContainer = document.getElementById('spa-header-container');
            const mainContainer = document.getElementById('spa-main-container');

            // 1. Jalankan script dari halaman baru TERLEBIH DAHULU sebelum DOM disisipkan
            //    dan tangkap listener 'alpine:init' agar Alpine.data(...) terdaftar sebelum Alpine memindai DOM baru!
            const scripts = Array.from(newMain ? newMain.querySelectorAll('script') : []);
            scripts.forEach((oldScript) => {
                const scriptContent = oldScript.textContent;
                oldScript.remove();

                if (!scriptContent.trim()) return;

                // Intercept document.addEventListener('alpine:init', fn) jika Alpine sudah aktif
                const originalAddEventListener = document.addEventListener.bind(document);
                document.addEventListener = function (type, listener, options) {
                    if (type === 'alpine:init' && typeof listener === 'function') {
                        listener();
                        return;
                    }
                    return originalAddEventListener(type, listener, options);
                };

                try {
                    const newScript = document.createElement('script');
                    newScript.textContent = scriptContent;
                    document.body.appendChild(newScript);
                    newScript.remove();
                } finally {
                    document.addEventListener = originalAddEventListener;
                }
            });

            // 2. Setelah Alpine.data(...) terdaftar, baru masukkan HTML ke mainContainer
            headerContainer.innerHTML = newHeader ? newHeader.outerHTML : '';
            mainContainer.innerHTML = newMain ? newMain.innerHTML : '';
            mainContainer.scrollTop = 0;

            // 3. Re-init datepicker jika halaman baru memiliki #start_date / #end_date
            if (typeof window.initDatePickers === 'function') {
                window.initDatePickers(mainContainer);
            }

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
}));

window.spaNavigate = function (url) {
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

Alpine.data('dataTable', dataTable);
Alpine.data('toastManager', toastManager);

Alpine.start();