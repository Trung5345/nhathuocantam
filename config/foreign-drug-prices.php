<?php

$usPrice = static fn (float $amount, int $tablets, string $source, string $basis = 'Giá tham khảo tại Mỹ'): array => [
    'amount' => $amount,
    'currency' => 'USD',
    'tablets' => $tablets,
    'basis' => $basis,
    'source' => 'https://www.drugs.com/price-guide/'.$source,
];

return [
    'checked_on' => '17/12/2026',
    'products' => [
        ...array_fill_keys([
            'FDA-43068-701', 'FDA-43068-702', 'FDA-43068-704',
            'FDA-43068-706', 'FDA-43068-710', 'FDA-43068-712',
        ], $usPrice(3695.89, 60, 'bysanti')),
        'FDA-43068-911' => $usPrice(3695.89, 60, 'bysanti', 'Giá tham khảo bản thương mại tại Mỹ'),
        'FDA-59630-711' => [
            'amount' => 7090,
            'currency' => 'JPY',
            'tablets' => 1,
            'basis' => 'Giá tham khảo tại Nhật Bản',
            'source' => 'https://www.shionogi.com/global/en/news/2026/03/20260323_1.html',
        ],
        'FDA-73190-078' => $usPrice(43.22, 90, 'hydrochlorothiazide-olmesartan', 'Giá thuốc generic cùng hàm lượng tại Mỹ'),
        'FDA-73190-079' => $usPrice(55.42, 90, 'hydrochlorothiazide-olmesartan', 'Giá thuốc generic cùng hàm lượng tại Mỹ'),
        'FDA-73190-080' => $usPrice(54.07, 90, 'hydrochlorothiazide-olmesartan', 'Giá thuốc generic cùng hàm lượng tại Mỹ'),
        'FDA-58151-060' => $usPrice(544.83, 30, 'caduet'),
        'FDA-58151-061' => $usPrice(742.40, 30, 'caduet'),
        'FDA-58151-064' => $usPrice(544.83, 30, 'caduet'),
        'FDA-58151-075' => $usPrice(597.86, 100, 'cardura'),
        'FDA-58151-077' => $usPrice(658.06, 100, 'cardura'),
        'FDA-58151-402' => $usPrice(5717.58, 90, 'revatio'),
        'FDA-82111-201' => $usPrice(169.54, 30, 'zubsolv'),
        'FDA-82111-202' => $usPrice(169.54, 30, 'zubsolv'),
        'FDA-82111-203' => $usPrice(331.41, 30, 'zubsolv'),
        'FDA-82111-204' => $usPrice(331.41, 30, 'zubsolv'),
        'FDA-82111-205' => $usPrice(493.17, 30, 'zubsolv'),
        'FDA-82111-206' => $usPrice(654.92, 30, 'zubsolv'),
        'FDA-87628-101' => $usPrice(655.31, 2, 'varubi'),
    ],
];
