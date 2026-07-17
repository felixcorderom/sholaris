<div class="fixed inset-0 flex items-center justify-center p-4"
    style="background-color: #262626; background-image: linear-gradient(to right, #262626, #308C58);">
    <div class="w-full max-w-md relative z-10">

        <!-- Headers -->
        <div class="text-center mb-8">
            <img src="{{ asset('images/Logo.png') }}" alt="Scholaris Logo" class="mx-auto h-32 mb-4 drop-shadow-sm">
            <h2 class="text-white text-lg font-medium">Sistema de Control Escolar</h2>
        </div>

        <!-- Tarjeta Central -->
        <div class="bg-[#F2F2F2] rounded border border-gray-200 shadow-2xl p-8 sm:p-10 relative">

            <div class="mb-4">
                <p class="text-gray-700 text-sm font-semibold uppercase tracking-wide">
                    HAS INGRESADO COMO {{ strtoupper($user->name ?? 'Usuario') }}
                </p>
            </div>

            <h3 class="text-2xl font-bold text-center text-gray-800 mb-6 border-b pb-4">
                Seleccionar Centro Educativo
            </h3>

            <div class="mt-6" wire:ignore>
                <select id="schoolSelect" class="w-full">
                    <option value="" disabled selected>Seleccione...</option>
                    @foreach($schools as $school)
                        <option value="{{ $school->id }}">{{ strtoupper($school->name) }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Footer Informativo -->
            <div class="mt-10 pt-6 border-t border-gray-100 text-center space-y-4">
                <p class="text-[11px] text-gray-800 pt-2">
                    &copy; {{ date('Y') }} IT Mountain Consulting
                </p>
            </div>
        </div>

    </div>

    <!-- Scripts for Select2 -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#schoolSelect').select2({
                placeholder: "Seleccione...",
                allowClear: false,
                width: '100%'
            });

            $('#schoolSelect').on('change', function (e) {
                var data = $('#schoolSelect').select2("val");
                @this.set('school_id', data);
            });
        });
    </script>
</div>