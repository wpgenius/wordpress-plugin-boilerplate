<?php
/**
 * The public items route: who may call it, what it returns, its limits.
 *
 * @package WPGenius\MyPlugin
 */

namespace WPGenius\MyPlugin\Tests\Integration;

use WPGenius\MyPlugin\PostTypes\Example;
use WPGenius\MyPlugin\Rest;

/**
 * REST route GET /items.
 */
class RestTest extends \WP_UnitTestCase {

	/**
	 * Three published items and one draft, and a fresh REST server.
	 */
	public function set_up() {
		parent::set_up();
		self::factory()->post->create_many( 3, array( 'post_type' => Example::NAME ) );
		self::factory()->post->create(
			array(
				'post_type'   => Example::NAME,
				'post_status' => 'draft',
				'post_title'  => 'Secret draft',
			)
		);

		$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reset between tests.
		rest_get_server();
	}

	/**
	 * Drop the REST server so the next test starts clean.
	 */
	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reset between tests.
		parent::tear_down();
	}

	/**
	 * Call GET /items as a visitor (no login, no nonce).
	 *
	 * @param array<string, mixed> $params Query parameters.
	 * @return \WP_REST_Response
	 */
	private function get_items( array $params = array() ) {
		wp_set_current_user( 0 );
		$request = new \WP_REST_Request( 'GET', '/' . Rest::ROUTE_NAMESPACE . '/items' );
		$request->set_query_params( $params );
		return rest_get_server()->dispatch( $request );
	}

	public function test_visitors_can_read_published_items_only() {
		$response = $this->get_items();
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 3, $data['items'] );
		$this->assertNotContains( 'Secret draft', wp_list_pluck( $data['items'], 'title' ) );
		$this->assertStringNotContainsString( 'Secret draft', $data['html'] );
	}

	public function test_pages_report_whether_there_are_more() {
		$this->assertTrue( $this->get_items( array( 'per_page' => 2 ) )->get_data()['has_more'] );
		$this->assertFalse(
			$this->get_items(
				array(
					'per_page' => 2,
					'page'     => 2,
				)
			)->get_data()['has_more']
		);
	}

	public function test_default_item_html_is_unchanged_by_the_filter() {
		// One item with a featured image (a 1x1 PNG), so the <img> attributes are covered too.
		$file = get_temp_dir() . 'myplugin-item-' . wp_generate_password( 8, false ) . '.png';
		file_put_contents( $file, hex2bin( '89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63fccfc0500f000485018084a98c210000000049454e44ae426082' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Test fixture.
		$image = self::factory()->attachment->create_upload_object( $file );
		$post  = self::factory()->post->create(
			array(
				'post_type'  => Example::NAME,
				'post_title' => 'Tom & Jerry "quoted"',
			)
		);
		set_post_thumbnail( $post, $image );

		$data     = $this->get_items( array( 'per_page' => 10 ) )->get_data();
		$expected = '';
		foreach ( $data['items'] as $item ) {
			$expected .= Rest::render_template( 'item.php', array( 'post' => get_post( $item['id'] ) ) );
		}

		$this->assertStringContainsString( '<img', $data['html'] );
		$this->assertSame( $expected, $data['html'] );
	}

	public function test_an_unescaped_theme_template_is_filtered() {
		$template = get_temp_dir() . 'myplugin-item-' . wp_generate_password( 8, false ) . '.php';
		file_put_contents( $template, '<article class="myplugin-item"><script>alert(1)</script><a href="#" onclick="alert(2)"><?php echo $args[\'post\']->post_title; ?></a></article>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Test fixture.
		self::factory()->post->create(
			array(
				'post_type'  => Example::NAME,
				'post_title' => '<img src="x" onerror="alert(3)">Title',
			)
		);
		$override = static function ( $file, $name ) use ( $template ) {
			return 'item.php' === $name ? $template : $file;
		};
		add_filter( 'myplugin_template', $override, 10, 2 );

		$html = $this->get_items( array( 'per_page' => 10 ) )->get_data()['html'];
		remove_filter( 'myplugin_template', $override, 10 );

		$this->assertStringContainsString( 'class="myplugin-item"', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'onclick', $html );
		$this->assertStringNotContainsString( 'onerror', $html );
	}

	public function test_asking_for_too_many_items_is_refused() {
		$response = $this->get_items( array( 'per_page' => Example::MAX_PER_PAGE + 1 ) );

		$this->assertSame( 400, $response->get_status() );
	}
}
