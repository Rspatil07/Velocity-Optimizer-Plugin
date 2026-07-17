<?php
/**
 * Reusable presentation and data helpers.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless helper methods.
 */
final class Helpers {

	/**
	 * Format a byte count using WordPress units.
	 *
	 * @param int|float $bytes Byte count.
	 * @return string
	 */
	public static function format_bytes( $bytes ) {
		return size_format( max( 0, (float) $bytes ), 2 );
	}

	/**
	 * Format milliseconds as a readable duration.
	 *
	 * @param int|float $milliseconds Duration in milliseconds.
	 * @return string
	 */
	public static function format_duration( $milliseconds ) {
		$milliseconds = max( 0, (float) $milliseconds );

		if ( $milliseconds < 1000 ) {
			return number_format_i18n( $milliseconds, 0 ) . ' ms';
		}

		return number_format_i18n( $milliseconds / 1000, 2 ) . ' s';
	}

	/**
	 * Sanitize a value before placing it in a spreadsheet cell.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;

		if ( preg_match( '/^[=+\-@]/', $value ) ) {
			$value = "'" . $value;
		}

		return $value;
	}

	/**
	 * Return a fixed, accessible inline SVG icon.
	 *
	 * @param string $name Icon key.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'revision'   => '<path d="M4 7v5h5M5.6 16A8 8 0 1 0 6 6.3L4 8"/><path d="M12 8v4l3 2"/>',
			'draft'      => '<path d="M4 4h10l4 4v12H4z"/><path d="M14 4v5h5M8 13h6M8 17h4"/>',
			'trash'      => '<path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5"/>',
			'meta'       => '<path d="M4 5h16v14H4zM4 10h16M9 5v14"/>',
			'comment'    => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 13h5"/>',
			'trackback'  => '<path d="M8 12a4 4 0 0 1 4-4h3M12 16a4 4 0 0 1-4-4V9"/><path d="m13 5 3 3-3 3M11 19l-3-3 3-3"/>',
			'transient'  => '<path d="M12 3v3M12 18v3M3 12h3M18 12h3"/><circle cx="12" cy="12" r="5"/><path d="m12 9 2 3-2 3"/>',
			'database'   => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
			'cache'      => '<path d="M20 7v5h-5M4 17v-5h5"/><path d="M18.4 9A7 7 0 0 0 6 6.4L4 9M5.6 15A7 7 0 0 0 18 17.6l2-2.6"/>',
			'shield'     => '<path d="M12 3 5 6v5c0 4.6 2.8 8 7 10 4.2-2 7-5.4 7-10V6z"/><path d="m9 12 2 2 4-5"/>',
			'chart'      => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
			'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'settings'   => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1l2-1.5-2-3.4-2.4 1a8 8 0 0 0-1.7-1L14.5 3h-5L9 6.1a8 8 0 0 0-1.7 1l-2.4-1-2 3.4L5 11a7 7 0 0 0 0 2l-2.1 1.5 2 3.4 2.4-1a8 8 0 0 0 1.7 1l.5 3.1h5l.5-3.1a8 8 0 0 0 1.7-1l2.4 1 2-3.4L19 13a7 7 0 0 0 .1-1z"/>',
			'check'      => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
			'warning'    => '<path d="M12 3 2.5 20h19z"/><path d="M12 9v5M12 17h.01"/>',
		);

		$path = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['check'];

		return '<svg class="vo-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
	}

	/**
	 * Allow only the attributes used by fixed inline SVG icons.
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function svg_kses() {
		return array(
			'svg'     => array(
				'class'           => true,
				'viewbox'         => true,
				'aria-hidden'      => true,
				'focusable'       => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
			'path'    => array( 'd' => true ),
			'circle'  => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
			'ellipse' => array(
				'cx' => true,
				'cy' => true,
				'rx' => true,
				'ry' => true,
			),
		);
	}
}

