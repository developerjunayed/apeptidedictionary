/**
 * Peptide Protocol Section Builder
 *
 * Handles rendering, add / delete / reorder, and serialisation of protocol sections.
 * Rich-text fields (type: "rich_textarea") use WordPress's wp.editor.initialize()
 * (TinyMCE) so admins get bold, links, lists, and inline citation support.
 *
 * Relies on PeptideSectionBuilder (wp_localize_script) for type definitions + i18n.
 */
( function () {
	'use strict';

	const cfg         = window.PeptideSectionBuilder || {};
	const allTypes    = cfg.sectionTypes  || {};
	const postType    = cfg.postType      || '';

	// Filter section types by context for this post type.
	// context 'all' or missing â†’ always shown.
	// context 'peptide'  â†’ only on peptide CPT.
	// context 'protocol' â†’ only on protocol / blend / stack CPTs.
	const types = Object.fromEntries(
		Object.entries( allTypes ).filter( ( [ , t ] ) => {
			const ctx = t.context || 'all';
			if ( ctx === 'all' ) return true;
			if ( ctx === 'peptide'  && postType === 'peptide' ) return true;
			if ( ctx === 'protocol' && postType !== 'peptide' ) return true;
			return false;
		} )
	);
	const i18n        = cfg.i18n          || {};
	const lucideIcons = Array.isArray( cfg.lucideIcons ) ? cfg.lucideIcons : [];
	const hiddenInput = document.getElementById( 'protocol_sections_json' );
	const listEl      = document.getElementById( 'psb-sections-list' );
	const modal       = document.getElementById( 'psb-modal' );
	const addBtn      = document.getElementById( 'psb-add-section' );
	const typeGrid    = document.getElementById( 'psb-type-grid' );
	const countEl     = document.querySelector( '.psb-section-count' );

	if ( ! hiddenInput || ! listEl || ! modal ) return;

	// â”€â”€ State â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
	let sections = [];
	try {
		sections = JSON.parse( hiddenInput.value ) || [];
	} catch ( e ) {
		sections = [];
	}

	// Backwards-compat: assign _id to any section that was saved without one.
	sections = sections.map( function ( s ) {
		if ( ! s._id ) s._id = uid();
		return s;
	} );

	// â”€â”€ Helpers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	function esc( str ) {
		if ( str === null || str === undefined ) return '';
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#39;' );
	}

	/** Hidden input that tells PHP the user intentionally cleared all sections. */
	const clearedInput = ( function () {
		let el = document.getElementById( 'psb_all_deleted' );
		if ( ! el ) {
			el = document.createElement( 'input' );
			el.type = 'hidden';
			el.name = 'psb_all_deleted';
			el.id   = 'psb_all_deleted';
			el.value = '0';
			if ( hiddenInput.parentNode ) hiddenInput.parentNode.appendChild( el );
		}
		return el;
	} )();

	function serialize() {
		hiddenInput.value = JSON.stringify( sections );
		// Tell PHP whether this is an intentional clear-all.
		if ( clearedInput ) clearedInput.value = sections.length === 0 ? '1' : '0';
		if ( countEl ) {
			countEl.textContent = sections.length
				? '(' + sections.length + ' section' + ( sections.length !== 1 ? 's' : '' ) + ')'
				: '';
		}
	}

	function getSection( id ) {
		return sections.find( s => s._id === id );
	}

	// IDs must start with a letter and contain no hyphens for TinyMCE compatibility.
	function uid() {
		return 'psb' + Math.random().toString( 36 ).substr( 2, 9 );
	}

	/** Dashicon span used in action buttons throughout the builder. */
	function icon( name, extraClass ) {
		return '<span class="dashicons dashicons-' + name + ( extraClass ? ' ' + extraClass : '' ) + '" aria-hidden="true"></span>';
	}

	// â”€â”€ wp.editor / TinyMCE helpers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	// â”€â”€ Flexible Blocks (Contents section type) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	/** Sub-block type definitions â€” drives both render and collect. */
	const FLEX_BLOCK_TYPES = {
		title: {
			label: 'Title',
			color: '#4f46e5',
			fields: [
				{ key: 'level', label: 'Heading Level', type: 'select',
				  options: { h2: 'H2', h3: 'H3', h4: 'H4', h5: 'H5' }, default: 'h2' },
				{ key: 'text', label: 'Text', type: 'text', placeholder: 'Heading text...' },
			],
		},
		description: {
			label: 'Description',
			color: '#0891b2',
			fields: [
				{ key: 'content', label: 'Content', type: 'rich_textarea',
				  placeholder: 'Write paragraphs, bold, links, lists...' },
			],
		},
		image: {
			label: 'Image',
			color: '#059669',
			fields: [
				{ key: 'image_id', label: 'Image', type: 'flex_image' },
				{ key: 'caption',  label: 'Caption (optional)', type: 'text', placeholder: 'Caption text...' },
				{ key: 'width',    label: 'Width', type: 'select',
				  options: { full: 'Full width', half: 'Half width (centered)', quarter: 'Small / inline' }, default: 'full' },
			],
		},
		alert: {
			label: 'Alert',
			color: '#d97706',
			fields: [
				{ key: 'style',   label: 'Style', type: 'select',
				  options: { info: 'Info (blue)', success: 'Success (green)', warning: 'Warning (amber)', danger: 'Danger (red)' },
				  default: 'info' },
			{ key: 'heading', label: 'Heading (optional)', type: 'text', placeholder: 'Alert heading...' },
			{ key: 'content', label: 'Content', type: 'rich_textarea', placeholder: 'Alert body...' },
			],
		},
		list: {
			label: 'List',
			color: '#7c3aed',
			fields: [
				{ key: 'style', label: 'List Style', type: 'select',
				  options: {
					'numbered-cards': 'Numbered Cards (step-by-step)',
					'unordered':      'Bullet List',
					'ordered':        'Numbered List (plain)',
					'column-plain':   'Two-Column List',
					'opacity-bg':     'Shaded Row List',
					'grid-buttons':   'Tag / Pill Grid',
				  }, default: 'numbered-cards' },
				{ key: 'heading', label: 'List Heading (optional)', type: 'text', placeholder: 'e.g. Steps to follow' },
				{ key: 'items',   label: 'Items (one per row)', type: 'repeatable_text', placeholder: 'List item... or [Link text](https://url)' },
			],
		},
	};

	/** Tracks expanded state for flex blocks: key = sectionId + '__' + blockBid */
	const flexExpandedIds = new Set();

	function flexUid() {
		return 'fb' + Math.random().toString( 36 ).substr( 2, 9 );
	}

	/** Render the full flexible-blocks UI inside a content_block section body. */
	function renderFlexBlocksUI( blocks, sectionIdPrefix ) {
		const rows = ( Array.isArray( blocks ) ? blocks : [] )
			.map( ( b, i ) => renderFlexBlock( b, sectionIdPrefix, i ) )
			.join( '' );

		const typeButtons = Object.entries( FLEX_BLOCK_TYPES )
			.map( ( [ key, t ] ) =>
				`<button type="button" class="psb-flex-add-type" data-btype="${esc( key )}"
				         style="border-color:${esc( t.color )};color:${esc( t.color )}">${esc( t.label )}</button>`
			).join( '' );

		return `<div class="psb-flex-blocks-wrap" data-section-prefix="${esc( sectionIdPrefix )}">
			<div class="psb-flex-blocks-list">${ rows || '<p class="psb-flex-empty">No blocks yet â€” add one below.</p>' }</div>
			<div class="psb-flex-add-bar">
				<span class="psb-flex-add-label">Add block:</span>
				<div class="psb-flex-type-btns">${typeButtons}</div>
			</div>
		</div>`;
	}

	/** Render a single flex block row (header + collapsible body). */
	function renderFlexBlock( block, sectionIdPrefix, idx ) {
		const btype   = block.btype || 'description';
		const typeDef = FLEX_BLOCK_TYPES[ btype ] || FLEX_BLOCK_TYPES.description;
		if ( ! block._bid ) block._bid = flexUid();
		const bid         = block._bid;
		const compositeId = sectionIdPrefix + '__' + bid;
		const isOpen      = flexExpandedIds.has( compositeId );

		let preview = '';
		if      ( block.text )    preview = block.text;
		else if ( block.heading ) preview = block.heading;
		else if ( Array.isArray( block.items ) && block.items.length ) preview = block.items[ 0 ];

		const fieldsHTML = ( typeDef.fields || [] )
			.map( f => renderFlexBlockField( f, block[ f.key ], sectionIdPrefix + '_' + bid, block ) )
			.join( '' );

		return `<div class="psb-flex-block${isOpen ? '' : ' is-collapsed'}"
		             data-bid="${esc( bid )}" data-btype="${esc( btype )}" data-idx="${idx}">
			<div class="psb-flex-block-header">
				<span class="psb-flex-block-drag dashicons dashicons-menu" title="Drag to reorder"></span>
				<span class="psb-flex-block-badge" style="background:${esc( typeDef.color )}">${esc( typeDef.label )}</span>
				<span class="psb-flex-block-preview">${esc( preview )}</span>
				<div class="psb-flex-block-actions">
					<button type="button" class="psb-flex-toggle${isOpen ? '' : ' is-collapsed'}"
					        title="${isOpen ? 'Collapse' : 'Expand'}">
						${icon( isOpen ? 'minus' : 'plus-alt2', 'psb-toggle-icon' )}
					</button>
					<button type="button" class="psb-flex-delete psb-danger" title="Remove block">
						${icon( 'trash' )}
					</button>
				</div>
			</div>
			<div class="psb-flex-block-body"${isOpen ? '' : ' style="display:none"'}>${fieldsHTML}</div>
		</div>`;
	}

	/** Render a single field inside a flex block. Uses data-fkey (not data-key) to avoid collision. */
	function renderFlexBlockField( field, value, blockIdPrefix, blockData ) {
		const id  = blockIdPrefix + '_' + field.key;
		const val = ( value !== undefined && value !== null ) ? value : ( field.default !== undefined ? field.default : '' );

		switch ( field.type ) {

			case 'text':
				return `<div class="psb-field">
					<label for="${esc( id )}">${esc( field.label )}</label>
					<input type="text" id="${esc( id )}" data-fkey="${esc( field.key )}"
					       value="${esc( val )}" placeholder="${esc( field.placeholder || '' )}">
				</div>`;

			case 'select': {
				const opts = Object.entries( field.options || {} ).map( ( [ v, l ] ) =>
					`<option value="${esc( v )}"${val === v ? ' selected' : ''}>${esc( l )}</option>`
				).join( '' );
				return `<div class="psb-field">
					<label for="${esc( id )}">${esc( field.label )}</label>
					<select id="${esc( id )}" data-fkey="${esc( field.key )}">${opts}</select>
				</div>`;
			}

			case 'rich_textarea':
				return `<div class="psb-field psb-field--rich">
					<label for="${esc( id )}">${esc( field.label )}</label>
					<textarea id="${esc( id )}" data-fkey="${esc( field.key )}"
					          class="psb-rich-editor" rows="6"
					          placeholder="${esc( field.placeholder || '' )}">${esc( val )}</textarea>
				</div>`;

			case 'repeatable_text': {
				const items = Array.isArray( val ) ? val : ( val ? [ String( val ) ] : [] );
				const rows  = items.map( ( item, i ) =>
					`<div class="psb-row" data-idx="${i}">
						<input type="text" value="${esc( item )}" placeholder="${esc( field.placeholder || '' )}" class="psb-row-input">
						<button type="button" class="psb-remove-row" title="Remove">${icon( 'no-alt' )}</button>
					</div>`
				).join( '' );
				return `<div class="psb-field psb-repeatable" data-fkey="${esc( field.key )}" data-type="repeatable_text">
					<label>${esc( field.label )}</label>
					<div class="psb-repeatable-rows">${rows}</div>
					<button type="button" class="psb-add-row button button-small"
					        data-placeholder="${esc( field.placeholder || '' )}">${i18n.addRow || '+ Add Row'}</button>
				</div>`;
			}

			case 'flex_image': {
				const imgId  = val || '';
				const imgUrl = ( blockData && blockData[ field.key + '_url' ] ) ? blockData[ field.key + '_url' ] : '';
				const has    = !! ( imgId && imgUrl );
				return `<div class="psb-field psb-subfield--image">
					<label>${esc( field.label )}</label>
					<div class="psb-image-field psb-flex-image-field" data-fkey="${esc( field.key )}">
						<input type="hidden" data-fkey="${esc( field.key )}" value="${esc( imgId )}">
						<input type="hidden" data-fkey="${esc( field.key )}_url" value="${esc( imgUrl )}">
						<div class="psb-image-preview"${has ? '' : ' style="display:none"'}>
							${has ? `<img src="${esc( imgUrl )}" alt="">` : ''}
						</div>
						<div class="psb-image-actions">
							<button type="button" class="button button-small psb-select-flex-image">
								${has ? ( i18n.changeImage || 'Change Image' ) : ( i18n.selectImage || 'Select Image' )}
							</button>
							<button type="button" class="button-link psb-remove-flex-image"${has ? '' : ' style="display:none"'}>
								${i18n.removeImage || 'Remove'}
							</button>
						</div>
					</div>
				</div>`;
			}

			default:
				return '';
		}
	}

	/** Extract all block data from a content_block card's flex blocks wrap. */
	function collectFlexBlocksFromCard( card, sectionId ) {
		const wrap = card.querySelector( '.psb-flex-blocks-wrap' );
		if ( ! wrap ) return [];

		return Array.from( wrap.querySelectorAll( '.psb-flex-block' ) ).map( function ( blockEl ) {
			const bid     = blockEl.dataset.bid;
			const btype   = blockEl.dataset.btype;
			const typeDef = FLEX_BLOCK_TYPES[ btype ] || FLEX_BLOCK_TYPES.description;
			const blockIdPrefix = sectionId + '_' + bid;
			const blockData = { _bid: bid, btype: btype };

			( typeDef.fields || [] ).forEach( function ( field ) {
				const fid = blockIdPrefix + '_' + field.key;

				if ( field.type === 'rich_textarea' ) {
					if ( typeof tinymce !== 'undefined' ) {
						const ed = tinymce.get( fid );
						if ( ed ) { try { ed.save(); } catch ( err ) { /* ignore */ } }
					}
					const el = blockEl.querySelector( `[data-fkey="${field.key}"]` );
					if ( el ) blockData[ field.key ] = el.value;

				} else if ( field.type === 'repeatable_text' ) {
					const rWrap = blockEl.querySelector( `.psb-repeatable[data-fkey="${field.key}"]` );
					if ( rWrap ) {
						blockData[ field.key ] = Array.from( rWrap.querySelectorAll( '.psb-row-input' ) )
							.map( function ( inp ) { return inp.value; } )
							.filter( function ( v ) { return v.trim() !== ''; } );
					}

				} else if ( field.type === 'flex_image' ) {
					const idInp  = blockEl.querySelector( `input[data-fkey="${field.key}"]` );
					const urlInp = blockEl.querySelector( `input[data-fkey="${field.key}_url"]` );
					if ( idInp )  blockData[ field.key ]           = idInp.value;
					if ( urlInp ) blockData[ field.key + '_url' ]  = urlInp.value;

				} else {
					const el = blockEl.querySelector( `[data-fkey="${field.key}"]` );
					if ( el ) blockData[ field.key ] = el.value;
				}
			} );

			return blockData;
		} );
	}

	/** Destroy only the editors within a specific card element. */
	function destroyEditorInCard( card ) {
		card.querySelectorAll( 'textarea.psb-rich-editor' ).forEach( function ( ta ) {
			if ( ! ta.id ) return;
			initializedEditors.delete( ta.id );
			if ( wpEditorReady() ) {
				try { wp.editor.remove( ta.id ); } catch ( err ) { /* ignore */ }
			} else if ( typeof tinymce !== 'undefined' ) {
				const ed = tinymce.get( ta.id );
				if ( ed ) { try { ed.remove(); } catch ( err ) { /* ignore */ } }
			}
			activeEditors.delete( ta.id );
		} );
	}

	/** Re-render a single section card in-place without touching other cards. */
	function rerenderSectionCard( section ) {
		const card = listEl.querySelector( `.psb-section-card[data-id="${section._id}"]` );
		if ( ! card ) return;
		destroyEditorInCard( card );
		const temp    = document.createElement( 'div' );
		temp.innerHTML = renderSectionCard( section );
		const newCard  = temp.firstElementChild;
		card.replaceWith( newCard );
		initFlexSortable( newCard );
		requestAnimationFrame( function () {
			initAllEditors();
			refreshLucideIcons();
		} );
	}

	/** Init jQuery UI sortable for flex blocks inside a single card. */
	function initFlexSortable( card ) {
		if ( typeof jQuery === 'undefined' || ! jQuery.fn.sortable ) return;
		const flexList = card.querySelector( '.psb-flex-blocks-list' );
		if ( ! flexList ) return;

		jQuery( flexList ).sortable( {
			handle:    '.psb-flex-block-drag',
			items:     '.psb-flex-block',
			opacity:   0.7,
			cursor:    'grabbing',
			tolerance: 'pointer',
			start: function () { saveAllEditors(); },
			update: function () {
				const section = getSection( card.dataset.id );
				if ( ! section || ! Array.isArray( section.blocks ) ) return;
				const bids      = Array.from( flexList.querySelectorAll( '.psb-flex-block' ) ).map( el => el.dataset.bid );
				const reordered = bids.map( bid => section.blocks.find( b => b._bid === bid ) ).filter( Boolean );
				if ( reordered.length === section.blocks.length ) section.blocks = reordered;
				serialize();
			},
		} );
	}

	/** IDs of rich-editor textareas that have been passed to wp.editor.initialize(). */
	const activeEditors = new Set();

	/**
	 * IDs of editors that have fully initialised AND had their content restored.
	 * Event handlers (change/blur) must not fire until the editor is in this set â€”
	 * NodeChange fires during init and would collect empty content prematurely.
	 */
	const initializedEditors = new Set();

	function wpEditorReady() {
		return typeof wp !== 'undefined' && wp.editor && typeof tinymce !== 'undefined';
	}

	/**
	 * Initialise wp.editor for every .psb-rich-editor textarea in listEl.
	 * Retries up to 3 s if wp.editor is not yet ready (script loading race).
	 */
	function initAllEditors( attempt ) {
		attempt = attempt || 0;

		if ( ! wpEditorReady() ) {
			if ( attempt < 30 ) {
				setTimeout( function () { initAllEditors( attempt + 1 ); }, 100 );
			}
			return;
		}

		listEl.querySelectorAll( 'textarea.psb-rich-editor' ).forEach( function ( ta ) {
			const id = ta.id;
			if ( ! id || activeEditors.has( id ) ) return;

			// Skip editors inside collapsed sections or collapsed flex blocks â€” TinyMCE measures wrong when hidden.
			const sectionBody = ta.closest( '.psb-section-body' );
			const flexBody    = ta.closest( '.psb-flex-block-body' );
			if ( ( sectionBody && sectionBody.style.display === 'none' ) ||
			     ( flexBody    && flexBody.style.display === 'none' ) ) return;
			const body = sectionBody;

			// Capture textarea value NOW before TinyMCE touches it.
			const existingContent = ta.value || '';
			activeEditors.add( id );

			wp.editor.initialize( id, {
				tinymce: {
					wpautop:            false,
					height:             420,
					min_height:         280,
					resize:             'vertical',
					object_resizing:    true,
					menubar:            false,
					statusbar:          true,
					branding:           false,
					relative_urls:      false,
					remove_script_host: false,
					convert_urls:       true,
					extended_valid_elements: 'sup[*],sub[*]',
					plugins:  'charmap,colorpicker,hr,lists,media,paste,tabfocus,textcolor,fullscreen,wordpress,wpeditimage,wpgallery,wplink,wptextpattern,wpview',
					toolbar1: 'formatselect bold italic underline strikethrough superscript subscript | bullist numlist | alignleft aligncenter alignright | link unlink | wp_adv',
					toolbar2: 'pastetext | forecolor | outdent indent | undo redo | fullscreen',
					setup: function ( editor ) {
						editor.on( 'init', function () {
							// Restore content â€” wp.editor.initialize may blank the field.
							if ( existingContent ) {
								editor.setContent( existingContent );
							}
							editor.save(); // sync to textarea
							// Mark as ready AFTER content is in place.
							// Any NodeChange/input that fired before this point is ignored.
							initializedEditors.add( id );
						} );

						// 'change' fires on meaningful edits; 'blur' catches paste+click-away.
						// 'NodeChange' is intentionally omitted â€” it fires during init and
						// would overwrite existing content with an empty string.
						editor.on( 'change blur', function () {
							if ( ! initializedEditors.has( id ) ) return;
							editor.save();
							const card = ta.closest( '.psb-section-card' );
							if ( card ) collectSectionData( card );
							serialize();
						} );
					},
				},
				quicktags:    true,
				mediaButtons: true,
			} );
		} );
	}

	/**
	 * Remove all tracked wp.editor / TinyMCE instances.
	 * Must be called BEFORE setting listEl.innerHTML.
	 */
	function destroyAllEditors() {
		activeEditors.forEach( function ( id ) {
			initializedEditors.delete( id );
			if ( wpEditorReady() ) {
				try { wp.editor.remove( id ); } catch ( e ) { /* ignore */ }
			} else if ( typeof tinymce !== 'undefined' ) {
				const ed = tinymce.get( id );
				if ( ed ) { try { ed.remove(); } catch ( e ) { /* ignore */ } }
			}
		} );
		activeEditors.clear();
		initializedEditors.clear();
	}

	/**
	 * Flush all active TinyMCE instances into their textareas.
	 * Uses tinymce.editors directly for maximum reliability.
	 */
	function saveAllEditors() {
		if ( typeof tinymce === 'undefined' ) return;
		try {
			// tinymce.get() returns all instances; more reliable than activeEditors.
			( tinymce.get() || [] ).forEach( function ( ed ) {
				try { if ( ed && ! ed.isHidden() ) ed.save(); } catch ( e ) { /* ignore */ }
			} );
		} catch ( e ) { /* ignore */ }
	}

	/** Section IDs currently expanded. Empty by default â†’ all collapsed on load. */
	const expandedIds = new Set();

	// â”€â”€ Field Renderers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	function renderField( field, value, idPrefix ) {
		const id  = idPrefix + '_' + field.key;
		const val = ( value !== undefined && value !== null ) ? value : '';

		switch ( field.type ) {

			case 'select': {
				const opts = field.options || {};
				const def  = field.default || '';
				const cur  = val || def;
				const optHTML = Object.entries( opts ).map(
					( [ optVal, optLabel ] ) =>
						`<option value="${esc( optVal )}"${cur === optVal ? ' selected' : ''}>${esc( optLabel )}</option>`
				).join( '' );
				return `<div class="psb-field">
					<label for="${esc( id )}">${esc( field.label )}</label>
					<select id="${esc( id )}" data-key="${esc( field.key )}">${optHTML}</select>
				</div>`;
			}

		case 'text': {
			const hint = field.description
				? `<p class="psb-field-hint">${esc( field.description )}</p>` : '';
			return `<div class="psb-field">
				<label for="${esc( id )}">${esc( field.label )}</label>
				<input type="text" id="${esc( id )}" data-key="${esc( field.key )}"
				       value="${esc( val )}" placeholder="${esc( field.placeholder || '' )}">
				${hint}
			</div>`;
		}

			case 'icon_picker': {
				// '' = No icon. Missing value falls back to field default.
				let cur;
				if ( value === '' || value === 'none' ) {
					cur = '';
				} else if ( value ) {
					cur = String( value );
				} else {
					cur = field.default || 'file-text';
				}
				const noneLabel = i18n.noIcon || 'No icon';
				const noneActive = cur === '' ? ' is-active' : '';
				const noneBtn = `<button type="button" class="psb-icon-option psb-icon-option--none${noneActive}" data-icon="" title="${esc( noneLabel )}">
						<span class="psb-icon-none-mark" aria-hidden="true">âˆ…</span>
						<span>${esc( noneLabel )}</span>
					</button>`;
				const grid = lucideIcons.map( function ( name ) {
					const active = name === cur ? ' is-active' : '';
					return `<button type="button" class="psb-icon-option${active}" data-icon="${esc( name )}" title="${esc( name )}">
						<i data-lucide="${esc( name )}" aria-hidden="true"></i>
						<span>${esc( name )}</span>
					</button>`;
				} ).join( '' );
				const previewHTML = cur
					? `<i data-lucide="${esc( cur )}" aria-hidden="true"></i>`
					: `<span class="psb-icon-none-mark" aria-hidden="true">âˆ…</span>`;
				const nameLabel = cur || noneLabel;
			const iconHint = field.description
				? `<p class="psb-field-hint">${esc( field.description )}</p>` : '';
			return `<div class="psb-field psb-icon-picker" data-key="${esc( field.key )}" data-type="icon_picker">
				<label>${esc( field.label )}</label>
				<div class="psb-icon-picker-current">
					<button type="button" class="psb-icon-picker-toggle" title="${esc( i18n.chooseIcon || 'Choose icon' )}">
						<span class="psb-icon-picker-preview${cur ? '' : ' is-none'}">${previewHTML}</span>
						<span class="psb-icon-picker-name">${esc( nameLabel )}</span>
						<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
					</button>
					<input type="hidden" data-key="${esc( field.key )}" value="${esc( cur )}">
				</div>
				<div class="psb-icon-picker-panel" hidden>
					<input type="search" class="psb-icon-picker-search" placeholder="${esc( i18n.searchIcons || 'Search icons...' )}" autocomplete="off">
					<div class="psb-icon-picker-grid">${noneBtn}${grid}</div>
				</div>
				${iconHint}
			</div>`;
			}

			// Plain multi-line â€” for structured data ("Label|URL" etc.).
			case 'textarea':
				return `<div class="psb-field">
					<label for="${esc( id )}">${esc( field.label )}</label>
					<textarea id="${esc( id )}" data-key="${esc( field.key )}"
					          rows="4" placeholder="${esc( field.placeholder || '' )}">${esc( val )}</textarea>
				</div>`;

			// Rich text â€” TinyMCE is initialised after DOM is written.
			// The textarea value stores raw HTML; esc() converts < to &lt; so
			// the browser decodes entities back to HTML when reading .value.
			case 'rich_textarea':
				return `<div class="psb-field psb-field--rich">
					<label for="${esc( id )}">${esc( field.label )}</label>
					<textarea id="${esc( id )}" data-key="${esc( field.key )}"
					          class="psb-rich-editor" rows="6"
					          placeholder="${esc( field.placeholder || '' )}">${esc( val )}</textarea>
				</div>`;

			case 'repeatable_text': {
				const items = Array.isArray( val ) ? val : ( val ? [ val ] : [] );
				const rows  = items.map( ( item, idx ) =>
					renderRepeatableTextRow( field.key, item, idx ) ).join( '' );
				return `<div class="psb-field psb-repeatable" data-key="${esc( field.key )}" data-type="repeatable_text">
					<label>${esc( field.label )}</label>
					<div class="psb-repeatable-rows">${rows}</div>
					<button type="button" class="psb-add-row button button-small"
					        data-placeholder="${esc( field.placeholder || '' )}">${i18n.addRow}</button>
				</div>`;
			}

			case 'repeatable_group': {
				const groups   = Array.isArray( val ) ? val : [];
				const rendered = groups.map( ( group, idx ) =>
					renderRepeatableGroup( field, group, idx ) ).join( '' );
				return `<div class="psb-field psb-repeatable-group-wrap" data-key="${esc( field.key )}" data-type="repeatable_group">
					<label>${esc( field.label )}</label>
					<div class="psb-group-rows">${rendered}</div>
					<button type="button" class="psb-add-group button button-small">${i18n.addGroup}</button>
				</div>`;
			}

		case 'table': {
			const cols  = Array.isArray( field.table_cols ) ? field.table_cols : [];
			const tRows = Array.isArray( val ) ? val : [];
			return renderTable( field, cols, tRows );
		}

		case 'flexible_blocks': {
			// val = section.blocks (may be undefined/null for old-format sections)
			let blocks = Array.isArray( val ) ? val : [];

			// Backward compat: auto-migrate old title + content â†’ blocks format.
			// idPrefix === section._id for section-level fields.
			if ( blocks.length === 0 ) {
				const sec = sections.find( s => s._id === idPrefix );
				if ( sec ) {
					const oldTitle   = sec.title   || '';
					const oldContent = sec.content || '';
					if ( oldTitle || oldContent ) {
						if ( oldTitle )   blocks.push( { _bid: flexUid(), btype: 'title',       level: 'h2', text: oldTitle } );
						if ( oldContent ) blocks.push( { _bid: flexUid(), btype: 'description', content: oldContent } );
						sec.blocks  = blocks;
						delete sec.title;
						delete sec.content;
					}
				}
			}
			return renderFlexBlocksUI( blocks, idPrefix );
		}

		default:
			return '';
	}
}

	function renderRepeatableTextRow( key, value, idx ) {
		return `<div class="psb-row" data-idx="${idx}">
			<input type="text" value="${esc( value )}" placeholder="" class="psb-row-input">
			<button type="button" class="psb-remove-row" title="${i18n.removeRow}">${icon( 'no-alt' )}</button>
		</div>`;
	}

	function renderRepeatableGroup( field, groupData, idx ) {
		const subFields = ( field.group_fields || [] ).map( sub => {
			const v = groupData ? ( groupData[ sub.key ] || '' ) : '';

			if ( sub.type === 'image' ) {
				const url = groupData ? ( groupData[ sub.key + '_url' ] || '' ) : '';
				const has = v && url;
				return `<div class="psb-subfield psb-subfield--image">
					<label>${esc( sub.label )}</label>
					<div class="psb-image-field" data-subkey="${esc( sub.key )}">
						<input type="hidden" data-subkey="${esc( sub.key )}" value="${esc( v )}">
						<input type="hidden" data-subkey="${esc( sub.key )}_url" value="${esc( url )}">
						<div class="psb-image-preview"${has ? '' : ' style="display:none"'}>
							<img src="${esc( url )}" alt="">
						</div>
						<div class="psb-image-actions">
							<button type="button" class="button button-small psb-select-image">${has ? i18n.changeImage : i18n.selectImage}</button>
							<button type="button" class="button-link psb-remove-image"${has ? '' : ' style="display:none"'}>${i18n.removeImage}</button>
						</div>
					</div>
				</div>`;
			}

			if ( sub.type === 'textarea' ) {
				return `<div class="psb-subfield">
					<label>${esc( sub.label )}</label>
					<textarea data-subkey="${esc( sub.key )}" rows="3"
					          placeholder="${esc( sub.placeholder || '' )}">${esc( v )}</textarea>
				</div>`;
			}

			return `<div class="psb-subfield">
				<label>${esc( sub.label )}</label>
				<input type="text" data-subkey="${esc( sub.key )}" value="${esc( v )}"
				       placeholder="${esc( sub.placeholder || '' )}">
			</div>`;
		} ).join( '' );

		return `<div class="psb-group-item" data-idx="${idx}">
			<div class="psb-group-fields">${subFields}</div>
			<button type="button" class="psb-remove-group button-link">${i18n.removeGroup}</button>
		</div>`;
	}

	function renderTable( field, cols, rows ) {
		const headerCells = cols.map( ( c, i ) =>
			`<th><input type="text" class="psb-th" data-col="${i}" value="${esc( c )}" placeholder="Column ${ i + 1 }"></th>`
		).join( '' );

		const dataRows = rows.map( ( row, ri ) => {
			const cells = cols.map( ( c, ci ) => {
				const cellVal = Array.isArray( row ) ? ( row[ ci ] || '' ) : '';
				return `<td><input type="text" class="psb-td" data-row="${ri}" data-col="${ci}"
				                   value="${esc( cellVal )}" placeholder=""></td>`;
			} ).join( '' );
			return `<tr data-row="${ri}">${cells}<td><button type="button" class="psb-remove-row" title="${i18n.removeRow}">${icon( 'no-alt' )}</button></td></tr>`;
		} ).join( '' );

		return `<div class="psb-field psb-table-wrap" data-key="${esc( field.key )}" data-type="table">
			<label>${esc( field.label )}</label>
			<div class="psb-table-scroll">
				<table class="psb-table">
					<thead><tr>${headerCells}<th></th></tr></thead>
					<tbody>${dataRows}</tbody>
				</table>
			</div>
			<button type="button" class="psb-add-table-row button button-small">${i18n.addRow}</button>
		</div>`;
	}

	// â”€â”€ Section Card Renderer â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	function renderSectionCard( section ) {
		const typeDef  = types[ section.type ] || { label: section.type, fields: [] };
		const fields   = typeDef.fields || [];
		const idPrefix = section._id;
		const isOpen   = expandedIds.has( section._id );

		const fieldsHTML = fields.map( f => renderField( f, section[ f.key ], idPrefix ) ).join( '' );

		// Plus = collapsed (click to expand); minus = open (click to collapse).
		// Distinct from the move up/down chevron arrows.
		const toggleIcon = isOpen ? 'minus' : 'plus-alt2';
		const toggleTitle = isOpen ? 'Collapse section' : 'Expand section';

		return `<div class="psb-section-card${isOpen ? '' : ' is-collapsed'}" data-id="${esc( section._id )}" data-type="${esc( section.type )}">
			<div class="psb-section-header">
				<span class="psb-section-drag dashicons dashicons-menu" title="Drag to reorder"></span>
				<span class="psb-section-type-label">${esc( typeDef.label )}</span>
				<span class="psb-section-preview">${esc( section.title || section.toc_label || '' )}</span>
				<div class="psb-section-actions">
					<button type="button" class="psb-move-up" title="${i18n.moveUp}">${icon( 'arrow-up-alt2' )}</button>
					<button type="button" class="psb-move-down" title="${i18n.moveDown}">${icon( 'arrow-down-alt2' )}</button>
					<button type="button" class="psb-toggle-section${isOpen ? '' : ' is-collapsed'}" title="${toggleTitle}">${icon( toggleIcon, 'psb-toggle-icon' )}</button>
					<button type="button" class="psb-delete-section psb-danger" title="${i18n.deleteSection}">${icon( 'trash' )}</button>
				</div>
			</div>
			<div class="psb-section-body"${isOpen ? '' : ' style="display:none"'}>${fieldsHTML}</div>
		</div>`;
	}

	// â”€â”€ Full List Render â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	function renderAll() {
		// Destroy TinyMCE instances BEFORE replacing innerHTML.
		destroyAllEditors();

		if ( sections.length === 0 ) {
			listEl.innerHTML = `<p class="psb-empty">${i18n.noSections}</p>`;
		} else {
			listEl.innerHTML = sections.map( renderSectionCard ).join( '' );
		}

		initSortable();
		serialize();

		// TinyMCE must initialise after the browser has laid out the new DOM.
		requestAnimationFrame( function () {
			initAllEditors();
			refreshLucideIcons();
		} );
	}

	function refreshLucideIcons() {
		if ( typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function' ) {
			try { lucide.createIcons(); } catch ( e ) { /* ignore */ }
		}
	}

	// â”€â”€ jQuery UI Sortable â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	function initSortable() {
		if ( typeof jQuery === 'undefined' || ! jQuery.fn.sortable ) return;

		jQuery( listEl ).sortable( {
			handle:    '.psb-section-drag',
			items:     '.psb-section-card',
			opacity:   0.7,
			cursor:    'grabbing',
			tolerance: 'pointer',
			start: function () {
				// Flush TinyMCE content to textareas before the drag repositions DOM nodes.
				saveAllEditors();
			},
			update: function () {
				reorderFromDOM();
			},
		} );

		// Also init nested flex sortables for all content_block cards.
		listEl.querySelectorAll( '.psb-section-card[data-type="content_block"]' ).forEach( function ( card ) {
			initFlexSortable( card );
		} );
	}

	/**
	 * Rebuild sections[] in the order the cards appear in the DOM.
	 * ONLY called after a drag-and-drop reorder (jQuery sortable update).
	 * NOT used during form submit â€” see flushAndSerialize.
	 */
	function reorderFromDOM() {
		const cards   = listEl.querySelectorAll( '.psb-section-card' );
		const ids     = Array.from( cards ).map( c => c.dataset.id );
		const ordered = ids.map( id => getSection( id ) ).filter( Boolean );
		// Safety: only replace if we got the same count (no section dropped).
		if ( ordered.length === sections.length ) {
			sections = ordered;
		}
		serialize();
	}

	// â”€â”€ Collect section state from DOM â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	function collectSectionData( card ) {
		const id      = card.dataset.id;
		const section = getSection( id );
		if ( ! section ) return;

		const typeDef  = types[ section.type ] || { fields: [] };
		const fields   = typeDef.fields || [];
		const idPrefix = section._id;

		fields.forEach( field => {
			switch ( field.type ) {

				case 'select':
				case 'text':
				case 'icon_picker': {
					const el = card.querySelector( `[data-key="${field.key}"]` );
					if ( el ) section[ field.key ] = el.value;
					break;
				}

				case 'textarea': {
					const el = card.querySelector( `[data-key="${field.key}"]` );
					if ( el ) section[ field.key ] = el.value;
					break;
				}

				case 'rich_textarea': {
					const edId = idPrefix + '_' + field.key;
					// Sync TinyMCE â†’ textarea before reading.
					if ( typeof tinymce !== 'undefined' ) {
						const ed = tinymce.get( edId );
						if ( ed ) ed.save();
					}
					const el = card.querySelector( `[data-key="${field.key}"]` );
					if ( el ) section[ field.key ] = el.value;
					break;
				}

				case 'repeatable_text': {
					const wrap = card.querySelector( `.psb-repeatable[data-key="${field.key}"]` );
					if ( wrap ) {
						section[ field.key ] = Array.from( wrap.querySelectorAll( '.psb-row-input' ) )
							.map( i => i.value )
							.filter( v => v.trim() !== '' );
					}
					break;
				}

				case 'repeatable_group': {
					const wrap = card.querySelector( `.psb-repeatable-group-wrap[data-key="${field.key}"]` );
					if ( wrap ) {
						const subDefs = field.group_fields || [];
						section[ field.key ] = Array.from( wrap.querySelectorAll( '.psb-group-item' ) )
							.map( gi => {
								const obj = {};
								subDefs.forEach( sf => {
									if ( sf.type === 'image' ) {
										const idInp  = gi.querySelector( `input[data-subkey="${sf.key}"]` );
										const urlInp = gi.querySelector( `input[data-subkey="${sf.key}_url"]` );
										obj[ sf.key ] = idInp ? idInp.value : '';
										obj[ sf.key + '_url' ] = urlInp ? urlInp.value : '';
									} else {
										const inp = gi.querySelector( `[data-subkey="${sf.key}"]` );
										obj[ sf.key ] = inp ? inp.value : '';
									}
								} );
								return obj;
							} );
					}
					break;
				}

				case 'table': {
					const wrap = card.querySelector( `.psb-table-wrap[data-key="${field.key}"]` );
					if ( wrap ) {
						const rows = [];
						wrap.querySelectorAll( 'tbody tr' ).forEach( tr => {
							const row = [];
							tr.querySelectorAll( '.psb-td' ).forEach( td => row.push( td.value ) );
							rows.push( row );
						} );
						section[ field.key ] = rows;
						const headers = [];
						wrap.querySelectorAll( 'thead .psb-th' ).forEach( th => headers.push( th.value ) );
						section[ field.key + '_headers' ] = headers;
					}
					break;
				}

			case 'flexible_blocks': {
				section[ field.key ] = collectFlexBlocksFromCard( card, section._id );
				break;
			}
		}
	} );
	}

	function collectAll() {
		saveAllEditors();
		listEl.querySelectorAll( '.psb-section-card' ).forEach( collectSectionData );
		// reorderFromDOM only when sections count matches cards count (safe).
		const cards = listEl.querySelectorAll( '.psb-section-card' );
		if ( cards.length === sections.length ) {
			reorderFromDOM();
		} else {
			serialize();
		}
	}

	// â”€â”€ Event Delegation â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	// Plain inputs / plain textareas.
	listEl.addEventListener( 'input', function ( e ) {
		if ( e.target.classList.contains( 'psb-rich-editor' ) ) return; // handled by TinyMCE
		const card = e.target.closest( '.psb-section-card' );
		if ( card ) collectSectionData( card );
		serialize();
	} );

	listEl.addEventListener( 'input', function ( e ) {
		if ( ! e.target.classList.contains( 'psb-icon-picker-search' ) ) return;
		const q = ( e.target.value || '' ).toLowerCase().trim();
		const panel = e.target.closest( '.psb-icon-picker-panel' );
		if ( ! panel ) return;
		panel.querySelectorAll( '.psb-icon-option' ).forEach( function ( btn ) {
			const name = ( btn.getAttribute( 'data-icon' ) || '' ).toLowerCase();
			const label = ( btn.textContent || '' ).toLowerCase();
			btn.hidden = q !== '' && name.indexOf( q ) === -1 && label.indexOf( q ) === -1;
		} );
	} );

	// Close icon panels when clicking outside.
	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '.psb-icon-picker' ) ) return;
		listEl.querySelectorAll( '.psb-icon-picker-panel' ).forEach( function ( p ) {
			p.setAttribute( 'hidden', '' );
		} );
	} );

	listEl.addEventListener( 'change', function ( e ) {
		if ( e.target.classList.contains( 'psb-rich-editor' ) ) return;
		const card = e.target.closest( '.psb-section-card' );
		if ( card ) collectSectionData( card );
		serialize();
	} );

	listEl.addEventListener( 'click', function ( e ) {
		const card = e.target.closest( '.psb-section-card' );

		// Icon picker: open/close panel
		const iconToggle = e.target.closest( '.psb-icon-picker-toggle' );
		if ( iconToggle ) {
			const picker = iconToggle.closest( '.psb-icon-picker' );
			const panel  = picker && picker.querySelector( '.psb-icon-picker-panel' );
			if ( panel ) {
				const open = panel.hasAttribute( 'hidden' );
				listEl.querySelectorAll( '.psb-icon-picker-panel' ).forEach( function ( p ) {
					p.setAttribute( 'hidden', '' );
				} );
				if ( open ) {
					panel.removeAttribute( 'hidden' );
					const search = panel.querySelector( '.psb-icon-picker-search' );
					if ( search ) {
						search.value = '';
						panel.querySelectorAll( '.psb-icon-option' ).forEach( function ( btn ) {
							btn.hidden = false;
						} );
						search.focus();
					}
					requestAnimationFrame( refreshLucideIcons );
				}
			}
			return;
		}

		// Icon picker: select an icon (including "No icon")
		const iconOpt = e.target.closest( '.psb-icon-option' );
		if ( iconOpt ) {
			const picker  = iconOpt.closest( '.psb-icon-picker' );
			const name    = iconOpt.getAttribute( 'data-icon' ) || '';
			const input   = picker && picker.querySelector( 'input[data-key]' );
			const preview = picker && picker.querySelector( '.psb-icon-picker-preview' );
			const label   = picker && picker.querySelector( '.psb-icon-picker-name' );
			const panel   = picker && picker.querySelector( '.psb-icon-picker-panel' );
			const noneLabel = i18n.noIcon || 'No icon';
			if ( input ) input.value = name;
			if ( label ) label.textContent = name || noneLabel;
			if ( preview ) {
				if ( name ) {
					preview.classList.remove( 'is-none' );
					preview.innerHTML = `<i data-lucide="${esc( name )}" aria-hidden="true"></i>`;
				} else {
					preview.classList.add( 'is-none' );
					preview.innerHTML = '<span class="psb-icon-none-mark" aria-hidden="true">âˆ…</span>';
				}
			}
			picker.querySelectorAll( '.psb-icon-option' ).forEach( function ( btn ) {
				const btnIcon = btn.getAttribute( 'data-icon' ) || '';
				btn.classList.toggle( 'is-active', btnIcon === name );
			} );
			if ( panel ) panel.setAttribute( 'hidden', '' );
			if ( card ) {
				collectSectionData( card );
				serialize();
			}
			refreshLucideIcons();
			return;
		}

		// Toggle collapse/expand
		const toggleBtn = e.target.closest( '.psb-toggle-section' );
		if ( toggleBtn ) {
			const id   = card.dataset.id;
			const body = card.querySelector( '.psb-section-body' );
			const wasOpen = expandedIds.has( id );

			if ( wasOpen ) {
				// Collapse: flush editors in this card, then hide.
				body.querySelectorAll( 'textarea.psb-rich-editor' ).forEach( function ( ta ) {
					if ( ! ta.id ) return;
					if ( typeof tinymce !== 'undefined' ) {
						const ed = tinymce.get( ta.id );
						if ( ed ) { try { ed.save(); } catch ( err ) { /* ignore */ } }
					}
				} );
				collectSectionData( card );
				serialize();
				expandedIds.delete( id );
				body.style.display = 'none';
				card.classList.add( 'is-collapsed' );
				toggleBtn.classList.add( 'is-collapsed' );
				toggleBtn.title = 'Expand section';
				const ic = toggleBtn.querySelector( '.psb-toggle-icon' );
				if ( ic ) {
					ic.classList.remove( 'dashicons-minus' );
					ic.classList.add( 'dashicons-plus-alt2' );
				}
			} else {
				// Expand: show body, then init any pending TinyMCE fields.
				expandedIds.add( id );
				body.style.display = '';
				card.classList.remove( 'is-collapsed' );
				toggleBtn.classList.remove( 'is-collapsed' );
				toggleBtn.title = 'Collapse section';
				const ic = toggleBtn.querySelector( '.psb-toggle-icon' );
				if ( ic ) {
					ic.classList.remove( 'dashicons-plus-alt2' );
					ic.classList.add( 'dashicons-minus' );
				}
				requestAnimationFrame( function () {
					initAllEditors();
					refreshLucideIcons();
				} );
			}
			return;
		}

		// Delete section
		if ( e.target.closest( '.psb-delete-section' ) ) {
			if ( ! window.confirm( i18n.confirmDelete ) ) return;
			// Destroy only this card's rich editors before removing the card.
			card.querySelectorAll( 'textarea.psb-rich-editor' ).forEach( ta => {
				if ( ta.id ) {
					if ( wpEditorReady() ) {
						try { wp.editor.remove( ta.id ); } catch ( e ) { /* ignore */ }
					} else if ( typeof tinymce !== 'undefined' ) {
						const ed = tinymce.get( ta.id );
						if ( ed ) { try { ed.remove(); } catch ( e ) { /* ignore */ } }
					}
					activeEditors.delete( ta.id );
				}
			} );
			sections = sections.filter( s => s._id !== card.dataset.id );
			expandedIds.delete( card.dataset.id );
			renderAll();
			return;
		}

		// Move up
		if ( e.target.closest( '.psb-move-up' ) ) {
			collectAll();
			const id  = card.dataset.id;
			const idx = sections.findIndex( s => s._id === id );
			if ( idx > 0 ) {
				[ sections[ idx - 1 ], sections[ idx ] ] = [ sections[ idx ], sections[ idx - 1 ] ];
				renderAll();
			}
			return;
		}

		// Move down
		if ( e.target.closest( '.psb-move-down' ) ) {
			collectAll();
			const id  = card.dataset.id;
			const idx = sections.findIndex( s => s._id === id );
			if ( idx < sections.length - 1 ) {
				[ sections[ idx ], sections[ idx + 1 ] ] = [ sections[ idx + 1 ], sections[ idx ] ];
				renderAll();
			}
			return;
		}

		// Select / change card image (wp.media)
		if ( e.target.closest( '.psb-select-image' ) ) {
			e.preventDefault();
			const wrap = e.target.closest( '.psb-image-field' );
			if ( ! wrap || typeof wp === 'undefined' || ! wp.media ) return;

			const frame = wp.media( {
				title:  i18n.selectImage || 'Select Image',
				button: { text: i18n.selectImage || 'Select Image' },
				library: { type: 'image' },
				multiple: false,
			} );

			frame.on( 'select', function () {
				const att = frame.state().get( 'selection' ).first().toJSON();
				const key    = wrap.dataset.subkey;
				const idInp  = wrap.querySelector( 'input[data-subkey="' + key + '"]' );
				const urlInp = wrap.querySelector( 'input[data-subkey="' + key + '_url"]' );
				const preview = wrap.querySelector( '.psb-image-preview' );
				const img     = preview ? preview.querySelector( 'img' ) : null;
				const url     = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;

				if ( idInp )  idInp.value  = String( att.id );
				if ( urlInp ) urlInp.value = url;
				if ( img )    img.src = url;
				if ( preview ) preview.style.display = '';

				const selectBtn = wrap.querySelector( '.psb-select-image' );
				const removeBtn = wrap.querySelector( '.psb-remove-image' );
				if ( selectBtn ) selectBtn.textContent = i18n.changeImage || 'Change Image';
				if ( removeBtn ) removeBtn.style.display = '';

				if ( card ) {
					collectSectionData( card );
					serialize();
				}
			} );

			frame.open();
			return;
		}

		// Remove card image
		if ( e.target.closest( '.psb-remove-image' ) ) {
			e.preventDefault();
			const wrap = e.target.closest( '.psb-image-field' );
			if ( ! wrap ) return;

			wrap.querySelectorAll( 'input[data-subkey]' ).forEach( inp => { inp.value = ''; } );
			const preview = wrap.querySelector( '.psb-image-preview' );
			const img     = preview ? preview.querySelector( 'img' ) : null;
			if ( img ) img.removeAttribute( 'src' );
			if ( preview ) preview.style.display = 'none';

			const selectBtn = wrap.querySelector( '.psb-select-image' );
			const removeBtn = wrap.querySelector( '.psb-remove-image' );
			if ( selectBtn ) selectBtn.textContent = i18n.selectImage || 'Select Image';
			if ( removeBtn ) removeBtn.style.display = 'none';

			if ( card ) {
				collectSectionData( card );
				serialize();
			}
			return;
		}

		// Add repeatable text row
		if ( e.target.closest( '.psb-add-row' ) ) {
			const btn         = e.target.closest( '.psb-add-row' );
			const wrap        = btn.previousElementSibling;
			if ( ! wrap ) return;
			const placeholder = btn.dataset.placeholder || '';
			const idx         = wrap.children.length;
			const el          = document.createElement( 'div' );
			el.className      = 'psb-row';
			el.dataset.idx    = idx;
			el.innerHTML      = `<input type="text" value="" placeholder="${esc( placeholder )}" class="psb-row-input">
			                     <button type="button" class="psb-remove-row" title="${i18n.removeRow}">${icon( 'no-alt' )}</button>`;
			wrap.appendChild( el );
			el.querySelector( 'input' ).focus();
			// For flex blocks, flush blocks; otherwise flush section fields.
			if ( card && card.dataset.type === 'content_block' ) {
				const section = getSection( card.dataset.id );
				if ( section ) section.blocks = collectFlexBlocksFromCard( card, section._id );
			} else if ( card ) {
				collectSectionData( card );
			}
			serialize();
			return;
		}

		// Remove repeatable text row (not inside a table)
		if ( e.target.closest( '.psb-remove-row' ) && ! e.target.closest( '.psb-table-wrap' ) ) {
			const row = e.target.closest( '.psb-row' );
			if ( row ) row.remove();
			if ( card && card.dataset.type === 'content_block' ) {
				const section = getSection( card.dataset.id );
				if ( section ) section.blocks = collectFlexBlocksFromCard( card, section._id );
			} else if ( card ) {
				collectSectionData( card );
			}
			serialize();
			return;
		}

		// Add repeatable group
		if ( e.target.closest( '.psb-add-group' ) ) {
			const groupWrap = e.target.closest( '.psb-repeatable-group-wrap' );
			if ( ! groupWrap ) return;
			const key      = groupWrap.dataset.key;
			const typeDef  = types[ card.dataset.type ] || { fields: [] };
			const fieldDef = ( typeDef.fields || [] ).find( f => f.key === key );
			if ( ! fieldDef ) return;
			const idx    = groupWrap.querySelectorAll( '.psb-group-item' ).length;
			const el     = document.createElement( 'div' );
			el.innerHTML = renderRepeatableGroup( fieldDef, {}, idx );
			groupWrap.querySelector( '.psb-group-rows' ).appendChild( el.firstElementChild );
			collectSectionData( card );
			serialize();
			return;
		}

		// Remove repeatable group
		if ( e.target.closest( '.psb-remove-group' ) ) {
			const item = e.target.closest( '.psb-group-item' );
			if ( item ) item.remove();
			collectSectionData( card );
			serialize();
			return;
		}

		// ── Flexible block events ─────────────────────────────────────────────

		// Add a new flex block when a type button is clicked
		if ( e.target.closest( '.psb-flex-add-type' ) ) {
			const btn      = e.target.closest( '.psb-flex-add-type' );
			const btype    = btn.dataset.btype;
			const flexWrap = btn.closest( '.psb-flex-blocks-wrap' );
			if ( ! flexWrap || ! card ) return;

			const section = getSection( card.dataset.id );
			if ( ! section ) return;

			if ( card ) collectSectionData( card );     // flush current state first

			if ( ! Array.isArray( section.blocks ) ) section.blocks = [];

			const newBlock  = { _bid: flexUid(), btype: btype };
			const bTypeDef  = FLEX_BLOCK_TYPES[ btype ] || {};
			( bTypeDef.fields || [] ).forEach( function ( f ) {
				if ( f.default !== undefined ) newBlock[ f.key ] = f.default;
			} );
			section.blocks.push( newBlock );
			flexExpandedIds.add( section._id + '__' + newBlock._bid );

			rerenderSectionCard( section );
			serialize();
			return;
		}

		// Toggle flex block collapse / expand
		if ( e.target.closest( '.psb-flex-toggle' ) ) {
			const blockEl     = e.target.closest( '.psb-flex-block' );
			if ( ! blockEl ) return;
			const flexWrap    = blockEl.closest( '.psb-flex-blocks-wrap' );
			const sectionId   = flexWrap ? flexWrap.dataset.sectionPrefix : '';
			const bid         = blockEl.dataset.bid;
			const compositeId = sectionId + '__' + bid;
			const body        = blockEl.querySelector( '.psb-flex-block-body' );
			const btn2        = blockEl.querySelector( '.psb-flex-toggle' );
			const ic          = btn2 && btn2.querySelector( '.psb-toggle-icon' );

			if ( flexExpandedIds.has( compositeId ) ) {
				flexExpandedIds.delete( compositeId );
				if ( body ) body.style.display = 'none';
				blockEl.classList.add( 'is-collapsed' );
				if ( btn2 ) { btn2.classList.add( 'is-collapsed' ); btn2.title = 'Expand'; }
				if ( ic ) { ic.classList.remove( 'dashicons-minus' ); ic.classList.add( 'dashicons-plus-alt2' ); }
			} else {
				flexExpandedIds.add( compositeId );
				if ( body ) body.style.display = '';
				blockEl.classList.remove( 'is-collapsed' );
				if ( btn2 ) { btn2.classList.remove( 'is-collapsed' ); btn2.title = 'Collapse'; }
				if ( ic ) { ic.classList.remove( 'dashicons-plus-alt2' ); ic.classList.add( 'dashicons-minus' ); }
				requestAnimationFrame( function () {
					initAllEditors();
					refreshLucideIcons();
				} );
			}
			return;
		}

		// Delete a flex block
		if ( e.target.closest( '.psb-flex-delete' ) ) {
			if ( ! window.confirm( 'Remove this block?' ) ) return;
			const blockEl = e.target.closest( '.psb-flex-block' );
			if ( ! blockEl || ! card ) return;
			const bid     = blockEl.dataset.bid;

			blockEl.querySelectorAll( 'textarea.psb-rich-editor' ).forEach( function ( ta ) {
				if ( ! ta.id ) return;
				if ( wpEditorReady() ) { try { wp.editor.remove( ta.id ); } catch ( err ) { /* ignore */ } }
				else if ( typeof tinymce !== 'undefined' ) {
					const ed = tinymce.get( ta.id );
					if ( ed ) { try { ed.remove(); } catch ( err ) { /* ignore */ } }
				}
				activeEditors.delete( ta.id );
			} );

			const section = getSection( card.dataset.id );
			if ( section && Array.isArray( section.blocks ) ) {
				section.blocks = section.blocks.filter( function ( b ) { return b._bid !== bid; } );
			}
			blockEl.remove();

			const flexList2 = card.querySelector( '.psb-flex-blocks-list' );
			if ( flexList2 && ! flexList2.querySelector( '.psb-flex-block' ) ) {
				flexList2.innerHTML = '<p class="psb-flex-empty">No blocks yet — add one below.</p>';
			}
			serialize();
			return;
		}

		// Flex image — select
		if ( e.target.closest( '.psb-select-flex-image' ) ) {
			e.preventDefault();
			const imgWrap = e.target.closest( '.psb-flex-image-field' );
			if ( ! imgWrap || typeof wp === 'undefined' || ! wp.media ) return;
			const fkey  = imgWrap.dataset.fkey;
			const frame = wp.media( {
				title:   i18n.selectImage || 'Select Image',
				button:  { text: i18n.selectImage || 'Select Image' },
				library: { type: 'image' },
				multiple: false,
			} );
		frame.on( 'select', function () {
			const att    = frame.state().get( 'selection' ).first().toJSON();
			// Store full-size URL so the frontend renders at full quality.
			const fullUrl    = ( att.sizes && att.sizes.full   ) ? att.sizes.full.url   : att.url;
			// Use large (or full as fallback) for the admin preview thumbnail.
			const previewUrl = ( att.sizes && att.sizes.large  ) ? att.sizes.large.url
			                 : ( att.sizes && att.sizes.full   ) ? att.sizes.full.url
			                 : att.url;
			const idInp  = imgWrap.querySelector( `input[data-fkey="${fkey}"]` );
			const urlInp = imgWrap.querySelector( `input[data-fkey="${fkey}_url"]` );
			const prev   = imgWrap.querySelector( '.psb-image-preview' );
			if ( idInp )  idInp.value  = String( att.id );
			if ( urlInp ) urlInp.value = fullUrl;
			if ( prev ) {
				prev.style.display = '';
				let img = prev.querySelector( 'img' );
				if ( ! img ) { img = document.createElement( 'img' ); prev.appendChild( img ); }
				img.src = previewUrl;
			}
				const selBtn = imgWrap.querySelector( '.psb-select-flex-image' );
				const remBtn = imgWrap.querySelector( '.psb-remove-flex-image' );
				if ( selBtn ) selBtn.textContent = i18n.changeImage || 'Change Image';
				if ( remBtn ) remBtn.style.display = '';
				if ( card ) {
					const section = getSection( card.dataset.id );
					if ( section ) section.blocks = collectFlexBlocksFromCard( card, section._id );
					serialize();
				}
			} );
			frame.open();
			return;
		}

		// Flex image — remove
		if ( e.target.closest( '.psb-remove-flex-image' ) ) {
			e.preventDefault();
			const imgWrap = e.target.closest( '.psb-flex-image-field' );
			if ( ! imgWrap ) return;
			imgWrap.querySelectorAll( 'input[data-fkey]' ).forEach( inp => { inp.value = ''; } );
			const prev = imgWrap.querySelector( '.psb-image-preview' );
			if ( prev ) prev.style.display = 'none';
			const selBtn = imgWrap.querySelector( '.psb-select-flex-image' );
			const remBtn = imgWrap.querySelector( '.psb-remove-flex-image' );
			if ( selBtn ) selBtn.textContent = i18n.selectImage || 'Select Image';
			if ( remBtn ) remBtn.style.display = 'none';
			if ( card ) {
				const section = getSection( card.dataset.id );
				if ( section ) section.blocks = collectFlexBlocksFromCard( card, section._id );
				serialize();
			}
			return;
		}

		// Add table row
		if ( e.target.closest( '.psb-add-table-row' ) ) {
			const tWrap    = e.target.closest( '.psb-table-wrap' );
			if ( ! tWrap ) return;
			const tbody    = tWrap.querySelector( 'tbody' );
			const colCount = tWrap.querySelectorAll( 'thead th' ).length - 1; // minus actions col
			const ri       = tbody.rows.length;
			const cells    = Array.from( { length: colCount } ).map( ( _, ci ) =>
				`<td><input type="text" class="psb-td" data-row="${ri}" data-col="${ci}" value=""></td>`
			).join( '' );
			const tr       = document.createElement( 'tr' );
			tr.dataset.row = ri;
			tr.innerHTML   = cells + `<td><button type="button" class="psb-remove-row" title="${i18n.removeRow}">${icon( 'no-alt' )}</button></td>`;
			tbody.appendChild( tr );
			collectSectionData( card );
			serialize();
			return;
		}

		// Remove table row
		if ( e.target.closest( '.psb-remove-row' ) && e.target.closest( '.psb-table-wrap' ) ) {
			const tr = e.target.closest( 'tr' );
			if ( tr ) tr.remove();
			collectSectionData( card );
			serialize();
			return;
		}
	} );

	// â”€â”€ "Add Section" Modal â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	addBtn.addEventListener( 'click', function () { openModal(); } );

	function openModal() {
		typeGrid.innerHTML = Object.entries( types ).map( ( [ key, t ] ) => `
			<div class="psb-type-card" data-type="${esc( key )}" tabindex="0" role="button" aria-label="${esc( t.label )}">
				<span class="dashicons ${esc( t.icon || 'dashicons-editor-code' )}"></span>
				<strong>${esc( t.label )}</strong>
				<p>${esc( t.description || '' )}</p>
			</div>
		` ).join( '' );

		modal.style.display  = 'flex';
		document.body.style.overflow = 'hidden';
	}

	function closeModal() {
		modal.style.display  = 'none';
		document.body.style.overflow = '';
	}

	modal.addEventListener( 'click', function ( e ) {
		if ( e.target.matches( '.psb-modal-backdrop' ) || e.target.closest( '.psb-modal-close' ) ) {
			closeModal();
			return;
		}
		const typeCard = e.target.closest( '.psb-type-card' );
		if ( typeCard ) {
			addSection( typeCard.dataset.type );
			closeModal();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && modal.style.display !== 'none' ) closeModal();
	} );

	// â”€â”€ Add a New Section â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

	function addSection( type ) {
		collectAll();
		const typeDef = types[ type ] || {};
		const section = { _id: uid(), type };
		// Apply field defaults (e.g. icon).
		( typeDef.fields || [] ).forEach( function ( field ) {
			if ( field.default !== undefined && section[ field.key ] === undefined ) {
				section[ field.key ] = field.default;
			}
		} );
		sections.push( section );
		// Newly added sections open so the admin can fill them in immediately.
		expandedIds.add( section._id );
		renderAll();

		// Scroll the new card into view after TinyMCE init (next frame).
		requestAnimationFrame( function () {
			const lastCard = listEl.lastElementChild;
			if ( lastCard && lastCard.classList.contains( 'psb-section-card' ) ) {
				lastCard.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		} );
	}

	// â”€â”€ Flush before WP form submit â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
	// IMPORTANT: Do NOT call reorderFromDOM here.
	// reorderFromDOM rebuilds sections[] from DOM IDs â€” if any ID lookup fails
	// (e.g. old saved data without _id) it silently drops sections.
	// Instead: sync TinyMCE â†’ textareas, update existing section objects in-place,
	// then write the current sections[] directly to the hidden input.

	function flushAndSerialize() {
		// 1. Sync all active TinyMCE editors to their hidden textareas.
		if ( typeof tinymce !== 'undefined' ) {
			try {
				( tinymce.get() || [] ).forEach( function ( ed ) {
					try { if ( ed && ! ed.isHidden() ) ed.save(); } catch ( e ) { /* ignore */ }
				} );
			} catch ( e ) { /* ignore */ }
		}

		// 2. Walk each card and pull current field values into the section object.
		//    We mutate the existing objects in sections[] â€” no array rebuild.
		listEl.querySelectorAll( '.psb-section-card' ).forEach( function ( card ) {
			collectSectionData( card );
		} );

		// 3. Write to hidden input directly â€” never call reorderFromDOM here.
		hiddenInput.value = JSON.stringify( sections );
	}

	// Capture-phase click on the two WP save buttons (fires before form submit).
	[ 'publish', 'save-post' ].forEach( function ( btnId ) {
		const btn = document.getElementById( btnId );
		if ( btn ) btn.addEventListener( 'click', flushAndSerialize, true );
	} );

	// Form submit â€” covers any other save trigger.
	const wpForm = document.getElementById( 'post' );
	if ( wpForm ) {
		wpForm.addEventListener( 'submit', flushAndSerialize, true );
	}

	// â”€â”€ Boot â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
	renderAll();

} )();


