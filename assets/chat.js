(function () {
  "use strict";

  var app = document.getElementById("ares-chat-app");
  if (!app) return;

  var cfg = window.ARES_FORM_CONFIG && typeof window.ARES_FORM_CONFIG === "object" ? window.ARES_FORM_CONFIG : {};
  var endpoint = app.getAttribute("data-endpoint");
  var avatarUrl = app.getAttribute("data-avatar");
  var waPhone = (cfg.whatsapp_number || app.getAttribute("data-whatsapp") || "5500999999999").replace(/\D+/g, "");
  var siteUrl = cfg.site_url || app.getAttribute("data-site-url") || "https://seusite.com.br/";
  var thread = document.getElementById("ares-chat-thread");
  var progressFill = document.getElementById("ares-progress");
  var stepCounter = document.getElementById("ares-step-counter");
  var hpField = document.getElementById("ares-hp-field");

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

  function firstName(fullName) {
    var clean = (fullName || "").trim();
    if (!clean) return "";
    return clean.split(/\s+/)[0];
  }

  function formatBrPhone(raw) {
    var d = (raw || "").replace(/\D/g, "");
    if (d.length > 11 && d.indexOf("55") === 0) {
      d = d.slice(2);
    }
    d = d.slice(0, 11);
    if (d.length === 0) return "";
    if (d.length <= 2) return "(" + d;
    if (d.length <= 6) return "(" + d.slice(0, 2) + ") " + d.slice(2);
    if (d.length <= 10) {
      return "(" + d.slice(0, 2) + ") " + d.slice(2, 6) + "-" + d.slice(6);
    }
    return "(" + d.slice(0, 2) + ") " + d.slice(2, 7) + "-" + d.slice(7);
  }

  function interpolateLabel(rawLabel, answers) {
    var text = String(rawLabel || "");
    var first = firstName(answers.nome);
    if (text.indexOf("{nome}") !== -1) {
      if (first) {
        return text.replace(/\{nome\}/g, first);
      }
      return text
        .replace(/Prazer,\s*\{nome\}!\s*/gi, "")
        .replace(/\{nome\}/g, "")
        .replace(/\s{2,}/g, " ")
        .trim();
    }
    return text;
  }

  function buildQuestionObj(raw) {
    var qid = String(raw.id || "");
    var qtype = raw.type || "text";
    var isReq = raw.required !== false;

    var q = {
      id: qid,
      type: qtype,
      rawLabel: String(raw.label || ""),
      required: isReq,
      placeholder: String(raw.placeholder || ""),
      options: Array.isArray(raw.options) ? raw.options.slice() : [],
      ask: function (answers) {
        return interpolateLabel(raw.label, answers || {});
      },
      formatDisplay: function (val) {
        var clean = String(val || "").trim();
        return clean || "Não informado";
      }
    };

    if (qid === "nome") {
      q.autocomplete = "name";
      q.validate = function (val) {
        var clean = val.trim();
        if (clean.length < 2) return "Por favor, informe seu nome completo para continuarmos.";
        return null;
      };
    } else if (qid === "instagram") {
      q.autocomplete = "off";
      q.validate = function (val) {
        var stripped = val.trim().replace(/^@+/, "");
        if (stripped.length < 2) return "Digite seu @ do Instagram (ex.: @mariafit).";
        if (/\s/.test(stripped)) return "O @ do Instagram não pode conter espaços.";
        return null;
      };
      q.normalize = function (val) {
        var stripped = val.trim().replace(/^@+/, "");
        return "@" + stripped;
      };
    } else if (qid === "whatsapp" || qtype === "tel") {
      q.type = "tel";
      q.autocomplete = "tel";
      q.mask = formatBrPhone;
      q.validate = function (val) {
        var clean = val.trim();
        if (!isReq && clean === "") return null;
        var digits = clean.replace(/\D/g, "");
        if (digits.length < 10 || digits.length > 13) {
          return "Informe um WhatsApp válido com DDD (ex.: (66) 99999-9999).";
        }
        return null;
      };
      q.normalize = function (val) {
        var clean = val.trim();
        return clean ? formatBrPhone(clean) : "";
      };
    } else if (qid === "profissao") {
      q.autocomplete = "organization-title";
    } else {
      q.autocomplete = "off";
    }

    return q;
  }

  var rawQuestions = Array.isArray(cfg.questions) && cfg.questions.length > 0 ? cfg.questions : [];
  var QUESTIONS = rawQuestions
    .filter(function (rq) {
      return rq && rq.enabled !== false;
    })
    .map(buildQuestionObj);

  if (QUESTIONS.length === 0) {
    return;
  }

  var WELCOME_TEXT = typeof cfg.welcome_text === "string"
    ? cfg.welcome_text
    : "Seja bem-vinda!";
  var INTRO_NOTE_TEXT = typeof cfg.intro_note_text === "string"
    ? cfg.intro_note_text
    : "";
  var CLOSING_TEXT = typeof cfg.closing_text === "string" && cfg.closing_text.trim()
    ? cfg.closing_text
    : "Em menos de 24 horas entrarei em contato!";

  var state = {
    sessionId: generateSessionId(),
    stepIndex: 0,
    answers: {},
    utms: captureUtms(),
    historyNodes: [],
    activeControl: null,
    submitting: false
  };

  function generateSessionId() {
    if (window.crypto && typeof window.crypto.randomUUID === "function") {
      return window.crypto.randomUUID();
    }
    var hex = "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx";
    return hex.replace(/[xy]/g, function (c) {
      var r = (Math.random() * 16) | 0;
      var v = c === "x" ? r : (r & 0x3) | 0x8;
      return v.toString(16);
    });
  }

  function captureUtms() {
    var qs = new URLSearchParams(window.location.search || "");
    return {
      utm_source: qs.get("utm_source") || "",
      utm_medium: qs.get("utm_medium") || "",
      utm_campaign: qs.get("utm_campaign") || "",
      utm_content: qs.get("utm_content") || "",
      utm_term: qs.get("utm_term") || "",
      fbclid: qs.get("fbclid") || "",
      gclid: qs.get("gclid") || "",
      referrer: document.referrer || ""
    };
  }

  function setProgress(stepIdx, isDone) {
    var total = QUESTIONS.length;
    var pct = isDone ? 100 : Math.round((stepIdx / total) * 100);
    if (progressFill) progressFill.style.width = pct + "%";
    if (stepCounter) {
      stepCounter.textContent = isDone ? "Concluído" : Math.min(stepIdx + 1, total) + " de " + total;
    }
  }

  function createBotRow(text, showAvatar) {
    var row = document.createElement("div");
    row.className = "bubble-row bot";

    if (showAvatar) {
      var av = document.createElement("img");
      av.className = "chat-avatar";
      av.src = avatarUrl;
      av.width = 36;
      av.height = 36;
      av.alt = "Atendente";
      row.appendChild(av);
    } else {
      var sp = document.createElement("div");
      sp.className = "chat-avatar-spacer";
      sp.setAttribute("aria-hidden", "true");
      row.appendChild(sp);
    }

    var bubble = document.createElement("div");
    bubble.className = "bubble bot";
    bubble.textContent = text;
    row.appendChild(bubble);
    return row;
  }

  function createUserRow(text) {
    var row = document.createElement("div");
    row.className = "bubble-row user";
    var bubble = document.createElement("div");
    bubble.className = "bubble user";
    bubble.textContent = text;
    row.appendChild(bubble);
    return row;
  }

  function createTypingRow() {
    var row = document.createElement("div");
    row.className = "bubble-row bot";
    var av = document.createElement("img");
    av.className = "chat-avatar";
    av.src = avatarUrl;
    av.width = 36;
    av.height = 36;
    av.alt = "Atendente";
    row.appendChild(av);

    var bubble = document.createElement("div");
    bubble.className = "bubble bot typing";
    bubble.setAttribute("aria-label", "Digitando");
    bubble.innerHTML = "<i></i><i></i><i></i>";
    row.appendChild(bubble);
    return row;
  }

  function scrollBottom(el) {
    window.requestAnimationFrame(function () {
      var target = el || thread.lastElementChild;
      if (target && typeof target.scrollIntoView === "function") {
        target.scrollIntoView({ behavior: "smooth", block: "end" });
      }
    });
  }

  function removeActiveControl() {
    if (state.activeControl && state.activeControl.parentNode) {
      state.activeControl.parentNode.removeChild(state.activeControl);
    }
    state.activeControl = null;
  }

  function buildPayload(status) {
    var payload = {
      session_id: state.sessionId,
      status: status || "partial",
      company_hp: hpField ? hpField.value : "",
      extra_answers: {}
    };
    QUESTIONS.forEach(function (q) {
      if (typeof state.answers[q.id] === "string") {
        payload[q.id] = state.answers[q.id];
        if (!LEGACY_IDS[q.id]) {
          payload.extra_answers[q.id] = {
            label: q.rawLabel || q.id,
            value: state.answers[q.id]
          };
        }
      }
    });
    Object.keys(state.utms).forEach(function (k) {
      payload[k] = state.utms[k];
    });
    return payload;
  }

  function savePartial() {
    var body = JSON.stringify(buildPayload("partial"));
    fetch(endpoint, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: body,
      keepalive: true
    }).catch(function () {
      // Partial saves retry silently on next interaction or completion
    });
  }

  async function saveFinal() {
    var body = JSON.stringify(buildPayload("completed"));
    for (var attempt = 0; attempt < 2; attempt++) {
      try {
        var res = await fetch(endpoint, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: body
        });
        if (res.ok) {
          return await res.json();
        }
      } catch (err) {
        if (attempt === 1) throw err;
      }
    }
    throw new Error("Erro ao salvar respostas");
  }

  function renderQuestion(idx, skipTyping) {
    state.stepIndex = idx;
    setProgress(idx, false);
    removeActiveControl();

    var q = QUESTIONS[idx];
    var showStep = function () {
      var botNode = createBotRow(q.ask(state.answers), true);
      thread.appendChild(botNode);

      var ctrl = buildControl(q, idx, botNode);
      state.activeControl = ctrl;
      thread.appendChild(ctrl);
      scrollBottom(ctrl);

      var input = ctrl.querySelector("input, textarea");
      if (input && window.innerWidth >= 720) {
        setTimeout(function () {
          input.focus({ preventScroll: true });
        }, 60);
      }
    };

    if (skipTyping) {
      showStep();
    } else {
      var typing = createTypingRow();
      thread.appendChild(typing);
      scrollBottom(typing);
      setTimeout(function () {
        if (typing.parentNode) typing.parentNode.removeChild(typing);
        showStep();
      }, 460);
    }
  }

  function buildControl(q, idx, botNode) {
    var wrap = document.createElement("div");
    wrap.className = "reply-wrap";

    var errorEl = document.createElement("p");
    errorEl.className = "reply-error";
    errorEl.hidden = true;

    var submitAnswer = function (rawVal, isSkip) {
      if (state.submitting) return;
      errorEl.hidden = true;

      var val = isSkip ? "" : String(rawVal || "");
      if (!isSkip) {
        if (q.validate) {
          var err = q.validate(val);
          if (err) {
            errorEl.textContent = err;
            errorEl.hidden = false;
            scrollBottom(wrap);
            return;
          }
        } else if (q.required && val.trim().length === 0) {
          errorEl.textContent = "Por favor, responda esta pergunta para continuarmos.";
          errorEl.hidden = false;
          scrollBottom(wrap);
          return;
        }
        val = q.normalize ? q.normalize(val) : val.trim();
      }

      state.answers[q.id] = val;

      var userNode = createUserRow(isSkip ? "Pulou esta pergunta" : q.formatDisplay(val));

      removeActiveControl();
      thread.appendChild(userNode);

      state.historyNodes.push({
        idx: idx,
        id: q.id,
        botNode: botNode,
        userNode: userNode
      });

      if (idx + 1 < QUESTIONS.length) {
        savePartial();
        renderQuestion(idx + 1, false);
      } else {
        completeFlow();
      }
    };

    if (q.type === "choice") {
      var optsWrap = document.createElement("div");
      optsWrap.className = "reply-options";

      q.options.forEach(function (optLabel) {
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "reply-option";
        btn.textContent = optLabel;
        btn.addEventListener("click", function () {
          submitAnswer(optLabel, false);
        });
        optsWrap.appendChild(btn);
      });
      wrap.appendChild(optsWrap);
    } else {
      var row = document.createElement("div");
      row.className = "reply-input";

      var inputEl = document.createElement(q.type === "textarea" ? "textarea" : "input");
      if (q.type !== "textarea") {
        inputEl.type = q.type === "tel" ? "tel" : "text";
        if (q.type === "tel") inputEl.inputMode = "numeric";
      } else {
        inputEl.rows = 3;
      }
      if (q.autocomplete) inputEl.setAttribute("autocomplete", q.autocomplete);
      inputEl.placeholder = q.placeholder || "";
      inputEl.setAttribute("aria-label", q.ask(state.answers));
      if (q.required) inputEl.required = true;

      if (typeof state.answers[q.id] === "string" && state.answers[q.id]) {
        inputEl.value = state.answers[q.id];
      }

      if (q.mask) {
        inputEl.addEventListener("input", function () {
          inputEl.value = q.mask(inputEl.value);
        });
      }

      var submitBtn = document.createElement("button");
      submitBtn.type = "button";
      submitBtn.className = "reply-submit";
      submitBtn.textContent = idx === QUESTIONS.length - 1 ? "Finalizar" : "Enviar";

      submitBtn.addEventListener("click", function () {
        submitAnswer(inputEl.value, false);
      });

      inputEl.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
          if (q.type === "textarea" && e.shiftKey) return;
          e.preventDefault();
          submitAnswer(inputEl.value, false);
        }
      });

      row.appendChild(inputEl);
      row.appendChild(submitBtn);
      wrap.appendChild(row);
    }

    wrap.appendChild(errorEl);

    var auxRow = document.createElement("div");
    auxRow.className = "reply-actions-row";

    if (idx > 0) {
      var backBtn = document.createElement("button");
      backBtn.type = "button";
      backBtn.className = "reply-aux-btn";
      backBtn.textContent = "← Voltar";
      backBtn.addEventListener("click", goBackOneStep);
      auxRow.appendChild(backBtn);
    }

    if (!q.required) {
      var skipBtn = document.createElement("button");
      skipBtn.type = "button";
      skipBtn.className = "reply-aux-btn";
      skipBtn.textContent = "Pular pergunta →";
      skipBtn.addEventListener("click", function () {
        submitAnswer("", true);
      });
      auxRow.appendChild(skipBtn);
    }

    if (auxRow.children.length > 0) {
      wrap.appendChild(auxRow);
    }

    if (q.type === "textarea") {
      var hint = document.createElement("p");
      hint.className = "reply-hint";
      hint.textContent = "Pressione Enter para enviar · Shift+Enter para quebrar linha";
      wrap.appendChild(hint);
    }

    return wrap;
  }

  function goBackOneStep() {
    if (state.historyNodes.length === 0 || state.submitting) return;
    var last = state.historyNodes.pop();
    removeActiveControl();
    if (last.userNode && last.userNode.parentNode) {
      last.userNode.parentNode.removeChild(last.userNode);
    }
    if (last.botNode && last.botNode.parentNode) {
      last.botNode.parentNode.removeChild(last.botNode);
    }
    renderQuestion(last.idx, true);
  }

  async function completeFlow() {
    state.submitting = true;
    setProgress(QUESTIONS.length, true);

    var typing = createTypingRow();
    thread.appendChild(typing);
    scrollBottom(typing);

    try {
      await saveFinal();
      if (typing.parentNode) typing.parentNode.removeChild(typing);
      state.submitting = false;

      if (window.dataLayer && Array.isArray(window.dataLayer)) {
        window.dataLayer.push({
          event: "ares_form_complete",
          form_name: "consultoria_team_ares"
        });
      }

      var closingNode = createBotRow(CLOSING_TEXT, true);
      thread.appendChild(closingNode);

      var doneBox = document.createElement("div");
      doneBox.className = "chat-done-box";

      var badge = document.createElement("div");
      badge.className = "chat-done";
      badge.textContent = "✓ Resposta registrada com sucesso!";
      doneBox.appendChild(badge);

      var first = firstName(state.answers.nome);
      var waMsg =
        "Olá! Acabei de preencher o questionário da consultoria online" +
        (first ? ". Meu nome é " + state.answers.nome.trim() : "") +
        ".";
      var waLink = document.createElement("a");
      waLink.className = "chat-cta";
      waLink.href = "https://wa.me/" + waPhone + "?text=" + encodeURIComponent(waMsg);
      waLink.target = "_blank";
      waLink.rel = "noopener";
      waLink.textContent = "Falar agora no WhatsApp →";
      doneBox.appendChild(waLink);

      var backSite = document.createElement("a");
      backSite.className = "chat-back-link";
      backSite.href = siteUrl;
      backSite.textContent = "Voltar para o site";
      doneBox.appendChild(backSite);

      thread.appendChild(doneBox);
      scrollBottom(doneBox);
    } catch (err) {
      if (typing.parentNode) typing.parentNode.removeChild(typing);
      state.submitting = false;

      var retryWrap = document.createElement("div");
      retryWrap.className = "reply-wrap";
      var errMsg = document.createElement("p");
      errMsg.className = "reply-error";
      errMsg.textContent = "Ops! Não conseguimos enviar por instabilidade de rede. Tente novamente.";
      var retryBtn = document.createElement("button");
      retryBtn.type = "button";
      retryBtn.className = "reply-submit";
      retryBtn.textContent = "Tentar novamente";
      retryBtn.addEventListener("click", function () {
        if (retryWrap.parentNode) retryWrap.parentNode.removeChild(retryWrap);
        completeFlow();
      });
      retryWrap.appendChild(errMsg);
      retryWrap.appendChild(retryBtn);
      thread.appendChild(retryWrap);
      scrollBottom(retryWrap);
    }
  }

  function init() {
    if (WELCOME_TEXT.trim()) {
      thread.appendChild(createBotRow(WELCOME_TEXT, false));
    }
    if (INTRO_NOTE_TEXT.trim()) {
      thread.appendChild(createBotRow(INTRO_NOTE_TEXT, false));
    }
    renderQuestion(0, true);
  }

  init();
})();
