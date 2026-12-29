/**
 * Custom Emails for WooCommerce - Admin JS
 *
 * Questions before something is lost, ready emails, preview, test and AI.
 *
 * @version 4.0.1
 * @since   4.0.0
 *
 * @author WPFactory
 */

jQuery( function ( $ ) {
	const data = window.wpfactoryWCCustomEmailsAdmin;
	const form = $( '#mainform' );
	let getOpenGaps = () => [];

	// On a phone the tabs are one row to swipe: show the open tab.
	$( '.wpfactory-wc-ce-header__tabs' ).each( function () {
		const current = $( this ).find( '.current' )[ 0 ];
		if ( current && this.scrollWidth > this.clientWidth ) {
			const a = this.getBoundingClientRect(), b = current.getBoundingClientRect();
			this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
		}
	} );

	/* Questions. */

	$( document ).on( 'click', '.wpfactory-wc-ce-confirm', function () {
		return window.confirm( $( this ).data( 'confirm' ) );
	} );

	form.on( 'submit', function ( event ) {
		const questions = [];
		const is = function ( selector ) {
			return form.find( selector ).length > 0;
		};
		if ( is( '#alg_wc_custom_emails_delete_plugin_data:checked' ) ) {
			questions.push( data.confirmDelete );
		} else if ( is( data.resetIds.map( ( id ) => '#' + id + ':checked' ).join() ) || is( '.wpfactory-wc-ce.is-email [id$="_reset_settings"]:checked' ) ) {
			questions.push( data.confirmReset );
		} else if ( Number( form.find( '.wpfactory-wc-ce.is-email [id$="_copy_settings"]' ).val() ) > 0 ) {
			questions.push( data.confirmCopy );
		} else if ( getOpenGaps().length ) {
			questions.push( data.confirmGaps.replace( '%s', () => getOpenGaps().join( ', ' ) ) );
		}
		if ( questions.length && ! window.confirm( questions[ 0 ] ) ) {
			event.preventDefault();
			event.stopImmediatePropagation();
			// WooCommerce shows the button as busy.
			window.setTimeout( function () {
				form.find( '.woocommerce-save-button' ).removeClass( 'is-busy' ).prop( 'disabled', false );
			} );
		}
	} );

	/* Page of an email. */

	const ready = $( '.wpfactory-wc-ce-ready' );
	if ( ! ready.length ) {
		return;
	}
	const prefix = ready.data( 'prefix' );
	const field = function ( key ) {
		return $( document.getElementById( prefix + key ) );
	};

	const show = function ( status, message, type, link, linkText ) {
		status.text( message ).attr( 'class', 'wpfactory-wc-ce-status' + ( type ? ' is-' + type : '' ) ).prop( 'hidden', false );
		if ( link ) {
			status.append( ' ', $( '<a>', { href: link, text: linkText } ) );
		}
	};

	// Text with line breaks, as it is saved.
	const setContent = function ( text ) {
		const textarea = field( 'content' );
		const editor = window.tinyMCE ? window.tinyMCE.get( textarea.attr( 'id' ) ) : null;
		textarea.val( text ).trigger( 'input' );
		if ( editor && ! editor.isHidden() ) {
			editor.setContent( window.switchEditors ? window.switchEditors.wpautop( text ) : text );
			editor.save();
		}
	};

	// Returns `false` if a trigger is not in the list.
	const fill = function ( fields ) {
		let isComplete = true;
		$.each( fields, function ( key, value ) {
			const input = field( key );
			if ( 'content' === key ) {
				setContent( value );
				return;
			}
			if ( ! input.length ) {
				return;
			}
			if ( Array.isArray( value ) ) {
				value.forEach( function ( item ) {
					if ( ! input.find( 'option' ).filter( ( i, option ) => option.value === item ).length ) {
						isComplete = isComplete && 'trigger' !== key;
					}
				} );
			}
			input.val( Array.isArray( value ) ? value : String( value ) ).trigger( 'change' );
			if ( Array.isArray( value ) ? value.length : value ) {
				input.closest( 'details' ).prop( 'open', true );
			}
		} );
		return isComplete;
	};

	let isChanged = ! Number( ready.data( 'is-new' ) );
	form.on( 'change input', '[name^="' + prefix + '"]', function ( event ) {
		if ( event.originalEvent ) {
			isChanged = true;
		}
	} );

	ready.on( 'click', '[data-ready]', function () {
		const email = data.readyEmails[ $( this ).data( 'ready' ) ];
		if ( isChanged && ! window.confirm( data.confirmReady ) ) {
			return;
		}
		const isComplete = fill( email.fields );
		show( ready.find( '.wpfactory-wc-ce-ready__list + .wpfactory-wc-ce-status' ), isComplete ? email.message : email.message + ' ' + data.noTrigger, isComplete ? 'done' : 'error' );
	} );

	// Sends the form as it is now, not as it was saved.
	const post = function ( button, action, status, args ) {
		if ( window.tinyMCE ) {
			window.tinyMCE.triggerSave();
		}
		button.prop( 'disabled', true );
		show( status, data.working );
		return $.post( data.ajaxUrl, $.extend( { action: action, nonce: data.nonce }, args ) )
			.then( function ( response ) {
				return response && response.success ? response.data : $.Deferred().reject( response && response.data );
			} )
			.fail( function ( error ) {
				const answer = error && error.message ? error : {};
				show( status, answer.message || data.error, 'error', answer.link, answer.link_text );
				setPill( answer.pill );
			} )
			.always( function () {
				button.prop( 'disabled', false );
			} );
	};

	const getForm = function () {
		return form.find( '[name^="' + prefix + '"]' ).serialize();
	};

	const setPill = function ( text ) {
		if ( text ) {
			$( '.wpfactory-wc-ce-ai .wpfactory-ai-pill' ).text( text );
		}
	};

	/* Preview and test. */

	const tools = $( '.wpfactory-wc-ce-tools' );
	const object = $( '#wpfactory-wc-ce-object' );

	const preview = function () {
		const button = $( '#wpfactory-wc-ce-preview' );
		const status = tools.find( '.wpfactory-wc-ce-status' ).first();
		if ( button.prop( 'disabled' ) ) {
			return;
		}
		post( button, 'wpfactory_wc_ce_preview', status, { email: tools.data( 'email' ), object: object.val(), form: getForm() } )
			.done( function ( result ) {
				show( status, result.message );
				tools.find( 'label[for="wpfactory-wc-ce-object"]' ).text( result.label );
				tools.find( '.wpfactory-wc-ce-result' ).prop( 'hidden', false );
				tools.find( '.wpfactory-wc-ce-subject' ).text( result.subject );
				tools.find( 'iframe' ).attr( 'srcdoc', result.html );
				const why = tools.find( '.wpfactory-wc-ce-why' ).prop( 'hidden', false );
				why.find( '.wpfactory-wc-ce-verdict' ).text( result.verdict );
				why.find( 'ul' ).empty().append( result.checks.map( function ( check ) {
					return $( '<li>', { text: check.text, class: true === check.ok ? 'is-ok' : ( false === check.ok ? 'is-bad' : '' ) } );
				} ) );
			} )
			.fail( function ( error ) {
				if ( error && error.label ) {
					tools.find( 'label[for="wpfactory-wc-ce-object"]' ).text( error.label );
				}
				tools.find( '.wpfactory-wc-ce-result, .wpfactory-wc-ce-why' ).prop( 'hidden', true );
			} );
	};
	$( '#wpfactory-wc-ce-preview' ).on( 'click', preview );

	const test = function () {
		const button = $( '#wpfactory-wc-ce-test' );
		const status = tools.find( '.wpfactory-wc-ce-status' ).last();
		if ( button.prop( 'disabled' ) ) {
			return;
		}
		post( button, 'wpfactory_wc_ce_test', status, { email: tools.data( 'email' ), object: object.val(), to: $( '#wpfactory-wc-ce-test-to' ).val(), form: getForm() } )
			.done( ( result ) => show( status, result.message, 'done' ) );
	};
	$( '#wpfactory-wc-ce-test' ).on( 'click', test );

	/* AI. */

	let gaps = [];

	// Gaps that the AI left and that are still in the form.
	getOpenGaps = function () {
		if ( ! gaps.length ) {
			return [];
		}
		if ( window.tinyMCE ) {
			window.tinyMCE.triggerSave();
		}
		const clean = ( text ) => text.replace( /\s+/g, ' ' );
		const html = [ 'subject', 'heading', 'content' ].map( ( key ) => field( key ).val() ).join( '\n' );
		const text = clean( new window.DOMParser().parseFromString( html, 'text/html' ).body.textContent );
		return gaps.filter( ( gap ) => text.includes( clean( gap ) ) );
	};

	const write = function () {
		const button = $( '#wpfactory-wc-ce-ai-write' );
		const status = $( '.wpfactory-wc-ce-ai .wpfactory-wc-ce-status' );
		if ( button.prop( 'disabled' ) ) {
			return;
		}
		if ( field( 'content' ).val() && isChanged && ! window.confirm( data.confirmAI ) ) {
			return;
		}
		post( button, 'wpfactory_wc_ce_ai_write', status, { note: $( '#wpfactory-wc-ce-ai-note' ).val(), triggers: field( 'trigger' ).val() || [], recipient: field( 'recipient' ).val() } )
			.done( function ( result ) {
				fill( result.fields );
				gaps = result.gaps;
				show( status, result.message, gaps.length ? 'error' : 'done' );
				setPill( result.pill );
			} );
	};
	$( '#wpfactory-wc-ce-ai-write' ).on( 'click', write );

	// Enter in these fields must not save the form.
	$.each( { 'wpfactory-wc-ce-object': preview, 'wpfactory-wc-ce-test-to': test, 'wpfactory-wc-ce-ai-note': write }, function ( id, action ) {
		$( '#' + id ).on( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				action();
			}
		} );
	} );
} );
