<?php
/**
 * PDF Invoicing for WooCommerce - Visual templates (3.x).
 *
 * Builds the document from order data with a ready-made layout (`templates/v3/<id>.php`) instead of the custom HTML.
 * Used when a document's "template" option is not "custom_html". Output is plain tables and inline styles, the HTML
 * subset TCPDF draws well.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_Template' ) ) :

	class Alg_WC_PDF_Invoicing_Template {

		/**
		 * Visual templates (id => label).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function templates() {
			return apply_filters(
				'alg_wc_pdf_invoicing_templates',
				array(
					'simple' => __( 'Simple', 'pdf-invoicing-for-woocommerce' ),
					'modern' => __( 'Modern', 'pdf-invoicing-for-woocommerce' ),
				)
			);
		}

		/**
		 * Template file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $id Template ID.
		 *
		 * @return string
		 */
		public static function file( $id ) {
			$file = alg_wc_pdf_invoicing()->plugin_path() . '/templates/v3/' . sanitize_key( $id ) . '.php';
			return apply_filters( 'alg_wc_pdf_invoicing_template_file', $file, $id );
		}

		/**
		 * Does the template exist?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $id Template ID.
		 *
		 * @return bool
		 */
		public static function exists( $id ) {
			$templates = self::templates();
			return ( isset( $templates[ $id ] ) && is_file( self::file( $id ) ) );
		}

		/**
		 * Fields the visual templates can show (id => label). Pro adds `qr`.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function fields() {
			return apply_filters(
				'alg_wc_pdf_invoicing_template_fields',
				array(
					'logo'             => __( 'Logo', 'pdf-invoicing-for-woocommerce' ),
					'business_address' => __( 'Business address', 'pdf-invoicing-for-woocommerce' ),
					'business_contact' => __( 'Business email and phone', 'pdf-invoicing-for-woocommerce' ),
					'business_vat'     => __( 'Business VAT ID and registration number', 'pdf-invoicing-for-woocommerce' ),
					'billing_address'  => __( 'Billing address', 'pdf-invoicing-for-woocommerce' ),
					'shipping_address' => __( 'Shipping address', 'pdf-invoicing-for-woocommerce' ),
					'customer_vat'     => __( 'Customer VAT ID', 'pdf-invoicing-for-woocommerce' ),
					'customer_contact' => __( 'Customer email and phone', 'pdf-invoicing-for-woocommerce' ),
					'sku'              => __( 'SKU', 'pdf-invoicing-for-woocommerce' ),
					'item_meta'        => __( 'Product options (variations, add-ons)', 'pdf-invoicing-for-woocommerce' ),
					'weight'           => __( 'Weight (packing slips)', 'pdf-invoicing-for-woocommerce' ),
					'tax_column'       => __( 'Tax per line', 'pdf-invoicing-for-woocommerce' ),
					'tax_breakdown'    => __( 'Tax per rate', 'pdf-invoicing-for-woocommerce' ),
					'payment_method'   => __( 'Payment method', 'pdf-invoicing-for-woocommerce' ),
					'shipping_method'  => __( 'Shipping method', 'pdf-invoicing-for-woocommerce' ),
					'customer_note'    => __( 'Customer note', 'pdf-invoicing-for-woocommerce' ),
					'total_in_words'   => __( 'Total in words', 'pdf-invoicing-for-woocommerce' ),
					'signature'        => __( 'Signature lines', 'pdf-invoicing-for-woocommerce' ),
					'footer'           => __( 'Footer text', 'pdf-invoicing-for-woocommerce' ),
					'page_numbers'     => __( 'Page numbers', 'pdf-invoicing-for-woocommerce' ),
				)
			);
		}

		/**
		 * Visual settings of a document, completed with the defaults.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return array accent, font, show.
		 */
		public static function visual( $doc ) {
			$default = alg_wc_pdf_invoicing_get_default( 'visual' );
			$visual  = $doc->get_doc_option( 'visual' );
			$visual  = ( is_array( $visual ) ? $visual : array() );
			$visual  = array_merge( $default, $visual );
			$accent  = sanitize_hex_color( (string) $visual['accent'] );
			if ( ! $accent ) {
				$accent = $default['accent'];
			}
			if ( 4 === strlen( $accent ) ) {
				$accent = '#' . $accent[1] . $accent[1] . $accent[2] . $accent[2] . $accent[3] . $accent[3];
			}
			$visual['accent'] = strtoupper( $accent );
			$visual['font']   = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $visual['font'] ) );
			if ( '' === $visual['font'] ) {
				$visual['font'] = $default['font'];
			}
			$visual['show'] = array_values( array_filter( (array) $visual['show'], 'is_string' ) );
			return $visual;
		}

		/**
		 * Page setup for visual templates: options the TCPDF header and footer read.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return array
		 */
		public static function option_overrides( $doc ) {
			$visual   = self::visual( $doc );
			$show     = array_flip( $visual['show'] );
			$business = alg_wc_pdf_invoicing_business();
			$labels   = self::saved_labels( $doc );
			$footer   = ( isset( $show['footer'] ) ? trim( isset( $labels['footer'] ) ? $labels['footer'] : $business['footer'] ) : '' );
			$pages    = isset( $show['page_numbers'] );
			$rtl      = ( 'yes' === $doc->get_doc_option( 'rtl' ) );
			$html     = '';
			if ( '' !== $footer || $pages ) {
				$html = '<table cellpadding="0" cellspacing="0"><tr>' .
					'<td width="76%" style="text-align:' . ( $rtl ? 'right' : 'left' ) . ';">' . nl2br( esc_html( $footer ), false ) . '</td>' .
					'<td width="24%" style="text-align:' . ( $rtl ? 'right' : 'left' ) . ';">' . ( $pages ? esc_html(
						sprintf(
							/* Translators: 1: Page number, 2: Total pages. */
							__( 'Page %1$s of %2$s', 'pdf-invoicing-for-woocommerce' ),
							'%page_num%',
							'%total_pages%'
						)
					) : '' ) . '</td>' .
				'</tr></table>';
			}
			return apply_filters(
				'alg_wc_pdf_invoicing_template_option_overrides',
				array(
					'enable_header'                   => 'no',
					'margin_top'                      => 14,
					'font_family'                     => $visual['font'],
					'font_size'                       => 9,
					'line_color'                      => '#DDDDDD',
					'html_style'                      => '',
					'html_content_wpautop'            => 'no',
					'html_content_force_balance_tags' => 'no',
					'enable_footer'                   => 'yes',
					'footer_text'                     => $html,
					'footer_text_align'               => 'L',
					'footer_font_family'              => $visual['font'],
					'footer_font_size'                => 7,
					'footer_text_color'               => '#6B6B6B',
					'footer_line_color'               => '#DDDDDD',
					'footer_height'                   => 14,
				),
				$doc
			);
		}

		/**
		 * HTML of the document.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return string
		 */
		public static function get_html( $doc ) {
			$d    = self::data( $doc );
			$file = self::file( $d['template'] );
			ob_start();
			include $file;
			$body = (string) ob_get_clean();
			$body = trim( preg_replace( array( '/>[ \t]*[\r\n]\s*/', '/\s*[\r\n][ \t]*</' ), array( '>', '<' ), $body ) ); // Layout whitespace would print as stray spaces.
			return '<meta charset="UTF-8">' . apply_filters( 'alg_wc_pdf_invoicing_get_html_content', $body, $doc );
		}

		/**
		 * Money as text for the PDF.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param float             $amount Amount.
		 * @param WC_Abstract_Order $order  Order (currency).
		 *
		 * @return string HTML.
		 */
		public static function money( $amount, $order ) {
			$args = ( $order ? array( 'currency' => $order->get_currency() ) : array() );
			return wp_strip_all_tags( wc_price( (float) $amount, $args ) );
		}

		/**
		 * Logo as an inline image (no file path or URL reaches the PDF library).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int   $attachment_id Attachment ID.
		 * @param float $max_h         Maximum height in mm.
		 * @param float $max_w         Maximum width in mm.
		 *
		 * @return string HTML or empty.
		 */
		public static function logo_html( $attachment_id, $max_h = 18, $max_w = 60 ) {
			$file = ( $attachment_id ? get_attached_file( $attachment_id ) : '' );
			if ( ! $file || ! is_file( $file ) ) {
				return '';
			}
			$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, array( 'png', 'jpg', 'jpeg', 'gif' ), true ) ) {
				return '';
			}
			// PNG transparency needs GD or Imagick in TCPDF.
			if ( 'png' === $ext && ! function_exists( 'imagecreatefrompng' ) && ! extension_loaded( 'imagick' ) ) {
				return '';
			}
			$size = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( empty( $size[0] ) || empty( $size[1] ) ) {
				return '';
			}
			$ratio = $size[0] / $size[1];
			$h     = (float) $max_h;
			$w     = $h * $ratio;
			if ( $w > $max_w ) {
				$w = (float) $max_w;
				$h = $w / $ratio;
			}
			$data = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( ! $data ) {
				return '';
			}
			return '<img src="@' . base64_encode( $data ) . '" width="' . round( $w, 2 ) . 'mm" height="' . round( $h, 2 ) . 'mm">'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		/**
		 * Mix a colour with white.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $hex    Colour.
		 * @param float  $amount 0 = colour, 1 = white.
		 *
		 * @return string
		 */
		public static function tint( $hex, $amount ) {
			$rgb = alg_wc_pdf_invoicing_hex_to_rgb( $hex );
			$out = '#';
			foreach ( $rgb as $c ) {
				$out .= sprintf( '%02X', (int) round( $c + ( 255 - $c ) * $amount ) );
			}
			return $out;
		}

		/**
		 * Refund a credit note is about.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return WC_Order_Refund|false
		 */
		public static function get_refund( $doc ) {
			$refund_id = (int) $doc->refund_id;
			if ( ! $refund_id && ! empty( $doc->data['refund_id'] ) ) {
				$refund_id = (int) $doc->data['refund_id'];
			}
			$refund_id = (int) apply_filters( 'alg_wc_pdf_invoicing_template_refund_id', $refund_id, $doc );
			if ( $refund_id ) {
				$refund = wc_get_order( $refund_id );
				return ( $refund && is_a( $refund, 'WC_Order_Refund' ) ? $refund : false );
			}
			$refunds = ( $doc->order ? $doc->order->get_refunds() : array() );
			return ( $refunds ? $refunds[0] : false );
		}

		/**
		 * Number of the invoice of the same order (credit notes refer to it).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return string
		 */
		public static function invoice_number( $doc ) {
			$core = alg_wc_pdf_invoicing()->core;
			foreach ( $core->get_enabled_docs() as $doc_id ) {
				if ( (int) $doc_id === (int) $doc->doc_id || 'invoice' !== $core->get_doc_option( $doc_id, 'type' ) ) {
					continue;
				}
				$invoice = new Alg_WC_PDF_Invoicing_Doc( $doc->order_id, $doc_id );
				if ( $invoice->is_created() ) {
					return $invoice->get_number();
				}
			}
			return '';
		}

		/**
		 * Saved label texts of the current render (label id => text).
		 *
		 * @var array
		 */
		protected static $labels = array();

		/**
		 * Labels the merchant saved for a document (sub key "labels", the ids of alg_wc_pdf_invoicing_labels()).
		 * Only non-empty texts; everything else keeps the template's own wording.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return array
		 */
		public static function saved_labels( $doc ) {
			$saved = $doc->get_doc_option( 'labels' );
			$out   = array();
			foreach ( ( is_array( $saved ) ? $saved : array() ) as $id => $text ) {
				if ( is_string( $id ) && is_string( $text ) && '' !== trim( $text ) ) {
					$out[ $id ] = trim( wp_strip_all_tags( $text ) );
				}
			}
			return (array) apply_filters( 'alg_wc_pdf_invoicing_template_labels', $out, $doc );
		}

		/**
		 * Label text: the saved one, or the template default.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $id      Label ID.
		 * @param string $default Default text.
		 *
		 * @return string
		 */
		public static function l( $id, $default ) {
			return ( isset( self::$labels[ $id ] ) ? self::$labels[ $id ] : $default );
		}

		/**
		 * Everything a template prints, escaped and ready (HTML strings).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc Document.
		 *
		 * @return array
		 */
		public static function data( $doc ) {
			self::$labels = self::saved_labels( $doc );
			$order    = $doc->order;
			$visual   = self::visual( $doc );
			$show     = array_flip( $visual['show'] );
			$type     = (string) $doc->get_doc_option( 'type' );
			$types    = alg_wc_pdf_invoicing_doc_types();
			$rtl      = ( 'yes' === $doc->get_doc_option( 'rtl' ) );
			$business = alg_wc_pdf_invoicing_business();
			$dfmt     = get_option( 'date_format', 'Y-m-d' );
			$doc_ts   = ( ! empty( $doc->data['date'] ) ? (int) $doc->data['date'] : time() );
			$is_slip  = ( 'packing_slip' === $type );
			$is_cn    = ( 'credit_note' === $type );
			$refund   = ( $is_cn ? self::get_refund( $doc ) : false );

			// Title.
			$titles = array(
				'invoice'      => __( 'Invoice', 'pdf-invoicing-for-woocommerce' ),
				'packing_slip' => __( 'Packing slip', 'pdf-invoicing-for-woocommerce' ),
				'credit_note'  => __( 'Credit note', 'pdf-invoicing-for-woocommerce' ),
				'proforma'     => __( 'Proforma invoice', 'pdf-invoicing-for-woocommerce' ),
			);
			$title  = ( isset( $titles[ $type ] ) ? $titles[ $type ] : wp_strip_all_tags( (string) $doc->get_doc_option( 'admin_title' ) ) );
			if ( '' === $title && isset( $types[ $type ] ) ) {
				$title = $types[ $type ];
			}
			$title = apply_filters( 'alg_wc_pdf_invoicing_template_title', self::l( 'title', $title ), $doc );

			// Business block.
			$biz = array(
				'name'    => esc_html( $business['name'] ),
				'logo'    => ( isset( $show['logo'] ) ? self::logo_html( $business['logo_id'], 18, 62 ) : '' ),
				'address' => ( isset( $show['business_address'] ) && '' !== $business['address'] ? nl2br( esc_html( $business['address'] ), false ) : '' ),
				'lines'   => array(),
			);
			if ( isset( $show['business_contact'] ) ) {
				foreach ( array( 'email', 'phone' ) as $key ) {
					if ( '' !== $business[ $key ] ) {
						$biz['lines'][] = esc_html( $business[ $key ] );
					}
				}
			}
			if ( isset( $show['business_vat'] ) ) {
				if ( '' !== $business['vat_id'] ) {
					$biz['lines'][] = esc_html( self::l( 'vat_id', __( 'VAT ID', 'pdf-invoicing-for-woocommerce' ) ) . ': ' . $business['vat_id'] );
				}
				if ( '' !== $business['reg_no'] ) {
					/* Translators: %s: Company registration number. */
					$biz['lines'][] = esc_html( sprintf( __( 'Registration number: %s', 'pdf-invoicing-for-woocommerce' ), $business['reg_no'] ) );
				}
			}

			// Document details.
			$meta       = array();
			$number_lbl = array(
				'invoice'      => __( 'Invoice number', 'pdf-invoicing-for-woocommerce' ),
				'packing_slip' => __( 'Packing slip number', 'pdf-invoicing-for-woocommerce' ),
				'credit_note'  => __( 'Credit note number', 'pdf-invoicing-for-woocommerce' ),
				'proforma'     => __( 'Proforma number', 'pdf-invoicing-for-woocommerce' ),
			);
			$date_lbl   = array(
				'invoice'      => __( 'Invoice date', 'pdf-invoicing-for-woocommerce' ),
				'credit_note'  => __( 'Credit note date', 'pdf-invoicing-for-woocommerce' ),
				'packing_slip' => __( 'Date', 'pdf-invoicing-for-woocommerce' ),
			);
			$meta[] = array( self::l( 'number', ( $number_lbl[ $type ] ?? __( 'Number', 'pdf-invoicing-for-woocommerce' ) ) ), esc_html( wp_strip_all_tags( $doc->get_number() ) ) );
			$meta[] = array( self::l( 'date', ( $date_lbl[ $type ] ?? __( 'Date', 'pdf-invoicing-for-woocommerce' ) ) ), esc_html( wp_date( $dfmt, $doc_ts ) ) );
			if ( $is_cn ) {
				$invoice_number = self::invoice_number( $doc );
				if ( '' !== $invoice_number ) {
					$meta[] = array( __( 'Refers to invoice', 'pdf-invoicing-for-woocommerce' ), esc_html( wp_strip_all_tags( $invoice_number ) ) );
				}
			}
			if ( $order ) {
				$meta[] = array( self::l( 'order_number', __( 'Order number', 'pdf-invoicing-for-woocommerce' ) ), esc_html( $order->get_order_number() ) );
				if ( $order->get_date_created() ) {
					$meta[] = array( self::l( 'order_date', __( 'Order date', 'pdf-invoicing-for-woocommerce' ) ), esc_html( wc_format_datetime( $order->get_date_created(), $dfmt ) ) );
				}
				if ( ! $is_slip && isset( $show['payment_method'] ) && '' !== $order->get_payment_method_title() ) {
					$meta[] = array( self::l( 'payment_method', __( 'Payment method', 'pdf-invoicing-for-woocommerce' ) ), esc_html( wp_strip_all_tags( $order->get_payment_method_title() ) ) );
				}
				if ( $is_slip && isset( $show['shipping_method'] ) && '' !== $order->get_shipping_method() ) {
					$meta[] = array( self::l( 'shipping_method', __( 'Shipping method', 'pdf-invoicing-for-woocommerce' ) ), esc_html( wp_strip_all_tags( $order->get_shipping_method() ) ) );
				}
			}

			// Addresses.
			$addresses = array();
			if ( $order ) {
				$billing = ( isset( $show['billing_address'] ) ? $order->get_formatted_billing_address() : '' );
				$lines   = array();
				if ( isset( $show['customer_contact'] ) ) {
					if ( $order->get_billing_email() ) {
						$lines[] = esc_html( $order->get_billing_email() );
					}
					if ( $order->get_billing_phone() ) {
						$lines[] = esc_html( $order->get_billing_phone() );
					}
				}
				if ( isset( $show['customer_vat'] ) ) {
					$vat = alg_wc_pdf_invoicing_order_vat_id( $order );
					if ( '' !== $vat ) {
							$lines[] = esc_html( self::l( 'vat_id', __( 'VAT ID', 'pdf-invoicing-for-woocommerce' ) ) . ': ' . $vat );
					}
				}
				$billing_html = self::address_html( $billing, $lines );
				$shipping     = ( $order->has_shipping_address() ? $order->get_formatted_shipping_address() : '' );
				if ( $is_slip ) {
					$ship_html = self::address_html( ( '' !== $shipping ? $shipping : $order->get_formatted_billing_address() ), ( $order->get_shipping_phone() ? array( esc_html( $order->get_shipping_phone() ) ) : array() ) );
					$addresses[] = array( self::l( 'shipping_address', __( 'Ship to', 'pdf-invoicing-for-woocommerce' ) ), $ship_html );
					if ( '' !== $shipping && '' !== $billing_html ) {
						$addresses[] = array( self::l( 'billing_address', __( 'Bill to', 'pdf-invoicing-for-woocommerce' ) ), $billing_html );
					}
				} else {
					if ( '' !== $billing_html ) {
						$addresses[] = array( self::l( 'billing_address', __( 'Bill to', 'pdf-invoicing-for-woocommerce' ) ), $billing_html );
					}
					if ( isset( $show['shipping_address'] ) && '' !== $shipping ) {
						$addresses[] = array( self::l( 'shipping_address', __( 'Ship to', 'pdf-invoicing-for-woocommerce' ) ), self::address_html( $shipping, array() ) );
					}
				}
			}

			// Lines and totals.
			$lines = ( $is_slip ? self::slip_lines( $order, $show ) : ( $is_cn ? self::refund_lines( $refund, $order, $show ) : self::order_lines( $order, $show ) ) );

			// Notes under the lines.
			$notes = array();
			if ( $order ) {
				if ( ! $is_slip && isset( $show['shipping_method'] ) && '' !== $order->get_shipping_method() ) {
					$notes[] = array( self::l( 'shipping_method', __( 'Shipping method', 'pdf-invoicing-for-woocommerce' ) ), esc_html( wp_strip_all_tags( $order->get_shipping_method() ) ) );
				}
				if ( $is_cn && $refund && '' !== (string) $refund->get_reason() ) {
					$notes[] = array( __( 'Reason', 'pdf-invoicing-for-woocommerce' ), esc_html( $refund->get_reason() ) );
				}
				if ( isset( $show['customer_note'] ) && '' !== trim( (string) $order->get_customer_note() ) ) {
					$notes[] = array( self::l( 'notes', __( 'Customer note', 'pdf-invoicing-for-woocommerce' ) ), nl2br( esc_html( $order->get_customer_note() ), false ) );
				}
				if ( ! $is_slip && isset( $show['total_in_words'] ) && function_exists( 'alg_wc_pdf_invoicing_number_to_words' ) ) {
					$total = (float) ( $is_cn && $refund ? $refund->get_amount() : $order->get_total() );
					$whole = (int) floor( $total );
					$cents = (int) round( ( $total - $whole ) * 100 );
					$words = trim( preg_replace( '/\s+/', ' ', (string) alg_wc_pdf_invoicing_number_to_words( $whole ) ) );
					if ( '' !== $words ) {
						$notes[] = array( __( 'Total in words', 'pdf-invoicing-for-woocommerce' ), esc_html( $words . ' ' . $order->get_currency() . ' ' . sprintf( '%02d', $cents ) . '/100' ) );
					}
				}
			}

			$data = array(
				'doc'       => $doc,
				'order'     => $order,
				'template'  => (string) $doc->get_doc_option( 'template' ),
				'type'      => $type,
				'title'     => esc_html( $title ),
				'accent'    => $visual['accent'],
				'tint'      => self::tint( $visual['accent'], 0.9 ),
				'muted'     => '#6B6B6B',
				'line'      => '#DDDDDD',
				'show'      => $show,
				'rtl'       => $rtl,
				'start'     => ( $rtl ? 'right' : 'left' ),
				'end'       => ( $rtl ? 'left' : 'right' ),
				'business'  => $biz,
				'meta'      => $meta,
				'addresses' => $addresses,
				'columns'   => $lines['columns'],
				'items'     => $lines['items'],
				'totals'    => $lines['totals'],
				'notes'     => $notes,
				'signature' => ( isset( $show['signature'] ) && ! $is_slip ),
			);
			return apply_filters( 'alg_wc_pdf_invoicing_template_data', $data, $doc );
		}

		/**
		 * Address block.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $address WooCommerce formatted address (HTML with <br>).
		 * @param array  $lines   Extra escaped lines.
		 *
		 * @return string HTML.
		 */
		public static function address_html( $address, $lines ) {
			$parts = array();
			if ( '' !== trim( (string) $address ) ) {
				$parts = array_map( 'trim', preg_split( '/<br\s*\/?>/i', $address ) );
				$parts = array_map( 'esc_html', array_map( 'wp_strip_all_tags', $parts ) );
			}
			$parts = array_filter( array_merge( $parts, $lines ), 'strlen' );
			return implode( '<br>', $parts );
		}

		/**
		 * Product name with SKU and options under it (never a separate SKU column, so SKUs never wrap).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order_Item_Product $item Item.
		 * @param array                 $show Shown fields.
		 *
		 * @return string HTML.
		 */
		public static function item_name_html( $item, $show ) {
			$html = '<b>' . esc_html( wp_strip_all_tags( $item->get_name() ) ) . '</b>';
			$sub  = array();
			if ( isset( $show['sku'] ) && is_callable( array( $item, 'get_product' ) ) ) {
				$product = $item->get_product();
				if ( $product && '' !== (string) $product->get_sku() ) {
					$sub[] = esc_html( self::l( 'sku', __( 'SKU', 'pdf-invoicing-for-woocommerce' ) ) . ': ' . $product->get_sku() );
				}
			}
			if ( isset( $show['item_meta'] ) && is_callable( array( $item, 'get_formatted_meta_data' ) ) ) {
				foreach ( $item->get_formatted_meta_data() as $meta ) {
					$sub[] = esc_html( trim( wp_strip_all_tags( $meta->display_key ) ) . ': ' . trim( wp_strip_all_tags( $meta->display_value ) ) );
				}
			}
			if ( $sub ) {
				$html .= '<br><span style="font-size:7.5pt;color:#6B6B6B;">' . implode( '<br>', $sub ) . '</span>';
			}
			return $html;
		}

		/**
		 * Invoice lines (also proforma and custom documents).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order $order Order.
		 * @param array    $show  Shown fields.
		 *
		 * @return array columns, items, totals.
		 */
		public static function order_lines( $order, $show ) {
			$out = array(
				'columns' => array(),
				'items'   => array(),
				'totals'  => array(),
			);
			if ( ! $order ) {
				return $out;
			}
			$has_tax = ( (float) $order->get_total_tax() > 0 );
			$tax_col = ( $has_tax && isset( $show['tax_column'] ) );
			$out['columns'] = array(
				'name'  => array( self::l( 'product', __( 'Product', 'pdf-invoicing-for-woocommerce' ) ), ( $tax_col ? 50 : 58 ), 'start' ),
				'qty'   => array( self::l( 'quantity', __( 'Qty', 'pdf-invoicing-for-woocommerce' ) ), ( $tax_col ? 8 : 10 ), 'center' ),
				'price' => array( self::l( 'price', __( 'Price', 'pdf-invoicing-for-woocommerce' ) ), ( $tax_col ? 14 : 16 ), 'end' ),
			);
			if ( $tax_col ) {
				$out['columns']['tax'] = array( self::l( 'tax', __( 'Tax', 'pdf-invoicing-for-woocommerce' ) ), 13, 'end' );
			}
			$out['columns']['total'] = array( self::l( 'total', __( 'Total', 'pdf-invoicing-for-woocommerce' ) ), ( $tax_col ? 15 : 16 ), 'end' );

			foreach ( $order->get_items( 'line_item' ) as $item ) {
				$qty = (float) $item->get_quantity();
				$row = array(
					'name'  => self::item_name_html( $item, $show ),
					'qty'   => esc_html( wc_stock_amount( $qty ) ),
					'price' => self::money( $qty ? (float) $item->get_subtotal() / $qty : 0, $order ),
					'total' => self::money( $item->get_subtotal(), $order ),
				);
				if ( $tax_col ) {
					$row['tax'] = self::money( $item->get_subtotal_tax(), $order );
				}
				$out['items'][] = $row;
			}

			// Totals.
			$out['totals'][] = array( self::l( 'subtotal', __( 'Subtotal', 'pdf-invoicing-for-woocommerce' ) ), self::money( $order->get_subtotal(), $order ), false );
			if ( (float) $order->get_total_discount() > 0 ) {
				$codes           = $order->get_coupon_codes();
				$label           = self::l( 'discount', __( 'Discount', 'pdf-invoicing-for-woocommerce' ) ) . ( $codes ? ' (' . implode( ', ', $codes ) . ')' : '' );
				$out['totals'][] = array( $label, self::money( -1 * (float) $order->get_total_discount(), $order ), false );
			}
			if ( $order->get_items( 'shipping' ) ) {
				$out['totals'][] = array( self::l( 'shipping', __( 'Shipping', 'pdf-invoicing-for-woocommerce' ) ), self::money( $order->get_shipping_total(), $order ), false );
			}
			foreach ( $order->get_fees() as $fee ) {
				$out['totals'][] = array( wp_strip_all_tags( $fee->get_name() ), self::money( $fee->get_total(), $order ), false );
			}
			if ( $has_tax ) {
				if ( isset( $show['tax_breakdown'] ) ) {
					foreach ( $order->get_tax_totals() as $tax ) {
						$rate            = ( ! empty( $tax->rate_id ) && class_exists( 'WC_Tax' ) ? WC_Tax::get_rate_percent( $tax->rate_id ) : '' );
						$label           = wp_strip_all_tags( $tax->label ) . ( '' !== $rate && false === strpos( $tax->label, $rate ) ? ' ' . $rate : '' );
						$out['totals'][] = array( $label, self::money( $tax->amount, $order ), false );
					}
				} else {
					$out['totals'][] = array( self::l( 'tax', __( 'Tax', 'pdf-invoicing-for-woocommerce' ) ), self::money( $order->get_total_tax(), $order ), false );
				}
			}
			$out['totals'][] = array( self::l( 'total', __( 'Total', 'pdf-invoicing-for-woocommerce' ) ), self::money( $order->get_total(), $order ), true );
			$refunded        = (float) $order->get_total_refunded();
			if ( $refunded > 0 ) {
				$out['totals'][] = array( __( 'Refunded', 'pdf-invoicing-for-woocommerce' ), self::money( -1 * $refunded, $order ), false );
				$out['totals'][] = array( __( 'Total after refunds', 'pdf-invoicing-for-woocommerce' ), self::money( (float) $order->get_total() - $refunded, $order ), false );
			}
			return $out;
		}

		/**
		 * Credit note lines: the refunded lines with negative amounts.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order_Refund|false $refund Refund.
		 * @param WC_Order              $order  Order.
		 * @param array                 $show   Shown fields.
		 *
		 * @return array columns, items, totals.
		 */
		public static function refund_lines( $refund, $order, $show ) {
			$out = array(
				'columns' => array(
					'name'  => array( self::l( 'product', __( 'Product', 'pdf-invoicing-for-woocommerce' ) ), 50, 'start' ),
					'qty'   => array( self::l( 'quantity', __( 'Qty', 'pdf-invoicing-for-woocommerce' ) ), 8, 'center' ),
					'price' => array( self::l( 'price', __( 'Price', 'pdf-invoicing-for-woocommerce' ) ), 14, 'end' ),
					'tax'   => array( self::l( 'tax', __( 'Tax', 'pdf-invoicing-for-woocommerce' ) ), 13, 'end' ),
					'total' => array( self::l( 'total', __( 'Total', 'pdf-invoicing-for-woocommerce' ) ), 15, 'end' ),
				),
				'items'   => array(),
				'totals'  => array(),
			);
			if ( ! $refund ) {
				return $out;
			}
			$subtotal = 0;
			foreach ( $refund->get_items( array( 'line_item', 'shipping', 'fee' ) ) as $item ) {
				$qty   = abs( (float) $item->get_quantity() );
				$total = -1 * abs( (float) $item->get_total() );
				$tax   = -1 * abs( (float) $item->get_total_tax() );
				if ( 0.0 === $total && 0.0 === $tax ) {
					continue;
				}
				$subtotal        += $total;
				$out['items'][]   = array(
					'name'  => ( $item->is_type( 'line_item' ) ? self::item_name_html( $item, $show ) : '<b>' . esc_html( wp_strip_all_tags( $item->get_name() ) ) . '</b>' ),
					'qty'   => esc_html( wc_stock_amount( $qty ? $qty : 1 ) ),
					'price' => self::money( $qty ? $total / $qty : $total, $order ),
					'tax'   => self::money( $tax, $order ),
					'total' => self::money( $total, $order ),
				);
			}
			$amount = -1 * abs( (float) $refund->get_amount() );
			if ( empty( $out['items'] ) ) {
				// Refund of an amount only (no lines picked).
				$reason         = trim( (string) $refund->get_reason() );
				$out['items'][] = array(
					'name'  => '<b>' . esc_html( '' !== $reason ? $reason : __( 'Refund', 'pdf-invoicing-for-woocommerce' ) ) . '</b>',
					'qty'   => '1',
					'price' => self::money( $amount, $order ),
					'tax'   => self::money( 0, $order ),
					'total' => self::money( $amount, $order ),
				);
				$out['totals'][] = array( self::l( 'total', __( 'Total', 'pdf-invoicing-for-woocommerce' ) ), self::money( $amount, $order ), true );
				return $out;
			}
			$out['totals'][] = array( self::l( 'subtotal', __( 'Subtotal', 'pdf-invoicing-for-woocommerce' ) ), self::money( $subtotal, $order ), false );
			foreach ( $refund->get_tax_totals() as $tax ) {
				if ( 0.0 === (float) $tax->amount ) {
					continue;
				}
				$rate            = ( ! empty( $tax->rate_id ) && class_exists( 'WC_Tax' ) ? WC_Tax::get_rate_percent( $tax->rate_id ) : '' );
				$label           = wp_strip_all_tags( $tax->label ) . ( '' !== $rate && false === strpos( $tax->label, $rate ) ? ' ' . $rate : '' );
				$out['totals'][] = array( $label, self::money( -1 * abs( (float) $tax->amount ), $order ), false );
			}
			$out['totals'][] = array( self::l( 'total', __( 'Total', 'pdf-invoicing-for-woocommerce' ) ), self::money( $amount, $order ), true );
			return $out;
		}

		/**
		 * Packing slip lines: no prices, quantities and weights.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order $order Order.
		 * @param array    $show  Shown fields.
		 *
		 * @return array columns, items, totals.
		 */
		public static function slip_lines( $order, $show ) {
			$out = array(
				'columns' => array(),
				'items'   => array(),
				'totals'  => array(),
			);
			if ( ! $order ) {
				return $out;
			}
			$rows   = array();
			$qty    = 0;
			$weight = 0.0;
			$any_w  = false;
			foreach ( $order->get_items( 'line_item' ) as $item ) {
				$q       = (float) $item->get_quantity() + (float) $order->get_qty_refunded_for_item( $item->get_id() );
				$product = $item->get_product();
				$w       = ( $product && '' !== (string) $product->get_weight() ? (float) $product->get_weight() * $q : null );
				if ( null !== $w ) {
					$any_w   = true;
					$weight += $w;
				}
				$qty   += $q;
				$rows[] = array(
					'name'   => self::item_name_html( $item, $show ),
					'qty'    => esc_html( wc_stock_amount( $q ) ),
					'weight' => ( null !== $w ? esc_html( wc_format_weight( $w ) ) : '' ),
				);
			}
			$with_w         = ( $any_w && isset( $show['weight'] ) );
			$out['columns'] = array(
				'name' => array( self::l( 'product', __( 'Product', 'pdf-invoicing-for-woocommerce' ) ), ( $with_w ? 68 : 84 ), 'start' ),
				'qty'  => array( self::l( 'quantity', __( 'Qty', 'pdf-invoicing-for-woocommerce' ) ), ( $with_w ? 14 : 16 ), 'center' ),
			);
			if ( $with_w ) {
				$out['columns']['weight'] = array( __( 'Weight', 'pdf-invoicing-for-woocommerce' ), 18, 'end' );
			}
			$out['items']    = $rows;
			$out['totals'][] = array( __( 'Items', 'pdf-invoicing-for-woocommerce' ), esc_html( wc_stock_amount( $qty ) ), ! $with_w );
			if ( $with_w ) {
				$out['totals'][] = array( __( 'Total weight', 'pdf-invoicing-for-woocommerce' ), esc_html( wc_format_weight( $weight ) ), true );
			}
			return $out;
		}

		/**
		 * Lines table (shared by the templates).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $d     Template data.
		 * @param array $style head_bg, head_color, head_border, row_border, zebra.
		 *
		 * @return string HTML.
		 */
		public static function items_table( $d, $style ) {
			$align = function ( $a ) use ( $d ) {
				return ( 'start' === $a ? $d['start'] : ( 'end' === $a ? $d['end'] : 'center' ) );
			};
			$html  = '<table cellpadding="5" cellspacing="0" style="width:100%;">';
			$html .= '<thead><tr>';
			foreach ( $d['columns'] as $col ) {
				$html .= '<th width="' . (int) $col[1] . '%" style="text-align:' . $align( $col[2] ) . ';font-weight:bold;font-size:8pt;color:' . $style['head_color'] . ';' .
					( $style['head_bg'] ? 'background-color:' . $style['head_bg'] . ';border-left:0.1mm solid ' . $style['head_bg'] . ';border-right:0.1mm solid ' . $style['head_bg'] . ';' : '' ) .
					'border-bottom:' . $style['head_border'] . ';">' . esc_html( $col[0] ) . '</th>';
			}
			$html .= '</tr></thead><tbody>';
			$i     = 0;
			foreach ( $d['items'] as $row ) {
				$bg    = ( ! empty( $style['zebra'] ) && 1 === $i % 2 ? 'background-color:' . $style['zebra'] . ';' : '' );
				$html .= '<tr nobr="true">';
				foreach ( $d['columns'] as $key => $col ) {
					$html .= '<td width="' . (int) $col[1] . '%" style="text-align:' . $align( $col[2] ) . ';border-bottom:' . $style['row_border'] . ';' . $bg . '">' . ( $row[ $key ] ?? '' ) . '</td>';
				}
				$html .= '</tr>';
				++$i;
			}
			if ( empty( $d['items'] ) ) {
				$html .= '<tr><td width="100%" style="color:#6B6B6B;">' . esc_html__( 'No items.', 'pdf-invoicing-for-woocommerce' ) . '</td></tr>';
			}
			$html .= '</tbody></table>';
			return $html;
		}

		/**
		 * Totals table (shared by the templates).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $d     Template data.
		 * @param array $style total_bg, total_color.
		 *
		 * @return string HTML.
		 */
		public static function totals_table( $d, $style ) {
			$html = '<table cellpadding="4" cellspacing="0" style="width:100%;">';
			foreach ( $d['totals'] as $row ) {
				$strong = ! empty( $row[2] );
				$cell   = ( $strong ?
					'font-weight:bold;font-size:10pt;color:' . $style['total_color'] . ';' . ( $style['total_bg'] ? 'background-color:' . $style['total_bg'] . ';border:0.3mm solid ' . $style['total_bg'] . ';' : 'border-top:0.3mm solid ' . $d['accent'] . ';' ) :
					'color:#333333;'
				);
				$html  .= '<tr nobr="true">' .
					'<td width="58%" style="text-align:' . $d['end'] . ';' . $cell . '">' . esc_html( $row[0] ) . '</td>' .
					'<td width="42%" style="text-align:' . $d['end'] . ';' . $cell . '">' . $row[1] . '</td>' .
				'</tr>';
			}
			$html .= '</table>';
			return $html;
		}

		/**
		 * Notes block (payment, shipping, customer note, total in words) and signature lines.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $d Template data.
		 *
		 * @return string HTML.
		 */
		public static function notes_html( $d ) {
			$html = '';
			foreach ( $d['notes'] as $note ) {
				$html .= '<span style="font-size:7.5pt;color:#6B6B6B;">' . esc_html( $note[0] ) . '</span><br>' . $note[1] . '<br><br>';
			}
			return $html;
		}

		/**
		 * Signature lines.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $d Template data.
		 *
		 * @return string HTML.
		 */
		public static function signature_html( $d ) {
			if ( empty( $d['signature'] ) ) {
				return '';
			}
			return '<br><br><br><table cellpadding="4" cellspacing="0" style="width:100%;"><tr nobr="true">' .
				'<td width="44%" style="border-top:0.3mm solid #999999;font-size:7.5pt;color:#6B6B6B;">' . esc_html__( 'Issued by', 'pdf-invoicing-for-woocommerce' ) . '</td>' .
				'<td width="12%"></td>' .
				'<td width="44%" style="border-top:0.3mm solid #999999;font-size:7.5pt;color:#6B6B6B;">' . esc_html__( 'Received by', 'pdf-invoicing-for-woocommerce' ) . '</td>' .
			'</tr></table>';
		}
	}

endif;
