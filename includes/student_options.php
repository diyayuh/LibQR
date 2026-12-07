<?php

const STUDENT_COURSE_ABBREVIATIONS = [
    'Bachelor of Arts in English Language Studies' => 'BAELS',
    'Bachelor of Elementary Education' => 'BEEd',
    'Bachelor of Physical Education' => 'BPEd',
    'Bachelor of Science in Agribusiness' => 'BSAgribusiness',
    'Bachelor of Science in Civil Engineering' => 'BSCE',
    'Bachelor of Science in Industrial Engineering' => 'BSIE',
    'Bachelor of Science in Information Technology' => 'BSIT',
    'Bachelor of Science in Mechanical Engineering' => 'BSME',
    'Bachelor of Secondary Education - Mathematics' => 'BSEd-Math',
    'Bachelor of Secondary Education - Science' => 'BSEd-Science',
    'Bachelor of Secondary Education - English' => 'BSEd-English',
];

define('STUDENT_COURSES', array_keys(STUDENT_COURSE_ABBREVIATIONS));

const STUDENT_YEARS = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];

function studentCourseName(string $course): string
{
    $courseKey = static function (string $value): string {
        $value = strtr(strtolower($value), [
            'bachelor of science in' => 'bs',
            'bachelor of arts in' => 'ba',
            'bachelor of secondary education' => 'bsed',
        ]);
        return preg_replace('/[^a-z0-9]/', '', $value);
    };
    $key = $courseKey($course);
    foreach (STUDENT_COURSE_ABBREVIATIONS as $name => $abbreviation) {
        if ($key === $courseKey($name) || $key === $courseKey($abbreviation)) {
            return $name;
        }
    }
    return $course;
}
