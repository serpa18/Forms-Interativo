(function () {
  "use strict";

  var app = document.getElementById("ares-admin-app");
  if (!app) return;

  var restBase = app.getAttribute("data-rest-base");
  var nonce = app.getAttribute("data-nonce");

  var STAGES = [
    { key: "novo", label: "Novo Lead", short: "Novo Lead", cls: "st-novo" },
    { key: "contato", label: "Em Conversa", short: "Em Conversa", cls: "st-contato" },
    { key: "proposta", label: "Proposta / Consulta", short: "Proposta", cls: "st-proposta" },
    { key: "followup", label: "Follow-up", short: "Follow-up", cls: "st-followup" },
    { key: "fechado", label: "Fechou (Aluna)", short: "Fechou ✓", cls: "st-fechado" },
    { key: "perdido", label: "Não Fechou", short: "Não Fechou", cls: "st-perdido" }
  ];

  var STAGE_MAP = {};
  STAGES.forEach(function (s) {
    STAGE_MAP[s.key] = s;
  });

  var statTotal = document.getElementById("stat-total");
  var statTotalSub = document.getElementById("stat-total-sub");
  var statNovo = document.getElementById("stat-novo");
  var statActive = document.getElementById("stat-active");
  var statActiveSub = document.getElementById("stat-active-sub");
  var kpiActiveCard = document.getElementById("kpi-active-card");
  var statClosed = document.getElementById("stat-closed");
  var statClosedSub = document.getElementById("stat-closed-sub");

  var cntAll = document.getElementById("cnt-all");
  var cntPartial = document.getElementById("cnt-partial");
  var cntDue = document.getElementById("cnt-due");
  var chipDue = document.getElementById("chip-followup-due");

  var loadingEl = document.getElementById("ares-loading");
  var emptyEl = document.getElementById("ares-empty");
  var kanbanBoard = document.getElementById("ares-kanban-board");
  var tableWrap = document.getElementById("ares-table-wrap");
  var tableBody = document.getElementById("ares-table-body");
  var mobileCards = document.getElementById("ares-mobile-cards");
  var searchInput = document.getElementById("ares-search-input");
  var budgetFilter = document.getElementById("ares-budget-filter");
  var refreshBtn = document.getElementById("ares-refresh-btn");
  var viewKanbanBtn = document.getElementById("view-kanban-btn");
  var viewListBtn = document.getElementById("view-list-btn");

  var backdrop = document.getElementById("ares-drawer-backdrop");
  var drawerTitle = document.getElementById("drawer-lead-name");
  var drawerStageTag = document.getElementById("drawer-stage-tag");
  var drawerStatusTag = document.getElementById("drawer-status-tag");
  var drawerBody = document.getElementById("drawer-body");
  var drawerClose = document.getElementById("drawer-close-btn");
  var toastEl = document.getElementById("ares-toast");

  var tabCrmBtn = document.getElementById("tab-crm-btn");
  var tabEditorBtn = document.getElementById("tab-editor-btn");
  var tabCrmPanel = document.getElementById("ares-tab-crm");
  var tabEditorPanel = document.getElementById("ares-tab-editor");

  var edBadgeInput = document.getElementById("ed-badge-text");
  var edWaInput = document.getElementById("ed-whatsapp");
  var edSiteInput = document.getElementById("ed-site-url");
  var edWelcomeInput = document.getElementById("ed-welcome");
  var edIntroInput = document.getElementById("ed-intro-note");
  var edClosingInput = document.getElementById("ed-closing");
  var edQuestionsCount = document.getElementById("ed-questions-count");
  var edQuestionsList = document.getElementById("ed-questions-list");
  var edAddBtn = document.getElementById("ed-add-question-btn");
  var edSaveBtn = document.getElementById("editor-save-btn");
  var edSaveBtnBottom = document.getElementById("editor-save-btn-bottom");
  var edResetBtn = document.getElementById("editor-reset-btn");
  var edSaveMsg = document.getElementById("editor-save-msg");

  var LEGACY_IDS = {
    nome: true,
    instagram: true,
    whatsapp: true,
    profissao: true,
    objetivo_principal: true,
    tempo_tentando: true,
    impacto_autoestima: true,
    tempo_treino: true,
    investiu_consultoria: true,
    faixa_investimento: true,
    como_conheceu: true
  };

  var savedView = "kanban";
  try {
    var storedView = window.localStorage.getItem("ares_crm_view");
    if (storedView === "kanban" || storedView === "list") savedView = storedView;
  } catch (e) {
    // Storage optional
  }

  var state = {
    mainTab: "crm",
    view: savedView,
    filter: "all",
    stage: "all",
    budget: "all",
    search: "",
    items: [],
    stats: null,
    formConfig: null,
    editorResetArmed: false,
    activeId: null,
    draggingId: null,
    searchTimer: null,
    toastTimer: null
  };

  function localTodayIso() {
    var d = new Date();
    var y = d.getFullYear();
    var m = String(d.getMonth() + 1).padStart(2, "0");
    var day = String(d.getDate()).padStart(2, "0");
    return y + "-" + m + "-" + day;
  }

  function addDaysIso(days) {
    var d = new Date();
    d.setDate(d.getDate() + days);
    var y = d.getFullYear();
    var m = String(d.getMonth() + 1).padStart(2, "0");
    var day = String(d.getDate()).padStart(2, "0");
    return y + "-" + m + "-" + day;
  }

  function apiFetch(path, options) {
    var opts = Object.assign({}, options || {});
    opts.credentials = "include";
    opts.headers = Object.assign(
      { "X-WP-Nonce": nonce },
      opts.headers || {}
    );
    return fetch(restBase + path, opts).then(function (r) {
      if (r.status === 401 || r.status === 403) {
        window.location.reload();
        throw new Error("Sessão expirada");
      }
      return r.json();
    });
  }

  function esc(val) {
    var div = document.createElement("div");
    div.textContent = val == null ? "" : String(val);
    return div.innerHTML;
  }

  function showToast(msg) {
    if (!toastEl) return;
    clearTimeout(state.toastTimer);
    toastEl.textContent = msg;
    toastEl.hidden = false;
    state.toastTimer = setTimeout(function () {
      toastEl.hidden = true;
    }, 2400);
  }

  function formatDate(mysqlDt) {
    if (!mysqlDt) return "—";
    var iso = mysqlDt.replace(" ", "T");
    var d = new Date(iso);
    if (isNaN(d.getTime())) return mysqlDt;
    return d.toLocaleString("pt-BR", {
      day: "2-digit",
      month: "2-digit",
      year: "2-digit",
      hour: "2-digit",
      minute: "2-digit"
    });
  }

  function formatShortDate(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return "";
    var parts = ymd.split("-");
    return parts[2] + "/" + parts[1];
  }

  function formatBrl(val) {
    if (val === null || val === undefined || val === "") return "";
    var num = Number(val);
    if (isNaN(num)) return "";
    return "R$ " + num.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function stageInfoFor(item) {
    var key = item.crm_stage && STAGE_MAP[item.crm_stage] ? item.crm_stage : "novo";
    return STAGE_MAP[key];
  }

  function followUpInfo(item) {
    var ymd = item.next_action_date || "";
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return null;
    var stage = stageInfoFor(item).key;
    var shortDt = formatShortDate(ymd);
    if (stage === "fechado" || stage === "perdido") {
      return { state: "upcoming", label: shortDt };
    }
    var today = localTodayIso();
    if (ymd < today) {
      return { state: "overdue", label: "Atrasado · " + shortDt };
    }
    if (ymd === today) {
      return { state: "today", label: "Follow-up hoje" };
    }
    return { state: "upcoming", label: "Dia " + shortDt };
  }

  function followUpBadgeHtml(item) {
    var info = followUpInfo(item);
    if (!info) return "";
    return '<span class="fu-tag ' + info.state + '">' + esc(info.label) + "</span>";
  }

  function waUrlFor(item, templateKey) {
    var digits = (item.whatsapp_digits || "").replace(/\D/g, "");
    if (!digits) return "";
    if (digits.indexOf("55") !== 0) digits = "55" + digits;
    var first = (item.nome || "").trim().split(/\s+/)[0];
    var hi = first ? "Oi " + first : "Oi";
    var objetivo = (item.objetivo_principal || "").trim();
    var msg;

    if (templateKey === "followup") {
      msg = hi + "! Passando por aqui para saber se ficou alguma dúvida sobre a Consultoria Online. Como está sua rotina esta semana?";
    } else if (templateKey === "consult") {
      msg = hi + "! Vamos agendar nossa avaliação online para montar seu planejamento personalizado" + (objetivo ? " focado em " + objetivo.toLowerCase() : "") + "? Qual melhor dia e horário pra você?";
    } else {
      msg =
        hi +
        "! Tudo bem? Vi suas respostas no questionário da Consultoria Online" +
        (objetivo ? " (foco: " + objetivo + ")" : "") +
        " e vim te explicar como funciona!";
    }
    return "https://wa.me/" + digits + "?text=" + encodeURIComponent(msg);
  }

  function igUrlFor(item) {
    var handle = (item.instagram || "").trim().replace(/^@+/, "");
    if (!handle) return "";
    return "https://instagram.com/" + encodeURIComponent(handle);
  }

  var BUDGET_CLASS = {
    "Acima de R$ 400,00": "budget-high",
    "De R$ 200,00 a R$ 400,00": "budget-mid",
    "Até R$ 200,00": "budget-low"
  };

  function statusTagHtml(item) {
    var totalQ = item.total_questions || 11;
    if (item.status === "completed") {
      return '<span class="tag done">Concluído</span>';
    }
    return '<span class="tag partial">Em andamento (' + esc(item.answered_count || 0) + "/" + esc(totalQ) + ")</span>";
  }

  function budgetTagHtml(val) {
    if (!val) return "";
    var cls = BUDGET_CLASS[val] || "budget-low";
    return '<span class="tag ' + cls + '">' + esc(val) + "</span>";
  }

  function buildStageSelectHtml(currentStage) {
    var html = '<select class="stage-select ' + esc(STAGE_MAP[currentStage].cls) + '" aria-label="Etapa CRM">';
    STAGES.forEach(function (st) {
      html += '<option value="' + esc(st.key) + '"' + (st.key === currentStage ? " selected" : "") + ">" + esc(st.label) + "</option>";
    });
    html += "</select>";
    return html;
  }

  function attachStageSelect(selectEl, item) {
    if (!selectEl) return;
    selectEl.addEventListener("click", function (e) {
      e.stopPropagation();
    });
    selectEl.addEventListener("change", function (e) {
      e.stopPropagation();
      moveLeadStage(item, selectEl.value);
    });
  }

  function renderStats(stats) {
    if (!stats) return;
    state.stats = stats;
    var stages = stats.stages || {};
    var total = stats.total || 0;
    var novo = stages.novo || 0;
    var active = stats.in_progress_crm || 0;
    var closed = stats.closed_count || 0;
    var due = stats.followup_due || 0;
    var closedRev = Number(stats.closed_revenue || 0);

    statTotal.textContent = String(total);
    if (statTotalSub) {
      statTotalSub.textContent = String(stats.completed || 0) + " concluídos · " + String(stats.completion_rate || 0) + "% conclusão";
    }
    if (statNovo) statNovo.textContent = String(novo);
    if (statActive) statActive.textContent = String(active);
    if (statActiveSub) {
      statActiveSub.textContent = due > 0
        ? String(due) + (due === 1 ? " follow-up pendente" : " follow-ups pendentes")
        : "Conversa, proposta e follow-up";
    }
    if (kpiActiveCard) {
      kpiActiveCard.classList.toggle("alert-due", due > 0);
    }
    if (statClosed) statClosed.textContent = String(closed);
    if (statClosedSub) {
      statClosedSub.textContent =
        String(stats.closed_rate || 0) + "% conversão" +
        (closedRev > 0 ? " · " + formatBrl(closedRev) : "");
    }

    if (cntAll) cntAll.textContent = String(total);
    if (cntPartial) cntPartial.textContent = String(stats.partial || 0);
    if (cntDue) cntDue.textContent = String(due);
    if (chipDue) chipDue.hidden = due <= 0 && state.filter !== "followup_due";

    STAGES.forEach(function (st) {
      var el = document.getElementById("cnt-" + st.key);
      if (el) el.textContent = String(stages[st.key] || 0);
    });
  }

  function syncChipSelection() {
    document.querySelectorAll(".filters .chip").forEach(function (c) {
      var cStage = c.getAttribute("data-stage");
      var cFilter = c.getAttribute("data-filter");
      var isOn = cStage
        ? state.stage === cStage
        : state.stage === "all" && state.filter === (cFilter || "all");
      c.classList.toggle("on", isOn);
    });
  }

  function syncViewButtons() {
    if (viewKanbanBtn) viewKanbanBtn.classList.toggle("on", state.view === "kanban");
    if (viewListBtn) viewListBtn.classList.toggle("on", state.view === "list");
  }

  function renderKanban() {
    kanbanBoard.innerHTML = "";
    var grouped = {};
    STAGES.forEach(function (st) {
      grouped[st.key] = [];
    });
    state.items.forEach(function (item) {
      var stKey = stageInfoFor(item).key;
      grouped[stKey].push(item);
    });

    STAGES.forEach(function (st) {
      var colItems = grouped[st.key];
      var colRevenue = colItems.reduce(function (acc, r) {
        var n = Number(r.deal_value || 0);
        return acc + (isNaN(n) ? 0 : n);
      }, 0);

      var col = document.createElement("div");
      col.className = "kanban-col " + st.cls;
      col.setAttribute("data-stage", st.key);

      col.innerHTML =
        '<div class="kanban-col-head">' +
          '<div class="kanban-col-title">' +
            '<i class="dot ' + st.cls + '"></i>' +
            "<span>" + esc(st.label) + "</span>" +
          "</div>" +
          '<div class="kanban-col-meta">' +
            (colRevenue > 0 ? '<span class="kanban-col-val">' + esc(formatBrl(colRevenue)) + "</span>" : "") +
            '<span class="kanban-col-cnt">' + colItems.length + "</span>" +
          "</div>" +
        "</div>" +
        '<div class="kanban-list"></div>';

      var listEl = col.querySelector(".kanban-list");

      col.addEventListener("dragover", function (e) {
        e.preventDefault();
        col.classList.add("drag-over");
      });
      col.addEventListener("dragleave", function (e) {
        if (!col.contains(e.relatedTarget)) {
          col.classList.remove("drag-over");
        }
      });
      col.addEventListener("drop", function (e) {
        e.preventDefault();
        col.classList.remove("drag-over");
        var idStr = e.dataTransfer ? e.dataTransfer.getData("text/plain") : "";
        var leadId = Number(idStr || state.draggingId);
        var dragged = state.items.find(function (r) {
          return Number(r.id) === leadId;
        });
        if (dragged && stageInfoFor(dragged).key !== st.key) {
          moveLeadStage(dragged, st.key);
        }
      });

      if (colItems.length === 0) {
        var emptyCol = document.createElement("div");
        emptyCol.className = "kanban-empty";
        emptyCol.textContent = "Arraste ou mova um lead para cá";
        listEl.appendChild(emptyCol);
      } else {
        colItems.forEach(function (item) {
          var waLink = waUrlFor(item, "first");
          var fuBadge = followUpBadgeHtml(item);
          var budgetBadge = budgetTagHtml(item.faixa_investimento);
          var dealStr = formatBrl(item.deal_value);
          var stInfo = stageInfoFor(item);

          var card = document.createElement("article");
          card.className = "k-card";
          card.setAttribute("draggable", "true");
          card.setAttribute("data-id", String(item.id));

          card.innerHTML =
            '<div class="k-card-top">' +
              "<div>" +
                '<div class="k-card-name">' + esc(item.nome || "Sem nome") + "</div>" +
                (item.instagram ? '<div class="k-card-handle">' + esc(item.instagram) + "</div>" : "") +
              "</div>" +
              (item.status === "partial" ? '<span class="tag partial">' + esc(item.answered_count || 0) + "/" + esc(item.total_questions || 11) + "</span>" : "") +
            "</div>" +
            (item.objetivo_principal ? '<div class="k-card-obj">' + esc(item.objetivo_principal) + (item.tempo_tentando ? " · " + esc(item.tempo_tentando) : "") + "</div>" : "") +
            '<div class="k-card-tags">' +
              budgetBadge +
              fuBadge +
              (dealStr ? '<span class="deal-pill">' + esc(dealStr) + "</span>" : "") +
            "</div>" +
            (item.next_action_note ? '<div class="k-card-note"><strong>Próx:</strong> ' + esc(item.next_action_note) + "</div>" : "") +
            '<div class="k-card-foot">' +
              (waLink ? '<a href="' + esc(waLink) + '" target="_blank" rel="noopener" class="mini-btn lime row-ext">WhatsApp</a>' : "") +
              buildStageSelectHtml(stInfo.key) +
            "</div>";

          card.addEventListener("dragstart", function (e) {
            state.draggingId = item.id;
            card.classList.add("dragging");
            if (e.dataTransfer) {
              e.dataTransfer.effectAllowed = "move";
              e.dataTransfer.setData("text/plain", String(item.id));
            }
          });
          card.addEventListener("dragend", function () {
            state.draggingId = null;
            card.classList.remove("dragging");
            document.querySelectorAll(".kanban-col.drag-over").forEach(function (el) {
              el.classList.remove("drag-over");
            });
          });
          card.addEventListener("click", function (e) {
            if (e.target.closest(".row-ext") || e.target.closest(".stage-select")) return;
            openDrawer(item.id);
          });

          attachStageSelect(card.querySelector(".stage-select"), item);
          listEl.appendChild(card);
        });
      }

      kanbanBoard.appendChild(col);
    });
  }

  function renderTableAndMobile() {
    tableBody.innerHTML = "";
    mobileCards.innerHTML = "";

    state.items.forEach(function (item) {
      var waLink = waUrlFor(item, "first");
      var igLink = igUrlFor(item);
      var stInfo = stageInfoFor(item);
      var fuBadge = followUpBadgeHtml(item);
      var dealStr = formatBrl(item.deal_value);
      var originLabel = [item.utm_source, item.utm_campaign].filter(Boolean).join(" / ") || "Direto";

      // Desktop 7-col row
      var tr = document.createElement("tr");
      tr.innerHTML =
        "<td>" + buildStageSelectHtml(stInfo.key) + "</td>" +
        '<td class="cell-strong">' +
          esc(item.nome || "Sem nome") +
          '<div class="cell-sub">' + esc(item.instagram || "—") + (item.whatsapp ? " · " + esc(item.whatsapp) : "") + "</div>" +
        "</td>" +
        '<td class="cell-trunc">' +
          esc(item.objetivo_principal || item.profissao || "—") +
          (item.objetivo_principal && item.tempo_tentando ? '<div class="cell-sub">' + esc(item.tempo_tentando) + "</div>" : "") +
        "</td>" +
        "<td>" +
          (budgetTagHtml(item.faixa_investimento) || "—") +
          (dealStr ? '<div class="cell-sub" style="color:#9cff57;">' + esc(dealStr) + "</div>" : "") +
        "</td>" +
        '<td class="cell-trunc">' +
          (fuBadge || '<span style="color:var(--subtle);">—</span>') +
          (item.next_action_note ? '<div class="cell-sub">' + esc(item.next_action_note) + "</div>" : "") +
        "</td>" +
        "<td>" +
          esc(formatDate(item.updated_at || item.created_at)) +
          '<div class="cell-sub">' + esc(originLabel) + "</div>" +
        "</td>" +
        "<td>" +
          '<div class="row-actions">' +
            (waLink ? '<a href="' + esc(waLink) + '" target="_blank" rel="noopener" class="mini-btn lime row-ext">WhatsApp</a>' : "") +
            '<button type="button" class="mini-btn row-open">Abrir</button>' +
          "</div>" +
        "</td>";

      tr.addEventListener("click", function (e) {
        if (e.target.closest(".row-ext") || e.target.closest(".stage-select")) return;
        openDrawer(item.id);
      });
      attachStageSelect(tr.querySelector(".stage-select"), item);
      tableBody.appendChild(tr);

      // Mobile card
      var card = document.createElement("div");
      card.className = "lead-m-card";
      card.innerHTML =
        '<div class="lead-m-head">' +
          "<strong>" + esc(item.nome || "Sem nome") + "</strong>" +
          '<span class="tag ' + stInfo.cls + '">' + esc(stInfo.label) + "</span>" +
        "</div>" +
        '<div class="lead-m-meta">' +
          "<span>Instagram: " + esc(item.instagram || "—") + " · WhatsApp: " + esc(item.whatsapp || "—") + "</span>" +
          (item.objetivo_principal ? "<span>Objetivo: " + esc(item.objetivo_principal) + (item.tempo_tentando ? " (" + esc(item.tempo_tentando) + ")" : "") + "</span>" : "") +
          (item.faixa_investimento ? "<span>Investimento: " + esc(item.faixa_investimento) + (dealStr ? " · Plano: " + esc(dealStr) : "") + "</span>" : "") +
          (item.next_action_note || fuBadge ? "<span>Follow-up: " + (fuBadge ? fuBadge + " " : "") + esc(item.next_action_note || "") + "</span>" : "") +
          "<span>Atualizado: " + esc(formatDate(item.updated_at || item.created_at)) + " · Origem: " + esc(originLabel) + "</span>" +
        "</div>" +
        '<div class="lead-m-actions">' +
          (waLink ? '<a href="' + esc(waLink) + '" target="_blank" rel="noopener" class="mini-btn lime">WhatsApp</a>' : "") +
          (igLink ? '<a href="' + esc(igLink) + '" target="_blank" rel="noopener" class="mini-btn purple">Instagram</a>' : "") +
          buildStageSelectHtml(stInfo.key) +
          '<button type="button" class="mini-btn card-open">Detalhes</button>' +
        "</div>";

      attachStageSelect(card.querySelector(".stage-select"), item);
      card.querySelector(".card-open").addEventListener("click", function () {
        openDrawer(item.id);
      });
      mobileCards.appendChild(card);
    });
  }

  function renderView() {
    loadingEl.hidden = true;
    syncViewButtons();
    syncChipSelection();

    if (!state.items || state.items.length === 0) {
      kanbanBoard.hidden = true;
      tableWrap.hidden = true;
      mobileCards.hidden = true;
      emptyEl.hidden = false;
      return;
    }

    emptyEl.hidden = true;
    if (state.view === "kanban") {
      tableWrap.hidden = true;
      mobileCards.hidden = true;
      kanbanBoard.hidden = false;
      renderKanban();
    } else {
      kanbanBoard.hidden = true;
      tableWrap.hidden = false;
      mobileCards.hidden = false;
      renderTableAndMobile();
    }
  }

  function loadResponses() {
    var qs = new URLSearchParams();
    qs.set("status", state.filter);
    if (state.stage && state.stage !== "all") qs.set("stage", state.stage);
    if (state.budget && state.budget !== "all") qs.set("budget", state.budget);
    if (state.search) qs.set("q", state.search);
    qs.set("today", localTodayIso());

    return apiFetch("responses?" + qs.toString(), { method: "GET" })
      .then(function (data) {
        if (data && data.ok) {
          renderStats(data.stats);
          state.items = data.items || [];
          renderView();
        }
      })
      .catch(function () {
        loadingEl.textContent = "Erro ao carregar CRM. Tente atualizar.";
      });
  }

  function replaceItemInState(updated) {
    if (!updated) return;
    for (var i = 0; i < state.items.length; i++) {
      if (Number(state.items[i].id) === Number(updated.id)) {
        state.items[i] = updated;
        return;
      }
    }
  }

  function moveLeadStage(item, newStage) {
    if (!STAGE_MAP[newStage]) return;
    apiFetch("responses/" + item.id, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ crm_stage: newStage, today: localTodayIso() })
    }).then(function (res) {
      if (res && res.ok) {
        renderStats(res.stats);
        if (res.item) replaceItemInState(res.item);
        showToast("Movido para " + STAGE_MAP[newStage].label + " ✓");

        if (state.stage !== "all" || state.filter === "followup_due") {
          loadResponses();
        } else {
          renderView();
        }
        if (Number(state.activeId) === Number(item.id)) {
          openDrawer(item.id);
        }
      }
    });
  }

  function openDrawer(id) {
    var item = state.items.find(function (r) {
      return Number(r.id) === Number(id);
    });
    if (!item) return;
    state.activeId = item.id;

    var stInfo = stageInfoFor(item);
    var totalQ = item.total_questions || 11;

    drawerTitle.textContent = item.nome || "Lead #" + item.id;
    if (drawerStageTag) {
      drawerStageTag.className = "tag " + stInfo.cls;
      drawerStageTag.textContent = stInfo.label;
    }
    drawerStatusTag.className = "tag " + (item.status === "completed" ? "done" : "partial");
    drawerStatusTag.textContent = item.status === "completed"
      ? "Questionário completo"
      : "Em andamento (" + (item.answered_count || 0) + "/" + totalQ + ")";

    var stagePillsHtml = '<div class="stage-pills">';
    STAGES.forEach(function (st) {
      var active = st.key === stInfo.key ? " active" : "";
      stagePillsHtml +=
        '<button type="button" class="stage-pill ' + st.cls + active + '" data-drawer-stage="' + esc(st.key) + '">' +
          '<i class="dot ' + st.cls + '"></i>' +
          "<span>" + esc(st.label) + "</span>" +
        "</button>";
    });
    stagePillsHtml += "</div>";

    var dealDisplay = "";
    if (item.deal_value !== null && item.deal_value !== undefined && item.deal_value !== "") {
      var parsedDeal = Number(item.deal_value);
      if (!isNaN(parsedDeal)) dealDisplay = parsedDeal.toFixed(2).replace(".", ",");
    }

    var crmPanelHtml =
      '<div class="crm-panel">' +
        '<div>' +
          '<span class="crm-panel-label">Etapa do Atendimento (1 clique)</span>' +
          stagePillsHtml +
        "</div>" +
        '<div class="crm-grid">' +
          '<div class="stack">' +
            "<span>Próximo follow-up</span>" +
            '<input type="date" id="drawer-fu-date" class="field boxed" value="' + esc(item.next_action_date || "") + '" />' +
            '<div class="quick-dates">' +
              '<button type="button" class="mini-chip" data-add-days="0">Hoje</button>' +
              '<button type="button" class="mini-chip" data-add-days="1">Amanhã</button>' +
              '<button type="button" class="mini-chip" data-add-days="3">+3 dias</button>' +
              '<button type="button" class="mini-chip" data-clear-date="1">Limpar</button>' +
            "</div>" +
          "</div>" +
          '<div class="stack">' +
            "<span>Valor do plano (R$)</span>" +
            '<input type="text" inputmode="decimal" id="drawer-deal-value" class="field boxed" placeholder="Ex.: 450,00" value="' + esc(dealDisplay) + '" />' +
          "</div>" +
        "</div>" +
        '<label class="stack">' +
          "<span>Próximo passo / lembrete</span>" +
          '<input type="text" id="drawer-fu-note" class="field boxed" maxlength="250" placeholder="Ex.: Enviar proposta mensal e vídeo explicativo..." value="' + esc(item.next_action_note || "") + '" />' +
        "</label>" +
        '<div class="stack">' +
          '<div class="crm-notes-tools">' +
            "<span>Histórico e anotações</span>" +
            '<button type="button" class="mini-chip" id="drawer-stamp-btn">+ Carimbar data</button>' +
          "</div>" +
          '<textarea id="drawer-notes-input" class="field boxed" rows="3" placeholder="Ex.: Conversamos pelo WhatsApp, prefere treino de 45 min...">' + esc(item.notes || "") + "</textarea>" +
        "</div>" +
        '<div class="notes-footer">' +
          '<span class="save-msg" id="drawer-crm-msg"></span>' +
          '<button type="button" class="mini-btn lime" id="drawer-save-crm">Salvar CRM</button>' +
        "</div>" +
      "</div>";

    var waFirst = waUrlFor(item, "first");
    var waFollow = waUrlFor(item, "followup");
    var waConsult = waUrlFor(item, "consult");
    var igLink = igUrlFor(item);

    var actionsHtml =
      '<div class="wa-templates">' +
        (waFirst ? '<a href="' + esc(waFirst) + '" target="_blank" rel="noopener" class="mini-btn lime">WhatsApp · 1º Contato →</a>' : "") +
        (waFollow ? '<a href="' + esc(waFollow) + '" target="_blank" rel="noopener" class="mini-btn">WhatsApp · Follow-up →</a>' : "") +
        (waConsult ? '<a href="' + esc(waConsult) + '" target="_blank" rel="noopener" class="mini-btn">WhatsApp · Consulta →</a>' : "") +
        (igLink ? '<a href="' + esc(igLink) + '" target="_blank" rel="noopener" class="mini-btn purple">Abrir Instagram ↗</a>' : "") +
      "</div>";

    var qaFields = [
      ["Nome Completo", item.nome],
      ["@ do Instagram", item.instagram],
      ["WhatsApp (com DDD)", item.whatsapp],
      ["Profissão", item.profissao],
      ["Principal objetivo hoje", item.objetivo_principal],
      ["Há quanto tempo tenta alcançar esse objetivo", item.tempo_tentando],
      ["Impacto na vida pessoal e autoestima", item.impacto_autoestima],
      ["Há quanto tempo treina / Rotina atual", item.tempo_treino],
      ["Já investiu em consultoria online antes?", item.investiu_consultoria],
      ["Faixa de investimento mensal", item.faixa_investimento],
      ["Como conheceu meu perfil?", item.como_conheceu]
    ];

    if (item.extra_answers) {
      try {
        var extraObj = typeof item.extra_answers === "string"
          ? JSON.parse(item.extra_answers)
          : item.extra_answers;
        if (extraObj && typeof extraObj === "object") {
          Object.keys(extraObj).forEach(function (qid) {
            if (LEGACY_IDS[qid]) return;
            var entry = extraObj[qid];
            if (entry && typeof entry === "object") {
              qaFields.push([entry.label || qid, entry.value || ""]);
            }
          });
        }
      } catch (e) {
        // ignore invalid JSON
      }
    }

    var qaHtml = '<div class="qa-list">';
    qaFields.forEach(function (pair) {
      var val = (pair[1] || "").trim();
      qaHtml +=
        '<div class="qa">' +
          "<span>" + esc(pair[0]) + "</span>" +
          '<p class="' + (val ? "" : "empty") + '">' + esc(val || "Não respondida") + "</p>" +
        "</div>";
    });
    qaHtml += "</div>";

    var utmHtml =
      '<div class="utm-box">' +
        "<div><span>utm_source:</span> <strong>" + esc(item.utm_source || "—") + "</strong></div>" +
        "<div><span>utm_medium:</span> <strong>" + esc(item.utm_medium || "—") + "</strong></div>" +
        "<div><span>utm_campaign:</span> <strong>" + esc(item.utm_campaign || "—") + "</strong></div>" +
        "<div><span>utm_content:</span> <strong>" + esc(item.utm_content || "—") + "</strong></div>" +
        "<div><span>Criado em:</span> <strong>" + esc(formatDate(item.created_at)) + "</strong></div>" +
        "<div><span>Concluído em:</span> <strong>" + esc(item.completed_at ? formatDate(item.completed_at) : "Em andamento") + "</strong></div>" +
      "</div>";

    var deleteHtml =
      '<div class="drawer-danger">' +
        '<button type="button" class="mini-btn danger" id="drawer-delete-btn">Excluir resposta</button>' +
      "</div>";

    drawerBody.innerHTML = crmPanelHtml + actionsHtml + qaHtml + utmHtml + deleteHtml;
    backdrop.hidden = false;

    drawerBody.querySelectorAll("[data-drawer-stage]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var nextStage = btn.getAttribute("data-drawer-stage");
        if (nextStage && nextStage !== stInfo.key) {
          moveLeadStage(item, nextStage);
        }
      });
    });

    var fuDateInput = document.getElementById("drawer-fu-date");
    drawerBody.querySelectorAll("[data-add-days]").forEach(function (chip) {
      chip.addEventListener("click", function () {
        fuDateInput.value = addDaysIso(Number(chip.getAttribute("data-add-days") || 0));
      });
    });
    var clearBtn = drawerBody.querySelector("[data-clear-date]");
    if (clearBtn) {
      clearBtn.addEventListener("click", function () {
        fuDateInput.value = "";
      });
    }

    var stampBtn = document.getElementById("drawer-stamp-btn");
    var notesInput = document.getElementById("drawer-notes-input");
    if (stampBtn && notesInput) {
      stampBtn.addEventListener("click", function () {
        var now = new Date();
        var stamp =
          "[" +
          String(now.getDate()).padStart(2, "0") + "/" +
          String(now.getMonth() + 1).padStart(2, "0") + " " +
          String(now.getHours()).padStart(2, "0") + ":" +
          String(now.getMinutes()).padStart(2, "0") +
          "] ";
        var prefix = notesInput.value.trim() ? notesInput.value.replace(/\s+$/, "") + "\n" : "";
        notesInput.value = prefix + stamp;
        notesInput.focus();
      });
    }

    document.getElementById("drawer-save-crm").addEventListener("click", function () {
      var msgEl = document.getElementById("drawer-crm-msg");
      var payload = {
        next_action_date: fuDateInput.value.trim(),
        next_action_note: document.getElementById("drawer-fu-note").value.trim(),
        deal_value: document.getElementById("drawer-deal-value").value.trim(),
        notes: notesInput.value,
        today: localTodayIso()
      };
      msgEl.textContent = "Salvando...";
      apiFetch("responses/" + item.id, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      }).then(function (res) {
        if (res && res.ok) {
          msgEl.textContent = "Salvo ✓";
          renderStats(res.stats);
          if (res.item) replaceItemInState(res.item);
          renderView();
          showToast("Dados do CRM salvos ✓");
        } else {
          msgEl.textContent = "Erro ao salvar";
        }
      });
    });

    var delBtn = document.getElementById("drawer-delete-btn");
    var armed = false;
    delBtn.addEventListener("click", function () {
      if (!armed) {
        armed = true;
        delBtn.textContent = "Confirmar exclusão?";
        return;
      }
      delBtn.disabled = true;
      apiFetch("responses/" + item.id + "?today=" + encodeURIComponent(localTodayIso()), {
        method: "DELETE"
      }).then(function (res) {
        if (res && res.ok) {
          closeDrawer();
          loadResponses();
          showToast("Registro excluído");
        }
      });
    });
  }

  function closeDrawer() {
    state.activeId = null;
    backdrop.hidden = true;
  }

  function setView(mode) {
    if (mode !== "kanban" && mode !== "list") return;
    state.view = mode;
    try {
      window.localStorage.setItem("ares_crm_view", mode);
    } catch (e) {
      // ignore
    }
    renderView();
  }

  document.querySelectorAll(".filters .chip").forEach(function (chip) {
    chip.addEventListener("click", function () {
      var st = chip.getAttribute("data-stage");
      var fl = chip.getAttribute("data-filter");
      if (st) {
        state.stage = st;
        state.filter = "all";
      } else {
        state.stage = "all";
        state.filter = fl || "all";
      }
      syncChipSelection();
      loadResponses();
    });
  });

  document.querySelectorAll(".stats .stat").forEach(function (card) {
    card.addEventListener("click", function () {
      var kStage = card.getAttribute("data-kpi-stage");
      var kFilter = card.getAttribute("data-kpi-filter");
      if (kStage) {
        state.stage = kStage;
        state.filter = "all";
      } else if (kFilter === "followup_due") {
        if (state.stats && state.stats.followup_due > 0) {
          state.stage = "all";
          state.filter = "followup_due";
        } else {
          state.stage = "contato";
          state.filter = "all";
        }
      } else {
        state.stage = "all";
        state.filter = "all";
      }
      syncChipSelection();
      loadResponses();
    });
  });

  if (viewKanbanBtn) {
    viewKanbanBtn.addEventListener("click", function () {
      setView("kanban");
    });
  }
  if (viewListBtn) {
    viewListBtn.addEventListener("click", function () {
      setView("list");
    });
  }

  if (budgetFilter) {
    budgetFilter.addEventListener("change", function () {
      state.budget = budgetFilter.value || "all";
      loadResponses();
    });
  }

  if (searchInput) {
    searchInput.addEventListener("input", function () {
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(function () {
        state.search = searchInput.value.trim();
        loadResponses();
      }, 260);
    });
  }

  if (refreshBtn) {
    refreshBtn.addEventListener("click", function () {
      if (state.mainTab === "editor") {
        loadFormConfig();
      } else {
        loadResponses();
      }
    });
  }

  function syncBudgetFilterFromConfig(cfg) {
    if (!budgetFilter || !cfg || !Array.isArray(cfg.questions)) return;
    var q = cfg.questions.find(function (item) {
      return item && item.id === "faixa_investimento";
    });
    if (!q || !Array.isArray(q.options) || q.options.length === 0) return;

    var prevVal = state.budget || "all";
    var html = '<option value="all">Investimento: Todos</option>';
    q.options.forEach(function (opt) {
      html += '<option value="' + esc(opt) + '">' + esc(opt) + "</option>";
    });
    budgetFilter.innerHTML = html;
    if (prevVal === "all" || q.options.indexOf(prevVal) !== -1) {
      budgetFilter.value = prevVal;
    } else {
      state.budget = "all";
      budgetFilter.value = "all";
    }
  }

  function populateEditorFields() {
    var cfg = state.formConfig;
    if (!cfg) return;
    if (edBadgeInput) edBadgeInput.value = cfg.badge_text || "";
    if (edWaInput) edWaInput.value = cfg.whatsapp_number || "";
    if (edSiteInput) edSiteInput.value = cfg.site_url || "";
    if (edWelcomeInput) edWelcomeInput.value = cfg.welcome_text || "";
    if (edIntroInput) edIntroInput.value = cfg.intro_note_text || "";
    if (edClosingInput) edClosingInput.value = cfg.closing_text || "";
    renderEditorQuestions();
  }

  function collectEditorHeaderFields() {
    if (!state.formConfig) return;
    if (edBadgeInput) state.formConfig.badge_text = edBadgeInput.value.trim();
    if (edWaInput) state.formConfig.whatsapp_number = edWaInput.value.replace(/\D+/g, "");
    if (edSiteInput) state.formConfig.site_url = edSiteInput.value.trim();
    if (edWelcomeInput) state.formConfig.welcome_text = edWelcomeInput.value;
    if (edIntroInput) state.formConfig.intro_note_text = edIntroInput.value;
    if (edClosingInput) state.formConfig.closing_text = edClosingInput.value;
  }

  function updateEditorCount() {
    if (!edQuestionsCount || !state.formConfig || !Array.isArray(state.formConfig.questions)) return;
    var total = state.formConfig.questions.length;
    var active = state.formConfig.questions.filter(function (q) {
      return q && q.enabled !== false;
    }).length;
    edQuestionsCount.textContent = total + (total === 1 ? " pergunta" : " perguntas") + " · " + active + (active === 1 ? " ativa" : " ativas");
  }

  function renderEditorQuestions() {
    if (!edQuestionsList || !state.formConfig || !Array.isArray(state.formConfig.questions)) return;
    edQuestionsList.innerHTML = "";
    var list = state.formConfig.questions;
    updateEditorCount();

    list.forEach(function (q, idx) {
      var isLocked = !!q.locked;
      var card = document.createElement("div");
      card.className = "ed-q-card" + (isLocked ? " locked" : "") + (q.enabled === false ? " disabled-q" : "");
      card.setAttribute("data-q-id", q.id || "");

      var head = document.createElement("div");
      head.className = "ed-q-head";

      var meta = document.createElement("div");
      meta.className = "ed-q-meta";
      meta.innerHTML =
        '<span class="ed-q-num">#' + (idx + 1) + "</span>" +
        (isLocked ? '<span class="ed-lock-badge">Campo fixo CRM</span>' : "");

      var tools = document.createElement("div");
      tools.className = "ed-q-tools";

      var upBtn = document.createElement("button");
      upBtn.type = "button";
      upBtn.className = "mini-chip";
      upBtn.textContent = "↑ Subir";
      upBtn.disabled = idx === 0;
      upBtn.addEventListener("click", function () {
        if (idx <= 0) return;
        collectEditorHeaderFields();
        var moved = list.splice(idx, 1)[0];
        list.splice(idx - 1, 0, moved);
        renderEditorQuestions();
      });

      var downBtn = document.createElement("button");
      downBtn.type = "button";
      downBtn.className = "mini-chip";
      downBtn.textContent = "↓ Descer";
      downBtn.disabled = idx === list.length - 1;
      downBtn.addEventListener("click", function () {
        if (idx >= list.length - 1) return;
        collectEditorHeaderFields();
        var moved = list.splice(idx, 1)[0];
        list.splice(idx + 1, 0, moved);
        renderEditorQuestions();
      });

      var enabledLbl = document.createElement("label");
      enabledLbl.className = "ed-toggle";
      var enabledChk = document.createElement("input");
      enabledChk.type = "checkbox";
      enabledChk.checked = q.enabled !== false;
      enabledChk.disabled = isLocked;
      enabledChk.addEventListener("change", function () {
        q.enabled = !!enabledChk.checked;
        card.classList.toggle("disabled-q", !q.enabled);
        updateEditorCount();
      });
      enabledLbl.appendChild(enabledChk);
      enabledLbl.appendChild(document.createTextNode("Ativa"));

      var reqLbl = document.createElement("label");
      reqLbl.className = "ed-toggle";
      var reqChk = document.createElement("input");
      reqChk.type = "checkbox";
      reqChk.checked = q.required !== false;
      reqChk.disabled = isLocked;
      reqChk.addEventListener("change", function () {
        q.required = !!reqChk.checked;
      });
      reqLbl.appendChild(reqChk);
      reqLbl.appendChild(document.createTextNode("Obrigatória"));

      tools.appendChild(upBtn);
      tools.appendChild(downBtn);
      tools.appendChild(enabledLbl);
      tools.appendChild(reqLbl);

      if (!isLocked) {
        var delQBtn = document.createElement("button");
        delQBtn.type = "button";
        delQBtn.className = "mini-btn danger";
        delQBtn.style.minHeight = "28px";
        delQBtn.style.padding = "0 10px";
        delQBtn.style.fontSize = "12px";
        delQBtn.textContent = "Remover";
        delQBtn.addEventListener("click", function () {
          collectEditorHeaderFields();
          list.splice(idx, 1);
          renderEditorQuestions();
        });
        tools.appendChild(delQBtn);
      }

      head.appendChild(meta);
      head.appendChild(tools);
      card.appendChild(head);

      var fields = document.createElement("div");
      fields.className = "ed-q-fields";

      var labelStack = document.createElement("label");
      labelStack.className = "stack";
      labelStack.innerHTML = "<span>Texto da pergunta</span>";
      var labelInput = document.createElement("input");
      labelInput.type = "text";
      labelInput.className = "field boxed ed-q-label";
      labelInput.maxLength = 500;
      labelInput.value = q.label || "";
      labelInput.placeholder = "Digite a pergunta...";
      labelInput.addEventListener("input", function () {
        q.label = labelInput.value;
      });
      labelStack.appendChild(labelInput);
      fields.appendChild(labelStack);

      var typeStack = document.createElement("label");
      typeStack.className = "stack";
      typeStack.innerHTML = "<span>Formato</span>";
      var typeSel = document.createElement("select");
      typeSel.className = "field boxed budget-select ed-q-type";
      typeSel.disabled = isLocked;
      [
        ["text", "Texto curto"],
        ["textarea", "Texto longo"],
        ["choice", "Botões de escolha"],
        ["tel", "WhatsApp / Telefone"]
      ].forEach(function (pair) {
        var opt = document.createElement("option");
        opt.value = pair[0];
        opt.textContent = pair[1];
        if ((q.type || "text") === pair[0]) opt.selected = true;
        typeSel.appendChild(opt);
      });
      typeSel.addEventListener("change", function () {
        q.type = typeSel.value;
        if (q.type === "choice" && (!Array.isArray(q.options) || q.options.length < 2)) {
          q.options = ["Opção 1", "Opção 2"];
        }
        renderEditorQuestions();
      });
      typeStack.appendChild(typeSel);
      fields.appendChild(typeStack);

      if (q.type !== "choice") {
        var phStack = document.createElement("label");
        phStack.className = "stack";
        phStack.innerHTML = "<span>Exemplo no campo (placeholder)</span>";
        var phInput = document.createElement("input");
        phInput.type = "text";
        phInput.className = "field boxed ed-q-placeholder";
        phInput.maxLength = 250;
        phInput.value = q.placeholder || "";
        phInput.placeholder = "Ex.: Digite aqui...";
        phInput.addEventListener("input", function () {
          q.placeholder = phInput.value;
        });
        phStack.appendChild(phInput);
        fields.appendChild(phStack);
      }

      card.appendChild(fields);

      if (q.type === "choice") {
        var optsBox = document.createElement("div");
        optsBox.className = "ed-opts-box";

        var optsHead = document.createElement("div");
        optsHead.className = "ed-opts-head";
        optsHead.innerHTML = "<span>Opções de escolha (mínimo 2)</span>";

        var addOptBtn = document.createElement("button");
        addOptBtn.type = "button";
        addOptBtn.className = "mini-chip";
        addOptBtn.textContent = "+ Adicionar opção";
        addOptBtn.addEventListener("click", function () {
          if (!Array.isArray(q.options)) q.options = [];
          if (q.options.length >= 12) {
            showToast("Máximo de 12 opções por pergunta");
            return;
          }
          q.options.push("Nova opção");
          renderEditorQuestions();
        });
        optsHead.appendChild(addOptBtn);
        optsBox.appendChild(optsHead);

        var optsList = document.createElement("div");
        optsList.className = "ed-opts-list";
        var curOpts = Array.isArray(q.options) ? q.options : [];
        curOpts.forEach(function (optText, oIdx) {
          var oRow = document.createElement("div");
          oRow.className = "ed-opt-row";
          var oInput = document.createElement("input");
          oInput.type = "text";
          oInput.className = "field boxed ed-opt-input";
          oInput.maxLength = 140;
          oInput.value = optText;
          oInput.placeholder = "Texto da opção...";
          oInput.addEventListener("input", function () {
            q.options[oIdx] = oInput.value;
          });
          oRow.appendChild(oInput);

          if (curOpts.length > 2) {
            var rmOptBtn = document.createElement("button");
            rmOptBtn.type = "button";
            rmOptBtn.className = "mini-chip";
            rmOptBtn.textContent = "✕";
            rmOptBtn.title = "Remover opção";
            rmOptBtn.addEventListener("click", function () {
              q.options.splice(oIdx, 1);
              renderEditorQuestions();
            });
            oRow.appendChild(rmOptBtn);
          }
          optsList.appendChild(oRow);
        });
        optsBox.appendChild(optsList);
        card.appendChild(optsBox);
      }

      edQuestionsList.appendChild(card);
    });
  }

  function loadFormConfig() {
    return apiFetch("config", { method: "GET" }).then(function (data) {
      if (data && data.ok && data.config) {
        state.formConfig = data.config;
        syncBudgetFilterFromConfig(state.formConfig);
        if (state.mainTab === "editor") {
          populateEditorFields();
        }
      }
    });
  }

  function saveEditorConfig() {
    if (!state.formConfig) return;
    collectEditorHeaderFields();
    var list = state.formConfig.questions || [];

    for (var i = 0; i < list.length; i++) {
      var q = list[i];
      if (!q.label || !q.label.trim()) {
        if (edSaveMsg) edSaveMsg.textContent = "Preencha o texto da pergunta #" + (i + 1);
        showToast("Preencha o texto da pergunta #" + (i + 1));
        return;
      }
      if (q.type === "choice") {
        var validOpts = (q.options || []).map(function (o) {
          return String(o || "").trim();
        }).filter(Boolean);
        if (validOpts.length < 2) {
          if (edSaveMsg) edSaveMsg.textContent = "A pergunta #" + (i + 1) + " precisa de pelo menos 2 opções.";
          showToast("Pergunta #" + (i + 1) + " precisa de 2+ opções");
          return;
        }
        q.options = validOpts;
      }
    }

    if (edSaveMsg) edSaveMsg.textContent = "Salvando...";
    if (edSaveBtn) edSaveBtn.disabled = true;
    if (edSaveBtnBottom) edSaveBtnBottom.disabled = true;

    apiFetch("config", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ config: state.formConfig })
    }).then(function (res) {
      if (edSaveBtn) edSaveBtn.disabled = false;
      if (edSaveBtnBottom) edSaveBtnBottom.disabled = false;
      if (res && res.ok && res.config) {
        state.formConfig = res.config;
        state.editorResetArmed = false;
        if (edResetBtn) edResetBtn.textContent = "Restaurar padrão";
        populateEditorFields();
        syncBudgetFilterFromConfig(state.formConfig);
        if (edSaveMsg) edSaveMsg.textContent = "Salvo no ar ✓";
        showToast("Formulário atualizado no ar ✓");
      } else {
        var msg = res && res.message ? res.message : "Erro ao salvar";
        if (edSaveMsg) edSaveMsg.textContent = msg;
        showToast(msg);
      }
    }).catch(function () {
      if (edSaveBtn) edSaveBtn.disabled = false;
      if (edSaveBtnBottom) edSaveBtnBottom.disabled = false;
      if (edSaveMsg) edSaveMsg.textContent = "Erro de conexão";
    });
  }

  function resetEditorConfig() {
    if (!state.editorResetArmed) {
      state.editorResetArmed = true;
      if (edResetBtn) edResetBtn.textContent = "Confirmar restauração?";
      return;
    }
    if (edResetBtn) edResetBtn.disabled = true;
    if (edSaveMsg) edSaveMsg.textContent = "Restaurando padrão...";
    apiFetch("config", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ reset: true })
    }).then(function (res) {
      state.editorResetArmed = false;
      if (edResetBtn) {
        edResetBtn.disabled = false;
        edResetBtn.textContent = "Restaurar padrão";
      }
      if (res && res.ok && res.config) {
        state.formConfig = res.config;
        populateEditorFields();
        syncBudgetFilterFromConfig(state.formConfig);
        if (edSaveMsg) edSaveMsg.textContent = "Padrão restaurado ✓";
        showToast("Padrão restaurado ✓");
      }
    });
  }

  function switchMainTab(tab) {
    if (tab !== "crm" && tab !== "editor") tab = "crm";
    state.mainTab = tab;
    if (tabCrmBtn) {
      tabCrmBtn.classList.toggle("on", tab === "crm");
      tabCrmBtn.setAttribute("aria-selected", tab === "crm" ? "true" : "false");
    }
    if (tabEditorBtn) {
      tabEditorBtn.classList.toggle("on", tab === "editor");
      tabEditorBtn.setAttribute("aria-selected", tab === "editor" ? "true" : "false");
    }
    if (tabCrmPanel) tabCrmPanel.hidden = tab !== "crm";
    if (tabEditorPanel) tabEditorPanel.hidden = tab !== "editor";

    if (window.history && window.history.replaceState) {
      var targetHash = tab === "editor" ? "#editor" : "";
      window.history.replaceState(null, "", window.location.pathname + window.location.search + targetHash);
    }

    if (tab === "editor") {
      if (!state.formConfig) {
        loadFormConfig();
      } else {
        populateEditorFields();
      }
    }
  }

  if (tabCrmBtn) {
    tabCrmBtn.addEventListener("click", function () {
      switchMainTab("crm");
    });
  }
  if (tabEditorBtn) {
    tabEditorBtn.addEventListener("click", function () {
      switchMainTab("editor");
    });
  }
  window.addEventListener("hashchange", function () {
    switchMainTab(window.location.hash === "#editor" ? "editor" : "crm");
  });

  if (edAddBtn) {
    edAddBtn.addEventListener("click", function () {
      if (!state.formConfig) return;
      collectEditorHeaderFields();
      if (state.formConfig.questions.length >= 30) {
        showToast("Limite máximo de 30 perguntas");
        return;
      }
      var uid = "q_" + Math.random().toString(16).slice(2, 10);
      state.formConfig.questions.push({
        id: uid,
        type: "text",
        label: "Nova pergunta",
        placeholder: "Digite sua resposta...",
        required: true,
        enabled: true,
        locked: false,
        options: []
      });
      renderEditorQuestions();
      var lastCard = edQuestionsList.lastElementChild;
      if (lastCard) {
        var inp = lastCard.querySelector(".ed-q-label");
        if (inp) {
          inp.focus();
          inp.select();
        }
      }
    });
  }

  if (edSaveBtn) edSaveBtn.addEventListener("click", saveEditorConfig);
  if (edSaveBtnBottom) edSaveBtnBottom.addEventListener("click", saveEditorConfig);
  if (edResetBtn) edResetBtn.addEventListener("click", resetEditorConfig);

  if (drawerClose) {
    drawerClose.addEventListener("click", closeDrawer);
  }

  if (backdrop) {
    backdrop.addEventListener("click", function (e) {
      if (e.target === backdrop) closeDrawer();
    });
  }

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && !backdrop.hidden) closeDrawer();
  });

  syncViewButtons();
  loadResponses();
  loadFormConfig();
  if (window.location.hash === "#editor") {
    switchMainTab("editor");
  }
})();
