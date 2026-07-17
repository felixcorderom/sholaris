<x-filament-panels::page>
@php
    $user     = auth()->user();
    $hour     = (int) now()->format('H');
    $greeting = $hour < 12 ? 'Buenos días' : ($hour < 18 ? 'Buenas tardes' : 'Buenas noches');
    $school   = $user->schools()->first() ?? $user->school;
@endphp

{{-- Welcome Banner --}}
<div style="
    background: linear-gradient(135deg, #020b14 0%, #0a1e30 35%, #0369a1 80%, #0ea5e9 100%);
    border-radius: 20px;
    padding: 2.25rem 2.5rem;
    margin-bottom: 1.75rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    overflow: hidden;
    position: relative;
    box-shadow: 0 20px 60px rgba(14,165,233,0.25), 0 4px 16px rgba(0,0,0,0.3);
">
    {{-- Grid overlay --}}
    <div style="position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,0.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,0.04) 1px,transparent 1px);background-size:32px 32px;pointer-events:none;"></div>

    {{-- Decorative circles --}}
    <div style="position:absolute;top:-50px;right:160px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,0.04);pointer-events:none;"></div>
    <div style="position:absolute;bottom:-80px;right:-40px;width:280px;height:280px;border-radius:50%;background:rgba(255,255,255,0.03);pointer-events:none;"></div>
    <div style="position:absolute;top:20px;right:80px;width:72px;height:72px;border-radius:50%;background:rgba(56,189,248,0.18);pointer-events:none;box-shadow:0 0 40px rgba(14,165,233,0.25);"></div>
    <div style="position:absolute;bottom:16px;left:45%;width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,0.06);pointer-events:none;"></div>

    <div style="position:relative;z-index:1;">
        <p style="color:rgba(255,255,255,0.6);font-size:0.875rem;font-weight:600;margin:0 0 5px;letter-spacing:0.03em;">
            {{ $greeting }}, docente
        </p>
        <h2 style="color:#ffffff;font-size:2.25rem;font-weight:900;margin:0 0 10px;letter-spacing:-0.04em;line-height:1.1;text-shadow:0 2px 20px rgba(0,0,0,0.3);">
            {{ $user->name }}
        </h2>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            @if($user->specialty)
                <span style="background:rgba(14,165,233,0.25);border:1px solid rgba(56,189,248,0.4);color:#7dd3fc;border-radius:999px;padding:4px 14px;font-size:0.75rem;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;">
                    {{ $user->specialty }}
                </span>
            @endif
            @if($school)
                <span style="color:rgba(255,255,255,0.5);font-size:0.8125rem;display:flex;align-items:center;gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;flex-shrink:0;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z" />
                    </svg>
                    <strong style="color:rgba(255,255,255,0.7);font-weight:600;">{{ $school->name }}</strong>
                </span>
            @endif
        </div>
    </div>

    <div style="position:relative;z-index:1;text-align:right;">
        <div style="background:rgba(0,0,0,0.3);border:1px solid rgba(56,189,248,0.35);border-radius:14px;padding:1rem 1.5rem;display:inline-block;backdrop-filter:blur(8px);box-shadow:0 0 24px rgba(14,165,233,0.15);">
            <p style="color:rgba(255,255,255,0.5);font-size:0.6875rem;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;margin:0 0 4px;">Hoy es</p>
            <p style="color:#ffffff;font-size:1rem;font-weight:800;margin:0;letter-spacing:-0.01em;">
                {{ now()->locale('es')->isoFormat('dddd, D [de] MMMM') }}
            </p>
        </div>
    </div>
</div>

{{-- Widgets --}}
<x-filament-widgets::widgets
    :columns="$this->getColumns()"
    :data="$this->getWidgetData()"
    :widgets="$this->getVisibleWidgets()"
/>
</x-filament-panels::page>
