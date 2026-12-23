<?php
/**
 * Desinstalación: borra los ajustes y los campos de precio guardados en los productos.
 *
 * @package CuotaMotor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'cuotamotor_settings' );
delete_post_meta_by_key( '_cuotamotor_precio_lista' );
delete_post_meta_by_key( '_cuotamotor_precio_financiado' );
delete_post_meta_by_key( '_cuotamotor_bono' );
delete_post_meta_by_key( '_cuotamotor_ocultar' );
