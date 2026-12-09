/* Σχολικές Δράσεις — μετρητές χαρακτήρων και αντιγραφή κειμένων. */
( function () {
	'use strict';

	// Όπως στον server: κάθε αλλαγή γραμμής μετρά ένας χαρακτήρας.
	function len( text ) {
		return Array.from( text.replace( /\r\n/g, '\n' ) ).length;
	}

	document.querySelectorAll( 'textarea[data-limit]' ).forEach( function ( ta ) {
		var limit = parseInt( ta.getAttribute( 'data-limit' ), 10 );
		var out = document.createElement( 'span' );
		out.className = 'sd-counter';
		out.setAttribute( 'aria-live', 'polite' );
		ta.insertAdjacentElement( 'afterend', out );
		function update() {
			var n = len( ta.value );
			out.textContent = n + ' / ' + limit + ' χαρακτήρες';
			out.classList.toggle( 'sd-over', n > limit );
		}
		ta.addEventListener( 'input', update );
		update();
	} );

	// Έντυπο 1Α: η υποθεματική αλλάζει με τη θεματική (ορίζεται από την τάξη).
	document.querySelectorAll( 'select[data-subthemes]' ).forEach( function ( sel ) {
		var map = JSON.parse( sel.getAttribute( 'data-subthemes' ) || '{}' );
		var form = sel.closest( 'form' );
		var out = form ? form.querySelector( '[data-subtheme-out]' ) : null;
		if ( ! out ) {
			return;
		}
		sel.addEventListener( 'change', function () {
			out.textContent = map[ sel.value ] || '—';
		} );
	} );

	// Έντυπο 2: ζωντανό άθροισμα ωρών (μάθημα / στάδια).
	var sums = {};
	document.querySelectorAll( 'input[data-sum]' ).forEach( function ( inp ) {
		var key = inp.getAttribute( 'data-sum' );
		( sums[ key ] = sums[ key ] || [] ).push( inp );
	} );
	Object.keys( sums ).forEach( function ( key ) {
		var out = document.getElementById( key );
		function update() {
			var total = 0;
			sums[ key ].forEach( function ( i ) {
				total += parseInt( i.value, 10 ) || 0;
			} );
			if ( out ) {
				out.textContent = total;
				out.classList.toggle( 'sd-over', total !== 10 );
			}
		}
		sums[ key ].forEach( function ( i ) {
			i.addEventListener( 'input', update );
		} );
		update();
	} );

	// Επικολλημένα κείμενα: στέλνονται κωδικοποιημένα (base64), γιατί τα φίλτρα
	// ασφαλείας του server απορρίπτουν συχνά μεγάλα κείμενα με σύμβολα.
	function b64( text ) {
		var bytes = new TextEncoder().encode( text ), bin = '', i;
		for ( i = 0; i < bytes.length; i += 8192 ) {
			bin += String.fromCharCode.apply( null, bytes.subarray( i, i + 8192 ) );
		}
		return btoa( bin );
	}
	document.querySelectorAll( 'textarea[data-b64]' ).forEach( function ( ta ) {
		var form = ta.form, name = ta.name;
		if ( ! form || ! name || ! window.TextEncoder ) {
			return;
		}
		form.addEventListener( 'submit', function () {
			var h = form.querySelector( 'input[name="' + name + '_b64"]' );
			if ( ! h ) {
				h = document.createElement( 'input' );
				h.type = 'hidden';
				h.name = name + '_b64';
				form.appendChild( h );
			}
			h.value = b64( ta.value );
			ta.removeAttribute( 'name' );
		} );
		// Επιστροφή με «Πίσω»: το πεδίο ξαναπαίρνει το όνομά του.
		window.addEventListener( 'pageshow', function () {
			ta.name = name;
		} );
	} );

	document.querySelectorAll( '[data-copy]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var box = btn.closest( '.sd-copy' );
			var ta = box ? box.querySelector( 'textarea' ) : null;
			if ( ! ta ) {
				return;
			}
			function done() {
				var old = btn.textContent;
				btn.textContent = 'Αντιγράφηκε';
				setTimeout( function () {
					btn.textContent = old;
				}, 1500 );
			}
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( ta.value ).then( done );
			} else {
				ta.select();
				document.execCommand( 'copy' );
				done();
			}
		} );
	} );

	/* Έντυπο 3: εμφανίζεται μόνο το μέρος (Α ή Β) που επιλέχθηκε. */
	document.querySelectorAll( '[data-sd-req]' ).forEach( function ( form ) {
		function sync() {
			var on = form.querySelector( 'input[name="part"]:checked' );
			var part = on ? on.value : 'A';
			form.querySelectorAll( '[data-part]' ).forEach( function ( sec ) {
				sec.hidden = sec.getAttribute( 'data-part' ) !== part;
			} );
		}
		form.querySelectorAll( 'input[name="part"]' ).forEach( function ( r ) {
			r.addEventListener( 'change', sync );
		} );
		sync();
	} );
}() );

/* Προειδοποίηση για μη αποθηκευμένες αλλαγές σε φόρμες της εφαρμογής. */
( function () {
	'use strict';
	var dirty = null;
	document.querySelectorAll( 'form.sd-form' ).forEach( function ( form ) {
		if ( form.hasAttribute( 'data-autosave' ) ) {
			return; // αποθηκεύεται μόνη της
		}
		// Μόνο φόρμες με πεδία κειμένου (όχι φόρμες-κουμπιά ενεργειών).
		if ( ! form.querySelector( 'textarea, input[type="text"], input:not([type]), input[type="date"], input[type="number"]' ) ) {
			return;
		}
		var submit = form.querySelector( 'button[type="submit"], button:not([type])' );
		// Φόρμες ελέγχου (κουμπιά με απόφαση): χωρίς κουμπί γρήγορης αποθήκευσης,
		// για να μη σταλεί κατά λάθος απόφαση· μένει μόνο η προειδοποίηση.
		if ( submit && submit.name ) {
			submit = null;
		}
		function mark( e ) {
			if ( e && e.target && e.target.closest && e.target.closest( '.sd-copy' ) ) {
				return; // τα κουτιά των prompts δεν είναι στοιχεία της φόρμας
			}
			if ( dirty === form ) {
				return;
			}
			dirty = form;
			if ( submit && ! form.querySelector( '.sd-dirty-bar' ) ) {
				var bar = document.createElement( 'div' );
				bar.className = 'sd-dirty-bar';
				bar.setAttribute( 'role', 'status' );
				var txt = document.createElement( 'span' );
				txt.textContent = 'Έχετε αλλαγές που δεν αποθηκεύτηκαν.';
				var btn = document.createElement( 'button' );
				btn.type = 'submit';
				btn.className = 'sd-button sd-small';
				btn.textContent = 'Αποθήκευση';
				bar.appendChild( txt );
				bar.appendChild( btn );
				form.appendChild( bar );
			}
		}
		form.addEventListener( 'input', mark );
		form.addEventListener( 'change', mark );
		form.addEventListener( 'submit', function () {
			dirty = null;
		} );
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );
}() );

/* Κουμπί ✨ σε κάθε πεδίο κειμένου: πρόταση AI (με κλειδί API) ή έτοιμο prompt για δωρεάν AI. */
( function () {
	'use strict';
	var node = document.getElementById( 'sd-ai-cfg' );
	if ( ! node ) {
		return;
	}
	var cfg;
	try {
		cfg = JSON.parse( node.textContent );
	} catch ( e ) {
		return;
	}

	function baseName( name ) {
		return ( name || '' ).replace( /\[.*$/, '' );
	}
	function skipped( el ) {
		return ! el.name || el.hasAttribute( 'data-noai' ) || cfg.skip.indexOf( baseName( el.name ) ) !== -1;
	}
	// Η ετικέτα ενός πεδίου: το κείμενο του <label> χωρίς το ίδιο το πεδίο, ή η επικεφαλίδα της γραμμής πίνακα.
	function labelOf( el ) {
		var lab = el.closest( 'label' );
		var txt = '';
		if ( lab ) {
			lab.childNodes.forEach( function ( n ) {
				if ( n.nodeType === 3 || ( n.nodeType === 1 && ! n.matches( 'textarea, input, select, button, .sd-counter, .sd-ai-btn, .sd-ai-panel' ) ) ) {
					txt += ' ' + n.textContent;
				}
			} );
		}
		if ( ! txt.trim() ) {
			var row = el.closest( 'tr' );
			var th = row ? row.querySelector( 'th' ) : null;
			txt = th ? th.textContent : '';
		}
		if ( ! txt.trim() ) {
			var fs = el.closest( 'fieldset' );
			var lg = fs ? fs.querySelector( 'legend' ) : null;
			txt = lg ? lg.textContent : el.name;
		}
		// Η ενότητα όπου βρίσκεται το πεδίο (π.χ. θεματικός κύκλος, στόχος), για να μην μπερδεύονται ίδιες ετικέτες.
		var box = el.closest( 'fieldset, section' );
		var hd = box ? box.querySelector( 'legend, h3, h4' ) : null;
		var hs = hd ? hd.textContent.replace( /\s+/g, ' ' ).trim() : '';
		var ctx = hs && txt.indexOf( hs ) === -1 ? hs + ' – ' : '';
		return ( ctx + txt ).replace( /\s+/g, ' ' ).trim().slice( 0, 200 );
	}
	function others( form, target ) {
		var out = [];
		form.querySelectorAll( 'textarea, input[type="text"], input:not([type])' ).forEach( function ( el ) {
			if ( el === target || skipped( el ) || el.closest( '.sd-ai-panel' ) || ! el.value.trim() ) {
				return;
			}
			out.push( { name: el.name, label: labelOf( el ), value: el.value.slice( 0, 600 ) } );
		} );
		return out.slice( 0, 30 );
	}
	function request( el, mode ) {
		var body = new URLSearchParams();
		body.append( 'action', 'sd_ai_field' );
		body.append( 'nonce', cfg.nonce );
		body.append( 'type', cfg.type );
		body.append( 'id', cfg.id );
		body.append( 'field', el.name );
		body.append( 'label', labelOf( el ) );
		body.append( 'current', el.value );
		body.append( 'limit', el.getAttribute( 'data-limit' ) || el.getAttribute( 'maxlength' ) || '' );
		body.append( 'mode', mode );
		body.append( 'others', JSON.stringify( others( el.form, el ) ) );
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json().catch( function () {
					return { success: false, data: { msg: 'Μη αναμενόμενη απάντηση (' + r.status + ').' } };
				} );
			} );
	}
	function btn( text, cls ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'sd-button sd-small ' + ( cls || '' );
		b.textContent = text;
		return b;
	}
	function copy( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		var ta = document.createElement( 'textarea' );
		ta.value = text;
		document.body.appendChild( ta );
		ta.select();
		document.execCommand( 'copy' );
		ta.remove();
		return Promise.resolve();
	}
	function setValue( el, v ) {
		el.value = v;
		el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	// Πάνελ «δωρεάν AI»: αντιγραφή του prompt και άνοιγμα της σελίδας που διαλέγει ο/η εκπαιδευτικός.
	function promptPanel( panel, prompt, note ) {
		panel.innerHTML = '';
		var p = document.createElement( 'p' );
		p.className = 'sd-help';
		p.textContent = ( note ? note + ' ' : '' ) + 'Πατήστε ένα εργαλείο: το prompt αντιγράφεται και ανοίγει νέα καρτέλα. Εκεί κάντε επικόλληση (Ctrl+V), και φέρτε την απάντηση εδώ στο πεδίο.';
		panel.appendChild( p );
		var row = document.createElement( 'div' );
		row.className = 'sd-ai-actions';
		cfg.sites.forEach( function ( s ) {
			var b = btn( 'Αντιγραφή και άνοιγμα ' + s.label );
			b.addEventListener( 'click', function () {
				copy( prompt ).then( function () {
					b.textContent = 'Αντιγράφηκε · ' + s.label;
				} );
				window.open( s.url, '_blank', 'noopener' );
			} );
			row.appendChild( b );
		} );
		var only = btn( 'Μόνο αντιγραφή', 'sd-quiet' );
		only.addEventListener( 'click', function () {
			copy( prompt ).then( function () {
				only.textContent = 'Αντιγράφηκε';
			} );
		} );
		row.appendChild( only );
		var close = btn( 'Κλείσιμο', 'sd-quiet' );
		close.addEventListener( 'click', function () {
			panel.remove();
		} );
		row.appendChild( close );
		panel.appendChild( row );
		var det = document.createElement( 'details' );
		det.innerHTML = '<summary>Δείτε το prompt</summary>';
		var ta = document.createElement( 'textarea' );
		ta.readOnly = true;
		ta.rows = 8;
		ta.value = prompt;
		det.appendChild( ta );
		panel.appendChild( det );
	}

	function answerPanel( panel, el, text, prompt ) {
		panel.innerHTML = '';
		var h = document.createElement( 'p' );
		h.className = 'sd-ai-title';
		h.textContent = 'Πρόταση AI · ελέγξτε την πριν τη χρησιμοποιήσετε';
		panel.appendChild( h );
		var box = document.createElement( 'div' );
		box.className = 'sd-ai-text';
		box.textContent = text;
		panel.appendChild( box );
		var limit = parseInt( el.getAttribute( 'data-limit' ) || '0', 10 );
		if ( limit && Array.from( text ).length > limit ) {
			var w = document.createElement( 'p' );
			w.className = 'sd-ai-warn';
			w.textContent = 'Ξεπερνά το όριο των ' + limit + ' χαρακτήρων· θα χρειαστεί συντόμευση.';
			panel.appendChild( w );
		}
		var row = document.createElement( 'div' );
		row.className = 'sd-ai-actions';
		var rep = btn( 'Αντικατάσταση' );
		rep.addEventListener( 'click', function () {
			setValue( el, text );
			panel.remove();
			el.focus();
		} );
		var add = btn( 'Προσθήκη στο τέλος', 'sd-quiet' );
		add.addEventListener( 'click', function () {
			setValue( el, el.value.trim() ? el.value.replace( /\s+$/, '' ) + '\n' + text : text );
			panel.remove();
			el.focus();
		} );
		var again = btn( 'Άλλη πρόταση', 'sd-quiet' );
		again.addEventListener( 'click', function () {
			run( el, panel );
		} );
		var close = btn( 'Απόρριψη', 'sd-quiet' );
		close.addEventListener( 'click', function () {
			panel.remove();
		} );
		[ rep, add, again, close ].forEach( function ( b ) {
			row.appendChild( b );
		} );
		panel.appendChild( row );
		if ( prompt ) {
			// Δεύτερη γνώμη: prompt που ζητά από άλλο AI να ελέγξει την πρόταση.
			var limitTxt = limit ? ' (όριο ' + limit + ' χαρακτήρες)' : '';
			var review = prompt +
				'\n\n---\nΟι οδηγίες μορφής παραπάνω αφορούσαν την αρχική πρόταση. Τώρα ζητώ έλεγχο.' +
				'\nΈνα εργαλείο AI πρότεινε για το πεδίο «' + labelOf( el ) + '»' + limitTxt + ' το εξής κείμενο:\n«' + text + '»' +
				'\n\nΈλεγξε την πρόταση ως δεύτερη γνώμη:' +
				'\n1. Είναι ακριβής και ρεαλιστική για δημόσιο Δημοτικό Σχολείο; Υπάρχουν τοπικά στοιχεία (μνημεία, φορείς, προγράμματα, ημερομηνίες) που μπορεί να είναι λάθος ή επινοημένα;' +
				'\n2. Ταιριάζει στο πεδίο του εντύπου και στην ηλικία των παιδιών;' +
				'\n3. Σέβεται το όριο χαρακτήρων, αν υπάρχει;' +
				'\nΓράψε σύντομα τι θα άλλαζες και γιατί, και μετά μια διορθωμένη εκδοχή, έτοιμη να μπει στο έντυπο.';
			var chk = document.createElement( 'div' );
			chk.className = 'sd-ai-check';
			var lab = document.createElement( 'span' );
			lab.className = 'sd-ai-check-label';
			lab.textContent = 'Έλεγχος σε άλλο AI:';
			chk.appendChild( lab );
			cfg.sites.forEach( function ( s ) {
				var b = btn( s.label, 'sd-quiet' );
				b.title = 'Αντιγράφει prompt ελέγχου (με την πρόταση) και ανοίγει το ' + s.label;
				b.addEventListener( 'click', function () {
					copy( review ).then( function () {
						b.textContent = 'Αντιγράφηκε · ' + s.label;
					} );
					window.open( s.url, '_blank', 'noopener' );
				} );
				chk.appendChild( b );
			} );
			var onlyR = btn( 'Μόνο αντιγραφή', 'sd-quiet' );
			onlyR.addEventListener( 'click', function () {
				copy( review ).then( function () {
					onlyR.textContent = 'Αντιγράφηκε';
				} );
			} );
			chk.appendChild( onlyR );
			panel.appendChild( chk );
			var hint = document.createElement( 'p' );
			hint.className = 'sd-help';
			hint.textContent = 'Στη νέα καρτέλα κάντε επικόλληση (Ctrl+V). Το άλλο AI ελέγχει την πρόταση και δίνει διορθωμένη εκδοχή.';
			panel.appendChild( hint );

			var det = document.createElement( 'details' );
			det.innerHTML = '<summary>Αρχικό prompt (για ανεξάρτητη δεύτερη πρόταση)</summary>';
			var inner = document.createElement( 'div' );
			det.appendChild( inner );
			det.addEventListener( 'toggle', function () {
				if ( det.open && ! inner.childNodes.length ) {
					promptPanel( inner, prompt, '' );
					inner.querySelectorAll( 'button' ).forEach( function ( b ) {
						if ( b.textContent === 'Κλείσιμο' ) {
							b.remove();
						}
					} );
				}
			} );
			panel.appendChild( det );
		}
	}

	function run( el, panel ) {
		panel.innerHTML = '<p class="sd-ai-wait" role="status">' + ( cfg.api ? 'Το AI γράφει πρόταση…' : 'Ετοιμάζεται το prompt…' ) + '</p>';
		request( el, cfg.api ? 'api' : 'prompt' ).then( function ( res ) {
			var d = res && res.data ? res.data : {};
			if ( res && res.success && d.text ) {
				answerPanel( panel, el, d.text, d.prompt );
			} else if ( res && res.success && d.prompt ) {
				promptPanel( panel, d.prompt, '' );
			} else if ( d.prompt ) {
				promptPanel( panel, d.prompt, d.msg || '' );
			} else {
				panel.innerHTML = '';
				var e = document.createElement( 'p' );
				e.className = 'sd-ai-warn';
				e.textContent = d.msg || 'Κάτι πήγε στραβά. Δοκιμάστε ξανά.';
				panel.appendChild( e );
			}
		} ).catch( function () {
			panel.innerHTML = '<p class="sd-ai-warn">Δεν υπάρχει σύνδεση. Δοκιμάστε ξανά.</p>';
		} );
	}

	document.querySelectorAll( 'form.sd-form textarea' ).forEach( function ( el ) {
		if ( el.readOnly || el.disabled || skipped( el ) || el.closest( '.sd-copy' ) ) {
			return;
		}
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'sd-ai-btn';
		b.title = cfg.api ? 'Πρόταση AI για αυτό το πεδίο' : 'Prompt για αυτό το πεδίο, για δωρεάν εργαλείο AI';
		b.setAttribute( 'aria-label', b.title );
		b.innerHTML = '<span aria-hidden="true">✨</span> AI';
		var anchor = el.nextElementSibling && el.nextElementSibling.classList.contains( 'sd-counter' ) ? el.nextElementSibling : el;
		anchor.insertAdjacentElement( 'afterend', b );
		b.addEventListener( 'click', function () {
			var panel = b.nextElementSibling && b.nextElementSibling.classList.contains( 'sd-ai-panel' ) ? b.nextElementSibling : null;
			if ( ! panel ) {
				panel = document.createElement( 'div' );
				panel.className = 'sd-ai-panel';
				b.insertAdjacentElement( 'afterend', panel );
			}
			run( el, panel );
		} );
	} );
}() );
// Ακορντεόν και μενού κορυφής.
( function () {
	'use strict';

	// Ανοίγει ένας θεματικός κύκλος, κλείνουν οι άλλοι (και σε browser χωρίς <details name>).
	var acc = document.querySelectorAll( 'details[data-accordion]' );
	acc.forEach( function ( det ) {
		det.addEventListener( 'toggle', function () {
			if ( det.open ) {
				acc.forEach( function ( o ) {
					if ( o !== det && o.open ) {
						o.open = false;
					}
				} );
			}
		} );
	} );

	// Τα μενού της κορυφής κλείνουν με κλικ έξω από αυτά ή με Esc.
	var menus = document.querySelectorAll( '.sd-nav details' );
	function closeOutside( target ) {
		menus.forEach( function ( d ) {
			if ( d.open && ! d.contains( target ) && ! ( d.classList.contains( 'sd-nav-toggle' ) && target && target.closest && target.closest( '.sd-nav' ) ) ) {
				d.open = false;
			}
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		closeOutside( e.target );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			closeOutside( null );
		}
	} );
}() );

/* Εργαστήρια βήμα-βήμα: αυτόματη αποθήκευση κάθε πεδίου. */
( function () {
	'use strict';
	var form = document.querySelector( 'form[data-autosave]' );
	var node = document.getElementById( 'sd-wiz-cfg' );
	if ( ! form || ! node || ! window.fetch ) {
		return;
	}
	var cfg = JSON.parse( node.textContent );
	var out = form.querySelector( '.sd-saved' );
	var timers = {};
	var pending = 0;
	function status( txt, bad ) {
		if ( out ) {
			out.textContent = txt;
			out.classList.toggle( 'is-bad', !! bad );
		}
	}
	function meters( m ) {
		Object.keys( m || {} ).forEach( function ( k ) {
			var box = document.querySelector( '[data-meter="' + k + '"]' );
			if ( box ) {
				box.querySelector( 'i' ).style.width = m[ k ][ 0 ] + '%';
				box.querySelector( 'small' ).textContent = m[ k ][ 1 ];
			}
		} );
	}
	function send( field, value, extra ) {
		var body = new FormData();
		body.append( 'action', 'sd_wiz_save' );
		body.append( 'nonce', cfg.nonce );
		body.append( 'class_id', form.getAttribute( 'data-class' ) );
		body.append( 'k', form.getAttribute( 'data-k' ) );
		body.append( 'field', field );
		body.append( 'value', value );
		Object.keys( extra || {} ).forEach( function ( x ) {
			body.append( x, extra[ x ] );
		} );
		pending++;
		status( 'Αποθήκευση…' );
		fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( j ) {
				pending--;
				if ( j && j.success ) {
					meters( j.data.meters );
					if ( ! pending ) {
						status( '✓ Αποθηκεύτηκε' );
					}
				} else {
					status( ( j && j.data && j.data.msg ) || 'Δεν αποθηκεύτηκε. Πατήστε «Επόμενο βήμα».', true );
				}
			} )
			.catch( function () {
				pending--;
				status( 'Δεν αποθηκεύτηκε (σύνδεση). Πατήστε «Επόμενο βήμα».', true );
			} );
	}
	function fieldOf( el ) {
		return ( el.name || '' ).replace( /\[\]$/, '' );
	}
	function save( el ) {
		var name = fieldOf( el );
		if ( ! name || name === 'skills_sent' || name === 'teachers_sent' || name === 'action_ids_sent' || el.type === 'hidden' ) {
			return;
		}
		var m = name.match( /^order\[(\d+)\]$/ );
		if ( m ) {
			send( 'order', el.value, { unit: m[ 1 ] } );
			return;
		}
		if ( name === 'teachers_pick' || name === 'teachers_other' ) {
			var lines = [];
			form.querySelectorAll( 'input[name="teachers_pick[]"]:checked' ).forEach( function ( c ) {
				lines.push( c.value );
			} );
			var other = form.querySelector( 'textarea[name="teachers_other"]' );
			if ( other ) {
				other.value.split( /\r?\n/ ).forEach( function ( l ) {
					if ( l.trim() ) {
						lines.push( l.trim() );
					}
				} );
			}
			send( 'teachers', lines.join( '\n' ) );
			return;
		}
		if ( name === 'skills' || name === 'action_ids' ) {
			var vals = [];
			form.querySelectorAll( 'input[name="' + name + '[]"]:checked' ).forEach( function ( c ) {
				vals.push( c.value );
			} );
			send( name, vals.join( ',' ) );
			return;
		}
		send( name, el.value );
	}
	form.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( 'input[type="radio"], input[type="checkbox"]' ) ) {
			save( e.target );
		}
	} );
	form.addEventListener( 'input', function ( e ) {
		var el = e.target;
		if ( ! el.matches( 'textarea, input[type="text"], input[type="number"]' ) ) {
			return;
		}
		status( '' );
		clearTimeout( timers[ el.name ] );
		timers[ el.name ] = setTimeout( function () {
			save( el );
		}, 900 );
	} );
	// Κάθε κύκλος μπαίνει μία φορά στη σειρά της χρονιάς.
	function lockOrder() {
		var used = {};
		form.querySelectorAll( 'input[name^="order"]:checked' ).forEach( function ( r ) {
			used[ r.value ] = r.name;
		} );
		form.querySelectorAll( 'input[name^="order"]' ).forEach( function ( r ) {
			var taken = used[ r.value ] && used[ r.value ] !== r.name;
			r.closest( 'label' ).classList.toggle( 'is-taken', !! taken );
		} );
	}
	if ( form.querySelector( 'input[name^="order"]' ) ) {
		form.addEventListener( 'change', lockOrder );
		lockOrder();
	}
}() );

/* Έντυπα 2, 3, 4 βήμα-βήμα: κάθε ενότητα της φόρμας γίνεται βήμα. */
( function () {
	'use strict';
	document.querySelectorAll( 'form[data-stepper]' ).forEach( function ( form ) {
		var all = Array.prototype.filter.call( form.children, function ( el ) {
			return el.tagName === 'SECTION' && el.classList.contains( 'sd-card' );
		} );
		if ( all.length < 2 ) {
			return;
		}
		var key = 'sd-step-' + location.search;
		var cur = 0;
		var showAll = false;
		try {
			cur = parseInt( sessionStorage.getItem( key ), 10 ) || 0;
		} catch ( e ) {}

		var nav = document.createElement( 'ol' );
		nav.className = 'sd-stepper';
		nav.setAttribute( 'aria-label', 'Βήματα του εντύπου' );
		form.insertBefore( nav, all[ 0 ] );

		var bar = document.createElement( 'div' );
		bar.className = 'sd-stepper-nav';
		var prev = document.createElement( 'button' );
		prev.type = 'button';
		prev.className = 'sd-button sd-quiet';
		prev.textContent = 'Προηγούμενο';
		var next = document.createElement( 'button' );
		next.type = 'button';
		next.className = 'sd-button sd-big-btn';
		next.textContent = 'Επόμενο βήμα';
		var saved = document.createElement( 'span' );
		saved.className = 'sd-saved';
		saved.setAttribute( 'aria-live', 'polite' );
		bar.appendChild( prev );
		bar.appendChild( saved );
		bar.appendChild( next );
		var last = all[ all.length - 1 ];
		last.parentNode.insertBefore( bar, last.nextSibling );

		var toggle = document.createElement( 'button' );
		toggle.type = 'button';
		toggle.className = 'sd-linkbtn';
		toggle.textContent = 'Δείτε όλο το έντυπο σε μία σελίδα';
		nav.parentNode.insertBefore( toggle, nav );

		// Το αρχικό κουμπί αποθήκευσης φαίνεται μόνο στο τελευταίο βήμα ή σε «όλα μαζί».
		var submitP = null;
		form.querySelectorAll( ':scope > p' ).forEach( function ( p ) {
			if ( p.querySelector( 'button[type="submit"]' ) ) {
				submitP = p;
			}
		} );

		function visible() {
			return all.filter( function ( s ) {
				return ! s.hidden;
			} );
		}
		function title( s ) {
			var h = s.querySelector( 'h3' );
			if ( s.getAttribute( 'data-step' ) ) {
				return s.getAttribute( 'data-step' );
			}
			return h ? h.textContent.replace( /^[Α-ΩΙ]+\.\s*/, '' ).replace( /^(Ι|ΙΙ|ΙΙΙ|IV)\.\s*/, '' ) : '';
		}
		function render() {
			var steps = visible();
			if ( cur >= steps.length ) {
				cur = steps.length - 1;
			}
			nav.innerHTML = '';
			steps.forEach( function ( s, i ) {
				var li = document.createElement( 'li' );
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.innerHTML = '<span class="sd-n"></span><span class="sd-t"></span>';
				b.querySelector( '.sd-n' ).textContent = i + 1;
				b.querySelector( '.sd-t' ).textContent = title( s );
				if ( i === cur && ! showAll ) {
					li.className = 'is-cur';
					b.setAttribute( 'aria-current', 'step' );
				} else if ( i < cur ) {
					li.className = 'is-done';
				}
				b.addEventListener( 'click', function () {
					go( i );
				} );
				li.appendChild( b );
				nav.appendChild( li );
			} );
			all.forEach( function ( s ) {
				s.classList.toggle( 'sd-step-off', ! showAll && s !== steps[ cur ] );
			} );
			prev.style.visibility = ! showAll && cur > 0 ? 'visible' : 'hidden';
			next.style.display = ! showAll && cur < steps.length - 1 ? '' : 'none';
			if ( submitP ) {
				submitP.style.display = showAll || cur === steps.length - 1 ? '' : 'none';
			}
			nav.classList.toggle( 'is-all', showAll );
			toggle.textContent = showAll ? 'Βήμα-βήμα' : 'Δείτε όλο το έντυπο σε μία σελίδα';
			try {
				sessionStorage.setItem( key, cur );
			} catch ( e ) {}
		}
		function go( i ) {
			showAll = false;
			cur = Math.max( 0, Math.min( i, visible().length - 1 ) );
			render();
			var top = nav.getBoundingClientRect().top + window.pageYOffset - 16;
			window.scrollTo( { top: top, behavior: 'smooth' } );
		}
		prev.addEventListener( 'click', function () {
			go( cur - 1 );
		} );
		next.addEventListener( 'click', function () {
			if ( form._sdSave ) {
				form._sdSave();
			}
			go( cur + 1 );
		} );
		toggle.addEventListener( 'click', function () {
			showAll = ! showAll;
			render();
		} );
		form.addEventListener( 'change', function ( e ) {
			if ( e.target.name === 'part' ) {
				setTimeout( render, 0 );
			}
		} );
		form._sdStatus = function ( t, bad ) {
			saved.textContent = t;
			saved.classList.toggle( 'is-bad', !! bad );
		};
		render();
	} );

	/* Αυτόματη αποθήκευση ολόκληρης φόρμας (Έντυπα 2, 3, 4). */
	document.querySelectorAll( 'form[data-autosave="full"]' ).forEach( function ( form ) {
		if ( ! window.fetch || ! window.FormData ) {
			return;
		}
		var timer = null;
		var busy = false;
		var again = false;
		function status( t, bad ) {
			if ( form._sdStatus ) {
				form._sdStatus( t, bad );
			}
		}
		function save() {
			clearTimeout( timer );
			if ( busy ) {
				again = true;
				return;
			}
			busy = true;
			var body = new FormData( form );
			body.append( 'sd_ajax', '1' );
			status( 'Αποθήκευση…' );
			fetch( form.getAttribute( 'action' ) || location.href, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( j ) {
					busy = false;
					if ( j && j.success ) {
						status( '✓ Αποθηκεύτηκε' );
					} else {
						status( ( j && j.data && j.data.msg ) || 'Δεν αποθηκεύτηκε. Πατήστε «Αποθήκευση».', true );
					}
					if ( again ) {
						again = false;
						save();
					}
				} )
				.catch( function () {
					busy = false;
					status( 'Δεν αποθηκεύτηκε (σύνδεση). Πατήστε «Αποθήκευση».', true );
				} );
		}
		form._sdSave = function () {
			if ( timer ) {
				save();
			}
		};
		function later( ms ) {
			clearTimeout( timer );
			status( '' );
			timer = setTimeout( save, ms );
		}
		form.addEventListener( 'input', function ( e ) {
			if ( e.target.closest( '.sd-copy, .sd-ai-panel' ) ) {
				return;
			}
			later( 1500 );
		} );
		form.addEventListener( 'change', function ( e ) {
			if ( e.target.closest( '.sd-copy, .sd-ai-panel' ) ) {
				return;
			}
			later( 600 );
		} );
	} );

	/* Για Επιτροπή/Διεύθυνση: γρήγορη μετάβαση στην απόφαση. */
	var dec = document.getElementById( 'apofasi' );
	var h = document.querySelector( '.sd-app h2' );
	if ( dec && h ) {
		var a = document.createElement( 'a' );
		a.href = '#apofasi';
		a.className = 'sd-jump';
		a.textContent = 'Μετάβαση στην απόφαση ↓';
		h.parentNode.insertBefore( a, h );
		if ( location.hash === '#apofasi' ) {
			dec.scrollIntoView();
		}
	}
}() );

/* Σχέδιο Δράσης όπως στην πλατφόρμα του ΙΕΠ: εσωτερικές καρτέλες, ενέργειες, βοήθεια πεδίου, επιβεβαίωση. */
( function () {
	'use strict';
	var form = document.querySelector( 'form[data-pt-goal]' );
	if ( form ) {
		// Καρτέλες «Ενέργειες» / «Εργαλεία / Τρόπος Εργασίας».
		var tabs = form.querySelectorAll( '[data-itab]' );
		function show( name ) {
			tabs.forEach( function ( t ) {
				t.setAttribute( 'aria-selected', t.getAttribute( 'data-itab' ) === name ? 'true' : 'false' );
			} );
			form.querySelectorAll( '[data-ipanel]' ).forEach( function ( p ) {
				p.hidden = p.getAttribute( 'data-ipanel' ) !== name;
			} );
		}
		tabs.forEach( function ( t ) {
			t.addEventListener( 'click', function () {
				show( t.getAttribute( 'data-itab' ) );
			} );
		} );
		show( 'energeies' );

		// Ενέργειες: αρίθμηση, είδος, διαγραφή, προσθήκη.
		var count = form.querySelector( '[data-act-count]' );
		var add = form.querySelector( '[data-add-act]' );
		function cards() {
			return Array.prototype.slice.call( form.querySelectorAll( '[data-act]' ) );
		}
		function refresh() {
			var n = 0;
			var y = 0;
			cards().forEach( function ( c ) {
				var kind = c.querySelector( '[data-kind]' );
				var del = c.querySelector( '[data-del]' );
				var on = ! c.hidden && ! ( del && del.checked );
				c.classList.toggle( 'is-deleted', !! ( del && del.checked ) );
				if ( kind ) {
					c.classList.toggle( 'sd-pt-act-apotimisi', kind.value === 'apotimisi' );
					c.classList.toggle( 'sd-pt-act-ylopoiisi', kind.value !== 'apotimisi' );
					var lab = c.querySelector( '[data-kind-label]' );
					if ( lab && on ) {
						if ( kind.value === 'apotimisi' ) {
							lab.textContent = 'Ενέργεια Αποτίμησης';
						} else {
							y++;
							lab.textContent = 'Ενέργεια Υλοποίησης ' + y;
						}
					}
				}
				n += on ? 1 : 0;
			} );
			if ( count ) {
				count.textContent = n;
			}
			if ( add ) {
				add.disabled = ! form.querySelector( '[data-act][data-empty][hidden]' ) || n >= 3;
			}
		}
		form.addEventListener( 'change', function ( e ) {
			if ( e.target.matches( '[data-kind], [data-del]' ) ) {
				refresh();
			}
		} );
		if ( add ) {
			add.addEventListener( 'click', function () {
				var next = form.querySelector( '[data-act][data-empty][hidden]' );
				if ( next ) {
					next.hidden = false;
					var ta = next.querySelector( 'textarea' );
					if ( ta ) {
						ta.focus();
					}
				}
				refresh();
			} );
		}
		refresh();
	}

	// Βοήθεια πεδίου στη δεξιά στήλη.
	var help = document.querySelector( '[data-field-help]' );
	if ( help ) {
		document.addEventListener( 'focusin', function ( e ) {
			var box = e.target.closest && e.target.closest( '[data-help]' );
			if ( box ) {
				help.textContent = box.getAttribute( 'data-help' );
			}
		} );
	}

	// «Επιβεβαίωση πριν από την καταχώριση»: θυμάται τα τικ για αυτή την έκδοση του σχεδίου.
	var list = document.querySelector( '[data-confirm]' );
	var go = document.querySelector( '[data-confirm-go]' );
	if ( list && go ) {
		var key = list.getAttribute( 'data-confirm' );
		var boxes = list.querySelectorAll( '[data-confirm-box]' );
		var saved = [];
		try {
			saved = JSON.parse( localStorage.getItem( key ) || '[]' );
		} catch ( e ) {}
		boxes.forEach( function ( b, i ) {
			b.checked = saved[ i ] === 1;
		} );
		function upd() {
			var all = true;
			var st = [];
			boxes.forEach( function ( b ) {
				all = all && b.checked;
				st.push( b.checked ? 1 : 0 );
			} );
			go.classList.toggle( 'is-ready', all && ! go.classList.contains( 'is-off' ) );
			try {
				localStorage.setItem( key, JSON.stringify( st ) );
			} catch ( e ) {}
		}
		list.addEventListener( 'change', upd );
		upd();
	}
}() );
// Πτυσσόμενες κάρτες: «Άνοιγμα όλων» σε ομάδες με 3+ κάρτες, και άνοιγμα της κάρτας που δείχνει ο σύνδεσμος (#…).
( function () {
	'use strict';
	document.querySelectorAll( '[data-fold-group]' ).forEach( function ( group ) {
		var folds = group.querySelectorAll( ':scope > details.sd-fold' );
		var name = group.getAttribute( 'data-fold-label' );
		if ( folds.length < 3 && ! name ) {
			return;
		}
		var bar = document.createElement( 'div' );
		if ( name ) {
			var h = document.createElement( 'span' );
			h.className = 'sd-fold-label';
			h.textContent = name + ' · ' + folds.length;
			bar.appendChild( h );
		}
		var btn = document.createElement( 'button' );
		bar.className = 'sd-fold-tools';
		btn.type = 'button';
		btn.className = 'sd-fold-all';
		function allOpen() {
			return Array.prototype.every.call( folds, function ( d ) { return d.open; } );
		}
		function label() {
			btn.textContent = allOpen() ? 'Κλείσιμο όλων' : 'Άνοιγμα όλων';
			btn.setAttribute( 'aria-expanded', allOpen() ? 'true' : 'false' );
		}
		btn.addEventListener( 'click', function () {
			var open = ! allOpen();
			folds.forEach( function ( d ) { d.open = open; } );
			label();
		} );
		folds.forEach( function ( d ) { d.addEventListener( 'toggle', label ); } );
		label();
		if ( folds.length > 1 ) {
			bar.appendChild( btn );
		}
		group.parentNode.insertBefore( bar, group );
	} );
	function openHash() {
		if ( ! location.hash || location.hash.length < 2 ) {
			return;
		}
		var el = document.getElementById( decodeURIComponent( location.hash.slice( 1 ) ) );
		var d = el && el.closest ? el.closest( 'details.sd-fold' ) : null;
		while ( d ) {
			d.open = true;
			d = d.parentElement ? d.parentElement.closest( 'details.sd-fold' ) : null;
		}
	}
	openHash();
	window.addEventListener( 'hashchange', openHash );
}() );

/* Ακορντεόν «ένα ανοιχτό τη φορά»: όταν ανοίγει μια κάρτα με data-fold-one, κλείνουν οι άλλες της ίδιας ομάδας. */
( function () {
	'use strict';
	document.querySelectorAll( 'details[data-fold-one]' ).forEach( function ( d ) {
		d.addEventListener( 'toggle', function () {
			if ( ! d.open ) {
				return;
			}
			var key = d.getAttribute( 'data-fold-one' );
			document.querySelectorAll( 'details[data-fold-one="' + key + '"]' ).forEach( function ( o ) {
				if ( o !== d && o.open ) {
					o.open = false;
				}
			} );
			// Αν κλείσει κάποια από πάνω, η ανοιγμένη μετακινείται: τη φέρνουμε στην οθόνη.
			var top = d.getBoundingClientRect().top;
			if ( top < 0 || top > window.innerHeight * 0.6 ) {
				d.scrollIntoView( { block: 'start', behavior: 'smooth' } );
			}
		} );
	} );
}() );

/* Λίστα με «Άλλο»: εμφανίζει το πεδίο περιγραφής όταν διαλέγεται το «Άλλο». */
(function () {
	function sync(sel) {
		var box = document.getElementById(sel.getAttribute('data-sd-other'));
		if (!box) { return; }
		var other = sel.value === '__allo__';
		box.hidden = !other;
		if (other) { box.focus(); }
	}
	document.addEventListener('change', function (e) {
		if (e.target && e.target.matches && e.target.matches('select[data-sd-other]')) { sync(e.target); }
	});
})();

/* Έντυπο 3: στα «άλλα τμήματα» δεν φαίνεται το τμήμα που επιλέχθηκε ως κύριο. */
(function () {
	function sync(sel) {
		var form = sel.form;
		if (!form) { return; }
		form.querySelectorAll('input[name="extra_classes[]"]').forEach(function (cb) {
			var same = cb.value === sel.value;
			cb.disabled = same;
			if (same) { cb.checked = false; }
			if (cb.parentNode) { cb.parentNode.hidden = same; }
		});
	}
	document.querySelectorAll('form[data-sd-req] select[name="class_id"]').forEach(function (sel) {
		sync(sel);
		sel.addEventListener('change', function () { sync(sel); });
	});
})();

/* Σύνδεση ενοτήτων 1Α με Σχέδια Δράσης: πρόταση για μία ενότητα και έλεγχος όλων. */
(function () {
	function post(box, data) {
		var body = new FormData();
		body.append('nonce', box.getAttribute('data-nonce'));
		Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
		return fetch(box.getAttribute('data-ajax'), { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) { return r.json(); });
	}
	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-sd-link-suggest] button, [data-sd-link-check] button') : null;
		if (!btn) { return; }
		e.preventDefault();
		var box = btn.closest('[data-sd-link-suggest], [data-sd-link-check]');
		var out = box.querySelector('.sd-link-out');
		var label = btn.textContent;
		btn.disabled = true;
		btn.textContent = 'Ψάχνω…';
		out.textContent = '';
		var check = box.hasAttribute('data-sd-link-check');
		var data = { action: check ? 'sd_link_check' : 'sd_link_suggest', class_id: box.getAttribute(check ? 'data-sd-link-check' : 'data-sd-link-suggest') };
		var form = box.closest('form');
		if (!check) {
			data.unit = box.getAttribute('data-unit') || '0';
			if (box.getAttribute('data-cycle')) { data.cycle = box.getAttribute('data-cycle'); }
			if (form) {
				['title', 'goals', 'activities', 'cycle'].forEach(function (f) {
					var el = form.querySelector('[name="' + f + '"]');
					if (el && el.value !== '' && !(f === 'cycle' && data.cycle)) { data[f] = el.value; }
				});
			}
		}
		post(box, data).then(function (r) {
			if (!r || !r.success) { out.textContent = (r && r.data && r.data.msg) || 'Δεν ήταν δυνατή η πρόταση.'; return; }
			if (check) { out.innerHTML = r.data.html; return; }
			var d = r.data;
			if (!d.id) { out.textContent = d.why || 'Δεν βρέθηκε κατάλληλη ενέργεια.'; return; }
			var picked = false;
			if (form) {
				var sel = form.querySelector('select[name="action_id"]');
				var rad = form.querySelector('input[name="action_id"][value="' + d.id + '"], input[name="action_ids[]"][value="' + d.id + '"]');
				if (sel) { sel.value = String(d.id); sel.dispatchEvent(new Event('change', { bubbles: true })); picked = true; }
				if (rad && !rad.disabled) { rad.checked = true; rad.dispatchEvent(new Event('change', { bubbles: true })); picked = true; }
			}
			out.textContent = 'Πρόταση' + (d.source === 'ai' ? ' (AI)' : '') + ': ' + d.label + (d.why ? ' — ' + d.why : '') + (picked ? ' · Επιλέχθηκε· αλλάξτε την αν δεν συμφωνείτε και αποθηκεύστε.' : '');
		}).catch(function () {
			out.textContent = 'Δεν ήταν δυνατή η σύνδεση. Δοκιμάστε ξανά.';
		}).then(function () {
			btn.disabled = false;
			btn.textContent = label;
		});
	});
})();

/* Πρακτικά/προσκλήσεις: δείχνει μόνο τα στοιχεία του είδους που διαλέχτηκε. */
(function () {
	var form = document.getElementById('sd-prak');
	if (!form) { return; }
	function sync() {
		var k = (form.querySelector('input[name="kind"]:checked') || {}).value;
		form.querySelectorAll('[data-prak]').forEach(function (f) { f.hidden = f.getAttribute('data-prak').split(' ').indexOf(k) < 0; });
	}
	form.addEventListener('change', sync);
	sync();
})();
