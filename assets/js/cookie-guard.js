/**
 * Cookie Guard Frontend JavaScript
 * Version: 1.0.0
 */

(function($) {
    'use strict';

    var CookieGuard = {
        
        init: function() {
            this.checkConsent();
            this.bindEvents();
        },

        checkConsent: function() {
            var consent = this.getCookie('cookie_guard_consent');
            
            if (!consent) {
                // Show banner after a short delay
                setTimeout(function() {
                    $('.cookie-guard-banner').addClass('show');
                }, 500);
            } else {
                // Consent exists, show cookie icon and enable scripts
                this.showCookieIcon();
                this.enableScripts(JSON.parse(consent).preferences);
            }
        },

        bindEvents: function() {
            var self = this;

            // Accept all
            $(document).on('click', '.cookie-guard-accept', function(e) {
                e.preventDefault();
                self.acceptAll();
            });

            // Reject all
            $(document).on('click', '.cookie-guard-reject', function(e) {
                e.preventDefault();
                self.rejectAll();
            });

            // Open settings from banner or cookie icon
            $(document).on('click', '.cookie-guard-customize, .cookie-guard-open-settings, .cookie-guard-icon', function(e) {
                e.preventDefault();
                self.openSettings();
            });

            // Close settings
            $(document).on('click', '.cookie-guard-close, .cookie-guard-settings-overlay', function(e) {
                if (e.target === this) {
                    self.closeSettings();
                }
            });

            // Save preferences
            $(document).on('click', '.cookie-guard-save-preferences', function(e) {
                e.preventDefault();
                self.savePreferences();
            });

            // Accept from settings
            $(document).on('click', '.cookie-guard-accept-selected', function(e) {
                e.preventDefault();
                self.savePreferences();
            });

            // Keyboard accessibility
            $(document).on('keydown', '.cookie-guard-icon', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    self.openSettings();
                }
            });
        },

        acceptAll: function() {
            var preferences = {
                necessary: true,
                functional: true,
                analytics: true,
                marketing: true
            };

            this.saveConsent('accepted', preferences);
        },

        rejectAll: function() {
            var preferences = {
                necessary: true,
                functional: false,
                analytics: false,
                marketing: false
            };

            this.saveConsent('rejected', preferences);
        },

        savePreferences: function() {
            var preferences = {
                necessary: true, // Always true
                functional: $('#cookie-category-functional').is(':checked'),
                analytics: $('#cookie-category-analytics').is(':checked'),
                marketing: $('#cookie-category-marketing').is(':checked')
            };

            this.saveConsent('partial', preferences);
        },

        saveConsent: function(status, preferences) {
            var self = this;
            var consentData = {
                status: status,
                preferences: preferences,
                timestamp: new Date().toISOString()
            };

            // Save to cookie
            this.setCookie('cookie_guard_consent', JSON.stringify(consentData), 365);

            // Hide banner and settings
            $('.cookie-guard-banner').removeClass('show');
            $('.cookie-guard-settings-overlay').removeClass('show');

            // Show cookie icon
            this.showCookieIcon();

            // Send to server
            $.ajax({
                url: cookieGuardData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cookie_guard_save_consent',
                    nonce: cookieGuardData.nonce,
                    status: status,
                    preferences: preferences
                },
                success: function() {
                    // Enable scripts based on preferences
                    self.enableScripts(preferences);
                    
                    // Reload page to apply changes
                    location.reload();
                }
            });
        },

        showCookieIcon: function() {
            var $icon = $('.cookie-guard-icon');
            
            // Update colors from localized data
            if (cookieGuardData.iconBg) {
                $icon.css('background-color', cookieGuardData.iconBg);
            }
            if (cookieGuardData.iconColor) {
                $icon.find('svg').css('stroke', cookieGuardData.iconColor);
            }
            
            // Show icon with animation
            setTimeout(function() {
                $icon.addClass('show');
                
                // Add pulse animation for first 5 seconds
                $icon.addClass('pulse');
                setTimeout(function() {
                    $icon.removeClass('pulse');
                }, 5000);
            }, 300);
        },

        enableScripts: function(preferences) {
            // Enable scripts based on user preferences
            $('script[type="text/plain"]').each(function() {
                var $script = $(this);
                var category = $script.data('cookie-category');

                if (preferences[category]) {
                    // Create new script element
                    var newScript = document.createElement('script');
                    
                    // Copy attributes
                    if ($script.attr('src')) {
                        newScript.src = $script.attr('src');
                    }
                    
                    // Copy other attributes
                    $.each(this.attributes, function() {
                        if (this.name !== 'type' && this.name !== 'data-cookie-category') {
                            newScript.setAttribute(this.name, this.value);
                        }
                    });

                    // Copy inline content
                    if ($script.html()) {
                        newScript.text = $script.html();
                    }

                    // Replace old script with new one
                    $script.replaceWith(newScript);
                }
            });
        },

        openSettings: function() {
            $('.cookie-guard-settings-overlay').addClass('show');
            
            // Load current preferences if they exist
            var consent = this.getCookie('cookie_guard_consent');
            if (consent) {
                var preferences = JSON.parse(consent).preferences;
                $('#cookie-category-functional').prop('checked', preferences.functional);
                $('#cookie-category-analytics').prop('checked', preferences.analytics);
                $('#cookie-category-marketing').prop('checked', preferences.marketing);
            }
            
            // Focus on close button for accessibility
            setTimeout(function() {
                $('.cookie-guard-close').focus();
            }, 100);
        },

        closeSettings: function() {
            $('.cookie-guard-settings-overlay').removeClass('show');
            
            // Return focus to cookie icon if it exists
            if ($('.cookie-guard-icon').is(':visible')) {
                $('.cookie-guard-icon').focus();
            }
        },

        setCookie: function(name, value, days) {
            var expires = "";
            if (days) {
                var date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                expires = "; expires=" + date.toUTCString();
            }
            document.cookie = name + "=" + (value || "") + expires + "; path=/; SameSite=Lax";
        },

        getCookie: function(name) {
            var nameEQ = name + "=";
            var ca = document.cookie.split(';');
            for (var i = 0; i < ca.length; i++) {
                var c = ca[i];
                while (c.charAt(0) === ' ') c = c.substring(1, c.length);
                if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
            }
            return null;
        }
    };

    // Initialize when DOM is ready
    $(document).ready(function() {
        CookieGuard.init();
    });

})(jQuery);
