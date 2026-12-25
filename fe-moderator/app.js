(function () {
  var TOKEN_KEY = "mod_jwt";

  function api(path, opts) {
    opts = opts || {};
    var headers = opts.headers || {};
    var t = localStorage.getItem(TOKEN_KEY);
    if (t) {
      headers.Authorization = "Bearer " + t;
    }
    if (opts.body && typeof opts.body === "string" && !headers["Content-Type"]) {
      headers["Content-Type"] = "application/json";
    }
    return fetch(path, {
      method: opts.method || "GET",
      headers: headers,
      body: opts.body,
    }).then(function (res) {
      if (!res.ok) {
        return res.json().then(function (j) {
          var err = new Error(j.message || j.error || "request_failed");
          err.status = res.status;
          throw err;
        });
      }
      if (res.status === 204) {
        return null;
      }
      return res.json();
    });
  }

  function setToken(token) {
    if (token) {
      localStorage.setItem(TOKEN_KEY, token);
    } else {
      localStorage.removeItem(TOKEN_KEY);
    }
  }

  function renderAuthBar() {
    var bar = document.getElementById("auth-bar");
    var t = localStorage.getItem(TOKEN_KEY);
    bar.innerHTML = "";
    if (t) {
      var out = document.createElement("button");
      out.textContent = "Выйти";
      out.addEventListener("click", function () {
        setToken(null);
        document.getElementById("list-section").hidden = true;
        document.getElementById("login-section").hidden = false;
        renderAuthBar();
      });
      bar.appendChild(out);
    }
  }

  function showLoginError(msg) {
    var el = document.getElementById("login-error");
    el.textContent = msg;
    el.hidden = !msg;
  }

  document.getElementById("login-form").addEventListener("submit", function (e) {
    e.preventDefault();
    showLoginError("");
    var fd = new FormData(e.target);
    var login = fd.get("login");
    var password = fd.get("password");
    api("/api/login", {
      method: "POST",
      body: JSON.stringify({ login: login, password: password }),
    })
      .then(function (data) {
        if (data.user.role !== "moderator") {
          showLoginError("Нужен аккаунт модератора");
          return;
        }
        setToken(data.token);
        renderAuthBar();
        document.getElementById("login-section").hidden = true;
        document.getElementById("list-section").hidden = false;
        return loadList();
      })
      .catch(function () {
        showLoginError("Неверный логин или пароль");
      });
  });

  function statusRu(s) {
    if (s === "pending") return "На модерации";
    if (s === "approved") return "Одобрено";
    if (s === "rejected") return "Отклонено";
    return s;
  }

  function loadStats(id, container) {
    container.textContent = "Загрузка статистики…";
    api("/api/mod/applications/" + id + "/stats")
      .then(function (data) {
        var html =
          "<div class='stats'><strong>Показы:</strong> всего " +
          data.total_views +
          "<table>";
        (data.by_page || []).forEach(function (row) {
          html +=
            "<tr><td>" +
            escapeHtml(row.page_url) +
            "</td><td>" +
            row.cnt +
            "</td></tr>";
        });
        html += "</table></div>";
        container.innerHTML = html;
      })
      .catch(function () {
        container.textContent = "Статистика недоступна";
      });
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  const plans = document.getElementById("plans");
  const client = document.getElementById("client");
  const plan = document.getElementById("plan");
  const save = plans.querySelector("button");
  const notice = document.getElementById("plan-status");
  const until = document.getElementById("plan-until");
  const untilLabel = document.getElementById("until-label");
  function checkChange() {
    const current = client.selectedOptions[0]?.dataset;
    save.disabled = !client.value || (plan.value === current.plan && until.value === current.until);
    notice.textContent = "";
  }
  function showDate() {
    const current = client.selectedOptions[0]?.dataset;
    const paid = plan.value !== "free";
    untilLabel.hidden = until.disabled = !paid;
    until.required = paid;
    until.value = paid && current?.plan === plan.value ? current.until || "" : "";
    checkChange();
    if (paid && current?.plan === plan.value && !until.value) {
      notice.textContent = "Срок не задан. Выберите дату окончания платного тарифа.";
    }
  }
  function syncPlan() {
    plan.value = client.selectedOptions[0]?.dataset.plan || "free";
    showDate();
  }
  client.onchange = syncPlan;
  plan.onchange = showDate;
  until.oninput = checkChange;
  plans.onsubmit = async function (event) {
    event.preventDefault();
    if (save.disabled) return;
    save.disabled = client.disabled = plan.disabled = until.disabled = true;
    try {
      await api("/api/mod/clients/" + client.value + "/plan", {
        method:"PUT", body:JSON.stringify({ plan:plan.value, plan_until:until.value || null })
      });
      client.selectedOptions[0].dataset.plan = plan.value;
      await refreshRequests();
      notice.textContent = "Тариф сохранён";
    } catch (error) {
      notice.textContent = error.status === 422 ? error.message : "Не удалось изменить тариф";
      save.disabled = false;
    } finally {
      client.disabled = plan.disabled = false;
      until.disabled = plan.value === "free";
    }
  };

  const queue = document.getElementById("plan-requests");
  const feedback = document.getElementById("request-status");
  const names = { free:"Free", magic:"Magic", business:"Business" };
  async function refreshRequests() {
    try { await loadList(); }
    catch { feedback.textContent = "Не удалось обновить список. Повторите попытку."; }
  }
  document.getElementById("refresh-requests").onclick = () => {
    feedback.textContent = "";
    refreshRequests();
  };
  function renderRequests(rows) {
    document.getElementById("request-count").textContent = "· " + rows.length;
    queue.replaceChildren();
    if (!rows.length) {
      const empty = document.createElement("li");
      empty.textContent = "Нет заявок на рассмотрении";
      queue.append(empty);
    }
    for (const row of rows) {
      const item = document.createElement("li");
      item.className = "card";
      const title = document.createElement("strong");
      title.textContent = "№" + row.id + " · " + names[row.current_plan || row.from_plan] + " → " + names[row.target_plan];
      const details = document.createElement("div");
      details.className = "meta";
      details.style.overflowWrap = "anywhere";
      details.textContent = row.login + " (#" + row.user_id + ") · " + row.email + " · " + row.created_at;
      const actions = document.createElement("div");
      actions.className = "actions";
      const expiry = document.createElement("input");
      expiry.type = "date";
      expiry.min = until.min;
      expiry.required = row.target_plan !== "free";
      item.append(title,details);
      if (expiry.required) {
        const label = document.createElement("label");
        label.textContent = "Тариф действует до указанной даты включительно (МСК)";
        label.append(expiry);
        item.append(label);
      }
      for (const decision of ["approve","reject"]) {
        const button = document.createElement("button");
        button.textContent = decision === "approve" ? "Подтвердить" : "Отклонить";
        button.onclick = async () => {
          const paidApproval = decision === "approve" && expiry.required;
          if (paidApproval && !expiry.reportValidity()) return;
          const dateText = paidApproval ? " по " + expiry.value.split("-").reverse().join(".") + " включительно (МСК)" : "";
          if (!confirm(button.textContent + " заявку №" + row.id + " на " + names[row.target_plan] + " для " + row.login + dateText + "?")) return;
          for (const control of actions.children) control.disabled = true;
          try {
            await api("/api/mod/clients/" + row.user_id + "/plan-request", {
              method:"PUT", body:JSON.stringify({ request_id:Number(row.id),decision,plan_until:paidApproval ? expiry.value : null })
            });
            feedback.textContent = "Заявка №" + row.id + (decision === "approve" ? " подтверждена" : " отклонена");
          } catch (error) {
            feedback.textContent = error.status === 422 ? error.message : "Не удалось обработать заявку. Возможно, решение уже принято.";
          }
          await refreshRequests();
        };
        actions.append(button);
      }
      item.append(actions);
      queue.append(item);
    }
  }

  function loadList() {
    return api("/api/mod/applications").then(function (data) {
      until.min = data.today || "";
      renderRequests(data.plan_requests || []);
      const selected = client.value;
      client.replaceChildren(new Option("Выберите клиента", ""));
      for (const user of data.clients || []) {
        const option = new Option(user.login + " · №" + user.id, user.id);
        option.dataset.plan = user.fairy_plan;
        option.dataset.until = user.plan_until || "";
        client.add(option);
      }
      client.value = selected;
      syncPlan();
      var ul = document.getElementById("applications");
      ul.innerHTML = "";
      data.applications.forEach(function (a) {
        var li = document.createElement("li");
        li.className = "card";
        li.innerHTML =
          "<div><strong>#" +
          a.id +
          "</strong> — " +
          statusRu(a.status) +
          "</div>" +
          "<div class='meta'>Клиент: " +
          escapeHtml(a.user_login) +
          " · " +
          escapeHtml(a.site_url) +
          "</div>" +
          (a.moderator_note ? "<div class='meta'>Заметка: " + escapeHtml(a.moderator_note) + "</div>" : "") +
          "<div class='actions' data-id='" +
          a.id +
          "'></div>" +
          "<div class='stats-wrap'></div>";

        var actions = li.querySelector(".actions");
        var statsWrap = li.querySelector(".stats-wrap");

        if (a.status === "pending") {
          var bOk = document.createElement("button");
          bOk.textContent = "Одобрить";
          bOk.addEventListener("click", function () {
            api("/api/mod/applications/" + a.id + "/approve", { method: "PUT", body: "{}" }).then(function () {
              return loadList();
            });
          });
          var bNo = document.createElement("button");
          bNo.textContent = "Отклонить";
          bNo.className = "danger";
          bNo.addEventListener("click", function () {
            var note = window.prompt("Комментарий (необязательно)", "") || "";
            api("/api/mod/applications/" + a.id + "/reject", {
              method: "PUT",
              body: JSON.stringify({ note: note }),
            }).then(function () {
              return loadList();
            });
          });
          actions.appendChild(bOk);
          actions.appendChild(bNo);
        } else {
          var bStat = document.createElement("button");
          bStat.textContent = "Показать статистику";
          bStat.className = "secondary";
          bStat.addEventListener("click", function () {
            if (statsWrap.dataset.loaded) {
              statsWrap.innerHTML = "";
              delete statsWrap.dataset.loaded;
              bStat.textContent = "Показать статистику";
              return;
            }
            loadStats(a.id, statsWrap);
            statsWrap.dataset.loaded = "1";
            bStat.textContent = "Скрыть статистику";
          });
          actions.appendChild(bStat);
        }

        ul.appendChild(li);
      });
    });
  }

  renderAuthBar();
  if (localStorage.getItem(TOKEN_KEY)) {
    document.getElementById("login-section").hidden = true;
    document.getElementById("list-section").hidden = false;
    loadList().catch(function () {
      setToken(null);
      document.getElementById("login-section").hidden = false;
      document.getElementById("list-section").hidden = true;
      renderAuthBar();
    });
  }
})();
