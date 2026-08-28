define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    return function (config, element) {
        var $root = $(element),
            $button = $root.find('[data-role="submit"]'),
            $email = $root.find('[data-role="to"]'),
            $formKey = $root.find('[data-role="form-key"]'),
            $result = $root.find('[data-role="result"]');

        function showResult(success, message) {
            $result
                .css('color', success ? '#79A22E' : '#e02b27')
                .text(message || '');
        }

        $button.on('click', function () {
            var to = $.trim($email.val());

            if (!to) {
                showResult(false, $t('Please enter a valid email address.'));
                return;
            }

            $button.prop('disabled', true);
            showResult(true, $t('Sending...'));

            $.ajax({
                url: config.url,
                type: 'POST',
                dataType: 'json',
                data: {
                    to: to,
                    form_key: $formKey.val()
                }
            }).done(function (response) {
                showResult(!!response.success, response.message);
            }).fail(function () {
                showResult(false, $t('Unable to reach the server. Please try again.'));
            }).always(function () {
                $button.prop('disabled', false);
            });
        });
    };
});
