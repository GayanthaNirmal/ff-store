/**
 * FF Store section blocks for the block editor (no build step).
 *
 * Each section shows a live preview rendered by the theme (the same HTML as
 * the site) and its texts, links and photos in the sidebar panel.
 */
(function (wp, cfg) {
	'use strict';

	if (!wp || !cfg || !wp.blocks || !wp.apiFetch) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var be = wp.blockEditor;
	var c = wp.components;
	var __ = wp.i18n.__;

	var iconOptions = (cfg.icons || []).map(function (name) { return { label: name, value: name }; });

	/** Image picker: thumbnail, choose from the media library, back to original. */
	function ImageControl(props) {
		var f = props.field;
		return el('div', { className: 'components-base-control ffs-image-control', style: { marginBottom: '16px' } },
			el('p', { style: { margin: '0 0 6px', fontSize: '11px', fontWeight: 500, textTransform: 'uppercase' } }, f.label),
			props.value ? el('img', { src: props.value, alt: '', style: { display: 'block', width: '100%', maxHeight: '140px', objectFit: 'cover', borderRadius: '4px', marginBottom: '8px' } }) : null,
			el(be.MediaUploadCheck, null,
				el(be.MediaUpload, {
					allowedTypes: ['image'],
					onSelect: function (media) { props.onChange(media && media.url ? media.url : ''); },
					render: function (o) {
						return el(c.Button, { variant: 'secondary', onClick: o.open }, __('Choose photo', 'ffstore'));
					}
				})
			),
			f.default && props.value !== f.default ? el(c.Button, { variant: 'link', style: { marginLeft: '10px' }, onClick: function () { props.onChange(f.default); } }, __('Use original', 'ffstore')) : null
		);
	}

	/** One field control. */
	function fieldControl(key, f, value, onChange) {
		var common = { key: key, label: f.label, help: f.help || undefined, __nextHasNoMarginBottom: true };
		var wrap = function (node) { return el('div', { key: key, style: { marginBottom: '16px' } }, node); };

		switch (f.type) {
			case 'textarea':
				return wrap(el(c.TextareaControl, Object.assign({}, common, { value: value == null ? '' : String(value), rows: 3, onChange: onChange })));
			case 'number':
				return wrap(el(c.TextControl, Object.assign({}, common, { type: 'number', value: value == null ? '' : String(value), onChange: function (v) { onChange(v === '' ? 0 : Number(v)); } })));
			case 'url':
				return wrap(el(c.TextControl, Object.assign({}, common, { type: 'url', value: value || '', help: f.help || __('Full link, e.g. https://… or a page address.', 'ffstore'), onChange: onChange })));
			case 'toggle':
				return wrap(el(c.ToggleControl, Object.assign({}, common, { checked: !!value, onChange: onChange })));
			case 'icon':
				return wrap(el(c.SelectControl, Object.assign({}, common, { value: value || '', options: iconOptions, onChange: onChange })));
			case 'image':
				return el(ImageControl, { key: key, field: f, value: value || '', onChange: onChange });
			case 'list':
				return el(ListControl, { key: key, field: f, value: Array.isArray(value) ? value : [], onChange: onChange });
			default:
				return wrap(el(c.TextControl, Object.assign({}, common, { value: value == null ? '' : String(value), onChange: onChange })));
		}
	}

	/** Repeating items (steps, cards, questions…) with add / move / remove. */
	function ListControl(props) {
		var f = props.field;
		var items = props.value;
		var update = function (next) { props.onChange(next); };
		var blank = function () {
			var item = {};
			Object.keys(f.fields).forEach(function (k) { item[k] = f.fields[k]['default']; });
			return item;
		};

		return el('div', { className: 'ffs-list', style: { marginBottom: '16px' } },
			el('p', { style: { margin: '0 0 8px', fontSize: '11px', fontWeight: 500, textTransform: 'uppercase' } }, f.label),
			items.map(function (item, i) {
				var first = Object.keys(f.fields).filter(function (k) { return ['text', 'textarea'].indexOf(f.fields[k].type) !== -1; })[0];
				var name = first && item[first] ? String(item[first]).slice(0, 32) : '';
				return el(c.PanelBody, { key: i, title: (f.item || __('Item', 'ffstore')) + ' ' + (i + 1) + (name ? ': ' + name : ''), initialOpen: false },
					Object.keys(f.fields).map(function (k) {
						return fieldControl(k, f.fields[k], item[k], function (v) {
							var next = items.slice();
							next[i] = Object.assign({}, item);
							next[i][k] = v;
							update(next);
						});
					}),
					el('div', { style: { display: 'flex', gap: '6px', flexWrap: 'wrap' } },
						el(c.Button, { variant: 'secondary', size: 'small', disabled: i === 0, onClick: function () {
							var next = items.slice(); var t = next[i - 1]; next[i - 1] = next[i]; next[i] = t; update(next);
						} }, __('Move up', 'ffstore')),
						el(c.Button, { variant: 'secondary', size: 'small', disabled: i === items.length - 1, onClick: function () {
							var next = items.slice(); var t = next[i + 1]; next[i + 1] = next[i]; next[i] = t; update(next);
						} }, __('Move down', 'ffstore')),
						el(c.Button, { variant: 'secondary', size: 'small', isDestructive: true, onClick: function () {
							var next = items.slice(); next.splice(i, 1); update(next);
						} }, __('Remove', 'ffstore'))
					)
				);
			}),
			el(c.Button, { variant: 'primary', style: { marginTop: '8px' }, onClick: function () { update(items.concat([blank()])); } },
				__('Add', 'ffstore') + ' ' + (f.item || __('item', 'ffstore')).toLowerCase())
		);
	}

	/* Previews are rendered by the theme. Requests go out a few at a time and
	   retry, so a page with many sections loads reliably on any hosting. */
	var queue = [];
	var active = 0;
	var MAX = 2;
	function pump() {
		while (active < MAX && queue.length) {
			var job = queue.shift();
			active++;
			job.task().then(job.resolve, job.reject).then(function () { active--; pump(); });
		}
	}
	function enqueue(task) {
		return new Promise(function (resolve, reject) { queue.push({ task: task, resolve: resolve, reject: reject }); pump(); });
	}
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function renderSection(name, attributes, tries) {
		var postId = wp.data && wp.data.select('core/editor') ? wp.data.select('core/editor').getCurrentPostId() : 0;
		return enqueue(function () {
			return wp.apiFetch({
				path: '/wp/v2/block-renderer/' + name + '?context=edit' + (postId ? '&post_id=' + postId : ''),
				method: 'POST',
				data: { attributes: attributes }
			});
		}).then(function (res) {
			return res && typeof res.rendered === 'string' ? res.rendered : '';
		}, function (err) {
			if (tries > 0) { return wait(1200 * (6 - tries)).then(function () { return renderSection(name, attributes, tries - 1); }); }
			throw err;
		});
	}

	/** Live preview of one section; keeps the last preview while the next loads. */
	function Preview(props) {
		var state = wp.element.useState({ html: null, error: false });
		var view = state[0];
		var setView = state[1];
		var key = JSON.stringify(props.attributes);

		wp.element.useEffect(function () {
			var alive = true;
			var timer = setTimeout(function () {
				renderSection(props.name, props.attributes, 5).then(function (html) {
					if (alive) { setView({ html: html, error: false }); }
				}, function () {
					if (alive) { setView({ html: view.html, error: true }); }
				});
			}, view.html === null ? 0 : 400);
			return function () { alive = false; clearTimeout(timer); };
		}, [key]);

		if (view.html === null && !view.error) {
			return el('div', { className: 'ffs-block-loading' }, el(c.Spinner));
		}
		if (view.html === null) {
			return el('div', { className: 'ffs-block-loading' }, __('Preview could not load. Your texts are still saved; reload the page to see it.', 'ffstore'));
		}
		return el('div', { className: 'ffs-block-preview', dangerouslySetInnerHTML: { __html: view.html } });
	}

	Object.keys(cfg.blocks).forEach(function (slug) {
		var b = cfg.blocks[slug];
		var name = 'ffstore/' + slug;

		wp.blocks.registerBlockType(name, {
			apiVersion: 3,
			title: b.title,
			category: 'ffstore',
			edit: function (props) {
				var blockProps = be.useBlockProps();
				var a = props.attributes;
				var simple = [];
				var lists = [];

				Object.keys(b.fields).forEach(function (k) {
					var control = fieldControl(k, b.fields[k], a[k], function (v) {
						var patch = {};
						patch[k] = v;
						props.setAttributes(patch);
					});
					(b.fields[k].type === 'list' ? lists : simple).push(control);
				});

				return el(Fragment, null,
					el(be.InspectorControls, null,
						el(c.PanelBody, { title: __('Texts and links', 'ffstore'), initialOpen: true },
							el('p', { style: { marginTop: 0, color: '#757575' } }, __('Change the texts here. The preview updates by itself.', 'ffstore')),
							simple
						),
						lists.length ? el(c.PanelBody, { title: __('Items', 'ffstore'), initialOpen: !simple.length }, lists) : null
					),
					el('div', blockProps, el(Preview, { name: name, attributes: a }))
				);
			},
			save: function () { return null; }
		});
	});
})(window.wp, window.FFSTORE_BLOCKS);
