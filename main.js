// assets/js/main.js
document.addEventListener('DOMContentLoaded', function() {
    // Toggle dark mode
    const darkModeToggle = document.getElementById('darkModeToggle');
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        });
        
        // Check for saved dark mode preference
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
        }
    }
    
    // Real-time status updates
    setInterval(function() {
        updateOrderStatus();
    }, 30000); // Update every 30 seconds
});

function updateOrderStatus() {
    // This function would fetch updated order status from the server
    // For demo purposes, we'll just log it
    console.log('Checking for order status updates...');
}

function formatRupiah(angka) {
    return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function showNotification(message, type = 'info') {
    // Using SweetAlert2 for notifications
    Swal.fire({
        title: type.charAt(0).toUpperCase() + type.slice(1),
        text: message,
        icon: type,
        timer: 3000,
        showConfirmButton: false
    });
}