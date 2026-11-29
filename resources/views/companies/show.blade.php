<x-app-layout :title="$company->company_code . ' - Detail Saham | Big Dreams'">
    <div
        x-data="stockDetailPage({
            companyId: {{ $company->id }},
            companyCode: @js($company->company_code),
            chartEndpoint: @js(route('companies.chart', $company->company_code)),
        })"
        x-init="init()"
        class="container-fluid py-3">

        {{-- Tombol Navigasi Kembali (Baris Atas Tersendiri) --}}
        <div class="mb-2 text-start">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
        </div>

        {{-- Identitas Saham & Harga Terakhir --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div class="text-start">
                <div class="d-flex align-items-center gap-2">
                    <h4 class="fw-bold mb-0 text-body-emphasis">{{ $company->company_code }}</h4>
                    <span class="badge text-bg-light border">IDX</span>
                </div>
                <div class="small text-body-secondary">{{ $company->company_name }}</div>
            </div>

            {{-- Harga Terakhir & Persentase --}}
            <div class="text-end">
                @php
                $price = $summary['current_price'];
                $pct = $summary['change_pct'];
                $pctClass = $pct > 0 ? 'text-success' : ($pct < 0 ? 'text-danger' : 'text-body-secondary' );
                    $pctSign=$pct> 0 ? '+' : '';
                    @endphp
                    <div class="fs-4 fw-bold text-body-emphasis">
                        {{ $price !== null ? number_format((float) $price, 0, ',', '.') : '-' }}
                    </div>
                    <div class="small fw-semibold {{ $pctClass }}">
                        {{ $pct !== null ? $pctSign . number_format((float) $pct, 2, ',', '.') . '%' : '0,00%' }}
                        @if($summary['prev_close'] !== null)
                        <span class="text-body-secondary fw-normal ms-1">
                            (Prev: {{ number_format((float) $summary['prev_close'], 0, ',', '.') }})
                        </span>
                        @endif
                    </div>
            </div>
        </div>

        {{-- Riwayat Sinyal Screener Saham Ini (Format List) --}}
        @if($summary['recent_signals']->isNotEmpty())
        <div class="card border shadow-sm rounded-3 mb-3 text-start">
            <div class="card-header bg-body-tertiary py-2 px-3 d-flex align-items-center w-100">
                <div class="d-flex align-items-center gap-2 me-auto">
                    <i class="bi bi-funnel-fill text-primary"></i>
                    <span class="small fw-semibold text-body-emphasis text-uppercase mb-0">
                        Screener Results
                    </span>
                </div>
            </div>

            <ul class="list-group list-group-flush">
                @foreach($summary['recent_signals'] as $sig)
                <li class="list-group-item px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge text-bg-primary bg-opacity-10 text-primary border border-primary-subtle fw-semibold">
                            {{ $sig->pattern_name }}
                        </span>
                        <span class="small text-body-secondary">
                            {{ \Carbon\Carbon::parse($sig->date)->format('d M Y') }}
                        </span>
                    </div>

                    @if($sig->close)
                    <div class="small text-body-emphasis">
                        Close: <span class="fw-semibold">{{ number_format((float) $sig->close, 0, ',', '.') }}</span>
                    </div>
                    @endif
                </li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Kontrol Dropdown Timeframe, Export CSV & Grafik --}}
        <div class="card border shadow-sm rounded-3 mb-3 text-start">
            <div class="border-bottom bg-body-tertiary py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
                <div class="fw-semibold text-body-emphasis small text-uppercase mb-0">
                    Grafik Pergerakan Harga (<span x-text="timeframe === 'daily' ? 'Harian' : 'Per Jam'"></span>)
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="timeframeSelect" class="small text-body-secondary mb-0 text-nowrap">Timeframe:</label>
                    <select
                        id="timeframeSelect"
                        x-model="timeframe"
                        @change="onTimeframeChange()"
                        class="form-select form-select-sm fw-semibold"
                        style="width: 150px;">
                        <option value="daily">Daily (Harian)</option>
                        <option value="hourly">Hourly (Per Jam)</option>
                    </select>

                    <a
                        :href="`{{ route('companies.export', $company->company_code) }}?timeframe=${timeframe}`"
                        data-no-spa
                        download
                        class="btn btn-outline-success btn-sm text-nowrap"
                        title="Download CSV sesuai timeframe aktif">
                        <i class="bi bi-filetype-csv me-1"></i> Export CSV
                    </a>
                </div>
            </div>

            <div class="card-body p-2">
                <div class="position-relative w-100" style="height: 360px;">
                    {{-- Floating OHLCV Legend ala Stockbit --}}
                    <div
                        x-show="legend"
                        class="position-absolute top-0 start-0 m-2 px-2 py-1 rounded border bg-body bg-opacity-75 small"
                        style="z-index: 10; pointer-events: none; backdrop-filter: blur(2px);">
                        <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 0.78rem;">
                            <span class="fw-semibold text-body-secondary" x-text="legend?.time"></span>
                            <span>O: <strong :class="legend?.colorClass" x-text="legend?.open"></strong></span>
                            <span>H: <strong :class="legend?.colorClass" x-text="legend?.high"></strong></span>
                            <span>L: <strong :class="legend?.colorClass" x-text="legend?.low"></strong></span>
                            <span>C: <strong :class="legend?.colorClass" x-text="legend?.close"></strong></span>
                            <span class="fw-semibold" :class="legend?.colorClass" x-text="legend?.changePct"></span>
                            <span class="text-body-secondary">Vol: <strong class="text-body-emphasis" x-text="legend?.volume"></strong></span>
                        </div>
                    </div>

                    {{-- Canvas Grafik --}}
                    <div id="companyChart" x-ref="chartContainer" class="w-100 h-100"></div>
                </div>
            </div>
        </div>

        {{-- Tabel Riwayat Transaksi: Daily --}}
        <div x-show="timeframe === 'daily'">
            <div class="fw-semibold text-body-secondary small text-uppercase mb-2">
                Riwayat Transaksi Harian (Daily)
            </div>
            <x-table-data
                name="companyDailyTable"
                :endpoint="route('transaction-dailies.index', ['company_id' => $company->id])"
                :pagination="true">
                <x-slot:thead>
                    <th class="py-2 px-3">Tanggal</th>
                    <th class="py-2 px-3 text-end">Open</th>
                    <th class="py-2 px-3 text-end">High</th>
                    <th class="py-2 px-3 text-end">Low</th>
                    <th class="py-2 px-3 text-end">Close</th>
                    <th class="py-2 px-3 text-end">Volume</th>
                </x-slot:thead>

                <x-slot:tbody>
                    <td class="py-2 px-3 fw-medium" x-text="formatDate(item.date)"></td>
                    <td class="py-2 px-3 text-end" x-text="formatNum(item.open)"></td>
                    <td class="py-2 px-3 text-end text-success" x-text="formatNum(item.high)"></td>
                    <td class="py-2 px-3 text-end text-danger" x-text="formatNum(item.low)"></td>
                    <td class="py-2 px-3 text-end fw-semibold" x-text="formatNum(item.close)"></td>
                    <td class="py-2 px-3 text-end text-body-secondary" x-text="formatNum(item.volume)"></td>
                </x-slot:tbody>
            </x-table-data>
        </div>

        {{-- Tabel Riwayat Transaksi: Hourly --}}
        <div x-show="timeframe === 'hourly'" x-cloak>
            <div class="fw-semibold text-body-secondary small text-uppercase mb-2">
                Riwayat Transaksi Per Jam (Hourly)
            </div>
            <x-table-data
                name="companyHourlyTable"
                :endpoint="route('transaction-hourlies.index', ['company_id' => $company->id])"
                :pagination="true">
                <x-slot:thead>
                    <th class="py-2 px-3">Waktu (WIB)</th>
                    <th class="py-2 px-3 text-end">Open</th>
                    <th class="py-2 px-3 text-end">High</th>
                    <th class="py-2 px-3 text-end">Low</th>
                    <th class="py-2 px-3 text-end">Close</th>
                    <th class="py-2 px-3 text-end">Volume</th>
                </x-slot:thead>

                <x-slot:tbody>
                    <td class="py-2 px-3 fw-medium" x-text="formatDateTime(item.datetime)"></td>
                    <td class="py-2 px-3 text-end" x-text="formatNum(item.open)"></td>
                    <td class="py-2 px-3 text-end text-success" x-text="formatNum(item.high)"></td>
                    <td class="py-2 px-3 text-end text-danger" x-text="formatNum(item.low)"></td>
                    <td class="py-2 px-3 text-end fw-semibold" x-text="formatNum(item.close)"></td>
                    <td class="py-2 px-3 text-end text-body-secondary" x-text="formatNum(item.volume)"></td>
                </x-slot:tbody>
            </x-table-data>
        </div>

    </div>

    <script>
        window.stockDetailPage = function(config) {
            let chartInstance = null;
            let candleSeries = null;
            let volumeSeries = null;
            let seriesMarkers = null;
            let latestCandles = [];
            let latestVolumes = [];

            return {
                companyId: config.companyId,
                companyCode: config.companyCode,
                chartEndpoint: config.chartEndpoint,
                timeframe: 'daily',
                chartLoading: false,
                legend: null,

                init() {
                    this.$nextTick(() => {
                        this.setupChart();
                        this.fetchChartData();
                    });
                },

                setupChart() {
                    const container = this.$refs.chartContainer;
                    if (!container || !window.LightweightCharts) return;

                    container.innerHTML = '';

                    const {
                        createChart,
                        CandlestickSeries,
                        HistogramSeries,
                        createSeriesMarkers
                    } = window.LightweightCharts;

                    chartInstance = createChart(container, {
                        autoSize: true,
                        layout: {
                            background: {
                                color: 'transparent'
                            },
                            textColor: '#495057',
                        },
                        grid: {
                            vertLines: {
                                color: 'rgba(0, 0, 0, 0.06)'
                            },
                            horzLines: {
                                color: 'rgba(0, 0, 0, 0.06)'
                            },
                        },
                        rightPriceScale: {
                            borderColor: 'rgba(0, 0, 0, 0.12)',
                        },
                        timeScale: {
                            borderColor: 'rgba(0, 0, 0, 0.12)',
                            timeVisible: true,
                            secondsVisible: false,
                        },
                    });

                    candleSeries = chartInstance.addSeries(CandlestickSeries, {
                        upColor: '#198754',
                        downColor: '#dc3545',
                        borderVisible: false,
                        wickUpColor: '#198754',
                        wickDownColor: '#dc3545',
                    });

                    volumeSeries = chartInstance.addSeries(HistogramSeries, {
                        priceFormat: {
                            type: 'volume'
                        },
                        priceScaleId: '',
                    });

                    volumeSeries.priceScale().applyOptions({
                        scaleMargins: {
                            top: 0.8,
                            bottom: 0,
                        },
                    });

                    if (typeof createSeriesMarkers === 'function') {
                        seriesMarkers = createSeriesMarkers(candleSeries, []);
                    }

                    // Di dalam setupChart():
                    chartInstance.subscribeCrosshairMove((param) => {
                        if (!param || !param.time || !param.seriesData) {
                            this.resetLegendToLatest();
                            return;
                        }

                        const candleData = param.seriesData.get(candleSeries);
                        const volumeData = param.seriesData.get(volumeSeries);

                        if (candleData) {
                            const idx = latestCandles.findIndex((c) => c.time === candleData.time);
                            const prevCandle = idx > 0 ? latestCandles[idx - 1] : null;
                            this.setLegend(candleData, volumeData ? volumeData.value : null, prevCandle);
                        } else {
                            this.resetLegendToLatest();
                        }
                    });
                },

                async onTimeframeChange() {
                    await this.fetchChartData();
                },

                async fetchChartData() {
                    this.chartLoading = true;
                    try {
                        const url = `${this.chartEndpoint}?timeframe=${encodeURIComponent(this.timeframe)}`;
                        const res = await fetch(url, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            }
                        });
                        const json = await res.json();
                        const payload = json?.data ?? {};

                        latestCandles = payload.candles ?? [];
                        latestVolumes = payload.volumes ?? [];

                        if (candleSeries && volumeSeries && chartInstance) {
                            candleSeries.setData(latestCandles);
                            volumeSeries.setData(latestVolumes);

                            if (seriesMarkers) {
                                seriesMarkers.setMarkers(payload.markers ?? []);
                            }

                            chartInstance.timeScale().applyOptions({
                                timeVisible: this.timeframe === 'hourly',
                            });
                            chartInstance.timeScale().fitContent();
                            this.resetLegendToLatest();
                        }
                    } catch (e) {
                        console.error('Failed to load chart data:', e);
                    } finally {
                        this.chartLoading = false;
                    }
                },

                resetLegendToLatest() {
                    if (latestCandles.length === 0) {
                        this.legend = null;
                        return;
                    }
                    const lastCandle = latestCandles[latestCandles.length - 1];
                    const lastVolume = latestVolumes.length > 0 ? latestVolumes[latestVolumes.length - 1].value : null;
                    this.setLegend(lastCandle, lastVolume);
                },

                setLegend(candle, volumeVal) {
                    if (!candle) return;
                    const open = Number(candle.open);
                    const close = Number(candle.close);
                    const pct = open > 0 ? ((close - open) / open) * 100 : 0;
                    const sign = pct > 0 ? '+' : '';

                    this.legend = {
                        time: this.formatLegendTime(candle.time),
                        open: this.formatNum(candle.open),
                        high: this.formatNum(candle.high),
                        low: this.formatNum(candle.low),
                        close: this.formatNum(candle.close),
                        volume: this.formatCompactVolume(volumeVal),
                        changePct: `(${sign}${pct.toFixed(2)}%)`,
                        colorClass: close > open ? 'text-success' : (close < open ? 'text-danger' : 'text-body-emphasis'),
                    };
                },

                formatLegendTime(time) {
                    if (!time) return '';
                    if (typeof time === 'string') return time;
                    const d = new Date(time * 1000);
                    const pad = (n) => String(n).padStart(2, '0');
                    return `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())} ${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}`;
                },

                formatCompactVolume(val) {
                    if (val === null || val === undefined || Number.isNaN(Number(val))) return '-';
                    const num = Number(val);
                    if (num >= 1_000_000_000) return (num / 1_000_000_000).toFixed(2) + 'B';
                    if (num >= 1_000_000) return (num / 1_000_000).toFixed(2) + 'M';
                    if (num >= 1_000) return (num / 1_000).toFixed(1) + 'K';
                    return num.toLocaleString('id-ID');
                },

                formatNum(val) {
                    if (val === null || val === undefined || val === '') return '-';
                    return Number(val).toLocaleString('id-ID', {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 2,
                    });
                },

                formatDate(val) {
                    if (!val) return '-';
                    return String(val).slice(0, 10);
                },

                formatDateTime(val) {
                    if (!val) return '-';
                    return String(val).replace('T', ' ').slice(0, 16);
                },
            };
        };
    </script>
</x-app-layout>