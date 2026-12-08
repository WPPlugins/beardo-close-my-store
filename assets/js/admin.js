/**
 * Close My Store admin screen.
 *
 * Buttons with a data-btcs-confirm attribute ask for confirmation before
 * their form is sent. A date field with a data-btcs-after attribute must be
 * later than the field it names; the browser reports it before the form is
 * sent. Kept out of inline handlers so the screen works under a strict
 * Content-Security-Policy.
 */
( function () {
	'use strict';

	document.addEventListener( 'submit', function ( event ) {
		const button  = event.submitter || event.target.querySelector( '[data-btcs-confirm]' );
		const message = button ? button.dataset.btcsConfirm : '';

		if ( message && ! globalThis.confirm( message ) ) {
			event.preventDefault();
		}
	} );

	/**
	 * Tell the browser whether a date field is later than the one it follows.
	 * Both values have the same fixed shape, so they compare as text.
	 */
	function checkOrder( end ) {
		const start = end.form ? end.form.elements[ end.dataset.btcsAfter ] : null;

		if ( ! start ) {
			return;
		}

		const filled = '' !== start.value && '' !== end.value;
		const wrong  = filled && end.value <= start.value;

		end.setCustomValidity( wrong ? end.dataset.btcsAfterMessage : '' );

		// Once the order is right, a rejection printed by the server no longer applies.
		if ( filled && ! wrong ) {
			start.removeAttribute( 'aria-invalid' );
			end.removeAttribute( 'aria-invalid' );
		}
	}

	document.querySelectorAll( '[data-btcs-after]' ).forEach( function ( end ) {
		const start = end.form ? end.form.elements[ end.dataset.btcsAfter ] : null;

		[ start, end ].forEach( function ( field ) {
			if ( field ) {
				field.addEventListener( 'input', function () {
					checkOrder( end );
				} );
			}
		} );
	} );

	// After a rejected save, start at the first field that needs correcting.
	const rejected = document.querySelector( '#btcs-app [aria-invalid="true"]' );

	if ( rejected ) {
		rejected.focus();
	}
}() );
