<?php

/*
| Corrections to the kusaasira/uganda-geo data (T-23, D-13, D-14), applied by
| `php artisan apx:locations:reconcile` (also run by DatabaseSeeder).
|
| regions: Uganda's four statistical regions (UBOS). West Nile and Karamoja
|   are in Northern. Verify against the latest UBOS list when it changes.
| retired_counties: package ids of counties the package lists twice: once
|   under the new district and once, stale, under the district it was carved
|   from. The stale copy and its sub-counties, parishes and villages are
|   removed; anything linked to them is relinked to the same-named unit in
|   the new district. The seeder never re-imports them.
| new_districts: districts the package does not have yet. Created, then the
|   named counties move to them from the parent district (D-13).
*/

return [
    'regions' => [
        'central' => ['Buikwe', 'Bukomansimbi', 'Butambala', 'Buvuma', 'Gomba', 'Kalangala', 'Kalungu', 'Kampala', 'Kasanda', 'Kayunga',
            'Kiboga', 'Kyankwanzi', 'Kyotera', 'Luweero', 'Lwengo', 'Lyantonde', 'Masaka', 'Mityana', 'Mpigi', 'Mubende', 'Mukono',
            'Nakaseke', 'Nakasongola', 'Rakai', 'Ssembabule', 'Wakiso'],
        'eastern' => ['Amuria', 'Budaka', 'Bududa', 'Bugiri', 'Bugweri', 'Bukedea', 'Bukwo', 'Bulambuli', 'Busia', 'Butaleja', 'Butebo',
            'Buyende', 'Iganga', 'Jinja', 'Kaberamaido', 'Kalaki', 'Kaliro', 'Kamuli', 'Kapchorwa', 'Kapelebyong', 'Katakwi', 'Kibuku',
            'Kumi', 'Kween', 'Luuka', 'Manafwa', 'Mayuge', 'Mbale', 'Namayingo', 'Namisindwa', 'Namutumba', 'Ngora', 'Pallisa', 'Serere',
            'Sironko', 'Soroti', 'Tororo'],
        'northern' => ['Abim', 'Adjumani', 'Agago', 'Alebtong', 'Amolatar', 'Amudat', 'Amuru', 'Apac', 'Arua', 'Dokolo', 'Gulu', 'Kaabong',
            'Karenga', 'Kitgum', 'Koboko', 'Kole', 'Kotido', 'Kwania', 'Lamwo', 'Lira', 'Madi-Okollo', 'Maracha', 'Moroto', 'Moyo',
            'Nabilatuk', 'Nakapiripirit', 'Napak', 'Nebbi', 'Nwoya', 'Obongi', 'Omoro', 'Otuke', 'Oyam', 'Pader', 'Pakwach', 'Terego',
            'Yumbe', 'Zombo'],
        'western' => ['Buhweju', 'Buliisa', 'Bundibugyo', 'Bunyangabu', 'Bushenyi', 'Hoima', 'Ibanda', 'Isingiro', 'Kabale', 'Kabarole',
            'Kagadi', 'Kakumiro', 'Kamwenge', 'Kanungu', 'Kasese', 'Kazo', 'Kibaale', 'Kikuube', 'Kiruhura', 'Kiryandongo', 'Kisoro',
            'Kitagwenda', 'Kyegegwa', 'Kyenjojo', 'Masindi', 'Mbarara', 'Mitooma', 'Ntoroko', 'Ntungamo', 'Rubanda', 'Rubirizi',
            'Rukiga', 'Rukungiri', 'Rwampara', 'Sheema'],
    ],

    // Stale copy (package id) => the district the county now belongs to.
    'retired_counties' => [
        225 => 'Karenga',      // Dodoth West County, listed under Kaabong
        208 => 'Kalaki',       // Kalaki County, under Kaberamaido
        229 => 'Kazo',         // Kazo County, under Kiruhura
        181 => 'Kitagwenda',   // Kitagwenda County, under Kamwenge
        8 => 'Madi-Okollo',    // Lower Madi County, under Arua
        4 => 'Madi-Okollo',    // Upper Madi County, under Arua
        128 => 'Rwampara',     // Rwampara County, under Mbarara
    ],

    'new_districts' => [
        ['name' => 'Terego', 'from' => 'Arua', 'counties' => ['Terego East County', 'Terego West County'], 'since' => '2020-07-01'],
    ],
];
