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
	echo '<form class="xnm-filters" method="get">';
	hidden( 'page', 'xnm-manager' );
	hidden( 'tab', 'notifications' );
	hidden( 'batch', $batch );
	hidden( 'person', query_value( 'person' ) );
	echo '<label class="xnm-search">' . esc_html( __( 'Search', 'xenbel-notification-manager-for-gravity-forms' ) ) . ' <input type="search" name="q" value="' . esc_attr( query_value( 'q' ) ) . '"></label> ';
	choose( __( 'Form', 'xenbel-notification-manager-for-gravity-forms' ), 'fid', array( '' => __( 'All', 'xenbel-notification-manager-for-gravity-forms' ) ) + $names, query_value( 'fid' ) );
	choose(
		__( 'Form status', 'xenbel-notification-manager-for-gravity-forms' ),
		'form_state',
		array(
			''         => __( 'All', 'xenbel-notification-manager-for-gravity-forms' ),
			'active'   => __( 'Active', 'xenbel-notification-manager-for-gravity-forms' ),
			'inactive' => __( 'Inactive', 'xenbel-notification-manager-for-gravity-forms' ),
		),
		query_value( 'form_state' )
	);
	choose(
		__( 'Notification status', 'xenbel-notification-manager-for-gravity-forms' ),
		'state',
		array(
			''         => __( 'All', 'xenbel-notification-manager-for-gravity-forms' ),
			'enabled'  => __( 'Enabled', 'xenbel-notification-manager-for-gravity-forms' ),
			'disabled' => __( 'Disabled', 'xenbel-notification-manager-for-gravity-forms' ),
		),
		query_value( 'state' )
	);
	choose( __( 'Sort', 'xenbel-notification-manager-for-gravity-forms' ), 'sort', array_combine( array( 'form', 'name', 'event', 'state', 'type', 'to', 'from', 'reply', 'cc', 'bcc', 'subject' ), columns() ), query_value( 'sort' ) );
	choose(
		__( 'Order', 'xenbel-notification-manager-for-gravity-forms' ),
		'order',
		array(
			'asc'  => __( 'Ascending', 'xenbel-notification-manager-for-gravity-forms' ),
			'desc' => __( 'Descending', 'xenbel-notification-manager-for-gravity-forms' ),
		),
		query_value( 'order' )
	);
	finish( __( 'Filter', 'xenbel-notification-manager-for-gravity-forms' ) );
	echo '<div class="xnm-tools">';
	link( url( 'notifications' ), __( 'Reset filters', 'xenbel-notification-manager-for-gravity-forms' ) );
	if ( ! $rows ) {
		echo '</div><p>' . esc_html( __( 'No matching notifications.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
		return;
	}
	if ( empty( get_option( 'xenbel_nm_settings' )['noexport'] ) ) {
		start( 'export' );
		finish( __( 'Export filtered CSV', 'xenbel-notification-manager-for-gravity-forms' ), true );
	}
	$page = max( 1, (int) query_value( 'pg', 1 ) );
	echo '<form id="xnm-bulk" method="post">';
	hidden( 'xenbel_nm_nonce', wp_create_nonce( 'xenbel_nm_status' ) );
	hidden( 'op', 'status' );
	choose(
		__( 'Selected rows', 'xenbel-notification-manager-for-gravity-forms' ),
		'state',
		array(
			'enable'  => __( 'Enable', 'xenbel-notification-manager-for-gravity-forms' ),
			'disable' => __( 'Disable', 'xenbel-notification-manager-for-gravity-forms' ),
		)
	);
	finish( __( 'Preview status changes', 'xenbel-notification-manager-for-gravity-forms' ) );
	echo '</div><div class="xnm-scroll" tabindex="0" role="region" aria-label="' . esc_attr( __( 'Notification list', 'xenbel-notification-manager-for-gravity-forms' ) ) . '"><table class="widefat xnm-list"><thead><tr>';
	$headers = columns();
	foreach ( array( __( 'Actions', 'xenbel-notification-manager-for-gravity-forms' ), $headers[0], $headers[1], $headers[4], $headers[6] ) as $head ) {
		echo '<th scope="col">' . esc_html( $head ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( array_slice( $rows, ( $page - 1 ) * 15, 15, true ) as $key => list($row, $n) ) {
		list($fid, $nid) = explode( '/', $key );
		echo '<tr><td><label><input type="checkbox" form="xnm-bulk" name="keys[]" value="' . esc_attr( $key ) . '">' . esc_html( $key ) . '</label><br>';
		native_link( $fid, $nid );
		echo '<details><summary>' . esc_html( __( 'Edit or test', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</summary>';
		$params = compact( 'key' );
		foreach ( fields( $n ) as $k => $v ) {
			if ( str_starts_with( $k, 'route' ) || ! simple( $k, $v ) || ( 'to' === $k && isset( $d['links'][ $key ] ) ) ) {
				continue;
			}
			start( 'edit', $params + array( 'field' => $k ) );
			input( $k, 'value', $v );
			finish( __( 'Preview edit', 'xenbel-notification-manager-for-gravity-forms' ), true );
		}
		if ( isset( $d['links'][ $key ] ) && can_view_directory( $d ) ) {
			start( 'unlink', $params + array( 'person' => $d['links'][ $key ] ) );
			finish( __( 'Unlink and retain address', 'xenbel-notification-manager-for-gravity-forms' ), true );
		} elseif ( 'email' === kind( $n ) && email( $n['to'] ?? '' ) && $d['people'] ) {
			start( 'bind', $params );
			choose( __( 'Recipient', 'xenbel-notification-manager-for-gravity-forms' ), 'person', array_map( fn( $r )=>$r['name'] . ' / ' . $r['slug'], $d['people'] ) );
			finish( __( 'Preview link', 'xenbel-notification-manager-for-gravity-forms' ), true );
		}
		start( 'test', $params );
		input( __( 'Test address', 'xenbel-notification-manager-for-gravity-forms' ), 'email', '', 'email' );
		finish( __( 'Preview test', 'xenbel-notification-manager-for-gravity-forms' ), true );
		echo '</details></td>';
		echo '<td><strong>' . esc_html( $row[0] ) . '</strong><br><span class="xnm-state ' . esc_attr( active( $n ) ? 'xnm-enabled' : 'xnm-disabled' ) . '">' . esc_html( $row[3] ) . '</span></td>';
		echo '<td><strong>' . esc_html( $row[1] ) . '</strong><div class="xnm-event">' . esc_html( $row[2] ) . '</div><span class="xnm-caption">' . esc_html( $headers[10] ) . '</span>' . esc_html( $row[10] ) . '</td>';
		echo '<td><strong>' . esc_html( $row[4] ) . '</strong>';
		foreach ( array( 5, 8, 9, 6, 7 ) as $index ) {
			if ( 6 === $index ) {
				echo '</td><td>';
			}
			if ( '' !== trim( $row[ $index ] ) ) {
				echo '<span class="xnm-caption">' . esc_html( $headers[ $index ] ) . '</span>' . esc_html( $row[ $index ] );
			}
		}
		echo '</td>';
		echo '</tr>';
	}
	echo '</tbody></table></div><div class="xnm-pages">';
	for ( $i = 1;$i <= ceil( count( $rows ) / 15 );$i++ ) {
		echo ' ';
		echo '<a href="' . esc_url( add_query_arg( 'pg', $i ) ) . '" ' . ( $i === $page ? 'aria-current="page"' : '' ) . '>' . esc_html( __( 'Page', 'xenbel-notification-manager-for-gravity-forms' ) . ' ' . $i ) . '</a>';
	}
	echo '</div>';
}
function recipients() {
	try {
		$d = permitted_directory();
	} catch ( \RuntimeException $error ) {
		echo '<p>' . esc_html( __( 'Full access to linked forms required.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
		return;
	}
	echo '<p>' . esc_html( __( 'Link a single static To address from Edit or test. Slugs are permanent. Unlink every use before deletion.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
	$ids = \GFFormsModel::get_form_ids( null, false );
	foreach ( array( '' => array() ) + $d['people'] as $id => $r ) {
		echo '<section><h2>' . esc_html( $r['slug'] ?? __( 'New recipient', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</h2>';
		start( 'person', array( 'person' => $id ) );
		input( __( 'Display name', 'xenbel-notification-manager-for-gravity-forms' ), 'name', $r['name'] ?? '' );
		if ( ! $id ) {
			input( __( 'Unique slug', 'xenbel-notification-manager-for-gravity-forms' ), 'slug' );
		}
		input( __( 'Email', 'xenbel-notification-manager-for-gravity-forms' ), 'email', $r['email'] ?? '', 'email' );
		finish( __( 'Preview recipient', 'xenbel-notification-manager-for-gravity-forms' ) );
		if ( $id ) {
			$links = array_keys( $d['links'], $id, true );
			link( url( 'notifications', array( 'person' => $id ) ), __( 'Linked notifications', 'xenbel-notification-manager-for-gravity-forms' ) . ' (' . count( $links ) . ')' );
			foreach ( $links as $key ) {
				echo '<div class="xnm-usage">';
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
				finish( __( 'Unlink and retain address', 'xenbel-notification-manager-for-gravity-forms' ), true );
				echo '</div>';
			}
			if ( ! $links ) {
				start( 'delete', array( 'person' => $id ) );
				finish( __( 'Delete unused recipient', 'xenbel-notification-manager-for-gravity-forms' ), true );
			}
		}
		echo '</section>';
	}
}
function replacement( $names ) {
	echo '<p>' . esc_html( __( 'Replace exact addresses or domains in this group. Text changes skip markup and merge tags. Review each match.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
	start( 'replace' );
	choose(
		__( 'Match', 'xenbel-notification-manager-for-gravity-forms' ),
		'mode',
		array(
			'email'  => __( 'Email', 'xenbel-notification-manager-for-gravity-forms' ),
			'domain' => __( 'Domain', 'xenbel-notification-manager-for-gravity-forms' ),
		)
	);
	input( __( 'Find', 'xenbel-notification-manager-for-gravity-forms' ), 'old' );
	input( __( 'Replace with', 'xenbel-notification-manager-for-gravity-forms' ), 'new' );
	echo '<fieldset><legend>' . esc_html( __( 'Forms', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</legend>';
	foreach ( $names as $id => $name ) {
		check( $name, 'forms[]', $id );
	}
	echo '</fieldset><fieldset><legend>' . esc_html( __( 'Fields', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</legend>';
	foreach ( array( 'to', 'from', 'replyTo', 'routing', 'cc', 'bcc', 'subject', 'message' ) as $k ) {
		check( $k, 'fields[]', $k, 'to' === $k );
	}
	echo '</fieldset>';
	finish( __( 'Preview replacement', 'xenbel-notification-manager-for-gravity-forms' ) );
}
function settings() {
	$s = get_option( 'xenbel_nm_settings', array() );
	echo '<p>' . esc_html( __( 'Only the latest batch can be undone. Default retention is 24 hours. Deactivation clears recovery data. Uninstall keeps recipients and settings unless removal is selected. Native forms remain intact.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
	start( 'settings' );
	choose(
		__( 'Hours for new snapshots', 'xenbel-notification-manager-for-gravity-forms' ),
		'hours',
		array(
			1  => 1,
			24 => 24,
			72 => 72,
		),
		$s['hours'] ?? 24
	);
	check( __( 'Disable CSV export', 'xenbel-notification-manager-for-gravity-forms' ), 'noexport', 1, ! empty( $s['noexport'] ) );
	check( __( 'Remove directory and settings on uninstall', 'xenbel-notification-manager-for-gravity-forms' ), 'remove', 1, ! empty( $s['remove'] ) );
	finish( __( 'Save settings', 'xenbel-notification-manager-for-gravity-forms' ) );
	echo '<section class="xnm-support"><h2>' . esc_html__( 'Support', 'xenbel-notification-manager-for-gravity-forms' ) . '</h2>';
	echo '<p>' . esc_html__( 'Contact the developer with a question or report a reproducible issue on GitHub. GitHub issues are public. Leave out site credentials, email addresses and form entries.', 'xenbel-notification-manager-for-gravity-forms' ) . '</p>';
	echo '<div><a rel="noreferrer" href="' . esc_url( 'https://xenbel.com/contact/' ) . '">' . esc_html__( 'Contact the developer', 'xenbel-notification-manager-for-gravity-forms' ) . '</a>';
	echo '<a rel="noreferrer" href="' . esc_url( 'https://github.com/XenMars/xenbel-notification-manager-for-gravity-forms/issues' ) . '">' . esc_html__( 'GitHub Issues', 'xenbel-notification-manager-for-gravity-forms' ) . '</a></div></section>';
}
function metric( $destination, $label, $count, $type = '' ) {
	echo '<a class="xnm-metric ' . esc_attr( $type ) . '" href="' . esc_url( $destination ) . '"><span>' . esc_html( $label ) . '</span><strong>' . esc_html( number_format_i18n( $count ) ) . '</strong></a>';
}
function screen() {
	if ( ! allowed() ) {
		return;
	}
	$tabs                        = array(
		'dashboard'     => __( 'Dashboard', 'xenbel-notification-manager-for-gravity-forms' ),
		'notifications' => __( 'Notifications', 'xenbel-notification-manager-for-gravity-forms' ),
		'recipients'    => __( 'Recipients', 'xenbel-notification-manager-for-gravity-forms' ),
		'replace'       => __( 'Search & Replace', 'xenbel-notification-manager-for-gravity-forms' ),
		'health'        => __( 'Health Check', 'xenbel-notification-manager-for-gravity-forms' ),
		'settings'      => __( 'Settings', 'xenbel-notification-manager-for-gravity-forms' ),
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
	echo '<div class="wrap xnm gform-admin">';
	// Let the host render its own unmodified masthead when available.
	if ( is_callable( array( 'GFCommon', 'gf_header' ) ) ) {
		\GFCommon::gf_header();
	}
	echo '<div class="gform-settings__wrapper xnm-layout"><nav class="gform-settings__navigation xnm-tabs" aria-label="' . esc_attr__( 'Notification Manager', 'xenbel-notification-manager-for-gravity-forms' ) . '">';
	foreach ( $tabs as $slug => $title ) {
		echo '<a ' . ( $slug === $tab ? 'class="active" aria-current="page"' : '' ) . ' href="' . esc_url( url( $slug, array( 'batch' => $batch ) ) ) . '"><span aria-hidden="true" class="icon dashicons dashicons-' . esc_attr( $icons[ $slug ] ) . '"></span><span>' . esc_html( $title ) . '</span></a>';
	}
	echo '</nav><div class="gform-settings__content xnm-main">';
	echo '<div class="gform-settings-panel xnm-panel"><header class="gform-settings-panel__header"><h1 class="gform-settings-panel__title"><span>' . esc_html__( 'Notification Manager', 'xenbel-notification-manager-for-gravity-forms' ) . '</span> ' . esc_html( $tabs[ $tab ] ) . '</h1></header><div class="gform-settings-panel__content xnm-body">';
	preview( state() );
	$saved = get_option( 'xenbel_nm_undo' );
	if ( $saved && $saved['until'] > time() ) {
		start( 'undo' );
		wp_nonce_field( 'xenbel_nm_restore_' . digest( $saved ), 'restore', false );
		finish( __( 'Undo latest batch', 'xenbel-notification-manager-for-gravity-forms' ), true );
	}
	if ( $pages > 1 ) {
		echo '<p>' . esc_html( __( 'Counts, filters, scan and export cover this group of up to 50 forms.', 'xenbel-notification-manager-for-gravity-forms' ) ) . ' ';
		for ( $i = 1;$i <= $pages;$i++ ) {
			link(
				add_query_arg(
					array(
						'batch' => $i,
						'pg'    => 1,
					)
				),
				__( 'Group', 'xenbel-notification-manager-for-gravity-forms' ) . ' ' . $i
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
				'error'   => __( 'Errors', 'xenbel-notification-manager-for-gravity-forms' ),
				'warning' => __( 'Warnings', 'xenbel-notification-manager-for-gravity-forms' ),
				'info'    => __( 'Advisories', 'xenbel-notification-manager-for-gravity-forms' ),
			);
			$counts   = array(
				'error'   => 0,
				'warning' => 0,
				'info'    => 0,
			);
			$enabled  = 0;
			$disabled = 0;
			$health   = 'health' === $tab;
			echo '<p>' . esc_html( __( 'Includes inactive forms, excludes trash. Notification state is independent of form status. Checks cannot verify mailbox existence or delivery.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
			if ( ! $forms || $health ) {
				echo '<div class="xnm-health-actions">';
				if ( ! $forms ) {
					echo '<a class="gform-button gform-button--primary" href="' . esc_url( admin_url( 'admin.php?page=gf_new_form' ) ) . '">' . esc_html__( 'Create your first form', 'xenbel-notification-manager-for-gravity-forms' ) . '</a>';
				}
				if ( $health ) {
					echo '<a class="gform-button gform-button--secondary" href="' . esc_url( url( 'health', array( 'batch' => $batch ) ) ) . '">' . esc_html__( 'Run again', 'xenbel-notification-manager-for-gravity-forms' ) . '</a>';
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
					echo '<p class="xnm-finding"><span class="xnm-state xnm-' . esc_attr( $level ) . '">' . esc_html( $levels[ $level ] ) . '</span><strong>' . esc_html( $names[ $f['id'] ] . ( '' === $id ? '' : ' / ' . $id ) ) . '</strong><span>' . esc_html( $reason ) . '</span>';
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
									echo '<p>' . esc_html( $levels['warning'] . ' — ' . $key . ' ' . __( 'Linked form missing or trashed.', 'xenbel-notification-manager-for-gravity-forms' ) ) . ' ';
									link( url( 'recipients' ), __( 'Review link', 'xenbel-notification-manager-for-gravity-forms' ) );
									echo '</p>';
						}
					}
				}
			}
			if ( $health ) {
				if ( ! array_sum( $counts ) || ( query_value( 'severity' ) && empty( $counts[ query_value( 'severity' ) ] ) ) ) {
					echo '<p>' . esc_html( __( 'No findings.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
				}
				break;
			}
			echo '<section class="xnm-overview"><h2>' . esc_html__( 'Forms and notifications', 'xenbel-notification-manager-for-gravity-forms' ) . '</h2><div class="xnm-metrics">';
			$args = array( 'batch' => $batch );
			metric( url( 'dashboard', $args + array( 'list' => 1 ) ), __( 'Forms', 'xenbel-notification-manager-for-gravity-forms' ), count( $forms ) );
			foreach ( array(
				'enabled'  => $enabled,
				'disabled' => $disabled,
			) as $key => $count ) {
				metric( url( 'notifications', $args + array( 'state' => $key ) ), ( 'enabled' === $key ? __( 'Enabled', 'xenbel-notification-manager-for-gravity-forms' ) : __( 'Disabled', 'xenbel-notification-manager-for-gravity-forms' ) ), $count, 'xnm-' . $key );
			}
			metric( url( 'recipients' ), __( 'Recipients', 'xenbel-notification-manager-for-gravity-forms' ), count( $d['people'] ) );
			echo '</div></section><section class="xnm-overview"><h2>' . esc_html__( 'Health Check', 'xenbel-notification-manager-for-gravity-forms' ) . '</h2><div class="xnm-metrics">';
			foreach ( $counts as $key => $count ) {
				metric( url( 'health', $args + array( 'severity' => $key ) ), $levels[ $key ], $count, 'xnm-' . $key );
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
	echo '</div></div><p class="xnm-attribution">' . esc_html__( 'Xenbel Notification Manager is an independent add-on for Gravity Forms.', 'xenbel-notification-manager-for-gravity-forms' ) . '</p></div></div></div>';
}
