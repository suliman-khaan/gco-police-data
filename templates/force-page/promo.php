<?php
/**
 * Force page: best-selling cabinet card (under the contact details).
 *
 * @var string   $heading Card heading.
 * @var string   $title   Product name.
 * @var string   $url     Product link.
 * @var string   $image   Product <img> markup.
 * @var string   $price   Price markup including VAT, or ''.
 * @var string   $text    Short description.
 * @var string[] $points  Checklist.
 * @var string   $quote   Expert quote, or ''.
 * @var string   $who     Quoted person.
 * @var string   $role    Their role.
 * @var string   $photo   Their photo <img> markup, or ''.
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons are fixed markup; image and price come from WooCommerce.
?>
<section class="gco-pd-card gco-pd-fcard gco-pd-promo">
	<?php if ( '' !== $heading ) : ?>
		<h2 class="gco-pd-card__title"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>
	<div class="gco-pd-promo__row">
		<a class="gco-pd-promo__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo $image; ?></a>
		<div class="gco-pd-promo__body">
			<h3 class="gco-pd-promo__name"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h3>
			<?php if ( '' !== $text ) : ?>
				<p class="gco-pd-promo__text"><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( $points ) : ?>
		<ul class="gco-pd-ticks">
			<?php foreach ( $points as $point ) : ?>
				<li><?php echo GCO_PD_Icons::get( 'check-solid' ); ?><span><?php echo esc_html( $point ); ?></span></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( '' !== $quote ) : ?>
		<figure class="gco-pd-promo__quote">
			<?php echo $photo; ?>
			<div>
				<blockquote>&ldquo;<?php echo esc_html( $quote ); ?>&rdquo;</blockquote>
				<figcaption><strong><?php echo esc_html( $who ); ?></strong><?php echo '' !== $role ? '<span>' . esc_html( $role ) . '</span>' : ''; ?></figcaption>
			</div>
		</figure>
	<?php endif; ?>
	<div class="gco-pd-promo__foot">
		<?php if ( '' !== $price ) : ?>
			<p class="gco-pd-promo__price"><strong><?php echo $price; ?></strong> <span>(inc. VAT)</span></p>
		<?php endif; ?>
		<a class="gco-pd-button" href="<?php echo esc_url( $url ); ?>">View Product<?php echo GCO_PD_Icons::get( 'arrow-right' ); ?></a>
	</div>
</section>
<?php
// phpcs:enable
