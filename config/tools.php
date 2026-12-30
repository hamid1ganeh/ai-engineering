
<?php

require_once __DIR__ . '/../tools/date.php';
require_once __DIR__ . '/../tools/calculator.php';

return [
    'get_current_date' => [
        'description' => 'Returns the current date and time in Tehran.',
        'parameters' => [
            'type' => 'object',
            'properties' => new stdClass(),
        ],
        'handler' => static function (array $arguments): array {
            return getCurrentDate();
        },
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
