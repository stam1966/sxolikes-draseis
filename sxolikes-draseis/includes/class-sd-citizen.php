<?php
/**
 * Έντυπο 2 – Σχεδιασμός Δράσης Ενεργού Πολίτη.
 *
 * Πηγές: εγκ. 128360/ΓΔ4/28-09-2026 (παρ. 1.6–1.9 ώρες και μαθήματα, 1.7 Τοπική
 * Ιστορία/Γεωγραφία, 2.1 πεδίο, 5.2 πέντε στάδια, 5.6 το θέμα το διαμορφώνουν
 * οι μαθητές, Παράρτημα: πρότυπο), ΦΕΚ Β΄ 6048/2024 (17 θεματικά πεδία).
 *
 * Ροή όπως στο 1Α: Πρόχειρο → Υποβλήθηκε → (Επιστράφηκε) → Ελέγχθηκε.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SD_Citizen {

	const HOURS = 10;

	const SDGS = array(
		1  => 'Μηδενική Φτώχεια',
		2  => 'Μηδενική Πείνα',
		3  => 'Καλή Υγεία και Ευημερία',
		4  => 'Ποιοτική Εκπαίδευση',
		5  => 'Ισότητα των Φύλων',
		6  => 'Καθαρό Νερό και Αποχέτευση',
		7  => 'Φτηνή και Καθαρή Ενέργεια',
		8  => 'Αξιοπρεπής Εργασία και Οικονομική Ανάπτυξη',
		9  => 'Βιομηχανία, Καινοτομία και Υποδομές',
		10 => 'Λιγότερες Ανισότητες',
		11 => 'Βιώσιμες Πόλεις και Κοινότητες',
		12 => 'Υπεύθυνη Κατανάλωση και Παραγωγή',
		13 => 'Δράση για το Κλίμα',
		14 => 'Ζωή στο Νερό',
		15 => 'Ζωή στη Στεριά',
		16 => 'Ειρήνη, Δικαιοσύνη, Κοινωνική Ισότητα και Ισχυροί Θεσμοί',
		17 => 'Συνεργασία για τους Στόχους',
	);

	const KINDS = array(
		'istoria'   => 'Δράση Τοπικής Ιστορίας',
		'geografia' => 'Δράση Τοπικής Γεωγραφίας',
		'alli'      => 'Άλλη Δράση Ενεργού Πολίτη',
	);

	/** Τα 6 ζητήματα ενεργού πολιτειότητας του Προτύπου Ανάπτυξης Δράσεων. */
	const ZITIMATA = array(
		'allileggyi' => 'Κοινωνική αλληλεγγύη – υποστήριξη ευπαθών ομάδων',
		'synyparxi'  => 'Συνύπαρξη στην κοινότητα',
		'diktyosi'   => 'Δικτύωση μέσα από συμμετοχικές δράσεις και πρωτοβουλίες παροχής βοήθειας σε δύσκολες καταστάσεις',
		'poiotita'   => 'Προαγωγή ποιότητας ζωής του γενικού πληθυσμού (υγεία, εκπαίδευση, δικαιώματα)',
		'perivallon' => 'Προστασία και ανάδειξη του φυσικού και πολιτιστικού περιβάλλοντος',
		'filozoia'   => 'Φιλοζωία',
	);

	private static $programs = null;

	/** Έτοιμα προγράμματα (ΚΕΠΕΑ και προτάσεις ΔΠΕ) από το data/programmata.json. */
	public static function programs() {
		if ( null === self::$programs ) {
			$raw            = file_get_contents( SD_DIR . 'data/programmata.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$j              = $raw ? json_decode( $raw, true ) : array();
			self::$programs = array();
			foreach ( $j['kepea'] ?? array() as $p ) {
				$tags = array();
				if ( ! empty( $p['istoria'] ) ) {
					$tags[] = 'Τοπ. Ιστορία';
				}
				if ( ! empty( $p['geografia'] ) ) {
					$tags[] = 'Τοπ. Γεωγραφία';
				}
				$p['label']                    = 'ΚΕΠΕΑ: ' . $p['title'] . ( $tags ? ' (' . implode( ', ', $tags ) . ')' : '' );
				$p['group']                    = 'kepea';
				self::$programs[ $p['id'] ] = $p;
			}
			foreach ( $j['dpe'] ?? array() as $p ) {
				$p['label']                    = 'ΔΠΕ Φθιώτιδας – ' . $p['title'];
				$p['group']                    = 'dpe';
				self::$programs[ $p['id'] ] = $p;
			}
		}
		return self::$programs;
	}

	/** Αριθμημένοι ΣΒΑ, όπως στο myschool: «3 Καλή Υγεία και Ευημερία, 4 Ποιοτική Εκπαίδευση». */
	public static function sdg_text( $csv ) {
		$out = array();
		foreach ( '' === (string) $csv ? array() : explode( ',', $csv ) as $k ) {
			if ( isset( self::SDGS[ (int) $k ] ) ) {
				$out[ (int) $k ] = (int) $k . ' ' . self::SDGS[ (int) $k ];
			}
		}
		ksort( $out );
		return implode( ', ', $out );
	}

	/** Περίοδος υλοποίησης: το πεδίο, αλλιώς από το «Πότε» των φάσεων. */
	public static function period_text( $dep ) {
		if ( '' !== trim( (string) $dep->period ) ) {
			return $dep->period;
		}
		$w = array();
		foreach ( $dep->stage_arr as $s ) {
			if ( '' !== trim( (string) ( $s['when'] ?? '' ) ) ) {
				$w[] = trim( $s['when'] );
			}
		}
		return implode( ' · ', array_unique( $w ) );
	}

	const SUBJECTS = array(
		'ergastiria' => 'Εργαστήρια Δεξιοτήτων',
		'mep'        => 'Μελέτη Περιβάλλοντος',
		'istoria'    => 'Ιστορία',
		'kpa'        => 'Κοινωνική και Πολιτική Αγωγή',
		'fysika'     => 'Φυσικά',
		'geografia'  => 'Γεωγραφία',
		'allo'       => 'Άλλο μάθημα / πλαίσιο (με αιτιολόγηση)',
	);

	/** Μαθήματα της εγκυκλίου ανά τάξη (παρ. 1.9.1–1.9.3). */
	const GRADE_SUBJECTS = array(
		1 => array( 'ergastiria', 'mep' ),
		2 => array( 'ergastiria', 'mep' ),
		3 => array( 'ergastiria', 'mep', 'istoria' ),
		4 => array( 'ergastiria', 'mep', 'istoria' ),
		5 => array( 'ergastiria', 'kpa', 'fysika', 'geografia', 'istoria' ),
		6 => array( 'ergastiria', 'kpa', 'fysika', 'geografia', 'istoria' ),
	);

	const STAGES = array(
		'dierevnisi'   => '1. Διερεύνηση (επιλογή θέματος με τους μαθητές)',
		'proetoimasia' => '2. Προετοιμασία / Σχεδιασμός (βήματα, επαφές με φορείς)',
		'ylopoiisi'    => '3. Υλοποίηση στο πεδίο',
		'diaxysi'      => '4. Επικοινωνία – Διάχυση',
		'anastoxasmos' => '5. Αναστοχασμός',
	);

	const PLACES = array(
		'avli'       => 'Αυλή ή άλλοι χώροι του σχολείου',
		'perpatima'  => 'Προορισμοί σε απόσταση περπατήματος',
		'metakinisi' => 'Προορισμοί με μετακίνηση (συγκοινωνιακό μέσο)',
		'psifiakos'  => 'Ψηφιακός χώρος',
	);

	const AUDIENCE = array(
		'sxoliki'   => 'Σχολική κοινότητα',
		'koinotita' => 'Κοινότητα – γειτονιά',
		'xora'      => 'Χώρα / διεθνής χώρος',
		'psifiakos' => 'Ψηφιακός κόσμος',
	);

	const DIFFUSION = array(
		'ekdilosi'   => 'Σχολική εκδήλωση',
		'istoselida' => 'Ιστοσελίδα σχολείου',
		'afisa'      => 'Αφίσα / έκθεση',
		'video'      => 'Βίντεο / ψηφιακό υλικό',
	);

	const EVIDENCE = array(
		'eportfolio'  => 'e-portfolio τμήματος',
		'fakelos'     => 'Φάκελος εργασιών',
		'fotografies' => 'Φωτογραφίες χωρίς πρόσωπα μαθητών',
	);

	/** Ηλικιακή ομάδα του ΠΣ (παρ. 1.3): Α΄–Γ΄ με το Νηπιαγωγείο, Δ΄–ΣΤ΄ μαζί. */
	public static function age_group( $grade ) {
		return (int) $grade <= 3 ? 'Νηπιαγωγείο – Α΄, Β΄, Γ΄ Δημοτικού' : 'Δ΄, Ε΄, ΣΤ΄ Δημοτικού';
	}

	/* =================== Δεδομένα =================== */

	private static function t() {
		return SD_Data::table( 'citizen' );
	}

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t() . ' WHERE id = %d', $id ) );
		return $row ? self::decode( $row ) : null;
	}

	/**
	 * Οι δράσεις ενός τμήματος. Με $shared (προεπιλογή) και όσες κάνει από κοινού
	 * με άλλο τμήμα (το τμήμα δηλώθηκε στο «Συμμετέχουν και άλλα τμήματα»).
	 */
	public static function of_class( $class_id, $shared = true ) {
		global $wpdb;
		$sql = $shared
			? $wpdb->prepare( 'SELECT * FROM ' . self::t() . ' WHERE class_id = %d OR FIND_IN_SET( %d, extra_classes ) ORDER BY id', $class_id, $class_id )
			: $wpdb->prepare( 'SELECT * FROM ' . self::t() . ' WHERE class_id = %d ORDER BY id', $class_id );
		return array_map( array( __CLASS__, 'decode' ), $wpdb->get_results( $sql ) );
	}

	/** Τα επιπλέον τμήματα μιας δράσης (ids). */
	public static function extra_ids( $dep ) {
		return $dep && '' !== (string) ( $dep->extra_classes ?? '' ) ? array_values( array_filter( array_map( 'intval', explode( ',', $dep->extra_classes ) ) ) ) : array();
	}

	/**
	 * Υπάρχει ήδη κοινή δράση με τον ίδιο τίτλο ανάμεσα στο τμήμα $class_id και
	 * σε κάποιο από τα $others (το ένα έχει δηλώσει το άλλο); Επιστρέφει τη δράση ή null.
	 * Έτσι δεν φτιάχνει κάθε τμήμα το δικό του αντίγραφο της ίδιας κοινής δράσης.
	 */
	public static function shared_duplicate( $class_id, $title, $others = array(), $skip_id = 0 ) {
		$key = trim( SD_Link::norm( $title ) );
		if ( '' === $key ) {
			return null;
		}
		$pool = self::of_class( $class_id );
		foreach ( $others as $cid ) {
			$pool = array_merge( $pool, self::of_class( $cid, false ) );
		}
		foreach ( $pool as $d ) {
			if ( (int) $d->id === (int) $skip_id || trim( SD_Link::norm( $d->title ) ) !== $key ) {
				continue;
			}
			$ids = array_merge( array( (int) $d->class_id ), self::extra_ids( $d ) );
			$mine = in_array( (int) $class_id, $ids, true );
			if ( ! $mine ) {
				continue;
			}
			// Άλλο τμήμα τη συντάσσει (και μας έχει δηλώσει), ή τη συντάσσουμε εμείς και τη δηλώνει κάποιο από τα $others.
			if ( (int) $d->class_id !== (int) $class_id || array_intersect( $ids, array_map( 'intval', $others ) ) ) {
				return $d;
			}
		}
		return null;
	}

	/** «Από κοινού με …» για τη δράση, όπως φαίνεται στο τμήμα $class. Κενό αν δεν είναι κοινή. */
	public static function shared_note( $dep, $class ) {
		$ids = array_merge( array( (int) $dep->class_id ), self::extra_ids( $dep ) );
		if ( count( $ids ) < 2 ) {
			return '';
		}
		$all = array();
		foreach ( $ids as $cid ) {
			$c = SD_Data::get_class( $cid );
			if ( $c ) {
				$all[] = SD_Data::class_label( $c );
			}
		}
		// Ίδιο κείμενο σε όλα τα τμήματα, για να μη φαίνονται σαν δύο δράσεις.
		return 'Κοινή δράση: ' . implode( ', ', $all ) . ' · το έντυπο το συντάσσει το ' . SD_Data::class_label( SD_Data::get_class( $dep->class_id ) );
	}

	/** Βλέπει τη δράση: και οι εκπαιδευτικοί των τμημάτων που συμμετέχουν. */
	public static function can_view_dep( $dep ) {
		if ( current_user_can( SD_Roles::CAP_REVIEW ) ) {
			return true;
		}
		foreach ( array_merge( array( (int) $dep->class_id ), self::extra_ids( $dep ) ) as $cid ) {
			if ( SD_Workshops::is_class_teacher( $cid ) ) {
				return true;
			}
		}
		return false;
	}

	public static function of_year( $year_id ) {
		global $wpdb;
		return array_map( array( __CLASS__, 'decode' ), $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t() . ' WHERE year_id = %d ORDER BY class_id, id', $year_id ) ) );
	}

	private static function decode( $row ) {
		$rows           = json_decode( (string) $row->hours_rows, true );
		$stages         = json_decode( (string) $row->stages, true );
		$row->hours_arr = is_array( $rows ) ? $rows : array();
		$row->stage_arr = is_array( $stages ) ? $stages : array();
		return $row;
	}

	private static function csv( $csv ) {
		return '' === (string) $csv ? array() : explode( ',', $csv );
	}

	/** Πεδία που αντιγράφονται ανάμεσα σε δράσεις με κοινό θέμα (όχι στόχοι, στάδια, ώρες). */
	const COMMON_FIELDS = array( 'title', 'title_provisional', 'kind', 'kepea', 'kepea_note', 'program', 'period', 'partners', 'sdgs', 'description', 'places', 'audience', 'visit', 'visitor', 'diffusion', 'diffusion_other', 'evidence' );

	/** Η «ρίζα» της ομάδας κοινού θέματος. */
	public static function theme_root( $dep ) {
		return (int) ( $dep->theme_of ?? 0 ) ? (int) $dep->theme_of : (int) $dep->id;
	}

	/** Οι άλλες δράσεις (άλλων τάξεων) με το ίδιο κοινό θέμα. */
	public static function theme_siblings( $dep ) {
		global $wpdb;
		$root = self::theme_root( $dep );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t() . ' WHERE ( id = %d OR theme_of = %d ) AND id <> %d ORDER BY class_id, id', $root, $root, $dep->id ) );
		return array_map( array( __CLASS__, 'decode' ), $rows );
	}

	/** «Κοινό θέμα με: Ε΄» για λίστες. Κενό αν δεν υπάρχει. */
	public static function theme_note( $dep ) {
		$labs = array();
		foreach ( self::theme_siblings( $dep ) as $d ) {
			$c = SD_Data::get_class( $d->class_id );
			if ( $c ) {
				$labs[] = SD_Data::class_label( $c );
			}
		}
		return $labs ? 'Κοινό θέμα με: ' . implode( ', ', array_unique( $labs ) ) : '';
	}

	/** Σύνδεση της $dep με την ομάδα θέματος της $other. */
	private static function theme_link( $dep, $other ) {
		global $wpdb;
		$root = self::theme_root( $other );
		if ( $root === (int) $dep->id ) {
			return;
		}
		// Αν η $dep ήταν ρίζα άλλης ομάδας, περνούν κι εκείνες στη νέα.
		$wpdb->update( self::t(), array( 'theme_of' => $root ), array( 'theme_of' => (int) $dep->id ) );
		$wpdb->update( self::t(), array( 'theme_of' => $root ), array( 'id' => (int) $dep->id ) );
	}

	/** Αποσύνδεση της $dep από το κοινό θέμα (οι υπόλοιπες μένουν συνδεδεμένες μεταξύ τους). */
	private static function theme_unlink( $dep ) {
		global $wpdb;
		if ( (int) ( $dep->theme_of ?? 0 ) ) {
			$wpdb->update( self::t(), array( 'theme_of' => 0 ), array( 'id' => (int) $dep->id ) );
			return;
		}
		$kids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::t() . ' WHERE theme_of = %d ORDER BY id', $dep->id ) );
		if ( $kids ) {
			$new = (int) array_shift( $kids );
			$wpdb->update( self::t(), array( 'theme_of' => 0 ), array( 'id' => $new ) );
			$wpdb->update( self::t(), array( 'theme_of' => $new ), array( 'theme_of' => (int) $dep->id ) );
		}
	}

	/** Αντιγραφή των κοινών στοιχείων από τη $src στη $dep. */
	private static function theme_copy( $dep, $src ) {
		global $wpdb;
		$data = array();
		foreach ( self::COMMON_FIELDS as $k ) {
			$data[ $k ] = $src->$k;
		}
		$data['updated_at'] = current_time( 'mysql' );
		$wpdb->update( self::t(), $data, array( 'id' => (int) $dep->id ) );
	}

	/** Δράση άλλης τάξης της ίδιας χρονιάς με τον ίδιο τίτλο (για αυτόματη σύνδεση θέματος). */
	private static function same_title_elsewhere( $class, $title ) {
		$key  = trim( SD_Link::norm( $title ) );
		$best = null;
		foreach ( self::of_year( $class->year_id ) as $d ) {
			if ( (int) $d->class_id !== (int) $class->id && ! in_array( (int) $class->id, self::extra_ids( $d ), true ) && trim( SD_Link::norm( $d->title ) ) === $key ) {
				// Πηγή για την αντιγραφή: η πιο συμπληρωμένη.
				if ( ! $best || mb_strlen( $d->description ) > mb_strlen( $best->description ) ) {
					$best = $d;
				}
			}
		}
		return $best;
	}

	/**
	 * Χωρισμός κοινού εντύπου: κάθε τμήμα του «Συμμετέχουν» παίρνει δικό του Έντυπο 2
	 * (αντίγραφο όλων των στοιχείων, με τις δικές του ώρες), συνδεδεμένο ως κοινό θέμα.
	 * Επιστρέφει τα νέα ids.
	 */
	private static function split( $dep ) {
		global $wpdb;
		$raw  = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t() . ' WHERE id = %d', $dep->id ), ARRAY_A );
		$root = self::theme_root( $dep );
		$now  = current_time( 'mysql' );
		$new  = array();
		foreach ( self::extra_ids( $dep ) as $cid ) {
			$rows = array();
			foreach ( self::rows_of( $dep, $cid ) as $r ) {
				$r['class'] = 0;
				$rows[]     = $r;
			}
			$row                  = $raw;
			unset( $row['id'] );
			$row['class_id']      = (int) $cid;
			$row['extra_classes'] = '';
			$row['hours_rows']    = wp_json_encode( $rows );
			$row['theme_of']      = $root;
			$row['f1a_unit']      = 0;
			$row['created_at']    = $now;
			$row['updated_at']    = $now;
			$wpdb->insert( self::t(), $row );
			$new[ (int) $cid ] = (int) $wpdb->insert_id;
		}
		$own = array();
		foreach ( self::rows_of( $dep, $dep->class_id ) as $r ) {
			$r['class'] = 0;
			$own[]      = $r;
		}
		$wpdb->update( self::t(), array( 'extra_classes' => '', 'hours_rows' => wp_json_encode( $own ), 'updated_at' => $now ), array( 'id' => (int) $dep->id ) );
		return $new;
	}

	/** Τα τμήματα της δράσης, πρώτο αυτό που τη συντάσσει. */
	public static function class_ids( $dep ) {
		return array_values( array_unique( array_merge( array( (int) $dep->class_id ), self::extra_ids( $dep ) ) ) );
	}

	/**
	 * Οι γραμμές ωρών ενός τμήματος. Σε κοινή δράση κάθε τμήμα συνδέει τη δράση
	 * με τα δικά του μαθήματα. Γραμμές χωρίς τμήμα (παλιές) ανήκουν σε αυτό που συντάσσει.
	 */
	public static function rows_of( $dep, $class_id = 0 ) {
		$own = (int) $class_id && in_array( (int) $class_id, self::class_ids( $dep ), true ) ? (int) $class_id : (int) $dep->class_id;
		$out = array();
		foreach ( $dep->hours_arr as $r ) {
			$c = (int) ( $r['class'] ?? 0 );
			if ( ( $c ? $c : (int) $dep->class_id ) === $own ) {
				$out[] = $r;
			}
		}
		return $out;
	}

	public static function hours_total( $dep, $class_id = 0 ) {
		$sum = 0;
		foreach ( self::rows_of( $dep, $class_id ) as $r ) {
			$sum += (int) ( $r['hours'] ?? 0 );
		}
		return $sum;
	}

	/** Το τμήμα έχει ελλείψεις στο δικό του κομμάτι της δράσης (ώρες, Τοπική Ιστορία/Γεωγραφία); */
	public static function class_has_gaps( $dep, $cid ) {
		if ( self::HOURS !== self::hours_total( $dep, $cid ) ) {
			return true;
		}
		$c = SD_Data::get_class( $cid );
		return $c && in_array( $dep->kind, array( 'istoria', 'geografia' ), true ) && ! self::counts_as_local( $dep, $c->grade, $cid );
	}

	/** Γραμμές του πίνακα ωρών για εκτύπωση/Word: σε κοινή δράση ανά τμήμα, με σύνολο το καθένα. */
	public static function hours_print_rows( $dep ) {
		$ids    = self::class_ids( $dep );
		$shared = count( $ids ) > 1;
		$out    = array();
		foreach ( $ids as $cid ) {
			$lab = $shared ? SD_Data::class_label( SD_Data::get_class( $cid ) ) . ': ' : '';
			foreach ( self::rows_of( $dep, $cid ) as $r ) {
				$out[] = array( $lab . ( self::SUBJECTS[ $r['subject'] ] ?? '' ), (string) ( $r['unit'] ?? '' ), (string) (int) ( $r['hours'] ?? 0 ), (string) ( $r['period'] ?? '' ) );
			}
			$out[] = array( 'ΣΥΝΟΛΟ' . ( $shared ? ' ' . rtrim( $lab, ': ' ) : '' ), '', (string) self::hours_total( $dep, $cid ), '' );
		}
		return $out;
	}

	public static function stages_total( $dep ) {
		$sum = 0;
		foreach ( $dep->stage_arr as $s ) {
			$sum += (int) ( $s['hours'] ?? 0 );
		}
		return $sum;
	}

	private static function has_subject( $dep, $subject, $class_id = 0 ) {
		foreach ( self::rows_of( $dep, $class_id ) as $r ) {
			if ( ( $r['subject'] ?? '' ) === $subject && (int) ( $r['hours'] ?? 0 ) > 0 ) {
				return true;
			}
		}
		return false;
	}

	/** Μετρά για την υποχρεωτική Τοπική Ιστορία / Γεωγραφία του σχολείου (παρ. 1.7); */
	public static function counts_as_local( $dep, $grade, $class_id = 0 ) {
		if ( 'istoria' === $dep->kind ) {
			return $grade >= 3 && self::has_subject( $dep, 'istoria', $class_id );
		}
		if ( 'geografia' === $dep->kind ) {
			return ( in_array( (int) $grade, array( 3, 4 ), true ) && self::has_subject( $dep, 'mep', $class_id ) )
				|| ( (int) $grade >= 5 && self::has_subject( $dep, 'geografia', $class_id ) );
		}
		return false;
	}

	public static function issues( $dep, $class ) {
		$out = array();
		if ( '' === trim( $dep->title ) ) {
			$out[] = array( 'error', 'Λείπει ο τίτλος (μπορεί να είναι προσωρινός).' );
		}
		if ( '' === $dep->sdgs ) {
			$out[] = array( 'error', 'Διαλέξτε τουλάχιστον ένα θεματικό πεδίο (ΣΒΑ).' );
		}
		if ( '' === trim( $dep->description ) ) {
			$out[] = array( 'error', 'Λείπει η σύντομη περιγραφή.' );
		}
		$ids    = self::class_ids( $dep );
		$shared = count( $ids ) > 1;
		foreach ( $ids as $cid ) {
			$h = self::hours_total( $dep, $cid );
			if ( self::HOURS !== $h ) {
				$out[] = array( 'error', 'Κατανομή ωρών ανά μάθημα' . ( $shared ? ' (' . SD_Data::class_label( SD_Data::get_class( $cid ) ) . ')' : '' ) . ': σύνολο ' . $h . ' αντί για ' . self::HOURS . '.' );
			}
		}
		$s = self::stages_total( $dep );
		if ( self::HOURS !== $s ) {
			$out[] = array( 'error', 'Ώρες ανά στάδιο: σύνολο ' . $s . ' αντί για ' . self::HOURS . '.' );
		}
		foreach ( array_keys( self::STAGES ) as $k ) {
			if ( empty( $dep->stage_arr[ $k ]['hours'] ) ) {
				$out[] = array( 'warning', 'Το στάδιο «' . preg_replace( '/^\d\.\s*|\s*\(.*$/u', '', self::STAGES[ $k ] ) . '» δεν έχει ώρες. Η δράση περνά και από τα 5 στάδια.' );
			}
		}
		if ( '' === trim( $dep->outcomes ) ) {
			$out[] = array( 'warning', 'Συμπληρώστε τα προσδοκώμενα μαθησιακά αποτελέσματα.' );
		}
		foreach ( $ids as $cid ) {
			$cc  = SD_Data::get_class( $cid );
			if ( ! $cc ) {
				continue;
			}
			$pre     = $shared ? SD_Data::class_label( $cc ) . ': ' : '';
			$allowed = self::GRADE_SUBJECTS[ (int) $cc->grade ] ?? array();
			foreach ( self::rows_of( $dep, $cid ) as $r ) {
				$sub = $r['subject'] ?? '';
				if ( 'allo' === $sub && '' === trim( $r['unit'] ?? '' ) ) {
					$out[] = array( 'warning', $pre . '«Άλλο μάθημα»: γράψτε στη στήλη «Ενότητα» ποιο μάθημα και γιατί.' );
				} elseif ( $sub && 'allo' !== $sub && ! in_array( $sub, $allowed, true ) ) {
					$out[] = array( 'warning', $pre . 'Το μάθημα «' . self::SUBJECTS[ $sub ] . '» δεν είναι στα μαθήματα της εγκυκλίου για αυτή την τάξη.' );
				}
			}
			if ( 'istoria' === $dep->kind && ! self::counts_as_local( $dep, $cc->grade, $cid ) ) {
				$out[] = array( 'warning', $pre . 'Η Τοπική Ιστορία γίνεται στην Ιστορία (Γ΄–ΣΤ΄). Βάλτε ώρες Ιστορίας για να μετρήσει στην υποχρέωση του σχολείου.' );
			}
			if ( 'geografia' === $dep->kind && ! self::counts_as_local( $dep, $cc->grade, $cid ) ) {
				$out[] = array( 'warning', $pre . 'Η Τοπική Γεωγραφία γίνεται στη Μελέτη Περιβάλλοντος (Γ΄–Δ΄) ή στη Γεωγραφία (Ε΄–ΣΤ΄). Βάλτε ώρες του μαθήματος για να μετρήσει.' );
			}
		}
		if ( '' !== trim( $dep->visit ) || '' !== trim( $dep->visitor ) ) {
			$out[] = array( 'info', 'Για επίσκεψη ή φορέα στο σχολείο υποβάλλεται και Έντυπο 3, τουλάχιστον 10 εργάσιμες πριν.' );
		}
		return $out;
	}

	private static function has_errors( $issues ) {
		foreach ( $issues as $i ) {
			if ( 'error' === $i[0] ) {
				return true;
			}
		}
		return false;
	}

	public static function can_view( $class ) {
		return current_user_can( SD_Roles::CAP_REVIEW ) || SD_Workshops::is_class_teacher( $class->id );
	}

	public static function can_edit( $class, $dep ) {
		if ( current_user_can( SD_Roles::CAP_MANAGE ) ) {
			return true;
		}
		$status = $dep ? $dep->status : 'proxeiro';
		$mine = SD_Workshops::is_class_teacher( $class->id );
		if ( ! $mine && $dep ) {
			// Κοινή δράση: τη συμπληρώνουν και οι εκπαιδευτικοί των άλλων τμημάτων (π.χ. τα δικά τους μαθήματα).
			foreach ( self::extra_ids( $dep ) as $cid ) {
				$mine = $mine || SD_Workshops::is_class_teacher( $cid );
			}
		}
		return $mine && in_array( $status, array( 'proxeiro', 'epistrafike' ), true );
	}

	/* =================== Ενέργειες (POST) =================== */

	private static function keys( $field, array $allowed ) {
		$raw = isset( $_POST[ $field ] ) && is_array( $_POST[ $field ] ) ? array_map( 'sanitize_key', wp_unslash( $_POST[ $field ] ) ) : array(); // phpcs:ignore WordPress.Security
		return implode( ',', array_values( array_intersect( array_map( 'strval', array_keys( $allowed ) ), $raw ) ) );
	}

	private static function text( $field, $multiline = true ) {
		if ( ! isset( $_POST[ $field ] ) ) { // phpcs:ignore WordPress.Security
			return '';
		}
		$v = wp_unslash( $_POST[ $field ] ); // phpcs:ignore WordPress.Security
		return $multiline ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
	}

	private static function valid_action( $id, $class ) {
		$id = absint( $id );
		if ( ! $id ) {
			return 0;
		}
		foreach ( SD_Plans::year_actions( $class->year_id, $class->grade ) as $row ) {
			if ( (int) $row[2]->id === $id ) {
				return $id;
			}
		}
		return 0;
	}

	public static function handle( $do ) {
		global $wpdb;
		if ( ! in_array( $do, array( 'dep_create', 'dep_save', 'dep_submit', 'dep_review', 'dep_delete', 'dep_theme_link', 'dep_theme_copy', 'dep_theme_unlink', 'dep_split' ), true ) ) {
			return null;
		}
		$list = SD_Frontend::url( 'politis' );

		if ( 'dep_create' === $do ) {
			$class = SD_Data::get_class( isset( $_POST['class_id'] ) ? absint( $_POST['class_id'] ) : 0 );
			if ( ! $class || ! self::can_edit( $class, null ) ) {
				return array( new WP_Error( 'sd', 'Δεν μπορείτε να δημιουργήσετε δράση σε αυτό το τμήμα.' ), $list );
			}
			$title = self::text( 'title', false );
			if ( '' === $title ) {
				return array( new WP_Error( 'sd', 'Γράψτε έναν (προσωρινό) τίτλο.' ), $list );
			}
			$dup = self::shared_duplicate( $class->id, $title );
			if ( $dup && (int) $dup->class_id !== (int) $class->id ) {
				return array( new WP_Error( 'sd', 'Η δράση «' . $dup->title . '» υπάρχει ήδη ως κοινή δράση με το τμήμα σας· τη συντάσσει το ' . SD_Data::class_label( SD_Data::get_class( $dup->class_id ) ) . '. Ανοίξτε εκείνη από τη λίστα· δεν χρειάζεται δεύτερο έντυπο.' ), $list );
			}
			$now = current_time( 'mysql' );
			$src = self::same_title_elsewhere( $class, $title );
			$wpdb->insert(
				self::t(),
				array(
					'theme_of'    => $src ? self::theme_root( $src ) : 0,
					'year_id'     => (int) $class->year_id,
					'class_id'    => (int) $class->id,
					'owner_id'    => get_current_user_id(),
					'title'       => $title,
					'partners'    => '',
					'description' => '',
					'outcomes'    => '',
					'hours_rows'  => '[]',
					'stages'      => '{}',
					'visit'       => '',
					'visitor'     => '',
					'ai_notes'    => '',
					'review_note' => '',
					'created_at'  => $now,
					'updated_at'  => $now,
				)
			);
			$new_id = (int) $wpdb->insert_id;
			if ( $src ) {
				// Ίδιο θέμα με δράση άλλης τάξης: συνδέεται ως «κοινό θέμα» και παίρνει τα κοινά στοιχεία.
				self::theme_copy( self::get( $new_id ), $src );
			}
			return array( true, SD_Frontend::url( 'politis', array( 'id' => $new_id ) ) );
		}

		$dep = self::get( isset( $_POST['dep_id'] ) ? absint( $_POST['dep_id'] ) : 0 );
		if ( ! $dep ) {
			return array( new WP_Error( 'sd', 'Η δράση δεν βρέθηκε.' ), $list );
		}
		$class = SD_Data::get_class( $dep->class_id );
		$back  = SD_Frontend::url( 'politis', array( 'id' => $dep->id ) );

		if ( 'dep_review' === $do ) {
			if ( ! current_user_can( SD_Roles::CAP_REVIEW ) ) {
				return array( new WP_Error( 'sd', 'Μόνο η Διεύθυνση ελέγχει τα έντυπα.' ), $back );
			}
			if ( ! in_array( $dep->status, array( 'ypovlithike', 'elegxthike' ), true ) ) {
				return array( new WP_Error( 'sd', 'Το έντυπο δεν έχει υποβληθεί.' ), $back );
			}
			if ( ! SD_Notify::may_review( $dep->submitted_by, $dep->class_id ) ) {
				return array( new WP_Error( 'sd', SD_Notify::why_not( $dep->submitted_by, $dep->class_id ) ), $back );
			}
			$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
			$note     = self::text( 'review_note' );
			if ( 'return' === $decision && '' === trim( $note ) ) {
				return array( new WP_Error( 'sd', 'Γράψτε τι χρειάζεται διόρθωση.' ), $back );
			}
			$wpdb->update(
				self::t(),
				array(
					'status'      => 'return' === $decision ? 'epistrafike' : 'elegxthike',
					'review_note' => $note,
					'reviewed_by' => get_current_user_id(),
					'reviewed_at' => current_time( 'mysql' ),
				),
				array( 'id' => $dep->id )
			);
			$to_classes = self::class_ids( $dep );
			$submitter  = $dep->submitted_by;
			if ( ! empty( $_POST['notify_set'] ) ) {
				// Κοινή δράση: το email πηγαίνει μόνο στα τμήματα που διάλεξε η Διεύθυνση.
				$picked     = isset( $_POST['notify_classes'] ) && is_array( $_POST['notify_classes'] ) ? array_map( 'absint', wp_unslash( $_POST['notify_classes'] ) ) : array(); // phpcs:ignore WordPress.Security
				$to_classes = array_values( array_intersect( $to_classes, $picked ) );
				if ( ! in_array( (int) $dep->class_id, $to_classes, true ) ) {
					$submitter = 0;
				}
			}
			if ( $to_classes ) {
				SD_Notify::decided( 'Έντυπο 2 «' . $dep->title . '»', $to_classes, $submitter, 'return' === $decision, $note, $back );
			}
			return array( true, $back );
		}

		if ( ! $class || ! self::can_edit( $class, $dep ) ) {
			return array( new WP_Error( 'sd', 'Το έντυπο δεν μπορεί να αλλάξει τώρα (επεξεργάζεται όσο είναι πρόχειρο ή έχει επιστραφεί).' ), $back );
		}

		if ( 'dep_theme_link' === $do || 'dep_theme_copy' === $do ) {
			$other = self::get( isset( $_POST['other_id'] ) ? absint( $_POST['other_id'] ) : 0 );
			if ( ! $other || (int) $other->year_id !== (int) $dep->year_id || (int) $other->class_id === (int) $dep->class_id ) {
				return array( new WP_Error( 'sd', 'Διαλέξτε δράση άλλης τάξης της ίδιας χρονιάς.' ), $back );
			}
			if ( 'dep_theme_link' === $do ) {
				self::theme_link( $dep, $other );
			} elseif ( self::theme_root( $other ) === self::theme_root( $dep ) ) {
				self::theme_copy( $dep, $other );
			}
			return array( true, $back );
		}

		if ( 'dep_theme_unlink' === $do ) {
			self::theme_unlink( $dep );
			return array( true, $back );
		}

		if ( 'dep_split' === $do ) {
			if ( ! current_user_can( SD_Roles::CAP_MANAGE ) || ! self::extra_ids( $dep ) ) {
				return array( new WP_Error( 'sd', 'Ο χωρισμός γίνεται από τη Διεύθυνση, σε δράση με «Συμμετέχουν και άλλα τμήματα».' ), $back );
			}
			$note = self::text( 'split_note' );
			if ( ( '' !== trim( $note ) || ! empty( $_POST['keep_ok'] ) ) && ! current_user_can( SD_Roles::CAP_DECIDE ) ) {
				return array( new WP_Error( 'sd', 'Το σχόλιο ελέγχου και η επαναφορά σε «Ελέγχθηκε» γίνονται από λογαριασμό με ρόλο Διεύθυνσης. Κάντε τον χωρισμό χωρίς αυτά.' ), $back );
			}
			$new  = self::split( $dep );
			if ( '' !== trim( $note ) ) {
				foreach ( $new as $cid => $nid ) {
					$wpdb->update( self::t(), array( 'status' => 'epistrafike', 'review_note' => $note, 'reviewed_by' => get_current_user_id(), 'reviewed_at' => current_time( 'mysql' ) ), array( 'id' => $nid ) );
					SD_Notify::decided( 'Έντυπο 2 «' . $dep->title . '»', array( $cid ), 0, true, $note, SD_Frontend::url( 'politis', array( 'id' => $nid ) ) );
				}
			}
			if ( ! empty( $_POST['keep_ok'] ) && 'epistrafike' === $dep->status ) {
				$wpdb->update( self::t(), array( 'status' => 'elegxthike', 'review_note' => '' ), array( 'id' => (int) $dep->id ) );
			}
			return array( true, $back );
		}

		if ( 'dep_delete' === $do ) {
			if ( 'proxeiro' !== $dep->status && ! current_user_can( SD_Roles::CAP_MANAGE ) ) {
				return array( new WP_Error( 'sd', 'Διαγράφεται μόνο πρόχειρη δράση.' ), $back );
			}
			$keep = self::shared_duplicate( $dep->class_id, $dep->title, self::extra_ids( $dep ), $dep->id );
			if ( $keep ) {
				// Διπλότυπο κοινής δράσης: επισκέψεις και σημεία χάρτη δείχνουν πλέον στο έντυπο που μένει.
				$wpdb->update( SD_Requests::t(), array( 'citizen_id' => (int) $keep->id ), array( 'citizen_id' => (int) $dep->id ) );
				$wpdb->update( SD_Map::t(), array( 'citizen_id' => (int) $keep->id ), array( 'citizen_id' => (int) $dep->id ) );
			}
			self::theme_unlink( $dep );
			$wpdb->delete( self::t(), array( 'id' => $dep->id ) );
			return array( true, $list );
		}

		if ( 'dep_submit' === $do ) {
			if ( self::has_errors( self::issues( $dep, $class ) ) ) {
				return array( new WP_Error( 'sd', 'Υπάρχουν ελλείψεις που πρέπει να διορθωθούν πριν την υποβολή.' ), $back );
			}
			$wpdb->update(
				self::t(),
				array(
					'status'       => 'ypovlithike',
					'submitted_by' => get_current_user_id(),
					'submitted_at' => current_time( 'mysql' ),
				),
				array( 'id' => $dep->id )
			);
			SD_Notify::submitted( 'Έντυπο 2 «' . $dep->title . '»', $dep->class_id, $back );
			return array( true, $back );
		}

		// dep_save: όλο το έντυπο.
		$rows    = array();
		$posted  = isset( $_POST['rows'] ) && is_array( $_POST['rows'] ) ? wp_unslash( $_POST['rows'] ) : array(); // phpcs:ignore WordPress.Security
		foreach ( $posted as $r ) {
			$sub   = isset( $r['subject'] ) ? sanitize_key( $r['subject'] ) : '';
			$hours = isset( $r['hours'] ) ? min( 10, absint( $r['hours'] ) ) : 0;
			$unit  = isset( $r['unit'] ) ? sanitize_text_field( $r['unit'] ) : '';
			$per   = isset( $r['period'] ) ? sanitize_text_field( $r['period'] ) : '';
			if ( ! isset( self::SUBJECTS[ $sub ] ) || ( ! $hours && '' === $unit ) ) {
				continue;
			}
			$rows[] = array(
				'class'   => isset( $r['class'] ) ? absint( $r['class'] ) : 0,
				'subject' => $sub,
				'unit'    => $unit,
				'hours'   => $hours,
				'period'  => $per,
			);
		}
		$stages = array();
		$st_in  = isset( $_POST['stages'] ) && is_array( $_POST['stages'] ) ? wp_unslash( $_POST['stages'] ) : array(); // phpcs:ignore WordPress.Security
		foreach ( array_keys( self::STAGES ) as $k ) {
			$s            = isset( $st_in[ $k ] ) && is_array( $st_in[ $k ] ) ? $st_in[ $k ] : array();
			$stages[ $k ] = array(
				'activities' => isset( $s['activities'] ) ? sanitize_textarea_field( $s['activities'] ) : '',
				'hours'      => isset( $s['hours'] ) ? min( 10, absint( $s['hours'] ) ) : 0,
				'when'       => isset( $s['when'] ) ? sanitize_text_field( $s['when'] ) : '',
			);
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : 'alli';
		$prog = isset( $_POST['program'] ) ? sanitize_key( wp_unslash( $_POST['program'] ) ) : '';
		$prog = self::programs()[ $prog ] ?? null;
		if ( $prog && 'kepea' === $prog['group'] ) {
			// Πρόγραμμα ΚΕΠΕΑ: σημειώνεται αυτόματα η συνεργασία.
			$_POST['kepea'] = 1;
			if ( '' === trim( (string) ( $_POST['kepea_note'] ?? '' ) ) ) {
				$_POST['kepea_note'] = $prog['title'];
			}
		}
		$unit  = isset( $_POST['f1a_unit'] ) ? absint( $_POST['f1a_unit'] ) : 0;
		$extra = array();
		foreach ( isset( $_POST['extra_classes'] ) && is_array( $_POST['extra_classes'] ) ? array_map( 'absint', wp_unslash( $_POST['extra_classes'] ) ) : array() as $cid ) { // phpcs:ignore WordPress.Security
			$c = SD_Data::get_class( $cid );
			if ( $c && (int) $c->year_id === (int) $class->year_id && (int) $c->id !== (int) $class->id ) {
				$extra[] = (int) $c->id;
			}
		}
		$new_title = self::text( 'title', false );
		foreach ( $extra as $cid ) {
			$dup = self::shared_duplicate( $cid, $new_title, array( $class->id ), $dep->id );
			if ( $dup ) {
				return array( new WP_Error( 'sd', 'Το ' . SD_Data::class_label( SD_Data::get_class( $cid ) ) . ' έχει ήδη τη δράση «' . $dup->title . '» κοινή με το τμήμα σας. Κρατήστε ένα έντυπο: αφαιρέστε το τμήμα από εδώ ή ζητήστε από τη Διεύθυνση να διαγράψει το ένα από τα δύο.' ), $back );
			}
		}
		$wpdb->update(
			self::t(),
			array(
				'title'             => self::text( 'title', false ),
				'extra_classes'     => implode( ',', array_unique( $extra ) ),
				'title_provisional' => empty( $_POST['title_provisional'] ) ? 0 : 1,
				'kind'              => isset( self::KINDS[ $kind ] ) ? $kind : 'alli',
				'kepea'             => empty( $_POST['kepea'] ) ? 0 : 1,
				'kepea_note'        => self::text( 'kepea_note', false ),
				'partners'          => self::text( 'partners' ),
				'sdgs'              => self::keys( 'sdgs', self::SDGS ),
				'action_id'         => self::valid_action( $_POST['action_id'] ?? 0, $class ),
				'action2_id'        => self::valid_action( $_POST['action2_id'] ?? 0, $class ),
				'f1a_unit'          => isset( SD_Workshops::UNITS[ $unit ] ) ? $unit : 0,
				'description'       => self::text( 'description' ),
				'outcomes'          => self::text( 'outcomes' ),
				'hours_rows'        => wp_json_encode( array_values( array_filter( $rows, function ( $r ) use ( $class, $extra ) {
					// Μένουν μόνο οι γραμμές των τμημάτων που συμμετέχουν.
					return ! $r['class'] || in_array( (int) $r['class'], array_merge( array( (int) $class->id ), $extra ), true );
				} ) ) ),
				'places'            => self::keys( 'places', self::PLACES ),
				'audience'          => self::keys( 'audience', self::AUDIENCE ),
				'stages'            => wp_json_encode( $stages ),
				'visit'             => self::text( 'visit' ),
				'visitor'           => self::text( 'visitor' ),
				'diffusion'         => self::keys( 'diffusion', self::DIFFUSION ),
				'diffusion_other'   => self::text( 'diffusion_other', false ),
				'evidence'          => self::keys( 'evidence', self::EVIDENCE ),
				'period'            => mb_substr( self::text( 'period', false ), 0, 100 ),
				'zitima'            => isset( $_POST['zitima'] ) && isset( self::ZITIMATA[ $_POST['zitima'] ] ) ? sanitize_key( $_POST['zitima'] ) : '',
				'program'           => isset( $_POST['program'] ) && isset( self::programs()[ $_POST['program'] ] ) ? sanitize_key( $_POST['program'] ) : '',
				'ai_notes'          => self::text( 'ai_notes' ),
				'updated_at'        => current_time( 'mysql' ),
			),
			array( 'id' => $dep->id )
		);
		return array( true, $back );
	}

	/* =================== Οθόνες =================== */

	private static function badge( $status ) {
		$cls = array(
			'proxeiro'    => '',
			'ypovlithike' => 'sd-badge-info',
			'epistrafike' => 'sd-badge-warn',
			'elegxthike'  => 'sd-badge-ok',
		);
		return '<span class="sd-badge ' . esc_attr( $cls[ $status ] ?? '' ) . '">' . esc_html( SD_Workshops::STATUS[ $status ] ?? $status ) . '</span>';
	}

	private static function checks( $name, array $options, $csv ) {
		$sel = self::csv( $csv );
		echo '<div class="sd-checks">';
		foreach ( $options as $k => $label ) {
			printf(
				'<label><input type="checkbox" name="%s[]" value="%s"%s> %s</label>',
				esc_attr( $name ),
				esc_attr( $k ),
				in_array( (string) $k, $sel, true ) ? ' checked' : '',
				esc_html( is_int( $k ) ? $k . '. ' . $label : $label )
			);
		}
		echo '</div>';
	}

	private static function labels( $csv, array $options ) {
		$out = array();
		foreach ( self::csv( $csv ) as $k ) {
			if ( isset( $options[ $k ] ) ) {
				$out[] = is_numeric( $k ) ? $k . '. ' . $options[ $k ] : $options[ $k ];
			}
		}
		return $out;
	}

	public static function render() {
		if ( isset( $_GET['print'] ) ) {
			self::render_print( absint( $_GET['print'] ) );
		} elseif ( isset( $_GET['id'] ) ) {
			self::render_form( absint( $_GET['id'] ) );
		} else {
			self::render_list();
		}
	}

	private static function render_list() {
		$year = SD_Data::active_year();
		if ( ! $year ) {
			echo '<p class="sd-notice sd-error">Δεν υπάρχει τρέχον σχολικό έτος.</p>';
			return;
		}
		echo '<h2>Δράσεις Ενεργού Πολίτη · Έντυπο 2</h2>';
		echo '<p class="sd-help">Κάθε τάξη κάνει 1 έως 3 δράσεις των 10 διδακτικών ωρών. Το θέμα το διαμορφώνουν οι μαθητές στη Διερεύνηση, γι’ αυτό ο τίτλος είναι αρχικά προσωρινός.</p>';

		$review  = current_user_can( SD_Roles::CAP_REVIEW );
		$classes = $review ? SD_Data::classes( $year->id ) : SD_Data::classes_of_user( get_current_user_id(), $year->id );

		if ( $review ) {
			$hist = array();
			$geo  = array();
			foreach ( self::of_year( $year->id ) as $d ) {
				$labs = array();
				foreach ( self::class_ids( $d ) as $cid ) {
					$cc = SD_Data::get_class( $cid );
					if ( $cc && self::counts_as_local( $d, $cc->grade, $cid ) ) {
						$labs[] = SD_Data::class_label( $cc );
					}
				}
				$c = SD_Data::get_class( $d->class_id );
				if ( $c && $labs ) {
					$item = implode( ', ', $labs ) . ': ' . $d->title . ' (' . SD_Workshops::STATUS[ $d->status ] . ')';
					if ( 'istoria' === $d->kind ) {
						$hist[] = $item;
					} else {
						$geo[] = $item;
					}
				}
			}
			echo '<section class="sd-card"><h3>Υποχρέωση σχολείου: Τοπική Ιστορία και Τοπική Γεωγραφία</h3>';
			echo '<p class="sd-help">Μία δράση Τοπικής Ιστορίας και μία Τοπικής Γεωγραφίας ανά σχολείο και έτος (εγκ. 128360/2026, παρ. 1.7). Μετράει μόνο αν έχει ώρες του σωστού μαθήματος.</p><ul>';
			echo '<li>Τοπική Ιστορία: ' . ( $hist ? '<strong>' . esc_html( implode( ' · ', $hist ) ) . '</strong>' : '<span class="sd-missing">δεν έχει οριστεί</span>' ) . '</li>';
			echo '<li>Τοπική Γεωγραφία: ' . ( $geo ? '<strong>' . esc_html( implode( ' · ', $geo ) ) . '</strong>' : '<span class="sd-missing">δεν έχει οριστεί</span>' ) . '</li>';
			echo '</ul></section>';
		}

		if ( ! $classes ) {
			echo '<p>Δεν σας έχει αντιστοιχιστεί τμήμα.</p>';
			return;
		}
		echo '<table class="sd-table"><thead><tr><th>Τμήμα</th><th>Δράσεις</th><th></th></tr></thead><tbody>';
		foreach ( $classes as $c ) {
			$deps = self::of_class( $c->id );
			echo '<tr><td><strong>' . esc_html( SD_Data::class_label( $c ) ) . '</strong>';
			if ( ! $deps ) {
				echo '<br><span class="sd-missing">Χωρίς δράση (χρειάζεται τουλάχιστον 1)</span>';
			} elseif ( count( $deps ) > 3 ) {
				echo '<br><span class="sd-missing">Πάνω από 3 δράσεις</span>';
			}
			echo '</td><td>';
			foreach ( $deps as $d ) {
				$sn = trim( self::shared_note( $d, $c ) . ( self::theme_note( $d ) ? ' · ' . self::theme_note( $d ) : '' ), ' ·' );
				echo '<div><a href="' . esc_url( SD_Frontend::url( 'politis', array( 'id' => $d->id ) ) ) . '">' . esc_html( $d->title ) . '</a> ' . self::badge( $d->status ) . ( 'alli' !== $d->kind ? ' <span class="sd-badge">' . esc_html( self::KINDS[ $d->kind ] ) . '</span>' : '' ) . ( $sn ? ' <span class="sd-meta">' . esc_html( $sn ) . '</span>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</td><td>';
			if ( self::can_edit( $c, null ) && count( self::of_class( $c->id, false ) ) < 3 ) {
				SD_Frontend::form_open( 'dep_create' );
				echo '<input type="hidden" name="class_id" value="' . (int) $c->id . '"><div class="sd-row"><input name="title" placeholder="Προσωρινός τίτλος" required> <button class="sd-button sd-small" type="submit">Νέα δράση</button></div></form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/** Κάρτα «Κοινό θέμα με άλλη τάξη» και (για τη Διεύθυνση) χωρισμός κοινού εντύπου. */
	private static function render_theme( $dep, $class, $edit ) {
		$sib   = self::theme_siblings( $dep );
		$extra = self::extra_ids( $dep );
		$cands = array();
		foreach ( self::of_year( $class->year_id ) as $d ) {
			if ( (int) $d->class_id !== (int) $class->id && self::theme_root( $d ) !== self::theme_root( $dep ) ) {
				$cands[] = $d;
			}
		}
		$split = current_user_can( SD_Roles::CAP_MANAGE ) && $extra;
		if ( ! $sib && ! $split && ( ! $edit || ! $cands ) ) {
			return;
		}
		echo '<details class="sd-card sd-field"' . ( $sib || $split ? ' open' : '' ) . '><summary>Κοινό θέμα με άλλη τάξη</summary>';
		echo '<p class="sd-help">Κοινό θέμα, χωριστό έντυπο: κάθε τάξη έχει το δικό της Έντυπο 2, με τα δικά της μαθήματα και 10 ώρες και στόχους για την ηλικία της. Τα έντυπα συνδέονται, ώστε να φαίνονται μαζί. Τα κοινά στοιχεία (τίτλος, περιγραφή, φορείς, επίσκεψη, διάχυση) μπορούν να αντιγραφούν.</p>';
		if ( $sib ) {
			echo '<ul>';
			foreach ( $sib as $d ) {
				echo '<li><strong>' . esc_html( SD_Data::class_label( SD_Data::get_class( $d->class_id ) ) ) . '</strong>: <a href="' . esc_url( SD_Frontend::url( 'politis', array( 'id' => (int) $d->id ) ) ) . '">' . esc_html( $d->title ) . '</a> ' . self::badge( $d->status ); // phpcs:ignore WordPress.Security.EscapeOutput
				if ( $edit ) {
					SD_Frontend::form_open( 'dep_theme_copy', ' style="display:inline"' );
					echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '"><input type="hidden" name="other_id" value="' . (int) $d->id . '"> <button class="sd-button sd-small" type="submit" onclick="return confirm(\'Αντιγραφή των κοινών στοιχείων (τίτλος, περιγραφή, φορείς, ΣΒΑ, χώροι, επίσκεψη, διάχυση, τεκμήρια) από αυτή τη δράση; Όσα έχετε γράψει σε αυτά τα πεδία αντικαθίστανται. Στόχοι, στάδια και ώρες δεν αλλάζουν.\');">Αντιγραφή κοινών στοιχείων</button></form>';
				}
				echo '</li>';
			}
			echo '</ul>';
			if ( $edit ) {
				SD_Frontend::form_open( 'dep_theme_unlink' );
				echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '"><button class="sd-button sd-small sd-quiet" type="submit">Αποσύνδεση από το κοινό θέμα</button></form>';
			}
		} elseif ( $edit && $cands ) {
			SD_Frontend::form_open( 'dep_theme_link' );
			echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '"><div class="sd-row"><label class="sd-grow">Ίδιο θέμα με τη δράση <select name="other_id">';
			foreach ( $cands as $d ) {
				echo '<option value="' . (int) $d->id . '">' . esc_html( SD_Data::class_label( SD_Data::get_class( $d->class_id ) ) . ': ' . $d->title ) . '</option>';
			}
			echo '</select></label><button class="sd-button sd-small" type="submit">Σύνδεση</button></div></form>';
		}
		if ( $split ) {
			$labs = array_map( function ( $cid ) {
				return SD_Data::class_label( SD_Data::get_class( $cid ) );
			}, $extra );
			echo '<hr><h4>Χωρισμός σε χωριστά έντυπα (Διεύθυνση)</h4><p class="sd-help">Αυτό το έντυπο είναι κοινό για ' . esc_html( implode( ', ', $labs ) ) . '. Με τον χωρισμό, κάθε τμήμα παίρνει δικό του Έντυπο 2 (αντίγραφο όλων των στοιχείων, με τις δικές του ώρες) και συνδέεται εδώ ως κοινό θέμα. Ύστερα κάθε τάξη προσαρμόζει στόχους και στάδια στην ηλικία της.</p>';
			SD_Frontend::form_open( 'dep_split' );
			echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '">';
			echo '<label class="sd-block">Σχόλιο προς ' . esc_html( implode( ', ', $labs ) ) . ' (προαιρετικό· αν το γράψετε, τα νέα έντυπα επιστρέφονται για συμπλήρωση και φεύγει email μόνο σε αυτά τα τμήματα)<textarea name="split_note" rows="3"></textarea></label>';
			if ( 'epistrafike' === $dep->status ) {
				echo '<label class="sd-inline"><input type="checkbox" name="keep_ok" value="1"> Το έντυπο του ' . esc_html( SD_Data::class_label( $class ) ) . ' επανέρχεται σε «Ελέγχθηκε» (επιστράφηκε μόνο για το άλλο τμήμα)</label>';
			}
			// name στο κουμπί: η φόρμα δεν παίρνει τη γραμμή γρήγορης «Αποθήκευσης», που θα έκανε χωρισμό χωρίς επιβεβαίωση.
			echo '<p><button class="sd-button" type="submit" name="go" value="1" onclick="return confirm(\'Χωρισμός σε χωριστά έντυπα ανά τμήμα;\');">Χωρισμός</button></p></form>';
		}
		echo '</details>';
	}

	private static function render_form( $id ) {
		$dep   = self::get( $id );
		$class = $dep ? SD_Data::get_class( $dep->class_id ) : null;
		if ( ! $dep || ! $class || ! self::can_view_dep( $dep ) ) {
			echo '<p class="sd-notice sd-error">Δεν έχετε πρόσβαση σε αυτή τη δράση.</p>';
			return;
		}
		$edit   = self::can_edit( $class, $dep );
		$issues = self::issues( $dep, $class );
		$ro     = $edit ? '' : ' disabled';

		echo '<p class="sd-back"><a href="' . esc_url( SD_Frontend::url( 'politis' ) ) . '">← Όλες οι δράσεις</a></p>';
		echo SD_Docs::grid( array( SD_Docs::f2( $dep ), SD_Docs::card( array( 'type' => 'f2p', 'id' => $dep->id, 'title' => 'Πρότυπο Ανάπτυξης Δράσης', 'sub' => 'Για την πλατφόρμα', 'state' => 'ready', 'pct' => 100 ) ) ), 'Τι βγαίνει από αυτή τη σελίδα' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<h2>Έντυπο 2 · ' . esc_html( SD_Data::class_label( $class ) ) . ': ' . esc_html( $dep->title ) . ' ' . self::badge( $dep->status ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<p class="sd-meta">Ηλικιακό επίπεδο ΠΣ: ' . esc_html( self::age_group( $class->grade ) ) . '</p>';
		$note = self::shared_note( $dep, $class );
		if ( $note ) {
			echo '<p class="sd-notice sd-ok">' . esc_html( $note ) . '</p>';
		}

		if ( 'epistrafike' === $dep->status && $dep->review_note ) {
			echo '<p class="sd-notice sd-error"><strong>Σχόλια ελέγχου:</strong> ' . nl2br( esc_html( $dep->review_note ) ) . '</p>';
		} elseif ( 'elegxthike' === $dep->status ) {
			echo '<p class="sd-notice sd-ok">Η δράση ελέγχθηκε' . ( $dep->review_note ? ': ' . esc_html( $dep->review_note ) : '.' ) . '</p>';
		}
		if ( $issues ) {
			echo '<section class="sd-card sd-issues"><h3>Έλεγχος</h3><ul>';
			foreach ( $issues as $i ) {
				echo '<li class="sd-issue-' . esc_attr( 'info' === $i[0] ? 'info' : $i[0] ) . '">' . esc_html( $i[1] ) . '</li>';
			}
			echo '</ul></section>';
		}

		self::render_theme( $dep, $class, $edit );

		SD_Ai::render_box( $dep, $class );
		if ( $edit ) {
			SD_AiField::mark( 'dep', $dep->id );
		}

		if ( $edit ) {
			SD_Frontend::draft_bar( 'Το Έντυπο 2', $dep->status );
			SD_Frontend::form_open( 'dep_save', ' data-stepper data-autosave="full"' );
			echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '">';
		} else {
			echo '<form class="sd-form" onsubmit="return false">';
		}

		/* Α. Στοιχεία */
		echo '<section class="sd-card"><h3>Α. Στοιχεία</h3>';
		echo '<label class="sd-block">Τίτλος δράσης (απλή περιγραφή) <input name="title" value="' . esc_attr( $dep->title ) . '"' . $ro . '></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<label><input type="checkbox" name="title_provisional" value="1"' . checked( $dep->title_provisional, 1, false ) . $ro . '> Ο τίτλος είναι προσωρινός (μέχρι τη Διερεύνηση με τους μαθητές)</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<fieldset class="sd-sub"><legend>Είδος δράσης</legend><div class="sd-checks">';
		foreach ( self::KINDS as $k => $l ) {
			echo '<label><input type="radio" name="kind" value="' . esc_attr( $k ) . '"' . checked( $dep->kind, $k, false ) . $ro . '> ' . esc_html( $l ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div></fieldset>';
		echo '<div class="sd-row"><label><input type="checkbox" name="kepea" value="1"' . checked( $dep->kepea, 1, false ) . $ro . '> Συνεργασία με ΚΕΠΕΑ / εγκεκριμένο πρόγραμμα</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<label class="sd-grow">Ποιο <input name="kepea_note" value="' . esc_attr( $dep->kepea_note ) . '"' . $ro . '></label></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<label class="sd-block">Έτοιμο πρόγραμμα (προαιρετικό): ΚΕΠΕΑ ή πρόταση της ΔΠΕ Φθιώτιδας <select name="program"' . $ro . '><option value="">—</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( self::programs() as $k => $p ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $dep->program, $k, false ) . '>' . esc_html( $p['label'] ) . '</option>';
		}
		echo '</select></label>';
		$sel = self::programs()[ $dep->program ] ?? null;
		if ( $sel && ! empty( $sel['url'] ) ) {
			echo '<p class="sd-help">Υλικό: <a href="' . esc_url( $sel['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $sel['title'] ) . '</a></p>';
		}
		echo '<p class="sd-help">Με πρόγραμμα ΚΕΠΕΑ σημειώνεται αυτόματα η συνεργασία. Τα προγράμματα με «Τοπ. Ιστορία / Τοπ. Γεωγραφία» μετρούν για την υποχρεωτική δράση, αν οι ώρες δοθούν στο αντίστοιχο μάθημα.</p>';
		echo '<label class="sd-block">Περίοδος υλοποίησης <input name="period" maxlength="100" value="' . esc_attr( $dep->period ) . '" placeholder="π.χ. Φεβρουάριος – Απρίλιος 2027"' . $ro . '></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<label class="sd-block">Συνεργαζόμενοι/ες εκπαιδευτικοί, τάξεις ή σχολεία<textarea name="partners" rows="2"' . $ro . '>' . esc_textarea( $dep->partners ) . '</textarea></label></section>'; // phpcs:ignore WordPress.Security.EscapeOutput

		$others = SD_Data::classes( (int) $class->year_id );
		if ( count( $others ) > 1 ) {
			$extra = self::extra_ids( $dep );
			echo '<section class="sd-card"><fieldset class="sd-field"><legend>Ένα κοινό έντυπο με άλλα τμήματα;</legend><p class="sd-help">Μόνο αν η δράση γίνεται πραγματικά ως μία, με τους ίδιους στόχους (π.χ. δύο τμήματα της ίδιας τάξης). Το Έντυπο 2 το συντάσσει αυτό το τμήμα. <strong>Αν κάθε τάξη έχει δικά της μαθήματα ή στόχους, μην τα σημειώσετε εδώ:</strong> κάθε τάξη φτιάχνει δική της δράση με τον ίδιο τίτλο και συνδέεται αυτόματα ως «Κοινό θέμα».</p><div class="sd-chips">';
			foreach ( $others as $c ) {
				if ( (int) $c->id === (int) $class->id ) {
					continue;
				}
				echo '<label class="sd-chip"><input type="checkbox" name="extra_classes[]" value="' . (int) $c->id . '"' . checked( in_array( (int) $c->id, $extra, true ), true, false ) . $ro . '><span>' . esc_html( SD_Data::class_label( $c ) ) . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div></fieldset></section>';
		}

		/* Β. ΣΒΑ */
		echo '<section class="sd-card" data-step="Θεματικό πεδίο (ΣΒΑ)"><h3>Β. Θεματικό πεδίο του Προγράμματος Σπουδών (ΣΒΑ)</h3><p class="sd-help">Ένα ή περισσότερα. Καταχωρίζεται στο myschool στο τέλος της χρονιάς.</p>';
		echo $edit ? '' : '<fieldset disabled>';
		self::checks( 'sdgs', self::SDGS, $dep->sdgs );
		echo '<p><strong>Ζήτημα ενεργού πολιτειότητας</strong> (ένα, για το Πρότυπο Ανάπτυξης Δράσεων)</p><div class="sd-checks">';
		foreach ( self::ZITIMATA as $k => $l ) {
			echo '<label><input type="radio" name="zitima" value="' . esc_attr( $k ) . '"' . checked( $dep->zitima, $k, false ) . '> ' . esc_html( $l ) . '</label>';
		}
		echo '</div>';
		echo $edit ? '' : '</fieldset>';
		echo '</section>';

		/* Γ. Σύνδεση */
		$actions = SD_Plans::year_actions( $class->year_id, $class->grade );
		$units   = SD_Workshops::units( SD_Workshops::form_of_class( $class->id ) );
		echo '<section class="sd-card" data-step="Σύνδεση με το σχολείο"><h3>Γ. Σύνδεση με τον προγραμματισμό του σχολείου</h3>';
		foreach ( array( 'action_id' => 'Σχέδιο Δράσης – ενέργεια (κύρια)', 'action2_id' => 'Δεύτερη σύνδεση (προαιρετική)' ) as $field => $label ) {
			echo '<label class="sd-block">' . esc_html( $label ) . ' <select name="' . esc_attr( $field ) . '"' . $ro . '><option value="0">Δεν συνδέεται</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $actions as $row ) {
				list( $p, $g, $a ) = $row;
				$text = trim( $p->code ) . ' › ' . ( $g->title ? $g->title : 'Στόχος ' . $g->ord ) . ' › ' . ( SD_Eval::ACTION_KINDS[ $a->kind ] ?? '' ) . ': ' . wp_html_excerpt( $a->description, 80, '…' );
				echo '<option value="' . (int) $a->id . '"' . selected( (int) $dep->$field, (int) $a->id, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select></label>';
		}
		echo '<label class="sd-block">Ενότητα Εργαστηρίων της τάξης (από το Έντυπο 1Α) <select name="f1a_unit"' . $ro . '><option value="0">—</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $units as $n => $u ) {
			$t = SD_Workshops::UNITS[ $n ] . ( $u->cycle ? ' · ' . SD_Workshops::CYCLES[ $u->cycle ] : '' ) . ( $u->title ? ' · ' . $u->title : '' );
			echo '<option value="' . (int) $n . '"' . selected( (int) $dep->f1a_unit, $n, false ) . '>' . esc_html( $t ) . '</option>';
		}
		echo '</select></label>';
		echo '<label class="sd-block">Σύντομη περιγραφή (2–3 γραμμές)<textarea name="description" rows="3"' . $ro . '>' . esc_textarea( $dep->description ) . '</textarea></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<label class="sd-block">Προσδοκώμενα μαθησιακά αποτελέσματα<textarea name="outcomes" rows="4"' . $ro . '>' . esc_textarea( $dep->outcomes ) . '</textarea></label></section>'; // phpcs:ignore WordPress.Security.EscapeOutput

		/* Δ. Κατανομή 10 ωρών */
		echo '<section class="sd-card" data-step="Οι 10 ώρες"><h3>Δ. Κατανομή των 10 διδακτικών ωρών</h3>';
		$ids    = self::class_ids( $dep );
		$shared = count( $ids ) > 1;
		if ( $shared ) {
			echo '<p class="sd-help">Κοινή δράση: κάθε τμήμα τη συνδέει με τα δικά του μαθήματα και κατανέμει τις δικές του 10 ώρες. Τους πίνακες μπορούν να τους συμπληρώσουν οι εκπαιδευτικοί όλων των τμημάτων.</p>';
		}
		$i = 0;
		foreach ( $ids as $cid ) {
			$cc = SD_Data::get_class( $cid );
			if ( ! $cc ) {
				continue;
			}
			$allowed = self::GRADE_SUBJECTS[ (int) $cc->grade ] ?? array();
			if ( $shared ) {
				echo '<h4>' . esc_html( SD_Data::class_label( $cc ) ) . '</h4>';
			}
			echo '<p class="sd-help">Μαθήματα της εγκυκλίου για την τάξη: ' . esc_html( implode( ', ', array_map( function ( $k ) {
				return SD_Citizen::SUBJECTS[ $k ];
			}, $allowed ) ) ) . '. Αν χρησιμοποιούνται ώρες Εργαστηρίων, χρειάζεται συνεννόηση με τον/την υπεύθυνο/η τους.</p>';
			$sum  = 'sum-hours-' . (int) $cid;
			echo '<table class="sd-table sd-hours" data-sum-target="' . esc_attr( $sum ) . '"><thead><tr><th>Μάθημα</th><th>Ενότητα / κεφάλαιο</th><th>Ώρες</th><th>Περίοδος</th></tr></thead><tbody>';
			$rows = self::rows_of( $dep, $cid );
			$n    = max( $shared ? 3 : 4, count( $rows ) + ( $edit ? 1 : 0 ) );
			for ( $j = 0; $j < $n; $j++, $i++ ) {
				$r = $rows[ $j ] ?? array( 'subject' => '', 'unit' => '', 'hours' => '', 'period' => '' );
				echo '<tr><td><input type="hidden" name="rows[' . $i . '][class]" value="' . (int) $cid . '"><select name="rows[' . $i . '][subject]"' . $ro . '><option value="">—</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( self::SUBJECTS as $k => $l ) {
					if ( in_array( $k, $allowed, true ) || 'allo' === $k || $r['subject'] === $k ) {
						echo '<option value="' . esc_attr( $k ) . '"' . selected( $r['subject'], $k, false ) . '>' . esc_html( $l ) . '</option>';
					}
				}
				echo '</select></td>';
				echo '<td><input name="rows[' . $i . '][unit]" value="' . esc_attr( $r['unit'] ) . '"' . $ro . '></td>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<td><input type="number" min="0" max="10" class="sd-num" data-sum="' . esc_attr( $sum ) . '" name="rows[' . $i . '][hours]" value="' . esc_attr( (string) $r['hours'] ) . '"' . $ro . '></td>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<td><input name="rows[' . $i . '][period]" value="' . esc_attr( $r['period'] ) . '"' . $ro . '></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tbody><tfoot><tr><th colspan="2">Σύνολο</th><th><span id="' . esc_attr( $sum ) . '">' . (int) self::hours_total( $dep, $cid ) . '</span> / 10</th><th></th></tr></tfoot></table>';
		}
		if ( $shared && $edit ) {
			echo '<p class="sd-help">Αν προσθέσετε τώρα νέο τμήμα στο «Συμμετέχουν και άλλα τμήματα», αποθηκεύστε για να εμφανιστεί ο πίνακάς του.</p>';
		}
		echo '</section>';

		/* Ε. Πεδίο */
		echo '<section class="sd-card" data-step="Πεδίο υλοποίησης"><h3>Ε. Πεδίο υλοποίησης</h3>' . ( $edit ? '' : '<fieldset disabled>' );
		echo '<p><strong>Χώρος</strong></p>';
		self::checks( 'places', self::PLACES, $dep->places );
		echo '<p><strong>Αποδέκτης της δράσης</strong></p>';
		self::checks( 'audience', self::AUDIENCE, $dep->audience );
		echo ( $edit ? '' : '</fieldset>' ) . '</section>';

		/* ΣΤ. Φάσεις */
		echo '<section class="sd-card" data-step="Φάσεις"><h3>ΣΤ. Φάσεις υλοποίησης</h3><table class="sd-table sd-stages"><thead><tr><th>Φάση</th><th>Ενδεικτικές δραστηριότητες / εργαλεία</th><th>Ώρες</th><th>Πότε</th></tr></thead><tbody>';
		foreach ( self::STAGES as $k => $l ) {
			$s = $dep->stage_arr[ $k ] ?? array( 'activities' => '', 'hours' => '', 'when' => '' );
			echo '<tr><th>' . esc_html( $l ) . '</th><td><textarea rows="2" name="stages[' . esc_attr( $k ) . '][activities]"' . $ro . '>' . esc_textarea( $s['activities'] ) . '</textarea></td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td><input type="number" min="0" max="10" class="sd-num" data-sum="sum-stages" name="stages[' . esc_attr( $k ) . '][hours]" value="' . esc_attr( (string) $s['hours'] ) . '"' . $ro . '></td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td><input name="stages[' . esc_attr( $k ) . '][when]" value="' . esc_attr( $s['when'] ) . '"' . $ro . '></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody><tfoot><tr><th colspan="2">Σύνολο</th><th><span id="sum-stages">' . (int) self::stages_total( $dep ) . '</span> / 10</th><th></th></tr></tfoot></table></section>';

		/* Ζ. Συνεργασίες */
		echo '<section class="sd-card" data-step="Συνεργασίες και διάχυση"><h3>Ζ. Συνεργασίες, επισκέψεις και διάχυση</h3>';
		echo '<label class="sd-block">Εκπαιδευτική επίσκεψη εκτός σχολείου (κενό = δεν προβλέπεται· αλλιώς υποβάλλεται Έντυπο 3)<textarea name="visit" rows="2"' . $ro . '>' . esc_textarea( $dep->visit ) . '</textarea></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<label class="sd-block">Φορέας / ομιλητής στο σχολείο (κενό = δεν προβλέπεται· αλλιώς Έντυπο 3)<textarea name="visitor" rows="2"' . $ro . '>' . esc_textarea( $dep->visitor ) . '</textarea></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo $edit ? '' : '<fieldset disabled>';
		echo '<p><strong>Τρόπος διάχυσης</strong></p>';
		self::checks( 'diffusion', self::DIFFUSION, $dep->diffusion );
		echo '<label class="sd-block">Άλλο <input name="diffusion_other" value="' . esc_attr( $dep->diffusion_other ) . '"></label>';
		echo '<p><strong>Τεκμήρια</strong></p>';
		self::checks( 'evidence', self::EVIDENCE, $dep->evidence );
		echo $edit ? '' : '</fieldset>';
		echo '</section>';

		echo '<section class="sd-card" data-step="Σημειώσεις AI"><h3>Σημειώσεις από τον βοηθό AI</h3><p class="sd-help">Επικολλήστε εδώ την απάντηση του εργαλείου AI, για να την έχετε δίπλα όσο συμπληρώνετε το έντυπο. Δεν εμφανίζεται στην εκτύπωση.</p>';
		echo '<textarea name="ai_notes" rows="6"' . $ro . '>' . esc_textarea( $dep->ai_notes ) . '</textarea></section>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( $edit ) {
			echo '<p><button class="sd-button" type="submit">Αποθήκευση εντύπου</button></p>';
		}
		echo '</form>';

		if ( $edit && in_array( $dep->status, array( 'proxeiro', 'epistrafike' ), true ) ) {
			echo '<section class="sd-card sd-final" id="ypovoli"><h3>Οριστική υποβολή</h3>';
			if ( self::has_errors( $issues ) ) {
				echo '<p>Η υποβολή γίνεται όταν διορθωθούν οι ελλείψεις του ελέγχου (αποθηκεύστε πρώτα).</p>';
			} else {
				SD_Frontend::form_open( 'dep_submit' );
				echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '"><p>Μετά την υποβολή το έντυπο κλειδώνει μέχρι τον έλεγχο.</p><button class="sd-button" type="submit" onclick="return confirm(\'Οριστική υποβολή του Εντύπου 2; Μετά κλειδώνει μέχρι τον έλεγχο.\');">Οριστική υποβολή στη Διεύθυνση</button></form>';
			}
			if ( 'proxeiro' === $dep->status || current_user_can( SD_Roles::CAP_MANAGE ) ) {
				SD_Frontend::form_open( 'dep_delete' );
				echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '"><p><button class="sd-button sd-danger sd-small" type="submit" onclick="return confirm(\'Διαγραφή της δράσης;\');">Διαγραφή δράσης</button></p></form>';
			}
			echo '</section>';
		} elseif ( current_user_can( SD_Roles::CAP_MANAGE ) ) {
			$keep = self::shared_duplicate( $dep->class_id, $dep->title, self::extra_ids( $dep ), $dep->id );
			echo '<details class="sd-card sd-field"' . ( $keep ? ' open' : '' ) . '><summary>Διαγραφή δράσης (Διεύθυνση)</summary>';
			if ( $keep ) {
				echo '<p class="sd-pill-fix" style="padding:.6em .8em;border-radius:8px">Υπάρχει και δεύτερο έντυπο για την ίδια κοινή δράση, που το συντάσσει το ' . esc_html( SD_Data::class_label( SD_Data::get_class( $keep->class_id ) ) ) . ''
				. ' (<a href="' . esc_url( SD_Frontend::url( 'politis', array( 'id' => (int) $keep->id ) ) ) . '">άνοιγμα</a>). Κρατήστε το πιο πλήρες. Αν διαγράψετε αυτό εδώ, οι επισκέψεις και τα σημεία του χάρτη που συνδέονται μαζί του περνούν στο άλλο.</p>';
			}
			echo '<p class="sd-help">Η διαγραφή είναι οριστική και χάνονται όλα τα στοιχεία αυτού του εντύπου' . ( self::extra_ids( $dep ) ? ', και για τα τμήματα που συμμετέχουν' : '' ) . '.</p>';
			SD_Frontend::form_open( 'dep_delete' );
			echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '"><button class="sd-button sd-danger sd-small" type="submit" onclick="return confirm(\'Οριστική διαγραφή της δράσης; Δεν αναιρείται.\');">Διαγραφή δράσης</button></form></details>';
		}

		if ( current_user_can( SD_Roles::CAP_REVIEW ) && in_array( $dep->status, array( 'ypovlithike', 'elegxthike' ), true ) && SD_Notify::review_gate( $dep->submitted_by, $dep->class_id, $dep->status ) ) {
			$sd_dec = SD_Frontend::decided_open( 'elegxthike' === $dep->status, $dep, 'Ελέγχθηκε' );
			echo '<section class="sd-card sd-review" id="apofasi"><h3>Η απόφασή σας</h3><p class="sd-help">Αν όλα είναι εντάξει, «Σημείωση ως ελεγμένο». Αν κάτι λείπει, γράψτε τι να διορθωθεί και πατήστε «Επιστροφή για διόρθωση»· ο/η εκπαιδευτικός θα πάρει email με το σχόλιό σας.</p>';
			SD_Frontend::form_open( 'dep_review' );
			echo '<input type="hidden" name="dep_id" value="' . (int) $dep->id . '">';
			echo '<label class="sd-block">Σχόλια (υποχρεωτικά για επιστροφή)<textarea name="review_note" rows="3">' . esc_textarea( $dep->review_note ) . '</textarea></label>';
			$ids = self::class_ids( $dep );
			if ( count( $ids ) > 1 ) {
				$gaps = array_values( array_filter( $ids, function ( $cid ) use ( $dep ) {
					return SD_Citizen::class_has_gaps( $dep, $cid );
				} ) );
				$pre  = $gaps ? $gaps : $ids;
				echo '<fieldset class="sd-field"><legend>Email σε (κοινή δράση)</legend><input type="hidden" name="notify_set" value="1"><div class="sd-chips sd-people">';
				foreach ( $ids as $cid ) {
					echo '<label class="sd-chip"><input type="checkbox" name="notify_classes[]" value="' . (int) $cid . '"' . checked( in_array( $cid, $pre, true ), true, false ) . '><span>' . esc_html( SD_Data::class_label( SD_Data::get_class( $cid ) ) ) . ( in_array( $cid, $gaps, true ) ? ' · έχει ελλείψεις' : '' ) . '</span></label>';
				}
				echo '</div><p class="sd-help">Προεπιλέγονται τα τμήματα με ελλείψεις. Το email το παίρνουν οι εκπαιδευτικοί των τμημάτων που είναι επιλεγμένα.</p></fieldset>';
			}
			echo '<p><button class="sd-button" type="submit" name="decision" value="ok">Σημείωση ως ελεγμένο</button> <button class="sd-button sd-danger" type="submit" name="decision" value="return">Επιστροφή για διόρθωση</button></p></form></section>';
			SD_Frontend::decided_close( $sd_dec );
		}
	}

	private static function render_print( $id ) {
		$dep   = self::get( $id );
		$class = $dep ? SD_Data::get_class( $dep->class_id ) : null;
		if ( ! $dep || ! $class || ! self::can_view( $class ) ) {
			echo '<p class="sd-notice sd-error">Δεν έχετε πρόσβαση σε αυτή τη δράση.</p>';
			return;
		}
		$year  = SD_Data::active_year();
		$owner = get_userdata( $dep->owner_id );
		$rows  = array(
			'Τάξη / Τμήμα'                 => SD_Data::class_label( $class ),
			'Υπεύθυνος/η εκπαιδευτικός'    => $owner ? $owner->display_name : '',
			'Συνεργαζόμενοι/ες'            => $dep->partners,
			'Ηλικιακό επίπεδο ΠΣ'          => self::age_group( $class->grade ),
			'Τίτλος δράσης'                => $dep->title . ( $dep->title_provisional ? ' (προσωρινός)' : '' ),
			'Είδος δράσης'                 => self::KINDS[ $dep->kind ] . ( $dep->kepea ? ' · Συνεργασία ΚΕΠΕΑ / πρόγραμμα: ' . $dep->kepea_note : '' ),
			'Θεματικά πεδία (ΣΒΑ)'         => implode( ', ', self::labels( $dep->sdgs, self::SDGS ) ),
			'Σύντομη περιγραφή'            => $dep->description,
			'Προσδοκώμενα αποτελέσματα'    => $dep->outcomes,
			'Χώρος'                        => implode( ', ', self::labels( $dep->places, self::PLACES ) ),
			'Αποδέκτης'                    => implode( ', ', self::labels( $dep->audience, self::AUDIENCE ) ),
			'Επίσκεψη εκτός σχολείου'      => $dep->visit ? $dep->visit : 'Δεν προβλέπεται',
			'Φορέας / ομιλητής στο σχολείο' => $dep->visitor ? $dep->visitor : 'Δεν προβλέπεται',
			'Διάχυση'                      => implode( ', ', array_filter( array_merge( self::labels( $dep->diffusion, self::DIFFUSION ), array( $dep->diffusion_other ) ) ) ),
			'Τεκμήρια'                     => implode( ', ', self::labels( $dep->evidence, self::EVIDENCE ) ),
		);
		echo '<div class="sd-print"><p class="sd-noprint"><button class="sd-button" type="button" onclick="window.print()">Εκτύπωση / Αποθήκευση ως PDF</button> <a class="sd-button" href="' . esc_url( SD_Exports::url( 'f2', $dep->id ) ) . '">Λήψη σε Word</a></p>';
		echo '<p><strong>' . esc_html( SD_Frontend::school_name() ) . '</strong></p><h2>ΕΝΤΥΠΟ 2 – Σχεδιασμός Δράσης Ενεργού Πολίτη</h2><p>Βάσει του Προτύπου της εγκυκλίου 128360/ΓΔ4/28-09-2026 · Σχολικό έτος ' . esc_html( $year ? $year->label : '' ) . '</p>';
		echo '<table class="sd-print-table"><tbody>';
		foreach ( $rows as $k => $v ) {
			echo '<tr><th>' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( (string) $v ) ) . '</td></tr>';
		}
		echo '</tbody></table><h3>Κατανομή των 10 διδακτικών ωρών</h3><table class="sd-print-table"><thead><tr><th>Μάθημα</th><th>Ενότητα / κεφάλαιο</th><th>Ώρες</th><th>Περίοδος</th></tr></thead><tbody>';
		foreach ( self::hours_print_rows( $dep ) as $r ) {
			$tot = 0 === strpos( $r[0], 'ΣΥΝΟΛΟ' );
			echo $tot ? '<tr><th colspan="2">' . esc_html( $r[0] ) . '</th><th>' . esc_html( $r[2] ) . '</th><td></td></tr>' : '<tr><td>' . esc_html( $r[0] ) . '</td><td>' . esc_html( $r[1] ) . '</td><td>' . esc_html( $r[2] ) . '</td><td>' . esc_html( $r[3] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
		echo '<h3>Φάσεις υλοποίησης</h3><table class="sd-print-table"><thead><tr><th>Φάση</th><th>Δραστηριότητες / εργαλεία</th><th>Ώρες</th><th>Πότε</th></tr></thead><tbody>';
		foreach ( self::STAGES as $k => $l ) {
			$s = $dep->stage_arr[ $k ] ?? array( 'activities' => '', 'hours' => 0, 'when' => '' );
			echo '<tr><th>' . esc_html( $l ) . '</th><td>' . nl2br( esc_html( $s['activities'] ) ) . '</td><td>' . (int) $s['hours'] . '</td><td>' . esc_html( $s['when'] ) . '</td></tr>';
		}
		echo '<tr><th colspan="2">ΣΥΝΟΛΟ</th><th>' . (int) self::stages_total( $dep ) . '</th><td></td></tr></tbody></table>';
		$sub = $dep->submitted_at ? mysql2date( 'd/m/Y', $dep->submitted_at ) : '…… / …… / 20……';
		echo '<p>Ημερομηνία υποβολής: ' . esc_html( $sub ) . '</p><p>Ο/Η εκπαιδευτικός (ονοματεπώνυμο – υπογραφή):</p></div>';
	}

	/** Μπλοκ για το Word: ίδια διάταξη με την εκτυπώσιμη μορφή. */
	public static function doc_blocks( $dep ) {
		$class = SD_Data::get_class( $dep->class_id );
		$year  = SD_Data::active_year();
		$owner = get_userdata( $dep->owner_id );
		$kv    = array(
			array( 'Τάξη / Τμήμα', $class ? SD_Data::class_label( $class ) : '' ),
			array( 'Υπεύθυνος/η εκπαιδευτικός', $owner ? $owner->display_name : '' ),
			array( 'Συνεργαζόμενοι/ες', $dep->partners ),
			array( 'Ηλικιακό επίπεδο ΠΣ', $class ? self::age_group( $class->grade ) : '' ),
			array( 'Τίτλος δράσης', $dep->title . ( $dep->title_provisional ? ' (προσωρινός)' : '' ) ),
			array( 'Είδος δράσης', ( self::KINDS[ $dep->kind ] ?? '' ) . ( $dep->kepea ? ' · Συνεργασία ΚΕΠΕΑ / πρόγραμμα: ' . $dep->kepea_note : '' ) ),
			array( 'Θεματικά πεδία (ΣΒΑ)', implode( ', ', self::labels( $dep->sdgs, self::SDGS ) ) ),
			array( 'Σύντομη περιγραφή', $dep->description ),
			array( 'Προσδοκώμενα αποτελέσματα', $dep->outcomes ),
			array( 'Χώρος', implode( ', ', self::labels( $dep->places, self::PLACES ) ) ),
			array( 'Αποδέκτης', implode( ', ', self::labels( $dep->audience, self::AUDIENCE ) ) ),
			array( 'Επίσκεψη εκτός σχολείου', $dep->visit ? $dep->visit : 'Δεν προβλέπεται' ),
			array( 'Φορέας / ομιλητής στο σχολείο', $dep->visitor ? $dep->visitor : 'Δεν προβλέπεται' ),
			array( 'Διάχυση', implode( ', ', array_filter( array_merge( self::labels( $dep->diffusion, self::DIFFUSION ), array( $dep->diffusion_other ) ) ) ) ),
			array( 'Τεκμήρια', implode( ', ', self::labels( $dep->evidence, self::EVIDENCE ) ) ),
		);
		$hours = self::hours_print_rows( $dep );
		$stages  = array();
		foreach ( self::STAGES as $k => $l ) {
			$st       = $dep->stage_arr[ $k ] ?? array( 'activities' => '', 'hours' => 0, 'when' => '' );
			$stages[] = array( $l, (string) ( $st['activities'] ?? '' ), (string) (int) ( $st['hours'] ?? 0 ), (string) ( $st['when'] ?? '' ) );
		}
		$stages[] = array( 'ΣΥΝΟΛΟ', '', (string) self::stages_total( $dep ), '' );
		return array(
			array( 'p', SD_Frontend::school_name(), true ),
			array( 'title', 'ΕΝΤΥΠΟ 2 – Σχεδιασμός Δράσης Ενεργού Πολίτη' ),
			array( 'p', 'Βάσει του Προτύπου της εγκυκλίου 128360/ΓΔ4/28-09-2026 · Σχολικό έτος ' . ( $year ? $year->label : '' ) ),
			array( 'kv', $kv ),
			array( 'h', 'Κατανομή των 10 διδακτικών ωρών' ),
			array( 'table', array( 'Μάθημα', 'Ενότητα / κεφάλαιο', 'Ώρες', 'Περίοδος' ), $hours, array( 0.3, 0.4, 0.1, 0.2 ) ),
			array( 'h', 'Φάσεις υλοποίησης' ),
			array( 'table', array( 'Φάση', 'Δραστηριότητες / εργαλεία', 'Ώρες', 'Πότε' ), $stages, array( 0.28, 0.47, 0.08, 0.17 ), true ),
			array( 'p', 'Ημερομηνία υποβολής: ' . ( $dep->submitted_at ? mysql2date( 'd/m/Y', $dep->submitted_at ) : '…… / …… / 20……' ) ),
			array( 'p', 'Ο/Η εκπαιδευτικός (ονοματεπώνυμο – υπογραφή):' ),
		);
	}

	/** Μπλοκ για Word στη μορφή του «Προτύπου Ανάπτυξης Δράσεων Ενίσχυσης της Ενεργού Πολιτειότητας». */
	public static function proto_blocks( $dep ) {
		$class  = SD_Data::get_class( $dep->class_id );
		$lessons = array();
		$multi   = count( self::class_ids( $dep ) ) > 1;
		foreach ( $dep->hours_arr as $r ) {
			$lessons[] = ( $multi ? SD_Data::class_label( SD_Data::get_class( (int) ( $r['class'] ?? 0 ) ? (int) $r['class'] : (int) $dep->class_id ) ) . ': ' : '' ) . ( self::SUBJECTS[ $r['subject'] ] ?? '' ) . ( '' !== (string) ( $r['unit'] ?? '' ) ? ' – ' . $r['unit'] : '' ) . ' (' . (int) ( $r['hours'] ?? 0 ) . ' ώρ.' . ( '' !== (string) ( $r['period'] ?? '' ) ? ', ' . $r['period'] : '' ) . ')';
		}
		if ( $dep->f1a_unit && $class ) {
			$u = SD_Workshops::units( SD_Workshops::form_of_class( $class->id ) )[ (int) $dep->f1a_unit ] ?? null;
			if ( $u && $u->cycle ) {
				$lessons[] = 'Εργαστήρια Δεξιοτήτων: ' . SD_Workshops::CYCLES[ $u->cycle ] . ' – ' . SD_Workshops::class_subtheme( $class, $u->cycle ) . ( $u->title ? ' («' . $u->title . '»)' : '' ) . ' · ' . SD_Workshops::UNITS[ (int) $dep->f1a_unit ];
			}
		}
		$b = array(
			array( 'p', SD_Frontend::school_name() . ' · Τάξη ' . ( $class ? SD_Data::class_label( $class ) : '' ), true ),
			array( 'title', 'Πρότυπο Ανάπτυξης Δράσεων Ενίσχυσης της Ενεργού Πολιτειότητας' ),
			array(
				'kv',
				array(
					array( '1. Τίτλος Δράσης', $dep->title ),
					array( '2. Επίπεδο', $class ? self::age_group( $class->grade ) : '' ),
					array( '3. Θεματικό Πεδίο', 'Θεματικά πεδία ΠΣ (ΣΒΑ): ' . self::sdg_text( $dep->sdgs ) . "\nΖήτημα ενεργού πολιτειότητας: " . ( self::ZITIMATA[ $dep->zitima ] ?? '' ) ),
					array( '4. Σύντομη περιγραφή της Δράσης', $dep->description ),
					array( '5. Μάθημα ή τομέας του Εργαστηρίου Δεξιοτήτων που εντάσσεται', implode( "\n", $lessons ) ),
					array( '6. Προσδοκώμενα Μαθησιακά Αποτελέσματα', $dep->outcomes ),
					array( '7. Πεδίο Υλοποίησης', implode( ', ', self::labels( $dep->places, self::PLACES ) ) ),
				),
			),
			array( 'h', '8. Φάσεις Υλοποίησης' ),
		);
		$n    = 0;
		$rows = array();
		foreach ( self::STAGES as $k => $l ) {
			$n++;
			$s      = $dep->stage_arr[ $k ] ?? array();
			$name   = preg_replace( '/^\d+\.\s*/u', '', $l );
			$rows[] = array( '8.' . $n . '. ' . $name . ' (' . (int) ( $s['hours'] ?? 0 ) . ' διδ. ώρες)', (string) ( $s['activities'] ?? '' ) . ( '' !== (string) ( $s['when'] ?? '' ) ? "\nΠότε: " . $s['when'] : '' ) );
		}
		$b[] = array( 'kv', $rows );
		return $b;
	}

	/** Για την αρχική: δράσεις των τμημάτων του χρήστη. */
	public static function dashboard_rows( $year ) {
		$out = array();
		foreach ( SD_Data::classes_of_user( get_current_user_id(), $year->id ) as $c ) {
			$out[] = array( $c, self::of_class( $c->id ) );
		}
		return $out;
	}

	public static function status_badge( $status ) {
		return self::badge( $status );
	}
}
