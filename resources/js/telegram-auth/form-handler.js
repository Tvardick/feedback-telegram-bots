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

        // Валідація на фронтенді
        if (!window.TelegramValidation?.validateForm(this.form)) {
            return;
        }

        this.isSubmitting = true;
        this.setLoadingState(true);

        try {
            const formData = new FormData(this.form);
            const data = Object.fromEntries(formData.entries());

            console.log('📤 Sending form data:', data);

            const response = await this.submitForm(data);

            console.log('📥 Received response:', response);

            // Завжди показуємо успіх для кращого UX
            // Незалежно від результату автентифікації
            this.handleSuccess(response);

        } catch (error) {
            console.error('❌ Form submission error:', error);
            // Навіть при помилках мережі показуємо успішну відправку
            // щоб користувач зрозумів що запит оброблено
            this.handleSuccess({ success: false, error: error.message });
        } finally {
            this.isSubmitting = false;
            this.setLoadingState(false);
        }
    }

    async submitForm(data) {
        const formData = new FormData();
        
        // Додаємо всі дані форми
        Object.keys(data).forEach(key => {
            formData.append(key, data[key]);
        });

        const response = await fetch('/telegram-auth', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: formData
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        return await response.json();
    }

    handleSuccess(response) {
        // Haptic feedback
        window.TelegramAuth?.haptic.success();

        // Замінюємо форму на повідомлення про успіх
        this.showSuccessScreen();

        // Закриваємо через 2 секунди (збільшуємо час щоб користувач встиг прочитати)
        setTimeout(() => {
            window.TelegramAuth?.close();
        }, 2000);
    }

    showSuccessScreen() {
        // Змінюємо заголовок карточки
        const cardHeader = document.querySelector('.telegram-card-header');
        if (cardHeader) {
            cardHeader.innerHTML = `
                <div class="mb-3">
                    <i class="bi bi-send-fill display-4 text-primary"></i>
                </div>
                <h1 class="h4 mb-2 text-primary">📤 Запит відправлено</h1>
                <p class="text-muted mb-0">Очікуйте результат в чаті з ботом</p>
            `;
        }

        // Замінюємо тіло карточки
        const cardBody = this.form.closest('.card-body');
        if (!cardBody) return;

        cardBody.innerHTML = `
            <div class="text-center py-4">
                <div class="alert alert-info border-0 shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center justify-content-center mb-2">
                        <i class="bi bi-send me-2 text-primary"></i>
                        <strong>Запит надіслано</strong>
                    </div>
                    <small class="text-muted">
                        Ваші дані для автентифікації передано на сервер.<br>
                        Результат буде надіслано в чат з ботом протягом декількох секунд.
                    </small>
                </div>
                
                <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center justify-content-center mb-2">
                        <i class="bi bi-info-circle me-2"></i>
                        <small><strong>Важливо:</strong> Перевірте чат з ботом для отримання результатів автентифікації</small>
                    </div>
                </div>
                
                <div class="d-flex align-items-center justify-content-center text-muted">
                    <div class="spinner-border spinner-border-sm me-2" role="status">
                        <span class="visually-hidden">Закриття...</span>
                    </div>
                    <small>Автоматичне закриття через декілька секунд...</small>
                </div>
            </div>
        `;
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
