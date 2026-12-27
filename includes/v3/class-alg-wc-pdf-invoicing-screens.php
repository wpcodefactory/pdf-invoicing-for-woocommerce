<?php
/**
 * PDF Invoicing for WooCommerce - Admin screens (3.x): Overview, Documents, Your business, Advanced.
 *
 * Every screen saves into the option keys and sub keys of 2.x (plus the 3.x sub keys). A value the merchant did not
 * change is never written, so saving an untouched screen leaves the options exactly as they were.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 *
 * @package WPFactory\WC_PDF_Invoicing
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_Screens' ) ) :

	/**
	 * Alg_WC_PDF_Invoicing_Screens class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_PDF_Invoicing_Screens {

		/**
		 * Main page slug.
		 */
		const PAGE = 'alg-wc-pdf-invoicing';

		/**
		 * Capability.
		 */
		const CAP = 'manage_woocommerce';

		/**
		 * Transient with the documents made lately (Overview), cleared when a document is made or deleted.
		 */
		const MADE_CACHE = 'alg_wc_pdf_invoicing_made';

		/**
		 * Menu parent.
		 *
		 * @var string
		 */
		protected $parent = 'woocommerce';

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			add_action( 'alg_wc_pdf_invoicing_doc_created', array( __CLASS__, 'forget_made' ) );
			add_action( 'woocommerce_update_order', array( __CLASS__, 'forget_made' ) );
			if ( ! is_admin() ) {
				return;
			}
			add_action( 'init', array( $this, 'menu_library' ) );
			add_action( 'admin_menu', array( $this, 'menu' ), 30 );
			add_action( 'admin_head', array( $this, 'hide_pages' ) );
			add_filter( 'parent_file', array( $this, 'parent_file' ) );
			add_filter( 'submenu_file', array( $this, 'submenu_file' ) );
			add_action( 'admin_init', array( $this, 'redirect_old_screens' ), 1 );
			add_filter( 'woocommerce_settings_tabs_array', array( $this, 'hide_wc_tab' ), PHP_INT_MAX );
			add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
			add_filter( 'admin_body_class', array( $this, 'body_class' ) );
			add_action( 'in_admin_header', array( $this, 'quiet_notices' ), PHP_INT_MAX );
			add_action( 'admin_post_alg_wc_pdf_invoicing_screen_save', array( $this, 'handle_save' ) );
			add_action( 'admin_post_alg_wc_pdf_invoicing_add_document', array( $this, 'handle_add_document' ) );
		}

		/*
		 * Menu, addresses, assets.
		 */

		/**
		 * Screens: id => page slug.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function pages() {
			return array(
				'overview'  => self::PAGE,
				'documents' => self::PAGE . '-documents',
				'business'  => self::PAGE . '-business',
				'advanced'  => self::PAGE . '-advanced',
			);
		}

		/**
		 * Screen labels.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public function labels() {
			return array(
				'overview'  => __( 'Overview', 'pdf-invoicing-for-woocommerce' ),
				'documents' => __( 'Documents', 'pdf-invoicing-for-woocommerce' ),
				'business'  => __( 'Your business', 'pdf-invoicing-for-woocommerce' ),
				'advanced'  => __( 'Advanced', 'pdf-invoicing-for-woocommerce' ),
			);
		}

		/**
		 * URL of a screen (raw).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $screen Screen id.
		 * @param array  $args   Args.
		 *
		 * @return string
		 */
		public static function url( $screen = 'overview', $args = array() ) {
			$pages = self::pages();
			$page  = isset( $pages[ $screen ] ) ? $pages[ $screen ] : self::PAGE;
			$url   = add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
			/**
			 * Address of a screen.
			 *
			 * @param string $url    URL.
			 * @param string $screen Screen id.
			 * @param array  $args   Args.
			 */
			return (string) apply_filters( 'alg_wc_pdf_invoicing_screen_url', $url, $screen, $args );
		}

		/**
		 * Current screen id, or '' when not ours.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public static function current() {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen check only.
			$id   = array_search( $page, self::pages(), true );
			return ( false === $id ? '' : $id );
		}

		/**
		 * Load the WPFactory menu library early (it adds the top menu on `admin_menu`).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function menu_library() {
			if ( class_exists( '\WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu' ) ) {
				$menu = \WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();
				if ( method_exists( $menu, 'get_menu_slug' ) ) {
					$this->parent = $menu->get_menu_slug();
				}
			}
		}

		/**
		 * Menu: one visible item "PDF Invoices", the other screens registered under the same parent and hidden.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function menu() {
			$title = __( 'PDF Invoices', 'pdf-invoicing-for-woocommerce' );
			foreach ( self::pages() as $id => $slug ) {
				add_submenu_page(
					$this->parent,
					$title,
					'overview' === $id ? __( 'PDF Invoices', 'pdf-invoicing-for-woocommerce' ) : $this->labels()[ $id ],
					self::CAP, // phpcs:ignore WordPress.WP.Capabilities.Unknown
					$slug,
					array( $this, 'render' )
				);
			}
		}

		/**
		 * Hide the inner screens from the menu (they stay reachable through our top bar).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function hide_pages() {
			foreach ( self::pages() as $id => $slug ) {
				if ( 'overview' !== $id ) {
					remove_submenu_page( $this->parent, $slug );
				}
			}
		}

		/**
		 * Menu highlight: parent.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $file Parent file.
		 *
		 * @return string
		 */
		public function parent_file( $file ) {
			return self::current() ? $this->parent : $file;
		}

		/**
		 * Menu highlight: "PDF Invoices" on every screen of ours.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $file Submenu file.
		 *
		 * @return string
		 */
		public function submenu_file( $file ) {
			return self::current() ? self::PAGE : $file;
		}

		/**
		 * The old WooCommerce settings tab (any section) opens the matching new screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function redirect_old_screens() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only redirect of an old screen address.
			if (
				! isset( $_GET['page'], $_GET['tab'] ) || 'wc-settings' !== $_GET['page'] || 'alg_wc_pdf_invoicing' !== $_GET['tab'] ||
				wp_doing_ajax() || 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET' )
			) {
				return;
			}
			$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			if ( preg_match( '/^doc_(\d+)$/', $section, $m ) ) {
				$url = self::url( 'documents', array( 'doc' => (int) $m[1] ) );
			} elseif ( 'counters' === $section ) {
				$url = self::url( 'advanced' ) . '#counters';
			} else {
				$url = self::url( 'overview' );
			}
			wp_safe_redirect( $url );
			exit;
		}

		/**
		 * Keep the WooCommerce settings classes (other code may use their filters), but do not show the tab.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $tabs Tabs.
		 *
		 * @return array
		 */
		public function hide_wc_tab( $tabs ) {
			unset( $tabs['alg_wc_pdf_invoicing'] );
			return $tabs;
		}

		/**
		 * Body class on our screens.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $c Classes.
		 *
		 * @return string
		 */
		public function body_class( $c ) {
			return self::current() ? $c . ' wpf-pdi-screen' : $c;
		}

		/**
		 * Other plugins' notices are not shown on our screens.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function quiet_notices() {
			if ( self::current() ) {
				remove_all_actions( 'admin_notices' );
				remove_all_actions( 'all_admin_notices' );
				remove_all_actions( 'network_admin_notices' );
				remove_all_actions( 'user_admin_notices' );
			}
		}

		/**
		 * Is this an order list or order edit screen?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public static function is_order_screen() {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen ) {
				return false;
			}
			$ids = array( 'shop_order', 'edit-shop_order', 'woocommerce_page_wc-orders' );
			if ( function_exists( 'wc_get_page_screen_id' ) ) {
				$ids[] = wc_get_page_screen_id( 'shop-order' );
			}
			return in_array( $screen->id, $ids, true );
		}

		/**
		 * Asset version: plugin version plus file time.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $file File in assets/v3/.
		 *
		 * @return string
		 */
		public static function ver( $file ) {
			$path = plugin_dir_path( ALG_WC_PDF_INVOICING_FILE ) . 'assets/v3/' . $file;
			return ALG_WC_PDF_INVOICING_VERSION . '.' . ( file_exists( $path ) ? filemtime( $path ) : 0 );
		}

		/**
		 * Assets: our screens, plus the CSS for the order box and column.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function assets() {
			$screen = self::current();
			if ( ! $screen && ! self::is_order_screen() ) {
				return;
			}
			$base = plugin_dir_url( ALG_WC_PDF_INVOICING_FILE ) . 'assets/v3/';
			wp_enqueue_style( 'alg-wc-pdf-invoicing-v3', $base . 'admin.css', array(), self::ver( 'admin.css' ) );
			if ( ! $screen ) {
				return;
			}
			if ( 'business' === $screen ) {
				wp_enqueue_media();
			}
			wp_enqueue_script( 'alg-wc-pdf-invoicing-v3', $base . 'admin.js', array( 'jquery' ), self::ver( 'admin.js' ), true );
			wp_localize_script(
				'alg-wc-pdf-invoicing-v3',
				'algWcPdfInvoicing',
				array(
					'ajax'         => admin_url( 'admin-ajax.php' ),
					'previewNonce' => wp_create_nonce( 'alg_wc_pdf_invoicing_preview' ),
					'text'         => array(
						'on'          => __( 'On', 'pdf-invoicing-for-woocommerce' ),
						'off'         => __( 'Off', 'pdf-invoicing-for-woocommerce' ),
						'chooseLogo'  => __( 'Choose your logo', 'pdf-invoicing-for-woocommerce' ),
						'useLogo'     => __( 'Use this image', 'pdf-invoicing-for-woocommerce' ),
						'lowerNumber' => __( 'This number is lower than before. Documents can get numbers you already used. Save anyway?', 'pdf-invoicing-for-woocommerce' ),
						'unsaved'     => __( 'Preview of your unsaved changes', 'pdf-invoicing-for-woocommerce' ),
					),
				)
			);
		}

		/*
		 * Data.
		 */

		/**
		 * Core.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return Alg_WC_PDF_Invoicing_Core
		 */
		protected function core() {
			return alg_wc_pdf_invoicing()->core;
		}

		/**
		 * Total documents.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return int
		 */
		public static function total_docs() {
			return max( 1, (int) get_option( 'alg_wc_pdf_invoicing_total_docs', 1 ) );
		}

		/**
		 * Fallbacks for the 3.x sub keys (same meaning as the engine defaults: "as before").
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $key Key.
		 *
		 * @return mixed
		 */
		public static function fallback( $key ) {
			$fallbacks = array(
				'type'                => 'custom',
				'template'            => 'custom_html',
				'visual'              => array(
					'accent' => '#1F4B7A',
					'font'   => 'dejavusans',
					'show'   => array_keys( self::template_fields() ),
				),
				'freeze'              => 'no',
				'my_account_statuses' => array(),
				'email_link'          => 'no',
				'counter_reset'       => 'never',
			);
			return isset( $fallbacks[ $key ] ) ? $fallbacks[ $key ] : '';
		}

		/**
		 * Document option (stored value or default).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int    $doc_id Document.
		 * @param string $key    Sub key.
		 *
		 * @return mixed
		 */
		public function opt( $doc_id, $key ) {
			$value = $this->core()->get_doc_option( $doc_id, $key );
			if ( null === $value ) {
				$value = self::fallback( $key );
			}
			if ( 'visual' === $key ) {
				$value = wp_parse_args( is_array( $value ) ? $value : array(), self::fallback( 'visual' ) );
			}
			return $value;
		}

		/**
		 * Document types the store can use.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function doc_types() {
			if ( function_exists( 'alg_wc_pdf_invoicing_doc_types' ) ) {
				return alg_wc_pdf_invoicing_doc_types();
			}
			return apply_filters(
				'alg_wc_pdf_invoicing_doc_types',
				array(
					'invoice'      => __( 'Invoice', 'pdf-invoicing-for-woocommerce' ),
					'packing_slip' => __( 'Packing slip', 'pdf-invoicing-for-woocommerce' ),
					'custom'       => __( 'Custom document', 'pdf-invoicing-for-woocommerce' ),
				)
			);
		}

		/**
		 * Pro document types (shown locked in free).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function pro_doc_types() {
			return array(
				'credit_note' => __( 'Credit note', 'pdf-invoicing-for-woocommerce' ),
				'proforma'    => __( 'Proforma invoice', 'pdf-invoicing-for-woocommerce' ),
			);
		}

		/**
		 * Label of a type.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $type Type.
		 *
		 * @return string
		 */
		public static function type_label( $type ) {
			$all = array_merge( self::pro_doc_types(), self::doc_types() );
			return isset( $all[ $type ] ) ? $all[ $type ] : $type;
		}

		/**
		 * Visual templates (id => label).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function visual_templates() {
			if ( function_exists( 'alg_wc_pdf_invoicing_templates' ) ) {
				return alg_wc_pdf_invoicing_templates();
			}
			return apply_filters(
				'alg_wc_pdf_invoicing_templates',
				array(
					'simple' => __( 'Simple', 'pdf-invoicing-for-woocommerce' ),
					'modern' => __( 'Modern', 'pdf-invoicing-for-woocommerce' ),
				)
			);
		}

		/**
		 * Fields a visual template can show (id => label).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function template_fields() {
			if ( function_exists( 'alg_wc_pdf_invoicing_template_fields' ) ) {
				return alg_wc_pdf_invoicing_template_fields();
			}
			return apply_filters(
				'alg_wc_pdf_invoicing_template_fields',
				array(
					'logo'             => __( 'Logo', 'pdf-invoicing-for-woocommerce' ),
					'business_address' => __( 'Your address', 'pdf-invoicing-for-woocommerce' ),
					'business_contact' => __( 'Your email and phone', 'pdf-invoicing-for-woocommerce' ),
					'business_vat'     => __( 'Your VAT ID', 'pdf-invoicing-for-woocommerce' ),
					'billing_address'  => __( 'Billing address', 'pdf-invoicing-for-woocommerce' ),
					'shipping_address' => __( 'Shipping address', 'pdf-invoicing-for-woocommerce' ),
					'customer_vat'     => __( 'Customer VAT ID', 'pdf-invoicing-for-woocommerce' ),
					'customer_contact' => __( 'Customer email and phone', 'pdf-invoicing-for-woocommerce' ),
					'sku'              => __( 'SKU', 'pdf-invoicing-for-woocommerce' ),
					'item_meta'        => __( 'Product options (variations, add-ons)', 'pdf-invoicing-for-woocommerce' ),
					'weight'           => __( 'Weight (packing slips)', 'pdf-invoicing-for-woocommerce' ),
					'tax_column'       => __( 'Tax per line', 'pdf-invoicing-for-woocommerce' ),
					'tax_breakdown'    => __( 'Tax by rate', 'pdf-invoicing-for-woocommerce' ),
					'payment_method'   => __( 'Payment method', 'pdf-invoicing-for-woocommerce' ),
					'shipping_method'  => __( 'Shipping method', 'pdf-invoicing-for-woocommerce' ),
					'customer_note'    => __( 'Customer note', 'pdf-invoicing-for-woocommerce' ),
					'footer'           => __( 'Footer text', 'pdf-invoicing-for-woocommerce' ),
					'page_numbers'     => __( 'Page numbers', 'pdf-invoicing-for-woocommerce' ),
					'total_in_words'   => __( 'Total in words', 'pdf-invoicing-for-woocommerce' ),
					'signature'        => __( 'Signature boxes', 'pdf-invoicing-for-woocommerce' ),
				)
			);
		}

		/**
		 * Fonts.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function fonts() {
			return apply_filters(
				'alg_wc_pdf_invoicing_fonts',
				array(
					'dejavusans' => __( 'DejaVu Sans (all languages)', 'pdf-invoicing-for-woocommerce' ),
					'helvetica'  => 'Helvetica',
					'times'      => 'Times New Roman',
					'courier'    => 'Courier',
				)
			);
		}

		/**
		 * "When to make it" choices in plain words (same values as the 2.x hook list).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function hooks() {
			$hooks = array(
				'manual'                               => __( 'By hand, from the order screen', 'pdf-invoicing-for-woocommerce' ),
				'woocommerce_new_order'                => __( 'When an order is placed', 'pdf-invoicing-for-woocommerce' ),
				'woocommerce_checkout_order_processed' => __( 'When the classic checkout finishes', 'pdf-invoicing-for-woocommerce' ),
				'woocommerce_payment_complete'         => __( 'When the payment is complete', 'pdf-invoicing-for-woocommerce' ),
				'woocommerce_order_partially_refunded' => __( 'When part of an order is refunded', 'pdf-invoicing-for-woocommerce' ),
			);
			foreach ( wc_get_order_statuses() as $slug => $name ) {
				$slug = ( 'wc-' === substr( $slug, 0, 3 ) ? substr( $slug, 3 ) : $slug );
				/* translators: %s: order status, e.g. Completed. */
				$hooks[ 'woocommerce_order_status_' . $slug ] = sprintf( __( 'When the order becomes "%s"', 'pdf-invoicing-for-woocommerce' ), $name );
			}
			return $hooks;
		}

		/**
		 * Emails in plain words (same ids as 2.x).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function emails() {
			$emails = array();
			if ( function_exists( 'WC' ) && WC()->mailer() ) {
				foreach ( WC()->mailer()->get_emails() as $email ) {
					if ( ! is_object( $email ) || empty( $email->id ) ) {
						continue;
					}
					$who                  = ( method_exists( $email, 'is_customer_email' ) && $email->is_customer_email() ) ? __( 'to the customer', 'pdf-invoicing-for-woocommerce' ) : __( 'to you', 'pdf-invoicing-for-woocommerce' );
					$emails[ $email->id ] = sprintf( '%1$s (%2$s)', wp_strip_all_tags( $email->get_title() ), $who );
				}
			}
			$emails['customer_partially_refunded_order'] = sprintf( '%1$s (%2$s)', __( 'Partially refunded order', 'pdf-invoicing-for-woocommerce' ), __( 'to the customer', 'pdf-invoicing-for-woocommerce' ) );
			return $emails;
		}

		/**
		 * Order statuses without the "wc-" prefix.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function statuses() {
			$out = array();
			foreach ( wc_get_order_statuses() as $slug => $name ) {
				$out[ 'wc-' === substr( $slug, 0, 3 ) ? substr( $slug, 3 ) : $slug ] = $name;
			}
			return $out;
		}

		/**
		 * Settings fields of 2.x for a document, keyed by sub key (from the WooCommerce settings class).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $doc_id Document.
		 *
		 * @return array
		 */
		public function legacy_fields( $doc_id ) {
			$dir = plugin_dir_path( ALG_WC_PDF_INVOICING_FILE ) . 'includes/settings/';
			require_once $dir . 'class-alg-wc-pdf-invoicing-settings-section.php';
			require_once $dir . 'class-alg-wc-pdf-invoicing-settings-doc-page-formats.php';
			require_once $dir . 'class-alg-wc-pdf-invoicing-settings-doc.php';
			$fields   = array();
			$settings = new Alg_WC_PDF_Invoicing_Settings_Doc( $doc_id );
			remove_filter( 'woocommerce_get_sections_alg_wc_pdf_invoicing', array( $settings, 'settings_section' ) );
			remove_filter( 'woocommerce_get_settings_alg_wc_pdf_invoicing_' . $settings->id, array( $settings, 'get_settings' ), PHP_INT_MAX );
			foreach ( $settings->get_settings() as $f ) {
				if ( empty( $f['id'] ) || in_array( $f['type'], array( 'title', 'sectionend' ), true ) ) {
					continue;
				}
				if ( preg_match( '/\[([a-z0-9_]+)\]$/', $f['id'], $m ) ) {
					$fields[ $m[1] ] = $f;
				}
			}
			return $fields;
		}

		/**
		 * Every field of the document editor: sub key => array( type, options, sanitize ).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $doc_id Document.
		 *
		 * @return array
		 */
		public function doc_fields( $doc_id ) {
			$fields = array();
			foreach ( $this->legacy_fields( $doc_id ) as $key => $f ) {
				$fields[ $key ] = array(
					'type'     => ( 'alg_wc_text_editor' === $f['type'] ? 'textarea' : $f['type'] ),
					'options'  => isset( $f['options'] ) ? $f['options'] : array(),
					'sanitize' => isset( $f['alg_wc_pi_sanitize'] ) ? $f['alg_wc_pi_sanitize'] : '',
					'default'  => isset( $f['default'] ) ? $f['default'] : '',
					'legacy'   => $f,
				);
			}
			// The rich text editor field was saved with the textarea rules through `alg_wc_pi_sanitize`.
			$fields['type']                = array(
				'type'    => 'select',
				'options' => self::doc_types(),
				'default' => 'custom',
			);
			$fields['template']            = array(
				'type'    => 'select',
				'options' => array_merge( self::visual_templates(), array( 'custom_html' => __( 'Custom HTML (advanced)', 'pdf-invoicing-for-woocommerce' ) ) ),
				'default' => 'custom_html',
			);
			$fields['visual']              = array( 'type' => 'visual' );
			$fields['freeze']              = array( 'type' => 'checkbox' );
			$fields['my_account_statuses'] = array(
				'type'    => 'multiselect',
				'options' => self::statuses(),
			);
			$fields['email_link']          = array( 'type' => 'checkbox' );
			$fields['counter_reset']       = array(
				'type'    => 'select',
				'options' => array(
					'never'  => __( 'Never', 'pdf-invoicing-for-woocommerce' ),
					'yearly' => __( 'Every year on January 1', 'pdf-invoicing-for-woocommerce' ),
				),
				'default' => 'never',
			);
			return $fields;
		}

		/**
		 * Clean a posted value the way the WooCommerce settings API did for this field type.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $f   Field.
		 * @param mixed $raw Raw value (unslashed).
		 *
		 * @return mixed
		 */
		public static function clean( $f, $raw ) {
			switch ( $f['type'] ) {
				case 'checkbox':
					$value = ( '1' === $raw || 'yes' === $raw ) ? 'yes' : 'no';
					break;
				case 'textarea':
					$value = alg_wc_pdf_invoicing_kses( trim( (string) $raw ) );
					break;
				case 'multiselect':
					$value = array_values( array_filter( array_map( 'wc_clean', (array) $raw ), 'strlen' ) );
					break;
				case 'select':
					$allowed = array_map( 'strval', array_keys( isset( $f['options'] ) ? $f['options'] : array() ) );
					$default = ( empty( $f['default'] ) ? ( $allowed ? $allowed[0] : '' ) : $f['default'] );
					$value   = in_array( (string) $raw, $allowed, true ) ? (string) $raw : $default;
					break;
				case 'visual':
					$raw     = is_array( $raw ) ? $raw : array();
					$accent  = isset( $raw['accent'] ) ? sanitize_hex_color( trim( (string) $raw['accent'] ) ) : '';
					$fonts   = self::fonts();
					$font    = isset( $raw['font'] ) ? sanitize_key( $raw['font'] ) : '';
					// Fields this screen does not list (kept as hidden inputs) stay switched on.
					$show  = array_values( array_unique( array_filter( array_map( 'sanitize_key', isset( $raw['show'] ) ? (array) $raw['show'] : array() ) ) ) );
					$value = array(
						'accent' => $accent ? $accent : self::fallback( 'visual' )['accent'],
						'font'   => isset( $fonts[ $font ] ) ? $font : 'dejavusans',
						'show'   => $show,
					);
					break;
				default:
					$value = wc_clean( $raw );
			}
			if ( ! empty( $f['sanitize'] ) ) {
				if ( 'textarea' === $f['sanitize'] ) {
					$value = alg_wc_pdf_invoicing_kses( trim( (string) $raw ) );
				} elseif ( function_exists( $f['sanitize'] ) ) {
					$func  = $f['sanitize'];
					$value = $func( $raw );
				}
			}
			return $value;
		}

		/**
		 * Recent documents (newest first) and counts for this month, from the order meta.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array( 'recent' => list, 'month' => doc_id => count, 'any' => doc_id => bool )
		 */
		public function documents_made() {
			$start = strtotime( wp_date( 'Y-m-01 00:00:00' ) . ' ' . wp_timezone_string() );
			$cache = get_transient( self::MADE_CACHE );
			if ( is_array( $cache ) && isset( $cache['recent'], $cache['month'], $cache['any'], $cache['start'] ) && $start === $cache['start'] ) {
				return $cache;
			}
			$out    = array(
				'recent' => array(),
				'month'  => array(),
				'any'    => array(),
			);
			$orders = wc_get_orders(
				array(
					'limit'      => 200,
					'orderby'    => 'modified',
					'order'      => 'DESC',
					'type'       => 'shop_order',
					'status'     => array_keys( wc_get_order_statuses() ),
				)
			);
			foreach ( $orders as $order ) {
				$data = $order->get_meta( '_alg_wc_pdf_invoicing_data' );
				if ( ! is_array( $data ) ) {
					continue;
				}
				foreach ( $data as $doc_id => $d ) {
					if ( empty( $d ) || ! is_array( $d ) ) {
						continue;
					}
					$out['any'][ $doc_id ] = true;
					$date                  = isset( $d['date'] ) ? (int) $d['date'] : 0;
					if ( $date >= $start ) {
						$out['month'][ $doc_id ] = ( isset( $out['month'][ $doc_id ] ) ? $out['month'][ $doc_id ] : 0 ) + 1;
					}
					$out['recent'][] = array(
						'order'  => $order->get_id(),
						'doc_id' => (int) $doc_id,
						'date'   => $date,
						'data'   => $d,
					);
				}
			}
			// Busy stores: a document made this month changed its order this month, so keep counting the older pages
			// while their orders still changed this month (at most 5,000 orders, 200 at a time).
			$page = 1;
			while ( 200 === count( $orders ) && $page < 25 ) {
				$last     = end( $orders );
				$modified = ( $last && $last->get_date_modified() ) ? $last->get_date_modified()->getTimestamp() : 0;
				if ( $modified < $start ) {
					break;
				}
				++$page;
				$orders = wc_get_orders(
					array(
						'limit'   => 200,
						'paged'   => $page,
						'orderby' => 'modified',
						'order'   => 'DESC',
						'type'    => 'shop_order',
						'status'  => array_keys( wc_get_order_statuses() ),
					)
				);
				foreach ( $orders as $order ) {
					$data = $order->get_meta( '_alg_wc_pdf_invoicing_data' );
					if ( ! is_array( $data ) ) {
						continue;
					}
					foreach ( $data as $doc_id => $d ) {
						if ( empty( $d ) || ! is_array( $d ) ) {
							continue;
						}
						$out['any'][ $doc_id ] = true;
						if ( isset( $d['date'] ) && (int) $d['date'] >= $start ) {
							$out['month'][ $doc_id ] = ( isset( $out['month'][ $doc_id ] ) ? $out['month'][ $doc_id ] : 0 ) + 1;
						}
					}
				}
			}
			usort(
				$out['recent'],
				function ( $a, $b ) {
					return $b['date'] - $a['date'];
				}
			);
			$out['recent'] = array_slice( $out['recent'], 0, 10 );
			$out['start']  = $start;
			set_transient( self::MADE_CACHE, $out, 10 * MINUTE_IN_SECONDS );
			return $out;
		}

		/**
		 * Forget the cached Overview counts.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public static function forget_made() {
			delete_transient( self::MADE_CACHE );
		}

		/**
		 * Document number for a list (never fatal).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Order $order  Order.
		 * @param int      $doc_id Document.
		 * @param array    $data   Stored data.
		 *
		 * @return string
		 */
		protected function doc_number( $order, $doc_id, $data ) {
			if ( ! empty( $data['number'] ) ) {
				return (string) $data['number'];
			}
			if ( is_object( $this->core()->shortcodes ?? null ) && class_exists( 'Alg_WC_PDF_Invoicing_Doc' ) ) {
				$doc = new Alg_WC_PDF_Invoicing_Doc( $order->get_id(), $doc_id );
				return wp_strip_all_tags( (string) $doc->get_number() );
			}
			return '#' . ( isset( $data['id'] ) ? (int) $data['id'] : '' );
		}

		/**
		 * Admin link that opens a document.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $order_id Order.
		 * @param int $doc_id   Document.
		 *
		 * @return string
		 */
		public static function view_url( $order_id, $doc_id ) {
			return add_query_arg(
				array(
					'alg-wc-pdf-invoicing-view-doc' => (int) $doc_id,
					'alg-wc-pdf-invoicing-order-id' => (int) $order_id,
				),
				admin_url( 'admin.php' )
			);
		}

		/**
		 * Preview address (saved settings; the screens post unsaved values into the frame with JS).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $doc_id   Document.
		 * @param int $order_id Order (0 = latest).
		 *
		 * @return string
		 */
		public static function preview_url( $doc_id, $order_id = 0 ) {
			$nonce = wp_create_nonce( 'alg_wc_pdf_invoicing_preview' );
			return add_query_arg(
				array(
					'action'   => 'alg_wc_pdf_invoicing_preview',
					'doc_id'   => (int) $doc_id,
					'order_id' => (int) $order_id,
					'nonce'    => $nonce,
					'_wpnonce' => $nonce,
				),
				admin_url( 'admin-ajax.php' )
			);
		}

		/**
		 * Is the preview endpoint there?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public static function has_preview() {
			return (bool) has_action( 'wp_ajax_alg_wc_pdf_invoicing_preview' );
		}

		/**
		 * Recent orders for the preview picker.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array id => label
		 */
		public static function recent_orders() {
			$out    = array();
			$orders = wc_get_orders(
				array(
					'limit'   => 25,
					'orderby' => 'date',
					'order'   => 'DESC',
					'type'    => 'shop_order',
				)
			);
			foreach ( $orders as $order ) {
				$name                     = trim( $order->get_formatted_billing_full_name() );
				$out[ $order->get_id() ] = sprintf(
					/* translators: 1: order number, 2: customer name, 3: date. */
					__( 'Order %1$s, %2$s, %3$s', 'pdf-invoicing-for-woocommerce' ),
					$order->get_order_number(),
					'' !== $name ? $name : __( 'Guest', 'pdf-invoicing-for-woocommerce' ),
					$order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : ''
				);
			}
			return $out;
		}

		/**
		 * The invoice document (first of type "invoice", else the first document).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return int
		 */
		public function invoice_doc() {
			for ( $i = 0; $i < self::total_docs(); $i++ ) {
				if ( 'invoice' === $this->opt( $i, 'type' ) ) {
					return $i;
				}
			}
			return 0;
		}

		/**
		 * Example number from a number format and the next counter (dates and the counter filled in).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $format Format.
		 * @param int    $next   Next counter.
		 *
		 * @return string
		 */
		public static function number_example( $format, $next ) {
			$out = preg_replace_callback(
				'/\[(?:[a-z0-9_-]*?)(doc_counter|doc_formatted_date|current_time)([^\]]*)\]/',
				function ( $m ) use ( $next ) {
					// Same attributes the engine reads: `format` is a printf pattern, `datetime_format` a date format.
					$fmt = '';
					if ( preg_match( '/(?<![a-z_])format\s*=\s*["\']([^"\']*)["\']/', $m[2], $f ) ) {
						$fmt = $f[1];
					}
					$dtf = '';
					if ( preg_match( '/datetime_format\s*=\s*["\']([^"\']*)["\']/', $m[2], $f ) ) {
						$dtf = $f[1];
					}
					if ( 'doc_counter' === $m[1] ) {
						if ( '' === $fmt || false === strpos( $fmt, '%' ) ) {
							return (string) $next;
						}
						try {
							return sprintf( $fmt, $next );
						} catch ( \Throwable $e ) {
							return (string) $next;
						}
					}
					if ( 'current_time' === $m[1] ) {
						return wp_date( '' !== $dtf ? $dtf : 'Y-m-d H:i:s' );
					}
					$date = wp_date( '' !== $dtf ? $dtf : 'Y-m-d' );
					if ( '' === $fmt ) {
						return $date;
					}
					try {
						return sprintf( $fmt, $date );
					} catch ( \Throwable $e ) {
						return $date;
					}
				},
				(string) $format
			);
			return wp_strip_all_tags( (string) $out );
		}

		/**
		 * Next running number the document will get (1 when a yearly restart is due), as the engine counts it.
		 *
		 * @version 3.0.1
		 * @since   3.0.1
		 *
		 * @param int    $doc_id   Document.
		 * @param array  $counters Counters option.
		 * @param string $reset    "Start again from 1" value.
		 *
		 * @return int
		 */
		public static function shown_counter( $doc_id, $counters, $reset ) {
			$key  = 'doc_' . (int) $doc_id;
			$next = isset( $counters[ $key ] ) ? (int) $counters[ $key ] : 1;
			if ( 'yearly' === $reset && isset( $counters[ $key . '_year' ] ) && (int) $counters[ $key . '_year' ] !== (int) wp_date( 'Y' ) ) {
				$next = 1; // A new year: the next document starts again at 1.
			}
			return max( 1, $next );
		}

		/**
		 * Counters option, optionally read fresh from the database.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param bool $fresh Read fresh.
		 *
		 * @return array
		 */
		public static function counters( $fresh = false ) {
			if ( $fresh ) {
				wp_cache_delete( 'alg_wc_pdf_invoicing_counters', 'options' );
				wp_cache_delete( 'alloptions', 'options' );
			}
			$c = get_option( 'alg_wc_pdf_invoicing_counters', array() );
			return is_array( $c ) ? $c : array();
		}

		/*
		 * Layout.
		 */

		/**
		 * Render the current screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function render() {
			if ( ! current_user_can( self::CAP ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html__( 'You cannot use this screen.', 'pdf-invoicing-for-woocommerce' ), 403 );
			}
			$screen = self::current();
			echo '<div class="wrap wpf-pdi">';
			echo '<header class="wpf-pdi-top"><div class="wpf-pdi-top-left"><div class="wpf-pdi-brand">';
			echo '<img class="brand-mark" src="' . esc_url( plugin_dir_url( ALG_WC_PDF_INVOICING_FILE ) . 'assets/v3/icon.svg' ) . '" width="32" height="32" alt="">';
			echo '<strong>' . esc_html__( 'PDF Invoices', 'pdf-invoicing-for-woocommerce' ) . '</strong>';
			if ( ! Alg_WC_PDF_Invoicing_UI::is_locked() ) {
				echo '<span class="wpf-pdi-edition">' . esc_html__( 'Pro', 'pdf-invoicing-for-woocommerce' ) . '</span>';
			}
			echo '</div>';
			echo '<nav class="wpf-pdi-tabs" aria-label="' . esc_attr__( 'PDF Invoices sections', 'pdf-invoicing-for-woocommerce' ) . '">';
			foreach ( $this->labels() as $id => $label ) {
				printf(
					'<a href="%s" class="%s"%s>%s</a>',
					esc_url( self::url( $id ) ),
					esc_attr( $id === $screen ? 'on' : '' ),
					( $id === $screen ? ' aria-current="page"' : '' ),
					esc_html( $label )
				);
			}
			echo '</nav></div><div class="wpf-pdi-top-right">';
			do_action( 'alg_wc_pdf_invoicing_header_right', $this );
			echo '</div></header><hr class="wp-header-end">';
			echo '<main>';
			$this->flash();
			switch ( $screen ) {
				case 'documents':
					$doc = isset( $_GET['doc'] ) ? absint( $_GET['doc'] ) : -1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen choice only.
					if ( $doc >= 0 && $doc < self::total_docs() ) {
						$this->view_document( $doc );
					} else {
						$this->view_documents();
					}
					break;
				case 'business':
					$this->view_business();
					break;
				case 'advanced':
					$this->view_advanced();
					break;
				default:
					$this->view_overview();
			}
			echo '</main></div>';
		}

		/**
		 * Flash message for the next screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $type ok, warn, bad, info.
		 * @param string $text Text.
		 */
		public static function set_flash( $type, $text ) {
			set_transient( 'alg_wc_pdf_invoicing_notice_' . get_current_user_id(), array( $type, $text ), 120 );
		}

		/**
		 * Show the flash message.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function flash() {
			$key = 'alg_wc_pdf_invoicing_notice_' . get_current_user_id();
			$n   = get_transient( $key );
			if ( $n && is_array( $n ) ) {
				delete_transient( $key );
				echo '<div class="wpf-pdi-banner ' . esc_attr( $n[0] ) . '" role="' . ( 'bad' === $n[0] ? 'alert' : 'status' ) . '">' . esc_html( $n[1] ) . '</div>';
			}
		}

		/**
		 * Page head.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $title Title.
		 * @param string $lead  Lead.
		 * @param string $right Right side HTML (escaped by caller).
		 */
		protected function head( $title, $lead = '', $right = '' ) {
			echo '<div class="wpf-pdi-head"><div><h1>' . esc_html( $title ) . '</h1>';
			if ( $lead ) {
				echo '<p>' . wp_kses_post( $lead ) . '</p>';
			}
			echo '</div>' . $right . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by caller.
		}

		/**
		 * Form start for admin-post saving.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $screen Screen.
		 * @param array  $hidden Hidden fields.
		 * @param string $id     Form id.
		 */
		protected function form_open( $screen, $hidden = array(), $id = '' ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . ' class="wpf-pdi-form">';
			wp_nonce_field( 'alg_wc_pdf_invoicing_save_' . $screen );
			echo '<input type="hidden" name="action" value="alg_wc_pdf_invoicing_screen_save"><input type="hidden" name="screen" value="' . esc_attr( $screen ) . '">';
			foreach ( $hidden as $k => $v ) {
				echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
			}
		}

		/**
		 * Save button.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		protected function save_button() {
			return '<button class="wpf-pdi-btn primary" type="submit">' . esc_html__( 'Save changes', 'pdf-invoicing-for-woocommerce' ) . '</button>';
		}

		/*
		 * Overview.
		 */

		/**
		 * Overview.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_overview() {
			$inv      = $this->invoice_doc();
			$made     = $this->documents_made();
			$business = function_exists( 'alg_wc_pdf_invoicing_business' ) ? alg_wc_pdf_invoicing_business() : array();
			$saved    = get_option( 'alg_wc_pdf_invoicing_business', array() );
			$saved    = is_array( $saved ) ? $saved : array();
			$inv_url  = self::url( 'documents', array( 'doc' => $inv ) );

			$this->head(
				__( 'Overview', 'pdf-invoicing-for-woocommerce' ),
				__( 'Your documents at a glance, and what is left to set up.', 'pdf-invoicing-for-woocommerce' )
			);

			// Counts this month.
			echo '<div class="wpf-pdi-tiles">';
			for ( $i = 0; $i < self::total_docs(); $i++ ) {
				if ( 'yes' !== $this->opt( $i, 'enable' ) ) {
					continue;
				}
				$n = isset( $made['month'][ $i ] ) ? $made['month'][ $i ] : 0;
				echo '<a class="wpf-pdi-tile" href="' . esc_url( self::url( 'documents', array( 'doc' => $i ) ) ) . '"><strong>' . esc_html( number_format_i18n( $n ) ) . '</strong><span>' .
					esc_html(
						sprintf(
							/* translators: 1: document title, e.g. Invoice. */
							_n( '%1$s made this month', '%1$s made this month', $n, 'pdf-invoicing-for-woocommerce' ),
							wp_strip_all_tags( $this->opt( $i, 'admin_title' ) )
						)
					) . '</span></a>';
			}
			echo '</div>';

			echo '<div class="wpf-pdi-grid"><div>';

			// Setup checklist.
			$emails_url = self::url(
				'documents',
				array(
					'doc' => $inv,
					'tab' => 'emails',
				)
			);
			$steps      = array(
				array(
					! empty( $business['name'] ) && ! empty( $business['address'] ),
					__( 'Your business details', 'pdf-invoicing-for-woocommerce' ),
					( empty( $saved['name'] ) && empty( $saved['address'] ) ) ? __( 'Name and address come from your WooCommerce settings. Add your VAT ID and contact details.', 'pdf-invoicing-for-woocommerce' ) : __( 'Name, address and contact details for your documents.', 'pdf-invoicing-for-woocommerce' ),
					self::url( 'business' ),
				),
				array(
					! empty( $business['logo_id'] ),
					__( 'Your logo', 'pdf-invoicing-for-woocommerce' ),
					__( 'Shown at the top of your documents.', 'pdf-invoicing-for-woocommerce' ),
					self::url( 'business' ),
				),
				array(
					'yes' === $this->opt( $inv, 'enable' ),
					__( 'Invoices are on', 'pdf-invoicing-for-woocommerce' ),
					__( 'Make invoices for your orders.', 'pdf-invoicing-for-woocommerce' ),
					$inv_url,
				),
				array(
					(bool) array_filter( (array) $this->opt( $inv, 'emails' ) ),
					__( 'Invoice attached to emails', 'pdf-invoicing-for-woocommerce' ),
					__( 'Customers get the PDF with their order emails.', 'pdf-invoicing-for-woocommerce' ),
					$emails_url,
				),
				array(
					'yes' === $this->opt( $inv, 'my_account_orders' ) || 'yes' === $this->opt( $inv, 'email_link' ),
					__( 'Customers can download it', 'pdf-invoicing-for-woocommerce' ),
					__( 'From My Account, or with a link in the email that also works for guests.', 'pdf-invoicing-for-woocommerce' ),
					$emails_url,
				),
				array(
					! empty( $made['any'][ $inv ] ),
					__( 'First invoice made', 'pdf-invoicing-for-woocommerce' ),
					__( 'Open an order and choose "Make invoice", or let it happen when an order changes status.', 'pdf-invoicing-for-woocommerce' ),
					self::orders_url(),
				),
			);
			$done       = count( array_filter( wp_list_pluck( $steps, 0 ) ) );
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_* helpers.
			echo Alg_WC_PDF_Invoicing_UI::card_open(
				__( 'Set up', 'pdf-invoicing-for-woocommerce' ),
				array(
					/* translators: 1: steps done, 2: all steps. */
					'head' => Alg_WC_PDF_Invoicing_UI::chip( sprintf( __( '%1$s of %2$s done', 'pdf-invoicing-for-woocommerce' ), number_format_i18n( $done ), number_format_i18n( count( $steps ) ) ), count( $steps ) === $done ? 'ok' : '' ),
				)
			);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<ul class="wpf-pdi-checklist">';
			foreach ( $steps as $s ) {
				echo '<li class="' . esc_attr( $s[0] ? 'done' : 'todo' ) . '"><span class="mark" aria-hidden="true"></span><div><a href="' . esc_url( $s[3] ) . '">' . esc_html( $s[1] ) . '</a>' .
					'<span class="screen-reader-text">' . esc_html( $s[0] ? __( 'Done', 'pdf-invoicing-for-woocommerce' ) : __( 'Not done yet', 'pdf-invoicing-for-woocommerce' ) ) . '</span>' .
					'<span class="wpf-pdi-sub">' . esc_html( $s[2] ) . '</span></div></li>';
			}
			echo '</ul>';
			echo Alg_WC_PDF_Invoicing_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			// Recent documents.
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Recent documents', 'pdf-invoicing-for-woocommerce' ), array( 'head' => '<a class="wpf-pdi-btn text" href="' . esc_url( self::orders_url() ) . '">' . esc_html__( 'All orders', 'pdf-invoicing-for-woocommerce' ) . '</a>' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( ! $made['recent'] ) {
				echo '<p class="wpf-pdi-mute">' . esc_html__( 'No documents yet.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			} else {
				echo '</div><div class="wpf-pdi-table-wrap"><table class="wpf-pdi-table"><thead><tr><th>' . esc_html__( 'Document', 'pdf-invoicing-for-woocommerce' ) . '</th><th>' . esc_html__( 'Order', 'pdf-invoicing-for-woocommerce' ) . '</th><th>' . esc_html__( 'Date', 'pdf-invoicing-for-woocommerce' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'Actions', 'pdf-invoicing-for-woocommerce' ) . '</span></th></tr></thead><tbody>';
				foreach ( $made['recent'] as $r ) {
					$order = wc_get_order( $r['order'] );
					if ( ! $order ) {
						continue;
					}
					echo '<tr><td><strong>' . esc_html( $this->doc_number( $order, $r['doc_id'], $r['data'] ) ) . '</strong><span class="wpf-pdi-sub">' . esc_html( wp_strip_all_tags( $this->opt( $r['doc_id'], 'admin_title' ) ) ) . '</span></td>';
					echo '<td><a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html( '#' . $order->get_order_number() ) . '</a></td>';
					echo '<td>' . esc_html( $r['date'] ? wp_date( get_option( 'date_format' ), $r['date'] ) : '' ) . '</td>';
					echo '<td class="wpf-pdi-row-actions"><a href="' . esc_url( self::view_url( $order->get_id(), $r['doc_id'] ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'pdf-invoicing-for-woocommerce' ) . '</a></td></tr>';
				}
				echo '</tbody></table></div><div>';
			}
			echo Alg_WC_PDF_Invoicing_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			do_action( 'alg_wc_pdf_invoicing_screen_overview_cards', $this );

			echo '</div><div>';

			// Your invoice.
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Your invoice', 'pdf-invoicing-for-woocommerce' ), array( 'class' => 'wpf-pdi-preview-card' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( self::has_preview() && wc_get_orders( array( 'limit' => 1, 'return' => 'ids', 'type' => 'shop_order' ) ) ) {
				echo '<p class="wpf-pdi-mute">' . esc_html__( 'Your latest order, as your customer sees it.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
				echo '<iframe class="wpf-pdi-frame small" title="' . esc_attr__( 'Invoice preview', 'pdf-invoicing-for-woocommerce' ) . '" src="' . esc_url( self::preview_url( $inv ) ) . '" loading="lazy"></iframe>';
			} else {
				echo '<p class="wpf-pdi-mute">' . esc_html__( 'The preview shows here once you have an order.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			}
			echo Alg_WC_PDF_Invoicing_UI::card_close( '<a class="wpf-pdi-btn primary" href="' . esc_url( $inv_url ) . '">' . esc_html__( 'Edit invoice', 'pdf-invoicing-for-woocommerce' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			// What Pro adds (free only).
			if ( Alg_WC_PDF_Invoicing_UI::is_locked() ) {
				echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'More with Pro', 'pdf-invoicing-for-woocommerce' ), array( 'class' => 'wpf-pdi-quiet' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<ul class="wpf-pdi-plain-list">';
				foreach (
					array(
						__( 'Credit notes for refunds', 'pdf-invoicing-for-woocommerce' ),
						__( 'Proforma invoices', 'pdf-invoicing-for-woocommerce' ),
						__( 'E-invoices: ZUGFeRD / Factur-X and XRechnung / UBL', 'pdf-invoicing-for-woocommerce' ),
						__( 'Payment QR code on the invoice', 'pdf-invoicing-for-woocommerce' ),
						__( 'Documents in the language of each order', 'pdf-invoicing-for-woocommerce' ),
					) as $item
				) {
					echo '<li>' . esc_html( $item ) . '</li>';
				}
				echo '</ul>';
				echo Alg_WC_PDF_Invoicing_UI::card_close( Alg_WC_PDF_Invoicing_UI::pro_note() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			echo '</div></div>';
		}

		/**
		 * Orders screen address.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public static function orders_url() {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
				return admin_url( 'admin.php?page=wc-orders' );
			}
			return admin_url( 'edit.php?post_type=shop_order' );
		}

		/*
		 * Documents.
		 */

		/**
		 * "Make it when" summary.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $doc_id Document.
		 *
		 * @return string
		 */
		protected function hooks_summary( $doc_id ) {
			$hooks = array_filter( (array) $this->opt( $doc_id, 'hooks' ) );
			$auto  = array_diff( $hooks, array( 'manual' ) );
			if ( ! $auto ) {
				return __( 'By hand only', 'pdf-invoicing-for-woocommerce' );
			}
			$statuses = self::statuses();
			$names    = array();
			foreach ( $auto as $h ) {
				if ( 0 === strpos( $h, 'woocommerce_order_status_' ) ) {
					$s       = substr( $h, strlen( 'woocommerce_order_status_' ) );
					$names[] = isset( $statuses[ $s ] ) ? $statuses[ $s ] : $s;
				} else {
					$all     = self::hooks();
					$names[] = isset( $all[ $h ] ) ? $all[ $h ] : $h;
				}
			}
			/* translators: %s: list of order statuses or events. */
			return sprintf( __( 'Automatic: %s', 'pdf-invoicing-for-woocommerce' ), implode( ', ', $names ) );
		}

		/**
		 * "Make it when" summary, which a document type can replace (Pro: credit notes are made for every refund).
		 *
		 * @version 3.0.1
		 * @since   3.0.1
		 *
		 * @param int $doc_id Document.
		 *
		 * @return string
		 */
		protected function hooks_summary_text( $doc_id ) {
			/**
			 * "Make it when" summary of a document in the documents list.
			 *
			 * @param string $summary Summary.
			 * @param int    $doc_id  Document.
			 */
			return (string) apply_filters( 'alg_wc_pdf_invoicing_hooks_summary', $this->hooks_summary( $doc_id ), $doc_id );
		}

		/**
		 * Documents list.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_documents() {
			$this->head(
				__( 'Documents', 'pdf-invoicing-for-woocommerce' ),
				__( 'Each document has its own look, numbering, emails and downloads.', 'pdf-invoicing-for-woocommerce' )
			);
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Your documents', 'pdf-invoicing-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div><div class="wpf-pdi-table-wrap"><table class="wpf-pdi-table wpf-pdi-docs"><thead><tr><th>' . esc_html__( 'Document', 'pdf-invoicing-for-woocommerce' ) . '</th><th>' . esc_html__( 'Status', 'pdf-invoicing-for-woocommerce' ) . '</th><th>' . esc_html__( 'Made', 'pdf-invoicing-for-woocommerce' ) . '</th><th>' . esc_html__( 'Emails', 'pdf-invoicing-for-woocommerce' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'Actions', 'pdf-invoicing-for-woocommerce' ) . '</span></th></tr></thead><tbody>';
			for ( $i = 0; $i < self::total_docs(); $i++ ) {
				$url = self::url( 'documents', array( 'doc' => $i ) );
				$on  = 'yes' === $this->opt( $i, 'enable' );
				$n   = count( array_filter( (array) $this->opt( $i, 'emails' ) ) );
				echo '<tr><td><a href="' . esc_url( $url ) . '"><strong>' . esc_html( wp_strip_all_tags( $this->opt( $i, 'admin_title' ) ) ) . '</strong></a><span class="wpf-pdi-sub">' . esc_html( self::type_label( $this->opt( $i, 'type' ) ) ) . '</span></td>';
				echo '<td>' . Alg_WC_PDF_Invoicing_UI::chip( $on ? __( 'On', 'pdf-invoicing-for-woocommerce' ) : __( 'Off', 'pdf-invoicing-for-woocommerce' ), $on ? 'ok' : '' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td>' . esc_html( $this->hooks_summary_text( $i ) ) . '</td>';
				/* translators: %s: number of emails. */
				echo '<td>' . esc_html( $n ? sprintf( _n( '%s email', '%s emails', $n, 'pdf-invoicing-for-woocommerce' ), number_format_i18n( $n ) ) : __( 'None', 'pdf-invoicing-for-woocommerce' ) ) . '</td>';
				echo '<td class="wpf-pdi-row-actions"><a class="wpf-pdi-btn secondary" href="' . esc_url( $url ) . '">' . esc_html__( 'Edit', 'pdf-invoicing-for-woocommerce' ) . '</a></td></tr>';
			}
			echo '</tbody></table></div><div>';
			echo Alg_WC_PDF_Invoicing_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			// Add document.
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'alg_wc_pdf_invoicing_add_document' );
			echo '<input type="hidden" name="action" value="alg_wc_pdf_invoicing_add_document">';
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Add a document', 'pdf-invoicing-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_* helpers.
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Kind of document', 'pdf-invoicing-for-woocommerce' ),
				__( 'You can change everything after adding it.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::select( 'type', self::doc_types(), 'packing_slip', __( 'Kind of document', 'pdf-invoicing-for-woocommerce' ), array( 'id' => 'wpf-pdi-new-type' ) ),
				'wpf-pdi-new-type'
			);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
			echo Alg_WC_PDF_Invoicing_UI::card_close( '<button class="wpf-pdi-btn primary" type="submit">' . esc_html__( 'Add document', 'pdf-invoicing-for-woocommerce' ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</form>';
		}

		/**
		 * Editor tabs.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		protected function doc_tabs() {
			return array(
				'general'   => __( 'General', 'pdf-invoicing-for-woocommerce' ),
				'template'  => __( 'Template', 'pdf-invoicing-for-woocommerce' ),
				'emails'    => __( 'Emails and downloads', 'pdf-invoicing-for-woocommerce' ),
				'numbering' => __( 'Numbering', 'pdf-invoicing-for-woocommerce' ),
			);
		}

		/**
		 * Field name in the editor form.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $key Sub key.
		 *
		 * @return string
		 */
		protected static function n( $key ) {
			return 'doc[' . $key . ']';
		}

		/**
		 * One legacy field drawn in the house style.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int    $doc_id Document.
		 * @param string $key    Sub key.
		 * @param array  $fields Fields.
		 * @param string $title  Title.
		 * @param string $help   Help.
		 *
		 * @return string
		 */
		protected function field( $doc_id, $key, $fields, $title, $help = '' ) {
			if ( ! isset( $fields[ $key ] ) ) {
				return '';
			}
			$f     = $fields[ $key ];
			$value = $this->opt( $doc_id, $key );
			$id    = 'wpf-pdi-f-' . $key;
			$mono  = ( 'yes' === get_option( 'alg_wc_pdf_invoicing_use_monospace_font', 'no' ) ) ? ' mono' : '';
			switch ( $f['type'] ) {
				case 'checkbox':
					return Alg_WC_PDF_Invoicing_UI::row( $title, $help, Alg_WC_PDF_Invoicing_UI::switch_control( self::n( $key ), 'yes' === $value, $title, array(), $id ), $id );
				case 'select':
					return Alg_WC_PDF_Invoicing_UI::row( $title, $help, Alg_WC_PDF_Invoicing_UI::select( self::n( $key ), $f['options'], $value, $title, array( 'id' => $id ) ), $id );
				case 'number':
					$attrs = array(
						'type' => 'number',
						'id'   => $id,
					);
					if ( ! empty( $f['legacy']['custom_attributes'] ) ) {
						$attrs = array_merge( $f['legacy']['custom_attributes'], $attrs );
					}
					return Alg_WC_PDF_Invoicing_UI::row( $title, $help, Alg_WC_PDF_Invoicing_UI::input( self::n( $key ), $value, $attrs ), $id );
				case 'color':
					$swatch = '<span class="wpf-pdi-swatch" style="background:' . esc_attr( sanitize_hex_color( $value ) ? $value : 'transparent' ) . '"></span>';
					return Alg_WC_PDF_Invoicing_UI::row(
						$title,
						$help,
						$swatch . Alg_WC_PDF_Invoicing_UI::input(
							self::n( $key ),
							$value,
							array(
								'id'      => $id,
								'class'   => 'wpf-pdi-color',
								'size'    => 9,
								'pattern' => '^#?[0-9A-Fa-f]{3,8}$|^.*$',
							)
						),
						$id
					);
				case 'textarea':
					$big = in_array( $key, array( 'html_content', 'html_style' ), true );
					return Alg_WC_PDF_Invoicing_UI::wide_row(
						$title,
						$help,
						Alg_WC_PDF_Invoicing_UI::textarea(
							self::n( $key ),
							$value,
							array(
								'id'         => $id,
								'rows'       => $big ? 18 : 4,
								'class'      => 'wpf-pdi-code' . $mono,
								'spellcheck' => 'false',
							)
						),
						$id
					);
				default:
					return Alg_WC_PDF_Invoicing_UI::row(
						$title,
						$help,
						Alg_WC_PDF_Invoicing_UI::input(
							self::n( $key ),
							$value,
							array(
								'id'    => $id,
								'class' => 'wide',
							)
						),
						$id
					);
			}
		}

		/**
		 * Pro row (disabled in free, real in Pro).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int    $doc_id  Document.
		 * @param string $key     Sub key (saved by Pro).
		 * @param string $title   Title.
		 * @param string $help    Help.
		 * @param string $kind    switch or select.
		 * @param array  $options Select options.
		 * @param mixed  $default Free default.
		 *
		 * @return string
		 */
		protected function pro_row( $doc_id, $key, $title, $help, $kind, $options = array(), $default = '' ) {
			$attrs = Alg_WC_PDF_Invoicing_UI::pro_attrs();
			/**
			 * Value of a Pro field (free shows the default and reads nothing).
			 *
			 * @param mixed  $default Default.
			 * @param int    $doc_id  Document.
			 * @param string $key     Sub key.
			 */
			$value = apply_filters( 'alg_wc_pdf_invoicing_pro_field_value', $default, $doc_id, $key );
			$id    = 'wpf-pdi-f-' . $key;
			if ( 'switch' === $kind ) {
				$control = Alg_WC_PDF_Invoicing_UI::switch_control( $attrs ? '' : self::n( $key ), 'yes' === $value, $title, $attrs, $id );
			} else {
				$control = Alg_WC_PDF_Invoicing_UI::select( $attrs ? '' : self::n( $key ), $options, $value, $title, array_merge( $attrs, array( 'id' => $id ) ) );
			}
			return Alg_WC_PDF_Invoicing_UI::row( $title, $help, $control, $id, $attrs ? 'wpf-pdi-pro' : '', Alg_WC_PDF_Invoicing_UI::pro_note() );
		}

		/**
		 * Document editor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $doc_id Document.
		 */
		protected function view_document( $doc_id ) {
			$tabs   = $this->doc_tabs();
			$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen choice only.
			$tab    = isset( $tabs[ $tab ] ) ? $tab : 'general';
			$fields = $this->doc_fields( $doc_id );
			$title  = wp_strip_all_tags( $this->opt( $doc_id, 'admin_title' ) );

			$this->head(
				$title,
				'',
				'<a class="wpf-pdi-btn text" href="' . esc_url( self::url( 'documents' ) ) . '">' . esc_html__( 'All documents', 'pdf-invoicing-for-woocommerce' ) . '</a>'
			);

			echo '<div class="wpf-pdi-editor">';
			echo '<div class="wpf-pdi-editor-main">';
			echo '<nav class="wpf-pdi-subtabs" role="tablist" aria-label="' . esc_attr__( 'Document settings', 'pdf-invoicing-for-woocommerce' ) . '">';
			foreach ( $tabs as $id => $label ) {
				echo '<a role="tab" id="wpf-pdi-tab-' . esc_attr( $id ) . '" aria-controls="wpf-pdi-panel-' . esc_attr( $id ) . '" aria-selected="' . ( $id === $tab ? 'true' : 'false' ) . '" data-tab="' . esc_attr( $id ) . '" class="' . esc_attr( $id === $tab ? 'on' : '' ) . '" href="' . esc_url(
					self::url(
						'documents',
						array(
							'doc' => $doc_id,
							'tab' => $id,
						)
					)
				) . '">' . esc_html( $label ) . '</a>';
			}
			echo '</nav>';

			$this->form_open(
				'document',
				array(
					'doc_id' => $doc_id,
					'tab'    => $tab,
				),
				'wpf-pdi-doc-form'
			);
			echo '<input type="hidden" name="doc[__lists][]" value="hooks"><input type="hidden" name="doc[__lists][]" value="emails"><input type="hidden" name="doc[__lists][]" value="order_bulk_actions"><input type="hidden" name="doc[__lists][]" value="my_account_statuses">';

			foreach ( array_keys( $tabs ) as $id ) {
				echo '<div class="wpf-pdi-panel" role="tabpanel" id="wpf-pdi-panel-' . esc_attr( $id ) . '" aria-labelledby="wpf-pdi-tab-' . esc_attr( $id ) . '" data-panel="' . esc_attr( $id ) . '"' . ( $id === $tab ? '' : ' hidden' ) . '>';
				$method = 'panel_' . $id;
				$this->$method( $doc_id, $fields );
				echo '</div>';
			}

			/**
			 * Extra cards on the document editor (inside the form).
			 *
			 * @param int                          $doc_id  Document.
			 * @param Alg_WC_PDF_Invoicing_Screens $screens Screens.
			 */
			do_action( 'alg_wc_pdf_invoicing_screen_document_cards', $doc_id, $this );

			echo '<div class="wpf-pdi-savebar">' . $this->save_button() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</form></div>';

			// Preview.
			echo '<aside class="wpf-pdi-editor-side">';
			$this->preview_card( $doc_id );
			echo '</aside></div>';
		}

		/**
		 * Preview card with an order picker.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $doc_id Document.
		 */
		protected function preview_card( $doc_id ) {
			$order_id = isset( $_GET['preview_order'] ) ? absint( $_GET['preview_order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preview choice only.
			$orders   = self::recent_orders();
			if ( $order_id && ! isset( $orders[ $order_id ] ) && wc_get_order( $order_id ) ) {
				/* translators: %s: order number. */
				$orders = array( $order_id => sprintf( __( 'Order %s', 'pdf-invoicing-for-woocommerce' ), wc_get_order( $order_id )->get_order_number() ) ) + $orders;
			}
			echo '<section class="wpf-pdi-card wpf-pdi-preview-card"><div class="wpf-pdi-card-head"><h2>' . esc_html__( 'Preview', 'pdf-invoicing-for-woocommerce' ) . '</h2><span class="wpf-pdi-preview-state wpf-pdi-mute" aria-live="polite"></span></div><div class="wpf-pdi-card-body">';
			if ( ! $orders ) {
				echo '<p class="wpf-pdi-mute">' . esc_html__( 'The preview shows here once you have an order.', 'pdf-invoicing-for-woocommerce' ) . '</p></div></section>';
				return;
			}
			echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="wpf-pdi-preview-pick">';
			echo '<input type="hidden" name="page" value="' . esc_attr( self::pages()['documents'] ) . '"><input type="hidden" name="doc" value="' . esc_attr( $doc_id ) . '">';
			echo '<label for="wpf-pdi-preview-order">' . esc_html__( 'Order', 'pdf-invoicing-for-woocommerce' ) . '</label>';
			echo Alg_WC_PDF_Invoicing_UI::select( 'preview_order', array( 0 => __( 'Latest order', 'pdf-invoicing-for-woocommerce' ) ) + $orders, $order_id, __( 'Order to preview', 'pdf-invoicing-for-woocommerce' ), array( 'id' => 'wpf-pdi-preview-order' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<button class="wpf-pdi-btn secondary" type="submit">' . esc_html__( 'Show', 'pdf-invoicing-for-woocommerce' ) . '</button></form>';
			if ( self::has_preview() ) {
				echo '<iframe name="wpf-pdi-preview" id="wpf-pdi-preview" class="wpf-pdi-frame" title="' . esc_attr__( 'Document preview', 'pdf-invoicing-for-woocommerce' ) . '" src="' . esc_url( self::preview_url( $doc_id, $order_id ) ) . '" data-doc="' . esc_attr( $doc_id ) . '"></iframe>';
				echo '<p class="wpf-pdi-mute wpf-pdi-small">' . esc_html__( 'Shows your saved settings. With JavaScript on, it follows your changes before you save.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			} else {
				echo '<p class="wpf-pdi-mute">' . esc_html__( 'The preview is not available right now.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			}
			echo '</div></section>';
		}

		/**
		 * Panel: General.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int   $doc_id Document.
		 * @param array $fields Fields.
		 */
		protected function panel_general( $doc_id, $fields ) {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape.
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Document', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'enable', $fields, __( 'On', 'pdf-invoicing-for-woocommerce' ), __( 'Off hides this document everywhere. Documents already made stay with their orders.', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'admin_title', $fields, __( 'Title', 'pdf-invoicing-for-woocommerce' ), __( 'Shown on the order screen and to customers in My Account.', 'pdf-invoicing-for-woocommerce' ) );
			$types  = self::doc_types();
			$locked = array();
			if ( Alg_WC_PDF_Invoicing_UI::is_locked() ) {
				foreach ( self::pro_doc_types() as $k => $label ) {
					if ( ! isset( $types[ $k ] ) ) {
						/* translators: %s: document type. */
						$types[ $k ] = sprintf( __( '%s (Pro)', 'pdf-invoicing-for-woocommerce' ), $label );
						$locked[]    = $k;
					}
				}
			}
			$type = $this->opt( $doc_id, 'type' );
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Kind of document', 'pdf-invoicing-for-woocommerce' ),
				__( 'Sets the wording and the fields of the visual templates.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::select( self::n( 'type' ), $types, $type, __( 'Kind of document', 'pdf-invoicing-for-woocommerce' ), array( 'id' => 'wpf-pdi-f-type' ), $locked ),
				'wpf-pdi-f-type',
				'',
				$locked ? Alg_WC_PDF_Invoicing_UI::pro_note( wp_sprintf( '%l', array_values( array_intersect_key( self::pro_doc_types(), array_flip( $locked ) ) ) ) ) : ''
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'When to make it', 'pdf-invoicing-for-woocommerce' ), array( 'lead' => __( 'Making a document gives it the next number. Choose one or more moments.', 'pdf-invoicing-for-woocommerce' ) ) );
			echo Alg_WC_PDF_Invoicing_UI::checks( self::n( 'hooks' ), self::hooks(), (array) $this->opt( $doc_id, 'hooks' ) );
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Orders list', 'pdf-invoicing-for-woocommerce' ), array( 'lead' => __( 'Bulk actions on the orders list for many orders at once.', 'pdf-invoicing-for-woocommerce' ) ) );
			echo Alg_WC_PDF_Invoicing_UI::checks(
				self::n( 'order_bulk_actions' ),
				array(
					'view'     => __( 'Open the PDFs of the selected orders', 'pdf-invoicing-for-woocommerce' ),
					'download' => __( 'Download the PDFs of the selected orders', 'pdf-invoicing-for-woocommerce' ),
				),
				(array) $this->opt( $doc_id, 'order_bulk_actions' )
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Language', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->pro_row(
				$doc_id,
				'language',
				__( 'Language of each order', 'pdf-invoicing-for-woocommerce' ),
				__( 'Make the document in the language the customer used to order (WPML, Polylang).', 'pdf-invoicing-for-woocommerce' ),
				'switch',
				array(),
				'no'
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Panel: Template.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int   $doc_id Document.
		 * @param array $fields Fields.
		 */
		protected function panel_template( $doc_id, $fields ) {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape.
			$template = $this->opt( $doc_id, 'template' );
			$visual   = $this->opt( $doc_id, 'visual' );
			$business = function_exists( 'alg_wc_pdf_invoicing_business' ) ? alg_wc_pdf_invoicing_business() : array();
			$is_html  = ( 'custom_html' === $template );

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Template', 'pdf-invoicing-for-woocommerce' ), array( 'class' => 'wpf-pdi-template-card' ) );
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Look', 'pdf-invoicing-for-woocommerce' ),
				__( 'A ready template with your logo, colour and fields, or your own HTML.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::select( self::n( 'template' ), $fields['template']['options'], $template, __( 'Template', 'pdf-invoicing-for-woocommerce' ), array( 'id' => 'wpf-pdi-f-template', 'data-pdi-field' => 'template' ) ),
				'wpf-pdi-f-template'
			);
			/**
			 * Tools inside the Template card and the document form (AI buttons).
			 *
			 * @param int                          $doc_id  Document.
			 * @param Alg_WC_PDF_Invoicing_Screens $screens Screens.
			 */
			do_action( 'alg_wc_pdf_invoicing_document_template_tools', $doc_id, $this );
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			// Visual template.
			echo '<div class="wpf-pdi-group" data-show-for="visual"' . ( $is_html ? ' hidden' : '' ) . '>';
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Logo, colour and font', 'pdf-invoicing-for-woocommerce' ) );
			$logo = ! empty( $business['logo_id'] ) ? wp_get_attachment_image( (int) $business['logo_id'], array( 160, 60 ), false, array( 'class' => 'wpf-pdi-logo-thumb' ) ) : '';
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Logo', 'pdf-invoicing-for-woocommerce' ),
				$logo ? __( 'From Your business.', 'pdf-invoicing-for-woocommerce' ) : __( 'No logo yet. Add one in Your business.', 'pdf-invoicing-for-woocommerce' ),
				( $logo ? $logo : '' ) . '<a class="wpf-pdi-btn secondary" href="' . esc_url( self::url( 'business' ) ) . '">' . esc_html( $logo ? __( 'Change', 'pdf-invoicing-for-woocommerce' ) : __( 'Add logo', 'pdf-invoicing-for-woocommerce' ) ) . '</a>'
			);
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Accent colour', 'pdf-invoicing-for-woocommerce' ),
				__( 'Headings, lines and the table header.', 'pdf-invoicing-for-woocommerce' ),
				'<input type="color" id="wpf-pdi-f-accent" data-pdi-field="accent" name="' . esc_attr( self::n( 'visual' ) . '[accent]' ) . '" value="' . esc_attr( sanitize_hex_color( $visual['accent'] ) ? $visual['accent'] : '#1F4B7A' ) . '">',
				'wpf-pdi-f-accent'
			);
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Font', 'pdf-invoicing-for-woocommerce' ),
				__( 'DejaVu Sans prints every language, including Greek and Cyrillic letters.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::select( self::n( 'visual' ) . '[font]', self::fonts(), $visual['font'], __( 'Font', 'pdf-invoicing-for-woocommerce' ), array( 'id' => 'wpf-pdi-f-font', 'data-pdi-field' => 'font' ) ),
				'wpf-pdi-f-font'
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'What to show', 'pdf-invoicing-for-woocommerce' ) );
			echo '<input type="hidden" name="' . esc_attr( self::n( 'visual' ) . '[show][]' ) . '" value="">';
			$show_list = (array) $visual['show'];
			$qr_in_list = isset( self::template_fields()['qr'] );
			// One QR control per look: in the ready looks it is the "QR code" box (on when the older QR switch was on).
			if ( $qr_in_list && ! in_array( 'qr', $show_list, true ) && 'yes' === apply_filters( 'alg_wc_pdf_invoicing_pro_field_value', 'no', $doc_id, 'qr' ) ) {
				$show_list[] = 'qr';
			}
			echo Alg_WC_PDF_Invoicing_UI::checks( self::n( 'visual' ) . '[show]', self::template_fields(), $show_list );
			echo Alg_WC_PDF_Invoicing_UI::card_close();
			echo '</div>';

			// QR code (both looks): the switch is the control for Custom HTML, the content choice is for both.
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'QR code', 'pdf-invoicing-for-woocommerce' ) );
			echo '<div' . ( $qr_in_list ? ' data-show-for="custom_html"' . ( $is_html ? '' : ' hidden' ) : '' ) . '>';
			echo $this->pro_row( $doc_id, 'qr', __( 'QR code', 'pdf-invoicing-for-woocommerce' ), __( 'Prints a QR code customers can scan.', 'pdf-invoicing-for-woocommerce' ), 'switch', array(), 'no' );
			echo '</div>';
			echo $this->pro_row(
				$doc_id,
				'qr_type',
				__( 'QR code holds', 'pdf-invoicing-for-woocommerce' ),
				__( 'Payment details need your IBAN in Your business and a euro order. Paid orders and credit notes get the order link.', 'pdf-invoicing-for-woocommerce' ),
				'select',
				array(
					'payment' => __( 'Payment details (EPC / GiroCode) for unpaid orders', 'pdf-invoicing-for-woocommerce' ),
					'link'    => __( 'Link to the order', 'pdf-invoicing-for-woocommerce' ),
				),
				'payment'
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			// Page (both).
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Page', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'page_format', $fields, __( 'Paper size', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'page_orientation', $fields, __( 'Orientation', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'page_format_custom_width', $fields, __( 'Custom width (mm)', 'pdf-invoicing-for-woocommerce' ), __( 'Only for the "Custom" paper size.', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'page_format_custom_height', $fields, __( 'Custom height (mm)', 'pdf-invoicing-for-woocommerce' ), __( 'Only for the "Custom" paper size.', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'margin_top', $fields, __( 'Top margin (mm)', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'margin_left', $fields, __( 'Left margin (mm)', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'margin_right', $fields, __( 'Right margin (mm)', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'rtl', $fields, __( 'Right to left', 'pdf-invoicing-for-woocommerce' ), __( 'For Arabic, Hebrew and other right-to-left languages.', 'pdf-invoicing-for-woocommerce' ) );
			$path_help = sprintf(
				/* translators: %s: uploads folder path. */
				__( 'A file inside your uploads folder: %s', 'pdf-invoicing-for-woocommerce' ),
				'<code>' . esc_html( trailingslashit( wp_upload_dir()['basedir'] ) ) . '</code>'
			);
			echo $this->field( $doc_id, 'page_background_img', $fields, __( 'Background image', 'pdf-invoicing-for-woocommerce' ), $path_help );
			echo $this->field( $doc_id, 'page_foreground_img', $fields, __( 'Image on top of the page', 'pdf-invoicing-for-woocommerce' ), $path_help );
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			// Custom HTML.
			echo '<div class="wpf-pdi-group" data-show-for="custom_html"' . ( $is_html ? '' : ' hidden' ) . '>';
			$tags = __( 'You can use the document tags here, for example [order_number].', 'pdf-invoicing-for-woocommerce' );
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Header', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'enable_header', $fields, __( 'Show the header', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'header_img', $fields, __( 'Header image', 'pdf-invoicing-for-woocommerce' ), $path_help );
			echo $this->field( $doc_id, 'header_img_width', $fields, __( 'Header image width (mm)', 'pdf-invoicing-for-woocommerce' ), __( '0 sets the width from the image.', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'header_img_palign', $fields, __( 'Header image position', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'header_title', $fields, __( 'Header title', 'pdf-invoicing-for-woocommerce' ), $tags );
			echo $this->field( $doc_id, 'header_text', $fields, __( 'Header text', 'pdf-invoicing-for-woocommerce' ), $tags );
			echo $this->field( $doc_id, 'header_text_palign', $fields, __( 'Header text position', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'header_text_color', $fields, __( 'Header text colour', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'header_line_color', $fields, __( 'Header line colour', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'header_font_family', $fields, __( 'Header font', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'header_font_size', $fields, __( 'Header font size', 'pdf-invoicing-for-woocommerce' ) );
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Content', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'html_content', $fields, __( 'HTML content', 'pdf-invoicing-for-woocommerce' ), $tags );
			$this->tag_picker();
			echo $this->field( $doc_id, 'font_family', $fields, __( 'Font', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'font_size', $fields, __( 'Font size', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'line_color', $fields, __( 'Line colour', 'pdf-invoicing-for-woocommerce' ), __( 'For the [line] tag.', 'pdf-invoicing-for-woocommerce' ) );
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Footer', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'enable_footer', $fields, __( 'Show the footer', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'footer_text', $fields, __( 'Footer HTML', 'pdf-invoicing-for-woocommerce' ), $tags . ' ' . __( '%page_num% and %total_pages% print the page numbers.', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'footer_height', $fields, __( 'Footer height (mm)', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'footer_text_align', $fields, __( 'Footer text position', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'footer_text_color', $fields, __( 'Footer text colour', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'footer_line_color', $fields, __( 'Footer line colour', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'footer_font_family', $fields, __( 'Footer font', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'footer_font_size', $fields, __( 'Footer font size', 'pdf-invoicing-for-woocommerce' ) );
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'HTML style', 'pdf-invoicing-for-woocommerce' ), array( 'lead' => __( 'Applies to the content and the footer.', 'pdf-invoicing-for-woocommerce' ) ) );
			echo $this->field( $doc_id, 'html_style', $fields, __( 'CSS', 'pdf-invoicing-for-woocommerce' ), $tags );
			echo $this->field( $doc_id, 'html_content_force_balance_tags', $fields, __( 'Close open HTML tags', 'pdf-invoicing-for-woocommerce' ), __( 'Recommended. Stops one missing closing tag from breaking the layout.', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'html_content_wpautop', $fields, __( 'Turn line breaks into paragraphs', 'pdf-invoicing-for-woocommerce' ), __( 'Empty lines start a new paragraph, single line breaks become <br>.', 'pdf-invoicing-for-woocommerce' ) );
			echo Alg_WC_PDF_Invoicing_UI::card_close();
			echo '</div>';
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Tag picker for the HTML content.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function tag_picker() {
			$sc = $this->core()->shortcodes ?? null;
			if ( ! is_object( $sc ) ) {
				return;
			}
			$list   = array_unique( array_merge( (array) ( $sc->shortcodes ?? array() ), (array) ( $sc->prop_aliases ?? array() ) ) );
			$prefix = isset( $sc->shortcode_prefix ) ? (string) $sc->shortcode_prefix : '';
			if ( ! $list ) {
				return;
			}
			echo '<details class="wpf-pdi-tags"><summary>' . esc_html__( 'Document tags', 'pdf-invoicing-for-woocommerce' ) . '</summary><div class="wpf-pdi-tag-list" data-target="wpf-pdi-f-html_content">';
			foreach ( $list as $tag ) {
				echo '<button type="button" class="wpf-pdi-tag" data-tag="' . esc_attr( '[' . $prefix . $tag . ']' ) . '">' . esc_html( '[' . $prefix . $tag . ']' ) . '</button>';
			}
			echo '</div></details>';
		}

		/**
		 * Panel: Emails and downloads.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int   $doc_id Document.
		 * @param array $fields Fields.
		 */
		protected function panel_emails( $doc_id, $fields ) {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape.
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Attach to emails', 'pdf-invoicing-for-woocommerce' ), array( 'lead' => __( 'The PDF is attached once the document is made for the order.', 'pdf-invoicing-for-woocommerce' ) ) );
			echo Alg_WC_PDF_Invoicing_UI::checks( self::n( 'emails' ), self::emails(), (array) $this->opt( $doc_id, 'emails' ) );
			echo $this->pro_row(
				$doc_id,
				'einvoice',
				__( 'E-invoice format', 'pdf-invoicing-for-woocommerce' ),
				__( 'Adds the machine-readable invoice for public offices and accounting software.', 'pdf-invoicing-for-woocommerce' ),
				'select',
				array(
					''         => __( 'None', 'pdf-invoicing-for-woocommerce' ),
					'zugferd'  => __( 'ZUGFeRD / Factur-X (inside the PDF)', 'pdf-invoicing-for-woocommerce' ),
					'xrechnung' => __( 'XRechnung / UBL (XML file)', 'pdf-invoicing-for-woocommerce' ),
				),
				''
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Downloads for customers', 'pdf-invoicing-for-woocommerce' ) );
			echo $this->field( $doc_id, 'my_account_orders', $fields, __( 'In My Account', 'pdf-invoicing-for-woocommerce' ), __( 'A download button next to the order in My Account > Orders.', 'pdf-invoicing-for-woocommerce' ) );
			echo Alg_WC_PDF_Invoicing_UI::wide_row(
				__( 'For these order statuses', 'pdf-invoicing-for-woocommerce' ),
				__( 'Nothing ticked: any status.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::checks( self::n( 'my_account_statuses' ), self::statuses(), (array) $this->opt( $doc_id, 'my_account_statuses' ) )
			);
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Download link in emails', 'pdf-invoicing-for-woocommerce' ),
				__( 'A link in the order emails and on the order received page. Works for guests too, only for their own order.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::switch_control( self::n( 'email_link' ), 'yes' === $this->opt( $doc_id, 'email_link' ), __( 'Download link in emails', 'pdf-invoicing-for-woocommerce' ), array(), 'wpf-pdi-f-email_link' ),
				'wpf-pdi-f-email_link'
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Panel: Numbering.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int   $doc_id Document.
		 * @param array $fields Fields.
		 */
		protected function panel_numbering( $doc_id, $fields ) {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape.
			$counters = self::counters();
			$next     = self::shown_counter( $doc_id, $counters, $this->opt( $doc_id, 'counter_reset' ) );
			$format   = $this->opt( $doc_id, 'number_format' );
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Numbering', 'pdf-invoicing-for-woocommerce' ) );
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Number format', 'pdf-invoicing-for-woocommerce' ),
				/* translators: the bracketed parts are shortcodes; keep them as they are. */
				__( '[doc_counter format="%06d"] is the running number with 6 digits; [doc_formatted_date datetime_format="Y"] adds the year.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::input(
					self::n( 'number_format' ),
					$format,
					array(
						'id'    => 'wpf-pdi-f-number_format',
						'class' => 'wide',
					)
				),
				'wpf-pdi-f-number_format',
				'',
				'<span class="wpf-pdi-example">' . esc_html__( 'Next number:', 'pdf-invoicing-for-woocommerce' ) . ' <strong id="wpf-pdi-number-example">' . esc_html( self::number_example( $format, $next ) ) . '</strong></span>'
			);
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Next running number', 'pdf-invoicing-for-woocommerce' ),
				__( 'Goes up by one with each document. A lower number than before can repeat numbers you already used.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::input(
					'counter',
					$next,
					array(
						'type'     => 'number',
						'min'      => 1,
						'step'     => 1,
						'id'       => 'wpf-pdi-f-counter',
						'data-was' => $next,
					)
				),
				'wpf-pdi-f-counter'
			);
			echo $this->field( $doc_id, 'counter_reset', $fields, __( 'Start again from 1', 'pdf-invoicing-for-woocommerce' ), __( 'Yearly is common with the year in the number format.', 'pdf-invoicing-for-woocommerce' ) );
			echo Alg_WC_PDF_Invoicing_UI::row(
				__( 'Keep issued documents unchanged', 'pdf-invoicing-for-woocommerce' ),
				__( 'Stores each document and its number when it is made. Later changes to orders or settings do not change it; use "Regenerate" on the order to build it again.', 'pdf-invoicing-for-woocommerce' ),
				Alg_WC_PDF_Invoicing_UI::switch_control( self::n( 'freeze' ), 'yes' === $this->opt( $doc_id, 'freeze' ), __( 'Keep issued documents unchanged', 'pdf-invoicing-for-woocommerce' ), array(), 'wpf-pdi-f-freeze' ),
				'wpf-pdi-f-freeze'
			);
			echo Alg_WC_PDF_Invoicing_UI::card_close();
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/*
		 * Your business.
		 */

		/**
		 * Business fields.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array key => array( label, help, type )
		 */
		public static function business_fields() {
			return array(
				'name'    => array( __( 'Business name', 'pdf-invoicing-for-woocommerce' ), __( 'Empty: your site title.', 'pdf-invoicing-for-woocommerce' ), 'text' ),
				'address' => array( __( 'Address', 'pdf-invoicing-for-woocommerce' ), __( 'Empty: the store address from WooCommerce > Settings.', 'pdf-invoicing-for-woocommerce' ), 'textarea' ),
				'email'   => array( __( 'Email', 'pdf-invoicing-for-woocommerce' ), __( 'Empty: the "From" address of your WooCommerce emails.', 'pdf-invoicing-for-woocommerce' ), 'email' ),
				'phone'   => array( __( 'Phone', 'pdf-invoicing-for-woocommerce' ), '', 'text' ),
				'vat_id'  => array( __( 'VAT ID', 'pdf-invoicing-for-woocommerce' ), __( 'Printed on invoices when filled in.', 'pdf-invoicing-for-woocommerce' ), 'text' ),
				'reg_no'  => array( __( 'Registration number', 'pdf-invoicing-for-woocommerce' ), __( 'Company or trade register number, if you have one.', 'pdf-invoicing-for-woocommerce' ), 'text' ),
				'footer'  => array( __( 'Footer text', 'pdf-invoicing-for-woocommerce' ), __( 'A short line at the bottom, for example bank details or a thank-you note.', 'pdf-invoicing-for-woocommerce' ), 'textarea' ),
			);
		}

		/**
		 * Your business.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_business() {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape.
			$saved = get_option( 'alg_wc_pdf_invoicing_business', array() );
			$saved = is_array( $saved ) ? $saved : array();
			$wc    = array(
				'name'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'address' => function_exists( 'alg_wc_pdf_invoicing_store_address' ) ? alg_wc_pdf_invoicing_store_address() : '',
				'email'   => (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ),
			);
			$this->head(
				__( 'Your business', 'pdf-invoicing-for-woocommerce' ),
				__( 'Printed on your documents. Empty fields use your WooCommerce settings, shown in grey.', 'pdf-invoicing-for-woocommerce' )
			);
			$this->form_open( 'business' );
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Details', 'pdf-invoicing-for-woocommerce' ) );
			foreach ( self::business_fields() as $key => $f ) {
				$id    = 'wpf-pdi-b-' . $key;
				$value = isset( $saved[ $key ] ) && ! is_array( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
				$attrs = array(
					'id'          => $id,
					'placeholder' => isset( $wc[ $key ] ) ? $wc[ $key ] : '',
					'class'       => 'wide',
				);
				if ( 'textarea' === $f[2] ) {
					$attrs['rows'] = 'address' === $key ? 4 : 2;
					echo Alg_WC_PDF_Invoicing_UI::row( $f[0], $f[1], Alg_WC_PDF_Invoicing_UI::textarea( 'business[' . $key . ']', $value, $attrs ), $id );
				} else {
					$attrs['type'] = $f[2];
					echo Alg_WC_PDF_Invoicing_UI::row( $f[0], $f[1], Alg_WC_PDF_Invoicing_UI::input( 'business[' . $key . ']', $value, $attrs ), $id );
				}
			}
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			$logo_id = isset( $saved['logo_id'] ) ? absint( $saved['logo_id'] ) : 0;
			$img     = $logo_id ? wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'wpf-pdi-logo-img' ) ) : '';
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Logo', 'pdf-invoicing-for-woocommerce' ) );
			echo '<div class="wpf-pdi-logo" data-logo>';
			echo '<div class="wpf-pdi-logo-preview">' . ( $img ? $img : '<span class="wpf-pdi-mute">' . esc_html__( 'No logo yet.', 'pdf-invoicing-for-woocommerce' ) . '</span>' ) . '</div>';
			echo '<input type="hidden" name="business[logo_id]" value="' . esc_attr( $logo_id ? $logo_id : '' ) . '" data-logo-id>';
			echo '<noscript><label>' . esc_html__( 'Image ID from the Media Library', 'pdf-invoicing-for-woocommerce' ) . ' <input type="number" min="0" name="business[logo_id]" value="' . esc_attr( $logo_id ? $logo_id : '' ) . '"></label></noscript>';
			echo '<div class="wpf-pdi-actions"><button type="button" class="wpf-pdi-btn secondary" data-logo-pick hidden>' . esc_html( $logo_id ? __( 'Change logo', 'pdf-invoicing-for-woocommerce' ) : __( 'Choose logo', 'pdf-invoicing-for-woocommerce' ) ) . '</button>';
			echo '<button type="button" class="wpf-pdi-btn danger" data-logo-remove' . ( $logo_id ? '' : ' hidden' ) . '>' . esc_html__( 'Remove logo', 'pdf-invoicing-for-woocommerce' ) . '</button></div>';
			echo '<p class="wpf-pdi-mute wpf-pdi-small">' . esc_html__( 'PNG or JPG, about 600 pixels wide, works best.', 'pdf-invoicing-for-woocommerce' ) . '</p>';
			echo '</div>';
			echo Alg_WC_PDF_Invoicing_UI::card_close( $this->save_button() );

			do_action( 'alg_wc_pdf_invoicing_screen_business_cards', $this );
			echo '</form>';
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/*
		 * Advanced.
		 */

		/**
		 * Developer options of the 2.x General section: key => array( type, default, title, help ).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function advanced_fields() {
			return array(
				'alg_wc_pdf_invoicing_plugin_enabled'                   => array( 'checkbox', 'yes', __( 'PDF Invoices on', 'pdf-invoicing-for-woocommerce' ), __( 'Off stops making, attaching and showing documents. Your settings and documents stay.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_total_docs'                       => array( 'number', 1, __( 'Number of documents', 'pdf-invoicing-for-woocommerce' ), __( 'How many documents you have. Lowering it hides the last ones; their settings are kept.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_shortcode_prefix'                 => array( 'text', '', __( 'Shortcode prefix', 'pdf-invoicing-for-woocommerce' ), __( 'Adds a prefix to every document tag, for example "pdf_" makes [pdf_order_number]. Use it when another plugin has tags with the same names. Your templates must use the new names.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_suppress_errors'                  => array( 'checkbox', 'yes', __( 'Hide PHP notices while making PDFs', 'pdf-invoicing-for-woocommerce' ), __( 'Recommended. A notice in the output can break the PDF.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_use_custom_tcpdf_config'          => array( 'checkbox', 'yes', __( 'Use the plugin TCPDF config file', 'pdf-invoicing-for-woocommerce' ), __( 'The PDF library settings that come with this plugin. Turn off only to use your own TCPDF constants.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_use_custom_tcpdf_config_calls_in_html' => array( 'checkbox', 'yes', __( 'TCPDF methods in HTML', 'pdf-invoicing-for-woocommerce' ), __( 'Lets templates call the allowed TCPDF methods below. Needs the config file above. Keep the list empty if templates print customer data.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_use_custom_tcpdf_config_allowed_tags' => array( 'text', '', __( 'Allowed TCPDF methods', 'pdf-invoicing-for-woocommerce' ), __( 'Method names between pipes, for example |write1DBarcode|write2DBarcode|.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_tcpdf_path_images'                => array( 'checkbox', 'yes', __( 'Images from the uploads folder', 'pdf-invoicing-for-woocommerce' ), __( 'Image paths in templates start in your uploads folder.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_tcpdf_early_load'                 => array( 'checkbox', 'no', __( 'Load TCPDF early', 'pdf-invoicing-for-woocommerce' ), __( 'Loads the PDF library before other plugins. Try it only when another plugin brings an older TCPDF.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_use_print_js'                     => array( 'checkbox', 'yes', __( 'Print with Print.js', 'pdf-invoicing-for-woocommerce' ), __( 'Print from the order screen without opening the PDF first.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_use_monospace_font'               => array( 'checkbox', 'no', __( 'Monospace font in the HTML editors', 'pdf-invoicing-for-woocommerce' ), __( 'Easier to read HTML and CSS.', 'pdf-invoicing-for-woocommerce' ) ),
				'alg_wc_pdf_invoicing_view_pdfs_new_tab'                => array( 'checkbox', 'no', __( 'Open bulk PDFs in a new tab', 'pdf-invoicing-for-woocommerce' ), __( 'For the bulk action that opens the PDFs of many orders.', 'pdf-invoicing-for-woocommerce' ) ),
			);
		}

		/**
		 * Advanced.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_advanced() {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape.
			$this->head(
				__( 'Advanced', 'pdf-invoicing-for-woocommerce' ),
				__( 'Developer settings and the running numbers. Most stores never need to change these.', 'pdf-invoicing-for-woocommerce' )
			);
			$this->form_open( 'advanced' );
			echo Alg_WC_PDF_Invoicing_UI::card_open( __( 'Developer settings', 'pdf-invoicing-for-woocommerce' ) );
			foreach ( self::advanced_fields() as $key => $f ) {
				$value = get_option( $key, $f[1] );
				$id    = 'wpf-pdi-a-' . str_replace( 'alg_wc_pdf_invoicing_', '', $key );
				if ( 'checkbox' === $f[0] ) {
					$control = Alg_WC_PDF_Invoicing_UI::switch_control( $key, 'yes' === $value, $f[2], array(), $id );
				} elseif ( 'number' === $f[0] ) {
					$control = Alg_WC_PDF_Invoicing_UI::input(
						$key,
						$value,
						array(
							'type' => 'number',
							'min'  => 1,
							'id'   => $id,
						)
					);
				} else {
					$control = Alg_WC_PDF_Invoicing_UI::input( $key, $value, array( 'id' => $id ) );
				}
				echo Alg_WC_PDF_Invoicing_UI::row( $f[2], $f[3], $control, $id );
			}
			echo Alg_WC_PDF_Invoicing_UI::card_close();

			$counters = self::counters();
			echo Alg_WC_PDF_Invoicing_UI::card_open(
				__( 'Running numbers', 'pdf-invoicing-for-woocommerce' ),
				array(
					'id'   => 'counters',
					'lead' => __( 'The next running number of each document ([doc_counter]). A lower number than before can repeat numbers you already used.', 'pdf-invoicing-for-woocommerce' ),
				)
			);
			for ( $i = 0; $i < self::total_docs(); $i++ ) {
				$id   = 'wpf-pdi-c-' . $i;
				$next = isset( $counters[ 'doc_' . $i ] ) ? $counters[ 'doc_' . $i ] : 1;
				echo Alg_WC_PDF_Invoicing_UI::row(
					wp_strip_all_tags( $this->opt( $i, 'admin_title' ) ),
					'',
					Alg_WC_PDF_Invoicing_UI::input(
						'counters[doc_' . $i . ']',
						$next,
						array(
							'type'     => 'number',
							'min'      => 1,
							'step'     => 1,
							'id'       => $id,
							'data-was' => $next,
						)
					),
					$id
				);
			}
			echo Alg_WC_PDF_Invoicing_UI::card_close( $this->save_button() );

			do_action( 'alg_wc_pdf_invoicing_screen_advanced_cards', $this );
			echo '</form>';
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/*
		 * Saving.
		 */

		/**
		 * Check nonce and capability.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $action Nonce action.
		 */
		protected function guard( $action ) {
			if ( ! current_user_can( self::CAP ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html__( 'You cannot use this screen.', 'pdf-invoicing-for-woocommerce' ), 403 );
			}
			check_admin_referer( $action );
		}

		/**
		 * Save a screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function handle_save() {
			$screen = isset( $_POST['screen'] ) ? sanitize_key( wp_unslash( $_POST['screen'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard() below.
			if ( ! in_array( $screen, array( 'document', 'business', 'advanced' ), true ) ) {
				wp_die( esc_html__( 'Unknown screen.', 'pdf-invoicing-for-woocommerce' ), 400 );
			}
			$this->guard( 'alg_wc_pdf_invoicing_save_' . $screen );
			self::set_flash( 'ok', __( 'Changes saved.', 'pdf-invoicing-for-woocommerce' ) );
			$method = 'save_' . $screen;
			$back   = $this->$method();
			wp_safe_redirect( $back );
			exit;
		}

		/**
		 * Save a counter (only when changed; written on a fresh copy so numbers taken meanwhile stay).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $changes doc_N => number.
		 *
		 * @return bool Lowered.
		 */
		public static function save_counters( $changes ) {
			$counters = self::counters( true );
			$was      = $counters;
			$lowered  = false;
			foreach ( $changes as $key => $raw ) {
				if ( ! preg_match( '/^doc_\d+$/', $key ) || '' === trim( (string) $raw ) ) {
					continue;
				}
				$new     = max( 1, absint( $raw ) );
				$current = isset( $counters[ $key ] ) ? (int) $counters[ $key ] : 1;
				if ( $new === $current ) {
					continue;
				}
				$lowered          = $lowered || $new < $current;
				$counters[ $key ] = $new;
			}
			if ( $counters !== $was ) {
				update_option( 'alg_wc_pdf_invoicing_counters', $counters );
			}
			return $lowered;
		}

		/**
		 * Save the document editor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string Back URL.
		 */
		protected function save_document() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in handle_save().
			$doc_id = isset( $_POST['doc_id'] ) ? absint( $_POST['doc_id'] ) : -1;
			if ( $doc_id < 0 || $doc_id >= self::total_docs() ) {
				wp_die( esc_html__( 'Unknown document.', 'pdf-invoicing-for-woocommerce' ), 400 );
			}
			$tab    = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'general';
			$posted = isset( $_POST['doc'] ) && is_array( $_POST['doc'] ) ? wp_unslash( $_POST['doc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned per field type in clean().
			$lists  = isset( $posted['__lists'] ) ? array_map( 'sanitize_key', (array) $posted['__lists'] ) : array();
			unset( $posted['__lists'] );

			$option = 'alg_wc_pdf_invoicing_doc_' . $doc_id;
			$raw    = get_option( $option, false );
			$stored = is_array( $raw ) ? $raw : array();
			$values = $stored;
			$was_reset = $this->opt( $doc_id, 'counter_reset' );
			foreach ( $this->doc_fields( $doc_id ) as $key => $f ) {
				$has = array_key_exists( $key, $posted );
				if ( ! $has && ! ( 'multiselect' === $f['type'] && in_array( $key, $lists, true ) ) ) {
					continue; // Not on the form: keep.
				}
				$new = self::clean( $f, $has ? $posted[ $key ] : array() );
				if ( 'visual' === $key ) {
					$new = array_merge( (array) $this->opt( $doc_id, 'visual' ), $new ); // Keep visual keys this screen does not show.
				}
				if ( Alg_WC_PDF_Invoicing_UI::same( $new, $this->opt( $doc_id, $key ) ) ) {
					continue; // Unchanged: keep the stored value (or the default) as it is.
				}
				$values[ $key ] = $new;
			}

			/**
			 * Values to save for a document (Pro and AI save their own sub keys here).
			 *
			 * @param array $values Option array.
			 * @param int   $doc_id Document.
			 * @param array $request The whole posted form (unslashed); the document fields are in `doc`.
			 */
			$values = apply_filters( 'alg_wc_pdf_invoicing_save_document', $values, $doc_id, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each filter cleans its own keys.
			if ( is_array( $values ) && $values !== $stored && ! ( false === $raw && empty( $values ) ) ) {
				update_option( $option, $values );
			}

			$lowered = false;
			$before  = self::counters( true );
			if ( isset( $_POST['counter'] ) ) {
				$posted_counter = sanitize_text_field( wp_unslash( $_POST['counter'] ) );
				// The box showed 1 because a new year starts the numbers again: an unchanged box changes nothing.
				if ( (string) self::shown_counter( $doc_id, $before, $was_reset ) !== trim( $posted_counter ) ) {
					$lowered = self::save_counters( array( 'doc_' . $doc_id => $posted_counter ) );
				}
			}
			// Yearly restart turned on before any document was made: remember this year now, so the first document of
			// next year starts at 1.
			$reset = ( isset( $values['counter_reset'] ) ? $values['counter_reset'] : $was_reset );
			if ( 'yearly' === $reset ) {
				$counters = self::counters( true );
				if ( ! isset( $counters[ 'doc_' . $doc_id . '_year' ] ) ) {
					$counters[ 'doc_' . $doc_id . '_year' ] = (int) wp_date( 'Y' );
					update_option( 'alg_wc_pdf_invoicing_counters', $counters );
				}
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			if ( $lowered ) {
				self::set_flash( 'warn', __( 'Saved. The running number is now lower than before.', 'pdf-invoicing-for-woocommerce' ) );
			}
			return self::url(
				'documents',
				array(
					'doc' => $doc_id,
					'tab' => $tab,
				)
			);
		}

		/**
		 * Save Your business.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string Back URL.
		 */
		protected function save_business() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in handle_save().
			$posted = isset( $_POST['business'] ) && is_array( $_POST['business'] ) ? wp_unslash( $_POST['business'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned per field below.
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			$raw    = get_option( 'alg_wc_pdf_invoicing_business', false );
			$stored = is_array( $raw ) ? $raw : array();
			$values = $stored;
			$types  = wp_list_pluck( self::business_fields(), 2 );
			$types['logo_id'] = 'id';
			foreach ( $types as $key => $type ) {
				if ( ! array_key_exists( $key, $posted ) || is_array( $posted[ $key ] ) ) {
					continue;
				}
				$v = (string) $posted[ $key ];
				if ( 'textarea' === $type ) {
					$v = sanitize_textarea_field( $v );
				} elseif ( 'email' === $type ) {
					$v = sanitize_email( $v );
				} elseif ( 'id' === $type ) {
					$v = absint( $v );
					$v = $v ? $v : '';
				} else {
					$v = sanitize_text_field( $v );
				}
				if ( Alg_WC_PDF_Invoicing_UI::same( $v, isset( $stored[ $key ] ) ? $stored[ $key ] : '' ) ) {
					continue;
				}
				$values[ $key ] = $v;
			}
			if ( $values !== $stored ) {
				update_option( 'alg_wc_pdf_invoicing_business', $values );
			}
			return self::url( 'business' );
		}

		/**
		 * Save Advanced.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string Back URL.
		 */
		protected function save_advanced() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in handle_save().
			foreach ( self::advanced_fields() as $key => $f ) {
				if ( ! isset( $_POST[ $key ] ) || is_array( $_POST[ $key ] ) ) {
					continue;
				}
				$raw = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				if ( 'checkbox' === $f[0] ) {
					$new = ( 'yes' === $raw || '1' === $raw ) ? 'yes' : 'no';
				} elseif ( 'number' === $f[0] ) {
					$new = (string) max( 1, absint( $raw ) );
				} elseif ( 'alg_wc_pdf_invoicing_shortcode_prefix' === $key ) {
					$new = sanitize_title( $raw );
				} else {
					$new = wc_clean( $raw );
				}
				if ( Alg_WC_PDF_Invoicing_UI::same( $new, get_option( $key, $f[1] ) ) ) {
					continue;
				}
				update_option( $key, $new );
			}
			$lowered = false;
			if ( isset( $_POST['counters'] ) && is_array( $_POST['counters'] ) ) {
				$lowered = self::save_counters( array_map( 'sanitize_text_field', wp_unslash( $_POST['counters'] ) ) );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			if ( $lowered ) {
				self::set_flash( 'warn', __( 'Saved. A running number is now lower than before.', 'pdf-invoicing-for-woocommerce' ) );
			}
			return self::url( 'advanced' );
		}

		/**
		 * Add a document (raises the number of documents).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function handle_add_document() {
			$this->guard( 'alg_wc_pdf_invoicing_add_document' );
			$types  = self::doc_types();
			$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'custom'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
			$type   = isset( $types[ $type ] ) ? $type : 'custom';
			$doc_id = self::total_docs();
			$option = 'alg_wc_pdf_invoicing_doc_' . $doc_id;
			$values = get_option( $option, array() );
			$values = is_array( $values ) ? $values : array();
			$values['admin_title'] = $types[ $type ];
			$values['type']        = $type;
			$values['enable']      = 'yes';
			$visual                = self::visual_templates();
			if ( $visual && 'custom' !== $type ) {
				$values['template'] = (string) key( $visual );
			}
			update_option( $option, $values );
			update_option( 'alg_wc_pdf_invoicing_total_docs', $doc_id + 1 );
			/* translators: %s: document title. */
			$message = sprintf( __( '%s added. It is made by hand from the order screen until you choose more below.', 'pdf-invoicing-for-woocommerce' ), $types[ $type ] );
			/**
			 * Message shown after a document is added (Pro: credit notes and proformas are made on their own).
			 *
			 * @param string $message Message.
			 * @param string $type    Document type.
			 * @param string $title   Document title.
			 */
			self::set_flash( 'ok', (string) apply_filters( 'alg_wc_pdf_invoicing_doc_added_message', $message, $type, $types[ $type ] ) );
			wp_safe_redirect( self::url( 'documents', array( 'doc' => $doc_id ) ) );
			exit;
		}
	}

endif;

new Alg_WC_PDF_Invoicing_Screens();
