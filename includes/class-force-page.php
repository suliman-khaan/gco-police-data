<?php
/**
 * [gco_force_page force="auto" part="all|hero|body"]: the whole force page from one template.
 *
 * Figures come from the snapshot; written content from the force's profile; shared blocks (security
 * inspection, disclaimer, default texts) from the shared defaults. Every section hides itself when it
 * has nothing to show. Templates live in templates/force-page/ and can be overridden from
 * {theme}/gco-police-data/force-page/.
 *
 * Layout follows the site's blog template: a main column that opens with the hero card, and a sidebar with
 * a sticky "FOI at a glance" box and "On this page" links. The migration writes one
 * WPBakery row with [gco_force_page]. Pages migrated before this layout use two rows (part="hero" and
 * part="body"): part="hero" now renders nothing and part="body" renders the whole page, so they keep working.
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GCO_PD_Force_Page
 */
final class GCO_PD_Force_Page {

	/**
	 * Waiting-time rows: metric => label used on the force page.
	 *
	 * @var array<string,string>
	 */
	const WAIT_ROWS = array(
		'sg_grant'  => 'New shotgun certificate grant',
		'fac_grant' => 'New firearm certificate grant',
		'sg_renew'  => 'Shotgun certificate renewal',
		'fac_renew' => 'Firearm certificate renewal',
		'variation' => 'Firearm certificate variation',
	);

	/**
	 * Rounds shown in the bar chart (latest last).
	 */
	const CHART_ROUNDS = 4;

	/**
	 * Short labels for the waiting times in the sidebar box.
	 *
	 * @var array<string,string>
	 */
	const GLANCE_LABELS = array(
		'sg_grant'  => 'Shotgun grant',
		'fac_grant' => 'Firearm grant',
		'sg_renew'  => 'Shotgun renewal',
		'fac_renew' => 'Firearm renewal',
		'variation' => 'Variation',
	);

	/**
	 * Renders the shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function render( array $atts ) {
		$atts  = shortcode_atts(
			array(
				'force' => 'auto',
				'part'  => 'all',
			),
			$atts,
			'gco_force_page'
		);
		$force = GCO_PD_Shortcodes::resolve_force( $atts );
		if ( ! $force ) {
			return GCO_PD_Shortcodes::no_force();
		}

		// The hero card sits inside the main column, so part="hero" (older two-row pages) has nothing to add.
		if ( 'hero' === $atts['part'] ) {
			return '';
		}
		return GCO_PD_Shortcodes::template( 'force-page/body', self::build( $force ) );
	}

	/**
	 * Everything the templates need, section by section (null = section hidden).
	 *
	 * @param array $force Snapshot force.
	 * @return array
	 */
	public static function build( array $force ) {
		$snapshot = GCO_PD_Shortcodes::snapshot();
		$profile  = self::fill_figures( GCO_PD_Profile::get( (int) $force['id'] ), $force );
		$shared   = self::fill_figures( GCO_PD_Profile::shared(), $force );
		$name     = $force['name'];
		$area     = '' !== $profile['area_name'] ? $profile['area_name'] : GCO_PD_Format::short_name( $name );
		// The NPCC national-overview figures no longer have their own card: they sit inside the waiting-times
		// card instead, at the client's request.
		$npcc     = self::overview( $force, $name, $profile );

		$data = array(
			'force'    => $force,
			'name'     => $name,
			'hero'     => self::hero( $force, $profile, $shared ),
			'contact'  => self::contact( $profile ),
			'gp'       => self::gp( $profile, $shared, $name, $area ),
			'area'     => self::area( $force, $profile, $area ),
			'promo'    => self::promo( $shared ),
			'reports'  => self::reports( $profile, $name, $shared ),
			'shared'   => self::shared( $force ),
			'waits'    => self::waits( $force, $snapshot, $profile, $shared, $name, $npcc ),
			'apps'     => self::applications( $force ),
			'inspect'  => self::inspection( $shared, $name, $profile ),
			'faqs'     => self::faqs( $profile, $name ),
			'guides'   => self::guides( $profile, $shared ),
			'review'   => self::review( $force, $profile, $shared, $name ),
		);
		$data['glance'] = self::glance( $force, $data['waits'], $shared );
		$data['nav']    = self::nav( $data );
		return $data;
	}

	/* ------------------------------------------------------------------ Sections */

	/**
	 * Hero: breadcrumb, title, tagline, intro, photo, crest.
	 *
	 * @param array $force   Snapshot force.
	 * @param array $profile Profile.
	 * @param array $shared  Shared defaults.
	 * @return array
	 */
	private static function hero( array $force, array $profile, array $shared ) {
		$image_id = $profile['hero_image'] ? $profile['hero_image'] : $shared['hero_image'];
		$image    = $image_id ? wp_get_attachment_image_url( (int) $image_id, 'full' ) : '';
		if ( ! $image ) {
			$image = self::portal_hero_image();
		}

		$crumbs = array( array( 'Home', home_url( '/' ) ) );
		$portal = GCO_PD_Settings::get_int( 'portal_page_id' );
		if ( $portal && 'publish' === get_post_status( $portal ) ) {
			$crumbs[] = array( get_the_title( $portal ), get_permalink( $portal ) );
		}

		$page_id = (int) ( $force['page_id'] ?? 0 );
		$title   = $page_id ? html_entity_decode( get_the_title( $page_id ), ENT_QUOTES, 'UTF-8' ) : '';
		$crumbs[] = array( '' !== $title ? $title : $force['name'], '' );

		// "Updated" date: the page review date, else the date of the FOI response shown.
		$updated = GCO_PD_Format::date( $profile['reviewed'] );
		if ( '' === $updated ) {
			$updated = GCO_PD_Format::date( $force['foi']['response_date'] ?? '' );
		}
		return array(
			'updated' => $updated,
			'portal'  => ( $portal && 'publish' === get_post_status( $portal ) ) ? get_permalink( $portal ) : '',
			'title'   => '' !== $title ? $title : $force['name'] . ' Firearms Licensing',
			'tagline' => '' !== $profile['tagline'] ? $profile['tagline'] : GCO_PD_Profile::fill( $shared['tagline'], $force['name'] ),
			'intro'   => $profile['intro'],
			'image'   => $image ? $image : '',
			'crest'   => $profile['crest_image'] ? wp_get_attachment_image(
				(int) $profile['crest_image'],
				'medium',
				false,
				array(
					'class'   => 'gco-pd-fhero__crest',
					'alt'     => $force['name'] . ' crest',
					'loading' => 'eager',
				)
			) : '',
			'crumbs'  => $crumbs,
		);
	}

	/**
	 * The photo set on the main police page's hero, so force pages without a photo of their own look like it.
	 *
	 * @return string URL or ''.
	 */
	private static function portal_hero_image() {
		$portal = GCO_PD_Settings::get_int( 'portal_page_id' );
		if ( ! $portal ) {
			return '';
		}
		$content = (string) get_post_field( 'post_content', $portal );
		if ( ! preg_match( '/\[gco_police_hero[^\]]*\bimage="([^"]+)"/', $content, $m ) ) {
			return '';
		}
		if ( ctype_digit( $m[1] ) ) {
			$url = wp_get_attachment_image_url( (int) $m[1], 'full' );
			return $url ? $url : '';
		}
		return esc_url_raw( $m[1] );
	}

	/**
	 * Contact card, or null when there is nothing to show.
	 *
	 * @param array $profile Profile.
	 * @return array|null
	 */
	private static function contact( array $profile ) {
		$address = array_values( array_filter( array_map( 'trim', explode( "\n", $profile['contact_address'] ) ), 'strlen' ) );
		$data    = array(
			'unit'    => $profile['contact_unit'],
			'address' => $address,
			'phone'   => $profile['contact_phone'],
			'tel'     => self::tel( $profile['contact_phone'] ),
			'email'   => $profile['contact_email'],
			'hours'   => $profile['contact_hours'],
			'url'     => $profile['contact_url'],
			'note'    => $profile['contact_note'],
		);
		return array_filter( array( $data['unit'], $address, $data['phone'], $data['email'], $data['url'] ) ) ? $data : null;
	}

	/**
	 * First dialable number in a phone field ("0300 1228657 or call 111" => "03001228657").
	 *
	 * @param string $phone Phone text.
	 * @return string
	 */
	public static function tel( $phone ) {
		if ( preg_match( '/\+?\d[\d\s()-]{5,}\d/', (string) $phone, $m ) ) {
			return preg_replace( '/[^\d+]/', '', $m[0] );
		}
		return '';
	}

	/**
	 * GP medical card: force text (or the shared text), shared checklist, providers, note, link.
	 *
	 * @param array  $profile Profile.
	 * @param array  $shared  Shared defaults.
	 * @param string $name    Force name.
	 * @param string $area    Area name.
	 * @return array|null
	 */
	private static function gp( array $profile, array $shared, $name, $area ) {
		$text   = '' !== $profile['gp_text'] ? $profile['gp_text'] : GCO_PD_Profile::fill( $shared['gp_text'], $name );
		$points = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $shared['gp_points'] ) ), 'strlen' ) );
		if ( '' === $text && ! $points && ! $profile['gp_providers'] ) {
			return null;
		}
		return array(
			'title'     => 'Firearm Medicals in ' . $area,
			'text'      => wpautop( $text ),
			'points'    => $points,
			'providers' => $profile['gp_providers'],
			'note'      => $profile['gp_note'],
			'mailto'    => self::mailto( $name . ' Firearms Licensing Medical Provider Submission' ),
			'url'       => $shared['gp_url'],
		);
	}

	/**
	 * "Firearms Licensing in {area}": description, holders sentence, general applicant information.
	 *
	 * @param array  $force   Snapshot force.
	 * @param array  $profile Profile.
	 * @param string $area    Area name.
	 * @return array|null
	 */
	private static function area( array $force, array $profile, $area ) {
		$points  = array_values( array_filter( array_map( 'trim', explode( "\n", $profile['applicant_points'] ) ), 'strlen' ) );
		if ( '' === $profile['area_text'] && '' === $profile['applicant_text'] && ! $points ) {
			return null;
		}
		return array(
			'title'          => 'Firearms Licensing in ' . $area,
			'text'           => wpautop( $profile['area_text'] ),
			'applicant_text' => wpautop( $profile['applicant_text'] ),
			'points'         => $points,
		);
	}

	/**
	 * The best-selling cabinet card under the contact details. Title, photo, price and link come from the
	 * WooCommerce product, so they stay current; null when the product is not set or not published.
	 *
	 * @param array $shared Shared defaults.
	 * @return array|null
	 */
	private static function promo( array $shared ) {
		$ref = trim( (string) $shared['promo_product'] );
		if ( '' === $ref || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		if ( ctype_digit( $ref ) ) {
			$id = (int) $ref;
		} else {
			$post = get_page_by_path( basename( untrailingslashit( (string) wp_parse_url( $ref, PHP_URL_PATH ) ) ), OBJECT, 'product' );
			$id   = $post ? $post->ID : 0;
		}
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return null;
		}
		$price = '' !== $product->get_price() ? wc_price( wc_get_price_including_tax( $product ) ) : '';
		// A quote is only shown when both the words and the person's name are filled in.
		$quote = trim( (string) $shared['promo_quote'], " \t\n\r\0\x0B\"\u{201C}\u{201D}" );
		if ( '' === trim( (string) $shared['promo_quote_name'] ) ) {
			$quote = '';
		}
		return array(
			'heading' => $shared['promo_heading'],
			'title'   => $product->get_name(),
			'url'     => $product->get_permalink(),
			'image'   => $product->get_image( 'woocommerce_thumbnail' ),
			'price'   => $price,
			'text'    => $shared['promo_text'],
			'points'  => array_values( array_filter( array_map( 'trim', explode( "\n", (string) $shared['promo_points'] ) ), 'strlen' ) ),
			'quote'   => $quote,
			'who'     => $shared['promo_quote_name'],
			'role'    => $shared['promo_quote_role'],
			'photo'   => $shared['promo_quote_photo'] ? wp_get_attachment_image( (int) $shared['promo_quote_photo'], 'thumbnail', false, array( 'alt' => '' ) ) : '',
		);
	}

	/**
	 * The latest value of one figure for a force, for use inside editorial text ([gco_figure]). Takes the force's
	 * latest FOI response and, when that did not include the figure, the newest earlier round that did.
	 *
	 * @param array  $force Snapshot force.
	 * @param string $field sg_holders, fac_holders, total_holders, sg_grant, fac_grant, sg_renew, fac_renew,
	 *                      variation, npcc_holders, rank or completed.
	 * @param string $show  "value", or "date" for the round (NPCC: quarter) the value comes from.
	 * @return string Plain text; "not provided" when the force has never sent it; '' for an unknown field.
	 */
	public static function figure_value( array $force, $field, $show = 'value' ) {
		if ( 'total_holders' === $field ) {
			$sg  = self::latest_metric( $force, 'sg_holders' );
			$fac = self::latest_metric( $force, 'fac_holders' );
			if ( ! $sg || ! $fac ) {
				return 'not provided';
			}
			return 'date' === $show ? GCO_PD_Format::round_label( $sg[1] ) : GCO_PD_Format::number( $sg[0] + $fac[0] );
		}

		if ( in_array( $field, array( 'npcc_holders', 'rank', 'completed' ), true ) ) {
			$npcc = $force['npcc'] ?? array();
			$key  = array( 'npcc_holders' => 'holders', 'rank' => 'rank', 'completed' => 'pct' )[ $field ];
			if ( ! isset( $npcc[ $key ] ) ) {
				return 'not provided';
			}
			if ( 'date' === $show ) {
				return (string) ( $npcc['quarter'] ?? '' );
			}
			if ( 'rank' === $field ) {
				return GCO_PD_Format::ordinal( $npcc[ $key ] );
			}
			return 'completed' === $field ? GCO_PD_Format::percent( $npcc[ $key ] ) : GCO_PD_Format::number( $npcc[ $key ] );
		}

		$holders = in_array( $field, array( 'sg_holders', 'fac_holders' ), true );
		if ( ! $holders && ! isset( self::WAIT_ROWS[ $field ] ) ) {
			return '';
		}
		$found = self::latest_metric( $force, $field );
		if ( ! $found ) {
			return 'not provided';
		}
		if ( 'date' === $show ) {
			return GCO_PD_Format::round_label( $found[1] );
		}
		return $holders ? GCO_PD_Format::number( $found[0] ) : GCO_PD_Format::days( $found[0] );
	}

	/**
	 * A FOI metric from the latest response that has it.
	 *
	 * @param array  $force Snapshot force.
	 * @param string $key   Metric.
	 * @return array|null [value, round].
	 */
	private static function latest_metric( array $force, $key ) {
		$points = array_reverse( $force['trend'] ?? array() );
		if ( ! empty( $force['foi'] ) ) {
			array_unshift( $points, $force['foi'] );
		}
		foreach ( $points as $point ) {
			$value = $point['metrics'][ $key ]['value'] ?? null;
			if ( null !== $value ) {
				return array( $value, $point['round'] );
			}
		}
		return null;
	}

	/**
	 * Replaces [gco_figure field="..."] in every text of a profile with this force's figures. Only this shortcode
	 * is handled, so the force is always the page's own.
	 *
	 * @param array $texts Profile or shared defaults.
	 * @param array $force Snapshot force.
	 * @return array
	 */
	private static function fill_figures( array $texts, array $force ) {
		foreach ( $texts as $key => $text ) {
			if ( ! is_string( $text ) || false === strpos( $text, '[gco_figure' ) ) {
				continue;
			}
			$texts[ $key ] = preg_replace_callback(
				'/' . get_shortcode_regex( array( 'gco_figure' ) ) . '/',
				static function ( $match ) use ( $force ) {
					$atts = (array) shortcode_parse_atts( $match[3] );
					return esc_html( self::figure_value( $force, (string) ( $atts['field'] ?? '' ), (string) ( $atts['show'] ?? 'value' ) ) );
				},
				$text
			);
		}
		return $texts;
	}

	/**
	 * Applicant reports: intro plus quote cards.
	 *
	 * @param array  $profile Profile.
	 * @param string $name    Force name.
	 * @return array|null
	 */
	private static function reports( array $profile, $name, array $shared = array() ) {
		if ( ! $profile['quotes'] && '' === $profile['reports_intro'] ) {
			return null;
		}
		$quotes = array();
		foreach ( $profile['quotes'] as $quote ) {
			if ( '' !== trim( $quote['quote'] ) ) {
				$quote['quote'] = trim( $quote['quote'], " \t\n\r\0\x0B\"\u{201C}\u{201D}" );
				$quotes[]       = $quote;
			}
		}
		return array(
			'subtitle' => sprintf( 'Real experiences from people who have applied to %s for a shotgun or firearm certificate.', $name ),
			'intro'    => $profile['reports_intro'],
			'quotes'   => $quotes,
			'feedback' => self::link_email( GCO_PD_Profile::fill( (string) ( $shared['feedback_text'] ?? '' ), $name ), $name . ' Firearms Licensing Feedback' ),
		);
	}

	/**
	 * A mailto: link to the sales inbox with the subject filled in.
	 *
	 * @param string $subject Subject line.
	 * @return string
	 */
	public static function mailto( $subject ) {
		return 'mailto:sales@guncabinetsonline.co.uk?subject=' . rawurlencode( $subject );
	}

	/**
	 * Turns "by email" in the feedback invitation into a link that opens a new email to the sales inbox.
	 *
	 * @param string $html    Text (limited HTML).
	 * @param string $subject Subject line.
	 * @return string
	 */
	private static function link_email( $html, $subject ) {
		return preg_replace( '/\bby email\b/', 'by <a href="' . esc_url( self::mailto( $subject ) ) . '">email</a>', (string) $html, 1 );
	}

	/**
	 * Current waiting times: table, bar chart of recent rounds and the change box.
	 *
	 * @param array $force    Snapshot force.
	 * @param array $snapshot Snapshot.
	 * @param array|null $npcc The NPCC national-overview figures, shown inside this card (client round 8).
	 * @return array
	 */
	private static function waits( array $force, array $snapshot, array $profile = array(), array $shared = array(), $name = '', $npcc = null ) {
		$foi = $force['foi'] ?? null;
		if ( ! $foi ) {
			return array(
				'empty'    => true,
				'overview' => $npcc,
			);
		}

		$rows = array();
		foreach ( self::WAIT_ROWS as $metric => $label ) {
			$data   = $foi['metrics'][ $metric ] ?? null;
			$rows[] = array(
				'label'  => $label,
				'figure' => GCO_PD_Shortcodes::figure( $data ),
				'change' => $data ? GCO_PD_Format::wait_change( $data['change'], $data['direction'] ) : null,
			);
		}

		// Bars: shotgun grant in the latest rounds this force answered.
		$trend = array_slice( $force['trend'], -self::CHART_ROUNDS );
		$items = array();
		foreach ( $trend as $i => $point ) {
			$label           = GCO_PD_Format::round_label( $point['round'] ) . ( $i === count( $trend ) - 1 ? ' (latest FOI)' : '' );
			$items[ $label ] = $point['metrics']['sg_grant']['value'] ?? null;
		}
		$chart = count( $items ) > 1 ? GCO_PD_SVG_Chart::bars(
			$items,
			array(
				'title'       => $force['name'] . ': reported shotgun grant times',
				'description' => 'Average days to grant a new shotgun certificate in each FOI response.',
				'unit'        => 'days',
				'axis_label'  => 'Processing time (days)',
			)
		) : '';

		// Change box: latest vs previous round.
		$change = null;
		$latest = $foi['metrics']['sg_grant'] ?? null;
		if ( $latest && null !== $latest['change'] && null !== $latest['value'] ) {
			$previous = $latest['value'] - $latest['change'];
			$change   = array(
				'days'      => (int) $latest['change'],
				'pct'       => $previous > 0 ? round( $latest['change'] / $previous * 100 ) : null,
				'direction' => $latest['direction'],
			);
		}

		$pdf = '';
		if ( ! empty( $foi['pdf_id'] ) && GCO_PD_Settings::get( 'show_pdf_public' ) ) {
			$url = wp_get_attachment_url( (int) $foi['pdf_id'] );
			$pdf = $url ? $url : '';
		}

		$history = array();
		if ( count( $force['trend'] ) > 1 ) {
			foreach ( array_reverse( $force['trend'] ) as $point ) {
				$cells = array();
				foreach ( array_keys( self::WAIT_ROWS ) as $metric ) {
					$cells[ $metric ] = GCO_PD_Shortcodes::figure( $point['metrics'][ $metric ] ?? null );
				}
				$history[] = array(
					'round' => GCO_PD_Format::round_label( $point['round'] ),
					'cells' => $cells,
				);
			}
		}

		$share = null;
		if ( '' !== trim( (string) ( $shared['share_title'] ?? '' ) ) || '' !== trim( (string) ( $shared['share_text'] ?? '' ) ) ) {
			$share = array(
				'title'   => GCO_PD_Profile::fill( (string) $shared['share_title'], $name ),
				'text'    => GCO_PD_Profile::fill( (string) $shared['share_text'], $name ),
				'buttons' => self::share_buttons(),
			);
		}

		return array(
			'empty'   => false,
			'text'    => '' !== trim( wp_strip_all_tags( (string) ( $profile['waits_text'] ?? '' ) ) ) ? wpautop( $profile['waits_text'] ) : '',
			'note'    => GCO_PD_Profile::fill( '' !== trim( wp_strip_all_tags( (string) ( $profile['waits_note'] ?? '' ) ) ) ? (string) $profile['waits_note'] : (string) ( $shared['waits_note'] ?? '' ), $name ),
			'share'   => $share,
			'ref'     => $foi['foi_ref'] ?? null,
			'date'    => GCO_PD_Format::date( $foi['response_date'] ?? '' ),
			'round'   => GCO_PD_Format::round_label( $foi['round'] ),
			'stale'   => ! empty( $foi['stale'] ),
			'latest'  => GCO_PD_Format::round_label( $snapshot['latest_round']['label'] ?? '' ),
			'rows'    => $rows,
			'chart'   => $chart,
			'change'  => $change,
			'pdf'     => $pdf,
			'history' => $history,
			'columns' => array_intersect_key( GCO_PD_Format::METRIC_LABELS, self::WAIT_ROWS ),
			'overview' => $npcc,
		);
	}

	/**
	 * "Warwickshire shares a firearms licensing department with West Mercia": the figures are the department's
	 * combined figures, shown for each force and counted once in national totals.
	 *
	 * @param array $force Snapshot force.
	 * @return array|null
	 */
	private static function shared( array $force ) {
		if ( empty( $force['shared']['with'] ) ) {
			return null;
		}
		$names = array_column( $force['shared']['with'], 'name' );
		$last  = array_pop( $names );
		$list  = $names ? implode( ', ', $names ) . ' and ' . $last : $last;
		return array(
			'text' => sprintf(
				'%1$s runs a shared firearms licensing department with %2$s. The figures below are for the shared department and appear on each force\'s page; they are counted once in the national totals.',
				$force['name'],
				$list
			),
		);
	}

	/**
	 * Applications, backlog and service standards from the latest FOI response. Only the parts switched on in
	 * Settings are included; the section is hidden when nothing is left to show.
	 *
	 * @param array $force Snapshot force.
	 * @return array|null
	 */
	private static function applications( array $force ) {
		$extra = $force['foi']['extra'] ?? null;
		if ( ! $extra ) {
			return null;
		}
		$metrics = $extra['metrics'];
		$round   = GCO_PD_Format::round_label( $force['foi']['round'] );

		$figure_row = static function ( $label, $key, $bad = null, $noun = '' ) use ( $metrics ) {
			$metric = $metrics[ $key ] ?? null;
			if ( ! $metric || null === $metric['value'] ) {
				return null;
			}
			return array(
				'label'  => $label,
				'figure' => array(
					'text'   => 'percent' === GCO_PD_Validator::FOI_EXTRA_METRICS[ $key ]['type'] ? rtrim( rtrim( number_format( $metric['value'], 2 ), '0' ), '.' ) . '%' : ( 'days' === GCO_PD_Validator::FOI_EXTRA_METRICS[ $key ]['type'] ? GCO_PD_Format::days( $metric['value'] ) : GCO_PD_Format::number( $metric['value'] ) ),
					'basis'  => 'estimate' === $metric['status'] ? 'Estimate' : '',
					'status' => $metric['status'],
				),
				'change' => GCO_PD_Format::count_change( $metric['change'], $metric['direction'], $bad, $noun ),
			);
		};

		$sections = array();

		if ( GCO_PD_Settings::get( 'show_volumes' ) ) {
			$rows = array_values( array_filter( array( $figure_row( 'Applications received', 'apps_received' ), $figure_row( 'Applications completed', 'apps_completed' ) ) ) );
			if ( $rows ) {
				$sections['volumes'] = array(
					'title'  => 'Application volumes',
					'period' => $extra['period'],
					'rows'   => $rows,
				);
			}
		}

		if ( GCO_PD_Settings::get( 'show_outstanding' ) ) {
			$rows = array_values( array_filter( array( $figure_row( 'Outstanding applications', 'outstanding', 'up', 'applications' ), $figure_row( 'Oldest outstanding application', 'oldest', 'up' ) ) ) );
			if ( $rows ) {
				$sections['outstanding'] = array(
					'title' => 'Outstanding applications',
					'rows'  => $rows,
				);
			}
		}

		if ( GCO_PD_Settings::get( 'show_backlog' ) && ! empty( $extra['backlog'] ) ) {
			$backlog = $extra['backlog'];
			$items   = array();
			foreach ( $backlog['bands'] as $band ) {
				$items[ $band['label'] ] = $band['value'];
			}
			$percent = GCO_PD_Validator::UNIT_PERCENT === $backlog['unit'];
			$rows    = array();
			foreach ( $backlog['bands'] as $band ) {
				$rows[] = array(
					'label' => $band['label'],
					'text'  => null === $band['value'] ? null : ( $percent ? rtrim( rtrim( number_format( $band['value'], 2 ), '0' ), '.' ) . '%' : GCO_PD_Format::number( $band['value'] ) ),
				);
			}
			$sections['backlog'] = array(
				'title'    => 'How long outstanding applications have waited',
				'percent'  => $percent,
				'estimate' => 'estimate' === $backlog['status'],
				'rows'     => $rows,
				'chart'    => GCO_PD_SVG_Chart::bars(
					$items,
					array(
						'title'       => $force['name'] . ': age of outstanding applications',
						'description' => $percent ? 'Share of outstanding applications in each age band, as a percentage.' : 'Number of outstanding applications in each age band.',
						'unit'        => $percent ? '%' : '',
						'axis_label'  => $percent ? 'Percentage of outstanding applications' : 'Outstanding applications',
						'highlight_last' => false,
					)
				),
				'note'     => $percent ? 'This force gave percentages rather than numbers, so they are shown as given.' : '',
			);
		}

		// Figures by application type (received / completed / outstanding), with the change since the previous round.
		if ( GCO_PD_Settings::get( 'show_type_volumes' ) && ! empty( $extra['types'] ) ) {
			$cell  = static function ( $metric, $bad = null ) {
				if ( ! $metric || null === $metric['value'] ) {
					return null;
				}
				return array(
					'text'     => GCO_PD_Format::number( $metric['value'] ),
					'estimate' => 'estimate' === $metric['status'],
					'change'   => GCO_PD_Format::count_change( $metric['change'], $metric['direction'], $bad ),
				);
			};
			$rows = array();
			foreach ( GCO_PD_Validator::APP_TYPES as $type => $label ) {
				$figures = $extra['types'][ $type ] ?? null;
				if ( ! $figures ) {
					continue;
				}
				$row = array(
					'label'       => $label,
					'received'    => $cell( $figures['received'] ),
					'completed'   => $cell( $figures['completed'] ),
					'outstanding' => $cell( $figures['outstanding'], 'up' ),
				);
				if ( $row['received'] || $row['completed'] || $row['outstanding'] ) {
					$rows[] = $row;
				}
			}
			if ( $rows ) {
				$sections['types'] = array(
					'title' => 'Applications by type',
					'note'  => $extra['period'],
					'rows'  => $rows,
				);
			}
		}

		// Service standards: a target and the share completed within it, for grants, renewals and variations.
		if ( GCO_PD_Settings::get( 'show_standards' ) ) {
			$rows = array();
			foreach ( array(
				'grant'     => 'New grants',
				'renew'     => 'Renewals',
				'variation' => 'Variations',
			) as $key => $label ) {
				$days = $metrics[ 'std_' . $key . '_days' ] ?? null;
				$pct  = $metrics[ 'std_' . $key . '_pct' ] ?? null;
				$days_text = ( $days && null !== $days['value'] ) ? GCO_PD_Format::days( $days['value'] ) : null;
				$pct_text  = ( $pct && null !== $pct['value'] ) ? rtrim( rtrim( number_format( $pct['value'], 2 ), '0' ), '.' ) . '%' : null;
				if ( null !== $days_text || null !== $pct_text ) {
					$rows[] = array(
						'label' => $label,
						'days'  => $days_text,
						'pct'   => $pct_text,
					);
				}
			}
			if ( $rows ) {
				$sections['standards'] = array(
					'title' => 'Service standards',
					'rows'  => $rows,
				);
			}
		}

		// How applications can be made: online per category, and whether post is still required.
		if ( GCO_PD_Settings::get( 'show_application_methods' ) && ! empty( $extra['methods'] ) ) {
			$labels = array(
				'online_grant'     => 'Online: new certificates',
				'online_renew'     => 'Online: renewals',
				'online_variation' => 'Online: variations',
				'post_required'    => 'Postal applications still required',
			);
			$rows = array();
			foreach ( $labels as $column => $label ) {
				$value = $extra['methods'][ $column ] ?? null;
				if ( null !== $value ) {
					$rows[] = array(
						'label' => $label,
						'value' => $value,
						'good'  => 'post_required' === $column ? 'no' : 'yes',
					);
				}
			}
			if ( $rows ) {
				$sections['methods'] = array(
					'title' => 'How to apply',
					'rows'  => $rows,
				);
			}
		}

		if ( ! $sections ) {
			return null;
		}
		return array(
			'sections' => $sections,
			'round'    => $round,
			'stale'    => ! empty( $force['foi']['stale'] ),
		);
	}

	/**
	 * Share buttons: the AddToAny plugin's buttons when it is active (the old pages used them), else plain links.
	 * Returns markup that is already escaped.
	 *
	 * @return string
	 */
	private static function share_buttons() {
		if ( shortcode_exists( 'addtoany' ) ) {
			return do_shortcode( '[addtoany]' );
		}
		$url   = rawurlencode( (string) get_permalink() );
		$title = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ) );
		$links = array(
			'WhatsApp' => 'https://wa.me/?text=' . $title . '%20' . $url,
			'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
			'X'        => 'https://twitter.com/intent/tweet?text=' . $title . '&url=' . $url,
			'Email'    => 'mailto:?subject=' . $title . '&body=' . $url,
		);
		$html  = '';
		foreach ( $links as $label => $href ) {
			$html .= '<a class="gco-pd-share__link" href="' . esc_url( $href ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $label ) . '</a>';
		}
		return $html;
	}

	/**
	 * National overview: the written comparison text and the stat cards from the latest NPCC quarter.
	 *
	 * @param array  $force Snapshot force.
	 * @param string $name  Force name.
	 * @return array|null
	 */
	private static function overview( array $force, $name, array $profile = array() ) {
		$npcc = $force['npcc'] ?? null;
		$text = '' !== trim( wp_strip_all_tags( (string) ( $profile['national_text'] ?? '' ) ) ) ? wpautop( $profile['national_text'] ) : '';
		if ( ! $npcc && '' === $text ) {
			return null;
		}
		$data = array(
			'subtitle' => sprintf( 'How %s compares with the national picture for firearms licensing.', $name ),
			'text'     => $text,
			'cards'    => array(),
			'pct'      => null,
			'source'   => '',
		);
		if ( $npcc ) {
			$data['cards']  = array(
				array( 'trophy', $npcc['rank'] ? GCO_PD_Format::ordinal( $npcc['rank'] ) . ' / ' . $npcc['ranked_of'] : null, 'National Performance Ranking (NPCC)' ),
				array( 'users', GCO_PD_Format::number( $npcc['holders'] ), 'Firearm and Shotgun Certificate Holders' ),
				array( 'document', GCO_PD_Format::number( $npcc['received'] ), 'Applications Received (Last 12 Months)' ),
				array( 'check', GCO_PD_Format::number( $npcc['completed'] ), 'Applications Completed (Last 12 Months)' ),
			);
			$data['pct']    = GCO_PD_Format::percent( $npcc['pct'] );
			$data['source'] = 'NPCC Firearms Licensing Performance Report, ' . $npcc['quarter'] . '. Ranking by share of applications completed within 4 months.';
		}
		return $data;
	}

	/**
	 * Shared security inspection block.
	 *
	 * @param array  $shared Shared defaults.
	 * @param string $name   Force name.
	 * @return array|null
	 */
	private static function inspection( array $shared, $name, array $profile = array() ) {
		$text = '' !== trim( wp_strip_all_tags( (string) ( $profile['inspection_text'] ?? '' ) ) ) ? (string) $profile['inspection_text'] : (string) $shared['inspection_text'];
		if ( '' === $shared['inspection_title'] && '' === $text ) {
			return null;
		}
		$products = '';
		if ( '' !== $shared['inspection_products'] && shortcode_exists( 'products' ) ) {
			$products = do_shortcode( '[products columns="4" ids="' . esc_attr( self::four_products( $shared['inspection_products'] ) ) . '"]' );
		}
		return array(
			'title'    => GCO_PD_Profile::fill( $shared['inspection_title'], $name ),
			'text'     => wpautop( GCO_PD_Profile::fill( $text, $name ) ),
			'image'    => $shared['inspection_image'] ? wp_get_attachment_image(
				(int) $shared['inspection_image'],
				'medium_large',
				false,
				array(
					'class'   => 'gco-pd-inspect__img',
					'loading' => 'lazy',
					'alt'     => '',
				)
			) : '',
			'btn_text' => $shared['inspection_btn_text'],
			'btn_url'  => $shared['inspection_btn_url'],
			'products' => $products,
		);
	}

	/**
	 * The chosen products, topped up with best-selling gun cabinets so the row always has four. A chosen ID that is
	 * not a published product is dropped.
	 *
	 * @param string $ids Comma-separated product IDs.
	 * @return string
	 */
	private static function four_products( $ids ) {
		$chosen = array_filter(
			array_map( 'absint', explode( ',', $ids ) ),
			static function ( $id ) {
				return 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id );
			}
		);
		if ( count( $chosen ) < 4 ) {
			$best   = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'posts_per_page' => 4 - count( $chosen ),
					'post__not_in'   => $chosen, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
					'product_cat'    => 'gun-cabinets',
					'meta_key'       => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
					'orderby'        => 'meta_value_num',
					'order'          => 'DESC',
				)
			);
			$chosen = array_merge( $chosen, $best );
		}
		return implode( ',', $chosen );
	}

	/**
	 * FAQ pairs for the shared FAQ template, or null.
	 *
	 * @param array  $profile Profile.
	 * @param string $name    Force name.
	 * @return array|null
	 */
	private static function faqs( array $profile, $name ) {
		$pairs = array();
		foreach ( $profile['faqs'] as $faq ) {
			$answer = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $faq['answer'] ), ENT_QUOTES, 'UTF-8' ) ) );
			if ( '' !== $faq['question'] && '' !== $answer ) {
				$pairs[] = array(
					'question' => $faq['question'],
					'answer'   => $answer,
					'html'     => wpautop( $faq['answer'] ),
				);
			}
		}
		if ( ! $pairs ) {
			return null;
		}
		return array(
			'title'   => 'Frequently Asked Questions – ' . $name,
			'columns' => 2,
			'pairs'   => $pairs,
			'schema'  => true,
		);
	}

	/**
	 * Related guides block (rendered markup).
	 *
	 * @param array $profile Profile.
	 * @param array $shared  Shared defaults.
	 * @return string
	 */
	private static function guides( array $profile, array $shared ) {
		$ids = '' !== $profile['guide_ids'] ? $profile['guide_ids'] : $shared['guide_ids'];
		// The client's page order includes the blog, so an empty saved list falls back to the built-in guides.
		if ( '' === $ids ) {
			$ids = GCO_PD_Profile::shared_defaults()['guide_ids'];
		}
		return GCO_PD_Shortcodes::sc_guides(
			array(
				'ids'       => $ids,
				'title'     => 'Related Guides and Articles',
				'subtitle'  => 'Helpful guides on applications, home inspections and gun cabinet installation.',
				'link_url'  => $shared['guides_url'],
				'link_text' => 'View all firearms licensing guides',
			)
		);
	}

	/**
	 * Sources, disclaimer and review dates.
	 *
	 * @param array  $force   Snapshot force.
	 * @param array  $profile Profile.
	 * @param array  $shared  Shared defaults.
	 * @param string $name    Force name.
	 * @return array|null
	 */
	private static function review( array $force, array $profile, array $shared, $name ) {
		$sources = array();
		if ( ! empty( $force['foi'] ) ) {
			$sources[] = 'Freedom of Information response from ' . $name
				. ( ! empty( $force['foi']['foi_ref'] ) ? ' (' . $force['foi']['foi_ref'] . ')' : '' )
				. ', ' . GCO_PD_Format::round_label( $force['foi']['round'] );
		}
		if ( ! empty( $force['npcc'] ) ) {
			$sources[] = 'NPCC Firearms Licensing Performance Report, ' . $force['npcc']['quarter'];
		}
		$data = array(
			'disclaimer'  => wpautop( GCO_PD_Profile::fill( $shared['disclaimer'], $name ) ),
			'sources'     => $sources,
			'reviewed'    => GCO_PD_Format::date( $profile['reviewed'] ),
			'next_review' => GCO_PD_Format::date( $profile['next_review'] ),
		);
		return ( '' !== trim( wp_strip_all_tags( $data['disclaimer'] ) ) || $sources || $data['reviewed'] || $data['next_review'] ) ? $data : null;
	}

	/**
	 * Sidebar "FOI at a glance": the five waiting times, the shotgun grant change, NPCC rank and holders,
	 * the FOI reference and date, and the two buttons. Null when the force has no FOI or NPCC figures.
	 *
	 * @param array $force  Snapshot force.
	 * @param array $waits  Built waiting-times section.
	 * @param array $shared Shared defaults.
	 * @return array|null
	 */
	private static function glance( array $force, array $waits, array $shared ) {
		$npcc = $force['npcc'] ?? null;
		if ( ! empty( $waits['empty'] ) && ! $npcc ) {
			return null;
		}

		$rows = array();
		if ( empty( $waits['empty'] ) ) {
			$labels = array_values( self::GLANCE_LABELS );
			foreach ( $waits['rows'] as $i => $row ) {
				$rows[] = array(
					'label'  => $labels[ $i ] ?? $row['label'],
					'figure' => $row['figure'],
					'change' => $row['change'] ?? null,
				);
			}
		}

		$stats = array();
		if ( $npcc && ! empty( $npcc['rank'] ) ) {
			$stats[] = array( GCO_PD_Format::ordinal( $npcc['rank'] ) . ' / ' . $npcc['ranked_of'], 'National ranking (NPCC)', 'trophy' );
		}
		if ( $npcc && null !== ( $npcc['pct'] ?? null ) ) {
			$stats[] = array( GCO_PD_Format::percent( $npcc['pct'] ), 'Completed within 4 months', 'check' );
		}
		$sg  = $force['foi']['metrics']['sg_holders']['value'] ?? null;
		$fac = $force['foi']['metrics']['fac_holders']['value'] ?? null;
		if ( null !== $sg && null !== $fac ) {
			$stats[] = array( GCO_PD_Format::number( $sg + $fac ), 'Certificate holders', 'users' );
		} elseif ( $npcc && null !== ( $npcc['holders'] ?? null ) ) {
			$stats[] = array( GCO_PD_Format::number( $npcc['holders'] ), 'Certificate holders', 'users' );
		}

		return array(
			'rows'     => $rows,
			'change'   => empty( $waits['empty'] ) ? $waits['change'] : null,
			'stats'    => $stats,
			'ref'      => empty( $waits['empty'] ) ? $waits['ref'] : null,
			'date'     => empty( $waits['empty'] ) ? ( '' !== $waits['date'] ? $waits['date'] : $waits['round'] ) : '',
			'stale'    => ! empty( $waits['stale'] ),
			'round'    => $waits['round'] ?? '',
			'btn_text' => $shared['inspection_btn_text'],
			'btn_url'  => $shared['inspection_btn_url'],
		);
	}

	/**
	 * "On this page" links: only sections that are on the page, in page order.
	 *
	 * @param array $data Built sections.
	 * @return array[] id, label.
	 */
	private static function nav( array $data ) {
		$nav = array();
		if ( $data['contact'] ) {
			$nav[] = array( 'gco-contact', 'Contact Details' );
		}
		if ( $data['area'] ) {
			$nav[] = array( 'gco-area', 'Firearms Licensing in this Area' );
		}
		$nav[] = array( 'gco-waits', 'Current Waiting Times' );
		if ( $data['apps'] ) {
			$nav[] = array( 'gco-applications', 'Applications and Backlog' );
		}
		if ( $data['reports'] ) {
			$nav[] = array( 'gco-reports', 'Applicant Feedback' );
		}
		if ( $data['gp'] ) {
			$nav[] = array( 'gco-gp', 'Firearm Medicals' );
		}
		if ( $data['faqs'] ) {
			$nav[] = array( 'gco-faqs', 'FAQs' );
		}
		return $nav;
	}
}
