<?php

namespace MatchExpressions;

$value = 'foo';

match ($value) {
    'date' => 1, // TODO: 2023-12-14 match date
    'version' => 2, // TODO: <1.0.0 match version
    'issue' => 3, // TODO: https://github.com/staabm/phpstan-todo-by/issues/47 match issue
    'package' => 4, // TODO: php:7 match package
    'ticket' => 5, // TODO: APP-123 match ticket
    default => 6,
};
