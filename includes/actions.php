<?php
/**
 * Notification management.
 *
 * @package Xenbel
 */
namespace Xenbel\Notifications;
defined( 'ABSPATH' ) || exit;

function ensure( $ok ) {
	if ( ! $ok ) {
		throw new \RuntimeException( esc_html__( 'Invalid selection, missing access or changed data. Refresh and preview again.', 'notification-manager-for-gravity-forms' ) );
	}
}

function target( $key ) {
	ensure( is_string( $key ) && preg_match( '/^([1-9]\d*)\/([\w-]+)$/D', $key, $m ) );
	$f = form( (int) $m[1] );
	$n = $f['notifications'][ $m[2] ] ?? null;
	ensure( $n && (string) $n['id'] === $m[2] );
	return array( $f, $n );
}

function digest( $value ) {
	return hash( 'sha256', wp_json_encode( $value ) );
}

function plan( $p ) {
	$d       = directory();
	$rows    = array();
	$skip    = array();
	$op      = $p['op'];
	$person  = $p['person'] ?? '';
	$record  = $d['people'][ $person ] ?? null;
	$keys    = array( $p['key'] ?? '' );
	$changes = array();
	if ( 'person' === $op ) {
		ensure( '' === $person || $record );
		ensure( email( $p['email'] ) && '' !== $p['name'] );
		$slug = $record['slug'] ?? sanitize_title( $p['slug'] );
		ensure( $slug && ( $record || ! in_array( $slug, array_column( $d['people'], 'slug' ), true ) ) );
		$changes = array(
			'name'  => $p['name'],
			'slug'  => $slug,
			'email' => $p['email'],
		);
		$keys    = $person ? array_keys( $d['links'], $person, true ) : array();
	} elseif ( 'status' === $op ) {
		$keys = $p['keys'] ?? array();
		ensure( $keys && in_array( $p['state'], array( 'enable', 'disable' ), true ) );
	} elseif ( 'replace' === $op ) {
		$keys   = array();
		$domain = 'domain' === $p['mode'];
		foreach ( array( $p['old'], $p['new'] ) as $a ) {
			ensure( email( $domain ? 'x@' . $a : $a ) );
		}
		ensure( $p['forms'] && count( $p['forms'] ) <= 50 && $p['fields'] && in_array( $p['mode'], array( 'email', 'domain' ), true ) );
		foreach ( array_unique( $p['forms'] ) as $fid ) {
			ensure( ctype_digit( $fid ) );
			$f = form( (int) $fid );
			ensure( $f );
			foreach ( $f['notifications'] ?? array() as $nid => $unused ) {
				$keys[] = $fid . '/' . $nid;
			}
		}
	}
	ensure( count( $keys ) <= 300 );
	foreach ( array_unique( $keys ) as $key ) {
		list($f, $n) = target( $key );
		$before      = fields( $n );
		$link        = $d['links'][ $key ] ?? '';
		$after       = array();
		switch ( $op ) {
			case 'test':
				ensure( email( $p['email'] ) );
				$tokens  = array(
					'{form_title}' => $f['title'],
					'{form_id}'    => (string) $f['id'],
					'{entry_id}'   => '000',
					'{ip}'         => '192.0.2.1',
				);
				$subject = '[TEST] ' . sanitize_text_field( strtr( $n['subject'] ?? '', $tokens ) );
				$body    = wp_strip_all_tags( strtr( $n['message'] ?? '', $tokens ) );
				return array( 'mail' => array( $p['email'], $subject, $body ) );
			case 'status':
				$before['isActive'] = $n['isActive'] ?? null;
				$after['isActive']  = 'enable' === $p['state'];
				break;
			case 'bind':
				ensure( ! $link && $record && email( $before['to'] ?? null ) );
				$after['to']        = $record['email'];
				$d['links'][ $key ] = $person;
				break;
			case 'person':
				ensure( ( $before['to'] ?? null ) === $record['email'] );
				$after['to'] = $changes['email'];
				break;
			case 'edit':
				$k = $p['field'];
				ensure( ! str_starts_with( $k, 'route' ) && isset( $before[ $k ] ) && simple( $k, $before[ $k ] ) && simple( $k, $p['value'] ) && ( 'to' !== $k || ! $link ) );
				$after[ $k ] = $p['value'];
				break;
			case 'replace':
				if ( in_array( 'to', $p['fields'], true ) && 'email' !== kind( $n ) ) {
					$skip[] = $key . ' ' . kind( $n ); }
				foreach ( $before as $k => $v ) {
					if ( ! in_array( str_starts_with( $k, 'route' ) ? 'routing' : $k, $p['fields'], true ) ) {
						continue;
					}
					$text = in_array( $k, array( 'subject', 'message' ), true );
					if ( ( 'to' === $k && $link ) || ( ! $text && ! simple( $k, $v ) ) ) {
						$skip[] = $key . ' ' . $k;
						continue;
					}
					$to = substitute( $v, $p['old'], $p['new'], $domain, 'message' === $k );
					if ( $to !== $v && ( $text || simple( $k, $to ) ) ) {
						$after[ $k ] = $to;
					} elseif ( str_contains( strtolower( $v ), strtolower( $p['old'] ) ) ) {
						$skip[] = $key . ' ' . $k;
					}
				}
				break;
			default:
				ensure( false );
		}
		foreach ( $after as $k => $value ) {
			$rows[] = array( $key, $k, $before[ $k ], $value, digest( $n ), $f['title'] . ' / ' . $n['name'] );
		}
	}
	ensure( count( $rows ) <= 300 );
	return compact( 'rows', 'skip', 'changes', 'd' );
}

function modify( &$n, $k, $value ) {
	if ( str_starts_with( $k, 'route' ) ) {
		$n['routing'][ (int) substr( $k, 5 ) ]['email'] = $value;
	} elseif ( null === $value ) {
		unset( $n[ $k ] );
	} else {
		$n[ $k ] = $value;
	}
}

function snapshot( $items ) {
	if ( ! $items ) {
		delete_option( 'xenbel_nm_undo' );
		wp_clear_scheduled_hook( 'xenbel_nm_expire' );
		return;
	}
	$until = time() + HOUR_IN_SECONDS * ( get_option( 'xenbel_nm_settings' )['hours'] ?? 24 );
	wp_clear_scheduled_hook( 'xenbel_nm_expire' );
	ensure( wp_schedule_single_event( $until, 'xenbel_nm_expire' ) );
	update_option( 'xenbel_nm_undo', compact( 'until', 'items' ), false );
	ensure( ( get_option( 'xenbel_nm_undo' )['items'] ?? null ) === $items );
}

function commit_rows( $rows, $undo = false ) {
	$groups  = array();
	$results = array();
	$done    = array();
	$d       = directory();
	foreach ( $rows as $row ) {
		$groups[ explode( '/', $row[0] )[0] ][] = $row;
	}
	foreach ( $groups as $id => $group ) {
		\GFFormsModel::flush_current_forms();
		$f       = form( $id );
		$list    = $f['notifications'] ?? array();
		$pending = array();
		foreach ( $group as $row ) {
			list($key, $k, $old, $new, $hash) = $row;
			$nid                              = explode( '/', $key )[1];
			$n                                = $f['notifications'][ $nid ] ?? null;
			$now                              = 'isActive' === $k ? ( $n[ $k ] ?? null ) : ( fields( $n ?? array() )[ $k ] ?? null );
			$label                            = $key . ' ' . $k;
			if ( ! $n || (string) ( $n['id'] ?? '' ) !== $nid || ( $undo ? ( $now !== $new || ( str_starts_with( $k, 'route' ) && digest( $n['routing'][ (int) substr( $k, 5 ) ] ?? null ) !== ( $row[6] ?? null ) ) || ( 'to' === $k && ( $d['links'][ $key ] ?? '' ) !== ( $row[5] ?? '' ) ) ) : digest( $n ) !== $hash ) ) {
				$results[] = $label . ' — ' . __( 'Conflict or missing access', 'notification-manager-for-gravity-forms' );
				continue;
			}
			modify( $list[ $nid ], $k, $undo ? $old : $new );
			$pending[] = $undo ? $row : array( $key, $k, $old, $new, $hash, $d['links'][ $key ] ?? '', str_starts_with( $k, 'route' ) ? digest( $list[ $nid ]['routing'][ (int) substr( $k, 5 ) ] ) : null );
		}
		if ( ! $pending ) {
			continue;
		}
		if ( ! $undo ) {
			snapshot( array_merge( $done, $pending ) );
		}
		$ok = false;
		try {
			if ( $list !== $f['notifications'] ) {
				\GFFormsModel::save_form_notifications( $id, $list );
			}
			\GFFormsModel::flush_current_forms();
			$ok = ( form( $id )['notifications'] ?? null ) === $list;
		} catch ( \Throwable $error ) {
			$ok = false;
		}
		foreach ( $pending as $item ) {
			$results[] = $item[0] . ' ' . $item[1] . ' — ' . ( $ok ? __( 'Saved', 'notification-manager-for-gravity-forms' ) : __( 'Write failed. Verify and use Undo.', 'notification-manager-for-gravity-forms' ) );
			if ( $ok ) {
				$done[] = $item;
			}
		}
		if ( ! $ok ) {
			break;
		}
	}
	if ( $undo ) {
		snapshot( array_values( array_diff_key( $rows, array_filter( $rows, fn( $row )=>in_array( $row, $done, true ) ) ) ) );
	}
	return array( count( $done ) === count( $rows ), $results );
}

function apply_plan( $p, $plan ) {
	if ( isset( $plan['mail'] ) ) {
		if ( has_action( 'phpmailer_init' ) || has_filter( 'wp_mail_content_type' ) || ( has_filter( 'pre_wp_mail' ) && 'local' !== wp_get_environment_type() ) ) {
			return array( __( 'Mail customization detected. Cannot guarantee isolation.', 'notification-manager-for-gravity-forms' ) );
		}
		$isolate = static function () use ( $plan, &$isolate ) {
			remove_filter( 'wp_mail', $isolate, PHP_INT_MAX );
			list($to, $subject, $message) = $plan['mail'];
			return compact( 'to', 'subject', 'message' ) + array(
				'headers'     => array(),
				'attachments' => array(),
				'embeds'      => array(),
			);
		};
		add_filter( 'wp_mail', $isolate, PHP_INT_MAX );
		try {
			$sent = wp_mail( ...$plan['mail'] );
		} finally {
			remove_filter( 'wp_mail', $isolate, PHP_INT_MAX );
		}
		return array( $sent ? __( 'Handed to mail transport. Delivery unconfirmed.', 'notification-manager-for-gravity-forms' ) : __( 'Handoff failed.', 'notification-manager-for-gravity-forms' ) );
	}
	$rows = $plan['rows'];
	$d    = $plan['d'];
	if ( 'replace' === $p['op'] ) {
		$rows = array_intersect_key( $rows, array_flip( $p['chosen'] ?? array() ) );
		ensure( $rows );
	}
	$managed = in_array( $p['op'], array( 'person', 'bind' ), true );
	$prior   = directory();
	if ( $managed ) {
		foreach ( $rows as $row ) {
			ensure( allowed( (int) $row[0] ) );
		}
	}
	list($ok, $results) = commit_rows( $rows );
	if ( $managed && $ok ) {
		if ( 'person' === $p['op'] ) {
			$d['people'][ $p['person'] ? $p['person'] : wp_generate_uuid4() ] = $plan['changes'];
		}
		ensure( directory() === $prior );
		update_option( 'xenbel_nm_directory', $d, false );
		ensure( directory() === $d );
		$results[] = __( 'Directory saved.', 'notification-manager-for-gravity-forms' );
		if ( $rows ) {
			snapshot( array() );
		}
	} elseif ( ! $ok ) {
		$results[] = __( 'Incomplete batch. Review results before retrying.', 'notification-manager-for-gravity-forms' );
	}
	return $results;
}
