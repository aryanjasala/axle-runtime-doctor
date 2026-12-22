<?php
/**
 * Plugin bootstrap.
 *
 * @package AryanX\Axle\RuntimeDoctor
 */

namespace AryanX\Axle\RuntimeDoctor;

use AryanX\Axle\RuntimeDoctor\Admin\ComparePanel;
use AryanX\Axle\RuntimeDoctor\Admin\Notice;
use AryanX\Axle\RuntimeDoctor\Admin\Page;
use AryanX\Axle\RuntimeDoctor\Admin\PageCachePanel;
use AryanX\Axle\RuntimeDoctor\Admin\TimelinePanel;
use AryanX\Axle\RuntimeDoctor\Checks\Registry;
use AryanX\Axle\RuntimeDoctor\Cli\Command;
use AryanX\Axle\RuntimeDoctor\Compare\Direct;
use AryanX\Axle\RuntimeDoctor\Compare\Library;
use AryanX\Axle\RuntimeDoctor\Health\SiteHealth;
use AryanX\Axle\RuntimeDoctor\Timing\Confirm;
use AryanX\Axle\RuntimeDoctor\Timing\Loader;
use AryanX\Axle\RuntimeDoctor\Timing\Markers;
use AryanX\Axle\RuntimeDoctor\Timing\TimingAbilities;
use AryanX\Axle\RuntimeDoctor\Timing\Timings;
use AryanX\Axle\RuntimeDoctor\Timing\Updates;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the shared objects once and registers the services.
 */
final class Plugin {

	/**
	 * The running instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * The checks.
	 *
	 * @var Registry
	 */
	private Registry $registry;

	/**
	 * Host detection.
	 *
	 * @var Hosts
	 */
	private Hosts $hosts;

	/**
	 * Fix data.
	 *
	 * @var Fixes
	 */
	private Fixes $fixes;

	/**
	 * Front-end samples.
	 *
	 * @var Sampler
	 */
	private Sampler $sampler;

	/**
	 * Autoloaded options.
	 *
	 * @var Autoload
	 */
	private Autoload $autoload;

	/**
	 * Alerts.
	 *
	 * @var Alerts
	 */
	private Alerts $alerts;

	/**
	 * Snapshots.
	 *
	 * @var History
	 */
	private History $history;

	/**
	 * Runs the checks.
	 *
	 * @var Runner
	 */
	private Runner $runner;

	/**
	 * Times the key pages.
	 *
	 * @var Timings
	 */
	private Timings $timings;

	/**
	 * Reports kept for comparing.
	 *
	 * @var Library
	 */
	private Library $library;

	/**
	 * Starts the plugin. Runs on `plugins_loaded`.
	 */
	public static function boot(): void {
		if ( null === self::$instance ) {
			Probe::$booted  = microtime( true );
			self::$instance = new self();
			self::$instance->register();
		}
	}

	/**
	 * The running instance.
	 *
	 * @return Plugin|null
	 */
	public static function instance(): ?Plugin {
		return self::$instance;
	}

	/**
	 * Builds the shared objects.
	 */
	private function __construct() {
		$this->settings = new Settings();
		$this->registry = new Registry();
		$this->hosts    = new Hosts( $this->settings );
		$this->fixes    = new Fixes();
		$this->sampler  = new Sampler( $this->settings );
		$this->autoload = new Autoload();
		$this->alerts   = new Alerts( $this->settings );
		$this->history  = new History( $this->alerts );
		$this->library  = new Library();
		$this->timings  = new Timings( $this->settings, $this->alerts );
		$this->runner   = new Runner( $this->settings, $this->registry, $this->hosts, $this->sampler, $this->autoload, new PhpReleases(), $this->history );
	}

	/**
	 * Runs the checks, for other plugins and tests.
	 *
	 * @return Runner
	 */
	public function runner(): Runner {
		return $this->runner;
	}

	/**
	 * Times the key pages, for other plugins and tests.
	 *
	 * @return Timings
	 */
	public function timings(): Timings {
		return $this->timings;
	}

	/**
	 * Reports kept for comparing, for other plugins and tests.
	 *
	 * @return Library
	 */
	public function library(): Library {
		return $this->library;
	}

	/**
	 * Snapshots, for other plugins and tests.
	 *
	 * @return History
	 */
	public function history(): History {
		return $this->history;
	}

	/**
	 * Settings, for other plugins and tests.
	 *
	 * @return Settings
	 */
	public function settings(): Settings {
		return $this->settings;
	}

	/**
	 * Registers the services.
	 */
	private function register(): void {
		Probe::maybe_capture();
		PageCache\Tracer::maybe_start();

		$compare  = new ComparePanel( $this->history, $this->library );
		$cache    = new PageCachePanel( $this->fixes, $this->hosts );
		$confirm  = new Confirm( $this->settings );
		$timeline = new TimelinePanel( $this->timings, $confirm, $this->settings );
		$updates  = new Updates( $this->timings );
		$services = array(
			new Probe(),
			new CronLag(),
			$this->sampler,
			new Rest( $this->runner, $this->history ),
			new Scheduler( $this->runner, $this->timings ),
			new Page( $this->settings, $this->runner, $this->history, $this->fixes, $this->hosts, $this->autoload, $this->alerts, $this->registry, $compare, $cache, $timeline ),
			$compare,
			$cache,
			$timeline,
			$this->timings,
			$updates,
			new Markers( $updates ),
			new Loader( $this->settings ),
			new TimingAbilities( $this->timings, $confirm ),
			new Direct( $this->runner, $this->history ),
			new Notice( $this->alerts ),
			new SiteHealth( $this->runner, $this->history, $this->registry ),
			new Privacy( $this->settings ),
			new Abilities( $this->runner, $this->history, $this->fixes, $this->hosts, $this->autoload, $this->registry, $this->library ),
		);

		foreach ( $services as $service ) {
			$service->register();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'axle-runtime-doctor', new Command( $this->settings, $this->runner, $this->history, $this->fixes, $this->hosts, $this->autoload, $this->registry, $this->library, $this->timings, $confirm ) );
		}
	}
}
