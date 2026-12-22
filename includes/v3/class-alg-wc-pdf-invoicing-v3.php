<?php
/**
 * PDF Invoicing for WooCommerce - 3.x loader.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-alg-wc-pdf-invoicing-files.php';
alg_wc_pdf_invoicing_files();

foreach (
	array(
		'install',
		'engine',
		'template',
		'preview',
		'ui',
		'screens',
		'ai',
	) as $alg_wc_pdf_invoicing_part
) {
	if ( file_exists( __DIR__ . '/class-alg-wc-pdf-invoicing-' . $alg_wc_pdf_invoicing_part . '.php' ) ) {
		require_once __DIR__ . '/class-alg-wc-pdf-invoicing-' . $alg_wc_pdf_invoicing_part . '.php';
	}
}
unset( $alg_wc_pdf_invoicing_part );
