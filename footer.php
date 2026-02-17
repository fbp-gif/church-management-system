<?php
// includes/footer.php
?>
    </main> <!-- Close main-content from sidebar.php -->
</div> <!-- Close dashboard-container from header.php -->

<footer style="background: white; padding: 1.5rem 2rem; margin-top: 2rem; border-top: 1px solid var(--neutral-200);">
    <div style="display: flex; justify-content: space-between; align-items: center; max-width: 1400px; margin: 0 auto;">
        <div style="display: flex; align-items: center; gap: 1rem;">
            <i class="fas fa-church" style="color: var(--primary-blue); font-size: 1.25rem;"></i>
            <div>
                <span style="font-weight: 600; color: var(--neutral-800);">District Church Management System</span>
                <span style="color: var(--neutral-500); margin-left: 0.5rem;">v2.0.0</span>
            </div>
        </div>
        
        <div style="display: flex; gap: 2rem; align-items: center;">
            <div style="display: flex; gap: 1rem;">
                <a href="#" style="color: var(--neutral-500); text-decoration: none; font-size: 0.875rem; transition: color 0.2s;" onmouseover="this.style.color='var(--primary-blue)'" onmouseout="this.style.color='var(--neutral-500)'">
                    <i class="fas fa-question-circle"></i> Help
                </a>
                <a href="#" style="color: var(--neutral-500); text-decoration: none; font-size: 0.875rem; transition: color 0.2s;" onmouseover="this.style.color='var(--secondary-green)'" onmouseout="this.style.color='var(--neutral-500)'">
                    <i class="fas fa-file-alt"></i> Documentation
                </a>
                <a href="#" style="color: var(--neutral-500); text-decoration: none; font-size: 0.875rem; transition: color 0.2s;" onmouseover="this.style.color='var(--accent-yellow)'" onmouseout="this.style.color='var(--neutral-500)'">
                    <i class="fas fa-bug"></i> Report Issue
                </a>
            </div>
            <span style="color: var(--neutral-400); font-size: 0.875rem;">
                &copy; <?php echo date('Y'); ?> All rights reserved.
            </span>
        </div>
    </div>
</footer>

<!-- Mobile Sidebar Toggle Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Create mobile menu button
    const header = document.querySelector('.page-header');
    if(header && window.innerWidth <= 768) {
        const menuBtn = document.createElement('button');
        menuBtn.className = 'btn btn-secondary';
        menuBtn.style.marginRight = '1rem';
        menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        menuBtn.onclick = function(e) {
            e.preventDefault();
            document.querySelector('.sidebar').classList.toggle('active');
        };
        
        // Insert button at the beginning of header
        if(header.firstChild) {
            header.insertBefore(menuBtn, header.firstChild);
        } else {
            header.appendChild(menuBtn);
        }
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.querySelector('.sidebar');
        const menuBtn = document.querySelector('.btn-secondary .fa-bars')?.parentElement;
        
        if(window.innerWidth <= 768 && sidebar.classList.contains('active')) {
            if(!sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        }
    });
});

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.style.display = 'none';
        }, 500);
    });
}, 5000);

// Form validation helper
function validateForm(formId) {
    const form = document.getElementById(formId);
    if(!form) return true;
    
    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(function(field) {
        if(!field.value.trim()) {
            field.style.borderColor = 'var(--error)';
            isValid = false;
            
            // Add error message if not exists
            let errorMsg = field.parentNode.querySelector('.error-message');
            if(!errorMsg) {
                errorMsg = document.createElement('small');
                errorMsg.className = 'error-message';
                errorMsg.style.color = 'var(--error)';
                errorMsg.style.fontSize = '0.75rem';
                errorMsg.style.marginTop = '0.25rem';
                errorMsg.style.display = 'block';
                errorMsg.innerText = 'This field is required';
                field.parentNode.appendChild(errorMsg);
            }
        } else {
            field.style.borderColor = 'var(--neutral-200)';
            const errorMsg = field.parentNode.querySelector('.error-message');
            if(errorMsg) errorMsg.remove();
        }
    });
    
    return isValid;
}

// Confirm delete helper
function confirmDelete(message = 'Are you sure you want to delete this item? This action cannot be undone.') {
    return confirm('⚠️ ' + message);
}

// Format date helper
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// Format currency helper
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

// Prevent double form submission
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        if(this.dataset.submitted === 'true') {
            e.preventDefault();
            return false;
        }
        this.dataset.submitted = 'true';
        
        // Disable submit button
        const submitBtn = this.querySelector('button[type="submit"]');
        if(submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading"></span> Processing...';
        }
    });
});
</script>

<style>
/* Additional utility classes */
.text-center { text-align: center; }
.text-left { text-align: left; }
.text-right { text-align: right; }

.mt-1 { margin-top: 0.5rem; }
.mt-2 { margin-top: 1rem; }
.mt-3 { margin-top: 1.5rem; }
.mt-4 { margin-top: 2rem; }

.mb-1 { margin-bottom: 0.5rem; }
.mb-2 { margin-bottom: 1rem; }
.mb-3 { margin-bottom: 1.5rem; }
.mb-4 { margin-bottom: 2rem; }

.p-1 { padding: 0.5rem; }
.p-2 { padding: 1rem; }
.p-3 { padding: 1.5rem; }
.p-4 { padding: 2rem; }

.loading {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255,255,255,0.3);
    border-radius: 50%;
    border-top-color: white;
    animation: spin 1s ease-in-out infinite;
    margin-right: 0.5rem;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Print styles */
@media print {
    .sidebar,
    .btn,
    footer,
    .page-header a {
        display: none !important;
    }
    
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    
    .card {
        break-inside: avoid;
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
}
</style>

</body>
</html>