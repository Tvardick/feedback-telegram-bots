# Dominet Telegram Bots

![Laravel](https://img.shields.io/badge/laravel-v12.x-red.svg)
![PHP](https://img.shields.io/badge/php-v8.2+-blue.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)

Система Telegram-ботів для інтернет-провайдера Dominet, що включає підтримку клієнтів, інформаційні послуги та автоматизовані нагадування про платежі.

## 📋 Зміст

- [Опис проекту](#опис-проекту)
- [Архітектура](#архітектура)
- [Встановлення](#встановлення)
- [Production Setup](#production-setup)
- [Конфігурація](#конфігурація)
- [Artisan команди](#artisan-команди)
- [Cron Jobs](#cron-jobs)
- [Testing](#testing)
- [API Documentation](#api-documentation)
- [Troubleshooting](#troubleshooting)

## 📖 Опис проекту

Проект складається з двох основних Telegram-ботів:

### 🤖 FeedbackBot (`@dominet_feedback_bot`)
- **Призначення**: Технічна підтримка клієнтів
- **Функції**:
  - Живий чат з операторами підтримки
  - Система тікетів та призначення операторів
  - Автоматичне закриття неактивних чатів
  - Статистика роботи персоналу
  - Групова робота операторів

### 📱 InformerBot (`@dominet_bot`)
- **Призначення**: Інформаційні послуги та особистий кабінет
- **Функції**:
  - Особистий кабінет з біллінговою інформацією
  - Автентифікація користувачів
  - Перегляд тарифів та балансу
  - Система нагадувань про платежі
  - Інформація про послуги компанії

### 💳 Payment Reminder System
- **Автоматичні нагадування**: За 3 дні та за 1 день до списання абонплати
- **Інтеграція з біллінгом**: Отримання даних про тарифи та баланс
- **Масштабування**: Оптимізовано для 10,000+ користувачів
- **Керування**: Повний контроль через особистий кабінет

## 🏗️ Архітектура

### Технічний стек
- **Backend**: Laravel 12, PHP 8.2+
- **Database**: SQLite (production: MySQL/PostgreSQL)
- **Cache**: Redis (predis)
- **Queue**: Database/Redis queue system
- **Telegram API**: irazasyed/telegram-bot-sdk

### Архітектурні паттерни
- **Service-Oriented Architecture (SOA)**
- **Repository Pattern** з інтерфейсами
- **Factory Pattern** для створення handlers
- **DTO Pattern** для типобезпечної передачі даних
- **Job/Queue Pattern** для асинхронної обробки

## 🚀 Встановлення

### Системні вимоги
- PHP 8.2+
- Composer 2.x
- Node.js 18+ & NPM
- Redis Server
- SQLite/MySQL/PostgreSQL

### Крок 1: Клонування та залежності
```bash
# Клонування репозиторію
git clone <repository-url>
cd dominet-telegram-bots

# Встановлення PHP залежностей
composer install

# Встановлення Node.js залежностей
npm install
```

### Крок 2: Конфігурація середовища
```bash
# Копіювання файлу середовища
cp .env.example .env

# Генерація application key
php artisan key:generate
```

### Крок 3: База даних
```bash
# Запуск міграцій
php artisan migrate

# Наповнення тестовими даними (development)
php artisan app:setup-testing --fresh
```

### Крок 4: Конфігурація Telegram
Відредагуйте `.env` файл:
```env
# Telegram Bot Tokens
TELEGRAM_INFORMER_BOT_TOKEN=your_informer_bot_token
TELEGRAM_FEEDBACK_BOT_TOKEN=your_feedback_bot_token

# Billing API Configuration
BILLING_API_URL=https://your-billing-api.com
BILLING_API_LOGIN=your_login
BILLING_API_PASSWORD=your_password

# Test User Configuration
TELEGRAM_TEST_USER_ID=your_test_user_uuid
```

### Крок 5: Наповнення меню
```bash
# Наповнення кнопок та описів для ботів
php artisan app:fill-database
```

## 🌐 Production Setup

### 1. Підготовка production середовища
```bash
# Production setup з реальними даними
php artisan app:setup-production --fresh

# Очистка та оптимізація кешів
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Компіляція frontend assets
npm run build
```

### 2. Web Server конфігурація

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/dominet-telegram-bots/public;
    
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    
    index index.php;
    
    charset utf-8;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }
    
    error_page 404 /index.php;
    
    location ~ \\.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\\.(?!well-known).* {
        deny all;
    }
}
```

### 3. SSL/HTTPS налаштування
```bash
# Використовуючи Let's Encrypt
sudo certbot --nginx -d your-domain.com
```

### 4. Process Manager (Supervisor)
Створіть `/etc/supervisor/conf.d/dominet-workers.conf`:
```ini
[program:dominet-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/dominet-telegram-bots/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/dominet-telegram-bots/storage/logs/worker.log
stopwaitsecs=3600
```

Запуск:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start dominet-worker:*
```

### 5. Файлові дозволи
```bash
# Основні файли - власник your_username для git операцій, група www-data для веб-сервера
sudo chown -R your_username:www-data /path/to/dominet-telegram-bots

# Основні файли - читання для всіх
sudo chmod -R 755 /path/to/dominet-telegram-bots

# Storage та cache папки повинні мати запис для www-data
sudo chmod -R 775 /path/to/dominet-telegram-bots/storage
sudo chmod -R 775 /path/to/dominet-telegram-bots/bootstrap/cache

# Git папка - повний доступ для власника (для git операцій)
sudo chmod -R 700 /path/to/dominet-telegram-bots/.git
sudo chown -R your_username:your_username /path/to/dominet-telegram-bots/.git
```

**Важливо**: Замініть `your_username` на ваше реальне ім'я користувача. Така конфігурація дозволяє:
- Робити git операції під вашим користувачем
- Веб-серверу (www-data) читати файли та писати в storage/cache
- Зберігати безпеку git репозиторію

## ⚙️ Конфігурація

### Основні файли конфігурації

#### `config/telegram.php`
```php
return [
    'informer_bot' => [
        'token' => env('TELEGRAM_INFORMER_BOT_TOKEN'),
        'webhook_url' => env('TELEGRAM_INFORMER_WEBHOOK_URL'),
    ],
    'feedback_bot' => [
        'token' => env('TELEGRAM_FEEDBACK_BOT_TOKEN'),
        'webhook_url' => env('TELEGRAM_FEEDBACK_WEBHOOK_URL'),
    ],
    'test' => [
        'user_id' => env('TELEGRAM_TEST_USER_ID'),
    ],
];
```

#### Webhook налаштування
```bash
# Встановлення webhooks для ботів
curl -X POST "https://api.telegram.org/bot<INFORMER_BOT_TOKEN>/setWebhook" \\
     -H "Content-Type: application/json" \\
     -d '{"url": "https://your-domain.com/api/telegram/informer"}'

curl -X POST "https://api.telegram.org/bot<FEEDBACK_BOT_TOKEN>/setWebhook" \\
     -H "Content-Type: application/json" \\
     -d '{"url": "https://your-domain.com/api/telegram/feedback"}'
```

## 🔧 Artisan команди

### Основні команди

#### `app:setup-production`
Налаштування production середовища з реальними даними
```bash
php artisan app:setup-production [--fresh]

# Options:
# --fresh    Очистити всі дані перед налаштуванням
```

#### `app:setup-testing`
Налаштування testing середовища з тестовими даними
```bash
php artisan app:setup-testing [--fresh]

# Options:
# --fresh    Очистити всі дані перед налаштуванням
```

#### `app:fill-database`
Наповнення таблиць кнопок та описів з JSON файлів
```bash
php artisan app:fill-database [--bot=BOT_TYPE]

# Options:
# --bot      Конкретний тип бота (informer/feedback)

# Examples:
php artisan app:fill-database --bot=informer
php artisan app:fill-database --bot=feedback
```

### Payment Reminder команди

#### `reminders:process`
Основна команда для обробки нагадувань про платежі
```bash
php artisan reminders:process [options]

# Options:
# --chunk=100        Кількість користувачів для обробки за раз
# --dry-run          Тестовий запуск без відправки нагадувань
# --force-update     Примусове оновлення біллінгових даних для всіх користувачів
# --stats            Показати статистику обробки
# -v, -vv, -vvv      Рівні деталізації логування

# Examples:
php artisan reminders:process --dry-run --stats
php artisan reminders:process --force-update --chunk=50
php artisan reminders:process --stats -vvv
```

### Допоміжні команди

#### `billing:cache-clear`
Очищення кешу біллінгової системи
```bash
php artisan billing:cache-clear
```

## ⏰ Cron Jobs

### Налаштування автоматичних завдань
Додайте у crontab (`crontab -e`):

```bash
# Payment Reminders - щодня о 10:00
0 10 * * * cd /path/to/dominet-telegram-bots && php artisan reminders:process >> /dev/null 2>&1

# Clean expired auth tokens - щодня о 02:00
0 2 * * * cd /path/to/dominet-telegram-bots && php artisan auth:clear-resets >> /dev/null 2>&1

# Laravel Scheduler - кожну хвилину
* * * * * cd /path/to/dominet-telegram-bots && php artisan schedule:run >> /dev/null 2>&1

# Clear expired caches - щогодини
0 * * * * cd /path/to/dominet-telegram-bots && php artisan cache:prune-stale-tags >> /dev/null 2>&1
```

### Налаштування черг (Queues)
```bash
# Запуск worker для обробки черг
php artisan queue:work --sleep=3 --tries=3

# Моніторинг черг
php artisan queue:monitor default --max=100
```

## 🧪 Testing

### Запуск тестів
```bash
# Всі тести
php artisan test

# Конкретні test suites
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature

# З покриттям коду (якщо налаштовано xdebug)
php artisan test --coverage

# Специфічні тести
php artisan test --filter=PaymentReminder
php artisan test tests/Unit/Services/PaymentReminderDataCollectorTest.php
```

### Code Quality
```bash
# PHP Stan - статичний аналіз
./vendor/bin/phpstan analyse

# Laravel Pint - форматування коду
./vendor/bin/pint

# IDE Helper генерація
composer run ide-helper
```

### Makefile команди
```bash
# Unit тести з зупинкою при першій помилці
make unit-test

# Feature тести
make feature-test

# Оновлення даних у БД
make update-data

# Laravel Tinker
make console
```

## 📚 API Documentation

### Webhook Endpoints

#### Informer Bot
- **POST** `/api/telegram/informer`
- **Content-Type**: `application/json`
- **Headers**: Telegram webhook signature validation

#### Feedback Bot  
- **POST** `/api/telegram/feedback`
- **Content-Type**: `application/json`
- **Headers**: Telegram webhook signature validation

#### Telegram Authentication
- **GET** `/telegram-auth` - Форма автентифікації
- **POST** `/telegram-auth` - Обробка автентифікації
- **GET** `/telegram-auth/debug` - Debug сторінка (тільки в development)

### Payment Reminder API Flow
```mermaid
sequenceDiagram
    participant Cron
    participant Command
    participant Logic
    participant Billing
    participant Telegram
    
    Cron->>Command: reminders:process
    Command->>Logic: Check reminders due
    Logic->>Billing: Get user balance/tariff
    Billing-->>Logic: Return billing data
    Logic->>Telegram: Send reminder notification
    Logic->>Command: Update reminder status
```

## 🔍 Troubleshooting

### Загальні проблеми

#### 1. Telegram Webhook не працює
```bash
# Перевірка webhook статусу
curl "https://api.telegram.org/bot<TOKEN>/getWebhookInfo"

# Видалення webhook
curl "https://api.telegram.org/bot<TOKEN>/deleteWebhook"

# Встановлення нового webhook
curl -X POST "https://api.telegram.org/bot<TOKEN>/setWebhook" \\
     -H "Content-Type: application/json" \\
     -d '{"url": "https://your-domain.com/api/telegram/informer"}'
```

#### 2. Payment Reminders не працюють
```bash
# Діагностика системи нагадувань
php artisan reminders:process --dry-run --stats -vvv

# Перевірка кешу біллінгу
php artisan billing:cache-clear

# Примусове оновлення даних
php artisan reminders:process --force-update --dry-run
```

#### 3. Queue Jobs не обробляються
```bash
# Перевірка статусу worker'ів
sudo supervisorctl status dominet-worker:*

# Перезапуск worker'ів
sudo supervisorctl restart dominet-worker:*

# Очищення failed jobs
php artisan queue:flush
```

#### 4. Database Issues
```bash
# Перевірка підключення до БД
php artisan migrate:status

# Відновлення БД з backup
php artisan migrate:fresh --seed

# Перевірка foreign key constraints
php artisan db:show --database=sqlite
```

### Логування та моніторинг

#### Log Files локації
- Laravel logs: `storage/logs/laravel.log`
- Worker logs: `storage/logs/worker.log`
- Nginx logs: `/var/log/nginx/access.log`, `/var/log/nginx/error.log`

#### Корисні команди для діагностики
```bash
# Моніторинг логів в реальному часі
tail -f storage/logs/laravel.log | grep -i "payment reminder"

# Перевірка статистики нагадувань
php artisan reminders:process --stats --dry-run

# Перевірка з'єднання з Telegram API
curl "https://api.telegram.org/bot<TOKEN>/getMe"

# Тест біллінгового API (через tinker)
php artisan tinker
>>> $api = app('App\\Services\\BillingApiFacade');
>>> $result = $api->getUserInfo('test_chat_id');
>>> dd($result);
```

### Performance Optimization

#### Caching strategy
```bash
# Кеш конфігурації
php artisan config:cache

# Кеш маршрутів
php artisan route:cache

# Кеш views
php artisan view:cache

# Очищення всіх кешів
php artisan optimize:clear
```

#### Database optimization
```bash
# Індекси для payment_reminders
php artisan db:show payment_reminders

# Очищення старих записів
php artisan model:prune

# Оптимізація SQLite
php artisan db:show --counts
```

---

## 📞 Support

При виникненні проблем:

1. Перевірте логи у `storage/logs/laravel.log`
2. Запустіть діагностичні команди з секції Troubleshooting
3. Перевірте налаштування environment змінних у `.env`
4. Переконайтеся що всі services (Redis, Queue Workers) запущені

**Версія документації**: 1.0  
**Останнє оновлення**: Серпень 2025