/* Peptide Dictionary — Customizer Controls JS
   Drives PD_Repeat_Control widgets in the customizer sidebar.            */

( function ( wp, $ ) {
	'use strict';

	if ( ! wp || ! wp.customize ) return;

	wp.customize.bind( 'ready', function () {
		initAllRepeatControls();
	} );

	function initAllRepeatControls() {
		document.querySelectorAll( '.pd-repeat-control' ).forEach( initOne );
	}

	function initOne( el ) {
		const schema  = el.dataset.schema;
		const hidden  = el.closest( '.customize-control' ).querySelector( '.pd-repeat-hidden' );
		const list    = el.querySelector( '.pd-repeat-list' );
		const addBtn  = el.querySelector( '.pd-repeat-add' );

		let items = [];
		try { items = JSON.parse( hidden.value || '[]' ); } catch(e) { items = []; }

		function save() {
			hidden.value = JSON.stringify( items );
			hidden.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			$( hidden ).trigger( 'change' );
		}

		function render() {
			list.innerHTML = '';
			if ( schema === 'slider_sources' ) {
				renderSources();
				return;
			}
			items.forEach( ( item, idx ) => {
				list.appendChild( buildRow( item, idx ) );
			} );
		}

		/* ── FAQ row ─────────────────────────────────────────────────── */
		function buildRow( item, idx ) {
			const row = document.createElement( 'div' );
			row.className = 'pd-repeat-row';
			row.setAttribute( 'draggable', 'true' );
			row.dataset.idx = idx;

			if ( schema === 'faq' ) {
				row.innerHTML = `
				<div class="pd-repeat-drag">⠿</div>
				<div class="pd-repeat-fields">
					<input type="text" class="pd-repeat-field" data-key="q" placeholder="Question…" value="${ esc( item.q || '' ) }">
					<textarea class="pd-repeat-field" data-key="a" placeholder="Answer…" rows="3">${ esc( item.a || '' ) }</textarea>
				</div>
				<button type="button" class="pd-repeat-delete" title="Remove">✕</button>`;
			} else if ( schema === 'cta_links' ) {
				row.innerHTML = `
				<div class="pd-repeat-drag">⠿</div>
				<div class="pd-repeat-fields">
					<input type="text" class="pd-repeat-field" data-key="label" placeholder="Button label" value="${ esc( item.label || '' ) }">
					<input type="text" class="pd-repeat-field" data-key="url"   placeholder="URL / #anchor"  value="${ esc( item.url || '' ) }">
					<select class="pd-repeat-field" data-key="style">
						<option value="primary" ${ item.style === 'primary'  ? 'selected' : '' }>Primary (white bg)</option>
						<option value="outline" ${ item.style === 'outline' || !item.style ? 'selected' : '' }>Outline (ghost)</option>
					</select>
				</div>
				<button type="button" class="pd-repeat-delete" title="Remove">✕</button>`;
			}

			/* Change sync */
			row.querySelectorAll( '.pd-repeat-field' ).forEach( inp => {
				inp.addEventListener( 'input', () => syncRow( row, idx ) );
				inp.addEventListener( 'change', () => syncRow( row, idx ) );
			} );

			/* Delete */
			row.querySelector( '.pd-repeat-delete' ).addEventListener( 'click', () => {
				items.splice( idx, 1 );
				render();
				save();
			} );

			/* Drag */
			let dragSrc = null;
			row.addEventListener( 'dragstart', () => { dragSrc = idx; row.classList.add( 'dragging' ); } );
			row.addEventListener( 'dragend',   () => { row.classList.remove( 'dragging' ); } );
			row.addEventListener( 'dragover',  e => { e.preventDefault(); row.classList.add( 'drag-over' ); } );
			row.addEventListener( 'dragleave', () => row.classList.remove( 'drag-over' ) );
			row.addEventListener( 'drop', e => {
				e.preventDefault();
				row.classList.remove( 'drag-over' );
				if ( dragSrc === null || dragSrc === idx ) return;
				const moved = items.splice( dragSrc, 1 )[0];
				items.splice( idx, 0, moved );
				render();
				save();
			} );

			return row;
		}

		function syncRow( row, idx ) {
			row.querySelectorAll( '.pd-repeat-field' ).forEach( inp => {
				items[ idx ][ inp.dataset.key ] = inp.value;
			} );
			save();
		}

		/* ── Slider sources multicheck ───────────────────────────────── */
		function renderSources() {
			const sources = [
				{ value: 'peptide_protocol', label: 'Single Protocols' },
				{ value: 'peptide_blend',    label: 'Blends & Stacks'  },
				{ value: 'post',             label: 'Blog Posts'       },
				{ value: 'guides',           label: 'Reconstitution Guides (Posts tagged "Guides")' },
			];
			const current = Array.isArray( items ) ? items : [];
			sources.forEach( src => {
				const label = document.createElement( 'label' );
				label.className = 'pd-source-check';
				const cb = document.createElement( 'input' );
				cb.type    = 'checkbox';
				cb.value   = src.value;
				cb.checked = current.includes( src.value );
				cb.addEventListener( 'change', () => {
					if ( cb.checked ) {
						if ( ! items.includes( src.value ) ) items.push( src.value );
					} else {
						items = items.filter( v => v !== src.value );
					}
					save();
				} );
				label.appendChild( cb );
				label.appendChild( document.createTextNode( ' ' + src.label ) );
				list.appendChild( label );
			} );
		}

		/* ── Add button ──────────────────────────────────────────────── */
		if ( addBtn ) {
			addBtn.addEventListener( 'click', () => {
				const blank = schema === 'faq' ? { q: '', a: '' } : { label: '', url: '', style: 'outline' };
				items.push( blank );
				render();
				save();
				list.lastElementChild?.querySelector( 'input,textarea' )?.focus();
			} );
		}

		render();
	}

	function esc( str ) {
		return String( str ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	}

} )( window.wp, window.jQuery );
