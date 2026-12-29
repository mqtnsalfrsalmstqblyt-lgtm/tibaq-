<?php
/**
 * Clean plugin uninstall handler: removes plugin options while preserving all WooCommerce products and orders.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'atheela_store_settings' );
delete_transient( 'atheela_store_activated' );
