( () => {
	'use strict';

	if (
		! window.wp ||
		! window.wp.plugins ||
		! window.wp.editPost ||
		! window.wp.element ||
		! window.wp.components ||
		! window.wp.data ||
		! window.wp.coreData
	) {
		return;
	}

	const { registerPlugin } = window.wp.plugins;
	const { PluginDocumentSettingPanel } = window.wp.editPost;
	const MainDashboardButton = window.wp.editPost.__experimentalMainDashboardButton;
	const FullscreenModeClose = window.wp.editPost.__experimentalFullscreenModeClose;
	const { SelectControl } = window.wp.components;
	const { createElement: el } = window.wp.element;
	const { useSelect, useDispatch } = window.wp.data;
	const translate = typeof window.wp.i18n?.__ === 'function'
		? window.wp.i18n.__
		: ( text ) => text;

	const config = window.wikipressGutenbergWikiPage || {};
	const wikiOptions = [
		{ label: translate( 'Select a wiki', 'wikipress' ), value: '' },
		...( config.wikis || [] ),
	];

	const pagesUrl = config.pagesUrl || '';

	const WikiPageBackButton = () => {
		if (!MainDashboardButton || !FullscreenModeClose || !pagesUrl) {
			return null;
		}

		const postType = useSelect(
			( select ) => select( 'core/editor' ).getCurrentPostType(),
			[]
		);

		if ('wikipress_wiki_page' !== postType) {
			return null;
		}

		const parentId = useSelect(
			( select ) => select( 'core/editor' ).getEditedPostAttribute( 'parent' ),
			[]
		);
		const selectedParentId = parentId || config.parentId || 0;
		const url = new URL(pagesUrl, window.location.origin);

		if (selectedParentId) {
			url.searchParams.set('wiki', String(selectedParentId));
		}

		return el(
			MainDashboardButton,
			null,
			el(FullscreenModeClose, {
				href: url.toString(),
			})
		);
	};

	registerPlugin( 'wikipress-wiki-page-back-button', {
		render: WikiPageBackButton,
	} );

	const WikiPageSettingsPanel = () => {
		const postType = useSelect(
			( select ) => select( 'core/editor' ).getCurrentPostType(),
			[]
		);

		if ( 'wikipress_wiki_page' !== postType ) {
			return null;
		}

		const parentId = useSelect(
			( select ) => select( 'core/editor' ).getEditedPostAttribute( 'parent' ),
			[]
		);
		const selectedParentId = parentId || config.parentId || 0;
		const { editPost } = useDispatch( 'core/editor' );

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'wikipress-wiki-page-settings',
				title: translate( 'Wiki Page Settings', 'wikipress' ),
			},
			el( SelectControl, {
				label: translate( 'Parent Wiki', 'wikipress' ),
				value: String( selectedParentId || '' ),
				options: wikiOptions,
				onChange: ( value ) => editPost( { parent: value ? Number( value ) : 0 } ),
			} )
		);
	};

	registerPlugin( 'wikipress-wiki-page-settings', {
		render: WikiPageSettingsPanel,
	} );
} )();
