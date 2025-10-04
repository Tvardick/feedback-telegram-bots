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
