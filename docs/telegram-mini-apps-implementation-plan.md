# 🚀 Telegram Mini Web Apps Implementation Plan

> **Детальний план реалізації Telegram Mini Web Apps для аутентифікації користувачів Dominet ISP**

## 📋 Table of Contents

- [Overview](#-overview)
- [Phase 1: Infrastructure Setup](#-phase-1-infrastructure-setup)
- [Phase 2: Backend API Development](#-phase-2-backend-api-development)
- [Phase 3: Frontend Mini Web App](#-phase-3-frontend-mini-web-app)
- [Phase 4: Telegram Bot Integration](#-phase-4-telegram-bot-integration)
- [Phase 5: Testing & Security](#-phase-5-testing--security)
- [Deployment Checklist](#-deployment-checklist)
- [Progress Tracking](#-progress-tracking)

---

## 🎯 Overview

### Current Problem
- Паролі передаються відкритим текстом в чаті
- Небезпечне зберігання в історії повідомлень
- Незручний UX з множинними кроками через `user.state`

### Solution: Telegram Mini Web Apps
- ✅ Безпечна передача даних через HTTPS
- ✅ Нативний UI всередині Telegram
- ✅ Підтримка автозаповнення та biometric auth
- ✅ Інтеграція з новим `BillingApiFacade`

### Architecture Overview
```
[Telegram Bot] → [Mini Web App] → [Laravel Backend] → [BillingApiFacade] → [Billing API]
```

---

## 🔧 Phase 1: Infrastructure Setup

### 1.1 Domain and SSL Requirements

**Prerequisites:**
- HTTPS домен (обов'язково для Telegram Web Apps)
- SSL сертифікат

**Options:**
```bash
# Option 1: Cloudflare (рекомендовано - безкоштовний SSL)
# Option 2: Let's Encrypt
# Option 3: Купити SSL сертифікат
```

### 1.2 Laravel Configuration

**Environment Variables:**
```env
# .env
APP_URL=https://your-domain.com
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_BOT_USERNAME=your_bot_username
```

**Config Updates:**
```php
// config/app.php
'url' => env('APP_URL', 'https://your-domain.com'),
```

### 1.3 Database Migration for Auth Tokens

**Create Migration:**
```bash
php artisan make:migration create_auth_tokens_table
```

**Migration Code:**
```php
// database/migrations/xxxx_create_auth_tokens_table.php
public function up()
{
    Schema::create('auth_tokens', function (Blueprint $table) {
        $table->id();
        $table->string('token', 64)->unique();
        $table->string('telegram_chat_id');
        $table->string('status')->default('pending'); // pending, used, expired
        $table->timestamp('expires_at');
        $table->json('metadata')->nullable(); // додаткові дані
        $table->timestamps();
        
        $table->index(['token', 'status']);
        $table->index(['telegram_chat_id', 'created_at']);
    });
}
```

**Run Migration:**
```bash
php artisan migrate
```

---

## 🔧 Phase 2: Backend API Development

### 2.1 Create Auth Token Model

**Generate Model:**
```bash
php artisan make:model AuthToken
```

**Model Implementation:**
```php
// app/Models/AuthToken.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class AuthToken extends Model
{
    protected $fillable = [
        'token',
        'telegram_chat_id', 
        'status',
        'expires_at',
        'metadata'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'metadata' => 'array'
    ];

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isValid(): bool
    {
        return $this->status === 'pending' && !$this->isExpired();
    }

    public function markAsUsed(): void
    {
        $this->update(['status' => 'used']);
    }

    public static function generateForChatId(string $chatId): self
    {
        return self::create([
            'token' => bin2hex(random_bytes(32)),
            'telegram_chat_id' => $chatId,
            'status' => 'pending',
            'expires_at' => Carbon::now()->addMinutes(10),
            'metadata' => [
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]
        ]);
    }
}
```

### 2.2 Create Repository for AuthToken

**Generate Repository Interface:**
```bash
touch app/Repositories/Contracts/AuthTokenRepositoryInterface.php
```

**Repository Interface:**
```php
// app/Repositories/Contracts/AuthTokenRepositoryInterface.php
<?php

namespace App\Repositories\Contracts;

use App\Models\AuthToken;

interface AuthTokenRepositoryInterface
{
    public function create(array $data): AuthToken;
    public function findByToken(string $token): ?AuthToken;
    public function findValidByToken(string $token): ?AuthToken;
    public function markAsUsed(AuthToken $token): bool;
    public function cleanupExpired(): int;
    public function generateForChatId(string $chatId): AuthToken;
}
```

**Repository Implementation:**
```bash
php artisan make:repository AuthTokenRepository
```

```php
// app/Repositories/AuthTokenRepository.php
<?php

namespace App\Repositories;

use App\Models\AuthToken;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use Carbon\Carbon;

class AuthTokenRepository implements AuthTokenRepositoryInterface
{
    public function create(array $data): AuthToken
    {
        return AuthToken::create($data);
    }

    public function findByToken(string $token): ?AuthToken
    {
        return AuthToken::where('token', $token)->first();
    }

    public function findValidByToken(string $token): ?AuthToken
    {
        return AuthToken::where('token', $token)
            ->where('status', 'pending')
            ->where('expires_at', '>', Carbon::now())
            ->first();
    }

    public function markAsUsed(AuthToken $token): bool
    {
        return $token->update(['status' => 'used']);
    }

    public function cleanupExpired(): int
    {
        return AuthToken::where('expires_at', '<', Carbon::now())
            ->orWhere('status', 'used')
            ->delete();
    }

    public function generateForChatId(string $chatId): AuthToken
    {
        return $this->create([
            'token' => bin2hex(random_bytes(32)),
            'telegram_chat_id' => $chatId,
            'status' => 'pending',
            'expires_at' => Carbon::now()->addMinutes(10),
            'metadata' => [
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]
        ]);
    }
}
```

### 2.3 Create Telegram Auth Validator

**Generate Validator Service:**
```bash
touch app/Services/TelegramAuthValidator.php
```

**Validator Implementation:**
```php
// app/Services/TelegramAuthValidator.php
<?php

namespace App\Services;

use App\Models\AuthToken;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use Illuminate\Support\Facades\Log;

class TelegramAuthValidator
{
    public function __construct(
        private readonly AuthTokenRepositoryInterface $tokenRepository
    ) {}

    public function validateToken(string $token): ?AuthToken
    {
        $authToken = $this->tokenRepository->findValidByToken($token);
        
        if (!$authToken) {
            Log::warning('Invalid token validation attempt', ['token' => substr($token, 0, 8) . '...']);
            return null;
        }
        
        return $authToken;
    }

    public function validateAuthData(string $login, string $password): array
    {
        $errors = [];

        // Базова валідація логіну
        if (empty(trim($login))) {
            $errors['login'] = 'Login is required';
        } elseif (strlen(trim($login)) < 2) {
            $errors['login'] = 'Login must be at least 2 characters';
        }

        // Базова валідація пароля
        if (empty(trim($password))) {
            $errors['password'] = 'Password is required';
        } elseif (strlen(trim($password)) < 3) {
            $errors['password'] = 'Password must be at least 3 characters';
        }

        return $errors;
    }

    public function sanitizeAuthData(string $login, string $password): array
    {
        return [
            'login' => trim($login),
            'password' => trim($password)
        ];
    }
}
```

### 2.4 Create Telegram Auth Service

**Generate Service:**
```bash
touch app/Services/TelegramAuthService.php
```

**Service Implementation:**
```php
// app/Services/TelegramAuthService.php
<?php

namespace App\Services;

use App\Models\AuthToken;
use App\Models\User;
use App\Enums\UserStatus;
use App\Services\BillingApiFacade;
use App\Repositories\Contracts\{AuthTokenRepositoryInterface, UserRepositoryInterface};
use Illuminate\Support\Facades\Log;

class TelegramAuthService
{
    public function __construct(
        private readonly AuthTokenRepositoryInterface $tokenRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly BillingApiFacade $billingFacade,
        private readonly TelegramAuthValidator $validator
    ) {}

    public function generateAuthUrl(string $chatId): string
    {
        $token = $this->tokenRepository->generateForChatId($chatId);
        
        return config('app.url') . '/telegram-auth?token=' . $token->token;
    }

    public function authenticateUser(string $token, string $login, string $password): array
    {
        // Валідація токену
        $authToken = $this->validator->validateToken($token);
        if (!$authToken) {
            return [
                'success' => false,
                'error' => 'Invalid or expired token'
            ];
        }

        // Валідація даних авторизації
        $validationErrors = $this->validator->validateAuthData($login, $password);
        if (!empty($validationErrors)) {
            return [
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $validationErrors
            ];
        }

        $chatId = $authToken->telegram_chat_id;
        $credentials = $this->validator->sanitizeAuthData($login, $password);
        $authData = $credentials['login'] . ' ' . $credentials['password'];

        try {
            // Аутентифікація через BillingApiFacade
            $billingResult = $this->billingFacade->authenticateUser($chatId, $authData);
            
            if (isset($billingResult['error'])) {
                return [
                    'success' => false,
                    'error' => $billingResult['message'] ?? 'Authentication failed'
                ];
            }

            // Оновлюємо користувача
            $this->updateUserStatus($chatId);

            // Помічаємо token як використаний
            $this->tokenRepository->markAsUsed($authToken);

            // Отримуємо додаткову інформацію
            $userInfo = $this->getUserAccountInfo($chatId);

            Log::info('Telegram authentication successful', [
                'chat_id' => $chatId,
                'login' => $credentials['login']
            ]);

            return [
                'success' => true,
                'user_info' => $userInfo
            ];

        } catch (\Exception $e) {
            Log::error('Telegram authentication error', [
                'chat_id' => $chatId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => 'Internal server error'
            ];
        }
    }

    private function updateUserStatus(string $chatId): void
    {
        $user = $this->userRepository->findByTelegramId((int)$chatId);
        if ($user) {
            $user->update([
                'status' => UserStatus::ACTIVE,
                'has_account' => true
            ]);
        }
    }

    public function getUserBalance(string $chatId): array
    {
        try {
            $balance = $this->billingFacade->getUserBalance($chatId);
            
            if (isset($balance['error'])) {
                return ['error' => $balance['error']];
            }

            return [
                'balance' => $balance['balance'] ?? 0,
                'currency' => $balance['currency'] ?? 'грн'
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get user balance', [
                'chat_id' => $chatId,
                'error' => $e->getMessage()
            ]);
            
            return ['error' => 'Помилка отримання балансу'];
        }
    }

    public function getUserAccountInfo(string $chatId): array
    {
        try {
            // Збираємо всю інформацію через BillingApiFacade
            $balance = $this->billingFacade->getUserBalance($chatId);
            $userInfo = $this->billingFacade->getUserInfo($chatId);
            $tariff = $this->billingFacade->getTariffInfo($chatId);

            return [
                'balance' => $balance['balance'] ?? 0,
                'currency' => $balance['currency'] ?? 'грн',
                'services' => $tariff['services'] ?? [],
                'user_info' => $userInfo
            ];
        } catch (\Exception $e) {
            Log::warning('Failed to get user account info', [
                'chat_id' => $chatId,
                'error' => $e->getMessage()
            ]);
            
            return ['error' => 'Помилка отримання інформації про акаунт'];
        }
    }
}
```

### 2.5 Create Request Validation Class

**Generate Request:**
```bash
php artisan make:request TelegramAuthRequest
```

**Request Implementation:**
```php
// app/Http/Requests/TelegramAuthRequest.php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class TelegramAuthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => 'required|string|size:64',
            'login' => 'required|string|min:2|max:100',
            'password' => 'required|string|min:3|max:100'
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'Authentication token is required',
            'token.size' => 'Invalid token format',
            'login.required' => 'Login is required',
            'login.min' => 'Login must be at least 2 characters',
            'login.max' => 'Login cannot exceed 100 characters',
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 3 characters',
            'password.max' => 'Password cannot exceed 100 characters'
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422)
        );
    }

    public function prepareForValidation()
    {
        $this->merge([
            'login' => trim($this->input('login', '')),
            'password' => trim($this->input('password', ''))
        ]);
    }
}
```

### 2.6 Create Thin Controller

**Generate Controller:**
```bash
php artisan make:controller TelegramAuthController
```

**Controller Implementation:**
```php
// app/Http/Controllers/TelegramAuthController.php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\TelegramAuthRequest;
use App\Services\{TelegramAuthService, TelegramAuthValidator, NotificationService};
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\View\View;

class TelegramAuthController extends Controller
{
    public function __construct(
        private readonly TelegramAuthService $authTokenService,
        private readonly TelegramAuthValidator $validator,
        private readonly NotificationService $notificationService
    ) {}

    public function showAuthForm(Request $request): View
    {
        $token = $request->get('token');
        
        if (!$token) {
            abort(400, 'Missing authentication token');
        }

        $authToken = $this->validator->validateToken($token);
        
        if (!$authToken) {
            abort(400, 'Invalid or expired token');
        }

        return view('telegram-auth.form', [
            'token' => $token,
            'chat_id' => $authToken->telegram_chat_id
        ]);
    }

    public function authenticate(TelegramAuthRequest $request): JsonResponse
    {
        $result = $this->authTokenService->authenticateUser(
            $request->validated('token'),
            $request->validated('login'),
            $request->validated('password')
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['error']
            ], 400);
        }

        // Відправляємо успішне сповіщення через NotificationService
        $this->notificationService->sendAuthSuccessNotification(
            $request->validated('token'),
            $result['user_info'] ?? []
        );

        return response()->json([
            'success' => true,
            'message' => 'Authentication successful'
        ]);
    }
}
```

### 2.7 Update NotificationService

**Extend Existing NotificationService:**
```php
// Add to existing app/Services/NotificationService.php

public function sendAuthSuccessNotification(string $token, array $userInfo): void
{
    try {
        // Отримуємо chat_id з токену
        $authToken = $this->authTokenRepository->findByToken($token);
        if (!$authToken) {
            return;
        }

        $chatId = $authToken->telegram_chat_id;
        $message = $this->buildAuthSuccessMessage($userInfo);

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'Markdown'
        ]);

    } catch (\Exception $e) {
        Log::error('Failed to send auth success notification', [
            'token' => substr($token, 0, 8) . '...',
            'error' => $e->getMessage()
        ]);
    }
}

private function buildAuthSuccessMessage(array $userInfo): string
{
    $message = "✅ *Успішна аутентифікація!*\n\n";
    
    if (!empty($userInfo['user_info']) && !isset($userInfo['user_info']['error'])) {
        $info = $userInfo['user_info'];
        $message .= "👤 *Особисті дані:*\n";
        $message .= "• ПІБ: " . ($info['fio'] ?? 'Н/Д') . "\n";
        $message .= "• Договір: " . ($info['dogovor'] ?? 'Н/Д') . "\n";
        $message .= "• Адреса: " . ($info['addr'] ?? 'Н/Д') . "\n\n";
    }

    if (!empty($userInfo['balance']) && !isset($userInfo['balance']['error'])) {
        $balance = $userInfo['balance'];
        $message .= "💰 *Баланс:* " . ($balance['balance'] ?? 'Н/Д') . " грн\n\n";
    }

    if (!empty($userInfo['tariff']) && !isset($userInfo['tariff']['error'])) {
        $tariff = $userInfo['tariff'];
        $message .= "📋 *Тарифний план:*\n";
        $message .= "• Назва: " . ($tariff['tariff_name'] ?? 'Н/Д') . "\n";
        $message .= "• Вартість: " . ($tariff['tariff_value'] ?? 'Н/Д') . " грн\n\n";
    }

    $message .= "🎛 Використовуйте команди бота для управління послугами.";
    
    return $message;
}
```

### 2.8 Register Services in Service Provider

**Create or Update ServiceProvider:**
```php
// app/Providers/TelegramAuthServiceProvider.php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Repositories\AuthTokenRepository;

class TelegramAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            AuthTokenRepositoryInterface::class,
            AuthTokenRepository::class
        );
    }
}
```

**Register in config/app.php:**
```php
'providers' => [
    // ...
    App\Providers\TelegramAuthServiceProvider::class,
],
```

### 2.9 Add Routes

**Update routes/web.php:**
```php
// routes/web.php
use App\Http\Controllers\TelegramAuthController;

Route::get('/telegram-auth', [TelegramAuthController::class, 'showAuthForm'])
    ->name('telegram.auth.form');
    
Route::post('/telegram-auth', [TelegramAuthController::class, 'authenticate'])
    ->name('telegram.auth.submit');
```

---

## 🎨 Phase 3: Frontend Mini Web App

### Архітектура Frontend Частини

Фронтенд частина Mini Web App організована за принципом розділення відповідальностей:

```
resources/
├── views/telegram-auth/
│   ├── layout.blade.php          # Базовий шаблон з Bootstrap
│   ├── form.blade.php             # Основна форма авторизації
│   └── components/
│       ├── form-input.blade.php   # Компонент input поля
│       └── alert.blade.php        # Компонент повідомлень
├── js/telegram-auth/
│   ├── app.js                     # Головний JS модуль
│   ├── telegram-integration.js    # Telegram Web App API
│   ├── form-handler.js           # Обробка форми
│   ├── validation.js             # Клієнтська валідація
│   └── ui-helpers.js             # UI утиліти
├── css/telegram-auth/
│   ├── app.scss                  # Головний стиль файл
│   ├── components/
│   │   ├── _form.scss            # Стилі форми
│   │   ├── _alerts.scss          # Стилі повідомлень
│   │   └── _buttons.scss         # Стилі кнопок
│   └── themes/
│       ├── _telegram-dark.scss   # Темна тема Telegram
│       └── _telegram-light.scss  # Світла тема Telegram
```

### 3.1 Створення Структури Директорій

**Створення директорій:**
```bash
# Створюємо структуру для Blade шаблонів
mkdir -p resources/views/telegram-auth/components

# Створюємо структуру для JavaScript
mkdir -p resources/js/telegram-auth

# Створюємо структуру для стилів
mkdir -p resources/css/telegram-auth/components
mkdir -p resources/css/telegram-auth/themes
```

### 3.2 Базовий Layout з Bootstrap

**Створення базового шаблону:**
```bash
touch resources/views/telegram-auth/layout.blade.php
```

**Layout Implementation:**
```html
<!-- resources/views/telegram-auth/layout.blade.php -->
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Telegram Auth - Dominet ISP')</title>
    
    <!-- Telegram Web App Script (завжди перший) -->
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    @vite(['resources/css/telegram-auth/app.scss'])
    
    @yield('head')
</head>
<body class="telegram-auth-body">
    <!-- Main Content -->
    <main class="main-container">
        @yield('content')
    </main>
    
    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    @vite(['resources/js/telegram-auth/app.js'])
    
    @yield('scripts')
</body>
</html>
```

### 3.3 Компоненти Blade

**Компонент Input поля:**
```bash
touch resources/views/telegram-auth/components/form-input.blade.php
```

```html
<!-- resources/views/telegram-auth/components/form-input.blade.php -->
@props([
    'label' => '',
    'name' => '',
    'type' => 'text',
    'placeholder' => '',
    'required' => false,
    'autocomplete' => '',
    'icon' => ''
])

<div class="form-floating mb-3">
    <input 
        type="{{ $type }}"
        class="form-control telegram-input @error($name) is-invalid @enderror"
        id="{{ $name }}"
        name="{{ $name }}"
        placeholder="{{ $placeholder }}"
        value="{{ old($name) }}"
        @if($required) required @endif
        @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        {{ $attributes }}
    >
    <label for="{{ $name }}" class="form-label telegram-label">
        @if($icon)
            <i class="bi bi-{{ $icon }} me-2"></i>
        @endif
        {{ $label }}
    </label>
    
    @error($name)
        <div class="invalid-feedback">
            {{ $message }}
        </div>
    @enderror
</div>
```

**Компонент Alert:**
```bash
touch resources/views/telegram-auth/components/alert.blade.php
```

```html
<!-- resources/views/telegram-auth/components/alert.blade.php -->
@props([
    'type' => 'info',
    'icon' => '',
    'dismissible' => false
])

<div class="alert alert-{{ $type }} telegram-alert @if($dismissible) alert-dismissible fade show @endif" 
     id="{{ $attributes->get('id') }}" 
     style="display: none;"
     {{ $attributes->except('id') }}>
    
    @if($icon)
        <i class="bi bi-{{ $icon }} me-2"></i>
    @endif
    
    <span class="alert-content">{{ $slot }}</span>
    
    @if($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрити"></button>
    @endif
</div>
```

### 3.4 Головна Форма Авторизації

**Створення форми:**
```bash
touch resources/views/telegram-auth/form.blade.php
```

**Form Template:**
```html
<!-- resources/views/telegram-auth/form.blade.php -->
@extends('telegram-auth.layout')

@section('title', 'Вхід в особистий кабінет')

@section('content')
<div class="container-fluid h-100">
    <div class="row h-100 justify-content-center align-items-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-4">
            <div class="card telegram-card shadow-lg">
                <div class="card-header text-center telegram-card-header">
                    <div class="mb-3">
                        <i class="bi bi-shield-lock-fill display-4 text-primary"></i>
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
                    <form id="authForm" novalidate>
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
```

### 3.5 JavaScript Модулі

**Головний JavaScript файл:**
```bash
touch resources/js/telegram-auth/app.js
```

**App.js Implementation:**
```javascript
// resources/js/telegram-auth/app.js

import './telegram-integration.js';
import './form-handler.js';
import './validation.js';
import './ui-helpers.js';

// Ініціалізація після завантаження DOM
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Telegram Auth App initialized');
    
    // Ініціалізація Telegram Web App
    if (window.TelegramAuth) {
        window.TelegramAuth.init();
    }
    
    // Ініціалізація форми
    if (window.TelegramFormHandler) {
        window.TelegramFormHandler.init();
    }
});
```

**Telegram Integration Module:**
```bash
touch resources/js/telegram-auth/telegram-integration.js
```

```javascript
// resources/js/telegram-auth/telegram-integration.js

class TelegramIntegration {
    constructor() {
        this.tg = window.Telegram?.WebApp;
        this.isInitialized = false;
    }
    
    init() {
        if (!this.tg) {
            console.error('❌ Telegram Web App not available');
            return false;
        }
        
        try {
            // Налаштовуємо Web App
            this.tg.ready();
            this.tg.expand();
            
            // Встановлюємо теми
            this.setupThemes();
            
            // Налаштовуємо haptic feedback
            this.setupHapticFeedback();
            
            // Логування для дебагу
            this.logDebugInfo();
            
            this.isInitialized = true;
            console.log('✅ Telegram Web App initialized successfully');
            
            return true;
        } catch (error) {
            console.error('❌ Failed to initialize Telegram Web App:', error);
            return false;
        }
    }
    
    setupThemes() {
        const colorScheme = this.tg.colorScheme || 'light';
        document.documentElement.setAttribute('data-theme', colorScheme);
        
        // Встановлюємо кольори відповідно до теми Telegram
        if (this.tg.themeParams) {
            const params = this.tg.themeParams;
            const root = document.documentElement;
            
            if (params.bg_color) {
                root.style.setProperty('--tg-theme-bg-color', params.bg_color);
            }
            if (params.secondary_bg_color) {
                root.style.setProperty('--tg-theme-secondary-bg-color', params.secondary_bg_color);
            }
            if (params.text_color) {
                root.style.setProperty('--tg-theme-text-color', params.text_color);
            }
            if (params.hint_color) {
                root.style.setProperty('--tg-theme-hint-color', params.hint_color);
            }
            if (params.button_color) {
                root.style.setProperty('--tg-theme-button-color', params.button_color);
            }
            if (params.button_text_color) {
                root.style.setProperty('--tg-theme-button-text-color', params.button_text_color);
            }
        }
    }
    
    setupHapticFeedback() {
        this.haptic = {
            success: () => this.tg?.HapticFeedback?.notificationOccurred('success'),
            error: () => this.tg?.HapticFeedback?.notificationOccurred('error'),
            warning: () => this.tg?.HapticFeedback?.notificationOccurred('warning'),
            impact: (style = 'medium') => this.tg?.HapticFeedback?.impactOccurred(style),
            selection: () => this.tg?.HapticFeedback?.selectionChanged()
        };
    }
    
    logDebugInfo() {
        if (this.tg.initDataUnsafe?.user) {
            console.log('👤 Telegram User:', this.tg.initDataUnsafe.user);
        }
        console.log('🎨 Color Scheme:', this.tg.colorScheme);
        console.log('📱 Platform:', this.tg.platform);
        console.log('📏 Viewport Height:', this.tg.viewportHeight);
    }
    
    close() {
        if (this.tg) {
            this.tg.close();
        }
    }
    
    showAlert(message) {
        if (this.tg) {
            this.tg.showAlert(message);
        }
    }
    
    showConfirm(message, callback) {
        if (this.tg) {
            this.tg.showConfirm(message, callback);
        }
    }
}

// Створюємо глобальний екземпляр
window.TelegramAuth = new TelegramIntegration();
```

**Form Handler Module:**
```bash
touch resources/js/telegram-auth/form-handler.js
```

```javascript
// resources/js/telegram-auth/form-handler.js

class FormHandler {
    constructor() {
        this.form = null;
        this.submitBtn = null;
        this.isSubmitting = false;
    }
    
    init() {
        this.form = document.getElementById('authForm');
        this.submitBtn = document.getElementById('submitBtn');
        
        if (!this.form) {
            console.error('❌ Auth form not found');
            return false;
        }
        
        this.bindEvents();
        this.setupAutoFocus();
        this.setupEnterKeyNavigation();
        
        console.log('✅ Form handler initialized');
        return true;
    }
    
    bindEvents() {
        this.form.addEventListener('submit', this.handleSubmit.bind(this));
        
        // Очистка помилок при введенні
        const inputs = this.form.querySelectorAll('input[type="text"], input[type="password"]');
        inputs.forEach(input => {
            input.addEventListener('input', this.clearMessages.bind(this));
        });
    }
    
    async handleSubmit(event) {
        event.preventDefault();
        
        if (this.isSubmitting) {
            return;
        }
        
        this.clearMessages();
        
        // Валідація
        if (!window.TelegramValidation?.validateForm(this.form)) {
            return;
        }
        
        this.isSubmitting = true;
        this.setLoadingState(true);
        
        try {
            const formData = new FormData(this.form);
            const data = Object.fromEntries(formData.entries());
            
            const response = await this.submitForm(data);
            
            if (response.success) {
                this.handleSuccess(response);
            } else {
                this.handleError(response.error || 'Помилка аутентифікації');
            }
            
        } catch (error) {
            console.error('❌ Form submission error:', error);
            this.handleError('Помилка з\'єднання. Спробуйте ще раз.');
        } finally {
            this.isSubmitting = false;
            this.setLoadingState(false);
        }
    }
    
    async submitForm(data) {
        const response = await fetch('/telegram-auth', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify(data)
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        return await response.json();
    }
    
    handleSuccess(response) {
        window.TelegramUIHelpers?.showSuccess(
            '✅ Успішно увійшли! Інформацію надіслано в чат.'
        );
        
        // Haptic feedback
        window.TelegramAuth?.haptic.success();
        
        // Очищуємо форму
        this.form.reset();
        
        // Закриваємо через 2 секунди
        setTimeout(() => {
            window.TelegramAuth?.close();
        }, 2000);
    }
    
    handleError(message) {
        window.TelegramUIHelpers?.showError(message);
        window.TelegramAuth?.haptic.error();
    }
    
    setLoadingState(loading) {
        const spinner = document.getElementById('btnSpinner');
        const btnIcon = document.getElementById('btnIcon');
        const btnText = document.getElementById('btnText');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        if (loading) {
            this.submitBtn.disabled = true;
            spinner?.style.setProperty('display', 'inline-block');
            btnIcon?.style.setProperty('display', 'none');
            btnText.textContent = 'Входимо...';
            loadingSpinner?.style.setProperty('display', 'block');
        } else {
            this.submitBtn.disabled = false;
            spinner?.style.setProperty('display', 'none');
            btnIcon?.style.setProperty('display', 'inline');
            btnText.textContent = 'Увійти';
            loadingSpinner?.style.setProperty('display', 'none');
        }
    }
    
    clearMessages() {
        window.TelegramUIHelpers?.hideMessages();
    }
    
    setupAutoFocus() {
        const firstInput = this.form.querySelector('input[type="text"], input[type="email"]');
        if (firstInput) {
            setTimeout(() => {
                firstInput.focus();
            }, 100);
        }
    }
    
    setupEnterKeyNavigation() {
        const inputs = this.form.querySelectorAll('input');
        
        inputs.forEach((input, index) => {
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    
                    if (index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    } else {
                        this.form.requestSubmit();
                    }
                }
            });
        });
    }
}

// Створюємо глобальний екземпляр
window.TelegramFormHandler = new FormHandler();
```

**Validation Module:**
```bash
touch resources/js/telegram-auth/validation.js
```

```javascript
// resources/js/telegram-auth/validation.js

class ValidationHelper {
    constructor() {
        this.rules = {
            login: {
                required: true,
                minLength: 2,
                maxLength: 100
            },
            password: {
                required: true,
                minLength: 3,
                maxLength: 100
            }
        };
    }
    
    validateForm(form) {
        const formData = new FormData(form);
        const errors = [];
        
        // Валідація логіну
        const login = formData.get('login')?.trim();
        if (!this.validateField('login', login)) {
            errors.push(this.getFieldError('login', login));
        }
        
        // Валідація пароля
        const password = formData.get('password')?.trim();
        if (!this.validateField('password', password)) {
            errors.push(this.getFieldError('password', password));
        }
        
        // Показуємо перші помилки
        if (errors.length > 0) {
            window.TelegramUIHelpers?.showError(errors[0]);
            this.focusErrorField(form, errors[0]);
            return false;
        }
        
        return true;
    }
    
    validateField(fieldName, value) {
        const rule = this.rules[fieldName];
        if (!rule) return true;
        
        // Required validation
        if (rule.required && (!value || value.length === 0)) {
            return false;
        }
        
        // Min length validation
        if (rule.minLength && value && value.length < rule.minLength) {
            return false;
        }
        
        // Max length validation
        if (rule.maxLength && value && value.length > rule.maxLength) {
            return false;
        }
        
        return true;
    }
    
    getFieldError(fieldName, value) {
        const rule = this.rules[fieldName];
        const fieldLabel = this.getFieldLabel(fieldName);
        
        if (!value || value.length === 0) {
            return `Будь ласка, введіть ${fieldLabel.toLowerCase()}`;
        }
        
        if (rule.minLength && value.length < rule.minLength) {
            return `${fieldLabel} має містити принаймні ${rule.minLength} символи`;
        }
        
        if (rule.maxLength && value.length > rule.maxLength) {
            return `${fieldLabel} не може перевищувати ${rule.maxLength} символів`;
        }
        
        return `Некоректний ${fieldLabel.toLowerCase()}`;
    }
    
    getFieldLabel(fieldName) {
        const labels = {
            login: 'Логін',
            password: 'Пароль'
        };
        
        return labels[fieldName] || fieldName;
    }
    
    focusErrorField(form, errorMessage) {
        let fieldToFocus = null;
        
        if (errorMessage.toLowerCase().includes('логін')) {
            fieldToFocus = form.querySelector('[name="login"]');
        } else if (errorMessage.toLowerCase().includes('пароль')) {
            fieldToFocus = form.querySelector('[name="password"]');
        }
        
        if (fieldToFocus) {
            fieldToFocus.focus();
            fieldToFocus.select();
        }
    }
    
    // Real-time validation
    setupRealTimeValidation(form) {
        const inputs = form.querySelectorAll('input[name="login"], input[name="password"]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', () => {
                this.validateSingleField(input);
            });
            
            input.addEventListener('input', () => {
                // Очистка помилки при введенні
                this.clearFieldError(input);
            });
        });
    }
    
    validateSingleField(input) {
        const fieldName = input.name;
        const value = input.value.trim();
        
        if (!this.validateField(fieldName, value)) {
            this.showFieldError(input, this.getFieldError(fieldName, value));
            return false;
        }
        
        this.clearFieldError(input);
        return true;
    }
    
    showFieldError(input, message) {
        input.classList.add('is-invalid');
        
        let feedback = input.parentNode.querySelector('.invalid-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            input.parentNode.appendChild(feedback);
        }
        
        feedback.textContent = message;
    }
    
    clearFieldError(input) {
        input.classList.remove('is-invalid');
        
        const feedback = input.parentNode.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = '';
        }
    }
}

// Створюємо глобальний екземпляр
window.TelegramValidation = new ValidationHelper();
```

**UI Helpers Module:**
```bash
touch resources/js/telegram-auth/ui-helpers.js
```

```javascript
// resources/js/telegram-auth/ui-helpers.js

class UIHelpers {
    constructor() {
        this.alertTimeout = null;
    }
    
    showError(message) {
        this.showAlert('errorAlert', message, 'danger');
        console.error('🔴', message);
    }
    
    showSuccess(message) {
        this.showAlert('successAlert', message, 'success');
        console.log('🟢', message);
    }
    
    showInfo(message) {
        this.showAlert('infoAlert', message, 'info');
        console.log('🔵', message);
    }
    
    showAlert(alertId, message, type) {
        const alert = document.getElementById(alertId);
        if (!alert) {
            console.error(`❌ Alert element #${alertId} not found`);
            return;
        }
        
        // Ховаємо всі інші алерти
        this.hideMessages();
        
        // Знаходимо контент
        const alertContent = alert.querySelector('.alert-content');
        if (alertContent) {
            alertContent.textContent = message;
        } else {
            alert.innerHTML = message;
        }
        
        // Показуємо алерт
        alert.style.display = 'block';
        
        // Додаємо анімацію появи
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-10px)';
        alert.style.transition = 'all 0.3s ease';
        
        setTimeout(() => {
            alert.style.opacity = '1';
            alert.style.transform = 'translateY(0)';
        }, 10);
        
        // Автоприховування для success повідомлень
        if (type === 'success') {
            this.setAutoHide(alert, 5000);
        }
        
        // Прокрутка до алерту
        alert.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'center' 
        });
    }
    
    hideMessages() {
        const alerts = document.querySelectorAll('.telegram-alert');
        alerts.forEach(alert => {
            alert.style.display = 'none';
        });
        
        // Очищуємо таймер
        if (this.alertTimeout) {
            clearTimeout(this.alertTimeout);
            this.alertTimeout = null;
        }
    }
    
    setAutoHide(element, delay) {
        this.alertTimeout = setTimeout(() => {
            this.hideAlert(element);
        }, delay);
    }
    
    hideAlert(element) {
        element.style.transition = 'all 0.3s ease';
        element.style.opacity = '0';
        element.style.transform = 'translateY(-10px)';
        
        setTimeout(() => {
            element.style.display = 'none';
        }, 300);
    }
    
    showLoader(show = true) {
        const loader = document.getElementById('loadingSpinner');
        if (loader) {
            loader.style.display = show ? 'block' : 'none';
        }
    }
    
    disableForm(form, disabled = true) {
        const inputs = form.querySelectorAll('input, button, select, textarea');
        inputs.forEach(input => {
            input.disabled = disabled;
        });
    }
    
    // Утиліти для роботи з Bootstrap
    showModal(modalId) {
        const modalElement = document.getElementById(modalId);
        if (modalElement && window.bootstrap) {
            const modal = new bootstrap.Modal(modalElement);
            modal.show();
        }
    }
    
    hideModal(modalId) {
        const modalElement = document.getElementById(modalId);
        if (modalElement && window.bootstrap) {
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) {
                modal.hide();
            }
        }
    }
    
    showTooltip(element, message, placement = 'top') {
        if (window.bootstrap) {
            element.setAttribute('title', message);
            const tooltip = new bootstrap.Tooltip(element, {
                placement: placement
            });
            tooltip.show();
            
            setTimeout(() => {
                tooltip.hide();
            }, 3000);
        }
    }
    
    // Додаткові утиліти
    copyToClipboard(text) {
        if (navigator.clipboard) {
            return navigator.clipboard.writeText(text);
        } else {
            // Fallback для старих браузерів
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            return Promise.resolve();
        }
    }
    
    formatError(error) {
        if (typeof error === 'string') {
            return error;
        }
        
        if (error.message) {
            return error.message;
        }
        
        return 'Невідома помилка';
    }
    
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
}

// Створюємо глобальний екземпляр
window.TelegramUIHelpers = new UIHelpers();
```

### 3.6 Стилі CSS/SCSS

**Головний стиль файл:**
```bash
touch resources/css/telegram-auth/app.scss
```

**SCSS Implementation:**
```scss
// resources/css/telegram-auth/app.scss

// Імпорт компонентів
@import 'themes/telegram-light';
@import 'themes/telegram-dark';
@import 'components/form';
@import 'components/alerts';
@import 'components/buttons';

// Змінні для Telegram Web App
:root {
    --tg-theme-bg-color: #ffffff;
    --tg-theme-secondary-bg-color: #f8f9fa;
    --tg-theme-text-color: #000000;
    --tg-theme-hint-color: #6c757d;
    --tg-theme-button-color: #0d6efd;
    --tg-theme-button-text-color: #ffffff;
    --tg-theme-subtitle-text-color: #6c757d;
}

// Основні стилі
.telegram-auth-body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
    background: linear-gradient(135deg, var(--tg-theme-bg-color) 0%, var(--tg-theme-secondary-bg-color) 100%);
    min-height: 100vh;
    padding: 0;
    margin: 0;
}

.main-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

// Кастомізація Bootstrap під Telegram
.telegram-card {
    border: none;
    border-radius: 1rem;
    background: var(--tg-theme-secondary-bg-color);
    color: var(--tg-theme-text-color);
    max-width: 400px;
    width: 100%;
    
    .card-header {
        background: transparent;
        border-bottom: 1px solid rgba(0,0,0,.125);
        padding: 2rem 1.5rem 1rem;
        
        h1 {
            color: var(--tg-theme-text-color);
            font-weight: 600;
        }
        
        .text-muted {
            color: var(--tg-theme-hint-color) !important;
        }
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    .card-footer {
        background: transparent;
        border-top: 1px solid rgba(0,0,0,.125);
        padding: 1rem 1.5rem;
        
        .text-muted {
            color: var(--tg-theme-subtitle-text-color) !important;
        }
    }
}

// Responsive дизайн
@media (max-width: 576px) {
    .main-container {
        padding: 0.5rem;
    }
    
    .telegram-card {
        .card-header {
            padding: 1.5rem 1rem 0.5rem;
        }
        
        .card-body {
            padding: 1rem;
        }
        
        .card-footer {
            padding: 0.75rem 1rem;
        }
    }
}
```

**Стилі компонентів:**
```bash
touch resources/css/telegram-auth/components/_form.scss
```

```scss
// resources/css/telegram-auth/components/_form.scss

.telegram-input {
    background-color: var(--tg-theme-bg-color);
    border-color: var(--tg-theme-hint-color);
    color: var(--tg-theme-text-color);
    
    &:focus {
        border-color: var(--tg-theme-button-color);
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        background-color: var(--tg-theme-bg-color);
        color: var(--tg-theme-text-color);
    }
    
    &::placeholder {
        color: var(--tg-theme-hint-color);
        opacity: 0.7;
    }
}

.telegram-label {
    color: var(--tg-theme-hint-color);
    
    .bi {
        opacity: 0.7;
    }
}

// Form validation styles
.was-validated .telegram-input:valid {
    border-color: #198754;
}

.was-validated .telegram-input:invalid {
    border-color: #dc3545;
}
```

```bash
touch resources/css/telegram-auth/components/_alerts.scss
```

```scss
// resources/css/telegram-auth/components/_alerts.scss

.telegram-alert {
    border: none;
    border-radius: 0.75rem;
    
    &.alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        
        .bi {
            color: #b02a37;
        }
    }
    
    &.alert-success {
        background-color: #d1e7dd;
        color: #0f5132;
        
        .bi {
            color: #146c43;
        }
    }
    
    &.alert-info {
        background-color: #cff4fc;
        color: #055160;
        
        .bi {
            color: #0c63e4;
        }
    }
    
    .alert-content {
        font-weight: 500;
    }
}
```

```bash
touch resources/css/telegram-auth/components/_buttons.scss
```

```scss
// resources/css/telegram-auth/components/_buttons.scss

.telegram-submit-btn {
    background-color: var(--tg-theme-button-color);
    border-color: var(--tg-theme-button-color);
    color: var(--tg-theme-button-text-color);
    font-weight: 600;
    padding: 0.75rem 1.5rem;
    border-radius: 0.75rem;
    transition: all 0.2s ease;
    
    &:hover:not(:disabled) {
        background-color: var(--tg-theme-button-color);
        border-color: var(--tg-theme-button-color);
        opacity: 0.9;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    &:active {
        transform: translateY(0);
    }
    
    &:disabled {
        opacity: 0.65;
        transform: none;
        cursor: not-allowed;
    }
    
    .spinner-border-sm {
        width: 1rem;
        height: 1rem;
    }
}
```

**Теми для Telegram:**
```bash
touch resources/css/telegram-auth/themes/_telegram-light.scss
touch resources/css/telegram-auth/themes/_telegram-dark.scss
```

```scss
// resources/css/telegram-auth/themes/_telegram-light.scss
[data-theme="light"] {
    --tg-theme-bg-color: #ffffff;
    --tg-theme-secondary-bg-color: #f8f9fa;
    --tg-theme-text-color: #000000;
    --tg-theme-hint-color: #6c757d;
    --tg-theme-button-color: #0d6efd;
    --tg-theme-button-text-color: #ffffff;
    --tg-theme-subtitle-text-color: #6c757d;
}
```

```scss
// resources/css/telegram-auth/themes/_telegram-dark.scss
[data-theme="dark"] {
    --tg-theme-bg-color: #212529;
    --tg-theme-secondary-bg-color: #343a40;
    --tg-theme-text-color: #ffffff;
    --tg-theme-hint-color: #adb5bd;
    --tg-theme-button-color: #0d6efd;
    --tg-theme-button-text-color: #ffffff;
    --tg-theme-subtitle-text-color: #adb5bd;
}
```

---

## 🤖 Phase 4: Telegram Bot Integration

### 4.1 Create Authentication Action

**Generate Action:**
```bash
php artisan make:action AuthenticationAction
```

**Action Implementation:**
```php
// app/Actions/AuthenticationAction.php
<?php

namespace App\Actions;

use App\Services\TelegramAuthService;
use App\Services\TelegramBotService;
use App\Services\TelegramKeyboardService;
use App\Models\User;
use App\Enums\BotType;

class AuthenticationAction
{
    public function __construct(
        private readonly TelegramAuthService $authService,
        private readonly TelegramBotService $botService,
        private readonly TelegramKeyboardService $keyboardService
    ) {}

    public function handleAuthCommand(string $chatId): void
    {
        try {
            $authUrl = $this->authService->generateAuthUrl($chatId);
            
            // Отримуємо дані з TelegramKeyboardService
            $buttonData = $this->keyboardService->getButtonWithDescription('login', BotType::FEEDBACK);
            
            // Додаємо web_app URL до клавіатури
            $keyboard = $buttonData['keyboard'];
            if (isset($keyboard['inline_keyboard'][0][0])) {
                $keyboard['inline_keyboard'][0][0]['web_app'] = ['url' => $authUrl];
            }

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $chatId,
                'text' => $buttonData['description'],
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($keyboard)
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to handle auth command', [
                'chat_id' => $chatId,
                'error' => $e->getMessage()
            ]);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Виникла помилка. Спробуйте пізніше або зверніться до підтримки.'
            ]);
        }
    }

    public function handleBalanceCommand(string $chatId): void
    {
        $user = User::where('telegram_chat_id', $chatId)->first();
        
        if (!$user || !$user->hasActiveAccount()) {
            $this->handleAuthCommand($chatId);
            return;
        }

        try {
            $balance = $this->authService->getUserBalance($chatId);
            
            if (isset($balance['error'])) {
                $this->sendAuthRequiredMessage($chatId);
                return;
            }

            // Отримуємо дані з TelegramKeyboardService
            $buttonData = $this->keyboardService->getButtonWithDescription('balance', BotType::FEEDBACK);
            
            // Замінюємо плейсхолдер балансу в описі
            $message = str_replace('{{balance}}', ($balance['balance'] ?? 'Н/Д'), $buttonData['description']);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($buttonData['keyboard'])
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to get balance', [
                'chat_id' => $chatId,
                'error' => $e->getMessage()
            ]);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Не вдалося отримати інформацію про баланс. Спробуйте пізніше.'
            ]);
        }
    }

    public function handleAccountCommand(string $chatId): void
    {
        $user = User::where('telegram_chat_id', $chatId)->first();
        
        if (!$user || !$user->hasActiveAccount()) {
            $this->handleAuthCommand($chatId);
            return;
        }

        try {
            $accountInfo = $this->authService->getUserAccountInfo($chatId);
            
            if (isset($accountInfo['error'])) {
                $this->sendAuthRequiredMessage($chatId);
                return;
            }

            // Отримуємо дані з TelegramKeyboardService
            $buttonData = $this->keyboardService->getButtonWithDescription('account', BotType::FEEDBACK);
            
            // Формуємо дані для підстановки в шаблон
            $services = $accountInfo['services'] ?? [];
            $servicesText = $this->formatServicesText($services);
            $authUrl = $this->authService->generateAuthUrl($chatId);
            
            // Замінюємо плейсхолдери в описі
            $message = str_replace([
                '{{balance}}',
                '{{services}}',
                '{{auth_url}}'
            ], [
                ($accountInfo['balance'] ?? 'Н/Д'),
                $servicesText,
                $authUrl
            ], $buttonData['description']);

            // Додаємо web_app URL до клавіатури
            $keyboard = $buttonData['keyboard'];
            if (isset($keyboard['inline_keyboard'][0][1])) {
                $keyboard['inline_keyboard'][0][1]['web_app'] = ['url' => $authUrl];
            }

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($keyboard)
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to get account info', [
                'chat_id' => $chatId,
                'error' => $e->getMessage()
            ]);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $chatId,
                'text' => '❌ Не вдалося отримати інформацію про акаунт. Спробуйте пізніше.'
            ]);
        }
    }

    private function formatServicesText(array $services): string
    {
        if (empty($services)) {
            return "\n📋 У вас поки що немає активних послуг.\n\n";
        }

        $servicesText = "\n📋 *Ваші послуги:*\n\n";
        foreach ($services as $service) {
            $status = $service['status'] === 'active' ? '✅' : '⏸️';
            $servicesText .= "• {$status} {$service['name']}\n";
            $servicesText .= "  💰 Тариф: {$service['tariff']} грн/міс\n";
            if (isset($service['next_payment'])) {
                $servicesText .= "  📅 Наступний платіж: {$service['next_payment']}\n";
            }
            $servicesText .= "\n";
        }

        return $servicesText;
    }

    private function sendAuthRequiredMessage(string $chatId): void
    {
        // Отримуємо дані з TelegramKeyboardService
        $buttonData = $this->keyboardService->getButtonWithDescription('auth_required', BotType::FEEDBACK);

        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $chatId,
            'text' => $buttonData['description'],
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode($buttonData['keyboard'])
        ]);
    }
}
```

### 4.2 Create Menu JSON Files

**Create menu files for authentication commands:**

```bash
# Create directory if not exists
mkdir -p app/Menus/feedback
```

**Login Menu (`app/Menus/feedback/login.json`):**
```json
{
    "description": "🔐 *Вхід в особистий кабінет*\n\nДля доступу до інформації про ваші послуги натисніть кнопку нижче.\n\n🛡️ *Безпека:*\n• Дані передаються через захищене з'єднання\n• Паролі не зберігаються в історії чату\n• Автоматичне закриття сесії через 10 хвилин\n\n❓ Якщо у вас немає облікових даних, зверніться до служби підтримки.",
    "keyboard": {
        "inline_keyboard": [[
            {
                "text": "🔐 Увійти в особистий кабінет",
                "callback_data": "login_cabinet"
            }
        ]]
    }
}
```

**Balance Menu (`app/Menus/feedback/balance.json`):**
```json
{
    "description": "💰 *Ваш баланс*\n\n💵 Поточний баланс: *{{balance}} грн*\n\nℹ️ Для детальної інформації про послуги використовуйте /account",
    "keyboard": {
        "inline_keyboard": [[
            {
                "text": "📊 Детальніше",
                "callback_data": "account_details"
            },
            {
                "text": "💰 Поповнити",
                "callback_data": "topup_balance"
            }
        ]]
    }
}
```

**Account Menu (`app/Menus/feedback/account.json`):**
```json
{
    "description": "👤 *Особистий кабінет*\n\n💰 Поточний баланс: *{{balance}} грн*\n{{services}}\n🔗 Для детальнішої інформації скористайтеся веб-інтерфейсом.\n\n❓ Питання? Зверніться до /support",
    "keyboard": {
        "inline_keyboard": [[
            {
                "text": "💰 Поповнити баланс",
                "callback_data": "topup_balance"
            },
            {
                "text": "📊 Детальна статистика",
                "callback_data": "detailed_stats"
            }
        ]]
    }
}
```

**Auth Required Menu (`app/Menus/feedback/auth_required.json`):**
```json
{
    "description": "🔒 Для доступу до цієї інформації потрібна аутентифікація.\n\nВикористовуйте команду /login для входу в особистий кабінет.",
    "keyboard": {
        "inline_keyboard": [[
            {
                "text": "🔐 Увійти зараз",
                "callback_data": "login_now"
            }
        ]]
    }
}
```

**Update database with new menus:**
```bash
php artisan app:fill-database
```

### 4.3 Update Telegram Handler

**Update your TelegramFeedbackHandler:**
```php
// У твоєму TelegramFeedbackHandler
public function handleCommand(MessageUpdateDTO $dto): void
{
    $command = $dto->getText();
    $chatId = $dto->getChatId();

    switch ($command) {
        case '/start':
            $this->handleStartCommand($chatId);
            break;
            
        case '/login':
        case '/auth':
            $this->authAction->handleAuthCommand($chatId);
            break;
            
        case '/balance':
            $this->authAction->handleBalanceCommand($chatId);
            break;
            
        case '/account':
            $this->authAction->handleAccountCommand($chatId);
            break;
            
        // інші команди...
    }
}
```

---

## 🔒 Phase 5: Testing & Security

### 5.1 Create Feature Tests

**Generate Test:**
```bash
php artisan make:test TelegramAuthTest --feature
```

**Test Implementation:**
```php
// tests/Feature/TelegramAuthTest.php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\AuthToken;
use App\Models\User;
use App\Services\BillingApiFacade;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TelegramAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_form_displays_with_valid_token()
    {
        $token = AuthToken::generateForChatId('123456789');
        
        $response = $this->get('/telegram-auth?token=' . $token->token);
        
        $response->assertOk()
                ->assertSee('Вхід в кабінет')
                ->assertSee('Логін')
                ->assertSee('Пароль');
    }

    public function test_auth_fails_with_invalid_token()
    {
        $response = $this->get('/telegram-auth?token=invalid');
        
        $response->assertStatus(400);
    }

    public function test_authentication_with_valid_credentials()
    {
        $token = AuthToken::generateForChatId('123456789');
        
        // Mock BillingApiFacade
        $this->mock(BillingApiFacade::class, function ($mock) {
            $mock->shouldReceive('authenticateUser')
                 ->once()
                 ->andReturn(['success' => true]);
        });

        $response = $this->postJson('/telegram-auth', [
            'token' => $token->token,
            'login' => 'testuser',
            'password' => 'testpass'
        ]);

        $response->assertOk()
                ->assertJson(['success' => true]);
    }
}
```

### 5.2 Security Configuration

**Rate Limiting:**
```php
// routes/web.php
Route::middleware(['throttle:auth'])->group(function () {
    Route::get('/telegram-auth', [TelegramAuthController::class, 'showAuthForm']);
    Route::post('/telegram-auth', [TelegramAuthController::class, 'authenticate']);
});

// app/Providers/RouteServiceProvider.php
RateLimiter::for('auth', function (Request $request) {
    return Limit::perMinute(5)->by($request->ip());
});
```

**CORS Configuration:**
```php
// config/cors.php
'paths' => ['telegram-auth'],
'allowed_methods' => ['GET', 'POST'],
'allowed_origins' => ['https://web.telegram.org'],
```

**Security Headers:**
```php
// Add to .htaccess or nginx config
X-Frame-Options: DENY
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
```

### 5.3 Logging Configuration

**Add Auth Logging Channel:**
```php
// config/logging.php
'channels' => [
    'telegram_auth' => [
        'driver' => 'daily',
        'path' => storage_path('logs/telegram-auth.log'),
        'level' => 'info',
        'days' => 30,
    ],
],
```

### 5.4 Cleanup Job for Expired Tokens

**Generate Job:**
```bash
php artisan make:job CleanupExpiredAuthTokens
```

**Job Implementation:**
```php
// app/Jobs/CleanupExpiredAuthTokens.php
<?php

namespace App\Jobs;

use App\Models\AuthToken;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CleanupExpiredAuthTokens implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $deleted = AuthToken::where('expires_at', '<', Carbon::now())
                          ->orWhere('status', 'used')
                          ->delete();

        \Log::info('Cleaned up expired auth tokens', ['deleted' => $deleted]);
    }
}
```

**Schedule Cleanup:**
```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    $schedule->job(new CleanupExpiredAuthTokens())
             ->hourly();
}
```

### 3.7 Інтеграція з Vite Laravel Plugin

**Налаштування Vite конфігурації:**
```bash
touch vite.config.js  # якщо ще не існує
```

**Vite Configuration:**
```javascript
// vite.config.js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Основні ресурси
                'resources/css/app.css',
                'resources/js/app.js',
                
                // Telegram Auth ресурси
                'resources/css/telegram-auth/app.scss',
                'resources/js/telegram-auth/app.js',
            ],
            refresh: true,
        }),
    ],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources'),
            '@telegram-auth': path.resolve(__dirname, 'resources/js/telegram-auth'),
            '@css': path.resolve(__dirname, 'resources/css'),
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks: {
                    // Розділяємо vendor бібліотеки
                    'telegram-vendor': ['bootstrap'],
                    
                    // Розділяємо Telegram Auth модулі
                    'telegram-auth-core': [
                        'resources/js/telegram-auth/telegram-integration.js',
                        'resources/js/telegram-auth/ui-helpers.js'
                    ],
                    'telegram-auth-forms': [
                        'resources/js/telegram-auth/form-handler.js',
                        'resources/js/telegram-auth/validation.js'
                    ],
                },
            },
        },
    },
    css: {
        preprocessorOptions: {
            scss: {
                additionalData: `
                    @import "resources/css/telegram-auth/themes/_telegram-light.scss";
                    @import "resources/css/telegram-auth/themes/_telegram-dark.scss";
                `,
            },
        },
    },
    server: {
        hmr: {
            host: 'localhost',
        },
    },
});
```

**Оновлення Layout для підтримки Vite:**
```html
<!-- resources/views/telegram-auth/layout.blade.php -->
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Telegram Auth - Dominet ISP')</title>
    
    <!-- Telegram Web App Script (завжди перший) -->
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    <!-- Bootstrap CSS (тільки для development або як fallback) -->
    @if(app()->environment('local'))
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    @endif
    
    <!-- Vite Assets -->
    @vite(['resources/css/telegram-auth/app.scss'])
    
    @yield('head')
</head>
<body class="telegram-auth-body">
    <!-- Main Content -->
    <main class="main-container">
        @yield('content')
    </main>
    
    <!-- Bootstrap Bundle JS (тільки для development або як fallback) -->
    @if(app()->environment('local'))
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @endif
    
    <!-- Vite JavaScript -->
    @vite(['resources/js/telegram-auth/app.js'])
    
    @yield('scripts')
</body>
</html>
```

**Команди для збірки:**
```bash
# Development сервер
npm run dev

# Production збірка
npm run build

# Watch режим для розробки
npm run dev -- --watch
```

### 3.8 Переваги нової архітектури

**Модульність та підтримуваність:**
- ✅ Розділення відповідальностей між компонентами
- ✅ Легка навігація та розуміння коду  
- ✅ Простота тестування окремих модулів
- ✅ Можливість незалежного розвитку компонентів

**Производність:**
- ✅ Hot Module Replacement (HMR) для швидкої розробки
- ✅ Оптимізована збірка з code splitting
- ✅ Lazy loading для покращення швидкості завантаження
- ✅ Мінімізація та стиснення ресурсів

**Масштабованість:**
- ✅ Легке додавання нових модулів та компонентів
- ✅ Підтримка множинних тем та локалізації
- ✅ Готовність до інтеграції з іншими системами
- ✅ Можливість розширення функціональності

---

## 🚀 Deployment Checklist

### Pre-Deployment Requirements

- [ ] **SSL Certificate** - HTTPS обов'язковий для Telegram Web Apps
- [ ] **Domain configured** - pointing to your Laravel app
- [ ] **Environment variables** set correctly
- [ ] **Database migrations** run successfully
- [ ] **Queue worker** running for cleanup jobs

### Security Checklist

- [ ] **CSRF Protection** enabled
- [ ] **Rate limiting** configured
- [ ] **CORS policies** set
- [ ] **Security headers** configured
- [ ] **Error monitoring** (Sentry) set up
- [ ] **Log rotation** configured

### Testing Checklist

- [ ] **Local testing** with ngrok
- [ ] **Staging testing** with HTTPS
- [ ] **Mobile device testing** (iOS/Android)
- [ ] **Dark/Light theme** testing
- [ ] **Load testing** auth endpoints
- [ ] **Error handling** testing

### Monitoring Setup

- [ ] **Application monitoring** (New Relic/DataDog)
- [ ] **Error tracking** (Sentry)
- [ ] **Log aggregation** (ELK Stack)
- [ ] **Auth metrics** dashboard
- [ ] **Alert configuration** for failures

---

## ✅ Progress Tracking

### Phase 1: Infrastructure Setup
- [ ] Domain and SSL configured
- [ ] Laravel environment updated
- [ ] Auth tokens migration created
- [ ] Migration executed

### Phase 2: Backend API Development
- [ ] AuthToken model created
- [ ] TelegramAuthService implemented
- [ ] TelegramAuthController created
- [ ] Routes added

### Phase 3: Frontend Mini Web App
- [ ] Blade template directory created
- [ ] Auth form template implemented
- [ ] Telegram Web App integration tested
- [ ] UI/UX tested on mobile devices

### Phase 4: Telegram Bot Integration
- [ ] AuthenticationAction created
- [ ] Bot commands updated
- [ ] Command handlers implemented
- [ ] Integration tested

### Phase 5: Testing & Security
- [ ] Feature tests created
- [ ] Security configuration completed
- [ ] Logging configured
- [ ] Cleanup jobs scheduled
- [ ] Performance tested

### Deployment
- [ ] Staging deployment
- [ ] Production deployment
- [ ] Monitoring configured
- [ ] Documentation updated

---

## 📞 Support & Resources

### Telegram Web Apps Documentation
- [Official Telegram Web Apps Guide](https://core.telegram.org/bots/webapps)
- [Telegram Web App API Reference](https://core.telegram.org/bots/webapps#initializing-web-apps)

### Laravel Resources
- [Laravel Authentication](https://laravel.com/docs/authentication)
- [Laravel Validation](https://laravel.com/docs/validation)
- [Laravel Testing](https://laravel.com/docs/testing)

### Security Resources
- [OWASP Web Application Security](https://owasp.org/www-project-top-ten/)
- [Laravel Security Best Practices](https://laravel.com/docs/security)

---

**Created:** 2025-08-12  
**Version:** 1.0  
**Author:** Development Team  
**Status:** Ready for Implementation 🚀