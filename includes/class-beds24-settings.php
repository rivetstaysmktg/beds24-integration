<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_Settings
{

	public function __construct()
	{
		add_action('admin_menu', array($this, 'add_settings_page'));
		add_action('admin_init', array($this, 'register_settings'));
	}

	public function add_settings_page()
	{
		add_options_page(
			'Beds24 Integration Settings',
			'Beds24 Integration',
			'manage_options',
			'beds24-integration',
			array($this, 'render_settings_page')
		);
	}

	public function register_settings()
	{
		register_setting('beds24_settings_group', 'beds24_invite_code');
		register_setting('beds24_settings_group', 'beds24_refresh_token');

		// Setup a default cron token if not already exists
		if (!get_option('beds24_cron_token')) {
			update_option('beds24_cron_token', wp_generate_password(24, false));
		}

		add_settings_section(
			'beds24_main_section',
			'API Credentials',
			array($this, 'main_section_cb'),
			'beds24-integration'
		);

		add_settings_field(
			'beds24_invite_code',
			'Beds24 Invite Code',
			array($this, 'invite_code_cb'),
			'beds24-integration',
			'beds24_main_section'
		);

		add_settings_field(
			'beds24_refresh_token',
			'Beds24 Refresh Token',
			array($this, 'refresh_token_cb'),
			'beds24-integration',
			'beds24_main_section'
		);

		add_settings_field(
			'beds24_access_token',
			'Current Access Token',
			array($this, 'access_token_cb'),
			'beds24-integration',
			'beds24_main_section'
		);
	/* Account ID field removed */
	}

	public function main_section_cb()
	{
		echo '<p>Enter your Beds24 API credentials below. You can find these in your Beds24 Account settings.</p>';
	}

	public function invite_code_cb()
	{
		$code = get_option('beds24_invite_code');
		echo '<input type="password" name="beds24_invite_code" value="' . esc_attr($code) . '" class="regular-text" />';
		echo '<p class="description">Used for initial setup to generate refresh tokens.</p>';
	}

	public function refresh_token_cb()
	{
		$token = get_option('beds24_refresh_token');
		// If empty, check the rotation array
		if (empty($token)) {
			$tokens = get_option('beds24_refresh_tokens', array());
			$token = isset($tokens[0]) ? $tokens[0] : '';
		}
		echo '<input type="text" name="beds24_refresh_token" value="' . esc_attr($token) . '" class="regular-text" />';
		echo '<p class="description">Your primary refresh token. Generated automatically if Invite Code is used.</p>';
	}

	public function access_token_cb()
	{
		$token = get_option('beds24_access_token');
		$expires = get_option('beds24_token_expires');
		$status = ($token && $expires && time() < $expires) ? '<span style="color:green;">Active</span>' : '<span style="color:red;">Expired/None</span>';

		echo '<input type="text" value="' . esc_attr($token) . '" class="regular-text" readonly disabled />';
		echo '<p class="description">Status: ' . $status . '</p>';
	}


	public function render_settings_page()
	{
		if (!current_user_can('manage_options')) {
			return;
		}

		$cron_token = get_option('beds24_cron_token');
		$site_url = site_url();
?>
		<div class="wrap">
			<h1>Beds24 Integration Settings</h1>
			<form action="options.php" method="post">
				<?php
		settings_fields('beds24_settings_group');
		do_settings_sections('beds24-integration');
		submit_button('Save Credentials');
?>
			</form>
			
			<hr>

			<h2>Server Cron Setup</h2>
			<p>Set up these exact URLs in your server's Cron or Scheduled Tasks control panel (e.g. cPanel) to fetch updates automatically.</p>
			<p>We recommend setting these to run once per hour, or according to your needs.</p>
			
			<table class="form-table">
				<tr>
					<th><label>Sync Listings Command</label></th>
					<td>
						<input type="text" readonly class="large-text code" value="curl -s &quot;<?php echo esc_url($site_url . '/?beds24_cron=listings&token=' . $cron_token); ?>&quot; >/dev/null 2>&1">
						<p class="description">Syncs all properties, texts, and basic data.</p>
					</td>
				</tr>
				<tr>
					<th><label>Sync Images Command</label></th>
					<td>
						<input type="text" readonly class="large-text code" value="curl -s &quot;<?php echo esc_url($site_url . '/?beds24_cron=images&token=' . $cron_token); ?>&quot; >/dev/null 2>&1">
						<p class="description">Downloads missing property images into the WordPress Media Library.</p>
					</td>
				</tr>
				<tr>
					<th><label>Sync Availability Command</label></th>
					<td>
						<input type="text" readonly class="large-text code" value="curl -s &quot;<?php echo esc_url($site_url . '/?beds24_cron=availability&token=' . $cron_token); ?>&quot; >/dev/null 2>&1">
						<p class="description">Updates calendar inventory and availability status per room.</p>
					</td>
				</tr>
			</table>
			
			<hr>

			<h2>Manual Synchronization Tools</h2>
			<p>If you don't want to wait for the cron, you can force a sync instantly.</p>
			<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
				<input type="hidden" name="action" value="beds24_manual_sync" />
				<input type="hidden" name="sync_type" value="listings" />
				<?php wp_nonce_field('beds24_manual_sync_nonce', 'beds24_nonce'); ?>
				<?php submit_button('Sync Listings Now', 'secondary', 'submit', false); ?>
			</form>
			<br>
			<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
				<input type="hidden" name="action" value="beds24_manual_sync" />
				<input type="hidden" name="sync_type" value="images" />
				<?php wp_nonce_field('beds24_manual_sync_nonce', 'beds24_nonce'); ?>
				<?php submit_button('Sync Images Now', 'secondary', 'submit', false); ?>
			</form>
			<br>
			<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
				<input type="hidden" name="action" value="beds24_manual_sync" />
				<input type="hidden" name="sync_type" value="availability" />
				<?php wp_nonce_field('beds24_manual_sync_nonce', 'beds24_nonce'); ?>
				<?php submit_button('Sync Availability Now', 'secondary', 'submit', false); ?>
			</form>
		</div>
		<?php
	}
}
