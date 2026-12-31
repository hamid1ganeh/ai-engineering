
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
        'persian_date' => formatPersianDate($now),
    ];
}

function addDaysToDate(array $arguments): array
{
    $date = $arguments['date'] ?? null;
    $days = $arguments['days'] ?? null;

    if (!is_int($days) || abs($days) > 3652058) {
        throw new InvalidArgumentException('Days must be an integer within the supported date range.');
    }

    $timezone = new DateTimeZone('Asia/Tehran');

    if ($date === 'today') {
        $start = new DateTimeImmutable('today', $timezone);
    } else {
        if (!is_string($date) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)) {
            throw new InvalidArgumentException('Date must be today or a Gregorian date in YYYY-MM-DD format.');
        }

        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        if ($start === false || $start->format('Y-m-d') !== $date || $date < '0001-01-01') {
            throw new InvalidArgumentException('Date must be a valid Gregorian date.');
        }
    }

    $end = $start->modify(sprintf('%+d days', $days));
    if ((int) $end->format('Y') < 1 || (int) $end->format('Y') > 9999) {
        throw new InvalidArgumentException('The resulting year must be between 1 and 9999.');
    }

    return [
        'start_date' => $start->format('Y-m-d'),
        'start_day' => $start->format('l'),
        'start_persian_date' => formatPersianDate($start),
        'date' => $end->format('Y-m-d'),
        'day' => $end->format('l'),
        'persian_date' => formatPersianDate($end),
        'timezone' => $timezone->getName(),
    ];
}

function formatPersianDate(DateTimeImmutable $date): string
{
    $formatter = new IntlDateFormatter(
        'en_US@calendar=persian',
        IntlDateFormatter::NONE,
        IntlDateFormatter::NONE,
        $date->getTimezone(),
        IntlDateFormatter::TRADITIONAL,
        'yyyy-MM-dd'
    );

    $formatted = $formatter->format($date);
    if ($formatted === false) {
        throw new RuntimeException('Could not format the Persian date.');
    }

    return $formatted;
}
