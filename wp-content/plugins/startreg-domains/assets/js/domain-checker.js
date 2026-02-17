/**
 * StarReg Domain Checker
 */
(function($) {
    'use strict';

    const DomainChecker = {
        init() {
            this.bindEvents();
        },

        bindEvents() {
            // Domain search form
            $(document).on('submit', '#startreg-search-form', (e) => {
                e.preventDefault();
                this.checkDomain();
            });

            // Add to cart button
            $(document).on('click', '.startreg-add-to-cart', (e) => {
                e.preventDefault();
                const domain = $(e.target).data('domain');
                const tld = $(e.target).data('tld');
                this.addToCart(domain, tld);
            });
        },

        checkDomain() {
            const $form = $('#startreg-search-form');
            const $input = $('#startreg-domain-input');
            const $results = $('#startreg-search-results');
            const $suggestions = $('#startreg-suggestions');
            const domain = $input.val().trim();

            if (!domain) {
                this.showError('Введите доменное имя');
                return;
            }

            // Show loading
            $results.html('<div class="startreg-loading">Проверка...</div>');
            $suggestions.empty();

            // AJAX request
            $.ajax({
                url: startreg_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'startreg_check_domain',
                    domain: domain,
                    nonce: startreg_ajax.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.showResults(response.data);
                    } else {
                        this.showError(response.data.message);
                    }
                },
                error: () => {
                    this.showError('Ошибка соединения с сервером');
                }
            });
        },

        showResults(data) {
            const $results = $('#startreg-search-results');
            const $suggestions = $('#startreg-suggestions');

            let html = '<div class="startreg-result-card">';

            if (data.available) {
                html += `
                    <div class="startreg-result-status startreg-available">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M20 6L9 17L4 12" stroke="currentColor" stroke-width="2"/>
                        </svg>
                        Домен доступен!
                    </div>
                    <div class="startreg-result-domain">${data.domain}</div>
                `;

                if (data.price) {
                    html += `
                        <div class="startreg-result-price">
                            ${this.formatPrice(data.price.registration)} ₽/год
                        </div>
                    `;
                }

                html += `
                    <button class="startreg-add-to-cart"
                            data-domain="${data.domain}"
                            data-tld="${data.domain.split('.').pop()}">
                        Добавить в корзину
                    </button>
                `;
            } else {
                html += `
                    <div class="startreg-result-status startreg-not-available">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2"/>
                        </svg>
                        Домен занят
                    </div>
                    <div class="startreg-result-domain">${data.domain}</div>
                `;
            }

            html += '</div>';

            $results.html(html);

            // Show suggestions
            if (data.suggestions && data.suggestions.length > 0) {
                this.showSuggestions(data.suggestions);
            }
        },

        showSuggestions(suggestions) {
            const $suggestions = $('#startreg-suggestions');

            let html = '<div class="startreg-suggestions-header">Доступные альтернативы:</div>';
            html += '<div class="startreg-suggestions-grid">';

            suggestions.forEach((item) => {
                const price = item.price ? this.formatPrice(item.price.registration) : '—';

                html += `
                    <div class="startreg-suggestion-card">
                        <div class="startreg-suggestion-domain">${item.domain}</div>
                        <div class="startreg-suggestion-price">${price} ₽/год</div>
                        <button class="startreg-add-to-cart startreg-btn-small"
                                data-domain="${item.domain}"
                                data-tld="${item.tld}">
                            В корзину
                        </button>
                    </div>
                `;
            });

            html += '</div>';

            $suggestions.html(html);
        },

        addToCart(domain, tld) {
            const $button = $(`.startreg-add-to-cart[data-domain="${domain}"]`);
            const originalText = $button.text();

            $button.prop('disabled', true).text('Добавление...');

            $.ajax({
                url: startreg_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'startreg_add_to_cart',
                    domain: domain,
                    tld: tld,
                    nonce: startreg_ajax.nonce
                },
                success: (response) => {
                    if (response.success) {
                        $button.text('✓ Добавлено');
                        setTimeout(() => {
                            window.location.href = response.data.cart_url;
                        }, 500);
                    } else {
                        this.showError(response.data.message);
                        $button.prop('disabled', false).text(originalText);
                    }
                },
                error: () => {
                    this.showError('Ошибка добавления в корзину');
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },

        showError(message) {
            const $results = $('#startreg-search-results');
            $results.html(`
                <div class="startreg-error">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                        <path d="M12 8V12M12 16H12.01" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    ${message}
                </div>
            `);
        },

        formatPrice(price) {
            return Math.round(price).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }
    };

    // Initialize on document ready
    $(document).ready(() => {
        DomainChecker.init();
    });

})(jQuery);
