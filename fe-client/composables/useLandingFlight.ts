import { onBeforeUnmount, onMounted, type Ref } from "vue";

interface Stop {
  marker?: HTMLElement;
  x: number;
  y: number;
  size: number;
  scroll: number;
}

const clamp = (n: number, min: number, max: number) => Math.max(min, Math.min(n, max));
const ease = (n: number) => n * n * (3 - 2 * n);
const mix = (from: number, to: number, t: number) => from + (to - from) * t;

export function useLandingFlight(stage: Ref<HTMLElement | undefined>, flight: Ref<HTMLElement | undefined>, dust: Ref<HTMLElement | undefined>) {
  let stops: Stop[] = [];
  let frame = 0;
  let observer: ResizeObserver;
  let motion: MediaQueryList;
  let root: HTMLElement;
  let dirty = true;
  let current = 0;
  let previousTime = 0;

  let speaker: HTMLElement | undefined;
  let previous: { x:number; y:number } | undefined;

  function speak(marker?: HTMLElement) {
    if (marker === speaker) return;
    speaker?.classList.remove("talking");
    speaker = marker;
    speaker?.classList.add("talking");
  }

  function trail(x:number, y:number, moving:boolean) {
    const from = previous;
    previous = moving ? {x, y} : undefined;
    const layer = dust.value;
    if (!layer || !moving || !from) return;
    const distance = Math.hypot(x - from.x, y - from.y);
    if (distance < 1.5) return;
    // Interpolate across fast frames and bound the number of short-lived particles.
    const count = Math.min(5, Math.ceil(distance / 9), 38 - layer.childElementCount);
    for (let j = 0; j < count; j++) {
      const particle = document.createElement("i");
      const star = Math.random() < .22;
      const size = star ? 9 + Math.random() * 5 : 2 + Math.random() * 2.5;
      if (star) particle.className = "spark";
      particle.style.width = particle.style.height = size + "px";
      particle.style.color = ["#f3d9ff","#ffdf98","#ba93ff"][Math.floor(Math.random()*3)];
      particle.style.left = mix(from.x, x, j / count) + Math.random()*18 - 9 + "px";
      particle.style.top = mix(from.y, y, j / count) + Math.random()*16 - 8 + "px";
      layer.append(particle);
      const drift = Math.random()*28 - 14;
      const animation = particle.animate([
        { opacity:1, transform:"translate(0,0) scale(1)" },
        { opacity:0, transform:`translate(${drift}px,24px) scale(.15)` },
      ], {duration:320 + Math.random()*340, easing:"ease-out"});
      animation.onfinish = () => particle.remove();
    }
  }

  function measure() {
    const rect = stage.value!.getBoundingClientRect();
    const height = window.innerHeight;
    const center = rect.top + window.scrollY + rect.height / 2;
    const start = Math.max(0, center - Math.min(height * .16, rect.height * .33));
    const end = Math.max(start + 1, root.getBoundingClientRect().bottom + window.scrollY - height);
    const targets = Array.from(root.querySelectorAll<HTMLElement>("[data-flight]"), el => {
      const box = el.getBoundingClientRect();
      return { marker: el, x: box.left + box.width / 2, y: box.top + window.scrollY + box.height / 2, size: box.width };
    }).filter(point => point.size > 0);
    stops = [{ x: rect.left + rect.width / 2, y: center, size: rect.width, scroll: start }];
    // Spread stops on the same row over successive portions of the scroll range.
    const spacing = Math.min(105, (end - start) / (targets.length + 2));
    targets.forEach((point, index) => {
      let offset = 0;
      if (targets[index + 1]?.y === point.y) offset -= spacing;
      if (targets[index - 1]?.y === point.y) offset += spacing;
      const last = index === targets.length - 1;
      const scroll = last ? end : clamp(point.y - height * .50 + offset,
        stops[index].scroll + spacing, end - (targets.length - index - 1) * spacing);
      stops.push({ ...point, scroll });
    });
    dirty = false;
  }

  function draw(time: number) {
    frame = 0;
    const el = flight.value;
    if (!el || !stage.value) return;
    if (motion.matches) {
      speak();
      stops[1]?.marker?.classList.remove("reached");
      previous = undefined;
      dust.value?.replaceChildren();
      el.style.removeProperty("transform");
      el.classList.remove("flying");
      return;
    }
    if (dirty) measure();
    const origin = stops[0];
    // Land at a real gap beside the active content even when scrolling stops mid-flight.
    const scroll = window.scrollY;
    const firstStop = stops[1];
    // Let the fairy stay with the gift until it approaches the top of the viewport.
    const goal = scroll <= origin.scroll ? origin.scroll :
      firstStop && firstStop.y - scroll > innerHeight * .13 ? firstStop.scroll :
      stops.slice(1).reduce((best, point) =>
        Math.abs(point.scroll - scroll) < Math.abs(best - scroll) ? point.scroll : best, stops[1].scroll);
    const dt = previousTime ? Math.min(time - previousTime, 24) : 16;
    previousTime = time;
    current = clamp(current, origin.scroll, stops[stops.length - 1].scroll);
    current += (goal - current) * (1 - Math.exp(-dt / 165));
    // Keep the gift open past the first stop, even if a fast scroll skips its speech.
    if (firstStop && (goal === origin.scroll ||
        (current >= firstStop.scroll - 14 && firstStop.y - scroll < innerHeight * .74))) {
      firstStop.marker?.classList.toggle("reached", goal !== origin.scroll);
    }
    if (Math.abs(goal - current) < 1.5) current = goal;
    else schedule();

    if (current <= origin.scroll) {
      speak();
      previous = undefined;
      el.style.removeProperty("transform");
      el.classList.remove("flying");
      return;
    }
    let i = 1;
    while (i < stops.length - 1 && stops[i].scroll < current) i++;
    const a = stops[i - 1], b = stops[i];
    const t = (current - a.scroll) / (b.scroll - a.scroll);
    const first = i === 1;
    const progress = ease(t);
    const shrink = first ? ease(Math.min(1, t / .85)) : progress;
    const size = mix(a.size, b.size, shrink);
    const arc = Math.sin(Math.PI * progress);
    const x = mix(a.x, b.x, progress) + arc * (i % 2 ? 1 : -1) * Math.min(innerWidth * .065, 90);
    // Follow each landing point as the content scrolls underneath the viewport.
    const y = mix(a.y, b.y, progress) - window.scrollY - arc * Math.min(innerHeight * .11, 96);
    const pad = size / 2;
    const left = clamp(x, pad, innerWidth - pad) - origin.x;
    // On long pricing cards let the fairy scroll away with its marker instead of covering text.
    const pricing = (a.marker ?? b.marker)?.closest("#plans") || b.marker?.closest("#plans");
    const top = pricing ? y : mix(y, clamp(y, pad, innerHeight - pad), first ? shrink : 1);
    const destination = goal === a.scroll ? a : b;
    const landing = Math.abs(goal - current) < 14;
    const visibleY = destination.y - scroll;
    speak(landing && visibleY > 40 && visibleY < innerHeight - 40 ? destination.marker : undefined);
    trail(origin.x + left, top + size * .05, !landing && size < origin.size * .9);
    const tilt = clamp((b.x - a.x) * arc * .018, -9, 9);
    el.classList.toggle("flying", size < origin.size * .72);
    el.style.transform = `translate3d(${left}px,${top + window.scrollY - origin.y}px,0) rotate(${tilt}deg) scale(${size / origin.size})`;
  }

  function schedule() {
    if (!frame) frame = requestAnimationFrame(draw);
  }
  function invalidate() {
    dirty = true;
    schedule();
  }
  onMounted(() => {
    root = stage.value!.closest<HTMLElement>(".night")!;
    motion = window.matchMedia("(prefers-reduced-motion: reduce)");
    observer = new ResizeObserver(invalidate);
    observer.observe(stage.value!);
    observer.observe(root);
    root.querySelectorAll("section,footer").forEach(el => observer.observe(el));
    motion.addEventListener("change", invalidate);
    window.addEventListener("resize", invalidate);
    window.addEventListener("scroll", schedule, { passive:true });
    schedule();
  });
  onBeforeUnmount(() => {
    speak();
    observer?.disconnect();
    motion?.removeEventListener("change", invalidate);
    window.removeEventListener("resize", invalidate);
    window.removeEventListener("scroll", schedule);
    cancelAnimationFrame(frame);
  });
}
