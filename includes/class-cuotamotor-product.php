<?php
/**
 * Campos por producto: precio lista, precio con financiamiento y bono.
 *
 * @package CuotaMotor
 */

defined( 'ABSPATH' ) || exit;

class CuotaMotor_Product {

	const META_LISTA   = '_cuotamotor_precio_lista';
	const META_PRECIO  = '_cuotamotor_precio_financiado';
	const META_BONO    = '_cuotamotor_bono';
	const META_OCULTAR = '_cuotamotor_ocultar';

	/**
	 * Tipos de contenido con el recuadro (filtrable).
	 *
	 * @return string[]
	 */
	public static function post_types() {
		return (array) apply_filters( 'cuotamotor_post_types', array( 'product' ) );
	}

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
	}

	public static function add_box() {
		foreach ( self::post_types() as $pt ) {
			add_meta_box( 'cuotamotor', __( 'Simulador de crédito (CuotaMotor)', 'cuotamotor' ), array( __CLASS__, 'box' ), $pt, 'side', 'default' );
		}
	}

	public static function box( $post ) {
		wp_nonce_field( 'cuotamotor_product', 'cuotamotor_product_nonce' );
		$v = function ( $k ) use ( $post ) {
			$x = get_post_meta( $post->ID, $k, true );
			return '' === $x ? '' : (string) (int) $x;
		};
		echo '<p><label>' . esc_html__( 'Precio lista ($)', 'cuotamotor' ) . '<br><input type="text" inputmode="numeric" class="widefat" name="cuotamotor_lista" value="' . esc_attr( $v( self::META_LISTA ) ) . '"></label></p>';
		echo '<p><label>' . esc_html__( 'Precio con financiamiento ($)', 'cuotamotor' ) . '<br><input type="text" inputmode="numeric" class="widefat" name="cuotamotor_precio" value="' . esc_attr( $v( self::META_PRECIO ) ) . '"></label><br><span class="description">' . esc_html__( 'Precio sobre el que se calcula la cuota. Vacío: se usa el precio del producto.', 'cuotamotor' ) . '</span></p>';
		echo '<p><label>' . esc_html__( 'Bono ($)', 'cuotamotor' ) . '<br><input type="text" inputmode="numeric" class="widefat" name="cuotamotor_bono" value="' . esc_attr( $v( self::META_BONO ) ) . '"></label></p>';
		echo '<p><label><input type="checkbox" name="cuotamotor_ocultar" value="1" ' . checked( get_post_meta( $post->ID, self::META_OCULTAR, true ), '1', false ) . '> ' . esc_html__( 'No mostrar el simulador en este producto', 'cuotamotor' ) . '</label></p>';
	}

	public static function save( $post_id, $post ) {
		if ( ! in_array( $post->post_type, self::post_types(), true ) ) {
			return;
		}
		if ( ! isset( $_POST['cuotamotor_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cuotamotor_product_nonce'] ), 'cuotamotor_product' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$map = array(
			'cuotamotor_lista'  => self::META_LISTA,
			'cuotamotor_precio' => self::META_PRECIO,
			'cuotamotor_bono'   => self::META_BONO,
		);
		foreach ( $map as $field => $meta ) {
			$raw = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
			$raw = (string) preg_replace( '/[^0-9.,$ ]/', '', $raw ); // Solo cifras y separadores.
			$num = (int) round( CuotaMotor_Settings::num( $raw ) );
			if ( '' === trim( $raw ) || $num <= 0 ) {
				delete_post_meta( $post_id, $meta );
			} else {
				update_post_meta( $post_id, $meta, $num );
			}
		}
		$ocultar = isset( $_POST['cuotamotor_ocultar'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor_ocultar'] ) ) : '';
		if ( '1' === $ocultar ) {
			update_post_meta( $post_id, self::META_OCULTAR, '1' );
		} else {
			delete_post_meta( $post_id, self::META_OCULTAR );
		}
	}

	/**
	 * Valor de un campo de CuotaMotor, o del campo alternativo configurado en los ajustes.
	 *
	 * @param int    $id   Producto.
	 * @param string $meta Campo de CuotaMotor.
	 * @param string $alt  Clave del ajuste con el campo alternativo.
	 * @return int
	 */
	public static function meta_num( $id, $meta, $alt ) {
		$v = (int) get_post_meta( $id, $meta, true );
		if ( $v <= 0 ) {
			$k = (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', CuotaMotor_Settings::scalar( CuotaMotor_Settings::get()[ $alt ] ) );
			if ( $k ) {
				$v = (int) round( CuotaMotor_Settings::num( get_post_meta( $id, $k, true ) ) );
			}
		}
		return max( 0, $v );
	}

	/**
	 * Precio normal del producto.
	 *
	 * @param int $id Producto.
	 * @return int
	 */
	private static function base_price( $id ) {
		if ( function_exists( 'wc_get_product' ) ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				return (int) round( (float) $p->get_price() );
			}
		}
		return (int) round( (float) get_post_meta( $id, '_price', true ) );
	}

	/**
	 * Datos de financiamiento de un producto, o false si no corresponde mostrar el simulador.
	 *
	 * @param int  $id        Producto.
	 * @param bool $shortcode Si viene del código corto (muestra aunque el modo sea "solo código corto").
	 * @return array|false
	 */
	public static function data( $id, $shortcode = false ) {
		$id = absint( $id );
		if ( ! $id || ! in_array( get_post_type( $id ), self::post_types(), true ) || 'publish' !== get_post_status( $id ) ) {
			return false;
		}
		if ( '1' === get_post_meta( $id, self::META_OCULTAR, true ) ) {
			return false;
		}
		$s = CuotaMotor_Settings::get();
		if ( ! $shortcode && 'shortcode' === $s['mostrar'] ) {
			return false;
		}
		$cats = array_filter( array_map( 'intval', (array) $s['categorias'] ) );
		if ( $cats && ! has_term( $cats, 'product_cat', $id ) ) {
			return false;
		}
		$precio = self::meta_num( $id, self::META_PRECIO, 'meta_precio' );
		if ( $precio <= 0 ) {
			if ( ! $shortcode && 'auto_precio' === $s['mostrar'] ) {
				return false;
			}
			$precio = self::base_price( $id );
		}
		if ( $precio <= 0 ) {
			return false;
		}
		$fin  = CuotaMotor_Settings::financiera();
		$data = array(
			'id'          => $id,
			'titulo'      => get_the_title( $id ),
			'lista'       => self::meta_num( $id, self::META_LISTA, 'meta_lista' ),
			'precio'      => $precio,
			'bono'        => self::meta_num( $id, self::META_BONO, 'meta_bono' ),
			'financieras' => array( $fin['id'] => $fin ),
		);
		return apply_filters( 'cuotamotor_product_data', $data, $id );
	}
}
