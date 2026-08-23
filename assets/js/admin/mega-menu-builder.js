/* Peptide Dictionary — Navigation Builder JS
   Requires window.pdMenuData to be set before this script runs.          */

( function () {
	'use strict';

	const data    = window.pdMenuData || {};
	const config  = data.config  || [];
	const pages   = data.pages   || [];
	const archives = data.archives || [];
	const form    = document.getElementById( 'pd-nav-form' );
	const list    = document.getElementById( 'pd-nav-items-list' );
	const jsonInp = document.getElementById( 'pd-menu-json' );
	const addBtn  = document.getElementById( 'pd-add-item-btn' );

	let items    = JSON.parse( JSON.stringify( config ) ); // deep clone
	let dragSrc  = null;

	/* ── Render all items ─────────────────────────────────────────────── */

	function render() {
		list.innerHTML = '';
		items.forEach( ( item, idx ) => {
			list.appendChild( buildItemEl( item, idx ) );
		} );
	}

	/* ── Build a single item DOM node ─────────────────────────────────── */

	function buildItemEl( item, idx ) {
		const el = document.createElement( 'div' );
		el.className = 'pd-nav-item';
		el.dataset.idx = idx;
		el.draggable = true;

		const typeLabel = { link: '🔗 Plain Link', 'mega-peptides': '🧬 Protocols', 'mega-blog': '📰 Blog Mega', 'cta-button': '🟢 CTA Button' };

		el.innerHTML = `
		<div class="pd-item-header">
			<span class="pd-drag-handle" title="Drag to reorder">⠿</span>
			<span class="pd-item-type-badge type-${ esc( item.type ) }">${ typeLabel[ item.type ] || item.type }</span>
			<span class="pd-item-label-display">${ esc( item.label ) }</span>
			<span class="pd-item-url-display">${ esc( item.url || '' ) }</span>
			<label class="pd-item-enabled-toggle" title="Show / hide in nav" onclick="event.stopPropagation()">
				<input type="checkbox" class="pd-enabled-cb" ${ item.enabled ? 'checked' : '' }>
				<span class="pd-toggle-track"></span>
				<span class="pd-toggle-knob"></span>
			</label>
			<button type="button" class="pd-item-delete-btn" title="Remove" onclick="event.stopPropagation()">✕</button>
			<span class="pd-item-expand-icon">▾</span>
		</div>
		<div class="pd-item-config">
			${ buildConfigPanel( item ) }
		</div>`;

		/* Toggle open/closed */
		el.querySelector( '.pd-item-header' ).addEventListener( 'click', () => {
			el.classList.toggle( 'open' );
		} );

		/* Delete */
		el.querySelector( '.pd-item-delete-btn' ).addEventListener( 'click', () => {
			items.splice( idx, 1 );
			render();
		} );

		/* Enabled toggle */
		el.querySelector( '.pd-enabled-cb' ).addEventListener( 'change', ( e ) => {
			items[ idx ].enabled = e.target.checked;
		} );

		/* Config field changes */
		el.querySelectorAll( '[data-key]' ).forEach( inp => {
			inp.addEventListener( 'change', () => syncFromEl( el, idx ) );
			inp.addEventListener( 'input',  () => syncFromEl( el, idx ) );
		} );

		/* Type tab click */
		el.querySelectorAll( '.pd-type-tab' ).forEach( btn => {
			btn.addEventListener( 'click', () => {
				const newType = btn.dataset.type;
				items[ idx ].type = newType;
				render();
				// Re-open the item
				list.querySelectorAll( '.pd-nav-item' )[ idx ].classList.add( 'open' );
			} );
		} );

		/* URL picker */
		el.querySelectorAll( '.pd-url-picker-btn' ).forEach( btn => {
			btn.addEventListener( 'click', ( e ) => {
				e.stopPropagation();
				openUrlPicker( btn, inp => {
					const urlInput = btn.closest( '.pd-url-row' )?.querySelector( 'input[data-key]' );
					if ( urlInput ) { urlInput.value = inp; syncFromEl( el, idx ); }
				} );
			} );
		} );

		/* Drag & drop */
		el.addEventListener( 'dragstart', () => { dragSrc = idx; el.classList.add( 'dragging' ); } );
		el.addEventListener( 'dragend',   () => { el.classList.remove( 'dragging' ); dragSrc = null; } );
		el.addEventListener( 'dragover',  ( e ) => { e.preventDefault(); el.classList.add( 'drag-over' ); } );
		el.addEventListener( 'dragleave', () => el.classList.remove( 'drag-over' ) );
		el.addEventListener( 'drop',      ( e ) => {
			e.preventDefault();
			el.classList.remove( 'drag-over' );
			if ( dragSrc === null || dragSrc === idx ) return;
			const moved = items.splice( dragSrc, 1 )[ 0 ];
			items.splice( idx, 0, moved );
			render();
		} );

		return el;
	}

	/* ── Config panel HTML ────────────────────────────────────────────── */

	function buildConfigPanel( item ) {
		const type = item.type;
		let html = '';

		// ── Row 1: label + URL + type selector
		html += `
		<div class="pd-config-grid">
			<div class="pd-field">
				<label>Label</label>
				<input type="text" data-key="label" value="${ esc( item.label ) }" placeholder="e.g. Peptide Library">
			</div>
			<div class="pd-field">
				<label>URL</label>
				<div class="pd-url-row">
					<input type="text" data-key="url" value="${ esc( item.url || '' ) }" placeholder="https://...">
					<button type="button" class="pd-url-picker-btn">📄 Pick</button>
				</div>
			</div>
			<div class="pd-field pd-config-full">
				<label>Item Type</label>
				<div class="pd-type-tabs">
					${ buildTypeTabs( type ) }
				</div>
			</div>
		</div>`;

		// ── Type-specific config
		if ( type === 'mega-peptides' ) {
			html += `
			<div class="pd-config-grid" style="margin-top:14px;">
				<div class="pd-config-section">
					<div class="pd-config-section-title"><span class="section-dot dot-col1"></span>Column 1 — Single Protocols</div>
					<div class="pd-field"><label>Heading</label><input type="text" data-key="col1_label" value="${ esc( item.col1_label || 'Single Peptides' ) }"></div>
					<div class="pd-field"><label>Max items</label><input type="number" min="1" max="12" data-key="col1_count" value="${ esc( item.col1_count || 6 ) }"><p class="pd-hint">Latest protocols, sorted A-Z.</p></div>
				</div>
				<div class="pd-config-section">
					<div class="pd-config-section-title"><span class="section-dot dot-col2"></span>Column 2 — Blends &amp; Stacks</div>
					<div class="pd-field"><label>Heading</label><input type="text" data-key="col2_label" value="${ esc( item.col2_label || 'Blends &amp; Stacks' ) }"></div>
					<div class="pd-field"><label>Max items</label><input type="number" min="1" max="12" data-key="col2_count" value="${ esc( item.col2_count || 6 ) }"></div>
				</div>
				<div class="pd-config-section pd-config-full">
					<div class="pd-config-section-title"><span class="section-dot dot-cta"></span>CTA Card (right column)</div>
					<div class="pd-config-grid cols-3">
						<div class="pd-field"><label>Heading</label><input type="text" data-key="cta_title" value="${ esc( item.cta_title || 'Need Specific Math?' ) }"></div>
						<div class="pd-field"><label>Description</label><input type="text" data-key="cta_desc" value="${ esc( item.cta_desc || '' ) }"></div>
						<div class="pd-field"><label>Button label</label><input type="text" data-key="cta_btn" value="${ esc( item.cta_btn || 'Open Calculator \u2192' ) }"></div>
						<div class="pd-field pd-config-full">
							<label>Button URL</label>
							<div class="pd-url-row">
								<input type="text" data-key="cta_url" value="${ esc( item.cta_url || '' ) }">
								<button type="button" class="pd-url-picker-btn">📄 Pick</button>
							</div>
						</div>
					</div>
				</div>
			</div>`;
		}

		if ( type === 'mega-blog' ) {
			html += `
			<div class="pd-config-grid" style="margin-top:14px;">
				<div class="pd-config-section">
					<div class="pd-config-section-title"><span class="section-dot dot-col1"></span>Topics Column</div>
					<div class="pd-field"><label>Max categories</label><input type="number" min="1" max="12" data-key="cat_count" value="${ esc( item.cat_count || 6 ) }"><p class="pd-hint">Most-used categories, auto-populated.</p></div>
				</div>
				<div class="pd-config-section">
					<div class="pd-config-section-title"><span class="section-dot dot-col2"></span>Recent Articles Column</div>
					<div class="pd-field"><label>Max articles</label><input type="number" min="1" max="6" data-key="posts_count" value="${ esc( item.posts_count || 3 ) }"><p class="pd-hint">Latest published posts, auto-populated.</p></div>
				</div>
			</div>`;
		}

		return html;
	}

	function buildTypeTabs( active ) {
		const types = [
			{ type: 'link',          icon: '🔗', label: 'Plain Link' },
			{ type: 'mega-peptides', icon: '🧬', label: 'Protocols Mega' },
			{ type: 'mega-blog',     icon: '📰', label: 'Blog Mega' },
			{ type: 'cta-button',    icon: '🟢', label: 'CTA Button' },
		];
		return types.map( t =>
			`<button type="button" class="pd-type-tab ${ active === t.type ? 'active' : '' }" data-type="${ t.type }">${ t.icon } ${ t.label }</button>`
		).join( '' );
	}

	/* ── Sync element state → items array ─────────────────────────────── */

	function syncFromEl( el, idx ) {
		el.querySelectorAll( '[data-key]' ).forEach( inp => {
			const key = inp.dataset.key;
			const val = inp.type === 'number' ? parseInt( inp.value, 10 ) || 0 : inp.value;
			items[ idx ][ key ] = val;
		} );
		// Update display spans in header
		const labelDisplay = el.querySelector( '.pd-item-label-display' );
		const urlDisplay   = el.querySelector( '.pd-item-url-display' );
		const typeBadge    = el.querySelector( '.pd-item-type-badge' );
		if ( labelDisplay ) labelDisplay.textContent = items[ idx ].label || '';
		if ( urlDisplay )   urlDisplay.textContent   = items[ idx ].url   || '';
		if ( typeBadge ) {
			typeBadge.className = `pd-item-type-badge type-${ items[ idx ].type }`;
			const typeLabel = { link: '🔗 Plain Link', 'mega-peptides': '🧬 Protocols', 'mega-blog': '📰 Blog Mega', 'cta-button': '🟢 CTA Button' };
			typeBadge.textContent = typeLabel[ items[ idx ].type ] || items[ idx ].type;
		}
	}

	/* ── URL picker popup ─────────────────────────────────────────────── */

	function openUrlPicker( triggerBtn, onSelect ) {
		// Close any existing picker.
		document.querySelectorAll( '.pd-url-picker-popup' ).forEach( p => p.remove() );

		const popup = document.createElement( 'div' );
		popup.className = 'pd-url-picker-popup';

		const allLinks = [
			...archives,
			...pages.map( p => ( { title: p.title, url: p.url } ) ),
		];

		allLinks.forEach( item => {
			const a = document.createElement( 'div' );
			a.className = 'pd-url-picker-item';
			a.innerHTML = `<div class="pick-title">${ esc( item.title ) }</div><div class="pick-url">${ esc( item.url ) }</div>`;
			a.addEventListener( 'click', () => {
				onSelect( item.url );
				popup.remove();
			} );
			popup.appendChild( a );
		} );

		document.body.appendChild( popup );

		// Position near button.
		const rect = triggerBtn.getBoundingClientRect();
		popup.style.top    = ( rect.bottom + window.scrollY + 4 ) + 'px';
		popup.style.left   = ( rect.left   + window.scrollX ) + 'px';
		popup.style.position = 'absolute';

		// Close on outside click.
		setTimeout( () => {
			document.addEventListener( 'click', function close() {
				popup.remove();
				document.removeEventListener( 'click', close );
			} );
		}, 0 );
	}

	/* ── Add new item ─────────────────────────────────────────────────── */

	addBtn.addEventListener( 'click', () => {
		const newItem = {
			id:      'item_' + Date.now(),
			label:   'New Item',
			url:     '',
			type:    'link',
			enabled: true,
		};
		items.push( newItem );
		render();
		// Open the new item
		const newEl = list.lastElementChild;
		if ( newEl ) newEl.classList.add( 'open' );
		newEl?.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
	} );

	/* ── Save form submission ─────────────────────────────────────────── */

	form.addEventListener( 'submit', () => {
		jsonInp.value = JSON.stringify( items );
	} );

	/* ── Utilities ────────────────────────────────────────────────────── */

	function esc( str ) {
		return String( str ?? '' )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}

	/* ── Boot ─────────────────────────────────────────────────────────── */

	render();
} )();
