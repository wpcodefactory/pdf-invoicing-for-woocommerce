<?php
/**
 * PDF Invoicing for WooCommerce - Visual template "Modern".
 *
 * Accent band on top, a tinted details box with the addresses, a filled table header and total.
 * Variables: $d (array from Alg_WC_PDF_Invoicing_Template::data(), every value escaped).
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included inside Alg_WC_PDF_Invoicing_Template::get_html(), so these are local variables.

$alg_tpl  = 'Alg_WC_PDF_Invoicing_Template';
$alg_biz  = $d['business'];
$alg_cols = count( $d['addresses'] ) + 1;
$alg_w    = (int) floor( 100 / max( 2, $alg_cols ) );
?>
<table cellpadding="0" cellspacing="0" style="width:100%;">
	<tr><td width="100%" style="background-color:<?php echo esc_attr( $d['accent'] ); ?>;font-size:4pt;line-height:1.6;">&nbsp;</td></tr>
</table>
<div style="font-size:10pt;">&nbsp;</div>
<table cellpadding="0" cellspacing="0" style="width:100%;">
	<tr>
		<td width="50%" style="text-align:<?php echo esc_attr( $d['start'] ); ?>;">
			<span style="font-size:24pt;font-weight:bold;color:<?php echo esc_attr( $d['accent'] ); ?>;"><?php echo $d['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><br>
			<span style="font-size:11pt;color:#171717;"><?php echo $d['meta'][0][1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		</td>
		<td width="50%" style="text-align:<?php echo esc_attr( $d['end'] ); ?>;">
			<?php if ( '' !== $alg_biz['logo'] ) : ?>
				<?php echo $alg_biz['logo']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><br>
			<?php endif; ?>
			<span style="font-size:10.5pt;font-weight:bold;color:#171717;"><?php echo $alg_biz['name']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><br>
			<span style="font-size:8pt;color:#555555;"><?php
				echo $alg_biz['address']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				if ( $alg_biz['lines'] ) {
					echo ( '' !== $alg_biz['address'] ? '<br>' : '' ) . implode( '<br>', $alg_biz['lines'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			?></span>
		</td>
	</tr>
</table>
<div style="font-size:12pt;">&nbsp;</div>
<table cellpadding="8" cellspacing="0" style="width:100%;background-color:<?php echo esc_attr( $d['tint'] ); ?>;">
	<tr>
		<?php foreach ( $d['addresses'] as $alg_addr ) : ?>
			<td width="<?php echo (int) $alg_w; ?>%" style="text-align:<?php echo esc_attr( $d['start'] ); ?>;font-size:8.5pt;">
				<span style="font-size:7.5pt;font-weight:bold;color:<?php echo esc_attr( $d['accent'] ); ?>;"><?php echo esc_html( $alg_addr[0] ); ?></span><br>
				<?php echo $alg_addr[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</td>
		<?php endforeach; ?>
		<td width="<?php echo (int) ( 100 - $alg_w * ( $alg_cols - 1 ) ); ?>%" style="text-align:<?php echo esc_attr( $d['start'] ); ?>;font-size:8.5pt;">
			<span style="font-size:7.5pt;font-weight:bold;color:<?php echo esc_attr( $d['accent'] ); ?>;"><?php esc_html_e( 'Details', 'pdf-invoicing-for-woocommerce' ); ?></span><br>
			<?php
			$alg_meta = array_slice( $d['meta'], 1 );
			foreach ( $alg_meta as $alg_i => $alg_row ) {
				echo '<span style="color:#6B6B6B;">' . esc_html( $alg_row[0] ) . ':</span> ' . $alg_row[1] . ( $alg_i < count( $alg_meta ) - 1 ? '<br>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</td>
	</tr>
</table>
<div style="font-size:12pt;">&nbsp;</div>
<?php
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_* helpers.
echo $alg_tpl::items_table(
	$d,
	array(
		'head_bg'     => $d['accent'],
		'head_color'  => '#FFFFFF',
		'head_border' => '0.2mm solid ' . $d['accent'],
		'row_border'  => '0.2mm solid ' . $d['line'],
		'zebra'       => $alg_tpl::tint( $d['accent'], 0.95 ),
	)
);
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div style="font-size:8pt;">&nbsp;</div>
<table cellpadding="0" cellspacing="0" style="width:100%;">
	<tr nobr="true">
		<td width="52%" style="text-align:<?php echo esc_attr( $d['start'] ); ?>;font-size:8.5pt;"><?php echo $alg_tpl::notes_html( $d ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
		<td width="48%"><?php echo $alg_tpl::totals_table( $d, array( 'total_bg' => $d['accent'], 'total_color' => '#FFFFFF' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
	</tr>
</table>
<?php echo $alg_tpl::signature_html( $d ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
