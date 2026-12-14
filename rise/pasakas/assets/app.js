// assets/app.js
// Galvenajai lapai: piešķir “laukiem” dažādus izmērus / formas, bet teksts paliek pastāvīgs.
(() => {
  const bubbles = Array.from(document.querySelectorAll('[data-bubble]'));
  if (!bubbles.length) return;

  const vw = Math.max(document.documentElement.clientWidth || 0, window.innerWidth || 0);
  const isNarrow = vw < 980;

  // 12 kolonnu režģim: (colSpan, rowSpan)
  const spansWide = [
    [5, 1],
    [4, 1],
    [3, 1],
    [6, 1],
    [4, 2],
    [3, 2],
  ];
  const spansNarrow = [
    [12, 1],
    [12, 1],
    [12, 1],
  ];

  const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];

  bubbles.forEach((b, i) => {
    const [c, r] = isNarrow ? pick(spansNarrow) : spansWide[i % spansWide.length];
    b.style.setProperty('--cspan', String(c));
    b.style.setProperty('--rspan', String(r));

    // Nevienādi stūri (kā uzlīmēm)
    const r1 = Math.floor(16 + Math.random() * 52);
    const r2 = Math.floor(16 + Math.random() * 52);
    const r3 = Math.floor(16 + Math.random() * 52);
    const r4 = Math.floor(16 + Math.random() * 52);
    b.style.setProperty('--r1', `${r1}px`);
    b.style.setProperty('--r2', `${r2}px`);
    b.style.setProperty('--r3', `${r3}px`);
    b.style.setProperty('--r4', `${r4}px`);

    // Maiga rotācija (lai paliek salasāms)
    const rot = (Math.random() * 3.6 - 1.8).toFixed(2); // -1.8..+1.8deg
    b.style.setProperty('--rot', `${rot}deg`);
  });
})();
