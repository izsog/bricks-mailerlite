<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BML_Admin_Page {

	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'add_menu_page' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
	}

	public static function add_menu_page() {
		add_options_page(
			'Bricks MailerLite',
			'Bricks MailerLite',
			'manage_options',
			'bricks-mailerlite',
			[ __CLASS__, 'render_page' ]
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( $hook !== 'settings_page_bricks-mailerlite' ) {
			return;
		}

		wp_enqueue_style(
			'bml-admin',
			BML_PLUGIN_URL . 'assets/css/admin.css',
			[],
			BML_VERSION
		);

		wp_enqueue_script(
			'bml-admin',
			BML_PLUGIN_URL . 'assets/js/admin.js',
			[],
			BML_VERSION,
			true
		);

		wp_localize_script( 'bml-admin', 'bmlAdmin', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'bml_admin_nonce' ),
		] );
	}

	public static function render_page() {
		$has_api_key   = ! empty( get_option( 'bml_api_key', '' ) );
		$api_key_valid = get_option( 'bml_api_key_valid', false );
		$groups        = get_option( 'bml_groups', [] );
		$fields        = get_option( 'bml_subscriber_fields', [] );

		?>
		<div class="wrap">
			<h1>Bricks MailerLite</h1>

			<!-- API Key Section -->
			<div class="bml-card">
				<h2>API Kulcs</h2>
				<div class="bml-field-row">
					<input type="password" id="bml-api-key" class="regular-text" value="" placeholder="<?php echo $has_api_key ? 'API kulcs mentve — írd felül az újjal' : 'MailerLite API kulcs'; ?>" />
					<button type="button" id="bml-verify-btn" class="button button-primary">Ellenőrzés és mentés</button>
					<span id="bml-api-status" class="bml-badge <?php echo $api_key_valid ? 'bml-badge--success' : ( $has_api_key ? 'bml-badge--error' : '' ); ?>">
						<?php
						if ( $api_key_valid ) {
							echo 'Érvényes';
						} elseif ( $has_api_key ) {
							echo 'Érvénytelen';
						}
						?>
					</span>
					<span id="bml-verify-spinner" class="spinner"></span>
				</div>
				<div id="bml-verify-notice"></div>
			</div>

			<!-- Info Section -->
			<div class="bml-card" id="bml-info-section" style="<?php echo $api_key_valid ? '' : 'display:none'; ?>">
				<h2>Használat</h2>
				<p>Az API kulcs érvényes. A további beállítások a <strong>Bricks Builder</strong> form szerkesztőjében találhatók:</p>
				<ol>
					<li>Szerkeszd a formot a Bricks editorban</li>
					<li>Az <strong>Actions</strong> résznél add hozzá a <strong>MailerLite feliratkozás</strong> action-t</li>
					<li>A <strong>MailerLite</strong> control group-ban add meg a csoport ID-t és a mező hozzárendeléseket</li>
				</ol>
			</div>

			<!-- Groups Section -->
			<div class="bml-card" id="bml-groups-section" style="<?php echo $api_key_valid ? '' : 'display:none'; ?>">
				<h2>
					MailerLite csoportok
					<button type="button" id="bml-refresh-groups-btn" class="button button-secondary button-small">Frissítés</button>
					<span id="bml-refresh-spinner" class="spinner"></span>
				</h2>
				<p class="description">Másold ki a kívánt csoport ID-t és illeszd be a Bricks form MailerLite beállításainál.</p>
				<div id="bml-groups-list">
					<?php self::render_groups_list( $groups ); ?>
				</div>
			</div>

			<!-- Fields Section -->
			<div class="bml-card" id="bml-fields-section" style="<?php echo $api_key_valid ? '' : 'display:none'; ?>">
				<h2>Elérhető MailerLite mezők</h2>
				<p class="description">Ezek a mezők jelennek meg a Bricks form beállításoknál:</p>
				<ul class="bml-field-list">
					<li><strong>email</strong> (kötelező)</li>
					<?php foreach ( $fields as $field ) :
						if ( $field['key'] === 'email' ) continue;
					?>
						<li><code><?php echo esc_html( $field['key'] ); ?></code> — <?php echo esc_html( $field['name'] ); ?> (<?php echo esc_html( $field['type'] ); ?>)</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php
	}

	public static function render_groups_list( $groups ) {
		if ( empty( $groups ) ) {
			echo '<p class="bml-empty">Nincsenek csoportok, vagy még nem lettek lekérve.</p>';
			return;
		}

		echo '<table class="widefat bml-groups-table"><thead><tr><th>Csoport ID</th><th>Név</th><th>Feliratkozók</th></tr></thead><tbody>';
		foreach ( $groups as $group ) {
			printf(
				'<tr><td><code class="bml-copyable" title="Kattints a másoláshoz">%s</code></td><td>%s</td><td>%d</td></tr>',
				esc_html( $group['id'] ),
				esc_html( $group['name'] ),
				intval( $group['active_count'] )
			);
		}
		echo '</tbody></table>';
	}
}
