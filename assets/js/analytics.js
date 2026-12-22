(() => {
  const id = document.getElementById('tf-consent').dataset.id;
  const prompt = document.getElementById('tf-prompt');
  const choices = document.getElementById('tf-choices');
  const key = 'tf-analytics-v1';
  let saved;
  try { saved = localStorage.getItem(key); } catch { return; }
  choices.hidden = !saved;
  prompt.hidden = !!saved;
  choices.onclick = () => { prompt.hidden = false; };
  function choose(value) {
    localStorage.setItem(key, value);
    if (value === 'no') window['ga-disable-' + id] = true;
    location.reload();
  }
  document.getElementById('tf-yes').onclick = () => choose('yes');
  document.getElementById('tf-no').onclick = () => choose('no');
  if (saved !== 'yes') return;
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  gtag('js', new Date());
  gtag('config', id, {
    page_location: document.querySelector('link[rel=canonical]').href,
    page_referrer: document.referrer ? new URL(document.referrer).origin : '',
    allow_google_signals: false,
    allow_ad_personalization_signals: false
  });
  const script = document.createElement('script');
  script.async = true;
  script.src = 'https://www.googletagmanager.com/gtag/js?id=' + id;
  document.head.appendChild(script);
})();
