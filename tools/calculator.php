<?php

function calculate(array $arguments): array
{
    $a = $arguments['a'] ?? null;
    $b = $arguments['b'] ?? null;
    $operation = $arguments['operation'] ?? null;

    if (!is_numeric($a) || !is_numeric($b)) {
        throw new InvalidArgumentException(
            'Both a and b must be numeric.'
        );
    }

    $a = (float) $a;
    $b = (float) $b;

    if (!is_finite($a) || !is_finite($b)) {
        throw new InvalidArgumentException(
            'Numbers must be finite.'
        );
    }

    switch ($operation) {
        case 'add':
            $result = $a + $b;
            break;

        case 'subtract':
            $result = $a - $b;
            break;

        case 'multiply':
            $result = $a * $b;
            break;

        case 'divide':
            if ($b == 0.0) {
                throw new InvalidArgumentException(
                    'Division by zero is not allowed.'
                );
            }

            $result = $a / $b;
            break;

        default:
            throw new InvalidArgumentException(
                'Unsupported operation.'
            );
    }

    return [
        'a' => $a,
        'b' => $b,
        'operation' => $operation,
        'result' => $result,
    ];
}
