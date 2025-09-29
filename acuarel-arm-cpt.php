<?php
/*
Plugin Name: AMR Acuarel Menu CPT para Restaurante
Plugin URI: https://acuarel.es
Description: Plugin completo para gestión de menús de restaurante usando Custom Post Types con soporte Polylang
Version: 1.0.0
Author: Acuarel
Author URI: https://acuarel.es
Text Domain: acuarel-arm-cpt
Domain Path: /languages
License: GPL v2 or later
*/

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes del plugin
define('ACUAREL_ARM_CPT_VERSION', '1.0.0');
define('ACUAREL_ARM_CPT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ACUAREL_ARM_CPT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ACUAREL_ARM_CPT_PLUGIN_FILE', __FILE__);

// Autoload de clases
spl_autoload_register(function ($class) {
    if (strpos($class, 'AcuarelARM_CPT_') === 0) {
        $class_file = str_replace('AcuarelARM_CPT_', '', $class);
        $file = ACUAREL_ARM_CPT_PLUGIN_DIR . 'classes/' . $class_file . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Clase principal del plugin
class AcuarelARM_CPT_Main {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('plugins_loaded', array($this, 'init'));

        // Hook de activación para crear datos de ejemplo
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    public function init() {
        // Cargar traducciones
        load_plugin_textdomain('acuarel-arm-cpt', false, dirname(plugin_basename(__FILE__)) . '/languages');

        // Verificar si Polylang está activo (opcional)
        $this->check_polylang_compatibility();

                // Incluir clases principales
        $this->includes();

        // Inicializar componentes
        AcuarelARM_CPT_PostTypes::get_instance();
        AcuarelARM_CPT_Admin::get_instance();
        AcuarelARM_CPT_Shortcodes::get_instance();

        // Hook para actualizar versión si es necesario
        add_action('init', array($this, 'check_version'));
    }

    /**
     * Verificar compatibilidad con Polylang
     */
    public function check_polylang_compatibility() {
        if (function_exists('pll_languages_list')) {
            // Polylang está activo
            add_action('admin_notices', array($this, 'polylang_active_notice'));
        } else {
            // Polylang no está activo, mostrar aviso
            add_action('admin_notices', array($this, 'polylang_missing_notice'));
        }
    }

    /**
     * Aviso de que Polylang está activo
     */
    public function polylang_active_notice() {
        if (current_user_can('manage_options')) {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo '<strong>' . __('AMR Acuarel Menu CPT:', 'acuarel-arm-cpt') . '</strong> ';
            echo __('Integración con Polylang detectada y activada.', 'acuarel-arm-cpt');
            echo '</p></div>';
        }
    }

    /**
     * Aviso de que Polylang no está activo
     */
    public function polylang_missing_notice() {
        if (current_user_can('manage_options')) {
            echo '<div class="notice notice-warning"><p>';
            echo '<strong>' . __('AMR Acuarel Menu CPT:', 'acuarel-arm-cpt') . '</strong> ';
            echo __('Se recomienda instalar y activar Polylang para funcionalidad multiidioma completa.', 'acuarel-arm-cpt');
            echo '</p></div>';
        }
    }

    public function check_version() {
        $installed_version = get_option('acuarel_arm_cpt_version', '0');
        if (version_compare($installed_version, ACUAREL_ARM_CPT_VERSION, '<')) {
            $this->upgrade_plugin();
            update_option('acuarel_arm_cpt_version', ACUAREL_ARM_CPT_VERSION);
        }
    }

    /**
     * Actualizar plugin
     */
    public function upgrade_plugin() {
        // Flush rewrite rules para registrar CPTs
        flush_rewrite_rules();

        // Crear datos de ejemplo si es la primera instalación
        $installed_version = get_option('acuarel_arm_cpt_version', '0');
        if ($installed_version === '0') {
            $this->create_sample_data();
        }
    }

    public function activate() {
        // Inicializar CPTs inmediatamente
        AcuarelARM_CPT_PostTypes::get_instance();

        // Flush rewrite rules
        flush_rewrite_rules();

        // Crear datos de ejemplo
        $this->create_sample_data();

        // Guardar versión
        update_option('acuarel_arm_cpt_version', ACUAREL_ARM_CPT_VERSION);
    }

    public function deactivate() {
        // Limpiar caché, tareas programadas, etc.
        wp_clear_scheduled_hook('acuarel_arm_cpt_daily_cleanup');

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Crear datos de ejemplo
     */
    public function create_sample_data() {
        // Solo crear si no hay datos existentes
        $existing_categories = get_posts(array(
            'post_type' => 'arm-categorias',
            'posts_per_page' => 1,
            'post_status' => 'any'
        ));

        if (!empty($existing_categories)) {
            return; // Ya hay datos
        }

        // Crear alérgenos de ejemplo (14 principales según normativa UE)
        $alergenos_data = array(
            array('nombre' => 'Cereales con gluten', 'descripcion' => 'Trigo, centeno, cebada, avena, espelta, kamut', 'icono' => '🌾'),
            array('nombre' => 'Crustáceos', 'descripcion' => 'Gambas, langostinos, cangrejos, langostas', 'icono' => '🦐'),
            array('nombre' => 'Huevos', 'descripcion' => 'Huevos y productos que los contengan', 'icono' => '🥚'),
            array('nombre' => 'Pescado', 'descripcion' => 'Pescado y productos a base de pescado', 'icono' => '🐟'),
            array('nombre' => 'Cacahuetes', 'descripcion' => 'Cacahuetes y productos a base de cacahuete', 'icono' => '🥜'),
            array('nombre' => 'Soja', 'descripcion' => 'Habas de soja y productos a base de soja', 'icono' => '🫘'),
            array('nombre' => 'Leche', 'descripcion' => 'Leche y sus derivados (lactosa incluida)', 'icono' => '🥛'),
            array('nombre' => 'Frutos de cáscara', 'descripcion' => 'Almendras, avellanas, nueces, anacardos, etc.', 'icono' => '🌰'),
            array('nombre' => 'Apio', 'descripcion' => 'Apio y productos derivados', 'icono' => '🥬'),
            array('nombre' => 'Mostaza', 'descripcion' => 'Mostaza y productos derivados', 'icono' => '🌭'),
            array('nombre' => 'Granos de sésamo', 'descripcion' => 'Sésamo y productos a base de sésamo', 'icono' => '🪙'),
            array('nombre' => 'Dióxido de azufre y sulfitos', 'descripcion' => 'Concentración superior a 10 mg/kg o 10 mg/L', 'icono' => '⚗️'),
            array('nombre' => 'Altramuces', 'descripcion' => 'Altramuces y productos a base de altramuces', 'icono' => '🌸'),
            array('nombre' => 'Moluscos', 'descripcion' => 'Caracoles, almejas, mejillones, ostras, etc.', 'icono' => '🐚')
        );

        $alergenos_ids = array();
        foreach ($alergenos_data as $alergeno) {
            $post_id = wp_insert_post(array(
                'post_title' => $alergeno['nombre'],
                'post_type' => 'arm-alergenos',
                'post_status' => 'publish',
                'post_content' => $alergeno['descripcion']
            ));

            if ($post_id) {
                update_post_meta($post_id, '_acuarel_alergeno_icono', $alergeno['icono']);
                $alergenos_ids[$alergeno['nombre']] = $post_id;
            }
        }

        // Crear categorías de ejemplo
        $categorias_data = array(
            array('categoria' => 'Entrantes', 'precio1_titulo' => 'Ración', 'precio2_titulo' => 'Media'),
            array('categoria' => 'Primeros Platos', 'precio1_titulo' => '', 'precio2_titulo' => ''),
            array('categoria' => 'Segundos Platos', 'precio1_titulo' => '', 'precio2_titulo' => ''),
            array('categoria' => 'Postres', 'precio1_titulo' => '', 'precio2_titulo' => ''),
            array('categoria' => 'Bebidas', 'precio1_titulo' => '', 'precio2_titulo' => '')
        );

        $categorias_ids = array();
        foreach ($categorias_data as $index => $categoria) {
            $post_id = wp_insert_post(array(
                'post_title' => $categoria['categoria'],
                'post_type' => 'arm-categorias',
                'post_status' => 'publish',
                'menu_order' => $index + 1
            ));

            if ($post_id) {
                update_post_meta($post_id, '_acuarel_categoria_precio1_titulo', $categoria['precio1_titulo']);
                update_post_meta($post_id, '_acuarel_categoria_precio2_titulo', $categoria['precio2_titulo']);
                $categorias_ids[$categoria['categoria']] = $post_id;
            }
        }

        // Crear algunos productos de ejemplo para la categoría "Entrantes"
        if (isset($categorias_ids['Entrantes'])) {
            $productos_ejemplo = array(
                array(
                    'nombre' => 'Croquetas de jamón ibérico',
                    'descripcion' => 'Deliciosas croquetas caseras de jamón ibérico con bechamel cremosa',
                    'precio1' => 8.50,
                    'precio2' => 5.50,
                    'alergenos' => array('Cereales con gluten', 'Leche', 'Huevos')
                ),
                array(
                    'nombre' => 'Ensalada de la casa',
                    'descripcion' => 'Lechuga, tomate, cebolla, aceitunas y vinagreta especial',
                    'precio1' => 6.00,
                    'precio2' => '',
                    'alergenos' => array()
                )
            );

            foreach ($productos_ejemplo as $index => $producto) {
                $post_id = wp_insert_post(array(
                    'post_title' => $producto['nombre'],
                    'post_type' => 'arm-productos',
                    'post_status' => 'publish',
                    'post_content' => $producto['descripcion'],
                    'menu_order' => $index + 1
                ));

                if ($post_id) {
                    // Asignar a la categoría
                    update_post_meta($post_id, '_acuarel_producto_categoria', $categorias_ids['Entrantes']);

                    // Precios
                    if ($producto['precio1']) {
                        update_post_meta($post_id, '_acuarel_producto_precio1', $producto['precio1']);
                    }
                    if ($producto['precio2']) {
                        update_post_meta($post_id, '_acuarel_producto_precio2', $producto['precio2']);
                    }

                    // Alérgenos
                    $alergenos_producto = array();
                    foreach ($producto['alergenos'] as $alergeno_nombre) {
                        if (isset($alergenos_ids[$alergeno_nombre])) {
                            $alergenos_producto[] = $alergenos_ids[$alergeno_nombre];
                        }
                    }
                    if (!empty($alergenos_producto)) {
                        update_post_meta($post_id, '_acuarel_producto_alergenos', $alergenos_producto);
                    }
                }
            }
        }

        // Configurar menú del día de ejemplo
        update_option('acuarel_arm_cpt_menu_dia', array(
            'primeros' => "Lentejas estofadas\nCrema de calabaza\nArroz con verduras",
            'segundos' => "Merluza a la plancha\nPollo al limón\nTortilla española",
            'precio' => '12.50€',
            'observaciones' => 'Incluye pan, postre y bebida'
        ));
    }

    /**
     * Incluir archivos necesarios
     */
    private function includes() {
        require_once ACUAREL_ARM_CPT_PLUGIN_DIR . 'classes/PostTypes.php';
        require_once ACUAREL_ARM_CPT_PLUGIN_DIR . 'classes/Admin.php';
        require_once ACUAREL_ARM_CPT_PLUGIN_DIR . 'classes/Shortcodes.php';

        // Incluir pruebas en desarrollo
        if (defined('WP_DEBUG') && WP_DEBUG) {
            require_once ACUAREL_ARM_CPT_PLUGIN_DIR . 'tests.php';
        }
    }
}

// Inicializar el plugin
AcuarelARM_CPT_Main::get_instance();

// Hook para añadir enlace de configuración en la página de plugins
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function($links) {
    $settings_link = '<a href="edit.php?post_type=arm-categorias">' . __('Gestionar', 'acuarel-arm-cpt') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
});