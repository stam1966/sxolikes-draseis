<?php
/**
 * Πρακτικά Συλλόγου Διδασκόντων και προσκλήσεις προς τουριστικά/μεταφορικά γραφεία
 * για τις επισκέψεις (Έντυπο 3). Μόνο για τη Διεύθυνση.
 *
 * - Ένα πρακτικό για μία ή περισσότερες επισκέψεις (με επιλογή).
 * - Μία πρόσκληση υποβολής προσφορών για κάθε επίσκεψη με λεωφορείο.
 * Το κείμενο φτιάχνεται πάντα από πρότυπο με τα στοιχεία της εφαρμογής (χωρίς κόστος).
 * Με AI (αν η Διεύθυνση έχει ρυθμίσει υπηρεσία) γίνεται πιο στρωτό· αλλιώς δίνεται
 * έτοιμο prompt για δωρεάν εργαλείο AI. Το αποτέλεσμα διορθώνεται και κατεβαίνει σε Word.
 * Δεν στέλνονται ονόματα μαθητών (δεν υπάρχουν στα αιτήματα).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SD_Praktika {

	const KINDS = array(
		'praktiko'  => 'Πρακτικό Συλλόγου Διδασκόντων',
		'prosklisi' => 'Πρόσκληση εκδήλωσης ενδιαφέροντος (τουριστικά γραφεία)',
		'epanaprosklisi' => 'Επαναπρόσκληση (όταν η πρώτη βγήκε άγονη)',
	);

	private static function draft_key() {
		return 'sd_prak_' . get_current_user_id();
	}

	public static function url( $args = array() ) {
		return SD_Frontend::url( 'praxeis', $args );
	}

	/* =================== Κείμενα από πρότυπο =================== */

	/*
	 * Νομική βάση (ελέγχθηκε στο κείμενο της ΥΑ, Δεκέμβριος 2026· τα υπόλοιπα από
	 * τα υποδείγματα της Διεύθυνσης):
	 * - ΥΑ Φ.12/109328/Δ1/19-08-2026 (Β΄ 5344/31-08-2026): άρθρα 4 (εκπαιδευτική), 5 (διδακτική),
	 *   7 (προγράμματα/ΚΕΠΕΑ), 8 (ημερήσια), 14 παρ. 2 και 4 (πράξη Συλλόγου, 5 ημέρες πριν,
	 *   περιεχόμενο), 15 παρ. 4 (κατάθεση στη Δ/νση 5 εργάσιμες πριν), 19 παρ. 1 (γονείς),
	 *   21 (τουριστικά γραφεία, δικαιολογητικά παρ. 2), 22 (μετακίνηση χωρίς διανυκτέρευση:
	 *   πρόσκληση 5 εργάσιμες πριν τη λήξη, επιλογή από τον Σύλλογο).
	 * - Σύγκληση: άρθρο 15 π.δ. 79/2017· άρθρα 37–39 ΥΑ Φ.353.1/324/105657/Δ1/8-10-2002.
	 * - Τρίτοι στο σχολείο: παρ. 2 και 12 άρθρου 16 π.δ. 79/2017· παρ. 3 άρθρου 87 ν. 4823/2021.
	 * - Εγκύκλιος λειτουργίας Φ7/117148/Δ1/8-9-2026: παρ. Β.6 (εκτός σχολείου), Α.13.γ΄ (στο σχολείο).
	 */
	const YA        = 'υπό στοιχεία Φ.12/109328/Δ1/19-08-2026 ΥΑ (Β΄ 5344/31-08-2026) «Εκπαιδευτικές δράσεις εκτός σχολικής μονάδας μαθητών/τριών Πρωτοβάθμιας Εκπαίδευσης δημόσιων και ιδιωτικών σχολείων»';
	const YA_SHORT  = 'ΥΑ Φ.12/109328/Δ1/19-08-2026 (Β΄ 5344/31-08-2026)';
	const EGKYKLIOS = 'υπό στοιχεία Φ7/117148/Δ1/8-9-2026 εγκυκλίου του ΥΠΑΙΘΑ «Λειτουργία Δημοτικών Σχολείων για το σχολικό έτος 2026-2027»';
	/** Είδος → [άρθρο της ΥΑ με τον τίτλο του, γενική για το θέμα της πράξης]. */
	const KIND_ART  = array(
		'ekpaideftiki' => array( 'το άρθρο 4 «Εκπαιδευτικές επισκέψεις»', 'εκπαιδευτικής επίσκεψης' ),
		'didaktiki'    => array( 'το άρθρο 5 «Διδακτικές επισκέψεις»', 'διδακτικής επίσκεψης' ),
		'programma'    => array( 'το άρθρο 7 «Εκπαιδευτικές επισκέψεις στο πλαίσιο εγκεκριμένων εκπαιδευτικών προγραμμάτων σχολικών δραστηριοτήτων και επισκέψεις σε Κέντρα Καινοτομίας»', 'εκπαιδευτικής επίσκεψης στο πλαίσιο εγκεκριμένου προγράμματος' ),
		'imerisia'     => array( 'το άρθρο 8 «Ημερήσιες Εκπαιδευτικές Επισκέψεις»', 'ημερήσιας εκπαιδευτικής επίσκεψης' ),
		'allo'         => array( 'το άρθρο 3 «Τύποι εκπαιδευτικών δράσεων εκτός σχολικής μονάδας»', 'εκπαιδευτικής δράσης εκτός σχολικής μονάδας' ),
	);

	/** Στοιχεία του σχολείου για επικεφαλίδες (αποθηκεύονται στη βάση, όχι στον κώδικα). */
	const OPT_SCHOOL = 'sd_prak_school';

	public static function school() {
		$v = get_option( self::OPT_SCHOOL, array() );
		return array_merge(
			array(
				'town'     => '',
				'room'     => 'στο γραφείο εκπαιδευτικών',
				'address'  => '',
				'tk'       => '',
				'phone'    => '',
				'email'    => '',
				'info'     => '',
				'director' => wp_get_current_user()->display_name,
				'periferia' => 'ΠΕΡΙΦΕΡΕΙΑΚΗ Δ/ΝΣΗ Α/ΘΜΙΑΣ & Β/ΘΜΙΑΣ ΕΚΠ/ΣΗΣ ……………',
				'dipe'     => 'Δ/ΝΣΗ Π.Ε. ……………',
			),
			is_array( $v ) ? array_filter( $v, 'strlen' ) : array()
		);
	}

	private static function d( $date ) {
		return $date ? date_i18n( 'l j F Y', strtotime( $date ) ) : '[ημερομηνία]';
	}

	private static function dm( $date ) {
		return $date ? mysql2date( 'd-m-Y', $date ) : '[ημερομηνία]';
	}

	private static function b( $v, $ph = '………' ) {
		return '' !== trim( (string) $v ) ? $v : '[' . $ph . ']';
	}

	private static function names( $r ) {
		$lead = $r->leader_id ? get_userdata( (int) $r->leader_id ) : null;
		$esc  = array();
		foreach ( SD_Requests::escort_ids( $r ) as $uid ) {
			$u = get_userdata( $uid );
			if ( $u && (int) $uid !== (int) $r->leader_id ) {
				$esc[] = $u->display_name;
			}
		}
		if ( '' !== trim( (string) $r->escorts ) ) {
			$esc[] = trim( $r->escorts );
		}
		return array( $lead ? $lead->display_name : '', $esc );
	}

	private static function links( $r ) {
		$class = SD_Data::get_class( $r->class_id );
		list( $head ) = SD_Requests::rows( $r, $class );
		foreach ( $head as $kv ) {
			if ( 'Εντάσσεται σε' === $kv[0] ) {
				return array_filter( array_map( 'trim', explode( "\n", (string) $kv[1] ) ) );
			}
		}
		return array();
	}

	/** Εισαγωγή πράξης όπως στο υπόδειγμα του σχολείου. */
	private static function intro( $no, $title, $f ) {
		$s   = self::school();
		$sch = SD_Frontend::school_name();
		$L   = array();
		$L[] = '# ΠΡΑΞΗ: ' . $no . '/' . ( $f['date'] ? self::dm( $f['date'] ) : '[ημερομηνία]' );
		$L[] = '## ΘΕΜΑ: «' . $title . '»';
		$L[] = 'Στη ' . self::b( $s['town'], 'τόπος' ) . ' και ' . $s['room'] . ' του σχολείου (' . $sch . '), σήμερα ' . ( $f['date'] ? self::d( $f['date'] ) : '[ημέρα και ημερομηνία]' ) . ' και ώρα ' . self::b( $f['time'] ) . ', ο Σύλλογος Διδασκόντων/ουσών συνήλθε σε συνεδρίαση. Ο Σύλλογος αποτελείται από τους/τις:';
		$L[] = '[ονοματεπώνυμα μελών του Συλλόγου]';
		$L[] = 'Η συνεδρίαση έγινε ύστερα από πρόσκληση του Διευθυντή της σχολικής μονάδας, σύμφωνα με το άρθρο 15 του π.δ. 79/2017 (Α΄ 109) και τα άρθρα 37, 38 και 39 της υπό στοιχεία Φ.353.1/324/105657/Δ1/8-10-2002 ΥΑ (Β΄ 1340). Ο Σύλλογος ασχολήθηκε με το παραπάνω θέμα.';
		return $L;
	}

	private static function closing() {
		return array(
			'Για τον σκοπό αυτό συντάχθηκε η παρούσα πράξη και, αφού αναγνώστηκε, υπογράφεται όπως ακολουθεί.',
			'Ο ΔΙΕΥΘΥΝΤΗΣ ΤΟΥ ΣΧΟΛΕΙΟΥ                                        Ο ΣΥΛΛΟΓΟΣ ΔΙΔΑΣΚΟΝΤΩΝ/ΟΥΣΩΝ',
		);
	}

	/** Μία πράξη για ένα αίτημα (Μέρος Α: επίσκεψη· Μέρος Β: φορέας στο σχολείο). */
	private static function praxi( $r, $no, $f ) {
		$cls  = SD_Requests::classes_label( $r );
		$many = count( SD_Requests::extra_ids( $r ) ) > 0;
		list( $lead, $esc ) = self::names( $r );
		$links = self::links( $r );
		if ( 'A' === $r->part ) {
			$kind  = $r->a_kind ? ( SD_Requests::A_KINDS[ $r->a_kind ] ?? '' ) : '';
			$art   = self::KIND_ART[ $r->a_kind ] ?? self::KIND_ART['allo'];
			$tr    = array( 'pezi' => 'Πεζή', 'leoforeio' => 'Με μισθωμένο λεωφορείο', 'allo' => 'Με ' . ( $r->transport_other ? $r->transport_other : '[μέσο]' ) )[ $r->transport ] ?? '[………]';
			$L     = self::intro( $no, 'Πραγματοποίηση ' . $art[1] . ' ' . ( $many ? 'των τμημάτων ' : 'του τμήματος ' ) . $cls . ' – ' . self::b( $r->destination, 'προορισμός' ), $f );
			$L[]   = 'Ο Διευθυντής ενημέρωσε τον Σύλλογο ότι για τις εκπαιδευτικές δράσεις εκτός σχολικής μονάδας ισχύουν τα εξής:';
			$L[]   = '- η ' . self::YA . ', και ειδικότερα ' . $art[0] . ' και το άρθρο 14 (λήψη απόφασης του Συλλόγου Διδασκόντων τουλάχιστον πέντε (5) ημέρες πριν από την πραγματοποίηση)·';
			$L[]   = '- η παρ. Β.6 της ' . self::EGKYKLIOS . '.';
			$L[]   = 'Ο Σύλλογος, ύστερα από συζήτηση,';
			$L[]   = '**αποφασίζει [ομόφωνα / κατά πλειοψηφία]** την πραγματοποίηση της δράσης με τα εξής στοιχεία (παρ. 4 του άρθρου 14 της ανωτέρω ΥΑ):';
			$L[]   = '- **Προορισμός:** ' . self::b( $r->destination );
			$L[]   = '- **Σκοπός και αιτιολόγηση του προορισμού:** ' . self::b( trim( (string) $r->purpose ) );
			if ( $links ) {
				$L[] = '- **Σύνδεση με το εκπαιδευτικό πρόγραμμα:** ' . implode( '· ', $links );
			}
			$L[] = '- **Ημερομηνία:** ' . self::d( $r->event_date );
			$L[] = '- **Ώρα αναχώρησης και επιστροφής:** ' . self::b( $r->time_from ) . ' – ' . self::b( $r->time_to );
			$L[] = '- **Τάξεις/τμήματα:** ' . $cls . ' · **Μαθητές/τριες που συμμετέχουν:** ' . ( $r->students_part ? (int) $r->students_part : '[………]' ) . ( $r->students_total ? ' από ' . (int) $r->students_total : '' );
			$L[] = '- **Υπεύθυνος/η εκπαιδευτικός:** ' . self::b( $lead, 'ονοματεπώνυμο, εκπαιδευτικός πλήρους ωραρίου' );
			$L[] = '- **Συνοδοί εκπαιδευτικοί:** ' . ( $esc ? implode( ', ', $esc ) : '[………]' );
			$L[] = '- **Τρόπος μετακίνησης:** ' . $tr;
			$L[] = '- **Αναλυτικό πρόγραμμα:** [ώρες, ενδιάμεσες στάσεις, μεταφορικό μέσο]';
			$L[] = '- **Κόστος ανά μαθητή/τρια:** [………]';
			if ( 'leoforeio' === $r->transport ) {
				$L[] = 'Για τη μεταφορά, ο Διευθυντής αναρτά στην ιστοσελίδα του σχολείου πρόσκληση εκδήλωσης ενδιαφέροντος, σύμφωνα με το άρθρο 22 της ανωτέρω ΥΑ. Την πλέον συμφέρουσα προσφορά την επιλέγει ο Σύλλογος Διδασκόντων/ουσών με αιτιολογημένη απόφαση.';
			}
			$L[] = 'Οι γονείς/κηδεμόνες ενημερώνονται τουλάχιστον πέντε (5) ημέρες πριν και δίνουν υπεύθυνη δήλωση συναίνεσης (άρθρο 19 παρ. 1 της ανωτέρω ΥΑ). Αντίγραφο της παρούσας και το πρόγραμμα κατατίθενται στη Διεύθυνση Π.Ε. τουλάχιστον πέντε (5) εργάσιμες ημέρες πριν από την πραγματοποίηση (άρθρο 15 παρ. 4).';
			$L[] = 'Η δράση πραγματοποιείται με την τήρηση των προϋποθέσεων και της διαδικασίας της ανωτέρω ΥΑ, με ευθύνη του Διευθυντή και των συνοδών εκπαιδευτικών, και καταχωρίζεται στο Ημερολόγιο Σχολικής Ζωής.';
		} else {
			$L   = self::intro( $no, 'Σύμφωνη γνώμη για δράση με παρουσία φορέα/ομιλητή στο σχολείο – ' . ( $many ? 'τμήματα ' : 'τμήμα ' ) . $cls, $f );
			$L[] = 'Ο Διευθυντής ενημέρωσε τον Σύλλογο για το θεσμικό πλαίσιο:';
			$L[] = '- **Δράσεις και παρουσία τρίτων στο σχολείο.** Σύμφωνα με τις παρ. 2 και 12 του άρθρου 16 του π.δ. 79/2017 (Α΄ 109), όπως τροποποιήθηκε με το άρθρο 23 του ν. 4559/2018 (Α΄ 142), η παρουσία τρίτων προσώπων στο σχολείο κατά τη διάρκεια του διδακτικού ωραρίου προϋποθέτει τη σύμφωνη γνώμη του Συλλόγου Διδασκόντων/ουσών και την ενημέρωση του/της Προϊσταμένου/ης Εκπαιδευτικών Θεμάτων.';
			$L[] = '- **Έγκριση δράσεων.** Σύμφωνα με την παρ. 3 του άρθρου 87 του ν. 4823/2021 (Α΄ 136), όπως τροποποιήθηκε με το άρθρο 73 του ν. 5128/2024 (Α΄ 118), οι δράσεις εγκρίνονται από τον Διευθυντή, με κοινοποίηση στον/στην Επόπτη/τρια Ποιότητας της Εκπαίδευσης.';
			$L[] = '- **Εγκύκλιος λειτουργίας.** Ισχύει η παρ. Α.13.γ΄ της ' . self::EGKYKLIOS . '.';
			$L[] = 'Ο Σύλλογος, ύστερα από συζήτηση,';
			$L[] = '**αποφασίζει [ομόφωνα / κατά πλειοψηφία]** την υλοποίηση της δράσης με τα παρακάτω στοιχεία. Η απόφαση αποτελεί και τη σύμφωνη γνώμη του Συλλόγου για την παρουσία τρίτων στο σχολείο.';
			$L[] = '- **Φορέας / ομιλητής:** ' . self::b( $r->b_person ) . ( $r->b_role ? ' (' . $r->b_role . ')' : '' );
			$L[] = '- **Τάξεις/τμήματα:** ' . $cls;
			$L[] = '- **Ημερομηνία, ώρα και διάρκεια:** ' . self::d( $r->event_date ) . ( $r->b_when ? ', ' . $r->b_when : ', [ώρα και διάρκεια]' );
			$L[] = '- **Θέμα:** ' . self::b( trim( (string) $r->b_topic ) );
			$L[] = '- **Σύνδεση με το εκπαιδευτικό πρόγραμμα:** ' . ( $links ? implode( '· ', $links ) : '' ) . ( trim( (string) $r->b_link ) ? ( $links ? '. ' : '' ) . trim( $r->b_link ) : ( $links ? '' : '[………]' ) );
			$L[] = 'Ο/Η εκπαιδευτικός του τμήματος παραμένει στην τάξη κατά τη διάρκεια της δράσης και δεν δίνονται στοιχεία μαθητών/τριών. Ενημερώνεται ο/η Προϊστάμενος/η Εκπαιδευτικών Θεμάτων. Ο Διευθυντής εγκρίνει την υλοποίηση της δράσης και την κοινοποιεί στον/στην Επόπτη/τρια Ποιότητας της Εκπαίδευσης. Η δράση καταχωρίζεται στο Ημερολόγιο Σχολικής Ζωής.';
		}
		return array_merge( $L, self::closing() );
	}

	/** Πράξεις: μία ανά αίτημα (προτείνεται, για τα αποσπάσματα) ή όλες σε μία. */
	public static function template_praktiko( $reqs, $f ) {
		$base = (int) preg_replace( '/\D/', '', (string) $f['no'] );
		if ( ! empty( $f['together'] ) && count( $reqs ) > 1 ) {
			$L = self::intro( $f['no'] ? $f['no'] . 'η' : '[..]η', 'Προγραμματισμός εκπαιδευτικών δράσεων', $f );
			$n = 0;
			foreach ( $reqs as $r ) {
				$one = self::praxi( $r, '', $f );
				// Από την ατομική πράξη κρατάμε μόνο το σώμα (χωρίς εισαγωγή και υπογραφές).
				$body = array_slice( $one, 5, count( $one ) - 7 );
				$L[]  = '## ' . ( ++$n ) . 'η δράση';
				$L    = array_merge( $L, $body );
			}
			return implode( "\n\n", array_merge( $L, self::closing() ) );
		}
		$out = array();
		$i   = 0;
		foreach ( $reqs as $r ) {
			$no    = $base ? ( $base + $i ) . 'η' : '[..' . ( $i ? '+' . $i : '' ) . ']η';
			$out[] = implode( "\n\n", self::praxi( $r, $no, $f ) );
			$i++;
		}
		return implode( "\n\n---\n\n", $out );
	}

	/** Επικεφαλίδα εγγράφου του σχολείου. */
	private static function letterhead( $prot ) {
		$s = self::school();
		return array(
			'ΕΛΛΗΝΙΚΗ ΔΗΜΟΚΡΑΤΙΑ',
			'ΥΠΟΥΡΓΕΙΟ ΠΑΙΔΕΙΑΣ, ΘΡΗΣΚΕΥΜΑΤΩΝ ΚΑΙ ΑΘΛΗΤΙΣΜΟΥ',
			$s['periferia'],
			$s['dipe'],
			SD_Frontend::school_name(),
			self::b( $s['town'], 'τόπος' ) . ', ' . mysql2date( 'd/m/Y', current_time( 'mysql' ) ) . ' · Αριθμ. Πρωτ.: ' . self::b( $prot ),
			'Ταχ. Δ/νση: ' . self::b( $s['address'] ) . ' · Τ.Κ. – Πόλη: ' . self::b( $s['tk'] ) . ' · Πληροφορίες: ' . self::b( $s['info'] ) . ' · Τηλέφωνο: ' . self::b( $s['phone'] ) . ' · Ηλεκτρ. Ταχυδρομείο: ' . self::b( $s['email'] ),
			'ΠΡΟΣ: Ενδιαφερόμενα τουριστικά γραφεία',
		);
	}

	public static function template_prosklisi( $reqs, $f, $again = false ) {
		$s   = self::school();
		$sch = SD_Frontend::school_name();
		$out = array();
		foreach ( $reqs as $r ) {
			list( $lead, $esc ) = self::names( $r );
			$escorts = ( $lead ? 1 : 0 ) + count( $esc );
			$praxi   = $r->praxi_no ? $r->praxi_no . '/' . self::dm( $r->praxi_date ) : '[……/……-……-……]';
			$dest    = self::b( $r->destination, 'προορισμός' );
			$L       = self::letterhead( $f['prot'] );
			$L[]     = '## Θέμα: «' . ( $again ? 'Επαναπρόσκληση' : 'Πρόσκληση' ) . ' εκδήλωσης ενδιαφέροντος για τη μεταφορά μαθητών/τριών και συνοδών σε εκπαιδευτική επίσκεψη – ' . $dest . '»';
			if ( $again ) {
				$L[] = 'Σχετ.: α) Η υπ’ αριθ. πρωτ. ' . self::b( $f['prev'] ) . ' πρόσκληση εκδήλωσης ενδιαφέροντος του σχολείου μας. β) Η υπ’ αριθ. ' . $praxi . ' πράξη του Συλλόγου Διδασκόντων/ουσών.';
				$L[] = 'Επειδή μέχρι τη λήξη της προθεσμίας της (α) σχετικής πρόσκλησης [δεν υποβλήθηκε καμία προσφορά / δεν υποβλήθηκε έγκυρη προσφορά] (διαγράφεται ό,τι δεν ισχύει), η διαδικασία κρίθηκε άγονη.';
				$L[] = 'Το σχολείο μας (' . $sch . ') επαναλαμβάνει την πρόσκληση προς τα ενδιαφερόμενα τουριστικά γραφεία να υποβάλουν προσφορά για τη μεταφορά μαθητών/τριών και συνοδών εκπαιδευτικών στο πλαίσιο εκπαιδευτικής επίσκεψης χωρίς διανυκτέρευση, σύμφωνα με το άρθρο 22 της ' . self::YA_SHORT . ' και τη (β) σχετική πράξη. Οι όροι της αρχικής πρόσκλησης ισχύουν χωρίς αλλαγές· τα βασικά στοιχεία επαναλαμβάνονται παρακάτω.';
			} else {
				$L[] = 'Το σχολείο μας (' . $sch . ') προσκαλεί τα ενδιαφερόμενα τουριστικά γραφεία να υποβάλουν προσφορά για τη μεταφορά μαθητών/τριών και συνοδών εκπαιδευτικών στο πλαίσιο εκπαιδευτικής επίσκεψης χωρίς διανυκτέρευση, σύμφωνα με το άρθρο 22 της ' . self::YA_SHORT . ' και την υπ’ αριθ. ' . $praxi . ' πράξη του Συλλόγου Διδασκόντων/ουσών.';
			}
			$L[] = '## Στοιχεία μετακίνησης';
			$L[] = '- **Προορισμός:** ' . $dest;
			if ( ! $again ) {
				$L[] = '- **Σκοπός – δραστηριότητα:** ' . self::b( trim( (string) $r->purpose ) );
			}
			$L[] = '- **Ημερομηνία:** ' . self::d( $r->event_date );
			$L[] = '- **Τάξεις / τμήματα:** ' . SD_Requests::classes_label( $r );
			$L[] = '- **Προβλεπόμενος αριθμός συμμετεχόντων/ουσών:** ' . ( $r->students_part ? (int) $r->students_part : '[…]' ) . ' μαθητές/τριες και ' . ( $escorts ? $escorts : '[…]' ) . ' συνοδοί εκπαιδευτικοί.';
			$L[] = '- **Αναχώρηση από το σχολείο:** ' . self::b( $r->time_from, '…' );
			$L[] = '- **Πρόγραμμα – διαδρομή' . ( $again ? '' : ' και ενδιάμεσες στάσεις' ) . ':** [………]';
			if ( ! $again ) {
				$L[] = '- **Αναχώρηση από τον προορισμό:** [………]';
			}
			$L[] = '- **Επιστροφή στο σχολείο:** ' . self::b( $r->time_to, '…' );
			$L[] = '- **Απαιτούμενα λεωφορεία – χωρητικότητα:** [………]';
			if ( ! $again ) {
				$L[] = '- **Τυχόν ειδικές απαιτήσεις μεταφοράς:** [………]';
			}
			$L[] = '## Όροι μεταφοράς και οικονομικής προσφοράς';
			$L[] = 'Τα λεωφορεία πρέπει να πληρούν όλες τις νόμιμες προϋποθέσεις ασφαλούς μεταφοράς μαθητών/τριών, να διαθέτουν ισχύον ΚΤΕΟ, ασφαλιστήριο και ζώνες ασφαλείας για όλους τους επιβάτες. Το τουριστικό γραφείο οφείλει να διαθέσει εγκαίρως τα δικαιολογητικά οχημάτων και οδηγών για τον προβλεπόμενο έλεγχο της Τροχαίας.';
			$L[] = 'Η προσφορά αναφέρει τα προσφερόμενα οχήματα και τη χωρητικότητά τους, καθώς και το **συνολικό κόστος μεταφοράς, με χωριστή αναγραφή του ΦΠΑ και του τελικού πληρωτέου ποσού**. Στην τιμή περιλαμβάνονται όλες οι δαπάνες μεταφοράς και οι απαιτούμενες ασφαλιστικές καλύψεις, συμπεριλαμβανομένης της πρόσθετης κάλυψης εξόδων ατυχήματος ή ασθένειας των συμμετεχόντων/ουσών. Τα εισιτήρια εισόδου δεν περιλαμβάνονται.';
			$L[] = 'Τυχόν μεταβολή του αριθμού συμμετοχών δεν μεταβάλλει τη συμφωνημένη τιμή, εφόσον παραμένουν ίδια τα απαιτούμενα οχήματα και το πρόγραμμα.';
			$L[] = '## Δικαιολογητικά και υποβολή προσφορών';
			if ( $again ) {
				$L[] = 'Η προσφορά συνοδεύεται από τα δικαιολογητικά του άρθρου 21 παρ. 2 της ανωτέρω Υπουργικής Απόφασης, όπως αναλυτικά αναφέρονται στην αρχική πρόσκληση.';
			} else {
				$L[] = 'Η προσφορά συνοδεύεται από τα δικαιολογητικά του άρθρου 21 παρ. 2 της ανωτέρω Υπουργικής Απόφασης: υπεύθυνη δήλωση μέσω gov.gr περί μη συνδρομής των προβλεπόμενων λόγων αποκλεισμού, άδεια τουριστικού γραφείου σε ισχύ, νομιμοποιητικά έγγραφα σύστασης και εκπροσώπησης, ασφάλιση επαγγελματικής αστικής ευθύνης, φορολογική και ασφαλιστική ενημερότητα, γενικό πιστοποιητικό Γ.Ε.ΜΗ. και αποδεικτικό καταχώρησης στο Μητρώο Πραγματικών Δικαιούχων.';
			}
			$dl  = $f['deadline'] ? self::d( substr( $f['deadline'], 0, 10 ) ) . ( strlen( $f['deadline'] ) > 10 ? ' και ώρα ' . substr( $f['deadline'], 11, 5 ) : ', ώρα […]' ) : '[…], ημέρα […] και ώρα […]';
			$L[] = 'Οι προσφορές υποβάλλονται έως την **' . $dl . '**, σε κλειστό φάκελο στο γραφείο της Διεύθυνσης του σχολείου ή ηλεκτρονικά στη διεύθυνση **' . self::b( $s['email'], 'email' ) . '**, με θέμα: «Προσφορά μεταφοράς του σχολείου προς ' . $dest . ( $again ? ' – Επαναπρόσκληση' : '' ) . '».';
			$L[] = '## Επιλογή αναδόχου';
			$L[] = 'Τα δικαιολογητικά ελέγχονται από την επιτροπή του άρθρου 16 της ανωτέρω ΥΑ και την πλέον συμφέρουσα προσφορά την επιλέγει ο Σύλλογος Διδασκόντων/ουσών με αιτιολογημένη απόφαση, σύμφωνα με το άρθρο 22 παρ. 2 της ' . self::YA_SHORT . '. Ο ανάδοχος προσκομίζει τα δικαιολογητικά του άρθρου 22 παρ. 3, εκδομένα το τελευταίο τρίμηνο.';
			if ( ! $again ) {
				$L[] = 'Το σχολείο διατηρεί το δικαίωμα να ζητήσει από τους ενδιαφερόμενους οποιοδήποτε πρόσθετο δικαιολογητικό προβλέπεται από την ισχύουσα νομοθεσία.';
			}
			$L[] = 'Η παρούσα ' . ( $again ? 'επαναπρόσκληση' : 'πρόσκληση' ) . ' αναρτάται στην ιστοσελίδα του σχολείου τουλάχιστον πέντε (5) εργάσιμες ημέρες πριν από τη λήξη της προθεσμίας υποβολής των προσφορών (άρθρο 22 παρ. 1 της ανωτέρω ΥΑ).';
			$L[] = 'Ο Διευθυντής του Σχολείου';
			$L[] = self::b( $s['director'], 'ονοματεπώνυμο' );
			$out[] = implode( "\n\n", $L );
		}
		return implode( "\n\n---\n\n", $out );
	}

	/** Εργάσιμες από σήμερα ως την προθεσμία (για την προειδοποίηση των 5 εργάσιμων). */
	public static function workdays_to( $deadline ) {
		return $deadline ? SD_Requests::workdays_between( current_time( 'Y-m-d' ), substr( $deadline, 0, 10 ) ) + 1 : 99;
	}

	/* =================== AI =================== */

	public static function prompt( $kind, $template ) {
		if ( 'praktiko' === $kind ) {
			$task = 'Ξαναγράψε σε επίσημο, στρωτό υπηρεσιακό ύφος (φυσική δημοτική) τις παρακάτω πράξεις του Συλλόγου Διδασκόντων δημόσιου Δημοτικού Σχολείου. Κανόνες: κράτα ΑΚΡΙΒΩΣ όλα τα στοιχεία (ημερομηνίες, ώρες, ονόματα, αριθμούς, τμήματα) και ΑΥΤΟΛΕΞΕΙ όλες τις παραπομπές σε νόμους, π.δ., ΥΑ, άρθρα, παραγράφους και εγκυκλίους· μην προσθέσεις νέα νομοθεσία ή στοιχεία· μη γράψεις «ομόφωνα» αν δεν δίνεται· κράτα τη δομή (ΠΡΑΞΗ, ΘΕΜΑ, εισαγωγή, ενημέρωση για το θεσμικό πλαίσιο, «αποφασίζει», υπογραφές)· όπου υπάρχουν αγκύλες [ ] άφησέ τες.';
		} else {
			$task = 'Ξαναγράψε σε σαφές, σύντομο υπηρεσιακό ύφος την παρακάτω πρόσκληση εκδήλωσης ενδιαφέροντος προς τουριστικά γραφεία για μεταφορά μαθητών Δημοτικού Σχολείου. Κανόνες: κράτα ΑΚΡΙΒΩΣ όλα τα στοιχεία και ΑΥΤΟΛΕΞΕΙ όλες τις παραπομπές στην ΥΑ και στα άρθρα της· μην προσθέσεις όρους ή νομοθεσία· κράτα τη δομή και την επικεφαλίδα· όπου υπάρχουν αγκύλες [ ] άφησέ τες.';
		}
		return $task . "\nΜορφή: γραμμές που ξεκινούν με # για τον τίτλο, ## για υπότιτλους, - για κουκκίδες· κενή γραμμή ανάμεσα στις παραγράφους· --- ανάμεσα σε χωριστά έγγραφα. Απάντησε μόνο με το κείμενο.\n\n" . $template;
	}

	/* =================== Word =================== */

	private static function blocks( $text ) {
		$b = array();
		foreach ( preg_split( '/\R\s*\R/u', trim( (string) $text ) ) as $para ) {
			$para = trim( $para );
			if ( '' === $para || '---' === $para ) {
				continue;
			}
			foreach ( preg_split( '/\R/u', $para ) as $line ) {
				$line = trim( $line );
				if ( '' === $line ) {
					continue;
				}
				if ( 0 === strpos( $line, '## ' ) ) {
					$b[] = array( 'h', substr( $line, 3 ) );
				} elseif ( 0 === strpos( $line, '# ' ) ) {
					$b[] = array( 'title', substr( $line, 2 ) );
				} elseif ( 0 === strpos( $line, '- ' ) ) {
					$b[] = array( 'p', '• ' . substr( $line, 2 ) );
				} else {
					$b[] = array( 'p', str_replace( array( '**' ), '', $line ) );
				}
			}
		}
		return $b;
	}

	/* =================== Ενέργειες =================== */

	private static function field( $k, $max = 200 ) {
		return isset( $_POST[ $k ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ), 0, $max ) : ''; // phpcs:ignore WordPress.Security
	}

	public static function handle( $do ) {
		global $wpdb;
		if ( ! in_array( $do, array( 'prak_make', 'prak_docx', 'prak_approve' ), true ) ) {
			return null;
		}
		$back = self::url();
		if ( ! current_user_can( SD_Roles::CAP_MANAGE ) ) {
			return array( new WP_Error( 'sd', 'Τα πρακτικά και τις προσκλήσεις τα συντάσσει η Διεύθυνση.' ), SD_Frontend::url( 'aitimata' ) );
		}
		$year = SD_Data::active_year();
		$ids  = isset( $_POST['req'] ) && is_array( $_POST['req'] ) ? array_map( 'absint', wp_unslash( $_POST['req'] ) ) : array(); // phpcs:ignore WordPress.Security
		$reqs = array();
		foreach ( $ids as $id ) {
			$r = SD_Requests::get( $id );
			if ( $r && $year && (int) $r->year_id === (int) $year->id ) {
				$reqs[] = $r;
			}
		}

		if ( 'prak_docx' === $do ) {
			$text = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';
			$kind = isset( self::KINDS[ $_POST['kind'] ?? '' ] ) ? sanitize_key( $_POST['kind'] ) : 'praktiko';
			$names = array( 'praktiko' => 'Πραξη-Συλλογου-', 'prosklisi' => 'Προσκληση-μετακινησης-', 'epanaprosklisi' => 'Επαναπροσκληση-μετακινησης-' );
			SD_Office::send_docx( $names[ $kind ] . current_time( 'Y-m-d' ), self::blocks( $text ), false, 11 );
			exit;
		}

		if ( ! $reqs ) {
			return array( new WP_Error( 'sd', 'Διαλέξτε τουλάχιστον ένα αίτημα.' ), $back );
		}

		if ( 'prak_approve' === $do ) {
			if ( ! current_user_can( SD_Roles::CAP_DECIDE ) ) {
				return array( new WP_Error( 'sd', 'Την έγκριση με πράξη την καταχωρίζει λογαριασμός με ρόλο Διεύθυνσης.' ), $back );
			}
			$no   = self::field( 'no', 30 );
			$date = self::field( 'date', 10 );
			if ( '' === $no || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
				return array( new WP_Error( 'sd', 'Για την καταχώριση γράψτε αριθμό και ημερομηνία του πρακτικού.' ), $back );
			}
			$n = 0;
			foreach ( $reqs as $r ) {
				if ( 'ypovlithike' !== $r->status ) {
					continue;
				}
				$wpdb->update(
					SD_Requests::t(),
					array(
						'status'      => 'egkrithike',
						'praxi_no'    => $no,
						'praxi_date'  => $date,
						'reviewed_by' => get_current_user_id(),
						'reviewed_at' => current_time( 'mysql' ),
					),
					array( 'id' => $r->id )
				);
				SD_Notify::decided( 'Αίτημα επίσκεψης ή φορέα (Έντυπο 3): εγκρίθηκε με την πράξη ' . $no . '/' . mysql2date( 'd-m-Y', $date ), $r->class_id, $r->owner_id, false, '', SD_Frontend::url( 'aitimata', array( 'id' => $r->id ) ) );
				$n++;
			}
			return array( $n ? true : new WP_Error( 'sd', 'Κανένα από τα επιλεγμένα δεν περίμενε έγκριση (υποβλήθηκε).' ), $back );
		}

		// prak_make
		$kind = isset( self::KINDS[ $_POST['kind'] ?? '' ] ) ? sanitize_key( $_POST['kind'] ) : 'praktiko';
		$f    = array(
			'no'        => self::field( 'no', 30 ),
			'date'      => self::field( 'date', 10 ),
			'time'      => self::field( 'time', 5 ),
			'present'   => self::field( 'present', 5 ),
			'members'   => self::field( 'members', 5 ),
			'chair'     => self::field( 'chair', 120 ),
			'secretary' => self::field( 'secretary', 120 ),
			'prot'      => self::field( 'prot', 30 ),
			'deadline'  => self::field( 'deadline', 16 ),
			'how'       => self::field( 'how', 200 ),
			'together'  => empty( $_POST['together'] ) ? 0 : 1,
			'prev'      => self::field( 'prev', 60 ),
		);
		// Στοιχεία σχολείου για τις επικεφαλίδες: κρατιούνται για την επόμενη φορά.
		$school = array();
		foreach ( array_keys( self::school() ) as $k ) {
			$school[ $k ] = self::field( 'sch_' . $k, 200 );
		}
		update_option( self::OPT_SCHOOL, $school, false );
		if ( 'praktiko' !== $kind ) {
			$reqs = array_values(
				array_filter(
					$reqs,
					function ( $r ) {
						return 'A' === $r->part && 'leoforeio' === $r->transport;
					}
				)
			);
			if ( ! $reqs ) {
				return array( new WP_Error( 'sd', 'Η πρόσκληση αφορά επισκέψεις με λεωφορείο· κανένα επιλεγμένο αίτημα δεν έχει «Μετακίνηση: Λεωφορείο».' ), $back );
			}
		}
		$tpl    = 'praktiko' === $kind ? self::template_praktiko( $reqs, $f ) : self::template_prosklisi( $reqs, $f, 'epanaprosklisi' === $kind );
		$prompt = self::prompt( $kind, $tpl );
		$text   = $tpl;
		$note   = 'Κείμενο από τα υποδείγματα του σχολείου, με τη νομική βάση της ΥΑ Φ.12/109328/Δ1/2026.';
		if ( 'praktiko' !== $kind && $f['deadline'] && self::workdays_to( $f['deadline'] ) < 5 ) {
			$note .= ' ΠΡΟΣΟΧΗ: η πρόσκληση αναρτάται τουλάχιστον 5 εργάσιμες ημέρες πριν από τη λήξη των προσφορών (άρθρο 22 παρ. 1)· η προθεσμία που δώσατε είναι πιο κοντά.';
		}
		if ( ! empty( $_POST['use_ai'] ) ) {
			if ( SD_AiField::api_on() ) {
				$ai = SD_AiField::ask( $prompt, 4000 );
				if ( is_wp_error( $ai ) ) {
					$note = 'Το AI δεν απάντησε (' . $ai->get_error_message() . '). Εμφανίζεται το κείμενο από το πρότυπο.';
				} else {
					$text = trim( $ai );
					$note = 'Κείμενο από AI με βάση το πρότυπο. Ελέγξτε κάθε στοιχείο πριν το χρησιμοποιήσετε.';
				}
			} else {
				$note = 'Δεν έχει ρυθμιστεί υπηρεσία AI: αντιγράψτε το έτοιμο prompt σε δωρεάν εργαλείο AI.';
			}
		}
		set_transient(
			self::draft_key(),
			array(
				'kind'   => $kind,
				'ids'    => wp_list_pluck( $reqs, 'id' ),
				'text'   => $text,
				'prompt' => $prompt,
				'note'   => $note,
				'f'      => $f,
			),
			DAY_IN_SECONDS
		);
		return array( true, self::url( array( 'keimeno' => 1 ) ) . '#keimeno' );
	}

	/* =================== Οθόνη =================== */

	public static function render() {
		$year = SD_Data::active_year();
		echo '<h2>Πράξεις Συλλόγου και προσκλήσεις</h2>';
		echo '<p class="sd-meta">Από τα αιτήματα των <a href="' . esc_url( SD_Frontend::url( 'aitimata' ) ) . '">Επισκέψεων</a> (Έντυπο 3).</p>';
		if ( ! current_user_can( SD_Roles::CAP_MANAGE ) ) {
			echo '<p class="sd-notice sd-error">Τα πρακτικά και τις προσκλήσεις τα συντάσσει η Διεύθυνση.</p>';
			return;
		}
		if ( ! $year ) {
			return;
		}
		echo '<p class="sd-help">Διαλέξτε αιτήματα και τι θέλετε να συντάξετε. Το κείμενο φτιάχνεται από τα στοιχεία των αιτημάτων· με «✨ με AI» γίνεται πιο στρωτό. Μετά το διορθώνετε και το κατεβάζετε σε Word. Είναι σχέδιο: ελέγξτε τα στοιχεία και τις διατάξεις πριν από την υπογραφή.</p>';

		$draft = get_transient( self::draft_key() );
		$sel   = is_array( $draft ) && isset( $_GET['keimeno'] ) ? array_map( 'intval', $draft['ids'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		$f     = is_array( $draft ) ? $draft['f'] : array();
		$v     = function ( $k, $d = '' ) use ( $f ) {
			return isset( $f[ $k ] ) && '' !== $f[ $k ] ? $f[ $k ] : $d;
		};

		$rows = array();
		foreach ( SD_Requests::of_year( $year->id ) as $r ) {
			if ( in_array( $r->status, array( 'ypovlithike', 'egkrithike' ), true ) ) {
				$rows[] = $r;
			}
		}
		SD_Frontend::form_open( 'prak_make', ' id="sd-prak"' );
		echo '<section class="sd-card"><h3>1. Αιτήματα</h3>';
		if ( ! $rows ) {
			echo '<p>Δεν υπάρχουν αιτήματα που έχουν υποβληθεί.</p></section></form>';
			return;
		}
		echo '<p class="sd-help">Επιλεγμένα είναι όσα περιμένουν πράξη. Για πρακτικό μίας δράσης αφήστε επιλεγμένη μόνο αυτή.</p><table class="sd-table"><thead><tr><th></th><th>Ημερομηνία</th><th>Τμήμα</th><th>Προορισμός / φορέας</th><th>Μετακίνηση</th><th>Κατάσταση</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$on = $sel ? in_array( (int) $r->id, $sel, true ) : 'ypovlithike' === $r->status;
			echo '<tr><td><input type="checkbox" name="req[]" value="' . (int) $r->id . '"' . checked( $on, true, false ) . ' aria-label="Επιλογή"></td><td>' . esc_html( $r->event_date ? mysql2date( 'd/m/Y', $r->event_date ) : '—' ) . '</td><td>' . esc_html( SD_Requests::classes_label( $r ) ) . '</td><td>' . esc_html( 'A' === $r->part ? $r->destination : $r->b_person ) . '</td><td>' . esc_html( 'A' === $r->part ? ( SD_Requests::TRANSPORT[ $r->transport ] ?? '—' ) : 'Φορέας στο σχολείο' ) . '</td><td>' . SD_Requests::badge( $r->status ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></section>';

		$kind = is_array( $draft ) ? $draft['kind'] : 'praktiko';
		echo '<section class="sd-card"><h3>2. Τι θα συντάξετε</h3><div class="sd-chips">';
		foreach ( self::KINDS as $k => $l ) {
			echo '<label class="sd-chip"><input type="radio" name="kind" value="' . esc_attr( $k ) . '"' . checked( $kind, $k, false ) . '><span>' . esc_html( $l ) . '</span></label>';
		}
		echo '</div>';
		echo '<fieldset class="sd-field" data-prak="praktiko"><legend>Στοιχεία πράξης (προαιρετικά· ό,τι λείπει μένει [ ] για συμπλήρωση)</legend>';
		echo '<label class="sd-inline"><input type="checkbox" name="together" value="1"' . checked( (int) $v( 'together', 0 ), 1, false ) . '> Όλες οι δράσεις σε μία πράξη (αλλιώς μία πράξη ανά δράση, με διαδοχικούς αριθμούς· βολεύει για αποσπάσματα)</label><div class="sd-row">';
		echo '<label>Αρ. (πρώτης) πράξης <input name="no" size="6" value="' . esc_attr( $v( 'no' ) ) . '"></label>';
		echo '<label>Ημερομηνία <input type="date" name="date" value="' . esc_attr( $v( 'date', current_time( 'Y-m-d' ) ) ) . '"></label>';
		echo '<label>Ώρα <input type="time" name="time" value="' . esc_attr( $v( 'time' ) ) . '"></label>';
		echo '<label>Παρόντες <input name="present" size="4" inputmode="numeric" value="' . esc_attr( $v( 'present' ) ) . '"></label>';
		echo '<label>Μέλη συνόλου <input name="members" size="4" inputmode="numeric" value="' . esc_attr( $v( 'members' ) ) . '"></label></div><div class="sd-row">';
		echo '<label>Πρόεδρος <input name="chair" value="' . esc_attr( $v( 'chair', wp_get_current_user()->display_name ) ) . '"></label>';
		echo '<label>Πρακτικογράφος <input name="secretary" value="' . esc_attr( $v( 'secretary' ) ) . '"></label></div></fieldset>';
		echo '<fieldset class="sd-field" data-prak="prosklisi epanaprosklisi"><legend>Στοιχεία πρόσκλησης (μόνο για επισκέψεις με λεωφορείο)</legend><div class="sd-row">';
		echo '<label>Αρ. πρωτ. <input name="prot" size="8" value="' . esc_attr( $v( 'prot' ) ) . '"></label>';
		echo '<label data-prak="epanaprosklisi">Αρ. πρωτ. αρχικής πρόσκλησης <input name="prev" size="14" value="' . esc_attr( $v( 'prev' ) ) . '" placeholder="π.χ. 345/20-11-2026"></label>';
		echo '<label>Προθεσμία προσφορών <input type="datetime-local" name="deadline" value="' . esc_attr( $v( 'deadline' ) ) . '"></label></div>';
		echo '<p class="sd-help">Η πρόσκληση αναρτάται στην ιστοσελίδα τουλάχιστον 5 εργάσιμες ημέρες πριν από τη λήξη των προσφορών (άρθρο 22 παρ. 1 της ΥΑ). Τον αριθμό της πράξης του Συλλόγου τον παίρνει από το αίτημα, αν έχει καταχωριστεί.</p></fieldset>';
		$s = self::school();
		echo '<details class="sd-field"><summary>Στοιχεία σχολείου για επικεφαλίδα και πράξη (συμπληρώνονται μία φορά)</summary><div class="sd-row">';
		foreach ( array( 'town' => 'Τόπος (π.χ. Λαμία)', 'room' => 'Χώρος συνεδρίασης', 'address' => 'Ταχ. διεύθυνση', 'tk' => 'Τ.Κ. – Πόλη', 'phone' => 'Τηλέφωνο', 'email' => 'Email σχολείου', 'info' => 'Πληροφορίες', 'director' => 'Διευθυντής/τρια', 'periferia' => 'Περιφερειακή Δ/νση', 'dipe' => 'Δ/νση Π.Ε.' ) as $k => $l ) {
			echo '<label>' . esc_html( $l ) . ' <input name="sch_' . esc_attr( $k ) . '" value="' . esc_attr( $s[ $k ] ) . '"></label>';
		}
		echo '</div></details>';
		echo '<p><button class="sd-button" type="submit">Σύνταξη από τα στοιχεία</button> <button class="sd-button sd-quiet" type="submit" name="use_ai" value="1">✨ Σύνταξη με AI</button></p>';
		if ( ! SD_AiField::api_on() ) {
			echo '<p class="sd-help">Δεν έχει ρυθμιστεί υπηρεσία AI (Ρυθμίσεις → Βοηθός AI). Με «✨ Σύνταξη με AI» θα πάρετε έτοιμο prompt για δωρεάν εργαλείο AI.</p>';
		}
		echo '</section></form>';

		if ( is_array( $draft ) && isset( $_GET['keimeno'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<section class="sd-card" id="keimeno"><h3>3. Το κείμενο · ' . esc_html( self::KINDS[ $draft['kind'] ] ?? '' ) . '</h3>';
			echo '<p class="sd-notice sd-ok">' . esc_html( $draft['note'] ) . '</p>';
			SD_Frontend::form_open( 'prak_docx' );
			echo '<input type="hidden" name="kind" value="' . esc_attr( $draft['kind'] ) . '">';
			echo '<label class="sd-block">Διορθώστε ελεύθερα (# τίτλος, ## υπότιτλος, - κουκκίδα)<textarea name="text" rows="22" spellcheck="true">' . esc_textarea( $draft['text'] ) . '</textarea></label>';
			echo '<p><button class="sd-button" type="submit">Λήψη σε Word</button></p></form>';
			echo '<details><summary>Το prompt για δωρεάν εργαλείο AI</summary><p class="sd-help">Αντιγράψτε το και επικολλήστε το σε εργαλείο AI· μετά φέρτε το αποτέλεσμα στο πλαίσιο παραπάνω.</p><textarea rows="10" readonly onclick="this.select()">' . esc_textarea( $draft['prompt'] ) . '</textarea><p>';
			foreach ( SD_AiField::SITES as $s ) {
				echo '<a class="sd-button sd-small sd-quiet" href="' . esc_url( $s[1] ) . '" target="_blank" rel="noopener">' . esc_html( $s[0] ) . '</a> ';
			}
			echo '</p></details>';
			if ( 'praktiko' === $draft['kind'] && current_user_can( SD_Roles::CAP_DECIDE ) ) {
				echo '<hr><h4>Καταχώριση της πράξης στα αιτήματα</h4><p class="sd-help">Όταν υπογραφεί το πρακτικό, καταχωρίστε αριθμό και ημερομηνία σε όλα τα επιλεγμένα αιτήματα που περιμένουν πράξη. Εγκρίνονται και οι εκπαιδευτικοί παίρνουν email.</p>';
				SD_Frontend::form_open( 'prak_approve' );
				foreach ( $draft['ids'] as $id ) {
					echo '<input type="hidden" name="req[]" value="' . (int) $id . '">';
				}
				echo '<div class="sd-row"><label>Πράξη αρ. <input name="no" size="6" value="' . esc_attr( $v( 'no' ) ) . '" required></label><label>Ημερομηνία <input type="date" name="date" value="' . esc_attr( $v( 'date' ) ) . '" required></label>';
				echo '<button class="sd-button" type="submit" onclick="return confirm(\'Έγκριση όλων των επιλεγμένων αιτημάτων με αυτή την πράξη;\');">Καταχώριση και έγκριση</button></div></form>';
			}
			echo '</section>';
		}
	}
}
