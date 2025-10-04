# 🤖 Telegram Bot Application

![Laravel](https://img.shields.io/badge/laravel-v12.x-red.svg)
![PHP](https://img.shields.io/badge/php-v8.2+-blue.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)

A Laravel-based dual Telegram bot system for customer support and automated notifications with live chat functionality, billing integration, and payment reminders.

---

## 📋 Table of Contents

- [Features](#-features)
- [Quick Start](#-quick-start)
- [How It Works](#-how-it-works)
- [Documentation](#-documentation)
- [Requirements](#-requirements)
- [Tech Stack](#-tech-stack)

---

## ✨ Features

### 🎯 Dual Bot System

**FeedbackBot** - Customer Support
- Live chat with support operators
- Group-based operator management
- Auto-close inactive chats
- Working hours enforcement (08:00-23:00)
- Complete chat history tracking
- Operator statistics

**InformerBot** - Personal Cabinet & Notifications
- User authentication system
- Billing system integration
- Balance and tariff information
- Automated payment reminders
- Personal account management
- Multi-language support (UA/EN)

### 🔔 Automated Payment Reminders
- Smart reminder scheduling (3 days & 1 day before payment)
- Billing API integration
- Optimized for 10,000+ users
- Configurable notification preferences
- Comprehensive reminder management

### 🏗️ Enterprise Architecture
- Service-Oriented Architecture (SOA)
- Repository Pattern with interfaces
- Factory Pattern for dynamic handlers
- DTO Pattern for type-safe data transfer
- Queue system for async processing

---

## 🚀 Quick Start

### One Command Setup

```bash
git clone <repository-url>
cd dominet-telegram-bots
make setup
```

The interactive wizard will guide you through:
1. ✅ Installing dependencies
2. ✅ Configuring Telegram bots
3. ✅ Setting up database
4. ✅ Running migrations
5. ✅ Seeding initial data

### Manual Setup

```bash
# Install dependencies
make install

# Configure environment (interactive wizard)
make configure

# Deploy application
make deploy

# Start development server
make start
```

---

## 🔄 How It Works

### User Flow Example - Support Chat

```
User opens FeedbackBot
    ↓
User sends /start
    ↓
Bot displays main menu with keyboard buttons
    ↓
User clicks "📞 Contact Support"
    ↓
Bot checks working hours (08:00-23:00)
    ↓
If OPEN → Creates chat session
    ↓
User's message forwarded to support group
    ↓
Operator responds from group
    ↓
Bot forwards response to user
    ↓
Live chat continues...
    ↓
Either side closes chat or auto-close after 1 hour inactivity
    ↓
Chat history saved to database
```

### User Flow Example - Payment Reminder

```
Cron job runs daily at 10:00
    ↓
System checks all users with billing data
    ↓
For each user:
    ├─ Check last reminder date
    ├─ Fetch balance from billing API
    ├─ Calculate days until payment
    └─ Determine if reminder needed (3 days or 1 day)
    ↓
If reminder needed:
    ├─ Queue reminder job
    └─ Send notification via InformerBot
    ↓
User receives personalized reminder with:
    ├─ Current balance
    ├─ Days until payment
    ├─ Tariff information
    └─ Quick action buttons
```

### Architecture Flow

```mermaid
graph TB
    A[Telegram User] -->|Webhook| B[Laravel Application]
    B --> C{Handler Factory}
    C -->|FeedbackBot| D[TelegramFeedbackHandler]
    C -->|InformerBot| E[TelegramInformerHandler]

    D --> F{Action Factory}
    F --> G[CommandAction]
    F --> H[CallbackAction]
    F --> I[ChattingAction]

    G --> J[Repository Layer]
    H --> J
    I --> J

    J --> K[(Database)]
    J --> L[External APIs]

    E --> M[Authentication Service]
    E --> N[Billing Service]

    M --> K
    N --> L

    O[Cron/Scheduler] --> P[Payment Reminder Job]
    P --> N
    P --> Q[Notification Service]
    Q --> A
```

### Key Components

#### 1. **Handler Layer**
- `TelegramFeedbackHandler` - Processes FeedbackBot updates
- `TelegramInformerHandler` - Processes InformerBot updates
- Validates requests and routes to appropriate actions

#### 2. **Action Layer**
- `CommandAction` - Handles bot commands (/start, /help, etc.)
- `CallbackAction` - Processes inline keyboard callbacks
- `ChattingAction` - Manages live chat sessions
- `MessageAction` - Handles text messages

#### 3. **Service Layer**
- `BotService` - Telegram API wrapper
- `NotificationService` - Sends notifications to users
- `PaymentReminderService` - Manages reminder logic
- `BillingApiFacade` - External billing integration

#### 4. **Repository Layer**
- `UserRepository` - User data access
- `ChatHistoryRepository` - Chat history management
- `PaymentReminderRepository` - Reminder tracking
- Interface-based for flexibility

#### 5. **DTO Layer**
- Type-safe data transfer objects
- Validated input/output structures
- Prevents data corruption

---

## 📚 Documentation

Detailed documentation available in the `docs/` folder:

- **[Installation Guide](docs/INSTALLATION.md)** - Complete setup instructions
- **[Architecture Details](docs/ARCHITECTURE.md)** - In-depth technical documentation
- **[CLAUDE.md](CLAUDE.md)** - Project structure and development guidelines

### Common Commands

```bash
# Show all available commands
make help

# Development
make start              # Start local server
make console            # Open Tinker console
make logs               # Tail Laravel logs
make test               # Run tests

# Database
make migrate            # Run migrations
make seed               # Fill button data
make migrate-fresh      # Fresh migration (WARNING: deletes data)

# Queue Management
make queue-work         # Start queue worker
make queue-restart      # Restart workers

# Code Quality
make lint               # Fix code style (Laravel Pint)
make stan               # Static analysis (PHPStan)
make test-coverage      # Tests with coverage

# Production
make prod-deploy        # Production deployment
make optimize           # Cache config/routes/views
```

---

## 💻 Requirements

- **PHP 8.2+** with extensions: BCMath, Ctype, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML
- **Composer 2.x**
- **Database**: MySQL 8.0+ or PostgreSQL 13+
- **Redis** (recommended for production)
- **Node.js 18+** & NPM (optional, for frontend)

### Telegram Requirements
- Two Telegram bots (create via [@BotFather](https://t.me/BotFather))
- Telegram groups for support and logging
- HTTPS domain for webhooks (production)

---

## 🛠️ Tech Stack

### Backend
- **Framework**: Laravel 12
- **Language**: PHP 8.2+
- **Database**: MySQL/PostgreSQL with Eloquent ORM
- **Cache**: Redis with Predis client
- **Queue**: Database/Redis queue system
- **API**: irazasyed/telegram-bot-sdk

### Architecture Patterns
- Service-Oriented Architecture (SOA)
- Repository Pattern with interfaces
- Factory Pattern for dynamic creation
- DTO Pattern for type safety
- Job/Queue Pattern for async tasks
- Trait-based code reuse

### Code Quality
- **Static Analysis**: PHPStan (max level)
- **Code Style**: Laravel Pint
- **Testing**: PHPUnit with Feature/Unit tests
- **IDE Support**: Laravel IDE Helper

---

## 📖 Example Scenarios

### Scenario 1: New User Registration

```
1. User sends /start to InformerBot
2. Bot checks if user exists in database
3. If new → Creates user record with ACTIVE status
4. Bot sends authentication link with unique token
5. User opens link in browser
6. User enters billing credentials
7. System validates with billing API
8. On success → Associates billing data with Telegram account
9. Bot sends welcome message with main menu
10. User now has access to personal cabinet
```

### Scenario 2: Operator Handling Support Request

```
1. User sends message to FeedbackBot during working hours
2. Bot creates chat session (status: WAITING)
3. Message forwarded to support group
4. Multiple operators see the message
5. First operator to reply is auto-assigned
6. Chat status changes to CHATTING
7. Operator and user exchange messages via bot
8. Operator clicks "Close Chat" button in group
9. Bot asks user for feedback (rating)
10. Chat closed, history saved
11. Statistics updated for operator
```

### Scenario 3: Automated Payment Reminder

```
1. Cron runs at 10:00 daily
2. System loads users with billing accounts
3. For each user:
   - Fetch balance and tariff from billing API
   - Calculate days until next payment
   - Check if reminder was already sent today
   - Determine reminder type (3-day, 1-day, or none)
4. If reminder needed:
   - Queue reminder job for async processing
5. Job processes:
   - Generates personalized message
   - Sends via InformerBot
   - Updates reminder_sent_at timestamp
   - Logs reminder in database
6. User receives notification with current info
```

---

## 🤝 Contributing

This is a personal project showcasing enterprise-level Laravel development. Feel free to explore the code and architecture!

### Development Workflow

```bash
# 1. Create feature branch
git checkout -b feature/your-feature

# 2. Make changes and test
make test
make lint

# 3. Commit changes
git commit -m "feat: your feature description"

# 4. Push and create PR
git push origin feature/your-feature
```

---

## 📄 License

This project is open-sourced software licensed under the MIT license.

---

## 🙏 Acknowledgments

Built with:
- [Laravel](https://laravel.com) - The PHP Framework
- [Telegram Bot SDK](https://github.com/irazasyed/telegram-bot-sdk) - PHP SDK for Telegram Bot API
- [Laravel Pint](https://laravel.com/docs/pint) - Code style fixer
- [PHPStan](https://phpstan.org) - Static analysis tool

---

**Made with ❤️ using Laravel**
