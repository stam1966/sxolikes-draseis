<?php
/**
 * Ρόλοι και δικαιώματα.
 *
 * Ρόλοι WordPress: Εκπαιδευτικός, Επιτροπή, Διεύθυνση. Ο Διαχειριστής του
 * WordPress είναι ΜΟΝΟ τεχνικός λογαριασμός (CAP_SETUP: τεχνικές ρυθμίσεις και
 * λογαριασμοί χρηστών): δεν βλέπει έντυπα και δεν αποφασίζει, γιατί μπορεί να
 * είναι άλλο πρόσωπο από τον/τη Διευθυντή/ντρια. Όλα τα σχολικά τα κάνει ο ρόλος Διεύθυνσης.
 * Ο ρόλος «Συντονιστής ΣΔ» δεν είναι ρόλος WordPress: ορίζεται ανά Σχέδιο Δράσης.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SD_Roles {

	/** Πρόσβαση στην εφαρμογή. */
	const CAP_ACCESS = 'sd_access';
	/** Προβολή όλων των καταθέσεων, σχόλια, επιστροφή για διόρθωση. */
	const CAP_REVIEW = 'sd_review';
	/** Οργάνωση επισκέψεων και φορέων (Έντυπο 3): η Επιτροπή και η Διεύθυνση. */
	const CAP_VISITS = 'sd_visits';
	/** Σχολικό έτος, τάξεις, Σχέδια Δράσης, πράξεις, ρυθμίσεις. */
	const CAP_MANAGE = 'sd_manage';
	/** Απόφαση ελέγχου (ελέγχθηκε / επιστροφή / έγκριση με πράξη): μόνο ο ρόλος Διεύθυνσης. */
	const CAP_DECIDE = 'sd_decide';
	/** Τεχνικές ρυθμίσεις και λογαριασμοί χρηστών: ο Διαχειριστής και η Διεύθυνση. */
	const CAP_SETUP = 'sd_setup';

	public static function definitions() {
		return array(
			'sd_ekpaideftikos' => array(
				'label' => 'Εκπαιδευτικός',
				'caps'  => array( self::CAP_ACCESS ),
			),
			'sd_epitropi'      => array(
				'label' => 'Επιτροπή',
				// Η Επιτροπή αφορά μόνο την οργάνωση των επισκέψεων και των φορέων.
				'caps'  => array( self::CAP_ACCESS, self::CAP_VISITS ),
			),
			'sd_diefthynsi'    => array(
				'label' => 'Διεύθυνση',
				'caps'  => array( self::CAP_ACCESS, self::CAP_REVIEW, self::CAP_VISITS, self::CAP_MANAGE, self::CAP_DECIDE, self::CAP_SETUP ),
			),
		);
	}

	public static function install() {
		foreach ( self::definitions() as $role => $def ) {
			remove_role( $role );
			$caps = array( 'read' => true );
			foreach ( $def['caps'] as $cap ) {
				$caps[ $cap ] = true;
			}
			add_role( $role, $def['label'], $caps );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array( self::CAP_ACCESS, self::CAP_SETUP ) as $cap ) {
				$admin->add_cap( $cap );
			}
			foreach ( array( self::CAP_REVIEW, self::CAP_VISITS, self::CAP_MANAGE, self::CAP_DECIDE ) as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
	}

	/** Τεχνικός λογαριασμός: Διαχειριστής χωρίς ρόλο Διεύθυνσης. Βλέπει μόνο Ρυθμίσεις και Χρήστες. */
	public static function is_tech_only() {
		return current_user_can( self::CAP_SETUP ) && ! current_user_can( self::CAP_MANAGE );
	}

	public static function role_label( $user ) {
		$defs = self::definitions();
		foreach ( (array) $user->roles as $role ) {
			if ( isset( $defs[ $role ] ) ) {
				return $defs[ $role ]['label'];
			}
			if ( 'administrator' === $role ) {
				return 'Διαχειριστής';
			}
		}
		return '';
	}

	/**
	 * Χρήστες της εφαρμογής (όσοι έχουν ρόλο της), ταξινομημένοι κατά όνομα.
	 */
	public static function app_users() {
		return get_users(
			array(
				'role__in' => array_merge( array_keys( self::definitions() ), array( 'administrator' ) ),
				'orderby'  => 'display_name',
				'order'    => 'ASC',
			)
		);
	}

	/** Έχει ο χρήστης ρόλο της εφαρμογής (όχι μόνο διαχειριστής του WordPress); */
	public static function is_person( $user ) {
		return (bool) array_intersect( array_keys( self::definitions() ), (array) $user->roles );
	}

	/**
	 * Επιλογή εκπαιδευτικών με κουμπιά-ετικέτες, όπως στη Δράση Ενεργού Πολίτη.
	 * $taken: [user_id => αιτία], εμφανίζονται αλλά δεν επιλέγονται (π.χ. «στο ΣΔ2»).
	 * $type: checkbox ή radio· για radio, $none (κείμενο) προσθέτει την επιλογή «κανείς» με τιμή 0.
	 */
	public static function chips( $name, $users, array $checked = array(), array $taken = array(), $type = 'checkbox', $none = '' ) {
		$checked = array_map( 'intval', $checked );
		$h       = '<div class="sd-chips sd-people">';
		if ( 'radio' === $type && '' !== $none ) {
			$h .= '<label class="sd-chip"><input type="radio" name="' . esc_attr( $name ) . '" value="0"' . ( array_filter( $checked ) ? '' : ' checked' ) . '><span>' . esc_html( $none ) . '</span></label>';
		}
		foreach ( $users as $u ) {
			$id   = (int) $u->ID;
			$on   = in_array( $id, $checked, true );
			$busy = isset( $taken[ $id ] ) && ! $on;
			$h   .= '<label class="sd-chip' . ( $busy ? ' is-taken' : '' ) . '"' . ( $busy ? ' title="' . esc_attr( $taken[ $id ] ) . '"' : '' ) . '><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . $id . '"' . ( $on ? ' checked' : '' ) . ( $busy ? ' disabled' : '' ) . '><span>' . esc_html( $u->display_name ) . ( $busy ? ' <small>' . esc_html( $taken[ $id ] ) . '</small>' : '' ) . '</span></label>';
		}
		return $h . '</div>';
	}

	/**
	 * Εκπαιδευτικοί για επιλογές (ομάδες, τμήματα) και email: χωρίς τον κοινό
	 * λογαριασμό διαχειριστή του σχολείου, εκτός αν είναι ήδη επιλεγμένος ($keep).
	 * Αν δεν υπάρχει κανείς με ρόλο της εφαρμογής, επιστρέφει όλους.
	 */
	public static function people( array $keep = array() ) {
		$all  = self::app_users();
		$keep = array_map( 'intval', $keep );
		$out  = array_values(
			array_filter(
				$all,
				function ( $u ) use ( $keep ) {
					return self::is_person( $u ) || in_array( (int) $u->ID, $keep, true );
				}
			)
		);
		return $out ? $out : $all;
	}
}
