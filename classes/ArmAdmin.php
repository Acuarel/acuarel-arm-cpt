<?php
namespace AcuarelArmCpt;

class ArmAdmin {

    private static $instance = null;

    public static function getInstance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Modificar el menú de administración
        add_action('admin_menu', array($this, 'modify_admin_menu'));

        // add_action('admin_menu', array($this, 'remove_unwanted_menus'), 999); // Prioridad alta para ejecutar después
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));

        
        // Personalizar las páginas de listado
        add_filter('views_edit-arm-categorias', array($this, 'add_categorias_views'));
        add_filter('views_edit-arm-productos', array($this, 'add_productos_views'));
        
        // Añadir botones personalizados
        add_action('manage_posts_extra_tablenav', array($this, 'add_extra_tablenav'));
        
        // Modificar query de productos para mostrar por categoría
        add_action('pre_get_posts', array($this, 'modify_productos_query'));
        
        // Añadir filtros personalizados
        add_action('restrict_manage_posts', array($this, 'add_admin_filters'));
       
        // ajax

        add_action('wp_ajax_acuarel_arm_cpt_ajax', array($this, 'handle_ajax'));
        // add_action('wp_ajax_acuarel_save_categoria', array($this, 'ajax_save_categoria'));
        // add_action('wp_ajax_acuarel_delete_categoria', array($this, 'ajax_delete_categoria'));
        // Drag and drop para ordenación
        // add_action('wp_ajax_acuarel_cpt_update_order', array($this, 'ajax_update_order'));

        // Hook para limpiar archivos de exportación
        add_action('acuarel_arm_cpt_delete_export_file', array($this, 'delete_export_file'));
    }

    /**
     * Modificar menú de administración
     */
    public function modify_admin_menu() {
        // añadir menu para el menú del día
        add_menu_page(
            __('Acuarel ARM CPT', 'acuarel-arm-cpt'),
            __('Acuarel ARM CPT', 'acuarel-arm-cpt'),
            'manage_options',
            'acuarel-arm-cpt-main', // menu_slug
           [$this, 'integrated_view_page'],
            'dashicons-food',
            10
        );

        /*
            Para evitar que salga repetido nombre de plugins como opcion máis
            (http://www.linuxhispano.net/2013/02/08/prevenir-enlace-duplicado-cuando-usas-add_menu_page-en-wordpress/)
        */
        $nhoca = add_submenu_page(
            'acuarel-arm-cpt-main', // debe coincidri con slug de arriba
            '', // Page Title
            '', // Menu Title
            'manage_options', // capability
            'acuarel-arm-cpt-main',
            '',
            0
        );
        // Añadir "Gestión de Menú" como primera opción
        add_submenu_page(
            'acuarel-arm-cpt-main',
            __('Gestión de Menú', 'acuarel-arm-cpt'),
            __('Gestión de Menú', 'acuarel-arm-cpt'),
            'manage_options',
            'acuarel-arm-cpt-gestion',
            [$this, 'integrated_view_page'],
            1 // Posición 0 para que aparezca primero
        );

        // Añadir Configuración
        add_submenu_page(
            'acuarel-arm-cpt-main',
            __('Configuración', 'acuarel-arm-cpt'),
            __('Configuración', 'acuarel-arm-cpt'),
            'manage_options',
            'acuarel-arm-cpt-settings',
            [$this, 'settings_page'],
            10
        );
    }

    /**
     * Remover menús no deseados
     */
    public function remove_unwanted_menus() {
        // Remover submenús no deseados del menú principal de categorías
        //remove_submenu_page('edit.php?post_type=arm-categorias', 'post-new.php?post_type=arm-categorias');
        // remove_submenu_page('edit.php?post_type=arm-categorias', 'edit.php?post_type=arm-productos');
        // remove_submenu_page('edit.php?post_type=arm-categorias', 'edit.php?post_type=arm-categorias');
        // Remover completamente el menú de productos si existe
        //remove_menu_page('edit.php?post_type=arm-productos');


    }

    /**
     * Encolar scripts y estilos
     */
    public function enqueue_admin_scripts($hook) {
        // var_Dump($hook);
        $valid_hooks = array(
            'edit.php',
            'post.php',
            'post-new.php',
            'acuarel-arm-cpt_page_acuarel-arm-cpt-gestion',
            // 'acuarel-menu-restaurante_page_acuarel-arm-cpt-menu-dia',
            'acuarel-arm-cpt_page_acuarel-arm-cpt-settings',
            // 'acuarel-menu-restaurante_page_acuarel-arm-cpt-integrated'
        );

        $valid_post_types = array('arm-categorias', 'arm-productos', 'arm-alergenos');
        $current_post_type = isset($_GET['post_type']) ? $_GET['post_type'] : '';

        if (isset($_GET['post'])) {
            $current_post_type = get_post_type($_GET['post']);
        }

        if (!in_array($hook, $valid_hooks) && !in_array($current_post_type, $valid_post_types)) {
            return;
        }

        // Scripts base
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_script('jquery-ui-accordion');

        // Soporte táctil
        wp_enqueue_script(
            'acuarel-arm-cpt-touch-punch',
            ACUAREL_ARM_CPT_PLUGIN_URL . 'assets/js/touch-punch.js',
            array('jquery', 'jquery-ui-sortable'),
            ACUAREL_ARM_CPT_VERSION,
            true
        );

        wp_enqueue_script(
            'acuarel-arm-cpt-admin',
            ACUAREL_ARM_CPT_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'jquery-ui-sortable', 'jquery-ui-accordion', 'acuarel-arm-cpt-touch-punch'),
            ACUAREL_ARM_CPT_VERSION,
            true
        );

        wp_enqueue_style(
            'acuarel-arm-cpt-admin',
            ACUAREL_ARM_CPT_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            ACUAREL_ARM_CPT_VERSION
        );

        wp_localize_script('acuarel-arm-cpt-admin', 'acuarel_arm_cpt_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('acuarel_arm_cpt_nonce'),
            'strings' => array(
                'confirm_delete' => __('¿Estás seguro de que quieres eliminar este elemento?', 'acuarel-arm-cpt'),
                'error' => __('Error al procesar la solicitud', 'acuarel-arm-cpt'),
                'saved' => __('Guardado correctamente', 'acuarel-arm-cpt'),
                'deleted' => __('Eliminado correctamente', 'acuarel-arm-cpt'),
            )
        ));
    }

    /**
     * Página de menú del día
     */
    public function menu_dia_page() {
        $menu_dia = get_option('acuarel_arm_cpt_menu_dia', array(
            'primeros' => '',
            'segundos' => '',
            'precio' => '',
            'observaciones' => ''
        ));

        if (isset($_POST['save_menu_dia']) && wp_verify_nonce($_POST['_wpnonce'], 'acuarel_arm_cpt_menu_dia')) {
            $menu_dia = array(
                'primeros' => sanitize_textarea_field($_POST['primeros']),
                'segundos' => sanitize_textarea_field($_POST['segundos']),
                'precio' => sanitize_text_field($_POST['precio']),
                'observaciones' => sanitize_textarea_field($_POST['observaciones'])
            );

            update_option('acuarel_arm_cpt_menu_dia', $menu_dia);
            echo '<div class="notice notice-success"><p>' . __('Menú del día guardado correctamente.', 'acuarel-arm-cpt') . '</p></div>';
        }
        ?>
        <div class="wrap">
            <h1><?php _e('Gestión del Menú del Día', 'acuarel-arm-cpt'); ?></h1>

            <form method="post" action="">
                <?php wp_nonce_field('acuarel_arm_cpt_menu_dia'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="primeros"><?php _e('Primeros Platos', 'acuarel-arm-cpt'); ?></label>
                        </th>
                        <td>
                            <textarea id="primeros" name="primeros" rows="5" cols="50" class="large-text"><?php echo esc_textarea($menu_dia['primeros']); ?></textarea>
                            <p class="description"><?php _e('Un plato por línea', 'acuarel-arm-cpt'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="segundos"><?php _e('Segundos Platos', 'acuarel-arm-cpt'); ?></label>
                        </th>
                        <td>
                            <textarea id="segundos" name="segundos" rows="5" cols="50" class="large-text"><?php echo esc_textarea($menu_dia['segundos']); ?></textarea>
                            <p class="description"><?php _e('Un plato por línea', 'acuarel-arm-cpt'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="precio"><?php _e('Precio', 'acuarel-arm-cpt'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="precio" name="precio" value="<?php echo esc_attr($menu_dia['precio']); ?>" class="regular-text" />
                            <p class="description"><?php _e('Ejemplo: 12.50€', 'acuarel-arm-cpt'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="observaciones"><?php _e('Observaciones', 'acuarel-arm-cpt'); ?></label>
                        </th>
                        <td>
                            <textarea id="observaciones" name="observaciones" rows="3" cols="50" class="large-text"><?php echo esc_textarea($menu_dia['observaciones']); ?></textarea>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Guardar Menú del Día', 'acuarel-arm-cpt'), 'primary', 'save_menu_dia'); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Página de configuración
     */
    public function settings_page() {
        $keep_data = get_option('acuarel_arm_cpt_keep_data_on_uninstall', 0);
        $export_expiration_time = get_option('acuarel_arm_cpt_export_expiration_time', 3600);

        ?>
        <div class="wrap">
            <h1><?php _e('Configuración del Plugin', 'acuarel-arm-cpt'); ?></h1>

            <form id="settings-form">
                <?php wp_nonce_field('acuarel_arm_cpt_settings'); ?>

                <!-- Configuración General -->
                <div class="postbox acuarel-arm-config configuracion-plugin" style="margin-top: 20px;">
                    <div class="postbox-header">
                        <h2 ><?php _e('Configuración General', 'acuarel-arm-cpt'); ?></h2>
                    </div>
                    <div class="inside">
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('Datos al desinstalar', 'acuarel-arm-cpt'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="keep_data_on_uninstall" value="1" <?php checked($keep_data, 1); ?> />
                                        <?php _e('Mantener todos los datos al desinstalar el plugin', 'acuarel-arm-cpt'); ?>
                                    </label>
                                    <p class="description">
                                        <?php _e('Si está marcado, los Custom Post Types y configuraciones se mantendrán aunque se desinstale el plugin.', 'acuarel-arm-cpt'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Tiempo de expiración de archivos de exportación', 'acuarel-arm-cpt'); ?></th>
                                <td>
                                    <input type="number" name="export_expiration_time" value="<?php echo esc_attr($export_expiration_time); ?>" class="medium-text " min="60" step="60" />
                                    <span class="description"><?php _e('segundos (mínimo 60)', 'acuarel-arm-cpt'); ?></span>
                                    <p class="description">
                                        <?php _e('Los archivos de exportación se eliminarán automáticamente después de este tiempo.', 'acuarel-arm-cpt'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>

                        <p class="submit">
                            <button type="submit" id="save-settings-btn" class="button button-primary">
                                <?php _e('Guardar Configuración', 'acuarel-arm-cpt'); ?>
                            </button>
                        </p>
                    </div>
                </div>
            </form>

            <!-- Sección de Exportación e Importación -->
            <div class="postbox acuarel-arm-config  export-import" style="margin-top: 20px;">
                <div class="postbox-header">
                    <h2 ><?php _e('Exportación e Importación de Datos', 'acuarel-arm-cpt'); ?></h2>
                </div>
                <div class="inside">
                    <div class="acuarel-arm-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <!-- Exportación -->
                        <div>
                            <h3><?php _e('Exportar Datos', 'acuarel-arm-cpt'); ?></h3>
                            <p class="description">
                                <?php _e('Descarga un archivo JSON con todos los datos del menú (categorías, productos, alérgenos y configuraciones).', 'acuarel-arm-cpt'); ?>
                            </p>

                            <form id="export-form" style="margin-top: 15px;">
                                <p>
                                    <label>
                                        <input type="checkbox" name="export_types[]" value="categories" checked>
                                        <?php _e('Categorías', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="export_types[]" value="products" checked>
                                        <?php _e('Productos', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="export_types[]" value="allergens" checked>
                                        <?php _e('Alérgenos', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="export_types[]" value="menu_dia" checked>
                                        <?php _e('Menú del día', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="export_types[]" value="settings" checked>
                                        <?php _e('Configuraciones', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <button type="button" id="export-data-btn" class="button button-secondary">
                                    <?php _e('Exportar Datos', 'acuarel-arm-cpt'); ?>
                                </button>
                            </form>
                        </div>

                        <!-- Importación -->
                        <div>
                            <h3><?php _e('Importar Datos', 'acuarel-arm-cpt'); ?></h3>
                            <p class="description">
                                <?php _e('Sube un archivo JSON previamente exportado para restaurar los datos del menú.', 'acuarel-arm-cpt'); ?>
                            </p>
                            <form id="import-form" style="margin-top: 15px;">
                                <p>
                                    <label for="import_file"><?php _e('Archivo JSON:', 'acuarel-arm-cpt'); ?></label><br>
                                    <input type="file" name="import_file" id="import_file" accept=".json" required>
                                </p>
                                <h4><?php _e('Seleccionar datos a importar:', 'acuarel-arm-cpt'); ?></h4>
                                <p>
                                    <label>
                                        <input type="checkbox" name="import_types[]" value="categories" checked>
                                        <?php _e('Categorías', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="import_types[]" value="products" checked>
                                        <?php _e('Productos', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="import_types[]" value="allergens" checked>
                                        <?php _e('Alérgenos', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="import_types[]" value="menu_dia" checked>
                                        <?php _e('Menú del día', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <p>
                                    <label>
                                        <input type="checkbox" name="import_types[]" value="settings" checked>
                                        <?php _e('Configuraciones', 'acuarel-arm-cpt'); ?>
                                    </label>
                                </p>
                                <h4><?php _e('Modo de importación:', 'acuarel-arm-cpt'); ?></h4>
                                <p>
                                    <label>
                                        <input type="radio" name="import_mode" value="merge" checked>
                                        <?php _e('Fusionar con datos existentes', 'acuarel-arm-cpt'); ?>
                                    </label>
                                    <br><small class="description">
                                        <?php _e('Los datos importados se añadirán a los existentes', 'acuarel-arm-cpt'); ?>
                                    </small>
                                </p>
                                <p>
                                    <label>
                                        <input type="radio" name="import_mode" value="replace">
                                        <?php _e('Reemplazar todos los datos', 'acuarel-arm-cpt'); ?>
                                    </label>
                                    <br><small class="description">
                                        <?php _e('Se eliminarán todos los datos existentes antes de importar', 'acuarel-arm-cpt'); ?>
                                    </small>
                                </p>
                                <button type="button" id="import-data-btn" class="button button-secondary">
                                    <?php _e('Importar Datos', 'acuarel-arm-cpt'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Zona Peligrosa -->
            <div class="postbox zona-peligrosa" style="margin-top: 20px; border-color: #dc3232;">
                <div class="postbox-header" style="background-color: #dc3232;">
                    <h2  style="color: white;"><?php _e('⚠️ Zona Peligrosa', 'acuarel-arm-cpt'); ?></h2>
                </div>
                <div class="inside">
                    <p class="description" style="color: #dc3232; font-weight: bold;">
                        <?php _e('Las siguientes acciones son irreversibles. Procede con precaución.', 'acuarel-arm-cpt'); ?>
                    </p>

                    <button type="button" id="reset-data-btn" class="button button-secondary" style="margin-right: 10px;">
                        <?php _e('🔄 Restablecer Datos de Ejemplo', 'acuarel-arm-cpt'); ?>
                    </button>

                    <button type="button" id="delete-all-data-btn" class="button button-secondary" style="color: #dc3232; border-color: #dc3232;">
                        <?php _e('🗑️ Eliminar Todos los Datos', 'acuarel-arm-cpt'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Vista integrada que simula la interfaz original
     */
    public function integrated_view_page() {
        // Obtener categorías ordenadas
        $categorias = get_posts(array(
            'post_type' => 'arm-categorias',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'menu_order',
            'order' => 'ASC'
        ));

        // Obtener alérgenos
        $alergenos = get_posts(array(
            'post_type' => 'arm-alergenos',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        ?>
        <div class="wrap acuarel-arm-cpt-admin">
            <h1><?php _e('Gestión de Menú', 'acuarel-arm-cpt'); ?></h1>

            <div class="acuarel-arm-controls">
                <button type="button" class="button button-primary nueva-categoria-btn">
                    <?php _e('Añadir Categoría', 'acuarel-arm-cpt'); ?>
                </button>
            </div>

            <div id="categorias-accordion" class="acuarel-arm-accordion">
                <?php foreach ($categorias as $categoria):
                    // Obtener productos de esta categoría
                    $productos = get_posts(array(
                        'post_type' => 'arm-productos',
                        'posts_per_page' => -1,
                        'post_status' => 'publish',
                        'meta_query' => array(
                            array(
                                'key' => '_acuarel_producto_categoria',
                                'value' => $categoria->ID,
                                'compare' => '='
                            )
                        ),
                        'orderby' => 'menu_order',
                        'order' => 'ASC'
                    ));
                ?>
                    <div class="categoria-item" data-categoria-id="<?php echo $categoria->ID; ?>">
                        <h3 class="categoria-header">
                            <span class="ui-sortable-handler" title="<?php _e('Arrastrar para reordenar', 'acuarel-arm-cpt'); ?>"></span>
                            <span class="categoria-title"><?php echo esc_html($categoria->post_title); ?></span>
                            <div class="categoria-actions">
                                <button type="button" class="button button-small editar-categoria-btn"
                                        data-id="<?php echo $categoria->ID; ?>"
                                        data-nombre="<?php echo esc_attr($categoria->post_title); ?>"
                                        data-descripcion="<?php echo esc_attr($categoria->post_content); ?>"
                                        data-precio1-titulo="<?php echo esc_attr(get_post_meta($categoria->ID, '_acuarel_categoria_precio1_titulo', true)); ?>"
                                        data-precio2-titulo="<?php echo esc_attr(get_post_meta($categoria->ID, '_acuarel_categoria_precio2_titulo', true)); ?>"
                                        title="<?php _e('Editar', 'acuarel-arm-cpt'); ?>">✏️</button>
                                <button type="button" class="button button-small eliminar-categoria-btn"
                                        data-id="<?php echo $categoria->ID; ?>"
                                        data-nombre="<?php echo esc_attr($categoria->post_title); ?>"
                                        title="<?php _e('Eliminar', 'acuarel-arm-cpt'); ?>">🗑️</button>
                            </div>

                        </h3>
                        <div class="categoria-content">
                            <div class="productos-section">
                                <div class="productos-controls">
                                    <a href="<?php echo admin_url('post-new.php?post_type=arm-productos&categoria=' . $categoria->ID); ?>" class="button button-secondary">
                                        <span class="button-icon">➕</span><?php _e('Añadir Producto', 'acuarel-arm-cpt'); ?>
                                    </a>
                                </div>

                                <div class="productos-list">
                                    <?php foreach ($productos as $producto):
                                        $precio1 = get_post_meta($producto->ID, '_acuarel_producto_precio1', true);
                                        $precio2 = get_post_meta($producto->ID, '_acuarel_producto_precio2', true);
                                        $alergenos_ids = get_post_meta($producto->ID, '_acuarel_producto_alergenos', true);
                                        if (!is_array($alergenos_ids)) $alergenos_ids = array();
                                    ?>
                                        <div class="producto-item" data-producto-id="<?php echo $producto->ID; ?>">
                                            <div class="producto-header">
                                                <span class="producto-title"><?php echo esc_html($producto->post_title); ?></span>
                                                <div class="producto-prices">
                                                    <?php if ($precio1): ?>
                                                        <span class="precio"><?php echo number_format(floatval($precio1), 2); ?>€</span>
                                                    <?php endif; ?>
                                                    <?php if ($precio2): ?>
                                                        <span class="precio"><?php echo number_format(floatval($precio2), 2); ?>€</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="producto-alergenos">
                                                    <?php foreach ($alergenos_ids as $alergeno_id):
                                                        $alergeno_post = get_post($alergeno_id);
                                                        if ($alergeno_post) {
                                                            $icono = get_post_meta($alergeno_id, '_acuarel_alergeno_icono', true);
                                                            if ($icono) {
                                                                echo '<span class="alergeno-icon" title="' . esc_attr($alergeno_post->post_title) . '">' . $icono . '</span>';
                                                            }
                                                        }
                                                    endforeach; ?>
                                                </div>
                                                <div class="producto-actions">
                                                    <a href="<?php echo get_edit_post_link($producto->ID); ?>" class="button button-small" title="<?php _e('Editar', 'acuarel-arm-cpt'); ?>">✏️</a>
                                                    <a href="<?php echo get_delete_post_link($producto->ID); ?>" class="button button-small" title="<?php _e('Eliminar', 'acuarel-arm-cpt'); ?>" onclick="return confirm('<?php _e('¿Estás seguro?', 'acuarel-arm-cpt'); ?>')">🗑️</a>
                                                </div>
                                            </div>
                                            <?php if ($producto->post_content): ?>
                                                <div class="producto-descripcion">
                                                    <?php echo esc_html($producto->post_content); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Modal para edición de categorías -->
        <div id="categoria-modal" class="acuarel-modal-overlay">
            <div class="acuarel-modal">
                <div class="acuarel-modal-header">
                    <h2 class="acuarel-modal-title"><?php _e('Editar Categoría', 'acuarel-arm-cpt'); ?></h2>
                    <button class="acuarel-modal-close" type="button">&times;</button>
                </div>
                <div class="acuarel-modal-body">
                    <form id="categoria-form">
                        <input type="hidden" id="categoria-id" name="categoria_id" value="">
                        <div class="acuarel-modal-field">
                            <label class="acuarel-modal-label" for="categoria-nombre">
                                <?php _e('Nombre de la Categoría', 'acuarel-arm-cpt'); ?>
                            </label>
                            <input type="text" id="categoria-nombre" name="categoria_nombre" class="acuarel-modal-input" required>
                        </div>
                        <div class="acuarel-modal-field">
                            <label class="acuarel-modal-label" for="categoria-descripcion">
                                <?php _e('Descripción', 'acuarel-arm-cpt'); ?>
                            </label>
                            <textarea id="categoria-descripcion" name="categoria_descripcion" class="acuarel-modal-input acuarel-modal-textarea"></textarea>
                        </div>
                        <div class="acuarel-modal-field">
                            <label class="acuarel-modal-label" for="categoria-precio1-titulo">
                                <?php _e('Título Precio 1', 'acuarel-arm-cpt'); ?>
                            </label>
                            <input type="text" id="categoria-precio1-titulo" name="categoria_precio1_titulo" class="acuarel-modal-input" placeholder="<?php esc_attr_e('Ej: Ración, Grande, etc.', 'acuarel-arm-cpt'); ?>">
                            <p class="description"><?php _e('Dejar vacío si no se usa', 'acuarel-arm-cpt'); ?></p>
                        </div>
                        <div class="acuarel-modal-field">
                            <label class="acuarel-modal-label" for="categoria-precio2-titulo">
                                <?php _e('Título Precio 2', 'acuarel-arm-cpt'); ?>
                            </label>
                            <input type="text" id="categoria-precio2-titulo" name="categoria_precio2_titulo" class="acuarel-modal-input" placeholder="<?php esc_attr_e('Ej: Media, Pequeña, etc.', 'acuarel-arm-cpt'); ?>">
                            <p class="description"><?php _e('Dejar vacío si no se usa', 'acuarel-arm-cpt'); ?></p>
                        </div>
                    </form>
                </div>
                <div class="acuarel-modal-footer">
                    <button type="button" class="acuarel-modal-btn acuarel-modal-btn-secondary" id="modal-cancel">
                        <?php _e('Cancelar', 'acuarel-arm-cpt'); ?>
                    </button>
                    <button type="button" class="acuarel-modal-btn acuarel-modal-btn-primary" id="modal-save">
                        <?php _e('Guardar', 'acuarel-arm-cpt'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
    }

    // Métodos adicionales para filtros y vistas personalizadas
    public function add_categorias_views($views) {
        return $views;
    }

    public function add_productos_views($views) {
        return $views;
    }

    public function add_extra_tablenav($which) {
        global $typenow;
        if ($typenow === 'arm-productos' && $which === 'top') {
            echo '<div class="alignleft actions">';
            echo '<a href="' . admin_url('admin.php?page=acuarel-arm-cpt-integrated') . '" class="button">' . __('Gestión de Menú', 'acuarel-arm-cpt') . '</a>';
            echo '</div>';
        }
    }

    public function modify_productos_query($query) {
        // Implementar filtros por categoría en el admin
    }

    public function add_admin_filters() {
        global $typenow;
        if ($typenow === 'arm-productos') {
            // Filtro por categoría
            $categorias = get_posts(array(
                'post_type' => 'arm-categorias',
                'posts_per_page' => -1,
                'post_status' => 'publish'
            ));

            if (!empty($categorias)) {
                $current_categoria = isset($_GET['categoria_filter']) ? $_GET['categoria_filter'] : '';
                echo '<select name="categoria_filter">';
                echo '<option value="">' . __('Todas las categorías', 'acuarel-arm-cpt') . '</option>';
                foreach ($categorias as $categoria) {
                    printf(
                        '<option value="%s"%s>%s</option>',
                        $categoria->ID,
                        selected($current_categoria, $categoria->ID, false),
                        esc_html($categoria->post_title)
                    );
                }
                echo '</select>';
            }
        }
    }

    /**
     * Manejar peticiones AJAX
     */
    public function handle_ajax() {
        // check_ajax_referer('acuarel_arm_cpt_nonce', 'nonce');
        // Sintaxis: check_ajax_referer($action, $query_arg, $die)
        if ( ! check_ajax_referer( 'acuarel_arm_cpt_nonce', 'nonce', false ) ) {
            wp_send_json_error( array(
                'message' => __('¡Error! Tu sesión ha caducado o el envío no es válido.', 'acuarel-arm-cpt')
            ), 403 );
        }

        $action = sanitize_text_field($_POST['sub_action']);

        switch ($action) {
            case 'save_categoria':
                $this->ajax_save_categoria();
                break;
            case 'delete_categoria':
                $this->delete_categoria();
                break;

            case 'update_categoria_order':
            case 'update_producto_order':
                $this->update_order();
                break;

                
            case 'save_settings':
                $this->save_settings();
                break;

            case 'export_data':
                $this->ajax_export_data();
                break;

            case 'import_data':
                $this->ajax_import_data();
                break;

            case 'reset_data':
                $this->ajax_reset_data();
                break;
            case 'delete_all_data':
                $this->ajax_delete_all_data();
                break;
        }

        wp_die();
    }

    private function save_settings() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No tienes permisos para realizar esta acción.');
        }

        $keep_data = isset($_POST['keep_data_on_uninstall']) ? intval($_POST['keep_data_on_uninstall']) : 0;
        $export_expiration = isset($_POST['export_expiration_time']) ? absint($_POST['export_expiration_time']) : 3600;

        // Debug log
        error_log('Ajax save settings - POST data: ' . print_r($_POST, true));
        error_log('Ajax save settings - keep_data calculated: ' . $keep_data);

        if ($export_expiration < 60) {
            $export_expiration = 60;
        }

        update_option('acuarel_arm_cpt_keep_data_on_uninstall', $keep_data);
        update_option('acuarel_arm_cpt_export_expiration_time', $export_expiration);

        wp_send_json_success(array(
            'message' => 'Configuración guardada correctamente.',
        ));
    }

    private function ajax_export_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No tienes permisos para realizar esta acción.');
        }

        $export_types = isset($_POST['export_types']) ? $_POST['export_types'] : array();

        if (empty($export_types)) {
            wp_send_json_error('Selecciona al menos un tipo de dato para exportar.');
        }

        $export_data = array(
            'plugin' => 'acuarel-arm-cpt',
            'version' => ACUAREL_ARM_CPT_VERSION,
            'export_date' => current_time('Y-m-d H:i:s'),
            'site_url' => get_site_url(),
            'data' => array()
        );

        // Exportar categorías
        if (in_array('categories', $export_types)) {
            $export_data['data']['categories'] = $this->export_categories();
        }

        // Exportar productos
        if (in_array('products', $export_types)) {
            $export_data['data']['products'] = $this->export_products();
        }

        // Exportar alérgenos
        if (in_array('allergens', $export_types)) {
            $export_data['data']['allergens'] = $this->export_allergens();
        }

        // Exportar menú del día
        if (in_array('menu_dia', $export_types)) {
            $export_data['data']['menu_dia'] = get_option('acuarel_arm_cpt_menu_dia', array());
        }

        // Exportar configuraciones
        if (in_array('settings', $export_types)) {
            $export_data['data']['settings'] = array(
                'keep_data_on_uninstall' => get_option('acuarel_arm_cpt_keep_data_on_uninstall', false),
                'export_expiration_time' => get_option('acuarel_arm_cpt_export_expiration_time', 3600)
            );
        }

        // Crear archivo temporal
        $filename = 'acuarel-arm-cpt-export-' . date('Y-m-d-H-i-s') . '.json';
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['basedir'] . '/acuarel-exports/';

        // Crear directorio si no existe
        if (!file_exists($file_path)) {
            wp_mkdir_p($file_path);
        }

        $full_path = $file_path . $filename;

        // Escribir datos JSON
        $json_data = wp_json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($full_path, $json_data);

        // Programar eliminación del archivo
        $expiration = get_option('acuarel_arm_cpt_export_expiration_time', 3600);
        wp_schedule_single_event(time() + $expiration, 'acuarel_arm_cpt_delete_export_file', array($full_path));

        // URL de descarga
        $download_url = $upload_dir['baseurl'] . '/acuarel-exports/' . $filename;

        wp_send_json_success(array(
            'message' => 'Datos exportados correctamente.',
            'download_url' => $download_url,
            'filename' => $filename,
            'file_size' => size_format(filesize($full_path))
        ));
    }

    private function ajax_import_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No tienes permisos para realizar esta acción.');
        }

        if (empty($_FILES['import_file'])) {
            wp_send_json_error('No se ha seleccionado ningún archivo.');
        }

        $file = $_FILES['import_file'];
        $import_types = isset($_POST['import_types']) ? $_POST['import_types'] : array();
        $import_mode = isset($_POST['import_mode']) ? $_POST['import_mode'] : 'merge';

        if (empty($import_types)) {
            wp_send_json_error('Selecciona al menos un tipo de dato para importar.');
        }

        // Validar archivo
        if ($file['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error('Error al subir el archivo.');
        }

        if ($file['type'] !== 'application/json') {
            wp_send_json_error('El archivo debe ser de tipo JSON.');
        }

        // Leer y validar JSON
        $json_content = file_get_contents($file['tmp_name']);
        $import_data = json_decode($json_content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error('El archivo JSON no es válido.');
        }

        if (!isset($import_data['plugin']) || $import_data['plugin'] !== 'acuarel-arm-cpt') {
            wp_send_json_error('El archivo no pertenece a este plugin.');
        }

        if (!isset($import_data['data'])) {
            wp_send_json_error('El archivo no contiene datos válidos.');
        }

        $results = array();

        // Eliminar datos existentes si es modo "replace"
        if ($import_mode === 'replace') {
            $this->delete_all_cpt_data();
            $results[] = 'Datos existentes eliminados.';
        }

        // Importar categorías
        if (in_array('categories', $import_types) && isset($import_data['data']['categories'])) {
            $count = $this->import_categories($import_data['data']['categories']);
            $results[] = "Importadas {$count} categorías.";
        }

        // Importar alérgenos (antes que productos para las relaciones)
        if (in_array('allergens', $import_types) && isset($import_data['data']['allergens'])) {
            $count = $this->import_allergens($import_data['data']['allergens']);
            $results[] = "Importados {$count} alérgenos.";
        }

        // Importar productos
        if (in_array('products', $import_types) && isset($import_data['data']['products'])) {
            $count = $this->import_products($import_data['data']['products']);
            $results[] = "Importados {$count} productos.";
        }

        // Importar menú del día
        if (in_array('menu_dia', $import_types) && isset($import_data['data']['menu_dia'])) {
            update_option('acuarel_arm_cpt_menu_dia', $import_data['data']['menu_dia']);
            $results[] = 'Menú del día importado.';
        }

        // Importar configuraciones
        if (in_array('settings', $import_types) && isset($import_data['data']['settings'])) {
            foreach ($import_data['data']['settings'] as $key => $value) {
                update_option('acuarel_arm_cpt_' . $key, $value);
            }
            $results[] = 'Configuraciones importadas.';
        }

        wp_send_json_success(array(
            'message' => 'Importación completada correctamente.',
            'results' => $results
        ));
    }

    private function ajax_reset_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No tienes permisos para realizar esta acción.');
        }

        // Eliminar todos los CPTs y recrear datos de ejemplo
        $this->delete_all_cpt_data();

        // Recrear datos de ejemplo
        $main_plugin = AcuarelARM_CPT_Main::getInstance();
        $main_plugin->create_sample_data();

        wp_send_json_success('Datos restablecidos correctamente.');
    }

    private function ajax_delete_all_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No tienes permisos para realizar esta acción.');
        }

        $this->delete_all_cpt_data();
        wp_send_json_success('Todos los datos han sido eliminados correctamente.');
    }

    private function delete_all_cpt_data() {
        $post_types = array('arm-categorias', 'arm-productos', 'arm-alergenos');

        foreach ($post_types as $post_type) {
            $posts = get_posts(array(
                'post_type' => $post_type,
                'posts_per_page' => -1,
                'post_status' => 'any'
            ));

            foreach ($posts as $post) {
                wp_delete_post($post->ID, true);
            }
        }

        // Limpiar opciones
        delete_option('acuarel_arm_cpt_menu_dia');
    }

    // ordenar categorias ou productos (esto sempre que de momento, o 1 producto so pode estar nunha cateoría)
    public function update_order() {
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No tienes permisos.');
        }

        $orders = $_POST['orders'];
        $post_type = sanitize_text_field($_POST['post_type']);

        if (!in_array($post_type, array('arm-categorias', 'arm-productos'))) {
            wp_send_json_error('Tipo de post no válido.');
        }

        foreach ($orders as $post_id => $order) {
            wp_update_post(array(
                'ID' => intval($post_id),
                'menu_order' => intval($order)
            ));
        }

        wp_send_json_success('Orden actualizado correctamente.');
    }

    /**
     * Exportar categorías
     */
    private function export_categories() {
        $categories = get_posts(array(
            'post_type' => 'arm-categorias',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ));

        $export_categories = array();
        foreach ($categories as $category) {
            $export_categories[] = array(
                'title' => $category->post_title,
                'content' => $category->post_content,
                'slug' => $category->post_name,
                'status' => $category->post_status,
                'menu_order' => $category->menu_order,
                'date' => $category->post_date
            );
        }

        return $export_categories;
    }

    /**
     * Exportar productos
     */
    private function export_products() {
        $products = get_posts(array(
            'post_type' => 'arm-productos',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ));

        $export_products = array();
        foreach ($products as $product) {
            $categoria_id = get_post_meta($product->ID, '_acuarel_producto_categoria', true);
            $categoria_slug = '';

            if ($categoria_id) {
                $categoria_post = get_post($categoria_id);
                if ($categoria_post) {
                    $categoria_slug = $categoria_post->post_name;
                }
            }

            $alergenos_ids = get_post_meta($product->ID, '_acuarel_producto_alergenos', true);
            $alergenos_slugs = array();

            if (is_array($alergenos_ids)) {
                foreach ($alergenos_ids as $alergeno_id) {
                    $alergeno_post = get_post($alergeno_id);
                    if ($alergeno_post) {
                        $alergenos_slugs[] = $alergeno_post->post_name;
                    }
                }
            }

            $export_products[] = array(
                'title' => $product->post_title,
                'content' => $product->post_content,
                'slug' => $product->post_name,
                'status' => $product->post_status,
                'menu_order' => $product->menu_order,
                'date' => $product->post_date,
                'categoria_slug' => $categoria_slug,
                'precio1' => get_post_meta($product->ID, '_acuarel_producto_precio1', true),
                'precio2' => get_post_meta($product->ID, '_acuarel_producto_precio2', true),
                'alergenos_slugs' => $alergenos_slugs
            );
        }

        return $export_products;
    }

    /**
     * Exportar alérgenos
     */
    private function export_allergens() {
        $allergens = get_posts(array(
            'post_type' => 'arm-alergenos',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ));

        $export_allergens = array();
        foreach ($allergens as $allergen) {
            $export_allergens[] = array(
                'title' => $allergen->post_title,
                'content' => $allergen->post_content,
                'slug' => $allergen->post_name,
                'status' => $allergen->post_status,
                'date' => $allergen->post_date,
                'icono' => get_post_meta($allergen->ID, '_acuarel_alergeno_icono', true)
            );
        }

        return $export_allergens;
    }

    /**
     * Importar categorías
     */
    private function import_categories($categories_data) {
        $imported_count = 0;

        foreach ($categories_data as $category_data) {
            $post_data = array(
                'post_type' => 'arm-categorias',
                'post_title' => sanitize_text_field($category_data['title']),
                'post_content' => wp_kses_post($category_data['content']),
                'post_name' => sanitize_title($category_data['slug']),
                'post_status' => 'publish',
                'menu_order' => isset($category_data['menu_order']) ? intval($category_data['menu_order']) : 0
            );

            $post_id = wp_insert_post($post_data);

            if ($post_id && !is_wp_error($post_id)) {
                $imported_count++;
            }
        }

        return $imported_count;
    }

    /**
     * Importar alérgenos
     */
    private function import_allergens($allergens_data) {
        $imported_count = 0;

        foreach ($allergens_data as $allergen_data) {
            $post_data = array(
                'post_type' => 'arm-alergenos',
                'post_title' => sanitize_text_field($allergen_data['title']),
                'post_content' => wp_kses_post($allergen_data['content']),
                'post_name' => sanitize_title($allergen_data['slug']),
                'post_status' => 'publish'
            );

            $post_id = wp_insert_post($post_data);

            if ($post_id && !is_wp_error($post_id)) {
                // Añadir meta del icono
                if (isset($allergen_data['icono'])) {
                    update_post_meta($post_id, '_acuarel_alergeno_icono', sanitize_text_field($allergen_data['icono']));
                }

                $imported_count++;
            }
        }

        return $imported_count;
    }

    /**
     * Importar productos
     */
    private function import_products($products_data) {
        $imported_count = 0;

        foreach ($products_data as $product_data) {
            $post_data = array(
                'post_type' => 'arm-productos',
                'post_title' => sanitize_text_field($product_data['title']),
                'post_content' => wp_kses_post($product_data['content']),
                'post_name' => sanitize_title($product_data['slug']),
                'post_status' => 'publish',
                'menu_order' => isset($product_data['menu_order']) ? intval($product_data['menu_order']) : 0
            );

            $post_id = wp_insert_post($post_data);

            if ($post_id && !is_wp_error($post_id)) {
                // Añadir precios
                if (isset($product_data['precio1'])) {
                    update_post_meta($post_id, '_acuarel_producto_precio1', sanitize_text_field($product_data['precio1']));
                }
                if (isset($product_data['precio2'])) {
                    update_post_meta($post_id, '_acuarel_producto_precio2', sanitize_text_field($product_data['precio2']));
                }

                // Buscar categoría por slug
                if (!empty($product_data['categoria_slug'])) {
                    $categoria = get_page_by_path($product_data['categoria_slug'], OBJECT, 'arm-categorias');
                    if ($categoria) {
                        update_post_meta($post_id, '_acuarel_producto_categoria', $categoria->ID);
                    }
                }

                // Buscar alérgenos por slugs
                if (isset($product_data['alergenos_slugs']) && is_array($product_data['alergenos_slugs'])) {
                    $alergenos_ids = array();

                    foreach ($product_data['alergenos_slugs'] as $alergeno_slug) {
                        $alergeno = get_page_by_path($alergeno_slug, OBJECT, 'arm-alergenos');
                        if ($alergeno) {
                            $alergenos_ids[] = $alergeno->ID;
                        }
                    }

                    if (!empty($alergenos_ids)) {
                        update_post_meta($post_id, '_acuarel_producto_alergenos', $alergenos_ids);
                    }
                }

                $imported_count++;
            }
        }

        return $imported_count;
    }

    /**
     * Eliminar archivo de exportación temporal
     */
    public function delete_export_file($file_path) {
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    /**
     * AJAX: Guardar categoría (crear/editar)
     */
    public function ajax_save_categoria() {


        // Verificar permisos
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => __('No tienes permisos para realizar esta acción', 'acuarel-arm-cpt')));
            return;
        }

        // Obtener datos
        $categoria_id = intval($_POST['categoria_id']);
        $categoria_nombre = sanitize_text_field($_POST['categoria_nombre']);
        $categoria_descripcion = sanitize_textarea_field($_POST['categoria_descripcion']);
        $precio1_titulo = isset($_POST['categoria_precio1_titulo']) ? sanitize_text_field($_POST['categoria_precio1_titulo']) : '';
        $precio2_titulo = isset($_POST['categoria_precio2_titulo']) ? sanitize_text_field($_POST['categoria_precio2_titulo']) : '';

        // Validar datos requeridos
        if (empty($categoria_nombre)) {
            wp_send_json_error(array('message' => __('El nombre de la categoría es obligatorio', 'acuarel-arm-cpt')));
            return;
        }

        // Preparar datos del post
        $post_data = array(
            'post_title' => $categoria_nombre,
            'post_content' => $categoria_descripcion,
            'post_status' => 'publish',
            'post_type' => 'arm-categorias'
        );

        if ($categoria_id > 0) {
            // Editar categoría existente
            $post_data['ID'] = $categoria_id;
            $result = wp_update_post($post_data);
            $action_text = __('actualizada', 'acuarel-arm-cpt');
        } else {
            // Crear nueva categoría
            $result = wp_insert_post($post_data);
            $action_text = __('creada', 'acuarel-arm-cpt');
        }

        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
            return;
        }

        if ($result) {
            // Guardar meta campos
            update_post_meta($result, '_acuarel_categoria_precio1_titulo', $precio1_titulo);
            update_post_meta($result, '_acuarel_categoria_precio2_titulo', $precio2_titulo);

            wp_send_json_success(array(
                'message' => sprintf(__('Categoría %s correctamente', 'acuarel-arm-cpt'), $action_text),
                'categoria_id' => $result
            ));
        } else {
            wp_send_json_error(array('message' => __('Error al guardar la categoría', 'acuarel-arm-cpt')));
        }
    }

    /**
     * AJAX: Eliminar categoría
     */
    public function delete_categoria() {
        
        // Verificar permisos
        if (!current_user_can('delete_posts')) {
            wp_send_json_error(array('message' => __('No tienes permisos para realizar esta acción', 'acuarel-arm-cpt')));
            return;
        }

        // Obtener ID de categoría
        $categoria_id = intval($_POST['categoria_id']);

        if ($categoria_id <= 0) {
            wp_send_json_error(array('message' => __('ID de categoría inválido', 'acuarel-arm-cpt')));
            return;
        }

        // Verificar si la categoría tiene productos asociados
        $productos = get_posts(array(
            'post_type' => 'arm-productos',
            'posts_per_page' => 1,
            'post_status' => 'any',
            'meta_query' => array(
                array(
                    'key' => '_acuarel_producto_categoria',
                    'value' => $categoria_id,
                    'compare' => '='
                )
            )
        ));

        if (!empty($productos)) {
            wp_send_json_error(array('message' => __('No se puede eliminar la categoría porque tiene productos asociados', 'acuarel-arm-cpt')));
            return;
        }

        // Eliminar categoría
        $result = wp_delete_post($categoria_id, true);

        if ($result) {
            wp_send_json_success(array('message' => __('Categoría eliminada correctamente', 'acuarel-arm-cpt')));
        } else {
            wp_send_json_error(array('message' => __('Error al eliminar la categoría', 'acuarel-arm-cpt')));
        }
    }
}