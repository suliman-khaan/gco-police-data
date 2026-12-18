<?php
/**
 * Force page: under the national overview, a button back to the Police Licensing Hub and the same A-Z force
 * browser as the main police page, for anyone who wants another force.
 *
 * @var string $portal Portal page URL or ''.
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons are fixed markup; the browser is built and escaped by GCO_PD_Shortcodes.
?>
<div class="gco-pd-fhub">
	<?php if ( '' !== $portal ) : ?>
		<p class="gco-pd-fhub__row">
			<a class="gco-pd-button" href="<?php echo esc_url( $portal ); ?>">Visit the Police Licensing Hub<?php echo GCO_PD_Icons::get( 'arrow-right' ); ?></a>
			<span>or select another force below</span>
		</p>
	<?php endif; ?>
	<?php echo GCO_PD_Shortcodes::sc_az( array() ); ?>
</div>
<?php
// phpcs:enable
