<?php

return [
    'title' => 'Backup Data',
    'description' => 'Cadangkan database dan file sesuai config/backup.php dengan spatie/laravel-backup. Proses berat dijalankan di antrian queue.',
    'scheduler' => 'sistem (terjadwal)',
    'someone' => 'pengguna',

    'actions' => [
        'refresh' => 'Muat Ulang',
        'cleanup' => 'Jalankan Cleanup',
        'cleanup_running' => 'Cleanup berjalan…',
        'backup' => 'Buat Backup',
        'backup_running' => 'Backup berjalan…',
        'backup_first' => 'Buat Backup Pertama',
        'download' => 'Unduh',
        'delete' => 'Hapus',
        'cancel' => 'Batal',
        'run' => 'Jalankan Backup',
        'delete_permanently' => 'Hapus Permanen',
    ],

    'stats' => [
        'total_backups' => 'Total Backup',
        'total_backups_hint' => 'file ZIP tersimpan',
        'healthy_disks' => 'Tujuan Sehat',
        'healthy_disks_ok' => 'semua tujuan sehat',
        'healthy_disks_problem' => 'ada tujuan bermasalah',
        'healthy_disks_none' => 'belum ada tujuan',
        'total_size' => 'Total Ukuran',
        'total_size_hint' => 'akumulasi semua tujuan',
        'newest' => 'Backup Terakhir',
        'newest_none' => 'belum ada backup',
    ],

    'banners' => [
        'backup_running' => 'Backup sedang berjalan',
        'backup_running_text' => 'Worker queue sedang memprosesnya. Halaman ini memperbarui status sendiri.',
        'cleanup_running' => 'Cleanup sedang berjalan',
        'cleanup_running_text' => 'Backup lama sedang dihapus sesuai strategi retensi.',
        'backup_failed' => 'Backup terakhir gagal',
        'backup_partial' => 'Backup terakhir gagal di sebagian tujuan',
        'cleanup_failed' => 'Cleanup terakhir gagal',
    ],

    'destinations' => [
        'heading' => 'Status Tujuan',
        'healthy' => 'Sehat',
        'unhealthy' => 'Bermasalah',
        'amount' => 'Jumlah',
        'size' => 'Ukuran',
        'newest' => 'Terakhir',
        'failed_checks' => 'Health check gagal',
        'connection_error' => 'Galat koneksi: :message',
    ],

    'activity' => [
        'backup' => 'Backup terakhir dijalankan',
        'cleanup' => 'Cleanup terakhir dijalankan',
        'by' => 'oleh :name',
        'finished' => 'Selesai :date',
    ],

    'table' => [
        'heading' => 'Riwayat Backup',
        'count' => ':count file, terbaru di atas',
        'file' => 'Nama File',
        'type' => 'Jenis',
        'disk' => 'Disk',
        'date' => 'Tanggal',
        'size' => 'Ukuran',
        'actions' => 'Aksi',
        'empty' => 'Belum ada backup tersimpan',
        'processing' => 'Memproses…',
    ],

    'types' => [
        'all' => 'File + Database',
        'only-db' => 'Database',
        'only-files' => 'File Saja',
        'other' => 'Lainnya',
    ],

    'run_modal' => [
        'heading' => 'Jalankan Backup',
        'text' => 'Backup dijalankan di antrian queue. Pastikan worker queue aktif.',
        'type' => 'Jenis Backup',
        'all' => 'File + Database (rekomendasi)',
        'all_description' => 'File sesuai config/backup.php dan dump database',
        'only-db' => 'Database saja',
        'only-db_description' => 'Hanya dump database. Cepat dan kecil.',
        'only-files' => 'File saja',
        'only-files_description' => 'Hanya file sesuai config/backup.php, tanpa database',
        'disk' => 'Disk Tujuan (opsional)',
        'all_disks' => 'Semua disk',
    ],

    'delete_modal' => [
        'heading' => 'Hapus Backup?',
        'text' => 'File backup dihapus permanen dari storage. Tindakan ini tidak bisa dibatalkan.',
        'file' => 'File yang akan dihapus',
    ],

    'toasts' => [
        'backup_busy' => 'Backup sedang berjalan, silakan tunggu hingga selesai.',
        'backup_queued' => 'Backup dijalankan',
        'backup_queued_text' => 'Backup :type sedang berjalan di background.',
        'cleanup_busy' => 'Cleanup sedang berjalan.',
        'cleanup_queued' => 'Cleanup dijalankan',
        'cleanup_queued_text' => 'Backup lama akan dihapus sesuai strategi retensi.',
        'deleted' => 'Backup dihapus.',
        'delete_failed' => 'Backup gagal dihapus.',
        'backup_failed' => 'Backup gagal. Penyebabnya tampil di halaman.',
        'cleanup_failed' => 'Cleanup gagal. Penyebabnya tampil di halaman.',
    ],

    'errors' => [
        'backup_failed' => 'Backup gagal.',
        'cleanup_failed' => 'Cleanup gagal.',
        'skipped_backup' => 'Dilewati: backup lain masih berjalan.',
        'skipped_cleanup' => 'Dilewati: cleanup lain masih berjalan.',
    ],
];
