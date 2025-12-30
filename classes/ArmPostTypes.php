<?php

namespace AcuarelArmCpt;

class ArmPostTypes {

    private static $instance = null;

    public static function getInstance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'register_post_types'));
        add_action('init', array($this, 'register_polylang_strings'), 20);

        // Meta boxes para campos personalizados
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));

        // Modificar columnas en listados de admin
        add_filter('manage_arm-categorias_posts_columns', array($this, 'categorias_columns'));
        add_action('manage_arm-categorias_posts_custom_column', array($this, 'categorias_column_content'), 10, 2);

        add_filter('manage_arm-productos_posts_columns', array($this, 'productos_columns'));
        add_action('manage_arm-productos_posts_custom_column', array($this, 'productos_column_content'), 10, 2);

        add_filter('manage_arm-alergenos_posts_columns', array($this, 'alergenos_columns'));
        add_action('manage_arm-alergenos_posts_custom_column', array($this, 'alergenos_column_content'), 10, 2);

        // Hacer columnas ordenables
        add_filter('manage_edit-arm-categorias_sortable_columns', array($this, 'categorias_sortable_columns'));
        add_filter('manage_edit-arm-productos_sortable_columns', array($this, 'productos_sortable_columns'));
       

        // Modificar queries para ordenación
        add_action('pre_get_posts', array($this, 'modify_admin_queries'));
    }
   
    /**
     * Registrar los Custom Post Types
     */
    public function register_post_types() {
        // CPT Categorías
        register_post_type('arm-categorias', array(
            'labels' => array(
                'name' => __('Categorías de Menú', 'acuarel-arm-cpt'),
                'singular_name' => __('Categoría', 'acuarel-arm-cpt'),
                'add_new' => __('Añadir Categoría', 'acuarel-arm-cpt'),
                'add_new_item' => __('Añadir Nueva Categoría', 'acuarel-arm-cpt'),
                'edit_item' => __('Editar Categoría', 'acuarel-arm-cpt'),
                'new_item' => __('Nueva Categoría', 'acuarel-arm-cpt'),
                'view_item' => __('Ver Categoría', 'acuarel-arm-cpt'),
                'search_items' => __('Buscar Categorías', 'acuarel-arm-cpt'),
                'not_found' => __('No se encontraron categorías', 'acuarel-arm-cpt'),
                'not_found_in_trash' => __('No hay categorías en la papelera', 'acuarel-arm-cpt'),
                'menu_name' => __('Menú Restaurante', 'acuarel-arm-cpt')
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'show_in_nav_menus' => false,
            'show_in_admin_bar' => true,
            'menu_position' => 30,
            // 'menu_icon' => 'dashicons-food',
            'capability_type' => 'post',
            'capabilities' => array(
                'edit_post' => 'manage_options',
                'read_post' => 'manage_options',
                'delete_post' => 'manage_options',
                'edit_posts' => 'manage_options',
                'edit_others_posts' => 'manage_options',
                'publish_posts' => 'manage_options',
                'read_private_posts' => 'manage_options',
                'delete_posts' => 'manage_options',
                'delete_private_posts' => 'manage_options',
                'delete_published_posts' => 'manage_options',
                'delete_others_posts' => 'manage_options',
                'edit_private_posts' => 'manage_options',
                'edit_published_posts' => 'manage_options',
            ),
            'hierarchical' => false,
            'supports' => array('title', 'page-attributes'),
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,
            'show_in_rest' => false
        ));

        // CPT Productos
        register_post_type('arm-productos', array(
            'labels' => array(
                'name' => __('Productos', 'acuarel-arm-cpt'),
                'singular_name' => __('Producto', 'acuarel-arm-cpt'),
                'add_new' => __('Añadir Producto', 'acuarel-arm-cpt'),
                'add_new_item' => __('Añadir Nuevo Producto', 'acuarel-arm-cpt'),
                'edit_item' => __('Editar Producto', 'acuarel-arm-cpt'),
                'new_item' => __('Nuevo Producto', 'acuarel-arm-cpt'),
                'view_item' => __('Ver Producto', 'acuarel-arm-cpt'),
                'search_items' => __('Buscar Productos', 'acuarel-arm-cpt'),
                'not_found' => __('No se encontraron productos', 'acuarel-arm-cpt'),
                'not_found_in_trash' => __('No hay productos en la papelera', 'acuarel-arm-cpt'),
                'menu_name' => __('Productos', 'acuarel-arm-cpt')
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'acuarel-arm-cpt-main', // Para que caiga dentro de Categorías
            'show_in_nav_menus' => false,
            'show_in_admin_bar' => true,
            'capability_type' => 'post',
            'capabilities' => array(
                'edit_post' => 'manage_options',
                'read_post' => 'manage_options',
                'delete_post' => 'manage_options',
                'edit_posts' => 'manage_options',
                'edit_others_posts' => 'manage_options',
                'publish_posts' => 'manage_options',
                'read_private_posts' => 'manage_options',
                'delete_posts' => 'manage_options',
                'delete_private_posts' => 'manage_options',
                'delete_published_posts' => 'manage_options',
                'delete_others_posts' => 'manage_options',
                'edit_private_posts' => 'manage_options',
                'edit_published_posts' => 'manage_options',
            ),
            'hierarchical' => false,
            'supports' => array('title', 'editor', 'page-attributes'),
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,
            'show_in_rest' => false
        ));

        // CPT Alérgenos
        register_post_type('arm-alergenos', array(
            'labels' => array(
                'name' => __('Alérgenos', 'acuarel-arm-cpt'),
                'singular_name' => __('Alérgeno', 'acuarel-arm-cpt'),
                'add_new' => __('Añadir Alérgeno', 'acuarel-arm-cpt'),
                'add_new_item' => __('Añadir Nuevo Alérgeno', 'acuarel-arm-cpt'),
                'edit_item' => __('Editar Alérgeno', 'acuarel-arm-cpt'),
                'new_item' => __('Nuevo Alérgeno', 'acuarel-arm-cpt'),
                'view_item' => __('Ver Alérgeno', 'acuarel-arm-cpt'),
                'search_items' => __('Buscar Alérgenos', 'acuarel-arm-cpt'),
                'not_found' => __('No se encontraron alérgenos', 'acuarel-arm-cpt'),
                'not_found_in_trash' => __('No hay alérgenos en la papelera', 'acuarel-arm-cpt'),
                'menu_name' => __('Alérgenos', 'acuarel-arm-cpt')
            ),
             'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'acuarel-arm-cpt-main', // Para que caiga dentro de Categorías
            'show_in_nav_menus' => false,
            'show_in_admin_bar' => true,
            'capability_type' => 'post',
            'capabilities' => array(
                'edit_post' => 'manage_options',
                'read_post' => 'manage_options',
                'delete_post' => 'manage_options',
                'edit_posts' => 'manage_options',
                'edit_others_posts' => 'manage_options',
                'publish_posts' => 'manage_options',
                'read_private_posts' => 'manage_options',
                'delete_posts' => 'manage_options',
                'delete_private_posts' => 'manage_options',
                'delete_published_posts' => 'manage_options',
                'delete_others_posts' => 'manage_options',
                'edit_private_posts' => 'manage_options',
                'edit_published_posts' => 'manage_options',
            ),
            'hierarchical' => false,
            'supports' => array('title', 'editor'),
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,
            'show_in_rest' => false
        ));
    }

    /**
     * Registrar strings para Polylang
     */
    public function register_polylang_strings() {
        if (function_exists('pll_register_string')) {
            // Registrar strings de configuración del menú del día
            pll_register_string('menu_dia_title', 'Menú del Día', 'acuarel-arm-cpt');
            pll_register_string('primeros_title', 'Primeros Platos', 'acuarel-arm-cpt');
            pll_register_string('segundos_title', 'Segundos Platos', 'acuarel-arm-cpt');
            pll_register_string('precio_label', 'Precio:', 'acuarel-arm-cpt');
            pll_register_string('alergenos_label', 'Alérgenos:', 'acuarel-arm-cpt');
        }
    }

    /**
     * Añadir meta boxes
     */
    public function add_meta_boxes() {
        // Meta box para categorías
        add_meta_box(
            'acuarel_categoria_meta',
            __('Configuración de Categoría', 'acuarel-arm-cpt'),
            array($this, 'categoria_meta_box'),
            'arm-categorias',
            'normal',
            'high'
        );

        // Meta box para productos
        add_meta_box(
            'acuarel_producto_meta',
            __('Configuración de Producto', 'acuarel-arm-cpt'),
            array($this, 'producto_meta_box'),
            'arm-productos',
            'normal',
            'high'
        );

        // Meta box para alérgenos
        add_meta_box(
            'acuarel_alergeno_meta',
            __('Configuración de Alérgeno', 'acuarel-arm-cpt'),
            array($this, 'alergeno_meta_box'),
            'arm-alergenos',
            'side',
            'high'
        );
    }

    /**
     * Meta box para categorías
     */
    public function categoria_meta_box($post) {
        wp_nonce_field('acuarel_categoria_meta_box', 'acuarel_categoria_meta_nonce');

        $precio1_titulo = get_post_meta($post->ID, '_acuarel_categoria_precio1_titulo', true);
        $precio2_titulo = get_post_meta($post->ID, '_acuarel_categoria_precio2_titulo', true);
        ?>
        <table class="form-table">
            <tr>
                <th><label for="precio1_titulo"><?php _e('Título Precio 1', 'acuarel-arm-cpt'); ?></label></th>
                <td>
                    <input type="text" id="precio1_titulo" name="precio1_titulo" value="<?php echo esc_attr($precio1_titulo); ?>" class="regular-text" />
                    <p class="description"><?php _e('Ejemplo: "Ración", "Grande", etc. Dejar vacío si no se usa.', 'acuarel-arm-cpt'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="precio2_titulo"><?php _e('Título Precio 2', 'acuarel-arm-cpt'); ?></label></th>
                <td>
                    <input type="text" id="precio2_titulo" name="precio2_titulo" value="<?php echo esc_attr($precio2_titulo); ?>" class="regular-text" />
                    <p class="description"><?php _e('Ejemplo: "Media", "Pequeña", etc. Dejar vacío si no se usa.', 'acuarel-arm-cpt'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Meta box para productos
     */
    public function producto_meta_box($post) {
        wp_nonce_field('acuarel_producto_meta_box', 'acuarel_producto_meta_nonce');

        $categoria_id = get_post_meta($post->ID, '_acuarel_producto_categoria', true);
        $precio1 = get_post_meta($post->ID, '_acuarel_producto_precio1', true);
        $precio2 = get_post_meta($post->ID, '_acuarel_producto_precio2', true);
        $alergenos = get_post_meta($post->ID, '_acuarel_producto_alergenos', true);
        if (!is_array($alergenos)) {
            $alergenos = array();
        }

        // Obtener categorías disponibles (en el idioma actual si Polylang está activo)
        $categorias_args = array(
            'post_type' => 'arm-categorias',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'menu_order',
            'order' => 'ASC'
        );

        // Si Polylang está activo, obtener solo las del idioma actual
        if (function_exists('pll_current_language')) {
            $current_lang = pll_current_language();
            if ($current_lang && isset($_GET['post']) && $_GET['post']) {
                // Obtener idioma del post actual
                $post_lang = pll_get_post_language($_GET['post']);
                if ($post_lang) {
                    $categorias_args['lang'] = $post_lang;
                }
            }
        }

        $categorias = get_posts($categorias_args);

        // Obtener alérgenos disponibles
        $alergenos_args = array(
            'post_type' => 'arm-alergenos',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC'
        );

        // Si Polylang está activo, incluir alérgenos de todos los idiomas o del idioma actual
        if (function_exists('pll_current_language')) {
            $alergenos_args['lang'] = ''; // Todos los idiomas para alérgenos
        }

        $alergenos_posts = get_posts($alergenos_args);
        ?>
        <table class="form-table">
            <tr>
                <th><label for="producto_categoria"><?php _e('Categoría', 'acuarel-arm-cpt'); ?></label></th>
                <td>
                    <select id="producto_categoria" name="producto_categoria" class="regular-text">
                        <option value=""><?php _e('Seleccionar categoría...', 'acuarel-arm-cpt'); ?></option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo $categoria->ID; ?>" <?php selected($categoria_id, $categoria->ID); ?>>
                                <?php echo esc_html($categoria->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="precio1"><?php _e('Precio 1', 'acuarel-arm-cpt'); ?></label></th>
                <td>
                    <input type="number" id="precio1" name="precio1" value="<?php echo esc_attr($precio1); ?>" class="small-text" step="0.01" min="0" />
                    <span class="description">€</span>
                </td>
            </tr>
            <tr>
                <th><label for="precio2"><?php _e('Precio 2', 'acuarel-arm-cpt'); ?></label></th>
                <td>
                    <input type="number" id="precio2" name="precio2" value="<?php echo esc_attr($precio2); ?>" class="small-text" step="0.01" min="0" />
                    <span class="description">€</span>
                </td>
            </tr>
            <tr>
                <th><label><?php _e('Alérgenos', 'acuarel-arm-cpt'); ?></label></th>
                <td>
                    <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px;">
                        <?php foreach ($alergenos_posts as $alergeno):
                            $icono = get_post_meta($alergeno->ID, '_acuarel_alergeno_icono', true);
                        ?>
                            <label style="display: block; margin-bottom: 5px;">
                                <input type="checkbox" name="producto_alergenos[]" value="<?php echo $alergeno->ID; ?>"
                                       <?php checked(in_array($alergeno->ID, $alergenos)); ?> />
                                <?php if ($icono): ?>
                                    <span style="margin-right: 5px;"><?php echo $icono; ?></span>
                                <?php endif; ?>
                                <?php echo esc_html($alergeno->post_title); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Meta box para alérgenos
     */
    public function alergeno_meta_box($post) {
        wp_nonce_field('acuarel_alergeno_meta_box', 'acuarel_alergeno_meta_nonce');

        $icono = get_post_meta($post->ID, '_acuarel_alergeno_icono', true);
        ?>
        <p>
            <label for="alergeno_icono"><strong><?php _e('Icono/Emoji', 'acuarel-arm-cpt'); ?></strong></label><br />
            <input type="text" id="alergeno_icono" name="alergeno_icono" value="<?php echo esc_attr($icono); ?>" class="widefat" maxlength="10" />
            <small><?php _e('Ejemplo: 🌾, 🥛, 🥚, etc.', 'acuarel-arm-cpt'); ?></small>
        </p>
        <?php
    }

    /**
     * Guardar meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Verificar nonce y permisos básicos
        if (!current_user_can('manage_options') || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
            return;
        }

        // Guardar meta de categorías
        if (isset($_POST['acuarel_categoria_meta_nonce']) && wp_verify_nonce($_POST['acuarel_categoria_meta_nonce'], 'acuarel_categoria_meta_box')) {
            if (isset($_POST['precio1_titulo'])) {
                update_post_meta($post_id, '_acuarel_categoria_precio1_titulo', sanitize_text_field($_POST['precio1_titulo']));
            }
            if (isset($_POST['precio2_titulo'])) {
                update_post_meta($post_id, '_acuarel_categoria_precio2_titulo', sanitize_text_field($_POST['precio2_titulo']));
            }
        }

        // Guardar meta de productos
        if (isset($_POST['acuarel_producto_meta_nonce']) && wp_verify_nonce($_POST['acuarel_producto_meta_nonce'], 'acuarel_producto_meta_box')) {
            if (isset($_POST['producto_categoria'])) {
                update_post_meta($post_id, '_acuarel_producto_categoria', intval($_POST['producto_categoria']));
            }
            if (isset($_POST['precio1'])) {
                $precio1 = sanitize_text_field($_POST['precio1']);
                update_post_meta($post_id, '_acuarel_producto_precio1', $precio1 ? floatval($precio1) : '');
            }
            if (isset($_POST['precio2'])) {
                $precio2 = sanitize_text_field($_POST['precio2']);
                update_post_meta($post_id, '_acuarel_producto_precio2', $precio2 ? floatval($precio2) : '');
            }

            // Guardar alérgenos
            $alergenos = isset($_POST['producto_alergenos']) && is_array($_POST['producto_alergenos'])
                        ? array_map('intval', $_POST['producto_alergenos'])
                        : array();
            update_post_meta($post_id, '_acuarel_producto_alergenos', $alergenos);
        }

        // Guardar meta de alérgenos
        if (isset($_POST['acuarel_alergeno_meta_nonce']) && wp_verify_nonce($_POST['acuarel_alergeno_meta_nonce'], 'acuarel_alergeno_meta_box')) {
            if (isset($_POST['alergeno_icono'])) {
                update_post_meta($post_id, '_acuarel_alergeno_icono', sanitize_text_field($_POST['alergeno_icono']));
            }
        }
    }

    // Métodos para columnas de admin (simplificados por espacio)
    public function categorias_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['precio_titulos'] = __('Títulos de Precio', 'acuarel-arm-cpt');
        $new_columns['productos_count'] = __('Productos', 'acuarel-arm-cpt');
        $new_columns['menu_order'] = __('Orden', 'acuarel-arm-cpt');
        $new_columns['date'] = $columns['date'];
        return $new_columns;
    }

    public function categorias_column_content($column, $post_id) {
        switch ($column) {
            case 'precio_titulos':
                $precio1 = get_post_meta($post_id, '_acuarel_categoria_precio1_titulo', true);
                $precio2 = get_post_meta($post_id, '_acuarel_categoria_precio2_titulo', true);
                $titulos = array();
                if ($precio1) $titulos[] = $precio1;
                if ($precio2) $titulos[] = $precio2;
                echo $titulos ? implode(' | ', $titulos) : '—';
                break;
            case 'productos_count':
                $productos = get_posts(array(
                    'post_type' => 'arm-productos',
                    'meta_query' => array(
                        array(
                            'key' => '_acuarel_producto_categoria',
                            'value' => $post_id,
                            'compare' => '='
                        )
                    ),
                    'posts_per_page' => -1,
                    'fields' => 'ids'
                ));
                echo count($productos);
                break;
            case 'menu_order':
                $order = get_post_field('menu_order', $post_id);
                echo $order ? $order : '0';
                break;
        }
    }

    public function productos_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['categoria'] = __('Categoría', 'acuarel-arm-cpt');
        $new_columns['precios'] = __('Precios', 'acuarel-arm-cpt');
        $new_columns['alergenos'] = __('Alérgenos', 'acuarel-arm-cpt');
        $new_columns['menu_order'] = __('Orden', 'acuarel-arm-cpt');
        $new_columns['date'] = $columns['date'];
        return $new_columns;
    }

    public function productos_column_content($column, $post_id) {
        switch ($column) {
            case 'categoria':
                $categoria_id = get_post_meta($post_id, '_acuarel_producto_categoria', true);
                if ($categoria_id) {
                    $categoria = get_post($categoria_id);
                    if ($categoria) {
                        echo '<a href="' . get_edit_post_link($categoria_id) . '">' . esc_html($categoria->post_title) . '</a>';
                    }
                } else {
                    echo '—';
                }
                break;
            case 'precios':
                $precio1 = get_post_meta($post_id, '_acuarel_producto_precio1', true);
                $precio2 = get_post_meta($post_id, '_acuarel_producto_precio2', true);
                $precios = array();
                if ($precio1) $precios[] = number_format(floatval($precio1), 2) . '€';
                if ($precio2) $precios[] = number_format(floatval($precio2), 2) . '€';
                echo $precios ? implode(' | ', $precios) : '—';
                break;
            case 'alergenos':
                $alergenos_ids = get_post_meta($post_id, '_acuarel_producto_alergenos', true);
                if (is_array($alergenos_ids) && !empty($alergenos_ids)) {
                    $iconos = array();
                    foreach ($alergenos_ids as $alergeno_id) {
                        $icono = get_post_meta($alergeno_id, '_acuarel_alergeno_icono', true);
                        if ($icono) {
                            $nombre = get_the_title($alergeno_id);
                            $iconos[] = '<span title="' . esc_attr($nombre) . '">' . $icono . '</span>';
                        }
                    }
                    echo implode(' ', $iconos);
                } else {
                    echo '—';
                }
                break;
            case 'menu_order':
                $order = get_post_field('menu_order', $post_id);
                echo $order ? $order : '0';
                break;
        }
    }

    public function alergenos_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['icono'] = __('Icono', 'acuarel-arm-cpt');
        $new_columns['content'] = __('Descripción', 'acuarel-arm-cpt');
        $new_columns['date'] = $columns['date'];
        return $new_columns;
    }

    public function alergenos_column_content($column, $post_id) {
        switch ($column) {
            case 'icono':
                $icono = get_post_meta($post_id, '_acuarel_alergeno_icono', true);
                echo $icono ? '<span style="font-size: 1.5em;">' . $icono . '</span>' : '—';
                break;
            case 'content':
                $content = get_post_field('post_content', $post_id);
                echo $content ? wp_trim_words($content, 10) : '—';
                break;
        }
    }

    public function categorias_sortable_columns($columns) {
        $columns['menu_order'] = 'menu_order';
        return $columns;
    }

    public function productos_sortable_columns($columns) {
        $columns['menu_order'] = 'menu_order';
        $columns['categoria'] = 'categoria';
        return $columns;
    }

    public function modify_admin_queries($query) {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }

        $post_type = $query->get('post_type');

        if ($post_type === 'arm-categorias' && $query->get('orderby') === 'menu_order') {
            $query->set('orderby', 'menu_order');
            $query->set('order', 'ASC');
        }

        if ($post_type === 'arm-productos') {
            if ($query->get('orderby') === 'menu_order') {
                $query->set('orderby', 'menu_order');
                $query->set('order', 'ASC');
            } elseif ($query->get('orderby') === 'categoria') {
                $query->set('meta_key', '_acuarel_producto_categoria');
                $query->set('orderby', 'meta_value_num');
            }
        }
    }
}