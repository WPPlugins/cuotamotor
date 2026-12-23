<?php
/**
 * Cálculo referencial de cuotas, CAE y costo total del crédito.
 *
 * Sin dependencias de WordPress: se puede probar con PHP de línea de comandos.
 * El mismo cálculo está en assets/js/cuotamotor.js; si cambia uno, cambiar el otro.
 *
 * - Monto bruto del crédito: M = (monto líquido + gastos) / (1 - impuesto de timbres).
 *   Impuesto de timbres y estampillas: 0,066% por mes de plazo con tope de 0,8%.
 * - Cuota francesa: M · i / (1 - (1 + i)^-n), más seguro mensual (% de M).
 * - Crédito con cuota final: la cuota final (B, % del precio) se paga en el mes n+1;
 *   las n cuotas amortizan M - B / (1 + i)^(n+1).
 * - CAE: tasa mensual que iguala el monto líquido recibido con todos los pagos, por 12
 *   (no capitalizada), como define la normativa chilena.
 * - Costo total del crédito (CTC): suma de todos los pagos (n cuotas + cuota final).
 *
 * @package CuotaMotor
 */

defined( 'ABSPATH' ) || exit;

class CuotaMotor_Calc {

	const ITE_MENSUAL = 0.00066;
	const ITE_TOPE    = 0.008;

	/**
	 * Tasa del impuesto de timbres y estampillas para un plazo en meses.
	 *
	 * @param int $n Meses.
	 * @return float
	 */
	public static function ite_rate( $n ) {
		return min( self::ITE_MENSUAL * max( 1, (int) $n ), self::ITE_TOPE );
	}

	/**
	 * Simula un crédito.
	 *
	 * @param array $fin    Financiera normalizada (ver CuotaMotor_Settings::normalize_financiera()).
	 * @param float $precio Precio de venta con financiamiento.
	 * @param float $pie    Pie en pesos.
	 * @param int   $n      Número de cuotas.
	 * @return array
	 */
	public static function simulate( $fin, $precio, $pie, $n ) {
		$precio = (float) $precio;
		$pie    = (float) $pie;
		$n      = (int) $n;
		$out    = array(
			'ok'       => false,
			'error'    => '',
			'n'        => $n,
			'precio'   => $precio,
			'pie'      => $pie,
			'liquido'  => 0,
			'gastos'   => 0,
			'impuesto' => 0,
			'monto'    => 0,
			'cuota'    => null,
			'seguro'   => 0,
			'ctc'      => null,
			'cae'      => null,
			'tasa'     => (float) $fin['tasa'],
		);

		$plazos = $fin['plazos'];
		if ( $precio <= 0 ) {
			$out['error'] = 'precio';
			return $out;
		}
		if ( ! in_array( $n, array_map( 'intval', (array) $plazos ), true ) || $n < 1 ) {
			$out['error'] = 'plazo';
			return $out;
		}
		if ( $pie < 0 || $pie >= $precio ) {
			$out['error'] = 'pie_max';
			return $out;
		}
		if ( $pie + 0.5 < self::pie_minimo( $fin, $precio ) ) {
			$out['error'] = 'pie_min';
			return $out;
		}

		$i       = max( 0, (float) $fin['tasa'] ) / 100;
		$liquido = $precio - $pie;
		$gastos  = max( 0, (float) $fin['gastos'] );
		$t       = empty( $fin['ite'] ) ? 0 : self::ite_rate( $n );
		$monto   = ( $liquido + $gastos ) / ( 1 - $t );
		$imp     = $monto * $t;
		$seguro  = $monto * max( 0, (float) $fin['seguro'] ) / 100;

		$out['liquido']  = $liquido;
		$out['gastos']   = $gastos;
		$out['impuesto'] = $imp;
		$out['monto']    = $monto;
		$out['seguro']   = $seguro;

		$cuota = $i > 0 ? $monto * $i / ( 1 - pow( 1 + $i, -$n ) ) : $monto / $n;
		$cuota = $cuota + $seguro;

		$out['cuota'] = $cuota;
		$out['ctc']   = $cuota * $n;
		$out['cae']   = self::cae( $liquido, $cuota, $n );
		$out['ok']    = true;
		return $out;
	}

	/**
	 * Pie mínimo en pesos.
	 *
	 * @param array $fin    Financiera.
	 * @param float $precio Precio.
	 * @return float
	 */
	public static function pie_minimo( $fin, $precio ) {
		return (float) $precio * max( 0, (float) $fin['pie_min'] ) / 100;
	}

	/**
	 * CAE en % anual: tasa mensual r que iguala el monto recibido con los pagos, por 12.
	 *
	 * @param float $recibido Monto líquido que recibe el cliente.
	 * @param float $cuota    Cuota mensual (con seguros).
	 * @param int   $n        Número de cuotas.
	 * @return float
	 */
	public static function cae( $recibido, $cuota, $n ) {
		$pv = function ( $r ) use ( $cuota, $n ) {
			$s = 0;
			for ( $k = 1; $k <= $n; $k++ ) {
				$s += $cuota / pow( 1 + $r, $k );
			}
			return $s;
		};
		if ( $pv( 0 ) <= $recibido ) {
			return 0.0;
		}
		$lo = 0.0;
		$hi = 1.0;
		while ( $pv( $hi ) > $recibido && $hi < 64 ) {
			$hi *= 2;
		}
		for ( $k = 0; $k < 200; $k++ ) {
			$mid = ( $lo + $hi ) / 2;
			if ( $pv( $mid ) > $recibido ) {
				$lo = $mid;
			} else {
				$hi = $mid;
			}
		}
		return ( $lo + $hi ) / 2 * 12 * 100;
	}
}
