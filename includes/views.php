<?php
/**
 * Notification management.
 *
 * @package Xenbel
 */
namespace Xenbel\Notifications;
defined( 'ABSPATH' ) || exit;

function notifications( $forms, $d, $names, $batch ) {
	$rows = overview( $forms, $d );
	echo '<form class="xenbel-nm-filters" method="get">';
	hidden( 'page', 'xenbel-notification-manager' );
	hidden( 'tab', 'notifications' );
	hidden( 'batch', $batch );
	hidden( 'person', query_value( 'person' ) );
	echo '<label class="xenbel-nm-search">' . esc_html( __( 'Search', 'xenbel-notification-manager' ) ) . ' <input type="search" name="q" value="' . esc_attr( query_value( 'q' ) ) . '"></label> ';
	choose( __( 'Form', 'xenbel-notification-manager' ), 'fid', array( '' => __( 'All', 'xenbel-notification-manager' ) ) + $names, query_value( 'fid' ) );
	choose(
		__( 'Form status', 'xenbel-notification-manager' ),
		'form_state',
		array(
			''         => __( 'All', 'xenbel-notification-manager' ),
			'active'   => __( 'Active', 'xenbel-notification-manager' ),
			'inactive' => __( 'Inactive', 'xenbel-notification-manager' ),
		),
		query_value( 'form_state' )
	);
	choose(
		__( 'Notification status', 'xenbel-notification-manager' ),
		'state',
		array(
			''         => __( 'All', 'xenbel-notification-manager' ),
			'enabled'  => __( 'Enabled', 'xenbel-notification-manager' ),
			'disabled' => __( 'Disabled', 'xenbel-notification-manager' ),
		),
		query_value( 'state' )
	);
	choose( __( 'Sort', 'xenbel-notification-manager' ), 'sort', array_combine( array( 'form', 'name', 'event', 'state', 'type', 'to', 'from', 'reply', 'cc', 'bcc', 'subject' ), columns() ), query_value( 'sort' ) );
	choose(
		__( 'Order', 'xenbel-notification-manager' ),
		'order',
		array(
			'asc'  => __( 'Ascending', 'xenbel-notification-manager' ),
			'desc' => __( 'Descending', 'xenbel-notification-manager' ),
		),
		query_value( 'order' )
	);
	finish( __( 'Filter', 'xenbel-notification-manager' ) );
	echo '<div class="xenbel-nm-tools">';
	link( url( 'notifications' ), __( 'Reset filters', 'xenbel-notification-manager' ) );
	if ( ! $rows ) {
		echo '</div><p>' . esc_html( __( 'No matching notifications.', 'xenbel-notification-manager' ) ) . '</p>';
		return;
	}
	if ( empty( get_option( 'xenbel_nm_settings' )['noexport'] ) ) {
		start( 'export' );
		finish( __( 'Export filtered CSV', 'xenbel-notification-manager' ), true );
	}
	$page = max( 1, (int) query_value( 'pg', 1 ) );
	echo '<form id="xenbel-nm-bulk" method="post">';
	hidden( 'xenbel_nm_nonce', wp_create_nonce( 'xenbel_nm_status' ) );
	hidden( 'op', 'status' );
	choose(
		__( 'Selected rows', 'xenbel-notification-manager' ),
		'state',
		array(
			'enable'  => __( 'Enable', 'xenbel-notification-manager' ),
			'disable' => __( 'Disable', 'xenbel-notification-manager' ),
		)
	);
	finish( __( 'Preview status changes', 'xenbel-notification-manager' ) );
	echo '</div><div class="xenbel-nm-scroll" tabindex="0" role="region" aria-label="' . esc_attr( __( 'Notification list', 'xenbel-notification-manager' ) ) . '"><table class="widefat xenbel-nm-list"><thead><tr>';
	$headers = columns();
	foreach ( array( __( 'Actions', 'xenbel-notification-manager' ), $headers[0], $headers[1], $headers[4], $headers[6] ) as $head ) {
		echo '<th scope="col">' . esc_html( $head ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( array_slice( $rows, ( $page - 1 ) * 15, 15, true ) as $key => list($row, $n) ) {
		list($fid, $nid) = explode( '/', $key );
		echo '<tr><td><label><input type="checkbox" form="xenbel-nm-bulk" name="keys[]" value="' . esc_attr( $key ) . '">' . esc_html( $key ) . '</label><br>';
		native_link( $fid, $nid );
		echo '<details><summary>' . esc_html( __( 'Edit or test', 'xenbel-notification-manager' ) ) . '</summary>';
		$params = compact( 'key' );
		foreach ( fields( $n ) as $k => $v ) {
			if ( str_starts_with( $k, 'route' ) || ! simple( $k, $v ) || ( 'to' === $k && isset( $d['links'][ $key ] ) ) ) {
				continue;
			}
			start( 'edit', $params + array( 'field' => $k ) );
			input( $k, 'value', $v );
			finish( __( 'Preview edit', 'xenbel-notification-manager' ), true );
		}
		if ( isset( $d['links'][ $key ] ) && can_view_directory( $d ) ) {
			start( 'unlink', $params + array( 'person' => $d['links'][ $key ] ) );
			finish( __( 'Unlink and retain address', 'xenbel-notification-manager' ), true );
		} elseif ( 'email' === kind( $n ) && email( $n['to'] ?? '' ) && $d['people'] ) {
			start( 'bind', $params );
			choose( __( 'Recipient', 'xenbel-notification-manager' ), 'person', array_map( fn( $r )=>$r['name'] . ' / ' . $r['slug'], $d['people'] ) );
			finish( __( 'Preview link', 'xenbel-notification-manager' ), true );
		}
		start( 'test', $params );
		input( __( 'Test address', 'xenbel-notification-manager' ), 'email', '', 'email' );
		finish( __( 'Preview test', 'xenbel-notification-manager' ), true );
		echo '</details></td>';
		echo '<td><strong>' . esc_html( $row[0] ) . '</strong><br><span class="xenbel-nm-state ' . esc_attr( active( $n ) ? 'xenbel-nm-enabled' : 'xenbel-nm-disabled' ) . '">' . esc_html( $row[3] ) . '</span></td>';
		echo '<td><strong>' . esc_html( $row[1] ) . '</strong><div class="xenbel-nm-event">' . esc_html( $row[2] ) . '</div><span class="xenbel-nm-caption">' . esc_html( $headers[10] ) . '</span>' . esc_html( $row[10] ) . '</td>';
		echo '<td><strong>' . esc_html( $row[4] ) . '</strong>';
		foreach ( array( 5, 8, 9, 6, 7 ) as $index ) {
			if ( 6 === $index ) {
				echo '</td><td>';
			}
			if ( '' !== trim( $row[ $index ] ) ) {
				echo '<span class="xenbel-nm-caption">' . esc_html( $headers[ $index ] ) . '</span>' . esc_html( $row[ $index ] );
			}
		}
		echo '</td>';
		echo '</tr>';
	}
	echo '</tbody></table></div><div class="xenbel-nm-pages">';
	for ( $i = 1;$i <= ceil( count( $rows ) / 15 );$i++ ) {
		echo ' ';
		echo '<a href="' . esc_url( add_query_arg( 'pg', $i ) ) . '" ' . ( $i === $page ? 'aria-current="page"' : '' ) . '>' . esc_html( __( 'Page', 'xenbel-notification-manager' ) . ' ' . $i ) . '</a>';
	}
	echo '</div>';
}
function recipients() {
	try {
		$d = permitted_directory();
	} catch ( \RuntimeException $error ) {
		echo '<p>' . esc_html( __( 'Full access to linked forms required.', 'xenbel-notification-manager' ) ) . '</p>';
		return;
	}
	echo '<p>' . esc_html( __( 'Link a single static To address from Edit or test. Slugs are permanent. Unlink every use before deletion.', 'xenbel-notification-manager' ) ) . '</p>';
	$ids = \GFFormsModel::get_form_ids( null, false );
	foreach ( array( '' => array() ) + $d['people'] as $id => $r ) {
		echo '<section><h2>' . esc_html( $r['slug'] ?? __( 'New recipient', 'xenbel-notification-manager' ) ) . '</h2>';
		start( 'person', array( 'person' => $id ) );
		input( __( 'Display name', 'xenbel-notification-manager' ), 'name', $r['name'] ?? '' );
		if ( ! $id ) {
			input( __( 'Unique slug', 'xenbel-notification-manager' ), 'slug' );
		}
		input( __( 'Email', 'xenbel-notification-manager' ), 'email', $r['email'] ?? '', 'email' );
		finish( __( 'Preview recipient', 'xenbel-notification-manager' ) );
		if ( $id ) {
			$links = array_keys( $d['links'], $id, true );
			link( url( 'notifications', array( 'person' => $id ) ), __( 'Linked notifications', 'xenbel-notification-manager' ) . ' (' . count( $links ) . ')' );
			foreach ( $links as $key ) {
				echo '<div class="xenbel-nm-usage">';
				$pos = array_search( (string) (int) $key, array_map( 'strval', $ids ), true );
				echo ' ';
				link(
					url(
						'notifications',
						array(
							'person' => $id,
							'fid'    => (int) $key,
							'batch'  => 1 + intdiv( (int) $pos, 50 ),
						)
					),
					$key
				);
				start(
					'unlink',
					array(
						'key'    => $key,
						'person' => $id,
					)
				);
				finish( __( 'Unlink and retain address', 'xenbel-notification-manager' ), true );
				echo '</div>';
			}
			if ( ! $links ) {
				start( 'delete', array( 'person' => $id ) );
				finish( __( 'Delete unused recipient', 'xenbel-notification-manager' ), true );
			}
		}
		echo '</section>';
	}
}
function replacement( $names ) {
	echo '<p>' . esc_html( __( 'Replace exact addresses or domains in this group. Text changes skip markup and merge tags. Review each match.', 'xenbel-notification-manager' ) ) . '</p>';
	start( 'replace' );
	choose(
		__( 'Match', 'xenbel-notification-manager' ),
		'mode',
		array(
			'email'  => __( 'Email', 'xenbel-notification-manager' ),
			'domain' => __( 'Domain', 'xenbel-notification-manager' ),
		)
	);
	input( __( 'Find', 'xenbel-notification-manager' ), 'old' );
	input( __( 'Replace with', 'xenbel-notification-manager' ), 'new' );
	echo '<fieldset><legend>' . esc_html( __( 'Forms', 'xenbel-notification-manager' ) ) . '</legend>';
	foreach ( $names as $id => $name ) {
		check( $name, 'forms[]', $id );
	}
	echo '</fieldset><fieldset><legend>' . esc_html( __( 'Fields', 'xenbel-notification-manager' ) ) . '</legend>';
	foreach ( array( 'to', 'from', 'replyTo', 'routing', 'cc', 'bcc', 'subject', 'message' ) as $k ) {
		check( $k, 'fields[]', $k, 'to' === $k );
	}
	echo '</fieldset>';
	finish( __( 'Preview replacement', 'xenbel-notification-manager' ) );
}
function settings() {
	$s = get_option( 'xenbel_nm_settings', array() );
	echo '<p>' . esc_html( __( 'Only the latest batch can be undone. Default retention is 24 hours. Deactivation clears recovery data. Uninstall keeps recipients and settings unless removal is selected. Native forms remain intact.', 'xenbel-notification-manager' ) ) . '</p>';
	start( 'settings' );
	choose(
		__( 'Hours for new snapshots', 'xenbel-notification-manager' ),
		'hours',
		array(
			1  => 1,
			24 => 24,
			72 => 72,
		),
		$s['hours'] ?? 24
	);
	check( __( 'Disable CSV export', 'xenbel-notification-manager' ), 'noexport', 1, ! empty( $s['noexport'] ) );
	check( __( 'Remove directory and settings on uninstall', 'xenbel-notification-manager' ), 'remove', 1, ! empty( $s['remove'] ) );
	finish( __( 'Save settings', 'xenbel-notification-manager' ) );
	echo '<section class="xenbel-nm-support"><h2>' . esc_html__( 'Support', 'xenbel-notification-manager' ) . '</h2>';
	echo '<p>' . esc_html__( 'Contact the developer with a question or report a reproducible issue on GitHub. GitHub issues are public. Leave out site credentials, email addresses and form entries.', 'xenbel-notification-manager' ) . '</p>';
	echo '<div><a rel="noreferrer" href="' . esc_url( 'https://xenbel.com/contact/' ) . '">' . esc_html__( 'Contact the developer', 'xenbel-notification-manager' ) . '</a>';
	echo '<a rel="noreferrer" href="' . esc_url( 'https://github.com/XenMars/xenbel-notification-manager-for-gravity-forms/issues' ) . '">' . esc_html__( 'GitHub Issues', 'xenbel-notification-manager' ) . '</a></div></section>';
}
function metric( $destination, $label, $count, $type = '' ) {
	echo '<a class="xenbel-nm-metric ' . esc_attr( $type ) . '" href="' . esc_url( $destination ) . '"><span>' . esc_html( $label ) . '</span><strong>' . esc_html( number_format_i18n( $count ) ) . '</strong></a>';
}
function screen() {
	if ( ! allowed() ) {
		return;
	}
	$tabs                        = array(
		'dashboard'     => __( 'Dashboard', 'xenbel-notification-manager' ),
		'notifications' => __( 'Notifications', 'xenbel-notification-manager' ),
		'recipients'    => __( 'Recipients', 'xenbel-notification-manager' ),
		'replace'       => __( 'Search & Replace', 'xenbel-notification-manager' ),
		'health'        => __( 'Health Check', 'xenbel-notification-manager' ),
		'settings'      => __( 'Settings', 'xenbel-notification-manager' ),
	);
	$tab                         = query_value( 'tab', 'dashboard' );
	list($forms, $batch, $pages) = scope();
	$names                       = array();
	foreach ( $forms as $f ) {
		$names[ $f['id'] ] = $f['title'] . ' #' . $f['id'];
	}
	$d = directory();
	if ( ! can_view_directory( $d ) ) {
		$d['people'] = array();
	}
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'dashboard';
	}
	$icons = array(
		'dashboard'     => 'dashboard',
		'notifications' => 'email-alt',
		'recipients'    => 'groups',
		'replace'       => 'search',
		'health'        => 'heart',
		'settings'      => 'admin-settings',
	);
	echo '<div class="wrap xenbel-nm gform-admin">';
	// Let the host render its own unmodified masthead when available.
	if ( is_callable( array( 'GFCommon', 'gf_header' ) ) ) {
		\GFCommon::gf_header();
	}
	echo '<div class="gform-settings__wrapper xenbel-nm-layout"><nav class="gform-settings__navigation xenbel-nm-tabs" aria-label="' . esc_attr__( 'Notification Manager', 'xenbel-notification-manager' ) . '">';
	foreach ( $tabs as $slug => $title ) {
		echo '<a ' . ( $slug === $tab ? 'class="active" aria-current="page"' : '' ) . ' href="' . esc_url( url( $slug, array( 'batch' => $batch ) ) ) . '"><span aria-hidden="true" class="icon dashicons dashicons-' . esc_attr( $icons[ $slug ] ) . '"></span><span>' . esc_html( $title ) . '</span></a>';
	}
	echo '</nav><div class="gform-settings__content xenbel-nm-main">';
	echo '<div class="gform-settings-panel xenbel-nm-panel"><header class="gform-settings-panel__header"><h1 class="gform-settings-panel__title"><span>' . esc_html__( 'Notification Manager', 'xenbel-notification-manager' ) . '</span> ' . esc_html( $tabs[ $tab ] ) . '</h1></header><div class="gform-settings-panel__content xenbel-nm-body">';
	preview( state() );
	$saved = get_option( 'xenbel_nm_undo' );
	if ( $saved && $saved['until'] > time() ) {
		start( 'undo' );
		wp_nonce_field( 'xenbel_nm_restore_' . digest( $saved ), 'restore', false );
		finish( __( 'Undo latest batch', 'xenbel-notification-manager' ), true );
	}
	if ( $pages > 1 ) {
		echo '<p>' . esc_html( __( 'Counts, filters, scan and export cover this group of up to 50 forms.', 'xenbel-notification-manager' ) ) . ' ';
		for ( $i = 1;$i <= $pages;$i++ ) {
			link(
				add_query_arg(
					array(
						'batch' => $i,
						'pg'    => 1,
					)
				),
				__( 'Group', 'xenbel-notification-manager' ) . ' ' . $i
			);
			echo ' ';
		}
		echo '</p>';
	}
	switch ( $tab ) {
		case 'notifications':
			notifications( $forms, $d, $names, $batch );
			break;
		case 'recipients':
			recipients();
			break;
		case 'replace':
			replacement( $names );
			break;
		case 'settings':
			settings();
			break;
		default:
			$levels   = array(
				'error'   => __( 'Errors', 'xenbel-notification-manager' ),
				'warning' => __( 'Warnings', 'xenbel-notification-manager' ),
				'info'    => __( 'Advisories', 'xenbel-notification-manager' ),
			);
			$counts   = array(
				'error'   => 0,
				'warning' => 0,
				'info'    => 0,
			);
			$enabled  = 0;
			$disabled = 0;
			$health   = 'health' === $tab;
			echo '<p>' . esc_html( __( 'Includes inactive forms, excludes trash. Notification state is independent of form status. Checks cannot verify mailbox existence or delivery.', 'xenbel-notification-manager' ) ) . '</p>';
			if ( ! $forms || $health ) {
				echo '<div class="xenbel-nm-health-actions">';
				if ( ! $forms ) {
					echo '<a class="gform-button gform-button--primary" href="' . esc_url( admin_url( 'admin.php?page=gf_new_form' ) ) . '">' . esc_html__( 'Create your first form', 'xenbel-notification-manager' ) . '</a>';
				}
				if ( $health ) {
					echo '<a class="gform-button gform-button--secondary" href="' . esc_url( url( 'health', array( 'batch' => $batch ) ) ) . '">' . esc_html__( 'Run again', 'xenbel-notification-manager' ) . '</a>';
				}
				echo '</div>';
			}
			foreach ( $forms as $f ) {
				foreach ( $f['notifications'] ?? array() as $n ) {
					if ( active( $n ) ) {
						++$enabled;
					} else {
						++$disabled;
					}
				}
				foreach ( audit( $f, $d ) as list($id, $level, $reason) ) {
					++$counts[ $level ];
					if ( ! $health || ( query_value( 'severity' ) && query_value( 'severity' ) !== $level ) ) {
						continue;
					}
					echo '<p class="xenbel-nm-finding"><span class="xenbel-nm-state xenbel-nm-' . esc_attr( $level ) . '">' . esc_html( $levels[ $level ] ) . '</span><strong>' . esc_html( $names[ $f['id'] ] . ( '' === $id ? '' : ' / ' . $id ) ) . '</strong><span>' . esc_html( $reason ) . '</span>';
					native_link( $f['id'], $id );
					echo '</p>';
				}
			}
			if ( 1 === $batch ) {
				$available = array_map( 'intval', \GFFormsModel::get_form_ids( null, false ) );
				foreach ( $d['links'] as $key => $person ) {
					if ( allowed( (int) $key ) && ! in_array( (int) $key, $available, true ) ) {
						++$counts['warning'];
						if ( $health && in_array( query_value( 'severity' ), array( '', 'warning' ), true ) ) {
									echo '<p>' . esc_html( $levels['warning'] . ' — ' . $key . ' ' . __( 'Linked form missing or trashed.', 'xenbel-notification-manager' ) ) . ' ';
									link( url( 'recipients' ), __( 'Review link', 'xenbel-notification-manager' ) );
									echo '</p>';
						}
					}
				}
			}
			if ( $health ) {
				if ( ! array_sum( $counts ) || ( query_value( 'severity' ) && empty( $counts[ query_value( 'severity' ) ] ) ) ) {
					echo '<p>' . esc_html( __( 'No findings.', 'xenbel-notification-manager' ) ) . '</p>';
				}
				break;
			}
			if ( $counts['error'] ) {
				echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Active notifications in this batch have configuration errors.', 'xenbel-notification-manager' ) . ' ';
				link(
					url(
						'health',
						array(
							'batch'    => $batch,
							'severity' => 'error',
						)
					),
					__( 'Review errors', 'xenbel-notification-manager' )
				);
				echo '</p></div>';
			}
			echo '<section class="xenbel-nm-overview"><h2>' . esc_html__( 'Forms and notifications', 'xenbel-notification-manager' ) . '</h2><div class="xenbel-nm-metrics">';
			$args = array( 'batch' => $batch );
			metric( url( 'dashboard', $args + array( 'list' => 1 ) ), __( 'Forms', 'xenbel-notification-manager' ), count( $forms ) );
			foreach ( array(
				'enabled'  => $enabled,
				'disabled' => $disabled,
			) as $key => $count ) {
				metric( url( 'notifications', $args + array( 'state' => $key ) ), ( 'enabled' === $key ? __( 'Enabled', 'xenbel-notification-manager' ) : __( 'Disabled', 'xenbel-notification-manager' ) ), $count, 'xenbel-nm-' . $key );
			}
			metric( url( 'recipients' ), __( 'Recipients', 'xenbel-notification-manager' ), count( $d['people'] ) );
			echo '</div></section><section class="xenbel-nm-overview"><h2>' . esc_html__( 'Health Check', 'xenbel-notification-manager' ) . '</h2><div class="xenbel-nm-metrics">';
			foreach ( $counts as $key => $count ) {
				metric( url( 'health', $args + array( 'severity' => $key ) ), $levels[ $key ], $count, 'xenbel-nm-' . $key );
			}
			echo '</div></section>';
			if ( query_value( 'list' ) ) {
				foreach ( $names as $id => $name ) {
					echo '<p>';
					link( url( 'notifications', $args + array( 'fid' => $id ) ), $name );
					echo ' ';
					native_link( $id );
					echo '</p>';
				}
			}
	}
	echo '</div></div><p class="xenbel-nm-attribution">' . esc_html__( 'Xenbel Notification Manager for Gravity Forms is an independent add-on.', 'xenbel-notification-manager' ) . '</p></div></div></div>';
}
