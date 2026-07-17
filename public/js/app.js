// Custom JavaScript application script for Embilipitiya Royal College Management System
document.addEventListener("DOMContentLoaded", function() {
    // 1. Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll(".alert");
    alerts.forEach(function(alert) {
        setTimeout(function() {
            // Check if BS dismiss instance exists or just hide it
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) {
                    bsAlert.close();
                }
            } else {
                alert.style.transition = "opacity 0.5s ease";
                alert.style.opacity = "0";
                setTimeout(() => alert.remove(), 500);
            }
        }, 5000);
    });

    // 2. Client-side validation helper for SL phone numbers in parent contacts
    const phoneInputs = document.querySelectorAll("input[name='parent_contact'], input[id='edit-parent-contact']");
    phoneInputs.forEach(input => {
        input.addEventListener("input", function() {
            const val = this.value;
            // Matches 10 digits starting with 0
            const pattern = /^0[0-9]{9}$/;
            if (val && !pattern.test(val)) {
                this.setCustomValidity("Please enter a valid 10-digit Sri Lankan phone number starting with 0 (e.g. 0771234567).");
            } else {
                this.setCustomValidity("");
            }
        });
    });

    // 3. Subtle micro-animations for dashboard widget cards hover
    const cards = document.querySelectorAll(".widget-card, .premium-card");
    cards.forEach(card => {
        card.addEventListener("mouseenter", function() {
            this.style.transform = "translateY(-5px)";
        });
        card.addEventListener("mouseleave", function() {
            this.style.transform = "translateY(0)";
        });
    });
});
