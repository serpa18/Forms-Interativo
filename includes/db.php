<?php
/**
 * Database layer for Ares Chat Form.
 *
 * @package AresChatForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return custom responses table name.
 *
 * @return string
 */
function ares_cf_table_name() {
	global $wpdb;
	return $wpdb->prefix . 'ares_form_responses';
}

/**
 * Create or upgrade the responses table via dbDelta.
 *
 * @return void
 */
function ares_cf_create_table() {
	global $wpdb;
	$table_name      = ares_cf_table_name();
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql = "CREATE TABLE {$table_name} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		session_id varchar(64) NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'partial',
		answered_count tinyint(3) unsigned NOT NULL DEFAULT 0,
		total_questions tinyint(3) unsigned NOT NULL DEFAULT 11,
		nome varchar(255) NOT NULL DEFAULT '',
		instagram varchar(120) NOT NULL DEFAULT '',
		whatsapp varchar(40) NOT NULL DEFAULT '',
		whatsapp_digits varchar(25) NOT NULL DEFAULT '',
		profissao varchar(255) NOT NULL DEFAULT '',
		objetivo_principal varchar(160) NOT NULL DEFAULT '',
		tempo_tentando varchar(120) NOT NULL DEFAULT '',
		impacto_autoestima text NOT NULL,
		tempo_treino text NOT NULL,
		investiu_consultoria varchar(120) NOT NULL DEFAULT '',
		faixa_investimento varchar(120) NOT NULL DEFAULT '',
		como_conheceu text NOT NULL,
		extra_answers longtext NOT NULL,
		utm_source varchar(150) NOT NULL DEFAULT '',
		utm_medium varchar(150) NOT NULL DEFAULT '',
		utm_campaign varchar(150) NOT NULL DEFAULT '',
		utm_content varchar(150) NOT NULL DEFAULT '',
		utm_term varchar(150) NOT NULL DEFAULT '',
		fbclid varchar(255) NOT NULL DEFAULT '',
		gclid varchar(255) NOT NULL DEFAULT '',
		referrer text NOT NULL,
		contacted tinyint(1) unsigned NOT NULL DEFAULT 0,
		notes text NOT NULL,
		crm_stage varchar(30) NOT NULL DEFAULT 'novo',
		next_action_date date DEFAULT NULL,
		next_action_note varchar(255) NOT NULL DEFAULT '',
		deal_value decimal(10,2) DEFAULT NULL,
		stage_updated_at datetime DEFAULT NULL,
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		completed_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY session_id (session_id),
		KEY status (status),
		KEY faixa_investimento (faixa_investimento),
		KEY crm_stage (crm_stage),
		KEY next_action_date (next_action_date),
		KEY contacted (contacted),
		KEY created_at (created_at)
	) {$charset_collate};";

	dbDelta( $sql );
	// Backfill CRM stages safely for pre-CRM rows.
	$wpdb->query( "UPDATE {$table_name} SET crm_stage = 'novo' WHERE crm_stage = '' OR crm_stage IS NULL" );
	$wpdb->query( "UPDATE {$table_name} SET crm_stage = 'contato' WHERE contacted = 1 AND crm_stage = 'novo'" );
	update_option( 'ares_cf_db_version', ARES_CF_DB_VERSION );
}

/**
 * Ensure DB table exists if plugin files were updated without re-activation.
 *
 * @return void
 */
function ares_cf_maybe_upgrade_db() {
	if ( get_option( 'ares_cf_db_version' ) !== ARES_CF_DB_VERSION ) {
		ares_cf_create_table();
	}
}

/**
 * Insert or update a chat form session response.
 *
 * @param array $data Sanitized input payload.
 * @return array|WP_Error
 */
function ares_cf_upsert_response( array $data ) {
	global $wpdb;
	$table = ares_cf_table_name();
	$now   = current_time( 'mysql' );

	$session_id = (string) ( $data['session_id'] ?? '' );
	if ( '' === $session_id ) {
		return new WP_Error( 'missing_session', 'Sessão inválida.', array( 'status' => 400 ) );
	}

	$existing = $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE session_id = %s LIMIT 1", $session_id ),
		ARRAY_A
	);

	$question_fields = array(
		'nome',
		'instagram',
		'whatsapp',
		'profissao',
		'objetivo_principal',
		'tempo_tentando',
		'impacto_autoestima',
		'tempo_treino',
		'investiu_consultoria',
		'faixa_investimento',
		'como_conheceu',
	);

	$utm_fields = array(
		'utm_source',
		'utm_medium',
		'utm_campaign',
		'utm_content',
		'utm_term',
		'fbclid',
		'gclid',
		'referrer',
	);

	$merged = array();
	foreach ( $question_fields as $field ) {
		$incoming = isset( $data[ $field ] ) ? (string) $data[ $field ] : null;
		if ( null !== $incoming && '' !== $incoming ) {
			$merged[ $field ] = $incoming;
		} elseif ( null !== $incoming && array_key_exists( $field, $data ) && ! empty( $data['allow_clear'] ) ) {
			$merged[ $field ] = '';
		} elseif ( $existing && isset( $existing[ $field ] ) ) {
			$merged[ $field ] = (string) $existing[ $field ];
		} else {
			$merged[ $field ] = '';
		}
	}

	foreach ( $utm_fields as $ufield ) {
		$incoming = isset( $data[ $ufield ] ) ? (string) $data[ $ufield ] : '';
		if ( '' !== $incoming ) {
			$merged[ $ufield ] = $incoming;
		} elseif ( $existing && isset( $existing[ $ufield ] ) ) {
			$merged[ $ufield ] = (string) $existing[ $ufield ];
		} else {
			$merged[ $ufield ] = '';
		}
	}

	$digits = (string) preg_replace( '/\D+/', '', (string) $merged['whatsapp'] );

	$existing_extra = array();
	if ( $existing && ! empty( $existing['extra_answers'] ) ) {
		$decoded_extra = json_decode( (string) $existing['extra_answers'], true );
		if ( is_array( $decoded_extra ) ) {
			$existing_extra = $decoded_extra;
		}
	}

	$merged_extra   = $existing_extra;
	$incoming_extra = isset( $data['extra_answers'] ) && is_array( $data['extra_answers'] ) ? $data['extra_answers'] : array();
	$requested_status = ( isset( $data['status'] ) && 'completed' === $data['status'] ) ? 'completed' : 'partial';

	foreach ( $incoming_extra as $qid => $entry ) {
		$clean_id = sanitize_key( (string) $qid );
		if ( '' === $clean_id || in_array( $clean_id, $question_fields, true ) || ! is_array( $entry ) ) {
			continue;
		}
		$lbl = trim( sanitize_text_field( (string) ( $entry['label'] ?? $clean_id ) ) );
		$val = trim( sanitize_textarea_field( (string) ( $entry['value'] ?? '' ) ) );
		if ( function_exists( 'mb_substr' ) ) {
			$lbl = mb_substr( $lbl, 0, 500, 'UTF-8' );
			$val = mb_substr( $val, 0, 3000, 'UTF-8' );
		} else {
			$lbl = substr( $lbl, 0, 500 );
			$val = substr( $val, 0, 3000 );
		}
		if ( '' !== $val || 'completed' === $requested_status || ! empty( $data['allow_clear'] ) || ! isset( $merged_extra[ $clean_id ] ) ) {
			$merged_extra[ $clean_id ] = array(
				'label' => $lbl,
				'value' => $val,
			);
		}
	}

	$extra_json = wp_json_encode( $merged_extra );
	if ( false === $extra_json ) {
		$extra_json = '{}';
	}

	$answered_count = 0;
	foreach ( $question_fields as $field ) {
		if ( '' !== trim( (string) $merged[ $field ] ) ) {
			$answered_count++;
		}
	}
	foreach ( $merged_extra as $extra_id => $extra_item ) {
		if ( in_array( (string) $extra_id, $question_fields, true ) || ! is_array( $extra_item ) ) {
			continue;
		}
		if ( '' !== trim( (string) ( $extra_item['value'] ?? '' ) ) ) {
			$answered_count++;
		}
	}

	$total_questions = max( 1, min( 30, (int) ( $data['total_questions'] ?? ( $existing['total_questions'] ?? 11 ) ) ) );
	$final_status    = ( $existing && 'completed' === (string) $existing['status'] ) ? 'completed' : $requested_status;

	$completed_at = $existing ? $existing['completed_at'] : null;
	if ( 'completed' === $final_status && empty( $completed_at ) ) {
		$completed_at = $now;
	}

	if ( $existing ) {
		$update_data = array(
			'status'               => $final_status,
			'answered_count'       => $answered_count,
			'total_questions'      => $total_questions,
			'nome'                 => $merged['nome'],
			'instagram'            => $merged['instagram'],
			'whatsapp'             => $merged['whatsapp'],
			'whatsapp_digits'      => $digits,
			'profissao'            => $merged['profissao'],
			'objetivo_principal'   => $merged['objetivo_principal'],
			'tempo_tentando'       => $merged['tempo_tentando'],
			'impacto_autoestima'   => $merged['impacto_autoestima'],
			'tempo_treino'         => $merged['tempo_treino'],
			'investiu_consultoria' => $merged['investiu_consultoria'],
			'faixa_investimento'   => $merged['faixa_investimento'],
			'como_conheceu'        => $merged['como_conheceu'],
			'extra_answers'        => $extra_json,
			'utm_source'           => $merged['utm_source'],
			'utm_medium'           => $merged['utm_medium'],
			'utm_campaign'         => $merged['utm_campaign'],
			'utm_content'          => $merged['utm_content'],
			'utm_term'             => $merged['utm_term'],
			'fbclid'               => $merged['fbclid'],
			'gclid'                => $merged['gclid'],
			'referrer'             => $merged['referrer'],
			'updated_at'           => $now,
		);
		$formats = array(
			'%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
			'%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
		);

		if ( null !== $completed_at ) {
			$update_data['completed_at'] = $completed_at;
			$formats[]                   = '%s';
		}

		$wpdb->update(
			$table,
			$update_data,
			array( 'id' => (int) $existing['id'] ),
			$formats,
			array( '%d' )
		);

		$row_id = (int) $existing['id'];
	} else {
		$insert_data = array(
			'session_id'           => $session_id,
			'status'               => $final_status,
			'answered_count'       => $answered_count,
			'total_questions'      => $total_questions,
			'nome'                 => $merged['nome'],
			'instagram'            => $merged['instagram'],
			'whatsapp'             => $merged['whatsapp'],
			'whatsapp_digits'      => $digits,
			'profissao'            => $merged['profissao'],
			'objetivo_principal'   => $merged['objetivo_principal'],
			'tempo_tentando'       => $merged['tempo_tentando'],
			'impacto_autoestima'   => $merged['impacto_autoestima'],
			'tempo_treino'         => $merged['tempo_treino'],
			'investiu_consultoria' => $merged['investiu_consultoria'],
			'faixa_investimento'   => $merged['faixa_investimento'],
			'como_conheceu'        => $merged['como_conheceu'],
			'extra_answers'        => $extra_json,
			'utm_source'           => $merged['utm_source'],
			'utm_medium'           => $merged['utm_medium'],
			'utm_campaign'         => $merged['utm_campaign'],
			'utm_content'          => $merged['utm_content'],
			'utm_term'             => $merged['utm_term'],
			'fbclid'               => $merged['fbclid'],
			'gclid'                => $merged['gclid'],
			'referrer'             => $merged['referrer'],
			'crm_stage'            => 'novo',
			'contacted'            => 0,
			'notes'                => '',
			'next_action_note'     => '',
			'created_at'           => $now,
			'updated_at'           => $now,
		);
		$formats = array(
			'%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
			'%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
			'%s', '%d', '%s', '%s', '%s', '%s',
		);

		if ( null !== $completed_at ) {
			$insert_data['completed_at'] = $completed_at;
			$formats[]                   = '%s';
		}

		$inserted = $wpdb->insert( $table, $insert_data, $formats );
		if ( false === $inserted ) {
			return new WP_Error( 'db_insert_failed', 'Erro ao salvar resposta.', array( 'status' => 500 ) );
		}
		$row_id = (int) $wpdb->insert_id;
	}

	return array(
		'ok'             => true,
		'id'             => $row_id,
		'status'         => $final_status,
		'answered_count' => $answered_count,
	);
}

/**
 * Fetch a single lead row by ID.
 *
 * @param int $id Row ID.
 * @return array|null
 */
function ares_cf_get_response( $id ) {
	global $wpdb;
	$table = ares_cf_table_name();
	$row   = $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", (int) $id ),
		ARRAY_A
	);
	return is_array( $row ) ? $row : null;
}

/**
 * Fetch summary stats across all leads and CRM stages.
 *
 * @param string $today Local today date YYYY-MM-DD for due follow-up count.
 * @return array
 */
function ares_cf_get_stats( $today = '' ) {
	global $wpdb;
	$table = ares_cf_table_name();
	$today = ares_cf_valid_today( $today );

	$sql = $wpdb->prepare(
		"SELECT
			COUNT(*) AS total,
			SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
			SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) AS partial,
			SUM(CASE WHEN contacted = 0 THEN 1 ELSE 0 END) AS uncontacted,
			SUM(CASE WHEN crm_stage = 'novo' OR crm_stage = '' OR crm_stage IS NULL THEN 1 ELSE 0 END) AS stage_novo,
			SUM(CASE WHEN crm_stage = 'contato' THEN 1 ELSE 0 END) AS stage_contato,
			SUM(CASE WHEN crm_stage = 'proposta' THEN 1 ELSE 0 END) AS stage_proposta,
			SUM(CASE WHEN crm_stage = 'followup' THEN 1 ELSE 0 END) AS stage_followup,
			SUM(CASE WHEN crm_stage = 'fechado' THEN 1 ELSE 0 END) AS stage_fechado,
			SUM(CASE WHEN crm_stage = 'perdido' THEN 1 ELSE 0 END) AS stage_perdido,
			COALESCE(SUM(CASE WHEN crm_stage = 'fechado' THEN deal_value ELSE 0 END), 0) AS closed_revenue,
			COALESCE(SUM(CASE WHEN crm_stage IN ('contato','proposta','followup') THEN deal_value ELSE 0 END), 0) AS pipeline_revenue,
			SUM(CASE WHEN next_action_date IS NOT NULL AND next_action_date <= %s AND crm_stage NOT IN ('fechado','perdido') THEN 1 ELSE 0 END) AS followup_due
		FROM {$table}",
		$today
	);
	$row = $wpdb->get_row( $sql, ARRAY_A );

	$total        = (int) ( $row['total'] ?? 0 );
	$completed    = (int) ( $row['completed'] ?? 0 );
	$partial      = (int) ( $row['partial'] ?? 0 );
	$uncontacted  = (int) ( $row['uncontacted'] ?? 0 );
	$rate         = $total > 0 ? round( ( $completed / $total ) * 100, 1 ) : 0.0;
	$stages       = array(
		'novo'     => (int) ( $row['stage_novo'] ?? 0 ),
		'contato'  => (int) ( $row['stage_contato'] ?? 0 ),
		'proposta' => (int) ( $row['stage_proposta'] ?? 0 ),
		'followup' => (int) ( $row['stage_followup'] ?? 0 ),
		'fechado'  => (int) ( $row['stage_fechado'] ?? 0 ),
		'perdido'  => (int) ( $row['stage_perdido'] ?? 0 ),
	);
	$closed_count = $stages['fechado'];
	$closed_rate  = $total > 0 ? round( ( $closed_count / $total ) * 100, 1 ) : 0.0;

	return array(
		'total'            => $total,
		'completed'        => $completed,
		'partial'          => $partial,
		'uncontacted'      => $uncontacted,
		'completion_rate'  => $rate,
		'stages'           => $stages,
		'in_progress_crm'  => $stages['contato'] + $stages['proposta'] + $stages['followup'],
		'closed_count'     => $closed_count,
		'closed_rate'      => $closed_rate,
		'closed_revenue'   => round( (float) ( $row['closed_revenue'] ?? 0 ), 2 ),
		'pipeline_revenue' => round( (float) ( $row['pipeline_revenue'] ?? 0 ), 2 ),
		'followup_due'     => (int) ( $row['followup_due'] ?? 0 ),
	);
}

/**
 * List responses with optional status, budget, CRM stage & search filter.
 *
 * @param string $status Filter status.
 * @param string $search Search query.
 * @param string $budget Filter investment bracket.
 * @param string $stage  Filter CRM stage.
 * @param string $today  Local today date YYYY-MM-DD.
 * @return array
 */
function ares_cf_list_responses( $status = 'all', $search = '', $budget = 'all', $stage = 'all', $today = '' ) {
	global $wpdb;
	$table  = ares_cf_table_name();
	$where  = array( '1=1' );
	$params = array();

	$status = (string) ( $status ?? 'all' );
	$search = trim( (string) ( $search ?? '' ) );
	$budget = (string) ( $budget ?? 'all' );
	$stage  = (string) ( $stage ?? 'all' );
	$today  = ares_cf_valid_today( $today );

	if ( 'completed' === $status ) {
		$where[]  = 'status = %s';
		$params[] = 'completed';
	} elseif ( 'partial' === $status ) {
		$where[]  = 'status = %s';
		$params[] = 'partial';
	} elseif ( 'uncontacted' === $status ) {
		$where[] = 'contacted = 0';
	} elseif ( 'contacted' === $status ) {
		$where[] = 'contacted = 1';
	} elseif ( 'followup_due' === $status ) {
		$where[]  = "next_action_date IS NOT NULL AND next_action_date <= %s AND crm_stage NOT IN ('fechado','perdido')";
		$params[] = $today;
	}

	$valid_stages = array_keys( ares_cf_crm_stages() );
	if ( 'all' !== $stage && in_array( $stage, $valid_stages, true ) ) {
		if ( 'novo' === $stage ) {
			$where[] = "(crm_stage = 'novo' OR crm_stage = '' OR crm_stage IS NULL)";
		} else {
			$where[]  = 'crm_stage = %s';
			$params[] = $stage;
		}
	}

	$budget_map = array(
		'low'  => 'Até R$ 200,00',
		'mid'  => 'De R$ 200,00 a R$ 400,00',
		'high' => 'Acima de R$ 400,00',
	);
	if ( 'all' !== $budget && '' !== $budget ) {
		$where[]  = 'faixa_investimento = %s';
		$params[] = $budget_map[ $budget ] ?? $budget;
	}

	if ( '' !== $search ) {
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$where[]  = '(nome LIKE %s OR instagram LIKE %s OR whatsapp LIKE %s OR profissao LIKE %s OR objetivo_principal LIKE %s OR impacto_autoestima LIKE %s OR faixa_investimento LIKE %s OR como_conheceu LIKE %s OR extra_answers LIKE %s OR next_action_note LIKE %s OR notes LIKE %s)';
		$params   = array_merge( $params, array_fill( 0, 11, $like ) );
	}

	$where_sql = implode( ' AND ', $where );
	$sql       = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY updated_at DESC, id DESC LIMIT 1000";

	if ( ! empty( $params ) ) {
		$sql = $wpdb->prepare( $sql, $params );
	}

	$rows = $wpdb->get_results( $sql, ARRAY_A );
	return is_array( $rows ) ? $rows : array();
}

/**
 * Update CRM stage, follow-up date/note, deal value, contacted flag and/or notes for a lead.
 *
 * @param int   $id   Row ID.
 * @param array $data Update payload.
 * @return bool
 */
function ares_cf_update_response( $id, array $data ) {
	global $wpdb;
	$table    = ares_cf_table_name();
	$id       = (int) $id;
	$existing = ares_cf_get_response( $id );
	if ( ! $existing ) {
		return false;
	}

	$update     = array();
	$formats    = array();
	$null_cols  = array();
	$did_change = false;
	$now        = current_time( 'mysql' );
	$valid      = array_keys( ares_cf_crm_stages() );

	if ( array_key_exists( 'crm_stage', $data ) ) {
		$stage = sanitize_text_field( (string) ( $data['crm_stage'] ?? '' ) );
		if ( in_array( $stage, $valid, true ) ) {
			$update['crm_stage']        = $stage;
			$formats[]                  = '%s';
			$update['stage_updated_at'] = $now;
			$formats[]                  = '%s';
			$update['contacted']        = ( 'novo' === $stage ) ? 0 : 1;
			$formats[]                  = '%d';
			$did_change                 = true;
		}
	} elseif ( array_key_exists( 'contacted', $data ) ) {
		$is_contacted        = ! empty( $data['contacted'] ) ? 1 : 0;
		$update['contacted'] = $is_contacted;
		$formats[]           = '%d';
		$cur_stage           = (string) ( $existing['crm_stage'] ?? 'novo' );
		if ( 1 === $is_contacted && ( 'novo' === $cur_stage || '' === $cur_stage ) ) {
			$update['crm_stage']        = 'contato';
			$formats[]                  = '%s';
			$update['stage_updated_at'] = $now;
			$formats[]                  = '%s';
		} elseif ( 0 === $is_contacted && 'contato' === $cur_stage ) {
			$update['crm_stage']        = 'novo';
			$formats[]                  = '%s';
			$update['stage_updated_at'] = $now;
			$formats[]                  = '%s';
		}
		$did_change = true;
	}

	if ( array_key_exists( 'notes', $data ) ) {
		$notes_clean     = sanitize_textarea_field( (string) ( $data['notes'] ?? '' ) );
		$update['notes'] = function_exists( 'mb_substr' ) ? mb_substr( $notes_clean, 0, 5000, 'UTF-8' ) : substr( $notes_clean, 0, 5000 );
		$formats[]       = '%s';
		$did_change      = true;
	}

	if ( array_key_exists( 'next_action_note', $data ) ) {
		$note_clean                 = sanitize_text_field( (string) ( $data['next_action_note'] ?? '' ) );
		$update['next_action_note'] = function_exists( 'mb_substr' ) ? mb_substr( $note_clean, 0, 250, 'UTF-8' ) : substr( $note_clean, 0, 250 );
		$formats[]                  = '%s';
		$did_change                 = true;
	}

	if ( array_key_exists( 'next_action_date', $data ) ) {
		$date_str = trim( sanitize_text_field( (string) ( $data['next_action_date'] ?? '' ) ) );
		if ( '' === $date_str ) {
			$null_cols[] = 'next_action_date = NULL';
			$did_change  = true;
		} elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_str ) ) {
			$update['next_action_date'] = $date_str;
			$formats[]                  = '%s';
			$did_change                 = true;
		}
	}

	if ( array_key_exists( 'deal_value', $data ) ) {
		$raw_val = trim( (string) ( $data['deal_value'] ?? '' ) );
		if ( '' === $raw_val ) {
			$null_cols[] = 'deal_value = NULL';
			$did_change  = true;
		} else {
			if ( false !== strpos( $raw_val, ',' ) ) {
				$raw_val = str_replace( '.', '', $raw_val );
				$raw_val = str_replace( ',', '.', $raw_val );
			}
			$num_str = preg_replace( '/[^0-9.]/', '', $raw_val );
			if ( '' !== $num_str && is_numeric( $num_str ) ) {
				$num                  = min( 999999.99, max( 0.0, (float) $num_str ) );
				$update['deal_value'] = number_format( $num, 2, '.', '' );
				$formats[]            = '%s';
				$did_change           = true;
			}
		}
	}

	if ( ! $did_change ) {
		return false;
	}

	if ( ! empty( $update ) ) {
		$res = $wpdb->update(
			$table,
			$update,
			array( 'id' => $id ),
			$formats,
			array( '%d' )
		);
		if ( false === $res ) {
			return false;
		}
	}

	if ( ! empty( $null_cols ) ) {
		$set_sql = implode( ', ', $null_cols );
		$res     = $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET {$set_sql} WHERE id = %d", $id ) );
		if ( false === $res ) {
			return false;
		}
	}

	return true;
}

/**
 * Delete a lead row by ID.
 *
 * @param int $id Row ID.
 * @return bool
 */
function ares_cf_delete_response( $id ) {
	global $wpdb;
	$table = ares_cf_table_name();
	$res   = $wpdb->delete( $table, array( 'id' => (int) $id ), array( '%d' ) );
	return false !== $res && $res > 0;
}
