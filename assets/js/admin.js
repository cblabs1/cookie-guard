/**
 * Cookie Guard Modern Admin JavaScript
 * Version: 1.0.0
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        // Initialize color pickers
        if ($.fn.wpColorPicker) {
            $('.cookie-guard-color-input').wpColorPicker({
                change: function(event, ui) {
                    $(this).val(ui.color.toString());
                }
            });
        }

        // Tab switching
        $('.cookie-guard-tab').on('click', function(e) {
            e.preventDefault();
            
            var tab = $(this).data('tab');
            
            // Update tab states
            $('.cookie-guard-tab').removeClass('active');
            $(this).addClass('active');
            
            // Update panel visibility
            $('.cookie-guard-tab-panel').removeClass('active');
            $('.cookie-guard-tab-panel[data-panel="' + tab + '"]').addClass('active');
            
            // Save active tab to localStorage
            localStorage.setItem('cookie_guard_active_tab', tab);
        });

        // Restore last active tab
        var lastTab = localStorage.getItem('cookie_guard_active_tab');
        if (lastTab) {
            $('.cookie-guard-tab[data-tab="' + lastTab + '"]').trigger('click');
        }

        // Validate JSON in custom scripts field
        $('#cookie_guard_custom_scripts').on('blur', function() {
            var value = $(this).val().trim();
            var $field = $(this);
            
            if (value === '') {
                $field.css('border-color', '');
                return;
            }
            
            try {
                var parsed = JSON.parse(value);
                
                if (!Array.isArray(parsed)) {
                    showNotification('error', 'Custom scripts must be a JSON array.');
                    $field.css('border-color', '#f56565');
                    return;
                }
                
                // Validate each entry
                for (var i = 0; i < parsed.length; i++) {
                    if (!parsed[i].pattern || !parsed[i].category) {
                        showNotification('error', 'Each script must have both "pattern" and "category" properties.');
                        $field.css('border-color', '#f56565');
                        return;
                    }
                    
                    var validCategories = ['necessary', 'functional', 'analytics', 'marketing'];
                    if (validCategories.indexOf(parsed[i].category) === -1) {
                        showNotification('error', 'Invalid category: ' + parsed[i].category + '. Must be one of: ' + validCategories.join(', '));
                        $field.css('border-color', '#f56565');
                        return;
                    }
                }
                
                $field.css('border-color', '#48bb78');
                showNotification('success', 'JSON is valid!');
                
            } catch (e) {
                showNotification('error', 'Invalid JSON format. Please check your syntax.');
                $field.css('border-color', '#f56565');
            }
        });

        // Reset border color on focus
        $('#cookie_guard_custom_scripts').on('focus', function() {
            $(this).css('border-color', '');
        });

        // Auto-dismiss success notices
        setTimeout(function() {
            $('.cookie-guard-notice-success').fadeOut();
        }, 5000);

        // Toggle popup position field based on banner style
        function togglePopupPositionField() {
            var bannerStyle = $('select[name="cookie_guard_banner_style"]').val();
            var $popupPositionField = $('.cookie-guard-popup-position-field');
            
            if (bannerStyle === 'popup') {
                $popupPositionField.slideDown(300);
            } else {
                $popupPositionField.slideUp(300);
            }
        }
        
        // Initialize on page load
        togglePopupPositionField();
        
        // Handle banner style changes
        $('select[name="cookie_guard_banner_style"]').on('change', function() {
            togglePopupPositionField();
        });

    });

    // Show notification helper
    function showNotification(type, message) {
        var icon = type === 'success' 
            ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>'
            : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
        
        var className = type === 'success' ? 'cookie-guard-notice-success' : 'cookie-guard-notice-error';
        
        var $notice = $('<div class="cookie-guard-notice ' + className + '">' + icon + '<span>' + message + '</span></div>');
        
        $('.cookie-guard-modern-wrapper').prepend($notice);
        
        setTimeout(function() {
            $notice.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }

})(jQuery);
