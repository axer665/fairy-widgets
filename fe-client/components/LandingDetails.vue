<script setup lang="ts">
import { tariffs } from "~/utils/tariffs";
import { ref } from "vue";

defineProps<{ loggedIn: boolean }>();
defineEmits<{ register: [] }>();
const series = [
  { label: "Показы", data: [96,142,123,176,203,281,219] },
  { label: "Досмотры", data: [35,59,48,80,104,121,108] },
  { label: "Клики", data: [5,9,7,13,16,21,15] },
];
const metric = ref(0);
const days = ["Пн","Вт","Ср","Чт","Пт","Сб","Вс"];
const steps = [
  ["Добавьте сайт", "Зарегистрируйтесь, укажите адрес сайта и отправьте заявку на модерацию.", "Сначала укажите адрес вашего сайта."],
  ["Настройте фею", "После одобрения выберите образ и крылья. Настройте текст приветствия. На Magic и Business можно добавить опросы и видео.", "Выберите мне крылья и первое задание!"],
  ["Вставьте код", "Скопируйте скрипт из кабинета на сайт. Откройте страницу и проверьте, как фея встречает гостей.", "Вставьте скрипт, и я прилечу!"],
];
const plans = Object.values(tariffs);
const questions = [
  ["Что будет при переходе на меньший тариф?", "Мы сохраним настройки и приостановим то, что не входит в тариф. В кабинете можно выбрать, какие сайты, феи, виджеты и события останутся активными в пределах лимитов."],
  ["Как подключить Magic или Business?", "Зарегистрируйтесь бесплатно. В кабинете нажмите «Сменить тариф» и следуйте инструкциям. Дата окончания появится в кабинете. Без продления автоматически включится Free. Автоматических списаний нет."],
  ["Как считаются лимиты?", "Каждый сайт получает полный набор фей, виджетов и событий по тарифу. Например, на Magic можно создать по 20 виджетов на каждом из трёх сайтов. Перенести свободные места между сайтами нельзя. Заявка на проверке занимает место, отклонённая заявка его освобождает. Системное приветствие и связанный с ним виджет не учитываются. Один виджет можно использовать в нескольких событиях."],
  ["Можно ли попробовать виджет для сайта бесплатно?", "Да, на бесплатном тарифе можно создать одну фею на сайт. Выбирайте из семи образов и четырнадцати пар крыльев Normal."],
  ["Можно ли использовать несколько фей?", "Да, на платном тарифе. Разным феям можно назначить разные события. Там же доступны четыре образа Perfect и шесть дополнительных пар крыльев для них."],
  ["Когда появится фея?", "Для автоматического приветствия назначьте фее событие _standard. Другие события можно вызвать из кода сайта, например после добавления товара в корзину."],
  ["Нужно ли менять код после смены образа?", "Нет. Сохраните изменения в кабинете. При следующем показе виджет получит обновлённый образ."],
];
</script>

<template>
  <main>
    <slot />
    <div class="details">
    <section id="attention" class="split" aria-labelledby="attention-heading">
      <div>
        <h2 id="attention-heading">Ваши акции <em>не останутся незамеченными</em></h2>
        <p>Из-за баннерной слепоты покупатель может пропустить выгодное предложение. Тут и пригодится интерактивный помощник. Например, пока гость выбирает букет, фея подскажет, что сегодня доставка бесплатная.</p>
      </div>
      <div class="gift">
        <div class="stop attention-stop" data-flight><span>Расскажу о скидке, когда гость выбирает товар!</span></div>
        <LandingGift />
      </div>
    </section>

    <section id="stats" class="split" aria-labelledby="stats-heading">
      <div class="stop stats-stop" data-flight><span>Выберите «Досмотры» и сравните дни.</span></div>
      <div>
        <div class="eyebrow">Аналитика в кабинете</div>
        <h2 id="stats-heading">Как гости <em>реагируют?</em></h2>
        <p>Сравните показы ролика с досмотрами и переходами по ссылке. Для опросов в кабинете доступны средняя оценка, число ответов и отмен.</p>
        <p class="hint">Выберите показатель на графике, чтобы увидеть его по дням.</p>
      </div>
      <figure class="report">
        <figcaption class="report-title">Видео «Букет недели» <span>Пример за 7 дней</span></figcaption>
        <div class="metrics" role="group" aria-label="Показатель графика">
          <button v-for="(item,i) in series" :key="item.label" type="button" aria-controls="daily-metrics" :aria-pressed="metric === i" @click="metric = i">
            {{ item.label }} <strong>{{ item.data.reduce((sum,n) => sum+n, 0).toLocaleString('ru-RU') }}</strong>
          </button>
        </div>
        <dl id="daily-metrics" class="bars" aria-live="polite" aria-atomic="true" :aria-label="series[metric].label + ' по дням'">
          <div v-for="(n,i) in series[metric].data" :key="i">
            <dt>{{ days[i] }}</dt>
            <dd :style="{ '--bar-height': (n / Math.max(...series[metric].data) * 70) + '%' }">{{ n }}</dd>
          </div>
        </dl>
        <div class="caption">Демонстрационные данные</div>
      </figure>
    </section>

    <section id="setup" aria-labelledby="setup-heading">
      <div class="stop setup-stop" data-flight><span>До нашей первой встречи на сайте всего три шага!</span></div>
      <div class="eyebrow">Подключение</div>
      <h2 id="setup-heading">Три шага до <em>первого показа</em></h2>
      <ol>
        <li v-for="([title,text,tip],i) in steps" :key="title">
          <div class="stop step-stop" data-flight><span>{{ tip }}</span></div>
          <span aria-hidden="true">0{{ i+1 }}</span><h3>{{ title }}</h3><p>{{ text }}</p>
        </li>
      </ol>
    </section>

    <section id="plans" aria-labelledby="plans-heading">
      <div class="stop plans-stop" data-flight><span>Начните бесплатно! А когда понадобится больше магии, я позову подруг.</span></div>
      <div class="eyebrow">Тарифы</div>
      <h2 id="plans-heading">Магия без ограничений <em>на показы</em></h2>
      <p>У каждого сайта свои лимиты фей, виджетов и событий. Сколько бы посетителей ни пришло, за показы доплачивать не придётся.</p>
      <div class="pricing">
        <article v-for="plan in plans" :key="plan.name" :class="{highlight:plan.name==='Magic'}">
          <h3>{{ plan.name }} <small v-if="plan.name==='Magic'">Рекомендуем</small></h3>
          <p class="price">{{ plan.price }} ₽ <span>/ месяц</span></p>
          <ul>
            <li>{{ plan.sites }}</li>
            <li><b>На каждый сайт</b><br>{{ plan.perSite }}</li>
            <li v-if="plan.total"><b>Всего на всех сайтах</b><br>{{ plan.total }}</li>
            <li v-if="plan.name==='Free'">Только текстовые сообщения</li>
            <template v-else>
              <li>Тексты, опросы удовлетворённости и видео</li>
              <li>Образы и крылья Normal и Perfect</li>
              <li>Отчёты по дням, страницам и феям</li>
              <li v-if="plan.name==='Business'">Сравнение с предыдущим периодом</li>
            </template>
            <li>Статистика за {{ plan.days }} дней</li>
            <li>{{ plan.name==='Free' ? "Подпись MyLittleFairy" : "Без подписи MyLittleFairy" }}</li>
          </ul>
        </article>
      </div>
      <div class="plan-start">
        <NuxtLink v-if="loggedIn" class="pill" to="/cabinet">В личный кабинет →</NuxtLink>
        <button v-else class="pill" type="button" aria-haspopup="dialog" @click="$emit('register')">Начать бесплатно →</button>
        <span>Для перехода на Magic или Business нажмите «Сменить тариф» в личном кабинете.</span>
      </div>
    </section>

    <section id="faq" class="split" aria-labelledby="faq-heading">
      <div class="stop faq-stop" data-flight><span>Расскажу, как пригласить на сайт несколько фей.</span></div>
      <h2 id="faq-heading">Частые <em>вопросы</em></h2>
      <div>
        <details v-for="[title,text] in questions" :key="title">
          <summary>{{ title }}</summary>
          <p>{{ text }}</p>
        </details>
      </div>
    </section>

    </div>
  </main>
    <footer class="details">
      <div class="stop end-stop" data-flight><span>Готовы? Давайте познакомимся с вашими гостями!</span></div>
      <h2>Познакомьте гостей <em>с феей</em></h2>
      <NuxtLink v-if="loggedIn" class="pill" to="/cabinet">В личный кабинет →</NuxtLink>
      <button v-else type="button" class="pill" aria-haspopup="dialog" @click="$emit('register')">Начать бесплатно <span aria-hidden="true">→</span></button>
      <a href="#top">Наверх ↑</a>
    </footer>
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
button:hover,.pill:hover { filter:brightness(1.13) }
.pill { background:linear-gradient(115deg,#dfb3ff,#bb8aff); color:#211034; display:inline-block; text-decoration:none; padding:12px 19px; border-radius:30px; font-weight:650 }
#attention { grid-template-columns:1fr 1fr; background:radial-gradient(ellipse 42% 60% at 76% 50%,#853de652,transparent) }
#attention p { margin-bottom:0 }
.gift { position:relative; width:100%; max-width:540px; margin:auto; aspect-ratio:1.12 }
.attention-stop { left:78%; top:-6%; z-index:1 }
.report { border-radius:26px; overflow:hidden; background:linear-gradient(125deg,#30234c,#1c1536); border:1px solid #c09aff44 }
.caption { display:flex; align-items:center; padding:14px 18px; font-size:14px; color:#dfd4f7; gap:5px }
.caption { justify-content:center; font-size:13px; text-align:center }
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
.stop.talking span { animation:say 5.5s both }
@keyframes say {
  0%,100% { opacity:0; visibility:hidden; translate:0 5px }
  6%,91% { opacity:1; visibility:visible; translate:0 0 }
}
.step-stop span { max-width:min(178px,16vw); top:36%; font-size:14px }
.end-stop span { left:90%; right:auto; border-radius:17px 17px 17px 3px; max-width:min(174px,15vw) }
.stats-stop { left:50%; top:4% }
.setup-stop { left:87%; top:7% }
.step-stop { left:80%; top:-8px; width:clamp(86px,8vw,116px) }
.faq-stop { left:34%; top:68% }
.end-stop { left:72%; top:63% }
.report { grid-area:1/1; padding:clamp(14px,2vw,30px); margin:0 }
#stats { grid-template-columns:55fr 41fr }
.report-title { display:flex; flex-wrap:wrap; gap:6px; justify-content:space-between; margin-bottom:20px }
.report-title span,.metrics button { font-size:14px; color:#cbbfe3 }
.metrics,.bars { display:flex; gap:5px }
.metrics button { flex:1; border-radius:14px; padding:12px 0; border:1px solid transparent }
.metrics button[aria-pressed=true] { border-color:#ceadf877; background:#ca96ff1c; color:#fff }
.metrics strong { display:block; font-size:clamp(22px,2.3vw,34px); color:white; margin-top:3px }
.bars { height:182px; margin:18px 0 0; font-size:13px; color:#d7c8ec }
.bars div { flex:1; display:flex; flex-direction:column; gap:6px; justify-content:end; align-items:center }
.bars dd { order:-1; margin:0; width:58%; height:var(--bar-height); display:flex; flex-direction:column; justify-content:flex-end; align-items:center; gap:6px; transition:height .4s }
.bars dd::after { content:""; width:100%; flex:0 0 100%; background:linear-gradient(#e1bbff,#774dc6); border-radius:7px 7px 2px 2px }
.report .caption { padding-bottom:0 }
ol { display:grid; grid-template-columns:repeat(3,1fr); gap:5%; list-style:none; padding:0; margin:74px 0 0 }
li > span { font-size:20px; color:#c599fc; display:flex; align-items:center; gap:14px }
li > span::after { content:""; height:1px; flex:1; background:linear-gradient(90deg,#bd8dff80,transparent) }
h3 { font-size:24px; margin:16px 0 0 }
li p,details p { font-size:17px; margin:10px 0 0 }
#faq { align-items:start }
.plans-stop { left:86%; top:1% }
#plans h2 { max-width:15em }
#plans > p { max-width:42em }
.pricing { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:clamp(14px,2vw,28px); margin:40px 0 30px }
.pricing article { padding:clamp(18px,2.2vw,34px); border-radius:24px; background:linear-gradient(145deg,#2c2145,#19132f); border:1px solid #ffffff24 }
.pricing .highlight { border-color:#d6a5ff; background:radial-gradient(ellipse at top right,#8146c27a,transparent 65%),#2b1c49; box-shadow:0 0 40px #ac68ff38 }
.pricing h3,.plan-start { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin:0 }
.pricing small { background:#e1baff; color:#28153e; border-radius:24px; font-size:12px; padding:5px 10px }
.price { font-size:clamp(31px,3vw,46px); line-height:1.2; font-weight:700; color:white; letter-spacing:-.03em }
.price span,.plan-start span { font-size:15px; color:#d5c6e8; font-weight:400; letter-spacing:normal }
.pricing ul { margin:0; padding:14px 0 0; border-top:1px solid #ffffff26; list-style:none }
.pricing li { line-height:1.45; color:#f0e9fb; padding:7px 0 7px 21px }
.pricing li::before { content:"✦"; position:absolute; left:0; color:#daabff }
.plan-start { gap:16px; justify-content:center; text-align:center }
@media(max-width:850px) {
  .pricing { grid-template-columns:1fr; margin-top:26px }
  #plans { padding-top:96px }
  .plans-stop { left:84%; top:28px }
  .plans-stop span { font-size:13px }
  .pricing article { padding:22px }
}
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
  #attention { text-align:center; background:radial-gradient(ellipse 64% 38% at 50% 70%,#853de652,transparent) }
  #attention h2 { font-size:clamp(29px,9vw,40px) }
  .gift { width:92%; max-width:390px; margin-top:86px }
  .attention-stop { left:85%; top:-56px }
  .split,ol { display:flex; flex-direction:column; align-items:stretch; gap:30px }
  #faq { align-items:stretch }
  .details { max-width:560px }
  .stop { width:clamp(74px,20vw,102px) }
  .stop span { max-width:min(190px,48vw); font-size:14px; padding:9px 11px }
  .end-stop span { left:auto; right:91%; border-radius:17px 17px 3px 17px }
  ol { gap:64px }
  .stats-stop,.setup-stop { display:block; left:82%; top:6px }
  .step-stop { left:85%; top:0; width:62px }
  .faq-stop { left:82%; top:6px }
  .end-stop { left:82%; top:49px }
  #faq h2 { max-width:76% }
  footer { padding-top:108px }
  .metrics button { font-size:13px }
}
@media(prefers-reduced-motion:reduce) {
  .bars dd { transition:none }
  .stop.talking span { animation:none }
}
</style>
