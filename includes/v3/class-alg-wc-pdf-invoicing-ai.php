<?php
/**
 * PDF Invoicing for WooCommerce - AI on WPFactory AI credits (free and Pro alike).
 *
 * - "Match my brand" (Template card): accent colour, font and layout from the logo and store name, applied to the
 *   preview only; the merchant clicks Save to keep it.
 * - "Check my invoice" (Overview): what an invoice usually needs in the store's country, from the latest invoice with
 *   the customer's personal data replaced by placeholders.
 * - "Translate labels" (Template card): a draft label set in another language, saved only by the merchant.
 * Nothing is sent until an administrator connects the site on WPFactory > AI Credits. AI never runs by itself and
 * never changes an issued document.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

// The AI library registers its copy here; the newest bundled copy loads on `plugins_loaded` (PHP_INT_MAX).
if ( ! function_exists( 'wpfactory_ai' ) && file_exists( dirname( __DIR__, 2 ) . '/vendor/autoload.php' ) ) {
	require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';
}

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_AI' ) ) :

	/**
	 * Alg_WC_PDF_Invoicing_AI class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_PDF_Invoicing_AI {

		/**
		 * Product id on the WPFactory AI server.
		 */
		const PRODUCT = 'pdf-invoices';

		/**
		 * Nonce action of every AI request.
		 */
		const NONCE = 'alg_wc_pdf_invoicing_ai';

		/**
		 * Most findings shown by "Check my invoice".
		 */
		const MAX_FINDINGS = 8;

		/**
		 * Hooks.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public static function init() {
			add_action( 'init', array( __CLASS__, 'register_product' ), 5 );
			add_action( 'alg_wc_pdf_invoicing_header_right', array( __CLASS__, 'pill' ) );
			add_action( 'alg_wc_pdf_invoicing_document_template_tools', array( __CLASS__, 'template_tools' ), 10, 1 );
			add_action( 'alg_wc_pdf_invoicing_screen_overview_cards', array( __CLASS__, 'check_card' ) );
			add_filter( 'alg_wc_pdf_invoicing_save_document', array( __CLASS__, 'save_labels' ), 10, 3 );
			foreach ( array( 'brand', 'check', 'translate' ) as $task ) {
				add_action( 'wp_ajax_alg_wc_pdf_invoicing_ai_' . $task, array( __CLASS__, 'ajax_' . $task ) );
			}
		}

		/**
		 * The library, when loaded.
		 *
		 * @return object|null
		 */
		public static function lib() {
			return function_exists( 'wpfactory_ai' ) ? wpfactory_ai() : null;
		}

		/**
		 * Show on the AI Credits screen.
		 */
		public static function register_product() {
			if ( self::lib() ) {
				self::lib()->register_product( self::PRODUCT, array( 'name' => __( 'PDF Invoices', 'pdf-invoicing-for-woocommerce' ) ) );
			}
		}

		/**
		 * Whether AI can answer now.
		 *
		 * @return bool
		 */
		public static function ready() {
			return has_filter( 'alg_wc_pdf_invoicing_ai_response' ) || ( self::lib() && self::lib()->is_connected() );
		}

		/**
		 * WPFactory > AI Credits screen.
		 *
		 * @return string
		 */
		public static function credits_url() {
			return self::lib() ? (string) self::lib()->admin_url() : admin_url( 'admin.php?page=wpfactory-ai' );
		}

		/**
		 * Credits pill in the header of our screens.
		 */
		public static function pill() {
			if ( self::lib() ) {
				echo '<div class="wpf-pdi-pill">' . wp_kses_post( self::lib()->pill( self::PRODUCT ) ) . '</div>';
			}
		}

		/*
		 * Lists the AI may choose from.
		 */

		/**
		 * Fonts we ship (TCPDF font id => name).
		 *
		 * @return array
		 */
		public static function fonts() {
			/**
			 * Fonts "Match my brand" may choose.
			 *
			 * @param array $fonts Font id => name.
			 */
			return (array) apply_filters(
				'alg_wc_pdf_invoicing_ai_fonts',
				array(
					'dejavusans' => 'DejaVu Sans',
					'helvetica'  => 'Helvetica',
					'times'      => 'Times',
					'courier'    => 'Courier',
				)
			);
		}

		/**
		 * Visual templates (id => name).
		 *
		 * @return array
		 */
		public static function templates() {
			/**
			 * Visual templates "Match my brand" may choose.
			 *
			 * @param array $templates Template id => name.
			 */
			return (array) apply_filters(
				'alg_wc_pdf_invoicing_ai_templates',
				array(
					'simple' => __( 'Simple', 'pdf-invoicing-for-woocommerce' ),
					'modern' => __( 'Modern', 'pdf-invoicing-for-woocommerce' ),
				)
			);
		}

		/**
		 * Languages for "Translate labels" (code => English name, sent to the AI as the name).
		 *
		 * @return array
		 */
		public static function languages() {
			return (array) apply_filters(
				'alg_wc_pdf_invoicing_ai_languages',
				array(
					'en' => 'English',
					'de' => 'German',
					'fr' => 'French',
					'es' => 'Spanish',
					'it' => 'Italian',
					'pt' => 'Portuguese',
					'nl' => 'Dutch',
					'pl' => 'Polish',
					'cs' => 'Czech',
					'sk' => 'Slovak',
					'hu' => 'Hungarian',
					'ro' => 'Romanian',
					'bg' => 'Bulgarian',
					'el' => 'Greek',
					'hr' => 'Croatian',
					'sl' => 'Slovenian',
					'lt' => 'Lithuanian',
					'lv' => 'Latvian',
					'et' => 'Estonian',
					'fi' => 'Finnish',
					'sv' => 'Swedish',
					'da' => 'Danish',
					'nb' => 'Norwegian',
					'tr' => 'Turkish',
					'uk' => 'Ukrainian',
					'ru' => 'Russian',
					'he' => 'Hebrew',
					'ja' => 'Japanese',
					'zh' => 'Chinese (Simplified)',
					'ko' => 'Korean',
					'id' => 'Indonesian',
					'vi' => 'Vietnamese',
					'th' => 'Thai',
					'hi' => 'Hindi',
				)
			);
		}

		/**
		 * Label ids and their default texts for a document.
		 *
		 * @param int $doc_id Document.
		 *
		 * @return array Label id => text.
		 */
		public static function label_defaults( $doc_id = 0 ) {
			$types = (array) apply_filters(
				'alg_wc_pdf_invoicing_doc_types',
				array(
					'invoice'      => __( 'Invoice', 'pdf-invoicing-for-woocommerce' ),
					'packing_slip' => __( 'Packing slip', 'pdf-invoicing-for-woocommerce' ),
					'custom'       => __( 'Custom', 'pdf-invoicing-for-woocommerce' ),
				)
			);
			$type  = (string) self::doc_option( $doc_id, 'type', 'custom' );
			$title = ( 'custom' !== $type && isset( $types[ $type ] ) ) ? $types[ $type ] : (string) self::doc_option( $doc_id, 'admin_title', __( 'Invoice', 'pdf-invoicing-for-woocommerce' ) );
			$biz   = self::business();
			$labels = array(
				'title'            => $title,
				'number'           => __( 'Number', 'pdf-invoicing-for-woocommerce' ),
				'date'             => __( 'Date', 'pdf-invoicing-for-woocommerce' ),
				'order_number'     => __( 'Order number', 'pdf-invoicing-for-woocommerce' ),
				'order_date'       => __( 'Order date', 'pdf-invoicing-for-woocommerce' ),
				'payment_method'   => __( 'Payment method', 'pdf-invoicing-for-woocommerce' ),
				'shipping_method'  => __( 'Shipping method', 'pdf-invoicing-for-woocommerce' ),
				'billing_address'  => __( 'Billing address', 'pdf-invoicing-for-woocommerce' ),
				'shipping_address' => __( 'Shipping address', 'pdf-invoicing-for-woocommerce' ),
				'vat_id'           => __( 'VAT ID', 'pdf-invoicing-for-woocommerce' ),
				'product'          => __( 'Product', 'pdf-invoicing-for-woocommerce' ),
				'sku'              => __( 'SKU', 'pdf-invoicing-for-woocommerce' ),
				'quantity'         => __( 'Quantity', 'pdf-invoicing-for-woocommerce' ),
				'price'            => __( 'Price', 'pdf-invoicing-for-woocommerce' ),
				'tax'              => __( 'Tax', 'pdf-invoicing-for-woocommerce' ),
				'subtotal'         => __( 'Subtotal', 'pdf-invoicing-for-woocommerce' ),
				'discount'         => __( 'Discount', 'pdf-invoicing-for-woocommerce' ),
				'shipping'         => __( 'Shipping', 'pdf-invoicing-for-woocommerce' ),
				'total'            => __( 'Total', 'pdf-invoicing-for-woocommerce' ),
				'notes'            => __( 'Notes', 'pdf-invoicing-for-woocommerce' ),
				'footer'           => isset( $biz['footer'] ) ? (string) $biz['footer'] : '',
			);
			/**
			 * Default label texts of a document (label id => text).
			 *
			 * @param array $labels Labels.
			 * @param int   $doc_id Document.
			 */
			return (array) apply_filters( 'alg_wc_pdf_invoicing_label_defaults', $labels, $doc_id );
		}

		/**
		 * Saved labels of a document over the defaults.
		 *
		 * @param int $doc_id Document.
		 *
		 * @return array
		 */
		public static function labels( $doc_id = 0 ) {
			$saved = self::doc_option( $doc_id, 'labels', array() );
			$out   = self::label_defaults( $doc_id );
			foreach ( (array) $saved as $id => $text ) {
				if ( isset( $out[ $id ] ) && is_string( $text ) && '' !== trim( $text ) ) {
					$out[ $id ] = $text;
				}
			}
			return $out;
		}

		/**
		 * Fixed list of settings a finding of "Check my invoice" may point to (id => array( label, url )).
		 *
		 * @param int $doc_id Document.
		 *
		 * @return array
		 */
		public static function setting_links( $doc_id = 0 ) {
			$business = array( __( 'Open Your business', 'pdf-invoicing-for-woocommerce' ), self::screen_url( 'business' ) );
			$document = array( __( 'Open the document', 'pdf-invoicing-for-woocommerce' ), self::screen_url( 'document', array( 'doc' => $doc_id ) ) );
			$links    = array(
				'business_name'    => $business,
				'business_address' => $business,
				'business_vat_id'  => $business,
				'business_reg_no'  => $business,
				'business_contact' => $business,
				'footer'           => $business,
				'numbering'        => array( __( 'Open Numbering', 'pdf-invoicing-for-woocommerce' ), self::screen_url( 'numbering' ) ),
				'document_fields'  => $document,
				'document_dates'   => $document,
				'tax_settings'     => array( __( 'Open WooCommerce tax settings', 'pdf-invoicing-for-woocommerce' ), admin_url( 'admin.php?page=wc-settings&tab=tax' ) ),
				'store_address'    => array( __( 'Open WooCommerce store address', 'pdf-invoicing-for-woocommerce' ), admin_url( 'admin.php?page=wc-settings&tab=general' ) ),
			);
			/**
			 * Links of "Check my invoice" findings (setting id => array( label, url )).
			 *
			 * @param array $links  Links.
			 * @param int   $doc_id Document.
			 */
			return (array) apply_filters( 'alg_wc_pdf_invoicing_ai_setting_links', $links, $doc_id );
		}

		/*
		 * Small helpers.
		 */

		/**
		 * One document option, with a fallback.
		 *
		 * @param int    $doc_id  Document.
		 * @param string $key     Sub key.
		 * @param mixed  $default Fallback.
		 *
		 * @return mixed
		 */
		protected static function doc_option( $doc_id, $key, $default = '' ) {
			$opt = get_option( 'alg_wc_pdf_invoicing_doc_' . (int) $doc_id, array() );
			if ( is_array( $opt ) && array_key_exists( $key, $opt ) ) {
				return $opt[ $key ];
			}
			if ( function_exists( 'alg_wc_pdf_invoicing' ) && isset( alg_wc_pdf_invoicing()->core ) && is_object( alg_wc_pdf_invoicing()->core ) ) {
				$v = alg_wc_pdf_invoicing()->core->get_doc_option( (int) $doc_id, $key );
				if ( null !== $v && '' !== $v ) {
					return $v;
				}
			}
			return $default;
		}

		/**
		 * Business details (merged with WooCommerce when the engine is loaded).
		 *
		 * @return array
		 */
		protected static function business() {
			if ( function_exists( 'alg_wc_pdf_invoicing_business' ) ) {
				return (array) alg_wc_pdf_invoicing_business();
			}
			return (array) get_option( 'alg_wc_pdf_invoicing_business', array() );
		}

		/**
		 * Number of documents.
		 *
		 * @return int
		 */
		protected static function total_docs() {
			return max( 1, (int) get_option( 'alg_wc_pdf_invoicing_total_docs', 1 ) );
		}

		/**
		 * A valid document id.
		 *
		 * @param mixed $doc_id Raw id.
		 *
		 * @return int|false
		 */
		protected static function valid_doc( $doc_id ) {
			$doc_id = (int) $doc_id;
			return ( $doc_id >= 0 && $doc_id < self::total_docs() ) ? $doc_id : false;
		}

		/**
		 * First document of type invoice (doc 0 when none).
		 *
		 * @return int
		 */
		public static function invoice_doc() {
			for ( $i = 0; $i < self::total_docs(); $i++ ) {
				if ( 'invoice' === self::doc_option( $i, 'type', '' ) ) {
					return $i;
				}
			}
			return 0;
		}

		/**
		 * Document id of the screen being shown.
		 *
		 * @return int
		 */
		protected static function current_doc() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read only, to pick the document shown.
			foreach ( array( 'doc', 'doc_id' ) as $key ) {
				if ( isset( $_GET[ $key ] ) ) {
					$id = self::valid_doc( absint( $_GET[ $key ] ) );
					return false === $id ? 0 : $id;
				}
			}
			if ( isset( $_GET['section'] ) && preg_match( '/^doc_(\d+)$/', sanitize_key( wp_unslash( $_GET['section'] ) ), $m ) ) {
				$id = self::valid_doc( $m[1] );
				return false === $id ? 0 : $id;
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			return 0;
		}

		/**
		 * Address of one of our screens.
		 *
		 * @param string $screen Screen id (overview, document, business, numbering, emails, advanced).
		 * @param array  $args   Query args.
		 *
		 * @return string
		 */
		public static function screen_url( $screen, $args = array() ) {
			if ( class_exists( 'Alg_WC_PDF_Invoicing_Screens' ) && method_exists( 'Alg_WC_PDF_Invoicing_Screens', 'url' ) ) {
				// The document editor is the "documents" screen with a doc id and a tab.
				$tabs = array(
					'document'  => '',
					'numbering' => 'numbering',
					'emails'    => 'emails',
					'template'  => 'template',
				);
				if ( isset( $tabs[ $screen ] ) ) {
					$args = array_merge( array( 'doc' => 0 ), $args );
					if ( '' !== $tabs[ $screen ] ) {
						$args['tab'] = $tabs[ $screen ];
					}
					$screen = 'documents';
				}
				$url = (string) call_user_func( array( 'Alg_WC_PDF_Invoicing_Screens', 'url' ), $screen, $args );
			} else {
				$section = array(
					'document'  => 'doc_' . ( isset( $args['doc'] ) ? (int) $args['doc'] : 0 ),
					'numbering' => 'counters',
				);
				$url     = admin_url( 'admin.php?page=wc-settings&tab=alg_wc_pdf_invoicing' . ( isset( $section[ $screen ] ) ? '&section=' . $section[ $screen ] : '' ) );
			}
			/**
			 * Address of a plugin screen, for AI links.
			 *
			 * @param string $url    Address.
			 * @param string $screen Screen id.
			 * @param array  $args   Query args.
			 */
			return (string) apply_filters( 'alg_wc_pdf_invoicing_screen_url', $url, $screen, $args );
		}

		/**
		 * Sparkle icon.
		 *
		 * @return string
		 */
		protected static function icon() {
			return '<svg class="wpf-pdi-spark" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2l1.9 5.6L19.5 9.5l-5.6 1.9L12 17l-1.9-5.6L4.5 9.5l5.6-1.9L12 2zm7 12l.9 2.6 2.6.9-2.6.9L19 21l-.9-2.6-2.6-.9 2.6-.9L19 14z"/></svg>';
		}

		/**
		 * Tags allowed in the icon.
		 *
		 * @return array
		 */
		protected static function icon_html() {
			return array(
				'svg'  => array(
					'class'       => true,
					'width'       => true,
					'height'      => true,
					'viewbox'     => true,
					'aria-hidden' => true,
				),
				'path' => array(
					'fill' => true,
					'd'    => true,
				),
			);
		}

		/**
		 * "about N credits".
		 *
		 * @param int|array $credits Estimate, or array( fewest, most ).
		 *
		 * @return string
		 */
		protected static function cost( $credits ) {
			if ( is_array( $credits ) ) {
				/* translators: 1: fewest credits, 2: most credits. */
				return sprintf( _n( '%1$s to %2$s credit', '%1$s to %2$s credits', (int) $credits[1], 'pdf-invoicing-for-woocommerce' ), number_format_i18n( $credits[0] ), number_format_i18n( $credits[1] ) );
			}
			/* translators: %s: number of credits. */
			return sprintf( _n( 'about %s credit', 'about %s credits', $credits, 'pdf-invoicing-for-woocommerce' ), number_format_i18n( $credits ) );
		}

		/**
		 * AI button with its cost, or a "Connect AI Credits" link when the site is not connected.
		 *
		 * @param string $task    brand, check or translate.
		 * @param string $label   Label.
		 * @param int|array $credits Estimate, or array( fewest, most ).
		 * @param int    $doc_id  Document.
		 */
		protected static function button( $task, $label, $credits, $doc_id ) {
			if ( ! self::ready() ) {
				echo '<a class="wpf-pdi-btn secondary wpf-pdi-ai" href="' . esc_url( self::credits_url() ) . '">' . wp_kses( self::icon(), self::icon_html() ) . esc_html( $label ) . '<span class="wpf-pdi-sub-inline">' . esc_html__( 'Connect AI Credits', 'pdf-invoicing-for-woocommerce' ) . '</span></a>';
				return;
			}
			echo '<button type="button" class="wpf-pdi-btn secondary wpf-pdi-ai" data-pdi-ai="' . esc_attr( $task ) . '" data-doc="' . esc_attr( $doc_id ) . '">' . wp_kses( self::icon(), self::icon_html() ) . esc_html( $label ) . '<span class="wpf-pdi-sub-inline">' . esc_html( self::cost( $credits ) ) . '</span></button>';
		}

		/**
		 * Script and its settings (printed in the footer).
		 */
		protected static function enqueue() {
			$file = dirname( __DIR__, 2 ) . '/assets/v3/ai.js';
			$main = defined( 'ALG_WC_PDF_INVOICING_FILE' ) ? ALG_WC_PDF_INVOICING_FILE : dirname( __DIR__, 2 ) . '/pdf-invoicing-for-woocommerce.php';
			wp_enqueue_script( 'alg-wc-pdf-invoicing-ai', plugins_url( 'assets/v3/ai.js', $main ), array(), file_exists( $file ) ? (string) filemtime( $file ) : '3.0.0', true );
			wp_localize_script(
				'alg-wc-pdf-invoicing-ai',
				'algWcPdiAi',
				array(
					'ajax'  => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( self::NONCE ),
					'i18n'  => array(
						'working'    => __( 'Working...', 'pdf-invoicing-for-woocommerce' ),
						'failed'     => __( 'The request failed. Nothing was charged. Try again.', 'pdf-invoicing-for-woocommerce' ),
						'applied'    => __( 'Applied to the preview. Click Save to keep it.', 'pdf-invoicing-for-woocommerce' ),
						'undo'       => __( 'Undo', 'pdf-invoicing-for-woocommerce' ),
						'undone'     => __( 'Back to your previous look.', 'pdf-invoicing-for-woocommerce' ),
						'accent'     => __( 'Accent colour', 'pdf-invoicing-for-woocommerce' ),
						'font'       => __( 'Font', 'pdf-invoicing-for-woocommerce' ),
						'layout'     => __( 'Layout', 'pdf-invoicing-for-woocommerce' ),
						'translated' => __( 'Draft labels filled in below. Check them, then click Save.', 'pdf-invoicing-for-woocommerce' ),
						'reset'      => __( 'Default labels will be used after you click Save.', 'pdf-invoicing-for-woocommerce' ),
						'noFindings' => __( 'Nothing missing was found. AI can miss things: check with your accountant.', 'pdf-invoicing-for-woocommerce' ),
						'aiNote'     => __( 'Written by AI. These are things an invoice usually needs, not legal advice.', 'pdf-invoicing-for-woocommerce' ),
					),
				)
			);
		}

		/*
		 * Screens.
		 */

		/**
		 * Buttons inside the Template card: Match my brand, Translate labels.
		 *
		 * @param mixed $doc_id Document (the screen passes it; read from the address otherwise).
		 */
		public static function template_tools( $doc_id = null ) {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}
			$doc_id = ( is_numeric( $doc_id ) && false !== self::valid_doc( $doc_id ) ) ? (int) $doc_id : self::current_doc();
			self::enqueue();

			// Match my brand.
			echo '<div class="wpf-pdi-ai-tool" data-pdi-ai-tool="brand">';
			echo '<div class="wpf-pdi-ai-row">';
			self::button( 'brand', __( 'Match my brand', 'pdf-invoicing-for-woocommerce' ), 1, $doc_id );
			echo '<span class="wpf-pdi-mute">' . esc_html__( 'Picks a colour, font and layout from your logo and store name.', 'pdf-invoicing-for-woocommerce' ) . '</span>';
			echo '</div><div class="wpf-pdi-ai-out" data-pdi-ai-out="brand" aria-live="polite"></div></div>';

			// Translate labels.
			$saved   = self::doc_option( $doc_id, 'labels', array() );
			$has     = is_array( $saved ) && ! empty( $saved );
			$labels  = self::labels( $doc_id );
			$langs   = self::languages();
			$current = substr( (string) get_locale(), 0, 2 );
			$current = isset( $langs[ $current ] ) && 'en' !== $current ? $current : 'de';
			// Labels feed the ready looks only: hidden (and no credits spent) with Custom HTML.
			$is_html = ( 'custom_html' === (string) self::doc_option( $doc_id, 'template', '' ) );
			echo '<details class="wpf-pdi-ai-tool wpf-pdi-ai-labels" data-pdi-ai-tool="translate" data-show-for="visual"' . ( $is_html ? ' hidden' : '' ) . ( $has ? ' open' : '' ) . '>';
			echo '<summary>' . esc_html__( 'Labels', 'pdf-invoicing-for-woocommerce' ) . ( $has ? ' <span class="wpf-pdi-chip">' . esc_html__( 'Your own', 'pdf-invoicing-for-woocommerce' ) . '</span>' : '' ) . '</summary>';
			echo '<p class="wpf-pdi-mute">' . esc_html__( 'The words printed on this document. Translate them for customers who read another language, then check them and click Save.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			echo '<div class="wpf-pdi-ai-row">';
			echo '<label class="screen-reader-text" for="alg-wc-pdi-ai-lang-' . esc_attr( $doc_id ) . '">' . esc_html__( 'Language', 'pdf-invoicing-for-woocommerce' ) . '</label>';
			echo '<select id="alg-wc-pdi-ai-lang-' . esc_attr( $doc_id ) . '" data-pdi-ai-lang>';
			foreach ( $langs as $code => $name ) {
				echo '<option value="' . esc_attr( $code ) . '"' . selected( $code, $current, false ) . '>' . esc_html( $name ) . '</option>';
			}
			echo '</select>';
			self::button( 'translate', __( 'Translate labels', 'pdf-invoicing-for-woocommerce' ), 1, $doc_id );
			echo '<button type="button" class="wpf-pdi-btn text" data-pdi-ai-reset>' . esc_html__( 'Use default labels', 'pdf-invoicing-for-woocommerce' ) . '</button>';
			echo '</div><div class="wpf-pdi-ai-out" data-pdi-ai-out="translate" aria-live="polite"></div>';
			// Inputs get their name only once the merchant translates or edits, so an untouched card saves nothing.
			echo '<input type="hidden" value="1" data-name="alg_wc_pdf_invoicing_ai_labels_apply" data-pdi-ai-apply' . ( $has ? ' name="alg_wc_pdf_invoicing_ai_labels_apply"' : '' ) . '>';
			echo '<div class="wpf-pdi-ai-label-list">';
			foreach ( $labels as $id => $text ) {
				$name = 'alg_wc_pdf_invoicing_ai_labels[' . $id . ']';
				$attr = ' data-label="' . esc_attr( $id ) . '" data-name="' . esc_attr( $name ) . '"' . ( $has ? ' name="' . esc_attr( $name ) . '"' : '' ) . ' id="alg-wc-pdi-label-' . esc_attr( $doc_id . '-' . $id ) . '"';
				echo '<p class="wpf-pdi-ai-label"><label for="alg-wc-pdi-label-' . esc_attr( $doc_id . '-' . $id ) . '">' . esc_html( self::label_name( $id ) ) . '</label>';
				if ( 'footer' === $id ) {
					echo '<textarea rows="2"' . $attr . '>' . esc_textarea( $text ) . '</textarea></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				} else {
					echo '<input type="text" value="' . esc_attr( $text ) . '"' . $attr . '></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				}
			}
			echo '</div></details>';
		}

		/**
		 * Merchant name of a label id.
		 *
		 * @param string $id Label id.
		 *
		 * @return string
		 */
		protected static function label_name( $id ) {
			$names = array(
				'title'            => __( 'Document title', 'pdf-invoicing-for-woocommerce' ),
				'footer'           => __( 'Footer text', 'pdf-invoicing-for-woocommerce' ),
			);
			if ( isset( $names[ $id ] ) ) {
				return $names[ $id ];
			}
			$defaults = self::label_defaults( 0 );
			return isset( $defaults[ $id ] ) ? (string) $defaults[ $id ] : (string) $id;
		}

		/**
		 * "Check my invoice" card on Overview.
		 */
		public static function check_card() {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}
			$doc_id = self::invoice_doc();
			self::enqueue();
			echo '<section class="wpf-pdi-card wpf-pdi-ai-card" data-pdi-ai-tool="check"><div class="wpf-pdi-card-head"><h2>' . wp_kses( self::icon(), self::icon_html() ) . ' ' . esc_html__( 'Check my invoice', 'pdf-invoicing-for-woocommerce' ) . '</h2></div><div class="wpf-pdi-card-body">';
			echo '<p>' . esc_html__( 'AI reads your latest invoice and your tax settings and lists what an invoice usually needs in your country, with the setting that fixes it. Customer names, addresses, emails and phone numbers are replaced before anything is sent.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			echo '<div class="wpf-pdi-ai-row">';
			self::button( 'check', __( 'Check my invoice', 'pdf-invoicing-for-woocommerce' ), array( 4, 15 ), $doc_id );
			echo '</div><div class="wpf-pdi-ai-out" data-pdi-ai-out="check" aria-live="polite">';
			$saved = get_transient( 'alg_wc_pdf_invoicing_ai_check_' . get_current_user_id() );
			if ( is_array( $saved ) && isset( $saved['findings'] ) ) {
				self::print_findings( $saved );
			}
			echo '</div></div></section>';
		}

		/**
		 * Findings list (also built by the script after a check).
		 *
		 * @param array $result Result of run_check().
		 */
		protected static function print_findings( $result ) {
			echo '<div class="wpf-pdi-answer">';
			if ( '' !== $result['summary'] ) {
				echo '<p><strong>' . esc_html( $result['summary'] ) . '</strong></p>';
			}
			if ( empty( $result['findings'] ) ) {
				echo '<p>' . esc_html__( 'Nothing missing was found. AI can miss things: check with your accountant.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			} else {
				echo '<ul class="wpf-pdi-ai-findings">';
				$links = self::setting_links( isset( $result['doc_id'] ) ? (int) $result['doc_id'] : 0 );
				foreach ( $result['findings'] as $f ) {
					// Build the link again from the setting, so a saved answer always points to the current screens.
					if ( isset( $f['setting'] ) && isset( $links[ $f['setting'] ] ) ) {
						$f['link']       = (string) $links[ $f['setting'] ][1];
						$f['link_label'] = (string) $links[ $f['setting'] ][0];
					}
					echo '<li><strong>' . esc_html( $f['title'] ) . '</strong> ' . esc_html( $f['why'] );
					if ( '' !== $f['link'] ) {
						echo ' <a href="' . esc_url( $f['link'] ) . '">' . esc_html( $f['link_label'] ) . '</a>';
					}
					echo '</li>';
				}
				echo '</ul>';
			}
			echo '<p class="wpf-pdi-mute">' . esc_html__( 'Written by AI. These are things an invoice usually needs, not legal advice.', 'pdf-invoicing-for-woocommerce' ) . '</p></div>';
		}

		/**
		 * Save the label set (filter `alg_wc_pdf_invoicing_save_document`).
		 *
		 * @param array $values Values to save.
		 * @param int   $doc_id Document.
		 * @param array $posted Posted values.
		 *
		 * @return array
		 */
		public static function save_labels( $values, $doc_id, $posted = array() ) {
			$posted = is_array( $posted ) ? $posted : array();
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- the screen checked its nonce before this filter.
			$apply = isset( $posted['alg_wc_pdf_invoicing_ai_labels_apply'] ) || isset( $_POST['alg_wc_pdf_invoicing_ai_labels_apply'] );
			if ( ! $apply || ! current_user_can( 'manage_woocommerce' ) ) {
				return $values;
			}
			if ( isset( $posted['alg_wc_pdf_invoicing_ai_labels'] ) ) {
				$raw = (array) $posted['alg_wc_pdf_invoicing_ai_labels'];
			} else {
				$raw = isset( $_POST['alg_wc_pdf_invoicing_ai_labels'] ) ? (array) wp_unslash( $_POST['alg_wc_pdf_invoicing_ai_labels'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per label below.
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			$values           = is_array( $values ) ? $values : array();
			$values['labels'] = self::clean_labels( $raw, (int) $doc_id );
			if ( empty( $values['labels'] ) ) {
				$values['labels'] = array();
			}
			return $values;
		}

		/**
		 * Known label ids only, sanitized, and only texts that differ from the defaults.
		 *
		 * @param array $raw    Label id => text.
		 * @param int   $doc_id Document.
		 *
		 * @return array
		 */
		public static function clean_labels( $raw, $doc_id ) {
			$defaults = self::label_defaults( $doc_id );
			$out      = array();
			foreach ( (array) $raw as $id => $text ) {
				$id = sanitize_key( $id );
				if ( ! isset( $defaults[ $id ] ) || ! is_scalar( $text ) ) {
					continue;
				}
				$text = 'footer' === $id ? sanitize_textarea_field( (string) $text ) : sanitize_text_field( (string) $text );
				$text = mb_substr( $text, 0, 'footer' === $id ? 500 : 80 );
				if ( '' !== trim( $text ) && $text !== $defaults[ $id ] ) {
					$out[ $id ] = $text;
				}
			}
			return $out;
		}

		/*
		 * Calls.
		 */

		/**
		 * One call with one tool. Returns array( input, request_id ) or WP_Error.
		 *
		 * @param string       $task       Task (shows in usage): brand, check, translate.
		 * @param string       $model      Model.
		 * @param int          $max_tokens Most output tokens.
		 * @param string       $system     System prompt.
		 * @param string|array $user       User message (text, or content blocks).
		 * @param string       $tool       Tool name.
		 * @param array        $schema     Tool input schema.
		 *
		 * @return array|WP_Error
		 */
		public static function ask( $task, $model, $max_tokens, $system, $user, $tool, $schema ) {
			/**
			 * Model for a task.
			 *
			 * @param string $model Model.
			 * @param string $task  Task.
			 */
			$model = (string) apply_filters( 'alg_wc_pdf_invoicing_ai_model', $model, $task );
			$rules = ' Use only the data given. Leave [placeholders] for anything the store must fill in. Never invent VAT numbers, addresses, legal text, deadlines or promises.';
			$body  = array(
				'model'       => $model,
				'max_tokens'  => (int) $max_tokens,
				'system'      => $system . $rules . ' Answer only by calling the ' . $tool . ' tool, exactly once, with no other text.',
				'messages'    => array(
					array(
						'role'    => 'user',
						'content' => $user,
					),
				),
				'tools'       => array(
					array(
						'name'         => $tool,
						'description'  => 'Save the answer.',
						'input_schema' => $schema,
					),
				),
				'tool_choice' => array(
					'type' => 'tool',
					'name' => $tool,
				),
			);
			if ( false === strpos( $model, 'haiku' ) ) {
				// Sonnet 5.5 refuses a forced tool and "thinking disabled" (AI server README): let it choose, strict tool.
				$body['tool_choice']        = array( 'type' => 'auto' );
				$body['tools'][0]['strict'] = true;
				$body['thinking']           = array( 'type' => 'between_tools' );
			}
			/**
			 * Answer an AI call instead of WPFactory AI (tests, own key). Return null to use credits, an Anthropic
			 * message array (with `content`, or array( message, request_id )), or WP_Error.
			 *
			 * @param null|array|WP_Error $answer Answer.
			 * @param array               $body   Anthropic Messages body.
			 * @param string              $task   Task.
			 */
			$pre = apply_filters( 'alg_wc_pdf_invoicing_ai_response', null, $body, $task );
			if ( null !== $pre ) {
				if ( is_wp_error( $pre ) ) {
					return self::plain_error( $pre );
				}
				$r = array(
					'message'    => isset( $pre['message'] ) ? (array) $pre['message'] : (array) $pre,
					'request_id' => isset( $pre['request_id'] ) ? (string) $pre['request_id'] : '',
				);
			} else {
				$ai = self::lib();
				if ( ! $ai || ! $ai->is_connected() ) {
					return new WP_Error( 'wpfactory_ai_not_connected', __( 'Connect AI Credits first: an administrator connects this site on WPFactory > AI Credits. Nothing was sent.', 'pdf-invoicing-for-woocommerce' ) );
				}
				$r = $ai->call( self::PRODUCT, $body, array( 'task' => $task ) );
				if ( is_wp_error( $r ) ) {
					return self::plain_error( $r );
				}
			}
			$blocks = (array) ( isset( $r['message']['content'] ) ? $r['message']['content'] : array() );
			foreach ( $blocks as $block ) {
				if ( isset( $block['type'], $block['name'], $block['input'] ) && 'tool_use' === $block['type'] && $tool === $block['name'] ) {
					return array(
						'input'      => (array) $block['input'],
						'request_id' => (string) $r['request_id'],
					);
				}
			}
			self::refund( (string) $r['request_id'] );
			$stop = isset( $r['message']['stop_reason'] ) ? (string) $r['message']['stop_reason'] : '';
			if ( 'max_tokens' === $stop ) {
				return new WP_Error( 'alg_wc_pdf_invoicing_ai_long', __( 'The AI needed more room than this request allows, so nothing was charged. Try again.', 'pdf-invoicing-for-woocommerce' ) );
			}
			return new WP_Error( 'alg_wc_pdf_invoicing_ai_empty', __( 'The AI answer was empty, so nothing was charged. Try again.', 'pdf-invoicing-for-woocommerce' ) );
		}

		/**
		 * Library errors in our words where needed (nothing is charged on any error).
		 *
		 * @param WP_Error $e Error.
		 *
		 * @return WP_Error
		 */
		protected static function plain_error( $e ) {
			$code = (string) $e->get_error_code();
			if ( 'wpfactory_ai_invalid_product' === $code || false !== stripos( $e->get_error_message(), 'X-WPFactory-Product' ) ) {
				return new WP_Error( 'alg_wc_pdf_invoicing_ai_unknown', __( 'WPFactory AI does not run PDF Invoices tasks yet. Nothing was charged. Please try again later.', 'pdf-invoicing-for-woocommerce' ) );
			}
			return $e;
		}

		/**
		 * Refund a call that gave nothing usable.
		 *
		 * @param string $request_id Request id.
		 */
		public static function refund( $request_id ) {
			if ( '' === (string) $request_id ) {
				return;
			}
			/**
			 * A call is refunded (nothing usable came back).
			 *
			 * @param string $request_id Request id.
			 */
			do_action( 'alg_wc_pdf_invoicing_ai_refund', $request_id );
			if ( self::lib() && self::lib()->is_connected() ) {
				self::lib()->refund( $request_id );
			}
		}

		/**
		 * Error as JSON data: message plus the link that helps.
		 *
		 * @param WP_Error $e Error.
		 *
		 * @return array
		 */
		public static function error_data( $e ) {
			$code = (string) $e->get_error_code();
			$data = array(
				'code'    => $code,
				'message' => $e->get_error_message(),
			);
			if ( 'wpfactory_ai_not_connected' === $code ) {
				$data['link']       = self::credits_url();
				$data['link_label'] = __( 'Connect AI Credits', 'pdf-invoicing-for-woocommerce' );
			} elseif ( 'wpfactory_ai_insufficient_credits' === $code ) {
				$data['link']       = self::credits_url();
				$data['link_label'] = __( 'Buy credits', 'pdf-invoicing-for-woocommerce' );
			}
			return $data;
		}

		/**
		 * Guard for AJAX handlers: nonce and capability.
		 */
		protected static function guard() {
			if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
				wp_send_json_error( array( 'message' => __( 'This page has expired. Reload it and try again.', 'pdf-invoicing-for-woocommerce' ) ), 403 );
			}
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_send_json_error( array( 'message' => __( 'You cannot use this screen.', 'pdf-invoicing-for-woocommerce' ) ), 403 );
			}
		}

		/**
		 * Send a result.
		 *
		 * @param array|WP_Error $res Result.
		 */
		protected static function send( $res ) {
			if ( is_wp_error( $res ) ) {
				wp_send_json_error( self::error_data( $res ) );
			}
			wp_send_json_success( $res );
		}

		/*
		 * 1. Match my brand.
		 */

		/**
		 * Logo as an image block (at most 512 px), or null.
		 *
		 * @return array|null
		 */
		public static function logo_block() {
			$biz = self::business();
			$id  = isset( $biz['logo_id'] ) ? absint( $biz['logo_id'] ) : 0;
			if ( ! $id ) {
				$img = (string) self::doc_option( 0, 'header_img', '' );
				$id  = '' !== $img ? attachment_url_to_postid( $img ) : 0;
			}
			$file = $id ? get_attached_file( $id ) : '';
			if ( ! $file || ! file_exists( $file ) ) {
				return null;
			}
			$type = wp_check_filetype( $file );
			if ( ! in_array( $type['type'], array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true ) ) {
				return null;
			}
			$bytes = '';
			$mime  = 'image/png';
			$ed    = wp_get_image_editor( $file );
			if ( ! is_wp_error( $ed ) ) {
				$ed->resize( 512, 512, false );
				$tmp   = wp_tempnam( 'alg-wc-pdi-logo' );
				$saved = $ed->save( $tmp . '.png', 'image/png' );
				if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) && file_exists( $saved['path'] ) ) {
					$bytes = (string) file_get_contents( $saved['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local temp file.
					wp_delete_file( $saved['path'] );
				}
				wp_delete_file( $tmp );
			}
			if ( '' === $bytes ) {
				// No image editor: send the original only when it is small.
				if ( filesize( $file ) > 400 * KB_IN_BYTES ) {
					return null;
				}
				$bytes = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local upload.
				$mime  = $type['type'];
			}
			return '' === $bytes ? null : array(
				'type'   => 'image',
				'source' => array(
					'type'       => 'base64',
					'media_type' => $mime,
					'data'       => base64_encode( $bytes ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- image for the AI request.
				),
			);
		}

		/**
		 * Match my brand: returns accent, font, template, reason (nothing is saved).
		 *
		 * @param int   $doc_id  Document.
		 * @param array $current Unsaved form values: accent, font, template.
		 *
		 * @return array|WP_Error
		 */
		public static function run_brand( $doc_id, $current = array() ) {
			$fonts     = self::fonts();
			$templates = self::templates();
			$visual    = (array) self::doc_option( $doc_id, 'visual', array() );
			$accent    = isset( $current['accent'] ) ? sanitize_hex_color( (string) $current['accent'] ) : '';
			$accent    = $accent ? $accent : ( isset( $visual['accent'] ) ? (string) sanitize_hex_color( (string) $visual['accent'] ) : '' );
			$font      = isset( $current['font'] ) ? sanitize_key( $current['font'] ) : ( isset( $visual['font'] ) ? sanitize_key( $visual['font'] ) : '' );
			$template  = isset( $current['template'] ) ? sanitize_key( $current['template'] ) : sanitize_key( (string) self::doc_option( $doc_id, 'template', '' ) );
			$fields    = (array) apply_filters( 'alg_wc_pdf_invoicing_template_fields', array() );
			$logo      = self::logo_block();
			$data      = array(
				'store_name'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'store_tagline'   => wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
				'logo'            => $logo ? 'attached as an image' : 'none (choose from the store name only)',
				'current_accent'  => $accent ? $accent : 'none',
				'current_font'    => $font ? $font : 'none',
				'current_layout'  => $template ? $template : 'none',
				'paper_size'      => (string) self::doc_option( $doc_id, 'page_format', 'A4' ),
				'fields_shown'    => array_values( array_map( 'strval', $fields ) ),
				'fonts_allowed'   => $fonts,
				'layouts_allowed' => $templates,
			);
			$content   = array();
			if ( $logo ) {
				$content[] = $logo;
			}
			$content[] = array(
				'type' => 'text',
				'text' => wp_json_encode( $data ),
			);
			$res       = self::ask(
				'brand',
				'claude-haiku-5-5',
				400,
				'You style the PDF invoice of a small online shop to match its brand. Look at the logo (if any) and the store name. Choose: an accent colour as a 6 digit hex code taken from the logo, dark enough to read on white paper (contrast at least 4.5 to 1); one font id from fonts_allowed; one layout id from layouts_allowed. Give a reason of at most 25 plain words in English.',
				$content,
				'save_brand',
				array(
					'type'                 => 'object',
					'properties'           => array(
						'accent' => array( 'type' => 'string' ),
						'font'   => array(
							'type' => 'string',
							'enum' => array_keys( $fonts ),
						),
						'layout' => array(
							'type' => 'string',
							'enum' => array_keys( $templates ),
						),
						'reason' => array( 'type' => 'string' ),
					),
					'required'             => array( 'accent', 'font', 'layout', 'reason' ),
					'additionalProperties' => false,
				)
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$in     = $res['input'];
			$accent = isset( $in['accent'] ) ? sanitize_hex_color( '#' . ltrim( (string) $in['accent'], '#' ) ) : '';
			$font   = isset( $in['font'] ) ? sanitize_key( $in['font'] ) : '';
			$layout = isset( $in['layout'] ) ? sanitize_key( $in['layout'] ) : '';
			if ( ! $accent || 7 !== strlen( $accent ) || ! isset( $fonts[ $font ] ) || ! isset( $templates[ $layout ] ) ) {
				self::refund( $res['request_id'] );
				return new WP_Error( 'alg_wc_pdf_invoicing_ai_empty', __( 'The AI answer could not be used, so nothing was charged. Try again.', 'pdf-invoicing-for-woocommerce' ) );
			}
			return array(
				'accent'         => strtolower( $accent ),
				'font'           => $font,
				'font_label'     => (string) $fonts[ $font ],
				'template'       => $layout,
				'template_label' => (string) $templates[ $layout ],
				'reason'         => mb_substr( sanitize_text_field( isset( $in['reason'] ) ? (string) $in['reason'] : '' ), 0, 200 ),
			);
		}

		/**
		 * AJAX: Match my brand.
		 */
		public static function ajax_brand() {
			self::guard();
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in guard().
			$doc_id  = self::valid_doc( isset( $_POST['doc_id'] ) ? absint( $_POST['doc_id'] ) : 0 );
			$current = array();
			foreach ( array( 'accent', 'font', 'template' ) as $key ) {
				if ( isset( $_POST[ $key ] ) && '' !== $_POST[ $key ] ) {
					$current[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				}
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			if ( false === $doc_id ) {
				wp_send_json_error( array( 'message' => __( 'Document not found.', 'pdf-invoicing-for-woocommerce' ) ) );
			}
			self::send( self::run_brand( $doc_id, $current ) );
		}

		/*
		 * 2. Check my invoice.
		 */

		/**
		 * Latest order to read: the newest with this document created, else the newest order.
		 *
		 * @param int $doc_id Document.
		 *
		 * @return WC_Order|null
		 */
		protected static function latest_order( $doc_id ) {
			$orders = wc_get_orders(
				array(
					'limit'   => 20,
					'orderby' => 'date',
					'order'   => 'DESC',
					'type'    => 'shop_order',
				)
			);
			foreach ( $orders as $order ) {
				$data = $order->get_meta( '_alg_wc_pdf_invoicing_data' );
				if ( is_array( $data ) && ! empty( $data[ $doc_id ] ) ) {
					return $order;
				}
			}
			return $orders ? $orders[0] : null;
		}

		/**
		 * Customer values of an order, longest first (to replace with placeholders).
		 *
		 * @param WC_Order $order Order.
		 *
		 * @return array Value => placeholder.
		 */
		public static function customer_values( $order ) {
			$map = array();
			$add = function ( $value, $placeholder ) use ( &$map ) {
				$value = trim( wp_strip_all_tags( (string) $value ) );
				if ( mb_strlen( $value ) >= 2 ) {
					$map[ $value ] = $placeholder;
				}
			};
			foreach ( array( 'billing', 'shipping' ) as $type ) {
				$get = function ( $field ) use ( $order, $type ) {
					$method = 'get_' . $type . '_' . $field;
					return is_callable( array( $order, $method ) ) ? (string) $order->$method() : '';
				};
				$add( trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) ), '[customer name]' );
				$add( trim( $get( 'last_name' ) . ' ' . $get( 'first_name' ) ), '[customer name]' );
				$add( $get( 'first_name' ), '[customer name]' );
				$add( $get( 'last_name' ), '[customer name]' );
				$add( $get( 'company' ), '[customer company]' );
				$add( $get( 'address_1' ), '[customer address]' );
				$add( $get( 'address_2' ), '[customer address]' );
				$add( $get( 'city' ), '[customer city]' );
				$add( $get( 'postcode' ), '[customer postcode]' );
				$add( $get( 'email' ), '[customer email]' );
				$phone = $get( 'phone' );
				$add( $phone, '[customer phone]' );
				$add( preg_replace( '/[^0-9+]/', '', $phone ), '[customer phone]' );
				foreach ( preg_split( '/<br\s*\/?>/i', (string) ( 'billing' === $type ? $order->get_formatted_billing_address() : $order->get_formatted_shipping_address() ) ) as $line ) {
					$add( $line, '[customer address]' );
				}
			}
			$add( $order->get_customer_note(), '[customer note]' );
			$add( $order->get_customer_ip_address(), '[customer ip]' );
			foreach ( array( '_billing_vat_number', '_vat_number', 'billing_vat', '_billing_eu_vat_number', 'vat_number', '_billing_vat' ) as $key ) {
				$add( $order->get_meta( $key ), '[customer vat id]' );
			}
			$user = $order->get_user();
			if ( $user ) {
				$add( $user->display_name, '[customer name]' );
				$add( $user->user_login, '[customer name]' );
				$add( $user->user_email, '[customer email]' );
			}
			uksort(
				$map,
				function ( $a, $b ) {
					return mb_strlen( $b ) - mb_strlen( $a );
				}
			);
			return $map;
		}

		/**
		 * Invoice text of an order with the customer's personal data replaced by placeholders.
		 *
		 * @param int      $doc_id Document.
		 * @param WC_Order $order  Order.
		 *
		 * @return string
		 */
		public static function invoice_text( $doc_id, $order ) {
			$html = '';
			if ( class_exists( 'Alg_WC_PDF_Invoicing_Doc' ) ) {
				ob_start();
				try {
					$doc = new Alg_WC_PDF_Invoicing_Doc( $order->get_id(), $doc_id );
					if ( ! $doc->is_created() ) {
						// Not made yet: read it as the preview shows it, with the next number and today's date.
						$doc->force_live = true;
						$doc->data       = array(
							'author' => get_current_user_id(),
							'id'     => ( class_exists( 'Alg_WC_PDF_Invoicing_Preview' ) ? Alg_WC_PDF_Invoicing_Preview::next_counter( $doc ) : 1 ),
							'date'   => time(),
						);
					}
					$html = (string) $doc->get_html();
				} catch ( Throwable $e ) {
					$html = '';
				}
				ob_end_clean();
			}
			$html = preg_replace( '#<(style|script)[^>]*>.*?</\1>#is', '', $html );
			$html = preg_replace( '#<br\s*/?>|</(p|div|tr|h[1-6]|li|table)>#i', "\n", $html );
			$html = preg_replace( '#</t[dh]>#i', ' | ', $html );
			$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
			$text = preg_replace( "/[ \t]+/", ' ', $text );
			$text = trim( preg_replace( "/\s*\n\s*/", "\n", $text ) );
			$text = self::scrub( $text, $order );
			return mb_substr( $text, 0, 6000 );
		}

		/**
		 * Replace the customer's personal data in a text.
		 *
		 * @param string   $text  Text.
		 * @param WC_Order $order Order.
		 *
		 * @return string
		 */
		public static function scrub( $text, $order ) {
			foreach ( self::customer_values( $order ) as $value => $placeholder ) {
				$text = str_ireplace( $value, $placeholder, $text );
			}
			// Any other email address that is not the store's own.
			$biz  = self::business();
			$keep = array_filter( array_map( 'strtolower', array( isset( $biz['email'] ) ? (string) $biz['email'] : '', (string) get_option( 'admin_email' ), (string) get_option( 'woocommerce_email_from_address' ) ) ) );
			$text = preg_replace_callback(
				'/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
				function ( $m ) use ( $keep ) {
					return in_array( strtolower( $m[0] ), $keep, true ) ? $m[0] : '[customer email]';
				},
				$text
			);
			// IP addresses.
			return preg_replace( '/\b\d{1,3}(?:\.\d{1,3}){3}\b/', '[customer ip]', $text );
		}

		/**
		 * Data sent by "Check my invoice" (no customer data).
		 *
		 * @param int $doc_id Document.
		 *
		 * @return array
		 */
		public static function check_payload( $doc_id ) {
			$order   = self::latest_order( $doc_id );
			$biz     = self::business();
			$classes = class_exists( 'WC_Tax' ) ? WC_Tax::get_tax_class_slugs() : array();
			$rates   = array();
			if ( class_exists( 'WC_Tax' ) ) {
				foreach ( array_merge( array( '' ), $classes ) as $class ) {
					$n = count( WC_Tax::get_rates_for_tax_class( $class ) );
					if ( $n ) {
						$rates[ '' === $class ? 'standard' : $class ] = $n;
					}
				}
			}
			return array(
				'store_country'       => class_exists( 'WC' ) && WC()->countries ? WC()->countries->get_base_country() : (string) get_option( 'woocommerce_default_country' ),
				'currency'            => get_woocommerce_currency(),
				'taxes_enabled'       => wc_tax_enabled(),
				'prices_include_tax'  => wc_prices_include_tax(),
				'tax_shown_in_cart'   => (string) get_option( 'woocommerce_tax_display_cart' ),
				'tax_rates_per_class' => $rates,
				'seller_details_set'  => array(
					'name'    => ! empty( $biz['name'] ),
					'address' => ! empty( $biz['address'] ),
					'vat_id'  => ! empty( $biz['vat_id'] ),
					'reg_no'  => ! empty( $biz['reg_no'] ),
					'email'   => ! empty( $biz['email'] ),
					'phone'   => ! empty( $biz['phone'] ),
				),
				'document_type'       => (string) self::doc_option( $doc_id, 'type', 'custom' ),
				'number_format'       => (string) self::doc_option( $doc_id, 'number_format', '' ),
				'counter_reset'       => (string) self::doc_option( $doc_id, 'counter_reset', 'never' ),
				'invoice_text'        => $order ? self::invoice_text( $doc_id, $order ) : 'no orders yet',
			);
		}

		/**
		 * Check my invoice: up to 8 findings, each with the setting that fixes it.
		 *
		 * @param int $doc_id Document.
		 *
		 * @return array|WP_Error
		 */
		public static function run_check( $doc_id ) {
			$links = self::setting_links( $doc_id );
			$ids   = array_merge( array_keys( $links ), array( 'none' ) );
			$res   = self::ask(
				'check',
				'claude-sonnet-5-5',
				900,
				'You review the PDF invoice of a small online shop. You get the store country, currency, tax settings, which seller details are set, the numbering, and the text of the latest invoice where customer data is replaced by [customer ...] placeholders (those are fine, never report them). List at most 8 things the invoice is missing or shows wrongly that an invoice usually needs in that country (for example seller VAT ID, tax rate per line, tax amount, sequential number, invoice date, seller address, customer address). For each: a short title, why it is usually required in that country in one sentence, and the setting id from the list that fixes it (none when no setting fits). Say "usually required", never claim legal certainty. If you do not know the rules of that country, say so in the summary and list only general items. Write in plain English. Summary at most 25 words.',
				wp_json_encode(
					array(
						'settings_ids' => $ids,
						'store'        => self::check_payload( $doc_id ),
					)
				),
				'save_findings',
				array(
					'type'                 => 'object',
					'properties'           => array(
						'summary'  => array( 'type' => 'string' ),
						'findings' => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'title'   => array( 'type' => 'string' ),
									'why'     => array( 'type' => 'string' ),
									'setting' => array(
										'type' => 'string',
										'enum' => $ids,
									),
								),
								'required'             => array( 'title', 'why', 'setting' ),
								'additionalProperties' => false,
							),
						),
					),
					'required'             => array( 'summary', 'findings' ),
					'additionalProperties' => false,
				)
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$findings = array();
			foreach ( (array) ( isset( $res['input']['findings'] ) ? $res['input']['findings'] : array() ) as $f ) {
				if ( count( $findings ) >= self::MAX_FINDINGS ) {
					break;
				}
				$title = isset( $f['title'] ) ? sanitize_text_field( (string) $f['title'] ) : '';
				if ( '' === trim( $title ) ) {
					continue;
				}
				$setting    = isset( $f['setting'] ) ? sanitize_key( $f['setting'] ) : 'none';
				$findings[] = array(
					'title'      => mb_substr( $title, 0, 120 ),
					'why'        => mb_substr( sanitize_text_field( isset( $f['why'] ) ? (string) $f['why'] : '' ), 0, 300 ),
					'setting'    => isset( $links[ $setting ] ) ? $setting : 'none',
					'link'       => isset( $links[ $setting ] ) ? (string) $links[ $setting ][1] : '',
					'link_label' => isset( $links[ $setting ] ) ? (string) $links[ $setting ][0] : '',
				);
			}
			$summary = mb_substr( sanitize_text_field( isset( $res['input']['summary'] ) ? (string) $res['input']['summary'] : '' ), 0, 300 );
			if ( '' === $summary && ! $findings ) {
				self::refund( $res['request_id'] );
				return new WP_Error( 'alg_wc_pdf_invoicing_ai_empty', __( 'The AI answer was empty, so nothing was charged. Try again.', 'pdf-invoicing-for-woocommerce' ) );
			}
			$result = array(
				'summary'  => $summary,
				'findings' => $findings,
				'doc_id'   => (int) $doc_id,
			);
			set_transient( 'alg_wc_pdf_invoicing_ai_check_' . get_current_user_id(), $result, DAY_IN_SECONDS );
			return $result;
		}

		/**
		 * AJAX: Check my invoice.
		 */
		public static function ajax_check() {
			self::guard();
			$doc_id = self::valid_doc( isset( $_POST['doc_id'] ) ? absint( $_POST['doc_id'] ) : self::invoice_doc() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
			if ( false === $doc_id ) {
				wp_send_json_error( array( 'message' => __( 'Document not found.', 'pdf-invoicing-for-woocommerce' ) ) );
			}
			self::send( self::run_check( $doc_id ) );
		}

		/*
		 * 3. Translate labels.
		 */

		/**
		 * Translate labels: returns a draft label set (nothing is saved).
		 *
		 * @param int    $doc_id   Document.
		 * @param string $language Language code from languages().
		 * @param array  $labels   Unsaved label texts (label id => text); saved or default texts when empty.
		 *
		 * @return array|WP_Error
		 */
		public static function run_translate( $doc_id, $language, $labels = array() ) {
			$langs = self::languages();
			if ( ! isset( $langs[ $language ] ) ) {
				return new WP_Error( 'alg_wc_pdf_invoicing_ai_lang', __( 'Choose a language first.', 'pdf-invoicing-for-woocommerce' ) );
			}
			$source = self::labels( $doc_id );
			foreach ( (array) $labels as $id => $text ) {
				if ( isset( $source[ $id ] ) && is_scalar( $text ) ) {
					$source[ $id ] = 'footer' === $id ? sanitize_textarea_field( (string) $text ) : sanitize_text_field( (string) $text );
				}
			}
			$source = array_filter(
				$source,
				function ( $t ) {
					return '' !== trim( (string) $t );
				}
			);
			$props  = array();
			foreach ( array_keys( $source ) as $id ) {
				$props[ $id ] = array( 'type' => 'string' );
			}
			$res = self::ask(
				'translate',
				'claude-haiku-5-5',
				700,
				'You translate the printed labels of a shop document (invoice, packing slip) into ' . $langs[ $language ] . '. Use the short words that documents in that language normally use. Keep [placeholders], shortcodes in square brackets, numbers and names unchanged. Return every label id given, each translated.',
				wp_json_encode(
					array(
						'language' => $langs[ $language ],
						'labels'   => $source,
					)
				),
				'save_labels',
				array(
					'type'                 => 'object',
					'properties'           => array(
						'labels' => array(
							'type'                 => 'object',
							'properties'           => $props ? $props : (object) array(),
							'required'             => array_keys( $props ),
							'additionalProperties' => false,
						),
					),
					'required'             => array( 'labels' ),
					'additionalProperties' => false,
				)
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$out = array();
			foreach ( (array) ( isset( $res['input']['labels'] ) ? $res['input']['labels'] : array() ) as $id => $text ) {
				$id = sanitize_key( $id );
				if ( isset( $source[ $id ] ) && is_scalar( $text ) && '' !== trim( (string) $text ) ) {
					$text       = 'footer' === $id ? sanitize_textarea_field( (string) $text ) : sanitize_text_field( (string) $text );
					$out[ $id ] = mb_substr( $text, 0, 'footer' === $id ? 500 : 80 );
				}
			}
			if ( ! $out ) {
				self::refund( $res['request_id'] );
				return new WP_Error( 'alg_wc_pdf_invoicing_ai_empty', __( 'The AI answer was empty, so nothing was charged. Try again.', 'pdf-invoicing-for-woocommerce' ) );
			}
			return array(
				'language' => $language,
				'labels'   => $out,
			);
		}

		/**
		 * AJAX: Translate labels.
		 */
		public static function ajax_translate() {
			self::guard();
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in guard().
			$doc_id = self::valid_doc( isset( $_POST['doc_id'] ) ? absint( $_POST['doc_id'] ) : 0 );
			$lang   = isset( $_POST['language'] ) ? sanitize_key( wp_unslash( $_POST['language'] ) ) : '';
			$labels = isset( $_POST['labels'] ) && is_array( $_POST['labels'] ) ? wp_unslash( $_POST['labels'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per label in run_translate().
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			if ( false === $doc_id ) {
				wp_send_json_error( array( 'message' => __( 'Document not found.', 'pdf-invoicing-for-woocommerce' ) ) );
			}
			self::send( self::run_translate( $doc_id, $lang, $labels ) );
		}
	}

	Alg_WC_PDF_Invoicing_AI::init();

endif;

if ( ! function_exists( 'alg_wc_pdf_invoicing_labels' ) ) {
	/**
	 * Label texts of a document: the merchant's own set (sub key `labels`) over the defaults.
	 *
	 * @param int $doc_id Document.
	 *
	 * @return array Label id => text.
	 */
	function alg_wc_pdf_invoicing_labels( $doc_id = 0 ) {
		return Alg_WC_PDF_Invoicing_AI::labels( $doc_id );
	}
}
