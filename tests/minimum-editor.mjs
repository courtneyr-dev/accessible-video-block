// Uses the plugin's editor script in a real browser: adds the Accessible Video block, gives it
// a YouTube address and a transcript, publishes, reloads, then tests a missing subtitle on local audio.
//
// Usage: node tests/minimum-editor.mjs <site address>
// Run by tests/minimum-runtime.sh against the oldest supported WordPress.
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

// CI installs Playwright outside the repository, and only require() reads NODE_PATH.
const { chromium } = createRequire( import.meta.url )( 'playwright' );

const site = process.argv[ 2 ];
const block = 'courtneyr/accessible-video';
const video = 'dQw4w9WgXcQ';
const vimeo = '76979871';
const chaptersUrl = 'https://example.org/chapters.vtt';
const transcript = 'Written on the oldest supported WordPress.';

// Runs in the page. Finds the plugin's block and reports how it loaded.
const readBlock = ( blockName ) => {
	const blocks = window.wp.data.select( 'core/block-editor' ).getBlocks();
	return {
		invalid: blocks.filter( ( { isValid } ) => ! isValid ).map( ( { name } ) => name ),
		attributes: blocks.find( ( { name } ) => name === blockName )?.attributes,
	};
};

const browser = await chromium.launch();
const errors = [];
try {
	const page = await browser.newPage( { viewport: { width: 1440, height: 900 } } );
	page.setDefaultTimeout( 15_000 );
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );

	const openEditor = async ( path ) => {
		await page.goto( site + path );
		await page.waitForFunction( () => window.wp?.data?.select( 'core/editor' )?.getCurrentPostId() );
		await page.waitForFunction( () => window.wp.data.select( 'core/editor' ).__unstableIsEditorReady() );
		// WordPress opens its own sidebar as the editor starts, which would replace one opened sooner.
		await page.locator( '.interface-complementary-area' ).first().waitFor();
	};
	const selectBlock = async () => {
		await page.waitForFunction(
			( blockName ) =>
				window.wp.data.select( 'core/block-editor' ).getBlocks().some( ( { name } ) => name === blockName ),
			block
		);
		await page.evaluate( ( blockName ) => {
			const { dispatch, select } = window.wp.data;
			const { clientId } = select( 'core/block-editor' ).getBlocks().find( ( { name } ) => name === blockName );
			dispatch( 'core/block-editor' ).selectBlock( clientId );
			dispatch( 'core/edit-post' ).openGeneralSidebar( 'edit-post/block' );
		}, block );
	};

	await openEditor( '/wp-admin/post-new.php' );
	await page.evaluate( ( blockName ) => {
		const { dispatch } = window.wp.data;
		dispatch( 'core/editor' ).editPost( { title: 'Oldest WordPress' } );
		dispatch( 'core/block-editor' ).insertBlocks( window.wp.blocks.createBlock( blockName ) );
	}, block );
	await selectBlock();
	await canvas.getByRole( 'button', { name: 'YouTube', exact: true } ).click();
	await canvas.getByLabel( 'YouTube URL or ID' ).fill( `https://youtu.be/${ video }` );
	await canvas.getByRole( 'button', { name: 'Save', exact: true } ).click();
	await page.getByRole( 'tab', { name: 'Playback', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Display', exact: true } ).click();
	await page.getByLabel( 'Hidden heading level' ).selectOption( '3' );
	await page.getByRole( 'tab', { name: 'Tracks', exact: true } ).click();
	await page.getByRole( 'button', { name: 'Chapters', exact: true } ).click();
	const chaptersPanel = page.locator( '.components-panel__body.is-opened' ).filter( {
		has: page.getByRole( 'button', { name: 'Chapters', exact: true } ),
	} );
	await chaptersPanel.getByLabel( 'External URL (optional)' ).fill( chaptersUrl );
	await canvas.locator( '.avb-transcript [data-type="core/paragraph"]' ).click();
	await page.keyboard.type( transcript );

	const post = await page.evaluate( async () => {
		const { dispatch, select } = window.wp.data;
		dispatch( 'core/editor' ).editPost( { status: 'publish' } );
		await Promise.race( [
			dispatch( 'core/editor' ).savePost(),
			new Promise( ( resolve, reject ) =>
				setTimeout( () => reject( new Error( 'The post took over 30 seconds to save' ) ), 30_000 )
			),
		] );
		return {
			saved: select( 'core/editor' ).didPostSaveRequestSucceed(),
			id: select( 'core/editor' ).getCurrentPostId(),
			link: select( 'core/editor' ).getPermalink(),
		};
	} );
	assert.equal( post.saved, true, 'The post did not save' );

	await openEditor( `/wp-admin/post.php?post=${ post.id }&action=edit` );
	await selectBlock();
	const reloaded = await page.evaluate( readBlock, block );
	assert.deepEqual( reloaded.invalid, [], 'Blocks that came back invalid' );
	assert.equal( reloaded.attributes.youtubeId, video, 'The saved video did not come back' );
	assert.equal( reloaded.attributes.heading, '3', 'The saved hidden heading level did not come back' );
	assert.equal( reloaded.attributes.chapters?.url, chaptersUrl, 'The saved chapters URL did not come back' );
	await canvas.locator( '.avb-transcript' ).getByText( transcript ).waitFor();
	// Each tab draws its controls only when it opens.
	for ( const [ tab, control ] of [
		[ 'Playback', page.getByLabel( 'Autoplay' ) ],
		[ 'Tracks', page.getByLabel( 'Language code' ).first() ],
		[ 'Transcript', page.getByRole( 'radio', { name: 'Generate from a VTT track (JS-free)' } ) ],
	] ) {
		await page.getByRole( 'tab', { name: tab, exact: true } ).click();
		await control.waitFor();
	}
	assert.deepEqual( errors, [], 'JavaScript errors in the editor' );

	// Able Player's script replaces the video element, so read the page as the server sent it.
	const html = await ( await page.request.get( post.link ) ).text();
	assert.ok( html.includes( transcript ), 'The transcript is missing from the page' );
	assert.ok(
		new RegExp( `<video[^>]* data-able-player[^>]* data-youtube-id="${ video }"` ).test( html ),
		'The video is missing from the page'
	);
	assert.ok(
		/<video[^>]* data-able-player[^>]* data-heading-level="3"/.test( html ),
		'The hidden heading level is missing from the page'
	);

	// Vimeo button and dual-ID SourcePicker regression check (#36).
	await openEditor( '/wp-admin/post-new.php' );
	await page.evaluate( ( blockName ) => {
		const { dispatch } = window.wp.data;
		dispatch( 'core/editor' ).editPost( { title: 'Vimeo and dual ID' } );
		dispatch( 'core/block-editor' ).insertBlocks( window.wp.blocks.createBlock( blockName ) );
	}, block );
	await selectBlock();
	await canvas.getByRole( 'button', { name: 'Vimeo', exact: true } ).click();
	await canvas.getByLabel( 'Vimeo URL or ID' ).fill( `https://vimeo.com/${ vimeo }` );
	await canvas.getByRole( 'button', { name: 'Save', exact: true } ).click();
	const vimeoPost = await page.evaluate( async () => {
		const { dispatch, select } = window.wp.data;
		dispatch( 'core/editor' ).editPost( { status: 'publish' } );
		await Promise.race( [
			dispatch( 'core/editor' ).savePost(),
			new Promise( ( resolve, reject ) =>
				setTimeout( () => reject( new Error( 'The Vimeo post took over 30 seconds to save' ) ), 30_000 )
			),
		] );
		return {
			saved: select( 'core/editor' ).didPostSaveRequestSucceed(),
			id: select( 'core/editor' ).getCurrentPostId(),
			link: select( 'core/editor' ).getPermalink(),
		};
	} );
	assert.equal( vimeoPost.saved, true, 'The Vimeo post did not save' );
	await openEditor( `/wp-admin/post.php?post=${ vimeoPost.id }&action=edit` );
	await selectBlock();
	const reloadedVimeo = await page.evaluate( readBlock, block );
	assert.deepEqual( reloadedVimeo.invalid, [], 'Vimeo blocks that came back invalid' );
	assert.equal( reloadedVimeo.attributes.sourceMode, 'vimeo', 'The Vimeo source mode did not come back' );
	assert.equal( reloadedVimeo.attributes.vimeoId, vimeo, 'The saved Vimeo ID did not come back' );
	// Inject a stale youtubeId on the Vimeo block; SourcePicker must still show vimeoId.
	await page.evaluate( ( [ blockName, ytId ] ) => {
		const { dispatch, select } = window.wp.data;
		const { clientId } = select( 'core/block-editor' ).getBlocks().find( ( { name } ) => name === blockName );
		dispatch( 'core/block-editor' ).updateBlockAttributes( clientId, { youtubeId: ytId } );
	}, [ block, video ] );
	await page.getByRole( 'tab', { name: 'Source', exact: true } ).click();
	assert.equal(
		await page.getByLabel( 'Vimeo URL or ID' ).inputValue(),
		vimeo,
		'Dual-ID Vimeo block showed the YouTube ID in SourcePicker'
	);
	assert.equal(
		await page.locator( '.interface-complementary-area code' ).first().textContent(),
		vimeo,
		'Dual-ID Vimeo block showed the YouTube ID as Saved ID'
	);
	const vimeoHtml = await ( await page.request.get( vimeoPost.link ) ).text();
	assert.ok(
		new RegExp( `<video[^>]* data-able-player[^>]* data-vimeo-id="${ vimeo }"` ).test( vimeoHtml ),
		'The Vimeo player is missing from the page'
	);

	// A missing first track used to break Play and hide the other language.
	const requests = [];
	await page.route( site + '/*.vtt', ( route ) => {
		const path = new URL( route.request().url() ).pathname;
		requests.push( path );
		return path === '/available.vtt'
			? route.fulfill( {
					contentType: 'text/vtt',
					body: 'WEBVTT\n\n00:00:00.000 --> 00:00:05.000\nSilence en français\n\n',
			  } )
			: route.fulfill( { status: 404 } );
	} );
	await page.goto( site + '/captions-demo/' );
	const player = page.locator( '.wp-block-courtneyr-accessible-video' );
	await player.locator( 'button.able-button-handler-play' ).press( 'Enter' );
	await page.waitForFunction( () => document.querySelector( 'audio' )?.currentTime > 0.2 );
	assert.deepEqual(
		await player.locator( 'audio' ).evaluate( ( media ) => ( {
			inline: media.hasAttribute( 'playsinline' ),
			volume: media.volume,
			headingLevel: media.getAttribute( 'data-heading-level' ),
		} ) ),
		{ inline: false, volume: 0, headingLevel: '0' },
		'Start with the saved playback settings'
	);
	await player.locator( '.avb-transcript .able-transcript-seekpoint' ).filter( { hasText: 'Silence en français' } ).waitFor();
	assert.deepEqual( requests.sort(), [ '/available.vtt', '/missing.vtt' ], 'Load each subtitle file once' );
	assert.deepEqual( errors, [], 'JavaScript errors during playback' );
} catch ( error ) {
	console.error( error.message, '\nJavaScript errors in the browser:', errors );
	process.exitCode = 1;
} finally {
	await browser.close();
}
