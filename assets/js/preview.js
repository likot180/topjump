/**
 * TopJump live preview: a neutral mock page with the real control (the same CSS as on the front end).
 * Exposes window.TopJumpPreview.create( options ) -> { render( fields, visible ) }.
 */
( function () {
	'use strict';

	var VIRTUAL_PAGE = 3000; // Virtual page height in px that the "Scroll" slider (0-100 %) represents.
	var DURATIONS = { smooth: 800, fast: 350, short: 150, instant: 0 };

	function num( n ) {
		return String( Math.round( n * 100 ) / 100 );
	}

	function rgba( color, alpha ) {
		var m = /^#([0-9a-f]{3,8})$/i.exec( color );
		var h;

		if ( ! m ) {
			return color;
		}

		h = m[ 1 ];

		if ( h.length <= 4 ) {
			h = h.charAt( 0 ) + h.charAt( 0 ) + h.charAt( 1 ) + h.charAt( 1 ) + h.charAt( 2 ) + h.charAt( 2 );
		}

		return 'rgba(' + parseInt( h.substr( 0, 2 ), 16 ) + ',' + parseInt( h.substr( 2, 2 ), 16 ) + ',' + parseInt( h.substr( 4, 2 ), 16 ) + ',' + num( alpha ) + ')';
	}

	/** Mirror of Css_Builder::position_vars() in PHP. */
	function positionVars( pos, mx, my ) {
		var v = { '--tj-top': 'auto', '--tj-bottom': 'auto', '--tj-start': 'auto', '--tj-end': 'auto', '--tj-mi': '0', '--tj-mb': '0' };
		var top = 'calc(' + my + ' + env(safe-area-inset-top,0px))';
		var bottom = 'calc(' + my + ' + env(safe-area-inset-bottom,0px))';
		var start = 'calc(' + mx + ' + env(safe-area-inset-left,0px))';
		var end = 'calc(' + mx + ' + env(safe-area-inset-right,0px))';

		switch ( pos ) {
			case 'tl': v[ '--tj-top' ] = top; v[ '--tj-start' ] = start; break;
			case 'tr': v[ '--tj-top' ] = top; v[ '--tj-end' ] = end; break;
			case 'bl': v[ '--tj-bottom' ] = bottom; v[ '--tj-start' ] = start; break;
			case 't': v[ '--tj-top' ] = top; v[ '--tj-start' ] = '0'; v[ '--tj-end' ] = '0'; v[ '--tj-mi' ] = 'auto'; break;
			case 'b': v[ '--tj-bottom' ] = bottom; v[ '--tj-start' ] = '0'; v[ '--tj-end' ] = '0'; v[ '--tj-mi' ] = 'auto'; break;
			case 'l': v[ '--tj-start' ] = start; v[ '--tj-top' ] = '0'; v[ '--tj-bottom' ] = '0'; v[ '--tj-mb' ] = 'auto'; break;
			case 'r': v[ '--tj-end' ] = end; v[ '--tj-top' ] = '0'; v[ '--tj-bottom' ] = '0'; v[ '--tj-mb' ] = 'auto'; break;
			default: v[ '--tj-bottom' ] = bottom; v[ '--tj-end' ] = end;
		}

		return v;
	}

	/** Mirror of Css_Builder::tip_vars() in PHP (placement of the optional tooltip). */
	function tipVars( pos, mx, size ) {
		var gap = 'calc(100% + 8px / var(--tj-hsx,1))';
		var start = '(' + mx + ' + env(safe-area-inset-left,0px))';
		var end = '(' + mx + ' + env(safe-area-inset-right,0px))';
		var v = { '--tj-tip-bs': 'auto', '--tj-tip-be': 'auto', '--tj-tip-is': 'auto', '--tj-tip-ie': 'auto', '--tj-tip-mi': '0', '--tj-tip-mb': '0', '--tj-tip-tx': '0', '--tj-tip-ox': '50%', '--tj-tip-oy': '50%', '--tj-tip-max': 'min(16rem,calc(100vw - 16px))' };

		if ( 'l' === pos || 'r' === pos ) {
			v[ '--tj-tip-bs' ] = '0';
			v[ '--tj-tip-be' ] = '0';
			v[ '--tj-tip-mb' ] = 'auto';
			v[ 'l' === pos ? '--tj-tip-is' : '--tj-tip-ie' ] = gap;
			v[ '--tj-tip-ox' ] = 'l' === pos ? '0%' : '100%';
			v[ '--tj-tip-max' ] = 'max(6rem,min(16rem,calc(100vw - ' + ( 'l' === pos ? start : end ) + ' - ' + size + 'px - 24px)))';
			return v;
		}

		var below = [ 'tl', 't', 'tr' ].indexOf( pos ) !== -1;

		v[ below ? '--tj-tip-bs' : '--tj-tip-be' ] = gap;
		v[ '--tj-tip-oy' ] = below ? '0%' : '100%';

		if ( 'tl' === pos || 'bl' === pos ) {
			v[ '--tj-tip-is' ] = '0';
			v[ '--tj-tip-ox' ] = '0%';
			v[ '--tj-tip-max' ] = 'max(6rem,min(16rem,calc(100vw - ' + start + ' - 8px)))';
		} else if ( 'tr' === pos || 'br' === pos ) {
			v[ '--tj-tip-ie' ] = '0';
			v[ '--tj-tip-ox' ] = '100%';
			v[ '--tj-tip-max' ] = 'max(6rem,min(16rem,calc(100vw - ' + end + ' - 8px)))';
		} else {
			v[ '--tj-tip-is' ] = '50%';
			v[ '--tj-tip-tx' ] = '-50%';
		}

		return v;
	}

	/** Mirror of Css_Builder::icon_hover_scale(): requested icon hover scale limited so the icon stays inside the control. */
	function iconScaleLimit( f ) {
		var req = Math.max( 100, Math.min( 200, parseInt( f.icon_hover_scale, 10 ) || 100 ) ) / 100;
		var w = f.size;
		var aw = w * f.icon_width / 100;
		var ah = w * ( f.icon_linked ? f.icon_width : f.icon_height ) / 100;
		var bw = f.border_width;
		var h = w / 2 - bw - 2;
		var rho = Math.max( 0, f.radius / 100 * w - bw - 2 );
		var c = h - rho;
		var x = aw / 2 + Math.abs( f.icon_x );
		var y = ah / 2 + Math.abs( f.icon_y );
		var lo = 1;
		var hi = req;
		var i;

		function fits( s ) {
			var u;
			var v;

			if ( s * x > h || s * y > h ) {
				return false;
			}

			u = Math.max( s * x - c, 0 );
			v = Math.max( s * y - c, 0 );

			return u * u + v * v <= rho * rho + 1e-9;
		}

		if ( req <= 1 ) {
			return 1;
		}

		if ( fits( req ) ) {
			return req;
		}

		if ( ! fits( 1 ) ) {
			return 1;
		}

		for ( i = 0; i < 30; i++ ) {
			if ( fits( ( lo + hi ) / 2 ) ) {
				lo = ( lo + hi ) / 2;
			} else {
				hi = ( lo + hi ) / 2;
			}
		}

		return Math.floor( lo * 1000 ) / 1000;
	}

	/** Mirror of Css_Builder::label_vars() in PHP: the longest text of the expanding label. */
	function lblVars( pos, mx, size ) {
		var edge = 8 + size;
		var room;

		if ( [ 'tl', 'l', 'bl' ].indexOf( pos ) !== -1 ) {
			room = 'calc(100vw - (' + mx + ' + env(safe-area-inset-left,0px)) - ' + edge + 'px)';
		} else if ( [ 'tr', 'r', 'br' ].indexOf( pos ) !== -1 ) {
			room = 'calc(100vw - (' + mx + ' + env(safe-area-inset-right,0px)) - ' + edge + 'px)';
		} else {
			room = 'calc(100vw - ' + ( 8 + edge ) + 'px)';
		}

		return { '--tj-lbl-max': 'max(4rem,min(20rem,' + room + '))' };
	}

	/** Mirror of Css_Builder::vars() in PHP (the preview shows every device, so it never uses display:none). */
	function buildVars( f ) {
		var mx = num( f.margin_x ) + f.margin_x_unit;
		var corner = [ 'tl', 'tr', 'bl', 'br' ].indexOf( f.position ) !== -1;
		var my = f.margin_linked && corner ? mx : num( f.margin_y ) + f.margin_y_unit;
		var v = positionVars( f.position, mx, my );
		var shadows = [];
		var top = [ 'tl', 't', 'tr' ].indexOf( f.position ) !== -1;

		v[ '--tj-disp' ] = 'grid';
		v[ '--tj-size' ] = f.size + 'px';
		v[ '--tj-radius' ] = f.radius + '%';
		v[ '--tj-bg' ] = f.gradient ? 'linear-gradient(' + f.gradient_angle + 'deg,' + f.bg_color + ',' + f.bg_color2 + ')' : f.bg_color;
		v[ '--tj-bg-op' ] = num( f.opacity / 100 );
		v[ '--tj-fg' ] = f.icon_color;
		v[ '--tj-icon-op' ] = num( f.icon_opacity / 100 );
		v[ '--tj-fg-h' ] = f.hover_icon_color ? f.icon_color_hover : f.icon_color;
		v[ '--tj-border' ] = f.border_width > 0 ? f.border_width + 'px ' + f.border_style + ' ' + f.border_color : 'none';

		if ( f.shadow_blur || f.shadow_spread || f.shadow_x || f.shadow_y ) {
			shadows.push( f.shadow_x + 'px ' + f.shadow_y + 'px ' + f.shadow_blur + 'px ' + f.shadow_spread + 'px ' + rgba( f.shadow_color, 0.35 ) );
		}

		if ( f.inner_blur || f.inner_x || f.inner_y ) {
			shadows.push( 'inset ' + f.inner_x + 'px ' + f.inner_y + 'px ' + f.inner_blur + 'px ' + rgba( f.inner_color, 0.5 ) );
		}

		v[ '--tj-shadow' ] = shadows.length ? shadows.join( ',' ) : 'none';
		v[ '--tj-iw' ] = f.icon_width + '%';
		v[ '--tj-ih' ] = ( f.icon_linked ? f.icon_width : f.icon_height ) + '%';
		v[ '--tj-ifit' ] = f.icon_linked ? 'contain' : 'fill';
		v[ '--tj-ix' ] = f.icon_x + 'px';
		v[ '--tj-iy' ] = f.icon_y + 'px';
		v[ '--tj-hbg' ] = f.hover_bg;
		v[ '--tj-hs' ] = num( f.hover_scale / 100 );
		v[ '--tj-ihs' ] = num( iconScaleLimit( f ) );
		v[ '--tj-bg-op-h' ] = f.hover_opacity ? num( f.opacity_hover / 100 ) : v[ '--tj-bg-op' ];
		v[ '--tj-icon-op-h' ] = f.hover_opacity ? num( f.icon_opacity_hover / 100 ) : v[ '--tj-icon-op' ];

		if ( 'slide' === f.anim ) {
			v[ '--tj-from' ] = 'translateY(' + ( top ? '-14px' : '14px' ) + ')';
		} else if ( 'zoom' === f.anim ) {
			v[ '--tj-from' ] = 'scale(.6)';
		} else {
			v[ '--tj-from' ] = 'none';
		}

		v[ '--tj-dur' ] = 'none' === f.anim ? '0ms' : f.anim_duration + 'ms';

		return v;
	}

	function create( opts ) {
		var $ = function ( id ) {
			return document.getElementById( id );
		};
		var sc = $( 'tja-sc' );
		var btn = $( 'tja-pvbtn' );
		var slider = $( 'tja-scr' );
		var thr = $( 'tja-thr' );
		var play = $( 'tja-play' );
		var icon = btn.querySelector( '.topjump__icon' );
		var reduce = window.matchMedia( '(prefers-reduced-motion:reduce)' );
		var f = null;
		var visible = true;
		var shown = false;
		var timer = 0;
		var anim = 0;
		var playing = 0;
		var hideSim = false; // Auto-hide is simulated only while the user scrolls or the preview plays.

		function percent() {
			return Number( slider.value );
		}

		function wanted() {
			var p = percent();

			if ( ! visible || ! f ) {
				return false;
			}

			if ( 'px' === f.appear_mode ) {
				return ( p / 100 ) * VIRTUAL_PAGE > f.appear_value;
			}

			if ( 'percent' === f.appear_mode ) {
				return p > f.appear_value;
			}

			return true;
		}

		function setShown( on ) {
			shown = on;
			btn.classList.toggle( 'is-visible', on );

			if ( on ) {
				btn.removeAttribute( 'inert' );
			} else {
				btn.setAttribute( 'inert', '' );
			}
		}

		var tipEl = null;

		/**
		 * The optional label (tooltip or expanding text): the element is added while a mode is on, removed when it is off.
		 * The expanding mode wraps the text in a second span (like the template) and marks the control with a class.
		 */
		function setTip( tip, mode ) {
			var text = tip && tip.text ? tip.text : opts.i18n.tipDefault;

			if ( tipEl && tipEl.getAttribute( 'data-mode' ) !== mode ) {
				tipEl.remove();
				tipEl = null;
			}

			btn.classList.toggle( 'topjump--expand', 'expand' === mode );

			if ( 'tooltip' === mode || 'expand' === mode ) {
				if ( ! tipEl ) {
					tipEl = document.createElement( 'span' );
					tipEl.className = 'expand' === mode ? 'topjump__lbl' : 'topjump__tip';
					tipEl.setAttribute( 'data-mode', mode );
					tipEl.setAttribute( 'aria-hidden', 'true' );

					if ( 'expand' === mode ) {
						tipEl.appendChild( document.createElement( 'span' ) ).className = 'topjump__lbl-t';
					}

					btn.appendChild( tipEl );
				}

				( 'expand' === mode ? tipEl.firstChild : tipEl ).textContent = text;
			} else if ( tipEl ) {
				tipEl.remove();
				tipEl = null;
			}
		}

		function armTimer() {
			clearTimeout( timer );

			if ( ! f || ! f.autohide ) {
				return;
			}

			timer = setTimeout( function tick() {
				if ( btn.matches( ':hover' ) || btn.contains( document.activeElement ) ) {
					timer = setTimeout( tick, f.autohide_delay * 1000 );
					return;
				}

				setShown( false );
			}, f.autohide_delay * 1000 );
		}

		function update() {
			if ( wanted() ) {
				setShown( true );

				if ( hideSim ) {
					armTimer();
				} else {
					clearTimeout( timer );
				}
			} else {
				clearTimeout( timer );
				setShown( false );
			}
		}

		function label() {
			if ( ! f ) {
				return;
			}

			if ( 'always' === f.appear_mode ) {
				thr.textContent = opts.i18n.always;
			} else {
				thr.textContent = opts.i18n.threshold.replace( '%s', f.appear_value + ( 'px' === f.appear_mode ? ' px' : ' %' ) );
			}
		}

		/** Position of an element inside the scrolled mock page. */
		function topOf( el ) {
			return el.getBoundingClientRect().top - sc.getBoundingClientRect().top + sc.scrollTop;
		}

		function animateTo( to, ms ) {
			var from = sc.scrollTop;
			var start = null;
			var id = ++anim;

			if ( reduce.matches || ms <= 0 || Math.abs( to - from ) < 2 ) {
				sc.scrollTop = to;
				return;
			}

			( function step( now ) {
				var p;

				if ( id !== anim ) {
					return;
				}

				start = start || now;
				p = Math.min( 1, ( now - start ) / ms );
				sc.scrollTop = from + ( to - from ) * ( 1 - Math.pow( 1 - p, 3 ) );

				if ( p < 1 ) {
					requestAnimationFrame( step );
				}
			} )( performance.now() );
		}

		function renderIcon() {
			var url;
			var img;

			icon.textContent = '';

			if ( 'custom' === f.icon && f.icon_attachment && opts.attachments[ f.icon_attachment ] ) {
				url = opts.attachments[ f.icon_attachment ];
				img = document.createElement( 'img' );
				img.className = 'topjump__img';
				img.alt = '';
				img.src = url;
				icon.appendChild( img );
				return;
			}

			icon.innerHTML = opts.icons[ 'custom' === f.icon ? 'chevron' : f.icon ] || opts.icons.chevron;
		}

		/** Slider position (0-100) at which the control is visible with the current settings, or -1 for "keep". */
		function visiblePos() {
			var thr;

			if ( ! visible || ! f || 'always' === f.appear_mode ) {
				return -1;
			}

			thr = 'px' === f.appear_mode ? ( f.appear_value / VIRTUAL_PAGE ) * 100 : f.appear_value;

			return thr >= 100 ? 100 : Math.round( thr + ( 100 - thr ) / 2 );
		}

		/** Move the slider past the threshold when the control would not be visible at the current position. */
		function ensureVisible( force ) {
			var p = visiblePos();

			if ( p < 0 || ( ! force && wanted() ) ) {
				return;
			}

			slider.value = p;
			anim++;
			sc.scrollTop = ( sc.scrollHeight - sc.clientHeight ) * p / 100;
		}

		function userScroll() {
			hideSim = true;
		}

		[ 'wheel', 'touchmove', 'pointerdown', 'keydown' ].forEach( function ( ev ) {
			sc.addEventListener( ev, userScroll, { passive: true } );
		} );

		// A different viewport size (device switch, opened drawer) changes the scroll range: keep the slider position.
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( function () {
				var target;

				if ( 'playing' === playState || ! sc.clientHeight ) {
					return;
				}

				target = ( sc.scrollHeight - sc.clientHeight ) * percent() / 100;

				if ( Math.abs( sc.scrollTop - target ) > 2 ) {
					sc.scrollTop = target;
				}
			} ).observe( sc );
		}

		slider.addEventListener( 'input', function () {
			hideSim = true;

			if ( 'idle' !== playState ) {
				stopPlay( true );
			}

			anim++;
			sc.scrollTop = ( sc.scrollHeight - sc.clientHeight ) * percent() / 100;
			update();
		} );

		sc.addEventListener( 'scroll', function () {
			var max = Math.max( 1, sc.scrollHeight - sc.clientHeight );

			slider.value = Math.round( ( 100 * sc.scrollTop ) / max );
			update();
		} );

		btn.addEventListener( 'click', function () {
			hideSim = true;

			var main = sc.querySelector( '.m-main' );
			var blocks;
			var i;
			var to = 0;
			var scale = 0.3; // The mock is much smaller than a real page, so the pixel offset is scaled down.

			if ( ! f ) {
				return;
			}

			if ( 'content' === f.scroll_target ) {
				to = Math.max( 0, topOf( main ) - f.target_offset * scale );
			} else if ( 'prev_block' === f.scroll_target ) {
				blocks = sc.querySelectorAll( '.m-t,.m-p,.m-img' );

				for ( i = blocks.length - 1; i >= 0; i-- ) {
					if ( topOf( blocks[ i ] ) < sc.scrollTop - 5 ) {
						to = Math.max( 0, topOf( blocks[ i ] ) - f.target_offset * scale );
						break;
					}
				}
			}

			if ( 'top' !== f.scroll_target && sc.scrollTop <= to + 1 ) {
				to = 0;
			}

			animateTo( to, DURATIONS[ f.scroll_speed ] );
		} );

		// Play / pause / resume of the automatic scroll. State: idle, playing or paused (progress kept in playP).
		var playP = 0;
		var playState = 'idle';
		var playStart = 0;
		var playLabel = play.querySelector( '.tja-play-t' );
		var playIcon = play.querySelector( '.tja-play-ic' );
		var PLAY_MS = 3500;

		function setPlayUi() {
			var running = 'playing' === playState;

			playLabel.textContent = running ? opts.i18n.pause : opts.i18n.play;
			playIcon.innerHTML = running ? '&#10074;&#10074;' : '&#9654;';
			play.setAttribute( 'aria-label', running ? opts.i18n.pause : opts.i18n.play );
			play.setAttribute( 'aria-pressed', running ? 'true' : 'false' );
		}

		function stopPlay( reset ) {
			playing++;
			playState = reset ? 'idle' : 'paused';

			if ( reset ) {
				playP = 0;
			}

			setPlayUi();
		}

		function runPlay() {
			var id = ++playing;

			hideSim = true;
			anim++;
			playState = 'playing';
			playStart = performance.now() - playP * PLAY_MS;
			setPlayUi();

			( function step( now ) {
				if ( id !== playing ) {
					return;
				}

				playP = Math.min( 1, ( now - playStart ) / PLAY_MS );
				slider.value = Math.round( playP * 100 );
				sc.scrollTop = ( sc.scrollHeight - sc.clientHeight ) * playP;
				update();

				if ( playP < 1 ) {
					requestAnimationFrame( step );
				} else {
					stopPlay( true );
					// After the run the control is shown again at a position where it is visible.
					hideSim = false;
					ensureVisible( true );
					update();
				}
			} )( performance.now() );
		}

		play.addEventListener( 'click', function () {
			if ( 'playing' === playState ) {
				stopPlay( false );
			} else {
				if ( 'idle' === playState ) {
					playP = 0;
					slider.value = 0;
					sc.scrollTop = 0;
				}

				runPlay();
			}
		} );

		setPlayUi();

		return {
			/**
			 * @param {Object}  fields  Resolved fields of the selected device.
			 * @param {boolean} enabled Whether the control is enabled on that device.
			 */
			render: function ( fields, enabled, tip ) {
				var vars = buildVars( fields );
				var name;
				var mode;

				mode = tip && tip.mode ? tip.mode : 'none';

				if ( 'tooltip' === mode ) {
					vars = Object.assign( vars, tipVars( fields.position, num( fields.margin_x ) + fields.margin_x_unit, fields.size ) );
				} else if ( 'expand' === mode ) {
					vars = Object.assign( vars, lblVars( fields.position, num( fields.margin_x ) + fields.margin_x_unit, fields.size ) );
					vars[ '--tj-rpx' ] = num( fields.size * fields.radius / 100 ) + 'px';
				}

				setTip( tip, mode );

				f = fields;
				visible = enabled;

				for ( name in vars ) {
					if ( Object.prototype.hasOwnProperty.call( vars, name ) ) {
						btn.style.setProperty( name, vars[ name ] );
					}
				}

				hideSim = false;

				if ( 'playing' !== playState ) {
					ensureVisible( false );
				}

				renderIcon();
				label();
				update();
			}
		};
	}

	window.TopJumpPreview = { create: create, iconScaleLimit: iconScaleLimit };
}() );
