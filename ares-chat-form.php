<?php
/**
 * Plugin Name: Ares Chat Form
 * Description: Formulário conversacional interativo em formato de chat com salvamento incremental, captura de UTMs, editor visual e CRM Kanban em /respostas.
 * Version: 1.3.0
 * Author: Gabriel Serpa
 * Requires PHP: 7.4
 *
 * @package AresChatForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ARES_CF_VERSION', '1.3.0' );
define( 'ARES_CF_DB_VERSION', '1.3.0' );
define( 'ARES_CF_PATH', plugin_dir_path( __FILE__ ) );
define( 'ARES_CF_URL', plugin_dir_url( __FILE__ ) );

require_once ARES_CF_PATH . 'includes/db.php';
require_once ARES_CF_PATH . 'includes/config.php';

/**
 * Return ordered CRM stages map (slug => Portuguese label).
 *
 * @return array
 */
function ares_cf_crm_stages() {
	return array(
		'novo'     => 'Novo Lead',
		'contato'  => 'Em Conversa',
		'proposta' => 'Proposta / Consulta',
		'followup' => 'Follow-up',
		'fechado'  => 'Fechou (Aluna)',
		'perdido'  => 'Não Fechou',
	);
}

/**
 * Validate YYYY-MM-DD date string or return WordPress local today date.
 *
 * @param mixed $raw Input date string.
 * @return string
 */
function ares_cf_valid_today( $raw ) {
	$val = sanitize_text_field( (string) $raw );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $val ) ? $val : wp_date( 'Y-m-d' );
}

/**
 * Plugin activation hook.
 *
 * @return void
 */
function ares_cf_activate() {
	ares_cf_create_table();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ares_cf_activate' );

add_action( 'plugins_loaded', 'ares_cf_maybe_upgrade_db' );

/**
 * Send strict no-cache headers for /respostas and REST endpoints.
 *
 * @return void
 */
function ares_cf_send_nocache_headers() {
	nocache_headers();
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
	header( 'Pragma: no-cache' );
	header( 'Expires: Wed, 11 Jan 1984 05:00:00 GMT' );
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
}

/**
 * Check current normalized request path relative to home path.
 *
 * @return string
 */
function ares_cf_current_path() {
	$req_uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$req_path  = (string) wp_parse_url( $req_uri, PHP_URL_PATH );
	$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home_path = rtrim( $home_path, '/' );

	if ( '' !== $home_path && 0 === strpos( $req_path, $home_path ) ) {
		$req_path = substr( $req_path, strlen( $home_path ) );
	}

	return trim( (string) $req_path, '/' );
}

/**
 * Intercept / and /respostas cleanly on template_redirect.
 *
 * @return void
 */
function ares_cf_template_redirect() {
	if ( is_admin() ) {
		return;
	}

	// Do not hijack WordPress core endpoints, previews, or explicit post/page IDs.
	if (
		isset( $_GET['p'] ) ||
		isset( $_GET['page_id'] ) ||
		isset( $_GET['preview'] ) ||
		isset( $_GET['s'] ) ||
		isset( $_GET['feed'] ) ||
		isset( $_GET['rest_route'] )
	) {
		return;
	}

	$path = ares_cf_current_path();

	if ( 'editar' === $path ) {
		wp_safe_redirect( home_url( '/respostas#editor' ) );
		exit;
	}

	if ( 'respostas' === $path ) {
		status_header( 200 );
		ares_cf_send_nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'Vary: Cookie' );

		$login_error = '';

		if ( isset( $_POST['ares_cf_action'] ) && 'logout' === $_POST['ares_cf_action'] ) {
			$nonce = isset( $_POST['_wpnonce'] ) ? (string) wp_unslash( $_POST['_wpnonce'] ) : '';
			if ( wp_verify_nonce( $nonce, 'ares_cf_logout' ) ) {
				wp_logout();
				wp_safe_redirect( home_url( '/respostas' ) );
				exit;
			}
		}

		if ( isset( $_POST['ares_cf_action'] ) && 'login' === $_POST['ares_cf_action'] ) {
			$nonce = isset( $_POST['_wpnonce'] ) ? (string) wp_unslash( $_POST['_wpnonce'] ) : '';
			if ( ! wp_verify_nonce( $nonce, 'ares_cf_login' ) ) {
				$login_error = 'Sessão expirada. Tente entrar novamente.';
			} else {
				$username = isset( $_POST['log'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['log'] ) ) : '';
				$password = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '';

				if ( '' === $username || '' === $password ) {
					$login_error = 'Preencha usuário (ou e-mail) e senha.';
				} else {
					$user = wp_signon(
						array(
							'user_login'    => $username,
							'user_password' => $password,
							'remember'      => true,
						),
						is_ssl()
					);

					if ( is_wp_error( $user ) ) {
						$login_error = 'Usuário ou senha inválidos.';
					} elseif ( ! user_can( $user, 'manage_options' ) ) {
						wp_logout();
						$login_error = 'Esta conta não tem permissão de administrador.';
					} else {
						wp_set_current_user( $user->ID );
						wp_set_auth_cookie( $user->ID, true, is_ssl() );
						wp_safe_redirect( home_url( '/respostas' ) );
						exit;
					}
				}
			}
		}

		$is_authorized = is_user_logged_in() && current_user_can( 'manage_options' );
		include ARES_CF_PATH . 'includes/template-respostas.php';
		exit;
	}

	if ( '' === $path ) {
		status_header( 200 );
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'Content-Type: text/html; charset=utf-8' );
		include ARES_CF_PATH . 'includes/template-chat.php';
		exit;
	}
}
add_action( 'template_redirect', 'ares_cf_template_redirect', 1 );

/**
 * Prevent caching headers on ares-form/v1 REST responses.
 *
 * @param WP_HTTP_Response $result  Response object.
 * @param WP_REST_Server   $server  Server instance.
 * @param WP_REST_Request  $request Request object.
 * @return WP_HTTP_Response
 */
function ares_cf_rest_nocache( $result, $server, $request ) {
	$route = (string) $request->get_route();
	if ( 0 === strpos( $route, '/ares-form/v1' ) && $result instanceof WP_HTTP_Response ) {
		$result->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private' );
		$result->header( 'Pragma', 'no-cache' );
		$result->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
	}
	return $result;
}
add_filter( 'rest_post_dispatch', 'ares_cf_rest_nocache', 10, 3 );

/**
 * Register REST API endpoints.
 *
 * @return void
 */
function ares_cf_register_rest_routes() {
	register_rest_route(
		'ares-form/v1',
		'/submit',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'ares_cf_rest_submit',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'ares-form/v1',
		'/responses',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ares_cf_rest_get_responses',
			'permission_callback' => 'ares_cf_admin_permission',
		)
	);

	register_rest_route(
		'ares-form/v1',
		'/responses/(?P<id>\d+)',
		array(
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'ares_cf_rest_update_response',
				'permission_callback' => 'ares_cf_admin_permission',
			),
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => 'ares_cf_rest_delete_response',
				'permission_callback' => 'ares_cf_admin_permission',
			),
		)
	);

	register_rest_route(
		'ares-form/v1',
		'/export',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ares_cf_rest_export_csv',
			'permission_callback' => 'ares_cf_admin_permission',
		)
	);

	register_rest_route(
		'ares-form/v1',
		'/config',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ares_cf_rest_get_config',
				'permission_callback' => 'ares_cf_admin_permission',
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'ares_cf_rest_save_config',
				'permission_callback' => 'ares_cf_admin_permission',
			),
		)
	);
}
add_action( 'rest_api_init', 'ares_cf_register_rest_routes' );

/**
 * Permission check for admin endpoints.
 *
 * @return bool|WP_Error
 */
function ares_cf_admin_permission() {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'rest_forbidden', 'Acesso restrito a administradores.', array( 'status' => 401 ) );
	}
	return true;
}

/**
 * Public REST endpoint to store/update chat form session.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ares_cf_rest_submit( WP_REST_Request $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = $request->get_body_params();
	}
	if ( ! is_array( $params ) ) {
		return new WP_Error( 'invalid_payload', 'Payload inválido.', array( 'status' => 400 ) );
	}

	// Honeypot field check (silent success to fool bots without leaking signal).
	$honeypot = trim( (string) ( $params['company_hp'] ?? '' ) );
	if ( '' !== $honeypot ) {
		return rest_ensure_response(
			array(
				'ok'     => true,
				'status' => 'completed',
			)
		);
	}

	// Rate limit by client IP hash: max 60 requests / 10 minutes.
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
	$rate_key = 'ares_cf_rl_' . md5( $ip );
	$hits     = (int) get_transient( $rate_key );
	if ( $hits >= 60 ) {
		return new WP_Error( 'rate_limited', 'Muitas requisições. Tente novamente em instantes.', array( 'status' => 429 ) );
	}
	set_transient( $rate_key, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$session_id = trim( (string) ( $params['session_id'] ?? '' ) );
	if ( ! preg_match( '/^[a-f0-9-]{16,64}$/i', $session_id ) ) {
		return new WP_Error( 'invalid_session', 'Identificador de sessão inválido.', array( 'status' => 400 ) );
	}

	$cap = function( $val, $max, $multiline = false ) {
		$str = (string) ( $val ?? '' );
		$str = $multiline ? sanitize_textarea_field( $str ) : sanitize_text_field( $str );
		return function_exists( 'mb_substr' ) ? mb_substr( $str, 0, $max, 'UTF-8' ) : substr( $str, 0, $max );
	};

	$pick_choice = static function ( $value, array $allowed ) use ( $cap ) {
		$val = $cap( $value, 140 );
		return in_array( $val, $allowed, true ) ? $val : '';
	};

	$config            = ares_cf_get_form_config();
	$legacy_ids        = ares_cf_legacy_question_ids();
	$enabled_questions = array_values(
		array_filter(
			isset( $config['questions'] ) && is_array( $config['questions'] ) ? $config['questions'] : array(),
			static function ( $q ) {
				return is_array( $q ) && ! empty( $q['enabled'] );
			}
		)
	);

	$clean = array(
		'session_id'      => $session_id,
		'status'          => ( isset( $params['status'] ) && 'completed' === $params['status'] ) ? 'completed' : 'partial',
		'total_questions' => max( 1, count( $enabled_questions ) ),
		'extra_answers'   => array(),
		'utm_source'      => $cap( $params['utm_source'] ?? '', 140 ),
		'utm_medium'      => $cap( $params['utm_medium'] ?? '', 140 ),
		'utm_campaign'    => $cap( $params['utm_campaign'] ?? '', 140 ),
		'utm_content'     => $cap( $params['utm_content'] ?? '', 140 ),
		'utm_term'        => $cap( $params['utm_term'] ?? '', 140 ),
		'fbclid'          => $cap( $params['fbclid'] ?? '', 250 ),
		'gclid'           => $cap( $params['gclid'] ?? '', 250 ),
		'referrer'        => $cap( $params['referrer'] ?? '', 500 ),
	);

	foreach ( $legacy_ids as $lid ) {
		$clean[ $lid ] = '';
	}

	$extra_param = isset( $params['extra_answers'] ) && is_array( $params['extra_answers'] ) ? $params['extra_answers'] : array();

	foreach ( $enabled_questions as $q ) {
		$qid   = (string) ( $q['id'] ?? '' );
		$qtype = (string) ( $q['type'] ?? 'text' );
		if ( '' === $qid ) {
			continue;
		}

		$has_key = array_key_exists( $qid, $params ) || ( isset( $extra_param[ $qid ] ) && is_array( $extra_param[ $qid ] ) );
		if ( ! $has_key ) {
			continue;
		}

		$raw_val = array_key_exists( $qid, $params ) ? $params[ $qid ] : ( $extra_param[ $qid ]['value'] ?? '' );

		if ( 'choice' === $qtype ) {
			$allowed   = isset( $q['options'] ) && is_array( $q['options'] ) ? $q['options'] : array();
			$allowed[] = '';
			$val       = $pick_choice( $raw_val, $allowed );
		} elseif ( 'textarea' === $qtype ) {
			$val = $cap( $raw_val, 3000, true );
		} elseif ( 'instagram' === $qid ) {
			$val = $cap( $raw_val, 115 );
		} elseif ( 'tel' === $qtype || 'whatsapp' === $qid ) {
			$val = $cap( $raw_val, 35 );
		} else {
			$max = 'como_conheceu' === $qid ? 1500 : 250;
			$val = $cap( $raw_val, $max, 'como_conheceu' === $qid );
		}

		if ( in_array( $qid, $legacy_ids, true ) ) {
			$clean[ $qid ] = $val;
		} else {
			$clean['extra_answers'][ $qid ] = array(
				'label' => (string) ( $q['label'] ?? $qid ),
				'value' => $val,
			);
		}
	}

	$result = ares_cf_upsert_response( $clean );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	return rest_ensure_response( $result );
}

/**
 * Admin REST endpoint to fetch leads list + stats.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function ares_cf_rest_get_responses( WP_REST_Request $request ) {
	$status = sanitize_text_field( (string) ( $request->get_param( 'status' ) ?? 'all' ) );
	$search = sanitize_text_field( (string) ( $request->get_param( 'q' ) ?? '' ) );
	$budget = sanitize_text_field( (string) ( $request->get_param( 'budget' ) ?? 'all' ) );
	$stage  = sanitize_text_field( (string) ( $request->get_param( 'stage' ) ?? 'all' ) );
	$today  = ares_cf_valid_today( $request->get_param( 'today' ) ?? '' );

	return rest_ensure_response(
		array(
			'ok'    => true,
			'stats' => ares_cf_get_stats( $today ),
			'items' => ares_cf_list_responses( $status, $search, $budget, $stage, $today ),
		)
	);
}

/**
 * Admin REST endpoint to update CRM stage, follow-up, value, contacted state and notes.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ares_cf_rest_update_response( WP_REST_Request $request ) {
	$id     = (int) $request->get_param( 'id' );
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = $request->get_body_params();
	}
	if ( ! is_array( $params ) ) {
		$params = array();
	}

	$ok = ares_cf_update_response( $id, $params );
	if ( ! $ok ) {
		return new WP_Error( 'update_failed', 'Não foi possível atualizar o registro.', array( 'status' => 400 ) );
	}

	$today = ares_cf_valid_today( $params['today'] ?? ( $request->get_param( 'today' ) ?? '' ) );

	return rest_ensure_response(
		array(
			'ok'    => true,
			'stats' => ares_cf_get_stats( $today ),
			'item'  => ares_cf_get_response( $id ),
		)
	);
}

/**
 * Admin REST endpoint to delete a response.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ares_cf_rest_delete_response( WP_REST_Request $request ) {
	$id    = (int) $request->get_param( 'id' );
	$today = ares_cf_valid_today( $request->get_param( 'today' ) ?? '' );
	$ok    = ares_cf_delete_response( $id );
	if ( ! $ok ) {
		return new WP_Error( 'delete_failed', 'Registro não encontrado.', array( 'status' => 404 ) );
	}

	return rest_ensure_response(
		array(
			'ok'    => true,
			'stats' => ares_cf_get_stats( $today ),
		)
	);
}

/**
 * Admin REST endpoint to fetch current & default form configuration.
 *
 * @return WP_REST_Response
 */
function ares_cf_rest_get_config() {
	return rest_ensure_response(
		array(
			'ok'       => true,
			'config'   => ares_cf_get_form_config(),
			'defaults' => ares_cf_default_form_config(),
		)
	);
}

/**
 * Admin REST endpoint to save or reset form configuration.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function ares_cf_rest_save_config( WP_REST_Request $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = $request->get_body_params();
	}
	if ( ! is_array( $params ) ) {
		return new WP_Error( 'invalid_payload', 'Dados inválidos.', array( 'status' => 400 ) );
	}

	if ( ! empty( $params['reset'] ) ) {
		$saved = ares_cf_reset_form_config();
		return rest_ensure_response(
			array(
				'ok'     => true,
				'config' => $saved,
			)
		);
	}

	$raw_config = isset( $params['config'] ) && is_array( $params['config'] ) ? $params['config'] : $params;
	$saved      = ares_cf_save_form_config( $raw_config );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return rest_ensure_response(
		array(
			'ok'     => true,
			'config' => $saved,
		)
	);
}

/**
 * Admin REST endpoint to stream CSV export.
 *
 * @return void
 */
function ares_cf_rest_export_csv() {
	$rows       = ares_cf_list_responses( 'all', '' );
	$stages     = ares_cf_crm_stages();
	$config     = ares_cf_get_form_config();
	$legacy_ids = ares_cf_legacy_question_ids();
	$filename   = 'respostas-team-ares-' . wp_date( 'Y-m-d' ) . '.csv';

	$custom_cols  = array();
	$decoded_rows = array();

	foreach ( ( $config['questions'] ?? array() ) as $q ) {
		$qid = (string) ( $q['id'] ?? '' );
		if ( '' !== $qid && ! in_array( $qid, $legacy_ids, true ) ) {
			$custom_cols[ $qid ] = (string) ( $q['label'] ?? $qid );
		}
	}

	foreach ( $rows as $idx => $row ) {
		$extra = array();
		if ( ! empty( $row['extra_answers'] ) ) {
			$dec = json_decode( (string) $row['extra_answers'], true );
			if ( is_array( $dec ) ) {
				$extra = $dec;
				foreach ( $dec as $qid => $entry ) {
					$qid_str = (string) $qid;
					if ( ! in_array( $qid_str, $legacy_ids, true ) && ! isset( $custom_cols[ $qid_str ] ) && is_array( $entry ) ) {
						$custom_cols[ $qid_str ] = (string) ( $entry['label'] ?? $qid_str );
					}
				}
			}
		}
		$decoded_rows[ $idx ] = $extra;
	}

	ares_cf_send_nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

	$out = fopen( 'php://output', 'w' );
	if ( $out ) {
		// UTF-8 BOM for clean Excel Portuguese accent decoding.
		fwrite( $out, "\xEF\xBB\xBF" );
		$headers = array(
			'ID',
			'Status',
			'Respondidas',
			'Etapa CRM',
			'Próximo Follow-up',
			'Próximo Passo',
			'Valor do Plano (R$)',
			'Nome Completo',
			'Instagram',
			'WhatsApp',
			'Profissão',
			'Objetivo Principal',
			'Tempo Tentando',
			'Impacto na Autoestima',
			'Tempo e Rotina de Treino',
			'Já investiu em consultoria?',
			'Faixa de Investimento',
			'Como conheceu',
		);
		foreach ( $custom_cols as $col_label ) {
			$headers[] = $col_label;
		}
		$headers = array_merge(
			$headers,
			array(
				'Contatado',
				'Anotações',
				'utm_source',
				'utm_medium',
				'utm_campaign',
				'utm_content',
				'utm_term',
				'fbclid',
				'Criado em',
				'Atualizado em',
				'Concluído em',
			)
		);
		fputcsv( $out, $headers );

		foreach ( $rows as $idx => $row ) {
			$total_q    = ! empty( $row['total_questions'] ) ? (string) $row['total_questions'] : '11';
			$stage_key  = (string) ( $row['crm_stage'] ?? 'novo' );
			$stage_name = $stages[ $stage_key ] ?? 'Novo Lead';
			$deal_raw   = $row['deal_value'] ?? null;
			$deal_str   = ( null !== $deal_raw && '' !== (string) $deal_raw )
				? number_format( (float) $deal_raw, 2, ',', '' )
				: '';

			$csv_row = array(
				(string) ( $row['id'] ?? '' ),
				'completed' === (string) ( $row['status'] ?? '' ) ? 'Concluído' : 'Em andamento',
				(string) ( $row['answered_count'] ?? '0' ) . '/' . $total_q,
				$stage_name,
				(string) ( $row['next_action_date'] ?? '' ),
				(string) ( $row['next_action_note'] ?? '' ),
				$deal_str,
				(string) ( $row['nome'] ?? '' ),
				(string) ( $row['instagram'] ?? '' ),
				(string) ( $row['whatsapp'] ?? '' ),
				(string) ( $row['profissao'] ?? '' ),
				(string) ( $row['objetivo_principal'] ?? '' ),
				(string) ( $row['tempo_tentando'] ?? '' ),
				(string) ( $row['impacto_autoestima'] ?? '' ),
				(string) ( $row['tempo_treino'] ?? '' ),
				(string) ( $row['investiu_consultoria'] ?? '' ),
				(string) ( $row['faixa_investimento'] ?? '' ),
				(string) ( $row['como_conheceu'] ?? '' ),
			);

			$extra_row = $decoded_rows[ $idx ] ?? array();
			foreach ( $custom_cols as $qid => $col_label ) {
				$csv_row[] = isset( $extra_row[ $qid ]['value'] ) ? (string) $extra_row[ $qid ]['value'] : '';
			}

			$csv_row = array_merge(
				$csv_row,
				array(
					! empty( $row['contacted'] ) ? 'Sim' : 'Não',
					(string) ( $row['notes'] ?? '' ),
					(string) ( $row['utm_source'] ?? '' ),
					(string) ( $row['utm_medium'] ?? '' ),
					(string) ( $row['utm_campaign'] ?? '' ),
					(string) ( $row['utm_content'] ?? '' ),
					(string) ( $row['utm_term'] ?? '' ),
					(string) ( $row['fbclid'] ?? '' ),
					(string) ( $row['created_at'] ?? '' ),
					(string) ( $row['updated_at'] ?? '' ),
					(string) ( $row['completed_at'] ?? '' ),
				)
			);
			fputcsv( $out, $csv_row );
		}
		fclose( $out );
	}
	exit;
}

/**
 * Add WP Admin menu shortcut to /respostas.
 *
 * @return void
 */
function ares_cf_admin_menu() {
	add_menu_page(
		'Respostas Ares',
		'Respostas Ares',
		'manage_options',
		'ares-respostas',
		'ares_cf_render_admin_shortcut',
		'dashicons-format-chat',
		25
	);
}
add_action( 'admin_menu', 'ares_cf_admin_menu' );

/**
 * Render simple WP Admin overview linking to /respostas and /.
 *
 * @return void
 */
function ares_cf_render_admin_shortcut() {
	$stats         = ares_cf_get_stats();
	$stages        = $stats['stages'] ?? array();
	$respostas_url = home_url( '/respostas' );
	$form_url      = home_url( '/' );
	?>
	<div class="wrap">
		<h1>CRM &amp; Respostas · Ares Chat Form</h1>
		<p>Gerencie suas novas clientes por etapa do funil, follow-up e anotações no painel CRM.</p>
		<div style="display:flex;gap:12px;flex-wrap:wrap;margin:18px 0;">
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px 22px;min-width:140px;">
				<strong style="font-size:24px;display:block;"><?php echo esc_html( (string) ( $stats['total'] ?? 0 ) ); ?></strong>
				<span>Total de Leads</span>
			</div>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px 22px;min-width:140px;">
				<strong style="font-size:24px;display:block;color:#7c3aed;"><?php echo esc_html( (string) ( $stages['novo'] ?? 0 ) ); ?></strong>
				<span>Novos Leads</span>
			</div>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px 22px;min-width:140px;">
				<strong style="font-size:24px;display:block;color:#0284c7;"><?php echo esc_html( (string) ( $stats['in_progress_crm'] ?? 0 ) ); ?></strong>
				<span>Em Atendimento</span>
			</div>
			<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px 22px;min-width:140px;">
				<strong style="font-size:24px;display:block;color:#15803d;"><?php echo esc_html( (string) ( $stats['closed_count'] ?? 0 ) ); ?></strong>
				<span>Fechados (Alunas)</span>
			</div>
		</div>
		<p style="display:flex;gap:10px;flex-wrap:wrap;">
			<a href="<?php echo esc_url( $respostas_url ); ?>" class="button button-primary button-hero">Abrir CRM /respostas</a>
			<a href="<?php echo esc_url( $form_url ); ?>" target="_blank" rel="noopener" class="button button-secondary button-hero">Ver Formulário Interativo ↗</a>
		</p>
	</div>
	<?php
}
