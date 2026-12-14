document.addEventListener("DOMContentLoaded", () => {
  const randomBtn = document.getElementById("randomBtn");
  if (!randomBtn) return;

  const topicPages = [
    "radosums.html",
    "zinasanas.html",
    "karjera.html",
    "kermenis-veseliba.html",
    "attiecibas.html",
    "ieksejais-miers.html",
    "piedzivojumi.html",
    "palidziba-citiem.html",
    "materiala-stabilitate.html",
    "briviba-minimalisms.html",
    "negribu-izveleties-neko.html",  // slepenā 11. tēma
    "gribu-visu-uzreiz.html"
  ];

  randomBtn.addEventListener("click", () => {
    const randomIndex = Math.floor(Math.random() * topicPages.length);
    const target = topicPages[randomIndex];
    window.location.href = target;
  });
});
