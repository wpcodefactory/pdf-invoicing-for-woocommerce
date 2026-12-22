<?php
/**
 * PDF Invoicing for WooCommerce - Files.
 *
 * Temporary PDFs for email attachments and bulk downloads: written into a protected folder under uploads, one
 * random sub folder per file (so the attachment keeps the document number as its name), deleted at the end of the
 * request and by a daily sweep.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_Files' ) ) :

	class Alg_WC_PDF_Invoicing_Files {

		/**
		 * Folders made in this request.
		 *
		 * @var array
		 */
		protected $made = array();

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			add_action( 'shutdown', array( $this, 'cleanup_request' ), PHP_INT_MAX );
			add_action( 'alg_wc_pdf_invoicing_sweep', array( $this, 'sweep' ) );
			add_action( 'init', array( $this, 'schedule_sweep' ) );
		}

		/**
		 * Base folder (protected).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string|false Folder with a trailing slash.
		 */
		public function base_dir() {
			$uploads = wp_upload_dir( null, false );
			if ( ! empty( $uploads['error'] ) ) {
				return false;
			}
			$dir = trailingslashit( $uploads['basedir'] ) . 'alg-wc-pdf-invoicing/tmp/';
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}
			$top = dirname( $dir ) . '/';
			foreach ( array( $top, $dir ) as $folder ) {
				if ( ! file_exists( $folder . 'index.php' ) ) {
					file_put_contents( $folder . 'index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				}
				if ( ! file_exists( $folder . '.htaccess' ) ) {
					file_put_contents( $folder . '.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				}
			}
			return $dir;
		}

		/**
		 * New random folder for one file.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string|false Folder with a trailing slash.
		 */
		public function new_temp_dir() {
			$base = $this->base_dir();
			if ( ! $base ) {
				return false;
			}
			$dir = $base . wp_generate_password( 20, false ) . '/';
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}
			$this->made[] = $dir;
			return $dir;
		}

		/**
		 * File name from a document number: keeps the number, drops characters a file name cannot hold.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $number Document number.
		 *
		 * @return string
		 */
		public function file_name( $number ) {
			$name = trim( str_replace( array( '/', '\\', ':', '*', '?', '"', '<', '>', '|', "\0" ), '-', wp_strip_all_tags( (string) $number ) ) );
			$name = trim( $name, '. ' );
			return ( '' !== $name ? $name : 'document' ) . '.pdf';
		}

		/**
		 * Delete the folders made in this request (after emails went out).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function cleanup_request() {
			foreach ( $this->made as $dir ) {
				$this->remove_dir( $dir );
			}
			$this->made = array();
		}

		/**
		 * Daily: delete anything older than one hour (left by a request that stopped early).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function sweep() {
			$base = $this->base_dir();
			if ( ! $base ) {
				return;
			}
			foreach ( (array) glob( $base . '*', GLOB_ONLYDIR ) as $dir ) {
				if ( $dir && filemtime( $dir ) < time() - HOUR_IN_SECONDS ) {
					$this->remove_dir( trailingslashit( $dir ) );
				}
			}
		}

		/**
		 * Schedule the sweep.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function schedule_sweep() {
			if ( ! wp_next_scheduled( 'alg_wc_pdf_invoicing_sweep' ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'alg_wc_pdf_invoicing_sweep' );
			}
		}

		/**
		 * Remove one of our temp folders.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $dir Folder with a trailing slash.
		 */
		protected function remove_dir( $dir ) {
			$base = $this->base_dir();
			if ( ! $base || 0 !== strpos( wp_normalize_path( $dir ), wp_normalize_path( $base ) ) ) {
				return;
			}
			foreach ( (array) glob( $dir . '*' ) as $file ) {
				if ( $file && is_file( $file ) ) {
					wp_delete_file( $file );
				}
			}
			@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}

		/**
		 * A document could not be made: tell the store owner in the order notes (once per document and hour).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param Alg_WC_PDF_Invoicing_Doc $doc     Document.
		 * @param string                   $message Error text from the PDF library.
		 */
		public function log_error( $doc, $message ) {
			if ( empty( $doc->order ) ) {
				return;
			}
			$key = 'alg_wc_pdf_inv_err_' . $doc->order_id . '_' . $doc->doc_id;
			if ( get_transient( $key ) ) {
				return;
			}
			set_transient( $key, 1, HOUR_IN_SECONDS );
			$doc->order->add_order_note(
				sprintf(
					/* Translators: 1: Document title, 2: Error message. */
					__( '%1$s could not be made: %2$s', 'pdf-invoicing-for-woocommerce' ),
					alg_wc_pdf_invoicing()->core->get_doc_option( $doc->doc_id, 'admin_title' ),
					wp_strip_all_tags( $message )
				)
			);
		}
	}

endif;

/**
 * Files helper.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @return Alg_WC_PDF_Invoicing_Files
 */
function alg_wc_pdf_invoicing_files() {
	static $files = null;
	if ( null === $files ) {
		$files = new Alg_WC_PDF_Invoicing_Files();
	}
	return $files;
}
