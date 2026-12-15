
<?php

return [
    'booking' => [
        // Batas terakhir pasien boleh membatalkan atau menjadwal ulang.
        'change_cutoff_minutes' => (int) env('BOOKING_CHANGE_CUTOFF_MINUTES', 120),
    ],

    'blind_index_key' => env('BLIND_INDEX_KEY'),
];
