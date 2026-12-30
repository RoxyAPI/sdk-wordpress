<?php
/**
 * Default variation for the Astrology Section block: inserting it brings a
 * horoscope child. A variation applies its inner blocks on every supported
 * version, where the InnerBlocks `template` prop is deprecated from 7.2 and a
 * block type `template` is read from 7.2 only.
 *
 * @package RoxyAPI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	array(
		'name'        => 'section',
		'title'       => _x( 'Astrology Section', 'block title', 'roxyapi' ),
		'innerBlocks' => array( array( 'roxyapi/horoscope' ) ),
		'isDefault'   => true,
		'scope'       => array( 'inserter' ),
	),
);
