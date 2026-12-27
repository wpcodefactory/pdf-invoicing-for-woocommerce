<?php
/**
 * PDF Invoicing for WooCommerce - Doc Class
 *
 * @version 2.5.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_PDF_Invoicing
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_Doc' ) ) :

	/**
	 * Alg_WC_PDF_Invoicing_Doc class.
	 *
	 * @version 2.5.0
	 * @since   1.0.0
	 */
	class Alg_WC_PDF_Invoicing_Doc {

		/**
		 * Order ID.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var int
		 */
		public $order_id;

		/**
		 * Order.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var WC_Order
		 */
		public $order;

		/**
		 * Document ID.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var int
		 */
		public $doc_id;

		/**
		 * Data.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var array|false
		 */
		public $data;

		/**
		 * Option values used instead of the saved ones (preview of unsaved settings, visual template page setup).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var array
		 */
		public $overrides = array();

		/**
		 * Build the PDF from the current data even when a stored file exists (regenerate, preview).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var bool
		 */
		public $force_live = false;

		/**
		 * Refund this document is about (credit notes). 0 = take it from the data, or the latest refund.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var int
		 */
		public $refund_id = 0;

		/**
		 * Constructor.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @param int $order_id Order ID.
		 * @param int $doc_id   Document ID.
		 */
		public function __construct( $order_id, $doc_id ) {
			$this->order_id = $order_id;
			$order          = wc_get_order( $order_id );
			$this->order    = ( $order && is_a( $order, 'WC_Order' ) ? $order : false );
			$this->doc_id   = $doc_id;
			$data           = ( $this->order ? $this->order->get_meta( '_alg_wc_pdf_invoicing_data' ) : array() );
			$this->data     = ( ! empty( $data[ $this->doc_id ] ) ? $data[ $this->doc_id ] : false );
		}

		/**
		 * Is created.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 *
		 * @return bool
		 */
		public function is_created() {
			return ( false !== $this->data );
		}

		/**
		 * Create.
		 *
		 * @version 2.2.2
		 * @since   1.0.0
		 *
		 * @param array $data Data.
		 *
		 * @return void
		 *
		 * @todo (dev) Also save prefix and other data.
		 * @todo (dev) Also save as a separate order meta, e.g., `_alg_wc_pdf_invoicing_number`, `_alg_wc_pdf_invoicing_date`.
		 */
		public function create( $data ) {
			// Frozen documents keep the number they were issued with (later format changes do not touch it).
			if ( $this->is_freeze() && empty( $data['number'] ) ) {
				$this->data     = $data;
				$data['number'] = $this->get_number();
			}

			$data_all_docs = $this->order->get_meta( '_alg_wc_pdf_invoicing_data' );
			if ( empty( $data_all_docs ) ) {
				$data_all_docs = array();
			}
			$data_all_docs[ $this->doc_id ] = $data;
			$this->order->update_meta_data( '_alg_wc_pdf_invoicing_data', $data_all_docs );
			$this->order->save();
			$this->data = $data;

			// Frozen documents: the PDF is made once and stored.
			if ( $this->is_freeze() ) {
				$this->store_file();
			}

			if ( apply_filters( 'alg_wc_pdf_invoicing_add_order_notes', true ) ) {
				$this->order->add_order_note(
					sprintf(
						/* Translators: %1$s: Document title, %2$s: Document number. */
						__( '%1$s #%2$s created.', 'pdf-invoicing-for-woocommerce' ),
						$this->get_doc_option( 'admin_title' ),
						$this->get_number()
					)
				);
			}

			do_action( 'alg_wc_pdf_invoicing_doc_created', $this->order_id, $this );
		}

		/**
		 * Remove.
		 *
		 * @version 2.2.2
		 * @since   1.0.0
		 *
		 * @todo (dev) Better function name, e.g., `delete`, `destroy`, `trash`.
		 */
		public function remove() {
			if ( apply_filters( 'alg_wc_pdf_invoicing_add_order_notes', true ) ) {
				$this->order->add_order_note(
					sprintf(
						/* Translators: %1$s: Document title, %2$s: Document number. */
						__( '%1$s #%2$s deleted.', 'pdf-invoicing-for-woocommerce' ),
						$this->get_doc_option( 'admin_title' ),
						$this->get_number()
					)
				);
			}

			$this->delete_stored_file();

			$data_all_docs = $this->order->get_meta( '_alg_wc_pdf_invoicing_data' );
			if ( empty( $data_all_docs ) ) {
				$data_all_docs = array();
			}
			$data_all_docs[ $this->doc_id ] = false;
			$this->order->update_meta_data( '_alg_wc_pdf_invoicing_data', $data_all_docs );
			$this->order->save();
			$this->data = false;

			do_action( 'alg_wc_pdf_invoicing_doc_removed', $this->order_id, $this );
		}

		/**
		 * Is "freeze" on for this document (store the number and the PDF when created)?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_freeze() {
			return ( 'yes' === $this->get_doc_option( 'freeze' ) );
		}

		/**
		 * Folder for stored documents (protected like the temp folder).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string|false Folder with a trailing slash.
		 */
		public static function docs_dir() {
			$tmp = alg_wc_pdf_invoicing_files()->base_dir(); // Makes and protects the top folder.
			if ( ! $tmp ) {
				return false;
			}
			$dir = dirname( $tmp ) . '/docs/';
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}
			if ( ! file_exists( $dir . 'index.php' ) ) {
				file_put_contents( $dir . 'index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
			if ( ! file_exists( $dir . '.htaccess' ) ) {
				file_put_contents( $dir . '.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
			return $dir;
		}

		/**
		 * Stored PDF of this document, if any.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string|false Absolute path.
		 */
		public function get_stored_file() {
			if ( empty( $this->data['file'] ) || ! is_string( $this->data['file'] ) || false !== strpos( $this->data['file'], '..' ) ) {
				return false;
			}
			$dir = self::docs_dir();
			if ( ! $dir ) {
				return false;
			}
			$file = $dir . ltrim( $this->data['file'], '/\\' );
			return ( is_file( $file ) ? $file : false );
		}

		/**
		 * Save this document's data into the order meta.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function save_data() {
			$data_all_docs = $this->order->get_meta( '_alg_wc_pdf_invoicing_data' );
			if ( empty( $data_all_docs ) ) {
				$data_all_docs = array();
			}
			$data_all_docs[ $this->doc_id ] = $this->data;
			$this->order->update_meta_data( '_alg_wc_pdf_invoicing_data', $data_all_docs );
			$this->order->save();
		}

		/**
		 * Make the PDF and store it (frozen documents); replaces an older stored file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function store_file() {
			if ( ! $this->is_created() || ! $this->order ) {
				return false;
			}
			$base = self::docs_dir();
			if ( ! $base ) {
				return false;
			}
			$rel = wp_date( 'Y/m/' ) . wp_generate_password( 20, false ) . '/';
			if ( ! wp_mkdir_p( $base . $rel ) ) {
				return false;
			}
			$name             = alg_wc_pdf_invoicing_files()->file_name( $this->get_number() );
			$this->force_live = true;
			try {
				$this->get_pdf( 'F', $base . $rel, $name );
			} catch ( Exception $e ) {
				alg_wc_pdf_invoicing_files()->log_error( $this, $e->getMessage() );
			}
			$this->force_live = false;
			if ( ! is_file( $base . $rel . $name ) ) {
				@rmdir( $base . $rel ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
				return false;
			}
			$this->delete_stored_file();
			$this->data['file'] = $rel . $name;
			$this->save_data();
			return true;
		}

		/**
		 * Build the document again from the current order and settings, keeping its number.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function regenerate() {
			if ( ! $this->is_created() || ! $this->order ) {
				return false;
			}
			if ( empty( $this->data['number'] ) ) {
				$this->data['number'] = $this->get_number();
			}
			$done = $this->store_file();
			if ( $done && apply_filters( 'alg_wc_pdf_invoicing_add_order_notes', true ) ) {
				$this->order->add_order_note(
					sprintf(
						/* Translators: %1$s: Document title, %2$s: Document number. */
						__( '%1$s #%2$s made again from the current order and settings.', 'pdf-invoicing-for-woocommerce' ),
						$this->get_doc_option( 'admin_title' ),
						$this->get_number()
					)
				);
			}
			do_action( 'alg_wc_pdf_invoicing_doc_regenerated', $this->order_id, $this, $done );
			return $done;
		}

		/**
		 * TCPDF 6.7+ runs a `<tcpdf>` tag only with a signed `data` attribute: turn `<tcpdf method="AddPage" />`
		 * (and an optional JSON `params` list) into that. TCPDF still runs only the methods listed in
		 * "Allowed TCPDF methods", and only when "TCPDF methods in HTML" is on.
		 *
		 * @version 3.0.1
		 * @since   3.0.1
		 *
		 * @param string $html HTML.
		 * @param TCPDF  $pdf  PDF.
		 *
		 * @return string
		 */
		public static function sign_tcpdf_tags( $html, $pdf ) {
			if ( ! defined( 'K_TCPDF_CALLS_IN_HTML' ) || ! K_TCPDF_CALLS_IN_HTML || false === stripos( (string) $html, '<tcpdf' ) || ! is_callable( array( $pdf, 'serializeTCPDFtag' ) ) ) {
				return $html;
			}
			return preg_replace_callback(
				'/<tcpdf\s+method\s*=\s*["\']([A-Za-z0-9_]+)["\'](?:\s+params\s*=\s*["\']([^"\']*)["\'])?\s*\/?>(?:\s*<\/tcpdf>)?/i',
				function ( $m ) use ( $pdf ) {
					$params = array();
					if ( ! empty( $m[2] ) ) {
						$decoded = json_decode( html_entity_decode( $m[2], ENT_QUOTES ), true );
						$params  = ( is_array( $decoded ) ? array_values( $decoded ) : array() );
					}
					return '<tcpdf data="' . esc_attr( $pdf->serializeTCPDFtag( $m[1], $params ) ) . '" />';
				},
				(string) $html
			);
		}

		/**
		 * Delete the stored PDF (and its folder).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function delete_stored_file() {
			$file = $this->get_stored_file();
			if ( $file ) {
				wp_delete_file( $file );
				@rmdir( dirname( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			}
			if ( is_array( $this->data ) ) {
				unset( $this->data['file'] );
			}
		}

		/**
		 * Send or copy the stored PDF the way TCPDF `Output()` would.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $file Stored file.
		 * @param string $dest TCPDF destination.
		 * @param string $path Folder for the file destinations.
		 * @param string $name File name.
		 *
		 * @return string
		 */
		protected function output_stored_file( $file, $dest, $path, $name ) {
			$name = ( '' !== $name ? $name : $this->get_number() . '.pdf' );
			$dest = strtoupper( (string) $dest );
			if ( in_array( $dest, array( 'F', 'FI', 'FD' ), true ) ) {
				copy( $file, $path . $name );
				if ( 'F' === $dest ) {
					return '';
				}
				$dest = substr( $dest, 1 );
			}
			if ( 'S' === $dest || 'E' === $dest ) {
				$content = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				return ( 'E' === $dest ? chunk_split( base64_encode( $content ), 76, "\r\n" ) : $content ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			}
			$disposition = ( 'D' === $dest ? 'attachment' : 'inline' );
			if ( ! headers_sent() ) {
				header( 'Content-Type: application/pdf' );
				header( 'Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1' );
				header( 'Pragma: public' );
				header( 'Expires: Sat, 26 Jul 1997 05:00:00 GMT' );
				header( 'Content-Disposition: ' . $disposition . '; filename="' . str_replace( array( '"', "\r", "\n" ), '', basename( $name ) ) . '"' );
				header( 'Content-Length: ' . filesize( $file ) );
			}
			readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
			return '';
		}

		/**
		 * Get counter.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public function get_counter() {
			return $this->data['id'];
		}

		/**
		 * Get number.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function get_number() {
			// Frozen documents keep the number they were issued with.
			if ( ! empty( $this->data['number'] ) && is_scalar( $this->data['number'] ) ) {
				return (string) $this->data['number'];
			}
			alg_wc_pdf_invoicing()->core->shortcodes->set_prop( 'doc_nr', false );
			$return = $this->get_doc_option( 'number_format', true );
			alg_wc_pdf_invoicing()->core->shortcodes->set_prop( 'doc_nr', true );
			return $return;
		}

		/**
		 * Get formatted date.
		 *
		 * @version 1.5.0
		 * @since   1.0.0
		 *
		 * @param string $format   Date format.
		 * @param int    $add_days Number of days to add to the date. Default 0.
		 *
		 * @return string Formatted date.
		 *
		 * @todo (dev) `$add_days`: Rethink naming.
		 */
		public function get_formatted_date( $format = 'Y-m-d', $add_days = 0 ) {
			return date_i18n( $format, ( $this->data['date'] + $add_days * DAY_IN_SECONDS ) );
		}

		/**
		 * Get author full name.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public function get_author_full_name() {
			$doc_author = $this->data['author'];
			$doc_author = get_userdata( $doc_author );
			return ( $doc_author ? $doc_author->first_name . ' ' . $doc_author->last_name : '' );
		}

		/**
		 * Get document option.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 *
		 * @param string $option_id    Option ID.
		 * @param bool   $do_shortcode Whether to apply shortcodes.
		 *
		 * @return mixed Document option.
		 */
		public function get_doc_option( $option_id, $do_shortcode = false ) {
			if ( array_key_exists( $option_id, $this->overrides ) ) {
				$value = $this->overrides[ $option_id ];
				if ( $do_shortcode ) {
					$value = alg_wc_pdf_invoicing()->core->do_shortcode( $value, $this );
				}
				return apply_filters( 'alg_wc_pdf_invoicing_get_doc_option', $value, $this->doc_id, $option_id );
			}
			return alg_wc_pdf_invoicing()->core->get_doc_option( $this->doc_id, $option_id, $do_shortcode, $this );
		}

		/**
		 * Is the document drawn by a visual template (not the custom HTML)?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_visual() {
			$template = $this->get_doc_option( 'template' );
			return (
				is_string( $template ) &&
				'custom_html' !== $template &&
				class_exists( 'Alg_WC_PDF_Invoicing_Template' ) &&
				Alg_WC_PDF_Invoicing_Template::exists( $template )
			);
		}

		/**
		 * Apply content filters.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 *
		 * @param string $content Content to apply filters to.
		 *
		 * @return string Filtered content.
		 */
		public function apply_content_filters( $content ) {
			$content = (
				'yes' === $this->get_doc_option( 'html_content_force_balance_tags' ) ?
				force_balance_tags( $content ) :
				$content
			);
			$content = (
				'yes' === $this->get_doc_option( 'html_content_wpautop' ) ?
				wpautop( $content ) :
				$content
			);
			return $content;
		}

		/**
		 * Get HTML.
		 *
		 * @version 1.4.0
		 * @since   1.0.0
		 *
		 * @todo (dev) [!] `curl_init()` for `img`: https://github.com/tecnickcom/TCPDF/blob/6.3.2/include/tcpdf_static.php#L1830
		 */
		public function get_html() {
			if ( $this->is_visual() ) {
				return Alg_WC_PDF_Invoicing_Template::get_html( $this );
			}
			return '<meta charset="UTF-8">' .
				'<style>' . $this->get_doc_option( 'html_style', true ) . '</style>' .
				apply_filters(
					'alg_wc_pdf_invoicing_get_html_content',
					$this->apply_content_filters( $this->get_doc_option( 'html_content', true ) ),
					$this
				);
		}

		/**
		 * Get PDF.
		 *
		 * @version 2.5.0
		 * @since   1.0.0
		 *
		 * @param string $dest Destination.
		 * @param string $path Path.
		 *
		 * @return void
		 *
		 * @see https://tcpdf.org/
		 * @see https://tcpdf.org/examples/example_053/ (IncludeJS)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L1855 (Constructor)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L3280 (SetHeaderData)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L2581 (SetMargins)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L4450 (SetFont)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L7581 (Output)
		 *
		 * @todo (feature) [!] "Header height" (`PDF_MARGIN_HEADER`?).
		 * @todo (feature) [!] "Margin: Bottom" (`PDF_MARGIN_BOTTOM`?).
		 * @todo (fix) `<hr>` + RTL.
		 * @todo (dev) `IncludeJS`: `$_GET['alg-wc-pdf-invoicing-print']`?
		 * @todo (dev) `IncludeJS`: `... && 'no' === get_option( 'alg_wc_pdf_invoicing_use_print_js', 'yes' )`?
		 * @todo (feature) More customizable options.
		 * @todo (feature) "Custom size" page format.
		 * @todo (feature) Custom fonts.
		 * @todo (dev) `$pdf->setFontSubsetting( true );` (before `$pdf->SetFont()`).
		 */
		public function get_pdf_file() {
			// Frozen documents: the stored file (its name is the document number).
			if ( ! $this->force_live ) {
				$stored = $this->get_stored_file();
				if ( $stored ) {
					return $stored;
				}
			}
			$dir  = alg_wc_pdf_invoicing_files()->new_temp_dir();
			$name = alg_wc_pdf_invoicing_files()->file_name( $this->get_number() );
			if ( ! $dir ) {
				return false;
			}
			try {
				$this->get_pdf( 'F', $dir, $name );
			} catch ( Exception $e ) {
				alg_wc_pdf_invoicing_files()->log_error( $this, $e->getMessage() );
				return false;
			}
			$file = $dir . $name;
			return ( is_file( $file ) ? $file : false );
		}

		/**
		 * Get PDF.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param string $dest TCPDF destination.
		 * @param string $path Folder (with trailing slash) for the file destinations.
		 * @param string $name File name; the document number plus ".pdf" when empty.
		 */
		public function get_pdf( $dest = 'I', $path = '', $name = '' ) {
			// Frozen documents: send the stored file.
			if ( ! $this->force_live ) {
				$stored = $this->get_stored_file();
				if ( $stored ) {
					return $this->output_stored_file( $stored, $dest, $path, $name );
				}
			}

			// Language to render in (Pro: the order language).
			$current  = ( function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );
			$locale   = apply_filters( 'alg_wc_pdf_invoicing_locale', $current, $this );
			$switched = ( is_string( $locale ) && '' !== $locale && $locale !== $current && function_exists( 'switch_to_locale' ) ? switch_to_locale( $locale ) : false );

			// Visual templates set up the page themselves (no TCPDF header, their own footer and styles).
			$overrides = $this->overrides;
			if ( $this->is_visual() ) {
				$this->overrides = array_merge( $this->overrides, Alg_WC_PDF_Invoicing_Template::option_overrides( $this ) );
			}

			try {
				return $this->render_pdf( $dest, $path, $name );
			} finally {
				$this->overrides = $overrides;
				if ( $switched ) {
					restore_previous_locale();
				}
			}
		}

		/**
		 * Build the PDF with TCPDF.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $dest TCPDF destination.
		 * @param string $path Folder (with trailing slash) for the file destinations.
		 * @param string $name File name; the document number plus ".pdf" when empty.
		 */
		protected function render_pdf( $dest = 'I', $path = '', $name = '' ) {
			// TCPDF class.
			Alg_WC_PDF_Invoicing::load_tcpdf_lib();

			// Child TCPDF class.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-pdf-invoicing-tcpdf.php';

			// Suppress errors.
			$do_suppress_errors = ( 'yes' === get_option( 'alg_wc_pdf_invoicing_suppress_errors', 'yes' ) );
			if ( $do_suppress_errors ) {
				$error_level = error_reporting(); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting
				if ( 0 === $error_level ) {
					$do_suppress_errors = false;
				} else {
					error_reporting( 0 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting
				}
			}

			// Page format.
			$page_format = $this->get_doc_option( 'page_format' );
			if ( 'CUSTOM' === $page_format ) {
				$page_format = array(
					$this->get_doc_option( 'page_format_custom_width' ),
					$this->get_doc_option( 'page_format_custom_height' ),
				);
				if ( in_array( 0, array_map( 'intval', $page_format ), true ) ) {
					$page_format = 'A4';
				}
			}

			// Construct PDF object.
			$pdf = new Alg_WC_PDF_Invoicing_TCPDF(
				$this->get_doc_option( 'page_orientation' ),
				'mm',
				$page_format,
				true,
				'UTF-8',
				false,
				apply_filters( 'alg_wc_pdf_invoicing_tcpdf_pdfa', false, $this )
			);

			alg_wc_pdf_invoicing()->core->pdf = $pdf;
			$pdf->alg_wc_pdf_invoicing_doc    = $this;

			// PDF props.
			$pdf->SetCreator( PDF_CREATOR );
			$pdf->SetAuthor( 'PDF Invoicing for WooCommerce' );
			$pdf->SetTitle( $this->get_number() );
			$pdf->SetHeaderData(
				$this->get_doc_option( 'header_img', true ),
				$this->get_doc_option( 'header_img_width' ),
				$this->get_doc_option( 'header_title', true ),
				$this->get_doc_option( 'header_text', true ),
				alg_wc_pdf_invoicing_hex_to_rgb( $this->get_doc_option( 'header_text_color' ) ),
				alg_wc_pdf_invoicing_hex_to_rgb( $this->get_doc_option( 'header_line_color' ) )
			);
			$pdf->setHeaderFont(
				array(
					$this->get_doc_option( 'header_font_family' ),
					'',
					$this->get_doc_option( 'header_font_size' ),
				)
			);
			$pdf->setFooterFont(
				array(
					$this->get_doc_option( 'footer_font_family' ),
					'',
					$this->get_doc_option( 'footer_font_size' ),
				)
			);
			$pdf->SetDefaultMonospacedFont( PDF_FONT_MONOSPACED );
			$pdf->SetMargins(
				$this->get_doc_option( 'margin_left' ),
				$this->get_doc_option( 'margin_top' ),
				$this->get_doc_option( 'margin_right' )
			);
			$pdf->SetHeaderMargin( PDF_MARGIN_HEADER );
			$pdf->SetFooterMargin( $this->get_doc_option( 'footer_height' ) );
			$pdf->SetAutoPageBreak(
				true,
				PDF_MARGIN_BOTTOM
			);
			$pdf->setImageScale( PDF_IMAGE_SCALE_RATIO );
			$pdf->SetFont(
				$this->get_doc_option( 'font_family' ),
				'',
				$this->get_doc_option( 'font_size' ),
				'',
				true
			);
			$pdf->setRTL( 'yes' === $this->get_doc_option( 'rtl' ) );

			// Content.
			$pdf->AddPage();
			$pdf->writeHTML(
				self::sign_tcpdf_tags( $this->get_html(), $pdf ),
				true,
				false,
				true,
				false,
				''
			);

			// JS print.
			if ( ! empty( $_GET['alg-wc-pdf-invoicing-print'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$pdf->IncludeJS( 'print(true);' );
			}

			// Last step before output (Pro: QR code, e-invoice data).
			do_action( 'alg_wc_pdf_invoicing_pdf_before_output', $pdf, $this );

			// Output.
			$result = $pdf->Output(
				$path . ( '' !== $name ? $name : $this->get_number() . '.pdf' ),
				$dest
			);

			// Suppress errors rollback.
			if ( $do_suppress_errors ) {
				error_reporting( $error_level ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, PluginCheck.CodeAnalysis.PHPErrorReporting.DirectErrorReportingCall, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting
			}

			return $result;
		}
	}

endif;
