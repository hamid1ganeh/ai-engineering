
<?php

require_once __DIR__ . '/../tools/date.php';
require_once __DIR__ . '/../tools/calculator.php';

return [
    'get_current_date' => [
        'description' => 'Returns the current Gregorian date, Persian (Solar Hijri) date, weekday, and time in Tehran. Use the returned weekday and calendar date directly.',
        'parameters' => [
            'type' => 'object',
            'properties' => new stdClass(),
        ],
        'handler' => static function (array $arguments): array {
            return getCurrentDate();
        },
    ],

    'add_days_to_date' => [
        'description' => 'Use this for requests to add or subtract calendar days, including questions that ask for both today and a future date. Returns the start and end dates in Gregorian and Persian calendars with their weekdays. Use the returned values directly.',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'date' => [
                    'type' => 'string',
                    'description' => 'Use today for the current Tehran date, or provide a Gregorian date in YYYY-MM-DD format.',
                ],
                'days' => [
                    'type' => 'integer',
                    'description' => 'Number of calendar days to add, negative to subtract.',
                ],
            ],
            'required' => ['date', 'days'],
        ],
        'handler' => 'addDaysToDate',
    ],
    'calculate' => [
        'description' => 'Performs a basic arithmetic calculation.',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'a' => [
                    'type' => 'number',
                    'description' => 'The first number.',
                ],
                'b' => [
                    'type' => 'number',
                    'description' => 'The second number.',
                ],
                'operation' => [
                    'type' => 'string',
                    'enum' => [
                        'add',
                        'subtract',
                        'multiply',
                        'divide',
                    ],
                    'description' => 'The arithmetic operation.',
                ],
            ],
            'required' => ['a', 'b', 'operation'],
        ],
        'handler' => static function (array $arguments): array {
            return calculate($arguments);
        },
    ],
];
