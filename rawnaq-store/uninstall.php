<?php
/**
 * Clean plugin uninstall: removes only plugin options; preserves merchant products and customer orders.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'rawnaq_store_settings' );
delete_option( 'rawnaq_store_pages' );
delete_option( 'woocommerce_rawnaq_whatsapp_settings' );
