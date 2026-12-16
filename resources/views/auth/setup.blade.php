@extends('layouts.admin')

@section('title', 'Set up Super Admin')

@section('content')
    <section class="card login-card">
        <h1>Set up Super Admin</h1>
        <p class="muted">Create the first account to configure and manage the Field Setup Scheduler.</p>
        <form method="post" action="{{ route('setup.first-admin.store') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" autofocus>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            <p class="muted form-hint">Use 12 to 72 characters with uppercase and lowercase letters, a number, and a symbol.</p>
            <div class="actions"><button type="submit">Create Super Admin</button></div>
        </form>
    </section>
@endsection
