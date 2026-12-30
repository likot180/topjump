/**
 * TopJump settings screen: tabs, state, per-device inheritance, autosave, dialogs.
 * Controls are bound with data attributes:
 *  data-field="size"            per-device field (resolved for the selected device)
 *  data-path="exclusions.home"  global value (dotted path in the state)
 *  data-member="page"           the control toggles a value in the list at data-path
 */
( function () {
	'use strict';

	var C = window.topjumpAdmin;
	var app = document.getElementById( 'tja-app' );

	if ( ! C || ! app ) {
		return;
	}

	var I = C.i18n;
	var DEF = C.defaults;
	var DEVICES = [ 'desktop', 'tablet', 'mobile' ];
	var SLIDER = { px: [ 200, 1 ], '%': [ 30, 1 ], em: [ 10, 0.5 ], rem: [ 10, 0.5 ], vw: [ 20, 1 ], vh: [ 20, 1 ] };
	var S = normalize( clone( C.state ) );
	var cur = 'desktop';
	var loadedLanguage = S.language;

	function $( sel, root ) {
		return ( root || document ).querySelector( sel );
	}

	function $$( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}

	function clone( o ) {
		return JSON.parse( JSON.stringify( o ) );
	}

	function has( o, k ) {
		return Object.prototype.hasOwnProperty.call( o, k );
	}

	function fmt( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;

		return str.replace( /%(\d\$)?s/g, function ( m, pos ) {
			return args[ pos ? parseInt( pos, 10 ) - 1 : i++ ];
		} );
	}

	/** PHP encodes an empty map as []; make sure the sparse override maps are real objects. */
	function normalize( s ) {
		[ 'tablet', 'mobile' ].forEach( function ( d ) {
			if ( ! s.devices[ d ].fields || Array.isArray( s.devices[ d ].fields ) ) {
				s.devices[ d ].fields = {};
			}
		} );

		return s;
	}

	function pget( o, path ) {
		return path.split( '.' ).reduce( function ( a, k ) {
			return null == a ? a : a[ k ];
		}, o );
	}

	function pset( o, path, v ) {
		var parts = path.split( '.' );
		var last = parts.pop();

		parts.reduce( function ( a, k ) {
			return a[ k ];
		}, o )[ last ] = v;
	}

	/* ---------- per-device values and inheritance ----------
	 * desktop.fields is complete; tablet/mobile.fields is a sparse override map that only counts while `inherit` is off. */

	function val( d, k ) {
		var x = S.devices[ d ];

		if ( 'desktop' !== d && ! x.inherit && has( x.fields, k ) ) {
			return x.fields[ k ];
		}

		return S.devices.desktop.fields[ k ];
	}

	function resolved( d ) {
		var o = {};

		Object.keys( DEF.devices.desktop.fields ).forEach( function ( k ) {
			o[ k ] = val( d, k );
		} );

		return o;
	}

	function isOverridden( d, k ) {
		return 'desktop' !== d && ! S.devices[ d ].inherit && has( S.devices[ d ].fields, k );
	}

	function setField( d, k, v ) {
		S.devices[ d ].fields[ k ] = v;
	}

	function isLocked() {
		return 'desktop' !== cur && S.devices[ cur ].inherit;
	}

	/** A value edited by the user in the selected device, with the side effects between related fields. */
	function isCorner( d ) {
		return [ 'tl', 'tr', 'bl', 'br' ].indexOf( val( d, 'position' ) ) !== -1;
	}

	/** The link between the two margins only exists in corners. */
	function isLinked( d ) {
		return !! val( d, 'margin_linked' ) && isCorner( d );
	}

	function applyField( k, v ) {
		var max;

		setField( cur, k, v );

		if ( 'position' === k && isLinked( cur ) ) {
			setField( cur, 'margin_y', val( cur, 'margin_x' ) );
			setField( cur, 'margin_y_unit', val( cur, 'margin_x_unit' ) );
		}

		if ( 'margin_linked' === k && v ) {
			setField( cur, 'margin_y', val( cur, 'margin_x' ) );
			setField( cur, 'margin_y_unit', val( cur, 'margin_x_unit' ) );
		}

		if ( isLinked( cur ) ) {
			if ( 'margin_x' === k ) {
				setField( cur, 'margin_y', v );
			} else if ( 'margin_x_unit' === k ) {
				setField( cur, 'margin_y_unit', v );
			}
		}

		if ( /^margin_[xy]_unit$/.test( k ) || 'margin_linked' === k ) {
			[ 'x', 'y' ].forEach( function ( a ) {
				max = C.marginMax[ val( cur, 'margin_' + a + '_unit' ) ];

				if ( val( cur, 'margin_' + a ) > max ) {
					setField( cur, 'margin_' + a, max );
				}
			} );
		}

		// Linked icon values: the height follows the width.
		if ( ( 'icon_linked' === k && v ) || ( 'icon_width' === k && val( cur, 'icon_linked' ) ) ) {
			setField( cur, 'icon_height', val( cur, 'icon_width' ) );
		}

		if ( 'appear_mode' === k && 'percent' === v && val( cur, 'appear_value' ) > 100 ) {
			setField( cur, 'appear_value', 100 );
		}
	}

	/* ---------- reading and writing controls ---------- */

	function readCtl( el ) {
		var n;

		if ( 'checkbox' === el.type ) {
			return el.checked;
		}

		if ( 'range' === el.type || 'number' === el.type ) {
			n = parseFloat( el.value );
			return isNaN( n ) ? undefined : n;
		}

		return el.value;
	}

	function setCtl( el, v ) {
		if ( el.classList.contains( 'tja-choice' ) ) {
			$$( '[data-value]', el ).forEach( function ( b ) {
				b.setAttribute( 'aria-checked', String( b.getAttribute( 'data-value' ) ) === String( v ) ? 'true' : 'false' );
			} );
		} else if ( 'checkbox' === el.type ) {
			el.checked = !! v;
		} else if ( document.activeElement !== el || 'range' === el.type ) {
			el.value = v;
		}
	}

	function evalCond( expr ) {
		var m = /^(\w+)(!=|=)?(.*)$/.exec( expr );
		var v = has( DEF.devices.desktop.fields, m[ 1 ] ) ? val( cur, m[ 1 ] ) : S[ m[ 1 ] ];

		if ( ! m[ 2 ] ) {
			return !! v;
		}

		return '=' === m[ 2 ] ? String( v ) === m[ 3 ] : String( v ) !== m[ 3 ];
	}

	/* ---------- refresh the whole UI from the state ---------- */

	var preview = window.TopJumpPreview.create( {
		icons: C.icons,
		attachments: C.attachments,
		i18n: { tipDefault: I.tipDefault, always: I.always, threshold: I.threshold, play: I.play, pause: I.pause }
	} );

	function refresh() {
		var tabletOn = !! S.tablet_enabled;
		var locked;

		if ( ! tabletOn && 'tablet' === cur ) {
			cur = 'desktop';
		}

		locked = isLocked();
		var deviceName = 'tablet' === cur ? I.tablet : I.mobile;

		app.setAttribute( 'data-inherited', locked ? '1' : '0' );

		$$( '.tja-devseg button' ).forEach( function ( b ) {
			b.hidden = 'tablet' === b.getAttribute( 'data-device' ) && ! tabletOn;
			b.setAttribute( 'aria-checked', b.getAttribute( 'data-device' ) === cur ? 'true' : 'false' );
		} );

		$$( '.tja-inherit-wrap' ).forEach( function ( w ) {
			w.hidden = 'desktop' === cur;
		} );
		$$( '.tja-inherit' ).forEach( function ( i ) {
			i.checked = 'desktop' !== cur && S.devices[ cur ].inherit;
		} );
		$$( '.tja-inherit-label' ).forEach( function ( l ) {
			l.textContent = fmt( I.useDesktop, deviceName );
		} );
		$$( '.tja-devnote' ).forEach( function ( n ) {
			n.hidden = 'desktop' === cur;
			n.textContent = locked ? I.inheritedNote : I.overrideNote;
		} );

		$( '#tja-dev' ).setAttribute( 'data-d', cur );

		$$( '[data-field]' ).forEach( function ( el ) {
			setCtl( el, val( cur, el.getAttribute( 'data-field' ) ) );
		} );

		$$( '[data-path]' ).forEach( function ( el ) {
			var v = pget( S, el.getAttribute( 'data-path' ) );

			if ( el.hasAttribute( 'data-member' ) ) {
				el.checked = Array.isArray( v ) && v.indexOf( el.getAttribute( 'data-member' ) ) !== -1;
			} else {
				setCtl( el, v );
			}
		} );

		$$( '[data-out]' ).forEach( function ( o ) {
			var key = o.getAttribute( 'data-out' );
			var v = has( DEF.devices.desktop.fields, key ) ? val( cur, key ) : pget( S, key );

			o.textContent = v;
		} );

		// With linked values the height slider shows the width (the stored height of an older or inherited set may differ).
		if ( val( cur, 'icon_linked' ) ) {
			$$( '[data-field="icon_height"]' ).forEach( function ( el ) {
				setCtl( el, val( cur, 'icon_width' ) );
			} );
			$$( '[data-out="icon_height"]' ).forEach( function ( o ) {
				o.textContent = val( cur, 'icon_width' );
			} );
		}

		$$( '[data-show-if]' ).forEach( function ( r ) {
			r.hidden = ! evalCond( r.getAttribute( 'data-show-if' ) );
		} );

		// Margin rows without effect at the chosen position are really disabled (inert: no mouse, keyboard or AT access).
		var pos = val( cur, 'position' );
		var sideOnly = 'l' === pos || 'r' === pos;
		var edgeOnly = 't' === pos || 'b' === pos;
		var off = {
			x: edgeOnly,
			y: sideOnly || ( isCorner( cur ) && !! val( cur, 'margin_linked' ) ),
			link: ! isCorner( cur )
		};
		var noEffect = { x: edgeOnly, y: sideOnly, link: ! isCorner( cur ) };

		$$( '[data-axis]' ).forEach( function ( r ) {
			var axis = r.getAttribute( 'data-axis' );
			var note = $( '.tja-noeffect', r );

			r.classList.toggle( 'is-disabled', off[ axis ] );
			r.inert = off[ axis ] || locked;
			r.setAttribute( 'aria-disabled', off[ axis ] ? 'true' : 'false' );

			if ( ! note ) {
				note = document.createElement( 'small' );
				note.className = 'tja-noeffect';
				$( '.tja-l', r ).appendChild( note );
			}

			note.hidden = ! noEffect[ axis ];
			note.textContent = I.noEffect;
		} );

		$$( '[data-field="autohide_delay"]' ).forEach( function ( el ) {
			el.disabled = ! val( cur, 'autohide' );
		} );

		// Slider limits depend on the chosen unit / mode.
		[ 'x', 'y' ].forEach( function ( a ) {
			var u = val( cur, 'margin_' + a + '_unit' );
			var r = $( '#tja-margin-' + a );
			var n = $( '#tja-margin-' + a + '-n' );

			r.max = SLIDER[ u ][ 0 ];
			r.step = SLIDER[ u ][ 1 ];
			n.max = C.marginMax[ u ];
			n.step = SLIDER[ u ][ 1 ];
		} );

		var mode = val( cur, 'appear_mode' );
		var thrRange = $( '#tja-appear-value' );

		thrRange.max = 'percent' === mode ? 100 : 2000;
		thrRange.step = 'percent' === mode ? 1 : 10;
		$$( '[data-unit-of="appear_mode"]' ).forEach( function ( u ) {
			u.textContent = 'percent' === mode ? '%' : 'px';
		} );

		// Override badges.
		$$( '.tja-dev-row' ).forEach( function ( row ) {
			var over = row.getAttribute( 'data-keys' ).split( ' ' ).some( function ( k ) {
				return isOverridden( cur, k );
			} );

			$( '.tja-ov', row ).hidden = ! over;
		} );

		// Inherited values are shown but locked (inert also blocks the keyboard).
		$$( '.tja-dev-row:not([data-axis]), .tja-presets' ).forEach( function ( e ) {
			e.inert = locked;
		} );

		// Rows that do not apply while a condition holds (data-disable-if): shown but disabled, with a short reason. The stored value is untouched.
		$$( '[data-disable-if]' ).forEach( function ( r ) {
			var offNow = evalCond( r.getAttribute( 'data-disable-if' ) );
			var why = $( '.tja-noeffect', r );

			r.classList.toggle( 'is-disabled', offNow );
			r.inert = offNow || ( r.classList.contains( 'tja-dev-row' ) && locked );
			r.setAttribute( 'aria-disabled', offNow ? 'true' : 'false' );

			if ( ! why && ! r.hasAttribute( 'data-disable-note' ) ) {
				return;
			}

			if ( ! why ) {
				why = document.createElement( 'small' );
				why.className = 'tja-noeffect';
				$( '.tja-l', r ).appendChild( why );
			}

			why.hidden = ! offNow;
			why.textContent = r.getAttribute( 'data-disable-note' ) || '';
		} );

		$$( '.tja-preset' ).forEach( function ( b ) {
			var p = C.presets[ b.getAttribute( 'data-preset' ) ];
			var same = Object.keys( p ).every( function ( k ) {
				return val( cur, k ) === p[ k ];
			} );

			b.setAttribute( 'aria-pressed', same ? 'true' : 'false' );
		} );

		// Note under the icon enlargement when the value is limited (the icon would leave the control).
		$$( '[data-clip-note]' ).forEach( function ( r ) {
			var f = resolved( cur );
			var lim = Math.round( window.TopJumpPreview.iconScaleLimit( f ) * 100 );
			var clipped = f.icon_hover_scale > lim;
			var n = $( '.tja-clip', r );

			if ( ! n ) {
				n = document.createElement( 'small' );
				n.className = 'tja-noeffect tja-clip';
				$( '.tja-l', r ).appendChild( n );
			}

			n.hidden = ! clipped;
			n.textContent = clipped ? fmt( I.iconClipped, lim + ' %' ) : '';
		} );

		renderThumb();

		var off = $( '#tja-pv-off' );

		off.hidden = !! S.devices[ cur ].visible;
		off.textContent = I.previewOff;
		preview.render( resolved( cur ), !! S.devices[ cur ].visible, { mode: S.hover_label || 'none', text: S.tooltip_text || '' } );
	}

	function renderThumb() {
		var t = $( '.tja-thumb' );
		var url = C.attachments[ val( cur, 'icon_attachment' ) ];
		var img;

		t.textContent = '';

		if ( url ) {
			img = document.createElement( 'img' );
			img.alt = '';
			img.src = url;
			t.appendChild( img );
		} else {
			t.textContent = '–';
			t.title = I.noImage;
		}
	}

	/* ---------- autosave ---------- */

	var rev = 0;
	var seq = 0;
	var session = Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 8 );
	var dirty = false;
	var inflight = false;
	var timer = 0;
	var ctrl = null;
	var saveBox = $( '#tja-save' );
	var saveText = $( '#tja-save-text' );
	var retry = $( '#tja-retry' );

	function status( kind ) {
		saveBox.classList.toggle( 'is-busy', 'busy' === kind );
		saveBox.classList.toggle( 'is-error', 'err' === kind );
		retry.hidden = 'err' !== kind;
		saveText.hidden = 'err' === kind;
		saveText.textContent = 'busy' === kind ? I.saving : I.saved + ' ✓';
	}

	function changed() {
		rev++;
		dirty = true;
		status( 'busy' );
		clearTimeout( timer );
		timer = setTimeout( save, 700 );
	}

	function save() {
		var mine = rev;
		var c;
		var n = ++seq; // Order of the requests, the server drops a request older than one it already accepted.

		// A newer request replaces the one still in flight.
		if ( ctrl ) {
			ctrl.abort();
		}

		c = ctrl = new AbortController();
		inflight = true;
		status( 'busy' );

		fetch( C.restUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
			body: JSON.stringify( { settings: S, session: session, seq: n } ),
			signal: c.signal
		} ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( 'HTTP ' + r.status );
			}

			return r.json();
		} ).then( function () {
			// An answer to a request that a newer save has replaced is not shown. A "stale" answer to the latest
			// request is handled like a saved one: the server already holds equal or newer data from this page, and
			// if more edits are queued (mine !== rev) the indicator and the unsaved flag stay until that save.
			if ( c !== ctrl ) {
				return;
			}

			inflight = false;

			if ( mine === rev ) {
				dirty = false;
				status( 'ok' );

				// Texts are rendered by PHP, so a new language needs a reload (everything is already saved).
				if ( S.language !== loadedLanguage ) {
					window.location.reload();
				}
			}
		} ).catch( function ( err ) {
			if ( err && 'AbortError' === err.name ) {
				return;
			}

			inflight = false;
			status( 'err' );
		} );
	}

	retry.addEventListener( 'click', function () {
		save();
	} );

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty || inflight ) {
			e.preventDefault();
			e.returnValue = I.unsaved;
		}
	} );

	/* ---------- edits ---------- */

	function handle( el ) {
		var key = el.getAttribute( 'data-field' );
		var path = el.getAttribute( 'data-path' );
		var v = readCtl( el );
		var list;
		var member;

		if ( key ) {
			if ( undefined === v || isLocked() ) {
				return;
			}

			applyField( key, v );
		} else if ( path ) {
			if ( el.hasAttribute( 'data-member' ) ) {
				member = el.getAttribute( 'data-member' );
				list = pget( S, path ).filter( function ( x ) {
					return x !== member;
				} );

				if ( el.checked ) {
					list.push( member );
				}

				pset( S, path, list );
			} else {
				if ( undefined === v ) {
					return;
				}

				pset( S, path, v );
			}

			// The phone range is limited by the tablet one only while separate tablet settings are on.
			if ( ( 'breakpoints.tablet' === path || 'tablet_enabled' === path ) && S.tablet_enabled && S.breakpoints.mobile >= S.breakpoints.tablet && S.breakpoints.mobile > 320 ) {
				S.breakpoints.mobile = Math.max( 320, S.breakpoints.tablet - 1 ); // The phone never goes below 320, even while the tablet value is still being typed.
			}

			if ( 'admin_theme' === path ) {
				applyTheme();
			}
		} else {
			return;
		}

		changed();
		refresh();
	}

	function choose( container, value ) {
		var key = container.getAttribute( 'data-field' );
		var path = container.getAttribute( 'data-path' );

		if ( key ) {
			if ( isLocked() ) {
				return;
			}

			applyField( key, value );
		} else if ( path ) {
			pset( S, path, value );

			if ( 'admin_theme' === path ) {
				applyTheme();
			}
		}

		changed();
		refresh();
	}

	app.addEventListener( 'input', function ( e ) {
		if ( e.target.matches( '[data-field],[data-path]' ) && ! e.target.classList.contains( 'tja-choice' ) ) {
			handle( e.target );
		}
	} );

	app.addEventListener( 'change', function ( e ) {
		var el = e.target;
		var min;
		var max;
		var n;

		if ( el.classList.contains( 'tja-inherit' ) ) {
			S.devices[ cur ].inherit = el.checked;
			changed();
			refresh();
			return;
		}

		if ( ! el.matches( '[data-field],[data-path]' ) ) {
			return;
		}

		// The phone range stays below the tablet range while separate tablet settings are on.
		if ( 'breakpoints.mobile' === el.getAttribute( 'data-path' ) && S.tablet_enabled && 'number' === el.type ) {
			n = parseFloat( el.value );

			if ( ! isNaN( n ) ) {
				el.value = Math.max( 320, Math.min( Math.max( 320, S.breakpoints.tablet - 1 ), n ) );
			}
		}

		// Clamp what was typed into number boxes to the allowed range once the user leaves the field.
		if ( 'number' === el.type ) {
			n = parseFloat( el.value );
			min = parseFloat( el.min );
			max = parseFloat( el.max );

			if ( ! isNaN( n ) && ! isNaN( min ) && n < min ) {
				el.value = min;
			}

			if ( ! isNaN( n ) && ! isNaN( max ) && n > max ) {
				el.value = max;
			}
		}

		handle( el );
	} );

	app.addEventListener( 'click', function ( e ) {
		var t = e.target;
		var b = t.closest ? t.closest( 'button' ) : null;
		var box;

		if ( ! b ) {
			return;
		}

		if ( b.hasAttribute( 'data-value' ) && ( box = b.closest( '.tja-choice' ) ) ) {
			choose( box, b.getAttribute( 'data-value' ) );
		} else if ( b.hasAttribute( 'data-device' ) ) {
			cur = b.getAttribute( 'data-device' );
			refresh();
		} else if ( b.hasAttribute( 'data-preset' ) ) {
			Object.keys( C.presets[ b.getAttribute( 'data-preset' ) ] ).forEach( function ( k ) {
				applyField( k, C.presets[ b.getAttribute( 'data-preset' ) ][ k ] );
			} );
			changed();
			refresh();
		} else if ( b.classList.contains( 'tja-ov-reset' ) ) {
			b.closest( '.tja-dev-row' ).getAttribute( 'data-keys' ).split( ' ' ).forEach( function ( k ) {
				delete S.devices[ cur ].fields[ k ];
			} );
			changed();
			refresh();
		} else if ( b.classList.contains( 'tja-media-pick' ) ) {
			pickMedia();
		} else if ( b.classList.contains( 'tja-media-clear' ) ) {
			applyField( 'icon_attachment', 0 );
			changed();
			refresh();
		} else if ( b.classList.contains( 'tja-rs' ) ) {
			askSectionReset( b );
		} else if ( 'tja-reset-all' === b.id ) {
			askAllReset( b );
		}
	} );

	// Arrow keys move inside a radio group (segmented controls, grids).
	app.addEventListener( 'keydown', function ( e ) {
		var group = e.target.closest ? e.target.closest( '[role="radiogroup"]' ) : null;
		var items;
		var i;

		if ( ! group || [ 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown' ].indexOf( e.key ) === -1 ) {
			return;
		}

		items = $$( 'button', group );
		i = items.indexOf( e.target );

		if ( -1 === i ) {
			return;
		}

		e.preventDefault();
		i = ( i + ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ? -1 : 1 ) + items.length ) % items.length;
		items[ i ].focus();
		items[ i ].click();
	} );

	/* ---------- media library ---------- */

	var frame = null;

	function pickMedia() {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}

		frame = frame || window.wp.media( { title: I.mediaTitle, button: { text: I.mediaButton }, library: { type: 'image' }, multiple: false } );
		frame.off( 'select' ).on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();

			C.attachments[ a.id ] = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;

			if ( ! isLocked() ) {
				applyField( 'icon_attachment', a.id );
				changed();
				refresh();
			}
		} );
		frame.open();
	}

	/* ---------- reset with an own confirmation dialog ---------- */

	var ovl = $( '#tja-ovl' );
	var dlgOk = $( '#tja-dlg-ok' );
	var dlgCancel = $( '#tja-dlg-cancel' );
	var opener = null;
	var pending = null;

	function openDialog( btn, title, desc, action ) {
		opener = btn;
		pending = action;
		$( '#tja-dlg-t' ).textContent = title;
		$( '#tja-dlg-d' ).textContent = desc;
		setBackdropInert( true );
		ovl.hidden = false;
		dlgCancel.focus();
	}

	// The rest of the panel is not reachable (keyboard, pointer, screen reader) while the dialog is open.
	function setBackdropInert( on ) {
		Array.prototype.forEach.call( app.children, function ( el ) {
			if ( el !== ovl ) {
				el.inert = on;
			}
		} );
	}

	function closeDialog() {
		ovl.hidden = true;
		pending = null;
		setBackdropInert( false );

		if ( opener ) {
			opener.focus();
		}
	}

	function askSectionReset( btn ) {
		var card = btn.closest( '.tja-card' );
		var keys = [];

		$$( '[data-field]', card ).forEach( function ( el ) {
			var k = el.getAttribute( 'data-field' );

			if ( keys.indexOf( k ) === -1 ) {
				keys.push( k );
			}
		} );

		var paths = [];
		var pcDev = 'desktop' === cur;

		// Global (not per device) settings, e.g. the exclusions: the section is restored from the defaults for every device.
		$$( '[data-path]', card ).forEach( function ( el ) {
			var p = el.getAttribute( 'data-path' );

			if ( paths.indexOf( p ) === -1 ) {
				paths.push( p );
			}
		} );

		if ( ! keys.length && paths.length ) {
			openDialog( btn, I.resetSectionT, fmt( I.resetSectionDG, $( '.tja-card-t', card ).textContent ), function () {
				paths.forEach( function ( p ) {
					pset( S, p, clone( pget( DEF, p ) ) );
				} );
				changed();
				refresh();
			} );
			return;
		}

		openDialog( btn, pcDev ? I.resetSectionT : I.resetSectionTI, fmt( pcDev ? I.resetSectionD : I.resetSectionDI, $( '.tja-card-t', card ).textContent, pcDev ? I.pc : ( 'tablet' === cur ? I.tablet : I.mobile ) ), function () {
			keys.forEach( function ( k ) {
				if ( 'desktop' === cur ) {
					S.devices.desktop.fields[ k ] = clone( DEF.devices.desktop.fields[ k ] );
				} else {
					delete S.devices[ cur ].fields[ k ];
				}
			} );
			changed();
			refresh();
		} );
	}

	function askAllReset( btn ) {
		openDialog( btn, I.resetAllT, I.resetAllD, function () {
			S = normalize( clone( DEF ) );
			applyTheme();
			changed();
			refresh();
		} );
	}

	dlgCancel.addEventListener( 'click', closeDialog );
	dlgOk.addEventListener( 'click', function () {
		var action = pending;

		closeDialog();

		if ( action ) {
			action();
		}
	} );
	ovl.addEventListener( 'mousedown', function ( e ) {
		if ( e.target === ovl ) {
			closeDialog();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var order;

		if ( ovl.hidden ) {
			return;
		}

		if ( 'Escape' === e.key ) {
			e.preventDefault();
			closeDialog();
		} else if ( 'Tab' === e.key ) {
			order = [ dlgCancel, dlgOk ];
			e.preventDefault();
			order[ ( order.indexOf( document.activeElement ) + ( e.shiftKey ? -1 : 1 ) + 2 ) % 2 ].focus();
		}
	} );

	/* ---------- panel theme ---------- */

	var dark = window.matchMedia( '(prefers-color-scheme:dark)' );

	function applyTheme() {
		var on = 'dark' === S.admin_theme || ( 'system' === S.admin_theme && dark.matches );

		app.classList.toggle( 'is-dark', on );
		document.documentElement.classList.toggle( 'topjump-dark', on );
		app.setAttribute( 'data-theme', S.admin_theme );
	}

	if ( dark.addEventListener ) {
		dark.addEventListener( 'change', applyTheme );
	}

	/* ---------- tabs ---------- */

	var tabs = $$( '.tja-tab' );
	var wrap = $( '#tja-tw' );
	var nav = $( '#tja-tabs' );

	function fades() {
		var max = nav.scrollWidth - nav.clientWidth;

		wrap.classList.toggle( 'fade-l', nav.scrollLeft > 2 );
		wrap.classList.toggle( 'fade-r', max > 2 && nav.scrollLeft < max - 2 );
	}

	function activate( tab, focus ) {
		tabs.forEach( function ( t ) {
			var on = t === tab;

			t.classList.toggle( 'active', on );
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;

			if ( on ) {
				t.setAttribute( 'aria-current', 'page' );
			} else {
				t.removeAttribute( 'aria-current' );
			}
		} );

		$$( '.tja-pane' ).forEach( function ( p ) {
			p.hidden = p.id !== tab.getAttribute( 'aria-controls' );
		} );

		if ( focus ) {
			tab.focus( { preventScroll: true } );
		}

		// Scroll horizontally only (scrollIntoView could also move the page vertically).
		var left = tab.offsetLeft - ( nav.clientWidth - tab.offsetWidth ) / 2;

		if ( nav.scrollTo ) {
			nav.scrollTo( { left: Math.max( 0, left ), behavior: 'smooth' } );
		} else {
			nav.scrollLeft = Math.max( 0, left );
		}

		setTimeout( fades, 300 );
	}

	function fromHash() {
		var slug = window.location.hash.replace( '#', '' );
		var tab = slug ? $( '#tja-tab-' + slug.replace( /[^a-z]/g, '' ) ) : null;

		if ( tab ) {
			activate( tab, false );
		}
	}

	tabs.forEach( function ( tab, i ) {
		tab.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', tab.getAttribute( 'href' ) );
			}

			activate( tab, false );
		} );

		tab.addEventListener( 'keydown', function ( e ) {
			var n = -1;

			if ( 'ArrowRight' === e.key ) {
				n = ( i + 1 ) % tabs.length;
			} else if ( 'ArrowLeft' === e.key ) {
				n = ( i - 1 + tabs.length ) % tabs.length;
			} else if ( 'Home' === e.key ) {
				n = 0;
			} else if ( 'End' === e.key ) {
				n = tabs.length - 1;
			}

			if ( n >= 0 ) {
				e.preventDefault();

				if ( window.history && window.history.replaceState ) {
					window.history.replaceState( null, '', tabs[ n ].getAttribute( 'href' ) );
				}

				activate( tabs[ n ], true );
			}
		} );
	} );

	nav.addEventListener( 'scroll', fades );
	window.addEventListener( 'resize', fades );
	window.addEventListener( 'hashchange', fromHash );

	if ( window.ResizeObserver ) {
		new window.ResizeObserver( fades ).observe( nav );
	}

	// A vertical wheel over the tab bar scrolls it sideways.
	nav.addEventListener( 'wheel', function ( e ) {
		var max = nav.scrollWidth - nav.clientWidth;

		if ( max <= 0 || Math.abs( e.deltaY ) <= Math.abs( e.deltaX ) ) {
			return;
		}

		if ( ( e.deltaY < 0 && nav.scrollLeft <= 0 ) || ( e.deltaY > 0 && nav.scrollLeft >= max ) ) {
			return;
		}

		e.preventDefault();
		nav.scrollLeft += e.deltaY;
	}, { passive: false } );

	/* ---------- preview drawer (narrow screens) ---------- */

	var drawer = $( '#tja-drawer' );
	var pvwrap = $( '#tja-pvwrap' );

	function toggleDrawer() {
		var open = ! pvwrap.classList.contains( 'is-open' );

		pvwrap.classList.toggle( 'is-open', open );
		drawer.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		$( '#tja-drawer-note' ).textContent = open ? I.collapsePreview : I.expandPreview;
	}

	drawer.addEventListener( 'click', toggleDrawer );
	drawer.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key || ' ' === e.key ) {
			e.preventDefault();
			toggleDrawer();
		}
	} );
	$( '#tja-drawer-note' ).textContent = I.expandPreview;

	/* ---------- start ---------- */

	applyTheme();
	status( 'ok' );
	refresh();
	fromHash();
	fades();
}() );
