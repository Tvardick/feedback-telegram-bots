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

window.TelegramUIHelpers = new UIHelpers();
