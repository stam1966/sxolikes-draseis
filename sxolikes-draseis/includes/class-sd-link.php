<?php
/**
 * Σύνδεση των ενοτήτων του Εντύπου 1Α με τα Σχέδια Δράσης εσωτερικής αξιολόγησης.
 *
 * - Πρόταση σύνδεσης για μία ενότητα, την ώρα που ο/η εκπαιδευτικός συμπληρώνει.
 * - Έλεγχος όλων των ενοτήτων πριν από την υποβολή και κατά τον έλεγχο της Διεύθυνσης.
 *
 * Δουλεύει πάντα με απλή σύγκριση λέξεων (χωρίς κόστος). Όταν η Διεύθυνση έχει
 * ρυθμίσει υπηρεσία AI, η πρόταση γίνεται από το AI, με τα ίδια όρια χρήσης.
 * Τα κείμενα που στέλνονται δεν έχουν ονόματα μαθητών ή εκπαιδευτικών.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SD_Link {

	public static function init() {
		add_action( 'wp_ajax_sd_link_suggest', array( __CLASS__, 'ajax_suggest' ) );
		add_action( 'wp_ajax_sd_link_check', array( __CLASS__, 'ajax_check' ) );
	}

	/* =================== Κείμενα και λέξεις =================== */

	/** Πεζά, χωρίς τόνους, μόνο γράμματα/αριθμοί. */
	public static function norm( $t ) {
		$t = mb_strtolower( (string) $t, 'UTF-8' );
		if ( class_exists( 'Normalizer' ) ) {
			$t = Normalizer::normalize( $t, Normalizer::FORM_D );
			$t = preg_replace( '/\p{Mn}+/u', '', $t );
		}
		$t = strtr( $t, array( 'ς' => 'σ' ) );
		return preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $t );
	}

	/** Θέματα λέξεων (τα πρώτα 5 γράμματα), χωρίς πολύ συχνές λέξεις. */
	private static function stems( $t ) {
		static $stop = array( 'και', 'για', 'των', 'στο', 'στη', 'στην', 'στον', 'στα', 'στις', 'στους', 'απο', 'με', 'σε', 'που', 'της', 'του', 'τον', 'την', 'τα', 'το', 'οι', 'η', 'ο', 'ως', 'μασ', 'σασ', 'τουσ', 'τισ', 'ενα', 'μια', 'ειναι', 'θα', 'να', 'δεν', 'ή', 'κατα', 'μετα', 'πριν', 'μαθητ', 'μαθητεσ', 'μαθητων', 'σχολει', 'ταξη', 'ταξησ', 'δρασ', 'δραση', 'δρασεισ', 'σχεδι', 'εργαστηρι', 'ενοτητα' );
		static $norm_stop = null;
		if ( null === $norm_stop ) {
			$norm_stop = array();
			foreach ( $stop as $w ) {
				$norm_stop[] = trim( self::norm( $w ) );
			}
		}
		$stop = $norm_stop;
		$out  = array();
		foreach ( explode( ' ', self::norm( $t ) ) as $w ) {
			if ( mb_strlen( $w ) < 4 || in_array( $w, $stop, true ) ) {
				continue;
			}
			$s = mb_substr( $w, 0, 5 );
			if ( in_array( $s, $stop, true ) ) {
				continue;
			}
			$out[ $s ] = true;
		}
		return $out;
	}

	/** Το κείμενο μιας ενότητας (τίτλος, στόχοι, δραστηριότητες, θεματική). */
	public static function unit_text( $class, $u ) {
		$t = trim( (string) $u->title ) . '. ' . trim( (string) $u->goals ) . '. ' . trim( (string) $u->activities );
		if ( (int) $u->cycle ) {
			$t .= '. ' . ( SD_Workshops::CYCLES[ (int) $u->cycle ] ?? '' ) . '. ' . SD_Workshops::class_subtheme( $class, (int) $u->cycle );
		}
		return trim( $t, ' .' );
	}

	/** Οι ενέργειες των Σχεδίων Δράσης της χρονιάς: [id => [σχέδιο, στόχος, ενέργεια, ετικέτα]]. */
	public static function candidates( $class ) {
		$out = array();
		foreach ( SD_Plans::year_actions( $class->year_id, $class->grade ) as $row ) {
			list( $p, $g, $a ) = $row;
			$out[ (int) $a->id ] = array( $p, $g, $a, trim( $p->code . ' ' . $p->title ) . ' · ' . wp_html_excerpt( $a->description, 110, '…' ) );
		}
		return $out;
	}

	/* =================== Πρόταση χωρίς AI =================== */

	/** Η πιο κοντινή ενέργεια με απλή σύγκριση λέξεων: [action_id, βαθμός 0–1, κοινές λέξεις]. */
	public static function local( $text, $cands ) {
		$u    = self::stems( $text );
		$best = array( 0, 0.0, array() );
		if ( ! $u ) {
			return $best;
		}
		foreach ( $cands as $id => $c ) {
			list( $p, $g, $a ) = $c;
			$plan   = self::stems( $p->title . ' ' . $p->purpose );
			$action = self::stems( $g->description . ' ' . $a->description );
			$common = array_keys( array_intersect_key( $u, $plan + $action ) );
			// Οι λέξεις του τίτλου και του σκοπού του σχεδίου μετρούν λίγο περισσότερο.
			$score = ( count( array_intersect_key( $u, $plan ) ) * 1.3 + count( array_intersect_key( $u, $action ) ) ) / max( 4, sqrt( count( $u ) * max( 1, count( $plan + $action ) ) ) );
			if ( $score > $best[1] ) {
				$best = array( (int) $id, $score, $common );
			}
		}
		return $best;
	}

	/* =================== Πρόταση με AI =================== */

	/** [action_id, εξήγηση] ή WP_Error. action_id 0 = δεν ταιριάζει κανένα. */
	public static function ai( $class, $text, $cands ) {
		$lines = array();
		$n     = 0;
		$map   = array();
		foreach ( $cands as $id => $c ) {
			list( $p, $g, $a ) = $c;
			$n++;
			$map[ $n ] = (int) $id;
			$lines[]   = $n . '. Σχέδιο «' . $p->title . '» · στόχος: ' . mb_substr( $g->description, 0, 200 ) . ' · ενέργεια: ' . mb_substr( $a->description, 0, 260 );
			if ( $n >= 25 ) {
				break;
			}
		}
		$prompt = 'Σε Δημοτικό Σχολείο, ενότητα Εργαστηρίων Δεξιοτήτων της τάξης ' . ( SD_Data::GRADES[ (int) $class->grade ] ?? '' ) . ":\n" . mb_substr( $text, 0, 1500 )
			. "\n\nΤα Σχέδια Δράσης εσωτερικής αξιολόγησης του σχολείου έχουν αυτές τις ενέργειες:\n" . implode( "\n", $lines )
			. "\n\nΠοια ενέργεια υπηρετεί περισσότερο η ενότητα; Αν καμία δεν ταιριάζει πραγματικά, απάντησε 0."
			. "\nΑπάντησε ΜΟΝΟ με JSON της μορφής {\"n\": αριθμός, \"why\": \"μία σύντομη πρόταση στα ελληνικά\"}.";
		$r = SD_AiField::ask( $prompt, 1500 );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		if ( ! preg_match( '/\{.*\}/su', (string) $r, $m ) ) {
			return new WP_Error( 'sd', 'Το AI δεν έδωσε καθαρή απάντηση.' );
		}
		$j = json_decode( $m[0], true );
		if ( ! is_array( $j ) || ! isset( $j['n'] ) ) {
			return new WP_Error( 'sd', 'Το AI δεν έδωσε καθαρή απάντηση.' );
		}
		$k = (int) $j['n'];
		return array( $map[ $k ] ?? 0, mb_substr( sanitize_text_field( (string) ( $j['why'] ?? '' ) ), 0, 300 ) );
	}

	/**
	 * Πρόταση για ένα κείμενο ενότητας: [action_id, ετικέτα, εξήγηση, πηγή].
	 * Με AI αν είναι ρυθμισμένο (και δεν ξεπεράστηκε το όριο)· αλλιώς τοπικά.
	 */
	public static function suggest( $class, $text, $use_ai = true ) {
		$cands = self::candidates( $class );
		if ( ! $cands ) {
			return array( 0, '', 'Δεν υπάρχουν ακόμη ενέργειες στα Σχέδια Δράσης της χρονιάς.', 'none' );
		}
		if ( '' === trim( $text ) ) {
			return array( 0, '', 'Γράψτε πρώτα τίτλο, στόχους ή δραστηριότητες της ενότητας.', 'none' );
		}
		if ( $use_ai && SD_AiField::api_on() ) {
			$r = self::ai( $class, $text, $cands );
			if ( ! is_wp_error( $r ) ) {
				list( $id, $why ) = $r;
				if ( ! $id ) {
					return array( 0, '', $why ? $why : 'Κατά το AI, η ενότητα δεν υπηρετεί κάποια ενέργεια των Σχεδίων Δράσης.', 'ai' );
				}
				return array( $id, $cands[ $id ][3], $why, 'ai' );
			}
			$fallback = $r->get_error_message();
		}
		list( $id, $score, $common ) = self::local( $text, $cands );
		if ( ! $id || $score < 0.12 ) {
			return array( 0, '', 'Δεν βρέθηκε ενέργεια με κοινά θέματα.' . ( isset( $fallback ) ? ' (AI: ' . $fallback . ')' : '' ), 'local' );
		}
		return array( $id, $cands[ $id ][3], 'Κοινά θέματα: ' . implode( ', ', array_slice( $common, 0, 6 ) ) . '…' . ( isset( $fallback ) ? ' (AI: ' . $fallback . ')' : '' ), 'local' );
	}

	/** Έλεγχος όλων των ενοτήτων του 1Α: [ [ενότητα, κατάσταση, κείμενο] ... ]. Κατάσταση: ok | suggest | none | empty. */
	private static $sources = array();

	public static function check( $class, $use_ai = true ) {
		self::$sources = array();
		$out   = array();
		$cands = self::candidates( $class );
		foreach ( SD_Workshops::units( SD_Workshops::form_of_class( $class->id ) ) as $n => $u ) {
			$text = self::unit_text( $class, $u );
			if ( '' === trim( (string) $u->title . $u->goals . $u->activities ) ) {
				$out[] = array( $n, 'empty', 'Η ενότητα δεν έχει ακόμη περιεχόμενο.' );
				continue;
			}
			$with = array();
			foreach ( SD_Workshops::action_ids( $u ) as $a ) {
				if ( isset( $cands[ $a ] ) ) {
					$with[] = $cands[ $a ][3];
				}
			}
			if ( $with ) {
				$out[] = array( $n, 'ok', 'Συνδέεται με: ' . implode( ' · ', $with ) );
				continue;
			}
			list( $id, $label, $why, $src ) = self::suggest( $class, $text, $use_ai );
			self::$sources[ $src ] = true;
			$out[] = $id ? array( $n, 'suggest', 'Δεν έχει σύνδεση. Πρόταση: ' . $label . ( $why ? ' — ' . $why : '' ) ) : array( $n, 'none', 'Δεν έχει σύνδεση. ' . $why );
		}
		return $out;
	}

	/** Το αποτέλεσμα του ελέγχου σε HTML. */
	public static function check_html( $class, $use_ai = true ) {
		$labels = array(
			'ok'      => array( 'sd-badge-ok', 'Συνδέεται' ),
			'suggest' => array( 'sd-badge-warn', 'Πρόταση' ),
			'none'    => array( '', 'Χωρίς σύνδεση' ),
			'empty'   => array( '', 'Κενή' ),
		);
		$h = '<ul class="sd-link-report">';
		$rows = self::check( $class, $use_ai );
		foreach ( $rows as $row ) {
			list( $n, $st, $txt ) = $row;
			$h .= '<li><strong>' . (int) $n . 'η ενότητα</strong> <span class="sd-badge ' . esc_attr( $labels[ $st ][0] ) . '">' . esc_html( $labels[ $st ][1] ) . '</span><br>' . esc_html( $txt ) . '</li>';
		}
		$how = isset( self::$sources['ai'] ) ? ( isset( self::$sources['local'] ) ? 'Οι προτάσεις έγιναν με AI και, όπου δεν απάντησε, με σύγκριση λέξεων.' : 'Οι προτάσεις έγιναν με AI.' ) : ( isset( self::$sources['local'] ) ? 'Οι προτάσεις έγιναν με σύγκριση λέξεων (χωρίς AI).' : '' );
		$h .= '</ul><p class="sd-help">' . $how . ' Είναι προτάσεις: την απόφαση την παίρνει ο/η εκπαιδευτικός, στο πεδίο «Σύνδεση με Σχέδιο Δράσης» κάθε ενότητας.</p>';
		return $h;
	}

	/** Κουμπί και χώρος αποτελέσματος για τον έλεγχο όλων των ενοτήτων. */
	public static function check_box( $class, $title = 'Έλεγχος σύνδεσης με τα Σχέδια Δράσης' ) {
		echo '<div class="sd-link-check" data-sd-link-check="' . (int) $class->id . '" data-nonce="' . esc_attr( wp_create_nonce( 'sd_link' ) ) . '" data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">';
		echo '<p><button class="sd-button sd-small sd-quiet" type="button">✨ ' . esc_html( $title ) . '</button></p><div class="sd-link-out" aria-live="polite"></div></div>';
	}

	/** Κουμπί πρότασης δίπλα στο πεδίο σύνδεσης μιας ενότητας. */
	public static function suggest_button( $class, $unit_no ) {
		return '<span class="sd-link-suggest" data-sd-link-suggest="' . (int) $class->id . '" data-unit="' . (int) $unit_no . '" data-nonce="' . esc_attr( wp_create_nonce( 'sd_link' ) ) . '" data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"><button class="sd-button sd-small sd-quiet" type="button">✨ Πρόταση σύνδεσης</button> <span class="sd-link-out" aria-live="polite"></span></span>';
	}

	/* =================== AJAX =================== */

	private static function guard() {
		if ( ! check_ajax_referer( 'sd_link', 'nonce', false ) || ! current_user_can( SD_Roles::CAP_ACCESS ) ) {
			wp_send_json_error( array( 'msg' => 'Η ενέργεια δεν επιτρέπεται. Ανανεώστε τη σελίδα.' ), 403 );
		}
		$class = SD_Data::get_class( absint( $_POST['class_id'] ?? 0 ) );
		if ( ! $class || ! SD_Workshops::can_view( $class ) ) {
			wp_send_json_error( array( 'msg' => 'Δεν έχετε πρόσβαση σε αυτό το τμήμα.' ), 403 );
		}
		return $class;
	}

	public static function ajax_suggest() {
		$class = self::guard();
		$n     = absint( $_POST['unit'] ?? 0 );
		$units = SD_Workshops::units( SD_Workshops::form_of_class( $class->id ) );
		$cy    = absint( $_POST['cycle'] ?? 0 );
		if ( ! $n && $cy ) {
			foreach ( $units as $k => $x ) {
				if ( (int) $x->cycle === $cy ) {
					$n = $k;
					break;
				}
			}
		}
		$u = isset( $units[ $n ] ) ? clone $units[ $n ] : null;
		if ( ! $u ) {
			wp_send_json_error( array( 'msg' => 'Η ενότητα δεν βρέθηκε.' ) );
		}
		// Ό,τι γράφει τώρα ο/η εκπαιδευτικός, ακόμη κι αν δεν αποθηκεύτηκε.
		foreach ( array( 'title', 'goals', 'activities' ) as $f ) {
			if ( isset( $_POST[ $f ] ) ) {
				$u->$f = mb_substr( sanitize_textarea_field( wp_unslash( $_POST[ $f ] ) ), 0, 1500 );
			}
		}
		if ( isset( $_POST['cycle'] ) && absint( $_POST['cycle'] ) ) {
			$u->cycle = absint( $_POST['cycle'] );
		}
		list( $id, $label, $why, $src ) = self::suggest( $class, self::unit_text( $class, $u ) );
		wp_send_json_success( array( 'id' => $id, 'label' => $label, 'why' => $why, 'source' => $src ) );
	}

	public static function ajax_check() {
		$class = self::guard();
		wp_send_json_success( array( 'html' => self::check_html( $class ) ) );
	}
}
