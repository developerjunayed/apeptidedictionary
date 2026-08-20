/**
 * Front-end: split floated editor images into before / media / after blocks.
 * Preserves alignleft|right|center on the wrapper for desktop CSS.
 */
(function () {
	function detectAlign(img) {
		if (img.classList.contains('alignleft') || img.getAttribute('align') === 'left') return 'left';
		if (img.classList.contains('alignright') || img.getAttribute('align') === 'right') return 'right';
		if (img.classList.contains('aligncenter') || img.getAttribute('align') === 'center') return 'center';
		return 'none';
	}

	function prepareImg(img) {
		var align = detectAlign(img);
		img.classList.add('pd-rich-media-img');
		img.classList.remove('alignleft', 'alignright', 'alignnone', 'aligncenter');
		img.removeAttribute('align');
		img.removeAttribute('width');
		img.removeAttribute('height');
		if (img.style) {
			img.style.float = '';
			img.style.width = '';
		}
		return align;
	}

	function wrapMedia(img) {
		if (!img || img.closest('.pd-rich-media')) return;

		var media = img;
		var parent = img.parentNode;
		if (parent && parent.nodeName === 'A') {
			media = parent;
			parent = media.parentNode;
		}
		if (!parent) return;

		var align = prepareImg(img);
		var block = parent;
		var tag = block.nodeName;

		function makeWrap() {
			var el = document.createElement('div');
			el.className = 'pd-rich-media pd-rich-media--' + align;
			return el;
		}

		if (tag !== 'P' && tag !== 'DIV') {
			var wrap = makeWrap();
			parent.insertBefore(wrap, media);
			wrap.appendChild(media);
			return;
		}

		if (block.childNodes.length === 1) {
			var only = makeWrap();
			block.parentNode.insertBefore(only, block);
			only.appendChild(media);
			block.parentNode.removeChild(block);
			return;
		}

		var before = [];
		var after = [];
		var seen = false;
		Array.prototype.slice.call(block.childNodes).forEach(function (child) {
			if (child === media || (child.contains && child.contains(media))) {
				seen = true;
				return;
			}
			(seen ? after : before).push(child);
		});

		var grand = block.parentNode;
		function makeBlock(nodes) {
			if (!nodes.length) return null;
			var el = document.createElement(tag === 'DIV' ? 'div' : 'p');
			nodes.forEach(function (n) { el.appendChild(n); });
			if (!el.textContent.trim() && !el.querySelector('img,br,a,strong,em,ul,ol,li')) return null;
			return el;
		}

		var b = makeBlock(before);
		if (b) grand.insertBefore(b, block);

		var figure = makeWrap();
		grand.insertBefore(figure, block);
		figure.appendChild(media);

		var a = makeBlock(after);
		if (a) grand.insertBefore(a, block);

		grand.removeChild(block);
	}

	function fixContainer(container) {
		Array.prototype.slice.call(container.querySelectorAll('img')).forEach(wrapMedia);
	}

	function run() {
		document.querySelectorAll('.pd-article-text').forEach(fixContainer);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', run);
	} else {
		run();
	}
})();
