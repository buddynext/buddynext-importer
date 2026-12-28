<?php
/**
 * The source readers' one cached check for a source table.
 *
 * @package BuddyNextImporter
 */

declare( strict_types=1 );

namespace BuddyNextImporter\Source;

defined( 'ABSPATH' ) || exit;

/**
 * Shared by every source reader.
 */
trait TableCheck {

	/**
	 * Whether a prefixed table exists.
	 *
	 * Memoised for the request. This is a guard on 40-odd read paths, one of them
	 * inside the per-activity loop in activity_media_for(), so an uncached SHOW
	 * TABLES here is one query per activity carrying media - a per-row query
	 * sitting inside the batched lookup that exists to remove per-row queries.
	 * The cache is static rather than per-instance because AdapterRegistry::all()
	 * constructs fresh adapters on every call, so an instance cache would almost
	 * never be reused.
	 *
	 * Safe to cache: the source schema is fixed for the life of a migration
	 * request. Nothing creates or drops a bp_* table mid-run, and the source
	 * platform is deactivated before the import starts.
	 *
	 * @param string $unprefixed Unprefixed table name.
	 */
	protected function table_exists( string $unprefixed ): bool {
		global $wpdb;

		static $cache = array();

		$table = $wpdb->prefix . $unprefixed;

		if ( isset( $cache[ $table ] ) ) {
			return $cache[ $table ];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

		$cache[ $table ] = ( $found === $table );

		return $cache[ $table ];
	}
}
