/**
 * Paystack Payment Integration
 * This file contains the Paystack payment initialization and handling functions
 */

// Initialize Paystack payment
function payWithPaystack() {
    const amount = document.getElementById('amount').value;
    if (!amount || amount <= 0) {
        alert('Please enter a valid amount');
        return;
    }

    // Generate a unique reference
    const reference = 'PAY-' + Date.now();
    
    // Store the reference in a data attribute for later use
    document.getElementById('paymentForm').setAttribute('data-reference', reference);
    
    // Display the reference to the user
    const referenceDisplay = document.getElementById('reference-display');
    const referenceText = document.getElementById('reference-text');
    if (referenceDisplay && referenceText) {
        referenceText.textContent = reference;
        referenceDisplay.style.display = 'block';
    }

    const handler = PaystackPop.setup({
        key: 'pk_test_aebfffdc6bbb465e3e6e78a0fabd353352364fba',
        email: document.getElementById('user_email').value,
        amount: amount * 100, // Convert to kobo (smallest currency unit)
        currency: 'NGN',
        ref: reference, // Use the generated reference
        callback: function(response) {
            // Handle successful payment
            const reference = response.reference;
            // Submit the form with the reference
            const form = document.getElementById('paymentForm');
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'reference';
            input.value = reference;
            form.appendChild(input);
            form.submit();
        },
        onClose: function() {
            // Handle when the user closes the payment modal
            alert('Payment window closed');
        }
    });
    handler.openIframe();
} 