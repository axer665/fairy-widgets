<script setup lang="ts">
import { computed, ref } from "vue";

definePageMeta({ layout: false });
useHead({ title: "MyLittleFairy — интерактивные феи для сайта" });
const { $store: store } = useNuxtApp();
const loggedIn = computed(() => Boolean(store.state.token));
const faces = ["Слива","Изумруд","Киноварь","Индиго","Бирюза","Оникс","Рубин","Аметист","Малахит","Гранат","Сапфир"];
const wings = ["Сирень","Сумерки","Нефрит","Ваниль","Янтарь","Коралл","Фиалка","Роза","Солнце","Лагуна","Мята","Лаванда","Персик","Полночь","Жемчуг","Кристалл","Золото","Аврора","Патина","Лёд"];
const face = ref(9);
const wing = ref(16);
const rating = ref(0);
const rows = computed(() => [
  { type: "body", title: "Внешность", names: faces, selected: face.value },
  { type: "wings", title: "Крылья", names: wings, selected: wing.value },
]);
function asset(type: string, id: number, thumb = false) {
  const count = type === "body" ? 7 : 14;
  const key = id > count ? "perfect-" + (id-count) : "normal-" + id;
  return "/landing/" + type + "-" + key + (thumb ? "-thumb" : "") + ".webp";
}
function choose(type: string, id: number) {
  if (type === "body") {
    face.value = id;
    if (id <= 7 && wing.value > 14) wing.value = 1;
  } else wing.value = id;
}
</script>

<template>
  <div class="night">
    <header>
      <NuxtLink class="brand" to="/">
        <svg width="44" height="40" viewBox="0 0 44 40" fill="currentColor" aria-hidden="true">
          <path id="half" d="M21 21C18 8 4 2 2 6S4 22 17 22C4 21 5 35 13 34Q21 34 21 21Z"/>
          <use href="#half" transform="translate(44) scale(-1 1)"/>
        </svg>MyLittleFairy
      </NuxtLink>
      <ClientOnly>
        <NuxtLink class="login" :to="loggedIn ? '/cabinet' : '/login'">{{ loggedIn ? 'Мои заявки' : 'Войти' }}</NuxtLink>
      </ClientOnly>
    </header>
    <main>
      <div class="copy">
        <h1>Добавьте <em>магии</em><br />своему бизнесу</h1>
        <p>Проводите опросы, рассказывайте об акциях, показывайте фото и видео. Узнавайте, что действительно интересует ваших посетителей.</p>
        <ClientOnly>
          <NuxtLink class="start" :to="loggedIn ? '/cabinet' : '/register'">
            {{ loggedIn ? "В личный кабинет" : "Начать бесплатно" }} <span aria-hidden="true">→</span>
          </NuxtLink>
          <template #fallback><NuxtLink class="start" to="/register">Начать бесплатно →</NuxtLink></template>
        </ClientOnly>
      </div>
      <div class="stage">
        <div class="orbit"></div>
        <div class="model" role="img" :aria-label="faces[face-1] + ', крылья ' + wings[wing-1]">
          <img class="wings" :src="asset('wings', wing)" alt="" fetchpriority="high" />
          <img :src="asset('body', face)" alt="" fetchpriority="high" />
        </div>
        <div class="survey" aria-label="Пример опроса">
          <span aria-live="polite">{{ rating ? "Спасибо за оценку!" : "Как вам наш сервис?" }}</span>
          <div>
            <button v-for="i in 5" :key="i" :aria-label="'Оценка ' + i + ' из 5'" :aria-pressed="rating === i"
              :class="{ dim: rating && rating < i }" @click="rating = i">★</button>
          </div>
        </div>
      </div>
      <section aria-label="Примерка образов">
        <div v-for="row in rows" :key="row.type" class="picker" role="group" :aria-label="row.title">
          <div class="label">{{ row.title }} <small>{{ row.names[row.selected-1] }}</small></div>
          <div class="choices">
            <button v-for="(name, i) of row.names" :key="name" :aria-label="name"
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
    </main>
  </div>
</template>

<style scoped>
:global(body:has(.night)) { margin:0 }
.night {
  color:#fff; font-family:Inter,"Segoe UI",sans-serif; min-height:100svh; overflow:hidden;
  background:radial-gradient(ellipse at 74% 43%,#412179 0%,transparent 42%),
    radial-gradient(ellipse at 10% 110%,#291451,transparent 55%),#100b26;
}
header,main { width:min(91%,1480px); margin:auto }
header,.brand,.start { display:flex; align-items:center }
header { justify-content:space-between; padding:24px 0 }
a { color:inherit; text-decoration:none }
.brand { font-size:clamp(20px,2.1vw,32px); font-weight:750; letter-spacing:-.04em; gap:9px }
.brand svg { color:#d5a5ff }
.login { padding:9px 23px; border:1px solid #e6d5ff; border-radius:30px }
main { display:grid; grid-template-columns:46% 54%; align-content:center; min-height:calc(100svh - 110px); padding-bottom:22px }
.copy,section { position:relative; z-index:1 }
.copy { align-self:end }
h1 { font-size:clamp(36px,5.25vw,86px); line-height:1.04; letter-spacing:-.055em; margin:0 }
em { color:#d49dff; font-style:normal }
p { max-width:27em; font-size:clamp(17px,1.52vw,25px); line-height:1.38; color:#ebe5fa; margin:1.15em 0 1.5em }
.start { background:linear-gradient(115deg,#dfb3ff,#bb8aff); padding:.75em 1.5em; border-radius:40px; width:fit-content; color:#1e0e36; font-size:clamp(17px,1.5vw,25px); font-weight:700; gap:14px }
.start:hover,.login:hover { box-shadow:0 0 24px #c087ff65 }
.stage { grid-area:1/2/3/3; align-self:center; position:relative; isolation:isolate; aspect-ratio:1 }
.model,.model img,.stage::before { position:absolute; inset:0; width:100%; height:100%; pointer-events:none }
.stage::before { content:""; background:radial-gradient(circle,#fff 0 .7px,transparent 1.3px) 5px 25px/81px 113px,radial-gradient(circle,#c6faff 0 1px,transparent 1.6px) 0 0/157px 137px; opacity:.55; mask-image:radial-gradient(ellipse,black 35%,transparent 75%) }
.orbit,.orbit::after { position:absolute; inset:26% -7%; border-radius:50%; transform:rotate(24deg); border-bottom:1px solid #a34ce0; border-top:1px solid #8ce2ff; filter:drop-shadow(0 0 5px #b975ff); opacity:.65 }
.orbit::after { content:""; inset:-10% 0; transform:rotate(-51deg) }
.wings { transform-origin:50% 37.5%; animation:breathe 3s ease-in-out infinite alternate }
@keyframes breathe { to { transform:scaleX(.88) } }
.survey { position:absolute; left:-6%; top:34%; padding:.8em 1em; background:linear-gradient(135deg,#261644ea,#553177e8); border:1px solid #ddbfff; border-radius:18px; text-align:center; font-size:clamp(14px,1.23vw,21px); box-shadow:inset 0 0 14px #b88dff59,0 6px 24px #25104280 }
button { cursor:pointer; color:inherit; font:inherit; background:none; border:none; padding:0 }
.survey button { font-size:1.55em; padding:0 .08em; color:#ffce60 }
.survey .dim { color:#ffffff56 }
.survey button:hover { transform:scale(1.15) }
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
  .survey { left:0; top:67% }
}
@media (max-width:800px) {
  header { padding:12px 0 }
  .brand { gap:3px }
  .brand svg { width:32px }
  .login { padding:7px 14px; font-size:14px }
  main { display:flex; flex-direction:column; max-width:540px; padding-top:20px }
  .copy { align-self:center; text-align:center }
  h1 { font-size:clamp(32px,10vw,55px) }
  p { font-size:16px; margin:16px auto }
  .start { margin:auto }
  .stage { width:100%; max-width:430px; margin:15px 0 }
  .survey { font-size:12px; left:0; top:70%; padding:8px }
  section { margin:0 }
  .choices { grid-template-columns:repeat(7,1fr); gap:7px }
}
@media (prefers-reduced-motion:reduce) { .wings { animation:none } }
</style>
