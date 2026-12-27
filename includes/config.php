<?php
/**
 * Dynamic Form Configuration storage & sanitization for Ares Chat Form.
 *
 * @package AresChatForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the 11 legacy question IDs mapped to dedicated DB columns.
 *
 * @return array
 */
function ares_cf_legacy_question_ids() {
	return array(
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
}

/**
 * Return the core question IDs locked against deletion/disabling so CRM cards stay intact.
 *
 * @return array
 */
function ares_cf_locked_question_ids() {
	return array( 'nome', 'instagram', 'whatsapp' );
}

/**
 * Return the default form configuration for Ares Chat Form.
 *
 * @return array
 */
function ares_cf_default_form_config() {
	return array(
		'badge_text'      => 'Consultoria Online · Ares Chat Form',
		'welcome_text'    => "Seja bem-vinda!\n\nNa consultoria exclusiva você receberá:\n• Suporte completo via WhatsApp para corrigir exercícios e tirar qualquer dúvida em relação ao seu planejamento.\n• Treino periodizado e específico para o seu objetivo e individualidade.\n• Aplicativo de treino com vídeos explicativos de todos os exercícios prescritos.\n• Acesso a bônus exclusivos para alunas da consultoria.\n\nDentro da consultoria você vai receber o roteiro perfeito para maximizar seus resultados, sem treino copia e cola.",
		'intro_note_text' => 'Eu preciso que você separe um tempinho pra responder esse formulário — eu quero te conhecer melhor e entender mais sobre suas dificuldades. Ele é bem rápido, não vai demorar nem 3 minutos!',
		'closing_text'    => "Em menos de 24 horas entrarei em contato!\n\nLogo entrarei em contato para te explicar como funciona a consultoria e a consulta online!",
		'whatsapp_number' => '5500999999999',
		'site_url'        => 'https://seusite.com.br/',
		'questions'       => array(
			array(
				'id'          => 'nome',
				'type'        => 'text',
				'label'       => 'Qual é o seu nome completo?',
				'placeholder' => 'Digite seu nome completo...',
				'required'    => true,
				'enabled'     => true,
				'locked'      => true,
				'options'     => array(),
			),
			array(
				'id'          => 'instagram',
				'type'        => 'text',
				'label'       => 'Prazer, {nome}! Qual seu @ do Instagram?',
				'placeholder' => '@seuinstagram',
				'required'    => true,
				'enabled'     => true,
				'locked'      => true,
				'options'     => array(),
			),
			array(
				'id'          => 'whatsapp',
				'type'        => 'tel',
				'label'       => 'Qual seu número de WhatsApp? (com DDD)',
				'placeholder' => '(66) 99999-9999',
				'required'    => true,
				'enabled'     => true,
				'locked'      => true,
				'options'     => array(),
			),
			array(
				'id'          => 'profissao',
				'type'        => 'text',
				'label'       => 'Qual sua profissão?',
				'placeholder' => 'Ex.: Advogada, médica, empresária, estudante...',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(),
			),
			array(
				'id'          => 'objetivo_principal',
				'type'        => 'choice',
				'label'       => 'Qual seu principal objetivo hoje?',
				'placeholder' => '',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(
					'Desenvolver e empinar glúteos',
					'Emagrecer e definir',
					'Ganhar massa muscular (hipertrofia)',
					'Voltar a treinar com constância',
				),
			),
			array(
				'id'          => 'tempo_tentando',
				'type'        => 'choice',
				'label'       => 'E há quanto tempo vem tentando chegar nele sem ter o resultado que busca?',
				'placeholder' => '',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(
					'Menos de 6 meses',
					'Entre 6 meses e 1 ano',
					'De 1 a 3 anos',
					'Mais de 3 anos',
				),
			),
			array(
				'id'          => 'impacto_autoestima',
				'type'        => 'textarea',
				'label'       => 'O quanto isso impacta na sua vida pessoal e autoestima hoje?',
				'placeholder' => 'Me conte como você se sente hoje em relação a isso...',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(),
			),
			array(
				'id'          => 'tempo_treino',
				'type'        => 'textarea',
				'label'       => 'Há quanto tempo você treina? Me fale brevemente sobre como estão seus treinos atualmente',
				'placeholder' => 'Conte rapidamente há quanto tempo treina e como está sua rotina hoje...',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(),
			),
			array(
				'id'          => 'investiu_consultoria',
				'type'        => 'choice',
				'label'       => 'Já investiu em consultoria online antes?',
				'placeholder' => '',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(
					'Já sim e gostei',
					'Nunca fiz',
					'Fiz e não gostei',
				),
			),
			array(
				'id'          => 'faixa_investimento',
				'type'        => 'choice',
				'label'       => 'Hoje, qual faixa de investimento mensal faz sentido pra você ter um acompanhamento 100% individual?',
				'placeholder' => '',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(
					'Até R$ 200,00',
					'De R$ 200,00 a R$ 400,00',
					'Acima de R$ 400,00',
				),
			),
			array(
				'id'          => 'como_conheceu',
				'type'        => 'text',
				'label'       => 'Como conheceu meu perfil?',
				'placeholder' => 'Ex.: Reels do Instagram, indicação de amiga, anúncio...',
				'required'    => true,
				'enabled'     => true,
				'locked'      => false,
				'options'     => array(),
			),
		),
	);
}

/**
 * Truncate string safely with UTF-8 awareness.
 *
 * @param string $value Input string.
 * @param int    $max   Max length.
 * @return string
 */
function ares_cf_substr( $value, $max ) {
	$str = (string) $value;
	return function_exists( 'mb_substr' ) ? mb_substr( $str, 0, $max, 'UTF-8' ) : substr( $str, 0, $max );
}

/**
 * Sanitize and normalize a form configuration payload.
 *
 * @param array $raw Raw config payload.
 * @return array|WP_Error
 */
function ares_cf_sanitize_form_config( array $raw ) {
	$defaults       = ares_cf_default_form_config();
	$locked_ids     = ares_cf_locked_question_ids();
	$default_by_id  = array();
	foreach ( $defaults['questions'] as $dq ) {
		$default_by_id[ $dq['id'] ] = $dq;
	}

	$badge = trim( sanitize_text_field( (string) ( $raw['badge_text'] ?? $defaults['badge_text'] ) ) );
	if ( '' === $badge ) {
		$badge = $defaults['badge_text'];
	}
	$badge = ares_cf_substr( $badge, 120 );

	$welcome = ares_cf_substr( sanitize_textarea_field( (string) ( $raw['welcome_text'] ?? $defaults['welcome_text'] ) ), 3000 );
	$intro   = ares_cf_substr( sanitize_textarea_field( (string) ( $raw['intro_note_text'] ?? $defaults['intro_note_text'] ) ), 3000 );
	$closing = ares_cf_substr( sanitize_textarea_field( (string) ( $raw['closing_text'] ?? $defaults['closing_text'] ) ), 3000 );

	$wa_digits = (string) preg_replace( '/\D+/', '', (string) ( $raw['whatsapp_number'] ?? $defaults['whatsapp_number'] ) );
	if ( strlen( $wa_digits ) < 10 || strlen( $wa_digits ) > 15 ) {
		$wa_digits = $defaults['whatsapp_number'];
	}

	$site_url = esc_url_raw( trim( (string) ( $raw['site_url'] ?? $defaults['site_url'] ) ) );
	if ( '' === $site_url ) {
		$site_url = $defaults['site_url'];
	}

	$raw_questions = isset( $raw['questions'] ) && is_array( $raw['questions'] ) ? $raw['questions'] : $defaults['questions'];
	$raw_questions = array_slice( $raw_questions, 0, 30 );
	$valid_types   = array( 'text', 'textarea', 'tel', 'choice' );

	$clean_questions = array();
	$used_ids        = array();
	$seen_locked     = array();

	foreach ( $raw_questions as $index => $rq ) {
		if ( ! is_array( $rq ) ) {
			continue;
		}

		$raw_id = strtolower( trim( (string) ( $rq['id'] ?? '' ) ) );
		$raw_id = (string) preg_replace( '/[^a-z0-9_]/', '_', $raw_id );
		$raw_id = trim( $raw_id, '_' );

		if ( '' === $raw_id || ! preg_match( '/^[a-z][a-z0-9_]{1,40}$/', $raw_id ) || isset( $used_ids[ $raw_id ] ) ) {
			$raw_id = 'q_' . substr( md5( wp_json_encode( $rq ) . '|' . $index . '|' . microtime( true ) ), 0, 8 );
		}
		$used_ids[ $raw_id ] = true;

		$is_locked = in_array( $raw_id, $locked_ids, true );
		$type      = sanitize_text_field( (string) ( $rq['type'] ?? 'text' ) );
		if ( ! in_array( $type, $valid_types, true ) ) {
			$type = 'text';
		}

		$label = trim( sanitize_textarea_field( (string) ( $rq['label'] ?? '' ) ) );
		if ( '' === $label ) {
			return new WP_Error( 'invalid_question_label', 'Todas as perguntas precisam ter um texto.', array( 'status' => 400 ) );
		}
		$label = ares_cf_substr( $label, 500 );

		$placeholder = ares_cf_substr( trim( sanitize_text_field( (string) ( $rq['placeholder'] ?? '' ) ) ), 250 );
		$enabled     = ! empty( $rq['enabled'] );
		$required    = ! array_key_exists( 'required', $rq ) || ! empty( $rq['required'] );
		$options     = array();

		if ( $is_locked && isset( $default_by_id[ $raw_id ] ) ) {
			$type        = $default_by_id[ $raw_id ]['type'];
			$enabled     = true;
			$required    = true;
			$seen_locked[ $raw_id ] = true;
		}

		if ( 'choice' === $type ) {
			$raw_opts = isset( $rq['options'] ) && is_array( $rq['options'] ) ? $rq['options'] : array();
			foreach ( array_slice( $raw_opts, 0, 12 ) as $opt ) {
				$clean_opt = ares_cf_substr( trim( sanitize_text_field( (string) $opt ) ), 140 );
				if ( '' !== $clean_opt && ! in_array( $clean_opt, $options, true ) ) {
					$options[] = $clean_opt;
				}
			}
			if ( count( $options ) < 2 ) {
				return new WP_Error(
					'invalid_choice_options',
					sprintf( 'A pergunta "%s" precisa ter pelo menos 2 opções preenchidas.', $label ),
					array( 'status' => 400 )
				);
			}
			$placeholder = '';
		}

		$clean_questions[] = array(
			'id'          => $raw_id,
			'type'        => $type,
			'label'       => $label,
			'placeholder' => $placeholder,
			'required'    => (bool) $required,
			'enabled'     => (bool) $enabled,
			'locked'      => $is_locked,
			'options'     => $options,
		);
	}

	// Safety net: ensure locked CRM base fields always exist even if omitted in a crafted request.
	$missing_locked = array();
	foreach ( $locked_ids as $lid ) {
		if ( empty( $seen_locked[ $lid ] ) && isset( $default_by_id[ $lid ] ) ) {
			$missing_locked[] = $default_by_id[ $lid ];
		}
	}
	if ( ! empty( $missing_locked ) ) {
		$clean_questions = array_merge( $missing_locked, $clean_questions );
	}

	return array(
		'badge_text'      => $badge,
		'welcome_text'    => $welcome,
		'intro_note_text' => $intro,
		'closing_text'    => $closing,
		'whatsapp_number' => $wa_digits,
		'site_url'        => $site_url,
		'questions'       => $clean_questions,
	);
}

/**
 * Retrieve stored form configuration merged with defaults.
 *
 * @return array
 */
function ares_cf_get_form_config() {
	$saved    = get_option( 'ares_cf_form_config', null );
	$defaults = ares_cf_default_form_config();
	if ( ! is_array( $saved ) || empty( $saved['questions'] ) ) {
		return $defaults;
	}

	$sanitized = ares_cf_sanitize_form_config( $saved );
	return is_wp_error( $sanitized ) ? $defaults : $sanitized;
}

/**
 * Persist sanitized form configuration to wp_options.
 *
 * @param array $raw Raw config payload.
 * @return array|WP_Error
 */
function ares_cf_save_form_config( array $raw ) {
	$sanitized = ares_cf_sanitize_form_config( $raw );
	if ( is_wp_error( $sanitized ) ) {
		return $sanitized;
	}

	update_option( 'ares_cf_form_config', $sanitized, false );
	return $sanitized;
}

/**
 * Reset form configuration back to defaults.
 *
 * @return array
 */
function ares_cf_reset_form_config() {
	$defaults = ares_cf_default_form_config();
	update_option( 'ares_cf_form_config', $defaults, false );
	return $defaults;
}
