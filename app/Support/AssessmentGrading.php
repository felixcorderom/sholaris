<?php

namespace App\Support;

class AssessmentGrading
{
    public static function grade(float $points, float $maximum): float
    {
        return round($points / $maximum * 100, 2);
    }

    public static function contribution(float $grade, float $weight): float
    {
        return round($grade * ($weight / 100), 2);
    }
}
