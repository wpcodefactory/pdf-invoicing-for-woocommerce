/**
 * PDF Invoicing for WooCommerce - AI buttons (Match my brand, Check my invoice, Translate labels).
 *
 * Every call starts from a click. Results change the form (and so the preview) only; the merchant clicks Save.
 *
 * @version 3.0.0
 * @since   3.0.0
 */
( function () {
	'use strict';

	var cfg = window.algWcPdiAi;
	if ( ! cfg ) {
		return;
	}
	var t = cfg.i18n || {};

	// Minimal styles for the AI parts (the shared stylesheet may override them).
	if ( ! document.getElementById( 'alg-wc-pdi-ai-css' ) ) {
		var css = document.createElement( 'style' );
		css.id = 'alg-wc-pdi-ai-css';
		css.textContent =
			'.wpf-pdi-ai-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 10px}' +
			'.wpf-pdi-btn.wpf-pdi-ai{gap:6px}' +
			'.wpf-pdi-btn.wpf-pdi-ai[aria-busy=true]{opacity:.6;cursor:progress}' +
			'.wpf-pdi-sub-inline{font-weight:400;font-size:12px;margin-left:4px;opacity:.75}' +
			'.wpf-pdi-ai-out:empty{display:none}' +
			'.wpf-pdi-ai-out{margin:0 0 12px}' +
			'.wpf-pdi-ai-msg{padding:10px 14px;border-radius:14px;background:#F7F4EA;margin:0 0 8px}' +
			'.wpf-pdi-ai-msg.bad{background:#FBE9E7}' +
			'.wpf-pdi-ai-findings{margin:6px 0 6px 18px;list-style:disc}' +
			'.wpf-pdi-ai-findings li{margin:0 0 6px}' +
			'.wpf-pdi-ai-labels summary{cursor:pointer;font-weight:600;margin:6px 0}' +
			'.wpf-pdi-ai-label-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:4px 14px}' +
			'.wpf-pdi-ai-label{margin:0 0 6px}.wpf-pdi-ai-label label{display:block;font-size:12px;opacity:.75}' +
			'.wpf-pdi-ai-label input,.wpf-pdi-ai-label textarea{width:100%;box-sizing:border-box}' +
			'.wpf-pdi-ai-swatch{display:inline-block;width:14px;height:14px;border-radius:4px;vertical-align:-2px;margin-right:4px;border:1px solid rgba(0,0,0,.15)}';
		document.head.appendChild( css );
	}

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( undefined !== text ) {
			n.textContent = text;
		}
		return n;
	}

	function out( tool, name ) {
		var box = tool.querySelector( '[data-pdi-ai-out="' + name + '"]' );
		return box || tool;
	}

	function message( box, text, bad, link, linkLabel ) {
		box.innerHTML = '';
		var p = el( 'p', 'wpf-pdi-ai-msg' + ( bad ? ' bad' : '' ), text );
		if ( link ) {
			p.appendChild( document.createTextNode( ' ' ) );
			var a = el( 'a', '', linkLabel || link );
			a.href = link;
			p.appendChild( a );
		}
		box.appendChild( p );
		return p;
	}

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', 'alg_wc_pdf_invoicing_ai_' + action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data ).forEach( function ( k ) {
			var v = data[ k ];
			if ( v && 'object' === typeof v ) {
				Object.keys( v ).forEach( function ( kk ) {
					body.append( k + '[' + kk + ']', v[ kk ] );
				} );
			} else if ( undefined !== v && null !== v ) {
				body.append( k, v );
			}
		} );
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json();
		} );
	}

	function busy( btn, on ) {
		btn.disabled = on;
		btn.setAttribute( 'aria-busy', on ? 'true' : 'false' );
	}

	function fail( box, res ) {
		var d = ( res && res.data ) || {};
		message( box, d.message || t.failed, true, d.link, d.link_label );
	}

	// Form fields of the template the screen prints (names end in these keys).
	function field( scope, key ) {
		var form = scope.closest( 'form' ) || document;
		var sel = {
			accent: '[data-pdi-field="accent"], [name$="[visual][accent]"]',
			font: '[data-pdi-field="font"], [name$="[visual][font]"]',
			template: '[data-pdi-field="template"], [name$="[template]"]:not([name$="[visual][template]"])'
		}[ key ];
		return form.querySelector( sel );
	}

	function setValue( input, value ) {
		if ( ! input ) {
			return;
		}
		if ( 'radio' === input.type ) {
			var group = ( input.form || document ).querySelectorAll( 'input[type=radio][name="' + input.name + '"]' );
			Array.prototype.forEach.call( group, function ( r ) {
				r.checked = r.value === value;
				if ( r.checked ) {
					r.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				}
			} );
			return;
		}
		input.value = value;
		if ( window.jQuery && window.jQuery.fn.wpColorPicker && window.jQuery( input ).hasClass( 'wp-color-picker' ) ) {
			window.jQuery( input ).wpColorPicker( 'color', value );
		}
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	function getValue( input ) {
		if ( ! input ) {
			return '';
		}
		if ( 'radio' === input.type ) {
			var on = ( input.form || document ).querySelector( 'input[type=radio][name="' + input.name + '"]:checked' );
			return on ? on.value : '';
		}
		return input.value;
	}

	// 1. Match my brand.
	function brand( btn, tool ) {
		var box = out( tool, 'brand' );
		var before = {
			accent: getValue( field( tool, 'accent' ) ),
			font: getValue( field( tool, 'font' ) ),
			template: getValue( field( tool, 'template' ) )
		};
		busy( btn, true );
		message( box, t.working );
		post( 'brand', { doc_id: btn.getAttribute( 'data-doc' ), accent: before.accent, font: before.font, template: before.template } )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					return fail( box, res );
				}
				var d = res.data;
				setValue( field( tool, 'accent' ), d.accent );
				setValue( field( tool, 'font' ), d.font );
				setValue( field( tool, 'template' ), d.template );
				document.dispatchEvent( new CustomEvent( 'alg_wc_pdf_invoicing_ai_brand', { detail: d } ) );
				box.innerHTML = '';
				var wrap = el( 'div', 'wpf-pdi-ai-msg' );
				var line = el( 'p' );
				var sw = el( 'span', 'wpf-pdi-ai-swatch' );
				sw.style.background = d.accent;
				line.appendChild( sw );
				line.appendChild( document.createTextNode( t.accent + ' ' + d.accent + ', ' + t.font + ' ' + d.font_label + ', ' + t.layout + ' ' + d.template_label + '.' ) );
				wrap.appendChild( line );
				if ( d.reason ) {
					wrap.appendChild( el( 'p', '', d.reason ) );
				}
				var note = el( 'p', 'wpf-pdi-mute', t.applied + ' ' );
				var undo = el( 'button', 'wpf-pdi-btn text', t.undo );
				undo.type = 'button';
				undo.addEventListener( 'click', function () {
					setValue( field( tool, 'accent' ), before.accent );
					setValue( field( tool, 'font' ), before.font );
					setValue( field( tool, 'template' ), before.template );
					message( box, t.undone );
				} );
				note.appendChild( undo );
				wrap.appendChild( note );
				box.appendChild( wrap );
			} )
			.catch( function () {
				message( box, t.failed, true );
			} )
			.then( function () {
				busy( btn, false );
			} );
	}

	// 2. Check my invoice.
	function check( btn, tool ) {
		var box = out( tool, 'check' );
		busy( btn, true );
		message( box, t.working );
		post( 'check', { doc_id: btn.getAttribute( 'data-doc' ) } )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					return fail( box, res );
				}
				var d = res.data;
				box.innerHTML = '';
				var wrap = el( 'div', 'wpf-pdi-answer' );
				if ( d.summary ) {
					var s = el( 'p' );
					s.appendChild( el( 'strong', '', d.summary ) );
					wrap.appendChild( s );
				}
				if ( ! d.findings || ! d.findings.length ) {
					wrap.appendChild( el( 'p', '', t.noFindings ) );
				} else {
					var ul = el( 'ul', 'wpf-pdi-ai-findings' );
					d.findings.forEach( function ( f ) {
						var li = el( 'li' );
						li.appendChild( el( 'strong', '', f.title ) );
						li.appendChild( document.createTextNode( ' ' + f.why ) );
						if ( f.link ) {
							li.appendChild( document.createTextNode( ' ' ) );
							var a = el( 'a', '', f.link_label );
							a.href = f.link;
							li.appendChild( a );
						}
						ul.appendChild( li );
					} );
					wrap.appendChild( ul );
				}
				wrap.appendChild( el( 'p', 'wpf-pdi-mute', t.aiNote ) );
				box.appendChild( wrap );
			} )
			.catch( function () {
				message( box, t.failed, true );
			} )
			.then( function () {
				busy( btn, false );
			} );
	}

	// 3. Translate labels.
	function labelInputs( tool ) {
		return tool.querySelectorAll( '[data-label]' );
	}

	function arm( tool ) {
		Array.prototype.forEach.call( tool.querySelectorAll( '[data-name]' ), function ( n ) {
			n.setAttribute( 'name', n.getAttribute( 'data-name' ) );
		} );
	}

	function translate( btn, tool ) {
		var box = out( tool, 'translate' );
		var lang = tool.querySelector( '[data-pdi-ai-lang]' );
		var labels = {};
		Array.prototype.forEach.call( labelInputs( tool ), function ( n ) {
			labels[ n.getAttribute( 'data-label' ) ] = n.value;
		} );
		busy( btn, true );
		message( box, t.working );
		post( 'translate', { doc_id: btn.getAttribute( 'data-doc' ), language: lang ? lang.value : '', labels: labels } )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					return fail( box, res );
				}
				Array.prototype.forEach.call( labelInputs( tool ), function ( n ) {
					var id = n.getAttribute( 'data-label' );
					if ( Object.prototype.hasOwnProperty.call( res.data.labels, id ) ) {
						n.value = res.data.labels[ id ];
					}
				} );
				arm( tool );
				tool.open = true;
				message( box, t.translated );
				document.dispatchEvent( new CustomEvent( 'alg_wc_pdf_invoicing_ai_labels', { detail: res.data } ) );
			} )
			.catch( function () {
				message( box, t.failed, true );
			} )
			.then( function () {
				busy( btn, false );
			} );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-pdi-ai]' );
		if ( btn ) {
			e.preventDefault();
			var tool = btn.closest( '[data-pdi-ai-tool]' ) || document.body;
			var task = btn.getAttribute( 'data-pdi-ai' );
			if ( 'brand' === task ) {
				brand( btn, tool );
			} else if ( 'check' === task ) {
				check( btn, tool );
			} else if ( 'translate' === task ) {
				translate( btn, tool );
			}
			return;
		}
		var reset = e.target.closest( '[data-pdi-ai-reset]' );
		if ( reset ) {
			e.preventDefault();
			var lt = reset.closest( '[data-pdi-ai-tool]' );
			Array.prototype.forEach.call( labelInputs( lt ), function ( n ) {
				n.value = '';
			} );
			arm( lt );
			message( out( lt, 'translate' ), t.reset );
		}
	} );

	// Editing a label by hand saves the whole set with the next Save.
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.matches && e.target.matches( '[data-pdi-ai-tool="translate"] [data-label]' ) ) {
			arm( e.target.closest( '[data-pdi-ai-tool]' ) );
		}
	} );
}() );
