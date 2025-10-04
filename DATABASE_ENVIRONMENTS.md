# Управління даними для різних середовищ

## Огляд

Проект підтримує два режими роботи з даними:
- **Testing**: Тестові дані з фікстурами для розробки та тестування
- **Production**: Реальні дані для продакшн середовища

## Швидкий старт

### Налаштування для тестування
```bash
php artisan app:setup-testing --fresh
```

### Налаштування для продакшн
```bash
php artisan app:setup-production --fresh
```

## Структура сідерів

### Тестові дані (DatabaseSeeder)
- `FirstUserSeed` - Створює першого користувача
- `TestGroupTableSeeder` - Тестові групи з фіктивними даними
- `TestGroupStateTableSeeder` - Тестові стани груп
- `TestDataSeeder` - Додаткові тестові дані
- `app:fill-database --bot=feedback` - Кнопки та описи для feedback бота

### Продакшн дані (ProductionSeeder)
- `FirstUserSeed` - Адміністратор системи
- `ProductionGroupSeeder` - **Реальні групи Telegram**
- `ProductionGroupStateSeeder` - Початкові стани груп
- `app:fill-database --bot=feedback` - Кнопки та описи для feedback бота

## Налаштування продакшн даних

### 1. Отримання chat_id групи Telegram

Додайте бота до групи та надішліть команду:
```
/my_id @your_bot_name
```

Або використайте Telegram Bot API:
```bash
curl https://api.telegram.org/bot{BOT_TOKEN}/getUpdates
```

### 2. Створення invite_link

У Telegram групі:
1. Налаштування групи → Посилання для запрошення
2. Створити постійне посилання
3. Скопіювати посилання

### 3. Оновлення ProductionGroupSeeder

Відредагуйте файл `database/seeders/ProductionGroupSeeder.php`:

```php
$groups = [
    [
        'id' => 1,
        'name' => 'Основна підтримка Dominet',
        'chat_id' => '-1001234567890', // ⚠️ Замінити на реальний
        'invite_link' => 'https://t.me/+REAL_INVITE_LINK', // ⚠️ Замінити на реальний
    ],
    // Додати інші групи...
];
```

## Команди для управління

### Переключення між середовищами

```bash
# Перехід на тестування (з очищенням)
php artisan app:setup-testing --fresh

# Перехід на продакшн (з очищенням)  
php artisan app:setup-production --fresh

# Додавання даних без очищення
php artisan app:setup-production
```

### Ручне керування сідерами

```bash
# Запуск конкретного сідера
php artisan db:seed --class=ProductionSeeder
php artisan db:seed --class=DatabaseSeeder

# Оновлення тільки груп
php artisan db:seed --class=ProductionGroupSeeder
```

## Безпека

⚠️ **УВАГА**: Ніколи не коммітьте реальні:
- Токени ботів
- Chat ID груп  
- Invite посилання

Використовуйте змінні оточення для чутливих даних:

```php
// У сідері
'chat_id' => env('SUPPORT_GROUP_CHAT_ID', '-1001234567890'),
'invite_link' => env('SUPPORT_GROUP_INVITE', 'https://t.me/+default'),
```

## Верифікація даних

```bash
# Перевірити які групи створені
php artisan tinker
>>> App\Models\Group::all(['id', 'name', 'chat_id'])

# Перевірити стани груп
>>> App\Models\GroupState::with('group')->get()
```

## Troubleshooting

### Помилка "Group not found"
Перевірте чи правильно вказані ID груп у ProductionGroupStateSeeder

### Бот не може відправити повідомлення
1. Перевірте чи додано бота до групи
2. Перевірте права бота (адміністратор)
3. Перевірте правильність chat_id

### Invite посилання не працює
1. Посилання має бути постійним
2. Перевірте права доступу до групи