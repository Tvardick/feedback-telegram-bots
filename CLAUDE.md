# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a Laravel 12-based Telegram bot application for Dominet ISP that handles customer support and automated billing notifications. The application uses a Service-Oriented Architecture with Handler, Factory, Repository, and DTO patterns.

## Key Architecture

### Bot System Structure

- **FeedbackBot**: Main customer support bot with live chat functionality
- **Handlers**: TelegramFeedbackHandler processes different update types (commands, callbacks, chat messages)
- **Actions**: Business logic encapsulated in action classes (app/Bots/\*/Actions/)
- **Factories**: Dynamic handler/action creation (app/Factories/)
- **Repositories**: Data access layer with interfaces (app/Repositories/)
- **DTOs**: Type-safe data handling (app/DTO/)

### User Management

- UUID-based primary keys for security
- Role-based access: customer, support, admin
- Telegram integration via telegram_chat_id
- Access control with block/unblock functionality

### Support System

- Working hours: 08:00-23:00 (Europe/Kyiv timezone)
- Auto-close chats after inactivity
- Group-based support staff organization
- Complete chat history tracking via ChatHistory model

## Development Commands

### Running the Application

```bash
php artisan serve
```

### Testing

```bash
php artisan test                    # Run all tests
make unit-test                      # Unit tests with stop-on-failure
make feature-test                   # Feature tests
```

### Code Quality

```bash
./vendor/bin/pint                   # Laravel Pint code style
./vendor/bin/phpstan analyse        # Static analysis (max level)
composer run ide-helper            # Generate IDE helpers
```

### Database

```bash
php artisan migrate                 # Run migrations
make update-data                    # Refresh migrations and seed data
php artisan app:fill-database       # Fill database with button data
```

### Development Tools

```bash
make console                        # Open tinker
npm run dev                         # Frontend development build
```

## Key Models and Relationships

- **User**: Central user management with roles and Telegram integration
- **ChatHistory**: Support conversation tracking with User relationship
- **Group/GroupState**: Support team organization
- **Button/DescriptionButton**: Dynamic Telegram keyboard system
- **Textlog**: Message logging and history

## Configuration Notes

- Uses Redis for caching and sessions (predis/predis)
- Telegram Bot SDK: irazasyed/telegram-bot-sdk
- Laravel Telescope available for debugging
- PHPStan configured at maximum strictness level
- Multi-language support (Ukrainian/English)

## Security Considerations

- Input validation via custom request classes (TelegramFeedbackRequest)
- Role-based permissions throughout
- Working hours enforcement
- Message length limits to prevent abuse
- Admin-only command restrictions

## Особливості Dominet Telegram Bots

### Система ботів

- FeedbackBot (@dominet_support_bot) - підтримка, чат сесії
- InformerBot (@dominet_bot) - особистий кабінет, повідомлення

### Статуси користувачів

- CHATTING/WAITING = активна сесія з підтримкою
- ACTIVE = звичайний користувач без активної сесії
- Перевірка: $user->status->isInChat()

### Аутентифікація

- FeedbackBot → повідомлення з перенаправленням на InformerBot
- InformerBot → повний особистий кабінет
- Токени зберігають bot_source в metadata

### Типові команди тестування

php artisan test tests/Unit/Bots/ --stop-on-failure
php artisan test --filter="login"
