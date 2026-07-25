// Client-side interactions for Employee Hub

document.addEventListener('DOMContentLoaded', () => {
    // Auto dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Password strength meter indicator if element exists
    const newPassInput = document.getElementById('new_password');
    if (newPassInput) {
        newPassInput.addEventListener('input', function() {
            const val = this.value;
            const meter = document.getElementById('password-strength-bar');
            if (!meter) return;

            let score = 0;
            if (val.length >= 8) score += 25;
            if (/[A-Z]/.test(val)) score += 25;
            if (/[0-9]/.test(val)) score += 25;
            if (/[^A-Za-z0-9]/.test(val)) score += 25;

            meter.style.width = score + '%';
            if (score <= 25) {
                meter.className = 'progress-bar bg-danger';
            } else if (score <= 50) {
                meter.className = 'progress-bar bg-warning';
            } else if (score <= 75) {
                meter.className = 'progress-bar bg-info';
            } else {
                meter.className = 'progress-bar bg-success';
            }
        });
    }
});
