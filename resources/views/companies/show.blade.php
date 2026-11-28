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
        {{-- Kontrol Dropdown Timeframe (Mengatur Chart & Tabel Sekaligus) --}}
        <div class="card border shadow-sm rounded-3 mb-3 text-start">
            <div class="border-bottom bg-body-tertiary py-2 px-3 d-flex align-items-center justify-content-between gap-2 w-100">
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
                </div>
            </div>

            <div class="card-body p-2 position-relative overflow-hidden" style="height: 376px;">
                <div
                    x-show="chartLoading"
                    class="position-absolute top-50 start-50 translate-middle z-2 bg-body bg-opacity-75 px-3 py-2 rounded border small">
                    Memuat grafik...
                </div>
                <div x-ref="chartContainer" class="w-100 h-100 overflow-hidden position-relative"></div>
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
            let resizeObserver = null;

            return {
                companyId: config.companyId,
                companyCode: config.companyCode,
                chartEndpoint: config.chartEndpoint,
                timeframe: 'daily',
                chartLoading: false,

                init() {
                    this.$nextTick(() => {
                        this.setupChart();
                        this.fetchChartData();
                    });
                },

                setupChart() {
                    const container = this.$refs.chartContainer;
                    if (!container || !window.LightweightCharts) return;

                    // Bersihkan isi container jika ada sisa render sebelumnya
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

                        if (candleSeries && volumeSeries && chartInstance) {
                            candleSeries.setData(payload.candles ?? []);
                            volumeSeries.setData(payload.volumes ?? []);

                            if (seriesMarkers) {
                                seriesMarkers.setMarkers(payload.markers ?? []);
                            }

                            chartInstance.timeScale().applyOptions({
                                timeVisible: this.timeframe === 'hourly',
                            });
                            chartInstance.timeScale().fitContent();
                        }
                    } catch (e) {
                        console.error('Failed to load chart data:', e);
                    } finally {
                        this.chartLoading = false;
                    }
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