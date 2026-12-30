#!/usr/bin/env node
/**
 * Fails when `Tested up to` in readme.txt is behind the newest WordPress
 * branch, counting a release candidate, or when `WC tested up to` in
 * roxyapi.php is behind the newest stable WooCommerce branch, which is the
 * part WooCommerce compares. The upper bound needs no check here: Plugin Check
 * rejects a WordPress version that does not exist yet.
 */
import { readFileSync } from 'node:fs';
import { newerBranch } from './wp-version.mjs';

const read = ( file ) =>
	readFileSync( new URL( `../${ file }`, import.meta.url ), 'utf8' );
const tested =
	/^Tested up to:\s*(\S+)/m.exec( read( 'readme.txt' ) )?.[ 1 ] ?? '';
const wcTested =
	/^ \* WC tested up to:\s*(\S+)/m.exec( read( 'roxyapi.php' ) )?.[ 1 ] ?? '';
let stale = false;

const response = await fetch(
	`https://api.wordpress.org/core/version-check/1.7/?channel=rc&version=${ tested }`,
	{ signal: AbortSignal.timeout( 30000 ) }
);
if ( ! response.ok ) {
	throw new Error( `WordPress.org answered ${ response.status }.` );
}
const { offers } = await response.json();
const due = newerBranch(
	tested,
	offers.map( ( offer ) => offer.version )
);
if ( due ) {
	console.error(
		`readme.txt says "Tested up to: ${ tested }" and WordPress ${ due } is out or in release candidate. Test on it, then set "Tested up to: ${ due }".`
	);
	stale = true;
} else {
	console.log( `Tested up to ${ tested } is current.` );
}

const wc = await fetch(
	'https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request%5Bslug%5D=woocommerce',
	{ signal: AbortSignal.timeout( 30000 ) }
);
if ( ! wc.ok ) {
	throw new Error( `WordPress.org answered ${ wc.status } for WooCommerce.` );
}
const { version: wcLatest } = await wc.json();
const wcDue = newerBranch( wcTested, [ wcLatest ] );
if ( wcDue ) {
	console.error(
		`roxyapi.php says "WC tested up to: ${ wcTested }" and WooCommerce ${ wcLatest } is out. Run the WooCommerce PHPUnit row on it, then set "WC tested up to: ${ wcDue }".`
	);
	stale = true;
} else {
	console.log( `WC tested up to ${ wcTested } is current.` );
}
process.exit( stale ? 1 : 0 );
