/**
 * Peptide Dosage Calculator
 *
 * Self-contained, scoped to a container element identified by a uid.
 * Multiple instances on one page work independently.
 *
 * Usage (called from inline script in the template part):
 *   document.addEventListener('DOMContentLoaded', function() {
 *     initPeptideCalculator('abc123');
 *   });
 */
function initPeptideCalculator( uid ) {
	var root = document.querySelector( '[data-calc-uid="' + uid + '"]' );
	if ( ! root ) return;

	function q( selector )    { return root.querySelector( selector ); }
	function qa( selector )   { return root.querySelectorAll( selector ); }
	function val( selector )  { var el = q( selector ); return el ? parseFloat( el.value ) || 0 : 0; }
	function sval( selector ) { var el = q( selector ); return el ? el.value : ''; }
	function setText( sel, txt ) { var el = q( sel ); if ( el ) el.textContent = txt; }
	function setCss( sel, prop, v ) { var el = q( sel ); if ( el ) el.style[prop] = v; }
	function setAttr( sel, attr, v ) { var el = q( sel ); if ( el ) el.setAttribute( attr, v ); }

	var selectedSyringe   = 50;
	var mcgPerUnitGlobal  = 0;

	var syringeDescriptions = {
		30:  '30-unit (0.3 mL): ½-unit marks. Ideal for small doses up to 30 units.',
		50:  '50-unit (0.5 mL): 1-unit marks. A good middle ground for draws of roughly 15–45 units.',
		100: '100-unit (1.0 mL): 2-unit marks. Designed for larger doses.'
	};

	/* ── SVG constants ── */
	var SVG_X0 = 90;
	var SVG_W  = 560;
	var SVG_BY = 38;
	var SVG_BH = 44;

	function unitToX( u, maxUnits ) {
		return SVG_X0 + ( u / maxUnits ) * SVG_W;
	}

	function updateSyringeTicks( maxUnits ) {
		var ns          = 'http://www.w3.org/2000/svg';
		var scaleTicks  = q( '.pd-calc-scale-ticks' );
		var barrelTicks = q( '.pd-calc-barrel-ticks' );
		if ( ! scaleTicks || ! barrelTicks ) return;
		scaleTicks.innerHTML  = '';
		barrelTicks.innerHTML = '';

		var step = 5;
		for ( var i = 0; i <= maxUnits; i += step ) {
			var x       = unitToX( i, maxUnits );
			var isMajor = ( i % 10 === 0 );

			var bt = document.createElementNS( ns, 'line' );
			bt.setAttribute( 'x1', x ); bt.setAttribute( 'x2', x );
			bt.setAttribute( 'y1', SVG_BY + SVG_BH - ( isMajor ? 16 : 9 ) );
			bt.setAttribute( 'y2', SVG_BY + SVG_BH );
			bt.setAttribute( 'stroke', isMajor ? 'rgba(100,116,139,0.5)' : 'rgba(148,163,184,0.4)' );
			bt.setAttribute( 'stroke-width', isMajor ? '1.5' : '1' );
			barrelTicks.appendChild( bt );

			var st = document.createElementNS( ns, 'line' );
			st.setAttribute( 'x1', x ); st.setAttribute( 'x2', x );
			st.setAttribute( 'y1', SVG_BY + SVG_BH + 2 );
			st.setAttribute( 'y2', SVG_BY + SVG_BH + ( isMajor ? 9 : 5 ) );
			st.setAttribute( 'stroke', '#CBD5E1' );
			st.setAttribute( 'stroke-width', isMajor ? '1.5' : '1' );
			scaleTicks.appendChild( st );

			var lbl = document.createElementNS( ns, 'text' );
			lbl.setAttribute( 'x', x ); lbl.setAttribute( 'y', SVG_BY + SVG_BH + 20 );
			lbl.setAttribute( 'text-anchor', 'middle' );
			lbl.setAttribute( 'font-family', 'JetBrains Mono, monospace' );
			lbl.setAttribute( 'font-size', '9' );
			lbl.setAttribute( 'font-weight', '600' );
			lbl.setAttribute( 'fill', '#94A3B8' );
			lbl.textContent = i;
			scaleTicks.appendChild( lbl );
		}
	}

	function svgIconCheck() {
		return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
	}
	function svgIconWarn() {
		return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
	}
	function svgIconTriangle() {
		return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
	}

	function updateSyringeVisual( drawUnits, maxUnits ) {
		var pct    = Math.max( 0, Math.min( drawUnits / maxUnits, 1 ) );
		var fillW  = pct * SVG_W;
		var arrowX = SVG_X0 + fillW;

		var liquid = q( '.pd-calc-liquid-fill' );
		var edge   = q( '.pd-calc-fill-edge' );
		var rod    = q( '.pd-calc-plunger-rod' );
		var arrow  = q( '.pd-calc-arrow' );
		var label  = q( '.pd-calc-arrow-label' );

		if ( liquid ) liquid.setAttribute( 'width', fillW );
		if ( edge   ) { edge.setAttribute( 'x1', arrowX ); edge.setAttribute( 'x2', arrowX ); edge.setAttribute( 'y1', SVG_BY ); edge.setAttribute( 'y2', SVG_BY + SVG_BH ); }
		if ( rod    ) { rod.setAttribute( 'x', arrowX ); rod.setAttribute( 'width', Math.max( 0, SVG_W - fillW ) ); }
		if ( arrow  ) arrow.setAttribute( 'transform', 'translate(' + arrowX + ', 0)' );
		if ( label  ) label.textContent = drawUnits.toFixed( 2 );

		var markStep = maxUnits === 30 ? 0.5 : maxUnits === 50 ? 1 : 2;
		var resultMsg    = q( '.pd-calc-result-msg' );
		var resultText   = q( '.pd-calc-result-text' );
		var nearestBox   = q( '.pd-calc-nearest-box' );
		var nearestText  = q( '.pd-calc-nearest-text' );
		var betterWrap   = q( '.pd-calc-better-fit-wrap' );
		var betterBtn    = q( '.pd-calc-better-fit-btn' );
		var betterText   = q( '.pd-calc-better-fit-text' );

		if ( drawUnits > maxUnits ) {
			if ( resultMsg  ) { resultMsg.className = 'pd-calc-result-msg err'; resultMsg.innerHTML = svgIconWarn() + '<span class="pd-calc-result-text">Exceeds syringe capacity (' + maxUnits + ' units). Use a larger syringe.</span>'; }
			if ( nearestBox ) nearestBox.style.display = 'none';
			return;
		}

		var onMark = Math.abs( drawUnits % markStep ) < 0.001 || Math.abs( drawUnits % markStep - markStep ) < 0.001;

		if ( onMark ) {
			if ( resultMsg ) { resultMsg.className = 'pd-calc-result-msg ok'; resultMsg.innerHTML = svgIconCheck() + '<span class="pd-calc-result-text">Lands exactly on the ' + drawUnits.toFixed( markStep < 1 ? 1 : 0 ) + '-unit mark.</span>'; }
			if ( nearestBox ) nearestBox.style.display = 'none';
		} else {
			if ( resultMsg ) { resultMsg.className = 'pd-calc-result-msg err'; resultMsg.innerHTML = svgIconWarn() + '<span class="pd-calc-result-text">Falls between marks on this syringe.</span>'; }
			if ( nearestBox ) nearestBox.style.display = 'block';

			var nearestMark = Math.round( drawUnits / markStep ) * markStep;
			var nearestMcg  = Math.round( nearestMark * mcgPerUnitGlobal );
			var pctDiff     = ( ( nearestMark - drawUnits ) / drawUnits * 100 ).toFixed( 0 );
			var sign        = pctDiff >= 0 ? '+' : '';
			if ( nearestText ) nearestText.textContent = 'Nearest mark: ' + nearestMark + ' units = ' + nearestMcg + ' mcg (' + sign + pctDiff + '% vs target).';

			var allSizes   = [30, 50, 100];
			var betterSz   = null;
			for ( var si = 0; si < allSizes.length; si++ ) {
				var sz  = allSizes[si];
				if ( sz === maxUnits ) continue;
				var ms  = sz === 30 ? 0.5 : sz === 50 ? 1 : 2;
				var rem = drawUnits % ms;
				if ( drawUnits <= sz && ( rem < 0.001 || Math.abs( rem - ms ) < 0.001 ) ) {
					betterSz = sz; break;
				}
			}
			if ( betterSz && betterWrap && betterBtn ) {
				betterWrap.style.display = 'block';
				var ms2 = betterSz === 30 ? '½' : betterSz === 50 ? '1' : '2';
				if ( betterText ) betterText.textContent = 'Better fit: ' + betterSz + '-unit syringe (' + ms2 + '-unit marks)';
				betterBtn.onclick = function() {
					selectedSyringe = betterSz;
					qa( '.pd-calc-syringe-btn' ).forEach( function( b ) { b.classList.remove( 'active' ); } );
					var matchBtn = q( '.pd-calc-syringe-btn[data-size="' + betterSz + '"]' );
					if ( matchBtn ) matchBtn.classList.add( 'active' );
					var descEl = q( '.pd-calc-syringe-desc' );
					if ( descEl ) descEl.textContent = syringeDescriptions[betterSz];
					calculate();
				};
			} else if ( betterWrap ) {
				betterWrap.style.display = 'none';
			}
		}
	}

	function calculate() {
		var peptideMg     = val( '[data-field="peptide_mg"]' );
		var waterMl       = val( '[data-field="water_ml"]' );
		var rawTargetDose = val( '[data-field="target_dose"]' );
		var doseUnit      = sval( '[data-field="dose_unit"]' );
		var targetDoseMcg = doseUnit === 'mg' ? rawTargetDose * 1000 : rawTargetDose;

		if ( waterMl <= 0 || peptideMg <= 0 || targetDoseMcg <= 0 ) {
			setText( '.pd-calc-disp-conc',         '0 mg/mL' );
			setText( '.pd-calc-disp-per1',         '0 mcg' );
			setText( '.pd-calc-disp-per10',        '0 mcg' );
			setText( '.pd-calc-disp-draw-units',   '0' );
			setText( '.pd-calc-disp-volume',       '0' );
			setText( '.pd-calc-disp-doses-per',    '0' );
			var vlEl = q( '.pd-calc-disp-vial-lasts' );
			if ( vlEl ) { vlEl.textContent = '—'; vlEl.style.color = 'var(--calc-muted)'; }
			return;
		}

		var concMgMl     = peptideMg / waterMl;
		var totalMcg     = peptideMg * 1000;
		var mcgPerMl     = totalMcg / waterMl;
		var mcgPerUnit   = mcgPerMl / 100;
		mcgPerUnitGlobal = mcgPerUnit;

		var drawUnits    = targetDoseMcg / mcgPerUnit;
		var drawVolMl    = drawUnits * 0.01;
		var dosesPerVial = totalMcg / targetDoseMcg;
		var validDoses   = isFinite( dosesPerVial ) ? Math.floor( dosesPerVial ) : 0;

		setText( '.pd-calc-disp-conc',  ( concMgMl % 1 === 0 ? concMgMl.toFixed( 0 ) : concMgMl.toFixed( 2 ) ) + ' mg/mL' );
		setText( '.pd-calc-disp-per1',  Math.round( mcgPerUnit ) + ' mcg' );
		setText( '.pd-calc-disp-per10', Math.round( mcgPerUnit * 10 ) + ' mcg' );
		setText( '.pd-calc-disp-draw-units', Number.isInteger( drawUnits ) ? drawUnits : drawUnits.toFixed( 2 ) );
		setText( '.pd-calc-disp-volume',     drawVolMl.toFixed( 2 ) );
		setText( '.pd-calc-disp-doses-per',  validDoses );

		// Vial lasts.
		var freqEl = q( '[data-field="injection_freq"]' );
		var freqPerWeek = freqEl ? parseFloat( freqEl.value ) || 0 : 0;
		var vlEl2 = q( '.pd-calc-disp-vial-lasts' );
		if ( vlEl2 ) {
			if ( freqPerWeek > 0 && validDoses > 0 ) {
				var totalWeeks = validDoses / freqPerWeek;
				var totalDays  = totalWeeks * 7;
				var formatted;
				if ( totalDays < 7 ) {
					formatted = '≈ ' + ( totalDays % 1 === 0 ? totalDays.toFixed( 0 ) : totalDays.toFixed( 1 ) ) + ' days';
				} else if ( totalWeeks < 12 ) {
					formatted = '≈ ' + ( totalWeeks % 1 === 0 ? totalWeeks.toFixed( 0 ) : totalWeeks.toFixed( 1 ) ) + ' wks';
				} else {
					var mos = totalDays / 30.4375;
					formatted = '≈ ' + ( mos % 1 === 0 ? mos.toFixed( 0 ) : mos.toFixed( 1 ) ) + ' mos';
				}
				vlEl2.textContent = formatted;
				vlEl2.style.color = 'var(--calc-text)';
			} else {
				vlEl2.textContent = '—';
				vlEl2.style.color = 'var(--calc-muted)';
			}
		}

		updateSyringeTicks( selectedSyringe );
		updateSyringeVisual( drawUnits, selectedSyringe );
	}

	/* ── Event bindings ── */
	qa( '[data-field="peptide_mg"], [data-field="water_ml"], [data-field="target_dose"], [data-field="dose_unit"], [data-field="injection_freq"]' ).forEach( function( el ) {
		el.addEventListener( 'input',  calculate );
		el.addEventListener( 'change', calculate );
	} );

	qa( '.pd-calc-water-chip' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var inp = q( '[data-field="water_ml"]' );
			if ( inp ) { inp.value = btn.dataset.val; calculate(); }
			qa( '.pd-calc-water-chip' ).forEach( function( b ) { b.classList.remove( 'active' ); } );
			btn.classList.add( 'active' );
		} );
	} );

	qa( '.pd-calc-dose-chip' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var inp  = q( '[data-field="target_dose"]' );
			var unit = q( '[data-field="dose_unit"]' );
			if ( inp  ) inp.value  = btn.dataset.val;
			if ( unit ) unit.value = btn.dataset.unit;
			calculate();
			qa( '.pd-calc-dose-chip' ).forEach( function( b ) { b.classList.remove( 'active' ); } );
			btn.classList.add( 'active' );
		} );
	} );

	qa( '.pd-calc-syringe-btn' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			selectedSyringe = parseInt( btn.dataset.size );
			qa( '.pd-calc-syringe-btn' ).forEach( function( b ) { b.classList.remove( 'active' ); } );
			btn.classList.add( 'active' );
			var descEl = q( '.pd-calc-syringe-desc' );
			if ( descEl ) descEl.textContent = syringeDescriptions[selectedSyringe];
			calculate();
		} );
	} );

	// Sync chip active state to match current input values.
	function syncChipActive() {
		var waterVal = q( '[data-field="water_ml"]' )    ? q( '[data-field="water_ml"]' ).value    : '';
		var doseVal  = q( '[data-field="target_dose"]' ) ? q( '[data-field="target_dose"]' ).value  : '';
		var doseUnit = q( '[data-field="dose_unit"]' )   ? q( '[data-field="dose_unit"]' ).value    : 'mcg';
		qa( '.pd-calc-water-chip' ).forEach( function( b ) {
			b.classList.toggle( 'active', b.dataset.val === waterVal );
		} );
		qa( '.pd-calc-dose-chip' ).forEach( function( b ) {
			b.classList.toggle( 'active', b.dataset.val === doseVal && b.dataset.unit === doseUnit );
		} );
	}

	// First run.
	calculate();
	syncChipActive();
}
