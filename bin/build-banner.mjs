#!/usr/bin/env node
/**
 * Build the wp.org banner pair from real readings: each placement is
 * rendered by the plugin on the running dev site (`npm run wp-env start`,
 * using its saved key or the free allowance), then drawn by the vendored
 * components on frosted cards over the icon's plum and gold, and written to
 * .wordpress-org/banner-1544x500.png and banner-772x250.png.
 */
import { execFileSync } from 'node:child_process';
import { readFileSync, writeFileSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const root = path.resolve(
	path.dirname( fileURLToPath( import.meta.url ) ),
	'..'
);

// width: the component's layout width; height: the card height on the
// banner. A card shows its reading from the top down to the end of its chart,
// measured once drawn; region fixes that depth for a reading with no chart.
// The tarot seed draws an upright Sun, which echoes the plugin icon.
const TILES = [
	{
		code: '[roxy_horoscope sign="leo"]',
		width: 420,
		region: 560,
		height: 352,
	},
	{
		code: '[roxy_natal_chart birth_date="1990-05-15" birth_time="14:30" lat="40.7128" lon="-74.0060" tz="America/New_York" hide_readings="1"]',
		width: 520,
		height: 384,
	},
	{
		code: '[roxy_draw_cards count="1" seed="banner-30" allow_reversals="false" hide_readings="1"]',
		width: 300,
		height: 352,
	},
	{
		code: '[roxy_bodygraph birth_date="1990-05-15" birth_time="14:30" lat="40.7128" lon="-74.0060" tz="America/New_York" hide_readings="1"]',
		width: 460,
		height: 352,
	},
	{
		code: '[roxy_kundli birth_date="1990-05-15" birth_time="14:30" lat="28.6139" lon="77.2090" tz="Asia/Kolkata" hide_readings="1"]',
		width: 460,
		height: 352,
	},
];
const PRESET = 'practitioner';

const codes = Buffer.from(
	JSON.stringify( TILES.map( ( tile ) => tile.code ) )
).toString( 'base64' );
const out = execFileSync(
	'npx',
	[
		'wp-env',
		'run',
		'cli',
		'wp',
		'eval',
		`echo '<<<' . wp_json_encode( array_map( 'do_shortcode', json_decode( base64_decode( '${ codes }' ) ) ) ) . '>>>';`,
	],
	{ cwd: root, encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'inherit' ] }
);
const placements = JSON.parse(
	out.slice( out.indexOf( '<<<' ) + 3, out.lastIndexOf( '>>>' ) )
);
placements.forEach( ( html, index ) => {
	if ( ! html.includes( '<roxy-' ) ) {
		throw new Error( `No reading rendered for ${ TILES[ index ].code }` );
	}
} );

const preset = JSON.parse(
	readFileSync( path.join( root, 'bin/ui-themes.json' ), 'utf8' )
).find( ( theme ) => theme.key === PRESET );
const tokens = Object.entries( preset.dark )
	.map( ( [ key, value ] ) => `--roxy-${ key }:${ value }` )
	.concat(
		`--roxy-font:${ preset.font }`,
		'--roxy-bg:transparent',
		'--roxy-surface:rgba(255,255,255,.05)',
		'--roxy-border:#7a5c63'
	)
	.join( ';' );
const asset = ( rel ) => `file://${ path.join( root, rel ) }`;
const tiles = TILES.map(
	( tile, index ) =>
		`<div class="tile" style="height:${ tile.height }px"><div class="in" style="width:${ tile.width }px">${ placements[ index ] }</div></div>`
).join( '' );
const page = `<!doctype html><html data-theme="dark"><head><meta charset="utf-8">
<link rel="stylesheet" href="${ asset( 'assets/css/roxy-ui-tokens.css' ) }">
<link rel="stylesheet" href="${ asset( `assets/css/fonts/${ preset.font }.css` ) }">
<link rel="stylesheet" href="${ asset( 'assets/css/fonts/symbols.css' ) }">
<script defer src="${ asset( 'assets/js/roxy-ui.js' ) }"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{${ tokens }}
body{width:1544px;height:500px;overflow:hidden}
.banner{width:1544px;height:500px;display:flex;align-items:center;justify-content:center;gap:26px;overflow:hidden;
background:radial-gradient(520px 420px at 52% 58%,rgba(247,201,72,.55),rgba(247,201,72,0) 70%),radial-gradient(700px 500px at 95% 10%,rgba(154,49,89,.9),rgba(154,49,89,0) 70%),linear-gradient(115deg,#24101d,#3a1830 45%,#5a2140)}
.tile{position:relative;flex:none;overflow:hidden;border-radius:22px;border:1px solid rgba(255,255,255,.18);background:rgba(28,12,22,.7);
backdrop-filter:blur(26px) saturate(140%);box-shadow:0 24px 60px -18px rgba(0,0,0,.6)}
.tile:nth-child(2){transform:translateY(-4px)}
.in{position:absolute;left:0;top:0;transform-origin:0 0}
.tile:first-child .in{mask-image:linear-gradient(#000 78%,transparent 99%)}
</style></head><body><div class="banner">${ tiles }</div></body></html>`;

const dir = mkdtempSync( path.join( tmpdir(), 'roxyapi-banner-' ) );
const file = path.join( dir, 'banner.html' );
writeFileSync( file, page );
const browser = await chromium.launch( {
	args: [ '--allow-file-access-from-files' ],
} );
try {
	for ( const [ scale, name ] of [
		[ 1, 'banner-1544x500.png' ],
		[ 0.5, 'banner-772x250.png' ],
	] ) {
		const tab = await browser.newPage( {
			viewport: { width: 1544, height: 500 },
			deviceScaleFactor: scale,
		} );
		await tab.goto( `file://${ file }` );
		await tab.waitForFunction(
			( count ) =>
				[ ...document.querySelectorAll( '.roxyapi-component' ) ].filter(
					( el ) => el.shadowRoot && el.shadowRoot.childElementCount
				).length >= count,
			TILES.length
		);
		await tab.evaluate( () => document.fonts.ready );
		await tab.waitForTimeout( 800 );
		await tab.evaluate(
			( regions ) => {
				const chart = ( root ) => {
					for ( const node of root.querySelectorAll( '*' ) ) {
						if (
							/^(svg|img)$/i.test( node.tagName ) &&
							node.getBoundingClientRect().width > 80
						) {
							return node;
						}
						const inner =
							node.shadowRoot && chart( node.shadowRoot );
						if ( inner ) {
							return inner;
						}
					}
					return null;
				};
				document
					.querySelectorAll( '.tile' )
					.forEach( ( tile, index ) => {
						const inner = tile.firstElementChild;
						const component =
							inner.querySelector( '.roxyapi-component' );
						const region =
							regions[ index ] ||
							chart(
								component.shadowRoot
							).getBoundingClientRect().bottom -
								component.getBoundingClientRect().top +
								2;
						const scale = tile.offsetHeight / region;
						inner.style.transform = `scale(${ scale })`;
						tile.style.width = `${ Math.round( inner.offsetWidth * scale ) }px`;
					} );
			},
			TILES.map( ( tile ) => tile.region || 0 )
		);
		await tab.waitForTimeout( 300 );
		await tab.screenshot( {
			path: path.join( root, '.wordpress-org', name ),
		} );
		await tab.close();
	}
} finally {
	await browser.close();
	rmSync( dir, { recursive: true, force: true } );
}
console.log(
	'Wrote .wordpress-org/banner-1544x500.png and banner-772x250.png'
);
