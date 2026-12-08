(function (blocks, element, components, blockEditor) {
	'use strict';

	var el = element.createElement;
	var SelectControl = components.SelectControl;
	var PanelBody = components.PanelBody;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;

	blocks.registerBlockType('uacpg/posts-grid', {
		title: 'UA Сітка записів',
		icon: 'grid-view',
		category: 'widgets',
		attributes: {
			gridId: {
				type: 'number',
				default: 0
			}
		},
		edit: function (props) {
			var blockProps = useBlockProps();
			var grids = (window.uacpgBlockData && window.uacpgBlockData.grids) ? window.uacpgBlockData.grids : [];
			var selected = grids.find(function (g) { return Number(g.value) === Number(props.attributes.gridId); });

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Налаштування сітки', initialOpen: true },
						el(SelectControl, {
							label: 'Варіант виводу',
							value: props.attributes.gridId,
							options: grids,
							onChange: function (val) {
								props.setAttributes({ gridId: parseInt(val, 10) || 0 });
							}
						})
					)
				),
				el(
					'div',
					{
						style: {
							padding: '18px',
							border: '1px dashed #9ca3af',
							borderRadius: '6px',
							background: '#f9fafb'
						}
					},
					el('strong', null, 'UA Category Posts Grid'),
					el(
						'p',
						{ style: { margin: '6px 0 0 0', color: '#4b5563' } },
						selected && selected.value
							? 'Вибрано: ' + selected.label + ' — шорткод [ua_posts_grid id="' + selected.value + '"]'
							: 'Оберіть створений варіант виводу у правій панелі блока.'
					)
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor);
