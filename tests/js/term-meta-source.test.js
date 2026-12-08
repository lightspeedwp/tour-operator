/**
 * Tests for the editor side of the `lsx/term-meta` source (TSP-118).
 *
 * @package Tour_Operator
 * @subpackage Tests
 */

import {
	TERM_META_SOURCE,
	getPlaceholderValues,
	registerTermMetaSource,
	hasVariationClass,
} from '../../src/js/term-meta-source';

describe( 'lsx/term-meta editor source', () => {
	const originalWp = global.wp;

	afterEach( () => {
		global.wp = originalWp;
		window.wp = originalWp;
	} );

	/**
	 * Installs a fake wp.blocks with the given source already known.
	 *
	 * @param {Object|undefined} existing Source returned by getBlockBindingsSource.
	 * @return {jest.Mock} The registerBlockBindingsSource mock.
	 */
	const fakeBlocks = ( existing ) => {
		const register = jest.fn();
		window.wp = global.wp = {
			blocks: {
				registerBlockBindingsSource: register,
				getBlockBindingsSource: jest.fn( () => existing ),
			},
		};
		return register;
	};

	it( 'shows a placeholder for text attributes only', () => {
		expect(
			getPlaceholderValues( {
				content: { source: TERM_META_SOURCE, args: { key: 'tagline' } },
				url: { source: TERM_META_SOURCE, args: { key: 'thumbnail' } },
				id: { source: TERM_META_SOURCE, args: { key: 'thumbnail' } },
			} )
		).toEqual( { content: 'Term tagline' } );
	} );

	it( 'falls back to a generic placeholder without a key', () => {
		expect(
			getPlaceholderValues( { content: { source: TERM_META_SOURCE } } )
		).toEqual( { content: 'Term meta' } );
	} );

	it( 'registers with a label when the server has not', () => {
		const register = fakeBlocks( undefined );

		expect( registerTermMetaSource() ).toBe( true );
		expect( register ).toHaveBeenCalledTimes( 1 );
		expect( register.mock.calls[ 0 ][ 0 ] ).toMatchObject( {
			name: TERM_META_SOURCE,
			label: 'Term Meta',
			usesContext: [ 'termId', 'taxonomy' ],
		} );
	} );

	it( 'completes a server source without overriding its label', () => {
		const register = fakeBlocks( { name: TERM_META_SOURCE, label: 'Term Meta' } );

		expect( registerTermMetaSource() ).toBe( true );
		const source = register.mock.calls[ 0 ][ 0 ];
		expect( source.label ).toBeUndefined();
		expect( source.canUserEditValue() ).toBe( false );
		expect(
			source.getValues( {
				bindings: { content: { args: { key: 'subheading' } } },
			} )
		).toEqual( { content: 'Term subheading' } );
	} );

	it( 'does nothing when the source already has getValues', () => {
		const register = fakeBlocks( { name: TERM_META_SOURCE, getValues: () => ( {} ) } );

		expect( registerTermMetaSource() ).toBe( false );
		expect( register ).not.toHaveBeenCalled();
	} );

	it( 'does nothing on WordPress without the editor bindings API', () => {
		window.wp = global.wp = { blocks: {} };

		expect( registerTermMetaSource() ).toBe( false );
	} );

	it( 'matches the variation class among other classes', () => {
		expect( hasVariationClass( 'is-style-x lsx-term-tagline-wrapper', 'lsx-term-tagline-wrapper' ) ).toBe( true );
		expect( hasVariationClass( 'lsx-tagline-wrapper', 'lsx-term-tagline-wrapper' ) ).toBe( false );
		expect( hasVariationClass( undefined, 'lsx-term-tagline-wrapper' ) ).toBe( false );
	} );
} );
