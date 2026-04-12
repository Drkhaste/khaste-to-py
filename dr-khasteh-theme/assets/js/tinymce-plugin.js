/**
 * Dr. Khasteh – TinyMCE Plugin
 */
( function () {
	'use strict';

	tinymce.PluginManager.add( 'dr_khasteh_text_styler', function ( editor ) {

        function addHighlightButton(id, key, title, text) {
            editor.addButton( id, {
                title  : title,
                text   : text,
                icon   : false,
                onclick: function () {
                    var sel = editor.selection.getContent();
                    if ( ! sel ) { return; }
                    editor.insertContent( '<span class="plugin-highlight-' + key + '">' + sel + '</span>' );
                },
            } );
        }

        function addBoxButton(id, key, title, text) {
            editor.addButton( id, {
                title  : title,
                text   : text,
                icon   : false,
                onclick: function () {
                    var sel = editor.selection.getContent();
                    if ( ! sel ) { return; }
                    editor.insertContent( '<div class="plugin-box-' + key + '">' + sel + '</div>' );
                },
            } );
        }

		// Standard highlights
		addHighlightButton('drkh_hl_yellow', 'yellow', 'Yellow Highlight', 'HL');
		addHighlightButton('drkh_hl_green', 'green', 'Green Highlight', 'GR');
		addHighlightButton('drkh_hl_blue', 'blue', 'Blue Highlight', 'BL');
		addHighlightButton('drkh_hl_red', 'red', 'Red Highlight', 'RD');

		// Standard boxes
		addBoxButton('drkh_box_info', 'info', 'Info Box', 'INF');
		addBoxButton('drkh_box_warning', 'warning', 'Warning Box', 'WAR');
		addBoxButton('drkh_box_success', 'success', 'Success Box', 'SUC');
		addBoxButton('drkh_box_custom', 'custom', 'Custom Box', 'CUS');

		editor.addButton( 'drkh_remove', {
			title  : 'Remove Style',
			text   : '✕',
			icon   : false,
			onclick: function () {
				var node = editor.selection.getNode();
				if ( node && node.className && node.className.indexOf('plugin-') !== -1 ) {
					editor.dom.remove( node, true );
				}
			},
		} );

	} );
}() );
