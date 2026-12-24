{{-- Tanpa berkas skrip yang lengkap, menu dan filter terbuka sendiri. Halaman dimuat ulang, paling banyak tiga kali. --}}
<style>html.gagal-muat .fi-dropdown-panel { display: none !important; } #gagal-muat { position: fixed; inset: auto 16px 16px; z-index: 99; padding: 12px 16px; border-radius: 6px; background: #14262a; color: #fff; }#gagal-muat a { text-decoration: underline; }</style>
<script>
(() => {
    const kunci = 'gagal-muat', simpan = window.sessionStorage;
    let sudah = false;
    const gagal = (alamat) => {
        if (sudah || ! /\/(js\/filament|livewire[^/]*)\//.test(alamat ?? '')) return;
        sudah = true;
        document.documentElement.classList.add('gagal-muat');
        const kali = Number(simpan.getItem(kunci) ?? 0);
        if (kali < 3) {
            simpan.setItem(kunci, kali + 1);
            setTimeout(() => location.reload(), 500 * (kali + 1));
            return;
        }
        const tampil = () => {
            const p = document.createElement('p');
            p.id = 'gagal-muat';
            p.setAttribute('role', 'alert');
            p.innerHTML = 'Sebagian halaman gagal dimuat. Periksa sambungan internet, lalu <a href="">muat ulang</a>.';
            document.body.append(p);
            simpan.removeItem(kunci);
        };
        document.body ? tampil() : addEventListener('DOMContentLoaded', tampil);
    };
    // Berkas yang tidak sampai memberi tanda di elemennya. Berkas yang terpotong memberi SyntaxError.
    addEventListener('error', (e) => {
        if (e.target instanceof HTMLScriptElement) gagal(e.target.src);
        else if (e.error instanceof SyntaxError) gagal(e.filename);
    }, true);
    addEventListener('load', () => { if (! sudah) simpan.removeItem(kunci); });
})();
</script>
