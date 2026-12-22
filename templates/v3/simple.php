<?php
/**
 * PDF Invoicing for WooCommerce - Visual template "Simple".
 *
 * White page, thin lines, the accent colour on the title and the table header line.
 * Variables: $d (array from Alg_WC_PDF_Invoicing_Template::data(), every value escaped).
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included inside Alg_WC_PDF_Invoicing_Template::get_html(), so these are local variables.

$alg_tpl = 'Alg_WC_PDF_Invoicing_Template';
$alg_biz = $d['business'];
?>
<table cellpadding="0" cellspacing="0" style="width:100%;">
	<tr>
		<td width="56%" style="text-align:<?php echo esc_attr( $d['start'] ); ?>;">
			<?php if ( '' !== $alg_biz['logo'] ) : ?>
				<?php echo $alg_biz['logo']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><br><br>
			<?php endif; ?>
			<span style="font-size:12pt;font-weight:bold;color:#171717;"><?php echo $alg_biz['name']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><br>
			<span style="font-size:8.5pt;color:#444444;"><?php
				echo $alg_biz['address']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				if ( $alg_biz['lines'] ) {
					echo ( '' !== $alg_biz['address'] ? '<br>' : '' ) . implode( '<br>', $alg_biz['lines'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			?></span>
		</td>
		<td width="44%" style="text-align:<?php echo esc_attr( $d['end'] ); ?>;">
			<span style="font-size:22pt;font-weight:bold;color:<?php echo esc_attr( $d['accent'] ); ?>;"><?php echo $d['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><br>
			<table cellpadding="2" cellspacing="0" style="width:100%;">
				<?php foreach ( $d['meta'] as $alg_row ) : ?>
					<tr>
						<td width="52%" style="text-align:<?php echo esc_attr( $d['end'] ); ?>;color:#6B6B6B;font-size:8pt;"><?php echo esc_html( $alg_row[0] ); ?></td>
						<td width="48%" style="text-align:<?php echo esc_attr( $d['end'] ); ?>;font-weight:bold;"><?php echo $alg_row[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
		</td>
	</tr>
</table>
<div style="font-size:14pt;">&nbsp;</div>
<?php if ( $d['addresses'] ) : ?>
	<?php $alg_w = (int) floor( 100 / max( 2, count( $d['addresses'] ) ) ); ?>
	<table cellpadding="0" cellspacing="0" style="width:100%;">
		<tr>
			<?php foreach ( $d['addresses'] as $alg_addr ) : ?>
				<td width="<?php echo (int) $alg_w; ?>%" style="text-align:<?php echo esc_attr( $d['start'] ); ?>;">
					<span style="font-size:7.5pt;font-weight:bold;color:<?php echo esc_attr( $d['accent'] ); ?>;"><?php echo esc_html( $alg_addr[0] ); ?></span><br>
					<?php echo $alg_addr[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</td>
			<?php endforeach; ?>
		</tr>
	</table>
	<div style="font-size:14pt;">&nbsp;</div>
<?php endif; ?>
<?php
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_* helpers.
echo $alg_tpl::items_table(
	$d,
	array(
		'head_bg'     => '',
		'head_color'  => '#171717',
		'head_border' => '0.4mm solid ' . $d['accent'],
		'row_border'  => '0.2mm solid ' . $d['line'],
		'zebra'       => '',
	)
);
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div style="font-size:8pt;">&nbsp;</div>
<table cellpadding="0" cellspacing="0" style="width:100%;">
	<tr nobr="true">
		<td width="52%" style="text-align:<?php echo esc_attr( $d['start'] ); ?>;font-size:8.5pt;"><?php echo $alg_tpl::notes_html( $d ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
		<td width="48%"><?php echo $alg_tpl::totals_table( $d, array( 'total_bg' => '', 'total_color' => '#171717' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
	</tr>
</table>
<?php echo $alg_tpl::signature_html( $d ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
