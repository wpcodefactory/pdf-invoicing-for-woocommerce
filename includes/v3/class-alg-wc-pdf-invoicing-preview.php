<?php
/**
 * PDF Invoicing for WooCommerce - Preview (3.x).
 *
 * `admin-ajax.php?action=alg_wc_pdf_invoicing_preview&nonce=...&doc_id=N&order_id=ID&values[key]=...` streams the
 * document as an inline PDF, built with the posted (unsaved) values over the saved ones. Never creates a document,
 * never takes a number from the counter (shows the next number as it would be), never stores a file. Uses a sample
 * order when the store has no orders yet.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_Preview' ) ) :

	class Alg_WC_PDF_Invoicing_Preview {

		/**
		 * Options kept as typed (templates and formats); the rest is cleaned as text.
		 *
		 * @var array
		 */
		protected static $raw_keys = array( 'html_content', 'html_style', 'header_text', 'header_title', 'footer_text', 'number_format' );

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			add_action( 'wp_ajax_alg_wc_pdf_invoicing_preview', array( $this, 'ajax' ) );
		}

		/**
		 * Preview URL (for links and iframes).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $doc_id   Document ID.
		 * @param int $order_id Order ID (0 = latest order).
		 *
		 * @return string
		 */
		public static function url( $doc_id, $order_id = 0 ) {
			return add_query_arg(
				array(
					'action'   => 'alg_wc_pdf_invoicing_preview',
					'nonce'    => wp_create_nonce( 'alg_wc_pdf_invoicing_preview' ),
					'doc_id'   => (int) $doc_id,
					'order_id' => (int) $order_id,
				),
				admin_url( 'admin-ajax.php' )
			);
		}

		/**
		 * AJAX handler: stream the preview PDF.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function ajax() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked right here.
			$nonce = '';
			foreach ( array( 'nonce', '_wpnonce', '_ajax_nonce', 'security' ) as $key ) {
				if ( ! empty( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ) {
					$nonce = sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) );
					break;
				}
			}
			if ( ! wp_verify_nonce( $nonce, 'alg_wc_pdf_invoicing_preview' ) || ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				status_header( 403 );
				wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'pdf-invoicing-for-woocommerce' ), '', array( 'response' => 403 ) );
			}
			$doc_id   = ( isset( $_REQUEST['doc_id'] ) ? absint( $_REQUEST['doc_id'] ) : 0 );
			$order_id = ( isset( $_REQUEST['order_id'] ) ? absint( $_REQUEST['order_id'] ) : 0 );
			$values   = ( isset( $_REQUEST['values'] ) && is_array( $_REQUEST['values'] ) ? self::clean_values( wp_unslash( $_REQUEST['values'] ) ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned in clean_values().
			$business = ( isset( $_REQUEST['business'] ) && is_array( $_REQUEST['business'] ) ? map_deep( wp_unslash( $_REQUEST['business'] ), 'sanitize_textarea_field' ) : null ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by map_deep().
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

			$pdf = self::render( $doc_id, $order_id, $values, $business );
			if ( is_wp_error( $pdf ) ) {
				status_header( 500 );
				nocache_headers();
				header( 'Content-Type: text/plain; charset=utf-8' );
				echo esc_html( $pdf->get_error_message() );
				exit;
			}
			while ( ob_get_level() ) {
				ob_end_clean();
			}
			nocache_headers();
			header( 'Content-Type: application/pdf' );
			header( 'Content-Disposition: inline; filename="preview.pdf"' );
			header( 'Content-Length: ' . strlen( $pdf ) );
			header( 'X-Content-Type-Options: nosniff' );
			echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- PDF bytes.
			exit;
		}

		/**
		 * Build the preview PDF.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int        $doc_id   Document ID.
		 * @param int        $order_id Order ID (0 = latest order).
		 * @param array      $values   Unsaved document values.
		 * @param array|null $business Unsaved business values.
		 *
		 * @return string|WP_Error PDF bytes.
		 */
		public static function render( $doc_id, $order_id = 0, $values = array(), $business = null ) {
			$filter = null;
			if ( is_array( $business ) ) {
				$filter = function () use ( $business ) {
					return $business;
				};
				add_filter( 'pre_option_alg_wc_pdf_invoicing_business', $filter );
			}
			try {
				$doc = self::make_doc( $doc_id, $order_id, $values );
				$pdf = $doc->get_pdf( 'S' );
			} catch ( Throwable $e ) {
				$pdf = new WP_Error( 'alg_wc_pdf_invoicing_preview', sprintf( /* Translators: %s: Error message. */ __( 'The preview could not be made: %s', 'pdf-invoicing-for-woocommerce' ), wp_strip_all_tags( $e->getMessage() ) ) );
			}
			if ( $filter ) {
				remove_filter( 'pre_option_alg_wc_pdf_invoicing_business', $filter );
			}
			return ( is_string( $pdf ) && '' !== $pdf ? $pdf : ( is_wp_error( $pdf ) ? $pdf : new WP_Error( 'alg_wc_pdf_invoicing_preview', __( 'The preview could not be made.', 'pdf-invoicing-for-woocommerce' ) ) ) );
		}

		/**
		 * Document object for the preview (not created, next number, unsaved values).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int   $doc_id   Document ID.
		 * @param int   $order_id Order ID (0 = latest order).
		 * @param array $values   Unsaved document values.
		 *
		 * @return Alg_WC_PDF_Invoicing_Doc
		 */
		public static function make_doc( $doc_id, $order_id = 0, $values = array() ) {
			$type = ( isset( $values['type'] ) ? $values['type'] : alg_wc_pdf_invoicing()->core->get_doc_option( $doc_id, 'type' ) );
			if ( ! $order_id ) {
				$order_id = self::latest_order_id( 'credit_note' === $type );
			}
			$doc = new Alg_WC_PDF_Invoicing_Doc( $order_id, $doc_id );
			if ( ! $doc->order ) {
				$doc->order    = self::sample_order();
				$doc->order_id = 0;
				$shortcodes    = alg_wc_pdf_invoicing()->core->shortcodes;
				if ( $shortcodes ) {
					$shortcodes->order    = $doc->order;
					$shortcodes->order_id = 0;
				}
			}
			$doc->overrides  = $values;
			$doc->force_live = true;
			$doc->data       = array(
				'author' => get_current_user_id(),
				'id'     => self::next_counter( $doc ),
				'date'   => time(),
			);
			return $doc;
		}

		/**
		 * Next number the counter would give (read only).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return int
		 */
		public static function next_counter( $doc ) {
			wp_cache_delete( 'alg_wc_pdf_invoicing_counters', 'options' );
			$counters = get_option( 'alg_wc_pdf_invoicing_counters', array() );
			$counters = ( is_array( $counters ) ? $counters : array() );
			$key      = 'doc_' . (int) $doc->doc_id;
			$next     = (int) ( $counters[ $key ] ?? 1 );
			if (
				'yearly' === $doc->get_doc_option( 'counter_reset' ) &&
				isset( $counters[ $key . '_year' ] ) &&
				(int) $counters[ $key . '_year' ] !== (int) wp_date( 'Y' )
			) {
				$next = 1;
			}
			return max( 1, $next );
		}

		/**
		 * Latest order (with a refund for credit notes when there is one).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param bool $refunded Prefer an order with a refund.
		 *
		 * @return int 0 when the store has no orders.
		 */
		public static function latest_order_id( $refunded = false ) {
			if ( $refunded ) {
				$refunds = wc_get_orders(
					array(
						'type'    => 'shop_order_refund',
						'limit'   => 1,
						'orderby' => 'date',
						'order'   => 'DESC',
					)
				);
				if ( $refunds && $refunds[0]->get_parent_id() ) {
					return (int) $refunds[0]->get_parent_id();
				}
			}
			$ids = wc_get_orders(
				array(
					'type'    => 'shop_order',
					'limit'   => 1,
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'ids',
				)
			);
			return ( $ids ? (int) $ids[0] : 0 );
		}

		/**
		 * Sample order in memory (never saved) for stores without orders.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return WC_Order
		 */
		public static function sample_order() {
			$country = (string) get_option( 'woocommerce_default_country', 'US' );
			$country = ( false !== strpos( $country, ':' ) ? strstr( $country, ':', true ) : $country );
			$order   = new WC_Order();
			$order->set_currency( get_woocommerce_currency() );
			$order->set_date_created( time() );
			$order->set_payment_method_title( __( 'Bank transfer', 'pdf-invoicing-for-woocommerce' ) );
			$address = array(
				'first_name' => __( 'Alex', 'pdf-invoicing-for-woocommerce' ),
				'last_name'  => __( 'Sample', 'pdf-invoicing-for-woocommerce' ),
				'address_1'  => __( '12 Example Street', 'pdf-invoicing-for-woocommerce' ),
				'city'       => __( 'Sampletown', 'pdf-invoicing-for-woocommerce' ),
				'postcode'   => '10001',
				'country'    => $country,
			);
			foreach ( $address as $key => $value ) {
				$order->{"set_billing_{$key}"}( $value );
				$order->{"set_shipping_{$key}"}( $value );
			}
			$order->set_billing_email( 'customer@example.test' );
			$items = array(
				array( __( 'Sample product', 'pdf-invoicing-for-woocommerce' ), 2, 20 ),
				array( __( 'Another sample product', 'pdf-invoicing-for-woocommerce' ), 1, 35 ),
			);
			$sum   = 0;
			foreach ( $items as $row ) {
				$item = new WC_Order_Item_Product();
				$item->set_name( $row[0] );
				$item->set_quantity( $row[1] );
				$item->set_subtotal( $row[1] * $row[2] );
				$item->set_total( $row[1] * $row[2] );
				$order->add_item( $item );
				$sum += $row[1] * $row[2];
			}
			$shipping = new WC_Order_Item_Shipping();
			$shipping->set_method_title( __( 'Flat rate', 'pdf-invoicing-for-woocommerce' ) );
			$shipping->set_total( 5 );
			$order->add_item( $shipping );
			$order->set_shipping_total( 5 );
			$order->set_total( $sum + 5 );
			return apply_filters( 'alg_wc_pdf_invoicing_preview_sample_order', $order );
		}

		/**
		 * Clean posted values.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $values Posted values (unslashed).
		 *
		 * @return array
		 */
		public static function clean_values( $values ) {
			$clean = array();
			foreach ( $values as $key => $value ) {
				if ( ! is_string( $key ) || ! preg_match( '/^[a-z0-9_]+$/', $key ) ) {
					continue;
				}
				if ( is_array( $value ) ) {
					$clean[ $key ] = map_deep( $value, 'sanitize_text_field' );
				} elseif ( in_array( $key, self::$raw_keys, true ) ) {
					$clean[ $key ] = (string) $value;
				} else {
					$clean[ $key ] = sanitize_text_field( (string) $value );
				}
			}
			return $clean;
		}
	}

endif;

new Alg_WC_PDF_Invoicing_Preview();
