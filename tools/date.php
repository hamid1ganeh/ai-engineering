
<?php

function getCurrentDate(): array
{
    $timezone = new DateTimeZone('Asia/Tehran');

    $now = new DateTimeImmutable('now', $timezone);

    return [
        'date' => $now->format('Y-m-d'),
        'time' => $now->format('H:i:s'),
        'timezone' => 'Asia/Tehran',
        'day' => $now->format('l'),
    ];
}
