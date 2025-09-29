# Acuarel ARM CPT - Plugin de Menú de Restaurante con Custom Post Types

## Descripción

Acuarel ARM CPT es una versión mejorada del plugin original Acuarel ARM que utiliza Custom Post Types de WordPress en lugar de tablas personalizadas de base de datos. Esta arquitectura proporciona mejor integración con WordPress, soporte nativo para Polylang y mayor compatibilidad con temas y otros plugins.

## Características Principales

### 🏗️ Arquitectura Moderna
- **Custom Post Types**: Utiliza CPTs para categorías, productos y alérgenos
- **Meta Fields**: Almacena relaciones y datos adicionales en postmeta
- **Polylang Integration**: Soporte completo para sitios multiidioma
- **WordPress Standards**: Sigue las mejores prácticas de desarrollo de WordPress

### 🎯 Funcionalidades
- **Gestión de Categorías**: Organiza tu menú por categorías personalizables
- **Productos con Precios**: Hasta 2 precios por producto (ej: ración/tapa)
- **Sistema de Alérgenos**: 14 alérgenos estándar de la UE con iconos personalizables
- **Menú del Día**: Gestión independiente del menú diario
- **Drag & Drop**: Reordenación intuitiva de categorías y productos
- **Exportación/Importación**: Respaldo completo en formato JSON

### 🎨 Interfaz de Usuario
- **Vista Integrada**: Gestión tipo accordion similar al plugin original
- **Responsive Design**: Optimizado para dispositivos móviles y táctiles
- **AJAX**: Interacciones fluidas sin recargas de página
- **Accesibilidad**: Cumple estándares de accesibilidad web

### 🌐 Frontend Flexible
- **Múltiples Shortcodes**: `[acuarel_menu]`, `[acuarel_menu_dia]`, `[acuarel_categorias]`, `[acuarel_productos]`
- **Estilos Variados**: Accordion, grid, lista, minimalista
- **Filtros Interactivos**: Por alérgenos, precios y búsqueda en vivo
- **Animaciones**: Transiciones suaves y efectos visuales

## Instalación

1. Sube la carpeta `acuarel-arm-cpt` al directorio `/wp-content/plugins/`
2. Activa el plugin desde el panel de administración de WordPress
3. Ve a "Categorías" en el menú de administración para empezar

## Uso Básico

### Administración

#### Crear Categorías
1. Ve a **Categorías > Añadir nueva**
2. Introduce el nombre y descripción opcional
3. Usa drag & drop para reordenar en la vista integrada

#### Añadir Productos
1. Ve a **Productos > Añadir nuevo**
2. Selecciona la categoría correspondiente
3. Añade hasta 2 precios diferentes
4. Marca los alérgenos aplicables

#### Gestionar Alérgenos
1. Ve a **Alérgenos**
2. Personaliza los iconos y descripciones
3. Los 14 alérgenos estándar se crean automáticamente

#### Menú del Día
1. Ve a **Categorías > Menú del Día**
2. Introduce primeros y segundos platos (uno por línea)
3. Establece precio y observaciones

### Frontend - Shortcodes

#### Menú Completo
```shortcode
[acuarel_menu estilo="accordion" mostrar_precios="true" mostrar_alergenos="true"]
```

**Parámetros:**
- `categoria`: ID o slug de categoría específica
- `estilo`: `accordion`, `lista`, `grid`
- `columnas`: Número de columnas para estilo grid (1-4)
- `mostrar_precios`: `true`/`false`
- `mostrar_descripcion`: `true`/`false`
- `mostrar_alergenos`: `true`/`false`
- `orden`: `menu_order`, `title`, `date`

#### Menú del Día
```shortcode
[acuarel_menu_dia estilo="clasico" titulo="Menú del Día"]
```

**Parámetros:**
- `estilo`: `clasico`, `moderno`, `minimalista`
- `mostrar_titulo`: `true`/`false`
- `titulo`: Texto personalizado del título

#### Solo Categorías
```shortcode
[acuarel_categorias estilo="grid" columnas="3" mostrar_contador="true"]
```

#### Productos de Categoría Específica
```shortcode
[acuarel_productos categoria="entrantes" estilo="lista"]
```

## Integración con Polylang

### Configuración
1. Instala y activa Polylang
2. El plugin detectará automáticamente Polylang
3. Configura los idiomas en Polylang
4. Traduce categorías, productos y alérgenos

### Uso Multiidioma
- Los CPTs aparecerán en la interfaz de traducción de Polylang
- Los shortcodes respetan el idioma actual automáticamente
- Las cadenas del frontend se traducen usando los archivos .po/.mo

## Exportación e Importación

### Exportar Datos
1. Ve a **Categorías > Configuración**
2. Selecciona los tipos de datos a exportar
3. Haz clic en "Exportar Datos"
4. Se descargará un archivo JSON

### Importar Datos
1. En la misma página de configuración
2. Selecciona el archivo JSON
3. Elige los tipos de datos a importar
4. Selecciona modo: "Fusionar" o "Reemplazar"

## Personalización CSS

### Clases CSS Principales

#### Contenedor Principal
```css
.acuarel-menu-container {
    /* Contenedor del menú */
}
```

#### Acordeón
```css
.acuarel-menu-accordion {
    /* Contenedor del accordion */
}

.acuarel-categoria-header {
    /* Cabecera de categoría */
}

.acuarel-categoria-content {
    /* Contenido de categoría */
}
```

#### Productos
```css
.acuarel-producto-item {
    /* Elemento individual de producto */
}

.producto-nombre {
    /* Nombre del producto */
}

.producto-precios {
    /* Contenedor de precios */
}

.precio {
    /* Precio individual */
}

.alergeno-icono {
    /* Icono de alérgeno */
}
```

#### Menú del Día
```css
.acuarel-menu-dia {
    /* Contenedor del menú del día */
}

.menu-dia-seccion {
    /* Sección (primeros/segundos) */
}
```

### Variables CSS Personalizables
```css
:root {
    --acuarel-primary: #2c3e50;
    --acuarel-accent: #e74c3c;
    --acuarel-success: #27ae60;
    --acuarel-warning: #f39c12;
    --acuarel-radius: 8px;
    --acuarel-spacing: 20px;
}
```

## Hooks y Filtros

### Actions
- `acuarel_arm_cpt_after_activation`: Después de la activación
- `acuarel_arm_cpt_before_create_sample_data`: Antes de crear datos de ejemplo
- `acuarel_arm_cpt_after_create_sample_data`: Después de crear datos de ejemplo

### Filters
- `acuarel_arm_cpt_sample_allergens`: Modifica los alérgenos de ejemplo
- `acuarel_arm_cpt_shortcode_atts`: Modifica los atributos de shortcodes
- `acuarel_arm_cpt_export_data`: Modifica los datos de exportación

## Requisitos del Sistema

- **WordPress**: 5.0 o superior
- **PHP**: 7.4 o superior
- **MySQL**: 5.6 o superior
- **Polylang**: 2.8 o superior (opcional pero recomendado)

## Compatibilidad

### Temas
- Compatible con cualquier tema que respete los estándares de WordPress
- Estilos independientes que no interfieren con el tema
- Responsive design automático

### Plugins
- **Polylang**: Integración completa
- **WPML**: Compatibilidad básica
- **Gutenberg**: Shortcodes funcionan en bloques
- **Page Builders**: Compatible con Elementor, Beaver Builder, etc.

## Migración desde Acuarel ARM Original

### Proceso Automático
1. Desactiva (no desinstales) el plugin original
2. Instala y activa Acuarel ARM CPT
3. Ve a **Configuración > Migración** (próximamente)

### Proceso Manual
1. Exporta datos del plugin original si tiene esa función
2. Recrea las categorías en el nuevo sistema
3. Importa productos manualmente o usando CSV
4. Reconfigura alérgenos

## Solución de Problemas

### Plugin No Activa
- Verifica permisos de archivos (755 para carpetas, 644 para archivos)
- Comprueba que PHP cumple los requisitos mínimos
- Revisa el log de errores de WordPress

### Shortcodes No Funcionan
- Verifica que el plugin está activo
- Comprueba la sintaxis del shortcode
- Asegúrate de que hay datos (categorías/productos) creados

### Problemas de Permisos
- Los CPTs requieren capacidades específicas
- Usuarios con rol Editor o superior pueden gestionar el contenido
- Los suscriptores solo pueden ver el contenido público

### Problemas de Rendimiento
- El plugin está optimizado para sitios con hasta 1000 productos
- Para sitios más grandes, considera usar caché de objetos
- Las consultas están optimizadas con meta_query eficientes

## Desarrollo

### Estructura de Archivos
```
acuarel-arm-cpt/
├── acuarel-arm-cpt.php          # Archivo principal
├── README.md                     # Este archivo
├── classes/                      # Clases PHP
│   ├── PostTypes.php            # Gestión de CPTs
│   ├── Admin.php                # Interfaz de administración
│   └── Shortcodes.php           # Shortcodes frontend
└── assets/                      # Recursos estáticos
    ├── css/
    │   ├── admin.css            # Estilos admin
    │   └── frontend.css         # Estilos frontend
    └── js/
        ├── admin.js             # JavaScript admin
        ├── frontend.js          # JavaScript frontend
        └── touch-punch.js       # Soporte táctil
```

### Extender el Plugin

#### Añadir Campos Personalizados
```php
// En functions.php del tema
add_action('add_meta_boxes', 'mi_meta_box_personalizado');
function mi_meta_box_personalizado() {
    add_meta_box(
        'mi-campo',
        'Mi Campo',
        'mi_callback',
        'acuarel-arm-productos'
    );
}
```

#### Modificar Shortcodes
```php
// Filtrar atributos de shortcode
add_filter('acuarel_arm_cpt_shortcode_atts', function($atts, $shortcode) {
    if ($shortcode === 'acuarel_menu') {
        $atts['mi_parametro'] = 'valor_por_defecto';
    }
    return $atts;
}, 10, 2);
```

## Roadmap

### Versión 1.1
- [ ] Migración automática desde plugin original
- [ ] Más estilos de shortcode
- [ ] Integración con WooCommerce
- [ ] Sistema de valoraciones

### Versión 1.2
- [ ] API REST
- [ ] App móvil companion
- [ ] Reservas online
- [ ] Gestión de inventario

## Soporte

Para soporte técnico, reportar bugs o solicitar funcionalidades:

1. **Issues**: Crea un issue en el repositorio
2. **Documentación**: Consulta este README
3. **Código**: El plugin está bien documentado internamente

## Licencia

Este plugin se distribuye bajo la licencia GPL v2 o posterior.

## Créditos

- **Desarrollo**: Basado en el plugin original Acuarel ARM
- **Arquitectura**: Rediseñado para Custom Post Types
- **UI/UX**: Interfaz moderna y responsive
- **Alérgenos**: Basado en la normativa EU 1169/2011

---

**Versión**: 1.0.0  
**Autor**: Equipo Desarrollo  
**Última actualización**: <?php echo date('Y-m-d'); ?>