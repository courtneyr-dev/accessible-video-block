( () => {
	const Player = window.AblePlayer;
	if (
		typeof Player !== 'function' ||
		! window.jQuery ||
		! [ 'getTracks', 'loadTextObject', 'parseWebVTT' ].every(
			( name ) => typeof Player.prototype[ name ] === 'function'
		)
	) {
		return;
	}

	// Able Player 5.1 chooses a default before loading the files. If that
	// file fails, it can lose the controls even when another language loads.
	class BlockPlayer extends Player {
		async getTracks() {
			const media = this.$media[ 0 ];
			const tracks = Array.from( media.querySelectorAll( 'track' ) );
			this.files = new Map();
			await Promise.all(
				tracks.map( async ( track ) => {
					const src = track.getAttribute( 'src' );
					if ( src ) {
						try {
							const file = await this.loadTextObject( src );
							if ( this.parseWebVTT( file ).cues.length ) {
								return;
							}
						} catch {
							// The browser could not load this track.
						}
					}
					track.remove();
				} )
			);

			// A chapter or description in the page language is not a caption.
			const captions = tracks.filter(
				( track ) =>
					media.contains( track ) &&
					[ 'captions', 'subtitles' ].includes( track.kind )
			);
			if ( captions.length ) {
				const selected =
					captions.find( ( track ) => track.default ) ||
					captions.find( ( track ) => track.srclang === this.lang ) ||
					captions[ 0 ];
				selected.default = true;
			}
			return super.getTracks();
		}

		// Reuse the player's sanitized response when it builds its controls.
		loadTextObject( src ) {
			if ( ! this.files.has( src ) ) {
				this.files.set( src, super.loadTextObject( src ) );
			}
			return this.files.get( src );
		}
	}

	// Run before the dependency's DOM-ready scan, only for this block.
	const selector = '.wp-block-courtneyr-accessible-video > [data-able-player]';
	for ( const media of document.querySelectorAll( selector ) ) {
		if (
			! media.querySelector( 'track' ) ||
			media.hasAttribute( 'data-youtube-id' ) ||
			media.hasAttribute( 'data-vimeo-id' )
		) {
			continue;
		}
		media.removeAttribute( 'data-able-player' );
		new BlockPlayer( window.jQuery( media ) );
	}
} )();
