<?php
/**
 * Contenedor del plugin: crea y registra los módulos.
 *
 * @package GuiaViajero
 */

declare( strict_types = 1 );

namespace GuiaViajero;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;

	/** @var array<string, object> */
	private array $modules = array();

	public static function instance(): Plugin {
		return self::$instance ??= new self();
	}

	/**
	 * Módulo ya creado, por nombre corto (por ejemplo «fields»).
	 */
	public function get( string $name ): ?object {
		return $this->modules[ $name ] ?? null;
	}

	public function boot(): void {
		load_plugin_textdomain( 'guia-viajero', false, dirname( plugin_basename( GV_FILE ) ) . '/languages' );

		$this->modules = array(
			'migrator'  => new Upgrade\Migrator(),
			'content'   => new Content\PostTypes(),
			'termmeta'  => new Content\TermMeta(),
			'fields'    => new Fields\Registry(),
			'metabox'   => new Fields\MetaBox(),
			'featured'  => new Content\Featured(),
			'search'    => new Search\Query(),
			'templates' => new Frontend\Templates(),
			'head'      => new Seo\Head(),
			'schema'    => new Seo\Schema(),
			'sitemaps'  => new Seo\Sitemaps(),
			'redirects' => new Seo\Redirects(),
			'tracking'  => new Meta\Tracking(),
			'owners'    => new Auth\Owners(),
			'social'    => new Auth\Social(),
			'login'     => new Auth\LoginScreen(),
			'captcha'   => new Auth\Captcha(),
			'portal'    => new Portal\Portal(),
		);

		if ( is_admin() ) {
			$this->modules['menu']      = new Admin\Menu();
			$this->modules['dashboard'] = new Admin\Dashboard();
			$this->modules['list']      = new Admin\ListScreen();
			$this->modules['settings']  = new Admin\SettingsPages();
			$this->modules['access']    = new Auth\Settings();
		}

		foreach ( $this->modules as $module ) {
			if ( method_exists( $module, 'register' ) ) {
				$module->register();
			}
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'guia-viajero', Cli\Command::class );
		}
	}
}
