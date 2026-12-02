<?php

declare(strict_types = 1);

use function Nextgenthemes\jsDelivrThis\filter_script_attributes;

class Test_WP_Enqueue_Scripts extends WP_UnitTestCase {

	/**
	 * Set up the test environment.
	 */
	public function setUp(): void {
		parent::setUp();
		// Reset global wp_scripts to ensure clean state
		global $wp_scripts;
		$wp_scripts = null;
		wp_scripts(); // Reinitialize WP_Scripts
		// Remove all actions on wp_enqueue_scripts to prevent interference
		remove_all_actions( 'wp_enqueue_scripts' );
		// Explicitly deregister test scripts
		wp_dequeue_script( 'admin-bar' );
		wp_deregister_script( 'admin-bar' );
		// Ensure site_url() returns a valid URL for tests
		$this->set_permalink_structure( '/%postname%/' );
		#update_option( 'siteurl', 'http://example.com' );
	}

	/**
	 * Tear down the test environment.
	 */
	public function tearDown(): void {
		// Clean up enqueued scripts and reset wp_scripts
		global $wp_scripts;
		wp_dequeue_script( 'admin-bar' );
		wp_deregister_script( 'admin-bar' );
		remove_all_actions( 'wp_enqueue_scripts' );
		$wp_scripts = null;
		parent::tearDown();
	}

	public function test_plugin_script(): void {

		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;

		$arve_dir       = WP_PLUGIN_DIR . '/advanced-responsive-video-embedder';
		$arve_build_dir = WP_PLUGIN_DIR . '/advanced-responsive-video-embedder/build';
		$arve_php       = WP_PLUGIN_DIR . '/advanced-responsive-video-embedder/advanced-responsive-video-embedder.php';

		$this->assertTrue( wp_mkdir_p( $arve_build_dir ), 'failed to create arve build dir' );
		$this->assertDirectoryExists( $arve_build_dir );

		$this->assertTrue(
			$wp_filesystem->copy(
				__DIR__ . '/arve/advanced-responsive-video-embedder.php',
				WP_PLUGIN_DIR . '/advanced-responsive-video-embedder/advanced-responsive-video-embedder.php',
				true
			)
		);

		$this->assertTrue(
			$wp_filesystem->copy(
				__DIR__ . '/arve/build/main.js',
				WP_PLUGIN_DIR . '/advanced-responsive-video-embedder/build/main.js',
				true
			)
		);

		add_action(
			'wp_enqueue_scripts',
			function () use ( $arve_php ): void {
				wp_register_script(
					'arve',
					plugins_url( 'build/main.js', $arve_php ),
					array(),
					'10.9.4',
					array(
						'strategy' => 'async',
					)
				);
			}
		);

		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_script_is( 'arve', 'registered' ) );

		$this->assertEquals(
			'http://example.org/wp-content/plugins/advanced-responsive-video-embedder/build/main.js',
			wp_scripts()->registered['arve']->src,
			'Script source should match expected URL.'
		);

		$plugin_basename = 'advanced-responsive-video-embedder/advanced-responsive-video-embedder.php';

		// This stupid shit returns NULL on SUCCESS
		$this->assertNull( activate_plugin( $plugin_basename ), 'plugin activation failed' );
		$this->assertTrue( is_plugin_active( $plugin_basename ), 'plugin is not active' );

		$attr['src'] = wp_scripts()->registered['arve']->src;
		$attr        = filter_script_attributes( $attr );

		$this->verify_script_attr( $attr );

		$this->assertTrue( $wp_filesystem->rmdir( $arve_dir, true ), 'failed to remove arve dir' );
		$this->assertDirectoryDoesNotExist( $arve_dir, 'The dir that should be gone' );
	}

	/**
	 * Test that a script shipped with WordPress core gets rewritten when
	 * jsDelivr knows the hash of the file.
	 *
	 * Only generic attributes are checked. The resulting URL is intentionally
	 * not asserted: jsDelivr may serve the file from an older WordPress tag
	 * (the hash is unchanged if the file never changed) or from the upstream
	 * project a bundled library originally came from.
	 */
	public function test_core_scripts(): void {

		$this->skip_cdn_detection_tests();

		// Arrange: Register and enqueue a test script
		add_action(
			'wp_enqueue_scripts',
			function (): void {

				wp_enqueue_script(
					'hoverintent-js',
					'http://example.org/wp-includes/js/hoverintent-js.min.js',
					[],
					'2.2.1',
					true
				);
			}
		);

		// Act: Trigger the wp_enqueue_scripts action
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_script_is( 'hoverintent-js', 'enqueued' ), 'Script should be enqueued.' );

		$attr['src'] = wp_scripts()->registered['hoverintent-js']->src;
		$attr        = filter_script_attributes( $attr );

		$this->verify_script_attr( $attr );
	}

	/**
	 * Skip tests that assume a core file is on the CDN when that assumption
	 * cannot be relied on: GitHub Actions runners and pre-release WordPress
	 * builds, where jsDelivr's hash lookup is not dependable.
	 */
	private function skip_cdn_detection_tests(): void {

		if ( getenv( 'GITHUB_ACTIONS' ) ) {
			$this->markTestSkipped( 'jsDelivr hash lookups are not dependable on GitHub Actions runners.' );
		}

		$wp_version = (string) $GLOBALS['wp_version'];

		if ( preg_match( '/alpha|beta|rc|dev/i', $wp_version ) ) {
			$this->markTestSkipped( "WordPress $wp_version is a pre-release, its core files are not reliably indexed by jsDelivr." );
		}
	}

	/**
	 * Verify that a script has the expected attributes.
	 *
	 * @param array<string,string> $attr Script attributes.
	 */
	private function verify_script_attr( array $attr ): void {

		$this->assertArrayHasKey( 'src', $attr, 'Script should have src attribute.' );
		$this->assertArrayHasKey( 'integrity', $attr, 'Script should have integrity attribute.' );
		$this->assertArrayHasKey( 'crossorigin', $attr, 'Script should have crossorigin attribute.' );

		$this->assertStringStartsWith( 'https://cdn.jsdelivr.net', $attr['src'], 'Script src should start with CDN URL.' );
		$this->assertStringStartsWith( 'sha384-', $attr['integrity'], 'Script integrity should start with sha384-.' );
		$this->assertEquals( 'anonymous', $attr['crossorigin'], 'Script crossorigin should be anonymous.' );
	}

	/**
	 * Test that script modules and the import map get rewritten when jsDelivr
	 * knows the hash of the file.
	 *
	 * The resulting URLs are not asserted on purpose, jsDelivr may resolve a
	 * file to a different tag or repository.
	 */
	public function test_core_script_module(): void {

		$this->skip_cdn_detection_tests();

		remove_action( 'wp_footer', 'the_block_template_skip_link' );
		remove_action( 'wp_head', 'print_emoji_styles' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );

		// Arrange: Register and enqueue a test script
		add_action(
			'wp_enqueue_scripts',
			function (): void {

				wp_enqueue_script_module(
					'block/navigation/view',
					'http://example.org/wp-includes/js/dist/script-modules/block-library/navigation/view.min.js',
					[ '@wordpress/interactivity' ]
				);
			}
		);

		// // Act: Trigger the wp_enqueue_scripts action
		ob_start();
		do_action( 'wp_head' );
		$head_html = ob_get_clean();

		ob_start();
		do_action( 'wp_footer' );
		$footer_html = ob_get_clean();

		$link = $this->find_link_by_href( $head_html, 'https://cdn.jsdelivr.net' );

		$this->assertInstanceOf( 'WP_HTML_Tag_Processor', $link );
		$this->assertEquals( 'anonymous', $link->get_attribute( 'crossorigin' ) );
		$this->assertEquals( 'preconnect', $link->get_attribute( 'rel' ) );

		// Initialise the processor with the HTML string.
		$p          = new \WP_HTML_Tag_Processor( $footer_html );
		$import_map = '';

		// Loop through every tag until we find the import map.
		while ( $p->next_tag() ) {

			if ( 'SCRIPT' === $p->get_tag() &&
				'wp-importmap' === $p->get_attribute( 'id' )
			) {
				$import_map = $p->get_modifiable_text();
				continue;
			}
		}

		try {
			$decoded = json_decode( $import_map, true, 512, JSON_THROW_ON_ERROR );
			$this->assertIsArray( $decoded ); // sanity check
		} catch ( JsonException $e ) {
			$this->fail( $e->getMessage() );
		}

		$this->assertArrayHasKey( 'imports', $decoded, 'Import map should have imports array.' );
		$this->assertArrayHasKey( 'integrity', $decoded, 'Import map should have integrity array.' );
		$this->assertArrayHasKey( '@wordpress/interactivity', $decoded['imports'], 'Import map should have @wordpress/interactivity.' );

		$interactivity_src = $decoded['imports']['@wordpress/interactivity'];
		$this->assertStringStartsWith(
			'https://cdn.jsdelivr.net',
			$interactivity_src,
			'interactivity src is CDN.'
		);
		$this->assertArrayHasKey(
			$interactivity_src,
			$decoded['integrity'],
			'interactivity src not in integrity.'
		);
		$this->assertStringStartsWith(
			'sha384-',
			$decoded['integrity'][ $interactivity_src ],
			'interactivity integrity should start with sha384-.'
		);
	}

	/**
	 * Finds a<link> tag with a specific href value.
	 *
	 * @param string $html   The HTML content to parse.
	 * @param string $href   The href value to search for.
	 * @return WP_HTML_Tag_Processor|false The processor instance positioned at the tag, or false if not found.
	 */
	public static function find_link_by_href( string $html, string $href ) {
		$p = new WP_HTML_Tag_Processor( $html );

		// Loop through all LINK tags in the document
		while ( $p->next_tag( array( 'tag_name' => 'LINK' ) ) ) {
			// get_attribute() returns the value as a string, or null if missing.
			// We use strict comparison to ensure an exact match.
			if ( $href === $p->get_attribute( 'href' ) ) {
				return $p;
			}
		}

		return false;
	}
}
