// Hamburger Menu Logic
const hamburger = document.getElementById('hamburger');
const navLinks = document.getElementById('nav-links');

if (hamburger) {
    hamburger.addEventListener('click', () => {
        navLinks.classList.toggle('active');
    });
}

// Booking Form Logic
const bookingForm = document.getElementById('bookingForm');
if (bookingForm) {
    // REMOVED the 'submit' event listener that had e.preventDefault()
    // This allows the form to naturally submit to process_booking.php

    const checkinInput = document.getElementById('checkin');
    const checkoutInput = document.getElementById('checkout');

    // Keep this! It ensures guests don't pick invalid dates
    if (checkinInput && checkoutInput) {
        checkinInput.addEventListener('change', function() {
            checkoutInput.min = this.value;
            if(checkoutInput.value && checkoutInput.value < this.value) {
                checkoutInput.value = '';
            }
        });
    }
}

// Contact Form Logic
const contactForm = document.getElementById('contactForm');
if (contactForm) {
    // REMOVED e.preventDefault() here too. 
    // Note: If you want to save contact messages to the database later, 
    // you'll need a process_contact.php similar to your booking one.
}