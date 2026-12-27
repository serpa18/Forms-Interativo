<?php
/**
 * Admin /respostas Login & Responses Dashboard template.
 *
 * @package AresChatForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$logo_url    = ARES_CF_URL . 'assets/brand-logo.svg?ver=' . ARES_CF_VERSION;
$favicon_url = ARES_CF_URL . 'assets/brand-logo.svg?ver=' . ARES_CF_VERSION;
$rest_base   = rest_url( 'ares-form/v1/' );
$rest_nonce  = $is_authorized ? wp_create_nonce( 'wp_rest' ) : '';
$export_url  = $is_authorized ? wp_nonce_url( rest_url( 'ares-form/v1/export' ), 'wp_rest' ) : '';
$current_user = $is_authorized ? wp_get_current_user() : null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php echo $is_authorized ? 'CRM & Respostas · Ares Chat Form' : 'Login · Ares Chat Form'; ?></title>
	<meta name="theme-color" content="#0B0B10" />
	<link rel="icon" href="<?php echo esc_url( $favicon_url ); ?>" />
	<link rel="preconnect" href="https://fonts.googleapis.com" />
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
	<link rel="stylesheet" href="<?php echo esc_url( ARES_CF_URL . 'assets/admin.css?ver=' . ARES_CF_VERSION ); ?>" />
</head>
<body>
<?php if ( ! $is_authorized ) : ?>
	<main class="screen login">
		<div class="login-card">
			<div class="brand-row">
				<img src="<?php echo esc_url( $logo_url ); ?>" width="34" height="36" alt="Logo Ares Chat Form" class="brand-logo" />
				<div>
					<span class="eyebrow">PAINEL PRIVADO</span>
					<strong class="brand-title">Ares Chat Form · Respostas</strong>
				</div>
			</div>

			<h1>Entrar no painel</h1>
			<p class="help">Use seu usuário (ou e-mail) e senha do WordPress para acessar todas as respostas da consultoria.</p>

			<?php if ( ! empty( $login_error ) ) : ?>
				<div class="alert-error" role="alert"><?php echo esc_html( $login_error ); ?></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( home_url( '/respostas' ) ); ?>" class="login-form">
				<?php wp_nonce_field( 'ares_cf_login' ); ?>
				<input type="hidden" name="ares_cf_action" value="login" />

				<label class="stack">
					<span>Usuário ou e-mail</span>
					<input class="field boxed" type="text" name="log" autocomplete="username" required placeholder="seu-usuario" />
				</label>

				<label class="stack">
					<span>Senha</span>
					<input class="field boxed" type="password" name="pwd" autocomplete="current-password" required placeholder="••••••••" />
				</label>

				<button type="submit" class="primary full">Entrar no Painel</button>
			</form>

			<div class="login-links">
				<a href="<?php echo esc_url( wp_lostpassword_url( home_url( '/respostas' ) ) ); ?>">Esqueci minha senha</a>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">← Voltar ao formulário</a>
			</div>
		</div>
	</main>
<?php else : ?>
	<main class="screen admin" id="ares-admin-app"
		data-rest-base="<?php echo esc_url( $rest_base ); ?>"
		data-nonce="<?php echo esc_attr( $rest_nonce ); ?>"
		data-export-url="<?php echo esc_url( $export_url ); ?>">

		<header class="admin-bar">
			<div class="bar-inner">
				<div class="bar-brand">
					<img src="<?php echo esc_url( $logo_url ); ?>" width="28" height="29" alt="Logo" class="brand-logo sm" />
					<div>
						<strong>CRM · Ares Chat Form</strong>
						<small><?php echo esc_html( $current_user ? $current_user->user_login : 'Admin' ); ?></small>
					</div>
				</div>

				<div class="bar-tabs" role="tablist" aria-label="Seções do painel">
					<button type="button" class="bar-tab on" id="tab-crm-btn" data-main-tab="crm" role="tab" aria-selected="true">CRM / Respostas</button>
					<button type="button" class="bar-tab" id="tab-editor-btn" data-main-tab="editor" role="tab" aria-selected="false">Editar Formulário</button>
				</div>

				<div class="bar-actions">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener" class="mini-btn">Ver Formulário ↗</a>
					<a href="<?php echo esc_url( $export_url ); ?>" class="mini-btn" id="ares-export-btn">Exportar CSV</a>
					<button type="button" class="mini-btn" id="ares-refresh-btn">Atualizar</button>
					<form method="post" action="<?php echo esc_url( home_url( '/respostas' ) ); ?>" style="margin:0;">
						<?php wp_nonce_field( 'ares_cf_logout' ); ?>
						<input type="hidden" name="ares_cf_action" value="logout" />
						<button type="submit" class="mini-btn danger">Sair</button>
					</form>
				</div>
			</div>
		</header>

		<section class="admin-body">
			<div id="ares-tab-crm">
				<div class="stats" id="ares-stats-grid">
				<button type="button" class="stat" data-kpi-filter="all">
					<span id="stat-total">—</span>
					<small>Total de Leads</small>
					<em class="stat-sub" id="stat-total-sub">—</em>
				</button>
				<button type="button" class="stat novo" data-kpi-stage="novo">
					<span id="stat-novo">—</span>
					<small>Novos Leads</small>
					<em class="stat-sub" id="stat-novo-sub">Aguardando 1º contato</em>
				</button>
				<button type="button" class="stat active" id="kpi-active-card" data-kpi-filter="followup_due">
					<span id="stat-active">—</span>
					<small>Em Atendimento</small>
					<em class="stat-sub" id="stat-active-sub">Conversa, proposta e follow-up</em>
				</button>
				<button type="button" class="stat rate" data-kpi-stage="fechado">
					<span id="stat-closed">—</span>
					<small>Fechados (Alunas)</small>
					<em class="stat-sub" id="stat-closed-sub">0% conversão</em>
				</button>
			</div>

			<div class="toolbar">
				<div class="filters" role="tablist" aria-label="Filtrar por etapa ou status">
					<button type="button" class="chip on" data-filter="all">Todos <em class="chip-count" id="cnt-all">0</em></button>
					<button type="button" class="chip" data-stage="novo"><i class="dot st-novo"></i>Novos <em class="chip-count" id="cnt-novo">0</em></button>
					<button type="button" class="chip" data-stage="contato"><i class="dot st-contato"></i>Em Conversa <em class="chip-count" id="cnt-contato">0</em></button>
					<button type="button" class="chip" data-stage="proposta"><i class="dot st-proposta"></i>Proposta <em class="chip-count" id="cnt-proposta">0</em></button>
					<button type="button" class="chip" data-stage="followup"><i class="dot st-followup"></i>Follow-up <em class="chip-count" id="cnt-followup">0</em></button>
					<button type="button" class="chip" data-stage="fechado"><i class="dot st-fechado"></i>Fechados <em class="chip-count" id="cnt-fechado">0</em></button>
					<button type="button" class="chip" data-stage="perdido"><i class="dot st-perdido"></i>Não Fechou <em class="chip-count" id="cnt-perdido">0</em></button>
					<button type="button" class="chip alert-chip" data-filter="followup_due" id="chip-followup-due" hidden>Follow-up Pendente <em class="chip-count" id="cnt-due">0</em></button>
					<button type="button" class="chip" data-filter="partial">Incompletos <em class="chip-count" id="cnt-partial">0</em></button>
				</div>
				<div class="toolbar-right">
					<div class="view-switch" role="group" aria-label="Modo de visualização">
						<button type="button" class="vbtn on" id="view-kanban-btn" data-view="kanban">Funil</button>
						<button type="button" class="vbtn" id="view-list-btn" data-view="list">Lista</button>
					</div>
					<select id="ares-budget-filter" class="field boxed budget-select" aria-label="Filtrar por investimento">
						<option value="all">Investimento: Todos</option>
						<option value="high">Acima de R$ 400,00</option>
						<option value="mid">De R$ 200,00 a R$ 400,00</option>
						<option value="low">Até R$ 200,00</option>
					</select>
					<input type="search" id="ares-search-input" class="field boxed search" placeholder="Buscar nome, @insta, WhatsApp, objetivo, próximo passo..." />
				</div>
			</div>

			<div id="ares-loading" class="empty-state">Carregando CRM...</div>
			<div id="ares-empty" class="empty-state" hidden>Nenhuma resposta encontrada para este filtro.</div>

			<div class="kanban-board" id="ares-kanban-board" hidden></div>

			<div class="table-wrap" id="ares-table-wrap" hidden>
				<table class="data-table">
					<thead>
						<tr>
							<th>Etapa CRM</th>
							<th>Cliente</th>
							<th>Objetivo</th>
							<th>Investimento</th>
							<th>Follow-up</th>
							<th>Recebido</th>
							<th>Ações</th>
						</tr>
					</thead>
					<tbody id="ares-table-body"></tbody>
				</table>
			</div>

			<div class="mobile-cards" id="ares-mobile-cards" hidden></div>
			</div>

			<div id="ares-tab-editor" class="ed-wrap" hidden>
				<div class="ed-header">
					<div>
						<h2>Editor do Formulário</h2>
						<p>Edite textos, opções de escolha, ordem e perguntas. Tudo entra no ar na hora no link principal.</p>
					</div>
					<div class="ed-header-actions">
						<button type="button" class="mini-btn danger" id="editor-reset-btn">Restaurar padrão</button>
						<button type="button" class="mini-btn lime" id="editor-save-btn">Salvar alterações</button>
					</div>
				</div>

				<div class="ed-card">
					<div class="ed-card-head">
						<h3>Mensagens e Configurações</h3>
					</div>
					<div class="ed-grid">
						<label class="stack">
							<span>Título do topo (Selo)</span>
							<input type="text" id="ed-badge-text" class="field boxed" maxlength="120" placeholder="Consultoria Online · Sua Marca" />
						</label>
						<label class="stack">
							<span>WhatsApp de destino (com 55 + DDD)</span>
							<input type="text" inputmode="numeric" id="ed-whatsapp" class="field boxed" maxlength="20" placeholder="5500999999999" />
						</label>
						<label class="stack">
							<span>Link do botão "Voltar ao site"</span>
							<input type="url" id="ed-site-url" class="field boxed" placeholder="https://seusite.com.br/" />
						</label>
					</div>
					<label class="stack">
						<span>Mensagem inicial de boas-vindas</span>
						<textarea id="ed-welcome" class="field boxed" rows="5" maxlength="3000"></textarea>
					</label>
					<label class="stack">
						<span>Aviso rápido antes da 1ª pergunta (deixe vazio para ocultar)</span>
						<textarea id="ed-intro-note" class="field boxed" rows="2" maxlength="3000"></textarea>
					</label>
					<label class="stack">
						<span>Mensagem final após enviar o formulário</span>
						<textarea id="ed-closing" class="field boxed" rows="3" maxlength="3000"></textarea>
					</label>
				</div>

				<div class="ed-card">
					<div class="ed-card-head">
						<div>
							<h3>Perguntas do Formulário</h3>
							<span class="ed-sub" id="ed-questions-count">11 perguntas · 11 ativas</span>
						</div>
						<button type="button" class="mini-btn purple" id="ed-add-question-btn">+ Adicionar pergunta</button>
					</div>
					<p class="ed-tip">Dica: use <code>{nome}</code> no texto de qualquer pergunta se quiser puxar automaticamente o primeiro nome da aluna (ex.: <em>Prazer, {nome}! Qual...</em>). Campos fixos do CRM não podem ser excluídos.</p>
					<div class="ed-questions-list" id="ed-questions-list"></div>
				</div>

				<div class="ed-footer-bar">
					<span class="save-msg" id="editor-save-msg"></span>
					<button type="button" class="mini-btn lime" id="editor-save-btn-bottom">Salvar alterações</button>
				</div>
			</div>
		</section>
	</main>

	<div class="sheet-backdrop" id="ares-drawer-backdrop" hidden>
		<div class="sheet" role="dialog" aria-modal="true" aria-labelledby="drawer-lead-name">
			<div class="sheet-top">
				<div>
					<div class="drawer-badges">
						<span class="tag" id="drawer-stage-tag">—</span>
						<span class="tag" id="drawer-status-tag">—</span>
					</div>
					<h2 id="drawer-lead-name">Lead</h2>
				</div>
				<button type="button" class="ghost-close" id="drawer-close-btn" aria-label="Fechar detalhes">✕</button>
			</div>

			<div class="sheet-body" id="drawer-body"></div>
		</div>
	</div>

	<div class="crm-toast" id="ares-toast" role="status" aria-live="polite" hidden></div>

	<script defer src="<?php echo esc_url( ARES_CF_URL . 'assets/admin.js?ver=' . ARES_CF_VERSION ); ?>"></script>
<?php endif; ?>
</body>
</html>
