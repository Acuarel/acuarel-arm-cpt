<?php

class AcuarelARM_CPT_Shortcodes {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Registrar shortcodes
        add_shortcode('acuarel_menu', array($this, 'display_menu'));
        add_shortcode('acuarel_menu_dia', array($this, 'display_menu_dia'));
        add_shortcode('acuarel_categorias', array($this, 'display_categorias'));
        add_shortcode('acuarel_productos', array($this, 'display_productos'));
        
        // Encolar assets para frontend
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        
        // AJAX para frontend
        add_action('wp_ajax_acuarel_arm_cpt_frontend_ajax', array($this, 'handle_frontend_ajax'));
        add_action('wp_ajax_nopriv_acuarel_arm_cpt_frontend_ajax', array($this, 'handle_frontend_ajax'));
    }

    /**
     * Encolar scripts y estilos para frontend
     */
    public function enqueue_frontend_scripts() {
        // Solo cargar en páginas que contengan nuestros shortcodes
        global $post;
        
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'acuarel_menu')) {
            wp_enqueue_style(
                'acuarel-arm-cpt-frontend',
                ACUAREL_ARM_CPT_PLUGIN_URL . 'assets/css/frontend.css',
                array(),
                ACUAREL_ARM_CPT_VERSION
            );

            wp_enqueue_script(
                'acuarel-arm-cpt-frontend',
                ACUAREL_ARM_CPT_PLUGIN_URL . 'assets/js/frontend.js',
                array('jquery'),
                ACUAREL_ARM_CPT_VERSION,
                true
            );

            wp_localize_script('acuarel-arm-cpt-frontend', 'acuarel_arm_cpt_frontend', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('acuarel_arm_cpt_frontend_nonce'),
                'strings' => array(
                    'loading' => __('Cargando...', 'acuarel-arm-cpt'),
                    'error' => __('Error al cargar el contenido', 'acuarel-arm-cpt'),
                    'no_products' => __('No hay productos en esta categoría', 'acuarel-arm-cpt'),
                )
            ));
        }
    }

    /**
     * Shortcode principal del menú [acuarel_menu]
     */
    public function display_menu($atts) {
        $atts = shortcode_atts(array(
            'categoria' => '', // ID o slug de categoría específica
            'mostrar_precios' => 'true',
            'mostrar_descripcion' => 'true',
            'mostrar_alergenos' => 'true',
            'estilo' => 'accordion', // accordion, lista, grid
            'columnas' => '1',
            'idioma' => '', // Para Polylang
            'orden' => 'menu_order', // menu_order, title, date
        ), $atts, 'acuarel_menu');

        // Obtener idioma actual de Polylang
        if (function_exists('pll_current_language') && empty($atts['idioma'])) {
            $atts['idioma'] = pll_current_language();
        }

        // Obtener categorías
        $categorias_args = array(
            'post_type' => 'arm-categorias',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => $atts['orden'],
            'order' => 'ASC'
        );

        // Filtrar por categoría específica si se especifica
        if (!empty($atts['categoria'])) {
            if (is_numeric($atts['categoria'])) {
                $categorias_args['p'] = $atts['categoria'];
            } else {
                $categorias_args['name'] = $atts['categoria'];
            }
        }

        // Filtro por idioma de Polylang
        if (!empty($atts['idioma']) && function_exists('pll_get_post')) {
            // TODO: Implementar filtro por idioma
        }

        $categorias = get_posts($categorias_args);

        if (empty($categorias)) {
            return '<div class="acuarel-menu-error">' . __('No hay categorías disponibles.', 'acuarel-arm-cpt') . '</div>';
        }

        ob_start();
        ?>
        <div class="acuarel-menu-container" data-estilo="<?php echo esc_attr($atts['estilo']); ?>" data-columnas="<?php echo esc_attr($atts['columnas']); ?>">
            <?php if ($atts['estilo'] === 'accordion'): ?>
                <?php echo $this->render_accordion_menu($categorias, $atts); ?>
            <?php elseif ($atts['estilo'] === 'grid'): ?>
                <?php echo $this->render_grid_menu($categorias, $atts); ?>
            <?php else: ?>
                <?php echo $this->render_list_menu($categorias, $atts); ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderizar menú tipo accordion
     */
    private function render_accordion_menu($categorias, $atts) {
        ob_start();
        ?>
        <div class="acuarel-menu-accordion">
            <?php foreach ($categorias as $categoria): ?>
                <?php 
                $productos = $this->get_productos_by_categoria($categoria->ID, $atts);
                if (empty($productos)) continue;
                ?>
                <div class="acuarel-categoria-item">
                    <h3 class="acuarel-categoria-header">
                        <span class="categoria-titulo"><?php echo esc_html($categoria->post_title); ?></span>
                        <?php if (!empty($categoria->post_content)): ?>
                            <span class="categoria-descripcion"><?php echo esc_html($categoria->post_content); ?></span>
                        <?php endif; ?>
                    </h3>
                    <div class="acuarel-categoria-content">
                        <?php echo $this->render_productos($productos, $atts); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderizar menú tipo grid
     */
    private function render_grid_menu($categorias, $atts) {
        $columnas = max(1, min(4, intval($atts['columnas'])));
        
        ob_start();
        ?>
        <div class="acuarel-menu-grid" style="--columnas: <?php echo $columnas; ?>">
            <?php foreach ($categorias as $categoria): ?>
                <?php 
                $productos = $this->get_productos_by_categoria($categoria->ID, $atts);
                if (empty($productos)) continue;
                ?>
                <div class="acuarel-categoria-card">
                    <h3 class="categoria-titulo"><?php echo esc_html($categoria->post_title); ?></h3>
                    <?php if (!empty($categoria->post_content)): ?>
                        <p class="categoria-descripcion"><?php echo esc_html($categoria->post_content); ?></p>
                    <?php endif; ?>
                    <div class="categoria-productos">
                        <?php echo $this->render_productos($productos, $atts); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderizar menú tipo lista
     */
    private function render_list_menu($categorias, $atts) {
        ob_start();
        ?>
        <div class="acuarel-menu-lista">
            <?php foreach ($categorias as $categoria): ?>
                <?php 
                $productos = $this->get_productos_by_categoria($categoria->ID, $atts);
                if (empty($productos)) continue;
                ?>
                <div class="acuarel-categoria-seccion">
                    <h3 class="categoria-titulo"><?php echo esc_html($categoria->post_title); ?></h3>
                    <?php if (!empty($categoria->post_content)): ?>
                        <p class="categoria-descripcion"><?php echo esc_html($categoria->post_content); ?></p>
                    <?php endif; ?>
                    <?php echo $this->render_productos($productos, $atts); ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Obtener productos de una categoría
     */
    private function get_productos_by_categoria($categoria_id, $atts = array()) {
        $productos_args = array(
            'post_type' => 'arm-productos',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_acuarel_producto_categoria',
                    'value' => $categoria_id,
                    'compare' => '='
                )
            ),
            'orderby' => isset($atts['orden']) ? $atts['orden'] : 'menu_order',
            'order' => 'ASC'
        );

        return get_posts($productos_args);
    }

    /**
     * Renderizar lista de productos
     */
    private function render_productos($productos, $atts) {
        if (empty($productos)) {
            return '<div class="acuarel-no-productos">' . __('No hay productos disponibles en esta categoría.', 'acuarel-arm-cpt') . '</div>';
        }

        ob_start();
        ?>
        <div class="arm-productos-lista">
            <?php foreach ($productos as $producto): ?>
                <?php
                $precio1 = get_post_meta($producto->ID, '_acuarel_producto_precio1', true);
                $precio2 = get_post_meta($producto->ID, '_acuarel_producto_precio2', true);
                $alergenos_ids = get_post_meta($producto->ID, '_acuarel_producto_alergenos', true);
                if (!is_array($alergenos_ids)) $alergenos_ids = array();
                ?>
                <div class="acuarel-producto-item">
                    <div class="producto-header">
                        <h4 class="producto-nombre"><?php echo esc_html($producto->post_title); ?></h4>
                        
                        <?php if ($atts['mostrar_precios'] === 'true' && ($precio1 || $precio2)): ?>
                            <div class="producto-precios">
                                <?php if ($precio1): ?>
                                    <span class="precio precio-1"><?php echo number_format(floatval($precio1), 2, ',', '.'); ?>€</span>
                                <?php endif; ?>
                                <?php if ($precio2): ?>
                                    <span class="precio precio-2"><?php echo number_format(floatval($precio2), 2, ',', '.'); ?>€</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($atts['mostrar_alergenos'] === 'true' && !empty($alergenos_ids)): ?>
                            <div class="producto-alergenos">
                                <?php foreach ($alergenos_ids as $alergeno_id): ?>
                                    <?php
                                    $alergeno = get_post($alergeno_id);
                                    if ($alergeno) {
                                        $icono = get_post_meta($alergeno_id, '_acuarel_alergeno_icono', true);
                                        if ($icono) {
                                            echo '<span class="alergeno-icono" title="' . esc_attr($alergeno->post_title) . '">' . esc_html($icono) . '</span>';
                                        }
                                    }
                                    ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($atts['mostrar_descripcion'] === 'true' && !empty($producto->post_content)): ?>
                        <div class="producto-descripcion">
                            <?php echo wp_kses_post($producto->post_content); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode para menú del día [acuarel_menu_dia]
     */
    public function display_menu_dia($atts) {
        $atts = shortcode_atts(array(
            'mostrar_titulo' => 'true',
            'titulo' => __('Menú del Día', 'acuarel-arm-cpt'),
            'estilo' => 'clasico', // clasico, moderno, minimalista
        ), $atts, 'acuarel_menu_dia');

        $menu_dia = get_option('acuarel_arm_cpt_menu_dia', array());
        
        if (empty($menu_dia['primeros']) && empty($menu_dia['segundos'])) {
            return '<div class="acuarel-menu-dia-error">' . __('El menú del día no está configurado.', 'acuarel-arm-cpt') . '</div>';
        }

        ob_start();
        ?>
        <div class="acuarel-menu-dia" data-estilo="<?php echo esc_attr($atts['estilo']); ?>">
            <?php if ($atts['mostrar_titulo'] === 'true'): ?>
                <h3 class="menu-dia-titulo"><?php echo esc_html($atts['titulo']); ?></h3>
            <?php endif; ?>
            
            <div class="menu-dia-contenido">
                <?php if (!empty($menu_dia['primeros'])): ?>
                    <div class="menu-dia-seccion">
                        <h4 class="seccion-titulo"><?php _e('Primeros Platos', 'acuarel-arm-cpt'); ?></h4>
                        <div class="seccion-lista">
                            <?php 
                            $primeros = explode("\n", $menu_dia['primeros']);
                            foreach ($primeros as $plato) {
                                if (trim($plato)) {
                                    echo '<div class="plato-item">' . esc_html(trim($plato)) . '</div>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($menu_dia['segundos'])): ?>
                    <div class="menu-dia-seccion">
                        <h4 class="seccion-titulo"><?php _e('Segundos Platos', 'acuarel-arm-cpt'); ?></h4>
                        <div class="seccion-lista">
                            <?php 
                            $segundos = explode("\n", $menu_dia['segundos']);
                            foreach ($segundos as $plato) {
                                if (trim($plato)) {
                                    echo '<div class="plato-item">' . esc_html(trim($plato)) . '</div>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($menu_dia['precio'])): ?>
                    <div class="menu-dia-precio">
                        <span class="precio-label"><?php _e('Precio:', 'acuarel-arm-cpt'); ?></span>
                        <span class="precio-valor"><?php echo esc_html($menu_dia['precio']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($menu_dia['observaciones'])): ?>
                    <div class="menu-dia-observaciones">
                        <?php echo esc_html($menu_dia['observaciones']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode para mostrar solo categorías [acuarel_categorias]
     */
    public function display_categorias($atts) {
        $atts = shortcode_atts(array(
            'mostrar_descripcion' => 'true',
            'mostrar_contador' => 'true',
            'estilo' => 'lista', // lista, grid, minimalista
            'columnas' => '2',
            'enlazar' => 'false', // Si true, crea enlaces a páginas con filtro
        ), $atts, 'acuarel_categorias');

        $categorias = get_posts(array(
            'post_type' => 'arm-categorias',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'menu_order',
            'order' => 'ASC'
        ));

        if (empty($categorias)) {
            return '<div class="arm-categorias-error">' . __('No hay categorías disponibles.', 'acuarel-arm-cpt') . '</div>';
        }

        $columnas = max(1, min(4, intval($atts['columnas'])));
        
        ob_start();
        ?>
        <div class="arm-categorias-container" data-estilo="<?php echo esc_attr($atts['estilo']); ?>" style="--columnas: <?php echo $columnas; ?>">
            <?php foreach ($categorias as $categoria): ?>
                <?php
                $productos_count = 0;
                if ($atts['mostrar_contador'] === 'true') {
                    $productos = $this->get_productos_by_categoria($categoria->ID);
                    $productos_count = count($productos);
                }
                ?>
                <div class="categoria-card">
                    <?php if ($atts['enlazar'] === 'true'): ?>
                        <a href="#" class="categoria-link" data-categoria-id="<?php echo $categoria->ID; ?>">
                    <?php endif; ?>
                    
                    <h4 class="categoria-nombre"><?php echo esc_html($categoria->post_title); ?></h4>
                    
                    <?php if ($atts['mostrar_descripcion'] === 'true' && !empty($categoria->post_content)): ?>
                        <p class="categoria-descripcion"><?php echo esc_html($categoria->post_content); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($atts['mostrar_contador'] === 'true'): ?>
                        <span class="categoria-contador"><?php printf(_n('%d producto', '%d productos', $productos_count, 'acuarel-arm-cpt'), $productos_count); ?></span>
                    <?php endif; ?>
                    
                    <?php if ($atts['enlazar'] === 'true'): ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode para mostrar productos de una categoría específica [acuarel_productos]
     */
    public function display_productos($atts) {
        $atts = shortcode_atts(array(
            'categoria' => '', // Requerido: ID o slug de categoría
            'mostrar_precios' => 'true',
            'mostrar_descripcion' => 'true',
            'mostrar_alergenos' => 'true',
            'estilo' => 'lista', // lista, grid, tabla
            'columnas' => '1',
            'orden' => 'menu_order',
        ), $atts, 'acuarel_productos');

        if (empty($atts['categoria'])) {
            return '<div class="arm-productos-error">' . __('Debe especificar una categoría.', 'acuarel-arm-cpt') . '</div>';
        }

        // Obtener categoría
        if (is_numeric($atts['categoria'])) {
            $categoria = get_post($atts['categoria']);
        } else {
            $categoria = get_page_by_path($atts['categoria'], OBJECT, 'arm-categorias');
        }

        if (!$categoria || $categoria->post_type !== 'arm-categorias') {
            return '<div class="arm-productos-error">' . __('Categoría no encontrada.', 'acuarel-arm-cpt') . '</div>';
        }

        $productos = $this->get_productos_by_categoria($categoria->ID, $atts);

        if (empty($productos)) {
            return '<div class="arm-productos-vacio">' . __('No hay productos en esta categoría.', 'acuarel-arm-cpt') . '</div>';
        }

        ob_start();
        ?>
        <div class="arm-productos-container" data-estilo="<?php echo esc_attr($atts['estilo']); ?>" data-categoria="<?php echo esc_attr($categoria->ID); ?>">
            <h3 class="categoria-titulo"><?php echo esc_html($categoria->post_title); ?></h3>
            <?php if (!empty($categoria->post_content)): ?>
                <p class="categoria-descripcion"><?php echo esc_html($categoria->post_content); ?></p>
            <?php endif; ?>
            
            <?php echo $this->render_productos($productos, $atts); ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Manejar peticiones AJAX del frontend
     */
    public function handle_frontend_ajax() {
        check_ajax_referer('acuarel_arm_cpt_frontend_nonce', 'nonce');

        $action = sanitize_text_field($_POST['sub_action']);

        switch ($action) {
            case 'load_categoria':
                $this->ajax_load_categoria();
                break;
            case 'filter_productos':
                $this->ajax_filter_productos();
                break;
        }

        wp_die();
    }

    /**
     * AJAX: Cargar productos de una categoría
     */
    private function ajax_load_categoria() {
        $categoria_id = intval($_POST['categoria_id']);
        
        $productos = $this->get_productos_by_categoria($categoria_id);
        
        if (empty($productos)) {
            wp_send_json_error(__('No hay productos en esta categoría.', 'acuarel-arm-cpt'));
        }

        $atts = array(
            'mostrar_precios' => 'true',
            'mostrar_descripcion' => 'true',
            'mostrar_alergenos' => 'true'
        );

        $html = $this->render_productos($productos, $atts);
        
        wp_send_json_success(array(
            'html' => $html,
            'count' => count($productos)
        ));
    }

    /**
     * AJAX: Filtrar productos
     */
    private function ajax_filter_productos() {
        // TODO: Implementar filtros avanzados
        wp_send_json_success(array('message' => 'Filtros disponibles próximamente'));
    }
}