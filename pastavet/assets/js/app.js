'use strict';

async function showRandomQuote() {
  const figure = document.querySelector('[data-random-quote]');
  if (!figure) return;

  try {
    const response = await fetch('citati.php', { cache: 'no-store' });
    if (!response.ok) throw new Error();
    const quotes = await response.json();
    if (!quotes.length) {
      figure.querySelector('blockquote').textContent = 'Citātu vēl nav.';
      return;
    }

    const quote = quotes[Math.floor(Math.random() * quotes.length)];
    figure.querySelector('blockquote').textContent = quote.t;
    figure.querySelector('figcaption').textContent = quote.a;
  } catch {
    figure.querySelector('blockquote').textContent = 'Citātus neizdevās ielādēt.';
  }
}

showRandomQuote();
