<?php
/**
 * Ajustes: financiera, dónde se muestra, textos, apariencia y contacto.
 *
 * @package CuotaMotor
 */

defined( 'ABSPATH' ) || exit;

class CuotaMotor_Settings {

	const OPTION = 'cuotamotor_settings';

	/**
	 * Ícono del menú (SVG de un color; WordPress lo pinta con el color del menú).
	 */
	const MENU_ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjIwIDIwIDIxNiAyMTYiPjxwYXRoIGZpbGw9IiNhN2FhYWQiIGQ9Ik0xNzMuOSA2MS40QTg3IDg3IDAgMSAwIDE3My45IDE5NC42TDE1Ny4yIDE3NC43QTYxIDYxIDAgMSAxIDE1Ny4yIDgxLjNaTTE1Mi42IDcxLjNhMTMgMTMgMCAxIDAgMjYgMGExMyAxMyAwIDEgMC0yNiAwWk0xNTIuNiAxODQuN2ExMyAxMyAwIDEgMCAyNiAwYTEzIDEzIDAgMSAwLTI2IDBaTTEyOC4yIDg3LjJMMTMwLjMgNzUuM0wxMjQuNCA3NC4zTDEyMi4zIDg2LjFaTTEwNi41IDg3LjVMMTAyLjMgNzYuMkw5Ni43IDc4LjNMMTAwLjggODkuNlpNODcuOCA5OC43TDc4LjYgOTEuMEw3NC43IDk1LjZMODMuOSAxMDMuM1pNNzcuMiAxMTcuOEw2NS4zIDExNS43TDY0LjMgMTIxLjZMNzYuMSAxMjMuN1pNNzcuNSAxMzkuNUw2Ni4yIDE0My43TDY4LjMgMTQ5LjNMNzkuNiAxNDUuMlpNODguNyAxNTguMkw4MS4wIDE2Ny40TDg1LjYgMTcxLjNMOTMuMyAxNjIuMVpNMTA3LjggMTY4LjhMMTA1LjcgMTgwLjdMMTExLjYgMTgxLjdMMTEzLjcgMTY5LjlaTTEyOCAxMzJoMTV2MjJoLTE1Wk0xNTAgMTIwaDE1djM0aC0xNVpNMTcyIDEwNmgxNXY0OGgtMTVaTTIwMCA2OWgyN3YxMThoLTI3di0xMGgxN1Y3OWgtMTdaIi8+PC9zdmc+';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_cuotamotor_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Valores por defecto.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'mostrar'             => 'auto_precio',
			'categorias'          => array(),
			'mostrar_desde'       => 0,
			'etiqueta_lista'      => __( 'Precio lista', 'cuotamotor' ),
			'etiqueta_financiado' => __( 'Precio con financiamiento', 'cuotamotor' ),
			'etiqueta_bono'       => __( 'Bono', 'cuotamotor' ),
			'texto_boton'         => __( 'Calcular cuota', 'cuotamotor' ),
			'titulo_ventana'      => __( 'Financiamiento', 'cuotamotor' ),
			'tema'                => 'claro',
			'color'               => '#1f2937',
			'meta_lista'          => '',
			'meta_precio'         => '',
			'meta_bono'           => '',
			'texto_referencial'   => __( 'Simulación referencial calculada en este sitio con la tasa, gastos y seguros configurados por la tienda. No es una oferta ni una cotización. {financiera} entrega los valores oficiales al evaluar tu solicitud.', 'cuotamotor' ),
			'contacto_whatsapp'   => '',
			'contacto_correo'     => get_option( 'admin_email' ),
			'texto_mensaje'       => __( 'Hola, quiero solicitar el crédito para {producto}: pie {pie}, {cuotas} cuotas de {cuota} (CAE {cae}, costo total {ctc}).', 'cuotamotor' ),
			'financieras'         => array(
				self::normalize_financiera(
					array(
						'id'     => 'financiera-1',
						'nombre' => __( 'Financiera', 'cuotamotor' ),
					)
				),
			),
		);
	}

	/**
	 * Campos de la financiera con su valor por defecto. Toda otra clave se descarta.
	 *
	 * @return array
	 */
	public static function financiera_defaults() {
		return array(
			'id'      => '',
			'nombre'  => '',
			'tasa'    => 1.67,
			'plazos'  => array( 12, 24, 36 ),
			'pie_min' => 20,
			'gastos'  => 0,
			'seguro'  => 0,
			'ite'     => 1,
			'nota'    => '',
		);
	}

	/**
	 * Completa, valida y limpia la financiera. Solo conserva los campos conocidos
	 * (las claves no esperadas se descartan) y cada valor se limpia según su tipo.
	 * En esta edición el crédito es siempre convencional.
	 *
	 * @param array $f Datos.
	 * @return array
	 */
	public static function normalize_financiera( $f ) {
		$def = self::financiera_defaults();
		$f   = is_array( $f ) ? array_intersect_key( $f, $def ) : array();
		$f   = array_merge( $def, $f );

		$nombre = sanitize_text_field( self::scalar( $f['nombre'] ) );
		$id     = sanitize_title( self::scalar( $f['id'] ) );
		$plazos = self::plazos( is_array( $f['plazos'] ) ? $f['plazos'] : self::scalar( $f['plazos'] ) );
		$out    = array(
			'id'      => '' !== $id ? $id : ( '' !== $nombre ? sanitize_title( $nombre ) : 'financiera-1' ),
			'nombre'  => $nombre,
			'activa'  => 1,
			'tasa'    => max( 0, min( 20, self::num( $f['tasa'] ) ) ),
			'plazos'  => $plazos ? $plazos : array( 12, 24, 36 ),
			'pie_min' => max( 0, min( 99, self::num( $f['pie_min'] ) ) ),
			'gastos'  => max( 0, round( self::num( $f['gastos'] ) ) ),
			'seguro'  => max( 0, min( 10, self::num( $f['seguro'] ) ) ),
			'ite'     => empty( $f['ite'] ) ? 0 : 1,
			'nota'    => sanitize_textarea_field( self::scalar( $f['nota'] ) ),
		);
		if ( '' === $out['id'] ) {
			$out['id'] = 'financiera-1';
		}
		return $out;
	}

	/**
	 * Texto de un valor escalar; los arreglos u objetos se convierten en texto vacío.
	 *
	 * @param mixed $v Valor.
	 * @return string
	 */
	public static function scalar( $v ) {
		return is_scalar( $v ) ? (string) $v : '';
	}

	/**
	 * Número con coma o punto decimal.
	 *
	 * @param mixed $v Valor.
	 * @return float
	 */
	public static function num( $v ) {
		if ( is_int( $v ) || is_float( $v ) ) {
			return (float) $v;
		}
		$v = str_replace( array( '$', ' ' ), '', trim( self::scalar( $v ) ) );
		if ( preg_match( '/^\d{1,3}(\.\d{3})+$/', $v ) ) {
			$v = str_replace( '.', '', $v ); // 1.500.000
		}
		$v = str_replace( ',', '.', $v );
		return is_numeric( $v ) ? (float) $v : 0.0;
	}

	/**
	 * Lista de plazos en meses (de menor a mayor, sin repetir).
	 *
	 * @param mixed $v Arreglo o texto "12, 24, 36".
	 * @return int[]
	 */
	public static function plazos( $v ) {
		if ( ! is_array( $v ) ) {
			$v = preg_split( '/[^0-9]+/', self::scalar( $v ) );
		}
		$v = array_filter(
			array_map( 'intval', array_filter( $v, 'is_scalar' ) ),
			function ( $x ) {
				return $x >= 1 && $x <= 120;
			}
		);
		$v = array_values( array_unique( $v ) );
		sort( $v );
		return $v;
	}

	/**
	 * Ajustes guardados con valores por defecto.
	 *
	 * @return array
	 */
	public static function get() {
		static $cache = null;
		if ( null === $cache ) {
			$saved = get_option( self::OPTION, array() );
			$def   = self::defaults();
			$cache = array_merge( $def, is_array( $saved ) ? array_intersect_key( $saved, $def ) : array() );
			$list  = array_values( (array) $cache['financieras'] );
			$f     = self::normalize_financiera( $list ? $list[0] : array() );
			if ( '' === $f['nombre'] ) {
				$f['nombre'] = __( 'Financiera', 'cuotamotor' );
			}
			$cache['financieras'] = array( $f['id'] => $f );
		}
		return $cache;
	}

	/**
	 * La financiera configurada.
	 *
	 * @return array
	 */
	public static function financiera() {
		$all = self::get()['financieras'];
		return reset( $all );
	}

	/**
	 * Reemplaza {financiera} en el aviso referencial y devuelve HTML seguro.
	 *
	 * @param string $text Texto con marcadores.
	 * @param array  $fin  Financiera.
	 * @return string
	 */
	public static function render_text( $text, $fin = array() ) {
		$name = ! empty( $fin['nombre'] ) ? $fin['nombre'] : __( 'la financiera', 'cuotamotor' );
		return strtr( esc_html( $text ), array( '{financiera}' => esc_html( $name ) ) );
	}

	/**
	 * Número de WhatsApp solo con dígitos y código de país (Chile por defecto).
	 *
	 * @param string $v Número escrito por la tienda.
	 * @return string
	 */
	public static function whatsapp( $v ) {
		$d = preg_replace( '/\D/', '', (string) $v );
		if ( 9 === strlen( $d ) && '9' === $d[0] ) {
			$d = '56' . $d; // Celular chileno sin código de país.
		}
		return ( strlen( $d ) >= 8 && strlen( $d ) <= 15 ) ? $d : '';
	}

	public static function menu() {
		$cap = cuotamotor_capability();
		add_menu_page( 'CuotaMotor', 'CuotaMotor', $cap, 'cuotamotor', array( __CLASS__, 'page' ), self::MENU_ICON, 56 );
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_cuotamotor' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'cuotamotor-admin', CUOTAMOTOR_URL . 'assets/css/cuotamotor-admin.css', array(), CUOTAMOTOR_VERSION );
	}

	/**
	 * Campo de la financiera.
	 *
	 * @param string $key   Campo.
	 * @param mixed  $value Valor.
	 * @param string $type  Tipo.
	 * @param string $label Etiqueta.
	 * @param string $help  Ayuda.
	 */
	private static function fin_field( $key, $value, $type, $label, $help = '' ) {
		$name = 'cuotamotor[fin][' . $key . ']';
		echo '<p class="cuotamotor-f cuotamotor-f--' . esc_attr( $key ) . '"><label>';
		if ( 'checkbox' === $type ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $value ), true, false ) . '> ' . esc_html( $label );
		} elseif ( 'textarea' === $type ) {
			echo esc_html( $label ) . '<br><textarea rows="2" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
		} else {
			if ( is_array( $value ) ) {
				$value = implode( ', ', $value );
			}
			echo esc_html( $label ) . '<br><input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '">';
		}
		echo '</label>';
		if ( $help ) {
			echo '<span class="description">' . esc_html( $help ) . '</span>';
		}
		echo '</p>';
	}

	/**
	 * Fila de ajuste general.
	 *
	 * @param string $key   Clave.
	 * @param string $label Etiqueta.
	 * @param string $type  Tipo.
	 * @param string $help  Ayuda.
	 * @param array  $opts  Opciones para select.
	 */
	private static function row( $key, $label, $type = 'text', $help = '', $opts = array() ) {
		$s    = self::get();
		$v    = isset( $s[ $key ] ) ? $s[ $key ] : '';
		$name = 'cuotamotor[' . $key . ']';
		echo '<tr><th scope="row"><label for="cuotamotor-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'checkbox' === $type ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><label><input id="cuotamotor-' . esc_attr( $key ) . '" type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $v ), true, false ) . '> ' . esc_html( $help ) . '</label>';
			$help = '';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea id="cuotamotor-' . esc_attr( $key ) . '" class="large-text" rows="3" name="' . esc_attr( $name ) . '">' . esc_textarea( $v ) . '</textarea>';
		} elseif ( 'select' === $type ) {
			echo '<select id="cuotamotor-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $opts as $ov => $ol ) {
				echo '<option value="' . esc_attr( $ov ) . '" ' . selected( $v, $ov, false ) . '>' . esc_html( $ol ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input id="cuotamotor-' . esc_attr( $key ) . '" class="regular-text" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $v ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( cuotamotor_capability() ) ) {
			return;
		}
		$s   = self::get();
		$f   = self::financiera();
		$dec = function ( $v ) {
			return str_replace( '.', ',', (string) $v );
		};
		echo '<div class="wrap cuotamotor-admin"><h1>' . esc_html__( 'CuotaMotor: simulador de crédito', 'cuotamotor' ) . '</h1>';
		$saved_key = 'cuotamotor_saved_' . get_current_user_id();
		if ( get_transient( $saved_key ) ) {
			delete_transient( $saved_key );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Ajustes guardados.', 'cuotamotor' ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'La cuota, la CAE y el costo total del crédito se calculan en el sitio con los valores de la financiera. Son referenciales: la financiera entrega los valores oficiales. La ley chilena (Ley 19.496, art. 17 G) exige mostrar la CAE junto a toda cuota o tasa publicada; el simulador la muestra siempre.', 'cuotamotor' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'cuotamotor_save' );
		echo '<input type="hidden" name="action" value="cuotamotor_save">';
		echo '<input type="hidden" name="cuotamotor[fin][id]" value="' . esc_attr( $f['id'] ) . '">';

		echo '<h2>' . esc_html__( 'Financiera', 'cuotamotor' ) . '</h2>';
		echo '<fieldset class="cuotamotor-fin"><div class="cuotamotor-grid">';
		self::fin_field( 'nombre', $f['nombre'], 'text', __( 'Nombre visible', 'cuotamotor' ) );
		self::fin_field( 'tasa', $dec( $f['tasa'] ), 'text', __( 'Tasa de interés mensual (%)', 'cuotamotor' ), __( 'Ej.: 1,67 = 1,67% mensual.', 'cuotamotor' ) );
		self::fin_field( 'plazos', $f['plazos'], 'text', __( 'Plazos en meses', 'cuotamotor' ), __( 'Separados por coma. Ej.: 12, 24, 36', 'cuotamotor' ) );
		self::fin_field( 'pie_min', $dec( $f['pie_min'] ), 'text', __( 'Pie mínimo (% del precio)', 'cuotamotor' ) );
		self::fin_field( 'gastos', $f['gastos'], 'text', __( 'Gastos operacionales ($)', 'cuotamotor' ), __( 'Notaría, inscripción u otros que se suman al crédito.', 'cuotamotor' ) );
		self::fin_field( 'seguro', $dec( $f['seguro'] ), 'text', __( 'Seguros mensuales (% del monto)', 'cuotamotor' ), __( 'Ej.: desgravamen 0,05. Se suma a cada cuota.', 'cuotamotor' ) );
		self::fin_field( 'ite', $f['ite'], 'checkbox', __( 'Incluir impuesto de timbres y estampillas (0,066% mensual, tope 0,8%)', 'cuotamotor' ) );
		self::fin_field( 'nota', $f['nota'], 'textarea', __( 'Nota interna (fuente de la tasa)', 'cuotamotor' ) );
		echo '</div></fieldset>';

		echo '<h2>' . esc_html__( 'Dónde se muestra', 'cuotamotor' ) . '</h2><table class="form-table" role="presentation">';
		self::row(
			'mostrar',
			__( 'Mostrar el simulador', 'cuotamotor' ),
			'select',
			__( 'También puedes usar el código corto [cuotamotor] o [cuotamotor producto="123"] en cualquier página.', 'cuotamotor' ),
			array(
				'auto_precio' => __( 'En productos con "precio con financiamiento"', 'cuotamotor' ),
				'auto_todos'  => __( 'En todos los productos con precio', 'cuotamotor' ),
				'shortcode'   => __( 'Solo donde ponga el código corto', 'cuotamotor' ),
			)
		);
		$cats = taxonomy_exists( 'product_cat' ) ? get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		) : array();
		if ( $cats && ! is_wp_error( $cats ) ) {
			echo '<tr><th scope="row">' . esc_html__( 'Solo en estas categorías', 'cuotamotor' ) . '</th><td><fieldset class="cuotamotor-cats">';
			echo '<input type="hidden" name="cuotamotor[categorias][]" value="">';
			foreach ( $cats as $c ) {
				echo '<label><input type="checkbox" name="cuotamotor[categorias][]" value="' . (int) $c->term_id . '" ' . checked( in_array( (int) $c->term_id, array_map( 'intval', (array) $s['categorias'] ), true ), true, false ) . '> ' . esc_html( $c->name ) . '</label>';
			}
			echo '<p class="description">' . esc_html__( 'Sin marcar ninguna, se muestra en todas.', 'cuotamotor' ) . '</p></fieldset></td></tr>';
		}
		self::row( 'meta_precio', __( 'Leer "precio con financiamiento" de otro campo', 'cuotamotor' ), 'text', __( 'Avanzado: clave de un campo personalizado que ya tenga el precio (ej. de otro plugin). Se usa cuando el producto no tiene el campo de CuotaMotor.', 'cuotamotor' ) );
		self::row( 'meta_lista', __( 'Leer "precio lista" de otro campo', 'cuotamotor' ) );
		self::row( 'meta_bono', __( 'Leer "bono" de otro campo', 'cuotamotor' ) );
		self::row( 'mostrar_desde', __( 'Cuota "desde" en la ficha', 'cuotamotor' ), 'checkbox', __( 'Mostrar la cuota más baja en el recuadro de precio, siempre con su CAE y costo total.', 'cuotamotor' ) );
		echo '</table>';

		echo '<h2>' . esc_html__( 'Textos y apariencia', 'cuotamotor' ) . '</h2><table class="form-table" role="presentation">';
		self::row( 'etiqueta_lista', __( 'Etiqueta precio lista', 'cuotamotor' ) );
		self::row( 'etiqueta_financiado', __( 'Etiqueta precio con financiamiento', 'cuotamotor' ), 'text', __( 'Ej.: "Con crédito", o el nombre de la financiera si ella lo autoriza.', 'cuotamotor' ) );
		self::row( 'etiqueta_bono', __( 'Etiqueta bono', 'cuotamotor' ) );
		self::row( 'texto_boton', __( 'Texto del botón', 'cuotamotor' ) );
		self::row( 'titulo_ventana', __( 'Título de la ventana', 'cuotamotor' ) );
		self::row(
			'tema',
			__( 'Colores de la ventana', 'cuotamotor' ),
			'select',
			'',
			array(
				'claro'  => __( 'Claro', 'cuotamotor' ),
				'oscuro' => __( 'Oscuro', 'cuotamotor' ),
			)
		);
		self::row( 'color', __( 'Color de marca', 'cuotamotor' ), 'color', __( 'Botones de la ventana y botón "Calcular cuota" al pasar el mouse.', 'cuotamotor' ) );
		self::row( 'texto_referencial', __( 'Aviso de valor referencial', 'cuotamotor' ), 'textarea', __( 'Marcadores: {financiera}.', 'cuotamotor' ) );
		echo '</table>';

		echo '<h2>' . esc_html__( 'Solicitud por WhatsApp o correo', 'cuotamotor' ) . '</h2>';
		echo '<p>' . esc_html__( 'Al terminar la simulación el cliente ve botones que abren su WhatsApp o su correo con un mensaje listo para tu tienda. El plugin no guarda sus datos.', 'cuotamotor' ) . '</p><table class="form-table" role="presentation">';
		self::row( 'contacto_whatsapp', __( 'WhatsApp de la tienda', 'cuotamotor' ), 'text', __( 'Con código de país. Ej.: +56 9 1234 5678. Vacío: no se muestra el botón de WhatsApp.', 'cuotamotor' ) );
		self::row( 'contacto_correo', __( 'Correo de la tienda', 'cuotamotor' ), 'email', __( 'Vacío: no se muestra el botón de correo.', 'cuotamotor' ) );
		self::row( 'texto_mensaje', __( 'Mensaje que se envía', 'cuotamotor' ), 'textarea', __( 'Marcadores: {producto}, {financiera}, {pie}, {cuotas}, {cuota}, {cae}, {ctc}.', 'cuotamotor' ) );
		echo '</table>';

		submit_button( __( 'Guardar ajustes', 'cuotamotor' ) );
		echo '</form>';

		echo '<div class="cuotamotor-pro"><h2>' . esc_html__( 'CuotaMotor Pro', 'cuotamotor' ) . '</h2>';
		echo '<p>' . esc_html__( 'Para concesionarios que trabajan con varias financieras: elige la financiera por producto, ofrece crédito con cuota final, recibe solicitudes de preaprobación con RUT validado guardadas en WordPress, con aviso por correo, descarga en CSV y textos de consentimiento de la Ley 21.719.', 'cuotamotor' ) . '</p>';
		echo '<p><a href="' . esc_url( CUOTAMOTOR_PRO_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Conocer CuotaMotor Pro', 'cuotamotor' ) . '</a></p></div>';
		echo '</div>';
	}

	/**
	 * Guarda los ajustes. Cada campo se lee por separado de $_POST, se limpia
	 * apenas entra y se valida contra los valores permitidos. Solo se guardan
	 * las claves conocidas.
	 */
	public static function save() {
		if ( ! current_user_can( cuotamotor_capability() ) ) {
			wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'cuotamotor' ), 403 );
		}
		check_admin_referer( 'cuotamotor_save' );

		$def = self::defaults();
		$out = array();

		// Dónde se muestra.
		$mostrar        = isset( $_POST['cuotamotor']['mostrar'] ) ? sanitize_key( wp_unslash( $_POST['cuotamotor']['mostrar'] ) ) : '';
		$out['mostrar'] = in_array( $mostrar, array( 'auto_precio', 'auto_todos', 'shortcode' ), true ) ? $mostrar : 'auto_precio';

		$categorias = array();
		if ( isset( $_POST['cuotamotor']['categorias'] ) && is_array( $_POST['cuotamotor']['categorias'] ) ) {
			$categorias = array_map( 'absint', wp_unslash( $_POST['cuotamotor']['categorias'] ) );
		}
		// Solo categorías de producto que existen.
		$categorias        = array_filter(
			array_unique( $categorias ),
			function ( $id ) {
				return $id > 0 && taxonomy_exists( 'product_cat' ) && term_exists( $id, 'product_cat' );
			}
		);
		$out['categorias'] = array_values( $categorias );

		$out['mostrar_desde'] = ( isset( $_POST['cuotamotor']['mostrar_desde'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['cuotamotor']['mostrar_desde'] ) ) ) ? 1 : 0;

		// Claves de campos personalizados: solo letras, números, guion y guion bajo.
		foreach ( array( 'meta_lista', 'meta_precio', 'meta_bono' ) as $k ) {
			$v         = isset( $_POST['cuotamotor'][ $k ] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor'][ $k ] ) ) : '';
			$out[ $k ] = substr( (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', $v ), 0, 191 );
		}

		// Textos de una línea.
		foreach ( array( 'etiqueta_lista', 'etiqueta_financiado', 'etiqueta_bono', 'texto_boton', 'titulo_ventana' ) as $k ) {
			$v         = isset( $_POST['cuotamotor'][ $k ] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor'][ $k ] ) ) : '';
			$out[ $k ] = '' !== trim( $v ) ? $v : $def[ $k ];
		}

		// Textos de varias líneas.
		foreach ( array( 'texto_referencial', 'texto_mensaje' ) as $k ) {
			$v         = isset( $_POST['cuotamotor'][ $k ] ) ? sanitize_textarea_field( wp_unslash( $_POST['cuotamotor'][ $k ] ) ) : '';
			$out[ $k ] = '' !== trim( $v ) ? $v : $def[ $k ];
		}

		// Apariencia.
		$tema        = isset( $_POST['cuotamotor']['tema'] ) ? sanitize_key( wp_unslash( $_POST['cuotamotor']['tema'] ) ) : '';
		$out['tema'] = in_array( $tema, array( 'claro', 'oscuro' ), true ) ? $tema : 'claro';

		$color        = isset( $_POST['cuotamotor']['color'] ) ? sanitize_hex_color( wp_unslash( $_POST['cuotamotor']['color'] ) ) : '';
		$out['color'] = $color ? $color : $def['color'];

		// Contacto.
		$wa                       = isset( $_POST['cuotamotor']['contacto_whatsapp'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor']['contacto_whatsapp'] ) ) : '';
		$out['contacto_whatsapp'] = '' !== self::whatsapp( $wa ) ? $wa : '';

		$correo                 = isset( $_POST['cuotamotor']['contacto_correo'] ) ? sanitize_email( wp_unslash( $_POST['cuotamotor']['contacto_correo'] ) ) : '';
		$out['contacto_correo'] = is_email( $correo ) ? $correo : '';

		// Financiera: solo los campos conocidos, cada uno limpiado aquí y validado en normalize_financiera().
		$fin = array(
			'id'      => isset( $_POST['cuotamotor']['fin']['id'] ) ? sanitize_title( wp_unslash( $_POST['cuotamotor']['fin']['id'] ) ) : '',
			'nombre'  => isset( $_POST['cuotamotor']['fin']['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor']['fin']['nombre'] ) ) : '',
			'tasa'    => isset( $_POST['cuotamotor']['fin']['tasa'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor']['fin']['tasa'] ) ) : '',
			'plazos'  => isset( $_POST['cuotamotor']['fin']['plazos'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor']['fin']['plazos'] ) ) : '',
			'pie_min' => isset( $_POST['cuotamotor']['fin']['pie_min'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor']['fin']['pie_min'] ) ) : '',
			'gastos'  => isset( $_POST['cuotamotor']['fin']['gastos'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor']['fin']['gastos'] ) ) : '',
			'seguro'  => isset( $_POST['cuotamotor']['fin']['seguro'] ) ? sanitize_text_field( wp_unslash( $_POST['cuotamotor']['fin']['seguro'] ) ) : '',
			'ite'     => ( isset( $_POST['cuotamotor']['fin']['ite'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['cuotamotor']['fin']['ite'] ) ) ) ? 1 : 0,
			'nota'    => isset( $_POST['cuotamotor']['fin']['nota'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cuotamotor']['fin']['nota'] ) ) : '',
		);
		$fin = self::normalize_financiera( $fin );
		if ( '' === $fin['nombre'] ) {
			$fin['nombre'] = __( 'Financiera', 'cuotamotor' );
		}
		$out['financieras'] = array( $fin );

		update_option( self::OPTION, $out, false );
		set_transient( 'cuotamotor_saved_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=cuotamotor' ) );
		exit;
	}
}
