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
