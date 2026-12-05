{{--
    Sum of the weights of the component's evaluations. Same rule as the final
    grade report (App\Support\FinalGradeReport): it must be 100 % (internal
    weights) or exactly the component's percentage (direct contribution).
--}}
@if (count($assessments) > 0)
    @php
        $weightTotal = $this->weightTotal;
        $componentPercentage = round((float) $rubricPercentage, 2);
        $weightsOk = $weightTotal === 100.0 || $weightTotal === $componentPercentage;
        $format = fn (float $value): string => rtrim(rtrim(number_format($value, 2), '0'), '.');
    @endphp

    <p role="status" @class([
        'mb-4 rounded-lg border px-3 py-2 text-sm',
        'border-gray-200 bg-gray-50 text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300' => $weightsOk,
        'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200' => ! $weightsOk,
    ])>
        Las evaluaciones suman <strong>{{ $format($weightTotal) }} %</strong>.
        @unless ($weightsOk)
            Deben sumar 100 % (pesos internos) o {{ $format($componentPercentage) }} % (aporte directo a la nota final);
            mientras tanto la nota final de este componente queda en revisión.
        @endunless
    </p>
@endif
