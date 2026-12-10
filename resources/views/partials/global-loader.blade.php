{{--
    Learning Curve — Global Loading Overlay
    Real web logo (favicon.svg) based animated loader
    Include once in every layout just before </body>
--}}

{{-- Top slim progress bar --}}
<div id="loader-topbar"></div>

{{-- Full-screen overlay --}}
<div id="global-loader" role="status" aria-live="polite" aria-label="Loading">

    <div class="loader-card">

        {{-- Learning Curve Logo — uses actual favicon.svg (no spinning ring circles) --}}
        <div class="lc-logo-wrap">
            {{-- REAL website logo via <img> tag pointing to favicon.svg --}}
            <div class="lc-logo-box">
                <img src="/favicon.svg" alt="Learning Curve" width="44" height="44">
            </div>
        </div>

        {{-- Brand Name with real LC colors --}}
        <div class="lc-brand-row">
            <div class="lc-brand-name">
                Learning&nbsp;<span class="lc-name-purple">Curve</span>
            </div>
            <span class="lc-brand-sub">LMS Portal &bull; LJ University</span>
        </div>

        {{-- Signal bars --}}
        <div class="signal-bars">
            <div class="signal-bar"></div>
            <div class="signal-bar"></div>
            <div class="signal-bar"></div>
            <div class="signal-bar"></div>
            <div class="signal-bar"></div>
        </div>

        {{-- Text --}}
        <div class="loader-text-wrap">
            <div class="loader-title">
                <span id="loader-msg-title">Loading</span>
                <span class="loader-dots">
                    <span></span><span></span><span></span>
                </span>
            </div>
            <div class="loader-subtitle" id="loader-msg-sub">Please wait...</div>
        </div>

        {{-- Progress bar --}}
        <div class="loader-progress-track">
            <div class="loader-progress-bar" id="loader-progress-bar"></div>
        </div>

    </div>

</div>

{{-- Load loader assets --}}
<link rel="stylesheet" href="/css/loader.css">
<script src="/js/loader.js"></script>
