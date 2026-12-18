const { test, expect, wp, wpEval } = require( './utils' );
const h = require( './helpers' );

const PAGE = '/wp-admin/tools.php?page=axle-runtime-doctor';
const NOTICE = { time: 1800000000, regressions: [ { id: 'php_memory', label: 'PHP memory', before: 'good', after: 'recommended', summary: 'Memory is tight' } ] };

test.describe( 'Axle Runtime Doctor: notice, cron lag, markers, settings snippets', () => {
	test.beforeAll( () => {
		h.installFixture();
	} );

	test.beforeEach( () => {
		h.reset();
	} );

	test.afterAll( () => {
		h.reset();
		wpEval( `@unlink( WPMU_PLUGIN_DIR . '/ard-e2e.php' );` );
	} );

	test( 'the regression notice shows on the Dashboard, not on Posts, and dismisses for the person who clicked', async ( { page } ) => {
		wp( 'option', 'update', 'axle_runtime_doctor_notice', JSON.stringify( NOTICE ), '--format=json' );

		await page.goto( '/wp-admin/edit.php' );
		await expect( page.locator( '.axle-runtime-doctor-notice' ) ).toHaveCount( 0 );

		await page.goto( '/wp-admin/index.php' );
		const notice = page.locator( '.axle-runtime-doctor-notice' );
		await expect( notice ).toBeVisible();
		await expect( notice ).toHaveClass( /is-dismissible/ );

		const saved = page.waitForRequest( ( request ) => request.url().includes( 'axle_runtime_doctor_dismiss' ) );
		await notice.locator( '.notice-dismiss' ).click();
		await saved;

		await page.goto( '/wp-admin/index.php' );
		await expect( page.locator( '.axle-runtime-doctor-notice' ) ).toHaveCount( 0 );
		expect( wp( 'user', 'meta', 'get', '1', 'axle_runtime_doctor_notice_dismissed' ) ).not.toBe( '' );
		// The alert itself is still there for the other managers.
		expect( JSON.parse( wp( 'option', 'get', 'axle_runtime_doctor_notice', '--format=json' ) ).regressions ).toHaveLength( 1 );
	} );

	test( 'cron lag is measured and shown by WP-CLI and as a check', async ( { page } ) => {
		wpEval( `( new \\AryanX\\Axle\\RuntimeDoctor\\CronLag() )->record( array( time() - 7200 => array( 'ard_e2e_hook' => array( 'k' => array() ) ) ), time() );` );

		const lag = JSON.parse( wp( 'axle-runtime-doctor', 'cron-lag', '--format=json' ) );
		expect( lag.events ).toBe( 1 );
		expect( lag.late ).toBe( 1 );
		expect( lag.hooks[ 0 ].hook ).toBe( 'ard_e2e_hook' );

		await page.goto( PAGE );
		const row = page.locator( '#ard-check-cron_lag' );
		await expect( row ).toContainText( 'Scheduled events wait too long', { timeout: 30_000 } );
		await expect( row ).toContainText( 'ard_e2e_hook' );
	} );

	test( 'a PHP version change between runs lands on the timeline', async ( { page } ) => {
		wp( 'option', 'update', 'axle_runtime_doctor_markers', JSON.stringify( { markers: { php: '5.6.0', server: 'old', object_cache: '', opcache: '1' }, logged: {} } ), '--format=json' );

		await page.goto( PAGE );
		await expect( page.locator( '.ard-summary' ) ).toBeVisible( { timeout: 30_000 } );

		const updates = JSON.parse( wp( 'axle-runtime-doctor', 'updates', '--format=json' ) );
		const php = updates.find( ( row ) => 'php' === row.type );
		expect( php ).toBeTruthy();
		expect( php.from ).toBe( '5.6.0' );
	} );

	test( 'a failing PHP setting shows the exact lines, and Test again runs the check', async ( { page } ) => {
		await page.goto( PAGE );
		await expect( page.locator( '.ard-summary' ) ).toBeVisible( { timeout: 30_000 } );
		wpEval( `
			$report = get_site_option( 'axle_runtime_doctor_report' );
			$report['results']['php_memory']['status']  = 'recommended';
			$report['results']['php_memory']['summary'] = 'Memory is tight';
			update_site_option( 'axle_runtime_doctor_report', $report );
		` );

		await page.goto( PAGE );
		const card = page.locator( '#ard-check-php_memory .ard-fix' );
		await card.locator( 'summary' ).click();
		await expect( card.locator( '.ard-snippet-table' ) ).toContainText( 'memory_limit' );
		await expect( card.locator( 'textarea.code' ).first() ).toHaveValue( /memory_limit = (256|512)M/ );

		await card.getByRole( 'button', { name: 'Test again after you applied it' } ).click();
		await expect( page.locator( '.ard-notice' ) ).toContainText( 'checked again' );
	} );
} );
