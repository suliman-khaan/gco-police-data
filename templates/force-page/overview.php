<?php
/**
 * Force page: national firearms licensing overview (NPCC).
 *
 * @var string  $subtitle Subtitle.
 * @var string  $text     Written comparison (limited HTML) or ''.
 * @var array[] $cards    [icon, value|null, label].
 * @var string  $pct      % completed within 4 months.
 * @var string  $source   Source line.
 * @var string  $portal   Portal page URL or '' (hub button and force browser, in the same card).
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons are fixed markup.
?>
<section class="gco-pd-card gco-pd-fcard gco-pd-anchor" id="gco-overview">
	<header class="gco-pd-card__head">
		<?php echo GCO_PD_Icons::get( 'trophy', 'gco-pd-card__icon' ); ?>
		<div class="gco-pd-card__titles">
			<h2 class="gco-pd-card__title">National Firearms Licensing Overview</h2>
			<p class="gco-pd-card__sub"><?php echo esc_html( $subtitle ); ?></p>
		</div>
	</header>
	<?php if ( '' !== $text ) : ?>
		<div class="gco-pd-prose gco-pd-fnational"><?php echo wp_kses_post( $text ); ?></div>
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
	<?php // The hub button and force browser sit in this same card, not a separate one, at the client's request. ?>
	<div class="gco-pd-fhub">
		<?php if ( '' !== $portal ) : ?>
			<p class="gco-pd-fhub__row">
				<a class="gco-pd-button" href="<?php echo esc_url( $portal ); ?>">Visit the Police Licensing Hub<?php echo GCO_PD_Icons::get( 'arrow-right' ); ?></a>
				<span>or select another force below</span>
			</p>
		<?php endif; ?>
		<h3 class="gco-pd-fsub"><?php echo GCO_PD_Icons::get( 'shield' ); ?> Browse All Police Forces (England &amp; Wales)</h3>
		<p class="gco-pd-note gco-pd-fhub__sub">Find your local force for detailed licensing information, waiting times and application guidance.</p>
		<?php echo GCO_PD_Shortcodes::sc_az( array( 'title' => '', 'subtitle' => '' ) ); ?>
	</div>
</section>
<?php
// phpcs:enable
