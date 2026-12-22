<?php
/**
 * PDF Invoicing for WooCommerce - Installer (3.x).
 *
 * A new install (no saved version and no saved first document) gets ready-to-use documents: an invoice made on
 * Processing and Completed, attached to the customer emails, in My Account and as a download link, plus a packing
 * slip made by hand. Existing installs are never touched.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_Install' ) ) :

	class Alg_WC_PDF_Invoicing_Install {

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			// Before the admin class saves the version (priority 10), which would make every site look existing.
			add_action( 'admin_init', array( $this, 'maybe_install' ), 1 );
		}

		/**
		 * Is this a new install?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public static function is_new_install() {
			return (
				false === get_option( 'alg_wc_pdf_invoicing_installed', false ) &&
				'' === (string) get_option( 'alg_wc_pdf_invoicing_version', '' ) &&
				false === get_option( 'alg_wc_pdf_invoicing_doc_0', false )
			);
		}

		/**
		 * Write the new-install values once (idempotent).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool True when the values were written now.
		 */
		public function maybe_install() {
			if ( ! self::is_new_install() ) {
				return false;
			}
			foreach ( self::new_install_docs() as $doc_id => $values ) {
				add_option( 'alg_wc_pdf_invoicing_doc_' . $doc_id, $values );
			}
			add_option( 'alg_wc_pdf_invoicing_total_docs', 2 );
			add_option( 'alg_wc_pdf_invoicing_installed', '3.0.0' );
			if ( ! empty( alg_wc_pdf_invoicing()->core ) ) {
				alg_wc_pdf_invoicing()->core->doc_options = array();
			}
			do_action( 'alg_wc_pdf_invoicing_installed' );
			return true;
		}

		/**
		 * New-install document values (only the keys that differ from the code defaults).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array doc_id => values.
		 */
		public static function new_install_docs() {
			$visual = alg_wc_pdf_invoicing_get_default( 'visual' );
			return apply_filters(
				'alg_wc_pdf_invoicing_new_install_docs',
				array(
					0 => array(
						'enable'              => 'yes',
						'admin_title'         => __( 'Invoice', 'pdf-invoicing-for-woocommerce' ),
						'type'                => 'invoice',
						'template'            => 'simple',
						'visual'              => $visual,
						'freeze'              => 'yes',
						'hooks'               => array( 'manual', 'woocommerce_order_status_processing', 'woocommerce_order_status_completed' ),
						'emails'              => array( 'customer_processing_order', 'customer_completed_order', 'customer_invoice' ),
						'number_format'       => 'INV-[doc_counter format="%06d"]',
						'my_account_orders'   => 'yes',
						'my_account_statuses' => array( 'processing', 'completed' ),
						'email_link'          => 'yes',
						'counter_reset'       => 'never',
					),
					1 => array(
						'enable'              => 'yes',
						'admin_title'         => __( 'Packing slip', 'pdf-invoicing-for-woocommerce' ),
						'type'                => 'packing_slip',
						'template'            => 'simple',
						'visual'              => $visual,
						'freeze'              => 'yes',
						'hooks'               => array( 'manual' ),
						'emails'              => array(),
						'number_format'       => 'PS-[doc_counter format="%06d"]',
						'my_account_orders'   => 'no',
						'my_account_statuses' => array( 'processing', 'completed' ),
						'email_link'          => 'no',
						'counter_reset'       => 'never',
					),
				)
			);
		}
	}

endif;

new Alg_WC_PDF_Invoicing_Install();
