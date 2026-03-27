(function($) {
    'use strict';

    $(document).ready(function() {
        var mediaFrame;

        $('#beds24-add-images').on('click', function(e) {
            e.preventDefault();

            // If the media frame already exists, reopen it.
            if (mediaFrame) {
                mediaFrame.open();
                return;
            }

            // Create the media frame.
            mediaFrame = wp.media({
                title: 'Select Images for this Listing',
                button: {
                    text: 'Add to Listing'
                },
                multiple: true // Set to false to allow only one image and true to allow multiple selection.
            });

            // When an image is selected, run a callback.
            mediaFrame.on('select', function() {
                var selection = mediaFrame.state().get('selection');
                var ids = [];

                selection.map(function(attachment) {
                    attachment = attachment.toJSON();
                    if (attachment.id) {
                        ids.push(attachment.id);
                    }
                });

                // Update the hidden input with the selected attachment IDs.
                var existingIds = $('#beds24_manual_image_ids').val();
                if (existingIds) {
                    ids = existingIds.split(',').concat(ids);
                }
                
                // Remove duplicates
                ids = ids.filter(function(item, pos) {
                    return ids.indexOf(item) == pos;
                });

                $('#beds24_manual_image_ids').val(ids.join(','));
                
                // Visual feedback (optional: we could append thumbnails immediately)
                // For now, let's just let the user know they need to click Update.
                $('#beds24-add-images').text('Images Added (' + ids.length + ' ready)');
            });
 
            // Finally, open the modal.
            mediaFrame.open();
        });

        // Amenities Search Live Filtering
        $('.beds24-amenities-search').on('keyup', function() {
            var searchTerm = $(this).val().toLowerCase();
            $('.beds24-amenity-item').each(function() {
                var amenityName = $(this).find('span').text().toLowerCase();
                if (amenityName.indexOf(searchTerm) !== -1) {
                    $(this).removeClass('hidden').show();
                } else {
                    $(this).addClass('hidden').hide();
                }
            });
        });

        });
    });
 
})(jQuery);
