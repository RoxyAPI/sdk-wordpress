/**
 * The default block build, plus ONE editor bundle for every generated block:
 * their block.json name the handle `Blocks\Registrar` registers for it.
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: () => ( {
		...defaultConfig.entry(),
		'roxyapi-generated/index': path.resolve(
			__dirname,
			'blocks/generated/index.js'
		),
	} ),
};
