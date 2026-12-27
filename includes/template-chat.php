<?php
/**
 * Interactive Chat Form template served at /.
 *
 * @package AresChatForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$form_config   = ares_cf_get_form_config();
$enabled_count = 0;
foreach ( ( $form_config['questions'] ?? array() ) as $cfg_q ) {
	if ( ! empty( $cfg_q['enabled'] ) ) {
		$enabled_count++;
	}
}
$enabled_count = max( 1, $enabled_count );

$endpoint_url  = rest_url( 'ares-form/v1/submit' );
$avatar_url    = ARES_CF_URL . 'assets/coach-avatar.svg?ver=' . ARES_CF_VERSION;
$logo_url      = ARES_CF_URL . 'assets/brand-logo.svg?ver=' . ARES_CF_VERSION;
$favicon_url   = ARES_CF_URL . 'assets/brand-logo.svg?ver=' . ARES_CF_VERSION;
$badge_text    = (string) ( $form_config['badge_text'] ?? 'Consultoria Online · Ares Chat Form' );
$wa_number     = (string) ( $form_config['whatsapp_number'] ?? '5500999999999' );
$site_url      = (string) ( $form_config['site_url'] ?? 'https://seusite.com.br/' );
$gtm_id        = defined( 'ARES_CF_GTM_ID' ) ? (string) ARES_CF_GTM_ID : '';
$gtm_id        = sanitize_text_field( (string) apply_filters( 'ares_cf_gtm_id', $gtm_id ) );
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
	<title><?php echo esc_html( $badge_text ); ?></title>
	<meta name="description" content="Preencha o questionário rápido de qualificação da consultoria online." />
	<meta name="theme-color" content="#0B0B10" />
	<link rel="icon" href="<?php echo esc_url( $favicon_url ); ?>" />
	<link rel="preconnect" href="https://fonts.googleapis.com" />
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
	<?php if ( '' !== $gtm_id ) : ?>
	<link rel="preconnect" href="https://www.googletagmanager.com" />
	<?php endif; ?>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
	<link rel="stylesheet" href="<?php echo esc_url( ARES_CF_URL . 'assets/chat.css?ver=' . ARES_CF_VERSION ); ?>" />
	<?php if ( '' !== $gtm_id ) : ?>
	<!-- Google Tag Manager -->
	<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
	new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
	j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
	'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
	})(window,document,'script','dataLayer','<?php echo esc_js( $gtm_id ); ?>');</script>
	<!-- End Google Tag Manager -->
	<?php endif; ?>
</head>
<body>
	<?php if ( '' !== $gtm_id ) : ?>
	<!-- Google Tag Manager (noscript) -->
	<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr( $gtm_id ); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
	<!-- End Google Tag Manager (noscript) -->
	<?php endif; ?>

	<main class="screen chat" id="ares-chat-app"
		data-endpoint="<?php echo esc_url( $endpoint_url ); ?>"
		data-avatar="<?php echo esc_url( $avatar_url ); ?>"
		data-whatsapp="<?php echo esc_attr( $wa_number ); ?>"
		data-site-url="<?php echo esc_url( $site_url ); ?>">

		<div class="progress" aria-hidden="true">
			<div class="progress-fill" id="ares-progress" style="width: 0%;"></div>
		</div>

		<div class="chat-scroll" id="ares-chat-scroll">
			<div class="chat-thread" id="ares-chat-thread" aria-live="polite">
				<div class="chat-top-row">
					<div class="chat-badge">
						<img src="<?php echo esc_url( $logo_url ); ?>" width="22" height="23" alt="Logo" class="chat-badge-logo" />
						<span><?php echo esc_html( $badge_text ); ?></span>
					</div>
					<span class="chat-step-pill" id="ares-step-counter">1 de <?php echo esc_html( (string) $enabled_count ); ?></span>
				</div>
			</div>
		</div>

		<input type="text" id="ares-hp-field" name="company_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="ares-hp" />
	</main>

	<script>window.ARES_FORM_CONFIG = <?php echo wp_json_encode( $form_config ); ?>;</script>
	<script defer src="<?php echo esc_url( ARES_CF_URL . 'assets/chat.js?ver=' . ARES_CF_VERSION ); ?>"></script>
</body>
</html>
