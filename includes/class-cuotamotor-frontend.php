<?php
/**
 * Recuadro de precios, botón "Calcular cuota" y ventana de financiamiento.
 *
 * @package CuotaMotor
 */

defined( 'ABSPATH' ) || exit;

class CuotaMotor_Frontend {

	/**
	 * Productos mostrados en la página.
	 *
	 * @var array
	 */
	private static $products = array();

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'auto_box' ), (int) apply_filters( 'cuotamotor_summary_priority', 25 ) );
		add_shortcode( 'cuotamotor', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_footer', array( __CLASS__, 'modal' ), 5 ); // Antes de los scripts del pie (prioridad 20).
	}

	public static function pesos( $n ) {
		return '$' . number_format( (float) round( (float) $n ), 0, ',', '.' );
	}

	public static function pct( $n ) {
		return number_format( (float) $n, 2, ',', '.' ) . '%';
	}

	public static function register() {
		wp_register_style( 'cuotamotor', CUOTAMOTOR_URL . 'assets/css/cuotamotor.css', array(), CUOTAMOTOR_VERSION );
		wp_register_script( 'cuotamotor', CUOTAMOTOR_URL . 'assets/js/cuotamotor.js', array(), CUOTAMOTOR_VERSION, true );
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_enqueue_style( 'cuotamotor' );
		}
	}

	public static function auto_box() {
		echo wp_kses( self::box( get_the_ID(), false ), self::allowed_html() );
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'producto' => 0 ), $atts, 'cuotamotor' );
		$id   = $atts['producto'] ? absint( $atts['producto'] ) : get_the_ID();
		return wp_kses( self::box( $id, true ), self::allowed_html() );
	}

	/**
	 * Etiquetas y atributos permitidos en el recuadro (incluye el ícono SVG del botón).
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$cls = array( 'class' => true );
		return array(
			'div'    => $cls,
			'p'      => $cls,
			'span'   => $cls,
			'strong' => $cls,
			'small'  => $cls,
			'button' => array(
				'type'          => true,
				'class'         => true,
				'data-product'  => true,
				'aria-haspopup' => true,
				'aria-controls' => true,
			),
			'svg'    => array(
				'aria-hidden'     => true,
				'focusable'       => true,
				'width'           => true,
				'height'          => true,
				'viewbox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
			'rect'   => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
			),
			'line'   => array(
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			),
		);
	}

	/**
	 * Cuota más baja (pie mínimo y plazo más largo).
	 *
	 * @param array $d Datos del producto.
	 * @return array|null
	 */
	private static function desde( $d ) {
		$f   = reset( $d['financieras'] );
		$pie = ceil( CuotaMotor_Calc::pie_minimo( $f, $d['precio'] ) );
		$r   = CuotaMotor_Calc::simulate( $f, $d['precio'], $pie, max( $f['plazos'] ) );
		if ( empty( $r['ok'] ) || null === $r['cuota'] ) {
			return null;
		}
		$r['financiera'] = $f;
		return $r;
	}

	/**
	 * HTML del recuadro.
	 *
	 * @param int  $id        Producto.
	 * @param bool $shortcode Desde código corto.
	 * @return string
	 */
	public static function box( $id, $shortcode ) {
		$d = CuotaMotor_Product::data( $id, $shortcode );
		if ( ! $d ) {
			return '';
		}
		$s = CuotaMotor_Settings::get();
		wp_enqueue_style( 'cuotamotor' );
		wp_enqueue_script( 'cuotamotor' );
		self::$products[ $d['id'] ] = $d;

		$h = '<div class="cuotamotor-box">';
		if ( $d['lista'] && $d['lista'] !== $d['precio'] ) {
			$h .= '<p class="cuotamotor-row"><span>' . esc_html( $s['etiqueta_lista'] ) . '</span> <strong>' . esc_html( self::pesos( $d['lista'] ) ) . '</strong></p>';
		}
		$h .= '<p class="cuotamotor-row cuotamotor-row--fin"><span>' . esc_html( $s['etiqueta_financiado'] ) . '</span> <strong>' . esc_html( self::pesos( $d['precio'] ) ) . '</strong>';
		if ( $d['bono'] ) {
			$h .= ' <small>(' . esc_html( $s['etiqueta_bono'] ) . ': ' . esc_html( self::pesos( $d['bono'] ) ) . ')</small>';
		}
		$h .= '</p>';
		if ( ! empty( $s['mostrar_desde'] ) ) {
			$r = self::desde( $d );
			if ( $r ) {
				$h .= '<div class="cuotamotor-desde"><p class="cuotamotor-desde-nums">'
					/* translators: %s: monto de la cuota */
					. '<span>' . sprintf( esc_html__( 'Cuota desde %s', 'cuotamotor' ), '<strong>' . esc_html( self::pesos( $r['cuota'] ) ) . '</strong>' ) . '</span>'
					/* translators: %s: CAE */
					. '<span>' . sprintf( esc_html__( 'CAE %s', 'cuotamotor' ), '<strong>' . esc_html( self::pct( $r['cae'] ) ) . '</strong>' ) . '</span>'
					/* translators: %s: costo total del crédito */
					. '<span>' . sprintf( esc_html__( 'Costo total %s', 'cuotamotor' ), '<strong>' . esc_html( self::pesos( $r['ctc'] ) ) . '</strong>' ) . '</span></p>'
					. '<p class="cuotamotor-desde-nota">' . esc_html(
						sprintf(
							/* translators: 1: cuotas, 2: pie, 3: financiera */
							__( 'Referencial: %1$d cuotas, pie %2$s, con %3$s. Sujeto a evaluación.', 'cuotamotor' ),
							$r['n'],
							self::pesos( $r['pie'] ),
							$r['financiera']['nombre']
						)
					) . '</p></div>';
			}
		}
		$h .= '<button type="button" class="cuotamotor-open" data-product="' . (int) $d['id'] . '" aria-haspopup="dialog" aria-controls="cuotamotor-modal">'
			. '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="11" x2="8" y2="11.01"/><line x1="12" y1="11" x2="12" y2="11.01"/><line x1="16" y1="11" x2="16" y2="11.01"/><line x1="8" y1="15" x2="8" y2="15.01"/><line x1="12" y1="15" x2="12" y2="15.01"/><line x1="16" y1="15" x2="16" y2="18"/><line x1="8" y1="18" x2="12" y2="18"/></svg>'
			. '<span>' . esc_html( $s['texto_boton'] ) . '</span></button>';
		$h .= '</div>';
		return $h;
	}

	/**
	 * Configuración pública que usa el navegador.
	 *
	 * @return array
	 */
	private static function js_config() {
		$s     = CuotaMotor_Settings::get();
		$f     = CuotaMotor_Settings::financiera();
		$prods = array();
		foreach ( self::$products as $d ) {
			$prods[ $d['id'] ] = array(
				'titulo' => $d['titulo'],
				'precio' => $d['precio'],
			);
		}
		return array(
			'fin'      => array(
				'nombre'  => $f['nombre'],
				'tasa'    => (float) $f['tasa'],
				'plazos'  => $f['plazos'],
				'pie_min' => (float) $f['pie_min'],
				'gastos'  => (float) $f['gastos'],
				'seguro'  => (float) $f['seguro'],
				'ite'     => (int) $f['ite'],
				'ref'     => CuotaMotor_Settings::render_text( $s['texto_referencial'], $f ),
			),
			'products' => $prods,
			'wa'       => CuotaMotor_Settings::whatsapp( $s['contacto_whatsapp'] ),
			'mail'     => is_email( $s['contacto_correo'] ) ? $s['contacto_correo'] : '',
			'msg'      => $s['texto_mensaje'],
			'i18n'     => array(
				'cuota'  => __( 'Cuota mensual referencial', 'cuotamotor' ),
				'cae'    => __( 'CAE', 'cuotamotor' ),
				'ctc'    => __( 'Costo total del crédito', 'cuotamotor' ),
				'cuotas' => __( 'cuotas', 'cuotamotor' ),
				'monto'  => __( 'Monto líquido a financiar', 'cuotamotor' ),
				'bruto'  => __( 'Monto bruto del crédito (con gastos e impuestos)', 'cuotamotor' ),
				'tasa'   => __( 'Tasa de interés mensual', 'cuotamotor' ),
				'pieMax' => __( 'El pie debe ser menor que el valor total.', 'cuotamotor' ),
				/* translators: 1: financiera, 2: porcentaje, 3: monto */
				'pieMin' => __( '%1$s pide un pie desde %2$s (%3$s).', 'cuotamotor' ),
				'error'  => __( 'Revisa el pie y el número de cuotas.', 'cuotamotor' ),
				'asunto' => __( 'Solicitud de crédito', 'cuotamotor' ),
			),
		);
	}

	public static function modal() {
		if ( ! self::$products ) {
			return;
		}
		$s     = CuotaMotor_Settings::get();
		$theme = 'oscuro' === $s['tema'] ? ' cuotamotor-dark' : '';
		wp_add_inline_script( 'cuotamotor', 'window.cuotamotorCfg=' . wp_json_encode( self::js_config() ) . ';', 'before' );
		?>
<div id="cuotamotor-modal" class="cuotamotor-modal<?php echo esc_attr( $theme ); ?>" role="dialog" aria-modal="true" aria-labelledby="cuotamotor-title" hidden style="--cuotamotor-accent:<?php echo esc_attr( $s['color'] ); ?>">
	<div class="cuotamotor-dialog">
		<div class="cuotamotor-head">
			<h2 id="cuotamotor-title"><?php echo esc_html( $s['titulo_ventana'] ); ?></h2>
			<button type="button" class="cuotamotor-x" aria-label="<?php esc_attr_e( 'Cerrar', 'cuotamotor' ); ?>">&times;</button>
		</div>
		<div class="cuotamotor-body">
			<p class="cuotamotor-model"></p>
			<div class="cuotamotor-step1">
				<div class="cuotamotor-grid2">
					<label class="cuotamotor-field"><?php esc_html_e( 'Valor total', 'cuotamotor' ); ?><input type="text" class="cuotamotor-total" readonly></label>
					<label class="cuotamotor-field"><?php esc_html_e( 'Monto del pie', 'cuotamotor' ); ?><input type="text" class="cuotamotor-pie" inputmode="numeric" autocomplete="off"></label>
				</div>
				<label class="cuotamotor-field"><?php esc_html_e( 'Número de cuotas', 'cuotamotor' ); ?><select class="cuotamotor-n"></select></label>
				<div class="cuotamotor-res" aria-live="polite"></div>
			</div>
		</div>
		<div class="cuotamotor-foot">
			<button type="button" class="cuotamotor-btn cuotamotor-cancel"><?php esc_html_e( 'Cerrar', 'cuotamotor' ); ?></button>
			<a class="cuotamotor-btn cuotamotor-btn--primary cuotamotor-wa" href="#" target="_blank" rel="noopener" hidden><?php esc_html_e( 'Solicitar por WhatsApp', 'cuotamotor' ); ?></a>
			<a class="cuotamotor-btn cuotamotor-btn--primary cuotamotor-mail" href="#" hidden><?php esc_html_e( 'Solicitar por correo', 'cuotamotor' ); ?></a>
		</div>
	</div>
</div>
		<?php
	}
}
