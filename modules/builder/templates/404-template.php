<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
/**
 * 404 template override used by the Theme Builder.
 * Keeps the theme chrome (header/footer) and replaces only the page body.
 *
 * @package ElementsKey\Modules\HeaderFooter
 */

defined( 'ABSPATH' ) || exit;

$elementskey_content_class = 'elementskey-hf-404';
$elementskey_content_action = 'elementskey_hf_render_404';
require __DIR__ . '/content-template.php';
