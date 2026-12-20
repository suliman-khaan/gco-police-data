<?php
/**
 * "How we research" panel with last updated / next review dates. On force pages only (client round 8), the hub
 * button and force browser sit underneath, in this same card.
 *
 * @var string $title       Title.
 * @var string $text        Body (sanitised HTML).
 * @var string $updated     Last published date, e.g. "12 January 2027", or ''.
 * @var string $next_review Next review text, or ''.
 * @var bool   $show_hub    Whether to show the hub button and force browser (force pages only).
 * @var string $hub_portal  Portal page URL or '' (for the hub button).
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons are fixed markup; sc_az() returns escaped markup.
?>
<section class="gco-pd gco-pd-research<?php echo ! empty( $show_hub ) ? ' gco-pd-research--hub' : ''; ?>">
	<div class="gco-pd-research__row">
		<?php echo GCO_PD_Icons::get( 'info', 'gco-pd-research__icon' ); ?>
		<div class="gco-pd-research__text">
			<h2 class="gco-pd-card__title"><?php echo esc_html( $title ); ?></h2>
			<?php echo $text; ?>
		</div>
		<?php if ( '' !== $updated || '' !== $next_review ) : ?>
			<div class="gco-pd-research__dates">
				<?php echo GCO_PD_Icons::get( 'calendar' ); ?>
				<dl>
					<?php if ( '' !== $updated ) : ?>
						<div><dt>Last updated:</dt> <dd><?php echo esc_html( $updated ); ?></dd></div>
					<?php endif; ?>
					<?php if ( '' !== $next_review ) : ?>
						<div><dt>Next review:</dt> <dd><?php echo esc_html( $next_review ); ?></dd></div>
					<?php endif; ?>
				</dl>
			</div>
		<?php endif; ?>
	</div>
	<?php if ( ! empty( $show_hub ) ) : ?>
		<div class="gco-pd-fhub">
			<?php echo GCO_PD_Shortcodes::sc_az( array( 'title' => '', 'subtitle' => '' ) ); ?>
			<?php if ( '' !== $hub_portal ) : ?>
				<p class="gco-pd-fhub__row">
					<a class="gco-pd-button" href="<?php echo esc_url( $hub_portal ); ?>">Visit the Police Licensing Hub<?php echo GCO_PD_Icons::get( 'arrow-right' ); ?></a>
				</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</section>
<?php
// phpcs:enable
