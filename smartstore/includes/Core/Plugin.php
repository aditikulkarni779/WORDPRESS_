<?php
/**
 * Plugin bootstrap and module loader.
 *
 * @package SmartStore\Core
 */

namespace SmartStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Central bootstrap. Verifies dependencies, loads translations, and
 * initializes each feature module. Feature modules are added here as
 * later phases implement them — this class stays a thin coordinator,
 * it does not contain feature logic itself.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Instantiated feature modules, keyed by short name.
	 *
	 * @var array<string, object>
	 */
	private array $modules = array();

	/**
	 * Returns the singleton instance, creating it on first call.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}

		return self::$instance;
	}

	/**
	 * Private constructor — use instance().
	 */
	private function __construct() {}

	/**
	 * Verifies dependencies and boots the plugin.
	 *
	 * @return void
	 */
	private function init(): void {
		if ( ! Dependencies::are_satisfied() ) {
			add_action( 'admin_notices', array( Dependencies::class, 'render_missing_woocommerce_notice' ) );
			return;
		}

		// Auto-updates replace plugin files without firing the activation
		// hook, so the version check must also run on normal page loads.
		Migrator::maybe_migrate();

		$this->load_textdomain();
		$this->load_modules();
	}

	/**
	 * Loads translation files.
	 *
	 * @return void
	 */
	private function load_textdomain(): void {
		load_plugin_textdomain(
			'smartstore',
			false,
			dirname( SMARTSTORE_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Instantiates each feature module.
	 *
	 * Populated incrementally as later phases add modules (product
	 * metadata, filtering, wishlist, compare, cart, inventory, admin,
	 * analytics, REST API). Empty for now — bootstrap only.
	 *
	 * @return void
	 */
	private function load_modules(): void {
		$this->modules['product_meta_admin']   = new \SmartStore\ProductMeta\AdminUI();
		$this->modules['product_meta_save']    = new \SmartStore\ProductMeta\SaveHandler();
		$this->modules['product_meta_display'] = new \SmartStore\ProductMeta\DisplayHandler();

		$this->modules['rest_api']                 = new \SmartStore\RestApi\RestApiBootstrap();
		$this->modules['filter_options']           = new \SmartStore\Filtering\FilterOptions();
		$this->modules['product_filter_shortcode'] = new \SmartStore\Frontend\ProductFilterShortcode();

		$this->modules['wishlist_button'] = new \SmartStore\Wishlist\WishlistButton();
		$this->modules['wishlist_page']   = new \SmartStore\Wishlist\WishlistPageShortcode();

		$this->modules['compare_button'] = new \SmartStore\Compare\CompareButton();
		$this->modules['compare_page']   = new \SmartStore\Compare\ComparePageShortcode();

		$this->modules['cart_assets'] = new \SmartStore\Cart\CartAssets();
		$this->modules['mini_cart']   = new \SmartStore\Cart\MiniCartShortcode();

		$this->modules['product_view_tracker'] = new \SmartStore\Analytics\ProductViewTracker();
		$this->modules['analytics_retention']  = new \SmartStore\Analytics\RetentionCron();

		if ( is_admin() ) {
			$this->modules['admin_menu'] = new \SmartStore\Admin\AdminMenu();
		}
	}

	/**
	 * Returns a loaded module by key.
	 *
	 * @param string $key Module key.
	 * @return object|null
	 */
	public function get_module( string $key ): ?object {
		return $this->modules[ $key ] ?? null;
	}
}
