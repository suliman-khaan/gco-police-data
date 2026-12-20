<?php
/**
 * Force page: the NPCC national-overview figures, shown inside the Current Waiting Times card rather than their
 * own card (client round 8). The written comparison text is no longer shown.
 *
 * @var string  $subtitle Subtitle.
 * @var array[] $cards    [icon, value|null, label].
 * @var string  $pct      % completed within 4 months.
 * @var string  $source   Source line.
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons are fixed markup.
?>
<div class="gco-pd-fnpcc">
	<h3 class="gco-pd-fsub"><?php echo GCO_PD_Icons::get( 'trophy' ); ?> National Firearms Licensing Overview</h3>
	<?php if ( '' !== $subtitle ) : ?>
		<p class="gco-pd-note gco-pd-fnpcc__sub"><?php echo esc_html( $subtitle ); ?></p>
	<?php endif; ?>
	<?php if ( $cards ) : ?>
	<div class="gco-pd-stats gco-pd-stats--plain">
		<?php foreach ( $cards as $card ) : ?>
			<div class="gco-pd-stat">
				<span class="gco-pd-stat__icon"><?php echo GCO_PD_Icons::get( $card[0] ); ?></span>
				<div class="gco-pd-stat__text">
					<?php if ( null !== $card[1] ) : ?>
						<strong class="gco-pd-stat__value"><?php echo esc_html( $card[1] ); ?></strong>
					<?php else : ?>
						<span class="gco-pd-stat__value gco-pd-na">Not ranked</span>
					<?php endif; ?>
					<span class="gco-pd-stat__label"><?php echo esc_html( $card[2] ); ?></span>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<?php if ( '' !== $source ) : ?>
	<p class="gco-pd-note gco-pd-fsource"><?php echo esc_html( $source . ( $pct ? ' This force completed ' . $pct . ' within 4 months.' : '' ) ); ?></p>
	<?php endif; ?>
</div>
<?php
// phpcs:enable
