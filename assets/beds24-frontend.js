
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

    // Check Availability Button
    $('.beds24-check-btn').on('click', function () {
        var form = $(this).closest('form');
        var propertyId = form.data('property-id');
        var roomId = form.find('.beds24-room-input').val();
        var checkIn = form.find('input[name="check_in"]').val();
        var checkOut = form.find('input[name="check_out"]').val();
        var guests = form.find('input[name="guests"]').val();
        var resultDiv = form.find('.beds24-availability-result');

        if (!checkIn || !checkOut) {
            alert('Please select check-in and check-out dates.');
            return;
        }

        resultDiv.html('Checking...');
        resultDiv.show();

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
            success: function (response) {
                if (response.success) {
                    resultDiv.html('<span style="color:green">Available!</span>');
                    form.find('.beds24-guest-details').slideDown();
                    form.find('.beds24-check-btn').hide();
                } else {
                    resultDiv.html('<span style="color:red">Error: ' + response.data + '</span>');
                }
            },
            error: function () {
                resultDiv.html('<span style="color:red">An unexpected error occurred.</span>');
            }
        });
    });

    // Submit Booking Form
    $('.beds24-booking-form').on('submit', function (e) {
        e.preventDefault();

        var form = $(this);
        var submitBtn = form.find('.beds24-submit-btn');
        submitBtn.prop('disabled', true).text('Booking...');

        var data = {
            action: 'beds24_create_booking',
            nonce: beds24_ajax.nonce,
            property_id: form.data('property-id'),
            room_id: form.find('.beds24-room-input').val(),
            check_in: form.find('input[name="check_in"]').val(),
            check_out: form.find('input[name="check_out"]').val(),
            guests: form.find('input[name="guests"]').val(),
            first_name: form.find('input[name="first_name"]').val(),
            last_name: form.find('input[name="last_name"]').val(),
            email: form.find('input[name="email"]').val()
        };

        $.ajax({
            url: beds24_ajax.ajax_url,
            type: 'POST',
            data: data,
            success: function (response) {
                if (response.success) {
                    alert('Booking Successful!');
                    window.closeBeds24Booking(data.property_id);
                } else {
                    alert('Booking Failed: ' + response.data);
                    submitBtn.prop('disabled', false).text('Confirm Booking');
                }
            },
            error: function () {
                alert('An unexpected error occurred.');
                submitBtn.prop('disabled', false).text('Confirm Booking');
            }
        });
    });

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

});

// Calendar Logic
let currentMonthView = new Date();
currentMonthView.setDate(1); // Start of month

let arriveDate = null;
let departDate = null;

const monthsWrapper = document.getElementById('monthsWrapper');
const arriveEl = document.getElementById('arriveValue');
const departEl = document.getElementById('departValue');

function renderCalendar() {
    monthsWrapper.innerHTML = '';

    // Render 2 months
    for (let i = 0; i < 2; i++) {
        const viewMonth = new Date(currentMonthView);
        viewMonth.setMonth(currentMonthView.getMonth() + i);

        const monthDiv = document.createElement('div');
        monthDiv.className = 'month';

        const monthTitle = viewMonth.toLocaleString('default', { month: 'long', year: 'numeric' });

        // Header with "Clear" for the second month (optional, as per your design)
        let headerHTML = `<h4>${monthTitle} ${i === 1 ? '<span class="clear-btn" onclick="clearDates(event)">Clear</span>' : ''}</h4>`;

        headerHTML += `
                    <div class="days-grid header">
                        <span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span>
                    </div>
                `;

        const daysGrid = document.createElement('div');
        daysGrid.className = 'days-grid';

        // Get empty slots (Corrected for Monday-based week)
        // JS Day: 0=Sun, 1=Mon... So Monday based: (day + 6) % 7
        let firstDay = viewMonth.getDay();
        let emptySlots = (firstDay + 6) % 7;

        for (let j = 0; j < emptySlots; j++) {
            const span = document.createElement('span');
            span.className = 'empty';
            daysGrid.appendChild(span);
        }

        const daysInMonth = new Date(viewMonth.getFullYear(), viewMonth.getMonth() + 1, 0).getDate();
        for (let day = 1; day <= daysInMonth; day++) {
            const span = document.createElement('span');
            span.innerText = day;

            const dateObj = new Date(viewMonth.getFullYear(), viewMonth.getMonth(), day);

            // Highlight logic
            if (arriveDate && dateObj.getTime() === arriveDate.getTime()) span.classList.add('selected');
            if (departDate && dateObj.getTime() === departDate.getTime()) span.classList.add('selected');

            if (arriveDate && departDate && dateObj > arriveDate && dateObj < departDate) {
                span.classList.add('in-range');
            }

            span.onclick = (e) => selectDate(dateObj);
            daysGrid.appendChild(span);
        }

        monthDiv.innerHTML = headerHTML;
        monthDiv.appendChild(daysGrid);
        monthsWrapper.appendChild(monthDiv);
    }
}

function selectDate(date) {
    if (!arriveDate || (arriveDate && departDate)) {
        arriveDate = date;
        departDate = null;
        arriveEl.innerText = date.toISOString().split('T')[0];
        departEl.innerText = 'Depart';
    } else if (date < arriveDate) {
        arriveDate = date;
        arriveEl.innerText = date.toISOString().split('T')[0];
    } else if (date > arriveDate) {
        departDate = date;
        departEl.innerText = date.toISOString().split('T')[0];
    }
    renderCalendar();
}

function clearDates(e) {
    e.stopPropagation();
    arriveDate = null;
    departDate = null;
    arriveEl.innerText = 'Arrive';
    departEl.innerText = 'Depart';
    renderCalendar();
}

document.getElementById('prevMonth').onclick = (e) => {
    e.stopPropagation();
    currentMonthView.setMonth(currentMonthView.getMonth() - 1);
    renderCalendar();
};

document.getElementById('nextMonth').onclick = (e) => {
    e.stopPropagation();
    currentMonthView.setMonth(currentMonthView.getMonth() + 1);
    renderCalendar();
};

// Initial Render
renderCalendar();

function toggleDropdown(event, dropdownId) {
    const searchBar = document.querySelector('.search-bar');

    // ON MOBILE: If bar is NOT expanded yet, just expand it and DON'T open dropdown
    if (window.innerWidth <= 880 && !searchBar.classList.contains('is-expanded')) {
        searchBar.classList.add('is-expanded');
        return;
    }

    event.stopPropagation();
    const dropdown = document.getElementById(dropdownId);
    const trigger = event.currentTarget;

    // On mobile, if we reach here, bar is already expanded
    if (window.innerWidth <= 880) {
        trigger.insertAdjacentElement('afterend', dropdown);
    }

    if (dropdown.classList.contains('show')) {
        dropdown.classList.remove('show');
        return;
    }
    closeAllDropdowns();
    dropdown.classList.add('show');
}

function closeAllDropdowns() {
    const dropdowns = document.querySelectorAll('.dropdown-menu');
    dropdowns.forEach(menu => {
        menu.classList.remove('show');
    });
}

// Filter Panel Toggle
document.querySelector('.filter-btn').addEventListener('click', function (e) {
    e.stopPropagation();
    const panel = document.getElementById('filterPanel');
    panel.classList.toggle('open');
    closeAllDropdowns();
});

// More Amenities Toggle
function toggleMore(event) {
    event.stopPropagation();
    const extra = document.querySelector('.extra-amenities');
    const btn = event.currentTarget;
    if (extra.classList.contains('show')) {
        extra.classList.remove('show');
        btn.innerHTML = 'More <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-left:5px"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>';
    } else {
        extra.classList.add('show');
        btn.innerHTML = 'Less <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-left:5px"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>';
    }
}

// Price Slider Logic
function updateSlider(e) {
    const minInput = document.getElementById('minPrice');
    const maxInput = document.getElementById('maxPrice');
    const track = document.getElementById('sliderTrack');
    const display = document.getElementById('priceDisplay');

    let minVal = parseInt(minInput.value);
    let maxVal = parseInt(maxInput.value);

    // Prevent handles from crossing
    if (maxVal - minVal < 20) {
        if (e && e.target.id === 'minPrice') {
            minInput.value = maxVal - 20;
            minVal = maxVal - 20;
        } else if (e && e.target.id === 'maxPrice') {
            maxInput.value = minVal + 20;
            maxVal = minVal + 20;
        }
    }

    // Update Track Style
    const percent1 = (minVal / minInput.max) * 100;
    const percent2 = (maxVal / maxInput.max) * 100;
    track.style.background = `linear-gradient(to right, rgba(255,255,255,0.1) ${percent1}%, #D4AF37 ${percent1}%, #D4AF37 ${percent2}%, rgba(255,255,255,0.1) ${percent2}%)`;

    // Update Display Text
    display.innerText = `CA$${minVal}.00 - CA$${maxVal}.00`;
}

// Initial call to set slider track
updateSlider();

// Close dropdowns on outside click
document.addEventListener('click', function (event) {
    closeAllDropdowns();

    // Collapse search bar and filter panel on mobile if clicking outside
    const searchBar = document.querySelector('.search-bar');
    const filterPanel = document.getElementById('filterPanel');
    if (window.innerWidth <= 880 && !searchBar.contains(event.target) && !filterPanel.contains(event.target)) {
        searchBar.classList.remove('is-expanded');
        filterPanel.classList.remove('open');
    }
});

// Mobile Search Bar Expansion
document.querySelector('.search-bar').addEventListener('click', function (e) {
    if (window.innerWidth <= 880) {
        this.classList.add('is-expanded');
    }
});

document.querySelectorAll('.dropdown-menu, .filter-panel').forEach(menu => {
    menu.addEventListener('click', function (event) {
        event.stopPropagation();
    });
});

// Guest Counter Logic
let adults = 1;
let children = 0;

function changeGuests(type, change) {
    if (type === 'adult') {
        adults = Math.max(1, adults + change);
        document.getElementById('adultCount').innerText = adults;
    } else {
        children = Math.max(0, children + change);
        document.getElementById('childCount').innerText = children;
    }
    // Update main display
    document.getElementById('guestDisplay').innerText = adults + children;
}

// Reset and Apply Filter Buttons
document.querySelector('.reset-filters').addEventListener('click', () => {
    document.getElementById('filterPanel').classList.remove('open');
});

document.querySelector('.apply-filters').addEventListener('click', () => {
    document.getElementById('filterPanel').classList.remove('open');
});