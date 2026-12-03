/**
 * Thread & Tale — Header Live Product Search Controller
 * Connects #ttHeaderSearchInput to client/api/search_suggestions.php
 * with debounced instant dropdown results, keyboard nav, and safe form submission.
 */
(function () {
    'use strict';

    if (window.__ttHeaderSearchInitialized) return;
    window.__ttHeaderSearchInitialized = true;

    function escHtml(val) {
        return String(val || '').replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function safeUrl(u) {
        var s = String(u || '').trim();
        if (/^(https?:\/\/|\/)/i.test(s) && !/^\/\//.test(s)) {
            return escHtml(s);
        }
        return '#';
    }

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('ttHeaderSearchForm');
        var input = document.getElementById('ttHeaderSearchInput');
        var clearBtn = document.getElementById('ttHeaderSearchClear');
        var dropdown = document.getElementById('ttHeaderSearchDropdown');

        if (!form || !input || !dropdown) return;

        var baseUrl = (window.BASE_URL || '').replace(/\/+$/, '');
        var fallbackImg = baseUrl + '/assets/images/logo.jpg';
        var searchTimer = null;
        var activeController = null;
        var activeIdx = -1;
        var lastQuery = '';

        function updateClearVisibility() {
            if (!clearBtn) return;
            clearBtn.classList.toggle('is-visible', input.value.trim().length > 0);
        }

        function closeDropdown() {
            dropdown.classList.remove('is-open');
            activeIdx = -1;
        }

        function openDropdown() {
            dropdown.classList.add('is-open');
        }

        function highlightItem(idx) {
            var items = dropdown.querySelectorAll('.tt-hs-item');
            items.forEach(function (el, i) {
                el.classList.toggle('is-active', i === idx);
            });
            activeIdx = idx;
            if (idx >= 0 && items[idx]) {
                items[idx].scrollIntoView({ block: 'nearest' });
            }
        }

        function renderResults(query, data) {
            var items = (data && Array.isArray(data.results)) ? data.results : [];
            var total = (data && typeof data.total === 'number') ? data.total : items.length;
            var searchPageUrl = baseUrl + '/client/search.php?q=' + encodeURIComponent(query);

            if (!items.length) {
                dropdown.innerHTML =
                    '<div class="tt-hs-status">' +
                    'No matching pieces found for <strong>"' + escHtml(query) + '"</strong>.' +
                    '</div>' +
                    '<a href="' + safeUrl(baseUrl + '/client/products.php') + '" class="tt-hs-footer">' +
                    '<span>Explore All Collections</span>' +
                    '<i class="fas fa-arrow-right"></i>' +
                    '</a>';
                openDropdown();
                return;
            }

            var html = '<div class="tt-hs-list">';
            items.forEach(function (item) {
                var soldOut = (typeof item.stock_quantity === 'number' && item.stock_quantity <= 0)
                    ? '<span style="color:#E11D48;font-weight:700;">Out of Stock</span>'
                    : '';
                html +=
                    '<a href="' + safeUrl(item.url) + '" class="tt-hs-item" role="option">' +
                        '<img src="' + safeUrl(item.image || fallbackImg) + '" alt="' + escHtml(item.name) + '" class="tt-hs-thumb" onerror="this.onerror=null;this.src=\'' + safeUrl(fallbackImg) + '\';">' +
                        '<div class="tt-hs-meta">' +
                            '<div class="tt-hs-name">' + escHtml(item.name) + '</div>' +
                            '<div class="tt-hs-sub">' +
                                '<span>' + escHtml(item.category_name || 'Couture') + '</span>' +
                                soldOut +
                            '</div>' +
                        '</div>' +
                        '<div class="tt-hs-price">' + escHtml(item.formatted_price || '') + '</div>' +
                    '</a>';
            });
            html += '</div>';
            html +=
                '<a href="' + safeUrl(searchPageUrl) + '" class="tt-hs-footer">' +
                    '<span>View all ' + escHtml(String(total)) + ' result' + (total === 1 ? '' : 's') + ' for "' + escHtml(query) + '"</span>' +
                    '<i class="fas fa-arrow-right"></i>' +
                '</a>';

            dropdown.innerHTML = html;
            activeIdx = -1;
            openDropdown();
        }

        function fetchSuggestions(query) {
            if (activeController) {
                activeController.abort();
            }
            activeController = typeof AbortController !== 'undefined' ? new AbortController() : null;

            dropdown.innerHTML = '<div class="tt-hs-status"><i class="fas fa-spinner fa-spin"></i> Searching catalog...</div>';
            openDropdown();

            var opts = activeController ? { signal: activeController.signal } : {};
            fetch(baseUrl + '/client/api/search_suggestions.php?q=' + encodeURIComponent(query), opts)
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (input.value.trim() !== query) return;
                    lastQuery = query;
                    renderResults(query, data);
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    dropdown.innerHTML = '<div class="tt-hs-status">Press Enter to view search results.</div>';
                    openDropdown();
                });
        }

        input.addEventListener('input', function () {
            updateClearVisibility();
            clearTimeout(searchTimer);
            var q = input.value.trim();
            if (!q.length) {
                lastQuery = '';
                closeDropdown();
                dropdown.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(function () {
                fetchSuggestions(q);
            }, 180);
        });

        input.addEventListener('focus', function () {
            var q = input.value.trim();
            if (q.length > 0) {
                if (q === lastQuery && dropdown.innerHTML.trim() !== '') {
                    openDropdown();
                } else {
                    fetchSuggestions(q);
                }
            }
        });

        input.addEventListener('keydown', function (e) {
            if (!dropdown.classList.contains('is-open')) return;
            var items = dropdown.querySelectorAll('.tt-hs-item');
            if (e.key === 'Escape') {
                closeDropdown();
                return;
            }
            if (!items.length) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightItem((activeIdx + 1) % items.length);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightItem((activeIdx - 1 + items.length) % items.length);
            } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
                e.preventDefault();
                window.location.href = items[activeIdx].href;
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                lastQuery = '';
                updateClearVisibility();
                closeDropdown();
                dropdown.innerHTML = '';
                input.focus();
            });
        }

        form.addEventListener('submit', function (e) {
            var q = input.value.trim();
            if (!q.length) {
                e.preventDefault();
                window.location.href = baseUrl + '/client/products.php';
            }
        });

        document.addEventListener('click', function (e) {
            if (!form.contains(e.target)) {
                closeDropdown();
            }
        });

        updateClearVisibility();
    });
})();
