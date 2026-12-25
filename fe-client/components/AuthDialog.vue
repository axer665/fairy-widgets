<script setup lang="ts">
const props = defineProps<{ initialMode: "login" | "register" }>();
defineEmits<{ close: [] }>();
const { $store: store } = useNuxtApp();
const { api } = useApi();
const router = useRouter();
const dialog = ref<HTMLDialogElement>();
const username = ref<HTMLInputElement>();
const registering = ref(props.initialMode === "register");
const login = ref("");
const email = ref("");
const password = ref("");
const visible = ref(false);
const pending = ref(false);
const error = ref("");
const moderator = ref(false);
const request = new AbortController();

onMounted(() => dialog.value?.showModal());
onBeforeUnmount(() => request.abort());

function switchMode() {
  registering.value = !registering.value;
  error.value = password.value = "";
  moderator.value = visible.value = false;
  username.value?.focus();
}

async function submit() {
  if (pending.value) return;
  error.value = "";
  moderator.value = false;
  if (!login.value.trim()) {
    error.value = "Введите логин";
    username.value?.focus();
    return;
  }
  pending.value = true;
  try {
    const res = await api<{ token: string; user: { role: string } }>(
      registering.value ? "/api/register" : "/api/login",
      {
        method: "POST",
        signal: request.signal,
        body: JSON.stringify({
          login: login.value.trim(),
          email: registering.value ? email.value.trim() : undefined,
          password: password.value,
        }),
      },
    );
    if (!dialog.value?.open) return;
    if (res.user.role !== "client") {
      moderator.value = true;
      return;
    }
    store.commit("setAuth", res);
    await router.push("/cabinet");
  } catch (e) {
    const { status, data } = e as { status?: number; data?: { message?: string } };
    if (status === 401) error.value = "Неверный логин или пароль";
    else if (status === 409) error.value = "Логин или электронная почта уже заняты";
    else if (status === 422) error.value = data?.message || "Проверьте введённые данные";
    else error.value = "Не удалось выполнить запрос. Попробуйте ещё раз.";
  } finally {
    pending.value = false;
  }
}
</script>

<template>
  <dialog ref="dialog" class="auth" aria-labelledby="auth-title" @close="$emit('close')" @click.self="dialog?.close()">
    <div class="panel">
      <button class="close" type="button" aria-label="Закрыть" @click="dialog?.close()">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
      </button>
      <img class="wings" src="/landing/wings-perfect-2.webp" alt="">
      <h2 id="auth-title">{{ registering ? "Регистрация" : "Вход в кабинет" }}</h2>
      <form method="post" @submit.prevent="submit">
        <label>Логин
          <input ref="username" v-model="login" name="login" required autofocus maxlength="64" autocomplete="username" autocapitalize="none" spellcheck="false">
        </label>
        <label v-if="registering">Электронная почта
          <input v-model="email" name="email" type="email" required maxlength="255" autocomplete="email">
        </label>
        <div>
          <label for="auth-password">Пароль <small v-if="registering" id="password-hint">Минимум 6 символов</small></label>
          <div class="password">
            <input id="auth-password" :key="String(registering)" v-model="password" name="password" :type="visible ? 'text' : 'password'"
              required :minlength="registering ? 6 : undefined" :aria-describedby="registering ? 'password-hint' : undefined"
              :autocomplete="registering ? 'new-password' : 'current-password'">
            <button type="button" :aria-label="visible ? 'Скрыть пароль' : 'Показать пароль'" @click="visible = !visible">
              <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/><path v-if="visible" d="M3 3l18 18"/>
              </svg>
            </button>
          </div>
        </div>
        <p v-if="moderator" role="alert">Для этого аккаунта используйте <a href="/moderator/">кабинет модератора</a>.</p>
        <p v-else-if="error" role="alert">{{ error }}</p>
        <button class="submit" :disabled="pending" type="submit">
          {{ pending ? "Подождите…" : registering ? "Создать аккаунт" : "Войти" }}
        </button>
      </form>
      <p class="switch">{{ registering ? "Уже есть аккаунт?" : "Нет аккаунта?" }}
        <button type="button" :disabled="pending" @click="switchMode">{{ registering ? "Войти" : "Зарегистрироваться" }}</button>
      </p>
    </div>
  </dialog>
</template>

<style scoped>
:global(html:has(.auth[open])) { overflow:hidden }
.auth {
  width:min(440px,calc(100% - 28px)); max-width:none; max-height:calc(100dvh - 28px);
  padding:0; border:1px solid #bc96f15c; border-radius:26px; background:#1b1431;
  color:#fff; color-scheme:dark; box-shadow:0 30px 90px #07021899; overscroll-behavior:contain;
}
.auth::backdrop { background:#080419ad; backdrop-filter:blur(8px) }
.panel { padding:24px clamp(20px,5vw,36px) 30px; background:radial-gradient(ellipse 75% 205px at 50% 0,#57367f,transparent) }
.wings { display:block; margin:-9px auto -17px; width:96px; filter:drop-shadow(0 0 14px #f0abff73) }
h2 { text-align:center; font-size:clamp(25px,5vw,31px); letter-spacing:-.04em; margin:0 0 24px }
form { display:grid; gap:17px }
label { display:block; font-size:15px; font-weight:550 }
small { float:right; color:#c8b9df; font-weight:400 }
input,button { font:inherit; color:inherit }
input {
  display:block; width:100%; box-sizing:border-box; font-size:16px; font-weight:400;
  margin-top:7px; background:#100c20; border:1px solid #55436f; padding:12px 14px; border-radius:12px;
}
input:focus { outline:2px solid #cc9aff; outline-offset:1px }
button { border:0; background:none; padding:0; cursor:pointer }
button:disabled { opacity:.65; cursor:wait }
.close,.password button { position:absolute; display:grid; place-items:center; width:42px; height:42px; color:#dbc8ef; border-radius:50% }
.close { top:10px; right:10px }
.password { position:relative }
.password input { padding-right:48px }
.password button { top:50%; transform:translateY(-50%); right:2px }
.close:hover,.password button:hover { background:#ffffff12 }
.submit { margin-top:5px; background:linear-gradient(115deg,#dfb3ff,#bb8aff); color:#211034; border-radius:24px; padding:14px; font-weight:700 }
.submit:hover { filter:brightness(1.08) }
p { margin:0; font-size:15px; line-height:1.5 }
p[role=alert] { color:#ffb5cc }
.switch { text-align:center; margin-top:20px; color:#d5c9e6 }
.switch button,a { color:#dfbaff; font-weight:650 }
.switch button:hover { text-decoration:underline }
@media(max-height:560px) { .wings { display:none } h2 { font-size:23px; margin-bottom:15px } }
@media(prefers-reduced-motion:no-preference) {
  .auth[open] { animation:appear .2s ease-out }
  @keyframes appear { from { opacity:0; transform:translateY(8px) } }
}
</style>
