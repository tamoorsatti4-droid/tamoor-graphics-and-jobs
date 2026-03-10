/**
 * Tamoor Job Automation Plugin Public JS
 */

document.addEventListener('DOMContentLoaded', function() {
    // Basic interaction script for the public side, such as confirming apply links if necessary.
    
    const applyButtons = document.querySelectorAll('.tjap-btn-apply');
    
    applyButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Optional: User confirmation before leaving to WhatsApp or External App
            // if(!confirm('You are now being redirected to the application page. Continue?')) {
            //     e.preventDefault();
            // }
        });
    });
});
