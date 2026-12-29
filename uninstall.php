<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
/**
 * KPH Widgets for Elementor - Uninstall.
 *
 * Removes plugin options when the plugin is deleted from the admin.
 *
 * @package ElementsKey_Elementor_Addons
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'elementskey_widget_status' );
delete_option( 'elementskey_module_status' );
delete_option( 'elementskey_widget_role_policy' );
delete_option( 'elementskey_payment_credentials' );
delete_option( 'elementskey_mailchimp_api_key' );
delete_option( 'elementskey_code_snippets' );
delete_option( 'elementskey_site_css' );

