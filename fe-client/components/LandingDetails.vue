<script setup lang="ts">
import { computed, ref } from "vue";

const { $store: store } = useNuxtApp();
const loggedIn = computed(() => Boolean(store.state.token));
const examples = [
  { title: "Акция", text: "Предложите скидку в тот момент, когда посетитель выбирает товар." },
  { title: "Видео", text: "Покажите товар крупным планом. Посетитель сам запускает ролик и может остановить его в любой момент." },
  { title: "Опрос", text: "Узнайте, как посетители оценивают новинку. Им достаточно выбрать одну из пяти звёзд." },
];
const active = ref(0);
const answered = ref(false);
const promo = ref(false);
function select(i: number) {
  active.value = i;
  promo.value = answered.value = false;
}

const series = [
  { label: "Показы", data: [96,142,123,176,203,281,219] },
  { label: "Досмотры", data: [35,59,48,80,104,121,108] },
  { label: "Клики", data: [5,9,7,13,16,21,15] },
];
const metric = ref(0);
const days = ["Пн","Вт","Ср","Чт","Пт","Сб","Вс"];
const steps = [
  ["Добавьте сайт", "Зарегистрируйтесь, укажите адрес сайта и отправьте заявку на модерацию.", "Сначала укажите адрес вашего сайта."],
  ["Настройте фею", "После одобрения выберите образ и крылья. Создайте приветствие, опрос или видео и назначьте событие.", "Выберите мне крылья и первое задание!"],
  ["Вставьте код", "Скопируйте скрипт из кабинета на сайт. Откройте страницу и проверьте, как фея встречает гостей.", "Вставьте скрипт, и я прилечу!"],
];
const questions = [
  ["Что доступно бесплатно?", "На бесплатном тарифе можно создать одну фею на аккаунт. Выбирайте из семи образов и четырнадцати пар крыльев Normal."],
  ["Можно ли использовать несколько фей?", "Да, на платном тарифе. Разным феям можно назначить разные события. Там же доступны четыре образа Perfect и шесть дополнительных пар крыльев для них."],
  ["Когда появится фея?", "Для автоматического приветствия назначьте фее событие _standard. Другие события можно вызвать из кода сайта, например после добавления товара в корзину."],
  ["Нужно ли менять код после смены образа?", "Нет. Сохраните изменения в кабинете. При следующем показе виджет получит обновлённый образ."],
];
</script>

<template>
  <div class="details">
    <section id="demo" class="split">
      <div class="stop intro-stop" data-flight><span>Посмотрим, как я работаю в магазине цветов?</span></div>
      <div>
        <div class="eyebrow">Интерактивный пример</div>
        <h2>Что умеет <em>ваша фея?</em></h2>
        <p>Попробуйте три сценария в цветочном магазине. Фея сохранит образ, который вы выбрали выше.</p>
        <div class="switch" role="group" aria-label="Сценарий">
          <button v-for="(item,i) in examples" :key="item.title" :aria-pressed="active === i" @click="select(i)">{{ item.title }}</button>
        </div>
        <p class="hint">{{ examples[active].text }}</p>
      </div>
      <div class="shop">
        <div class="browser"><i></i><i></i><i></i><span>Цветочная мастерская</span></div>
        <div class="shopfront">
          <div class="offer">
            <template v-if="active === 0">
              <strong>{{ promo ? "Ваш промокод" : "−20% на пионы" }}</strong>
              <b v-if="promo" role="status">PION20</b>
              <button class="pill" @click="promo = !promo">{{ promo ? "Вернуться" : "Получить промокод" }}</button>
            </template>
            <template v-else-if="active === 1">
              <strong>Букет недели</strong>
              <video controls playsinline muted preload="metadata" poster="/landing/bouquet.webp" src="/landing/bouquet.mp4" aria-label="Букет из розовых и белых пионов"></video>
            </template>
            <LandingSurvey v-else-if="!answered" question="Как вам букет?" @done="answered = true" />
            <button v-else class="pill" @click="answered = false">Повторить опрос</button>
          </div>
          <div class="stop shop-stop" :class="{ silent: active !== 0 || promo }" data-flight><span>Покажу скидку и подарю промокод!</span></div>
        </div>
        <div class="caption">Демо · ответы и переходы не сохраняются</div>
      </div>
    </section>

    <section id="stats" class="split">
      <div class="stop stats-stop" data-flight><span>Выберите «Досмотры» и сравните дни.</span></div>
      <div>
        <div class="eyebrow">Аналитика в кабинете</div>
        <h2>Как гости <em>реагируют?</em></h2>
        <p>Сравните показы ролика с досмотрами и переходами по ссылке. Для опросов в кабинете доступны средняя оценка, число ответов и отмен.</p>
        <p class="hint">Выберите показатель на графике, чтобы увидеть его по дням.</p>
      </div>
      <div class="report">
        <div class="report-title">Видео «Букет недели» <span>Пример за 7 дней</span></div>
        <div class="metrics" role="group" aria-label="Показатель графика">
          <button v-for="(item,i) in series" :key="item.label" :aria-pressed="metric === i" @click="metric = i">
            {{ item.label }} <strong>{{ item.data.reduce((sum,n) => sum+n, 0).toLocaleString('ru-RU') }}</strong>
          </button>
        </div>
        <div class="bars" aria-live="polite">
          <div v-for="(n,i) in series[metric].data" :key="i">
            {{ n }}
            <i :style="{height: (n / Math.max(...series[metric].data) * 70) + '%'}"></i>
            {{ days[i] }}
          </div>
        </div>
        <div class="caption">Демонстрационные данные</div>
      </div>
    </section>

    <section id="setup">
      <div class="stop setup-stop" data-flight><span>До нашей первой встречи на сайте всего три шага!</span></div>
      <div class="eyebrow">Подключение</div>
      <h2>Три шага до <em>первого показа</em></h2>
      <ol>
        <li v-for="([title,text,tip],i) in steps" :key="title">
          <div class="stop step-stop" data-flight><span>{{ tip }}</span></div>
          <span>0{{ i+1 }}</span><h3>{{ title }}</h3><p>{{ text }}</p>
        </li>
      </ol>
    </section>

    <section id="faq" class="split">
      <div class="stop faq-stop" data-flight><span>Расскажу, как пригласить на сайт несколько фей.</span></div>
      <h2>Частые <em>вопросы</em></h2>
      <div>
        <details v-for="[title,text] in questions" :key="title">
          <summary>{{ title }}</summary>
          <p>{{ text }}</p>
        </details>
      </div>
    </section>

    <footer>
      <div class="stop end-stop" data-flight><span>Готовы? Давайте познакомимся с вашими гостями!</span></div>
      <h2>Познакомьте гостей <em>с феей</em></h2>
      <ClientOnly>
        <NuxtLink class="pill" :to="loggedIn ? '/cabinet' : '/register'">{{ loggedIn ? "В личный кабинет" : "Начать бесплатно" }} →</NuxtLink>
        <template #fallback><NuxtLink class="pill" to="/register">Начать бесплатно →</NuxtLink></template>
      </ClientOnly>
      <a href="#top">Наверх ↑</a>
    </footer>
  </div>
</template>

<style scoped>
.details { width:min(90%,1250px); margin:auto }
section,footer { padding:clamp(54px,7vw,110px) 0; border-top:1px solid #ffffff20 }
.split { display:grid; grid-template-columns: 41fr 55fr; align-items:center; gap:7% }
.split > * { min-width:0 }
.eyebrow { font-size:13px; letter-spacing:.12em; color:#d5b6fe; text-transform:uppercase; font-weight:600; margin-bottom:18px }
h2 { font-size:clamp(36px,4vw,65px); letter-spacing:-.05em; line-height:1.08; margin:0; text-wrap:balance }
em { color:#d5a5ff; font-style:normal }
p { font-size:clamp(17px,1.35vw,21px); line-height:1.55; color:#dfd7f0; margin:20px 0 }
.hint { color:#c2b5dc; font-size:16px; margin-bottom:0 }
button,summary { cursor:pointer; font:inherit; color:inherit }
button { border:0; padding:0; background:none }
.switch { display:flex; gap:6px; flex-wrap:wrap }
.switch button { border-radius:30px; border:1px solid #ffffff40; padding:10px clamp(13px,1.45vw,22px) }
.switch button[aria-pressed=true],.pill { color:#211034; background:#dbb8ff }
button:hover,.pill:hover { filter:brightness(1.13) }
.pill { display:inline-block; text-decoration:none; padding:12px 19px; border-radius:30px; font-weight:650 }
.shop,.report { border-radius:26px; overflow:hidden; background:linear-gradient(125deg,#30234c,#1c1536); border:1px solid #c09aff44 }
.browser,.caption { display:flex; align-items:center; padding:14px 18px; font-size:14px; color:#dfd4f7; gap:5px }
.browser i { width:8px; height:8px; background:#d8baff75; border-radius:50% }
.browser span { padding-left:10px }
.caption { justify-content:center; font-size:13px; text-align:center }
.shopfront { position:relative; min-height:340px; aspect-ratio:1.55; width:100%; background:linear-gradient(0deg,#1209229c,transparent 90%),url('/landing/bouquet.webp') center/cover }
.offer { position:absolute; left:6%; bottom:12%; display:grid; gap:12px; justify-items:start; max-width:58% }
.offer strong { font:500 clamp(23px,2.4vw,38px)/1.1 Georgia,serif; text-shadow:0 2px 8px #170e20 }
.offer b { font-size:24px; letter-spacing:.12em }
.offer video { width:100%; border-radius:12px; aspect-ratio:1.5; background:#130b26 }
/* Flight stops are measured in document order, independently of the moving figure. */
section,footer,li { position:relative }
.stop { position:absolute; width:clamp(94px,10vw,148px); aspect-ratio:1; pointer-events:none; transform:translate(-50%,-50%) }
.stop span {
  position:absolute; right:91%; top:46%; transform:translateY(-50%);
  width:max-content; max-width:min(214px, 22vw); padding:11px 15px;
  background:linear-gradient(130deg,#302052,#522c75); color:#fff; font-size:15px;
  border:1px solid #dcb4ffad; border-radius:17px 17px 3px 17px;
  box-shadow:0 6px 20px #10092055,inset 0 0 14px #c797ff21;
  line-height:1.35; text-align:left; text-wrap:balance; visibility:hidden;
}
.stop.talking:not(.silent) span { animation:say 5.5s both }
@keyframes say {
  0%,100% { opacity:0; visibility:hidden; translate:0 5px }
  6%,91% { opacity:1; visibility:visible; translate:0 0 }
}
.shop-stop { left:82%; top:27%; width:29% }
.shop-stop span { max-width:min(200px,19vw) }
.step-stop span { max-width:min(178px,16vw); top:36%; font-size:14px }
.end-stop span { left:90%; right:auto; border-radius:17px 17px 17px 3px; max-width:min(174px,15vw) }
.stats-stop { left:50%; top:4% }
.intro-stop { display:none }
.setup-stop { left:87%; top:7% }
.step-stop { left:80%; top:-8px; width:clamp(86px,8vw,116px) }
.faq-stop { left:34%; top:68% }
.end-stop { left:72%; top:63% }
.report { grid-area:1/1; padding:clamp(14px,2vw,30px) }
#stats { grid-template-columns:55fr 41fr }
.report-title { display:flex; flex-wrap:wrap; gap:6px; justify-content:space-between; margin-bottom:20px }
.report-title span,.metrics button { font-size:14px; color:#cbbfe3 }
.metrics,.bars { display:flex; gap:5px }
.metrics button { flex:1; border-radius:14px; padding:12px 0; border:1px solid transparent }
.metrics button[aria-pressed=true] { border-color:#ceadf877; background:#ca96ff1c; color:#fff }
.metrics strong { display:block; font-size:clamp(22px,2.3vw,34px); color:white; margin-top:3px }
.bars { height:182px; margin-top:18px; font-size:13px; color:#d7c8ec }
.bars div { flex:1; display:flex; flex-direction:column; gap:6px; justify-content:end; align-items:center }
.bars i { width:58%; background:linear-gradient(#e1bbff,#774dc6); border-radius:7px 7px 2px 2px; transition:height .4s }
.report .caption { padding-bottom:0 }
ol { display:grid; grid-template-columns:repeat(3,1fr); gap:5%; list-style:none; padding:0; margin:74px 0 0 }
li > span { font-size:20px; color:#c599fc; display:flex; align-items:center; gap:14px }
li > span::after { content:""; height:1px; flex:1; background:linear-gradient(90deg,#bd8dff80,transparent) }
h3 { font-size:24px; margin:16px 0 0 }
li p,details p { font-size:17px; margin:10px 0 0 }
#faq { align-items:start }
details { border-bottom:1px solid #ffffff27; padding:18px 0 }
details:first-child { padding-top:0 }
summary { display:flex; justify-content:space-between; gap:16px; align-items:center; font-size:clamp(17px,1.45vw,22px); list-style:none }
summary::-webkit-details-marker { display:none }
summary::after { content:"+"; color:#d5a5ff; font-size:24px }
details[open] summary::after { content:"−" }
footer { text-align:center; background:radial-gradient(ellipse at bottom,#692ca658,transparent 70%) }
footer .pill { margin:28px 0; font-size:19px; padding:16px 30px }
footer a:last-child { display:block; color:#dcccf5; text-decoration:none; width:fit-content; margin:auto }
@media(min-width:851px) and (max-width:1100px) {
  .step-stop { left:90% }
  .step-stop span { max-width:14vw; padding:8px; font-size:13px }
  .faq-stop { top:78% }
}
@media(max-width:850px) {
  .split,ol { display:flex; flex-direction:column; align-items:stretch; gap:30px }
  #faq { align-items:stretch }
  .details { max-width:560px }
  .shopfront { min-height:310px }
  .offer { bottom:7%; max-width:85% }
  .offer video { width:100% }
  .stop { width:clamp(74px,20vw,102px) }
  .stop span { max-width:min(190px,48vw); font-size:14px; padding:9px 11px }
  .end-stop span { left:auto; right:91%; border-radius:17px 17px 3px 17px }
  .shop-stop { left:82%; top:21%; width:min(32%,120px) }
  .shop-stop span { max-width:min(175px,44vw) }
  ol { gap:64px }
  .intro-stop,.stats-stop,.setup-stop { display:block; left:82%; top:6px }
  .step-stop { left:85%; top:0; width:62px }
  .faq-stop { left:82%; top:6px }
  .end-stop { left:82%; top:49px }
  #faq h2 { max-width:76% }
  footer { padding-top:108px }
  .offer:has(video) { max-width:min(70%,275px) }
  .metrics button { font-size:13px }
}
@media(prefers-reduced-motion:reduce) {
  .bars i { transition:none }
  .stop.talking:not(.silent) span { animation:none }
}
</style>
