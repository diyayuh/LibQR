<?php

function libraryPasswordError(string $password): string
{
    return match (true) {
        strlen($password) < 8 => 'Password must contain at least 8 characters.',
        !preg_match('/[A-Z]/', $password) => 'Password must contain at least one uppercase letter.',
        !preg_match('/[a-z]/', $password) => 'Password must contain at least one lowercase letter.',
        !preg_match('/[0-9]/', $password) => 'Password must contain at least one number.',
        !preg_match('/[^a-zA-Z0-9]/', $password) => 'Password must contain at least one special character.',
        default => '',
    };
}

