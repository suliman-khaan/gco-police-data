<?php
/**
 * Forces one consistent SEO title tag on every force page, regardless of what Yoast's own per-page
 * meta box has stored for it. Force pages created by GCO_PD_Setup::create() never set a Yoast title,
 * so each one falls back to whatever an editor typed in, or to Yoast's site-wide default template -
 * either way, titles drift apart over time (the suffix present on some pages, missing on others). This
 * filter re-derives the title fresh on every request from the force's own name, so the format can never
 * go out of step again: fixing it once here fixes it for all 43 force pages, past and future, without
 * editing a single page.
 *
 * @package GCO_Police_Data
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GCO_PD_SEO
 */
final class GCO_PD_SEO {

	/**
	 * Registers the title filter.
	 */
	public static function init() {
		add_filter( 'wpseo_title', array( __CLASS__, 'force_page_title' ) );
		add_filter( 'wpseo_metadesc', array( __CLASS__, 'force_page_metadesc' ) );
	}

	/**
	 * Replaces Yoast's computed title with a fixed format when the current page is linked to a force.
	 *
	 * @param string $title Yoast's computed title.
	 * @return string
	 */
	public static function force_page_title( $title ) {
		if ( ! is_page() ) {
			return $title;
		}
		$page_id = (int) get_queried_object_id();
		if ( ! $page_id ) {
			return $title;
		}
		$force = GCO_PD_Repository::get_force_by_page( $page_id );
		if ( ! $force ) {
			return $title;
		}
		return self::title_for( $force->name, get_bloginfo( 'name' ) );
	}

	/**
	 * The title every force page should have, built from the force's own name. Pure (no WordPress calls),
	 * so it is covered by the unit tests.
	 *
	 * @param string $name      Force name, e.g. "Durham Constabulary".
	 * @param string $site_name Site name (get_bloginfo( 'name' )).
	 * @return string
	 */
	public static function title_for( $name, $site_name ) {
		return GCO_PD_Format::short_name( $name ) . ' Police Firearms Licensing & Waiting Times | ' . $site_name;
	}

	/**
	 * Replaces Yoast's computed meta description with a fixed format when the current page is linked to a force.
	 *
	 * @param string $metadesc Yoast's computed meta description.
	 * @return string
	 */
	public static function force_page_metadesc( $metadesc ) {
		if ( ! is_page() ) {
			return $metadesc;
		}
		$page_id = (int) get_queried_object_id();
		if ( ! $page_id ) {
			return $metadesc;
		}
		$force = GCO_PD_Repository::get_force_by_page( $page_id );
		if ( ! $force ) {
			return $metadesc;
		}
		return self::metadesc_for( $force->name );
	}

	/**
	 * The meta description every force page should have, built from the force's own name. Pure (no
	 * WordPress calls), so it is covered by the unit tests.
	 *
	 * @param string $name Force name, e.g. "Durham Constabulary".
	 * @return string
	 */
	public static function metadesc_for( $name ) {
		return 'Discover ' . GCO_PD_Format::short_name( $name )
			. ' firearms licensing waiting times, shotgun and firearm certificate application and renewal times, independent FOI research and performance data.';
	}
}
