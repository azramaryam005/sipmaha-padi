@extends('layouts.app')

@section('title', 'Peta Sebaran Serangan')
@section('page-title', 'Peta Sebaran Serangan Hama')

@push('head-styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
@endpush

@push('styles')
    <style>
        #mainMap {
            height: calc(100vh - 220px);
            min-height: 480px;
            border-radius: 12px;
        }

        .map-legend {
            background: #fff;
            padding: .75rem 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .15);
            font-size: .8rem;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
        }

        .info-popup .popup-title {
            font-weight: 600;
            font-size: .9rem;
            margin-bottom: .4rem;
        }

        .info-popup .popup-row {
            font-size: .78rem;
            margin: .1rem 0;
        }

        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .06);
        }

        .stat-card .card-body {
            padding: 16px;
        }

        .stat-card h3 {
            font-size: 1.7rem;
            margin-top: 8px;
        }
    </style>
@endpush

@section('content')

    {{-- Statistik Sebaran Serangan --}}
    <div class="row g-3 mb-3">

        <div class="col-6 col-md">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <small class="text-muted">Total Serangan</small>
                    <h3 id="statTotal" class="fw-bold mb-0">0</h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-md">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <small class="text-muted">Ringan</small>
                    <h3 id="statRingan" class="fw-bold text-success mb-0">0</h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-md">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <small class="text-muted">Sedang</small>
                    <h3 id="statSedang" class="fw-bold text-warning mb-0">0</h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-md">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <small class="text-muted">Berat</small>
                    <h3 id="statBerat" class="fw-bold text-danger mb-0">0</h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-md">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <small class="text-muted">Puso</small>
                    <h3 id="statPuso" class="fw-bold mb-0">0</h3>
                </div>
            </div>
        </div>

    </div>


    {{-- Filter Peta --}}
    <div class="card mb-3">
        <div class="card-body py-2">

            <form id="petaFilterForm" class="row g-2 align-items-end">

                {{-- Filter Jenis Hama --}}
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label form-label-sm mb-1">
                        Jenis Hama
                    </label>

                    <select name="jenis_hama_id" id="f_hama" class="form-select form-select-sm">

                        <option value="">Semua Hama</option>

                        @foreach($hamaList as $h)
                            <option value="{{ $h->id }}">
                                {{ $h->nama }}
                            </option>
                        @endforeach

                    </select>
                </div>

                {{-- Filter Status --}}
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label form-label-sm mb-1">
                        Status
                    </label>

                    <select name="status" id="f_status" class="form-select form-select-sm">

                        <option value="">Semua Status</option>

                        @foreach(['menunggu', 'diterima', 'ditolak', 'revisi', 'ditangani', 'selesai'] as $s)
                            <option value="{{ $s }}">
                                {{ ucfirst($s) }}
                            </option>
                        @endforeach

                    </select>
                </div>

                {{-- Filter Musim Tanam --}}
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label form-label-sm mb-1">
                        Musim Tanam
                    </label>

                    <select name="musim_tanam_id" id="f_musim" class="form-select form-select-sm">

                        <option value="">Semua Musim</option>

                        @foreach($musimList as $m)
                            <option value="{{ $m->id }}">
                                {{ $m->nama }}
                            </option>
                        @endforeach

                    </select>
                </div>

                {{-- Filter Tingkat Keparahan --}}
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label form-label-sm mb-1">
                        Tingkat Keparahan
                    </label>

                    <select name="tingkat_keparahan" id="f_keparahan" class="form-select form-select-sm">

                        <option value="">Semua Keparahan</option>
                        <option value="ringan">Ringan</option>
                        <option value="sedang">Sedang</option>
                        <option value="berat">Berat</option>
                        <option value="puso">Puso</option>

                    </select>
                </div>

                {{-- Tombol Filter --}}
                <div class="col-auto">

                    <button type="button" class="btn btn-primary btn-sm px-3" onclick="loadMarkers()">

                        <i class="bi bi-funnel me-1"></i>
                        Terapkan

                    </button>

                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetFilter()">

                        Reset

                    </button>

                </div>

                {{-- Jumlah Titik --}}
                <div class="col-auto ms-auto">
                    <span id="markerCount" class="badge bg-success" style="font-size:.8rem;">
                        0 titik
                    </span>
                </div>

            </form>

        </div>
    </div>


    {{-- Peta Sebaran --}}
    <div class="card">
        <div class="card-body p-2">
            <div id="mainMap"></div>
        </div>
    </div>

@endsection


@push('scripts')

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>

    <script>

        // Inisialisasi peta
        const map = L.map('mainMap').setView([5.05, 97.25], 10);


        // Tampilan OpenStreetMap
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);


        // Warna berdasarkan tingkat keparahan
        const keparahanColor = {
            ringan: '#28a745',
            sedang: '#ffc107',
            berat: '#dc3545',
            puso: '#343a40'
        };


        // Kelompok marker
        let markerCluster = L.markerClusterGroup({
            maxClusterRadius: 50
        }).addTo(map);


        // Membuat ikon marker
        function createIcon(color, size = 16) {

            return L.divIcon({
                html: `
                <div style="
                    width:${size}px;
                    height:${size}px;
                    border-radius:50%;
                    background:${color};
                    border:2px solid #fff;
                    box-shadow:0 1px 3px rgba(0,0,0,.4);
                "></div>
            `,
                className: '',
                iconSize: [size, size],
                iconAnchor: [size / 2, size / 2]
            });

        }


        // Memperbarui statistik
        function updateStatistics(data) {

            document.getElementById('statTotal').textContent = data.length;

            document.getElementById('statRingan').textContent =
                data.filter(item => item.keparahan === 'ringan').length;

            document.getElementById('statSedang').textContent =
                data.filter(item => item.keparahan === 'sedang').length;

            document.getElementById('statBerat').textContent =
                data.filter(item => item.keparahan === 'berat').length;

            document.getElementById('statPuso').textContent =
                data.filter(item => item.keparahan === 'puso').length;

        }


        // Memuat data marker berdasarkan filter
        function loadMarkers() {

            const hama = document.getElementById('f_hama').value;
            const status = document.getElementById('f_status').value;
            const musim = document.getElementById('f_musim').value;
            const keparahan = document.getElementById('f_keparahan').value;

            const params = new URLSearchParams();

            if (hama) {
                params.append('jenis_hama_id', hama);
            }

            if (status) {
                params.append('status', status);
            }

            if (musim) {
                params.append('musim_tanam_id', musim);
            }

            if (keparahan) {
                params.append('tingkat_keparahan', keparahan);
            }

            fetch('/peta/data?' + params.toString())

                .then(response => {

                    if (!response.ok) {
                        throw new Error('Gagal mengambil data peta');
                    }

                    return response.json();

                })

                .then(data => {

                    markerCluster.clearLayers();

                    // Perbarui statistik
                    updateStatistics(data);

                    // Perbarui jumlah titik
                    document.getElementById('markerCount').textContent =
                        `${data.length} titik`;

                    // Jika tidak ada data
                    if (data.length === 0) {
                        return;
                    }

                    // Tambahkan marker ke peta
                    data.forEach(d => {

                        const color =
                            keparahanColor[d.keparahan] || '#6c757d';

                        const size =
                            d.keparahan === 'puso' ? 22 :
                                d.keparahan === 'berat' ? 18 : 14;

                        const marker = L.marker(
                            [d.lat, d.lng],
                            {
                                icon: createIcon(color, size)
                            }
                        );

                        marker.bindPopup(`
                        <div class="info-popup">

                            <div class="popup-title">
                                ${d.hama}
                            </div>

                            <div class="popup-row">
                                <b>Lokasi:</b>
                                ${d.desa}, ${d.kecamatan}
                            </div>

                            <div class="popup-row">
                                <b>Luas:</b>
                                ${d.luas} Ha
                            </div>

                            <div class="popup-row">
                                <b>Keparahan:</b>
                                <span style="color:${color};font-weight:600;">
                                    ${d.keparahan}
                                </span>
                            </div>

                            <div class="popup-row">
                                <b>Status:</b>
                                ${d.status_label}
                            </div>

                            <div class="popup-row">
                                <b>Tanggal:</b>
                                ${d.tanggal}
                            </div>

                            <a href="${d.url}"
                                class="btn btn-primary btn-sm mt-2 w-100">
                                Detail Laporan
                            </a>

                        </div>
                    `, {
                            maxWidth: 240
                        });

                        markerCluster.addLayer(marker);

                    });

                    // Zoom otomatis ke seluruh marker hasil filter
                    if (markerCluster.getLayers().length > 0) {

                        map.fitBounds(markerCluster.getBounds(), {
                            padding: [30, 30],
                            maxZoom: 15
                        });

                    }

                })

                .catch(error => {

                    console.error(error);

                    document.getElementById('markerCount').textContent =
                        'Gagal memuat data';

                    updateStatistics([]);

                });

        }


        // Reset seluruh filter
        function resetFilter() {

            [
                'f_hama',
                'f_status',
                'f_musim',
                'f_keparahan'
            ].forEach(id => {

                document.getElementById(id).value = '';

            });

            loadMarkers();

        }


        // Legenda peta
        const legend = L.control({
            position: 'bottomright'
        });

        legend.onAdd = function () {

            const div = L.DomUtil.create('div', 'map-legend');

            div.innerHTML = `
            <strong class="d-block mb-2">
                Tingkat Keparahan
            </strong>

            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="legend-dot" style="background:#28a745"></span>
                Ringan
            </div>

            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="legend-dot" style="background:#ffc107"></span>
                Sedang
            </div>

            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="legend-dot" style="background:#dc3545"></span>
                Berat
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="legend-dot" style="background:#343a40"></span>
                Puso
            </div>
        `;

            return div;

        };

        legend.addTo(map);


        // Muat marker ketika halaman pertama kali dibuka
        loadMarkers();

    </script>

@endpush