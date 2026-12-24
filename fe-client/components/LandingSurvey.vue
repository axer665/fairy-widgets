<script setup lang="ts">
import { onBeforeUnmount, ref } from "vue";

defineProps<{ question: string }>();
const emit = defineEmits<{ done: [] }>();
const rating = ref(0);
const preview = ref(0);
let timer: ReturnType<typeof setTimeout>;
function vote(value: number) {
  if (rating.value) return;
  rating.value = value;
  timer = setTimeout(() => emit("done"), 1400);
}
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
  <div class="survey" role="group" :aria-label="question">
    <span role="status">{{ rating ? "Спасибо за оценку!" : question }}</span>
    <div class="stars" @pointerleave="preview = 0">
      <button v-for="i in 5" :key="i" type="button" :disabled="!!rating"
        :aria-label="'Оценка ' + i + ' из 5'" :aria-pressed="rating === i"
        :class="{ dim: i > (rating || preview || 5) }"
        @pointerenter="preview = i" @focus="preview = i" @blur="preview = 0" @click="vote(i)">★</button>
    </div>
  </div>
</template>

<style scoped>
.survey { width:max-content; max-width:100%; box-sizing:border-box; padding:14px 14px 6px; border-radius:20px; text-align:center;
  color:#fff; font:500 clamp(15px,1.12vw,19px)/1.3 "Segoe UI",sans-serif;
  background:linear-gradient(130deg,#271a48f7,#4d296ef7); border:1px solid #debfff;
  box-shadow:inset 0 0 18px #b88dff57,0 6px 26px #170e3680 }
.stars { display:flex; justify-content:center }
button { color:#ffd471; padding:0; border:0; background:none; cursor:pointer; font:26px/42px "Segoe UI Symbol",sans-serif; width:clamp(32px,2.4vw,42px); transition:color .15s }
button:disabled { cursor:default }
.dim { color:#b79ccd }
</style>
