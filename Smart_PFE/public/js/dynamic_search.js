/**
 * Dynamic Search Handler
 * Handles real-time search and filtering via AJAX
 */
document.addEventListener('DOMContentLoaded', function() {
    const searchInputs = document.querySelectorAll('.dynamic-search');
    const resultsContainer = document.getElementById('results-listing');
    let debounceTimer;

    if (!resultsContainer) return;

    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const form = this.closest('form');
            const url = new URL(form.action || window.location.href);
            
            // Add all form data to URL
            const formData = new FormData(form);
            for (let [key, value] of formData.entries()) {
                if (value) url.searchParams.set(key, value);
                else url.searchParams.delete(key);
            }
            url.searchParams.set('ajax', '1');

            debounceTimer = setTimeout(() => {
                fetchResults(url.toString());
            }, 300);
        });

        // Also handle select changes
        if (input.tagName === 'SELECT') {
            input.addEventListener('change', function() {
                const form = this.closest('form');
                const url = new URL(form.action || window.location.href);
                const formData = new FormData(form);
                for (let [key, value] of formData.entries()) {
                    if (value) url.searchParams.set(key, value);
                    else url.searchParams.delete(key);
                }
                url.searchParams.set('ajax', '1');
                fetchResults(url.toString());
            });
        }
    });

    function fetchResults(url) {
        resultsContainer.style.opacity = '0.5';
        resultsContainer.style.pointerEvents = 'none';

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(html => {
            resultsContainer.innerHTML = html;
            resultsContainer.style.opacity = '1';
            resultsContainer.style.pointerEvents = 'auto';
            
            // Update URL in browser without reload
            const cleanUrl = new URL(url);
            cleanUrl.searchParams.set('ajax', '0'); // remove or set to 0
            window.history.pushState({}, '', cleanUrl.toString().replace('ajax=1', '').replace('&&', '&').replace('??', '?'));
            
            // Re-initialize any components if needed (like charts in project admin)
            if (window.initializeCharts) window.initializeCharts();
        })
        .catch(error => {
            console.error('Search error:', error);
            resultsContainer.style.opacity = '1';
            resultsContainer.style.pointerEvents = 'auto';
        });
    }
});
