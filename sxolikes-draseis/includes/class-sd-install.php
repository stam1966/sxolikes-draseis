<?php
/**
 * Εγκατάσταση, αναβάθμιση βάσης, απενεργοποίηση.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SD_Install {

	const OPT_DB   = 'sd_db_version';
	const OPT_PAGE = 'sd_app_page_id';

	public static function activate() {
		self::create_tables();
		SD_Roles::install();
		self::ensure_page();
		self::ensure_year();
		// Κλειστός ιστότοπος: να μη τον ευρετηριάζουν μηχανές αναζήτησης.
		update_option( 'blog_public', '0' );
		update_option( 'users_can_register', '0' );
	}

	public static function deactivate() {
		// Τίποτα δεν διαγράφεται. Τα δεδομένα μένουν για επανενεργοποίηση.
		wp_clear_scheduled_hook( 'sd_daily_notify' ); // σταματούν οι καθημερινές υπενθυμίσεις
	}

	/** Το πρώτο σχολείο της εφαρμογής: κρατά τα δικά του έτοιμα (ΣΔ1–ΣΔ3, κάρτα τόπου, θέση στον χάρτη). */
	const OPT_ORIGIN = 'sd_origin';

	public static function maybe_upgrade() {
		$old = get_option( self::OPT_DB );
		if ( $old !== SD_DB_VERSION ) {
			if ( $old && version_compare( (string) $old, '15', '<' ) ) {
				// Εγκατάσταση πριν από τη 0.41: είναι το αρχικό σχολείο. Τα στοιχεία του γράφονται ρητά,
				// ώστε οι νέες, ουδέτερες προεπιλογές να μην αλλάξουν τίποτα σε αυτό.
				update_option( self::OPT_ORIGIN, '1' );
				if ( false === get_option( 'sd_school_name' ) ) {
					update_option( 'sd_school_name', '22ο Δημοτικό Σχολείο Λαμίας – Ροδίτσας' );
				}
				if ( false === get_option( 'sd_school_area' ) ) {
					update_option( 'sd_school_area', 'Λαμία, συνοικία Ροδίτσα' );
				}
			}
			self::create_tables();
			SD_Roles::install();
		}
	}

	public static function is_origin() {
		return '1' === (string) get_option( self::OPT_ORIGIN, '' );
	}

	private static function create_tables() {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		foreach ( SD_Data::schema() as $sql ) {
			dbDelta( $sql );
		}
		update_option( self::OPT_DB, SD_DB_VERSION );
	}

	/**
	 * Η σελίδα της εφαρμογής, που γίνεται και αρχική σελίδα του ιστότοπου.
	 */
	private static function ensure_page() {
		$page_id = (int) get_option( self::OPT_PAGE );
		if ( $page_id && get_post( $page_id ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Σχολικές Δράσεις',
				'post_content' => '[sxolikes_draseis]',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( self::OPT_PAGE, $page_id );
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $page_id );
		}
	}

	/**
	 * Αν δεν υπάρχει κανένα σχολικό έτος, δημιουργεί το τρέχον.
	 */
	private static function ensure_year() {
		if ( SD_Data::active_year() ) {
			return;
		}
		$y = (int) current_time( 'Y' );
		$m = (int) current_time( 'n' );
		SD_Data::add_year( $m >= 9 ? $y : $y - 1 );
	}

	public static function app_url( $args = array() ) {
		$page_id = (int) get_option( self::OPT_PAGE );
		$url     = $page_id ? get_permalink( $page_id ) : home_url( '/' );
		return $args ? add_query_arg( $args, $url ) : $url;
	}
}
