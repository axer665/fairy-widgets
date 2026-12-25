<script setup lang="ts">
// Deterministic arcs keep SSR and client markup identical.
const sparks = Array.from({ length: 48 }, (_, i) => ({
  "--dx": ((i * 37) % 97 - 48) + "cqw",
  "--dy": -(15 + i * 17 % 36) + "cqw",
  "--delay": (180 + i * 79 % 420) + "ms",
  "--life": (850 + i * 61 % 650) + "ms",
}));
</script>

<template>
  <div class="landing-gift" aria-hidden="true">
    <img class="base" src="/landing/gift-box.webp" alt="">
    <div class="light"></div>
    <img class="tag" src="/landing/gift-tag.webp" alt="">
    <img class="lid" src="/landing/gift-lid.webp" alt="">
    <i v-for="(spark, i) in sparks" :key="i" :style="spark"></i>
  </div>
</template>

<style scoped>
.landing-gift { position:absolute; inset:0; container-type:inline-size; pointer-events:none }
.landing-gift > * { position:absolute }
.base { width:54%; left:23%; bottom:1% }
.light {
  inset:10% 12% 33%; opacity:0;
  background:radial-gradient(ellipse 50% 55% at 50% 77%,#fffde4,#ffcf6ecc 20%,#ff9b482b 65%,transparent);
  mask-image:linear-gradient(black 76%,transparent);
  mix-blend-mode:screen; transition:opacity .25s;
}
.lid {
  width:57%; left:21.5%; bottom:29%;
  transform-origin:50% 65%; transition:transform .48s .12s ease-in-out;
}
.tag {
  width:23%; left:38.5%; top:40%; opacity:0;
  transform:translateY(25%) rotate(-22deg) scale(.1);
  transition:transform .36s ease-in, opacity .2s .15s;
}
.landing-gift i {
  left:50%; top:61%; width:.85cqw; aspect-ratio:1; border-radius:50%;
  background:#fffce2; box-shadow:0 0 1.6cqw .4cqw #ffc052; opacity:0;
}
.landing-gift i:nth-of-type(4n) {
  width:3cqw; background:#fff3be;
  clip-path:polygon(50% 0,59% 40%,100% 50%,59% 60%,50% 100%,41% 60%,0 50%,41% 40%);
}
.landing-gift i:nth-of-type(3n) { background:#fff; box-shadow:0 0 1.5cqw .4cqw #ff8afa }
.attention-stop.reached + .landing-gift .lid {
  transform:translate(-29%,-66%) rotate(-20deg);
  transition:transform .85s cubic-bezier(.27,1.35,.4,1);
}
.attention-stop.reached + .landing-gift .tag {
  opacity:1; transform:translate(112%,-80%) rotate(16deg);
  transition:transform .95s .23s cubic-bezier(.19,1.48,.46,1), opacity .14s .23s;
}
.attention-stop.reached + .landing-gift .light { opacity:1; transition-delay:.12s }
.attention-stop.reached + .landing-gift i { animation:burst var(--life) var(--delay) both }
@keyframes burst {
  0% { opacity:0; transform:scale(.3) }
  12% { opacity:1 }
  62% { opacity:1; transform:translate(calc(var(--dx) * .85),var(--dy)) rotate(110deg) }
  100% { opacity:0; transform:translate(var(--dx),calc(var(--dy) + 10cqw)) rotate(180deg) scale(.1) }
}
@media(prefers-reduced-motion:reduce) {
  .landing-gift .lid { transform:translate(-29%,-66%) rotate(-20deg) }
  .landing-gift .tag { transform:translate(112%,-80%) rotate(16deg) }
  .landing-gift .tag,.landing-gift .light { opacity:1 }
  .landing-gift > * { animation:none !important; transition:none !important }
}
</style>
