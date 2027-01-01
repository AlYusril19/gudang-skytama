{{-- v1.16.5: popup reset password di Daftar Akun, khusus superadmin. Password sementara hanya tampil sekali di sini. --}}
<div class="modal fade" id="modalReset" tabindex="-1" aria-labelledby="judulReset" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="judulReset">Reset password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3"><strong data-reset-nama></strong><br><span class="text-muted" data-reset-email></span></p>
                <div data-reset-tanya>
                    <p>Password lama tidak berlaku lagi di web Gudang, Teknisi, dan Billing. Sistem membuatkan password sementara untuk Anda berikan ke pemilik akun.</p>
                    <p class="mb-0">Akun ini harus login ulang di semua perangkat.</p>
                </div>
                <div data-reset-hasil hidden>
                    <label class="form-label" for="passwordSementara">Password sementara</label>
                    <div class="input-group mb-2">
                        <input type="text" class="form-control font-monospace fs-5" id="passwordSementara" readonly>
                        <button type="button" class="btn btn-primary" data-reset-salin><i class="bx bx-copy me-1"></i> <span>Salin</span></button>
                    </div>
                    <p class="mb-0 text-muted">Salin sekarang, karena tidak bisa ditampilkan lagi setelah popup ini ditutup. Saat login ke web gudang, pemilik akun diminta membuat password sendiri.</p>
                </div>
                {{-- bukan .alert: layout menghapus semua .alert setelah beberapa detik --}}
                <p class="text-danger mt-3 mb-0" role="alert" data-reset-galat hidden></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" data-reset-tutup>Batal</button>
                <button type="button" class="btn btn-danger" data-reset-ya>Reset password</button>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalReset');
    const el = (nama) => modal.querySelector('[data-reset-' + nama + ']');
    const kolom = document.getElementById('passwordSementara');
    let url = '', selesai = false;

    const galat = (pesan) => { el('galat').textContent = pesan || ''; el('galat').hidden = !pesan; };

    document.addEventListener('click', function (e) {
        const tombol = e.target.closest('[data-reset-url]');
        if (!tombol) return;
        url = tombol.dataset.resetUrl;
        selesai = false;
        el('nama').textContent = tombol.dataset.nama;
        el('email').textContent = tombol.dataset.email;
        el('tanya').hidden = false;
        el('hasil').hidden = true;
        el('ya').hidden = false;
        el('ya').disabled = false;
        el('tutup').textContent = 'Batal';
        galat('');
        bootstrap.Modal.getOrCreateInstance(modal).show();
    });

    el('ya').addEventListener('click', async function () {
        this.disabled = true;
        galat('');
        try {
            const r = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } });
            const isi = await r.json().catch(() => ({}));
            if (!r.ok || !isi.password) throw new Error(r.status === 422 ? isi.message : 'Password belum direset. Muat ulang halaman lalu coba lagi.');
            selesai = true;
            kolom.value = isi.password;
            el('tanya').hidden = true;
            el('hasil').hidden = false;
            this.hidden = true;
            el('tutup').textContent = 'Selesai';
            kolom.focus();
            kolom.select();
        } catch (err) {
            galat(err instanceof TypeError ? 'Tidak terhubung ke server. Muat ulang halaman untuk memastikan statusnya.' : err.message);
            this.disabled = false;
        }
    });

    el('salin').addEventListener('click', async function () {
        const label = this.querySelector('span');
        kolom.select();
        let ok = false;
        // navigator.clipboard hanya ada di https/localhost; execCommand untuk akses lewat IP lokal
        try { await navigator.clipboard.writeText(kolom.value); ok = true; } catch (e) { ok = document.execCommand('copy'); }
        label.textContent = ok ? 'Tersalin' : 'Tekan Ctrl+C';
        setTimeout(() => { label.textContent = 'Salin'; }, 2500);
    });

    modal.addEventListener('hidden.bs.modal', function () {
        kolom.value = '';
        if (selesai) location.reload(); // tampilkan label "Password sementara"
    });
});
</script>
