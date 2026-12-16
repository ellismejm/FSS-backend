@extends('layouts.admin')

@section('title', 'Sign in')

@section('content')
<style>
    .auth-wrap{min-height:calc(100vh - 130px);display:grid;place-items:center;padding:28px 14px}
    .auth-layout{width:min(900px,100%);display:grid;grid-template-columns:1fr 1fr;overflow:hidden;border:1px solid #e0e8da;border-radius:22px;background:#fff;box-shadow:0 18px 55px rgba(37,57,29,.09)}
    .auth-aside{padding:42px;background:linear-gradient(145deg,#395120,#557a3b);color:#fff;display:flex;flex-direction:column;justify-content:space-between}
    .auth-brand{font-size:11px;font-weight:900;letter-spacing:.12em}.auth-brand span{display:block;font-size:38px;margin-bottom:14px}
    .auth-aside h1{font-size:30px;line-height:1.15;letter-spacing:-.04em;margin:35px 0 12px}.auth-aside p{font-size:12px;line-height:1.8;color:#e2ecd9}
    .auth-aside small{font-size:9px;color:#d2dfc8;letter-spacing:.08em}
    .auth-form-panel{padding:42px;display:flex;flex-direction:column;justify-content:center}
    .auth-form-panel h2{font-size:23px;color:#2d3d2a;margin:0 0 7px}.auth-intro{font-size:12px;color:#718071;margin:0 0 24px;line-height:1.6}
    .auth-form{display:grid;gap:9px}.auth-form label{font-size:11px;font-weight:800;color:#475442;margin-top:5px}
    .auth-form input:not([type=checkbox]){padding:12px 13px;border-radius:9px;font-size:13px}
    .auth-form button{width:100%;min-height:46px;margin-top:10px;border-radius:9px;font-size:13px}
    .auth-remember{display:flex;align-items:center;gap:8px;font-size:11px;color:#667361;margin-top:5px}.auth-remember input{width:auto}
    .auth-help{margin-top:18px;padding-top:16px;border-top:1px solid #edf1e9;font-size:10px;line-height:1.6;color:#7a8575}
    .auth-help a{font-weight:800}
    @media(max-width:650px){.auth-wrap{padding:12px 0}.auth-layout{grid-template-columns:1fr;border-radius:16px}.auth-aside{padding:22px 24px}.auth-aside h1{font-size:23px;margin:18px 0 8px}.auth-aside p{margin:0}.auth-aside small{display:none}.auth-brand span{display:inline;margin-right:8px;font-size:25px}.auth-form-panel{padding:28px 24px}}
</style>
<div class="auth-wrap">
    <section class="auth-layout" aria-label="FSS sign in">
        <aside class="auth-aside">
            <div>
                <div class="auth-brand"><span aria-hidden="true">🌾</span> FIELD SETUP SCHEDULER</div>
                <h1>Welcome back to your field workspace.</h1>
                <p>Stay connected with field setups, crop schedules, and activity progress across the season.</p>
            </div>
            <small>FSS · FIELD OPERATIONS</small>
        </aside>
        <div class="auth-form-panel">
            <h2>Sign in</h2>
            <p class="auth-intro">Use the account provided by your system administrator.</p>
            <form class="auth-form" method="post" action="{{ route('login') }}">
                @csrf
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" placeholder="name@philrice.gov.ph" autofocus>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
                <label class="auth-remember"><input name="remember" type="checkbox" value="1"> Keep me signed in</label>
                <button type="submit">Sign in securely <span aria-hidden="true">→</span></button>
            </form>
            <div class="auth-help">Need an account or help signing in? Contact your authorized FSS administrator. Public self-registration is disabled to protect staff roles and field data.</div>
            <div class="auth-help"><a href="{{ route('landing') }}">← Back to FSS home</a></div>
        </div>
    </section>
</div>
@endsection
