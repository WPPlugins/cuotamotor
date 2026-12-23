<?php
/**
 * Plugin Name:       CuotaMotor
 * Description:       Simulador de crédito referencial para fichas de productos (motos, autos y otros bienes) en Chile: cuota, CAE y costo total del crédito, con botón para pedir el crédito por WhatsApp o correo. No guarda datos de clientes ni envía datos a terceros.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            INTERACTIVO Digital Advertising Solutions
 * Author URI:        https://interactivo.cl/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cuotamotor
 * WC requires at least: 7.0
 *
 * @package CuotaMotor
 */

defined( 'ABSPATH' ) || exit;

define( 'CUOTAMOTOR_VERSION', '1.1.0' );
define( 'CUOTAMOTOR_FILE', __FILE__ );
define( 'CUOTAMOTOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'CUOTAMOTOR_URL', plugin_dir_url( __FILE__ ) );
define( 'CUOTAMOTOR_PRO_URL', 'https://interactivo.cl/cuotamotor-simulador-de-credito-woocommerce/' );

require_once CUOTAMOTOR_DIR . 'includes/class-cuotamotor-calc.php';
require_once CUOTAMOTOR_DIR . 'includes/class-cuotamotor-settings.php';
require_once CUOTAMOTOR_DIR . 'includes/class-cuotamotor-product.php';
require_once CUOTAMOTOR_DIR . 'includes/class-cuotamotor-frontend.php';

/**
 * Capacidad necesaria para configurar el plugin.
 *
 * @return string
 */
function cuotamotor_capability() {
	$cap = class_exists( 'WooCommerce' ) ? 'manage_woocommerce' : 'manage_options';
	return (string) apply_filters( 'cuotamotor_capability', $cap );
}

add_action(
	'plugins_loaded',
	function () {
		CuotaMotor_Settings::init();
		CuotaMotor_Product::init();
		CuotaMotor_Frontend::init();
	}
);

register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( CuotaMotor_Settings::OPTION, false ) ) {
			add_option( CuotaMotor_Settings::OPTION, CuotaMotor_Settings::defaults(), '', false );
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cuotamotor' ) ) . '">' . esc_html__( 'Ajustes', 'cuotamotor' ) . '</a>' );
		return $links;
	}
);

add_filter(
	'plugin_row_meta',
	function ( $meta, $file ) {
		if ( plugin_basename( CUOTAMOTOR_FILE ) === $file ) {
			$meta[] = '<a href="' . esc_url( CUOTAMOTOR_PRO_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Versión Pro', 'cuotamotor' ) . '</a>';
		}
		return $meta;
	},
	10,
	2
);

// Compatible con el almacenamiento de pedidos de alto rendimiento (no usa pedidos).
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CUOTAMOTOR_FILE, true );
		}
	}
);
