# 🚀 Installation Guide

Complete guide for deploying this Telegram bot application in a new environment.

## Prerequisites

Before you begin, ensure you have:

- **PHP 8.2+** with required extensions (see `composer.json`)
- **Composer** (PHP dependency manager)
- **MySQL 8.0+** or **PostgreSQL**
- **Redis** (optional, but recommended for production)
- **Node.js & NPM** (for frontend assets, optional)
- **Git**

### Required for Telegram Integration

- [ ] Two Telegram bots created via [@BotFather](https://t.me/BotFather)
- [ ] Bot tokens from @BotFather
- [ ] Telegram groups created for support and logging
- [ ] Group IDs (forward a message from the group to [@userinfobot](https://t.me/userinfobot))

---

## 🎯 Quick Start (Automated Setup)

The easiest way to deploy this application:

```bash
# 1. Clone the repository
git clone <your-repo-url>
cd dominet-telegram-bots

# 2. Run complete setup (installs dependencies + configures + deploys)
make setup
```

The interactive wizard will guide you through:
- ✅ Installing Composer dependencies
- ✅ Configuring environment variables
- ✅ Setting up database connection
- ✅ Configuring Telegram bots and groups
- ✅ Running migrations
- ✅ Seeding initial data

---

## 📋 Step-by-Step Manual Setup

If you prefer manual control over the installation:

### Step 1: Install Dependencies

```bash
make install
```

Or manually:
```bash
composer install --no-dev --optimize-autoloader
npm install  # optional, if you need frontend assets
```

### Step 2: Configure Environment

```bash
make configure
```

Or manually:
```bash
cp .env.example .env
php artisan key:generate
# Edit .env file with your configuration
```

#### Required Environment Variables

```env
# Telegram Bots (REQUIRED)
INFORMER_TOKEN=your_informer_bot_token
FEEDBACK_TOKEN=your_feedback_bot_token

# Telegram Groups (REQUIRED)
FEEDBACK_GROUP=-1001234567890

# Database (REQUIRED)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=telegram_bots
DB_USERNAME=your_username
DB_PASSWORD=your_password

# Queue (RECOMMENDED: redis for production)
QUEUE_CONNECTION=sync  # Change to 'redis' for production
```

See `.env.example` for all available options with detailed comments.

### Step 3: Deploy Application

```bash
make deploy
```

Or manually:
```bash
php artisan migrate --force
php artisan app:fill-database
php artisan storage:link
```

---

## 🔧 Post-Installation

### Set Up Webhooks (Production Only)

For production environments with HTTPS:

```bash
make webhook-set
```

Or manually:
```bash
php artisan telegram:set-webhook
```

### Verify Webhook Status

```bash
make webhook-info
```

### Start Queue Worker (if using Redis/Database queue)

```bash
make queue-work
```

Or use Supervisor for production (recommended):

```ini
[program:telegram-bot-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/storage/logs/worker.log
stopwaitsecs=3600
```

---

## 🎮 Common Commands

View all available commands:
```bash
make help
```

### Development

```bash
make start           # Start local development server
make console         # Open Tinker console
make logs            # Tail Laravel logs
make test            # Run all tests
make lint            # Fix code style with Laravel Pint
```

### Database

```bash
make migrate         # Run migrations
make migrate-fresh   # Fresh migration (drops all tables)
make seed            # Fill button data
make update-data     # Refresh migrations + seed
```

### Queue Management

```bash
make queue-work      # Start queue worker
make queue-restart   # Restart all queue workers
make queue-failed    # List failed jobs
```

### Production Deployment

```bash
make prod-deploy     # Full production deployment (git pull + migrate + optimize)
make prod-rollback   # Rollback last migration
```

### Cache & Optimization

```bash
make cache-clear     # Clear all caches
make optimize        # Cache config/routes/views for production
```

---

## 🐛 Troubleshooting

### "Class not found" errors
```bash
composer dump-autoload
```

### Permission issues
```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Database connection fails
- Verify MySQL/PostgreSQL is running
- Check credentials in `.env`
- Test connection: `php artisan tinker` → `DB::connection()->getPdo()`

### Telegram webhook not working
- Ensure HTTPS is configured
- Check webhook URL is accessible from internet
- Verify webhook status: `make webhook-info`
- Check logs: `make logs`

### Queue jobs not processing
- Verify queue driver is configured correctly
- Check Redis is running (if using redis driver)
- Restart queue workers: `make queue-restart`

---

## 📚 Additional Resources

- **Architecture**: See `CLAUDE.md` for detailed codebase structure
- **Testing**: `make test` or `make unit-test` / `make feature-test`
- **Code Quality**: `make lint` (Laravel Pint) and `make stan` (PHPStan)
- **API Documentation**: See `routes/api.php` for webhook endpoints

---

## 🔐 Security Notes

Before deploying to production:

1. **Never commit `.env`** - Already in `.gitignore`
2. **Use strong `APP_KEY`** - Generated automatically
3. **Enable HTTPS** - Required for Telegram webhooks
4. **Set `APP_DEBUG=false`** in production
5. **Use Redis queue** instead of `sync` driver
6. **Configure proper file permissions** (775 for storage)
7. **Keep dependencies updated** - Run `composer update` regularly

---

## 📞 Support

For issues or questions:
- Check logs: `storage/logs/laravel.log`
- Run diagnostics: `php artisan about`
- Review environment: `php artisan env`

---

## 🎉 Success!

Your Telegram bot application should now be running!

**Local Development:**
```bash
make start
# Visit http://localhost:8000
```

**Production:**
- Configure your web server (Nginx/Apache) to serve `public/` directory
- Set up SSL certificate
- Configure webhooks
- Set up Supervisor for queue workers

Enjoy! 🤖
