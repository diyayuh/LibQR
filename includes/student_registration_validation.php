<?php

function registrationTrimName(string $name): string
{
    return preg_replace('/\A[\p{Z}\s]+|[\p{Z}\s]+\z/u', '', $name) ?? $name;
}

function registrationSchoolId(string $id): string
{
    if (preg_match('/\A[0-9]{8}\z/', $id)) {
        return substr($id, 0, 2) . '-' . $id[2] . '-' . substr($id, 3);
    }

    return $id;
}

function registrationFieldErrors(array $values, bool $policyAgreement): array
{
    $errors = [];
    if (!preg_match('/\A[0-9]{2}-[0-9]-[0-9]{5}\z/', $values['school_id'])) {
        $errors['school_id'] = 'Enter all eight digits in the format XX-X-XXXXX.';
    }

    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $field => $label) {
        if ($values[$field] === '') {
            $errors[$field] = $label . ' is required.';
        } elseif (!preg_match("/\A(?=.{1,100}\z)\p{L}\p{M}*(?:(?: +|['’-])?\p{L}\p{M}*)*\z/u", $values[$field])) {
            $errors[$field] = $label . ' must use up to 100 characters: letters, spaces, hyphens, or apostrophes.';
        }
    }

    $emailPattern = <<<'REGEX'
~\A[A-Z0-9!#$%&'*+/=?^_`{|}\~-]+(?:\.[A-Z0-9!#$%&'*+/=?^_`{|}\~-]+)*@(?:[A-Z0-9](?:[A-Z0-9-]{0,61}[A-Z0-9])?\.)+[A-Z](?:[A-Z0-9-]{0,61}[A-Z0-9])\z~i
REGEX;
    $email = $values['email'];
    if (strlen($email) > 150 || strpos($email, '@') > 64 || !preg_match($emailPattern, $email)) {
        $errors['email'] = 'Enter a valid email address, such as name@example.com, without spaces.';
    }

    if (!in_array($values['course'], STUDENT_COURSES, true)) {
        $errors['course'] = 'Please select a valid course.';
    }
    if (!in_array($values['year_level'], STUDENT_YEARS, true)) {
        $errors['year_level'] = 'Please select a valid year level.';
    }
    if (!preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $values['username'])) {
        $errors['username'] = 'Enter 3–50 letters, numbers, dots, underscores, or hyphens.';
    }
    if (!$policyAgreement) {
        $errors['policy_agreement'] = 'Agree to the Terms of Use and acknowledge the Privacy Policy to continue.';
    }

    return $errors;
}

function registrationDuplicateErrors(PDO $pdo, string $schoolId, string $email, string $username): array
{
    $check = $pdo->prepare('SELECT
        EXISTS(SELECT 1 FROM students WHERE school_id IN (?, ?)) AS school_exists,
        EXISTS(SELECT 1 FROM students WHERE email = ?) AS email_exists,
        EXISTS(SELECT 1 FROM users WHERE username = ?) AS username_exists');
    $check->execute([$schoolId, str_replace('-', '', $schoolId), $email, $username]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    $errors = [];
    if ($existing['school_exists']) {
        $errors['school_id'] = 'This Student ID is already registered.';
    }
    if ($existing['email_exists']) {
        $errors['email'] = 'This email address is already registered.';
    }
    if ($existing['username_exists']) {
        $errors['username'] = 'This username is already taken.';
    }

    return $errors;
}
