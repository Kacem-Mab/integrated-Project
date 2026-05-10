/**
 * Dynamic Search System
 * Provides real-time search functionality without page reload
 */

class DynamicSearch {
    constructor(config) {
        this.searchInput = document.querySelector(config.searchInput);
        this.filterSelects = document.querySelectorAll(config.filterSelects || 'select[data-filter]');
        this.resultsContainer = document.querySelector(config.resultsContainer);
        this.apiEndpoint = config.apiEndpoint;
        this.debounceDelay = config.debounceDelay || 300;
        this.onResultsUpdate = config.onResultsUpdate || null;
        this.debounceTimer = null;
        
        this.init();
    }
    
    init() {
        if (!this.searchInput || !this.resultsContainer) {
            console.warn('DynamicSearch: Required elements not found');
            return;
        }
        
        // Search input event
        this.searchInput.addEventListener('input', (e) => {
            this.handleSearch(e.target.value);
        });
        
        // Filter select events
        this.filterSelects.forEach(select => {
            select.addEventListener('change', () => {
                this.handleSearch(this.searchInput.value);
            });
        });
    }
    
    handleSearch(query) {
        clearTimeout(this.debounceTimer);
        
        this.debounceTimer = setTimeout(() => {
            this.performSearch(query);
        }, this.debounceDelay);
    }
    
    getFilters() {
        const filters = {};
        
        this.filterSelects.forEach(select => {
            const name = select.name || select.dataset.filter;
            if (select.value) {
                filters[name] = select.value;
            }
        });
        
        return filters;
    }
    
    async performSearch(query) {
        const filters = this.getFilters();
        const params = new URLSearchParams({
            search: query,
            ...filters,
            ajax: '1'
        });
        
        try {
            // Show loading state
            this.showLoading();
            
            const response = await fetch(`${this.apiEndpoint}?${params.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) {
                throw new Error('Search request failed');
            }
            
            const data = await response.json();
            
            // Update results
            this.updateResults(data);
            
            // Call custom callback if provided
            if (this.onResultsUpdate) {
                this.onResultsUpdate(data);
            }
            
        } catch (error) {
            console.error('Search error:', error);
            this.showError('Failed to perform search. Please try again.');
        }
    }
    
    showLoading() {
        this.resultsContainer.style.opacity = '0.5';
        this.resultsContainer.style.pointerEvents = 'none';
    }
    
    hideLoading() {
        this.resultsContainer.style.opacity = '1';
        this.resultsContainer.style.pointerEvents = 'auto';
    }
    
    updateResults(data) {
        this.hideLoading();
        
        if (data.html) {
            this.resultsContainer.innerHTML = data.html;
        } else if (data.items) {
            // If items array is provided, use custom renderer
            this.renderItems(data.items);
        }
        
        // Update count if element exists
        const countElement = document.querySelector('[data-results-count]');
        if (countElement && data.count !== undefined) {
            countElement.textContent = data.count;
        }
    }
    
    renderItems(items) {
        // Override this method in specific implementations
        console.warn('renderItems not implemented');
    }
    
    showError(message) {
        this.hideLoading();
        this.resultsContainer.innerHTML = `
            <div style="text-align: center; padding: 3rem; color: #ef4444;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">⚠️</div>
                <div style="font-weight: 600; margin-bottom: 0.5rem;">Search Error</div>
                <div style="color: #6b7280;">${message}</div>
            </div>
        `;
    }
}

/**
 * Simple client-side search (no backend required)
 */
class ClientSideSearch {
    constructor(config) {
        this.searchInput = document.querySelector(config.searchInput);
        this.filterSelects = document.querySelectorAll(config.filterSelects || 'select[data-filter]');
        this.sortSelect = document.querySelector(config.sortSelect);
        this.orderSelect = document.querySelector(config.orderSelect);
        this.items = document.querySelectorAll(config.items);
        this.itemsContainer = config.itemsContainer ? document.querySelector(config.itemsContainer) : this.items[0]?.parentElement;
        this.searchFields = config.searchFields || ['data-search'];
        this.debounceDelay = config.debounceDelay || 150;
        this.debounceTimer = null;
        this.onFilter = config.onFilter || null;
        
        this.init();
    }
    
    init() {
        if (!this.searchInput || this.items.length === 0) {
            console.warn('ClientSideSearch: Required elements not found');
            return;
        }
        
        // Search input event
        this.searchInput.addEventListener('input', (e) => {
            this.handleSearch(e.target.value);
        });
        
        // Filter select events
        this.filterSelects.forEach(select => {
            select.addEventListener('change', () => {
                this.handleSearch(this.searchInput.value);
            });
        });
        
        // Sort select events
        if (this.sortSelect) {
            this.sortSelect.addEventListener('change', () => {
                this.sortItems();
            });
        }
        
        if (this.orderSelect) {
            this.orderSelect.addEventListener('change', () => {
                this.sortItems();
            });
        }
    }
    
    handleSearch(query) {
        clearTimeout(this.debounceTimer);
        
        this.debounceTimer = setTimeout(() => {
            this.filterItems(query);
        }, this.debounceDelay);
    }
    
    getFilters() {
        const filters = {};
        
        this.filterSelects.forEach(select => {
            const name = select.name || select.dataset.filter;
            if (select.value) {
                filters[name] = select.value;
            }
        });
        
        return filters;
    }
    
    filterItems(query) {
        const filters = this.getFilters();
        const searchTerm = query.toLowerCase().trim();
        let visibleCount = 0;
        
        this.items.forEach(item => {
            let matchesSearch = true;
            let matchesFilters = true;
            
            // Check search query
            if (searchTerm) {
                matchesSearch = false;
                
                for (const field of this.searchFields) {
                    const value = item.getAttribute(field) || item.textContent;
                    if (value && value.toLowerCase().includes(searchTerm)) {
                        matchesSearch = true;
                        break;
                    }
                }
            }
            
            // Check filters
            for (const [filterName, filterValue] of Object.entries(filters)) {
                const itemValue = item.getAttribute(`data-${filterName}`);
                if (itemValue && itemValue !== filterValue) {
                    matchesFilters = false;
                    break;
                }
            }
            
            // Show/hide item
            const shouldShow = matchesSearch && matchesFilters;
            item.style.display = shouldShow ? '' : 'none';
            
            if (shouldShow) {
                visibleCount++;
            }
        });
        
        // Update count
        const countElement = document.querySelector('[data-results-count]');
        if (countElement) {
            countElement.textContent = visibleCount;
        }
        
        // Show empty state if no results
        this.toggleEmptyState(visibleCount === 0);
        
        // Sort after filtering
        this.sortItems();
        
        // Call custom callback
        if (this.onFilter) {
            this.onFilter(visibleCount);
        }
    }
    
    sortItems() {
        if (!this.sortSelect || !this.itemsContainer) return;
        
        const sortBy = this.sortSelect.value;
        const order = this.orderSelect ? this.orderSelect.value : 'DESC';
        
        if (!sortBy) return;
        
        // Get all visible items
        const visibleItems = Array.from(this.items).filter(item => item.style.display !== 'none');
        
        // Sort items
        visibleItems.sort((a, b) => {
            let aValue = a.getAttribute(`data-${sortBy}`) || '';
            let bValue = b.getAttribute(`data-${sortBy}`) || '';
            
            // Try to parse as numbers if possible
            const aNum = parseFloat(aValue);
            const bNum = parseFloat(bValue);
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return order === 'ASC' ? aNum - bNum : bNum - aNum;
            }
            
            // String comparison
            aValue = aValue.toLowerCase();
            bValue = bValue.toLowerCase();
            
            if (order === 'ASC') {
                return aValue.localeCompare(bValue);
            } else {
                return bValue.localeCompare(aValue);
            }
        });
        
        // Reorder in DOM
        visibleItems.forEach(item => {
            this.itemsContainer.appendChild(item);
        });
    }
    
    toggleEmptyState(show) {
        let emptyState = document.querySelector('[data-empty-state]');
        
        if (show && !emptyState) {
            emptyState = document.createElement('div');
            emptyState.setAttribute('data-empty-state', '');
            emptyState.style.cssText = 'text-align: center; padding: 3rem; color: #6b7280; grid-column: 1 / -1;';
            emptyState.innerHTML = `
                <div style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;">🔍</div>
                <div style="font-weight: 600; margin-bottom: 0.5rem;">No Results Found</div>
                <div>Try adjusting your search or filters</div>
            `;
            
            const container = this.items[0]?.parentElement;
            if (container) {
                container.appendChild(emptyState);
            }
        } else if (!show && emptyState) {
            emptyState.remove();
        }
    }
}

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { DynamicSearch, ClientSideSearch };
}
