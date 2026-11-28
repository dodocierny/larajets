<?php

declare(strict_types=1);

return [
    'array' => 'Must be a list.',
    'boolean' => 'Must be true or false.',
    'current_password' => 'The current password is wrong.',
    'distinct' => 'Has a duplicate value.',
    'email' => 'Must be a valid e-mail address.',
    'enum' => 'The selected value is not allowed.',
    'in' => 'The selected value is not allowed.',
    'integer' => 'Must be a whole number.',
    'max' => [
        'array' => 'Must not have more than :max items.',
        'numeric' => 'Must not be greater than :max.',
        'string' => 'Must not be longer than :max characters.',
    ],
    'min' => [
        'array' => 'Must have at least :min items.',
        'numeric' => 'Must be at least :min.',
        'string' => 'Must be at least :min characters long.',
    ],
    'numeric' => 'Must be a number.',
    'required' => 'This value is required.',
    'string' => 'Must be text.',
];
