@extends('telegram-auth.layout')

@section('title', 'Вхід в особистий кабінет')

@section('content')
<div class="container-fluid h-100">
    <div class="row h-100 justify-content-center align-items-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-4">
            <div class="card telegram-card shadow-lg">
                <div class="card-header text-center telegram-card-header">
                    <div class="mb-3">
                        <img src="{{ asset('logo/logo.svg') }}" alt="Логотип Dominet - Інтернет провайдер" class="company-logo" 
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        <div style="display: none;">
                            <i class="bi bi-shield-lock-fill display-4 text-primary"></i>
                        </div>
                    </div>
                    <h1 class="h4 mb-2">🔐 Вхід в кабінет</h1>
                    <p class="text-muted mb-0">Введіть дані для доступу до особистого кабінету</p>
                </div>

                <div class="card-body">
                    <!-- Alert Messages -->
                    @include('telegram-auth.components.alert', [
                        'type' => 'danger',
                        'icon' => 'exclamation-triangle-fill',
                        'id' => 'errorAlert'
                    ])

                    @include('telegram-auth.components.alert', [
                        'type' => 'success',
                        'icon' => 'check-circle-fill',
                        'id' => 'successAlert'
                    ])

                    <!-- Loading Spinner -->
                    <div class="text-center mb-3" id="loadingSpinner" style="display: none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Завантаження...</span>
                        </div>
                        <p class="mt-2 text-muted">Входимо в систему...</p>
                    </div>

                    <!-- Auth Form -->
                    <form id="authForm" method="POST" action="{{ route('telegram.auth.submit') }}" novalidate>
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">

                        <!-- Login Field -->
                        @include('telegram-auth.components.form-input', [
                            'label' => 'Логін',
                            'name' => 'login',
                            'type' => 'text',
                            'placeholder' => 'Введіть ваш логін',
                            'required' => true,
                            'autocomplete' => 'username',
                            'icon' => 'person-fill',
                            'autocapitalize' => 'off',
                            'spellcheck' => 'false'
                        ])

                        <!-- Password Field -->
                        @include('telegram-auth.components.form-input', [
                            'label' => 'Пароль',
                            'name' => 'password',
                            'type' => 'password',
                            'placeholder' => 'Введіть ваш пароль',
                            'required' => true,
                            'autocomplete' => 'current-password',
                            'icon' => 'key-fill'
                        ])

                        <!-- Submit Button -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg telegram-submit-btn" id="submitBtn">
                                <span class="spinner-border spinner-border-sm me-2" id="btnSpinner" style="display: none;"></span>
                                <i class="bi bi-box-arrow-in-right me-2" id="btnIcon"></i>
                                <span id="btnText">Увійти</span>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card-footer text-center telegram-card-footer">
                    <small class="text-muted">
                        <i class="bi bi-shield-check me-1"></i>
                        Ваші дані передаються через захищене з'єднання і не зберігаються на сервері
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
