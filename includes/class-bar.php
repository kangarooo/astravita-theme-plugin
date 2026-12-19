<?php
defined( 'ABSPATH' ) || exit;

/**
 * The AstraVita bar, in the AstraVita theme's header design.
 *
 *   [logo ASTRA VITA pro] [search]   Home · Activity · Members · Groups · Theatre · …   [+] [chat] [bell] [avatar]
 *
 * - Shown on every site of the network, on wp-signup.php and on wp-login.php.
 *   Network-activated, so member site owners cannot remove it.
 * - Centre links: the main site's menu in location "AstraVita bar"
 *   (Appearance → Menus). Icon = CSS class on the menu item, e.g. "icon-theatre".
 *   Without a menu: BuddyPress activity / members / groups and the pages theatre,
 *   events, learn, votes and shop, when they exist.
 * - Messages and notifications counts refresh every 30 seconds (REST, no reload).
 * - Kids accounts (AstraVita ID) see only the theatre.
 */
final class AVTP_Bar {

	const HEIGHT = 64;

	/** 24×24 stroke icons. */
	const ICONS = array(
		'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
		'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
		'members'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c2.4 0 4 1.5 4.5 4"/>',
		'groups'   => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="12" cy="10" r="3"/><path d="M7 18c.9-2.2 2.8-3.4 5-3.4s4.1 1.2 5 3.4"/>',
		'theatre'  => '<path d="M4 4h16v6a8 8 0 0 1-16 0z"/><path d="M8.5 9h.01M15.5 9h.01"/><path d="M9 13c1.6 1.4 4.4 1.4 6 0"/>',
		'events'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'learn'    => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5"/>',
		'votes'    => '<path d="M4 11h16v9H4z"/><path d="M8 11l3-7 5 2-2 5"/>',
		'shop'     => '<path d="M4 7h16l-1.5 12h-13z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
		'site'     => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 3 2.5 15 0 18M12 3c-2.5 3-2.5 15 0 18"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'chat'     => '<path d="M4 5h16v11H9l-5 4z"/>',
		'bell'     => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
		'star'     => '<path d="M12 2l2.6 6.8L22 9.3l-5.6 4.6L18 21l-6-3.8L6 21l1.6-7.1L2 9.3l7.4-.5z"/>',
	);

	public static function init(): void {
		add_action( 'after_setup_theme', array( __CLASS__, 'register_menu' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
		add_action( 'wp_head', array( __CLASS__, 'offsets' ), 99 );
		add_action( 'login_head', array( __CLASS__, 'offsets' ), 99 );
		add_action( 'wp_footer', array( __CLASS__, 'render' ) );
		add_action( 'login_footer', array( __CLASS__, 'render' ), 99 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
	}

	public static function register_menu(): void {
		register_nav_menus( array( 'avid_bar' => 'AstraVita bar (top menu on every site)' ) );
	}

	/** Whether the bar is shown on this page; the AstraVita theme hides its own header when it is. */
	public static function active(): bool {
		return ! is_admin() && (bool) apply_filters( 'avtp_show_bar', true );
	}

	private static function is_kid(): bool {
		return class_exists( 'AVID_Kids' ) && AVID_Kids::is_kid();
	}

	private static function main_id(): int {
		return is_multisite() ? get_main_site_id() : get_current_blog_id();
	}

	private static function main_url( string $path = '/' ): string {
		return get_home_url( self::main_id(), $path );
	}

	public static function icon( string $name ): string {
		$paths = self::ICONS[ $name ] ?? self::ICONS['star'];
		return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
	}

	/* -------------------------------------------------------------- assets */

	public static function assets(): void {
		if ( ! self::active() ) {
			return;
		}
		wp_enqueue_style( 'avtp-bar', AVTP_URL . 'assets/bar.css', array(), AVTP_VERSION );
		if ( is_user_logged_in() && ! self::is_kid() ) {
			wp_enqueue_script( 'avtp-bar', AVTP_URL . 'assets/bar.js', array(), AVTP_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
			wp_localize_script(
				'avtp-bar',
				'AVTP',
				array(
					'counts'   => esc_url_raw( rest_url( 'avtp/v1/counts' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'interval' => (int) apply_filters( 'avtp_counts_interval', 30 ) * 1000,
				)
			);
		}
	}

	/** Push the page down by the bar height (plus the admin bar when it shows). */
	public static function offsets(): void {
		if ( ! self::active() ) {
			return;
		}
		$h   = self::HEIGHT;
		$top = is_admin_bar_showing() ? 32 : 0;
		printf(
			'<style id="avtp-offsets">html{margin-top:%1$dpx!important}#avtp-bar{top:%2$dpx}@media (max-width:782px){html{margin-top:%3$dpx!important}#avtp-bar{top:%4$dpx}}</style>' . "\n",
			$h + $top,
			$top,
			$h + ( $top ? 46 : 0 ),
			$top ? 46 : 0
		);
	}

	/* --------------------------------------------------------------- items */

	/** @return list<array{label:string,url:string,icon:string}> */
	public static function items(): array {
		if ( self::is_kid() ) {
			return array( array( 'label' => 'Theatre', 'url' => AVID_Kids::theatre_url(), 'icon' => 'theatre' ) );
		}
		$switched = is_multisite() && ! is_main_site();
		if ( $switched ) {
			switch_to_blog( self::main_id() );
		}
		$items     = array();
		$locations = get_nav_menu_locations();
		if ( ! empty( $locations['avid_bar'] ) ) {
			foreach ( (array) wp_get_nav_menu_items( $locations['avid_bar'] ) as $item ) {
				if ( (int) $item->menu_item_parent ) {
					continue;
				}
				$icon = 'star';
				foreach ( (array) $item->classes as $class ) {
					if ( str_starts_with( (string) $class, 'icon-' ) ) {
						$icon = substr( $class, 5 );
					}
				}
				$items[] = array( 'label' => $item->title, 'url' => $item->url, 'icon' => $icon );
			}
		} else {
			$items[] = array( 'label' => 'Home', 'url' => home_url( '/' ), 'icon' => 'home' );
			if ( function_exists( 'bp_is_active' ) ) {
				if ( bp_is_active( 'activity' ) && function_exists( 'bp_get_activity_directory_permalink' ) ) {
					$items[] = array( 'label' => 'Activity', 'url' => bp_get_activity_directory_permalink(), 'icon' => 'activity' );
				}
				if ( function_exists( 'bp_get_members_directory_permalink' ) ) {
					$items[] = array( 'label' => 'Members', 'url' => bp_get_members_directory_permalink(), 'icon' => 'members' );
				}
				if ( bp_is_active( 'groups' ) && function_exists( 'bp_get_groups_directory_permalink' ) ) {
					$items[] = array( 'label' => 'Groups', 'url' => bp_get_groups_directory_permalink(), 'icon' => 'groups' );
				}
			}
			$theatre = class_exists( 'AVID_Settings' ) ? trim( (string) AVID_Settings::get( 'kids_theatre_path' ), '/' ) : 'theatre';
			$pages   = array(
				$theatre => array( 'Theatre', 'theatre' ),
				'events' => array( 'Events', 'events' ),
				'learn'  => array( 'Learn', 'learn' ),
				'votes'  => array( 'Votes', 'votes' ),
				'shop'   => array( 'Shop', 'shop' ),
			);
			foreach ( $pages as $slug => $info ) {
				$page = $slug ? get_page_by_path( $slug ) : null;
				if ( $page && 'publish' === $page->post_status ) {
					$items[] = array( 'label' => $info[0], 'url' => get_permalink( $page ), 'icon' => $info[1] );
				}
			}
		}
		if ( $switched ) {
			restore_current_blog();
		}
		return (array) apply_filters( 'avtp_bar_items', $items );
	}

	/* -------------------------------------------------------------- counts */

	/** @return array{messages:int,notifications:int} */
	public static function counts( int $user_id ): array {
		$bp = function_exists( 'bp_is_active' );
		return array(
			'messages'      => $bp && bp_is_active( 'messages' ) && function_exists( 'messages_get_unread_count' ) ? (int) messages_get_unread_count( $user_id ) : -1,
			'notifications' => $bp && bp_is_active( 'notifications' ) && function_exists( 'bp_notifications_get_unread_notification_count' ) ? (int) bp_notifications_get_unread_notification_count( $user_id ) : -1,
		);
	}

	public static function rest(): void {
		register_rest_route(
			'avtp/v1',
			'/counts',
			array(
				'methods'             => 'GET',
				'permission_callback' => 'is_user_logged_in',
				'callback'            => static function () {
					$response = rest_ensure_response( self::counts( get_current_user_id() ) );
					$response->header( 'Cache-Control', 'no-store' );
					return $response;
				},
			)
		);
	}

	/* -------------------------------------------------------------- render */

	private static function profile_url( int $user_id ): string {
		if ( function_exists( 'bp_members_get_user_url' ) ) {
			return bp_members_get_user_url( $user_id );
		}
		if ( function_exists( 'bp_core_get_user_domain' ) ) {
			return bp_core_get_user_domain( $user_id );
		}
		return get_admin_url( self::main_id(), 'profile.php' );
	}

	private static function badge( string $kind, int $count ): string {
		return sprintf( '<span class="avtp-badge" data-avtp-count="%s"%s>%s</span>', esc_attr( $kind ), $count > 0 ? '' : ' hidden', $count > 99 ? '99+' : (int) $count );
	}

	private static function current_url(): string {
		$host = (string) ( $_SERVER['HTTP_HOST'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return set_url_scheme( '//' . $host . $uri );
	}

	public static function render(): void {
		if ( ! self::active() ) {
			return;
		}
		$current = self::current_url();
		$kid     = self::is_kid();
		$nav     = '';
		foreach ( self::items() as $i => $item ) {
			$url    = (string) $item['url'];
			$active = 0 === $i && ! $kid ? untrailingslashit( strtok( $current, '?' ) ) === untrailingslashit( $url ) : str_starts_with( $current, $url );
			$nav   .= sprintf(
				'<a href="%s" title="%s"%s>%s<span>%s</span></a>',
				esc_url( $url ),
				esc_attr( $item['label'] ),
				$active ? ' class="is-active" aria-current="page"' : '',
				self::icon( (string) $item['icon'] ),
				esc_html( $item['label'] )
			);
		}

		echo '<nav id="avtp-bar" aria-label="AstraVita">';
		echo '<div class="avtp-side">';
		printf(
			'<a class="avtp-brand" href="%s" rel="home"><img src="%s" alt="" width="34" height="34"><span>ASTRA VITA<small>pro</small></span></a>',
			esc_url( $kid ? AVID_Kids::theatre_url() : self::main_url() ),
			esc_url( AVTP_URL . 'assets/img/mark-simple.svg' )
		);
		if ( ! $kid ) {
			printf(
				'<form class="avtp-search" role="search" method="get" action="%s">%s<input type="search" name="s" placeholder="%s" aria-label="%s"></form>',
				esc_url( self::main_url() ),
				self::icon( 'search' ), // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG.
				esc_attr( 'Search AstraVita' ),
				esc_attr( 'Search AstraVita' )
			);
		}
		echo '</div>';
		echo '<div class="avtp-nav">' . $nav . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		echo '<div class="avtp-side avtp-right">';
		self::render_right( $kid );
		echo '</div></nav>';
	}

	private static function render_right( bool $kid ): void {
		if ( ! is_user_logged_in() ) {
			printf(
				'<a class="avtp-btn avtp-btn--ghost" href="%s">%s</a><a class="avtp-btn avtp-btn--gold" href="%s">%s</a>',
				esc_url( get_site_url( self::main_id(), 'wp-login.php', 'login' ) ),
				esc_html( 'Log in' ),
				esc_url( is_multisite() ? network_site_url( 'wp-signup.php' ) : wp_registration_url() ),
				esc_html( 'Join' )
			);
			return;
		}
		$user_id = get_current_user_id();
		$profile = self::profile_url( $user_id );

		if ( ! $kid ) {
			if ( is_multisite() && class_exists( 'AVID_Multisite' ) ) {
				$own = AVID_Multisite::own_site_id( $user_id );
				if ( $own ) {
					printf( '<a class="avtp-round" href="%s" title="%s">%s</a>', esc_url( get_home_url( $own, '/' ) ), esc_attr( 'My site' ), self::icon( 'site' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				} elseif ( AVID_Multisite::may_create_site( $user_id ) ) {
					echo '<details class="avtp-drop"><summary class="avtp-round" title="Create">' . self::icon( 'plus' ) . '</summary><div class="avtp-menu">' . AVID_Multisite::create_site_form() . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in create_site_form().
				}
			}
			$counts = self::counts( $user_id );
			if ( $counts['messages'] >= 0 ) {
				printf( '<a class="avtp-round" href="%s" title="%s">%s%s</a>', esc_url( trailingslashit( $profile ) . 'messages/' ), esc_attr( 'Messages' ), self::icon( 'chat' ), self::badge( 'messages', $counts['messages'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			if ( $counts['notifications'] >= 0 ) {
				printf( '<a class="avtp-round" href="%s" title="%s">%s%s</a>', esc_url( trailingslashit( $profile ) . 'notifications/' ), esc_attr( 'Notifications' ), self::icon( 'bell' ), self::badge( 'notifications', $counts['notifications'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}

		$user  = wp_get_current_user();
		$links = array();
		if ( ! $kid ) {
			$links[] = sprintf( '<a href="%s">%s</a>', esc_url( $profile ), esc_html( $user->display_name ) );
			$links[] = sprintf( '<a href="%s">%s</a>', esc_url( get_admin_url( self::main_id(), 'profile.php' ) ), esc_html( 'Settings & Smart-ID' ) );
		}
		$links[] = sprintf( '<a href="%s">%s</a>', esc_url( wp_logout_url( self::main_url() ) ), esc_html( 'Log out' ) );
		printf(
			'<details class="avtp-drop avtp-account"><summary title="%s">%s</summary><div class="avtp-menu">%s</div></details>',
			esc_attr( $user->display_name ),
			get_avatar( $user_id, 40, '', '' ),
			implode( '', $links ) // Escaped above.
		);
	}
}
