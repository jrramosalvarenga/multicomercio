@extends('layouts.guest')

@section('title', 'Iniciar Sesión')

@section('content')
<form method="POST" action="{{ route('login') }}">
    @csrf

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-3">
        <label class="form-label fw-semibold text-secondary small">Correo Electrónico</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" placeholder="correo@empresa.com" autofocus>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold text-secondary small">Contraseña</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" class="form-control" placeholder="••••••••">
        </div>
    </div>

    <div class="mb-4 d-flex align-items-center justify-content-between">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Recordarme</label>
        </div>
    </div>

    <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sesión
        </button>
    </div>
</form>
@endsection
