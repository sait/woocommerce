<?php

if (!defined('ABSPATH')) {
	exit(1);
}

function sait_settings_assert_same($expected, $actual, $message)
{
	if ($expected !== $actual) {
		throw new RuntimeException(
			$message . ' Esperado: ' . var_export($expected, true) .
			' Actual: ' . var_export($actual, true)
		);
	}
}

function sait_settings_assert_true($condition, $message)
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

$settings = SAIT_WOOCOMMERCE()->settings();
sait_settings_assert_true(
	$settings instanceof SAIT_WOOCOMMERCE_Settings,
	'El plugin debe compartir una instancia del servicio Settings.'
);
sait_settings_assert_same('opciones_sait', SAIT_WOOCOMMERCE_Settings::OPTION_NAME, 'Nombre historico de la opcion.');

$original_options = get_option(SAIT_WOOCOMMERCE_Settings::OPTION_NAME, array());
update_option(SAIT_WOOCOMMERCE_Settings::OPTION_NAME, array());
sait_settings_assert_same(false, $settings->has_saved_options(), 'Una opcion vacia no cuenta como configurada.');
update_option(
	SAIT_WOOCOMMERCE_Settings::OPTION_NAME,
	array(
		'SAITNube_APIKey'           => 'fixture-key',
		'SAITNube_Promo_enabled'    => '1',
		'SAITNube_ExistAlm'         => '1, 2,1,, 3',
		'opcion_historica_cliente'  => 'se conserva al leer',
	)
);
sait_settings_assert_same(true, $settings->has_saved_options(), 'Debe detectar configuracion persistida.');
sait_settings_assert_same('linea', $settings->category_source(), 'Linea debe ser la fuente compatible predeterminada.');

$category_sources = $settings->category_sources();
$expected_category_sources = array(
	'none' => array('', '', ''),
	'linea' => array('linea', 'lineas', 'numlin'),
	'familia' => array('familia', 'familia', 'numfam'),
	'categoria' => array('categoria', 'catego', 'numcat'),
	'departamento' => array('numdep', 'deptos', 'valdep'),
);
foreach ($expected_category_sources as $source => $expected) {
	sait_settings_assert_same($expected[0], $category_sources[$source]['article_attribute'], 'Atributo MODART de ' . $source . '.');
	sait_settings_assert_same($expected[1], $category_sources[$source]['mapping_table'], 'Tabla de mapeo de ' . $source . '.');
	sait_settings_assert_same($expected[2], $category_sources[$source]['event_key'], 'Clave del evento de ' . $source . '.');
}

$all = $settings->all();
sait_settings_assert_same('fixture-key', $settings->get('SAITNube_APIKey'), 'Lectura tipada de API key.');
sait_settings_assert_same('0', $all['SAITNube_Sucursal_enabled'], 'Default de bandera ausente.');
sait_settings_assert_same('1', $all[SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY], 'El modelo conserva su comportamiento historico.');
sait_settings_assert_same(true, $settings->is_enabled('SAITNube_Promo_enabled'), 'Bandera activa.');
sait_settings_assert_same(false, $settings->is_enabled('SAITNube_Sucursal_enabled'), 'Bandera inactiva.');
sait_settings_assert_same(array('1', '2', '3'), $settings->warehouses(), 'Lista normalizada de almacenes.');
sait_settings_assert_same(
	'se conserva al leer',
	$all['opcion_historica_cliente'],
	'Las claves adicionales existentes no deben perderse durante la lectura.'
);

$settings->set('SAITNube_TipoCambio', '18.5000');
$stored = get_option(SAIT_WOOCOMMERCE_Settings::OPTION_NAME, array());
sait_settings_assert_same('18.5000', $stored['SAITNube_TipoCambio'], 'Escritura interna de una clave.');
sait_settings_assert_same(
	'se conserva al leer',
	$stored['opcion_historica_cliente'],
	'La escritura interna no debe descartar claves adicionales.'
);

$sanitized = $settings->sanitize(
	array(
		'SAITNube_APIKey'                    => " clave\nfixture ",
		'SAITNube_ExistAlm'                  => ' 1, 2,1, ,3 ',
		'SAITNube_Promo_enabled'             => '1',
		'SAITNube_PromoGlobal_enabled'       => 'si',
		'SAITNube_PedidoDirenvio_enabled'    => '0',
		'SAITNube_CategoriaFuente'           => 'departamento',
		'SAITNube_ModeloDescripcionCorta_enabled' => '0',
		'campo_desconocido'                  => 'no guardar',
	)
);
sait_settings_assert_same('clave fixture', $sanitized['SAITNube_APIKey'], 'Sanitizacion de texto.');
sait_settings_assert_same('1,2,3', $sanitized['SAITNube_ExistAlm'], 'Sanitizacion de almacenes.');
sait_settings_assert_same('1', $sanitized['SAITNube_Promo_enabled'], 'Booleano permitido.');
sait_settings_assert_same('0', $sanitized['SAITNube_PromoGlobal_enabled'], 'Booleano invalido debe desactivarse.');
sait_settings_assert_same('0', $sanitized['SAITNube_PedidoDirenvio_enabled'], 'Booleano desactivado.');
sait_settings_assert_same('departamento', $sanitized['SAITNube_CategoriaFuente'], 'Fuente de categoria permitida.');
sait_settings_assert_same('0', $sanitized[SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY], 'Sincronizacion de modelo desactivada.');
sait_settings_assert_same(false, isset($sanitized['campo_desconocido']), 'No aceptar claves desconocidas.');
sait_settings_assert_same(
	'linea',
	$settings->sanitize(array('SAITNube_CategoriaFuente' => 'otra'))['SAITNube_CategoriaFuente'],
	'Una fuente invalida debe volver a linea.'
);
sait_settings_assert_same(
	'none',
	$settings->sanitize(array('SAITNube_CategoriaFuente' => 'none'))['SAITNube_CategoriaFuente'],
	'No sincronizar debe ser una fuente permitida.'
);

$settings->set(SAIT_WOOCOMMERCE_Settings::CATEGORY_SOURCE_KEY, 'invalida');
sait_settings_assert_same('linea', $settings->category_source(), 'Una fuente persistida invalida debe usar linea.');

require_once WP_PLUGIN_DIR . '/sait-woocommerce/includes/SAIT_WOOCOMMERCE-options.php';
$page = new SAITSettingsPage($settings);
$page->page_init();
$registered = get_registered_settings();
sait_settings_assert_true(isset($registered['opciones_sait']), 'Settings API debe registrar opciones_sait.');
sait_settings_assert_same('array', $registered['opciones_sait']['type'], 'Tipo registrado en Settings API.');
sait_settings_assert_true(
	is_callable($registered['opciones_sait']['sanitize_callback']),
	'Settings API debe registrar sanitizacion por campo.'
);
global $wp_settings_fields;
sait_settings_assert_true(
	isset($wp_settings_fields['opciones_sait_page']['SAITNube'][SAIT_WOOCOMMERCE_Settings::CATEGORY_SOURCE_KEY]),
	'La pantalla debe registrar el selector de fuente de categoria.'
);
sait_settings_assert_true(
	isset($wp_settings_fields['opciones_sait_page']['SAITNube'][SAIT_WOOCOMMERCE_Settings::SYNC_MODEL_KEY]),
	'La pantalla debe registrar la opcion de descripcion corta.'
);

$measurements_key = SAIT_WOOCOMMERCE_Settings::SYNC_MEASUREMENTS_KEY;
sait_settings_assert_true(
	isset($wp_settings_fields['opciones_sait_page']['SAITNube'][$measurements_key]),
	'La pantalla debe registrar la opcion de medidas.'
);
sait_settings_assert_same('0', $settings->defaults()[$measurements_key], 'Las medidas deben estar desactivadas por omision.');
sait_settings_assert_same('1', $settings->sanitize(array($measurements_key => '1'))[$measurements_key], 'Opcion de medidas permitida.');
$read_units = function () {
	return array(get_option('woocommerce_weight_unit'), get_option('woocommerce_dimension_unit'));
};
$original_units = $read_units();
try {
	$settings->set($measurements_key, '0');
	update_option('woocommerce_weight_unit', 'lbs');
	update_option('woocommerce_dimension_unit', 'in');
	$settings->set('SAITNube_TipoCambio', '19.0000');
	sait_settings_assert_same(array('lbs', 'in'), $read_units(), 'Sin activar medidas no deben cambiar las unidades.');
	$settings->set($measurements_key, '1');
	sait_settings_assert_same(array('kg', 'cm'), $read_units(), 'Activar medidas debe cambiar a kg y cm.');
	update_option('woocommerce_weight_unit', 'g');
	$settings->set('SAITNube_TipoCambio', '19.5000');
	sait_settings_assert_same(array('g', 'cm'), $read_units(), 'Guardar otra opcion no debe volver a cambiar las unidades.');
	delete_option(SAIT_WOOCOMMERCE_Settings::OPTION_NAME);
	$settings->set($measurements_key, '1');
	sait_settings_assert_same(array('kg', 'cm'), $read_units(), 'El primer guardado tambien debe cambiar las unidades.');
} finally {
	update_option('woocommerce_weight_unit', $original_units[0]);
	update_option('woocommerce_dimension_unit', $original_units[1]);
	update_option(SAIT_WOOCOMMERCE_Settings::OPTION_NAME, $original_options);
}

update_option(SAIT_WOOCOMMERCE_Settings::OPTION_NAME, $original_options);

echo "Configuracion SAIT validada correctamente.\n";
