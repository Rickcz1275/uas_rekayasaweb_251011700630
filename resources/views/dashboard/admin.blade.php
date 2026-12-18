@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Dashboard Admin (Pustakawan)</h3>
        <p class="text-muted mb-0">
            Selamat datang, {{ auth()->user()->name }}. Data dimuat langsung dari RESTful API <code>/api/v1/dashboard/ringkasan</code>.
        </p>
    </div>
    <button type="button" id="btn-refresh" class="btn btn-outline-primary btn-sm">Muat Ulang Data</button>
</div>

<div id="loading-state" class="alert alert-info d-flex align-items-center gap-2">
    <div class="spinner-border spinner-border-sm" role="status"></div>
    <span>Memuat ringkasan data dari API...</span>
</div>

<div id="error-state" class="alert alert-danger d-none">
    <span id="error-message">Gagal memuat data dari API.</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Buku</div>
            <div id="stat-buku" class="fs-3 fw-bold text-primary">-</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Kategori</div>
            <div id="stat-kategori" class="fs-3 fw-bold text-primary">-</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Penerbit</div>
            <div id="stat-penerbit" class="fs-3 fw-bold text-primary">-</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Anggota</div>
            <div id="stat-anggota" class="fs-3 fw-bold text-success">-</div>
        </div>
    </div>
    <div class="col-12 col-md-3">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Peminjaman Aktif</div>
            <div id="stat-aktif" class="fs-3 fw-bold text-warning">-</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">5 Peminjaman Terbaru (via API)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Anggota</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Buku</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="tabel-peminjaman">
                <tr>
                    <td colspan="6" class="text-center text-muted py-3">Menunggu data API...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const loadingEl = document.getElementById('loading-state');
    const errorEl = document.getElementById('error-state');
    const errorMsgEl = document.getElementById('error-message');
    const tbody = document.getElementById('tabel-peminjaman');
    const btnRefresh = document.getElementById('btn-refresh');

    const formatTanggal = (iso) => {
        if (!iso) return '-';
        const [y, m, d] = iso.split('-');
        return `${d}/${m}/${y}`;
    };

    const badgeClass = (status) => {
        if (status === 'dipinjam') return 'bg-warning text-dark';
        if (status === 'terlambat') return 'bg-danger';
        return 'bg-success';
    };

    const renderBaris = (items) => {
        tbody.innerHTML = '';

        if (!items || items.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.className = 'text-center text-muted py-3';
            td.textContent = 'Belum ada transaksi peminjaman.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        items.forEach((item) => {
            const tr = document.createElement('tr');

            const tdKode = document.createElement('td');
            tdKode.className = 'fw-semibold';
            tdKode.textContent = item.kode_peminjaman;

            const tdAnggota = document.createElement('td');
            tdAnggota.textContent = item.anggota?.nama_lengkap ?? '-';

            const tdPinjam = document.createElement('td');
            tdPinjam.textContent = formatTanggal(item.tanggal_pinjam);

            const tdTempo = document.createElement('td');
            tdTempo.textContent = formatTanggal(item.tanggal_jatuh_tempo);

            const tdBuku = document.createElement('td');
            tdBuku.textContent = `${item.jumlah_buku ?? 0} buku`;

            const tdStatus = document.createElement('td');
            const span = document.createElement('span');
            span.className = `badge ${badgeClass(item.status)} text-uppercase`;
            span.textContent = item.status;
            tdStatus.appendChild(span);

            tr.append(tdKode, tdAnggota, tdPinjam, tdTempo, tdBuku, tdStatus);
            tbody.appendChild(tr);
        });
    };

    const muatRingkasan = async () => {
        loadingEl.classList.remove('d-none');
        errorEl.classList.add('d-none');
        btnRefresh.disabled = true;

        try {
            const res = await fetch('/api/v1/dashboard/ringkasan', {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            const json = await res.json();

            if (!res.ok || !json.success) {
                throw new Error(json.message || `Gagal memuat data (HTTP ${res.status}).`);
            }

            const stat = json.data.statistik;
            document.getElementById('stat-buku').textContent = stat.total_buku;
            document.getElementById('stat-kategori').textContent = stat.total_kategori;
            document.getElementById('stat-penerbit').textContent = stat.total_penerbit;
            document.getElementById('stat-anggota').textContent = stat.total_anggota;
            document.getElementById('stat-aktif').textContent = stat.peminjaman_aktif;

            renderBaris(json.data.peminjaman_terbaru);
        } catch (err) {
            errorMsgEl.textContent = err.message || 'Terjadi gangguan jaringan saat menghubungi API.';
            errorEl.classList.remove('d-none');
            tbody.innerHTML = '';
        } finally {
            loadingEl.classList.add('d-none');
            btnRefresh.disabled = false;
        }
    };

    btnRefresh.addEventListener('click', muatRingkasan);
    muatRingkasan();
});
</script>
@endpush