<?php
/**
 * PDF Invoicing for WooCommerce - UI helpers for the 3.x screens (house design).
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 *
 * @package WPFactory\WC_PDF_Invoicing
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PDF_Invoicing_UI' ) ) :

	/**
	 * Alg_WC_PDF_Invoicing_UI class: small HTML builders. Every method returns escaped HTML.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_PDF_Invoicing_UI {

		/**
		 * Pro page.
		 */
		const PRO_URL = 'https://wpfactory.com/item/pdf-invoicing-for-woocommerce/';

		/**
		 * Attributes for Pro-only fields: `disabled` in free, nothing in Pro.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function pro_attrs() {
			$attrs = apply_filters( 'alg_wc_pdf_invoicing_settings', array( 'disabled' => 'disabled' ) );
			return is_array( $attrs ) ? $attrs : array();
		}

		/**
		 * Free edition (Pro fields locked)?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public static function is_locked() {
			return ! empty( self::pro_attrs() );
		}

		/**
		 * Attributes as HTML.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $attrs Attributes.
		 *
		 * @return string
		 */
		public static function attrs( $attrs ) {
			$html = '';
			foreach ( (array) $attrs as $k => $v ) {
				if ( false === $v || null === $v ) {
					continue;
				}
				$html .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
			}
			return $html;
		}

		/**
		 * "You will need PDF Invoices Pro." note.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public static function pro_note( $what = '' ) {
			if ( ! self::is_locked() ) {
				return '';
			}
			$text = ( '' !== $what ?
				/* translators: 1: what needs Pro, for example "Credit note and Proforma", 2: Pro plugin name with a link. */
				sprintf( esc_html__( '%1$s need %2$s.', 'pdf-invoicing-for-woocommerce' ), esc_html( $what ), '%s' ) :
				/* translators: %s: Pro plugin name with a link. */
				esc_html__( 'You will need %s.', 'pdf-invoicing-for-woocommerce' ) );
			return '<span class="wpf-pdi-pro-note">' . sprintf(
				$text,
				'<a target="_blank" rel="noopener" href="' . esc_url( self::PRO_URL ) . '">' . esc_html__( 'PDF Invoices Pro', 'pdf-invoicing-for-woocommerce' ) . '</a>'
			) . '</span>';
		}

		/**
		 * Card start.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $title Title.
		 * @param array  $args  id, class, head (extra head HTML, escaped), lead.
		 *
		 * @return string
		 */
		public static function card_open( $title, $args = array() ) {
			$args = wp_parse_args(
				$args,
				array(
					'id'    => '',
					'class' => '',
					'head'  => '',
					'lead'  => '',
				)
			);
			$html  = '<section class="wpf-pdi-card ' . esc_attr( $args['class'] ) . '"' . ( $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : '' ) . '>';
			$html .= '<div class="wpf-pdi-card-head"><h2>' . esc_html( $title ) . '</h2>' . $args['head'] . '</div>';
			$html .= '<div class="wpf-pdi-card-body">';
			if ( $args['lead'] ) {
				$html .= '<p class="wpf-pdi-mute wpf-pdi-lead">' . esc_html( $args['lead'] ) . '</p>';
			}
			return $html;
		}

		/**
		 * Card end.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $foot Foot HTML (escaped by caller).
		 *
		 * @return string
		 */
		public static function card_close( $foot = '' ) {
			return '</div>' . ( $foot ? '<div class="wpf-pdi-card-foot">' . $foot . '</div>' : '' ) . '</section>';
		}

		/**
		 * Settings row: title and help left, control right.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $title   Title.
		 * @param string $help    Help (HTML allowed, kses).
		 * @param string $control Control HTML (escaped by caller).
		 * @param string $for     Input id for the label.
		 * @param string $class   Extra row class.
		 * @param string $note    Extra HTML under the help (escaped by caller).
		 *
		 * @return string
		 */
		public static function row( $title, $help, $control, $for = '', $class = '', $note = '' ) {
			$label = $for ? '<label for="' . esc_attr( $for ) . '">' . esc_html( $title ) . '</label>' : '<span class="wpf-pdi-title">' . esc_html( $title ) . '</span>';
			return '<div class="wpf-pdi-row ' . esc_attr( $class ) . '"><div class="wpf-pdi-label">' . $label .
				( '' !== $help ? '<span>' . wp_kses_post( $help ) . '</span>' : '' ) . $note .
				'</div><div class="wpf-pdi-control">' . $control . '</div></div>';
		}

		/**
		 * Wide row: title and help on top, control below (long text, editors, lists).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $title   Title.
		 * @param string $help    Help (kses).
		 * @param string $control Control HTML (escaped by caller).
		 * @param string $for     Input id.
		 * @param string $class   Extra class.
		 * @param string $note    Extra note HTML (escaped by caller).
		 *
		 * @return string
		 */
		public static function wide_row( $title, $help, $control, $for = '', $class = '', $note = '' ) {
			return self::row( $title, $help, $control, $for, 'wide ' . $class, $note );
		}

		/**
		 * Switch (real checkbox). A hidden "no" goes first so "off" is posted too.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name  Name.
		 * @param bool   $on    On.
		 * @param string $label Accessible label.
		 * @param array  $attrs Extra input attributes.
		 * @param string $id    Id.
		 *
		 * @return string
		 */
		public static function switch_control( $name, $on, $label, $attrs = array(), $id = '' ) {
			$disabled = isset( $attrs['disabled'] );
			$html     = '';
			if ( $name && ! $disabled ) {
				$html .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="no">';
			}
			$html .= '<label class="wpf-pdi-switch">';
			$html .= '<input type="checkbox"' . ( $name ? ' name="' . esc_attr( $name ) . '"' : '' ) . ' value="yes"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . checked( $on, true, false ) . ' aria-label="' . esc_attr( $label ) . '"' . self::attrs( $attrs ) . '>';
			$html .= '<span class="track"></span><span class="state">' . esc_html( $on ? __( 'On', 'pdf-invoicing-for-woocommerce' ) : __( 'Off', 'pdf-invoicing-for-woocommerce' ) ) . '</span></label>';
			return $html;
		}

		/**
		 * Select.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name     Name.
		 * @param array  $options  value => label.
		 * @param mixed  $current  Current.
		 * @param string $label    Accessible label.
		 * @param array  $attrs    Extra attributes.
		 * @param array  $locked   Option values shown but disabled (Pro).
		 *
		 * @return string
		 */
		public static function select( $name, $options, $current, $label, $attrs = array(), $locked = array() ) {
			$html = '<select' . ( $name ? ' name="' . esc_attr( $name ) . '"' : '' ) . ' aria-label="' . esc_attr( $label ) . '"' . self::attrs( $attrs ) . '>';
			foreach ( $options as $v => $text ) {
				$html .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $current, (string) $v, false ) . ( in_array( (string) $v, array_map( 'strval', $locked ), true ) ? ' disabled' : '' ) . '>' . esc_html( $text ) . '</option>';
			}
			return $html . '</select>';
		}

		/**
		 * Checkbox list (multi choice) drawn as small switches.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name     Name (without []).
		 * @param array  $options  value => label.
		 * @param array  $selected Selected values.
		 * @param array  $attrs    Extra attributes.
		 *
		 * @return string
		 */
		public static function checks( $name, $options, $selected, $attrs = array() ) {
			$selected = array_map( 'strval', (array) $selected );
			$html     = '<div class="wpf-pdi-checks">';
			foreach ( $options as $v => $text ) {
				$html .= '<label class="wpf-pdi-check"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $v ) . '"' . checked( in_array( (string) $v, $selected, true ), true, false ) . self::attrs( $attrs ) . '><span>' . esc_html( $text ) . '</span></label>';
			}
			// Values we do not show (custom hooks, other plugins' emails) are kept as they are.
			foreach ( array_diff( $selected, array_map( 'strval', array_keys( $options ) ) ) as $v ) {
				if ( '' !== $v ) {
					$html .= '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $v ) . '">';
				}
			}
			return $html . '</div>';
		}

		/**
		 * Chip (status only).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $text Text.
		 * @param string $type ok, warn, bad or empty.
		 *
		 * @return string
		 */
		public static function chip( $text, $type = '' ) {
			return '<span class="wpf-pdi-chip ' . esc_attr( $type ) . '">' . esc_html( $text ) . '</span>';
		}

		/**
		 * Text input.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name  Name.
		 * @param string $value Value.
		 * @param array  $attrs Attributes (id, type, placeholder, class...).
		 *
		 * @return string
		 */
		public static function input( $name, $value, $attrs = array() ) {
			$attrs = array_merge( array( 'type' => 'text' ), $attrs );
			return '<input name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . self::attrs( $attrs ) . '>';
		}

		/**
		 * Textarea.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name  Name.
		 * @param string $value Value.
		 * @param array  $attrs Attributes.
		 *
		 * @return string
		 */
		public static function textarea( $name, $value, $attrs = array() ) {
			return '<textarea name="' . esc_attr( $name ) . '"' . self::attrs( $attrs ) . '>' . esc_textarea( (string) $value ) . '</textarea>';
		}

		/**
		 * Same value? Used to keep stored values untouched when the merchant changed nothing:
		 * line endings, outer spaces, number types and the order of list values do not count.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed $a A.
		 * @param mixed $b B.
		 *
		 * @return bool
		 */
		public static function same( $a, $b ) {
			if ( is_array( $a ) || is_array( $b ) ) {
				$a = (array) $a;
				$b = (array) $b;
				if ( self::is_list( $a ) && self::is_list( $b ) ) {
					$a = array_values( array_filter( array_map( array( __CLASS__, 'norm' ), $a ), 'strlen' ) );
					$b = array_values( array_filter( array_map( array( __CLASS__, 'norm' ), $b ), 'strlen' ) );
					sort( $a );
					sort( $b );
					return $a === $b;
				}
				if ( count( $a ) !== count( $b ) ) {
					return false;
				}
				foreach ( $a as $k => $v ) {
					if ( ! array_key_exists( $k, $b ) || ! self::same( $v, $b[ $k ] ) ) {
						return false;
					}
				}
				return true;
			}
			return self::norm( $a ) === self::norm( $b );
		}

		/**
		 * Is a list (0..n keys)?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $a Array.
		 *
		 * @return bool
		 */
		protected static function is_list( $a ) {
			return array() === $a || array_keys( $a ) === range( 0, count( $a ) - 1 );
		}

		/**
		 * Normalized scalar.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed $v Value.
		 *
		 * @return string
		 */
		public static function norm( $v ) {
			if ( is_bool( $v ) ) {
				$v = $v ? 'yes' : 'no';
			}
			if ( is_array( $v ) || is_object( $v ) ) {
				return wp_json_encode( $v );
			}
			$v = trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $v ) );
			// Colour pickers send lower case hex: #1F4B7A and #1f4b7a are the same colour.
			return preg_match( '/^#[0-9a-f]{3,8}$/i', $v ) ? strtolower( $v ) : $v;
		}
	}

endif;
