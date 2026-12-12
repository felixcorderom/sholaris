<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;

class FinalGradeReport
{
    /** @param  int|null  $studentId  only this student's row (e.g. for the low-grade alert) */
    public function build(Subject $subject, Semester $semester, ?int $studentId = null): array
    {
        $context = [
            'school_id' => $subject->school_id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
        ];

        $rubrics = EvaluationRubric::where('subject_id', $subject->id)
            ->where('semester_id', $semester->id)
            ->where('course_id', $subject->course_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'percentage']);

        $students = Student::where('school_id', $subject->school_id)
            ->where('course_id', $subject->course_id)
            ->when($studentId, fn ($query) => $query->whereKey($studentId))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get(['id', 'first_name', 'last_name']);

        $grades = Grade::where($context)
            ->whereIn('rubric_id', $rubrics->modelKeys())
            ->whereIn('student_id', $students->modelKeys())
            ->get(['student_id', 'rubric_id', 'grade'])
            ->groupBy('student_id')
            ->map(fn ($grades) => $grades->pluck('grade', 'rubric_id'));

        $assessments = Assessment::where($context)
            ->where('course_id', $subject->course_id)
            ->where('teacher_id', $subject->teacher_id)
            ->whereIn('rubric_id', $rubrics->modelKeys())
            ->get(['id', 'rubric_id', 'max_points', 'weight_percentage']);

        $assessmentsByRubric = $assessments->groupBy('rubric_id');
        $scoredAssessments = AssessmentScore::whereIn('assessment_id', $assessments->modelKeys())
            ->whereIn('student_id', $students->modelKeys())
            ->whereNotNull('points')
            ->get(['assessment_id', 'student_id', 'points'])
            ->groupBy('student_id')
            ->map(fn ($scores) => $scores->pluck('points', 'assessment_id'));

        $totalWeight = round($rubrics->sum('percentage'), 2);
        $warnings = [];

        if ($rubrics->isEmpty()) {
            $warnings[] = 'No hay componentes de calificación activos para este semestre.';
        } elseif ($totalWeight !== 100.0) {
            $warnings[] = "Los componentes activos suman {$totalWeight} %. Deben sumar 100 % para calcular la nota final.";
        }

        $directWeights = [];
        foreach ($rubrics as $rubric) {
            $evaluations = $assessmentsByRubric->get($rubric->id);
            if ($evaluations === null) {
                continue;
            }

            $weight = round($evaluations->sum('weight_percentage'), 2);
            $maximum = (float) $rubric->percentage;
            if ($weight === 100.0) {
                continue;
            }

            if ($weight === $maximum) {
                $directWeights[$rubric->id] = true;
            } else {
                $warnings[] = "Las evaluaciones de {$rubric->name} suman {$weight} % dentro del componente. Deben sumar {$maximum} % si aportan directamente a la nota final, o 100 % si son pesos internos.";
            }
        }

        $rows = [];

        foreach ($students as $student) {
            $components = [];
            $pending = [];
            $total = 0.0;
            $studentGrades = $grades->get($student->id);
            $studentScores = $scoredAssessments->get($student->id);

            foreach ($rubrics as $rubric) {
                $grade = $studentGrades?->get($rubric->id);
                $maximum = (float) $rubric->percentage;
                $contribution = $grade === null ? null : $rubric->contributionForGrade((float) $grade);
                $evaluations = $assessmentsByRubric->get($rubric->id, []);
                $usesDirectWeights = isset($directWeights[$rubric->id]);
                $scoredCount = 0;
                $directContribution = 0.0;

                foreach ($evaluations as $assessment) {
                    $points = $studentScores?->get($assessment->id);
                    if ($points === null) {
                        continue;
                    }

                    $scoredCount++;
                    if ($usesDirectWeights) {
                        $directContribution += AssessmentGrading::contribution(
                            AssessmentGrading::grade((float) $points, (float) $assessment->max_points),
                            (float) $assessment->weight_percentage,
                        );
                    }
                }

                if ($usesDirectWeights && $scoredCount > 0) {
                    $contribution = min($maximum, $directContribution);
                }

                $contribution = $contribution === null ? null : round($contribution, 2);
                $complete = $contribution !== null && $scoredCount === count($evaluations);
                if (! $complete) {
                    $pending[] = $rubric->name;
                }

                $total += $contribution ?? 0.0;
                $components[$rubric->id] = [
                    'contribution' => $contribution,
                    'complete' => $complete,
                ];
            }

            $final = $warnings === [] && $pending === [] ? round($total, 2) : null;
            $rows[] = [
                'id' => $student->id,
                'name' => $student->full_name,
                'components' => $components,
                'final' => $final,
                'status' => match (true) {
                    $pending !== [] => 'Pendiente: '.implode(', ', $pending),
                    $warnings !== [] => 'Revisar componentes',
                    default => 'Completa',
                },
            ];
        }

        return [
            'subject' => $subject->name,
            'course' => $subject->course->name,
            'semester' => $semester->name,
            'year' => $semester->academicYear?->name ?? $semester->start_date?->format('Y'),
            'rubrics' => $rubrics,
            'attendance' => $rubrics->firstWhere('name', EvaluationRubric::ATTENDANCE_NAME),
            'rows' => $rows,
            'warnings' => $warnings,
        ];
    }
}
