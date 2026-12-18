<?php
/**
 * Force page in the same layout as the main police page: a full-width hero band, a row of key figures
 * ("FOI at a glance"), a jump bar, then the contact details beside the area text, then full-width section
 * cards in the client's order, ending with guides and sources. Each section is its own template and is skipped when
 * it has nothing to show.
 *
 * @var string     $name     Force name.
 * @var array      $hero     Hero.
 * @var array      $nav      "On this page" links: [id, label].
 * @var array|null $glance   FOI at a glance.
 * @var array|null $contact  Contact card.
 * @var array|null $gp       GP medical card.
 * @var array|null $area     Area card.
 * @var array|null $promo    Best-selling cabinet card.
 * @var array|null $reports  Applicant reports.
 * @var array      $waits    Waiting times.
 * @var array|null $apps     Applications, backlog, standards.
 * @var array|null $shared   Shared department notice.
 * @var array|null $overview National overview.
 * @var array|null $inspect  Security inspection.
 * @var array|null $faqs     FAQs.
 * @var string     $guides   Related guides markup.
 * @var array|null $review   Sources, disclaimer, review dates.
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;

$gco_pd_part = static function ( $name, $vars ) {
	return $vars ? GCO_PD_Shortcodes::template( 'force-page/' . $name, (array) $vars ) : '';
};
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered templates.
?>
<div class="gco-pd gco-pd-fpage">
	<?php echo $gco_pd_part( 'hero', $hero ); ?>
	<?php echo $gco_pd_part( 'glance', $glance ? array_merge( $glance, array( 'name' => $name, 'heading' => (string) ( $hero['title'] ?? '' ) ) ) : null ); ?>

	<?php if ( count( $nav ) > 1 ) : ?>
		<nav class="gco-pd-fjump" aria-label="On this page" data-gco-fnav>
			<span class="gco-pd-fjump__label">On this page</span>
			<?php foreach ( $nav as $item ) : ?>
				<a href="#<?php echo esc_attr( $item[0] ); ?>"><?php echo esc_html( $item[1] ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php if ( $area && $contact ) : ?>
		<?php // Contact details, with the best-selling cabinet under them, sit beside the area text. A phone shows contact, area, then the cabinet. ?>
		<div class="gco-pd-fpair gco-pd-fpair--top">
			<?php echo $gco_pd_part( 'contact', $contact ); ?>
			<?php echo $gco_pd_part( 'area', $area ); ?>
			<?php echo $gco_pd_part( 'promo', $promo ); ?>
		</div>
	<?php else : ?>
		<?php echo $gco_pd_part( 'contact', $contact ); ?>
		<?php echo $gco_pd_part( 'area', $area ); ?>
		<?php echo $gco_pd_part( 'promo', $promo ); ?>
	<?php endif; ?>
	<?php echo $gco_pd_part( 'waits', array_merge( $waits, array( 'name' => $name, 'shared' => $shared ) ) ); ?>
	<?php echo $gco_pd_part( 'applications', $apps ? array_merge( $apps, array( 'name' => $name, 'shared' => $shared ) ) : null ); ?>
	<?php echo GCO_PD_Shortcodes::sc_research( array() ); ?>
	<?php echo $gco_pd_part( 'reports', $reports ); ?>
	<?php echo $gco_pd_part( 'overview', $overview ); ?>
	<?php echo $overview ? $gco_pd_part( 'hub', array( 'portal' => (string) ( $hero['portal'] ?? '' ) ) ) : ''; ?>
	<?php echo $gco_pd_part( 'gp', $gp ); ?>
	<?php if ( $faqs ) : ?>
		<div id="gco-faqs" class="gco-pd-anchor gco-pd-ffaqs"><?php echo GCO_PD_Shortcodes::template( 'portal-faqs', $faqs ); ?></div>
	<?php endif; ?>
	<?php echo $gco_pd_part( 'inspection', $inspect ); ?>
	<?php echo $guides; ?>
	<?php echo $gco_pd_part( 'review', $review ); ?>
</div>
<?php
// phpcs:enable
