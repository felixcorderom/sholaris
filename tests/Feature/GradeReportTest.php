<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\GradeReport;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Course;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GradeReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_teacher_can_download_the_weighted_report_with_pending_and_zero_grades(): void
    {
        [$teacher, $subject, $semester] = $this->createContext();
        $context = [
            'school_id' => $subject->school_id,
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
        ];
        $complete = Student::factory()->create([
            'school_id' => $subject->school_id,
            'course_id' => $subject->course_id,
            'first_name' => '=1+1',
            'last_name' => 'Completa',
        ]);
        $partial = Student::factory()->create([
            'school_id' => $subject->school_id,
            'course_id' => $subject->course_id,
            'first_name' => 'Ana',
            'last_name' => 'Pendiente',
        ]);

        $rubrics = collect([
            ['Proyectos', 15, 15],
            ['Trabajo Cotidiano', 25, 100],
            ['Asistencia', 5, 0],
            ['Tareas', 10, 99.95],
            ['Pruebas', 45, 74.99],
        ])->map(function (array $component, int $order) use ($context, $subject, $complete, $partial): EvaluationRubric {
            [$name, $weight, $grade] = $component;
            $rubric = EvaluationRubric::create([
                'course_id' => $subject->course_id,
                'subject_id' => $subject->id,
                'semester_id' => $context['semester_id'],
                'name' => $name,
                'percentage' => $weight,
                'sort_order' => $order,
            ]);

            $gradeContext = $context + ['rubric_id' => $rubric->id, 'grade_date' => '2026-05-29'];
            Grade::create($gradeContext + ['student_id' => $complete->id, 'grade' => $grade]);
            if ($name !== 'Asistencia') {
                Grade::create($gradeContext + ['student_id' => $partial->id, 'grade' => $name === 'Pruebas' ? 37.5 : $grade]);
            }

            return $rubric;
        });

        EvaluationRubric::create([
            'course_id' => $subject->course_id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'name' => 'Componente archivado',
            'percentage' => 10,
            'is_active' => false,
        ]);

        foreach ([5 => 30, 10 => 45] as $weight => $partialPoints) {
            $projectStage = Assessment::create($context + [
                'course_id' => $subject->course_id,
                'rubric_id' => $rubrics->first()->id,
                'name' => "Etapa de {$weight} %",
                'max_points' => 50,
                'weight_percentage' => $weight,
            ]);
            AssessmentScore::create(['assessment_id' => $projectStage->id, 'student_id' => $complete->id, 'points' => 50]);
            AssessmentScore::create(['assessment_id' => $projectStage->id, 'student_id' => $partial->id, 'points' => $partialPoints]);
        }

        foreach (['Primera', 'Segunda'] as $name) {
            $assessment = Assessment::create($context + [
                'course_id' => $subject->course_id,
                'rubric_id' => $rubrics->last()->id,
                'name' => $name,
                'max_points' => 100,
                'weight_percentage' => 50,
            ]);
            AssessmentScore::create([
                'assessment_id' => $assessment->id,
                'student_id' => $complete->id,
                'points' => $name === 'Primera' ? 75 : 74.98,
            ]);
            if ($name === 'Primera') {
                AssessmentScore::create(['assessment_id' => $assessment->id, 'student_id' => $partial->id, 'points' => 75]);
            }
        }

        $this->actingAs($teacher)
            ->get(GradeReport::getUrl(panel: 'teacher'))
            ->assertOk()
            ->assertSee('Reporte de calificaciones');

        $page = Livewire::test(GradeReport::class)
            ->set('subjectId', $subject->id)
            ->assertSee('15,00 %')
            ->assertSee('25,00 %')
            ->assertSee('10,00 %')
            ->assertSee('33,75 %')
            ->assertSee('83,75')
            ->assertDontSee('100,00')
            ->assertSee('Pendiente: Asistencia, Pruebas')
            ->assertSee('Parcial')
            ->assertDontSee('Componente archivado');

        $filename = 'calificaciones-matematicas-decimo-1-i-semestre-2026';
        $page->call('downloadPdf')->assertFileDownloaded($filename.'.pdf');
        $this->assertStringStartsWith('%PDF-', base64_decode($page->effects['download']['content']));

        $page->call('downloadExcel')->assertFileDownloaded($filename.'.xlsx');
        $file = tempnam(sys_get_temp_dir(), 'scholaris-grades-');

        try {
            file_put_contents($file, base64_decode($page->effects['download']['content']));
            $sheet = IOFactory::createReader('Xlsx')->load($file)->getActiveSheet();
            $this->assertSame('Proyectos (máx. 15 %)', $sheet->getCell('B7')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A8')->getDataType());
            $this->assertSame('=1+1 Completa', $sheet->getCell('A8')->getValue());
            $this->assertEquals(15, $sheet->getCell('B8')->getValue());
            $this->assertSame('15.00 %', $sheet->getCell('B8')->getFormattedValue());
            $this->assertEquals(12, $sheet->getCell('B9')->getValue());
            $this->assertEquals(25, $sheet->getCell('C8')->getValue());
            $this->assertSame('Asistencia (máx. 5 %)', $sheet->getCell('D7')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('D8')->getDataType());
            $this->assertEquals(0, $sheet->getCell('D8')->getValue());
            $this->assertNull($sheet->getCell('D9')->getValue());
            $this->assertSame('Tareas (máx. 10 %)', $sheet->getCell('E7')->getValue());
            $this->assertEquals(10, $sheet->getCell('E8')->getValue());
            $this->assertEquals(33.75, $sheet->getCell('F8')->getValue());
            $this->assertSame('Nota final', $sheet->getCell('G7')->getValue());
            $this->assertEquals(83.75, $sheet->getCell('G8')->getValue());
            $this->assertNull($sheet->getCell('G9')->getValue());
            $this->assertSame('Pendiente: Asistencia, Pruebas', $sheet->getCell('H9')->getValue());
        } finally {
            unlink($file);
        }

        $assessment->update(['weight_percentage' => 40]);
        $page->set('semesterId', $semester->id)
            ->assertSee('Las evaluaciones de Pruebas suman 90 % dentro del componente.')
            ->assertSee('Revisar componentes')
            ->assertDontSee('83,75');
    }

    public function test_the_teacher_cannot_select_another_teachers_subject_or_another_schools_semester(): void
    {
        [$teacher, $subject] = $this->createContext();
        $colleague = User::factory()->create(['school_id' => $subject->school_id]);
        $colleague->assignRole('teacher');
        $otherSubject = Subject::create([
            'school_id' => $subject->school_id,
            'course_id' => $subject->course_id,
            'teacher_id' => $colleague->id,
            'name' => 'Materia de otro docente',
        ]);
        [, , $otherSemester] = $this->createContext();

        $this->actingAs($teacher);

        Livewire::test(GradeReport::class)
            ->assertDontSee('Materia de otro docente')
            ->set('subjectId', $otherSubject->id)
            ->assertForbidden();

        Livewire::test(GradeReport::class)
            ->set('subjectId', $subject->id)
            ->set('semesterId', $otherSemester->id)
            ->assertForbidden();
    }

    public function test_the_teacher_can_enter_the_full_attendance_contribution_manually(): void
    {
        [$teacher, $subject, $semester] = $this->createContext();
        $student = Student::factory()->create([
            'school_id' => $subject->school_id,
            'course_id' => $subject->course_id,
        ]);
        $rubricContext = [
            'course_id' => $subject->course_id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
        ];
        $attendance = EvaluationRubric::create($rubricContext + ['name' => EvaluationRubric::ATTENDANCE_NAME, 'percentage' => 5]);
        $work = EvaluationRubric::create($rubricContext + ['name' => 'Trabajo Cotidiano', 'percentage' => 95]);
        $gradeContext = [
            'school_id' => $subject->school_id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
        ];
        Grade::create($gradeContext + ['rubric_id' => $work->id, 'grade' => 90, 'grade_date' => '2026-05-29']);

        $this->actingAs($teacher);

        $arguments = ['subjectId' => $subject->id, 'semesterId' => $semester->id, 'studentId' => $student->id];
        $page = Livewire::test(GradeReport::class)
            ->set('subjectId', $subject->id)
            ->assertSee('Pendiente: Asistencia')
            ->mountAction('registerAttendance', $arguments)
            ->assertSee('de 5 puntos')
            ->setActionData(['points' => 5.01])
            ->callMountedAction()
            ->assertHasActionErrors(['points' => 'max'])
            ->setActionData(['points' => 5])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSee('5,00 %')
            ->assertDontSee('100,00')
            ->assertSee('90,50');

        $this->assertDatabaseHas('grades', $gradeContext + ['rubric_id' => $attendance->id, 'grade' => 100]);

        $printable = view('pdf.grade-report', [
            'report' => $page->instance()->report(),
            'school' => ['name' => 'Centro Educativo', 'logo_absolute_path' => ''],
            'teacher' => $teacher->name,
        ])->render();
        $this->assertStringContainsString('5,00 %', $printable);
        $this->assertStringNotContainsString('100,00', $printable);

        $page->mountAction('registerAttendance', $arguments)
            ->assertActionDataSet(['points' => 5])
            ->setActionData(['points' => 2.5])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSee('2,50 %')
            ->assertSee('88,00');

        $this->assertDatabaseHas('grades', $gradeContext + ['rubric_id' => $attendance->id, 'grade' => 50]);
        $this->assertDatabaseCount('grades', 2);

        Livewire::test(GradeReport::class)
            ->set('subjectId', $subject->id)
            ->call('mountAction', 'registerAttendance', array_replace($arguments, ['studentId' => $student->id + 1]))
            ->assertForbidden();
    }

    private function createContext(): array
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);
        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');
        $course = Course::factory()->create(['school_id' => $school->id, 'grade' => 'Décimo', 'number' => 1]);
        $subject = Subject::create([
            'school_id' => $school->id,
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'name' => 'Matemáticas',
        ]);
        $year = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026',
            'start_date' => '2026-02-01', 'end_date' => '2026-12-01', 'is_active' => true,
        ]);
        $semester = Semester::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'name' => 'I Semestre', 'start_date' => '2026-02-01', 'end_date' => '2026-06-01', 'is_active' => true,
        ]);

        return [$teacher, $subject, $semester];
    }
}
