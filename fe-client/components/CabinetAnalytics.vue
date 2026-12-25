<script setup lang="ts">
type Row = { label:string; shows:number; surveys:number; answers:number; videos:number; finishes:number; clicks:number };
type Dimension = 'daily' | 'pages' | 'fairies';
type Report = Record<Dimension | 'total', Row[]> & { previous?: Row[] };
const props = defineProps<{ site:number; history:number }>();
const { api } = useApi();
const days = ref(7);
const group = ref<Dimension>("pages");
const dimensions = { pages:"По страницам", fairies:"По феям", daily:"По дням" };
const percent = (n:number, d:number) => d ? (100*n/d).toLocaleString('ru-RU',{maximumFractionDigits:1})+'%' : '—';
const { data, status, refresh } = useAsyncData(
  ()=>'analytics-'+props.site+'-'+props.history+'-'+days.value,
  () => api<Report>('/api/applications/'+props.site+'/analytics?days='+days.value)
);
const summary = computed(() => {
  const row = data.value?.total[0], prev = data.value?.previous?.[0];
  return [
    ['Показы', row?.shows ?? 0, prev?.shows ?? 0],
    ['Ответы', row?.answers ?? 0, prev?.answers ?? 0],
    ['Досмотры', row?.finishes ?? 0, prev?.finishes ?? 0],
    ['Переходы', row?.clicks ?? 0, prev?.clicks ?? 0],
  ];
});
</script>

<template>
  <div class="report">
    <label>Период
      <select v-model="days">
        <option v-for="n in [7,30,90,365].filter(n=>n<=history)" :key="n" :value="n">Последние {{ n }} дней</option>
      </select>
    </label>
    <p v-if="status==='pending'" role="status">Загружаем статистику…</p>
    <button v-else-if="status==='error'" @click="refresh()">Не удалось загрузить. Повторить</button>
    <template v-else-if="data">
      <div class="totals">
        <div v-for="[title,value,before] in summary" :key="title">{{ title }}
          <strong>{{ value }}</strong><small v-if="data.previous">Было {{ before }}</small>
        </div>
      </div>
      <p v-if="data.previous">Сравнение с предыдущими {{ days }} днями.</p>
      <div class="groups">
        <button v-for="(label,key) in dimensions" :key="key" :aria-pressed="group===key" @click="group=key">{{ label }}</button>
      </div>
      <p v-if="!data[group].length">За этот период показов не было.</p>
      <div v-else class="scroll" tabindex="0" role="region" :aria-label="dimensions[group]">
        <table>
          <thead><tr><th>{{ group==='pages'?'Страница':group==='fairies'?'Фея':'Дата' }}</th><th>Показы</th><th>Ответы</th><th>Досмотры</th><th>Переходы</th></tr></thead>
          <tbody><tr v-for="r in data[group]" :key="r.label">
            <th scope="row">{{ r.label }}</th><td>{{ r.shows }}</td>
            <td>{{ r.answers }} <small>{{ percent(r.answers,r.surveys) }}</small></td>
            <td>{{ r.finishes }} <small>{{ percent(r.finishes,r.videos) }}</small></td>
            <td>{{ r.clicks }} <small>{{ percent(r.clicks,r.videos) }}</small></td>
          </tr></tbody>
        </table>
      </div>
      <p>Доля ответов считается от показов опросов, досмотров и переходов — от показов видео. Прочерк означает, что таких показов не было.</p>
      <p v-if="group==='pages'">До 365 страниц по числу показов. Параметры адреса не учитываются.</p>
    </template>
  </div>
</template>

<style scoped>
.report { min-width:0; color:#d5c9e8 }
label,.groups { display:flex; flex-wrap:wrap; gap:8px; align-items:center }
button,select { color:white; background:#271d40; border:1px solid #ffffff30; padding:10px 14px; border-radius:12px; font:inherit; cursor:pointer }
button[aria-pressed=true] { border-color:#c08aff; background:#513275 }
.totals { display:grid; grid-template-columns:repeat(auto-fit,minmax(125px,1fr)); gap:10px; margin:20px 0 }
.totals div,.scroll { border-radius:16px; background:#ffffff0a; border:1px solid #ffffff1a }
.totals div { padding:15px; font-size:14px }
strong { display:block; font-size:27px; color:white; margin:6px 0 }
.scroll { overflow:auto; max-height:460px; margin:16px 0 }
table { width:100%; border-collapse:collapse; text-align:right; font-size:14px }
th,td { padding:14px; border-bottom:1px solid #ffffff18 }
th:first-child { text-align:left; overflow-wrap:anywhere; min-width:160px }
thead { position:sticky; top:0; background:#302346 }
td { color:white }
small { color:#d6adff; display:block }
p { font-size:14px; line-height:1.55 }
</style>
