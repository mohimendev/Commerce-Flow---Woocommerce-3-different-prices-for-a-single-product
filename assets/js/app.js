jQuery(function ($) {

    /**
     * Price Card Selection
     */
    $('.cf-price-card').on('click', function () {

        // Remove active state
        $('.cf-price-card').removeClass('active');

        // Add active state
        $(this).addClass('active');

        // Check selected radio
        $(this).find('input[type="radio"]').prop('checked', true);

        // Get price type
        var priceType = $(this).data('price-type');

        // Set hidden field
        $('#cf_price_type').val(priceType);

    });


    /**
     * Student Price Verification
     *
     * Handle Add to Cart before WooCommerce AJAX.
     */
    $('form.cart').on('submit', function (e) {

        var priceType = $('#cf_price_type').val();

        // Only check Student Price
        if (priceType !== 'student') {
            return true;
        }

        // Approved student can continue normally
        if (
            typeof CFStudentData !== 'undefined'
            && CFStudentData.is_approved
        ) {
            return true;
        }

        // Stop WooCommerce Add to Cart
        e.preventDefault();

        // Redirect to verification page
        if (
            typeof CFStudentData !== 'undefined'
            && CFStudentData.verification_url
        ) {

            window.location.href =
                CFStudentData.verification_url;

        }

        return false;

    });

});