<?php

return [
    /*
     * Fitur sementara untuk migrasi data lama:
     * - owner dapat mengisi tanggal transaksi saat checkout POS
     * - owner dapat mengubah tanggal transaksi yang sudah tercatat
     * Setelah data historis selesai diinput, ubah BACKDATE_ENABLED=false.
     */
    'backdate_enabled' => (bool) env('BACKDATE_ENABLED', false),
];
