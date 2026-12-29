=== Accessible Video Block ===
Contributors: courane01
Tags: video, audio, accessibility, transcript, captions
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: ableplayer
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A Gutenberg block that renders Joe Dolson's Able Player from a structured editor UI, with a JS-free inline transcript wrapper.

== Description ==

Accessible Video Block provides a single Gutenberg block that wraps Joe Dolson's [Able Player](https://wordpress.org/plugins/ableplayer/) plugin behind a structured editor UI. Pick a self-hosted media file, a YouTube ID, or a Vimeo ID; attach captions, subtitles, chapters, and audio descriptions; choose a transcript mode; and the plugin emits the `[ableplayer]` shortcode with the right attributes server-side.

The Able Player plugin is a hard runtime dependency. Without it, the block falls back to native HTML5 video/audio or a "Watch on YouTube/Vimeo" link so content isn't lost.

= Features =

* Three source modes: media library, YouTube, Vimeo.
* Track support: captions, subtitles (multiple languages), chapters, audio descriptions, sign-language video.
* Three transcript modes:
  * Inline rich text via inner blocks (default, JS-free).
  * Server-derived from a VTT track, with paragraphs grouped by speaker or sentence (JS-free).
  * Able Player's built-in transcript pane (requires JS, supports chapter navigation).
* Privacy: defaults to youtube-nocookie.com.
* No Able Player vendor assets bundled. No shortcode registered. No telemetry. No external API calls.

= Why this exists =

If you're already running Joe Dolson's Able Player plugin and prefer block editing to hand-written shortcodes, this fills the gap. It does not replace, fork, or modify Able Player.

== Installation ==

1. Install and activate Joe Dolson's [Able Player plugin](https://wordpress.org/plugins/ableplayer/) (required).
2. Install Accessible Video Block.
3. WordPress enforces the dependency: activation will fail without Able Player active first.
4. Insert the "Accessible Video" block from the inserter under Media.

== Frequently Asked Questions ==

= Does this bundle Able Player? =

No. Able Player is a hard external dependency. We never bundle, fork, or vendor its assets.

= Does it register a shortcode? =

No. We *consume* Able Player's `[ableplayer]` shortcode via `do_shortcode()`. We never define one of our own.

= Will the transcript work without JavaScript? =

Yes for the default inline mode and the VTT-derived mode. The "Able Player native" transcript mode requires JavaScript.

== Changelog ==

### Unreleased

* **WordPress support.** Use WordPress 6.6 or later. The editor needs the React runtime that WordPress added in 6.6.
* **Video playback.** Media Library videos show their player again. Choosing YouTube or Vimeo in a new block now adds the player alongside the transcript.
* **Hidden heading level.** Choose Automatically set, No heading or Heading 1 through Heading 6 for Able Player’s screen reader heading. A value of 0 means no heading.
* **Multiple videos.** Each transcript stays with its own video, even if two blocks share the same anchor or settings.
* **Player controls.** Setting volume to zero and turning off inline playback now work. Removing a subtitle file from the Media Library leaves the other tracks and controls available.
* **Video ID.** When you switch between Vimeo and YouTube, the field and saved ID show the source you chose.
* **Text and captions.** Punctuation in text settings no longer interrupts playback. Captions keep square brackets as typed.

### 0.1.0

* **Accessible Video block.** Add a video and a transcript in the editor. The [block architecture guide](https://github.com/courtneyr-dev/accessible-video-block/blob/main/README.md#architecture) explains which parts use Able Player.
