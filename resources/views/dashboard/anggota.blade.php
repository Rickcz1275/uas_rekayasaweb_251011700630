@extends('layouts.app')

@section('title', 'Dashboard Anggota')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Dashboard Anggota</h3>
        <p class="text-muted mb-0">
            Selamat datang, {{ auth()->user()->name }} <span id="kode-anggota"></span>.
        </p>
    </div>
    <button type="button" id="btn-refresh" class="btn btn-outline-primary btn-sm">Muat Ulang Data</button>
</div>

<div id="loading-state" class="alert alert-info d-flex align-items-center gap-2">
    <div class="spinner-border spinner-border-sm" role="status"></div>
    <span>Memuat data keanggotaan dari API...</span>
</div>

<div id="error-state" class="alert alert-danger d-none">
    <span id="error-message">Gagal memuat data dari API.</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Status Keanggotaan</div>
            <div id="status-anggota" class="fs-4 fw-bold text-success text-uppercase">-</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Buku Aktif Dipinjam</div>
            <div id="buku-aktif" class="fs-4 fw-bold text-primary">-</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Tarif Denda Keterlambatan</div>
            <div class="fs-4 fw-bold text-danger">Rp1.000 / hari</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">5 Riwayat Peminjaman Terbaru (via API)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Denda</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="tabel-riwayat">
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
    const tbody = document.getElementById('tabel-riwayat');
    const btnRefresh = document.getElementById('btn-refresh');

    const formatTanggal = (iso) => {
        if (!iso) return '-';
        const [y, m, d] = iso.split('-');
        return `${d}/${m}/${y}`;
    };

    const formatRupiah = (angka) => 'Rp' + Number(angka || 0).toLocaleString('id-ID');

    const badgeClass = (status) => {
        if (status === 'dipinjam') return 'bg-warning text-dark';
        if (status === 'terlambat') return 'bg-danger';
        return 'bg-success';
    };

    const renderRiwayat = (items) => {
        tbody.innerHTML = '';

        if (!items || items.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.className = 'text-center text-muted py-3';
            td.textContent = 'Belum ada riwayat peminjaman.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        items.forEach((item) => {
            const tr = document.createElement('tr');

            const tdKode = document.createElement('td');
            tdKode.className = 'fw-semibold';
            tdKode.textContent = item.kode_peminjaman;

            const tdJudul = document.createElement('td');
            const ul = document.createElement('ul');
            ul.className = 'mb-0 ps-3';
            (item.detail || []).forEach((d) => {
                const li = document.createElement('li');
                li.textContent = `${d.judul ?? '-'} (${d.jumlah})`;
                ul.appendChild(li);
            });
            tdJudul.appendChild(ul);

            const tdPinjam = document.createElement('td');
            tdPinjam.textContent = formatTanggal(item.tanggal_pinjam);

            const tdTempo = document.createElement('td');
            tdTempo.textContent = formatTanggal(item.tanggal_jatuh_tempo);

            const tdDenda = document.createElement('td');
            tdDenda.textContent = formatRupiah(item.total_denda);

            const tdStatus = document.createElement('td');
            const span = document.createElement('span');
            span.className = `badge ${badgeClass(item.status)} text-uppercase`;
            span.textContent = item.status;
            tdStatus.appendChild(span);

            tr.append(tdKode, tdJudul, tdPinjam, tdTempo, tdDenda, tdStatus);
            tbody.appendChild(tr);
        });
    };

    const muatData = async () => {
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

            const agt = json.data.anggota;
            document.getElementById('kode-anggota').textContent = agt.kode_anggota ? `(${agt.kode_anggota})` : '';
            document.getElementById('status-anggota').textContent = agt.status;
            document.getElementById('buku-aktif').textContent = `${agt.buku_aktif} / ${agt.maks_buku}`;

            renderRiwayat(json.data.peminjaman_terbaru);
        } catch (err) {
            errorMsgEl.textContent = err.message || 'Terjadi gangguan jaringan saat menghubungi API.';
            errorEl.classList.remove('d-none');
            tbody.innerHTML = '';
        } finally {
            loadingEl.classList.add('d-none');
            btnRefresh.disabled = false;
        }
    };

    btnRefresh.addEventListener('click', muatData);
    muatData();
});
</script>
@endpush