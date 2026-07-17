<div class="sc-wrap">
<style>
@keyframes sc-pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
@keyframes sc-spin  { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }

.sc-wrap {
    position:fixed!important; inset:0!important; z-index:50!important;
    margin:-3rem!important;
    width:calc(100% + 6rem)!important;
    height:calc(100% + 6rem)!important;
    display:flex!important; overflow:hidden!important;
    font-family:'Inter',ui-sans-serif,system-ui,sans-serif;
}
/* ── Panels ── */
.sc-left  { display:none; width:50%; position:relative; flex-direction:column;
            justify-content:space-between; padding:6rem 3.5rem 6rem 6.5rem; overflow:hidden; }
.sc-right { width:100%; display:flex; align-items:center; justify-content:center;
            padding:1.5rem; overflow-y:auto; background:#f1f5f9; }

@media(min-width:1024px){
    .sc-left           { display:flex; }
    .sc-right          { width:50%; }
    .sc-logo-mobile    { display:none!important; }
}
/* ── Left decorations ── */
.sc-bg-photo   { position:absolute; inset:0; background:url('{{ asset("images/Fondo.jpg") }}') center/cover no-repeat; }
.sc-bg-overlay { position:absolute; inset:0; background:linear-gradient(160deg,rgba(10,45,25,.93) 0%,rgba(25,85,50,.82) 50%,rgba(56,166,104,.72) 100%); }
.sc-deco-1     { position:absolute; bottom:-80px; left:-60px;  width:320px; height:320px; border-radius:50%; background:rgba(255,255,255,.06); }
.sc-deco-2     { position:absolute; top:-40px;    right:-80px; width:240px; height:240px; border-radius:50%; background:rgba(255,255,255,.04); }
.sc-deco-3     { position:absolute; bottom:180px; right:40px;  width:80px;  height:80px;  border-radius:50%; background:rgba(255,255,255,.08); }
.sc-content    { position:relative; z-index:10; }
/* ── Badge ── */
.sc-badge  { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,.12);
             border:1px solid rgba(255,255,255,.22); border-radius:999px; padding:6px 16px; margin-bottom:1.5rem; }
.sc-dot    { width:8px; height:8px; border-radius:50%; background:#6ee7b7;
             box-shadow:0 0 8px #6ee7b7; animation:sc-pulse 2s infinite; }
.sc-pill   { background:rgba(255,255,255,.10); border:1px solid rgba(255,255,255,.18);
             color:rgba(255,255,255,.85); border-radius:999px; padding:5px 14px; font-size:12px; font-weight:500; }
.sc-pills  { display:flex; gap:10px; flex-wrap:wrap; margin-top:2.5rem; }
/* ── Card ── */
.sc-card       { width:100%; max-width:420px; position:relative; z-index:10; }
.sc-card-inner { background:#fff; border-radius:20px;
                 box-shadow:0 4px 6px -1px rgba(0,0,0,.07),0 20px 60px -10px rgba(0,0,0,.13);
                 padding:2.5rem 2.5rem 2rem; }
.sc-icon-box   { display:inline-flex; align-items:center; justify-content:center;
                 width:52px; height:52px; border-radius:14px; margin-bottom:1.25rem;
                 background:linear-gradient(135deg,#1e6440,#38A668); }
/* ── Filament input overrides ── */
.sc-card-inner .fi-input-wrp {
    border-radius:10px!important; border-color:#e2e8f0!important;
    background:#f8fafc!important; transition:all .15s ease!important;
}
.sc-card-inner .fi-input-wrp:focus-within {
    border-color:#38A668!important; background:#fff!important;
    box-shadow:0 0 0 3px rgba(56,166,104,.15)!important;
}
.sc-card-inner .fi-input {
    border-radius:10px!important; font-size:.9375rem!important;
    color:#0f172a!important; background:transparent!important;
}
.sc-card-inner .fi-fo-field-wrp label {
    font-size:.8125rem!important; font-weight:600!important; color:#374151!important;
}
.sc-card-inner .fi-fo-field-wrp-has-errors .fi-input-wrp {
    border-color:#ef4444!important; box-shadow:0 0 0 3px rgba(239,68,68,.12)!important;
}
/* ── Password reveal button (ojito) ── */
.sc-card-inner .fi-input-wrp button,
.sc-card-inner .fi-input-wrp button[type="button"] {
    background:transparent!important;
    color:#94a3b8!important;
    border:none!important;
    padding:0 .625rem!important;
    cursor:pointer!important;
    transition:color .15s ease!important;
}
.sc-card-inner .fi-input-wrp button:hover,
.sc-card-inner .fi-input-wrp button[type="button"]:hover {
    color:#38A668!important;
    background:transparent!important;
}
.sc-card-inner .fi-input-wrp button svg,
.sc-card-inner .fi-input-wrp button[type="button"] svg {
    width:18px!important;
    height:18px!important;
    color:inherit!important;
    stroke:currentColor!important;
    fill:none!important;
}
/* ── Submit button ── */
.sc-btn {
    width:100%; margin-top:1.5rem; padding:.8rem 1rem;
    background:linear-gradient(135deg,#1e6440 0%,#38A668 100%);
    color:#fff; font-size:.9375rem; font-weight:700;
    border:none; border-radius:12px; cursor:pointer;
    box-shadow:0 4px 14px rgba(56,166,104,.35); transition:all .2s ease;
    display:flex; align-items:center; justify-content:center; gap:8px;
}
.sc-btn:hover  { transform:translateY(-1px); box-shadow:0 6px 20px rgba(56,166,104,.45); }
.sc-btn:active { transform:translateY(0); }
.sc-btn-default { display:flex; align-items:center; gap:8px; }
.sc-btn-loading { display:none; align-items:center; gap:8px; }
/* ── Misc ── */
.sc-divider      { display:flex; align-items:center; gap:12px; margin-top:1.5rem; }
.sc-divider-line { flex:1; height:1px; background:#f1f5f9; }
.sc-divider span { font-size:11px; color:#94a3b8; letter-spacing:.06em; }
.sc-ssl  { margin-top:1rem; background:#f0fdf4; border:1px solid #bbf7d0;
           border-radius:10px; padding:10px 14px; display:flex; align-items:center; gap:10px; }
.sc-ssl span { font-size:12px; color:#166534; line-height:1.4; }
.sc-footer   { margin-top:1.5rem; text-align:center; }
.sc-footer p { font-size:11px; color:#94a3b8; margin:0; }
.sc-footer small { font-size:10px; color:#cbd5e1; margin-top:4px; display:block; }
.sc-spin { animation:sc-spin 1s linear infinite; }
</style>

    {{-- ════════════════ LEFT PANEL ════════════════ --}}
    <div class="sc-left">
        <div class="sc-bg-photo"></div>
        <div class="sc-bg-overlay"></div>
        <div class="sc-deco-1"></div>
        <div class="sc-deco-2"></div>
        <div class="sc-deco-3"></div>

        <div class="sc-content">
            <img src="{{ asset('images/Logo.png') }}" alt="Scholaris"
                 style="height:52px;width:auto;filter:brightness(0) invert(1);opacity:.95;">
        </div>

        <div class="sc-content">
            <div class="sc-badge">
                <span class="sc-dot"></span>
                <span style="color:#d1fae5;font-size:12px;font-weight:500;letter-spacing:.05em;">SISTEMA ACTIVO</span>
            </div>
            <h1 style="color:#fff;font-size:2.6rem;font-weight:800;line-height:1.15;margin:0 0 1rem;letter-spacing:-.02em;">
                Gestión educativa<br>
                <span style="color:#6ee7b7;">inteligente</span>
            </h1>
            <p style="color:rgba(255,255,255,.65);font-size:1rem;line-height:1.7;max-width:380px;margin:0;">
                Plataforma integral para administración académica, seguimiento
                de estudiantes y comunicación institucional.
            </p>
            <div class="sc-pills">
                @foreach(['Calificaciones','Asistencia','Semestres','Rúbricas'] as $feat)
                    <span class="sc-pill">{{ $feat }}</span>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ════════════════ RIGHT PANEL ════════════════ --}}
    <div class="sc-right">
        <div class="sc-card">

            {{-- Mobile logo --}}
            <div class="sc-logo-mobile" style="text-align:center;margin-bottom:2rem;">
                <img src="{{ asset('images/Logo.png') }}" alt="Scholaris"
                     style="height:44px;width:auto;margin:0 auto;display:block;">
            </div>

            <div class="sc-card-inner">

                {{-- Icon + heading --}}
                <div class="sc-icon-box">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                         stroke-width="1.8" stroke="white" style="width:26px;height:26px;">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 12h10.5a2.25
                                 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25
                                 2.25 0 00-2.25 2.25v6.75A2.25 2.25 0 006.75 22.5z"/>
                    </svg>
                </div>

                <h2 style="font-size:1.6rem;font-weight:800;color:#0f172a;letter-spacing:-.02em;margin:0 0 6px;">
                    Bienvenido
                </h2>
                <p style="color:#64748b;font-size:.875rem;margin:0 0 1.75rem;">
                    Ingresa tus credenciales para acceder al sistema
                </p>

                <form wire:submit="authenticate">
                    {{ $this->form }}

                    <button type="submit" class="sc-btn">
                        <span class="sc-btn-default" wire:loading.remove wire:target="authenticate">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                 stroke-width="2" stroke="currentColor" style="width:18px;height:18px;">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0
                                         00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0
                                         002.25-2.25V15M12 9l3 3m0 0l-3 3m3-3H2.25"/>
                            </svg>
                            Acceder al Sistema
                        </span>
                        <span class="sc-btn-loading" wire:loading wire:target="authenticate">
                            <svg class="sc-spin" xmlns="http://www.w3.org/2000/svg"
                                 fill="none" viewBox="0 0 24 24" style="width:18px;height:18px;">
                                <circle style="opacity:.25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4"/>
                                <path style="opacity:.75" fill="currentColor"
                                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Verificando...
                        </span>
                    </button>
                </form>

                <div class="sc-divider">
                    <div class="sc-divider-line"></div>
                    <span>ACCESO SEGURO</span>
                    <div class="sc-divider-line"></div>
                </div>

                <div class="sc-ssl">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                         stroke-width="1.8" stroke="#16a34a" style="width:18px;height:18px;flex-shrink:0;">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0
                                 003.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29
                                 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196
                                 0-6.1-1.248-8.25-3.285z"/>
                    </svg>
                    <span>Sesión protegida con cifrado SSL. Tus datos están seguros.</span>
                </div>
            </div>

            <div class="sc-footer">
                <p>¿Problemas para ingresar? Contacta a tu administrador institucional.</p>
                <small>© {{ date('Y') }} IT Mountain Consulting · v2.0</small>
            </div>
        </div>
    </div>

</div>
