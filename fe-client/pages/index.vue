<script setup lang="ts">
import { computed, ref, watch } from "vue";

definePageMeta({ layout: false });
const site = new URL("/", useRuntimeConfig().public.siteUrl).href;
const title = "Фея для сайта — виджет для опросов и акций | MyLittleFairy";
const description = "Добавьте фею на сайт бесплатно. Рассказывайте об акциях, проводите опросы и показывайте видео. В кабинете отслеживайте показы, ответы и переходы по ссылкам.";
const preview = site + "landing/social.jpg";
useSeoMeta({
  title, description,
  ogType: "website", ogLocale: "ru_RU", ogSiteName: "MyLittleFairy",
  ogTitle: title, ogDescription: description, ogUrl: site,
  ogImage: preview, ogImageWidth: 1200, ogImageHeight: 630,
  ogImageAlt: "Фея MyLittleFairy в изумрудном платье с фиолетовыми крыльями",
  twitterCard: "summary_large_image", twitterTitle: title,
  twitterDescription: description, twitterImage: preview,
});
useHead({
  htmlAttrs: { lang: "ru" },
  link: [{ rel: "canonical", href: site }],
  script: [{
    type: "application/ld+json",
    textContent: JSON.stringify({
      "@context": "https://schema.org", "@type": "WebSite",
      name: "MyLittleFairy", url: site, inLanguage: "ru", description,
    }),
  }],
});
const { $store: store } = useNuxtApp();
const route = useRoute();
const router = useRouter();
const mounted = ref(false);
const loggedIn = computed(() => mounted.value && Boolean(store.state.token));
const authMode = ref<"login" | "register" | null>(null);

function openRequestedDialog() {
  const { auth, ...query } = route.query;
  if (auth !== "login" && auth !== "register") return;
  if (!loggedIn.value) authMode.value = auth;
  void router.replace({ path: "/", query, hash: route.hash });
}
onMounted(() => {
  mounted.value = true;
  openRequestedDialog();
});
watch(() => route.query.auth, openRequestedDialog);
const faces = ["Слива","Изумруд","Киноварь","Индиго","Бирюза","Оникс","Рубин","Аметист","Малахит","Гранат","Сапфир"];
const wings = ["Сирень","Сумерки","Нефрит","Ваниль","Янтарь","Коралл","Фиалка","Роза","Солнце","Лагуна","Мята","Лаванда","Персик","Полночь","Жемчуг","Кристалл","Золото","Аврора","Патина","Лёд"];
const face = ref(9);
const wing = ref(16);
const stage = ref<HTMLElement>();
const model = ref<HTMLElement>();
const flight = ref<HTMLElement>();
const dust = ref<HTMLElement>();
useLandingFlight(stage, flight, dust);

function moveAway(event: PointerEvent) {
  if (event.pointerType !== "mouse" || !stage.value || !model.value) return;
  // Measure the fixed stage, so the fairy's motion cannot feed back into its target.
  const rect = stage.value.getBoundingClientRect();
  const dx = rect.left + rect.width / 2 - event.clientX;
  const dy = rect.top + rect.height * .43 - event.clientY;
  const distance = Math.hypot(dx, dy);
  const reach = Math.min(1, rect.width / (distance + 1));
  const strength = Math.min(36, rect.width * .057) * reach / (distance + 65);
  model.value.style.transform = "translate3d(" + dx * strength + "px," + dy * strength * .76 + "px,0)";
}
function resetPosition() {
  model.value?.style.removeProperty("transform");
}

const rows = computed(() => [
  { type: "body", title: "Внешность", names: faces, selected: face.value },
  { type: "wings", title: "Крылья", names: wings, selected: wing.value },
]);
function layerKey(type: string, id: number) {
  const count = type === "body" ? 7 : 14;
  const key = id > count ? "perfect-" + (id-count) : "normal-" + id;
  return type + "-" + key;
}
function asset(type: string, id: number, thumb = false) {
  return "/landing/" + layerKey(type, id) + (thumb ? "-thumb" : "") + ".webp";
}

const widgetBase = useRuntimeConfig().public.apiBase.replace(/\/$/, "") + "/widget/fairies/";
const sprite = ref("");
if (import.meta.client) {
  // Keep the illustration until both client layers are decoded, even on a fast scroll.
  watch([face, wing], async ([bodyId, wingId], _, onCleanup) => {
    let active = true;
    onCleanup(() => { active = false; });
    sprite.value = "";
    const urls = [layerKey("body", bodyId), layerKey("wings", wingId)]
      .map(key => widgetBase + key + ".webp");
    try {
      await Promise.all(urls.map(url => {
        const image = new Image();
        image.src = url;
        return image.decode();
      }));
      if (active) sprite.value = urls.map(url => `url("${url}")`).join(", ");
    } catch {
      // The detailed illustration also works when the widget host is unavailable.
    }
  }, { immediate: true });
}
function choose(type: string, id: number) {
  if (type === "body") {
    face.value = id;
    if (id <= 7 && wing.value > 14) wing.value = 1;
  } else wing.value = id;
}
</script>

<template>
  <div id="top" class="night">
    <div ref="dust" class="dust" aria-hidden="true"></div>
    <header>
      <NuxtLink class="brand" to="/">
        <svg width="44" height="40" viewBox="0 0 44 40" fill="currentColor" aria-hidden="true">
          <path id="half" d="M21 21C18 8 4 2 2 6S4 22 17 22C4 21 5 35 13 34Q21 34 21 21Z"/>
          <use href="#half" transform="translate(44) scale(-1 1)"/>
        </svg>MyLittleFairy
      </NuxtLink>
      <nav aria-label="Разделы страницы">
        <a href="#attention">Возможности</a>
        <a href="#stats">Аналитика</a>
        <a href="#setup">Подключение</a>
        <a href="#plans">Тарифы</a>
        <a href="#faq">Вопросы</a>
      </nav>
      <NuxtLink v-if="loggedIn" class="login" to="/cabinet">Кабинет</NuxtLink>
      <button v-else type="button" class="login" aria-haspopup="dialog" @click="authMode = 'login'">Войти</button>
    </header>
    <LandingDetails :logged-in="loggedIn" @register="authMode = 'register'">
    <div class="hero" @pointermove="moveAway" @pointerleave="resetPosition" @pointercancel="resetPosition">
      <div class="copy">
        <h1>Добавьте <em>магии</em><br />своему бизнесу</h1>
        <p>Проводите опросы на сайте, рассказывайте об акциях и показывайте видео. Узнавайте, что действительно интересует ваших посетителей.</p>
        <div class="actions">
        <NuxtLink v-if="loggedIn" class="start" to="/cabinet">В личный кабинет <span aria-hidden="true">→</span></NuxtLink>
        <button v-else type="button" class="start" aria-haspopup="dialog" @click="authMode = 'register'">Начать бесплатно <span aria-hidden="true">→</span></button>
        <a href="#attention" class="try">Узнать больше ↓</a>
        </div>
      </div>
      <div ref="stage" class="stage">
        <div class="orbit"></div>
        <div ref="flight" class="flight">
          <div ref="model" class="model" :class="{ ready: sprite }" role="img" :aria-label="'Фея ' + faces[face-1] + ', крылья ' + wings[wing-1]">
            <div class="portrait">
              <img class="wings" :src="asset('wings', wing)" alt="" fetchpriority="high" />
              <img :src="asset('body', face)" alt="" fetchpriority="high" />
            </div>
            <div class="sprite" :style="{ backgroundImage: sprite }"></div>
          </div>
        </div>
      </div>
      <section aria-labelledby="picker-heading">
        <h2 id="picker-heading" class="visually-hidden">Примерка образов</h2>
        <div v-for="row in rows" :key="row.type" class="picker" role="group" :aria-label="row.title">
          <div class="label">{{ row.title }} <small>{{ row.names[row.selected-1] }}</small></div>
          <div class="choices">
            <button v-for="(name, i) of row.names" :key="name" type="button"
              :aria-pressed="row.selected === i+1" :title="name + (i >= (row.type === 'body' ? 7 : 14) ? ' · Perfect' : ' · Normal')"
              :class="{ premium: i >= (row.type === 'body' ? 7 : 14) }"
              :disabled="row.type === 'wings' && i >= 14 && face <= 7"
              @click="choose(row.type,i+1)">
              <img :src="asset(row.type,i+1,true)" alt="" />
            </button>
          </div>
        </div>
        <small aria-live="polite">{{ face > 7 ? "Примерка Perfect · бесплатно доступны образы Normal" : "Normal · бесплатно. Для крыльев Perfect выберите образ Perfect." }}</small>
      </section>
    </div>
    </LandingDetails>
    <AuthDialog v-if="authMode" :initial-mode="authMode" @close="authMode = null" />
  </div>
</template>

<style scoped>
:global(body:has(.night)) { margin:0 }
.visually-hidden { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap; margin:0 }
@media (prefers-reduced-motion:no-preference) {
  :global(html:has(.night)) { scroll-behavior:smooth }
}
.night {
  color:#fff; font-family:Inter,"Segoe UI",sans-serif; min-height:100svh; overflow:hidden;
  background:radial-gradient(ellipse at 74% min(42vw,580px),#412179 0%,transparent 42%),
    radial-gradient(ellipse at 10% 720px,#291451,transparent 55%),#100b26;
}
header,.hero { width:min(91%,1480px); margin:auto }
header,.brand,.start { display:flex; align-items:center }
header { justify-content:space-between; padding:24px 0 }
a { color:inherit; text-decoration:none }
.brand { font-size:clamp(20px,2.1vw,32px); font-weight:750; letter-spacing:-.04em; gap:9px }
.brand svg { color:#d5a5ff }
.login { padding:9px 23px; border:1px solid #e6d5ff; border-radius:30px }
.hero { display:grid; grid-template-columns:minmax(0,45fr) minmax(0,55fr); column-gap:3%; align-content:center; padding:24px 0 56px }
nav,.actions { display:flex; align-items:center; gap:clamp(16px,2.4vw,36px); flex-wrap:wrap }
nav a,.try { color:#eee2ff; font-weight:500 }
nav a:hover,.try:hover { color:#d19aff }
.try { white-space:nowrap }
.model { transition:transform .65s cubic-bezier(.18,.7,.23,1) }
.copy,section { min-width:0; position:relative; z-index:1 }
.copy { align-self:end }
h1 { font-size:clamp(36px,5.25vw,86px); line-height:1.04; letter-spacing:-.055em; margin:0 }
em { color:#d49dff; font-style:normal }
p { max-width:27em; font-size:clamp(17px,1.52vw,25px); line-height:1.38; color:#ebe5fa; margin:1.15em 0 1.5em }
.start { background:linear-gradient(115deg,#dfb3ff,#bb8aff); padding:.75em 1.5em; border-radius:40px; width:fit-content; color:#1e0e36; font-size:clamp(17px,1.5vw,25px); font-weight:700; gap:14px }
.start:hover,.login:hover { box-shadow:0 0 24px #c087ff65 }
.dust { position:fixed; inset:0; pointer-events:none; z-index:1; overflow:hidden; contain:strict }
.dust :deep(i) {
  position:absolute; border-radius:50%; background:currentColor;
  box-shadow:0 0 5px currentColor,0 0 10px currentColor;
}
.dust :deep(.spark) {
  border-radius:0; clip-path:polygon(50% 0,61% 38%,100% 50%,61% 62%,50% 100%,39% 62%,0 50%,39% 38%);
}
.flight { position:absolute; inset:0; pointer-events:none; transform-origin:center; user-select:none }
.flight.flying .model { transform:none !important; animation:hovering 2.8s ease-in-out infinite alternate }
.flight.flying .wings { animation:beat .52s ease-in-out infinite alternate }
.portrait,.sprite { position:absolute; inset:0; transition:opacity .24s ease-in-out }
.sprite { opacity:0; background-size:100% 100%,600% 100%; background-repeat:no-repeat }
.flight.flying .ready .portrait { opacity:0 }
.flight.flying .ready .sprite { opacity:1; animation:widget-flap 550ms steps(1,end) infinite }
/* Same 10 positions at 55 ms per frame as backend/resources/widget-runtime.js. */
@keyframes widget-flap {
  0%,100% { background-position:0 0,0 0 }
  10%,90% { background-position:0 0,20% 0 }
  20%,80% { background-position:0 0,40% 0 }
  30%,70% { background-position:0 0,60% 0 }
  40%,60% { background-position:0 0,80% 0 }
  50% { background-position:0 0,100% 0 }
}
@keyframes hovering { to { translate:0 -4% } }
@keyframes beat { to { transform:scaleX(.62) } }
.stage { z-index:2; grid-area:1/2/3/3; align-self:center; position:relative; isolation:isolate; width:100%; aspect-ratio:1 }
.model,.model img,.stage::before { position:absolute; inset:0; width:100%; height:100%; pointer-events:none }
.stage::before { content:""; background:radial-gradient(circle,#fff 0 .7px,transparent 1.3px) 5px 25px/81px 113px,radial-gradient(circle,#c6faff 0 1px,transparent 1.6px) 0 0/157px 137px; opacity:.55; mask-image:radial-gradient(ellipse,black 35%,transparent 75%) }
.orbit,.orbit::after { position:absolute; inset:26% -7%; border-radius:50%; transform:rotate(24deg); border-bottom:1px solid #a34ce0; border-top:1px solid #8ce2ff; filter:drop-shadow(0 0 5px #b975ff); opacity:.65 }
.orbit::after { content:""; inset:-10% 0; transform:rotate(-51deg) }
.wings { transform-origin:50% 37.5%; animation:breathe 3s ease-in-out infinite alternate }
@keyframes breathe { to { transform:scaleX(.88) } }
button { cursor:pointer; color:inherit; font:inherit; background:none; border:none; padding:0 }
section { margin-top:clamp(22px,2.6vw,42px) }
.picker { display:grid; grid-template-columns:23% 1fr; align-items:center; gap:8px; margin-bottom:13px }
.label { font-size:clamp(14px,1.15vw,19px); font-weight:600 }
small { color:#d0bfed; font-size:13px; font-weight:400; display:block; margin-top:4px }
.choices { display:grid; grid-template-columns:repeat(11,1fr); gap:5px }
.choices button { min-width:0; aspect-ratio:1; border-radius:24%; background:#ffffff0f; border:1px solid #ffffff29 }
.choices button.premium { background:#b98cff1a; border-color:#c49cff85 }
.choices img { display:block; width:100%; height:100%; border-radius:inherit }
.choices button:hover:not(:disabled),.choices button[aria-pressed=true] { border-color:#efbbff; box-shadow:0 0 0 1px #e3a9ff,0 0 12px #db96ff80 }
button:disabled { opacity:.28; cursor:default }
@media (max-width:1100px) {
  .picker { display:block }
  .label { display:flex; gap:8px; align-items:baseline; margin-bottom:6px }
  nav { gap:16px; font-size:14px }
}
@media (max-width:800px) {
  header { padding:12px 0 }
  .brand { gap:3px }
  .brand svg { width:32px }
  .login { padding:7px 14px; font-size:14px }
  nav { display:none }
  .actions { justify-content:center }
  .hero { display:flex; flex-direction:column; max-width:540px; padding-top:20px }
  .copy { align-self:center; text-align:center }
  h1 { font-size:clamp(32px,10vw,55px) }
  p { font-size:16px; margin:16px auto }
  .start { margin:0 }
  .stage { width:100%; max-width:430px; margin:16px 0 28px }
  section { margin:0 }
  .choices { grid-template-columns:repeat(7,1fr); gap:7px }
}
@media (prefers-reduced-motion:reduce) { .wings { animation:none } .model { transform:none !important } .portrait,.sprite { transition:none } }
</style>
