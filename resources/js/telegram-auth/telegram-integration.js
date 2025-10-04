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

window.TelegramAuth = new TelegramIntegration();
