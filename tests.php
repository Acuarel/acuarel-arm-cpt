<?php
/**
 * Pruebas básicas para Acuarel ARM CPT
 *
 * Este archivo contiene pruebas básicas para verificar el funcionamiento
 * del plugin. Se puede ejecutar desde el admin de WordPress.
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Solo ejecutar si estamos en admin y el usuario tiene permisos
if (!is_admin() || !current_user_can('manage_options')) {
    return;
}

class AcuarelARM_CPT_Tests {

    public static function run_basic_tests() {
        $results = array();

        // Test 1: Verificar que las clases principales existen
        $results['classes'] = array(
            'AcuarelARM_CPT_Main' => class_exists('AcuarelARM_CPT_Main'),
            'AcuarelARM_CPT_PostTypes' => class_exists('AcuarelARM_CPT_PostTypes'),
            'AcuarelARM_CPT_Admin' => class_exists('AcuarelARM_CPT_Admin'),
            'AcuarelARM_CPT_Shortcodes' => class_exists('AcuarelARM_CPT_Shortcodes')
        );

        // Test 2: Verificar que los CPT están registrados
        $results['post_types'] = array(
            'arm-categorias' => post_type_exists('arm-categorias'),
            'arm-productos' => post_type_exists('arm-productos'),
            'arm-alergenos' => post_type_exists('arm-alergenos')
        );

        // Test 3: Verificar que los shortcodes están registrados
        global $shortcode_tags;
        $results['shortcodes'] = array(
            'acuarel_menu' => isset($shortcode_tags['acuarel_menu']),
            'acuarel_menu_dia' => isset($shortcode_tags['acuarel_menu_dia']),
            'acuarel_categorias' => isset($shortcode_tags['acuarel_categorias']),
            'acuarel_productos' => isset($shortcode_tags['acuarel_productos'])
        );

        // Test 4: Verificar datos de ejemplo
        $results['sample_data'] = array(
            'categories_count' => wp_count_posts('arm-categorias')->publish ?? 0,
            'products_count' => wp_count_posts('arm-productos')->publish ?? 0,
            'allergens_count' => wp_count_posts('arm-alergenos')->publish ?? 0,
            'menu_dia_configured' => !empty(get_option('acuarel_arm_cpt_menu_dia'))
        );

        // Test 5: Verificar archivos de assets
        $plugin_dir = ACUAREL_ARM_CPT_PLUGIN_DIR;
        $results['assets'] = array(
            'admin_css' => file_exists($plugin_dir . 'assets/css/admin.css'),
            'frontend_css' => file_exists($plugin_dir . 'assets/css/frontend.css'),
            'admin_js' => file_exists($plugin_dir . 'assets/js/admin.js'),
            'frontend_js' => file_exists($plugin_dir . 'assets/js/frontend.js'),
            'touch_punch' => file_exists($plugin_dir . 'assets/js/touch-punch.js')
        );

        // Test 6: Verificar Polylang
        $results['polylang'] = array(
            'active' => function_exists('pll_languages_list'),
            'version' => defined('POLYLANG_VERSION') ? POLYLANG_VERSION : 'N/A'
        );

        return $results;
    }

    public static function display_test_results() {
        if (!isset($_GET['acuarel_run_tests'])) {
            return;
        }

        $results = self::run_basic_tests();

        echo '<div class="wrap">';
        echo '<h1>Acuarel ARM CPT - Resultados de Pruebas</h1>';

        foreach ($results as $test_category => $tests) {
            echo '<h2>' . ucfirst(str_replace('_', ' ', $test_category)) . '</h2>';
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr><th>Prueba</th><th>Estado</th></tr></thead>';
            echo '<tbody>';

            foreach ($tests as $test_name => $result) {
                $status = $result ? '✅ Correcto' : '❌ Error';
                $class = $result ? 'success' : 'error';

                echo '<tr>';
                echo '<td>' . esc_html($test_name) . '</td>';
                echo '<td><span class="' . $class . '">' . $status . '</span></td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
            echo '<br>';
        }

        // Resumen general
        $total_tests = 0;
        $passed_tests = 0;

        foreach ($results as $category => $tests) {
            foreach ($tests as $test => $result) {
                $total_tests++;
                if ($result) $passed_tests++;
            }
        }

        $percentage = $total_tests > 0 ? round(($passed_tests / $total_tests) * 100, 1) : 0;

        echo '<div class="notice ' . ($percentage == 100 ? 'notice-success' : 'notice-warning') . '">';
        echo '<p><strong>Resumen:</strong> ' . $passed_tests . '/' . $total_tests . ' pruebas pasaron (' . $percentage . '%)</p>';

        if ($percentage == 100) {
            echo '<p>🎉 ¡Todas las pruebas han pasado! El plugin está funcionando correctamente.</p>';
        } else {
            echo '<p>⚠️ Algunas pruebas fallaron. Revisa la configuración del plugin.</p>';
        }

        echo '</div>';

        // Información adicional del sistema
        echo '<h2>Información del Sistema</h2>';
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<tbody>';
        echo '<tr><td><strong>WordPress Version</strong></td><td>' . get_bloginfo('version') . '</td></tr>';
        echo '<tr><td><strong>PHP Version</strong></td><td>' . PHP_VERSION . '</td></tr>';
        echo '<tr><td><strong>Plugin Version</strong></td><td>' . ACUAREL_ARM_CPT_VERSION . '</td></tr>';
        echo '<tr><td><strong>Active Theme</strong></td><td>' . wp_get_theme()->get('Name') . ' v' . wp_get_theme()->get('Version') . '</td></tr>';
        echo '<tr><td><strong>Debug Mode</strong></td><td>' . (WP_DEBUG ? 'Enabled' : 'Disabled') . '</td></tr>';
        echo '</tbody>';
        echo '</table>';

        echo '</div>';
    }
}

// Mostrar enlace de pruebas en el menú de admin
add_action('admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=arm-categorias',
        'Pruebas del Sistema',
        'Pruebas',
        'manage_options',
        'acuarel-arm-cpt-tests',
        function() {
            if (isset($_GET['acuarel_run_tests'])) {
                AcuarelARM_CPT_Tests::display_test_results();
            } else {
                echo '<div class="wrap">';
                echo '<h1>Acuarel ARM CPT - Pruebas del Sistema</h1>';
                echo '<p>Ejecuta las pruebas básicas para verificar que el plugin funciona correctamente.</p>';
                echo '<a href="' . admin_url('edit.php?post_type=arm-categorias&page=acuarel-arm-cpt-tests&acuarel_run_tests=1') . '" class="button button-primary">Ejecutar Pruebas</a>';
                echo '</div>';
            }
        }
    );
});

// Añadir estilos para los resultados
add_action('admin_head', function() {
    if (isset($_GET['page']) && $_GET['page'] === 'acuarel-arm-cpt-tests') {
        echo '<style>
            .success { color: #00a32a; font-weight: bold; }
            .error { color: #d63638; font-weight: bold; }
            .wp-list-table th, .wp-list-table td { padding: 8px 10px; }
        </style>';
    }
});