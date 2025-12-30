/**
 * Acuarel ARM CPT - JavaScript de Administración
 */

(function($) {
    'use strict';

    // Objeto principal del plugin
    window.AcuarelARMCPT = {
        init: function() {
            this.initGrowlContainer();
            this.initAccordion();
            this.initSortable();
            this.initCategoriaModal();
            this.initAjaxHandlers();
            this.initFormValidation();
            this.initTooltips();
            this.initModals();
        },

        /**
         * Inicializar contenedor de notificaciones Growl
         */
        initGrowlContainer: function() {
            if (!$('.acuarel-growl-container').length) {
                $('body').append('<div class="acuarel-growl-container"></div>');
            }
        },

        /**
            sanitizeHtml: function(text) {
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            },

            /**
             * Inicializar modal de categorías
             */
            initCategoriaModal: function() {
                const self = this;

                // Manejar click en botones de editar
                $(document).on('click', '.editar-categoria-btn', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    const categoriaId = $(this).data('id');
                    const categoriaNombre = $(this).data('nombre');
                    const categoriaDescripcion = $(this).data('descripcion') || '';
                    const precio1Titulo = $(this).data('precio1-titulo') || '';
                    const precio2Titulo = $(this).data('precio2-titulo') || '';

                    self.openCategoriaModal(categoriaId, categoriaNombre, categoriaDescripcion, precio1Titulo, precio2Titulo);
                });

                // Manejar click en botón de nueva categoría
                $(document).on('click', '.nueva-categoria-btn', function(e) {
                    e.preventDefault();
                    self.openCategoriaModal();
                });

                // Manejar click en botones de eliminar
                $(document).on('click', '.eliminar-categoria-btn', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    const categoriaId = $(this).data('id');
                    const categoriaNombre = $(this).data('nombre');

                    if (confirm(`¿Estás seguro de que quieres eliminar la categoría "${categoriaNombre}"?`)) {
                        self.deleteCategoriaAjax(categoriaId);
                    }
                });

                // Cerrar modal
                $(document).on('click', '.acuarel-modal-close, #modal-cancel', function() {
                    self.closeCategoriaModal();
                });

                // Cerrar modal al hacer click en el overlay
                $(document).on('click', '.acuarel-modal-overlay', function(e) {
                    if (e.target === this) {
                        self.closeCategoriaModal();
                    }
                });

                // Manejar envío del formulario
                $(document).on('click', '#modal-save', function() {
                    self.saveCategoriaModal();
                });

                // Prevenir envío del formulario con Enter
                $(document).on('submit', '#categoria-form', function(e) {
                    e.preventDefault();
                    self.saveCategoriaModal();
                });
            },

            /**
             * Abrir modal de categoría
             */
            openCategoriaModal: function(id = null, nombre = '', descripcion = '', precio1Titulo = '', precio2Titulo = '') {
                const $modal = $('#categoria-modal');
                const $title = $('.acuarel-modal-title');

                // Configurar título
                if (id) {
                    $title.text('Editar Categoría');
                } else {
                    $title.text('Nueva Categoría');
                }

                // Llenar campos
                $('#categoria-id').val(id || '');
                $('#categoria-nombre').val(nombre);
                $('#categoria-descripcion').val(descripcion);
                $('#categoria-precio1-titulo').val(precio1Titulo);
                $('#categoria-precio2-titulo').val(precio2Titulo);

                // Mostrar modal
                $modal.addClass('show');

                // Focus en el primer campo
                setTimeout(() => {
                    $('#categoria-nombre').focus();
                }, 100);
            },

            /**
             * Cerrar modal de categoría
             */
            closeCategoriaModal: function() {
                const $modal = $('#categoria-modal');
                $modal.removeClass('show');

                // Limpiar formulario
                setTimeout(() => {
                    $('#categoria-form')[0].reset();
                    $('#categoria-id').val('');
                }, 300);
            },

            /**
             * Guardar categoría desde modal
             */
            saveCategoriaModal: function() {
                const self = this;
                const $modal = $('#categoria-modal .acuarel-modal');
                const $form = $('#categoria-form');

                // Validar formulario
                const nombre = $('#categoria-nombre').val().trim();
                if (!nombre) {
                    self.showGrowl('error', 'Error', 'El nombre de la categoría es obligatorio');
                    $('#categoria-nombre').focus();
                    return;
                }

                // Preparar datos
                const data = {
                    action: 'acuarel_arm_cpt_ajax',
                    sub_action: 'save_categoria',
                    nonce: acuarel_arm_cpt_ajax.nonce,
                    categoria_id: $('#categoria-id').val(),
                    categoria_nombre: nombre,
                    categoria_descripcion: $('#categoria-descripcion').val(),
                    categoria_precio1_titulo: $('#categoria-precio1-titulo').val(),
                    categoria_precio2_titulo: $('#categoria-precio2-titulo').val()
                };

                // Mostrar estado de carga
                $modal.addClass('loading');

                // Hacer llamada AJAX
                self.cargaAjax(data, null, null, function(response) {
                    $modal.removeClass('loading');

                    if (response.success) {
                        self.showGrowl('success', 'Éxito', response.data.message);
                        self.closeCategoriaModal();
                        // Habrái que actualizar los valores:
                        console.log(response);
                        // todo
                        // Recargar la página para mostrar cambios
                        // setTimeout(() => {
                        //     location.reload();
                        // }, 1000);
                    } else {
                        self.showGrowl('error', 'Error', response.data.message || 'Error al guardar la categoría');
                    }
                });
            },

            /**
             * Eliminar categoría vía AJAX
             */
            deleteCategoriaAjax: function(categoriaId) {
                const self = this;

                // Preparar datos
                const data = {
                    action: 'acuarel_arm_cpt_ajax',
                    sub_action: 'delete_categoria',
                    nonce: acuarel_arm_cpt_ajax.nonce,
                    categoria_id: categoriaId
                };

                // Hacer llamada AJAX
                self.cargaAjax(data, null, null, function(response) {
                    if (response.success) {
                        self.showGrowl('success', 'Éxito', response.data.message);

                        // Recargar la página para mostrar  cambios
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        self.showGrowl('error', 'Error', response.data.message || 'Error al eliminar la categoría');
                    }
                });
            },

            /**
             * Mostrar notificación tipo Growl
             */
        showGrowl: function(type, title, message, duration) {
            duration = duration || 5000;

            const id = 'growl-' + Date.now();
            const notification = $(`
                <div class="acuarel-growl-notification ${type}" id="${id}">
                    <button class="acuarel-growl-close" type="button">&times;</button>
                    <div class="acuarel-growl-title">${title}</div>
                    <div class="acuarel-growl-message">${message}</div>
                    <div class="acuarel-growl-progress"></div>
                </div>
            `);

            $('.acuarel-growl-container').prepend(notification);

            // Mostrar notificación
            setTimeout(() => {
                notification.addClass('show');
            }, 10);

            // Configurar barra de progreso si hay duración
            if (duration > 0) {
                const progressBar = notification.find('.acuarel-growl-progress');
                progressBar.css('transition-duration', duration + 'ms');
                setTimeout(() => {
                    progressBar.css('transform', 'scaleX(0)');
                }, 100);

                // Auto-dismiss
                setTimeout(() => {
                    this.hideGrowl(id);
                }, duration);
            } else {
                notification.find('.acuarel-growl-progress').hide();
            }

            // Evento para botón cerrar
            notification.find('.acuarel-growl-close').on('click', () => {
                this.hideGrowl(id);
            });

            return id;
        },

        /**
         * Ocultar notificación específica
         */
        hideGrowl: function(id) {
            const notification = $('#' + id);
            if (notification.length) {
                notification.addClass('hide');
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }
        },

        /**
         * Métodos de conveniencia para diferentes tipos de notificación
         */
        showSuccess: function(title, message, duration) {
            return this.showGrowl('success', title, message, duration);
        },

        showError: function(title, message, duration) {
            return this.showGrowl('error', title, message, duration || 0); // Errores no se cierran automáticamente
        },

        showWarning: function(title, message, duration) {
            return this.showGrowl('warning', title, message, duration);
        },

        showInfo: function(title, message, duration) {
            return this.showGrowl('info', title, message, duration);
        },

        /**
         * Gestionar estado de carga en postbox
         * @param {jQuery|String} $postbox - El div.postbox elemento
         * @param {Boolean} isLoading - true para activar, false para desactivar
         */
        setLoadingStatus: function($postbox, isLoading) {
            // Convertir $postbox a jQuery si es string
            const $postboxElement = typeof $postbox === 'string' ? $($postbox) : $postbox;

            if (!$postboxElement || !$postboxElement.length) {
                return;
            }

            if (isLoading) {
                $postboxElement.addClass('is-loading');
            } else {
                $postboxElement.removeClass('is-loading');
            }
        },

        /**
         * Función centralizada para cargas AJAX
         * @param {Object|FormData} data - Los datos a enviar via AJAX (puede ser objeto o FormData)
         * @param {jQuery|String} $postbox - El div.postbox origen de la llamada
         * @param {Object} callBackData - Datos para mensaje de éxito {title, message, loadingText}
         * @param {Function} successCallBack - Método a llamar si se completa con éxito
         */
        cargaAjax: function(data, $postbox, callBackData, successCallBack) {
            // Valores por defecto para callBackData
            const defaultCallBackData = {
                title: 'Éxito',
                message: 'Operación completada correctamente.',
                loadingText: 'Cargando...'
            };
            console.log($postbox);
            // Combinar callBackData con valores por defecto
            const cbData = $.extend({}, defaultCallBackData, callBackData || {});

            // Callback por defecto si no se proporciona uno
            const defaultSuccessCallback = (response) => {
                const message = typeof response.data === 'string' ? response.data :
                               (response.data && response.data.message) || cbData.message;
                this.showSuccess(cbData.title, message);
            };

            // Usar callback proporcionado o el por defecto
            const finalSuccessCallback = successCallBack || defaultSuccessCallback;

            // Activar estado de carga
            this.setLoadingStatus($postbox, true);

            // Preparar datos para AJAX
            let ajaxData;
            let isFormData = data instanceof FormData;

            if (isFormData) {
                // Si es FormData, agregar nonce si no existe
                if (!data.has('nonce')) {
                    data.append('nonce', acuarel_arm_cpt_ajax.nonce);
                }
                ajaxData = data;
            } else {
                // Si es objeto regular, agregar nonce
                ajaxData = $.extend({
                    nonce: acuarel_arm_cpt_ajax.nonce
                }, data);
            }

            // Configurar AJAX
            const ajaxConfig = {
                url: acuarel_arm_cpt_ajax.ajax_url,
                type: 'POST',
                data: ajaxData,
                success: (response) => {
                    if (response.success) {
                        // Ejecutar callback de éxito
                        if (typeof finalSuccessCallback === 'function') {
                            finalSuccessCallback(response);
                        }
                    } else {
                        // Mostrar mensaje de error
                        const errorMessage = response.data || 'Error en la operación.';
                        this.showError('Error', errorMessage);
                    }
                },
                error: (xhr, status, error) => {
                    // Mostrar mensaje de error de conexión
                    this.showError('Error de conexión', 'No se pudo completar la operación. Inténtalo de nuevo.');
                },
                complete: () => {
                    // Desactivar estado de carga
                    this.setLoadingStatus($postbox, false);
                }
            };

            // Configurar para FormData
            if (isFormData) {
                ajaxConfig.processData = false;
                ajaxConfig.contentType = false;
            }

            // Ejecutar AJAX
            return $.ajax(ajaxConfig);
        },

        /**
         * Inicializar accordion personalizado de categorías
         */
        initAccordion: function() {
            if ($('#categorias-accordion').length) {
                // Destruir accordion de jQuery UI si existe
                if ($('#categorias-accordion').hasClass('ui-accordion')) {
                    $('#categorias-accordion').accordion('destroy');
                }

                // Accordion personalizado simple
                this.setupCustomAccordion();

                // Inicializar sortable después del accordion
                setTimeout(function() {
                    AcuarelARMCPT.initSortable();
                }, 100);

                console.log('Custom Accordion initialized');
            }
        },

        /**
         * Configurar accordion personalizado
         */
        setupCustomAccordion: function() {
            // Ocultar todo el contenido inicialmente
            $('.categoria-content').hide();

            // Manejar clicks en headers
            $(document).off('click.accordion').on('click.accordion', '.categoria-header', function(e) {
                // Si el click fue en botones o handler, ignorar
                if ($(e.target).closest('.categoria-actions, .ui-sortable-handler').length) {
                    return;
                }

                const $header = $(this);
                const $content = $header.next('.categoria-content');
                const $item = $header.parent('.categoria-item');

                // Toggle del contenido
                if ($content.is(':visible')) {
                    $content.slideUp(300);
                    $header.removeClass('ui-state-active');
                } else {
                    $content.slideDown(300);
                    $header.addClass('ui-state-active');
                }
            });

            // Prevenir clicks en botones y handler
            $(document).off('click.buttons').on('click.buttons', '.categoria-actions, .categoria-actions *, .ui-sortable-handler', function(e) {
                e.stopPropagation();
            });
        },

        /**
         * Inicializar drag & drop sorting
         */
        initSortable: function() {
            // Sortable para categorías
            if ($('#categorias-accordion').length) {
                // Destruir sortable existente si existe
                if ($('#categorias-accordion').hasClass('ui-sortable')) {
                    $('#categorias-accordion').sortable('destroy');
                }

                $('#categorias-accordion').sortable({
                    items: '.categoria-item',
                    handle: '.ui-sortable-handler',
                    axis: 'y',
                    tolerance: 'pointer',
                    cursor: 'move',
                    opacity: 0.8,
                    placeholder: 'ui-sortable-placeholder',
                    forcePlaceholderSize: true,
                    helper: 'clone',
                    start: function(event, ui) {
                        console.log('Drag started for categories');
                        ui.placeholder.height(ui.item.height());
                    },
                    update: function(event, ui) {
                        console.log('Category order updated');
                        AcuarelARMCPT.updateOrder('arm-categorias');
                    }
                });

                console.log('Category sortable initialized');
            }

            // Sortable para productos dentro de cada categoría
            $('.productos-list').sortable({
                axis: 'y',
                tolerance: 'pointer',
                cursor: 'move',
                opacity: 0.8,
                placeholder: 'ui-sortable-placeholder',
                handle: '.producto-item',
                update: function(event, ui) {
                    AcuarelARMCPT.updateOrder('arm-productos');
                }
            });

            // Mejorar placeholder visual
            $('<style>')
                .prop('type', 'text/css')
                .html(`
                    .ui-sortable-placeholder {
                        background: #f0f8ff;
                        border: 2px dashed #2271b1;
                        border-radius: 4px;
                        height: 60px;
                        margin: 5px 0;
                        position: relative;
                    }
                    .ui-sortable-placeholder:before {
                        content: "Suelta aquí";
                        position: absolute;
                        top: 50%;
                        left: 50%;
                        transform: translate(-50%, -50%);
                        color: #2271b1;
                        font-weight: bold;
                    }
                `)
                .appendTo('head');
        },

        /**
         * Reinicializar sortables (útil después de actualizaciones AJAX)
         */
        reinitSortables: function() {
            console.log('Reinitializing sortables...');
            this.initSortable();
        },

        /**
         * Actualizar orden via AJAX
         */
        updateOrder: function(postType) {

            let orders = {};
            let selector, dataAttribute, ajax_sub_action;
            switch (postType) {
                case 'arm-categorias':
                    selector = '.categoria-item';
                    dataAttribute = 'categoria-id';
                    ajax_sub_action = 'update_categoria_order';
                    break;
                case 'arm-productos':
                    selector = '.producto-item';
                    dataAttribute = 'producto-id';
                    ajax_sub_action = 'update_producto_order';
                break;
            }
            
            console.log('Updating order for:', postType);
            console.log('Using selector:', selector);
            console.log('Looking for data attribute:', dataAttribute);

            $(selector).each(function(index) {
                let  postId = $(this).data(dataAttribute);
                console.log('Element', index, 'has ID:', postId);
                if (postId) {
                    orders[postId] = index + 1;
                }
            });

            console.log('Final orders object:', orders);

            if (Object.keys(orders).length === 0) {
                console.warn('No items found to reorder');
                return;
            }

            this.cargaAjax(
                {
                    action: 'acuarel_arm_cpt_ajax',
                    sub_action: ajax_sub_action,
                    orders: orders,
                    post_type: postType
                },
                null, // No postbox específico para esta operación
                {
                    title: 'Orden guardado',
                    message: 'El orden se ha actualizado correctamente.'
                },
                null // Usar callback por defecto
            );
        },

        /**
         * Inicializar manejadores AJAX
         */
        initAjaxHandlers: function() {
            // Guardar configuración
            $(document).on('submit', '#settings-form', function(e) {
                e.preventDefault();
                AcuarelARMCPT.saveSettings();
            });

            // Exportar datos
            $(document).on('click', '#export-data-btn', function(e) {
                e.preventDefault();
                AcuarelARMCPT.exportData();
            });

            // Importar datos
            $(document).on('click', '#import-data-btn', function(e) {
                e.preventDefault();
                AcuarelARMCPT.importData();
            });

            // Restablecer datos
            $(document).on('click', '#reset-data-btn', function(e) {
                e.preventDefault();
                if (confirm('¿Estás seguro de que quieres restablecer todos los datos? Esta acción eliminará todo el contenido actual y creará datos de ejemplo.')) {
                    AcuarelARMCPT.resetData();
                }
            });

            // Eliminar todos los datos
            $(document).on('click', '#delete-all-data-btn', function(e) {
                e.preventDefault();
                if (confirm('⚠️ ADVERTENCIA: Esta acción eliminará TODOS los datos del plugin de forma permanente.\n\n¿Estás COMPLETAMENTE seguro?')) {
                    if (confirm('Esta es tu última oportunidad. ¿Realmente quieres eliminar TODOS los datos?')) {
                        AcuarelARMCPT.deleteAllData();
                    }
                }
            });

            // Manejar enlaces de eliminación con confirmación
            $(document).on('click', 'a[href*="action=trash"], a[href*="action=delete"]', function(e) {
                if (!confirm(acuarel_arm_cpt_ajax.strings.confirm_delete)) {
                    e.preventDefault();
                    return false;
                }
            });
        },

        /**
         * Guardar configuración via AJAX
         */
        saveSettings: function() {
            var $form = $('#settings-form');
            var $btn = $('#save-settings-btn');
            var keepDataValue = $form.find('input[name="keep_data_on_uninstall"]').is(':checked') ? 1 : 0;

            console.log('Saving settings - keep_data_on_uninstall:', keepDataValue);

            this.cargaAjax(
                {
                    action: 'acuarel_arm_cpt_ajax',
                    sub_action: 'save_settings',
                    keep_data_on_uninstall: keepDataValue,
                    export_expiration_time: $form.find('input[name="export_expiration_time"]').val()
                },
                $btn.closest('.postbox'),
                {
                    title: 'Configuración guardada',
                    message: 'La configuración se ha guardado correctamente.',
                    loadingText: 'Guardando...'
                },
                null // Usar callback por defecto
            );
        },

        /**
         * Exportar datos
         */
        exportData: function() {
            var $btn = $('#export-data-btn');
            var exportTypes = [];

            $('#export-form input[name="export_types[]"]:checked').each(function() {
                exportTypes.push($(this).val());
            });

            if (exportTypes.length === 0) {
                this.showWarning('Selección requerida', 'Selecciona al menos un tipo de dato para exportar.');
                return;
            }

            this.cargaAjax(
                {
                    action: 'acuarel_arm_cpt_ajax',
                    sub_action: 'export_data',
                    export_types: exportTypes
                },
                $btn.closest('.postbox'),
                {
                    title: 'Exportación completada',
                    loadingText: 'Exportando...'
                },
                (response) => {
                    // Mostrar mensaje personalizado con tamaño del archivo
                    const message = `${response.data.message} Tamaño del archivo: ${response.data.file_size}`;
                    this.showSuccess('Exportación completada', message);

                    // Crear enlace de descarga temporal
                    var $downloadLink = $('<a href="' + response.data.download_url + '" download="' + response.data.filename + '" style="display: none;">Descargar</a>');
                    $('body').append($downloadLink);
                    $downloadLink[0].click();
                    $downloadLink.remove();
                }
            );
        },

        /**
         * Importar datos
         */
        importData: function() {
            var $btn = $('#import-data-btn');
            var fileInput = $('#import-file')[0];
            var file = fileInput.files[0];

            if (!file) {
                this.showWarning('Archivo requerido', 'Selecciona un archivo para importar.');
                return;
            }

            if (!file.name.endsWith('.json')) {
                this.showWarning('Formato incorrecto', 'Solo se permiten archivos JSON.');
                return;
            }

            var formData = new FormData();
            formData.append('action', 'acuarel_arm_cpt_ajax');
            formData.append('sub_action', 'import_data');
            formData.append('import_file', file);

            this.cargaAjax(
                formData,
                $btn.closest('.postbox'),
                {
                    title: 'Importación completada',
                    message: 'Los datos se han importado correctamente.',
                    loadingText: 'Importando...'
                },
                () => {
                    // Limpiar el input de archivo
                    $('#import-file').val('');
                }
            );
        },

        /**
         * Resetear datos
         */
        resetData: function() {
            if (!confirm('¿Estás seguro de que quieres resetear toda la configuración? Esta acción no se puede deshacer.')) {
                return;
            }

            var $btn = $('#reset-data-btn');

            this.cargaAjax(
                {
                    action: 'acuarel_arm_cpt_ajax',
                    sub_action: 'reset_data'
                },
                $btn.closest('.postbox'),
                {
                    title: 'Reseteo completado',
                    message: 'La configuración se ha reseteado correctamente.',
                    loadingText: 'Reseteando...'
                },
                null // Usar callback por defecto
            );
        },

        /**
         * Eliminar todos los datos
         */
        deleteAllData: function() {
            var $btn = $('#delete-all-data-btn');

            this.cargaAjax(
                {
                    action: 'acuarel_arm_cpt_ajax',
                    sub_action: 'delete_all_data'
                },
                $btn.closest('.postbox'),
                {
                    title: 'Eliminación completada',
                    loadingText: 'Eliminando...'
                },
                (response) => {
                    this.showMessage(response.data, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                }
            );
        },

        /**
         * Validación de formularios
         */
        initFormValidation: function() {
            // Validar campos de precio - solo validación de mínimo durante la escritura
            $(document).on('input', 'input[type="number"][step]', function() {
                var $input = $(this);
                var value = parseFloat($input.val());
                var min = parseFloat($input.attr('min'));

                // Solo validar mínimo durante la escritura
                if (value < min && !isNaN(value)) {
                    $input.val(min);
                }
            });

            // Validar step cuando se pierde el foco
            $(document).on('blur', 'input[type="number"][step]', function() {
                var $input = $(this);
                var value = parseFloat($input.val());
                var min = parseFloat($input.attr('min'));
                var step = parseFloat($input.attr('step'));

                if (value < min) {
                    $input.val(min);
                    return;
                }

                // Redondear al step más cercano solo al perder el foco
                if (step && !isNaN(value)) {
                    var rounded = Math.round(value / step) * step;
                    // Para campos de tiempo (step >= 1), no mostrar decimales
                    if (step >= 1) {
                        $input.val(rounded);
                    } else {
                        $input.val(rounded.toFixed(2));
                    }
                }
            });

            // Validar campos de texto requeridos
            $(document).on('blur', 'input[required], textarea[required]', function() {
                var $input = $(this);
                if (!$input.val().trim()) {
                    $input.addClass('error');
                } else {
                    $input.removeClass('error');
                }
            });
        },

        /**
         * Inicializar tooltips
         */
        initTooltips: function() {
            // Tooltips para iconos de alérgenos
            $(document).on('mouseenter', '.alergeno-icon', function() {
                var $icon = $(this);
                var title = $icon.attr('title');

                if (title && !$icon.data('tooltip-created')) {
                    $icon.data('tooltip-created', true);

                    var $tooltip = $('<div class="acuarel-tooltip">' + title + '</div>');
                    $('body').append($tooltip);

                    var iconOffset = $icon.offset();
                    var tooltipWidth = $tooltip.outerWidth();

                    $tooltip.css({
                        position: 'absolute',
                        top: iconOffset.top - $tooltip.outerHeight() - 5,
                        left: iconOffset.left - (tooltipWidth / 2) + ($icon.outerWidth() / 2),
                        background: '#333',
                        color: '#fff',
                        padding: '5px 8px',
                        borderRadius: '3px',
                        fontSize: '12px',
                        zIndex: 9999,
                        whiteSpace: 'nowrap'
                    });

                    $icon.data('tooltip', $tooltip);
                }
            }).on('mouseleave', '.alergeno-icon', function() {
                var $icon = $(this);
                var $tooltip = $icon.data('tooltip');
                if ($tooltip) {
                    $tooltip.remove();
                    $icon.removeData('tooltip').removeData('tooltip-created');
                }
            });
        },

        /**
         * Modales simples
         */
        initModals: function() {
            // Crear overlay para modales
            if (!$('#acuarel-modal-overlay').length) {
                $('body').append('<div id="acuarel-modal-overlay" style="display:none;"></div>');
            }
        },

        /**
         * Mostrar mensajes de estado usando Growl
         */
        showMessage: function(message, type) {
            type = type || 'info';

            // Títulos por defecto para cada tipo
            const titles = {
                'success': 'Éxito',
                'error': 'Error',
                'warning': 'Advertencia',
                'info': 'Información'
            };

            // Usar el sistema Growl
            return this.showGrowl(type, titles[type], message);
        },

        /**
         * Utilidades
         */
        utils: {
            /**
             * Debounce function
             */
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

            /**
             * Sanitizar texto para HTML
             */
            escapeHtml: function(text) {
                var map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
        }
    };

    // Inicializar cuando el documento esté listo
    $(document).ready(function() {
        AcuarelARMCPT.init();
    });

})(jQuery);