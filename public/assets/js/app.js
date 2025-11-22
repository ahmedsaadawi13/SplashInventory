// FILE: /public/assets/js/app.js
// SplashInventory - Main JavaScript File

// Global App Object
const SplashInventory = {
    /**
     * Initialize application
     */
    init: function() {
        this.initFormValidation();
        this.initTableActions();
        this.initDatePickers();
        this.initProductSearch();
        this.initInvoiceCalculations();
    },

    /**
     * Form validation
     */
    initFormValidation: function() {
        const forms = document.querySelectorAll('.needs-validation');

        forms.forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    },

    /**
     * Table row actions
     */
    initTableActions: function() {
        const deleteButtons = document.querySelectorAll('.btn-delete');

        deleteButtons.forEach(function(button) {
            button.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to delete this item?')) {
                    e.preventDefault();
                }
            });
        });
    },

    /**
     * Date pickers
     */
    initDatePickers: function() {
        const dateInputs = document.querySelectorAll('input[type="date"]');

        dateInputs.forEach(function(input) {
            if (!input.value) {
                input.valueAsDate = new Date();
            }
        });
    },

    /**
     * Product search autocomplete
     */
    initProductSearch: function() {
        const searchInputs = document.querySelectorAll('.product-search');

        searchInputs.forEach(function(input) {
            let timeout = null;

            input.addEventListener('input', function() {
                clearTimeout(timeout);

                const query = this.value;

                if (query.length < 2) {
                    return;
                }

                timeout = setTimeout(function() {
                    fetch('/products/search?q=' + encodeURIComponent(query))
                        .then(response => response.json())
                        .then(data => {
                            SplashInventory.displayProductResults(data.products, input);
                        });
                }, 300);
            });
        });
    },

    /**
     * Display product search results
     */
    displayProductResults: function(products, input) {
        let resultsContainer = input.nextElementSibling;

        if (!resultsContainer || !resultsContainer.classList.contains('search-results')) {
            resultsContainer = document.createElement('div');
            resultsContainer.className = 'search-results';
            input.parentNode.appendChild(resultsContainer);
        }

        if (products.length === 0) {
            resultsContainer.innerHTML = '<div class="search-result-item">No products found</div>';
            return;
        }

        let html = '';
        products.forEach(function(product) {
            html += '<div class="search-result-item" data-product-id="' + product.id + '" ' +
                    'data-product-name="' + product.name + '" ' +
                    'data-product-price="' + product.selling_price + '">' +
                    product.name + ' (' + product.sku + ') - $' + product.selling_price +
                    '</div>';
        });

        resultsContainer.innerHTML = html;

        resultsContainer.querySelectorAll('.search-result-item').forEach(function(item) {
            item.addEventListener('click', function() {
                SplashInventory.selectProduct(this);
                resultsContainer.innerHTML = '';
            });
        });
    },

    /**
     * Select product from search results
     */
    selectProduct: function(item) {
        const productId = item.getAttribute('data-product-id');
        const productName = item.getAttribute('data-product-name');
        const productPrice = parseFloat(item.getAttribute('data-product-price'));

        if (typeof window.addInvoiceItem === 'function') {
            window.addInvoiceItem(productId, productName, productPrice);
        }
    },

    /**
     * Invoice calculations
     */
    initInvoiceCalculations: function() {
        const invoiceForm = document.getElementById('invoice-form');

        if (!invoiceForm) {
            return;
        }

        invoiceForm.addEventListener('input', function(e) {
            if (e.target.classList.contains('item-quantity') ||
                e.target.classList.contains('item-price') ||
                e.target.classList.contains('item-discount')) {
                SplashInventory.calculateInvoiceItem(e.target);
            }
        });
    },

    /**
     * Calculate invoice item total
     */
    calculateInvoiceItem: function(input) {
        const row = input.closest('tr');
        const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
        const price = parseFloat(row.querySelector('.item-price').value) || 0;
        const discount = parseFloat(row.querySelector('.item-discount').value) || 0;
        const taxRate = parseFloat(row.querySelector('.item-tax-rate').value) || 0;

        const subtotal = quantity * price;
        const discountAmount = (subtotal * discount) / 100;
        const netAmount = subtotal - discountAmount;
        const taxAmount = (netAmount * taxRate) / 100;
        const total = netAmount + taxAmount;

        row.querySelector('.item-total').value = total.toFixed(2);

        this.calculateInvoiceTotal();
    },

    /**
     * Calculate invoice total
     */
    calculateInvoiceTotal: function() {
        let subtotal = 0;
        let totalDiscount = 0;
        let totalTax = 0;

        document.querySelectorAll('.invoice-item').forEach(function(row) {
            const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            const discount = parseFloat(row.querySelector('.item-discount').value) || 0;
            const taxRate = parseFloat(row.querySelector('.item-tax-rate').value) || 0;

            const itemSubtotal = quantity * price;
            const discountAmount = (itemSubtotal * discount) / 100;
            const netAmount = itemSubtotal - discountAmount;
            const taxAmount = (netAmount * taxRate) / 100;

            subtotal += itemSubtotal;
            totalDiscount += discountAmount;
            totalTax += taxAmount;
        });

        const total = subtotal - totalDiscount + totalTax;

        document.getElementById('invoice-subtotal').value = subtotal.toFixed(2);
        document.getElementById('invoice-discount').value = totalDiscount.toFixed(2);
        document.getElementById('invoice-tax').value = totalTax.toFixed(2);
        document.getElementById('invoice-total').value = total.toFixed(2);
    },

    /**
     * Format currency
     */
    formatCurrency: function(amount) {
        return '$' + parseFloat(amount).toFixed(2);
    },

    /**
     * Show loading spinner
     */
    showLoading: function() {
        const spinner = document.createElement('div');
        spinner.className = 'spinner';
        spinner.id = 'global-spinner';
        document.body.appendChild(spinner);
    },

    /**
     * Hide loading spinner
     */
    hideLoading: function() {
        const spinner = document.getElementById('global-spinner');
        if (spinner) {
            spinner.remove();
        }
    },

    /**
     * Show toast notification
     */
    toast: function(message, type) {
        const toast = document.createElement('div');
        toast.className = 'alert alert-' + type;
        toast.textContent = message;
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.zIndex = '9999';
        toast.style.minWidth = '300px';

        document.body.appendChild(toast);

        setTimeout(function() {
            toast.remove();
        }, 3000);
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    SplashInventory.init();
});
