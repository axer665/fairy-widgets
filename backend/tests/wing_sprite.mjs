import { readFileSync, existsSync } from "node:fs";
import { runInNewContext } from "node:vm";
import assert from "node:assert/strict";

const runtime = readFileSync(new URL("../resources/widget-runtime.js", import.meta.url), "utf8")
  .replace("{{AUTO_STANDARD}}", "false");
const window = { addEventListener() {}, innerWidth: 1024, innerHeight: 768 };
const element = () => ({
  style: {}, children: [], setAttribute() {}, appendChild(child) { this.children.push(child); },
});
const document = { body: element(), createElement: element };
let tick;
const action = { type: "text", phrase: "Привет" };
const fairy = { body_key: "perfect-2", wings_key: "perfect-4" };
runInNewContext(runtime, {
  window, document, console,
  fetch: async () => ({ ok: true, json: async () => ({ execution_id: 1, action, fairy }) }),
  setTimeout() {},
  setInterval(fn) { tick = fn; return 1; },
  Image: class {
    set src(url) {
      assert.ok(existsSync(new URL("../public/" + url.split("/").slice(1).join("/"), import.meta.url)));
      this.onload();
    }
  },
});
window.myLittleFairyWidget.show("demo");
await new Promise(resolve => setImmediate(resolve));
const { style } = document.body.children[0].children[0];
assert.match(style.backgroundImage, /body-perfect-2\.webp.*wings-perfect-4\.webp/);
for (const frame of [1,2,3,4,5,4,3,2,1,0]) {
  tick();
  assert.equal(style.backgroundPosition, "0 0," + (-128 * frame) + "px 0");
}
console.log("Wing cycle OK");
