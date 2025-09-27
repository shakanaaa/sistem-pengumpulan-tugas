document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 500);
        }, 5000);
    });

    // File upload preview
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0]?.name || 'Pilih file';
            const label = this.nextElementSibling;
            if (label && label.classList.contains('form-label')) {
                label.textContent = fileName;
            }
            
            // Show file size warning if too large
            if (this.files[0] && this.files[0].size > 10485760) { // 10MB
                showNotification('Ukuran file terlalu besar! Maksimal 10MB.', 'danger');
            }
        });
    });

    // Confirm before delete
    const deleteButtons = document.querySelectorAll('.btn-danger');
    deleteButtons.forEach(button => {
        if (button.textContent.includes('Hapus') || button.innerHTML.includes('bi-trash')) {
            button.addEventListener('click', function(e) {
                if (!confirm('Apakah Anda yakin ingin menghapus ini?')) {
                    e.preventDefault();
                }
            });
        }
    });

    // Initialize countdown for deadlines
    updateDeadlines();
    setInterval(updateDeadlines, 60000); // Update every minute

    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
});

// Update deadline countdowns
function updateDeadlines() {
    const deadlineElements = document.querySelectorAll('[data-deadline]');
    deadlineElements.forEach(element => {
        const deadline = new Date(element.dataset.deadline);
        const now = new Date();
        const diff = deadline - now;
        
        if (diff > 0) {
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            
            element.classList.remove('deadline-urgent', 'deadline-warning');
            
            if (days === 0) {
                element.classList.add('deadline-urgent');
                element.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>${hours} jam lagi`;
            } else if (days <= 3) {
                element.classList.add('deadline-warning');
                element.innerHTML = `<i class="bi bi-clock me-1"></i>${days} hari ${hours} jam lagi`;
            } else {
                element.innerHTML = `<i class="bi bi-calendar3 me-1"></i>${days} hari lagi`;
            }
        } else {
            element.classList.add('deadline-urgent');
            element.innerHTML = '<i class="bi bi-x-circle me-1"></i>Terlewat';
        }
    });
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// Loading spinner
function showLoading(button) {
    button.disabled = true;
    button.innerHTML = '<span class="loading me-2"></span>Memproses...';
}

function hideLoading(button, originalText) {
    button.disabled = false;
    button.innerHTML = originalText;
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Tersalin ke clipboard!', 'success');
    }).catch(err => {
        showNotification('Gagal menyalin: ' + err, 'danger');
    });
}