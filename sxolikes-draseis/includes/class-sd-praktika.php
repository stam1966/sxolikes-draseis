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
		'prosklisi' => 'Πρόσκληση για προσφορές μετακίνησης (τουριστικά / μεταφορικά γραφεία)',
	);

	private static function draft_key() {
		return 'sd_prak_' . get_current_user_id();
	}

	public static function url( $args = array() ) {
		return SD_Frontend::url( 'aitimata', array_merge( array( 'praktika' => 1 ), $args ) );
	}

	/* =================== Κείμενα από πρότυπο =================== */

	private static function d( $date ) {
		return $date ? date_i18n( 'l j F Y', strtotime( $date ) ) : '[ημερομηνία]';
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
		return array( $lead ? $lead->display_name : '[επικεφαλής]', $esc );
	}

	private static function links( $r ) {
		$class = SD_Data::get_class( $r->class_id );
		list( $head ) = SD_Requests::rows( $r, $class );
		foreach ( $head as $kv ) {
			if ( 'Εντάσσεται σε' === $kv[0] ) {
				return trim( str_replace( "\n", '· ', (string) $kv[1] ) );
			}
		}
		return '';
	}

	/** Ένα θέμα του πρακτικού για ένα αίτημα. */
	private static function topic( $r, $n ) {
		$cls          = SD_Requests::classes_label( $r );
		list( $lead, $esc ) = self::names( $r );
		$link         = self::links( $r );
		$L            = array();
		if ( 'A' === $r->part ) {
			$kind = $r->a_kind ? ( SD_Requests::A_KINDS[ $r->a_kind ] ?? '' ) : 'εκπαιδευτική επίσκεψη';
			$tr   = array( 'pezi' => 'πεζή', 'leoforeio' => 'με λεωφορείο', 'allo' => 'με ' . ( $r->transport_other ? $r->transport_other : '[μέσο]' ) )[ $r->transport ] ?? 'με [μέσο μετακίνησης]';
			$many = count( SD_Requests::extra_ids( $r ) ) > 0;
			$L[]  = '## Θέμα ' . $n . 'ο: Έγκριση εκπαιδευτικής δράσης εκτός σχολείου – ' . ( $many ? 'τμήματα ' : 'τμήμα ' ) . $cls . ' – ' . ( $r->destination ? $r->destination : '[προορισμός]' );
			$L[]  = 'Ο Πρόεδρος εισηγείται στον Σύλλογο το αίτημα που υποβλήθηκε για ' . mb_strtolower( $kind ) . ' των μαθητών ' . ( $many ? 'των τμημάτων ' : 'του τμήματος ' ) . $cls . ' στο/στην «' . ( $r->destination ? $r->destination : '[προορισμός]' ) . '», την ' . self::d( $r->event_date ) . ( $r->time_from ? ', με αναχώρηση ' . $r->time_from : '' ) . ( $r->time_to ? ' και επιστροφή ' . $r->time_to : '' ) . '. Η μετακίνηση γίνεται ' . $tr . '. Συμμετέχουν ' . ( $r->students_part ? (int) $r->students_part : '[αριθμός]' ) . ' μαθητές/τριες' . ( $r->students_total ? ' από ' . (int) $r->students_total : '' ) . '.';
			if ( '' !== trim( (string) $r->purpose ) ) {
				$L[] = 'Παιδαγωγικός σκοπός: ' . trim( $r->purpose );
			}
			if ( $link ) {
				$L[] = 'Η δράση εντάσσεται σε: ' . $link . '.';
			}
			$L[] = 'Ο Σύλλογος Διδασκόντων, αφού έλαβε υπόψη τις διατάξεις των άρθρων 13 και 14 της ΥΑ Φ.12/109328/Δ1/19-08-2026 (Β΄ 5344), συζήτησε το θέμα και αποφασίζει [ομόφωνα / κατά πλειοψηφία]:';
			$L[] = 'Εγκρίνει την παραπάνω εκπαιδευτική δράση. Ορίζει υπεύθυνο/η επικεφαλής τον/την ' . $lead . ( $esc ? ' και συνοδούς τους/τις ' . implode( ', ', $esc ) : '' ) . '. Για τη συμμετοχή των μαθητών απαιτείται η έγγραφη συγκατάθεση των γονέων/κηδεμόνων.';
		} else {
			$L[] = '## Θέμα ' . $n . 'ο: Σύμφωνη γνώμη για παρουσία φορέα/ομιλητή στο σχολείο – τμήμα ' . $cls;
			$L[] = 'Ο Πρόεδρος εισηγείται την παρουσία του/της «' . ( $r->b_person ? $r->b_person : '[φορέας / ομιλητής]' ) . '»' . ( $r->b_role ? ' (' . $r->b_role . ')' : '' ) . ' στο τμήμα ' . $cls . ', την ' . self::d( $r->event_date ) . ( $r->b_when ? ', ' . $r->b_when : '' ) . ', με θέμα: ' . ( $r->b_topic ? trim( $r->b_topic ) : '[θέμα]' ) . '.';
			if ( '' !== trim( (string) $r->b_link ) ) {
				$L[] = 'Σύνδεση με τη δράση: ' . trim( $r->b_link );
			}
			$L[] = 'Ο Σύλλογος Διδασκόντων, σύμφωνα με την παρ. 12 του άρθρου 16 του π.δ. 79/2017, συζήτησε το θέμα και αποφασίζει [ομόφωνα / κατά πλειοψηφία] να δώσει σύμφωνη γνώμη. Ο/Η εκπαιδευτικός του τμήματος παραμένει στην τάξη και δεν δίνονται στοιχεία μαθητών. Θα ενημερωθεί ο/η Προϊστάμενος/η Εκπαιδευτικών Θεμάτων.';
		}
		return $L;
	}

	public static function template_praktiko( $reqs, $f ) {
		$school = SD_Frontend::school_name();
		$me     = wp_get_current_user();
		$L      = array();
		$L[]    = '# ΠΡΑΚΤΙΚΟ ΑΡ. ' . ( $f['no'] ? $f['no'] : '[αριθμός]' ) . ' ΤΟΥ ΣΥΛΛΟΓΟΥ ΔΙΔΑΣΚΟΝΤΩΝ';
		$L[]    = 'Σήμερα, ' . self::d( $f['date'] ) . ' και ώρα ' . ( $f['time'] ? $f['time'] : '[ώρα]' ) . ', στο γραφείο του Διευθυντή του σχολείου μας (' . $school . '), συνεδρίασε ο Σύλλογος Διδασκόντων ύστερα από πρόσκληση του Διευθυντή. Παρόντα ήταν ' . ( $f['present'] ? $f['present'] : '[αριθμός]' ) . ' μέλη από τα ' . ( $f['members'] ? $f['members'] : '[αριθμός]' ) . ', οπότε υπάρχει απαρτία.';
		$L[]    = 'Πρόεδρος: ' . ( $f['chair'] ? $f['chair'] : $me->display_name ) . ', Διευθυντής/τρια. Πρακτικογράφος: ' . ( $f['secretary'] ? $f['secretary'] : '[ονοματεπώνυμο]' ) . '.';
		$L[]    = 'Θέματα: ' . count( $reqs ) . ( 1 === count( $reqs ) ? ' αίτημα' : ' αιτήματα' ) . ' εκπαιδευτικών δράσεων (Έντυπο 3 της εφαρμογής «Σχολικές Δράσεις»).';
		$n      = 0;
		foreach ( $reqs as $r ) {
			$L = array_merge( $L, self::topic( $r, ++$n ) );
		}
		$L[] = '## Λήξη συνεδρίασης';
		$L[] = 'Για τα παραπάνω θέματα συντάχθηκε το πρακτικό αυτό, το οποίο, αφού αναγνώσθηκε, υπογράφεται από τα μέλη του Συλλόγου.';
		$L[] = 'Ο/Η Πρόεδρος: ……………………………   Ο/Η Πρακτικογράφος: ……………………………   Τα μέλη: ……………………………';
		return implode( "\n\n", $L );
	}

	public static function template_prosklisi( $reqs, $f ) {
		$school = SD_Frontend::school_name();
		$out    = array();
		foreach ( $reqs as $r ) {
			list( $lead, $esc ) = self::names( $r );
			$escorts = 1 + count( $esc );
			$L       = array();
			$L[]     = '# ΠΡΟΣΚΛΗΣΗ ΥΠΟΒΟΛΗΣ ΠΡΟΣΦΟΡΩΝ ΓΙΑ ΜΕΤΑΚΙΝΗΣΗ ΜΑΘΗΤΩΝ';
			$L[]     = $school . ' · Αρ. πρωτ.: ' . ( $f['prot'] ? $f['prot'] : '[αριθμός]' ) . ' · Ημερομηνία: ' . self::d( current_time( 'Y-m-d' ) );
			$L[]     = 'Προς: Τουριστικά γραφεία και επιχειρήσεις οδικών μεταφορών επιβατών';
			$L[]     = 'Το σχολείο μας ζητά προσφορές για τη μετακίνηση μαθητών με λεωφορείο, για εκπαιδευτική επίσκεψη που εγκρίθηκε' . ( $r->praxi_no ? ' με την πράξη ' . $r->praxi_no . ( $r->praxi_date ? '/' . mysql2date( 'd-m-Y', $r->praxi_date ) : '' ) : ' [με την πράξη αρ. … του Συλλόγου Διδασκόντων]' ) . ', με τα εξής στοιχεία:';
			$L[]     = '## Στοιχεία της μετακίνησης';
			$L[]     = '- Προορισμός: ' . ( $r->destination ? $r->destination : '[προορισμός]' );
			$L[]     = '- Ημερομηνία: ' . self::d( $r->event_date );
			$L[]     = '- Αναχώρηση από το σχολείο: ' . ( $r->time_from ? $r->time_from : '[ώρα]' ) . ' · Επιστροφή στο σχολείο: ' . ( $r->time_to ? $r->time_to : '[ώρα]' );
			$L[]     = '- Μαθητές/τριες: ' . ( $r->students_part ? (int) $r->students_part : '[αριθμός]' ) . ' · Συνοδοί εκπαιδευτικοί: ' . $escorts;
			$L[]     = '- Τμήματα: ' . SD_Requests::classes_label( $r );
			$L[]     = '## Όροι';
			$L[]     = '- Λεωφορείο κατάλληλο για μεταφορά μαθητών, με όλα τα νόμιμα έγγραφα σε ισχύ (άδεια κυκλοφορίας, ΚΤΕΟ, ασφάλιση) και ζώνες ασφαλείας σε όλες τις θέσεις.';
			$L[]     = '- Έμπειρος/η οδηγός με την άδεια οδήγησης που απαιτείται. Το λεωφορείο είναι στη διάθεση της ομάδας για όλη τη διάρκεια της επίσκεψης.';
			$L[]     = '- Η προσφορά δίνει τη συνολική τιμή με ΦΠΑ και τυχόν διόδια/στάθμευση, και συνοδεύεται από τα δικαιολογητικά που ορίζει η ισχύουσα νομοθεσία [να συμπληρωθούν από τη Διεύθυνση].';
			$L[]     = '## Υποβολή προσφορών';
			$L[]     = 'Οι προσφορές υποβάλλονται έως ' . ( $f['deadline'] ? self::d( substr( $f['deadline'], 0, 10 ) ) . ( strlen( $f['deadline'] ) > 10 ? ', ώρα ' . substr( $f['deadline'], 11, 5 ) : '' ) : '[ημερομηνία και ώρα]' ) . ', ' . ( $f['how'] ? $f['how'] : '[σε κλειστό φάκελο στο γραφείο του Διευθυντή ή με email]' ) . '. Επιλέγεται η πλέον συμφέρουσα προσφορά που καλύπτει όλους τους όρους.';
			$L[] = 'Ο/Η Διευθυντής/τρια: ……………………………';
			$out[] = implode( "\n\n", $L );
		}
		return implode( "\n\n---\n\n", $out );
	}

	/* =================== AI =================== */

	public static function prompt( $kind, $template ) {
		if ( 'praktiko' === $kind ) {
			$task = 'Ξαναγράψε το παρακάτω σχέδιο πρακτικού Συλλόγου Διδασκόντων Δημοτικού Σχολείου σε επίσημο, στρωτό διοικητικό ύφος. Κράτα ΑΚΡΙΒΩΣ τα στοιχεία (ημερομηνίες, ώρες, ονόματα, αριθμούς, τμήματα, νομοθεσία) και τη δομή «Θέμα 1ο, 2ο…». Μην προσθέτεις στοιχεία που δεν υπάρχουν· όπου υπάρχουν αγκύλες [ ] άφησέ τες όπως είναι για να συμπληρωθούν.';
		} else {
			$task = 'Ξαναγράψε την παρακάτω πρόσκληση υποβολής προσφορών για μετακίνηση μαθητών Δημοτικού Σχολείου με λεωφορείο, σε επίσημο, σαφές διοικητικό ύφος. Κράτα ΑΚΡΙΒΩΣ τα στοιχεία (προορισμός, ημερομηνίες, ώρες, αριθμοί) και τη δομή. Μην προσθέτεις όρους ή νομοθεσία που δεν υπάρχουν· όπου υπάρχουν αγκύλες [ ] άφησέ τες.';
		}
		return $task . "\nΜορφή: γραμμές που ξεκινούν με # για τον τίτλο, ## για υπότιτλους, - για κουκκίδες· κενή γραμμή ανάμεσα στις παραγράφους. Απάντησε μόνο με το κείμενο.\n\n" . $template;
	}

	/* =================== Word =================== */

	private static function blocks( $text ) {
		$b = array( array( 'p', SD_Frontend::school_name(), true ) );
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
			SD_Office::send_docx( ( 'praktiko' === $kind ? 'Πρακτικο-Συλλογου-' : 'Προσκληση-μετακινησης-' ) . current_time( 'Y-m-d' ), self::blocks( $text ), false, 11 );
			exit;
		}

		if ( ! $reqs ) {
			return array( new WP_Error( 'sd', 'Διαλέξτε τουλάχιστον ένα αίτημα.' ), $back );
		}

		if ( 'prak_approve' === $do ) {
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
		);
		if ( 'prosklisi' === $kind ) {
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
		$tpl    = 'praktiko' === $kind ? self::template_praktiko( $reqs, $f ) : self::template_prosklisi( $reqs, $f );
		$prompt = self::prompt( $kind, $tpl );
		$text   = $tpl;
		$note   = 'Κείμενο από το πρότυπο της εφαρμογής.';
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
		echo '<p><a href="' . esc_url( SD_Frontend::url( 'aitimata' ) ) . '">← Όλα τα αιτήματα</a></p>';
		echo '<h2>Πρακτικά Συλλόγου και προσκλήσεις</h2>';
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
		echo '<fieldset class="sd-field" data-prak="praktiko"><legend>Στοιχεία πρακτικού (προαιρετικά· ό,τι λείπει μένει [ ] για συμπλήρωση)</legend><div class="sd-row">';
		echo '<label>Αρ. πρακτικού <input name="no" size="6" value="' . esc_attr( $v( 'no' ) ) . '"></label>';
		echo '<label>Ημερομηνία <input type="date" name="date" value="' . esc_attr( $v( 'date', current_time( 'Y-m-d' ) ) ) . '"></label>';
		echo '<label>Ώρα <input type="time" name="time" value="' . esc_attr( $v( 'time' ) ) . '"></label>';
		echo '<label>Παρόντες <input name="present" size="4" inputmode="numeric" value="' . esc_attr( $v( 'present' ) ) . '"></label>';
		echo '<label>Μέλη συνόλου <input name="members" size="4" inputmode="numeric" value="' . esc_attr( $v( 'members' ) ) . '"></label></div><div class="sd-row">';
		echo '<label>Πρόεδρος <input name="chair" value="' . esc_attr( $v( 'chair', wp_get_current_user()->display_name ) ) . '"></label>';
		echo '<label>Πρακτικογράφος <input name="secretary" value="' . esc_attr( $v( 'secretary' ) ) . '"></label></div></fieldset>';
		echo '<fieldset class="sd-field" data-prak="prosklisi"><legend>Στοιχεία πρόσκλησης (μόνο για επισκέψεις με λεωφορείο)</legend><div class="sd-row">';
		echo '<label>Αρ. πρωτ. <input name="prot" size="8" value="' . esc_attr( $v( 'prot' ) ) . '"></label>';
		echo '<label>Προθεσμία προσφορών <input type="datetime-local" name="deadline" value="' . esc_attr( $v( 'deadline' ) ) . '"></label></div>';
		echo '<label class="sd-block">Τρόπος υποβολής <input name="how" value="' . esc_attr( $v( 'how' ) ) . '" placeholder="π.χ. σε κλειστό φάκελο στο γραφείο του Διευθυντή ή στο email του σχολείου"></label></fieldset>';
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
			if ( 'praktiko' === $draft['kind'] ) {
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
