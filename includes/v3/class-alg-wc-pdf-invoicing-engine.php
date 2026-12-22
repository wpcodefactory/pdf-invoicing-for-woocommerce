<?php
/**
 * PDF Invoicing for WooCommerce - Engine (3.x).
 *
 * Document types, business details, customer download links (emails, thank-you page, guest key) and the
 * "Regenerate" action for stored documents.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'alg_wc_pdf_invoicing_doc_types' ) ) {
	/**
	 * Document types (id => label).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array
	 */
	function alg_wc_pdf_invoicing_doc_types() {
		return apply_filters(
			'alg_wc_pdf_invoicing_doc_types',
			array(
				'invoice'      => __( 'Invoice', 'pdf-invoicing-for-woocommerce' ),
				'packing_slip' => __( 'Packing slip', 'pdf-invoicing-for-woocommerce' ),
				'custom'       => __( 'Custom document', 'pdf-invoicing-for-woocommerce' ),
			)
		);
	}
}

if ( ! function_exists( 'alg_wc_pdf_invoicing_business' ) ) {
	/**
	 * Business details: the saved "Your business" values, empty ones filled from the WooCommerce settings.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Keys: name, address (multi line), email, phone, vat_id, reg_no, logo_id, footer.
	 */
	function alg_wc_pdf_invoicing_business() {
		$saved = get_option( 'alg_wc_pdf_invoicing_business', array() );
		$saved = ( is_array( $saved ) ? $saved : array() );
		$data  = array();
		foreach ( array( 'name', 'address', 'email', 'phone', 'vat_id', 'reg_no', 'logo_id', 'footer' ) as $key ) {
			$data[ $key ] = ( isset( $saved[ $key ] ) && ! is_array( $saved[ $key ] ) ? trim( (string) $saved[ $key ] ) : '' );
		}
		if ( '' === $data['name'] ) {
			$data['name'] = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		}
		if ( '' === $data['address'] ) {
			$data['address'] = alg_wc_pdf_invoicing_store_address();
		}
		if ( '' === $data['email'] ) {
			$data['email'] = (string) get_option( 'woocommerce_email_from_address', '' );
			if ( '' === $data['email'] ) {
				$data['email'] = (string) get_option( 'admin_email', '' );
			}
		}
		$data['logo_id'] = absint( $data['logo_id'] );
		return apply_filters( 'alg_wc_pdf_invoicing_business', $data, $saved );
	}
}

if ( ! function_exists( 'alg_wc_pdf_invoicing_store_address' ) ) {
	/**
	 * Store address from the WooCommerce settings, one line per part.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string
	 */
	function alg_wc_pdf_invoicing_store_address() {
		$country = (string) get_option( 'woocommerce_default_country', '' );
		$state   = '';
		if ( false !== strpos( $country, ':' ) ) {
			list( $country, $state ) = explode( ':', $country, 2 );
		}
		$parts = array(
			'address_1' => (string) get_option( 'woocommerce_store_address', '' ),
			'address_2' => (string) get_option( 'woocommerce_store_address_2', '' ),
			'city'      => (string) get_option( 'woocommerce_store_city', '' ),
			'postcode'  => (string) get_option( 'woocommerce_store_postcode', '' ),
			'state'     => $state,
			'country'   => $country,
		);
		if ( '' === $parts['address_1'] && '' === $parts['city'] && '' === $parts['postcode'] ) {
			return '';
		}
		if ( function_exists( 'WC' ) && WC()->countries ) {
			add_filter( 'woocommerce_formatted_address_force_country_display', '__return_true', PHP_INT_MAX );
			$address = WC()->countries->get_formatted_address( $parts, "\n" );
			remove_filter( 'woocommerce_formatted_address_force_country_display', '__return_true', PHP_INT_MAX );
			return trim( wp_specialchars_decode( wp_strip_all_tags( $address ), ENT_QUOTES ) );
		}
		return implode( "\n", array_filter( array( $parts['address_1'], $parts['address_2'], trim( $parts['postcode'] . ' ' . $parts['city'] ), $parts['country'] ) ) );
	}
}

if ( ! function_exists( 'alg_wc_pdf_invoicing_order_vat_id' ) ) {
	/**
	 * Customer VAT ID of an order, from the meta keys the common VAT plugins use.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param WC_Abstract_Order $order Order.
	 *
	 * @return string
	 */
	function alg_wc_pdf_invoicing_order_vat_id( $order ) {
		if ( ! is_a( $order, 'WC_Abstract_Order' ) ) {
			return '';
		}
		$keys = apply_filters(
			'alg_wc_pdf_invoicing_vat_meta_keys',
			array(
				'_billing_eu_vat_number', // WPFactory EU VAT for WooCommerce.
				'billing_eu_vat_number',
				'_billing_vat_number',
				'billing_vat_number',
				'_vat_number', // WooCommerce EU VAT Number.
				'vat_number',
				'_billing_vat_id',
				'billing_vat_id',
				'_billing_vat',
				'billing_vat',
				'VAT Number',
				'vat_id',
			)
		);
		foreach ( $keys as $key ) {
			$value = $order->get_meta( $key );
			if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				return trim( (string) $value );
			}
		}
		return '';
	}
}

if ( ! function_exists( 'alg_wc_pdf_invoicing_doc_url' ) ) {
	/**
	 * Link that opens a document. With $guest the link carries the order key (works without login when the document
	 * has "email_link" on).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param WC_Order $order  Order.
	 * @param int      $doc_id Document ID.
	 * @param bool     $guest  Add the order key.
	 *
	 * @return string
	 */
	function alg_wc_pdf_invoicing_doc_url( $order, $doc_id, $guest = true ) {
		$args = array(
			'alg-wc-pdf-invoicing-view-doc' => (int) $doc_id,
			'alg-wc-pdf-invoicing-order-id' => $order->get_id(),
		);
		if ( $guest ) {
			$args['alg-wc-pdf-invoicing-key'] = $order->get_order_key();
		}
		return add_query_arg( $args, home_url( '/' ) );
	}
}

if ( ! function_exists( 'alg_wc_pdf_invoicing_regenerate_url' ) ) {
	/**
	 * Admin link that builds a stored document again (same number).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param int $order_id Order ID.
	 * @param int $doc_id   Document ID.
	 *
	 * @return string
	 */
	function alg_wc_pdf_invoicing_regenerate_url( $order_id, $doc_id ) {
		return add_query_arg(
			array(
				'alg-wc-pdf-invoicing-regenerate-doc'       => (int) $doc_id,
				'alg-wc-pdf-invoicing-order-id'             => (int) $order_id,
				'alg-wc-pdf-invoicing-regenerate-doc-nonce' => wp_create_nonce( 'alg-wc-pdf-invoicing-regenerate-doc' ),
			),
			admin_url( 'admin.php' )
		);
	}
}

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_Engine' ) ) :

	class Alg_WC_PDF_Invoicing_Engine {

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			if ( 'yes' !== get_option( 'alg_wc_pdf_invoicing_plugin_enabled', 'yes' ) ) {
				return;
			}
			add_action( 'woocommerce_email_after_order_table', array( $this, 'email_links' ), 15, 4 );
			add_action( 'woocommerce_thankyou', array( $this, 'thankyou_links' ), 15 );
			add_action( 'admin_init', array( $this, 'regenerate_doc' ) );
		}

		/**
		 * Created documents of an order that customers may open with the order key.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order $order Order.
		 *
		 * @return Alg_WC_PDF_Invoicing_Doc[]
		 */
		public function get_link_docs( $order ) {
			$docs = array();
			if ( ! is_a( $order, 'WC_Order' ) || empty( alg_wc_pdf_invoicing()->core ) ) {
				return $docs;
			}
			$core = alg_wc_pdf_invoicing()->core;
			foreach ( $core->get_enabled_docs() as $doc_id ) {
				if ( 'yes' !== $core->get_doc_option( $doc_id, 'email_link' ) ) {
					continue;
				}
				$doc = new Alg_WC_PDF_Invoicing_Doc( $order->get_id(), $doc_id );
				if ( $doc->is_created() ) {
					$docs[] = $doc;
				}
			}
			return $docs;
		}

		/**
		 * "Download your invoice" block in customer emails (HTML and plain text).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order $order         Order.
		 * @param bool     $sent_to_admin Sent to the store.
		 * @param bool     $plain_text    Plain text email.
		 * @param WC_Email $email         Email.
		 */
		public function email_links( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
			if ( $sent_to_admin ) {
				return;
			}
			$docs = $this->get_link_docs( $order );
			if ( empty( $docs ) ) {
				return;
			}
			if ( $plain_text ) {
				echo "\n";
				foreach ( $docs as $doc ) {
					echo esc_html( $this->link_label( $doc ) ) . ': ' . esc_url_raw( alg_wc_pdf_invoicing_doc_url( $order, $doc->doc_id ) ) . "\n";
				}
				echo "\n";
				return;
			}
			echo '<div class="alg-wc-pdf-invoicing-links" style="margin:0 0 24px;">';
			foreach ( $docs as $doc ) {
				echo '<p style="margin:0 0 8px;">' .
					'<a href="' . esc_url( alg_wc_pdf_invoicing_doc_url( $order, $doc->doc_id ) ) . '" style="font-weight:bold;">' . esc_html( $this->link_label( $doc ) ) . '</a>' .
				'</p>';
			}
			echo '</div>';
		}

		/**
		 * Links on the order received page.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $order_id Order ID.
		 */
		public function thankyou_links( $order_id ) {
			$order = wc_get_order( $order_id );
			$docs  = $this->get_link_docs( $order );
			if ( empty( $docs ) ) {
				return;
			}
			echo '<section class="alg-wc-pdf-invoicing-links woocommerce-order-documents">';
			echo '<h2 class="woocommerce-column__title">' . esc_html__( 'Your documents', 'pdf-invoicing-for-woocommerce' ) . '</h2><ul>';
			foreach ( $docs as $doc ) {
				echo '<li><a href="' . esc_url( alg_wc_pdf_invoicing_doc_url( $order, $doc->doc_id ) ) . '" target="_blank" rel="noopener">' . esc_html( $this->link_label( $doc ) ) . '</a></li>';
			}
			echo '</ul></section>';
		}

		/**
		 * Link text, e.g. "Download your invoice INV-000012 (PDF)".
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return string
		 */
		public function link_label( $doc ) {
			return sprintf(
				/* Translators: 1: Document title, e.g. Invoice. 2: Document number. */
				__( 'Download %1$s %2$s (PDF)', 'pdf-invoicing-for-woocommerce' ),
				wp_strip_all_tags( $doc->get_doc_option( 'admin_title' ) ),
				wp_strip_all_tags( $doc->get_number() )
			);
		}

		/**
		 * Admin: build a stored document again, keeping its number.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function regenerate_doc() {
			if ( ! isset( $_GET['alg-wc-pdf-invoicing-regenerate-doc'], $_GET['alg-wc-pdf-invoicing-order-id'] ) ) {
				return;
			}
			if (
				! isset( $_GET['alg-wc-pdf-invoicing-regenerate-doc-nonce'] ) ||
				! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['alg-wc-pdf-invoicing-regenerate-doc-nonce'] ) ), 'alg-wc-pdf-invoicing-regenerate-doc' ) ||
				! current_user_can( 'manage_woocommerce' ) // phpcs:ignore WordPress.WP.Capabilities.Unknown
			) {
				wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'pdf-invoicing-for-woocommerce' ), '', array( 'response' => 403 ) );
			}
			$doc = new Alg_WC_PDF_Invoicing_Doc( intval( $_GET['alg-wc-pdf-invoicing-order-id'] ), intval( $_GET['alg-wc-pdf-invoicing-regenerate-doc'] ) );
			if ( ! $doc->is_created() ) {
				wp_die( esc_html__( 'This document is not created yet.', 'pdf-invoicing-for-woocommerce' ) );
			}
			$doc->regenerate();
			$back = wp_get_referer();
			if ( ! $back ) {
				$back = $doc->order->get_edit_order_url();
			}
			wp_safe_redirect( remove_query_arg( array( 'alg-wc-pdf-invoicing-regenerate-doc', 'alg-wc-pdf-invoicing-order-id', 'alg-wc-pdf-invoicing-regenerate-doc-nonce' ), $back ) );
			exit;
		}
	}

endif;

new Alg_WC_PDF_Invoicing_Engine();
