/**
 * Acuarel ARM CPT - JavaScript Frontend
 */

(function($) {
    'use strict';

    // Objeto principal del frontend
    window.AcuarelARMCPTFrontend = {
        init: function() {
            this.initAccordion();
            this.initLazyLoading();
            this.initTooltips();
            this.initFilters();
            this.initAnimations();
            this.initAccessibility();
        },

        /**
         * Inicializar funcionalidad de accordion
         */
        initAccordion: function() {
            $('.acuarel-menu-accordion .acuarel-categoria-header').on('click', function(e) {
                e.preventDefault();
                
                var $header = $(this);
                var $content = $header.siblings('.acuarel-categoria-content');
                var $item = $header.closest('.acuarel-categoria-item');
                
                // Toggle estado activo
                var isActive = $header.hasClass('active');
                
                if (isActive) {
                    // Cerrar
                    $header.removeClass('active');
                    $content.removeClass('active').slideUp(300);
                } else {
                    // Cerrar otros accordions (si solo queremos uno abierto)
                    $('.acuarel-categoria-header.active')
                        .removeClass('active')
                        .siblings('.acuarel-categoria-content')
                        .removeClass('active')
                        .slideUp(300);
                    
                    // Abrir este
                    $header.addClass('active');
                    $content.addClass('active').slideDown(300);
                    
                    // Scroll hacia el elemento si es necesario
                    setTimeout(function() {
                        AcuarelARMCPTFrontend.scrollToElement($item);
                    }, 350);
                }
            });

            // Abrir el primer accordion por defecto
            setTimeout(function() {
                $('.acuarel-menu-accordion .acuarel-categoria-header').first().trigger('click');
            }, 100);
        },

        /**
         * Lazy loading para imágenes y contenido pesado
         */
        initLazyLoading: function() {
            // Lazy loading básico para productos
            $('.acuarel-productos-lista').each(function() {
                var $lista = $(this);
                var productos = $lista.find('.acuarel-producto-item');
                
                if (productos.length > 10) {
                    // Ocultar productos después del 10º
                    productos.slice(10).hide().addClass('lazy-hidden');
                    
                    // Añadir botón "Ver más"
                    var $verMasBtn = $('<button class="acuarel-ver-mas-btn">Ver más productos</button>');
                    $lista.after($verMasBtn);
                    
                    $verMasBtn.on('click', function() {
                        var hiddenProducts = $lista.find('.lazy-hidden').slice(0, 10);
                        hiddenProducts.removeClass('lazy-hidden').fadeIn(300);
                        
                        if ($lista.find('.lazy-hidden').length === 0) {
                            $verMasBtn.hide();
                        }
                    });
                }
            });
        },

        /**
         * Tooltips para alérgenos
         */
        initTooltips: function() {
            var $tooltip = null;
            
            $(document).on('mouseenter', '.alergeno-icono', function() {
                var $icon = $(this);
                var title = $icon.attr('title');
                
                if (!title) return;
                
                // Crear tooltip
                $tooltip = $('<div class="acuarel-tooltip">' + title + '</div>');
                $('body').append($tooltip);
                
                // Posicionar tooltip
                var iconOffset = $icon.offset();
                var tooltipWidth = $tooltip.outerWidth();
                var tooltipHeight = $tooltip.outerHeight();
                
                var left = iconOffset.left - (tooltipWidth / 2) + ($icon.outerWidth() / 2);
                var top = iconOffset.top - tooltipHeight - 8;
                
                // Asegurar que no se salga de la pantalla
                if (left < 10) left = 10;
                if (left + tooltipWidth > $(window).width() - 10) {
                    left = $(window).width() - tooltipWidth - 10;
                }
                
                $tooltip.css({
                    position: 'absolute',
                    top: top,
                    left: left,
                    background: '#333',
                    color: '#fff',
                    padding: '6px 10px',
                    borderRadius: '4px',
                    fontSize: '12px',
                    zIndex: 9999,
                    whiteSpace: 'nowrap',
                    opacity: 0,
                    transform: 'translateY(5px)'
                }).animate({
                    opacity: 1,
                    transform: 'translateY(0)'
                }, 200);
                
                // Añadir flecha
                var $arrow = $('<div class="acuarel-tooltip-arrow"></div>');
                $tooltip.append($arrow);
            });
            
            $(document).on('mouseleave', '.alergeno-icono', function() {
                if ($tooltip) {
                    $tooltip.animate({
                        opacity: 0,
                        transform: 'translateY(5px)'
                    }, 200, function() {
                        $tooltip.remove();
                        $tooltip = null;
                    });
                }
            });
            
            // Estilos para tooltip
            if (!$('#acuarel-tooltip-styles').length) {
                $('head').append(`
                    <style id="acuarel-tooltip-styles">
                        .acuarel-tooltip {
                            position: absolute;
                            background: #333;
                            color: #fff;
                            padding: 6px 10px;
                            border-radius: 4px;
                            font-size: 12px;
                            z-index: 9999;
                            white-space: nowrap;
                            transition: all 0.2s ease;
                        }
                        .acuarel-tooltip-arrow {
                            position: absolute;
                            bottom: -4px;
                            left: 50%;
                            transform: translateX(-50%);
                            width: 0;
                            height: 0;
                            border-left: 4px solid transparent;
                            border-right: 4px solid transparent;
                            border-top: 4px solid #333;
                        }
                    </style>
                `);
            }
        },

        /**
         * Filtros interactivos
         */
        initFilters: function() {
            // Filtro por alérgenos
            this.createAllergenFilter();
            
            // Filtro por precios
            this.createPriceFilter();
            
            // Búsqueda en vivo
            this.createLiveSearch();
        },

        /**
         * Crear filtro de alérgenos
         */
        createAllergenFilter: function() {
            var $container = $('.acuarel-menu-container');
            if (!$container.length) return;
            
            // Recolectar todos los alérgenos únicos
            var alergenos = {};
            $('.alergeno-icono').each(function() {
                var title = $(this).attr('title');
                var icon = $(this).text();
                if (title && icon) {
                    alergenos[title] = icon;
                }
            });
            
            if (Object.keys(alergenos).length === 0) return;
            
            // Crear panel de filtros
            var $filterPanel = $('<div class="acuarel-filter-panel"></div>');
            var $allergenFilters = $('<div class="acuarel-allergen-filters"></div>');
            
            $allergenFilters.append('<h4>Filtrar por alérgenos:</h4>');
            
            Object.keys(alergenos).forEach(function(allergen) {
                var $filter = $(`
                    <label class="allergen-filter-item">
                        <input type="checkbox" value="${allergen}">
                        <span class="allergen-icon">${alergenos[allergen]}</span>
                        <span class="allergen-name">${allergen}</span>
                    </label>
                `);
                $allergenFilters.append($filter);
            });
            
            $filterPanel.append($allergenFilters);
            $container.prepend($filterPanel);
            
            // Manejar cambios en filtros
            $allergenFilters.on('change', 'input[type="checkbox"]', function() {
                AcuarelARMCPTFrontend.applyAllergenFilter();
            });
        },

        /**
         * Aplicar filtro de alérgenos
         */
        applyAllergenFilter: function() {
            var selectedAllergens = [];
            $('.allergen-filter-item input:checked').each(function() {
                selectedAllergens.push($(this).val());
            });
            
            $('.acuarel-producto-item').each(function() {
                var $producto = $(this);
                var productoAllergens = [];
                
                $producto.find('.alergeno-icono').each(function() {
                    productoAllergens.push($(this).attr('title'));
                });
                
                var shouldHide = false;
                if (selectedAllergens.length > 0) {
                    shouldHide = selectedAllergens.some(function(allergen) {
                        return productoAllergens.includes(allergen);
                    });
                }
                
                if (shouldHide) {
                    $producto.fadeOut(200);
                } else {
                    $producto.fadeIn(200);
                }
            });
            
            // Actualizar contadores
            this.updateCategoryCounters();
        },

        /**
         * Crear filtro de precios
         */
        createPriceFilter: function() {
            var $container = $('.acuarel-menu-container');
            if (!$container.length) return;
            
            // Encontrar rango de precios
            var precios = [];
            $('.precio').each(function() {
                var precio = parseFloat($(this).text().replace('€', '').replace(',', '.'));
                if (!isNaN(precio)) {
                    precios.push(precio);
                }
            });
            
            if (precios.length === 0) return;
            
            var minPrecio = Math.min(...precios);
            var maxPrecio = Math.max(...precios);
            
            if (minPrecio === maxPrecio) return;
            
            var $priceFilter = $(`
                <div class="acuarel-price-filter">
                    <h4>Filtrar por precio:</h4>
                    <div class="price-range">
                        <input type="range" min="${minPrecio}" max="${maxPrecio}" value="${maxPrecio}" class="price-slider" id="price-max">
                        <div class="price-labels">
                            <span>Hasta: <span id="price-value">${maxPrecio.toFixed(2)}€</span></span>
                        </div>
                    </div>
                </div>
            `);
            
            var $filterPanel = $('.acuarel-filter-panel');
            if ($filterPanel.length === 0) {
                $filterPanel = $('<div class="acuarel-filter-panel"></div>');
                $container.prepend($filterPanel);
            }
            
            $filterPanel.append($priceFilter);
            
            // Manejar cambios en el slider
            $priceFilter.on('input', '.price-slider', function() {
                var maxPrice = parseFloat($(this).val());
                $('#price-value').text(maxPrice.toFixed(2) + '€');
                AcuarelARMCPTFrontend.applyPriceFilter(maxPrice);
            });
        },

        /**
         * Aplicar filtro de precio
         */
        applyPriceFilter: function(maxPrice) {
            $('.acuarel-producto-item').each(function() {
                var $producto = $(this);
                var hasValidPrice = false;
                
                $producto.find('.precio').each(function() {
                    var precio = parseFloat($(this).text().replace('€', '').replace(',', '.'));
                    if (!isNaN(precio) && precio <= maxPrice) {
                        hasValidPrice = true;
                    }
                });
                
                if (hasValidPrice || $producto.find('.precio').length === 0) {
                    $producto.fadeIn(200);
                } else {
                    $producto.fadeOut(200);
                }
            });
            
            this.updateCategoryCounters();
        },

        /**
         * Crear búsqueda en vivo
         */
        createLiveSearch: function() {
            var $container = $('.acuarel-menu-container');
            if (!$container.length) return;
            
            var $searchFilter = $(`
                <div class="acuarel-search-filter">
                    <h4>Buscar platos:</h4>
                    <input type="text" placeholder="Escribe para buscar..." class="search-input">
                    <button type="button" class="clear-search" style="display: none;">✕</button>
                </div>
            `);
            
            var $filterPanel = $('.acuarel-filter-panel');
            if ($filterPanel.length === 0) {
                $filterPanel = $('<div class="acuarel-filter-panel"></div>');
                $container.prepend($filterPanel);
            }
            
            $filterPanel.prepend($searchFilter);
            
            var searchTimeout;
            $searchFilter.on('input', '.search-input', function() {
                var query = $(this).val().toLowerCase();
                var $clearBtn = $searchFilter.find('.clear-search');
                
                if (query.length > 0) {
                    $clearBtn.show();
                } else {
                    $clearBtn.hide();
                }
                
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    AcuarelARMCPTFrontend.applySearch(query);
                }, 300);
            });
            
            $searchFilter.on('click', '.clear-search', function() {
                $searchFilter.find('.search-input').val('');
                $(this).hide();
                AcuarelARMCPTFrontend.applySearch('');
            });
        },

        /**
         * Aplicar búsqueda
         */
        applySearch: function(query) {
            $('.acuarel-producto-item').each(function() {
                var $producto = $(this);
                var nombre = $producto.find('.producto-nombre').text().toLowerCase();
                var descripcion = $producto.find('.producto-descripcion').text().toLowerCase();
                
                var matches = (nombre.includes(query) || descripcion.includes(query));
                
                if (query === '' || matches) {
                    $producto.fadeIn(200);
                } else {
                    $producto.fadeOut(200);
                }
            });
            
            this.updateCategoryCounters();
        },

        /**
         * Actualizar contadores de categorías
         */
        updateCategoryCounters: function() {
            $('.acuarel-categoria-item, .acuarel-categoria-seccion').each(function() {
                var $categoria = $(this);
                var visibleProducts = $categoria.find('.acuarel-producto-item:visible').length;
                var totalProducts = $categoria.find('.acuarel-producto-item').length;
                
                // Actualizar header si existe contador
                var $header = $categoria.find('.acuarel-categoria-header, .categoria-titulo').first();
                var originalText = $header.data('original-text') || $header.text();
                $header.data('original-text', originalText);
                
                if (visibleProducts !== totalProducts) {
                    $header.text(originalText + ` (${visibleProducts}/${totalProducts})`);
                } else {
                    $header.text(originalText);
                }
                
                // Ocultar categoría si no hay productos visibles
                if (visibleProducts === 0) {
                    $categoria.fadeOut(200);
                } else {
                    $categoria.fadeIn(200);
                }
            });
        },

        /**
         * Animaciones de scroll
         */
        initAnimations: function() {
            // Intersection Observer para animaciones
            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('animate-in');
                        }
                    });
                }, {
                    threshold: 0.1,
                    rootMargin: '0px 0px -50px 0px'
                });
                
                $('.acuarel-producto-item, .acuarel-categoria-item').each(function() {
                    observer.observe(this);
                });
            }
        },

        /**
         * Mejorar accesibilidad
         */
        initAccessibility: function() {
            // Navegación por teclado en accordions
            $('.acuarel-categoria-header').attr('tabindex', '0').attr('role', 'button');
            
            $('.acuarel-categoria-header').on('keydown', function(e) {
                if (e.which === 13 || e.which === 32) { // Enter o Espacio
                    e.preventDefault();
                    $(this).trigger('click');
                }
            });
            
            // ARIA labels
            $('.acuarel-categoria-item').each(function(index) {
                var $item = $(this);
                var $header = $item.find('.acuarel-categoria-header');
                var $content = $item.find('.acuarel-categoria-content');
                
                var headerId = 'categoria-header-' + index;
                var contentId = 'categoria-content-' + index;
                
                $header.attr('id', headerId).attr('aria-controls', contentId);
                $content.attr('id', contentId).attr('aria-labelledby', headerId);
            });
            
            // Anunciar cambios de filtros a lectores de pantalla
            $('.acuarel-filter-panel').attr('role', 'region').attr('aria-label', 'Filtros de productos');
        },

        /**
         * Scroll suave hacia elemento
         */
        scrollToElement: function($element) {
            var offset = $element.offset().top - 100;
            $('html, body').animate({
                scrollTop: offset
            }, 300);
        },

        /**
         * AJAX para cargar contenido dinámico
         */
        loadCategoriaContent: function(categoriaId, callback) {
            $.ajax({
                url: acuarel_arm_cpt_frontend.ajax_url,
                type: 'POST',
                data: {
                    action: 'acuarel_arm_cpt_frontend_ajax',
                    sub_action: 'load_categoria',
                    nonce: acuarel_arm_cpt_frontend.nonce,
                    categoria_id: categoriaId
                },
                success: function(response) {
                    if (response.success) {
                        callback(null, response.data);
                    } else {
                        callback(response.data || 'Error al cargar contenido');
                    }
                },
                error: function() {
                    callback('Error de conexión');
                }
            });
        },

        /**
         * Utilidades
         */
        utils: {
            debounce: function(func, wait) {
                var timeout;
                return function executedFunction() {
                    var context = this;
                    var args = arguments;
                    
                    var later = function() {
                        timeout = null;
                        func.apply(context, args);
                    };
                    
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            },

            throttle: function(func, limit) {
                var inThrottle;
                return function() {
                    var args = arguments;
                    var context = this;
                    if (!inThrottle) {
                        func.apply(context, args);
                        inThrottle = true;
                        setTimeout(function() {
                            inThrottle = false;
                        }, limit);
                    }
                };
            }
        }
    };

    // Inicializar cuando el documento esté listo
    $(document).ready(function() {
        AcuarelARMCPTFrontend.init();
    });

    // Añadir estilos CSS dinámicos para animaciones y filtros
    $('head').append(`
        <style>
            .acuarel-filter-panel {
                background: #f8f9fa;
                border: 1px solid #dee2e6;
                border-radius: 8px;
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .acuarel-filter-panel h4 {
                margin: 0 0 15px 0;
                color: #2c3e50;
                font-size: 16px;
            }
            
            .acuarel-allergen-filters {
                margin-bottom: 20px;
            }
            
            .allergen-filter-item {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                margin: 5px 10px 5px 0;
                cursor: pointer;
                padding: 5px 10px;
                background: white;
                border: 1px solid #dee2e6;
                border-radius:Instruction.endsWith(5px;
                transition: all 0.2s ease;
            }
            
            .allergen-filter-item:hover {
                background: #e9ecef;
                border-color: #adb5bd;
            }
            
            .allergen-filter-item input {
                margin: 0;
            }
            
            .allergen-icon {
                font-size: 12px;
                width: 18px;
                height: 18px;
                background: #ffc107;
                color: white;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: bold;
            }
            
            .allergen-name {
                font-size: 12px;
            }
            
            .acuarel-price-filter, .acuarel-search-filter {
                margin-bottom: 15px;
            }
            
            .price-range {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            
            .price-slider {
                width: 100%;
            }
            
            .search-input {
                width: 100%;
                padding: 8px 12px;
                border: 1px solid #dee2e6;
                border-radius: 4px;
                font-size: 14px;
            }
            
            .clear-search {
                position: absolute;
                right: 8px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                font-size: 16px;
                cursor: pointer;
                color: #6c757d;
            }
            
            .acuarel-search-filter {
                position: relative;
            }
            
            .acuarel-ver-mas-btn {
                display: block;
                margin: 20px auto;
                padding: 10px 20px;
                background: #007cba;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
                transition: background 0.2s ease;
            }
            
            .acuarel-ver-mas-btn:hover {
                background: #005a87;
            }
            
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .animate-in {
                animation: fadeInUp 0.6s ease forwards;
            }
            
            @media (max-width: 768px) {
                .acuarel-filter-panel {
                    padding: 15px;
                }
                
                .allergen-filter-item {
                    margin: 3px 5px 3px 0;
                    padding: 3px 8px;
                }
                
                .allergen-name {
                    font-size: 11px;
                }
            }
        </style>
    `);

})(jQuery);