<?php
/**
 * Third-party cache detection and purge adapters.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

use RuntimeException;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detects supported cache layers and invokes their public APIs.
 */
final class Cache {

	/**
	 * Return adapter definitions.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function adapters() {
		$adapters = array(
			'litespeed'      => array(
				'label'  => 'LiteSpeed Cache',
				'detect' => static function () {
					return defined( 'LSCWP_V' ) || class_exists( '\\LiteSpeed\\Purge' );
				},
				'purge'  => static function () {
					do_action( 'litespeed_purge_all' );
				},
			),
			'wp_rocket'      => array(
				'label'  => 'WP Rocket',
				'detect' => static function () {
					return function_exists( 'rocket_clean_domain' );
				},
				'purge'  => static function () {
					rocket_clean_domain();
				},
			),
			'w3_total_cache' => array(
				'label'  => 'W3 Total Cache',
				'detect' => static function () {
					return function_exists( 'w3tc_flush_all' );
				},
				'purge'  => static function () {
					w3tc_flush_all();
				},
			),
			'wp_super_cache' => array(
				'label'  => 'WP Super Cache',
				'detect' => static function () {
					return function_exists( 'wp_cache_clear_cache' );
				},
				'purge'  => static function () {
					wp_cache_clear_cache();
				},
			),
			'flyingpress'    => array(
				'label'  => 'FlyingPress',
				'detect' => static function () {
					return is_callable( array( '\\FlyingPress\\Purge', 'purge_everything' ) );
				},
				'purge'  => static function () {
					\FlyingPress\Purge::purge_everything();
				},
			),
			'breeze'         => array(
				'label'  => 'Breeze',
				'detect' => static function () {
					return defined( 'BREEZE_VERSION' ) || class_exists( 'Breeze_Admin' ) || class_exists( 'Breeze_PurgeCache' );
				},
				'purge'  => static function () {
					if ( is_callable( array( 'Breeze_PurgeCache', 'breeze_cache_flush' ) ) ) {
						call_user_func( array( 'Breeze_PurgeCache', 'breeze_cache_flush' ) );
						return;
					}

					if ( has_action( 'breeze_clear_all_cache' ) ) {
						do_action( 'breeze_clear_all_cache' );
						return;
					}

					throw new RuntimeException( esc_html__( 'Breeze is active, but its public purge API is unavailable.', 'velocity-optimizer' ) );
				},
			),
			'siteground'     => array(
				'label'  => 'SiteGround Speed Optimizer',
				'detect' => static function () {
					return function_exists( 'sg_cachepress_purge_cache' );
				},
				'purge'  => static function () {
					sg_cachepress_purge_cache();
				},
			),
			'nitropack'      => array(
				'label'  => 'NitroPack',
				'detect' => static function () {
					return function_exists( 'nitropack_sdk_purge' );
				},
				'purge'  => static function () {
					nitropack_sdk_purge( null, null, 'Velocity Optimizer manual purge' );
				},
			),
			'autoptimize'    => array(
				'label'  => 'Autoptimize',
				'detect' => static function () {
					return is_callable( array( 'autoptimizeCache', 'clearall' ) );
				},
				'purge'  => static function () {
					autoptimizeCache::clearall();
				},
			),
			'hummingbird'    => array(
				'label'  => 'Hummingbird',
				'detect' => static function () {
					return defined( 'WPHB_VERSION' ) || has_action( 'wphb_clear_page_cache' );
				},
				'purge'  => static function () {
					if ( ! has_action( 'wphb_clear_page_cache' ) ) {
						throw new RuntimeException( esc_html__( 'Hummingbird is active, but its purge hook is unavailable.', 'velocity-optimizer' ) );
					}
					do_action( 'wphb_clear_page_cache' );
				},
			),
			'wp_optimize'    => array(
				'label'  => 'WP-Optimize Cache',
				'detect' => static function () {
					return defined( 'WPO_VERSION' ) || has_action( 'wpo_purge_all_cache' );
				},
				'purge'  => static function () {
					if ( ! has_action( 'wpo_purge_all_cache' ) ) {
						throw new RuntimeException( esc_html__( 'WP-Optimize is active, but its purge hook is unavailable.', 'velocity-optimizer' ) );
					}
					do_action( 'wpo_purge_all_cache' );
				},
			),
			'object_cache'   => array(
				'label'  => __( 'Persistent Object Cache', 'velocity-optimizer' ),
				'detect' => static function () {
					return function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache();
				},
				'purge'  => static function () {
					if ( ! wp_cache_flush() ) {
						throw new RuntimeException( esc_html__( 'The object-cache backend did not confirm the flush.', 'velocity-optimizer' ) );
					}
				},
			),
		);

		return apply_filters( 'velocity_optimizer_cache_adapters', $adapters );
	}

	/**
	 * Return detected cache adapter metadata without purging.
	 *
	 * @return array<string,array<string,string>>
	 */
	public function detected() {
		$detected = array();

		foreach ( $this->adapters() as $key => $adapter ) {
			try {
				$is_detected = is_callable( $adapter['detect'] ) && call_user_func( $adapter['detect'] );
			} catch ( Throwable $error ) {
				$is_detected = false;
			}

			if ( $is_detected ) {
				$detected[ sanitize_key( $key ) ] = array(
					'key'   => sanitize_key( $key ),
					'label' => sanitize_text_field( $adapter['label'] ),
				);
			}
		}

		return $detected;
	}

	/**
	 * Purge all detected supported cache layers.
	 *
	 * @return array<string,mixed>
	 * @throws RuntimeException When an adapter has no callable purge method; caught internally per adapter.
	 */
	public function purge_all() {
		$started = microtime( true );
		$results = array();
		$success = 0;
		$failed  = 0;

		foreach ( $this->adapters() as $key => $adapter ) {
			try {
				if ( ! is_callable( $adapter['detect'] ) || ! call_user_func( $adapter['detect'] ) ) {
					continue;
				}

				if ( ! is_callable( $adapter['purge'] ) ) {
					throw new RuntimeException( esc_html__( 'The cache adapter has no callable purge method.', 'velocity-optimizer' ) );
				}

				call_user_func( $adapter['purge'] );
				$results[] = array(
					'key'     => sanitize_key( $key ),
					'label'   => sanitize_text_field( $adapter['label'] ),
					'success' => true,
					'message' => __( 'Purged successfully.', 'velocity-optimizer' ),
				);
				++$success;
			} catch ( Throwable $error ) {
				$results[] = array(
					'key'     => sanitize_key( $key ),
					'label'   => sanitize_text_field( $adapter['label'] ),
					'success' => false,
					'message' => sanitize_text_field( $error->getMessage() ),
				);
				++$failed;
			}
		}

		$duration = round( ( microtime( true ) - $started ) * 1000, 2 );

		if ( 0 === count( $results ) ) {
			$status  = 'no_cache';
			$message = __( 'No supported cache plugin or persistent object cache was detected.', 'velocity-optimizer' );
		} elseif ( $success > 0 && 0 === $failed ) {
			$status  = 'success';
			$message = __( 'Every detected cache layer was purged successfully.', 'velocity-optimizer' );
		} elseif ( $success > 0 ) {
			$status  = 'partial';
			$message = __( 'Some cache layers were purged, but at least one adapter reported an error.', 'velocity-optimizer' );
		} else {
			$status  = 'error';
			$message = __( 'The detected cache layer could not be purged.', 'velocity-optimizer' );
		}

		delete_transient( Health::SNAPSHOT_TRANSIENT );
		do_action( 'velocity_optimizer_after_cache_purge', $results, $status );

		return array(
			'status'      => $status,
			'message'     => $message,
			'purged'      => $success,
			'failed'      => $failed,
			'duration_ms' => $duration,
			'results'     => $results,
		);
	}
}
