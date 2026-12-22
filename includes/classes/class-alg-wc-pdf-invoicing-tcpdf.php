<?php
/**
 * PDF Invoicing for WooCommerce - TCPDF Class
 *
 * @version 2.5.0
 * @since   1.1.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_PDF_Invoicing
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_TCPDF' ) ) :

	/**
	 * Alg_WC_PDF_Invoicing_TCPDF class.
	 *
	 * @version 2.5.0
	 * @since   1.1.0
	 */
	class Alg_WC_PDF_Invoicing_TCPDF extends TCPDF {

		/**
		 * Alg_WC_PDF_Invoicing_Doc instance associated with this TCPDF object.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @var Alg_WC_PDF_Invoicing_Doc
		 */
		public $alg_wc_pdf_invoicing_doc;

		/**
		 * Relationship of embedded files to the document (`Source` by default; Factur-X needs `Alternative`).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var string
		 */
		public $alg_wc_pdf_invoicing_af_relationship = 'Source';

		/**
		 * Embedded files: same as TCPDF 6.11.4, with the AF relationship taken from the property above.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function _putEmbeddedFiles() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore, WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Overrides the TCPDF method of this name.
			if ( $this->pdfa_mode && 3 !== (int) $this->pdfa_version ) {
				return;
			}
			$relationship = preg_replace( '/[^A-Za-z]/', '', (string) $this->alg_wc_pdf_invoicing_af_relationship );
			reset( $this->embeddedfiles );
			foreach ( $this->embeddedfiles as $filename => $filedata ) {
				$data = false;
				if ( isset( $filedata['file'] ) && ! empty( $filedata['file'] ) ) {
					$data = $this->getCachedFileContents( $filedata['file'] );
				} elseif ( $filedata['content'] && ! empty( $filedata['content'] ) ) {
					$data = $filedata['content'];
				}
				if ( false !== $data ) {
					$rawsize = strlen( $data );
					if ( $rawsize > 0 ) {
						$this->efnames[ $filename ] = $filedata['f'] . ' 0 R';
						$out                        = $this->_getobj( $filedata['f'] ) . "\n";
						$out                       .= '<</Type /Filespec /F ' . $this->_datastring( $filename, $filedata['f'] );
						$out                       .= ' /UF ' . $this->_datastring( $filename, $filedata['f'] );
						$out                       .= ' /AFRelationship /' . ( '' !== $relationship ? $relationship : 'Source' );
						$out                       .= ' /EF <</F ' . $filedata['n'] . ' 0 R>> >>';
						$out                       .= "\n" . 'endobj';
						$this->_out( $out );
						$filter = '';
						if ( $this->compress ) {
							$data    = gzcompress( $data );
							$filter .= ' /Filter /FlateDecode';
						}
						if ( 3 === (int) $this->pdfa_version ) {
							$filter .= ' /Subtype /text#2Fxml';
						}
						$stream = $this->_getrawstream( $data, $filedata['n'] );
						$out    = $this->_getobj( $filedata['n'] ) . "\n";
						$out   .= '<< /Type /EmbeddedFile' . $filter . ' /Length ' . strlen( $stream ) . ' /Params <</Size ' . $rawsize . '>> >>';
						$out   .= ' stream' . "\n" . $stream . "\n" . 'endstream';
						$out   .= "\n" . 'endobj';
						$this->_out( $out );
					}
				}
			}
		}

		/**
		 * Header.
		 *
		 * @version 1.6.0
		 * @since   1.1.0
		 *
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L3415 (Header)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L6855 (Image)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L11377 (SetLineStyle)
		 * @see https://tcpdf.org/examples/example_051/ (Background image)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L6855 (Image)
		 *
		 * @todo (feature) [!] HTML in header.
		 * @todo (feature) 'C' image alignment.
		 * @todo (feature) 'C' text alignment.
		 * @todo (feature) "Line color (in content)": More params, e.g., width?
		 * @todo (feature) Add "Header text width" (in percent)?
		 * @todo (dev) Rethink `0.75` and `0.25`.
		 * @todo (dev) Modify "Header image width": Make it in percent?
		 * @todo (dev) "Line color (in content)": Move elsewhere?
		 * @todo (v2.4.5) "Line color (in content)": Remove?
		 */
		public function Header() {
			// phpcs:disable Squiz.Commenting.InlineComment.InvalidEndChar, WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase, Squiz.Operators.ValidLogicalOperators.NotAllowed, Universal.Operators.StrictComparisons.LooseEqual, Universal.Operators.StrictComparisons.LooseNotEqual, WordPress.PHP.YodaConditions.NotYoda
			if ( 'yes' === $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'enable_header' ) ) {
				$header_img_palign  = $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'header_img_palign' );
				$header_text_palign = $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'header_text_palign' );
				$paligns            = $header_img_palign . $header_text_palign;
				if ( 'LL' === $paligns ) {
					parent::Header();
				} else {
					if ( $this->header_xobjid === false ) {
						// start a new XObject Template
						$this->header_xobjid = $this->startTemplate( $this->w, $this->tMargin );
						$headerfont          = $this->getHeaderFont();
						$headerdata          = $this->getHeaderData();
						$this->y             = $this->header_margin;
						// WPFactory start
						switch ( $paligns ) {
							case 'RL':
							case 'RR':
								$this->x = ( $this->rtl ? $this->original_lMargin + $headerdata['logo_width'] : $this->w - $this->original_rMargin - $headerdata['logo_width'] );
								break;
							case 'LR':
							case 'LL': // never called here
								$this->x = ( $this->rtl ? $this->w - $this->original_rMargin : $this->original_lMargin );
								break;
						}
						// WPFactory end
						if ( ( $headerdata['logo'] ) and ( $headerdata['logo'] != K_BLANK_IMAGE ) ) {
							$imgtype = TCPDF_IMAGES::getImageFileType( K_PATH_IMAGES . $headerdata['logo'] );
							if ( ( $imgtype == 'eps' ) or ( $imgtype == 'ai' ) ) {
								$this->ImageEps( K_PATH_IMAGES . $headerdata['logo'], '', '', $headerdata['logo_width'] );
							} elseif ( $imgtype == 'svg' ) {
								$this->ImageSVG( K_PATH_IMAGES . $headerdata['logo'], '', '', $headerdata['logo_width'] );
							} else {
								$this->Image( K_PATH_IMAGES . $headerdata['logo'], '', '', $headerdata['logo_width'] );
							}
							$imgy = $this->getImageRBY();
						} else {
							$imgy = $this->y;
						}
						$cell_height = $this->getCellHeight( $headerfont[2] / $this->k );
						// set starting margin for text data cell
						// WPFactory start
						switch ( $paligns ) {
							case 'RL':
								$header_x = ( $this->getRTL() ? $this->original_rMargin : $this->original_lMargin );
								$cw       = $this->w - $this->original_lMargin - $this->original_rMargin;
								break;
							case 'LR':
								$header_x = $this->w * 0.75 - ( $this->getRTL() ? $this->original_lMargin : $this->original_rMargin );
								$cw       = $this->w * 0.25;
								break;
							case 'RR':
								$header_x = $this->w * 0.75 - ( $this->getRTL() ? $this->original_lMargin : $this->original_rMargin ) - ( $headerdata['logo_width'] * 1.1 );
								$cw       = $this->w * 0.25;
								break;
							case 'LL': // never called here
								$header_x = ( $this->getRTL() ? $this->original_rMargin : $this->original_lMargin ) + ( $headerdata['logo_width'] * 1.1 );
								$cw       = $this->w - $this->original_lMargin - $this->original_rMargin - ( $headerdata['logo_width'] * 1.1 );
								break;
						}
						// WPFactory end
						$this->SetTextColorArray( $this->header_text_color );
						// header title
						$this->SetFont( $headerfont[0], 'B', $headerfont[2] + 1 );
						$this->SetX( $header_x );
						$this->Cell( $cw, $cell_height, $headerdata['title'], 0, 1, '', 0, '', 0 );
						// header string
						$this->SetFont( $headerfont[0], $headerfont[1], $headerfont[2] );
						$this->SetX( $header_x );
						$this->MultiCell( $cw, $cell_height, $headerdata['string'], 0, '', 0, 1, '', '', true, 0, false, true, 0, 'T', false );
						// print an ending header line
						$this->SetLineStyle(
							array(
								'width' => 0.85 / $this->k,
								'cap'   => 'butt',
								'join'  => 'miter',
								'dash'  => 0,
								'color' => $headerdata['line_color'],
							)
						);
						$this->SetY( ( 2.835 / $this->k ) + max( $imgy, $this->y ) );
						if ( $this->rtl ) {
							$this->SetX( $this->original_rMargin );
						} else {
							$this->SetX( $this->original_lMargin );
						}
						$this->Cell( ( $this->w - $this->original_lMargin - $this->original_rMargin ), 0, '', 'T', 0, 'C' );
						$this->endTemplate();
					}
					// print header template
					$x  = 0;
					$dx = 0;
					if ( ! $this->header_xobj_autoreset and $this->booklet and ( ( $this->page % 2 ) == 0 ) ) {
						// adjust margins for booklet mode
						$dx = ( $this->original_lMargin - $this->original_rMargin );
					}
					if ( $this->rtl ) {
						$x = $this->w + $dx;
					} else {
						$x = 0 + $dx;
					}
					$this->printTemplate( $this->header_xobjid, $x, 0, 0, 0, '', '', false );
					if ( $this->header_xobj_autoreset ) {
						// reset header xobject template at each page
						$this->header_xobjid = false;
					}
				}
			}
			// phpcs:enable Squiz.Commenting.InlineComment.InvalidEndChar, WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase, Squiz.Operators.ValidLogicalOperators.NotAllowed, Universal.Operators.StrictComparisons.LooseEqual, Universal.Operators.StrictComparisons.LooseNotEqual, WordPress.PHP.YodaConditions.NotYoda

			// Line color (in content).
			$this->SetLineStyle(
				array(
					'width' => 0.85 / $this->k,
					'cap'   => 'butt',
					'join'  => 'miter',
					'dash'  => 0,
					'color' => alg_wc_pdf_invoicing_hex_to_rgb( $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'line_color' ) ),
				)
			);

			// Background image.
			$page_background_img = $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'page_background_img', true );
			if ( '' !== $page_background_img ) {
				$break_margin    = $this->getBreakMargin();
				$auto_page_break = $this->AutoPageBreak; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$this->SetAutoPageBreak( false, 0 );
				$this->Image( K_PATH_IMAGES . $page_background_img, 0, 0, $this->w, $this->h, '', '', '', false, 300, '', false, false, 0 );
				$this->SetAutoPageBreak( $auto_page_break, $break_margin );
				$this->setPageMark();
			}
		}

		/**
		 * Footer.
		 *
		 * @version 2.5.0
		 * @since   1.1.0
		 *
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L3492 (Footer)
		 * @see https://github.com/tecnickcom/TCPDF/blob/6.3.2/tcpdf.php#L17157 (writeHTMLCell)
		 *
		 * @todo (fix) [!] "Justify" doesn't work for the `writeHTMLCell()`.
		 */
		public function Footer() {
			// Footer.
			if ( 'yes' === $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'enable_footer' ) ) {
				$footer_text = $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'footer_text', true );
				if ( '' !== (string) $footer_text ) {
					$this->SetTextColorArray( alg_wc_pdf_invoicing_hex_to_rgb( $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'footer_text_color' ) ) );
					$this->setLineStyle(
						array(
							'width' => ( 0.85 / $this->k ),
							'cap'   => 'butt',
							'join'  => 'miter',
							'dash'  => 0,
							'color' => alg_wc_pdf_invoicing_hex_to_rgb(
								$this->alg_wc_pdf_invoicing_doc->get_doc_option(
									'footer_line_color'
								)
							),
						)
					);
					$footer_text = str_replace( array( '%page_num%', '%total_pages%' ), array( $this->getAliasNumPage(), $this->getAliasNbPages() ), $footer_text );
					$footer_text = $this->alg_wc_pdf_invoicing_doc->apply_content_filters( $footer_text );
					$style       = '<style>' . $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'html_style', true ) . '</style>';
					$this->writeHTMLCell( 0, 0, '', $this->y, $style . $footer_text, 'T', 0, false, true, $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'footer_text_align' ) );
				}
			}

			// Foreground image.
			$page_foreground_img = $this->alg_wc_pdf_invoicing_doc->get_doc_option( 'page_foreground_img', true );
			if ( '' !== $page_foreground_img ) {
				$break_margin    = $this->getBreakMargin();
				$auto_page_break = $this->AutoPageBreak; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$this->SetAutoPageBreak( false, 0 );
				$this->Image( K_PATH_IMAGES . $page_foreground_img, 0, 0, $this->w, $this->h, '', '', '', false, 300, '', false, false, 0 );
				$this->SetAutoPageBreak( $auto_page_break, $break_margin );
				$this->setPageMark();
			}
		}
	}

endif;
