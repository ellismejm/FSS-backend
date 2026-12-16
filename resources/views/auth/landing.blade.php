@extends('layouts.admin')

@section('title', 'Field Setup Scheduler')

@section('content')
<style>
    .public-shell{max-width:1120px;margin:3vh auto 5vh;padding:0 18px}
    .public-nav{display:flex;align-items:center;justify-content:space-between;margin-bottom:30px}
    .public-brand{display:flex;align-items:center;gap:12px;color:#395120;font-weight:900;letter-spacing:.04em}
    .public-brand-mark{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;background:#eaf1e4;font-size:25px}
    .public-brand small{display:block;font-size:9px;letter-spacing:.16em;color:#718071;margin-top:3px}
    .public-hero{display:grid;grid-template-columns:1.2fr .8fr;gap:24px;align-items:stretch}
    .public-copy{padding:clamp(28px,5vw,60px);border-radius:24px;background:linear-gradient(135deg,#f0f5eb,#e5eedc);border:1px solid #dce8d3;display:flex;flex-direction:column;justify-content:center}
    .public-kicker{font-size:10px;font-weight:900;letter-spacing:.17em;color:#68864f}
    .public-copy h1{font-size:clamp(34px,5vw,54px);line-height:1.06;letter-spacing:-.05em;color:#2d421e;margin:16px 0}
    .public-copy p{font-size:15px;line-height:1.8;color:#586b50;max-width:570px}
    .public-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:24px}
    .public-actions .button{padding:13px 20px;border-radius:10px;font-size:13px}
    .public-actions .secondary{background:#fff;border-color:#cbd9c1}
    .public-side{padding:26px;border:1px solid #e2e9de;border-radius:24px;background:#fff;display:flex;flex-direction:column;justify-content:center;gap:16px}
    .public-side h2{font-size:18px;color:#2d421e;margin:0}
    .public-feature{display:flex;gap:13px;align-items:flex-start;padding:14px;border:1px solid #edf1e9;border-radius:13px}
    .public-feature-icon{width:38px;height:38px;flex:none;border-radius:11px;background:#edf4e8;display:grid;place-items:center;font-size:19px}
    .public-feature strong{display:block;color:#35482d;font-size:13px;margin:1px 0 4px}
    .public-feature span{display:block;color:#778174;font-size:11px;line-height:1.5}
    .public-foot{margin-top:24px;text-align:center;color:#899386;font-size:10px;line-height:1.6}
    @media(max-width:760px){.public-shell{margin-top:18px}.public-hero{grid-template-columns:1fr}.public-copy{padding:30px 24px}.public-side{padding:20px}.public-nav{margin-bottom:18px}}
</style>
<div class="public-shell">
    <header class="public-nav">
        <div class="public-brand"><span class="public-brand-mark" aria-hidden="true">🌾</span><span>FIELD SETUP SCHEDULER<small>FSS · FIELD OPERATIONS</small></span></div>
        <a class="button" href="{{ route('login') }}">Sign in <span aria-hidden="true">→</span></a>
    </header>
    <section class="public-hero">
        <div class="public-copy">
            <span class="public-kicker">PLAN · MONITOR · IMPROVE</span>
            <h1>Better field coordination starts here.</h1>
            <p>One workspace for managing rice research field setups, activity schedules, and field progress. Keep teams aligned from crop establishment through the season.</p>
            <div class="public-actions">
                <a class="button" href="{{ route('login') }}">Access FSS <span aria-hidden="true">→</span></a>
                <a class="button secondary" href="#features">Explore features</a>
            </div>
        </div>
        <aside class="public-side" id="features">
            <h2>Everything in one field workspace</h2>
            <div class="public-feature"><span class="public-feature-icon" aria-hidden="true">🌱</span><div><strong>Field setup records</strong><span>Keep field details, crop information, and assigned personnel organized.</span></div></div>
            <div class="public-feature"><span class="public-feature-icon" aria-hidden="true">🗓️</span><div><strong>Activity scheduling</strong><span>Track planned activities using crop-specific schedule templates.</span></div></div>
            <div class="public-feature"><span class="public-feature-icon" aria-hidden="true">📊</span><div><strong>Progress at a glance</strong><span>Review completed, upcoming, and overdue field activities.</span></div></div>
            <div class="public-feature"><span class="public-feature-icon" aria-hidden="true">👥</span><div><strong>Role-based access</strong><span>Give staff access according to their assigned responsibilities.</span></div></div>
        </aside>
    </section>
    <footer class="public-foot">For authorized DA-PhilRice field operations personnel. Accounts are created and managed by authorized system administrators.<br>Field Setup Scheduler · FSS</footer>
</div>
@endsection
