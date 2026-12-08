/**
 * Close My Store: public notices.
 *
 * - Opens the dialog notice once per visit and remembers a dismissed banner.
 * - Asks the status route for the live state and, when a cached page shows
 *   an older one, rebuilds the notices to match. It asks again when the
 *   state is due to change while the page is open.
 * - Tells screen readers about such a change through one hidden live region,
 *   and keeps the sticky banner from covering the element that has focus.
 *
 * No inline handlers, so it works under a strict Content-Security-Policy.
 */
( function () {
	'use strict';

	const config = globalThis.btcsData;
	if ( ! config ) {
		return;
	}

	const SEEN_KEY      = 'btcsSeen';
	const DISMISSED_KEY = 'btcsDismissed';
	const BAR_ID        = 'btcs-bar';
	const BOX_ID        = 'btcs-box';
	const PHASE_CLASS   = 'btcs-phase-';
	const ALLOWED_TAGS  = new Set( [ 'A', 'STRONG', 'EM', 'BR', 'SPAN' ] );
	const SAFE_HREF     = /^(https?:|mailto:|tel:|\/|#)/i;
	const SAFE_CLASS    = /^[\w -]+$/;
	const FORM_FIELD    = 'input, select, textarea, [contenteditable]:not([contenteditable="false"])';
	const FOCUSABLE     = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

	// Storage can be unavailable (private mode, blocked cookies); never let that stop the page.
	function remember( key, value ) {
		try {
			globalThis.sessionStorage.setItem( key, value );
		} catch ( error ) {
			// eslint-disable-next-line no-console -- diagnostic log when session storage is unavailable.
			console.debug( 'Close My Store: session storage unavailable.', error );
		}
	}

	function recall( key ) {
		try {
			return globalThis.sessionStorage.getItem( key );
		} catch ( error ) {
			// eslint-disable-next-line no-console -- diagnostic log when session storage is unavailable.
			console.debug( 'Close My Store: session storage unavailable.', error );
			return null;
		}
	}

	function element( tag, className, text ) {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	// Copy one allowed element, keeping only the attributes the notices use.
	function cleanElement( source ) {
		const copy = document.createElement( source.tagName.toLowerCase() );
		const href = source.getAttribute( 'href' ) || '';
		if ( source.tagName === 'A' && SAFE_HREF.test( href ) ) {
			copy.setAttribute( 'href', href );
		}
		if ( source.tagName === 'SPAN' && SAFE_CLASS.test( source.className ) ) {
			copy.className = source.className;
		}
		return copy;
	}

	// Rebuild message markup node by node, so nothing unexpected reaches the page.
	function appendClean( target, source ) {
		source.childNodes.forEach( function ( child ) {
			if ( child.nodeType === Node.TEXT_NODE ) {
				target.append( document.createTextNode( child.textContent ) );
			} else if ( child.nodeType === Node.ELEMENT_NODE && ALLOWED_TAGS.has( child.tagName ) ) {
				const copy = cleanElement( child );
				appendClean( copy, child );
				target.append( copy );
			} else if ( child.nodeType === Node.ELEMENT_NODE ) {
				appendClean( target, child );
			}
		} );
	}

	function setMessage( target, html ) {
		const parsed = new DOMParser().parseFromString( String( html || '' ), 'text/html' );
		appendClean( target, parsed.body );
	}

	// A phase name as it appears in a class: closing_soon becomes closing-soon.
	function phaseSlug( phase ) {
		return String( phase ).replaceAll( '_', '-' );
	}

	/*
	 * One live region for the whole page, in place from the start so screen
	 * readers are already listening to it when something changes.
	 */
	const liveRegion = element( 'div', 'btcs-live' );
	let liveText     = '';
	liveRegion.setAttribute( 'role', 'status' );
	liveRegion.setAttribute( 'aria-live', 'polite' );
	document.body.append( liveRegion );

	// Emptied first and filled on the next frame, so the same words are read again if they repeat.
	function announce( text ) {
		liveText               = text;
		liveRegion.textContent = '';
		if ( text ) {
			globalThis.requestAnimationFrame( function () {
				liveRegion.textContent = liveText;
			} );
		}
	}

	// What to tell a screen reader after the page was corrected, when no dialog says it.
	function changeText( notice, pageWasClosed ) {
		let text = '';
		if ( notice.message && ( notice.banner || notice.dialog || notice.closed ) ) {
			const holder = element( 'div' );
			setMessage( holder, notice.message );
			text = holder.textContent.trim();
		} else if ( pageWasClosed && ! notice.closed ) {
			text = config.text.reopened;
		}
		return text;
	}

	/*
	 * The sticky banner stays at the top of the window. Reserve its height
	 * there, so an element the browser scrolls to when it takes focus is not
	 * left underneath the banner. Cleared when there is no sticky banner.
	 */
	let barWatcher = null;

	function measureBar() {
		const root   = document.documentElement;
		const bar    = document.getElementById( BAR_ID );
		const styles = bar ? globalThis.getComputedStyle( bar ) : null;
		// Back to what the theme and WordPress reserve by themselves, which the banner's height is added to.
		root.style.scrollPaddingTop = '';
		if ( styles?.position === 'sticky' ) {
			// "top" is where the banner sticks: below the WordPress toolbar for signed-in users.
			const above = Math.max(
				Number.parseFloat( globalThis.getComputedStyle( root ).scrollPaddingTop ) || 0,
				Number.parseFloat( styles.top ) || 0
			);
			root.style.scrollPaddingTop = Math.ceil( above + bar.getBoundingClientRect().height ) + 'px';
		}
	}

	// Call after the banner is added or removed.
	function reserveBar() {
		const bar = document.getElementById( BAR_ID );
		if ( barWatcher ) {
			barWatcher.disconnect();
			barWatcher = null;
		}
		if ( bar && typeof globalThis.ResizeObserver === 'function' ) {
			barWatcher = new globalThis.ResizeObserver( measureBar );
			barWatcher.observe( bar );
		}
		measureBar();
	}

	function buildBar( notice ) {
		const bar = element( 'div', 'btcs-bar btcs-bar--' + phaseSlug( notice.phase ) );
		bar.id    = BAR_ID;
		bar.setAttribute( 'role', 'region' );
		bar.setAttribute( 'aria-label', config.text.region );
		bar.dataset.btcsKey = notice.key;
		if ( config.sticky ) {
			bar.classList.add( 'btcs-bar--sticky' );
		}
		const text = element( 'p', 'btcs-bar__text' );
		setMessage( text, notice.message );
		bar.append( text );
		if ( notice.dismissible ) {
			const close = element( 'button', 'btcs-bar__close', '×' );
			close.type  = 'button';
			close.dataset.btcsDismiss = '';
			close.setAttribute( 'aria-label', config.text.dismiss );
			bar.append( close );
		}
		return bar;
	}

	function buildBox( notice ) {
		const box   = element( 'dialog', 'btcs-box' );
		const icon  = element( 'div', 'btcs-box__icon' );
		const title = element( 'h2', 'btcs-box__title', notice.title );
		const text  = element( 'p', 'btcs-box__text' );
		const form  = element( 'form' );
		box.id      = BOX_ID;
		title.id    = 'btcs-box-title';
		form.method = 'dialog';
		icon.setAttribute( 'aria-hidden', 'true' );
		box.setAttribute( 'aria-labelledby', 'btcs-box-title' );
		box.dataset.btcsKey = notice.key;
		setMessage( text, notice.message );
		form.append( element( 'button', 'btcs-box__button', config.text.ok ) );
		box.append( icon, title, text, form );
		return box;
	}

	// Show the dialog the first time this notice is seen in the visit. Returns whether it opened.
	function openOnce( box ) {
		if ( ! box || typeof box.showModal !== 'function' || recall( SEEN_KEY ) === box.dataset.btcsKey ) {
			return false;
		}
		remember( SEEN_KEY, box.dataset.btcsKey );
		box.showModal();
		return true;
	}

	// True while the visitor is in a form field, where a dialog opening by itself would take their typing.
	function inFormField() {
		return Boolean( document.activeElement?.closest( FORM_FIELD ) );
	}

	function hideDismissedBar() {
		const bar = document.getElementById( BAR_ID );
		if ( bar?.querySelector( '[data-btcs-dismiss]' ) && recall( DISMISSED_KEY ) === bar.dataset.btcsKey ) {
			bar.remove();
		}
	}

	// True when the keyboard (or a screen reader) is being used, going by the focus ring on a control.
	function usingKeyboard( control ) {
		try {
			return control.matches( ':focus-visible' );
		} catch {
			// A browser that does not know :focus-visible: treat any focus as keyboard focus.
			return control === document.activeElement;
		}
	}

	// The first control after the banner that can take focus, if there is one. The list is in page order.
	function nextFocusable( bar, button ) {
		const controls = Array.from( document.querySelectorAll( FOCUSABLE ) );
		return controls.slice( controls.indexOf( button ) + 1 ).find( function ( candidate ) {
			return ! bar.contains( candidate ) && candidate.getClientRects().length > 0;
		} );
	}

	/*
	 * Remove the banner for the rest of the visit. The button being pressed
	 * goes with it, so keyboard focus is first passed to the control that
	 * follows the banner (often the theme's skip link) and is not lost.
	 */
	function dismissBar( bar, button ) {
		const next = usingKeyboard( button ) ? nextFocusable( bar, button ) : null;
		remember( DISMISSED_KEY, bar.dataset.btcsKey );
		if ( next ) {
			next.focus();
		}
		bar.remove();
		reserveBar();
	}

	// True once the moment the state was due to change has passed.
	function changeIsDue() {
		const next = Number.parseInt( config.notice.next, 10 ) || 0;
		return next > 0 && Math.floor( Date.now() / 1000 ) >= next;
	}

	// Take the old notices off the page. An open dialog is closed first, so the browser returns focus to where it was.
	function removeNotices() {
		[ BAR_ID, BOX_ID ].forEach( function ( id ) {
			const old = document.getElementById( id );
			if ( old?.open && typeof old.close === 'function' ) {
				old.close();
			}
			old?.remove();
		} );
	}

	// Keep the page's classes in step with the live state.
	function markPage( notice, pageWasClosed ) {
		const classes = document.body.classList;
		Array.from( classes ).forEach( function ( name ) {
			if ( name.startsWith( PHASE_CLASS ) ) {
				classes.remove( name );
			}
		} );
		classes.add( PHASE_CLASS + phaseSlug( notice.phase ) );
		classes.toggle( 'btcs-closed', Boolean( notice.closed ) );
		classes.toggle( 'btcs-stale-closed', Boolean( notice.stale_hide ) && ! pageWasClosed );
	}

	// Replace the notices on the page with ones for the live state.
	function apply( notice, pageWasClosed ) {
		let opened = false;
		removeNotices();
		markPage( notice, pageWasClosed );
		if ( notice.banner && notice.message ) {
			document.body.prepend( buildBar( notice ) );
			hideDismissedBar();
		}
		if ( notice.dialog && notice.message ) {
			const box = buildBox( notice );
			document.body.append( box );
			// Nobody asked for this dialog. If the visitor is typing, leave it for the next page and say it instead.
			opened = ! inFormField() && openOnce( box );
		}
		reserveBar();
		announce( opened ? '' : changeText( notice, pageWasClosed ) );
		config.notice = notice;
	}

	async function refresh() {
		if ( ! config.statusUrl ) {
			return;
		}
		try {
			const response = await fetch( config.statusUrl, { cache: 'no-store', credentials: 'omit' } );
			if ( ! response.ok ) {
				return;
			}
			const live = await response.json();
			if ( live && live.key !== config.notice.key ) {
				apply( live, Boolean( config.notice.closed ) );
			}
		} catch ( error ) {
			// eslint-disable-next-line no-console -- diagnostic log when the live status request fails.
			console.debug( 'Close My Store: status check failed.', error );
		}
	}

	document.addEventListener( 'click', function ( event ) {
		const button = event.target.closest( '[data-btcs-dismiss]' );
		const bar    = button ? button.closest( '.btcs-bar' ) : null;
		if ( bar ) {
			dismissBar( bar, button );
		}
	} );

	// The banner's place in the window can change with the window's size without the banner changing size.
	globalThis.addEventListener( 'resize', measureBar );

	hideDismissedBar();
	reserveBar();
	openOnce( document.getElementById( BOX_ID ) );
	refresh();
	globalThis.setInterval( function () {
		if ( changeIsDue() ) {
			refresh();
		}
	}, 60000 );
}() );
