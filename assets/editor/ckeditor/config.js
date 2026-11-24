/**
 * @license Copyright (c) 2003-2017, CKSource - Frederico Knabben. All rights reserved.
 * For licensing, see LICENSE.md or http://ckeditor.com/license
 */

CKEDITOR.editorConfig = function( config ) {
	// Define changes to default configuration here. For example:
	// config.language = 'fr';
	// config.uiColor = '#AADC6E';
};


CKEDITOR.on( 'dialogDefinition', function( ev )
{
  var dialogName = ev.data.name;
  var dialogDefinition = ev.data.definition;


  if (dialogName == 'image') {
     dialogDefinition.removeContents('advanced');
     var infoTab = dialogDefinition.getContents('info');
     if (infoTab) {
       infoTab.remove('txtBorder');
       infoTab.remove('txtCellSpace');
       infoTab.remove('txtCellPad');
       infoTab.remove('txtCaption');
       infoTab.remove('txtSummary');
     }
  }
  if (dialogName == 'iframe') {
     var iframeTab = dialogDefinition.getContents('info');
     if (iframeTab && iframeTab.get('src')) {
       iframeTab.get('src').label = 'URL (YouTube embed: https://www.youtube.com/embed/VIDEO_ID)';
     }
  }
});