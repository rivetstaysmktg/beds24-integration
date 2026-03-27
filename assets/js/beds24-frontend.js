
jQuery(document).ready(function ($) {

    tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                colors: {
                    primary: "#D4AF37",
                    "on-primary": "#ffffff",
                    surface: "#f8f9fa",
                    "on-surface": "#191c1d",
                    secondary: "#5f5e5e",
                    "outline-variant": "#d0c5af",
                    "surface-container-low": "#f3f4f5",
                    "surface-container": "#edeeef",
                    "surface-container-high": "#e7e8e9",
                    "surface-container-highest": "#e1e3e4",
                    "primary-container": "#dcab45",
                    "on-primary-container": "#5b4000",
                    "primary-fixed": "#ffdea4",
                    "on-primary-fixed": "#261900",
                },
                fontFamily: {
                    headline: ["Plus Jakarta Sans", "sans-serif"],
                    body: ["Manrope", "sans-serif"],
                    label: ["Manrope", "sans-serif"]
                },
                borderRadius: {
                    DEFAULT: "0.5rem",
                    lg: "0.75rem",
                    xl: "1rem",
                    "2xl": "1.5rem",
                    "3xl": "2rem",
                    full: "9999px"
                },
            },
        },
    };

    // Calendar Logic
    let currentMonthView = new Date();
    currentMonthView.setDate(1); // Start of month

    let arriveDate = null;
    let departDate = null;

    const $monthsWrapper = $('#monthsWrapper');
    const $arriveEl = $('#arriveValue');
    const $departEl = $('#departValue');

    function renderCalendar() {
        $monthsWrapper.empty();

        // Render 2 months
        for (let i = 0; i < 2; i++) {
            const viewMonth = new Date(currentMonthView);
            viewMonth.setMonth(currentMonthView.getMonth() + i);

            const $monthDiv = $('<div>').addClass('month');

            const monthTitle = viewMonth.toLocaleString('default', { month: 'long', year: 'numeric' });

            // Header with "Clear" for the second month (optional, as per your design)
            let headerHTML = `<h4>${monthTitle} ${i === 1 ? '<span class="clear-btn" style="cursor:pointer; font-size: 0.8em; opacity: 0.7;">Clear</span>' : ''}</h4>`;

            headerHTML += `
                        <div class="days-grid header">
                            <span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span>
                        </div>
                    `;

            const $daysGrid = $('<div>').addClass('days-grid');

            // Get empty slots (Corrected for Monday-based week)
            // JS Day: 0=Sun, 1=Mon... So Monday based: (day + 6) % 7
            let firstDay = viewMonth.getDay();
            let emptySlots = (firstDay + 6) % 7;

            for (let j = 0; j < emptySlots; j++) {
                $('<span>').addClass('empty').appendTo($daysGrid);
            }

            const daysInMonth = new Date(viewMonth.getFullYear(), viewMonth.getMonth() + 1, 0).getDate();
            for (let day = 1; day <= daysInMonth; day++) {
                const $span = $('<span>').text(day);

                const dateObj = new Date(viewMonth.getFullYear(), viewMonth.getMonth(), day);

                // Highlight logic
                if (arriveDate && dateObj.getTime() === arriveDate.getTime()) $span.addClass('selected');
                if (departDate && dateObj.getTime() === departDate.getTime()) $span.addClass('selected');

                if (arriveDate && departDate && dateObj > arriveDate && dateObj < departDate) {
                    $span.addClass('in-range');
                }

                $span.on('click', (e) => selectDate(dateObj));
                $daysGrid.append($span);
            }

            $monthDiv.html(headerHTML);
            $monthDiv.append($daysGrid);
            $monthsWrapper.append($monthDiv);
        }
    }

    function selectDate(date) {
        if (!arriveDate || (arriveDate && departDate)) {
            arriveDate = date;
            departDate = null;
            $arriveEl.text(date.toISOString().split('T')[0]);
            $departEl.text('Depart');
        } else if (date < arriveDate) {
            arriveDate = date;
            $arriveEl.text(date.toISOString().split('T')[0]);
        } else if (date > arriveDate) {
            departDate = date;
            $departEl.text(date.toISOString().split('T')[0]);
        }
        renderCalendar();
    }

    $(document).on('click', '.clear-btn', function (e) {
        e.stopPropagation();
        arriveDate = null;
        departDate = null;
        $arriveEl.text('Arrive');
        $departEl.text('Depart');
        renderCalendar();
    });

    $('#prevMonth').on('click', function (e) {
        e.stopPropagation();
        currentMonthView.setMonth(currentMonthView.getMonth() - 1);
        renderCalendar();
    });

    $('#nextMonth').on('click', function (e) {
        e.stopPropagation();
        currentMonthView.setMonth(currentMonthView.getMonth() + 1);
        renderCalendar();
    });

    // Initial Render
    renderCalendar();

    window.toggleDropdown = function (event, dropdownId) {
        const $searchBar = $('.search-bar');

        // ON MOBILE: If bar is NOT expanded yet, just expand it and DON'T open dropdown
        if ($(window).width() <= 1024 && !$searchBar.hasClass('is-expanded')) {
            $searchBar.addClass('is-expanded');
            return;
        }

        event.stopPropagation();
        const $dropdown = $('#' + dropdownId);
        const $trigger = $(event.currentTarget);

        // On mobile, if we reach here, bar is already expanded
        if ($(window).width() <= 1024) {
            $dropdown.insertAfter($trigger);
        }

        if ($dropdown.hasClass('show')) {
            $dropdown.removeClass('show');
            return;
        }
        closeAllDropdowns();
        $dropdown.addClass('show');
    };

    function closeAllDropdowns() {
        $('.dropdown-menu').removeClass('show');
    }

    // Close dropdowns on outside click
    $(document).on('click', function (event) {
        closeAllDropdowns();

        // Collapse search bar on mobile if clicking outside
        const $searchBar = $('.search-bar');
        if ($(window).width() <= 1024 && !$searchBar.is(event.target) && $searchBar.has(event.target).length === 0) {
            $searchBar.removeClass('is-expanded');
        }
    });

    // Mobile Search Bar Expansion
    $('.search-bar').on('click', function (e) {
        if ($(window).width() <= 1024) {
            $(this).addClass('is-expanded');
        }
    });

    $('.dropdown-menu').on('click', function (event) {
        event.stopPropagation();
    });

    // Guest Counter Logic
    let adults = 1;
    let children = 0;

    window.changeGuests = function (type, change) {
        if (type === 'adult') {
            adults = Math.max(1, adults + change);
            $('#adultCount').text(adults);
        } else {
            children = Math.max(0, children + change);
            $('#childCount').text(children);
        }
        // Update main display
        $('#guestDisplay').text(adults + children);
    };

    window.openBeds24Booking = function (propertyId, roomId) {
        var $modal = $('#beds24-booking-modal-' + propertyId);
        if ($modal.length) {
            $modal.show();
            $modal.find('.beds24-room-input').val(roomId);
        }
    };

    window.closeBeds24Booking = function (propertyId) {
        var $modal = $('#beds24-booking-modal-' + propertyId);
        if ($modal.length) {
            $modal.hide();
            // Reset form
            $modal.find('form')[0].reset();
            $modal.find('.beds24-availability-result').hide();
            $modal.find('.beds24-guest-details').hide();
            $modal.find('.beds24-check-btn').css('display', 'inline-block');
        }
    };


    // Sort Dropdown Toggle
    $('#sortDropdown').on('click', function (e) {
        e.stopPropagation();
        $('#sortMenu').slideToggle(200);
    });

    $(document).on('click', function () {
        $('#sortMenu').slideUp(200);
    });

    // Sort Menu Selection
    $('#sortMenu li').on('click', function () {
        var selectedSort = $(this).text();
        $('#currentSort').text(selectedSort);
        $('#sortMenu li').removeClass('active');
        $(this).addClass('active');
        // Trigger sort action if needed
    });

    // Filter Buttons
    $('.filter-btn').on('click', function () {
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');
        var filter = $(this).data('filter');
        // Trigger filter action if needed
    });

    // Learn More / Show Less Toggle
    $('.rs-learn-more-btn').on('click', function () {
        var $container = $(this).closest('.rs-description-container');
        var $text = $container.find('.rs-description-text');

        if ($container.hasClass('expanded')) {
            $container.removeClass('expanded');
            $text.css({
                'display': '-webkit-box',
                '-webkit-line-clamp': '2',
                '-webkit-box-orient': 'vertical',
                'overflow': 'hidden'
            });
            $(this).text('Learn more ...');
        } else {
            $container.addClass('expanded');
            $text.css({
                'display': 'block',
                'overflow': 'visible'
            });
            $(this).text('Show less');
        }
    });

    // VIEW Dropdown logic
    $('#viewBtn').on('click', function (e) {
        e.stopPropagation();
        $('#viewMenu').toggleClass('show');
    });

    $('#viewMenu li').on('click', function () {
        $('#viewMenu').removeClass('show');
    });

    // Close menus on outside click
    $(document).on('click', function (event) {
        $('#sortMenu').slideUp(200);
        $('#viewMenu').removeClass('show');

        // Close filter panel and collapse search bar on mobile if clicking outside
        const $searchBar = $('.search-bar');
        const $filterPanel = $('#filterPanel');
        if ($(window).width() <= 880 && !$searchBar.is(event.target) && $searchBar.has(event.target).length === 0 && !$filterPanel.is(event.target) && $filterPanel.has(event.target).length === 0) {
            $filterPanel.removeClass('open');
            $searchBar.removeClass('is-expanded');
        }
    });

    // Filter Panel Toggle
    $('.filter-btn').on('click', function (e) {
        // Only toggle panel if this button is physically triggering the panel (adjust selector if needed)
        // Check if there's a filter panel button vs the tab buttons
        if ($(this).closest('.filter-tabs').length === 0) {
            e.stopPropagation();
            $('#filterPanel').toggleClass('open');
            closeAllDropdowns();
        }
    });

    // Reset and Apply Filter Buttons
    $('.reset-filters').on('click', function () {
        $('#filterPanel').removeClass('open');
    });

    $('.apply-filters').on('click', function () {
        $('#filterPanel').removeClass('open');
    });

    // More Amenities Toggle (Global for inline onclick)
    window.toggleMore = function (event) {
        event.stopPropagation();
        var $extra = $('.extra-amenities');
        var $btn = $(event.currentTarget);
        if ($extra.hasClass('show')) {
            $extra.removeClass('show');
            $btn.html('More <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-left:5px"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>');
        } else {
            $extra.addClass('show');
            $btn.html('Less <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-left:5px"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>');
        }
    };

    // Price Slider Logic
    function updateSlider(e) {
        var $minInput = $('#minPrice');
        var $maxInput = $('#maxPrice');
        var $track = $('#sliderTrack');
        var $display = $('#priceDisplay');

        if (!$minInput.length || !$maxInput.length) return;

        var minVal = parseInt($minInput.val());
        var maxVal = parseInt($maxInput.val());

        // Prevent handles from crossing
        if (maxVal - minVal < 20) {
            if (e && e.target.id === 'minPrice') {
                $minInput.val(maxVal - 20);
                minVal = maxVal - 20;
            } else if (e && e.target.id === 'maxPrice') {
                $maxInput.val(minVal + 20);
                maxVal = minVal + 20;
            }
        }

        // Update Track Style
        var percent1 = (minVal / $minInput.prop('max')) * 100;
        var percent2 = (maxVal / $maxInput.prop('max')) * 100;

        $track.css('background', 'linear-gradient(to right, rgba(255,255,255,0.1) ' + percent1 + '%, #D4AF37 ' + percent1 + '%, #D4AF37 ' + percent2 + '%, rgba(255,255,255,0.1) ' + percent2 + '%)');

        // Update Display Text
        $display.text('CA$' + minVal + '.00 - CA$' + maxVal + '.00');
    }

    // Bind slider events and initialize
    $('#minPrice, #maxPrice').on('input', updateSlider);
    updateSlider();

    // Photo Gallery Slider Initialization
    let gallerySwiper = null;

    function initGallerySwiper() {
        if (!gallerySwiper && $('.gallery-swiper').length) {
            gallerySwiper = new Swiper('.gallery-swiper', {
                loop: true,
                spaceBetween: 30,
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                keyboard: {
                    enabled: true,
                },
            });
        }
    }

    window.openGallery = function (index) {
        const $modal = $('#galleryModal');
        $modal.removeClass('hidden');
        $('body').css('overflow', 'hidden');
        
        initGallerySwiper();
        
        if (gallerySwiper) {
            gallerySwiper.slideToLoop(index, 0);
            gallerySwiper.update();
        }
    };

    // Override the global toggleModal if we want to handle more logic
    const originalToggleModal = window.toggleModal;
    window.toggleModal = function(id) {
        if (id === 'galleryModal') {
            const $modal = $('#' + id);
            if ($modal.hasClass('hidden')) {
                window.openGallery(0);
            } else {
                $modal.addClass('hidden');
                $('body').css('overflow', 'auto');
            }
        } else if (typeof originalToggleModal === 'function') {
            originalToggleModal(id);
        } else {
            // Fallback if not yet defined globally
            const modal = document.getElementById(id);
            if (modal.classList.contains('hidden')) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            } else {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }
    };

});