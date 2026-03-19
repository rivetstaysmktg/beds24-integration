function openBeds24Booking(propertyId, roomId) {
    var modal = document.getElementById('beds24-booking-modal-' + propertyId);
    if(modal) {
        modal.style.display = 'block';
        modal.querySelector('.beds24-room-input').value = roomId;
        document.body.style.overflow = 'hidden'; // Prevent scroll
    }
}

function closeBeds24Booking(propertyId) {
    var modal = document.getElementById('beds24-booking-modal-' + propertyId);
    if(modal) {
        modal.style.display = 'none';
        document.body.style.overflow = ''; // Restore scroll
        // Reset form
        modal.querySelector('form').reset();
        var resultDiv = modal.querySelector('.beds24-availability-result');
        resultDiv.style.display = 'none';
        resultDiv.className = 'beds24-availability-result'; // Reset classes
        modal.querySelector('.beds24-guest-details').style.display = 'none';
        modal.querySelector('.beds24-check-btn').style.display = 'inline-block';
    }
}

jQuery(document).ready(function($) {
    
    // Check Availability Button
    $('.beds24-check-btn').on('click', function() {
        var btn = $(this);
        var form = btn.closest('form');
        var propertyId = form.data('property-id');
        var roomId = form.find('.beds24-room-input').val();
        var checkIn = form.find('[name="check_in"]').val();
        var checkOut = form.find('[name="check_out"]').val();
        var guests = form.find('[name="guests"]').val();
        var resultDiv = form.find('.beds24-availability-result');
        
        if(!checkIn || !checkOut) {
            alert('Please select check-in and check-out dates.');
            return;
        }

        btn.prop('disabled', true).text('Checking...');
        resultDiv.html('<div class="beds24-loading">Checking availability...</div>').show();

        $.ajax({
            url: beds24_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'beds24_check_availability',
                nonce: beds24_ajax.nonce,
                property_id: propertyId,
                room_id: roomId,
                check_in: checkIn,
                check_out: checkOut,
                guests: guests
            },
            success: function(response) {
                btn.prop('disabled', false).text('Check Availability');
                if(response.success) {
                    resultDiv.html('<div class="beds24-status-success">✓ Dates are available! Fill in your details below.</div>');
                    form.find('.beds24-guest-details').slideDown();
                    btn.fadeOut();
                } else {
                    resultDiv.html('<div class="beds24-status-error">✕ ' + response.data + '</div>');
                }
            },
            error: function() {
                btn.prop('disabled', false).text('Check Availability');
                resultDiv.html('<div class="beds24-status-error">✕ An unexpected error occurred. Please try again.</div>');
            }
        });
    });

    // Close modal on outside click
    window.onclick = function(event) {
        if (event.target.className === 'beds24-modal') {
            var propertyId = event.target.id.replace('beds24-booking-modal-', '');
            closeBeds24Booking(propertyId);
        }
    };

    // Submit Booking Form
    $('.beds24-booking-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('.beds24-submit-btn');
        var originalText = submitBtn.text();
        submitBtn.prop('disabled', true).text('Processing...');

        var data = {
            action: 'beds24_create_booking',
            nonce: beds24_ajax.nonce,
            property_id: form.data('property-id'),
            room_id: form.find('.beds24-room-input').val(),
            check_in: form.find('[name="check_in"]').val(),
            check_out: form.find('[name="check_out"]').val(),
            guests: form.find('[name="guests"]').val(),
            first_name: form.find('[name="first_name"]').val(),
            last_name: form.find('[name="last_name"]').val(),
            email: form.find('[name="email"]').val()
        };

        $.ajax({
            url: beds24_ajax.ajax_url,
            type: 'POST',
            data: data,
            success: function(response) {
                if(response.success) {
                    form.html('<div class="beds24-success-message"><h2>Booking Confirmed!</h2><p>Thank you for your booking. You will receive a confirmation email shortly.</p><button type="button" class="beds24-btn" onclick="location.reload()">Close</button></div>');
                } else {
                    alert('Booking Failed: ' + response.data);
                    submitBtn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                alert('An unexpected error occurred.');
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });
});
