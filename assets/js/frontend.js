/**
 * TopJump front-end behaviour (no dependencies).
 * Config comes from the data-topjump attribute: one entry per device, picked with matchMedia.
 */
( function () {
	'use strict';

	var DURATIONS = { smooth: 800, fast: 350, short: 150, instant: 0 };
	var BLOCKS = 'p,h1,h2,h3,h4,h5,h6,[class*="wp-block-"],article,section';

	function init() {
		var el = document.getElementById( 'topjump' );

		if ( ! el || el.getAttribute( 'data-ready' ) ) {
			return;
		}

		var cfg;

		try {
			cfg = JSON.parse( el.getAttribute( 'data-topjump' ) );
		} catch ( e ) {
			return;
		}

		el.setAttribute( 'data-ready', '1' );
		el.hidden = false; // Stays hidden through the CSS (visibility) and inert until it is shown.

		var mqTablet = window.matchMedia( '(max-width:' + cfg.bp.t + 'px)' );
		var mqPhone = window.matchMedia( '(max-width:' + cfg.bp.m + 'px)' );
		var reduce = window.matchMedia( '(prefers-reduced-motion:reduce)' );
		var shown = false;
		var timer = 0;
		var ticking = false;
		var anim = 0;

		function conf() {
			return cfg.d[ mqPhone.matches ? 'mobile' : ( mqTablet.matches ? 'tablet' : 'desktop' ) ];
		}

		function setShown( on ) {
			if ( on === shown ) {
				return;
			}

			shown = on;
			el.classList.toggle( 'is-visible', on );

			if ( on ) {
				el.removeAttribute( 'inert' );
			} else {
				el.setAttribute( 'inert', '' );
			}
		}

		function wanted( c ) {
			var y = window.pageYOffset || document.documentElement.scrollTop;
			var max = document.documentElement.scrollHeight - window.innerHeight;

			if ( ! c.on ) {
				return false;
			}

			if ( 'px' === c.mode ) {
				return y > c.val;
			}

			if ( 'percent' === c.mode ) {
				return max > 0 && ( y / max ) * 100 > c.val;
			}

			return true;
		}

		function armTimer( c ) {
			clearTimeout( timer );

			if ( ! c.hide ) {
				return;
			}

			timer = setTimeout( function tick() {
				// Never hide while the pointer or the keyboard focus is on the control.
				if ( el.matches( ':hover' ) || el.contains( document.activeElement ) ) {
					timer = setTimeout( tick, c.hide );
					return;
				}

				setShown( false );
			}, c.hide );
		}

		function update() {
			var c = conf();

			ticking = false;

			if ( wanted( c ) ) {
				setShown( true );
				armTimer( c );
			} else {
				clearTimeout( timer );
				setShown( false );
			}
		}

		function onScroll() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}

		function stop() {
			anim = 0;
		}

		function scrollTo( to, ms ) {
			var from = window.pageYOffset;
			var start = null;
			var id = ++anim;

			if ( reduce.matches || ms <= 0 || Math.abs( to - from ) < 2 ) {
				window.scrollTo( 0, to );
				return;
			}

			( function step( now ) {
				if ( id !== anim ) {
					return;
				}

				start = start || now;

				var p = Math.min( 1, ( now - start ) / ms );

				window.scrollTo( 0, from + ( to - from ) * ( 1 - Math.pow( 1 - p, 3 ) ) );

				if ( p < 1 ) {
					window.requestAnimationFrame( step );
				}
			} )( performance.now() );
		}

		// Resolved at click time so content loaded later (infinite scroll, builders, AJAX) is taken into account.
		function targetY( c ) {
			var y = window.pageYOffset;
			var list;
			var i;
			var node = null;

			if ( 'content' === c.target ) {
				try {
					node = document.querySelector( cfg.sel );
				} catch ( e ) {
					node = null;
				}

				return node ? Math.max( 0, node.getBoundingClientRect().top + y - c.off ) : 0;
			}

			if ( 'prev_block' === c.target ) {
				list = document.querySelectorAll( BLOCKS );

				for ( i = list.length - 1; i >= 0; i-- ) {
					if ( list[ i ] !== el && ! el.contains( list[ i ] ) && list[ i ].offsetHeight > 0 && list[ i ].getBoundingClientRect().top < -5 + c.off ) {
						node = list[ i ];
						break;
					}
				}

				return node ? Math.max( 0, node.getBoundingClientRect().top + y - c.off ) : 0;
			}

			return 0;
		}

		el.addEventListener( 'click', function () {
			var c = conf();
			var to = targetY( c );

			// Already at or above the target: go to the very top instead.
			if ( 'top' !== c.target && window.pageYOffset <= to + 1 ) {
				to = 0;
			}

			scrollTo( to, DURATIONS[ c.speed ] );

			if ( 0 === to ) {
				// Keep keyboard users oriented: the control is about to hide.
				document.body.setAttribute( 'tabindex', '-1' );
				document.body.focus( { preventScroll: true } );
				document.body.removeAttribute( 'tabindex' );
			}
		} );

		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll, { passive: true } );
		window.addEventListener( 'load', onScroll );
		window.addEventListener( 'wheel', stop, { passive: true } );
		window.addEventListener( 'touchstart', stop, { passive: true } );
		window.addEventListener( 'keydown', stop );

		[ mqTablet, mqPhone ].forEach( function ( mq ) {
			if ( mq.addEventListener ) {
				mq.addEventListener( 'change', update );
			} else if ( mq.addListener ) {
				mq.addListener( update );
			}
		} );

		update();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
