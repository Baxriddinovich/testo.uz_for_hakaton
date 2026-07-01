<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>MathLive — Virtual Keyboard demo</title>
  <style>
    body { visibility: hidden; font-family: system-ui, Arial, sans-serif; padding: 1.25rem; }
    body.ready { visibility: visible; }
    .container { max-width: 760px; margin: 0 auto; }
    label { display:block; margin-bottom:0.5rem; font-weight:600; }
    .controls { margin-top: 0.75rem; display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap; }
    button { padding:0.5rem 0.75rem; border-radius:6px; border:1px solid #ccc; background:#f6f6f6; cursor:pointer; }
    button:active { transform: translateY(1px); }
    #valueOut { margin-top:0.75rem; font-family: monospace; white-space:pre-wrap; }
    math-field { min-height: 2.25rem; display:block; padding:0.35rem; border-radius:6px; }
  </style>
</head>
<body>
  <div class="container">
    <math-field id="mf" math-virtual-keyboard-policy="manual" aria-label="Matematik maydon">
    </math-field>
    <div id="valueOut"></div>
  </div>
  <script type="module">
    import * as mathlive from "https://esm.run/mathlive";
    customElements.whenDefined("math-field").then(() => document.body.classList.add("ready"));
    const mf = document.getElementById("mf");
    if (mf) {
      mf.mathVirtualKeyboardPolicy = "manual";
    }
    document.getElementById("showKB").addEventListener("click", () => {
      if (window.mathVirtualKeyboard && typeof window.mathVirtualKeyboard.show === "function") {
        window.mathVirtualKeyboard.show();
      } else {
        mf.focus();
      }
    });
    document.getElementById("hideKB").addEventListener("click", () => {
      if (window.mathVirtualKeyboard && typeof window.mathVirtualKeyboard.hide === "function") {
        window.mathVirtualKeyboard.hide();
      } else {
        mf.blur();
      }
    });
    document.getElementById("insertFrac").addEventListener("click", () => {
      mf.insert("\\frac{ }{ }");
    });
    document.getElementById("focusMf").addEventListener("click", () => mf.focus());
    mf.addEventListener("focusin", () => {
      if (window.mathVirtualKeyboard && typeof window.mathVirtualKeyboard.show === "function") {
        window.mathVirtualKeyboard.show();
      }
    });
  </script>
</body>
</html>
