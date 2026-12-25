<template>
  <div class="workspace">
    <aside class="rail">
      <NuxtLink class="brand" to="/">
        <svg width="35" height="32" viewBox="0 0 44 40" fill="currentColor" aria-hidden="true">
          <path id="wing" d="M21 21C18 8 4 2 2 6S4 22 17 22C4 21 5 35 13 34Q21 34 21 21Z"/>
          <use href="#wing" transform="translate(44) scale(-1 1)"/>
        </svg>MyLittleFairy
      </NuxtLink>
      <div class="sites" v-if="apps.length">
        <label class="eyebrow" for="site">Мои сайты</label>
        <div class="switcher">
          <select id="site" :value="current?.id" :title="current?.site_url" @change="changeSite">
            <option v-for="site in apps" :key="site.id" :value="site.id">
              {{ site.site_url.replace(/^https?:\/\//i, '') }} · №{{ site.id }} · {{ statusLabel(site.status) }}
            </option>
          </select>
          <button class="btn plus" type="button" aria-label="Добавить сайт" title="Добавить сайт" @click="adding = !adding">{{ adding ? '×' : '+' }}</button>
        </div>
      </div>
      <nav v-if="current?.status === 'approved'" aria-label="Настройки сайта">
        <button v-for="item in tabs" :key="item.id" type="button"
          :aria-current="appTab(current.id) === item.id ? 'page' : undefined"
          @click="openSection(current.id, item.id)">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path :d="item.icon"/>
          </svg>
          {{ item.title }} <span v-if="item.count" class="count">{{ item.count }}</span>
        </button>
      </nav>
      <div class="account">
        <div v-if="loaded" class="plan">{{ paid ? "Платный тариф" : "Бесплатный тариф" }}</div>
        <button type="button" class="exit" @click="logout">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 4H4v16h6M10 12h11m-5-5 5 5-5 5"/></svg>
          Выйти
        </button>
      </div>
    </aside>
    <main>
      <div v-if="loadError" class="card err" role="alert">{{ loadError }} <button class="btn" @click="load">Повторить</button></div>
      <p v-else-if="!loaded" class="muted" role="status">Загружаем кабинет…</p>
      <template v-else>
        <form v-if="adding || !apps.length" class="card new-site" :class="{ welcome: !apps.length }" @submit.prevent="createApp">
          <div v-if="!apps.length" class="welcome-art" :style="welcomeStyle" aria-hidden="true"></div>
          <div>
            <div class="eyebrow">Подключение виджета</div>
            <h1>{{ apps.length ? "Добавить сайт" : "Добавьте первый сайт" }}</h1>
            <p class="muted">Укажите адрес сайта. После одобрения заявки вы сможете создать фею и получить код виджета.</p>
            <label for="site-url">Адрес сайта</label>
            <div class="form-line">
              <input id="site-url" v-model="siteUrl" type="url" aria-label="https://example.com" placeholder="https://example.com" required />
              <button type="submit" class="btn primary" :disabled="createPending">{{ createPending ? "Отправляем…" : "Отправить заявку" }}</button>
            </div>
            <p v-if="createError" class="err" role="alert">{{ createError }}</p>
          </div>
        </form>

        <article v-for="a in apps" v-show="current?.id === a.id" :key="a.id">
          <header>
            <div>
              <div class="eyebrow">Личный кабинет <span> / </span> Заявка №{{ a.id }}</div>
              <h1>{{ a.status === 'approved' ? tabs.find(t => t.id === appTab(a.id))?.title : 'Подключение сайта' }}</h1>
              <div class="site-url">{{ a.site_url }}</div>
            </div>
            <div class="status">
              <span class="badge" :data-status="a.status">{{ statusLabel(a.status) }}</span>
              <button v-if="a.status !== 'approved'" class="btn" @click="load">Обновить</button>
            </div>
          </header>
          <p v-if="a.moderator_note" class="cabinet-notice">Комментарий модератора · {{ a.moderator_note }}</p>
          <div v-if="a.status !== 'approved'" class="card waiting">
            <div class="welcome-art" :style="welcomeStyle" aria-hidden="true"></div>
            <div>
              <h2>{{ a.status === 'pending' ? 'Проверяем ваш сайт' : 'Заявка отклонена' }}</h2>
              <p class="muted">{{ a.status === 'pending' ? 'После проверки здесь появятся конструктор феи, события и код установки.' : 'Проверьте адрес сайта и отправьте новую заявку.' }}</p>
              <button v-if="a.status === 'rejected'" class="btn primary" @click="adding = true">Новая заявка</button>
            </div>
          </div>
          <template v-else>
          <div v-show="appTab(a.id) === 'fairies'" class="tab-panel">
            <div class="metrics" aria-label="Статистика сайта за всё время">
              <div v-for="stat in metrics(a.id)" :key="stat.title" class="card stat">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path :d="stat.icon"/></svg>
                <div>{{ stat.title }}<strong>{{ stat.value }}</strong></div>
              </div>
            </div>
            <div class="section-head">
              <h2>Настройки фей</h2>
              <button v-if="paid && a.fairies.length" type="button" class="btn secondary" @click="creating[a.id] = !creating[a.id]">
                {{ creating[a.id] ? "Отмена" : "+ Добавить фею" }}
              </button>
            </div>
            <div v-if="(!hasFairy || paid) && (!a.fairies.length || creating[a.id])" class="card">
              <FairyEditor :app-id="a.id" :paid="paid" @created="finishCreation(a.id)" />
            </div>
            <p v-else-if="!a.fairies.length" class="card muted">На бесплатном тарифе доступна одна фея. Она уже создана для другого сайта.</p>

            <div v-for="f in a.fairies" :key="f.id" class="fairy-block">
              <FairyEditor class="card" :app-id="a.id" :paid="paid" :fairy="f" @updated="Object.assign(f, $event)" />
              <div class="card assign">
                <div class="section-head">
                  <h3>События феи</h3>
                  <button type="button" class="link" @click="setAppTab(a.id,'events')">К событиям →</button>
                </div>
                <template v-if="a.events?.length">
                  <p class="muted">Отметьте, когда {{ f.name }} появится на сайте.</p>
                  <ul class="chk-list">
                    <li v-for="e in a.events" :key="e.id">
                      <label>
                        <input type="checkbox" :checked="isEventChecked(f.id,e.id)" @change="toggleEvent(f.id,e.id,$event); assignmentMessage[f.id] = ''" />
                        <span class="event-copy">
                          <strong>{{ e.event_key === '_standard' ? 'Приветствие' : e.event_key }}</strong>
                          <span class="phrase-preview">{{ eventPreviewText(e) }}</span>
                        </span>
                        <span class="ev-type-badge">{{ actionLabels[e.action_type] ?? e.action_type_label ?? "Текст" }}</span>
                      </label>
                    </li>
                  </ul>
                  <div class="form-line">
                    <button type="button" class="btn primary" :disabled="assignPending[f.id]" @click="saveAssignments(a,f)">
                      {{ assignPending[f.id] ? "Сохраняем…" : "Сохранить назначения" }}
                    </button>
                    <span role="status">{{ assignmentMessage[f.id] }}</span>
                  </div>
                </template>
                <p v-else class="muted">Создайте первое событие и назначьте его этой фее.</p>
              </div>
            </div>
            <details v-if="a.embed_snippet" class="card embed">
              <summary>Код для сайта</summary>
              <p class="muted">Вставьте этот скрипт один раз на страницы, где должна появляться фея.</p>
              <pre>{{ a.embed_snippet }}</pre>
              <button class="btn secondary" @click="copyCode(a)">{{ copyStatus[a.id] || "Скопировать код" }}</button>
              <p class="muted">Для запуска события вызовите <code>myLittleFairyWidget.show("ключ")</code>. Для автоматического приветствия назначьте фее событие <code>_standard</code>.</p>
            </details>
          </div>

          <div v-show="appTab(a.id) === 'events'" class="tab-panel">
            <h3 class="panel-title">Правила показа</h3>
            <p class="muted small">
              Ключи для <code>show("ключ")</code>. Выберите тип и виджет из соответствующей вкладки. Новое событие
              назначается всем феям заявки.
            </p>
            <ul v-if="a.events?.length" class="evlist ev-cards">
              <li v-for="e in a.events" :key="e.id" class="ev-card" :class="{ editing: editingEventId(a.id) === e.id }">
                <div class="ev-card-main">
                  <code>{{ e.event_key }}</code>
                  <span class="ev-type-badge">{{ actionLabels[e.action_type] ?? e.action_type_label ?? "Текст" }}</span>
                  <p class="ev-phrase">{{ eventPreviewText(e) }}</p>
                  <span class="ev-pos">{{ formatEventPosition(e.position) }}</span>
                </div>
                <div class="ev-card-actions">
                  <button type="button" class="btn sm secondary" @click="fillEventForm(a.id, e)">Изменить</button>
                  <button
                    v-if="e.event_key !== '_standard'"
                    type="button"
                    class="btn sm danger"
                    :disabled="eventDeletePending[e.id]"
                    @click="deleteEvent(a, e)"
                  >
                    Удалить
                  </button>
                  <span v-else class="muted small">системное</span>
                </div>
              </li>
            </ul>
            <p v-else class="muted small">Пока нет событий — создайте первое ниже.</p>
            <form class="evform panel-block" @submit.prevent="addEvent(a)">
              <p v-if="editingEventId(a.id)" class="ev-form-hint">
                Редактирование: <code>{{ eventForms[a.id].key }}</code>
              </p>
              <p v-else class="ev-form-hint">Новое событие</p>
              <label class="ev-field">
                Тип действия
                <select v-model="eventForms[a.id].action_type" :disabled="eventForms[a.id].key === '_standard'">
                  <option v-for="t in actionTypes" :key="t.code" :value="t.code">{{ actionLabels[t.code] ?? t.label }}</option>
                </select>
              </label>
              <input
                v-model="eventForms[a.id].key"
                aria-label="ключ, напр. promo" placeholder="ключ, напр. promo"
                pattern="[a-zA-Z0-9_-]{1,64}"
                :readonly="!!editingEventId(a.id)"
                required
              />
              <label class="ev-field">
                Виджет
                <select v-model.number="eventForms[a.id].widget_id" required>
                  <option :value="0" disabled>Выберите виджет</option>
                  <option
                    v-for="w in widgetsForEventType(a.id, eventForms[a.id].action_type)"
                    :key="w.id"
                    :value="w.id"
                  >
                    {{ w.name }}
                  </option>
                </select>
              </label>
              <p v-if="!widgetsForEventType(a.id, eventForms[a.id].action_type).length" class="muted small">
                Создайте виджет во вкладке «{{ eventTypeTabLabel(eventForms[a.id].action_type) }}».
              </p>
              <fieldset class="pos-fieldset">
                <legend class="muted small">Позиция приземления феи</legend>
                <div class="pos-row">
                  <label class="pos-label">
                    По горизонтали
                    <span class="pos-inline">
                      <input
                        v-model.number="eventForms[a.id].position.x"
                        type="number"
                        min="0"
                        :max="eventForms[a.id].position.unit === 'percent' ? 100 : 10000"
                        step="any"
                        required
                      />
                      <select v-model="eventForms[a.id].position.unit">
                        <option value="px">px</option>
                        <option value="percent">%</option>
                      </select>
                      от
                      <select v-model="eventForms[a.id].position.horizontal">
                        <option value="left">левого</option>
                        <option value="right">правого</option>
                      </select>
                      края
                    </span>
                  </label>
                  <label class="pos-label">
                    По вертикали
                    <span class="pos-inline">
                      <input
                        v-model.number="eventForms[a.id].position.y"
                        type="number"
                        min="0"
                        :max="eventForms[a.id].position.unit === 'percent' ? 100 : 10000"
                        step="any"
                        required
                      />
                      <select v-model="eventForms[a.id].position.unit">
                        <option value="px">px</option>
                        <option value="percent">%</option>
                      </select>
                      от
                      <select v-model="eventForms[a.id].position.vertical">
                        <option value="top">верхнего</option>
                        <option value="bottom">нижнего</option>
                      </select>
                      края
                    </span>
                  </label>
                </div>
              </fieldset>
              <div class="evform-actions">
                <button type="submit" class="btn primary sm" :disabled="eventPending[a.id]">
                  {{ editingEventId(a.id) ? "Сохранить" : "Создать" }}
                </button>
                <button
                  v-if="editingEventId(a.id)"
                  type="button"
                  class="btn sm secondary"
                  @click="clearEventForm(a.id)"
                >
                  Отмена
                </button>
              </div>
            </form>
          </div>

          <div v-show="appTab(a.id) === 'text'" class="tab-panel">
            <h3 class="panel-title">Текстовые виджеты</h3>
            <ul v-if="textWidgets[a.id]?.length" class="widget-list">
              <li
                v-for="w in textWidgets[a.id]"
                :key="w.id"
                class="widget-card"
                :class="{ editing: editingTextWidgetId(a.id) === w.id }"
              >
                <template v-if="editingTextWidgetId(a.id) === w.id && textEditForms[w.id]">
                  <p class="ev-form-hint muted small">«{{ w.name }}»</p>
                  <form class="widget-edit-form" @submit.prevent="updateTextWidget(a, w)">
                    <textarea v-model="textEditForms[w.id].body" rows="3" required maxlength="2000" />
                    <div class="widget-card-actions">
                      <button type="submit" class="btn primary sm" :disabled="textEditPending[w.id]">Сохранить</button>
                      <button type="button" class="btn sm secondary" @click="cancelTextEdit(a.id)">Отмена</button>
                    </div>
                  </form>
                </template>
                <template v-else>
                  <strong>{{ w.name }}</strong>
                  <p class="widget-preview">{{ w.body }}</p>
                  <p class="widget-stats muted small">Показов: {{ w.stats.impressions }}</p>
                  <div class="widget-card-actions">
                    <button type="button" class="btn sm secondary" @click="startTextEdit(a.id, w)">Изменить</button>
                    <button type="button" class="btn sm danger" @click="deleteTextWidget(a, w)">Удалить</button>
                  </div>
                </template>
              </li>
            </ul>
            <p v-else class="muted small">Пока нет текстовых виджетов</p>
            <form v-if="textForms[a.id]" class="panel-block evform" @submit.prevent="saveTextWidget(a)">
              <h3>Новый текст</h3>
              <input v-model="textForms[a.id].name" aria-label="Название" placeholder="Название" maxlength="128" required />
              <textarea v-model="textForms[a.id].body" aria-label="Текст" placeholder="Текст" rows="3" required />
              <button type="submit" class="btn primary sm" :disabled="textPending[a.id]">Добавить</button>
            </form>
          </div>

          <div v-show="appTab(a.id) === 'survey'" class="tab-panel">
            <h3 class="panel-title">Виджеты опросов</h3>
            <ul v-if="surveyWidgets[a.id]?.length" class="widget-list">
              <li
                v-for="w in surveyWidgets[a.id]"
                :key="w.id"
                class="widget-card"
                :class="{ editing: editingSurveyWidgetId(a.id) === w.id }"
              >
                <template v-if="editingSurveyWidgetId(a.id) === w.id && surveyEditForms[w.id]">
                  <p class="ev-form-hint muted small">«{{ w.name }}»</p>
                  <form class="widget-edit-form" @submit.prevent="updateSurveyWidget(a, w)">
                    <input v-model="surveyEditForms[w.id].title" aria-label="Заголовок" placeholder="Заголовок" maxlength="512" required />
                    <textarea
                      v-model="surveyEditForms[w.id].description"
                      aria-label="Описание (необязательно)" placeholder="Описание (необязательно)"
                      rows="2"
                      maxlength="2000"
                    />
                    <label class="ev-field">
                      Авто-уход феи через (сек)
                      <input
                        v-model.number="surveyEditForms[w.id].dismiss_after_sec"
                        type="number"
                        min="0"
                        max="86400"
                        aria-label="0 — не улетать по таймеру" placeholder="0 — не улетать по таймеру"
                      />
                    </label>
                    <p class="muted small ev-form-hint">0 — только после оценки или «Отмена»</p>
                    <div class="widget-card-actions">
                      <button type="submit" class="btn primary sm" :disabled="surveyEditPending[w.id]">Сохранить</button>
                      <button type="button" class="btn sm secondary" @click="cancelSurveyEdit(a.id)">Отмена</button>
                    </div>
                  </form>
                </template>
                <template v-else>
                  <strong>{{ w.name }}</strong>
                  <p class="widget-preview">{{ w.title }}</p>
                  <p v-if="w.description" class="muted small">{{ w.description }}</p>
                  <p v-if="w.dismiss_after_ms" class="muted small">
                    Авто-уход через {{ msToSec(w.dismiss_after_ms) }} с
                  </p>
                  <p class="widget-stats muted small">
                    Показов: {{ w.stats.impressions }} · Оценок: {{ w.stats.ratings_count }}
                    <template v-if="w.stats.avg_rating != null"> · Средняя: {{ w.stats.avg_rating }}</template>
                    · Отмен: {{ w.stats.cancellations }}
                  </p>
                  <div class="widget-card-actions">
                    <button type="button" class="btn sm secondary" @click="startSurveyEdit(a.id, w)">Изменить</button>
                    <button type="button" class="btn sm danger" @click="deleteSurveyWidget(a, w)">Удалить</button>
                  </div>
                </template>
              </li>
            </ul>
            <p v-else class="muted small">Пока нет опросов</p>
            <form v-if="surveyForms[a.id]" class="panel-block evform" @submit.prevent="saveSurveyWidget(a)">
              <h3>Новый опрос</h3>
              <input v-model="surveyForms[a.id].name" aria-label="Название" placeholder="Название" maxlength="128" required />
              <input v-model="surveyForms[a.id].title" aria-label="Заголовок опроса" placeholder="Заголовок опроса" maxlength="512" required />
              <textarea v-model="surveyForms[a.id].description" aria-label="Описание (необязательно)" placeholder="Описание (необязательно)" rows="2" />
              <label class="ev-field">
                Авто-уход феи через (сек)
                <input
                  v-model.number="surveyForms[a.id].dismiss_after_sec"
                  type="number"
                  min="0"
                  max="86400"
                  aria-label="0 — не улетать по таймеру" placeholder="0 — не улетать по таймеру"
                />
              </label>
              <p class="muted small ev-form-hint">0 — только после оценки или «Отмена»</p>
              <button type="submit" class="btn primary sm" :disabled="surveyPending[a.id]">Добавить</button>
            </form>
          </div>

          <div v-show="appTab(a.id) === 'video'" class="tab-panel">
            <h3 class="panel-title">Видеовиджеты</h3>
            <p class="muted small">MP4, WebM или MOV, не более 10 МБ. Видео загружается при создании виджета.</p>
            <ul v-if="videoWidgets[a.id]?.length" class="widget-list">
              <li
                v-for="w in videoWidgets[a.id]"
                :key="w.id"
                class="widget-card"
                :class="{ editing: editingVideoWidgetId(a.id) === w.id }"
              >
                <template v-if="editingVideoWidgetId(a.id) === w.id && videoEditForms[w.id]">
                  <p class="ev-form-hint muted small">«{{ w.name }}» · {{ w.original_filename }}</p>
                  <form class="widget-edit-form" @submit.prevent="updateVideoWidget(a, w)">
                    <input
                      v-model="videoEditForms[w.id].link_url"
                      type="url"
                      aria-label="Ссылка «Подробнее» (оставьте пустым, чтобы убрать)" placeholder="Ссылка «Подробнее» (оставьте пустым, чтобы убрать)"
                    />
                    <fieldset class="leave-mode-fieldset">
                      <legend class="muted small">Когда фея улетает</legend>
                      <label class="radio-row">
                        <input v-model="videoEditForms[w.id].leave_mode" type="radio" value="video_end" />
                        После окончания видео
                      </label>
                      <label class="radio-row">
                        <input v-model="videoEditForms[w.id].leave_mode" type="radio" value="timer" />
                        По таймеру
                      </label>
                    </fieldset>
                    <label v-if="videoEditForms[w.id].leave_mode === 'timer'" class="ev-field">
                      Таймер (сек)
                      <input
                        v-model.number="videoEditForms[w.id].leave_timer_sec"
                        type="number"
                        min="1"
                        max="86400"
                        required
                      />
                    </label>
                    <p
                      v-if="
                        isVideoDurationUnknown(w.duration_ms) &&
                        videoEditForms[w.id].leave_mode === 'video_end'
                      "
                      class="cabinet-notice"
                      role="status"
                    >
                      {{ VIDEO_DURATION_UNKNOWN_HINT }}
                    </p>
                    <div class="widget-card-actions">
                      <button type="submit" class="btn primary sm" :disabled="videoEditPending[w.id]">Сохранить</button>
                      <button type="button" class="btn sm secondary" @click="cancelVideoEdit(a.id)">Отмена</button>
                    </div>
                  </form>
                </template>
                <template v-else>
                  <strong>{{ w.name }}</strong>
                  <p class="muted small">{{ w.original_filename }}</p>
                  <p class="muted small">
                    Длительность: {{ formatDurationMs(w.duration_ms) }}
                    · Уход:
                    {{
                      w.leave_mode === "timer" && w.leave_timer_ms
                        ? "таймер " + msToSec(w.leave_timer_ms) + " с"
                        : "после видео"
                    }}
                  </p>
                  <p
                    v-if="isVideoDurationUnknown(w.duration_ms) && w.leave_mode === 'video_end'"
                    class="cabinet-notice"
                    role="status"
                  >
                    {{ VIDEO_DURATION_UNKNOWN_HINT }}
                  </p>
                  <p v-if="w.link_url" class="muted small widget-link">Ссылка: {{ w.link_url }}</p>
                  <p class="widget-stats muted small">
                    Показов: {{ w.stats.impressions }} · Досмотров: {{ w.stats.completed_full_count }} · Кликов:
                    {{ w.stats.link_clicks }} · Отмен: {{ w.stats.dismissals }}
                    <template v-if="w.stats.avg_watch_ms != null">
                      · Ср. просмотр: {{ formatWatchMs(w.stats.avg_watch_ms) }}
                    </template>
                  </p>
                  <div class="widget-card-actions">
                    <button type="button" class="btn sm secondary" @click="startVideoEdit(a.id, w)">Изменить</button>
                    <button type="button" class="btn sm danger" @click="deleteVideoWidget(a, w)">Удалить</button>
                  </div>
                </template>
              </li>
            </ul>
            <p v-else class="muted small">Пока нет видео-виджетов</p>
            <form
              v-if="videoForms[a.id]"
              :key="'video-create-' + a.id + '-' + (videoFormResetKey[a.id] ?? 0)"
              class="panel-block evform"
              @submit.prevent="saveVideoWidget(a)"
            >
              <h3>Новое видео</h3>
              <input v-model="videoForms[a.id].name" aria-label="Название виджета" placeholder="Название виджета" maxlength="128" required />
              <label class="ev-field file-field">
                Видеофайл
                <input
                  type="file"
                  accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov"
                  required
                  @change="onVideoCreateFilePick(a.id, $event)"
                />
              </label>
              <p v-if="videoCreateFile[a.id]" class="muted small">
                {{ videoCreateFile[a.id]!.name }} ({{ formatBytes(videoCreateFile[a.id]!.size) }})
                <template v-if="videoCreateDurationMs[a.id] !== undefined">
                  · длительность:
                  {{
                    videoCreateDurationMs[a.id]
                      ? formatDurationMs(videoCreateDurationMs[a.id])
                      : "неизвестна"
                  }}
                </template>
              </p>
              <p
                v-if="
                  videoCreateFile[a.id] &&
                  videoCreateDurationMs[a.id] === null &&
                  videoForms[a.id].leave_mode === 'video_end'
                "
                class="cabinet-notice"
                role="status"
              >
                {{ VIDEO_DURATION_UNKNOWN_HINT }}
              </p>
              <input v-model="videoForms[a.id].link_url" type="url" aria-label="Ссылка «Подробнее» (необязательно)" placeholder="Ссылка «Подробнее» (необязательно)" />
              <fieldset class="leave-mode-fieldset">
                <legend class="muted small">Когда фея улетает</legend>
                <label class="radio-row">
                  <input v-model="videoForms[a.id].leave_mode" type="radio" value="video_end" />
                  После окончания видео
                </label>
                <label class="radio-row">
                  <input v-model="videoForms[a.id].leave_mode" type="radio" value="timer" />
                  По таймеру
                </label>
              </fieldset>
              <label v-if="videoForms[a.id].leave_mode === 'timer'" class="ev-field">
                Таймер (сек)
                <input
                  v-model.number="videoForms[a.id].leave_timer_sec"
                  type="number"
                  min="1"
                  max="86400"
                  required
                />
              </label>
              <button
                type="submit"
                class="btn primary sm"
                :disabled="videoPending[a.id] || !videoCreateFile[a.id]"
              >
                Создать виджет
              </button>
            </form>
          </div>

          <div v-show="appTab(a.id) === 'failures'" class="tab-panel">
            <div class="panel-head">
              <h3 class="panel-title">Последние записи</h3>
              <button type="button" class="btn sm secondary" @click="loadFailures(a.id)">Обновить</button>
            </div>
            <p v-if="!failureRows[a.id]?.length" class="muted small">Пока записей нет</p>
            <ul v-else class="fail-list">
              <li v-for="row in failureRows[a.id]" :key="row.id">
                <time class="fail-time">{{ formatFailTime(row.created_at) }}</time>
                <span class="fail-fairy">{{ row.fairy_name }}</span>
                —
                <span class="fail-key">{{ formatEventKey(row.event_key) }}</span>
                <span class="fail-reason">({{ reasonLabel(row.reason_code) }})</span>
                <p v-if="row.detail" class="fail-detail">{{ row.detail }}</p>
                <p v-if="row.blocker_event_key || row.blocker_execution_id" class="fail-blocker">
                  {{ failureBlockerText(row) }}
                </p>
              </li>
            </ul>
          </div>
          </template>
        </article>
      </template>
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";

definePageMeta({
  middleware: "auth",
  layout: false,
});

type EventLandPosition = {
  horizontal: "left" | "right";
  vertical: "top" | "bottom";
  unit: "px" | "percent";
  x: number;
  y: number;
};

type ActionTypeCode = "text" | "survey" | "video";

type ActionTypeRow = { code: ActionTypeCode; label: string };

type TextWidgetRow = {
  id: number;
  name: string;
  body: string;
  stats: { impressions: number };
};

type SurveyWidgetRow = {
  id: number;
  name: string;
  title: string;
  description: string | null;
  dismiss_after_ms: number | null;
  stats: {
    impressions: number;
    ratings_count: number;
    avg_rating: number | null;
    cancellations: number;
  };
};

type VideoLeaveMode = "video_end" | "timer";

type VideoWidgetRow = {
  id: number;
  name: string;
  media_id: number;
  link_url: string | null;
  leave_mode: VideoLeaveMode;
  leave_timer_ms: number | null;
  duration_ms: number | null;
  original_filename: string;
  stats: {
    impressions: number;
    completed_full_count: number;
    link_clicks: number;
    dismissals: number;
    avg_watch_ms: number | null;
  };
};

type WidgetEventRow = {
  id: number;
  event_key: string;
  action_type: ActionTypeCode;
  action_type_label?: string;
  widget_id: number;
  widget_name?: string;
  phrase?: string;
  survey_title?: string | null;
  survey_description?: string | null;
  position?: EventLandPosition;
};

type EventFormState = {
  key: string;
  action_type: ActionTypeCode;
  widget_id: number;
  position: EventLandPosition;
};

type FairyRow = {
  body_key: string;
  wings_key: string;
  id: number;
  name: string;
  assigned_event_ids: number[];
};

type AppRow = {
  id: number;
  site_url: string;
  status: string;
  moderator_note: string | null;
  embed_snippet?: string;
  fairies: FairyRow[];
  events?: WidgetEventRow[];
};

type AppTabId = "fairies" | "events" | "text" | "survey" | "video" | "failures";

type FailureRow = {
  id: number;
  fairy_id: number;
  fairy_name: string;
  widget_event_id: number | null;
  event_key: string;
  reason_code: string;
  detail: string | null;
  blocker_execution_id: number | null;
  blocker_fairy_id: number | null;
  blocker_widget_event_id: number | null;
  blocker_event_key: string | null;
  created_at: string;
};

const { api, base } = useApi();
const artBase = base.replace(/\/$/, "") + "/widget/fairies/";
const welcomeStyle = {
  "--welcome-body": `url("${artBase}body-normal-1.webp")`,
  "--welcome-wings": `url("${artBase}wings-normal-1.webp")`,
};

// Older SQL imports may have misencoded labels. Codes and order still come from the API.
const actionLabels: Record<ActionTypeCode, string> = {
  text: "Текст",
  survey: "Опрос удовлетворённости",
  video: "Видео",
};
const actionTypes = ref<ActionTypeRow[]>(
  (Object.keys(actionLabels) as ActionTypeCode[]).map(code => ({ code, label: actionLabels[code] })),
);

const apps = ref<AppRow[]>([]);
const siteUrl = ref("");
const loadError = ref("");
const createError = ref("");
const createPending = ref(false);
const eventForms = ref<Record<number, EventFormState>>({});

function defaultEventPosition(): EventLandPosition {
  return { horizontal: "right", vertical: "bottom", unit: "px", x: 150, y: 130 };
}
const eventPending = ref<Record<number, boolean>>({});
const assignPending = ref<Record<number, boolean>>({});
const creating = ref<Record<number, boolean>>({});
const paid = ref(false);
const hasFairy = computed(() => apps.value.some(a => a.fairies?.length));
const eventSelection = ref<Record<number, number[]>>({});
const failureRows = ref<Record<number, FailureRow[]>>({});
const appTabs = ref<Record<number, AppTabId>>({});
const editingEventIds = ref<Record<number, number | null>>({});
const eventDeletePending = ref<Record<number, boolean>>({});
const textWidgets = ref<Record<number, TextWidgetRow[]>>({});
const surveyWidgets = ref<Record<number, SurveyWidgetRow[]>>({});
const videoWidgets = ref<Record<number, VideoWidgetRow[]>>({});
const textForms = ref<Record<number, { name: string; body: string }>>({});
const surveyForms = ref<Record<number, { name: string; title: string; description: string; dismiss_after_sec: number }>>({});
const videoForms = ref<Record<number, { name: string; link_url: string; leave_mode: VideoLeaveMode; leave_timer_sec: number }>>({});
const videoCreateFile = ref<Record<number, File | null>>({});
const videoCreateDurationMs = ref<Record<number, number | null | undefined>>({});
const videoFormResetKey = ref<Record<number, number>>({});
const textPending = ref<Record<number, boolean>>({});
const surveyPending = ref<Record<number, boolean>>({});
const videoPending = ref<Record<number, boolean>>({});
const editingTextWidgetIds = ref<Record<number, number | null>>({});
const editingSurveyWidgetIds = ref<Record<number, number | null>>({});
const editingVideoWidgetIds = ref<Record<number, number | null>>({});
const textEditForms = ref<Record<number, { body: string }>>({});
const surveyEditForms = ref<Record<number, { title: string; description: string; dismiss_after_sec: number }>>({});
const videoEditForms = ref<Record<number, { link_url: string; leave_mode: VideoLeaveMode; leave_timer_sec: number }>>({});
const textEditPending = ref<Record<number, boolean>>({});
const surveyEditPending = ref<Record<number, boolean>>({});
const videoEditPending = ref<Record<number, boolean>>({});

useHead({ title: "Личный кабинет · MyLittleFairy" });
const { $store: store } = useNuxtApp();
const loaded = ref(false);
const adding = ref(false);
const selected = ref<number>();
const current = computed(() => apps.value.find(a => a.id === selected.value) ?? apps.value[0]);
const assignmentMessage = ref<Record<number,string>>({});
const copyStatus = ref<Record<number,string>>({});
const tabs = computed(() => {
  const id = current.value?.id ?? 0;
  return [
    { id:"fairies", title:"Мои феи", count:current.value?.fairies.length, icon:"M10 3l2.2 6.8L19 12l-6.8 2.2L10 21l-2.2-6.8L1 12l6.8-2.2Z M19 2v5m-2.5-2.5h5M19 17v4m-2-2h4" },
    { id:"events", title:"События", count:current.value?.events?.length, icon:"M14 2 4 14h7l-1 8 10-13h-7Z" },
    { id:"text", title:"Текст", count:textWidgets.value[id]?.length, icon:"M4 4h16v13H9l-5 4ZM8 9h8m-8 4h5" },
    { id:"survey", title:"Опросы", count:surveyWidgets.value[id]?.length, icon:"M4 20V10m8 10V4m8 16v-7" },
    { id:"video", title:"Видео", count:videoWidgets.value[id]?.length, icon:"M3 5h18v14H3Zm7 4 5 3-5 3Z" },
    { id:"failures", title:"Журнал сбоев", count:failureRows.value[id]?.length, icon:"M12 3 2 20h20ZM12 10v4m0 3v.1" },
  ] as const;
});

function metrics(id:number) {
  const texts = textWidgets.value[id], surveys = surveyWidgets.value[id], videos = videoWidgets.value[id];
  const format = (n?:number) => n?.toLocaleString("ru-RU") ?? "—";
  return [
    { title:"Показы виджетов", icon:"M2 12Q12 -3 22 12Q12 27 2 12ZM15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0",
      value:format(texts && surveys && videos ? [...texts,...surveys,...videos].reduce((n,w)=>n+w.stats.impressions,0) : undefined) },
    { title:"Ответы на опросы", icon:"M3 4h18v13H9l-6 4ZM8 10l3 3 5-6",
      value:format(surveys?.reduce((n,w)=>n+w.stats.ratings_count,0)) },
    { title:"Клики по видео", icon:"M9 9l12 5-5 2-2 5ZM4 4l2 2m4-4v3M2 10h3m12-6-3 3M4 17l3-3",
      value:format(videos?.reduce((n,w)=>n+w.stats.link_clicks,0)) },
  ];
}

function openSection(id:number, tab:AppTabId) {
  adding.value = false;
  if (tab === "text") onTextTab(id);
  else if (tab === "survey") onSurveyTab(id);
  else if (tab === "video") onVideoTab(id);
  else if (tab === "failures") onFailuresTab(id);
  else setAppTab(id,tab);
}

function changeSite(event:Event) {
  selected.value = Number((event.target as HTMLSelectElement).value);
  adding.value = false;
}

async function copyCode(a:AppRow) {
  try {
    await navigator.clipboard.writeText(a.embed_snippet!);
    copyStatus.value[a.id] = "Скопировано";
  } catch {
    copyStatus.value[a.id] = "Выделите код и скопируйте вручную";
  }
  setTimeout(() => delete copyStatus.value[a.id], 3000);
}

function logout() {
  store.commit("logout");
  return navigateTo("/", { replace: true });
}

function appTab(appId: number): AppTabId {
  return appTabs.value[appId] ?? "fairies";
}

function setAppTab(appId: number, tab: AppTabId) {
  appTabs.value[appId] = tab;
}

function onFailuresTab(appId: number) {
  setAppTab(appId, "failures");
  void loadFailures(appId);
}

function onTextTab(appId: number) {
  ensureWidgetForms(appId);
  setAppTab(appId, "text");
  void loadTextWidgets(appId);
}

function onSurveyTab(appId: number) {
  ensureWidgetForms(appId);
  setAppTab(appId, "survey");
  void loadSurveyWidgets(appId);
}

function onVideoTab(appId: number) {
  ensureWidgetForms(appId);
  setAppTab(appId, "video");
  void loadVideoWidgets(appId);
}

function defaultEventForm(): EventFormState {
  return {
    key: "",
    action_type: "text",
    widget_id: 0,
    position: defaultEventPosition(),
  };
}

function defaultTextForm() {
  return { name: "", body: "" };
}

function defaultSurveyForm() {
  return { name: "", title: "", description: "", dismiss_after_sec: 0 };
}

function defaultVideoForm() {
  return { name: "", link_url: "", leave_mode: "video_end" as VideoLeaveMode, leave_timer_sec: 30 };
}

function ensureWidgetForms(appId: number) {
  if (!textForms.value[appId]) textForms.value[appId] = defaultTextForm();
  if (!surveyForms.value[appId]) surveyForms.value[appId] = defaultSurveyForm();
  if (!videoForms.value[appId]) videoForms.value[appId] = defaultVideoForm();
}

function eventTypeTabLabel(t: ActionTypeCode): string {
  if (t === "survey") return "Опросы";
  if (t === "video") return "Видео";
  return "Текст";
}

function widgetsForEventType(
  appId: number,
  t: ActionTypeCode,
): { id: number; name: string }[] {
  if (t === "survey") return (surveyWidgets.value[appId] || []).map((w) => ({ id: w.id, name: w.name }));
  if (t === "video") return (videoWidgets.value[appId] || []).map((w) => ({ id: w.id, name: w.name }));
  return (textWidgets.value[appId] || []).map((w) => ({ id: w.id, name: w.name }));
}

function formatWatchMs(ms: number): string {
  if (ms < 1000) return ms + " мс";
  const s = Math.round(ms / 1000);
  if (s < 60) return s + " с";
  return Math.floor(s / 60) + " мин " + (s % 60) + " с";
}

function msToSec(ms: number | null | undefined): number {
  if (!ms || ms < 1) return 0;
  return Math.round(ms / 1000);
}

const VIDEO_DURATION_UNKNOWN_HINT =
  "Не удалось определить длительность видео. При режиме «После окончания видео» фея может не улететь автоматически — выберите «По таймеру».";

function isVideoDurationUnknown(ms: number | null | undefined): boolean {
  return !ms || ms < 1;
}

function formatDurationMs(ms: number | null | undefined): string {
  if (ms == null || isVideoDurationUnknown(ms)) return "неизвестна";
  const total = Math.round(ms / 1000);
  const m = Math.floor(total / 60);
  const s = total % 60;
  if (m > 0) return m + ":" + String(s).padStart(2, "0");
  return s + " с";
}

function readVideoDuration(file: File): Promise<number | null> {
  return new Promise((resolve) => {
    const url = URL.createObjectURL(file);
    const video = document.createElement("video");
    video.preload = "metadata";
    video.onloadedmetadata = () => {
      URL.revokeObjectURL(url);
      const d = video.duration;
      resolve(Number.isFinite(d) && d > 0 ? Math.round(d * 1000) : null);
    };
    video.onerror = () => {
      URL.revokeObjectURL(url);
      resolve(null);
    };
    video.src = url;
  });
}


function eventPreviewText(e: WidgetEventRow): string {
  const label = e.widget_name ? e.widget_name + ": " : "";
  if (e.action_type === "survey") return label + (e.survey_title || "");
  if (e.action_type === "video") return label + "видео";
  return label + (e.phrase || "");
}

function formatBytes(n: number): string {
  if (n < 1024) return n + " B";
  if (n < 1024 * 1024) return (n / 1024).toFixed(1) + " KB";
  return (n / (1024 * 1024)).toFixed(1) + " MB";
}

async function onVideoCreateFilePick(appId: number, ev: Event) {
  const input = ev.target as HTMLInputElement;
  const file = input.files?.[0] ?? null;
  videoCreateFile.value[appId] = file;
  videoCreateDurationMs.value[appId] = undefined;
  if (file) {
    videoCreateDurationMs.value[appId] = await readVideoDuration(file);
  }
}

function editingEventId(appId: number): number | null {
  return editingEventIds.value[appId] ?? null;
}

function ensureEventForm(id: number) {
  if (!eventForms.value[id]) {
    eventForms.value[id] = defaultEventForm();
  }
}

function fillEventForm(appId: number, e: WidgetEventRow) {
  ensureEventForm(appId);
  const pos = e.position ?? defaultEventPosition();
  eventForms.value[appId] = {
    key: e.event_key,
    action_type: e.action_type || "text",
    widget_id: e.widget_id || 0,
    position: { ...pos },
  };
  editingEventIds.value[appId] = e.id;
  setAppTab(appId, "events");
}

function clearEventForm(appId: number) {
  ensureEventForm(appId);
  eventForms.value[appId] = defaultEventForm();
  editingEventIds.value[appId] = null;
}

function formatEventPosition(pos?: EventLandPosition) {
  const p = pos ?? defaultEventPosition();
  const unit = p.unit === "percent" ? "%" : "px";
  const h = p.horizontal === "left" ? "слева" : "справа";
  const v = p.vertical === "top" ? "сверху" : "снизу";
  return `(${p.x}${unit} ${h}, ${p.y}${unit} ${v})`;
}

function ensureSelection(fairyId: number, ids: number[]) {
  eventSelection.value[fairyId] = [...ids].sort((x, y) => x - y);
}

function isEventChecked(fairyId: number, eventId: number) {
  return (eventSelection.value[fairyId] ?? []).includes(eventId);
}

function toggleEvent(fairyId: number, eventId: number, ev: Event) {
  const checked = (ev.target as HTMLInputElement).checked;
  const cur = [...(eventSelection.value[fairyId] ?? [])];
  if (checked) {
    if (!cur.includes(eventId)) cur.push(eventId);
  } else {
    const i = cur.indexOf(eventId);
    if (i >= 0) cur.splice(i, 1);
  }
  eventSelection.value[fairyId] = cur;
}

function failureBlockerText(row: FailureRow): string {
  let s = "Блокировка: выполнение #" + String(row.blocker_execution_id ?? "");
  if (row.blocker_event_key) s += ", событие «" + formatEventKey(row.blocker_event_key) + "»";
  if (row.blocker_fairy_id) s += " (фея id " + row.blocker_fairy_id + ")";
  return s;
}

function statusLabel(s: string) {
  if (s === "pending") return "На модерации";
  if (s === "approved") return "Одобрено";
  if (s === "rejected") return "Отклонено";
  return s;
}

function reasonLabel(code: string) {
  const m: Record<string, string> = {
    fairy_busy: "фея была занята другим показом",
    event_locked_other_fairy: "в этой сессии браузера это событие уже выполняется (или вкладка дублирует вызов)",
    event_not_assigned: "событие не назначено этой фее",
    event_not_found: "событие с таким ключом не найдено",
    standard_not_enabled: "стандартное поведение выключено",
    all_fairies_busy: "в этой сессии не осталось свободной феи для показа",
  };
  return m[code] ?? code;
}

function formatEventKey(k: string) {
  if (k === "_standard") return "стандартное приветствие";
  return k;
}

function formatFailTime(iso: string) {
  try {
    const d = new Date(iso);
    return d.toLocaleString();
  } catch {
    return iso;
  }
}


async function loadTextWidgets(appId: number) {
  try {
    const res = await api<{ widgets: TextWidgetRow[] }>(`/api/applications/${appId}/text-widgets`, {
      method: "GET",
    });
    textWidgets.value[appId] = res.widgets;
  } catch {
    textWidgets.value[appId] = [];
  }
}

async function loadSurveyWidgets(appId: number) {
  try {
    const res = await api<{ widgets: SurveyWidgetRow[] }>(`/api/applications/${appId}/survey-widgets`, {
      method: "GET",
    });
    surveyWidgets.value[appId] = res.widgets;
  } catch {
    surveyWidgets.value[appId] = [];
  }
}

async function loadVideoWidgets(appId: number) {
  try {
    const res = await api<{ widgets: VideoWidgetRow[] }>(`/api/applications/${appId}/video-widgets`, {
      method: "GET",
    });
    videoWidgets.value[appId] = res.widgets;
  } catch {
    videoWidgets.value[appId] = [];
  }
}

function editingTextWidgetId(appId: number): number | null {
  return editingTextWidgetIds.value[appId] ?? null;
}

function editingSurveyWidgetId(appId: number): number | null {
  return editingSurveyWidgetIds.value[appId] ?? null;
}

function editingVideoWidgetId(appId: number): number | null {
  return editingVideoWidgetIds.value[appId] ?? null;
}

function startTextEdit(appId: number, w: TextWidgetRow) {
  textEditForms.value[w.id] = { body: w.body };
  editingTextWidgetIds.value[appId] = w.id;
}

function cancelTextEdit(appId: number) {
  editingTextWidgetIds.value[appId] = null;
}

function startSurveyEdit(appId: number, w: SurveyWidgetRow) {
  surveyEditForms.value[w.id] = {
    title: w.title,
    description: w.description || "",
    dismiss_after_sec: msToSec(w.dismiss_after_ms),
  };
  editingSurveyWidgetIds.value[appId] = w.id;
}

function cancelSurveyEdit(appId: number) {
  editingSurveyWidgetIds.value[appId] = null;
}

function startVideoEdit(appId: number, w: VideoWidgetRow) {
  videoEditForms.value[w.id] = {
    link_url: w.link_url || "",
    leave_mode: w.leave_mode || "video_end",
    leave_timer_sec: msToSec(w.leave_timer_ms) || 30,
  };
  editingVideoWidgetIds.value[appId] = w.id;
}

function cancelVideoEdit(appId: number) {
  editingVideoWidgetIds.value[appId] = null;
}

async function updateTextWidget(a: AppRow, w: TextWidgetRow) {
  const f = textEditForms.value[w.id];
  if (!f?.body.trim()) return;
  textEditPending.value[w.id] = true;
  try {
    await api(`/api/applications/${a.id}/text-widgets/${w.id}`, {
      method: "PUT",
      body: JSON.stringify({ body: f.body.trim() }),
    });
    cancelTextEdit(a.id);
    await loadTextWidgets(a.id);
    await load();
  } catch {
    /* */
  } finally {
    textEditPending.value[w.id] = false;
  }
}

async function updateSurveyWidget(a: AppRow, w: SurveyWidgetRow) {
  const f = surveyEditForms.value[w.id];
  if (!f?.title.trim()) return;
  surveyEditPending.value[w.id] = true;
  try {
    await api(`/api/applications/${a.id}/survey-widgets/${w.id}`, {
      method: "PUT",
      body: JSON.stringify({
        title: f.title.trim(),
        description: f.description.trim() || undefined,
        dismiss_after_sec: f.dismiss_after_sec > 0 ? f.dismiss_after_sec : 0,
      }),
    });
    cancelSurveyEdit(a.id);
    await loadSurveyWidgets(a.id);
    await load();
  } catch {
    /* */
  } finally {
    surveyEditPending.value[w.id] = false;
  }
}

async function updateVideoWidget(a: AppRow, w: VideoWidgetRow) {
  const f = videoEditForms.value[w.id];
  if (!f) return;
  videoEditPending.value[w.id] = true;
  try {
    await api(`/api/applications/${a.id}/video-widgets/${w.id}`, {
      method: "PUT",
      body: JSON.stringify({
        link_url: f.link_url.trim(),
        leave_mode: f.leave_mode,
        leave_timer_sec: f.leave_mode === "timer" ? f.leave_timer_sec : 0,
      }),
    });
    cancelVideoEdit(a.id);
    await loadVideoWidgets(a.id);
  } catch {
    /* */
  } finally {
    videoEditPending.value[w.id] = false;
  }
}

async function saveTextWidget(a: AppRow) {
  ensureWidgetForms(a.id);
  const f = textForms.value[a.id];
  if (!f.name.trim() || !f.body.trim()) return;
  textPending.value[a.id] = true;
  try {
    await api(`/api/applications/${a.id}/text-widgets`, {
      method: "POST",
      body: JSON.stringify({ name: f.name.trim(), body: f.body.trim() }),
    });
    textForms.value[a.id] = defaultTextForm();
    await loadTextWidgets(a.id);
  } catch {
    /* */
  } finally {
    textPending.value[a.id] = false;
  }
}

async function saveSurveyWidget(a: AppRow) {
  ensureWidgetForms(a.id);
  const f = surveyForms.value[a.id];
  if (!f.name.trim() || !f.title.trim()) return;
  surveyPending.value[a.id] = true;
  try {
    await api(`/api/applications/${a.id}/survey-widgets`, {
      method: "POST",
      body: JSON.stringify({
        name: f.name.trim(),
        title: f.title.trim(),
        description: f.description.trim() || undefined,
        dismiss_after_sec: f.dismiss_after_sec > 0 ? f.dismiss_after_sec : 0,
      }),
    });
    surveyForms.value[a.id] = defaultSurveyForm();
    await loadSurveyWidgets(a.id);
  } catch {
    /* */
  } finally {
    surveyPending.value[a.id] = false;
  }
}

async function saveVideoWidget(a: AppRow) {
  ensureWidgetForms(a.id);
  const f = videoForms.value[a.id];
  const file = videoCreateFile.value[a.id];
  if (!f.name.trim() || !file) return;
  if (f.leave_mode === "timer" && f.leave_timer_sec < 1) return;
  if (file.size > 10 * 1024 * 1024) {
    alert("Файл больше 10 МБ");
    return;
  }
  videoPending.value[a.id] = true;
  try {
    const fd = new FormData();
    fd.append("file", file);
    const dur = videoCreateDurationMs.value[a.id];
    if (dur && dur > 0) fd.append("duration_ms", String(dur));
    const uploaded = await api<{ id: number }>(`/api/applications/${a.id}/media`, {
      method: "POST",
      body: fd,
    });
    await api(`/api/applications/${a.id}/video-widgets`, {
      method: "POST",
      body: JSON.stringify({
        name: f.name.trim(),
        media_id: uploaded.id,
        link_url: f.link_url.trim() || undefined,
        leave_mode: f.leave_mode,
        leave_timer_sec: f.leave_mode === "timer" ? f.leave_timer_sec : 0,
      }),
    });
    videoForms.value[a.id] = defaultVideoForm();
    videoCreateFile.value[a.id] = null;
    delete videoCreateDurationMs.value[a.id];
    videoFormResetKey.value[a.id] = (videoFormResetKey.value[a.id] ?? 0) + 1;
    await loadVideoWidgets(a.id);
  } catch {
    /* */
  } finally {
    videoPending.value[a.id] = false;
  }
}

async function deleteTextWidget(a: AppRow, w: TextWidgetRow) {
  if (!confirm(`Удалить текстовый виджет «${w.name}»?`)) return;
  try {
    await api(`/api/applications/${a.id}/text-widgets/${w.id}`, { method: "DELETE" });
    await load();
  } catch {
    /* */
  }
}

async function deleteSurveyWidget(a: AppRow, w: SurveyWidgetRow) {
  if (!confirm(`Удалить опрос «${w.name}»?`)) return;
  try {
    await api(`/api/applications/${a.id}/survey-widgets/${w.id}`, { method: "DELETE" });
    await load();
  } catch {
    /* */
  }
}

async function deleteVideoWidget(a: AppRow, w: VideoWidgetRow) {
  if (!confirm(`Удалить видео-виджет «${w.name}»?`)) return;
  try {
    await api(`/api/applications/${a.id}/video-widgets/${w.id}`, { method: "DELETE" });
    await load();
  } catch {
    /* */
  }
}

async function loadFailures(appId: number) {
  try {
    const res = await api<{ failures: FailureRow[] }>(`/api/applications/${appId}/event-failures?limit=50`, {
      method: "GET",
    });
    failureRows.value[appId] = res.failures;
  } catch {
    failureRows.value[appId] = [];
  }
}

async function load() {
  loadError.value = "";
  try {
    const res = await api<{ applications: AppRow[]; fairy_plan: string }>("/api/applications", { method: "GET" });
    paid.value = res.fairy_plan === "paid";
    apps.value = res.applications;
    for (const a of apps.value) {
      ensureEventForm(a.id);
      ensureWidgetForms(a.id);
      if (!a.fairies) a.fairies = [];
      for (const f of a.fairies) {
        ensureSelection(f.id, [...f.assigned_event_ids]);
      }
      if (a.status !== "approved") continue;
      try {
        const ev = await api<{ events: WidgetEventRow[] }>(`/api/applications/${a.id}/events`, { method: "GET" });
        a.events = ev.events;
      } catch {
        a.events = [];
      }
      await Promise.all([
        loadFailures(a.id),
        loadTextWidgets(a.id),
        loadSurveyWidgets(a.id),
        loadVideoWidgets(a.id),
      ]);
    }
  } catch {
    loadError.value = "Не удалось загрузить заявки";
  }
  try {
    const types = await api<{ action_types: ActionTypeRow[] }>("/api/action-types", { method: "GET" });
    if (types.action_types?.length) actionTypes.value = types.action_types;
  } catch {
    /* defaults */
  }
}

async function saveAssignments(_a: AppRow, f: FairyRow) {
  assignPending.value[f.id] = true;
  const ids = [...(eventSelection.value[f.id] ?? [])];
  try {
    await api(`/api/fairies/${f.id}/events`, {
      method: "PUT",
      body: JSON.stringify({ event_ids: ids }),
    });
    assignmentMessage.value[f.id] = "Сохранено";
    f.assigned_event_ids = [...ids].sort((x, y) => x - y);
  } catch {
    assignmentMessage.value[f.id] = "Не удалось сохранить. Попробуйте ещё раз.";
  } finally {
    assignPending.value[f.id] = false;
  }
}

async function finishCreation(id: number) {
  creating.value[id] = false;
  await load();
}

async function addEvent(a: AppRow) {
  ensureEventForm(a.id);
  const f = eventForms.value[a.id];
  if (!f.key.trim() || f.widget_id < 1) return;
  eventPending.value[a.id] = true;
  try {
    await api(`/api/applications/${a.id}/events`, {
      method: "POST",
      body: JSON.stringify({
        event_key: f.key.trim(),
        action_type: f.key.trim() === "_standard" ? "text" : f.action_type,
        widget_id: f.widget_id,
        position: { ...f.position },
      }),
    });
    clearEventForm(a.id);
    await load();
  } catch {
    /* handled by api */
  } finally {
    eventPending.value[a.id] = false;
  }
}

async function deleteEvent(a: AppRow, e: WidgetEventRow) {
  if (e.event_key === "_standard") return;
  const label = e.event_key === "_standard" ? "стандартное приветствие" : e.event_key;
  if (!confirm(`Удалить событие «${label}»?`)) return;
  eventDeletePending.value[e.id] = true;
  try {
    await api(`/api/applications/${a.id}/events/${e.id}`, { method: "DELETE" });
    if (editingEventId(a.id) === e.id) clearEventForm(a.id);
    await load();
  } catch {
    /* */
  } finally {
    eventDeletePending.value[e.id] = false;
  }
}

async function createApp() {
  createError.value = "";
  createPending.value = true;
  try {
    const created = await api<{ id: number }>("/api/applications", {
      method: "POST",
      body: JSON.stringify({ site_url: siteUrl.value }),
    });
    selected.value = created.id;
    adding.value = false;
    siteUrl.value = "";
    await load();
  } catch (e: unknown) {
    const err = e as { data?: { message?: string } };
    createError.value = err.data?.message ?? "Ошибка отправки";
  } finally {
    createPending.value = false;
  }
}

onMounted(async () => {
  await load();
  loaded.value = true;
});
</script>

<style scoped>
:global(body:has(.workspace)) { margin:0 }
.workspace {
  --ink:#f7f4ff; --sub:#bbb5d0; --line:#39334e; --lilac:#d3afff; --surface:#1d1930; --field:#141126;
  display:grid; grid-template-columns:252px minmax(0,1fr); min-height:100svh; color:var(--ink);
  background:radial-gradient(ellipse at 75% -160px,#38205d80,transparent 680px),#110e21;
  font:15px/1.5 "Segoe UI",system-ui,sans-serif; color-scheme:dark; overflow-wrap:anywhere;
}
.workspace :deep(*) { box-sizing:border-box }
.workspace :deep(:focus-visible) { outline:2px solid #d6bdff; outline-offset:3px }
button,input,textarea,select { color:inherit; font:inherit; min-width:0 }
button,summary,select,label:has(input[type=checkbox]) { cursor:pointer }
button { border:0; background:none; padding:0; transition:background .16s,border-color .16s }
button:disabled { opacity:.55; cursor:default }
svg { flex-shrink:0; width:21px; height:21px }
.rail {
  position:sticky; top:0; height:100svh; overflow-y:auto; display:flex; flex-direction:column; gap:32px;
  padding:28px 18px; border-right:1px solid #ffffff12; background:#161228;
}
.brand,.exit,nav button,.form-line,.switcher,.section-head,.panel-head,header,.status,.stat,.widget-card-actions,.evform-actions,.ev-card-actions {
  display:flex; align-items:center; gap:10px;
}
.brand { font-size:22px; color:white; text-decoration:none; letter-spacing:-.9px; font-weight:700; gap:7px; padding-left:5px }
.brand svg { width:37px; height:35px; color:#d5a5ff }
.eyebrow { font-size:12px; font-weight:600; color:var(--sub); letter-spacing:.06em; text-transform:uppercase }
.eyebrow span { color:#786992; margin-inline:6px }
.switcher { margin-top:9px; gap:6px }
.switcher select { font-size:14px; padding:9px; text-overflow:ellipsis }
.switcher .plus { font-size:22px; width:41px; height:41px; padding:0; flex-shrink:0; line-height:1 }
nav { display:grid; gap:6px }
nav button,.exit { padding:12px 14px; border-radius:11px; color:var(--sub); font-weight:500; gap:13px }
nav button:hover,.exit:hover { background:#ffffff0b; color:white }
nav [aria-current] { color:#ebd9ff; background:linear-gradient(105deg,#513477,#332450); box-shadow:inset 0 0 0 1px #be8dff38 }
.count { margin-left:auto; background:#ffffff0d; padding:1px 8px; border-radius:9px; font-size:12px }
.account { margin-top:auto; border-top:1px solid var(--line); padding-top:19px }
.plan { color:#d7bafa; font-size:14px; padding:6px 12px }
.plan::before { content:"✦"; margin-right:9px }
main { width:min(100%,1220px); padding:clamp(24px,3.8vw,60px); margin:0 auto; min-width:0 }
header,.section-head,.panel-head { justify-content:space-between; flex-wrap:wrap }
header { margin-bottom:30px }
h1,h2,h3,p,ul,pre { margin:0 }
h1 { font-size:clamp(28px,3vw,40px); line-height:1.15; letter-spacing:-.035em; margin:9px 0 }
h2,.panel-title { font-size:22px; letter-spacing:-.025em }
h3,.ev-form-hint { font-size:18px; font-weight:650 }
.site-url { color:var(--sub); font-size:15px }
.badge,.ev-type-badge { border-radius:24px; padding:5px 12px; background:#3a2d57; color:#dfc8ff; font-size:13px; font-weight:500 }
.badge::before { content:""; display:inline-block; width:7px; height:7px; background:currentColor; border-radius:50%; margin-right:8px; vertical-align:2px }
.badge[data-status=approved] { background:#173736; color:#81e7c7 }
.badge[data-status=pending],.cabinet-notice { color:#ffda99; background:#392c2b }
.badge[data-status=rejected],.err,.fail-reason { color:#ffaebe }
.card,.widget-card,.ev-card,.evform,.fail-list li {
  min-width:0; background:var(--surface); border:1px solid var(--line); border-radius:19px;
  padding:clamp(18px,2vw,28px);
}
.metrics { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; margin-bottom:30px }
.stat { gap:16px; color:var(--sub); padding:20px; font-size:14px }
.stat strong { display:block; font-size:28px; color:white; line-height:1.25; letter-spacing:-.04em; font-variant-numeric:tabular-nums }
.stat svg { background:#392956; color:#d5adff; padding:11px; width:46px; height:46px; border-radius:14px }
.stat:nth-child(2) svg { background:#1b3941; color:#74e0db }
.stat:nth-child(3) svg { background:#412644; color:#ffabdb }
.section-head,.panel-title,.panel-head { margin-bottom:14px }
.panel-head .panel-title,.assign .section-head { margin-bottom:0 }
.fairy-block { display:grid; grid-template-columns:minmax(240px,34%) minmax(0,1fr); gap:18px; margin:18px 0 }
.fairy-block:has(.studio:not(.compact)) { grid-template-columns:100% }
.assign { display:flex; flex-direction:column; gap:14px }
.assign .form-line { margin-top:auto }
.link { font-size:14px; color:var(--lilac) }
.link:hover { text-decoration:underline }
ul { padding:0; list-style:none }
.chk-list,.widget-list,.evlist,.fail-list { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; margin:16px 0 }
.chk-list { gap:8px; margin:3px 0 10px }
.chk-list label { display:flex; align-items:center; gap:12px; padding:13px; border-radius:13px; background:#16132a; border:1px solid var(--line) }
.chk-list label:has(:checked) { background:#2b2044; border-color:#79589c }
.event-copy { flex:1; min-width:0 }
.phrase-preview { color:var(--sub); display:block; font-size:14px; text-overflow:ellipsis; overflow:hidden; white-space:nowrap; margin-top:3px }
.embed { margin-top:18px; padding:18px 24px }
summary { font-weight:600; color:#e4d3ff }
.embed p { margin-top:12px }
code,pre { font:14px/1.6 Consolas,monospace; color:#d9bdff; user-select:all }
pre { margin:12px 0; background:var(--field); padding:14px; border-radius:12px; white-space:pre-wrap; overflow-wrap:anywhere }
.muted,.ev-pos,.fail-time,.fail-blocker,.fail-detail,.form-line span { color:var(--sub); font-size:14px }
.new-site,.waiting { display:flex; align-items:center; gap:28px; margin-bottom:24px }
.new-site > div:last-child { flex:1; min-width:0 }
.welcome,.waiting { padding:clamp(20px,4vw,60px); background:radial-gradient(ellipse at 12% 50%,#432864,transparent 58%),var(--surface) }
.welcome { margin:10vh auto 0 }
.welcome-art { width:28%; max-width:220px; aspect-ratio:1; background:var(--welcome-body) center/100% no-repeat,var(--welcome-wings) left center/600% 100% no-repeat }
.new-site p,.waiting p { margin:12px 0 20px; max-width:52ch }
.new-site label { display:block; margin-bottom:7px }
.form-line,.widget-card-actions,.ev-card-actions,.evform-actions,.pos-row,.pos-inline { flex-wrap:wrap }
.form-line input { flex:1 1 190px }
input:not([type=checkbox],[type=radio]),select,textarea { width:100%; background:var(--field); border:1px solid #49425f; border-radius:10px; padding:11px 13px; max-width:100% }
input::placeholder,textarea::placeholder { color:#a49bb9 }
input[type=checkbox],input[type=radio] { accent-color:var(--lilac); width:18px; height:18px; margin:0; flex-shrink:0 }
input[type=file]::file-selector-button { color:var(--ink); background:#3a3056; border:0; border-radius:7px; padding:7px 12px; margin-right:12px; cursor:pointer }
textarea { min-height:90px; resize:vertical }
.btn { border:1px solid #54466e; border-radius:11px; background:#2c2442; padding:10px 17px; font-weight:600; font-size:14px }
.btn:hover:not(:disabled) { background:#41345b; border-color:#a489cd }
.btn.primary { background:#d1acff; color:#241439; border-color:transparent }
.btn.primary:hover:not(:disabled) { background:#e2caff }
.btn.sm { padding:8px 14px }
.btn.danger { color:#ffa4b6; background:transparent; border-color:#653951 }
.btn.danger:hover:not(:disabled) { background:#49263f }
.ev-card { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap }
.ev-card-main { flex:1 1 230px; min-width:0 }
.ev-type-badge { display:inline-block; font-size:12px; padding:3px 9px; max-width:40% }
.ev-card code { margin-right:12px }
.ev-phrase,.widget-preview,.widget-link,.widget-card p { margin-top:9px; white-space:pre-line }
.editing { border-color:#b592f1 }
.widget-card strong { font-size:18px }
.widget-card-actions { margin-top:16px }
.widget-stats { background:#16122b; padding:10px 14px; border-radius:10px; color:#dcc4fc }
.evform,.widget-edit-form,.ev-field,.pos-label { display:flex; flex-direction:column; min-width:0; gap:14px }
.evform { margin-top:20px }
.evform > button,.widget-edit-form > button { align-self:flex-start }
.ev-field,.pos-label { gap:6px }
fieldset { min-width:0; margin:0; border:1px solid #49425f; border-radius:14px; padding:16px }
legend { padding:0 6px }
.pos-row,.pos-inline,.radio-row { display:flex; align-items:center; gap:10px }
.pos-label { flex:1 1 350px; align-items:stretch }
.pos-inline input[type=number] { width:88px }
.pos-inline select { width:auto }
.radio-row { margin:5px 0 }
.cabinet-notice { padding:12px 16px; margin-bottom:18px; border-radius:12px }
.fail-time { display:block; margin-bottom:6px }
.fail-fairy { font-weight:600 }
.fail-detail,.fail-blocker { margin-top:8px }
@media(max-width:1100px) {
  .workspace { grid-template-columns:214px minmax(0,1fr) }
  .rail { padding:22px 12px }
  .stat { align-items:start; flex-direction:column; gap:8px; padding:14px }
  .brand { font-size:20px }
  .metrics { gap:10px }
  .fairy-block { grid-template-columns: minmax(210px,32%) minmax(0,1fr) }
}
@media(max-width:900px) {
  .workspace { display:block }
  .rail { position:static; height:auto; overflow:visible; display:grid; grid-template-columns:1fr auto; gap:14px; padding:16px 5%; border:0; border-bottom:1px solid var(--line) }
  .sites,nav { grid-column:1/-1; min-width:0 }
  .sites label { display:none }
  .switcher { margin:0 }
  nav { grid-template-columns:repeat(3,minmax(0,1fr)) }
  nav button { justify-content:center; padding:10px 5px; font-size:14px; gap:6px }
  .account { grid-area:1/2; margin:0; border:0; padding:0; display:flex; align-items:center }
  .exit { padding:6px; gap:6px; font-size:14px }
  main { padding:24px 5% 48px }
}
@media(max-width:680px) {
  .fairy-block { grid-template-columns:minmax(0,1fr) }
  .count,.plan,nav svg,.stat svg { display:none }
  nav button { font-size:13px; padding:8px 1px }
  .metrics { gap:6px; margin-bottom:20px }
  .stat { font-size:12px; padding:11px 9px; border-radius:13px }
  .stat div { display:flex; flex-direction:column-reverse; gap:4px }
  .stat strong { font-size:20px }
  .chk-list label { display:grid; grid-template-columns:auto minmax(0,1fr); gap:5px 10px }
  .chk-list input { grid-row:span 2 }
  .chk-list .ev-type-badge { max-width:100%; justify-self:start }
  .new-site,.waiting { display:block; margin-top:0 }
  .welcome-art { width:120px; margin:0 auto 15px }
  .embed { padding:16px }
  .brand { font-size:18px; gap:4px; padding:0 }
  .brand svg { width:28px }
  .ev-type-badge { max-width:100% }
  header { gap:12px; margin-bottom:20px }
}
</style>
