/**
 * TVTCommerce SMTP Config — provider preset auto-fill for the admin system config form.
 *
 * Magento's system config form renders each field with a predictable HTML element id of
 * "{section_id}_{group_id}_{field_id}" — for this section that's
 * "tvtcommerce_smtp_general_provider", "..._host", "..._port", "..._encryption". This module
 * listens for a change on the provider dropdown and, when the selected value has a matching
 * preset (see Model/ProviderPresets.php — the single source of truth for these values, also
 * serialized server-side into the "presets" config below via
 * Block/Adminhtml/System/Config/PresetData.php), fills in Host/Port/Encryption and triggers a
 * "change" event on each so Magento's own field-dependency/validation JS also reacts.
 *
 * This template (view/adminhtml/layout/adminhtml_system_config_edit.xml) is shared by EVERY
 * Stores > Configuration section, not just this module's own — every jQuery lookup below is
 * guarded so this is a complete no-op (no errors) on any other config section page where these
 * field ids don't exist.
 */
define(['jquery'], function ($) {
    'use strict';

    return function (config) {
        var presets = (config && config.presets) || {};
        var fieldIdPrefix = (config && config.fieldIdPrefix) || '';
        var $providerField = $('#' + fieldIdPrefix + 'provider');

        if ($providerField.length === 0) {
            // Not on the SMTP Config section — nothing to do.
            return;
        }

        $providerField.on('change', function () {
            var preset = presets[$(this).val()];

            if (!preset) {
                // No matching preset (e.g. "custom") — leave existing field values untouched.
                return;
            }

            setFieldValue(fieldIdPrefix + 'host', preset.host);
            setFieldValue(fieldIdPrefix + 'port', preset.port);
            setFieldValue(fieldIdPrefix + 'encryption', preset.encryption);
        });

        function setFieldValue(fieldId, value) {
            var $field = $('#' + fieldId);

            if ($field.length) {
                $field.val(value).trigger('change');
            }
        }
    };
});
