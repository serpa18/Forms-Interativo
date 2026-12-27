# Ares Chat Form

![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759B?logo=wordpress&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)
![Versão](https://img.shields.io/badge/vers%C3%A3o-1.3.0-7C3AED)
![Licença](https://img.shields.io/badge/licen%C3%A7a-MIT-22C55E)

Plugin WordPress completo para qualificação de leads em **formato de chat interativo**, com **salvamento incremental**, **captura automática de UTMs**, **CRM Kanban integrado em `/respostas`** e **editor visual de perguntas sem código em `/respostas#editor`** (com atalho em `/editar`).

> Versão pública higienizada com dados e ativos visuais genéricos (`brand-logo.svg`, `coach-avatar.svg` e configurações padrão de exemplo), pronta para ser instalada e personalizada por qualquer profissional ou consultoria.

---

## Capturas de tela

> Todas as imagens abaixo utilizam dados fictícios de demonstração.

### Formulário conversacional (Desktop e Mobile)

| Desktop (conversa em andamento) | Mobile (boas-vindas e 1ª pergunta) |
| --- | --- |
| <img src="docs/screenshots/chat-form.png" alt="Formulário conversacional Ares Chat Form no desktop" width="600" /> | <img src="docs/screenshots/chat-mobile.png" alt="Formulário conversacional Ares Chat Form no celular" width="220" /> |

### Painel CRM · Funil Kanban (`/respostas`)

![Painel CRM Kanban do Ares Chat Form](docs/screenshots/crm-kanban.png)

### Detalhes do lead na gaveta lateral

![Gaveta lateral de detalhes do lead no CRM](docs/screenshots/crm-drawer.png)

### Editor visual do formulário (`/respostas#editor` / `/editar`)

![Editor visual do formulário no painel Ares Chat Form](docs/screenshots/form-editor.png)

---

## Principais funcionalidades

### 1. Formulário conversacional (`/`)
- Interface em formato de conversa (uma pergunta por vez) com indicador de progresso e animações suaves de digitação.
- Interpolação dinâmica de `{nome}` no enunciado de qualquer pergunta (ex.: `Prazer, {nome}! Qual seu @ do Instagram?`).
- Suporte a 4 formatos de resposta: **Texto curto**, **Texto longo**, **Botões de escolha** e **Telefone / WhatsApp** (com máscara brasileira automática).
- Perguntas obrigatórias ou opcionais (exibe `"Pular pergunta →"` automaticamente quando opcional).
- **Salvamento incremental automático**: cada resposta já é persistida na tabela personalizada (`wp_ares_form_responses`) antes mesmo da conclusão, permitindo acompanhar abandonos parciais.
- Captura automática de parâmetros de rastreamento (`utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term`, `fbclid`, `gclid` e `referrer`).
- Proteção anti-spam com campo **honeypot** invisível (`company_hp`) e **rate limiting** por IP (60 requisições a cada 10 minutos via transient do WordPress).
- Disparo opcional do evento `ares_form_complete` no `dataLayer` (compatível com Google Tag Manager).

### 2. Painel CRM & Respostas (`/respostas`)
- Tela de login dedicada integrada à autenticação nativa do WordPress (restrita a usuários com permissão `manage_options`).
- Indicadores de desempenho no topo: **Total de Leads**, taxa de conclusão, **Novos Leads**, **Em Atendimento** e **Fechados (Alunas)** / taxa de conversão.
- Duas visualizações: **Funil (Kanban)** e **Lista**.
- Gestão completa por lead em gaveta lateral:
  - Etapas do funil em 1 clique: `Novo Lead`, `Em Conversa`, `Proposta / Consulta`, `Follow-up`, `Fechou (Aluna)` e `Não Fechou`.
  - Data e descrição de próximo follow-up (atalhos `Hoje`, `Amanhã`, `+3 dias`).
  - Valor estimado do plano (`R$`).
  - Histórico e anotações com botão `+ Carimbar data`.
  - Atalhos diretos para abrir **WhatsApp** (com mensagens prontas para 1º contato, follow-up e consulta) e **Instagram**.
  - Exclusão segura com confirmação em 2 cliques.
- Busca textual abrangendo respostas fixas, campos personalizados (`extra_answers`) e filtros por etapa, status e faixa de investimento.
- **Exportação CSV** em UTF-8 com BOM (compatível com Excel/Google Sheets), incluindo colunas dinâmicas para todas as perguntas personalizadas criadas no editor.

### 3. Editor Visual do Formulário (`/respostas#editor` ou `/editar`)
- Edição em tempo real direto pelo painel administrativo, sem mexer em código:
  - Título do topo (selo)
  - WhatsApp de destino (`55 + DDD + número`)
  - Link do botão `"Voltar ao site"`
  - Mensagem inicial de boas-vindas
  - Aviso rápido antes da 1ª pergunta (deixe vazio para ocultar)
  - Mensagem final após envio
- Até **30 perguntas** configuráveis: editar texto/placeholder, trocar formato, gerenciar opções de escolha, reordenar (`↑ Subir` / `↓ Descer`), ativar/desativar, alternar obrigatoriedade, adicionar e remover perguntas novas.
- **Campos fixos do CRM protegidos** (`nome`, `instagram`, `whatsapp`) para garantir que os cards e links de contato no funil continuem funcionando.
- Respostas de perguntas personalizadas são salvas em JSON na coluna `extra_answers` e renderizadas automaticamente na gaveta do lead e no CSV.
- Opção **`Restaurar padrão`** (com confirmação em 2 cliques).

---

## Stack & Estrutura de pastas

- **Backend:** PHP 7.4+, WordPress REST API, `$wpdb` + `dbDelta`
- **Frontend:** HTML5, CSS3 responsivo (dark theme roxo), JavaScript vanilla (zero dependências de build/npm)

```text
ares-chat-form/
├── ares-chat-form.php          # Bootstrap do plugin, rotas /, /respostas, /editar e REST API
├── includes/
│   ├── config.php              # Configuração dinâmica do formulário (option ares_cf_form_config)
│   ├── db.php                  # Schema, migração automática (dbDelta), CRUD e consultas do CRM
│   ├── template-chat.php       # Template do formulário conversacional servido em /
│   └── template-respostas.php  # Template de login, painel CRM Kanban e editor visual em /respostas
├── assets/
│   ├── chat.css                # Estilos responsivos do formulário em chat
│   ├── chat.js                 # Lógica dinâmica do chat, máscaras, validações e salvamento
│   ├── admin.css               # Estilos do login, CRM Kanban, gaveta lateral e editor
│   ├── admin.js                # Lógica do CRM, filtros, gaveta, WhatsApp e editor visual
│   ├── brand-logo.svg          # Logo vetorial genérica (substituível pela sua marca)
│   └── coach-avatar.svg        # Avatar vetorial genérico (substituível pela sua foto)
├── docs/
│   └── screenshots/            # Capturas de tela de demonstração exibidas no README
├── .gitignore
├── LICENSE
└── README.md
```

---

## Como instalar no WordPress

### Opção 1: Via painel do WordPress (ZIP)
1. Compacte a pasta `ares-chat-form/` em um arquivo `ares-chat-form.zip`.
2. No painel do WordPress, acesse **Plugins → Adicionar novo → Enviar plugin**.
3. Envie o `.zip`, clique em **Instalar agora** e depois em **Ativar plugin**.

### Opção 2: Via FTP / Gerenciador de Arquivos
1. Copie a pasta `ares-chat-form/` para `wp-content/plugins/ares-chat-form/`.
2. Ative **Ares Chat Form** em **Plugins → Plugins instalados**.

Na ativação (ou no primeiro carregamento após atualização), a tabela `{$wpdb->prefix}ares_form_responses` é criada/atualizada automaticamente via `dbDelta`.

> **Dica:** mantenha os **Links Permanentes** do WordPress ativos (ex.: *Nome do post*) para garantir o roteamento limpo de `/`, `/respostas`, `/editar` e `/wp-json/`.

---

## Configuração rápida

1. Acesse `https://seudominio.com/respostas` (ou `/editar`) e entre com sua conta de administrador do WordPress.
2. Na aba **`Editar Formulário`**, atualize:
   - **Título do topo (Selo)**
   - **WhatsApp de destino** (`55 + DDD + número`)
   - **Link do botão "Voltar ao site"**
   - **Mensagens** e **perguntas** conforme seu atendimento.
3. Clique em **`Salvar alterações`** — as mudanças entram no ar imediatamente no link principal (`/`).

### Identidade visual personalizada
Substitua os arquivos vetoriais abaixo pelos da sua marca (mantendo os mesmos nomes):
- `assets/brand-logo.svg` — ícone/logo exibido no topo e favicon
- `assets/coach-avatar.svg` — foto/avatar exibido nas mensagens do chat

### Google Tag Manager (opcional)
O template não inclui nenhum ID fixo de terceiros. Para habilitar o GTM, adicione no `wp-config.php`:

```php
define( 'ARES_CF_GTM_ID', 'GTM-XXXXXXX' );
```

Ou utilize o filtro WordPress `ares_cf_gtm_id`.

---

## Endpoints REST (`/wp-json/ares-form/v1`)

| Método | Rota | Acesso | Descrição |
| --- | --- | --- | --- |
| `POST` | `/submit` | Público (honeypot + rate limit) | Cria ou atualiza resposta incremental e conclui envio |
| `GET` | `/responses` | Admin (`manage_options`) | Lista respostas e estatísticas do CRM (com filtros) |
| `PATCH` | `/responses/{id}` | Admin (`manage_options`) | Atualiza etapa CRM, follow-up, valor e anotações |
| `DELETE` | `/responses/{id}` | Admin (`manage_options`) | Exclui uma resposta específica |
| `GET` | `/export` | Admin (`manage_options` + nonce) | Exporta respostas em CSV (UTF-8 com BOM) com colunas dinâmicas |
| `GET` | `/config` | Admin (`manage_options`) | Retorna configuração atual e valores padrão do formulário |
| `POST` | `/config` | Admin (`manage_options`) | Salva alterações ou restaura a configuração padrão |

---

## Segurança e privacidade

- Acesso administrativo restrito a usuários autenticados com capacidade `manage_options` e validação de **nonces** do WordPress (`wp_rest` e `ares_cf_login`).
- Consultas SQL parametrizadas com `$wpdb->prepare()`.
- Sanitização de entrada (`sanitize_text_field`, `sanitize_textarea_field`, `sanitize_key`, `esc_url_raw`) e escape de saída (`esc_html`, `esc_attr`, `esc_url`, `esc_js`).
- Proteção contra abuso no endpoint público via campo **honeypot** invisível e **rate limit** por hash de IP.
- Cabeçalhos `noindex, nofollow` e `no-cache` nas rotas privadas e endpoints REST para evitar cache ou indexação indevida.

---

## Licença

Distribuído sob a licença **MIT**. Veja o arquivo [LICENSE](LICENSE) para mais detalhes.
