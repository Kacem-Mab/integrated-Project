/**
 * Performance Utilities for Smart PFE
 * Debouncing, throttling, and caching for better performance
 */

// Debounce function - delays execution until user stops typing/clicking
function debounce(func, wait = 300) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Throttle function - limits execution to once per time period
function throttle(func, limit = 1000) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Simple cache for API responses
const apiCache = {
    data: {},
    set(key, value, ttl = 300000) { // 5 minutes default
        this.data[key] = {
            value: value,
            expires: Date.now() + ttl
        };
    },
    get(key) {
        const item = this.data[key];
        if (!item) return null;
        if (Date.now() > item.expires) {
            delete this.data[key];
            return null;
        }
        return item.value;
    },
    clear() {
        this.data = {};
    }
};

// Cached fetch - avoids duplicate API calls
async function cachedFetch(url, options = {}, ttl = 300000) {
    const cacheKey = url + JSON.stringify(options);
    
    // Check cache first
    const cached = apiCache.get(cacheKey);
    if (cached) {
        console.log('📦 Cache hit:', url);
        return cached;
    }
    
    // Fetch from API
    console.log('🌐 API call:', url);
    const response = await fetch(url, options);
    const data = await response.json();
    
    // Store in cache
    apiCache.set(cacheKey, data, ttl);
    
    return data;
}

// Lazy load images
function lazyLoadImages() {
    const images = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                observer.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    lazyLoadImages();
    console.log('✅ Performance utilities loaded');
});
