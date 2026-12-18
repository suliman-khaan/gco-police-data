<?php
/**
 * Force page: GP medical assessments card.
 *
 * @var string   $title     Title.
 * @var string   $text      Text (HTML, sanitised on save).
 * @var string[] $points    Checklist.
 * @var array[]  $providers name, phone, website.
 * @var string   $note      Note.
 * @var string   $mailto    mailto: link for "get in touch" (provider submissions).
 * @var string   $url       "More about medical requirements" link.
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- icons are fixed markup; text is wp_kses()'d on save.
?>
<section class="gco-pd-card gco-pd-fcard gco-pd-anchor" id="gco-gp">
	<header class="gco-pd-card__head">
		<?php echo GCO_PD_Icons::get( 'medical', 'gco-pd-card__icon' ); ?>
		<div class="gco-pd-card__titles"><h2 class="gco-pd-card__title"><?php echo esc_html( $title ); ?></h2></div>
	</header>
	<div class="gco-pd-prose"><?php echo wp_kses_post( $text ); ?></div>
	<?php if ( $points ) : ?>
		<ul class="gco-pd-ticks">
			<?php foreach ( $points as $point ) : ?>
				<li><?php echo GCO_PD_Icons::get( 'check-solid' ); ?><span><?php echo esc_html( $point ); ?></span></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( $providers ) : ?>
		<h3 class="gco-pd-fsub">Medical providers in this area</h3>
		<?php // Each provider opens like a dropdown, so one can later link to a popup or its own page. ?>
		<div class="gco-pd-providers">
			<?php foreach ( $providers as $provider ) : ?>
				<?php $gco_pd_has_more = '' !== $provider['phone'] || '' !== $provider['website']; ?>
				<?php if ( $gco_pd_has_more ) : ?>
					<details class="gco-pd-provider">
						<summary>
							<span class="gco-pd-provider__head">
								<strong><?php echo esc_html( $provider['name'] ); ?></strong>
								<?php if ( '' !== $provider['website'] ) : ?>
									<?php // The address as plain text (not a link, not bold) so it is visible before the row is opened. ?>
									<span class="gco-pd-provider__url"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $provider['website'] ) ) ); ?></span>
								<?php endif; ?>
							</span>
							<?php echo GCO_PD_Icons::get( 'chevron', 'gco-pd-faq__chevron' ); ?>
						</summary>
						<div class="gco-pd-provider__body">
							<?php if ( '' !== $provider['phone'] ) : ?>
								<span>Tel: <?php echo esc_html( $provider['phone'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $provider['website'] ) : ?>
								<a href="<?php echo esc_url( $provider['website'] ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $provider['website'] ) ) ); ?></a>
							<?php endif; ?>
						</div>
					</details>
				<?php else : ?>
					<div class="gco-pd-provider gco-pd-provider--plain"><strong><?php echo esc_html( $provider['name'] ); ?></strong></div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if ( '' !== $note ) : ?>
		<?php
		// "get in touch" opens a new email to the sales inbox, subject filled in.
		$gco_pd_note = nl2br( esc_html( $note ) );
		if ( ! empty( $mailto ) ) {
			$gco_pd_note = preg_replace( '/get in touch/i', '<a href="' . esc_url( $mailto ) . '">$0</a>', $gco_pd_note, 1 );
		}
		?>
		<p class="gco-pd-fnote gco-pd-fgpnote"><?php echo wp_kses_post( $gco_pd_note ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $url ) : ?>
		<p class="gco-pd-fbtnrow"><a class="gco-pd-outline" href="<?php echo esc_url( $url ); ?>">More about medical requirements<?php echo GCO_PD_Icons::get( 'arrow-right' ); ?></a></p>
	<?php endif; ?>
</section>
<?php
// phpcs:enable
