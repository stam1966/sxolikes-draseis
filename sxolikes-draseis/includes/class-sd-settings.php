<?php
/**
 * Ρυθμίσεις της Διεύθυνσης: όνομα σχολείου, κάρτα τόπου για τον βοηθό AI,
 * προθεσμία του Εντύπου 1Α.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SD_Settings {

	public static function handle( $do ) {
		if ( ! in_array( $do, array( 'save_settings', 'update_check', 'load_place_card' ), true ) ) {
			return null;
		}
		$back = SD_Frontend::url( 'rythmiseis' );
		if ( ! current_user_can( SD_Roles::CAP_SETUP ) ) {
			return array( new WP_Error( 'sd', 'Μόνο η Διεύθυνση αλλάζει τις ρυθμίσεις.' ), $back );
		}
		$school = current_user_can( SD_Roles::CAP_MANAGE );
		$tech = current_user_can( 'manage_options' );
		if ( 'load_place_card' === $do && ! SD_Install::is_origin() ) {
			return array( new WP_Error( 'sd', 'Η έτοιμη κάρτα τόπου υπάρχει μόνο για το αρχικό σχολείο.' ), $back );
		}
		if ( in_array( $do, array( 'load_place_card', 'update_check' ), true ) && ! $tech ) {
			return array( new WP_Error( 'sd', 'Αυτή η ρύθμιση είναι μόνο για τον Διαχειριστή.' ), $back );
		}
		if ( 'load_place_card' === $do ) {
			$card = file_get_contents( SD_DIR . 'data/karta-topou.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $card ) {
				return array( new WP_Error( 'sd', 'Η έτοιμη κάρτα τόπου δεν βρέθηκε.' ), $back );
			}
			update_option( SD_Ai::OPT_PLACE, sanitize_textarea_field( $card ) );
			return array( true, $back );
		}
		if ( 'update_check' === $do ) {
			$info = SD_Updater::check_now();
			return array( $info ? true : new WP_Error( 'sd', 'Ο έλεγχος για νέα έκδοση απέτυχε. Δείτε την αιτία παρακάτω.' ), $back . '#enimeroseis' );
		}
		$name = isset( $_POST['school_name'] ) ? sanitize_text_field( wp_unslash( $_POST['school_name'] ) ) : '';
		$card = isset( $_POST['place_card'] ) ? sanitize_textarea_field( wp_unslash( $_POST['place_card'] ) ) : '';
		$dl   = isset( $_POST['deadline_f1a'] ) ? sanitize_text_field( wp_unslash( $_POST['deadline_f1a'] ) ) : '';
		if ( '' !== $name && $school ) {
			update_option( 'sd_school_name', $name );
		}
		if ( isset( $_POST['school_area'] ) && $school ) {
			update_option( 'sd_school_area', sanitize_text_field( wp_unslash( $_POST['school_area'] ) ) );
		}
		if ( isset( $_POST['school_latlng'] ) && $school ) {
			$ll = trim( sanitize_text_field( wp_unslash( $_POST['school_latlng'] ) ) );
			if ( '' !== $ll && ! preg_match( '/^-?\d{1,2}(?:\.\d+)?\s*[,;]\s*-?\d{1,3}(?:\.\d+)?$/', $ll ) ) {
				return array( new WP_Error( 'sd', 'Η θέση του σχολείου γράφεται ως «πλάτος, μήκος», π.χ. 38.8990, 22.4340.' ), $back );
			}
			update_option( 'sd_school_latlng', $ll );
		}
		// Κάθε ενότητα των ρυθμίσεων έχει δική της φόρμα: αλλάζουν μόνο όσα πεδία στάλθηκαν.
		if ( isset( $_POST['logo_url'] ) && $tech ) {
			update_option( 'sd_logo_url', esc_url_raw( trim( wp_unslash( $_POST['logo_url'] ) ), array( 'https', 'http' ) ) );
		}
		if ( isset( $_POST['place_card'] ) && $tech ) {
			update_option( SD_Ai::OPT_PLACE, $card );
		}
		if ( ! isset( $_POST['deadline_f1a'] ) || ! $school ) {
			return array( true, $back . '#topos' );
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dl ) ) {
			update_option( SD_Workshops::OPT_DEADLINE, $dl );
		}
		$dl4 = isset( $_POST['deadline_f4'] ) ? sanitize_text_field( wp_unslash( $_POST['deadline_f4'] ) ) : '';
		update_option( SD_F4::OPT_DEADLINE, preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dl4 ) ? $dl4 : '' );
		foreach ( array( 'deadline_f2' => SD_Timeline::OPT_DEADLINE_F2, 'deadline_sxtm' => SD_Timeline::OPT_DEADLINE_SXTM, 'deadline_plans' => SD_PlanUI::OPT_DEADLINE ) as $field => $opt ) {
			$v = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
			update_option( $opt, preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '' );
		}
		return array( true, $back );
	}

	/** Το πλαίσιο «Για τους/τις εκπαιδευτικούς» για την κεντρική ιστοσελίδα του σχολείου. */
	public static function site_entry_html() {
		$url  = SD_Install::app_url();
		$icon = '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V6a2 2 0 0 1 2-2h9l5 5v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z"/><path d="M14 4v5h5M8 13h8M8 17h5"/></svg>';
		return '<div style="max-width:340px;border-radius:18px;padding:20px 20px 18px;background:linear-gradient(160deg,#2f6f73,#1d4f52);color:#ffffff;font-family:inherit;line-height:1.45;box-sizing:border-box">'
			. $icon
			. '<p style="margin:8px 0 4px;font-size:1.15em;font-weight:700;color:#ffffff">Για τους/τις εκπαιδευτικούς</p>'
			. '<p style="margin:0 0 14px;font-size:.95em;color:#e4f0ef">Εργαστήρια, Ενεργός Πολίτης, επισκέψεις και τα έντυπα της χρονιάς.</p>'
			. '<a href="' . esc_url( $url ) . '" style="display:inline-block;background:#ffffff;color:#1d4f52;font-weight:700;text-decoration:none;padding:10px 18px;border-radius:999px">Είσοδος στις Σχολικές Δράσεις &rarr;</a>'
			. '</div>';
	}

	private static function site_entry() {
		$html = self::site_entry_html();
		echo SD_Docs::fold_open( 'Είσοδος από την ιστοσελίδα του σχολείου', '<span>Πλαίσιο με σύνδεσμο για την κεντρική ιστοσελίδα</span>', false, 'id="eisodos"' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<p>Βάλτε αυτό το πλαίσιο στην κεντρική ιστοσελίδα του σχολείου, ώστε οι εκπαιδευτικοί να μπαίνουν με ένα κλικ. Οδηγεί στη σύνδεση και μετά στην αρχική τους.</p>';
		echo '<div style="margin:1rem 0">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<ol class="sd-steps"><li>Στη διαχείριση της κεντρικής ιστοσελίδας: <strong>Εμφάνιση → Widgets</strong> (ή μια σελίδα), προσθέστε μπλοκ <strong>«Προσαρμοσμένη HTML»</strong>.</li><li>Πατήστε «Αντιγραφή» εδώ και επικολλήστε τον κώδικα στο μπλοκ. Αποθήκευση.</li><li>Προαιρετικά, στο <strong>Εμφάνιση → Μενού</strong> προσθέστε «Προσαρμοσμένο σύνδεσμο» με κείμενο «Εκπαιδευτικοί» και διεύθυνση <code>' . esc_html( SD_Install::app_url() ) . '</code>.</li></ol>';
		echo '<div class="sd-copy"><div class="sd-copy-head"><strong>Κώδικας για το μπλοκ «Προσαρμοσμένη HTML»</strong> <button class="sd-button sd-small" type="button" data-copy>Αντιγραφή</button></div>';
		echo '<textarea rows="5" readonly>' . esc_textarea( $html ) . '</textarea></div>' . SD_Docs::fold_close(); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function render() {
		echo '<h2>Ρυθμίσεις</h2>';
		// Τα τεχνικά (λογότυπο, είσοδος από την ιστοσελίδα, βοηθός AI, κάρτα τόπου, ενημερώσεις) μόνο για τον Διαχειριστή.
		$tech = current_user_can( 'manage_options' );
		echo '<p class="sd-help">Κάθε ενότητα ανοίγει με ένα κλικ. Στην κεφαλίδα της φαίνεται η τρέχουσα κατάσταση.</p>';
		$dl   = array();
		foreach ( array( '1Α' => SD_Workshops::deadline(), 'Έντ. 4' => SD_F4::deadline() ) as $k => $d ) {
			if ( $d ) {
				$dl[] = '<span>' . esc_html( $k ) . ': ' . esc_html( mysql2date( 'd/m/Y', $d ) ) . '</span>';
			}
		}
		$card   = trim( SD_Ai::place_card() );
		$school = current_user_can( SD_Roles::CAP_MANAGE );
		echo '<div class="sd-fold-group" data-fold-group>';
		if ( ! $school ) {
			// Τεχνικός λογαριασμός: μόνο το λογότυπο από τα βασικά· όνομα και προθεσμίες είναι της Διεύθυνσης.
			echo SD_Docs::fold_open( 'Λογότυπο', '' !== (string) get_option( 'sd_logo_url', '' ) ? '<span>ορισμένο</span>' : '<span>προεπιλογή</span>', true, 'id="vasika"' ); // phpcs:ignore WordPress.Security.EscapeOutput
			SD_Frontend::form_open( 'save_settings' );
			echo '<label class="sd-block">Λογότυπο σχολείου (διεύθυνση εικόνας, π.χ. το εικονίδιο της ιστοσελίδας του σχολείου· κενό = το εικονίδιο του ιστότοπου ή «ΣΔ») <input type="url" name="logo_url" value="' . esc_attr( (string) get_option( 'sd_logo_url', '' ) ) . '" placeholder="https://…/favicon-150x150.png"></label>';
			echo '<p class="sd-help">Το όνομα του σχολείου και οι προθεσμίες ορίζονται από λογαριασμό Διεύθυνσης.</p>';
			echo '<p><button class="sd-button" type="submit">Αποθήκευση</button></p></form>' . SD_Docs::fold_close(); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
		echo SD_Docs::fold_open( 'Σχολείο και προθεσμίες', '<span>' . esc_html( SD_Frontend::school_name() ) . '</span>' . implode( '', $dl ), true, 'id="vasika"' ); // phpcs:ignore WordPress.Security.EscapeOutput
		SD_Frontend::form_open( 'save_settings' );
		echo '<label class="sd-block">Όνομα σχολείου (κεφαλίδα και εκτυπώσεις) <input name="school_name" value="' . esc_attr( (string) get_option( 'sd_school_name', '' ) ) . '" placeholder="π.χ. 5ο Δημοτικό Σχολείο Λαμίας"></label>';
		echo '<label class="sd-block">Περιοχή του σχολείου (μπαίνει στις οδηγίες του βοηθού AI, χωρίς διεύθυνση) <input name="school_area" value="' . esc_attr( (string) get_option( 'sd_school_area', '' ) ) . '" placeholder="π.χ. Λαμία, κέντρο"></label>';
		echo '<label class="sd-block">Θέση του σχολείου στον Χάρτη τόπου (πλάτος, μήκος· προαιρετικό) <input name="school_latlng" value="' . esc_attr( (string) get_option( 'sd_school_latlng', '' ) ) . '" placeholder="38.8990, 22.4340"></label>';
		if ( $tech ) {
			echo '<label class="sd-block">Λογότυπο σχολείου (διεύθυνση εικόνας, π.χ. το εικονίδιο της ιστοσελίδας του σχολείου· κενό = το εικονίδιο του ιστότοπου ή «ΣΔ») <input type="url" name="logo_url" value="' . esc_attr( (string) get_option( 'sd_logo_url', '' ) ) . '" placeholder="https://…/favicon-150x150.png"></label>';
		}
		echo '<label class="sd-block">Προθεσμία καταχώρισης Σχεδίων Δράσης στην πλατφόρμα του ΙΕΠ (προαιρετικό) <input type="date" name="deadline_plans" value="' . esc_attr( SD_PlanUI::deadline() ) . '"></label>';
		echo '<label class="sd-block">Προθεσμία υποβολής Εντύπου 1Α <input type="date" name="deadline_f1a" value="' . esc_attr( SD_Workshops::deadline() ) . '"></label>';
		echo '<label class="sd-block">Προθεσμία Εντύπου 2 · Ενεργός Πολίτης (προαιρετικό) <input type="date" name="deadline_f2" value="' . esc_attr( SD_Timeline::deadline_f2() ) . '"></label>';
		echo '<label class="sd-block">Προθεσμία Σχεδίου Δράσης Τμήματος · Πλατφόρμα 21+ (προαιρετικό) <input type="date" name="deadline_sxtm" value="' . esc_attr( SD_Timeline::deadline_sxtm() ) . '"></label>';
		echo '<label class="sd-block">Προθεσμία υποβολής Εντύπου 4 (αποτίμηση, προαιρετικό) <input type="date" name="deadline_f4" value="' . esc_attr( SD_F4::deadline() ) . '"></label>';
		echo '<p class="sd-help">Οι προθεσμίες εμφανίζονται στην αρχική οθόνη κάθε εκπαιδευτικού. Όσα βήματα τις ξεπεράσουν σημειώνονται «Εκπρόθεσμο».</p>';
		echo '<p><button class="sd-button" type="submit">Αποθήκευση</button></p></form>' . SD_Docs::fold_close(); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! $tech ) {
			SD_Notify::render_settings();
			echo '</div><p class="sd-help">Οι τεχνικές ρυθμίσεις (βοηθός AI, κάρτα τόπου, ενημερώσεις, είσοδος από την ιστοσελίδα) φαίνονται μόνο στον Διαχειριστή.</p>';
			return;
		}
		echo SD_Docs::fold_open( 'Κάρτα τόπου για τον βοηθό AI', '' !== $card ? '<span>' . (int) count( array_filter( array_map( 'trim', explode( "\n", $card ) ) ) ) . ' γραμμές</span>' : '<span>κενή</span>', false, 'id="topos"' ); // phpcs:ignore WordPress.Security.EscapeOutput
		SD_Frontend::form_open( 'save_settings' );
		echo '<p class="sd-help">Μνημεία, φυσικοί χώροι, φορείς, ΚΕΠΕΑ και προγράμματα της περιοχής. Μπαίνει σε κάθε prompt του βοηθού AI, ώστε οι προτάσεις να είναι ρεαλιστικές για τον τόπο μας. Χωρίς προσωπικά στοιχεία.</p>';
		echo '<textarea name="place_card" rows="12" placeholder="π.χ.&#10;Μνημεία: Κάστρο Λαμίας, ...&#10;Φύση: Σπερχειός, Μαλιακός κόλπος, Οίτη, ...&#10;Φορείς: Δήμος Λαμιέων, ΚΕΠΕΑ ..., Αρχαιολογικό Μουσείο Λαμίας, ...">' . esc_textarea( SD_Ai::place_card() ) . '</textarea>';
		echo '<p><button class="sd-button" type="submit">Αποθήκευση</button></p></form>';
		if ( SD_Install::is_origin() ) {
		SD_Frontend::form_open( 'load_place_card' );
		echo '<p class="sd-help">Έτοιμη κάρτα τόπου για τη Ροδίτσα και τη Φθιώτιδα, ελεγμένη με επίσημες πηγές (ίδια βάση με τον Χάρτη τόπου). Αντικαθιστά ό,τι έχει γραφτεί παραπάνω.</p>';
		echo '<p><button class="sd-button sd-small sd-quiet" type="submit" onclick="return confirm(\'Να αντικατασταθεί η κάρτα τόπου με την έτοιμη;\');">Φόρτωση έτοιμης κάρτας τόπου</button></p></form>';
		}
		echo SD_Docs::fold_close(); // phpcs:ignore WordPress.Security.EscapeOutput

		self::site_entry();
		if ( $school ) {
			SD_Notify::render_settings();
		}
		SD_AiField::render_settings();

		echo SD_Docs::fold_open( 'Ενημερώσεις της εφαρμογής', '<span>Έκδοση ' . esc_html( SD_VERSION ) . '</span>', false, 'id="enimeroseis"' ) . '<p>' . SD_Updater::status_html() . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<p class="sd-help">Οι νέες εκδόσεις έρχονται από το GitHub και εμφανίζονται στα «Πρόσθετα» της διαχείρισης του WordPress. Εκεί μπορείτε να ενεργοποιήσετε και τις αυτόματες ενημερώσεις.</p>';
		SD_Frontend::form_open( 'update_check' );
		echo '<button class="sd-button sd-small" type="submit">Έλεγχος τώρα</button></form>' . SD_Docs::fold_close() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
