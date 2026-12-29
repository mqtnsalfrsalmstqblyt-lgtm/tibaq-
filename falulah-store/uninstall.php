<?php
/**
 * Clean uninstall for Falulah Store.
 * Removes only plugin settings and temporary transients; merchant products, orders, and WooCommerce data remain untouched.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'falulah_store_settings' );
delete_option( 'falulah_store_pages' );
delete_transient( 'falulah_store_activated' );
delete_transient( 'falulah_store_admin_notice' );
