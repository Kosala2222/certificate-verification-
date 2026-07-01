/**
 * CPSTL Certificate Verification System
 * Core Client-side Javascript
 */

document.addEventListener("DOMContentLoaded", function() {
    // Select verification forms if they exist on page
    const verifyForm = document.querySelector('form[action="verify.php"]');
    
    if (verifyForm) {
        const certInput = verifyForm.querySelector('input[name="cert_no"]');
        
        verifyForm.addEventListener("submit", function(e) {
            if (certInput) {
                const certValue = certInput.value.trim();
                
                // Regular Expression validation matching: CPSTL-YYYY-XXXX (e.g. CPSTL-2026-0001)
                const certRegex = /^CPSTL-\d{4}-\d{4}$/;
                
                if (!certRegex.test(certValue)) {
                    e.preventDefault();
                    alert("Please enter a valid certificate number matching the format: CPSTL-YYYY-XXXX (e.g. CPSTL-2026-0001).");
                    certInput.focus();
                }
            }
        });
        
        // Auto capitalize typed input values to assist users
        if (certInput) {
            certInput.addEventListener("input", function() {
                this.value = this.value.toUpperCase();
            });
        }
    }
});
