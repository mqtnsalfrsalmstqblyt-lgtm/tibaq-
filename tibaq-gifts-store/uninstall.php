<?php
/**
 * Clean plugin uninstall: removes only plugin options; preserves merchant products, game specs, and customer orders.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'tibaq_gifts_settings' );
delete_option( 'tibaq_gifts_pages' );
delete_option( 'woocommerce_tibaq_whatsapp_settings' );
