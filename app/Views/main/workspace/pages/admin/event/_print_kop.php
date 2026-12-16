<?php
$orgLine = ! empty($e['organizer_name']) ? (string) $e['organizer_name'] : 'Biro Pengadaan Barang dan Jasa';
?>
<div class="kop-instansi d-flex align-items-center gap-3">
    <img src="<?= base_url('assets/main/images/resources/logo-1.png') ?>" alt="Logo BEGAWI Pengadaan Biro PBJ Lampung" class="kop-logo">
    <div class="text-center flex-grow-1">
        <h6 class="text-uppercase fw-bold mb-0 text-muted" style="letter-spacing: 1px; font-size: 0.78rem;">Pemerintah Provinsi Lampung</h6>
        <h4 class="text-uppercase fw-bold mb-0" style="color: #082f5c; font-size: 1.05rem; letter-spacing: 0.4px;">Sekretariat Daerah</h4>
        <h5 class="text-uppercase fw-bold mb-1" style="color: #082f5c; font-size: 0.94rem;"><?= esc($orgLine) ?></h5>
        <p class="mb-0 text-muted" style="font-size: 0.71rem;">
            Jl. Wolter Monginsidi No. 69, Teluk Betung, Kota Bandar Lampung &middot; Portal BEGAWI Pengadaan &middot; lpse.lampungprov.go.id
        </p>
    </div>
</div>
