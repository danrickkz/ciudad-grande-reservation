<?php
// Rates from the rates table (edited at /admin/rates), shaped [amenity => [day|night => [homeowner|non_member => pesos per hour],
// fee => [day|night => [homeowner|non_member => one-time reservation fee]]]].
// Amenities without a row are left out, which makes them "Coming soon" on the form and rejected by the API.
declare(strict_types=1);

function load_rates(mysqli $conn): array
{
    $rates = [];
    foreach ($conn->query('SELECT * FROM rates')->fetch_all(MYSQLI_ASSOC) as $r) {
        if (!isset(AMENITY_LABELS[$r['amenity']])) continue;
        $rates[$r['amenity']] = [
            'day'   => ['homeowner' => (int)$r['day_homeowner'], 'non_member' => (int)$r['day_non_member']],
            'night' => ['homeowner' => (int)$r['night_homeowner'], 'non_member' => (int)$r['night_non_member']],
            'fee'   => [
                'day'   => ['homeowner' => (int)$r['fee_day_homeowner'], 'non_member' => (int)$r['fee_day_non_member']],
                'night' => ['homeowner' => (int)$r['fee_night_homeowner'], 'non_member' => (int)$r['fee_night_non_member']],
            ],
        ];
    }
    return $rates;
}
