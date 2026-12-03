/**
 * ==============================================================================
 * THREAD & TALE — GLOBAL UNIFIED THEME ENGINE
 * Supports: 'light', 'dark', 'system' modes
 * Real-time OS Sync + LocalStorage Persistence + Anti-Flash Execution
 * Multi-tab synchronization via StorageEvent
 * ==============================================================================
 */

(function() {
    'use strict';

    const STORAGE_KEY = 'tt_global_theme';
    const LEGACY_ADMIN_KEY = 'tt_admin_theme';
    const LEGACY_CLIENT_KEY = 'tt_theme';

    const ThemeEngine = {
        /**
         * Get current saved preference: 'light', 'dark', or 'system' (default)
         */
        getPreference: function() {
            try {
                return localStorage.getItem(STORAGE_KEY) || 
                       localStorage.getItem(LEGACY_ADMIN_KEY) || 
                       localStorage.getItem(LEGACY_CLIENT_KEY) || 
                       'system';
            } catch (e) {
                return 'system';
            }
        },

        /**
         * Resolve the effective theme ('light' or 'dark') based on OS preference if 'system'
         */
        resolveEffectiveTheme: function(pref) {
            if (pref === 'light' || pref === 'dark') {
                return pref;
            }
            // System mode: inspect window.matchMedia
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                return 'dark';
            }
            return 'light';
        },

        /**
         * Apply theme to DOM elements with full backwards compatibility
         */
        applyTheme: function(effectiveTheme, pref) {
            const isDark = effectiveTheme === 'dark';
            const html = document.documentElement;
            const body = document.body;

            // 1. Set data-theme on <html> for CSS tokens
            html.setAttribute('data-theme', effectiveTheme);
            html.setAttribute('data-theme-preference', pref || this.getPreference());

            // 2. Set/remove dark-theme class on body for existing legacy selectors
            if (body) {
                if (isDark) {
                    body.classList.add('dark-theme');
                    body.classList.remove('light-theme');
                } else {
                    body.classList.remove('dark-theme');
                    body.classList.add('light-theme');
                }
            }

            // 3. Update all toggle button icons across both admin and client headers
            this.updateIcons(isDark, pref);

            // 4. Update dynamic charts if present (ApexCharts / Chart.js)
            if (typeof window.updateChartsTheme === 'function') {
                try { window.updateChartsTheme(isDark); } catch (e) {}
            }

            // Dispatch global CustomEvent for any reactive page components
            window.dispatchEvent(new CustomEvent('tt-theme-changed', {
                detail: { theme: effectiveTheme, preference: pref }
            }));
        },

        /**
         * Set explicit preference: 'light', 'dark', or 'system'
         */
        setTheme: function(newPref) {
            try {
                localStorage.setItem(STORAGE_KEY, newPref);
                // Sync legacy keys for complete backward compatibility
                if (newPref === 'system') {
                    const resolved = this.resolveEffectiveTheme('system');
                    localStorage.setItem(LEGACY_ADMIN_KEY, resolved);
                    localStorage.setItem(LEGACY_CLIENT_KEY, resolved);
                } else {
                    localStorage.setItem(LEGACY_ADMIN_KEY, newPref);
                    localStorage.setItem(LEGACY_CLIENT_KEY, newPref);
                }
            } catch (e) {}

            const effective = this.resolveEffectiveTheme(newPref);
            this.applyTheme(effective, newPref);
        },

        /**
         * Toggle between light and dark (or toggle through light -> dark -> system)
         */
        toggle: function() {
            const currentPref = this.getPreference();
            let nextPref;
            if (currentPref === 'light') {
                nextPref = 'dark';
            } else if (currentPref === 'dark') {
                nextPref = 'system';
            } else {
                nextPref = 'light';
            }
            this.setTheme(nextPref);
            return nextPref;
        },

        /**
         * Sync UI icons on buttons
         */
        updateIcons: function(isDark, pref) {
            // Client header toggle buttons
            const sunIcon = document.getElementById('themeToggleSunIcon');
            const moonIcon = document.getElementById('themeToggleMoonIcon');
            if (sunIcon && moonIcon) {
                if (isDark) {
                    sunIcon.style.display = 'none';
                    moonIcon.style.display = 'inline-block';
                } else {
                    sunIcon.style.display = 'inline-block';
                    moonIcon.style.display = 'none';
                }
            }

            // Admin topbar toggle buttons
            const adminToggles = document.querySelectorAll('.topbar-theme-toggle');
            adminToggles.forEach(btn => {
                if (isDark) {
                    btn.classList.add('is-dark');
                    btn.setAttribute('title', 'Theme: Dark Mode (Click to cycle)');
                    btn.setAttribute('aria-label', 'Switch theme');
                } else {
                    btn.classList.remove('is-dark');
                    btn.setAttribute('title', 'Theme: Light Mode (Click to cycle)');
                    btn.setAttribute('aria-label', 'Switch theme');
                }
            });
        },

        /**
         * Initialize listeners
         */
        init: function() {
            const pref = this.getPreference();
            const effective = this.resolveEffectiveTheme(pref);
            this.applyTheme(effective, pref);

            // Listen for OS system theme changes
            if (window.matchMedia) {
                const mq = window.matchMedia('(prefers-color-scheme: dark)');
                mq.addEventListener('change', () => {
                    if (this.getPreference() === 'system') {
                        const newEffective = this.resolveEffectiveTheme('system');
                        this.applyTheme(newEffective, 'system');
                    }
                });
            }

            // Multi-tab synchronization
            window.addEventListener('storage', (e) => {
                if (e.key === STORAGE_KEY || e.key === LEGACY_ADMIN_KEY || e.key === LEGACY_CLIENT_KEY) {
                    const newPref = ThemeEngine.getPreference();
                    const newEff = ThemeEngine.resolveEffectiveTheme(newPref);
                    ThemeEngine.applyTheme(newEff, newPref);
                }
            });
        }
    };

    // Expose globally
    window.ThemeEngine = ThemeEngine;

    // Run immediately to prevent any flash of unstyled theme
    const initialPref = ThemeEngine.getPreference();
    const initialEff = ThemeEngine.resolveEffectiveTheme(initialPref);
    document.documentElement.setAttribute('data-theme', initialEff);
    document.documentElement.setAttribute('data-theme-preference', initialPref);

    // Attach DOM listener
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            ThemeEngine.init();
        });
    } else {
        ThemeEngine.init();
    }
})();

