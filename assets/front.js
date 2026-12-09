/**
 * GCO Police Data front end: live force search, waiting-time tabs, A-Z filter.
 * Vanilla JS, no dependencies. Everything works without it (list, stacked panels, full A-Z).
 */
( function () {
	'use strict';

	function norm( text ) {
		return String( text || '' ).toLowerCase().replace( /&/g, ' and ' ).replace( /[^a-z0-9]+/g, '' );
	}

	/* ---------------------------------------------------------------- Search */
	function initSearch( root ) {
		var dataNode = root.querySelector( '.gco-pd-search__data' );
		var input = root.querySelector( '.gco-pd-search__input' );
		var list = root.querySelector( '.gco-pd-search__list' );
		var status = root.querySelector( '.gco-pd-search__status' );
		var forces;
		try {
			forces = JSON.parse( dataNode.textContent );
		} catch ( e ) {
			return;
		}
		forces.forEach( function ( force ) {
			force.keys = [ force.n, force.s.replace( /-/g, ' ' ) ].concat( force.a || [] ).map( norm );
		} );

		var active = -1;
		var shown = [];

		function close() {
			list.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
			active = -1;
		}

		function highlight( index ) {
			var items = list.children;
			for ( var i = 0; i < items.length; i++ ) {
				items[ i ].setAttribute( 'aria-selected', i === index ? 'true' : 'false' );
			}
			active = index;
			if ( index >= 0 && items[ index ] ) {
				input.setAttribute( 'aria-activedescendant', items[ index ].id );
				items[ index ].scrollIntoView( { block: 'nearest' } );
			} else {
				input.removeAttribute( 'aria-activedescendant' );
			}
		}

		function render() {
			var q = norm( input.value );
			list.textContent = '';
			shown = [];
			if ( q === '' ) {
				status.textContent = '';
				close();
				return;
			}
			var starts = [];
			var contains = [];
			forces.forEach( function ( force ) {
				var startsWith = force.keys.some( function ( key ) { return key.indexOf( q ) === 0; } );
				var has = startsWith || force.keys.some( function ( key ) { return key.indexOf( q ) !== -1; } );
				if ( startsWith ) {
					starts.push( force );
				} else if ( has ) {
					contains.push( force );
				}
			} );
			shown = starts.concat( contains ).slice( 0, 8 );

			shown.forEach( function ( force, i ) {
				var li = document.createElement( 'li' );
				li.id = list.id + '-o' + i;
				li.setAttribute( 'role', 'option' );
				li.setAttribute( 'aria-selected', 'false' );
				var node;
				if ( force.u ) {
					node = document.createElement( 'a' );
					node.href = force.u;
				} else {
					node = document.createElement( 'span' );
				}
				var name = document.createElement( 'strong' );
				name.textContent = force.n;
				node.appendChild( name );
				if ( force.w ) {
					var wait = document.createElement( 'span' );
					wait.className = 'gco-pd-search__wait';
					wait.textContent = 'New shotgun certificate: ' + force.w;
					node.appendChild( wait );
				}
				li.appendChild( node );
				list.appendChild( li );
			} );

			list.hidden = shown.length === 0;
			input.setAttribute( 'aria-expanded', shown.length ? 'true' : 'false' );
			status.textContent = shown.length
				? shown.length + ( shown.length === 1 ? ' force found' : ' forces found' )
				: 'No police force matches that search.';
			active = -1;
		}

		var form = root.querySelector( '.gco-pd-search__form' );
		if ( form ) {
			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				render();
				var target = shown[ active >= 0 ? active : 0 ];
				if ( target && target.u ) {
					window.location.href = target.u;
				} else {
					input.focus();
				}
			} );
		}

		input.addEventListener( 'input', render );
		input.addEventListener( 'focus', render );
		input.addEventListener( 'keydown', function ( event ) {
			if ( list.hidden || ! shown.length ) {
				return;
			}
			if ( event.key === 'ArrowDown' ) {
				event.preventDefault();
				highlight( ( active + 1 ) % shown.length );
			} else if ( event.key === 'ArrowUp' ) {
				event.preventDefault();
				highlight( ( active - 1 + shown.length ) % shown.length );
			} else if ( event.key === 'Enter' ) {
				var target = shown[ active >= 0 ? active : ( shown.length === 1 ? 0 : -1 ) ];
				if ( target && target.u ) {
					event.preventDefault();
					window.location.href = target.u;
				}
			} else if ( event.key === 'Escape' ) {
				close();
			}
		} );
		document.addEventListener( 'click', function ( event ) {
			if ( ! root.contains( event.target ) ) {
				close();
			}
		} );
	}

	/* ------------------------------------------------------------------ Tabs */
	function initTabs( root ) {
		var tabs = Array.prototype.slice.call( root.querySelectorAll( '[role="tab"]' ) );
		if ( ! tabs.length ) {
			return;
		}
		root.classList.add( 'is-js' );

		function select( tab, focus ) {
			tabs.forEach( function ( other ) {
				var on = other === tab;
				other.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				other.tabIndex = on ? 0 : -1;
				var panel = document.getElementById( other.getAttribute( 'aria-controls' ) );
				if ( panel ) {
					if ( on ) {
						panel.removeAttribute( 'data-inactive' );
					} else {
						panel.setAttribute( 'data-inactive', '' );
					}
				}
			} );
			if ( focus ) {
				tab.focus();
			}
		}

		tabs.forEach( function ( tab, index ) {
			tab.addEventListener( 'click', function () { select( tab, false ); } );
			tab.addEventListener( 'keydown', function ( event ) {
				var next = null;
				if ( event.key === 'ArrowRight' ) {
					next = tabs[ ( index + 1 ) % tabs.length ];
				} else if ( event.key === 'ArrowLeft' ) {
					next = tabs[ ( index - 1 + tabs.length ) % tabs.length ];
				} else if ( event.key === 'Home' ) {
					next = tabs[ 0 ];
				} else if ( event.key === 'End' ) {
					next = tabs[ tabs.length - 1 ];
				}
				if ( next ) {
					event.preventDefault();
					select( next, true );
				}
			} );
		} );
	}

	/* ------------------------------------------------------------------- A-Z */
	function initAz( root ) {
		var controls = Array.prototype.slice.call( root.querySelectorAll( '.gco-pd-az__letter' ) );
		var groups = Array.prototype.slice.call( root.querySelectorAll( '.gco-pd-az__group' ) );
		var hint = root.querySelector( '.gco-pd-az__hint' );
		var current = null;
		if ( ! controls.length ) {
			return;
		}
		root.classList.add( 'is-js' );

		/* letter: a letter, '' for All, or null for collapsed. */
		function show( letter ) {
			current = letter;
			groups.forEach( function ( group ) {
				group.hidden = letter === null || ( letter !== '' && group.getAttribute( 'data-letter' ) !== letter );
			} );
			controls.forEach( function ( control ) {
				control.setAttribute( 'aria-pressed', letter !== null && control.getAttribute( 'data-letter' ) === letter ? 'true' : 'false' );
				control.setAttribute( 'role', 'button' );
			} );
			if ( hint ) {
				hint.hidden = letter !== null;
			}
		}

		controls.forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				var letter = link.getAttribute( 'data-letter' );
				event.preventDefault();
				// Clicking the open letter (or All) again closes the list.
				show( current === letter ? null : letter );
			} );
		} );
		document.querySelectorAll( '[data-gco-az-all="' + root.id + '"]' ).forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				show( '' );
				root.scrollIntoView( { block: 'start' } );
			} );
		} );
		// "Browse all ..." links that point at this section (e.g. #browse) open the whole list.
		var anchor = root.parentElement ? root.parentElement.closest( '[id]' ) : null;
		if ( anchor ) {
			document.querySelectorAll( 'a[href="#' + anchor.id + '"]' ).forEach( function ( link ) {
				link.addEventListener( 'click', function () {
					show( '' );
				} );
			} );
			if ( window.location.hash === '#' + anchor.id ) {
				show( '' );
				return;
			}
		}
		show( null );
	}

	/* ---------------------------------------------------------------- Expand */
	function initExpand( root ) {
		var toggles = Array.prototype.slice.call( document.querySelectorAll( '[data-gco-expand-toggle="' + root.id + '"]' ) );
		if ( ! toggles.length ) {
			return;
		}
		root.classList.add( 'is-collapsed' );
		toggles.forEach( function ( toggle ) {
			var text = toggle.firstChild;
			if ( text && text.nodeType === 3 ) {
				toggle.setAttribute( 'data-label-closed', text.nodeValue );
			}
			toggle.addEventListener( 'click', function () {
				var open = root.classList.toggle( 'is-collapsed' ) === false;
				toggles.forEach( function ( other ) {
					other.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
					var label = other.getAttribute( open ? 'data-label-open' : 'data-label-closed' );
					if ( label && other.firstChild && other.firstChild.nodeType === 3 ) {
						other.firstChild.nodeValue = label;
					}
				} );
				if ( ! open ) {
					root.scrollIntoView( { block: 'nearest' } );
				}
			} );
		} );
	}

	/* -------------------------------------------------------- Force page nav */
	function initFnav( nav ) {
		var links = Array.prototype.slice.call( nav.querySelectorAll( 'a[href^="#"]' ) );
		if ( ! links.length || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		var byId = {};
		links.forEach( function ( link ) {
			var target = document.getElementById( link.getAttribute( 'href' ).slice( 1 ) );
			if ( target ) {
				byId[ target.id ] = link;
			}
		} );
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting && byId[ entry.target.id ] ) {
					links.forEach( function ( link ) {
						link.removeAttribute( 'aria-current' );
					} );
					byId[ entry.target.id ].setAttribute( 'aria-current', 'true' );
				}
			} );
		}, { rootMargin: '-30% 0px -60% 0px' } );
		Object.keys( byId ).forEach( function ( id ) {
			observer.observe( document.getElementById( id ) );
		} );
	}

	/* ------------------------------------------- Force page history: last N rounds, then "Show full history" */
	function initHistory( box ) {
		var keep = parseInt( box.getAttribute( 'data-gco-history' ), 10 ) || 5;
		var rows = Array.prototype.slice.call( box.querySelectorAll( 'tbody tr' ) );
		if ( rows.length <= keep ) {
			return;
		}
		var extra = rows.slice( keep );
		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'gco-pd-linkbtn gco-pd-fhistory__more';
		button.setAttribute( 'aria-expanded', 'false' );
		var label = 'Show full history (' + rows.length + ' rounds)';
		function set( open ) {
			extra.forEach( function ( row ) {
				row.hidden = ! open;
			} );
			button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			button.textContent = open ? 'Show latest ' + keep + ' only' : label;
		}
		button.addEventListener( 'click', function () {
			set( 'true' !== button.getAttribute( 'aria-expanded' ) );
		} );
		set( false );
		box.appendChild( button );
	}

	function ready() {
		document.querySelectorAll( '[data-gco-history]' ).forEach( initHistory );
		document.querySelectorAll( '[data-gco-fnav]' ).forEach( initFnav );
		document.querySelectorAll( '[data-gco-search]' ).forEach( initSearch );
		document.querySelectorAll( '[data-gco-tabs]' ).forEach( initTabs );
		document.querySelectorAll( '[data-gco-az]' ).forEach( initAz );
		document.querySelectorAll( '[data-gco-expand]' ).forEach( initExpand );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
}() );
