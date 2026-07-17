@php
    $settings = \App\Models\SchoolSettings::first();
@endphp

@if($settings && $settings->logo_path)
    <img src="{{ asset('storage/' . $settings->logo_path) }}"
         alt="Logo"
         style="height:36px;width:auto;filter:brightness(0) invert(1);opacity:0.92;" />
@else
    <div style="display:flex;align-items:center;gap:9px;">
        <div style="
            width:32px;height:32px;border-radius:9px;flex-shrink:0;
            background:linear-gradient(135deg,#38A668,#6ee7b7);
            display:flex;align-items:center;justify-content:center;
        ">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                 stroke-width="2" stroke="white" style="width:18px;height:18px;">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z" />
            </svg>
        </div>
        <span style="font-size:1.1rem;font-weight:800;color:#ffffff;letter-spacing:-0.01em;line-height:1;">
            SCHOLARIS
        </span>
    </div>
@endif
