<?php
/**
 * Database analysis and cleanup operations.
 *
 * @package VelocityOptimizer
 */

namespace VelocityOptimizer;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
/**
 * Performs direct, bounded database maintenance operations.
 *
 * This class intentionally issues direct, uncached SQL: it exists to clean and
 * measure core tables in bulk, which is outside the scope of the WP object
 * cache and the Options/Post APIs. Every interpolated identifier (column or
 * table name) is checked against a hardcoded allow-list before use, and every
 * value is passed through $wpdb->prepare() placeholders.
 */
final class Database {

	/**
	 * Per-site lock option.
	 */
	const LOCK_OPTION = 'velocity_optimizer_cleanup_lock';

	/**
	 * Return stable cleanup module keys.
	 *
	 * @return array<int,string>
	 */
	public static function module_keys() {
		return array(
			'post_revisions',
			'auto_drafts',
			'trashed_posts',
			'orphaned_post_meta',
			'spam_comments',
			'trashed_comments',
			'trackbacks',
			'pingbacks',
			'expired_transients',
			'all_transients',
			'optimize_tables',
		);
	}

	/**
	 * Return module presentation and safety metadata.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_modules() {
		return array(
			'post_revisions'     => array(
				'label'       => __( 'Post Revisions', 'velocity-optimizer' ),
				'description' => __( 'Removes historical post and page revisions while keeping the published content.', 'velocity-optimizer' ),
				'icon'        => 'revision',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'auto_drafts'        => array(
				'label'       => __( 'Auto Drafts', 'velocity-optimizer' ),
				'description' => __( 'Deletes abandoned drafts generated automatically by WordPress.', 'velocity-optimizer' ),
				'icon'        => 'draft',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'trashed_posts'      => array(
				'label'       => __( 'Trashed Posts', 'velocity-optimizer' ),
				'description' => __( 'Permanently removes posts, pages, and custom content currently in the trash.', 'velocity-optimizer' ),
				'icon'        => 'trash',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'orphaned_post_meta' => array(
				'label'       => __( 'Orphaned Post Meta', 'velocity-optimizer' ),
				'description' => __( 'Removes metadata whose parent post no longer exists.', 'velocity-optimizer' ),
				'icon'        => 'meta',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'spam_comments'      => array(
				'label'       => __( 'Spam Comments', 'velocity-optimizer' ),
				'description' => __( 'Permanently removes comments already marked as spam and their metadata.', 'velocity-optimizer' ),
				'icon'        => 'comment',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'trashed_comments'   => array(
				'label'       => __( 'Trashed Comments', 'velocity-optimizer' ),
				'description' => __( 'Permanently removes comments in the trash and their metadata.', 'velocity-optimizer' ),
				'icon'        => 'trash',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'trackbacks'         => array(
				'label'       => __( 'Trackbacks', 'velocity-optimizer' ),
				'description' => __( 'Removes legacy trackback entries that are rarely useful on modern sites.', 'velocity-optimizer' ),
				'icon'        => 'trackback',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'pingbacks'          => array(
				'label'       => __( 'Pingbacks', 'velocity-optimizer' ),
				'description' => __( 'Removes pingback comment records and their associated metadata.', 'velocity-optimizer' ),
				'icon'        => 'trackback',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'expired_transients' => array(
				'label'       => __( 'Expired Transients', 'velocity-optimizer' ),
				'description' => __( 'Deletes temporary option records whose expiry time has passed.', 'velocity-optimizer' ),
				'icon'        => 'transient',
				'dangerous'   => false,
				'scheduled'   => true,
			),
			'all_transients'     => array(
				'label'       => __( 'All Transients', 'velocity-optimizer' ),
				'description' => __( 'Deletes expired and active database transients. Plugins will regenerate needed values.', 'velocity-optimizer' ),
				'icon'        => 'transient',
				'dangerous'   => true,
				'scheduled'   => false,
			),
			'optimize_tables'    => array(
				'label'       => __( 'Optimize Database Tables', 'velocity-optimizer' ),
				'description' => __( 'Reclaims free table space using the database engine’s native optimisation command.', 'velocity-optimizer' ),
				'icon'        => 'database',
				'dangerous'   => true,
				'scheduled'   => false,
			),
		);
	}

	/**
	 * Get all cleanup counts using grouped queries.
	 *
	 * @param array<int,array<string,mixed>>|null $table_analysis Optional existing table analysis.
	 * @return array<string,int>
	 */
	public function get_counts( $table_analysis = null ) {
		global $wpdb;

		$counts = array_fill_keys( self::module_keys(), 0 );

		$post_counts = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					SUM(CASE WHEN post_type = %s THEN 1 ELSE 0 END) AS revisions,
					SUM(CASE WHEN post_status = %s THEN 1 ELSE 0 END) AS auto_drafts,
					SUM(CASE WHEN post_status = %s THEN 1 ELSE 0 END) AS trashed
				FROM {$wpdb->posts}",
				'revision',
				'auto-draft',
				'trash'
			),
			ARRAY_A
		);

		if ( is_array( $post_counts ) ) {
			$counts['post_revisions'] = absint( $post_counts['revisions'] );
			$counts['auto_drafts']    = absint( $post_counts['auto_drafts'] );
			$counts['trashed_posts']  = absint( $post_counts['trashed'] );
		}

		$comment_counts = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					SUM(CASE WHEN comment_approved = %s THEN 1 ELSE 0 END) AS spam,
					SUM(CASE WHEN comment_approved = %s THEN 1 ELSE 0 END) AS trashed,
					SUM(CASE WHEN comment_type = %s THEN 1 ELSE 0 END) AS trackbacks,
					SUM(CASE WHEN comment_type = %s THEN 1 ELSE 0 END) AS pingbacks
				FROM {$wpdb->comments}",
				'spam',
				'trash',
				'trackback',
				'pingback'
			),
			ARRAY_A
		);

		if ( is_array( $comment_counts ) ) {
			$counts['spam_comments']    = absint( $comment_counts['spam'] );
			$counts['trashed_comments'] = absint( $comment_counts['trashed'] );
			$counts['trackbacks']       = absint( $comment_counts['trackbacks'] );
			$counts['pingbacks']        = absint( $comment_counts['pingbacks'] );
		}

		$counts['orphaned_post_meta'] = absint(
			$wpdb->get_var(
				"SELECT COUNT(pm.meta_id)
				FROM {$wpdb->postmeta} pm
				LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE p.ID IS NULL"
			)
		);

		$transient_prefix = $wpdb->esc_like( '_transient_' ) . '%';
		$timeout_prefix   = $wpdb->esc_like( '_transient_timeout_' ) . '%';
		$transient_counts = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					SUM(CASE WHEN option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d THEN 1 ELSE 0 END) AS expired,
					SUM(CASE WHEN option_name LIKE %s AND option_name NOT LIKE %s THEN 1 ELSE 0 END) AS total
				FROM {$wpdb->options}",
				$timeout_prefix,
				time(),
				$transient_prefix,
				$timeout_prefix
			),
			ARRAY_A
		);

		if ( is_array( $transient_counts ) ) {
			$counts['expired_transients'] = absint( $transient_counts['expired'] );
			$counts['all_transients']     = absint( $transient_counts['total'] );
		}

		$tables = is_array( $table_analysis ) ? $table_analysis : $this->get_table_analysis();

		foreach ( $tables as $table ) {
			if ( $table['overhead_bytes'] > 0 ) {
				++$counts['optimize_tables'];
			}
		}

		return $counts;
	}

	/**
	 * Get the current count for one module.
	 *
	 * @param string $module Module key.
	 * @return int
	 */
	public function get_count( $module ) {
		global $wpdb;

		switch ( $module ) {
			case 'post_revisions':
				return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = %s", 'revision' ) ) );
			case 'auto_drafts':
				return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = %s", 'auto-draft' ) ) );
			case 'trashed_posts':
				return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = %s", 'trash' ) ) );
			case 'orphaned_post_meta':
				return absint( $wpdb->get_var( "SELECT COUNT(pm.meta_id) FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL" ) );
			case 'spam_comments':
				return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_approved = %s", 'spam' ) ) );
			case 'trashed_comments':
				return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_approved = %s", 'trash' ) ) );
			case 'trackbacks':
				return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_type = %s", 'trackback' ) ) );
			case 'pingbacks':
				return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_type = %s", 'pingback' ) ) );
			case 'expired_transients':
				return absint(
					$wpdb->get_var(
						$wpdb->prepare(
							"SELECT COUNT(option_id) FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d",
							$wpdb->esc_like( '_transient_timeout_' ) . '%',
							time()
						)
					)
				);
			case 'all_transients':
				return absint(
					$wpdb->get_var(
						$wpdb->prepare(
							"SELECT COUNT(option_id) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s",
							$wpdb->esc_like( '_transient_' ) . '%',
							$wpdb->esc_like( '_transient_timeout_' ) . '%'
						)
					)
				);
			case 'optimize_tables':
				$count = 0;
				foreach ( $this->get_table_analysis() as $table ) {
					$count += $table['overhead_bytes'] > 0 ? 1 : 0;
				}
				return $count;
			default:
				return 0;
		}
	}

	/**
	 * Run one cleanup operation.
	 *
	 * @param string $module Module key.
	 * @param string $source Operation source: manual, scheduled, or cli.
	 * @return array<string,mixed>
	 * @throws RuntimeException When the module or database operation is invalid.
	 */
	public function clean( $module, $source = 'manual' ) {
		$modules = $this->get_modules();

		if ( ! isset( $modules[ $module ] ) ) {
			throw new RuntimeException( esc_html__( 'Unknown optimisation module.', 'velocity-optimizer' ) );
		}

		if ( ! $this->acquire_lock() ) {
			throw new RuntimeException( esc_html__( 'Another cleanup is already running. Please wait a moment and try again.', 'velocity-optimizer' ) );
		}

		$started        = microtime( true );
		$table_analysis = 'optimize_tables' === $module ? $this->get_table_analysis() : null;
		$before         = 'optimize_tables' === $module ? count( array_filter( wp_list_pluck( $table_analysis, 'overhead_bytes' ) ) ) : $this->get_count( $module );
		$estimated      = $this->estimate_bytes( $module, $before, $table_analysis );
		$processed      = 0;

		try {
			switch ( $module ) {
				case 'post_revisions':
					$this->delete_post_rows( 'post_type', 'revision', false );
					break;
				case 'auto_drafts':
					$this->delete_post_rows( 'post_status', 'auto-draft', true );
					break;
				case 'trashed_posts':
					$this->delete_post_rows( 'post_status', 'trash', true );
					break;
				case 'orphaned_post_meta':
					$this->delete_orphaned_post_meta();
					break;
				case 'spam_comments':
					$this->delete_comments( 'comment_approved', 'spam' );
					break;
				case 'trashed_comments':
					$this->delete_comments( 'comment_approved', 'trash' );
					break;
				case 'trackbacks':
					$this->delete_comments( 'comment_type', 'trackback' );
					break;
				case 'pingbacks':
					$this->delete_comments( 'comment_type', 'pingback' );
					break;
				case 'expired_transients':
					$this->delete_expired_transients();
					break;
				case 'all_transients':
					$this->delete_all_transients();
					break;
				case 'optimize_tables':
					$processed = $this->optimize_tables( $table_analysis );
					break;
			}

			$remaining = $this->get_count( $module );
			$removed   = 'optimize_tables' === $module ? $processed : max( 0, $before - $remaining );
			$duration  = round( ( microtime( true ) - $started ) * 1000, 2 );

			delete_transient( Health::SNAPSHOT_TRANSIENT );
			do_action( 'velocity_optimizer_after_cleanup', $module, $removed, $source );

			return array(
				'module'          => $module,
				'label'           => $modules[ $module ]['label'],
				'cleaned'         => $removed,
				'remaining'       => $remaining,
				'duration_ms'     => $duration,
				'estimated_bytes' => $estimated,
				'success'         => true,
				'message'         => sprintf(
					/* translators: %s: optimisation module name. */
					__( '%s completed successfully.', 'velocity-optimizer' ),
					$modules[ $module ]['label']
				),
			);
		} finally {
			$this->release_lock();
		}
	}

	/**
	 * Return a size and overhead breakdown for current-site tables.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function get_table_analysis() {
		global $wpdb;

		$pattern = $wpdb->esc_like( $wpdb->prefix ) . '%';
		$rows    = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $pattern ), ARRAY_A );
		$tables  = array();

		if ( ! is_array( $rows ) ) {
			return $tables;
		}

		foreach ( $rows as $row ) {
			$name = isset( $row['Name'] ) ? (string) $row['Name'] : '';

			if ( '' === $name || 0 !== strpos( $name, $wpdb->prefix ) ) {
				continue;
			}

			$tables[] = array(
				'name'           => $name,
				'engine'         => isset( $row['Engine'] ) ? (string) $row['Engine'] : '',
				'rows'           => isset( $row['Rows'] ) ? absint( $row['Rows'] ) : 0,
				'data_bytes'     => isset( $row['Data_length'] ) ? (int) $row['Data_length'] : 0,
				'index_bytes'    => isset( $row['Index_length'] ) ? (int) $row['Index_length'] : 0,
				'overhead_bytes' => isset( $row['Data_free'] ) ? (int) $row['Data_free'] : 0,
				'avg_row_bytes'  => isset( $row['Avg_row_length'] ) ? (int) $row['Avg_row_length'] : 0,
			);
		}

		usort(
			$tables,
			static function ( $first, $second ) {
				$first_size  = $first['data_bytes'] + $first['index_bytes'];
				$second_size = $second['data_bytes'] + $second['index_bytes'];
				return $second_size <=> $first_size;
			}
		);

		return $tables;
	}

	/**
	 * Sum the current site's database table sizes.
	 *
	 * @param array<int,array<string,mixed>>|null $tables Optional existing analysis.
	 * @return int
	 */
	public function get_database_size( $tables = null ) {
		$tables = is_array( $tables ) ? $tables : $this->get_table_analysis();
		$size   = 0;

		foreach ( $tables as $table ) {
			$size += (int) $table['data_bytes'] + (int) $table['index_bytes'];
		}

		return $size;
	}

	/**
	 * Acquire an atomic per-site cleanup lock.
	 *
	 * @return bool
	 */
	private function acquire_lock() {
		$now = time();

		if ( add_option( self::LOCK_OPTION, $now, '', false ) ) {
			return true;
		}

		$existing = absint( get_option( self::LOCK_OPTION, 0 ) );

		if ( $existing > 0 && ( $now - $existing ) > 300 ) {
			delete_option( self::LOCK_OPTION );
			return add_option( self::LOCK_OPTION, $now, '', false );
		}

		return false;
	}

	/**
	 * Release the cleanup lock.
	 *
	 * @return void
	 */
	private function release_lock() {
		delete_option( self::LOCK_OPTION );
	}

	/**
	 * Delete posts and their directly related rows for a trusted criterion.
	 *
	 * @param string $column           Trusted posts table column.
	 * @param string $value            Criterion value.
	 * @param bool   $include_comments Whether to delete attached comments.
	 * @return void
	 * @throws RuntimeException When the column is not in the allowed list.
	 */
	private function delete_post_rows( $column, $value, $include_comments ) {
		global $wpdb;

		$allowed_columns = array( 'post_type', 'post_status' );

		if ( ! in_array( $column, $allowed_columns, true ) ) {
			throw new RuntimeException( esc_html__( 'Invalid post cleanup criterion.', 'velocity-optimizer' ) );
		}

		$affected_terms = $this->get_affected_term_taxonomies( $column, $value );

		if ( 'post_status' === $column && 'trash' === $value ) {
			$this->delete_trashed_attachments();
		}

		if ( $include_comments ) {
			$this->delete_child_revisions( $column, $value );
			$this->reparent_children( $column, $value );

			$this->run_query(
				$wpdb->prepare(
					"DELETE cm FROM {$wpdb->commentmeta} cm
					INNER JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id
					INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
					WHERE p.{$column} = %s",
					$value
				)
			);

			$this->run_query(
				$wpdb->prepare(
					"DELETE c FROM {$wpdb->comments} c
					INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
					WHERE p.{$column} = %s",
					$value
				)
			);
		}

		$this->run_query(
			$wpdb->prepare(
				"DELETE pm FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE p.{$column} = %s",
				$value
			)
		);

		$this->run_query(
			$wpdb->prepare(
				"DELETE tr FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE p.{$column} = %s",
				$value
			)
		);

		$this->run_query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE {$column} = %s", $value ) );
		$this->update_term_counts( $affected_terms );
		$this->flush_cache_groups( array( 'posts', 'post_meta', 'comment', 'comment_meta' ) );
	}

	/**
	 * Delete trashed attachments through Core so physical media derivatives and hooks are handled.
	 *
	 * @return void
	 * @throws RuntimeException When Core cannot delete a selected attachment.
	 */
	private function delete_trashed_attachments() {
		global $wpdb;

		do {
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_status = %s AND post_type = %s ORDER BY ID ASC LIMIT 100",
					'trash',
					'attachment'
				)
			);

			foreach ( $ids as $id ) {
				if ( false === wp_delete_attachment( absint( $id ), true ) ) {
					throw new RuntimeException( esc_html__( 'WordPress could not permanently delete a trashed media attachment.', 'velocity-optimizer' ) );
				}
			}

			$id_count = count( $ids );
		} while ( 100 === $id_count );
	}

	/**
	 * Delete revisions whose parent post is about to be removed.
	 *
	 * @param string $column Trusted posts table column.
	 * @param string $value  Criterion value.
	 * @return void
	 */
	private function delete_child_revisions( $column, $value ) {
		global $wpdb;

		$this->run_query(
			$wpdb->prepare(
				"DELETE rpm FROM {$wpdb->postmeta} rpm
				INNER JOIN {$wpdb->posts} r ON r.ID = rpm.post_id
				INNER JOIN {$wpdb->posts} parent ON parent.ID = r.post_parent
				WHERE r.post_type = %s AND parent.{$column} = %s",
				'revision',
				$value
			)
		);

		$this->run_query(
			$wpdb->prepare(
				"DELETE rtr FROM {$wpdb->term_relationships} rtr
				INNER JOIN {$wpdb->posts} r ON r.ID = rtr.object_id
				INNER JOIN {$wpdb->posts} parent ON parent.ID = r.post_parent
				WHERE r.post_type = %s AND parent.{$column} = %s",
				'revision',
				$value
			)
		);

		$this->run_query(
			$wpdb->prepare(
				"DELETE r FROM {$wpdb->posts} r
				INNER JOIN {$wpdb->posts} parent ON parent.ID = r.post_parent
				WHERE r.post_type = %s AND parent.{$column} = %s",
				'revision',
				$value
			)
		);
	}

	/**
	 * Reparent surviving child posts before deleting their parent.
	 *
	 * @param string $column Trusted posts table column.
	 * @param string $value  Criterion value.
	 * @return void
	 */
	private function reparent_children( $column, $value ) {
		global $wpdb;

		$this->run_query(
			$wpdb->prepare(
				"UPDATE {$wpdb->posts} child
				INNER JOIN {$wpdb->posts} parent ON parent.ID = child.post_parent
				SET child.post_parent = parent.post_parent
				WHERE parent.{$column} = %s
					AND child.post_type <> %s
					AND child.{$column} <> %s",
				$value,
				'revision',
				$value
			)
		);
	}

	/**
	 * Get term taxonomy rows affected by an upcoming post deletion.
	 *
	 * @param string $column Trusted posts table column.
	 * @param string $value  Criterion value.
	 * @return array<int,array<string,mixed>>
	 */
	private function get_affected_term_taxonomies( $column, $value ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT tt.term_taxonomy_id, tt.taxonomy
				FROM {$wpdb->term_taxonomy} tt
				INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE p.{$column} = %s",
				$value
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Recalculate term counts through the registered taxonomy callback.
	 *
	 * @param array<int,array<string,mixed>> $rows Term taxonomy rows.
	 * @return void
	 */
	private function update_term_counts( $rows ) {
		$taxonomies = array();

		foreach ( $rows as $row ) {
			$taxonomy = sanitize_key( $row['taxonomy'] );
			$id       = absint( $row['term_taxonomy_id'] );

			if ( $taxonomy && $id && taxonomy_exists( $taxonomy ) ) {
				$taxonomies[ $taxonomy ][] = $id;
			}
		}

		foreach ( $taxonomies as $taxonomy => $ids ) {
			wp_update_term_count_now( array_values( array_unique( $ids ) ), $taxonomy );
		}
	}

	/**
	 * Delete post meta with no parent post.
	 *
	 * @return void
	 */
	private function delete_orphaned_post_meta() {
		global $wpdb;
		$this->run_query( "DELETE pm FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL" );
		$this->flush_cache_groups( array( 'post_meta' ) );
	}

	/**
	 * Delete comments and comment meta for a trusted criterion.
	 *
	 * @param string $column Trusted comments table column.
	 * @param string $value  Criterion value.
	 * @return void
	 * @throws RuntimeException When the column is not in the allowed list.
	 */
	private function delete_comments( $column, $value ) {
		global $wpdb;

		$allowed_columns = array( 'comment_approved', 'comment_type' );

		if ( ! in_array( $column, $allowed_columns, true ) ) {
			throw new RuntimeException( esc_html__( 'Invalid comment cleanup criterion.', 'velocity-optimizer' ) );
		}

		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT comment_post_ID FROM {$wpdb->comments} WHERE {$column} = %s AND comment_post_ID > 0",
				$value
			)
		);

		$this->run_query(
			$wpdb->prepare(
				"DELETE cm FROM {$wpdb->commentmeta} cm
				INNER JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id
				WHERE c.{$column} = %s",
				$value
			)
		);
		$this->run_query( $wpdb->prepare( "DELETE FROM {$wpdb->comments} WHERE {$column} = %s", $value ) );
		$this->update_comment_counts( $post_ids );
		$this->flush_cache_groups( array( 'comment', 'comment_meta' ) );
	}

	/**
	 * Refresh stored comment counts for affected posts in bounded batches.
	 *
	 * @param array<int,string|int> $post_ids Post IDs.
	 * @return void
	 */
	private function update_comment_counts( $post_ids ) {
		global $wpdb;
		$post_ids = array_values( array_unique( array_filter( array_map( 'absint', $post_ids ) ) ) );

		foreach ( array_chunk( $post_ids, 200 ) as $chunk ) {
			$placeholders = implode( ', ', array_fill( 0, count( $chunk ), '%d' ) );
			$query        = $wpdb->prepare(
				"UPDATE {$wpdb->posts} p
				SET p.comment_count = (
					SELECT COUNT(c.comment_ID)
					FROM {$wpdb->comments} c
					WHERE c.comment_post_ID = p.ID AND c.comment_approved = '1'
				)
				WHERE p.ID IN ({$placeholders})",
				$chunk
			);
			$this->run_query( $query );
		}
	}

	/**
	 * Delete expired transient timeouts and matching values in one query.
	 *
	 * @return void
	 */
	private function delete_expired_transients() {
		global $wpdb;

		$timeout_prefix = '_transient_timeout_';
		$value_prefix   = '_transient_';
		$query          = $wpdb->prepare(
			"DELETE t, v FROM {$wpdb->options} t
			LEFT JOIN {$wpdb->options} v
				ON v.option_name = CONCAT(%s, SUBSTRING(t.option_name, %d))
			WHERE t.option_name LIKE %s
				AND CAST(t.option_value AS UNSIGNED) < %d",
			$value_prefix,
			strlen( $timeout_prefix ) + 1,
			$wpdb->esc_like( $timeout_prefix ) . '%',
			time()
		);

		$this->run_query( $query );
		$this->flush_cache_groups( array( 'options', 'transient' ) );
	}

	/**
	 * Delete every database-backed transient record.
	 *
	 * @return void
	 */
	private function delete_all_transients() {
		global $wpdb;
		$this->run_query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_' ) . '%'
			)
		);
		$this->flush_cache_groups( array( 'options', 'transient' ) );
	}

	/**
	 * Optimise current-site tables that report free space.
	 *
	 * @param array<int,array<string,mixed>>|null $table_analysis Optional existing table analysis.
	 * @return int Number of tables processed.
	 */
	private function optimize_tables( $table_analysis = null ) {
		global $wpdb;
		$processed = 0;
		$tables    = is_array( $table_analysis ) ? $table_analysis : $this->get_table_analysis();

		foreach ( $tables as $table ) {
			$name = $table['name'];

			if ( $table['overhead_bytes'] <= 0 || ! preg_match( '/^[A-Za-z0-9_]+$/', $name ) || 0 !== strpos( $name, $wpdb->prefix ) ) {
				continue;
			}

			$this->run_query( 'OPTIMIZE TABLE `' . $name . '`' );
			++$processed;
		}

		return $processed;
	}

	/**
	 * Throw a clear exception when a database mutation fails.
	 *
	 * @param string $query Prepared SQL query.
	 * @return int
	 * @throws RuntimeException On a database error.
	 */
	private function run_query( $query ) {
		global $wpdb;
		$result = $wpdb->query( $query );

		if ( false === $result ) {
			$message = $wpdb->last_error ? $wpdb->last_error : __( 'The database rejected the optimisation query.', 'velocity-optimizer' );
			throw new RuntimeException( esc_html( $message ) );
		}

		return (int) $result;
	}

	/**
	 * Estimate the space represented by rows about to be removed.
	 *
	 * @param string                              $module         Module key.
	 * @param int                                 $count          Current logical row count.
	 * @param array<int,array<string,mixed>>|null $table_analysis Optional existing table analysis.
	 * @return int
	 */
	private function estimate_bytes( $module, $count, $table_analysis = null ) {
		global $wpdb;
		$tables = is_array( $table_analysis ) ? $table_analysis : $this->get_table_analysis();

		if ( 'optimize_tables' === $module ) {
			return array_sum( wp_list_pluck( $tables, 'overhead_bytes' ) );
		}

		$table_map = array(
			'post_revisions'     => $wpdb->posts,
			'auto_drafts'        => $wpdb->posts,
			'trashed_posts'      => $wpdb->posts,
			'orphaned_post_meta' => $wpdb->postmeta,
			'spam_comments'      => $wpdb->comments,
			'trashed_comments'   => $wpdb->comments,
			'trackbacks'         => $wpdb->comments,
			'pingbacks'          => $wpdb->comments,
			'expired_transients' => $wpdb->options,
			'all_transients'     => $wpdb->options,
		);

		$target = isset( $table_map[ $module ] ) ? $table_map[ $module ] : '';

		foreach ( $tables as $table ) {
			if ( $table['name'] === $target ) {
				$average = max( 128, (int) $table['avg_row_bytes'] );
				return (int) $count * $average;
			}
		}

		return 0;
	}

	/**
	 * Flush supported object-cache groups after direct SQL changes.
	 *
	 * @param array<int,string> $groups Cache groups.
	 * @return void
	 */
	private function flush_cache_groups( $groups ) {
		if ( ! function_exists( 'wp_cache_flush_group' ) ) {
			return;
		}

		foreach ( $groups as $group ) {
			wp_cache_flush_group( $group );
		}
	}
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
