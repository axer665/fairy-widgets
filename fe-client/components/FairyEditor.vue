<script setup lang="ts">
import { computed, ref } from "vue";

type Look = { name: string; body_key: string; wings_key: string };
const props = defineProps<{ appId: number; paid: boolean; fairy?: Look & { id: number } }>();
const emit = defineEmits<{ created: []; updated: [look: Look] }>();
const { api, base } = useApi();
const open = ref(!props.fairy);
const pending = ref(false);
const error = ref("");
const saved = ref(false);
const name = ref(props.fairy?.name ?? "Фея");
const body = ref(props.fairy?.body_key ?? "normal-1");
const wings = ref(props.fairy?.wings_key ?? "normal-1");
const assets = base.replace(/\/$/, "") + "/widget/fairies/";
function options(tier: string, names: string[]) {
  return names.map((label, i) => ({ key: tier + "-" + (i+1), label }));
}
const bodies = [
  ...options("normal", ["Слива","Изумруд","Киноварь","Индиго","Бирюза","Оникс","Рубин"]),
  ...options("perfect", ["Аметист","Малахит","Гранат","Сапфир"]),
];
const wingSets = [
  ...options("normal", ["Сирень","Сумерки","Нефрит","Ваниль","Янтарь","Коралл","Фиалка",
    "Роза","Солнце","Лагуна","Мята","Лаванда","Персик","Полночь"]),
  ...options("perfect", ["Жемчуг","Кристалл","Золото","Аврора","Патина","Лёд"]),
];
const perfect = (key: string) => key.startsWith("perfect-");
const sets = computed(() => [
  { title: "Внешность", kind: "body", choices: bodies, selected: body.value },
  { title: "Крылья", kind: "wings", choices: wingSets, selected: wings.value },
]);
function select(kind: string, key: string) {
  if (kind === "body") {
    body.value = key;
    if (!perfect(key) && perfect(wings.value)) wings.value = "normal-1";
  } else wings.value = key;
}
function reset() {
  name.value = props.fairy?.name ?? "Фея";
  body.value = props.fairy?.body_key ?? "normal-1";
  wings.value = props.fairy?.wings_key ?? "normal-1";
  error.value = "";
  saved.value = false;
  open.value = !open.value;
}
async function save() {
  if (pending.value || !name.value.trim()) return;
  pending.value = true;
  error.value = "";
  const look = { name: name.value.trim(), body_key: body.value, wings_key: wings.value };
  try {
    await api(props.fairy ? `/api/fairies/${props.fairy.id}` : `/api/applications/${props.appId}/fairies`, {
      method: props.fairy ? "PUT" : "POST", body: JSON.stringify(look),
    });
    if (props.fairy) {
      emit("updated", look);
      open.value = false;
      saved.value = true;
    } else {
      emit("created");
    }
  } catch (e: any) {
    error.value = e?.data?.message || "Не удалось сохранить фею. Попробуйте ещё раз.";
  } finally {
    pending.value = false;
  }
}
</script>

<template>
  <form class="studio" :class="{ compact: !open }" @submit.prevent="save">
    <div class="stage">
      <div class="figure" role="img" aria-label="Предпросмотр феи">
        <div class="flight" :style="{ backgroundImage: 'url(' + assets + 'wings-' + wings + '.webp)' }"></div>
        <img :src="assets + 'body-' + body + '.webp'" alt="" />
      </div>
    </div>
    <div v-if="!open" class="summary">
      <strong>{{ fairy?.name }}</strong>
      <small>{{ bodies.find(c => c.key === body)?.label }} · {{ wingSets.find(c => c.key === wings)?.label }}</small>
      <span v-if="saved" role="status">Сохранено</span>
      <button type="button" @click="reset">Изменить образ</button>
    </div>
    <fieldset v-else :disabled="pending">
      <h3>{{ fairy ? "Изменить фею" : "Создать фею" }}</h3>
      <label>Имя феи<input v-model="name" required maxlength="128" /></label>
      <div v-for="set in sets" :key="set.kind" class="group" role="group" :aria-label="set.title">
        <div>{{ set.title }} · {{ set.choices.find(c => c.key === set.selected)?.label }}</div>
        <div v-for="tier in (paid ? ['normal','perfect'] : ['normal'])" :key="tier">
          <small v-if="paid">{{ tier === 'normal' ? 'Normal' : 'Perfect' }}</small>
          <div class="choices">
            <button v-for="item in set.choices.filter(c => c.key.startsWith(tier))" :key="item.key"
              type="button" :title="item.label" :aria-label="item.label" :aria-pressed="set.selected === item.key"
              :disabled="set.kind === 'wings' && perfect(item.key) && !perfect(body)"
              @click="select(set.kind, item.key)">
              <span :class="set.kind" :style="{ backgroundImage: 'url(' + assets + set.kind + '-' + item.key + '.webp)' }"></span>
            </button>
          </div>
        </div>
      </div>
      <p>{{ paid ? "Крылья Perfect подходят только феям Perfect." : "Бесплатный тариф · одна фея Normal на аккаунт" }}</p>
      <p v-if="error" role="alert">{{ error }}</p>
      <button class="save" :disabled="pending || !name.trim()">{{ pending ? "Сохраняем…" : "Сохранить фею" }}</button>
      <button v-if="fairy" type="button" @click="reset">Отмена</button>
    </fieldset>
  </form>
</template>

<style scoped>
.studio { display:grid; grid-template-columns:minmax(0, 2fr) minmax(0, 3fr); gap:24px; align-items:center; container-type:inline-size }
.stage { position:relative; isolation:isolate; display:grid; place-items:center; align-self:stretch; overflow:hidden; border-radius:16px; background:radial-gradient(ellipse at 50% 43%,#724ca1,#402b62 48%,#261d43 86%) }
.stage::before,.stage::after { content:""; position:absolute; inset:24% -15%; border:1px solid #e8baff42; border-radius:50%; transform:rotate(26deg); z-index:-1 }
.stage::after { transform:rotate(-26deg); border-color:#bea8ff38 }
.figure::before { content:"✦"; position:absolute; top:10%; left:11%; color:#fff9; text-shadow:42px 130px 3px #ab93ff,120px 25px 6px white,80px -6px 6px #ffffff90 }

.figure { position:relative; width:100%; aspect-ratio:1; margin:auto; max-width:330px; filter:drop-shadow(0 6px 14px #1e0e4266) }
.figure img,.flight { position:absolute; inset:0; width:100%; height:100% }
.flight,.wings { background-size:600% 100% }
.flight { animation:flap 275ms steps(6,jump-none) infinite alternate }
@keyframes flap { to { background-position:100% 0 } }
@media(prefers-reduced-motion:reduce) { .flight { animation:none } }
fieldset { border:0; margin:0; padding:0; min-width:0 }
h3 { margin:0 0 12px; font-size:22px }
label,.group { display:block; font-size:14px; margin-top:14px }
input { font:inherit; display:block; width:100%; box-sizing:border-box; margin-top:6px; background:#141126; border:1px solid #49425f; color:white; padding:10px; border-radius:9px }
.choices { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:5px; margin-top:6px }
button { font:inherit; font-size:14px; cursor:pointer; padding:10px 15px; color:#eeeaff; background:#2c2442; border:1px solid #54466e; border-radius:10px }
button:hover:not(:disabled) { border-color:#c3aaff }
button:disabled { opacity:.4; cursor:default }
.choices button { max-width:70px; padding:0; overflow:hidden }
button[aria-pressed=true] { border-color:#ceb4ff; background:#534472; box-shadow:inset 0 0 0 1px #ceb4ff }
.choices span { display:block; aspect-ratio:1; background-repeat:no-repeat }
.body { background-size:175%; background-position:50% 36% }
p,small,.summary span { color:#bfb9d8; font-size:13px }
small { display:block; margin-top:8px }
[role=alert] { color:#ffb4bb }
.save { background:#ccb5ff; color:#231839; font-weight:700; margin-right:6px }
.compact { display:flex; flex-direction:column; gap:15px; padding:16px; align-self:start }
.compact .stage { min-height:178px }
.compact .figure { max-width:242px }
.summary strong { font-size:21px; line-height:1.2 }
.summary small { margin:0 }
.summary button { width:100%; font-weight:600; margin-top:5px }

.summary { display:flex; flex-direction:column; gap:6px; align-items:center; overflow-wrap:anywhere; min-width:0; width:100%; text-align:center }
@container (max-width:510px) {
  .studio:not(.compact) > * { grid-column:1/-1 }
  .figure { max-width:190px }
  .save { margin-bottom:6px }
}
@container (max-width:325px) {
  .choices { grid-template-columns:repeat(5,minmax(0,1fr)) }
}
</style>
